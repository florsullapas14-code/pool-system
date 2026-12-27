<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "mariden_db";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $check_in       = trim($_POST['check_in'] ?? '');
    $check_out      = trim($_POST['check_out'] ?? '');
    $guests         = trim($_POST['guests'] ?? '');
    $room_type      = trim($_POST['room_type'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');

    // 1. Pag-compute sa gidaghanon sa adlaw (nights)
    $in_date  = new DateTime($check_in);
    $out_date = new DateTime($check_out);
    $interval = $in_date->diff($out_date);
    $nights   = $interval->days;

    if ($nights <= 0) {
        echo "<script>
                alert('Error: Ang Check-out nga petsa kinahanglan labaw sa Check-in.'); 
                window.location.href='../booking.html';
              </script>";
        exit;
    }

    // 2. Pagbutang sa presyo kada adlaw base sa room type (base sa imong UI)
    $price_per_night = 0;
    switch ($room_type) {
        case 'Standard':
            $price_per_night = 1500.00;
            break;
        case 'Deluxe': // Twin A-Frame
            $price_per_night = 2500.00;
            break;
        case 'Family Suite':
            $price_per_night = 4000.00;
            break;
        case 'Cottage':
            $price_per_night = 500.00;
            break;
        default:
            $price_per_night = 1000.00;
    }

    // Kinatibuk-ang bayronon
    $total_price = $price_per_night * $nights;

    // 3. I-save sa Database
    $sql = "INSERT INTO bookings (check_in, check_out, guests, room_type, payment_method, total_price) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        die("SQL Prepare Error: " . $conn->error);
    }
    
    $stmt->bind_param("ssissd", $check_in, $check_out, $guests, $room_type, $payment_method, $total_price);
    
    if ($stmt->execute()) {
        echo "<script>
                alert('Booking successfully! Total Bayronon: ₱" . number_format($total_price, 2) . "'); 
                window.location.href='../home.html';
              </script>";
    } else {
        echo "<script>
                alert('Error: " . $stmt->error . "'); 
                window.location.href='../booking.html';
              </script>";
    }

    $stmt->close();
    $conn->close();
} else {
    echo "Direct access not allowed.";
}
?>