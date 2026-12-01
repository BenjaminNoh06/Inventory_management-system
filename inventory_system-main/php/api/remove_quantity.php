<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";

function failRequest($httpStatus, $message, $rollback = false)
{
    global $conn;

    // Undo any unfinished stock changes before returning an error.
    if ($rollback) {
        mysqli_rollback($conn);
    }

    http_response_code($httpStatus);
    echo json_encode(array("status" => "error", "message" => $message));
    exit();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_id"])) {
    failRequest(401, "Please sign in first.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    failRequest(405, "Use POST to remove quantity.");
}

$productId = isset($_POST["id"]) ? $_POST["id"] : "";
$quantityToRemove = isset($_POST["quantity"]) ? $_POST["quantity"] : "";

// Require a valid product ID and a positive whole-number quantity.
if (filter_var($productId, FILTER_VALIDATE_INT) === false || (int)$productId < 1) {
    failRequest(400, "Invalid product ID.");
}

if (filter_var($quantityToRemove, FILTER_VALIDATE_INT) === false || (int)$quantityToRemove < 1) {
    failRequest(400, "Enter a quantity greater than zero.");
}

$productId = (int)$productId;
$quantityToRemove = (int)$quantityToRemove;
$userId = (int)$_SESSION["user_id"];

// Keep the stock update and its history entry atomic.
if (!mysqli_begin_transaction($conn)) {
    failRequest(500, mysqli_error($conn));
}

$productQuery = mysqli_prepare($conn, "SELECT quantity FROM products WHERE id = ? AND archived_at IS NULL FOR UPDATE");
if (!$productQuery) {
    failRequest(500, mysqli_error($conn), true);
}

mysqli_stmt_bind_param($productQuery, "i", $productId);
if (!mysqli_stmt_execute($productQuery)) {
    $message = mysqli_stmt_error($productQuery);
    mysqli_stmt_close($productQuery);
    failRequest(500, $message, true);
}

mysqli_stmt_bind_result($productQuery, $currentQuantity);
$productFound = mysqli_stmt_fetch($productQuery);
mysqli_stmt_close($productQuery);

if (!$productFound) {
    failRequest(404, "Product was not found.", true);
}

if ($quantityToRemove > (int)$currentQuantity) {
    failRequest(400, "Cannot remove more items than are in stock.", true);
}

// Reduce the product quantity only after confirming enough stock is available.
$update = mysqli_prepare($conn, "UPDATE products SET quantity = quantity - ?, updated_at = NOW() WHERE id = ? AND archived_at IS NULL");
if (!$update) {
    failRequest(500, mysqli_error($conn), true);
}

mysqli_stmt_bind_param($update, "ii", $quantityToRemove, $productId);
if (!mysqli_stmt_execute($update)) {
    $message = mysqli_stmt_error($update);
    mysqli_stmt_close($update);
    failRequest(500, $message, true);
}
mysqli_stmt_close($update);

$platformInput = isset($_POST["platform"]) ? strtoupper(trim($_POST["platform"])) : "WEB";
$platform = ($platformInput === "MOBILE" || $platformInput === "ANDROID") ? "MOBILE" : "WEB";
$quantityChange = -$quantityToRemove;

// Store stock removals as negative changes for the activity report.
$stockLog = mysqli_prepare(
    $conn,
    "INSERT INTO stock_logs (product_id, user_id, action_type, quantity_change, platform) VALUES (?, ?, 'STOCK_OUT', ?, ?)"
);
if (!$stockLog) {
    failRequest(500, mysqli_error($conn), true);
}

mysqli_stmt_bind_param($stockLog, "iiis", $productId, $userId, $quantityChange, $platform);
if (!mysqli_stmt_execute($stockLog)) {
    $message = mysqli_stmt_error($stockLog);
    mysqli_stmt_close($stockLog);
    failRequest(500, $message, true);
}
mysqli_stmt_close($stockLog);

if (!mysqli_commit($conn)) {
    failRequest(500, mysqli_error($conn), true);
}

// Report success only after the quantity and history row are committed.
echo json_encode(array("status" => "success", "message" => "Quantity removed successfully."));
?>