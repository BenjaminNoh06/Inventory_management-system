<?php
header("Content-Type: application/json");
include_once "../core/connection.php";

$productId = $_POST["id"] ?? "";

// Reject invalid product IDs and requests without an uploaded image.
if (!filter_var($productId, FILTER_VALIDATE_INT) || (int)$productId < 1) {
    echo json_encode(["status" => "error", "message" => "Invalid product ID."]);
    exit();
}

if (!isset($_FILES["image"])) {
    echo json_encode(["status" => "error", "message" => "No image was selected."]);
    exit();
}

$uploadDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR;

// Create the upload folder on first use.
if (!is_dir($uploadDirectory)) {
    mkdir($uploadDirectory, 0755, true);
}

$fileName = $_FILES["image"]["name"];
$fileTmp = $_FILES["image"]["tmp_name"];
$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
$allowedExtensions = ["jpg", "jpeg", "png", "gif", "webp"];

// Only accept image formats supported by the inventory UI.
if (!in_array($extension, $allowedExtensions)) {
    echo json_encode(["status" => "error", "message" => "Please select an image file."]);
    exit();
}

$newName = time() . "_" . rand(1000, 9999) . "." . $extension;
$targetFile = $uploadDirectory . $newName;
$imagePath = "uploads/" . $newName;

// Move the uploaded file before storing its relative path in the product row.
if (!move_uploaded_file($fileTmp, $targetFile)) {
    echo json_encode(["status" => "error", "message" => "Could not upload the image."]);
    exit();
}

$productId = (int)$productId;
$imagePath = mysqli_real_escape_string($conn, $imagePath);
$sql = "UPDATE products SET image_path = '$imagePath', updated_at = NOW() WHERE id = $productId AND archived_at IS NULL";

if (mysqli_query($conn, $sql)) {
    echo json_encode([
        "status" => "success",
        "message" => "Picture updated successfully.",
        "image_path" => $imagePath
    ]);
} else {
    echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
}
