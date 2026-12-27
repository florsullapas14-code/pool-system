<?php
session_start();
echo "<pre>";
echo "Session Role: '" . ($_SESSION['role'] ?? 'NOT SET') . "'<br>";
echo "Session Username: " . ($_SESSION['username'] ?? 'NOT SET') . "<br>";
echo "</pre>";
echo "<a href='logout.php'>Logout</a>";
?>
