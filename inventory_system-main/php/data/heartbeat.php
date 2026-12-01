<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";

$response = array();

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    $response["status"] = "error";
    $response["message"] = "Please sign in first.";
    echo json_encode($response);
    exit();
}

$sql = "INSERT INTO active_users (session_id, user_id, full_name, role, last_seen)
        VALUES (?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
        user_id = VALUES(user_id),
        full_name = VALUES(full_name),
        role = VALUES(role),
        last_seen = NOW()";

// Update the user's last-seen time, or add them if this is their first visit.
$statement = mysqli_prepare($conn, $sql);
if ($statement === false) {
    http_response_code(500);
    $response["status"] = "error";
    $response["message"] = mysqli_error($conn);
    echo json_encode($response);
    exit();
}

$sessionId = session_id();
$userId = (int)$_SESSION["user_id"];
$fullName = $_SESSION["fname"] ?? "";
$role = $_SESSION["role"] ?? "";
mysqli_stmt_bind_param($statement, "siss", $sessionId, $userId, $fullName, $role);

if (!mysqli_stmt_execute($statement)) {
    http_response_code(500);
    $response["status"] = "error";
    $response["message"] = mysqli_stmt_error($statement);
} else {
    $response["status"] = "success";
}

mysqli_stmt_close($statement);
echo json_encode($response);
