<?php
include_once "../core/connection.php";

$response = array();
// The inventory grid displays active products with their category names.
$sql = "SELECT p.id, p.sku, p.name, p.description, p.unit_price, p.quantity,
               p.min_stock_threshold, p.image_path, p.category_id,
               c.name AS category_name, p.updated_at
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.archived_at IS NULL
        ORDER BY p.id ASC";

$result = mysqli_query($conn, $sql);

// Return rows in the shape expected by the inventory-card renderer.
if ($result) {
    $response["status"] = 1;
    $response["message"] = "Table fetched successfully";
    $response["data"] = mysqli_fetch_all($result, MYSQLI_ASSOC);
} else {
    $response["status"] = 0;
}

echo json_encode($response);
?>