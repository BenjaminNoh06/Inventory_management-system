<?php
header("Content-Type: application/json");
require_once "../core/connection.php";
require_once "../core/admin_tools.php";

requireAdmin();

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit();
}

$id = $_POST["id"] ?? 0;

if ($id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid product ID"]);
    exit();
}

// Soft delete the product so we don't break stock_logs
$sql = "UPDATE products SET archived_at = NOW() WHERE id = ? AND archived_at IS NULL";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        echo json_encode(["status" => "success", "message" => "Product archived"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Product not found"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Database error"]);
}

mysqli_stmt_close($stmt);
?>