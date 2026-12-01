<?php


function requireAdmin()
{
    session_start();

    if (!isset($_SESSION["user_id"])) {
        http_response_code(401);
        echo json_encode(array("status" => "error", "message" => "Please sign in first."));
        exit;
    }

    if (strtolower($_SESSION["role"]) != "admin") {
        http_response_code(403);
        echo json_encode(array("status" => "error", "message" => "Admin access is required."));
        exit;
    }
}
