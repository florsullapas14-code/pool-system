<?php
// Database connection
require_once "db_connect.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Siguraduha nga naa ang gikinahanglan nga columns sa bookings table
if (isset($conn) && $conn instanceof mysqli) {
    $cols = [];
    $resCols = @$conn->query("SHOW COLUMNS FROM `bookings`");
    if ($resCols) {
        while ($c = $resCols->fetch_assoc()) {
            $cols[] = $c['Field'];
        }
    }
    if (!in_array('guest_name', $cols, true)) {
        @$conn->query("ALTER TABLE `bookings` ADD COLUMN `guest_name` VARCHAR(255) NULL AFTER `id`");
    }
    if (!in_array('room_type', $cols, true)) {
        @$conn->query("ALTER TABLE `bookings` ADD COLUMN `room_type` VARCHAR(255) NOT NULL DEFAULT '' AFTER `guests`");
    } else {
        @$conn->query("ALTER TABLE `bookings` MODIFY COLUMN `room_type` VARCHAR(255) NOT NULL DEFAULT ''");
    }
    if (!in_array('payment_method', $cols, true)) {
        @$conn->query("ALTER TABLE `bookings` ADD COLUMN `payment_method` VARCHAR(100) NOT NULL DEFAULT '' AFTER `room_type`");
    }
    if (!in_array('total_amount', $cols, true)) {
        @$conn->query("ALTER TABLE `bookings` ADD COLUMN `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `payment_method`");
    }
    if (!in_array('status', $cols, true)) {
        @$conn->query("ALTER TABLE `bookings` ADD COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Pending' AFTER `total_amount`");
    }
}

// 2. Kuhaon ang tinuod nga pangalan sa nag-login gikan sa SESSION o sa `users` table gamit ang user_id
$loggedInUserId = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
$loggedInName   = trim(
    $_SESSION['name']
    ?? $_SESSION['full_name']
    ?? $_SESSION['fullname']
    ?? $_SESSION['user_name']
    ?? $_SESSION['username']
    ?? ''
);

if ($loggedInName === '' && $loggedInUserId > 0 && isset($conn) && $conn instanceof mysqli) {
    $stmtUser = @$conn->prepare("SELECT * FROM `users` WHERE `id` = ? LIMIT 1");
    if (!$stmtUser) {
        $stmtUser = @$conn->prepare("SELECT * FROM `users` WHERE `user_id` = ? LIMIT 1");
    }
    if ($stmtUser) {
        $stmtUser->bind_param("i", $loggedInUserId);
        $stmtUser->execute();
        $resUser = $stmtUser->get_result();
        if ($resUser && $uRow = $resUser->fetch_assoc()) {
            $firstLast = trim(($uRow['first_name'] ?? '') . ' ' . ($uRow['last_name'] ?? ''));
            $loggedInName = trim(
                $uRow['full_name']
                ?? $uRow['fullname']
                ?? $uRow['name']
                ?? ($firstLast !== '' ? $firstLast : null)
                ?? $uRow['username']
                ?? $uRow['email']
                ?? ''
            );
            if ($loggedInName !== '') {
                $_SESSION['name'] = $loggedInName;
            }
        }
        $stmtUser->close();
    }
}

$prices = [
    "Standard Room (₱1,500/night)" => 1500,
    "Twin A-Frame (₱2,500/night)"    => 2500,
    "Family Suite (₱4,000/night)"   => 4000,
    "Large Cottage (₱1,500)"        => 1500,
    "Medium Cottage (₱1,000)"       => 1000,
    "Small Cottage (₱500)"          => 500,
    "Cottage Day Use (₱500)"        => 500,
    "Package A (₱4,000)"            => 4000,
    "Package B (₱5,000)"            => 5000,
    "Package C (₱10,000)"           => 10000
];

