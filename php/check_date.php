<?php
require_once "db_connect.php";
header('Content-Type: application/json');

$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';
$room_type = $_GET['room_type'] ?? '';

if (!$check_in || !$check_out || !$room_type) {
  echo json_encode(['available' => false]);
  exit;
}

// Check for overlapping bookings
$sql = "SELECT * FROM bookings WHERE room_type = ? 
        AND NOT (check_out <= ? OR check_in >= ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $room_type, $check_in, $check_out);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
  echo json_encode(['available' => false]);
} else {
  echo json_encode(['available' => true]);
}

$stmt->close();
$conn->close();
?>
