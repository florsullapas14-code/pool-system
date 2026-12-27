<?php
session_start();
header('Content-Type: application/json');

if (isset($_SESSION['role']) && $_SESSION['role'] === 'Staff') {
    echo json_encode([
        'logged_in' => true,
        'username' => $_SESSION['username'] ?? 'Admin'
    ]);
} else {
    echo json_encode(['logged_in' => false]);
}
?>