$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $check_in       = trim($_POST['check_in'] ?? '');
    $check_out      = trim($_POST['check_out'] ?? '');
    $guests         = trim($_POST['guests'] ?? '');
    $room_type      = trim($_POST['room_type'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');

    $customerName = $loggedInName !== '' ? $loggedInName : ('Guest (' . $guests . ')');

    if ($check_in && $check_out && $guests !== '' && $room_type && $payment_method) {
        $unitPrice = (float)($prices[$room_type] ?? 0);
        $d1 = strtotime($check_in);
        $d2 = strtotime($check_out);
        $nights = ($d1 && $d2 && $d2 > $d1) ? (int)ceil(($d2 - $d1) / 86400) : 1;
        $isDayUse = (stripos($room_type, 'Cottage') !== false || stripos($room_type, 'Package') !== false);
        $payAmount = $isDayUse ? $unitPrice : ($unitPrice * max(1, $nights));
        $payStatus = (strcasecmp($payment_method, 'On-site Payment') === 0) ? 'Pending' : 'Paid';
        $bookingStatus = 'Pending';
        $guestsInt = (int)$guests;
        $userIdParam = $loggedInUserId > 0 ? $loggedInUserId : null;

        $sql = "INSERT INTO `bookings` (`guest_name`, `user_id`, `check_in`, `check_out`, `guests`, `room_type`, `payment_method`, `total_amount`, `status`) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param(
                "sisssssds",
                $customerName,
                $userIdParam,
                $check_in,
                $check_out,
                $guestsInt,
                $room_type,
                $payment_method,
                $payAmount,
                $bookingStatus
            );

            if ($stmt->execute()) {
                $newBookingId = (int)$conn->insert_id;

                if ($newBookingId > 0 && $payAmount > 0) {
                    $stmtPay = @$conn->prepare(
                        "INSERT INTO `payments` (`booking_id`, `guest_name`, `method`, `amount`, `status`) VALUES (?, ?, ?, ?, ?)"
                    );
                    if ($stmtPay) {
                        $stmtPay->bind_param("issds", $newBookingId, $customerName, $payment_method, $payAmount, $payStatus);
                        $stmtPay->execute();
                        $stmtPay->close();
                    }
                }

                $message = "<div style='background:#e8f5e9; color:#2e7d32; padding:12px; border-radius:6px; margin-bottom:20px; text-align:center;'>✅ Booking saved successfully for <strong>" . htmlspecialchars($customerName) . "</strong>! We'll confirm your reservation shortly.</div>";
            } else {
                $message = "<div style='background:#ffe6e6; color:#c62828; padding:12px; border-radius:6px; margin-bottom:20px; text-align:center;'>❌ Error: " . htmlspecialchars($stmt->error ?: $conn->error) . "</div>";
            }
            $stmt->close();
        } else {
            $message = "<div style='background:#ffe6e6; color:#c62828; padding:12px; border-radius:6px; margin-bottom:20px; text-align:center;'>❌ Error: " . htmlspecialchars($conn->error) . "</div>";
        }
    } else {
        $message = "<div style='background:#fff6e0; color:#b8860b; padding:12px; border-radius:6px; margin-bottom:20px; text-align:center;'>⚠️ Please fill in all fields.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Bookings | Mariden Resort</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <style>
    *, *::before, *::after {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Roboto, sans-serif;
      background: #fefdf9;
      color: #2c2c2c;
      line-height: 1.6;
    }

    main {
      padding: 60px 20px 80px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .page-header {
      text-align: center;
      margin-bottom: 50px;
    }
    .page-header h1 {
      font-size: 36px;
      color: #2c2c2c;
      margin-bottom: 10px;
    }
    .page-header p {
      font-size: 16px;
      color: #777;
    }

    .booking-card {
      background: white;
      border-radius: 12px;
      padding: 40px;
      box-shadow: 0 4px 16px rgba(0,0,0,0.04);
      margin-bottom: 60px;
    }
    .booking-card h2 {
      font-size: 22px;
      margin-bottom: 25px;
      color: #2c2c2c;
      padding-bottom: 12px;
      border-bottom: 2px solid #f5f5f5;
    }
    .form-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 20px;
      margin-bottom: 25px;
    }
    .form-group label {
      display: block;
      font-size: 14px;
      color: #666;
      margin-bottom: 8px;
      font-weight: 500;
    }
    .form-group input,
    .form-group select {
      width: 100%;
      padding: 12px 16px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 15px;
    }
    .form-group input:focus,
    .form-group select:focus {
      outline: none;
      border-color: #d4a028;
    }

    .availability-status {
      padding: 14px 18px;
      border-radius: 8px;
      font-size: 15px;
      margin: 20px 0;
      display: none;
    }
    .availability-status.available {
      display: flex;
      align-items: center;
      gap: 10px;
      background: #e8f5e9;
      color: #2e7d32;
      border: 1px solid #a5d6a7;
    }
    .availability-status.booked {
      display: flex;
      align-items: center;
      gap: 10px;
      background: #ffebee;
      color: #c62828;
      border: 1px solid #ef9a9a;
    }

    .total-section {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 30px;
      padding-top: 25px;
      border-top: 1px solid #f0f0f0;
      flex-wrap: wrap;
      gap: 15px;
    }
    .total-price {
      font-size: 22px;
      font-weight: 700;
      color: #d4a028;
    }
    .btn-submit {
      background: #d4a028;
      color: white;
      border: none;
      padding: 14px 36px;
      font-size: 16px;
      font-weight: 600;
      border-radius: 8px;
      cursor: pointer;
      transition: background 0.3s ease;
    }
    .btn-submit:hover {
      background: #b8891f;
    }
    .btn-submit:disabled {
      background: #ccc;
      cursor: not-allowed;
    }

    .rooms-section h2 {
      text-align: center;
      font-size: 28px;
      margin-bottom: 40px;
      color: #2c2c2c;
    }
    .rooms-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
      gap: 25px;
    }
    .room-card {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
      transition: transform 0.3s ease;
    }
    .room-card:hover {
      transform: translateY(-4px);
    }
    .room-card img {
      width: 100%;
      height: 180px;
      object-fit: cover;
    }
    .room-card-body {
      padding: 20px;
    }
    .room-card-body h3 {
      font-size: 18px;
      margin-bottom: 8px;
      color: #2c2c2c;
    }
    .room-price {
      font-size: 20px;
      font-weight: 700;
      color: #d4a028;
      margin-bottom: 12px;
    }
    .room-card-body p {
      font-size: 14px;
      color: #666;
      line-height: 1.6;
    }

    .site-footer {
      width: 100%;
      background: #1a3d2f;
      color: #c8d3ce;
      padding: 50px 20px 30px;
    }
    .footer-inner {
      max-width: 1200px;
      margin: 0 auto;
      text-align: center;
    }
    .footer-inner h3 {
      color: #e2b578;
      font-size: 20px;
      margin-bottom: 10px;
    }
    .footer-inner p {
      font-size: 14px;
      margin-bottom: 20px;
    }
    .footer-bottom {
      border-top: 1px solid rgba(255,255,255,0.1);
      padding-top: 20px;
      font-size: 13px;
      color: #8fa39b;
    }

    @media (max-width: 768px) {
      .booking-card { padding: 25px; }
      .form-grid { grid-template-columns: 1fr; }
      .total-section { flex-direction: column; text-align: center; }
    }
  </style>
