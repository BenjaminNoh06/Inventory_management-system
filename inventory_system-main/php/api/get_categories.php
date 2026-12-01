<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";
require_once __DIR__ . "/../core/admin_tools.php";

requireAdmin();

$sql = "SELECT id, name FROM categories ORDER BY name ASC";
$result = mysqli_query($conn, $sql);

if (!$result) {
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => "Could not load categories."));
    exit();
}

$categories = array();

while ($category = mysqli_fetch_assoc($result)) {
    $categories[] = $category;
}

echo json_encode(array("status" => "success", "data" => $categories));
?>
