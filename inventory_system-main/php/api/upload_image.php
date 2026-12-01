<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../core/connection.php";
require_once __DIR__ . '/../core/admin_tools.php';

requireAdmin();

$response = array();
$uploadFolder = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR;

if (!is_dir($uploadFolder)) {
    if (!mkdir($uploadFolder, 0755, true)) {
        http_response_code(500);
        echo json_encode(array("status" => "error", "message" => "Could not make the uploads folder."));
        exit();
    }
}

if (isset($_FILES["image"])) {
    if ($_FILES["image"]["error"] != UPLOAD_ERR_OK) {
        http_response_code(400);

        if ($_FILES["image"]["error"] == UPLOAD_ERR_INI_SIZE || $_FILES["image"]["error"] == UPLOAD_ERR_FORM_SIZE) {
            $message = "The image file is too large.";
        } elseif ($_FILES["image"]["error"] == UPLOAD_ERR_NO_FILE) {
            $message = "Please select an image.";
        } else {
            $message = "The image could not be uploaded.";
        }

        echo json_encode(array("status" => "error", "message" => $message));
        exit();
    }

    $fileName = $_FILES["image"]["name"];
    $temporaryFile = $_FILES["image"]["tmp_name"];

    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowedExtensions = array("jpg", "jpeg", "png", "gif", "webp");

    if (!in_array($extension, $allowedExtensions)) {
        http_response_code(400);
        echo json_encode(array("status" => "error", "message" => "Please upload an image file."));
        exit();
    }

    $newFileName = time() . "_" . rand(1000, 9999) . "." . $extension;
    $saveLocation = $uploadFolder . $newFileName;
    $imagePath = "uploads/" . $newFileName;

    if (move_uploaded_file($temporaryFile, $saveLocation)) {
        $response["status"] = "success";
        $response["message"] = "Image uploaded successfully";
        $response["image_path"] = $imagePath;
    } else {
        http_response_code(500);
        $response["status"] = "error";
        $response["message"] = "Image not uploaded";
    }
} else {
    http_response_code(400);
    $response["status"] = "error";
    $response["message"] = "Please select an image.";
}

echo json_encode($response);