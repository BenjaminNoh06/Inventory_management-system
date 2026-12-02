<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";
require_once __DIR__ . "/../core/admin_tools.php";

requireAdmin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(array("status" => "error", "message" => "Use POST to add a product."));
    exit();
}

$name = trim($_POST["name"] ?? "");
$sku = trim($_POST["sku"] ?? "");
$description = trim($_POST["description"] ?? "");
$imagePath = trim($_POST["image_path"] ?? "");
$unitPrice = $_POST["unit_price"] ?? "";
$quantity = $_POST["quantity"] ?? "";
$minimumStock = $_POST["min_stock_threshold"] ?? "";
$categoryId = $_POST["category_id"] ?? "";

if ($name === "") {
    $message = "Product name is required.";
} elseif (!is_numeric($unitPrice) || (float)$unitPrice < 0) {
    $message = "Enter a valid unit price.";
} elseif (filter_var($quantity, FILTER_VALIDATE_INT) === false || (int)$quantity < 0) {
    $message = "Enter a valid quantity.";
} elseif (filter_var($minimumStock, FILTER_VALIDATE_INT) === false || (int)$minimumStock < 0) {
    $message = "Enter a valid minimum stock amount.";
} elseif (filter_var($categoryId, FILTER_VALIDATE_INT) === false || (int)$categoryId < 1) {
    $message = "Select a valid category.";
}

if (isset($message)) {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => $message));
    exit();
}

$unitPrice = (float)$unitPrice;
$quantity = (int)$quantity;
$minimumStock = (int)$minimumStock;
$categoryId = (int)$categoryId;
$userId = (int)$_SESSION["user_id"];
$platformInput = strtoupper(trim($_POST["platform"] ?? "WEB"));
$platform = in_array($platformInput, array("MOBILE", "ANDROID"), true) ? "MOBILE" : "WEB";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$transactionStarted = false;

try {
    mysqli_begin_transaction($conn);
    $transactionStarted = true;

    $product = mysqli_prepare(
        $conn,
        "INSERT INTO products
         (sku, name, description, unit_price, quantity, min_stock_threshold, image_path, category_id, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())"
    );
    mysqli_stmt_bind_param($product, "sssdiisi", $sku, $name, $description, $unitPrice, $quantity, $minimumStock, $imagePath, $categoryId);
    mysqli_stmt_execute($product);
    $productId = mysqli_insert_id($conn);
    mysqli_stmt_close($product);

    // Keep the initial stock history entry in the same transaction as the product.
    $log = mysqli_prepare(
        $conn,
        "INSERT INTO stock_logs (product_id, user_id, action_type, quantity_change, platform)
         VALUES (?, ?, 'CREATED', ?, ?)"
    );
    mysqli_stmt_bind_param($log, "iiis", $productId, $userId, $quantity, $platform);
    mysqli_stmt_execute($log);
    mysqli_stmt_close($log);

    mysqli_commit($conn);
    echo json_encode(array(
        "status" => "success",
        "message" => "Product added successfully.",
        "product_id" => $productId
    ));
} catch (mysqli_sql_exception $error) {
    if ($transactionStarted) {
        mysqli_rollback($conn);
    }

    error_log($error->getMessage());
    http_response_code($error->getCode() === 1062 ? 409 : 500);
    $message = $error->getCode() === 1062
        ? "That SKU is already in use."
        : "Could not add the product.";
    echo json_encode(array("status" => "error", "message" => $message));
}
?>
