<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";
require_once __DIR__ . "/../core/admin_tools.php";

requireAdmin();

$sql = "SELECT sl.product_id,
               COALESCE(p.name, CONCAT('Product #', sl.product_id)) AS product_name,
               sl.user_id,
               COALESCE(u.full_name, CONCAT('User #', sl.user_id)) AS added_by,
               CASE
                   WHEN sl.action_type = 'STOCK_OUT' THEN -ABS(sl.quantity_change)
                   ELSE sl.quantity_change
               END AS quantity_change,
               sl.platform,
               sl.action_type,
               sl.created_at
        FROM stock_logs sl
        LEFT JOIN products p ON p.id = sl.product_id
        LEFT JOIN users u ON u.id = sl.user_id
        WHERE sl.action_type IN ('CREATED', 'STOCK_IN', 'STOCK_OUT')
        ORDER BY sl.created_at DESC";

$stockLogs = mysqli_query($conn, $sql);

$onlineSql = "SELECT user_id, full_name, role, MAX(last_seen) AS last_seen
              FROM active_users
              WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
              GROUP BY user_id, full_name, role
              ORDER BY full_name";

$onlineUsers = mysqli_query($conn, $onlineSql);

if (!$stockLogs || !$onlineUsers) {
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => mysqli_error($conn)));
    exit();
}

echo json_encode(array(
    "status" => "success",
    "stock_logs" => mysqli_fetch_all($stockLogs, MYSQLI_ASSOC),
    "online_users" => mysqli_fetch_all($onlineUsers, MYSQLI_ASSOC)
));
