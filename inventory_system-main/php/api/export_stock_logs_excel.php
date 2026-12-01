<?php
// Load the database connection, admin check, and spreadsheet library.
require_once "../core/connection.php";
require_once "../core/admin_tools.php";
require_once "../../vendor/autoload.php";

// Import the classes used to build and write the Excel workbook.
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Only administrators can download the inventory export.
requireAdmin();

// Retrieve inventory and its category name.
// LEFT JOIN keeps products in the export even if their category is missing.
$sql = "SELECT p.sku, p.name, c.name AS category_name, p.unit_price, p.quantity, p.min_stock_threshold
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        ORDER BY p.name ASC";
$result = mysqli_query($conn, $sql);

// Stop if the database query fails instead of producing an incomplete workbook.
if (!$result) {
    die("Error loading inventory: " . mysqli_error($conn));
}

// Create the workbook and name its first worksheet.
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Inventory");

// Add the column titles used by the inventory report.
$sheet->setCellValue("A1", "SKU");
$sheet->setCellValue("B1", "Product Name");
$sheet->setCellValue("C1", "Category");
$sheet->setCellValue("D1", "Unit Price");
$sheet->setCellValue("E1", "Quantity");
$sheet->setCellValue("F1", "Min Threshold");
$sheet->setCellValue("G1", "Status");
$sheet->setCellValue("H1", "Total Value");

// Style the header row with bold white text on the report's red background.
$sheet->getStyle("A1:H1")->applyFromArray([
    "font" => [
        "bold" => true,
        "color" => ["rgb" => "FFFFFF"]
    ],
    "fill" => [
        "fillType" => "solid",
        "startColor" => ["rgb" => "E94D58"]
    ]
]);

// Start product data below the header.
$rowNum = 2;

while ($row = mysqli_fetch_assoc($result)) {
    // Products without a matching category are labeled clearly in the export.
    $category = $row["category_name"] ? $row["category_name"] : "Uncategorized";

    // Copy the database values into the corresponding report columns.
    $sheet->setCellValue("A" . $rowNum, $row["sku"]);
    $sheet->setCellValue("B" . $rowNum, $row["name"]);
    $sheet->setCellValue("C" . $rowNum, $category);
    $sheet->setCellValue("D" . $rowNum, $row["unit_price"]);
    $sheet->setCellValue("E" . $rowNum, $row["quantity"]);
    $sheet->setCellValue("F" . $rowNum, $row["min_stock_threshold"]);

    // Calculate stock status and total inventory value with spreadsheet formulas.
    $sheet->setCellValue("G" . $rowNum, '=IF(E' . $rowNum . '<F' . $rowNum . ', "LOW STOCK", "OK")');
    $sheet->setCellValue("H" . $rowNum, "=D" . $rowNum . "*E" . $rowNum);

    // Move to the next worksheet row for the next product.
    $rowNum++;
}

// Leave one blank row after the products, then add totals when there is data.
$lastRow = $rowNum - 1;
$totalRow = $rowNum + 1;

if ($lastRow >= 2) {
    // Sum the quantities and calculated item values across all product rows.
    $sheet->setCellValue("D" . $totalRow, "Total Quantity");
    $sheet->setCellValue("E" . $totalRow, "=SUM(E2:E" . $lastRow . ")");
    $sheet->setCellValue("G" . $totalRow, "Grand Total Valuation");
    $sheet->setCellValue("H" . $totalRow, "=SUM(H2:H" . $lastRow . ")");
    $sheet->getStyle("D" . $totalRow . ":H" . $totalRow)->getFont()->setBold(true);
}

// Display unit prices and calculated values as dollars with two decimal places.
$sheet->getStyle("D2:D" . $totalRow)->getNumberFormat()->setFormatCode("$#,##0.00");
$sheet->getStyle("H2:H" . $totalRow)->getNumberFormat()->setFormatCode("$#,##0.00");

// Size each column to fit its contents.
foreach (range("A", "H") as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Send download headers and stream the generated workbook to the browser.
header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
header('Content-Disposition: attachment; filename="inventory.xlsx"');

$writer = new Xlsx($spreadsheet);
$writer->save("php://output");
?>