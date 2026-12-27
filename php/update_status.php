<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Staff') {
    header("Location: ../login.html");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id'], $_POST['status'])) {
    $id     = intval($_POST['id']);
    $status = $_POST['status'];

    $allowed = ['Pending', 'Confirmed', 'Checked-out', 'Cancelled'];
    if (in_array($status, $allowed)) {
        $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        $stmt->close();
    }
}

header("Location: ../dashboard.php");
exit();
?>