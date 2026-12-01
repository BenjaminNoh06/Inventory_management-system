<?php
include_once "../core/connection.php";

$response = array();
session_start();

if (isset($_SESSION["user_id"])) {
    $response["success"] = true;
    $response["id"] = $_SESSION["user_id"];
    $response["user"] = $_SESSION["user"];
    $response["full_name"] = $_SESSION["fname"];
    $response["role"] = $_SESSION["role"];
} else {
    $response["success"] = false;
}

echo json_encode($response);
?>