</head>
<body>
<nav>
  <a class="brand" href="index.php"><img src="../img/logo.png" alt="Mariden Resort Logo" onerror="this.style.display='none'"> Mariden Resort</a>
  <a href="index.php">Home</a>
  <a href="booking.php" aria-current="page">Bookings</a>
  <a href="services.php">Services</a>
  <a href="amenities.php">Amenities</a>
  <a href="calendar.php">Calendar</a>
  <a href="support.php">Support</a>
</nav>

<main>
  <div class="page-header">
    <h1>Book Your Stay</h1>
    <p>
      Choose your dates, pick your room, and get ready for a memorable getaway
      <?php if ($loggedInName !== ''): ?>
        <br><strong>Logged in as: <?php echo htmlspecialchars($loggedInName); ?></strong>
      <?php endif; ?>
    </p>
  </div>

  <?php if ($message) echo $message; ?>

  <div class="booking-card">
    <h2><i class="fas fa-calendar-check"></i> Reservation Details</h2>
    
    <form method="POST" id="bookingForm">
      <div class="form-grid">
        <div class="form-group">
          <label for="check_in"><i class="far fa-calendar-alt"></i> Check-in Date</label>
          <input type="date" name="check_in" id="check_in" required onchange="checkAvailability()">
        </div>
        <div class="form-group">
          <label for="check_out"><i class="far fa-calendar-check"></i> Check-out Date</label>
          <input type="date" name="check_out" id="check_out" required onchange="checkAvailability()">
        </div>
        <div class="form-group">
          <label for="guests"><i class="fas fa-users"></i> Number of Guests</label>
          <select name="guests" id="guests" required>
            <option value="1">1 Guest</option>
            <option value="2" selected>2 Guests</option>
            <option value="3">3 Guests</option>
            <option value="4">4 Guests</option>
            <option value="5+15">5+15 Guests</option>
            <option value="20-30">20-30 Guests</option>
            <option value="50-60">50-60 Guests</option>
          </select>
        </div>
        <div class="form-group">
          <label for="room_type"><i class="fas fa-bed"></i> Room / Package</label>
          <select name="room_type" id="room_type" required onchange="checkAvailability()">
            <option value="Standard Room (₱1,500/night)" selected>Standard Room — ₱1,500/night</option>
            <option value="Twin A-Frame (₱2,500/night)">Twin A-Frame — ₱2,500/night</option>
            <option value="Family Suite (₱4,000/night)">Family Suite — ₱4,000/night</option>
            <option value="Large Cottage (₱1,500)">Large Cottage — ₱1,500 (50-60 pax)</option>
            <option value="Medium Cottage (₱1,000)">Medium Cottage — ₱1,000 (20-30 pax)</option>
            <option value="Small Cottage (₱500)">Small Cottage — ₱500 (10-15 pax)</option>
            <option value="Cottage Day Use (₱500)">Cottage Day Use — ₱500</option>
            <option value="Package A (₱4,000)">Package A — ₱4,000 (20-30 pax)</option>
            <option value="Package B (₱5,000)">Package B — ₱5,000 (50-60 pax)</option>
            <option value="Package C (₱10,000)">Package C — ₱10,000 (Whole Resort)</option>
          </select>
        </div>
        <div class="form-group">
          <label for="payment_method"><i class="fas fa-credit-card"></i> Payment Method</label>
          <select name="payment_method" id="payment_method" required>
            <option value="">Select payment method</option>
            <option value="GCash">GCash</option>
            <option value="Maya">Maya</option>
            <option value="Cash">Cash</option>
            <option value="On-site Payment">On-site Payment</option>
          </select>
        </div>
      </div>

      <div id="availabilityBox" class="availability-status"></div>

      <div class="total-section">
        <div class="total-price">Total: <span id="total-price">₱0.00</span></div>
        <button type="submit" id="submitBtn" class="btn-submit">Reserve Now</button>
      </div>
    </form>
  </div>

  <div class="rooms-section">
    <h2>Our Rooms & Packages</h2>
    <div class="rooms-grid">
      <div class="room-card">
        <img src="../img/standard room.jpg" alt="Standard Room" onerror="this.style.visibility='hidden'">
        <div class="room-card-body">
          <h3>Standard Room</h3>
          <div class="room-price">₱1,500<span style="font-size:13px; color:#888; font-weight:normal;">/night</span></div>
          <p>Double bed, air-conditioning, private bathroom with hot shower, pool view.</p>
        </div>
      </div>
      <div class="room-card">
        <img src="../img/deluxe room.jpg" alt="Twin A-Frame" onerror="this.style.visibility='hidden'">
        <div class="room-card-body">
          <h3>Twin A-Frame</h3>
          <div class="room-price">₱2,500<span style="font-size:13px; color:#888; font-weight:normal;">/night</span></div>
          <p>Double bed + sofa bed, private porch, air-conditioning, hot shower.</p>
        </div>
      </div>
      <div class="room-card">
        <img src="../img/family suite.jpg" alt="Family Suite" onerror="this.style.visibility='hidden'">
        <div class="room-card-body">
          <h3>Family Suite</h3>
          <div class="room-price">₱4,000<span style="font-size:13px; color:#888; font-weight:normal;">/night</span></div>
          <p>Standalone cottage, double & bunk beds, living area, kitchen access.</p>
        </div>
      </div>
      <div class="room-card">
        <img src="../img/package B cottage.jpg" alt="Large Cottage" onerror="this.style.visibility='hidden'">
        <div class="room-card-body">
          <h3>Large Cottage</h3>
          <div class="room-price">₱1,500</div>
          <p>50–60 Guests: Our largest cottage — spacious and perfect for big family reunions and events.</p>
        </div>
      </div>
      <div class="room-card">
        <img src="../img/package A cottage.jpg" alt="Medium Cottage" onerror="this.style.visibility='hidden'">
        <div class="room-card-body">
          <h3>Medium Cottage</h3>
          <div class="room-price">₱1,000</div>
          <p>20–30 Guests: Roomy and comfortable — great for birthdays and small group gatherings.</p>
        </div>
      </div>
      <div class="room-card">
        <img src="../img/cottage.jpg" alt="Small Cottage" onerror="this.style.visibility='hidden'">
        <div class="room-card-body">
          <h3>Small Cottage</h3>
          <div class="room-price">₱500</div>
          <p>10–15 Guests: Cozy and intimate — perfect for a family picnic or a quiet day by the pool.</p>
        </div>
      </div>
      <div class="room-card">
        <img src="../img/cottage.jpg" alt="Cottage Day Use" onerror="this.style.visibility='hidden'">
        <div class="room-card-body">
          <h3>Cottage (Day Use)</h3>
          <div class="room-price">₱500</div>
          <p>Cozy cottage for a peaceful retreat with family and friends.</p>
        </div>
      </div>
      <div class="room-card">
        <img src="../img/package A cottage.jpg" alt="Package A" onerror="this.style.visibility='hidden'">
        <div class="room-card-body">
          <h3>Package A</h3>
          <div class="room-price">₱4,000</div>
          <p>20–30 guests: Cottage + FREE Videoke + Free entrance for all.</p>
        </div>
      </div>
      <div class="room-card">
        <img src="../img/package B cottage.jpg" alt="Package B" onerror="this.style.visibility='hidden'">
        <div class="room-card-body">
          <h3>Package B</h3>
          <div class="room-price">₱5,000</div>
          <p>50–60 guests: Largest cottage + FREE Videoke + Free entrance.</p>
        </div>
      </div>
      <div class="room-card">
        <img src="../img/whole mariden picture.jpg" alt="Package C" onerror="this.style.visibility='hidden'">
        <div class="room-card-body">
          <h3>Package C</h3>
          <div class="room-price">₱10,000</div>
          <p>Whole resort rental — weddings, events & big celebrations. All cottages + FREE Videoke + Free entrance.</p>
        </div>
      </div>
    </div>
  </div>
