<?php
header("Content-Type: application/json");
include_once "../core/connection.php";
include_once "../core/admin_tools.php";

// Restrict account creation to administrators.
requireAdmin();

// Only accept form submissions; all responses below are returned as JSON.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(array("status" => "error", "message" => "Use POST to add a user."));
    exit();
}

$response = array();

// Read and validate the account fields before writing to the database.
if (isset($_POST["name"]) && isset($_POST["email"]) && isset($_POST["password"]) && isset($_POST["role"])) {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $role = strtolower(trim($_POST["role"]));

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
        http_response_code(400);
        $response = array("status" => "error", "message" => "Enter a name, valid email, and password.");
    } elseif ($role !== "admin" && $role !== "staff") {
        http_response_code(400);
        $response = array("status" => "error", "message" => "Role must be admin or staff.");
    } else {
        // Keep new accounts compatible with the existing MD5-based login check.
        $password = md5($password);
        // Bind user-provided values so names and emails cannot alter the SQL.
        $sql = "INSERT INTO users (full_name, email, password_hash, role, created_at, images)
                VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, '')";
        $statement = mysqli_prepare($conn, $sql);

        if ($statement) {
            mysqli_stmt_bind_param($statement, "ssss", $name, $email, $password, $role);

            if (mysqli_stmt_execute($statement)) {
                // Return the new account ID so the client can identify the created user.
                $response = array(
                    "status" => "success",
                    "message" => "User added successfully.",
                    "user_id" => mysqli_insert_id($conn)
                );
                http_response_code(201);
            } elseif (mysqli_stmt_errno($statement) === 1062) {
                // The users table has a unique key for email addresses.
                http_response_code(409);
                $response = array("status" => "error", "message" => "A user with that email already exists.");
            } else {
                http_response_code(500);
                $response = array("status" => "error", "message" => mysqli_stmt_error($statement));
            }

            mysqli_stmt_close($statement);
        } else {
            http_response_code(500);
            $response = array("status" => "error", "message" => mysqli_error($conn));
        }
    }
} else {
    http_response_code(400);
    $response = array("status" => "error", "message" => "Name, email, password, and role are required.");
}

echo json_encode($response);
?>
