<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(array("status" => "error", "message" => "Please sign in first."));
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(array("status" => "error", "message" => "Use POST to add quantity."));
    exit();
}

$productId = isset($_POST["id"]) ? $_POST["id"] : "";
$quantityToAdd = isset($_POST["quantity"]) ? $_POST["quantity"] : "";

// Require a real product ID and a positive whole-number quantity.
if (filter_var($productId, FILTER_VALIDATE_INT) === false || (int)$productId < 1) {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => "Invalid product ID."));
    exit();
}

if (filter_var($quantityToAdd, FILTER_VALIDATE_INT) === false || (int)$quantityToAdd < 1) {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => "Enter a quantity greater than zero."));
    exit();
}

$productId = (int)$productId;
$quantityToAdd = (int)$quantityToAdd;
$userId = (int)$_SESSION["user_id"];

// Keep the stock update and its history entry in one transaction.
mysqli_begin_transaction($conn);

// Lock the active product row so simultaneous updates cannot race.
$productQuery = mysqli_prepare($conn, "SELECT id FROM products WHERE id = ? AND archived_at IS NULL FOR UPDATE");
if (!$productQuery) {
    mysqli_rollback($conn);
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => mysqli_error($conn)));
    exit();
}

mysqli_stmt_bind_param($productQuery, "i", $productId);
if (!mysqli_stmt_execute($productQuery)) {
    $message = mysqli_stmt_error($productQuery);
    mysqli_stmt_close($productQuery);
    mysqli_rollback($conn);
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => $message));
    exit();
}

mysqli_stmt_bind_result($productQuery, $foundProductId);
$productFound = mysqli_stmt_fetch($productQuery);
mysqli_stmt_close($productQuery);

if (!$productFound) {
    mysqli_rollback($conn);
    http_response_code(404);
    echo json_encode(array("status" => "error", "message" => "Product was not found."));
    exit();
}

$update = mysqli_prepare($conn, "UPDATE products SET quantity = quantity + ?, updated_at = NOW() WHERE id = ? AND archived_at IS NULL");
if (!$update) {
    mysqli_rollback($conn);
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => mysqli_error($conn)));
    exit();
}

mysqli_stmt_bind_param($update, "ii", $quantityToAdd, $productId);
if (!mysqli_stmt_execute($update)) {
    $message = mysqli_stmt_error($update);
    mysqli_stmt_close($update);
    mysqli_rollback($conn);
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => $message));
    exit();
}
mysqli_stmt_close($update);

// Normalize the reported platform to the values allowed by stock_logs.
$platformInput = isset($_POST["platform"]) ? strtoupper(trim($_POST["platform"])) : "WEB";
$platform = ($platformInput === "MOBILE" || $platformInput === "ANDROID") ? "MOBILE" : "WEB";

// Record who added the stock and how much was added.
$stockLog = mysqli_prepare(
    $conn,
    "INSERT INTO stock_logs (product_id, user_id, action_type, quantity_change, platform) VALUES (?, ?, 'STOCK_IN', ?, ?)"
);
if (!$stockLog) {
    mysqli_rollback($conn);
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => mysqli_error($conn)));
    exit();
}

mysqli_stmt_bind_param($stockLog, "iiis", $productId, $userId, $quantityToAdd, $platform);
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

// Return success only after both database changes have committed.
echo json_encode(array("status" => "success", "message" => "Quantity added successfully."));
?>