</main>

<footer class="site-footer">
  <div class="footer-inner">
    <h3>Mariden Resort</h3>
    <p>Brgy. Lobogon, Del Carmen, Siargao Island, Philippines</p>
    <p>Email: info@maridenresort.com | Phone: +63 917 123 4567</p>
    <div class="footer-bottom">
      <p>&copy; <?php echo date("Y"); ?> Mariden Resort. All rights reserved.</p>
    </div>
  </div>
</footer>

<script>
  const prices = {
    "Standard Room (₱1,500/night)": 1500,
    "Twin A-Frame (₱2,500/night)": 2500,
    "Family Suite (₱4,000/night)": 4000,
    "Large Cottage (₱1,500)": 1500,
    "Medium Cottage (₱1,000)": 1000,
    "Small Cottage (₱500)": 500,
    "Cottage Day Use (₱500)": 500,
    "Package A (₱4,000)": 4000,
    "Package B (₱5,000)": 5000,
    "Package C (₱10,000)": 10000
  };

  const roomSelect = document.getElementById('room_type');
  const checkInInput = document.getElementById('check_in');
  const checkOutInput = document.getElementById('check_out');
  const totalDisplay = document.getElementById('total-price');
  const availabilityBox = document.getElementById('availabilityBox');
  const submitBtn = document.getElementById('submitBtn');

  function checkAvailability() {
    const checkIn = checkInInput.value;
    const checkOut = checkOutInput.value;
    const roomType = roomSelect.value;

    if (!checkIn || !checkOut || !roomType) {
      availabilityBox.style.display = 'none';
      submitBtn.disabled = false;
      submitBtn.textContent = "Reserve Now";
      calculateTotal();
      return;
    }

    const xhr = new XMLHttpRequest();
    xhr.open("GET", `check_date.php?check_in=${checkIn}&check_out=${checkOut}&room_type=${encodeURIComponent(roomType)}`, true);
    xhr.onreadystatechange = function() {
      if (xhr.readyState === 4 && xhr.status === 200) {
        try {
          const response = JSON.parse(xhr.responseText);
          availabilityBox.style.display = 'flex';
          if (response.available) {
            availabilityBox.className = 'availability-status available';
            availabilityBox.innerHTML = '<i class="fas fa-check-circle"></i> Available — Great choice!';
            submitBtn.disabled = false;
            submitBtn.textContent = "Reserve Now";
          } else {
            availabilityBox.className = 'availability-status booked';
            availabilityBox.innerHTML = '<i class="fas fa-times-circle"></i> Not Available — Please choose another date.';
            submitBtn.disabled = true;
            submitBtn.textContent = "Not Available";
          }
        } catch (e) {
          availabilityBox.style.display = 'none';
          submitBtn.disabled = false;
          submitBtn.textContent = "Reserve Now";
        }
      }
    };
    xhr.send();
    calculateTotal();
  }

  function calculateTotal() {
    const roomType = roomSelect.value;
    const checkInDate = new Date(checkInInput.value);
    const checkOutDate = new Date(checkOutInput.value);
    const price = prices[roomType] || 0;
    const isDayUse = roomType.includes("Cottage") || roomType.includes("Package");

    if (isDayUse) {
      totalDisplay.textContent = price > 0 ? `₱${price.toLocaleString()}.00` : "₱0.00";
      return;
    }

    if (checkInInput.value && checkOutInput.value && !isNaN(checkInDate) && !isNaN(checkOutDate)) {
      const nights = Math.ceil((checkOutDate - checkInDate) / (1000 * 60 * 60 * 24));
      if (nights > 0) {
        const total = price * nights;
        totalDisplay.textContent = `₱${total.toLocaleString()}.00`;
      } else {
        totalDisplay.textContent = "₱0.00";
      }
    } else {
      totalDisplay.textContent = "₱0.00";
    }
  }

  checkInInput.addEventListener('change', checkAvailability);
  checkOutInput.addEventListener('change', checkAvailability);
  roomSelect.addEventListener('change', checkAvailability);
</script>
</body>
</html>