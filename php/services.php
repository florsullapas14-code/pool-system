<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Services | Mariden Resort</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <style>
    * {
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

    /* 📝 PAGE HEADER */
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

    /* 🛠️ SERVICES GRID */
    .services-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
      gap: 25px;
    }
    .service-card {
      background: white;
      border-radius: 12px;
      padding: 35px 25px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      text-align: center;
    }
    .service-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.08);
    }
    .service-icon {
      width: 64px;
      height: 64px;
      border-radius: 50%;
      background: #fff4d6;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
    }
    .service-icon i {
      font-size: 28px;
      color: #d4a028;
    }
    .service-card h3 {
      font-size: 18px;
      color: #2c2c2c;
      margin-bottom: 12px;
    }
    .service-card p {
      font-size: 14px;
      color: #666;
      line-height: 1.7;
    }

    /* 🦶 FOOTER */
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

    /* RESPONSIVE */
    @media (max-width: 768px) {
      .services-grid {
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      }
    }
    @media (max-width: 520px) {
      .services-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
<nav>
  <a class="brand" href="index.php"><img src="../img/logo.png" alt="Mariden Resort Logo" onerror="this.style.display='none'"> Mariden Resort</a>
  <a href="index.php">Home</a>
  <a href="booking.php">Bookings</a>
  <a href="services.php" aria-current="page">Services</a>
  <a href="amenities.php">Amenities</a>
  <a href="calendar.php">Calendar</a>
  <a href="support.php">Support</a>
</nav>

<main>
  <!-- 📝 HEADER -->
  <div class="page-header">
    <h1>Our Services</h1>
    <p>Everything you need for a comfortable and memorable stay</p>
  </div>

  <!-- 🛠️ SERVICES GRID -->
  <div class="services-grid">
    <div class="service-card">
      <div class="service-icon"><i class="fas fa-ship"></i></div>
      <h3>Island Tours</h3>
      <p>Local operators at Del Carmen Port and tour offices in General Luna run them. We don't run tours — book at the port on the day.</p>
    </div>

    <div class="service-card">
      <div class="service-icon"><i class="fas fa-suitcase"></i></div>
      <h3>Luggage Storage</h3>
      <p>Free luggage storage before check-in or after check-out, so you can explore Siargao unburdened.</p>
    </div>

    <div class="service-card">
      <div class="service-icon"><i class="fas fa-motorcycle"></i></div>
      <h3>Motorbike Rental</h3>
      <p>₱400 per day for our own Honda Click bikes, with discounts for rentals of 3 days or more.</p>
    </div>

    <div class="service-card">
      <div class="service-icon"><i class="fas fa-plane"></i></div>
      <h3>Airport Transfers</h3>
      <p>₱200 per ride, about 5 minutes each way to Siargao Airport. Just message us your arrival time.</p>
    </div>

    <div class="service-card">
      <div class="service-icon"><i class="fas fa-tshirt"></i></div>
      <h3>Laundry Service</h3>
      <p>₱60 per kg, minimum ₱300. Pack light — we wash the rest while you relax.</p>
    </div>

    <div class="service-card">
      <div class="service-icon"><i class="fas fa-wifi"></i></div>
      <h3>Starlink WiFi</h3>
      <p>Free high-speed Starlink WiFi across the resort — perfect for video calls and remote work.</p>
    </div>

    <div class="service-card">
      <div class="service-icon"><i class="fas fa-solar-panel"></i></div>
      <h3>Solar Power</h3>
      <p>Solar power with backup generator — island brownouts won't interrupt your stay.</p>
    </div>

    <div class="service-card">
      <div class="service-icon"><i class="fas fa-utensils"></i></div>
      <h3>Event Catering</h3>
      <p>Planning a party in one of our cottages? Tell us your budget and we'll prepare the food for you.</p>
    </div>
  </div>
</main>

<!-- 🦶 FOOTER -->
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

</body>
</html>