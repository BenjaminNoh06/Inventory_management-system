<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";
require_once __DIR__ . "/../core/admin_tools.php";

// Only administrators can change product details.
requireAdmin();

// Product edits are submitted as form data using POST.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(array("status" => "error", "message" => "Use POST to update a product."));
    exit();
}

$productId = isset($_POST["id"]) ? $_POST["id"] : "";
$sku = isset($_POST["sku"]) ? trim($_POST["sku"]) : "";
$name = isset($_POST["name"]) ? trim($_POST["name"]) : "";
$description = isset($_POST["description"]) ? trim($_POST["description"]) : "";
$unitPrice = isset($_POST["unit_price"]) ? $_POST["unit_price"] : "";
$minimumStock = isset($_POST["min_stock_threshold"]) ? $_POST["min_stock_threshold"] : "";
$categoryId = isset($_POST["category_id"]) ? $_POST["category_id"] : "";

// Validate the product ID and required text fields before converting types.
if (filter_var($productId, FILTER_VALIDATE_INT) === false || (int)$productId < 1) {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => "Invalid product ID."));
    exit();
}

if ($sku === "" || $name === "") {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => "SKU and product name are required."));
    exit();
}

if (!is_numeric($unitPrice) || (float)$unitPrice < 0 || (float)$unitPrice > 99999999.99) {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => "Enter a valid unit price."));
    exit();
}

if (filter_var($minimumStock, FILTER_VALIDATE_INT) === false || (int)$minimumStock < 0) {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => "Enter a valid minimum stock amount."));
    exit();
}

if (filter_var($categoryId, FILTER_VALIDATE_INT) === false || (int)$categoryId < 1) {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => "Select a valid category."));
    exit();
}

$productId = (int)$productId;
$unitPrice = (float)$unitPrice;
$minimumStock = (int)$minimumStock;
$categoryId = (int)$categoryId;

// Confirm this is an active product; archived products are not editable.
$check = mysqli_prepare($conn, "SELECT id FROM products WHERE id = ? AND archived_at IS NULL");
if (!$check) {
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => mysqli_error($conn)));
    exit();
}

mysqli_stmt_bind_param($check, "i", $productId);

try {
    $checked = mysqli_stmt_execute($check);
} catch (mysqli_sql_exception $error) {
    mysqli_stmt_close($check);
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => $error->getMessage()));
    exit();
}

if (!$checked) {
    $message = mysqli_stmt_error($check);
    mysqli_stmt_close($check);
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => $message));
    exit();
}

mysqli_stmt_bind_result($check, $foundId);
$productFound = mysqli_stmt_fetch($check);
mysqli_stmt_close($check);

if (!$productFound) {
    http_response_code(404);
    echo json_encode(array("status" => "error", "message" => "Product was not found."));
    exit();
}

// Update editable details only; stock quantity remains controlled by stock actions.
$statement = mysqli_prepare(
    $conn,
    "UPDATE products
     SET sku = ?, name = ?, description = ?, unit_price = ?,
         min_stock_threshold = ?, category_id = ?, updated_at = NOW()
     WHERE id = ? AND archived_at IS NULL"
);

if (!$statement) {
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => mysqli_error($conn)));
    exit();
}

mysqli_stmt_bind_param(
    $statement,
    "sssdiii",
    $sku,
    $name,
    $description,
    $unitPrice,
    $minimumStock,
    $categoryId,
    $productId
);

try {
    $updated = mysqli_stmt_execute($statement);
} catch (mysqli_sql_exception $error) {
    mysqli_stmt_close($statement);
    // Return readable errors for duplicate SKUs and invalid categories.
    http_response_code($error->getCode() === 1062 ? 409 : 500);
    $message = $error->getCode() === 1062
        ? "That SKU is already in use."
        : ($error->getCode() === 1452 ? "Select a valid category." : $error->getMessage());
    echo json_encode(array("status" => "error", "message" => $message));
    exit();
}

if (!$updated) {
    $errorNumber = mysqli_stmt_errno($statement);
    $message = mysqli_stmt_error($statement);
    mysqli_stmt_close($statement);
    http_response_code($errorNumber === 1062 ? 409 : 500);
    echo json_encode(array(
        "status" => "error",
        "message" => $errorNumber === 1062 ? "That SKU is already in use." : $message
    ));
    exit();
}

mysqli_stmt_close($statement);
echo json_encode(array("status" => "success", "message" => "Product details updated."));
?>
