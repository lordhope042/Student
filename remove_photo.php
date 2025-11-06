<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']['regno'])) {
    echo "<script>alert('Session expired. Please log in.'); window.location='login.php';</script>";
    exit;
}

$regno = $_SESSION['user']['regno'];
$conn = new mysqli("localhost","root","","student");
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

// Update photo column to NULL
$stmt = $conn->prepare("UPDATE register SET photo=NULL WHERE regno=?");
if(!$stmt){
    die("Prepare failed: ".$conn->error);
}
$stmt->bind_param("s",$regno);
if(!$stmt->execute()){
    die("Execute failed: ".$stmt->error);
}
$stmt->close();
$conn->close();

// Remove photo from session
if(isset($_SESSION['user']['photo'])){
    unset($_SESSION['user']['photo']);
}

// Redirect back to dashboard
header("Location: student-dashboard.php");
exit;
?>
