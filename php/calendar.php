<?php
session_start();
require_once "db_connect.php";

$selectedDate  = $_GET['date'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = date('Y-m-d');
}

$selectedMonth = substr($selectedDate, 0, 7);

// Rooms, cottages, and packages
$items = [
    ['name' => 'Standard Room',   'category' => 'Room',    'rate' => '₱1,500 / night', 'notes' => 'Double bed, AC, private bath, pool view'],
    ['name' => 'Twin A-Frame',    'category' => 'Room',    'rate' => '₱2,500 / night', 'notes' => 'Double + sofa bed, private porch, AC'],
    ['name' => 'Family Suite',    'category' => 'Room',    'rate' => '₱4,000 / night', 'notes' => 'Standalone cottage, double & bunk beds'],
    ['name' => 'Small Cottage',   'category' => 'Cottage', 'rate' => '₱500 / day',   'notes' => '10–15 guests, cozy poolside retreat'],
    ['name' => 'Medium Cottage',  'category' => 'Cottage', 'rate' => '₱1,000 / day', 'notes' => '20–30 guests, birthdays & small groups'],
    ['name' => 'Large Cottage',   'category' => 'Cottage', 'rate' => '₱1,500 / day', 'notes' => '50–60 guests, family reunions & events'],
    ['name' => 'Package A',       'category' => 'Event',   'rate' => '₱4,000',       'notes' => '20–30 guests: Cottage + Videoke + Entrance'],
    ['name' => 'Package B',       'category' => 'Event',   'rate' => '₱5,000',       'notes' => '50–60 guests: Large Cottage + Videoke + Entrance'],
    ['name' => 'Package C',       'category' => 'Event',   'rate' => '₱10,000',      'notes' => 'Whole resort: All cottages + Videoke + Entrance'],
];

$bookedRoomsForDate = [];
$monthBookings = [];

function detectColumn(mysqli $conn, string $table, array $candidates): ?string {
    $cols = [];
    $res = @$conn->query("SHOW COLUMNS FROM `$table`");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cols[] = $row['Field'];
        }
    }
    foreach ($candidates as $cand) {
        if (in_array($cand, $cols, true)) {
            return $cand;
        }
    }
    return null;
}

if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    $tableCheck = @$conn->query("SHOW TABLES LIKE 'bookings'");
    if ($tableCheck && $tableCheck->num_rows > 0) {
        $colRoom     = detectColumn($conn, 'bookings', ['room_type', 'room', 'package_name', 'accommodation']);
        $colCheckIn  = detectColumn($conn, 'bookings', ['check_in', 'checkin_date', 'start_date', 'booking_date', 'date']);
        $colCheckOut = detectColumn($conn, 'bookings', ['check_out', 'checkout_date', 'end_date']);
        $colStatus   = detectColumn($conn, 'bookings', ['status', 'booking_status']);

        if ($colRoom && $colCheckIn) {
            // 1. Check rooms/packages booked on $selectedDate
            if ($colCheckOut) {
                $sqlDate = "SELECT `$colRoom` AS room_val" . ($colStatus ? ", `$colStatus` AS status_val" : "") . "
                            FROM `bookings`
                            WHERE `$colCheckIn` <= ? AND `$colCheckOut` > ?";
                $stmtDate = $conn->prepare($sqlDate);
                if ($stmtDate) {
                    $stmtDate->bind_param("ss", $selectedDate, $selectedDate);
                }
            } else {
                $sqlDate = "SELECT `$colRoom` AS room_val" . ($colStatus ? ", `$colStatus` AS status_val" : "") . "
                            FROM `bookings`
                            WHERE `$colCheckIn` = ?";
                $stmtDate = $conn->prepare($sqlDate);
                if ($stmtDate) {
                    $stmtDate->bind_param("s", $selectedDate);
                }
            }

            if (isset($stmtDate) && $stmtDate) {
                $stmtDate->execute();
                $resDate = $stmtDate->get_result();
                while ($r = $resDate->fetch_assoc()) {
                    $st = strtolower(trim((string)($r['status_val'] ?? '')));
                    if ($st === 'cancelled' || $st === 'canceled' || $st === 'rejected') {
                        continue;
                    }
                    $bookedRoomsForDate[] = strtolower((string)$r['room_val']);
                }
                $stmtDate->close();
            }

            // 2. Fetch bookings within $selectedMonth for "Rates & Dates" schedule
            $monthStart = $selectedMonth . "-01";
            $monthEnd   = date("Y-m-t", strtotime($monthStart));

            if ($colCheckOut) {
                $sqlMonth = "SELECT `$colRoom` AS room_val, `$colCheckIn` AS d_start, `$colCheckOut` AS d_end" .
                            ($colStatus ? ", `$colStatus` AS status_val" : "") . "
                             FROM `bookings`
                             WHERE `$colCheckIn` <= ? AND `$colCheckOut` >= ?
                             ORDER BY `$colCheckIn` ASC";
                $stmtMonth = $conn->prepare($sqlMonth);
                if ($stmtMonth) {
                    $stmtMonth->bind_param("ss", $monthEnd, $monthStart);
                }
            } else {
                $sqlMonth = "SELECT `$colRoom` AS room_val, `$colCheckIn` AS d_start" .
                            ($colStatus ? ", `$colStatus` AS status_val" : "") . "
                             FROM `bookings`
                             WHERE `$colCheckIn` BETWEEN ? AND ?
                             ORDER BY `$colCheckIn` ASC";
                $stmtMonth = $conn->prepare($sqlMonth);
                if ($stmtMonth) {
                    $stmtMonth->bind_param("ss", $monthStart, $monthEnd);
                }
            }

            if (isset($stmtMonth) && $stmtMonth) {
                $stmtMonth->execute();
                $resMonth = $stmtMonth->get_result();
                while ($mRow = $resMonth->fetch_assoc()) {
                    $st = strtolower(trim((string)($mRow['status_val'] ?? 'confirmed')));
                    if ($st === 'cancelled' || $st === 'canceled' || $st === 'rejected') {
                        continue;
                    }
                    $monthBookings[] = [
                        'room'   => $mRow['room_val'],
                        'start'  => $mRow['d_start'],
                        'end'    => $mRow['d_end'] ?? $mRow['d_start'],
                        'status' => ucfirst($st)
                    ];
                }
                $stmtMonth->close();
            }
        }
    }
}

