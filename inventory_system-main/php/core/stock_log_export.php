<?php
function getStockLogsForExport($conn)
{
    $sql = "SELECT sl.product_id,
                   COALESCE(p.name, CONCAT('Product #', sl.product_id)) AS product_name,
                   COALESCE(u.full_name, CONCAT('User #', sl.user_id)) AS added_by,
                   CASE WHEN sl.action_type = 'STOCK_OUT' THEN -ABS(sl.quantity_change)
                        ELSE sl.quantity_change END AS quantity_change,
                   sl.platform, sl.created_at
            FROM stock_logs sl
            LEFT JOIN products p ON p.id = sl.product_id
            LEFT JOIN users u ON u.id = sl.user_id
            WHERE sl.action_type IN ('CREATED', 'STOCK_IN', 'STOCK_OUT')
            ORDER BY sl.created_at DESC";

    $stockLogs = mysqli_query($conn, $sql);
    if (!$stockLogs) {
        http_response_code(500);
        header("Content-Type: text/plain; charset=UTF-8");
        echo "Could not retrieve stock logs: " . mysqli_error($conn);
        exit();
    }

    return $stockLogs;
}

function getStockLogExportHeaders()
{
    return array("Product", "Product ID", "Quantity change", "Added by", "Platform", "Date and time");
}
?>
