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

$productId = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);
$quantity = filter_var($_POST["quantity"] ?? "", FILTER_VALIDATE_INT);

if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => "Enter a valid product and quantity."));
    exit();
}

$userId = (int)$_SESSION["user_id"];
$platformInput = strtoupper(trim($_POST["platform"] ?? "WEB"));
$platform = in_array($platformInput, array("MOBILE", "ANDROID"), true) ? "MOBILE" : "WEB";
$transactionStarted = false;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    mysqli_begin_transaction($conn);
    $transactionStarted = true;

    $update = mysqli_prepare(
        $conn,
        "UPDATE products SET quantity = quantity + ?, updated_at = NOW()
         WHERE id = ? AND archived_at IS NULL"
    );
    mysqli_stmt_bind_param($update, "ii", $quantity, $productId);
    mysqli_stmt_execute($update);

    if (mysqli_stmt_affected_rows($update) === 0) {
        mysqli_rollback($conn);
        http_response_code(404);
        echo json_encode(array("status" => "error", "message" => "Product was not found."));
        exit();
    }
    mysqli_stmt_close($update);

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO stock_logs (product_id, user_id, action_type, quantity_change, platform)
         VALUES (?, ?, 'STOCK_IN', ?, ?)"
    );
    mysqli_stmt_bind_param($log, "iiis", $productId, $userId, $quantity, $platform);
    mysqli_stmt_execute($log);
    mysqli_stmt_close($log);

    mysqli_commit($conn);
    echo json_encode(array("status" => "success", "message" => "Quantity added successfully."));
} catch (mysqli_sql_exception $error) {
    if ($transactionStarted) {
        mysqli_rollback($conn);
    }

    error_log($error->getMessage());
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => "Could not add quantity."));
}
?>