$eventsList = [
    [
        'title' => 'Weekend Pool & Acoustic Chill',
        'date'  => date('M d, Y', strtotime('next saturday')),
        'time'  => '2:00 PM – 6:00 PM',
        'desc'  => 'Relax by the pool with laid-back island tunes, refreshments, and open cottage lounging.'
    ],
    [
        'title' => 'Private Celebrations & Reunions',
        'date'  => 'Open All Month',
        'time'  => 'By Reservation',
        'desc'  => 'Birthdays, family reunions, and group gatherings using Package A, B, or Whole Resort Package C.'
    ],
    [
        'title' => 'Siargao Airport Transit & Early/Late Stay',
        'date'  => 'Daily',
        'time'  => '5 Mins from Airport',
        'desc'  => 'Convenient short transfers (₱200/ride), free luggage storage, and flexible room timing when available.'
    ]
];

$galleryItems = [
    ['img' => '../img/Maridennnnn.jpg',           'title' => 'Swimming Pool',    'tag' => 'Pool'],
    ['img' => '../img/cottage.jpg',               'title' => 'Poolside Cottages',  'tag' => 'Cottages'],
    ['img' => '../img/standard room.jpg',         'title' => 'Standard Room',      'tag' => 'Rooms'],
    ['img' => '../img/deluxe room.jpg',           'title' => 'Twin A-Frame',       'tag' => 'Rooms'],
    ['img' => '../img/family suite.jpg',          'title' => 'Family Suite',       'tag' => 'Rooms'],
    ['img' => '../img/mariden resort.jpg',        'title' => 'Resort & Pool View', 'tag' => 'Views'],
    ['img' => '../img/whole mariden picture.jpg', 'title' => 'Whole Resort View',  'tag' => 'Views'],
    ['img' => '../img/Views.png',                 'title' => 'Large Cottage View', 'tag' => 'Cottages'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Availability, Rates & Gallery | Mariden Resort</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    html, body {
      width: 100%;
      max-width: 100%;
      overflow-x: hidden;
      font-family: 'Segoe UI', Roboto, sans-serif;
      background: #fefdf9;
      color: #2c2c2c;
      line-height: 1.6;
    }

    main {
      padding: 50px 20px 80px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .page-header {
      text-align: center;
      margin-bottom: 45px;
    }
    .page-header h1 {
      font-size: 36px;
      color: #0f382c;
      margin-bottom: 10px;
    }
    .page-header p {
      font-size: 16px;
      color: #666;
    }

    .section-block {
      margin-bottom: 65px;
    }
    .section-top {
      text-align: center;
      margin-bottom: 28px;
    }
    .section-label {
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: 2px;
      color: #b47920;
      font-weight: 700;
      margin-bottom: 6px;
    }
    .section-top h2 {
      font-size: 28px;
      color: #0f382c;
    }

    /* AVAILABILITY & RATES & DATES */
    .filter-bar {
      background: #ffffff;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      gap: 14px;
      margin-bottom: 26px;
    }
    .filter-bar label {
      font-weight: 600;
      color: #0f382c;
      font-size: 14px;
    }
    .filter-bar input[type="date"] {
      padding: 10px 14px;
      border: 1px solid #d5dbd7;
      border-radius: 8px;
      font-size: 14px;
    }
    .filter-bar button {
      background: #0f382c;
      color: #ffffff;
      border: none;
      padding: 10px 20px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
    }
    .filter-bar button:hover {
      background: #17493a;
    }

    .table-wrap {
      background: #ffffff;
      border-radius: 12px;
      overflow-x: auto;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
      margin-bottom: 24px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 640px;
    }
    th, td {
      padding: 14px 16px;
      text-align: left;
      border-bottom: 1px solid #eef1ef;
      font-size: 14px;
    }
    th {
      background: #0f382c;
      color: #ffffff;
      font-weight: 600;
    }
    .badge-available {
      display: inline-block;
      background: #e8f5e9;
      color: #2e7d32;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 700;
    }
    .badge-booked {
      display: inline-block;
      background: #ffebee;
      color: #c62828;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 700;
    }
    .rate-text {
      font-weight: 700;
      color: #b47920;
    }
    .mini-book-btn {
      display: inline-block;
      background: #c5965d;
      color: #ffffff;
      text-decoration: none;
      padding: 7px 14px;
      border-radius: 6px;
      font-size: 13px;
      font-weight: 600;
    }
    .mini-book-btn:hover {
      background: #a67840;
    }

    .booked-dates-box {
      background: #ffffff;
      border-radius: 12px;
      padding: 20px 24px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
    }
    .booked-dates-box h3 {
      font-size: 17px;
      color: #0f382c;
      margin-bottom: 12px;
    }
    .booking-chip-list {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }
    .booking-chip {
      background: #fff8e7;
      border: 1px solid #e7cf9b;
      color: #5c4010;
      padding: 7px 12px;
      border-radius: 8px;
      font-size: 13px;
    }

    /* EVENTS */
    .events-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 24px;
    }
    .event-card {
      background: #ffffff;
      border-radius: 12px;
      padding: 24px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
      border-top: 4px solid #c5965d;
    }
    .event-meta {
      font-size: 12.5px;
      font-weight: 700;
      color: #0f382c;
      margin-bottom: 8px;
    }
    .event-card h3 {
      font-size: 18px;
      color: #2c2c2c;
      margin-bottom: 10px;
    }
    .event-card p {
      font-size: 14px;
      color: #666;
    }

    /* GALLERY */
    .gallery-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
    }
    .gallery-card {
      background: #ffffff;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
    }
    .gallery-card img {
      width: 100%;
      height: 190px;
      object-fit: cover;
      display: block;
    }
    .gallery-caption {
      padding: 14px 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    .gallery-caption span.title {
      font-size: 14px;
      font-weight: 600;
      color: #2c2c2c;
    }
    .gallery-caption span.tag {
      font-size: 11px;
      background: #fff4d6;
      color: #925b00;
      padding: 3px 10px;
      border-radius: 12px;
      font-weight: 600;
    }

    /* FOOTER */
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

    @media (max-width: 960px) {
      .events-grid,
      .gallery-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    @media (max-width: 600px) {
      .events-grid,
      .gallery-grid {
        grid-template-columns: 1fr;
      }
      .page-header h1 {
        font-size: 28px;
      }
    }
  </style>
</head>
<body>
<nav>
  <a class="brand" href="index.php"><img src="../img/logo.png" alt="Mariden Resort Logo" onerror="this.style.display='none'"> Mariden Resort</a>
  <a href="index.php">Home</a>
  <a href="booking.php">Bookings</a>
  <a href="services.php">Services</a>
  <a href="amenities.php">Amenities</a>
  <a href="calendar.php" aria-current="page">Availability</a>
  <a href="support.php">Support</a>
</nav>

<main>
  <div class="page-header">
    <h1>Availability, Rates &amp; Gallery</h1>
    <p>Check room and cottage availability, view current rates, upcoming events, and resort photos</p>
  </div>

  <!-- 1. AVAILABILITY & RATES & DATES -->
  <section class="section-block" id="availability-rates">
    <div class="section-top">
      <div class="section-label">Availability &amp; Rates &amp; Dates</div>
      <h2>Check Open Dates &amp; Current Rates</h2>
    </div>

    <form method="GET" class="filter-bar">
      <label for="date"><i class="far fa-calendar-alt"></i> Check Date:</label>
      <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>">

      <button type="submit"><i class="fas fa-search"></i> Update View</button>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Room / Cottage / Package</th>
            <th>Category</th>
            <th>Rate</th>
            <th>Status on <?php echo htmlspecialchars(date("M d, Y", strtotime($selectedDate))); ?></th>
            <th>Details</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <?php
              $isBooked = false;
              foreach ($bookedRoomsForDate as $bRoom) {
                  if (strpos($bRoom, strtolower($item['name'])) !== false) {
                      $isBooked = true;
                      break;
                  }
              }
            ?>
            <tr>
              <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
              <td><?php echo htmlspecialchars($item['category']); ?></td>
              <td class="rate-text"><?php echo htmlspecialchars($item['rate']); ?></td>
              <td>
                <?php if ($isBooked): ?>
                  <span class="badge-booked">Reserved</span>
                <?php else: ?>
                  <span class="badge-available">Available</span>
                <?php endif; ?>
              </td>
              <td><?php echo htmlspecialchars($item['notes']); ?></td>
              <td>
                <a class="mini-book-btn" href="booking.php?check_in=<?php echo urlencode($selectedDate); ?>">Book</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="booked-dates-box">
      <h3><i class="far fa-calendar-check"></i> Recorded Bookings for <?php echo htmlspecialchars(date("F Y", strtotime($selectedMonth . "-01"))); ?></h3>
      <?php if (empty($monthBookings)): ?>
        <p style="font-size:14px; color:#666;">No active bookings recorded in the database for this month yet. Most dates are open.</p>
      <?php else: ?>
        <div class="booking-chip-list">
          <?php foreach ($monthBookings as $bk): ?>
            <div class="booking-chip">
              <strong><?php echo htmlspecialchars($bk['room']); ?></strong>
              &mdash; <?php echo htmlspecialchars($bk['start']); ?>
              <?php if ($bk['end'] !== $bk['start']): ?>
                to <?php echo htmlspecialchars($bk['end']); ?>
              <?php endif; ?>
              (<?php echo htmlspecialchars($bk['status']); ?>)
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 2. EVENTS -->
  <section class="section-block" id="events">
    <div class="section-top">
      <div class="section-label">Events</div>
      <h2>Resort Schedules &amp; Gatherings</h2>
    </div>

    <div class="events-grid">
      <?php foreach ($eventsList as $ev): ?>
        <div class="event-card">
          <div class="event-meta">
            <i class="far fa-calendar-check"></i> <?php echo htmlspecialchars($ev['date']); ?> &bull; <?php echo htmlspecialchars($ev['time']); ?>
          </div>
          <h3><?php echo htmlspecialchars($ev['title']); ?></h3>
          <p><?php echo htmlspecialchars($ev['desc']); ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 3. GALLERY -->
  <section class="section-block" id="gallery">
    <div class="section-top">
      <div class="section-label">Gallery</div>
      <h2>Pool, Cottages, Rooms &amp; Resort Views</h2>
    </div>

    <div class="gallery-grid">
      <?php foreach ($galleryItems as $gal): ?>
        <div class="gallery-card">
          <img src="<?php echo htmlspecialchars($gal['img']); ?>" alt="<?php echo htmlspecialchars($gal['title']); ?>" onerror="this.style.visibility='hidden'">
          <div class="gallery-caption">
            <span class="title"><?php echo htmlspecialchars($gal['title']); ?></span>
            <span class="tag"><?php echo htmlspecialchars($gal['tag']); ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</main>

<!-- FOOTER -->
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

<script src="../js/script.js"></script>
<script src="../js/admin_header.js"></script>
</body>
</html>