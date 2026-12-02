<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";
require_once __DIR__ . "/../core/admin_tools.php";

requireAdmin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Use POST to delete a product."]);
    exit();
}

$productId = $_POST["id"] ?? "";
if (filter_var($productId, FILTER_VALIDATE_INT) === false || (int)$productId < 1) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "A valid product ID is required."]);
    exit();
}

$productId = (int)$productId;
$statement = null;

try {
    $statement = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
    if (!$statement) {
        throw new mysqli_sql_exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($statement, "i", $productId);
    if (!mysqli_stmt_execute($statement)) {
        throw new mysqli_sql_exception(mysqli_stmt_error($statement));
    }

    if (mysqli_stmt_affected_rows($statement) === 0) {
        mysqli_stmt_close($statement);
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Product was not found."]);
        exit();
    }

    mysqli_stmt_close($statement);
    echo json_encode(["status" => "success", "message" => "Product deleted."]);
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
    if ($statement instanceof mysqli_stmt) {
        mysqli_stmt_close($statement);
    }

    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Could not delete the product."]);
}
