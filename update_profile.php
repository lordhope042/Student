<?php
session_start();
header("Content-Type: application/json");

// ✅ Ensure user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    echo json_encode(["success" => false, "message" => "Unauthorized access."]);
    exit;
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "student";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

$regno = $_SESSION['user']['regno'];
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$level = trim($_POST['level'] ?? '');
$department = trim($_POST['department'] ?? '');

if (empty($name) || empty($email) || empty($level) || empty($department)) {
    echo json_encode(["success" => false, "message" => "All fields are required."]);
    exit;
}

$stmt = $conn->prepare("UPDATE register SET name=?, email=?, level=?, department=? WHERE regno=?");
$stmt->bind_param("sssss", $name, $email, $level, $department, $regno);

if ($stmt->execute()) {
    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['email'] = $email;
    $_SESSION['user']['level'] = $level;
    $_SESSION['user']['department'] = $department;

    echo json_encode([
        "success" => true,
        "message" => "Profile updated successfully!",
        "updated" => [
            "name" => htmlspecialchars($name),
            "email" => htmlspecialchars($email),
            "level" => htmlspecialchars($level),
            "department" => htmlspecialchars($department)
        ]
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to update profile."]);
}

$stmt->close();
$conn->close();
?>

