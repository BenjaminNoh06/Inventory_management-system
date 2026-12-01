<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";
require_once __DIR__ . "/../core/admin_tools.php";

// Category management is available to administrators only.
requireAdmin();

// Create categories only through POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(array("status" => "error", "message" => "Use POST to add a category."));
    exit();
}

$name = isset($_POST["name"]) ? trim($_POST["name"]) : "";
$description = isset($_POST["description"]) ? trim($_POST["description"]) : "";

// The category name is required; its description may be left blank.
if ($name === "") {
    http_response_code(400);
    echo json_encode(array("status" => "error", "message" => "Category name is required."));
    exit();
}

// Use parameters so submitted category text is treated as data, not SQL.
$statement = mysqli_prepare($conn, "INSERT INTO categories (name, description) VALUES (?, ?)");
if (!$statement) {
    http_response_code(500);
    echo json_encode(array("status" => "error", "message" => mysqli_error($conn)));
    exit();
}

mysqli_stmt_bind_param($statement, "ss", $name, $description);

try {
    $saved = mysqli_stmt_execute($statement);
} catch (mysqli_sql_exception $error) {
    mysqli_stmt_close($statement);
    // Category names are unique, so report duplicates as a conflict.
    http_response_code($error->getCode() === 1062 ? 409 : 500);
    $message = $error->getCode() === 1062
        ? "A category with that name already exists."
        : $error->getMessage();
    echo json_encode(array("status" => "error", "message" => $message));
    exit();
}

// Handle database errors when mysqli is configured to return false.
if (!$saved) {
    $message = mysqli_stmt_error($statement);
    $errorNumber = mysqli_stmt_errno($statement);
    mysqli_stmt_close($statement);
    http_response_code($errorNumber === 1062 ? 409 : 500);
    echo json_encode(array(
        "status" => "error",
        "message" => $errorNumber === 1062 ? "A category with that name already exists." : $message
    ));
    exit();
}

// Return the inserted ID so the category can be selected in the product form.
$categoryId = mysqli_insert_id($conn);
mysqli_stmt_close($statement);

http_response_code(201);
echo json_encode(array(
    "status" => "success",
    "message" => "Category added successfully.",
    "category_id" => $categoryId
));
?>
