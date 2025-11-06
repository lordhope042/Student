<?php
session_start();
header("Content-Type: application/json");

// ✅ Ensure user is logged in and is a student
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    echo json_encode(["success" => false, "message" => "Unauthorized access."]);
    exit;
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "student";

// ✅ Connect to database
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

$regno = $_SESSION['user']['regno'];
$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// ✅ Check inputs
if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    echo json_encode(["success" => false, "message" => "All fields are required."]);
    exit;
}
if ($new_password !== $confirm_password) {
    echo json_encode(["success" => false, "message" => "New passwords do not match."]);
    exit;
}

// ✅ Get current hashed password
$stmt = $conn->prepare("SELECT password FROM register WHERE regno=? LIMIT 1");
$stmt->bind_param("s", $regno);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Student not found."]);
    exit;
}

$row = $result->fetch_assoc();
$hashed_password = $row['password'];

// ✅ Verify current password
if (!password_verify($current_password, $hashed_password)) {
    echo json_encode(["success" => false, "message" => "Current password is incorrect."]);
    exit;
}

// ✅ Hash and update new password
$new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
$update = $conn->prepare("UPDATE register SET password=? WHERE regno=?");
$update->bind_param("ss", $new_hashed, $regno);

if ($update->execute()) {
    echo json_encode(["success" => true, "message" => "Password changed successfully!"]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to update password."]);
}

$stmt->close();
$update->close();
$conn->close();
?>

