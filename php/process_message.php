<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "mariden_db";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    $sql = "INSERT INTO messages (name, email, message) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        die("SQL Prepare Error: " . $conn->error);
    }
    
    $stmt->bind_param("sss", $name, $email, $message);
    
    if ($stmt->execute()) {
        echo "<script>
                alert('Message sent successfully!'); 
                window.location.href='../support.html';
              </script>";
    } else {
        echo "<script>
                alert('Error: " . $stmt->error . "'); 
                window.location.href='../support.html';
              </script>";
    }

    $stmt->close();
    $conn->close();
} else {
    echo "Direct access not allowed.";
}
?>