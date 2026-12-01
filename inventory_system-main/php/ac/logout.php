<?php
include_once "../core/connection.php";
session_start();
$sessionId = session_id();

session_destroy();

$response = array("success" => true);
echo json_encode($response);
?>