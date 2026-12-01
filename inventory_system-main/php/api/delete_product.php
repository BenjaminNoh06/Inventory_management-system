<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";
require_once __DIR__ . "/../core/admin_tools.php";

// Archiving is an administrator-only action.
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Use POST to archive a product."]);
    exit();
}

$productId = $_POST["id"] ?? "";
if (filter_var($productId, FILTER_VALIDATE_INT) === false || (int)$productId < 1) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "A valid product ID is required."]);
    exit();
}

$productId = (int)$productId;
try {
    // Keep the product row so stock_logs can continue referencing its history.
    $statement = mysqli_prepare($conn, "UPDATE products SET archived_at = CURRENT_TIMESTAMP WHERE id = ? AND archived_at IS NULL");

    if (!$statement) {
        throw new RuntimeException(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($statement, "i", $productId);

    if (!mysqli_stmt_execute($statement)) {
        throw new RuntimeException(mysqli_stmt_error($statement));
    }

    if (mysqli_stmt_affected_rows($statement) === 0) {
        // A missing or already archived product is not an active inventory item.
        mysqli_stmt_close($statement);
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Product was not found."]);
        exit();
    }

    mysqli_stmt_close($statement);
    echo json_encode(["status" => "success", "message" => "Product archived."]);
} catch (Throwable $error) {
    // Return database failures as JSON instead of an HTML fatal-error page.
    if (isset($statement) && $statement instanceof mysqli_stmt) {
        mysqli_stmt_close($statement);
    }

    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $error->getMessage()]);
}
