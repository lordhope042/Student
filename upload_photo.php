<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']['regno'])) {
    echo "<script>alert('Session expired. Please log in.'); window.location='login.php';</script>";
    exit;
}

$regno = $_SESSION['user']['regno'];

// Database connection
$conn = new mysqli("localhost", "root", "", "student");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if a file was uploaded
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {

    // Get file content
    $photo = file_get_contents($_FILES['photo']['tmp_name']);

    // Prepare statement
    $stmt = $conn->prepare("UPDATE register SET photo=? WHERE regno=?");
    $stmt->bind_param("ss", $photo, $regno);

    if ($stmt->execute()) {
        // Update session photo if needed
        $_SESSION['user']['photo'] = $photo;

        echo "<script>alert('Photo uploaded successfully!'); window.location='student-dashboard.php';</script>";
    } else {
        echo "<script>alert('Error uploading photo!'); window.history.back();</script>";
    }

    $stmt->close();
} else {
    echo "<script>alert('No photo selected or upload error!'); window.history.back();</script>";
}

$conn->close();
?>
