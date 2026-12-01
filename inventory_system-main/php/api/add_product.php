<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";
require_once __DIR__ . "/../core/admin_tools.php";

// Only admins can add new products.
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(array("status" => "error", "message" => "Use POST to add a product."));
    exit();
}

$sku = isset($_POST["sku"]) ? trim($_POST["sku"]) : "";
$name = isset($_POST["name"]) ? trim($_POST["name"]) : "";
$description = isset($_POST["description"]) ? trim($_POST["description"]) : "";
$unitPrice = isset($_POST["unit_price"]) ? $_POST["unit_price"] : 0;
$quantity = isset($_POST["quantity"]) ? $_POST["quantity"] : 0;
$minimumStock = isset($_POST["min_stock_threshold"]) ? $_POST["min_stock_threshold"] : 0;
$imagePath = isset($_POST["image_path"]) ? trim($_POST["image_path"]) : "";
$categoryInput = isset($_POST["category_id"]) ? trim($_POST["category_id"]) : "";

$errorMessage = "";

if ($name === "") {
    $errorMessage = "Product name is required.";
} elseif (!is_numeric($unitPrice) || $unitPrice < 0) {
    $errorMessage = "Enter a valid unit price.";
} elseif (filter_var($quantity, FILTER_VALIDATE_INT) === false || $quantity < 0) {
    $errorMessage = "Enter a valid quantity.";
} elseif (filter_var($minimumStock, FILTER_VALIDATE_INT) === false || $minimumStock < 0) {
    $errorMessage = "Enter a valid minimum stock amount.";
} elseif ($categoryInput === "" || !ctype_digit($categoryInput) || (int)$categoryInput < 1) {
    $errorMessage = "Enter a valid category ID.";
}

if ($errorMessage !== "") {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => $errorMessage));
    exit();
}

$categoryId = (int)$categoryInput;
$unitPrice = (float)$unitPrice;
$quantity = (int)$quantity;
$minimumStock = (int)$minimumStock;

if (!mysqli_set_charset($conn, "utf8mb4")) {
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => mysqli_error($conn)));
    exit();
}

// Escape text so apostrophes do not break the SQL query.
$sku = mysqli_real_escape_string($conn, $sku);
$name = mysqli_real_escape_string($conn, $name);
$description = mysqli_real_escape_string($conn, $description);
$imagePath = mysqli_real_escape_string($conn, $imagePath);

$sql = "INSERT INTO products
    (sku, name, description, unit_price, quantity, min_stock_threshold, image_path, category_id, updated_at)
    VALUES ('$sku', '$name', '$description', $unitPrice, $quantity, $minimumStock, '$imagePath', $categoryId, NOW())";

// Add the product and its history record together.
mysqli_begin_transaction($conn);
if (mysqli_query($conn, $sql)) {
    $productId = mysqli_insert_id($conn);
    $platformInput = isset($_POST["platform"]) ? strtoupper(trim($_POST["platform"])) : "WEB";
    $platform = ($platformInput === "MOBILE" || $platformInput === "ANDROID") ? "MOBILE" : "WEB";

    $stockLog = mysqli_prepare(
        $conn,
        "INSERT INTO stock_logs (product_id, user_id, action_type, quantity_change, platform) VALUES (?, ?, 'CREATED', ?, ?)"
    );

    if (!$stockLog) {
        mysqli_rollback($conn);
        http_response_code(500);
        echo json_encode(array("status" => "error", "message" => mysqli_error($conn)));
        exit();
    }

    $userId = (int)$_SESSION["user_id"];
    mysqli_stmt_bind_param($stockLog, "iiis", $productId, $userId, $quantity, $platform);

    if (!mysqli_stmt_execute($stockLog)) {
        $message = mysqli_stmt_error($stockLog);
        mysqli_stmt_close($stockLog);
        mysqli_rollback($conn);
        http_response_code(500);
        echo json_encode(array("status" => "error", "message" => $message));
        exit();
    }

    mysqli_stmt_close($stockLog);
    if (!mysqli_commit($conn)) {
        mysqli_rollback($conn);
        http_response_code(500);
        echo json_encode(array("status" => "error", "message" => mysqli_error($conn)));
        exit();
    }

    $response = array(
        "status" => "success",
        "message" => "Product added successfully.",
        "product_id" => $productId
    );
} else {
    mysqli_rollback($conn);
    http_response_code(500);
    $response = array("status" => "error", "message" => mysqli_error($conn));
}

echo json_encode($response);
