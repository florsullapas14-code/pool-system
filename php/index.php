<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Mariden Resort | Siargao</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/home.css">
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
      width: 100%;
      max-width: 100%;
      padding: 0;
      margin: 0;
    }

    /* 🏷️ HERO SECTION — Full Screen Width */
    .hero {
      width: 100%;
      max-width: 100%;
      background: linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.45)),
                  url("../img/mariden resort.jpg") center/cover no-repeat;
      min-height: calc(100vh - 60px);
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      color: white;
      padding: 40px 20px;
      margin: 0;
      border-radius: 0;
    }
    .hero-content {
      width: 100%;
      max-width: 720px;
      margin: 0 auto;
    }
    .hero-content h1 {
      font-size: clamp(32px, 5vw, 52px);
      margin-bottom: 12px;
      text-shadow: 2px 2px 6px rgba(0,0,0,0.35);
    }
    .hero-content p {
      font-size: clamp(15px, 2vw, 19px);
      margin: 0 auto 28px;
      max-width: 600px;
    }
    .hero-buttons {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 12px;
    }
    .hero-buttons .btn {
      display: inline-block;
      padding: 13px 28px;
      border-radius: 6px;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s ease;
    }
    .btn-primary {
      background: #d4a028;
      color: white;
    }
    .btn-primary:hover {
      background: #b8891f;
    }
    .btn-outline {
      background: transparent;
      color: white;
      border: 2px solid white;
    }
    .btn-outline:hover {
      background: white;
      color: #2c2c2c;
    }

    /* 🏡 FEATURES SECTION */
    .features-section {
      padding: 70px 20px;
      max-width: 1200px;
      margin: 0 auto;
    }
    .section-title {
      text-align: center;
      margin-bottom: 50px;
    }
    .section-title h2 {
      font-size: 32px;
      color: #2c2c2c;
      margin-bottom: 10px;
    }
    .section-title p {
      font-size: 16px;
      color: #777;
    }
    .features-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
    }
    .feature-card {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .feature-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.08);
    }
    .feature-card img {
      width: 100%;
      height: 220px;
      object-fit: cover;
      display: block;
    }
    .feature-card-body {
      padding: 25px;
    }
    .feature-card-body h3 {
      font-size: 18px;
      margin-bottom: 10px;
      color: #2c2c2c;
    }
    .feature-card-body p {
      font-size: 14px;
      color: #666;
      margin-bottom: 18px;
    }
    .feature-card-body .btn {
      display: inline-block;
      padding: 10px 24px;
      background: #d4a028;
      color: white;
      text-decoration: none;
      border-radius: 5px;
      font-weight: 500;
      font-size: 14px;
      transition: background 0.3s ease;
    }
    .feature-card-body .btn:hover {
      background: #b8891f;
    }

    /* ✈️ AIRPORT STAYS SECTION — FULL WIDTH, NO OUTER BOX */
    .airport-section {
      width: 100%;
      background: #fff9ea;
      padding: 70px 20px;
    }
    .airport-inner {
      max-width: 1200px;
      margin: 0 auto;
      text-align: center;
    }
    .airport-label {
      font-size: 14px;
      color: #b47920;
      text-transform: uppercase;
      letter-spacing: 2px;
      margin-bottom: 10px;
      font-weight: 600;
    }
    .airport-inner h2 {
      font-size: 32px;
      color: #2c2c2c;
      margin-bottom: 12px;
    }
    .airport-subtitle {
      font-size: 16px;
      color: #777;
      margin-bottom: 50px;
    }
    .airport-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 25px;
    }
    .airport-card {
      background: white;
      border-radius: 12px;
      padding: 35px 30px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.04);
      transition: transform 0.3s ease;
    }
    .airport-card:hover {
      transform: translateY(-3px);
    }
    .airport-card i {
      font-size: 26px;
      color: #b47920;
      margin-bottom: 20px;
    }
    .airport-card h3 {
      font-size: 17px;
      color: #2c2c2c;
      margin-bottom: 12px;
    }
    .airport-card p {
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
    @media (max-width: 900px) {
      .features-grid,
      .airport-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    @media (max-width: 600px) {
      .hero {
        min-height: 75vh;
      }
      .features-grid,
      .airport-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
<nav>
  <a class="brand" href="index.php"><img src="../img/logo.png" alt="Mariden Resort Logo" onerror="this.style.display='none'"> Mariden Resort</a>
  <a href="index.php" aria-current="page">Home</a>
  <a href="booking.php">Bookings</a>
  <a href="services.php">Services</a>
  <a href="amenities.php">Amenities</a>
  <a href="calendar.php">Calendar</a>
  <a href="support.php">Support</a>
</nav>

<main>
  <!-- 🏷️ HERO BANNER -->
  <section class="hero">
    <div class="hero-content">
      <h1>Welcome to Mariden Resort</h1>
      <p>Pool, sea and mountain views — your perfect getaway in Siargao.</p>
      <div class="hero-buttons">
        <a href="booking.php" class="btn btn-primary">Book Your Stay</a>
        <a href="amenities.php" class="btn btn-outline">Explore Amenities</a>
      </div>
    </div>
  </section>

  <!-- 🏡 FEATURES SECTION -->
  <section class="features-section">
    <div class="section-title">
      <h2>Discover Our Resort</h2>
      <p>Everything you need for a memorable stay</p>
    </div>
    <div class="features-grid">
      <div class="feature-card">
        <img src="../img/Maridennnnn.jpg" alt="Swimming Pool" onerror="this.style.visibility='hidden'">
        <div class="feature-card-body">
          <h3>Swimming Pool</h3>
          <p>More swimming, fewer worries — take a refreshing dip anytime.</p>
          <a href="dining.php" class="btn">See Swimming Pool</a>
        </div>
      </div>

      <div class="feature-card">
        <img src="../img/cottage.jpg" alt="Cottage" onerror="this.style.visibility='hidden'">
        <div class="feature-card-body">
          <h3>Cottages</h3>
          <p>Reserve a table for breakfast, lunch or dinner in our cozy cottages.</p>
          <a href="dining.php" class="btn">Reserve & Book</a>
        </div>
      </div>

      <div class="feature-card">
        <img src="../img/standard room.jpg" alt="Rooms and Suites" onerror="this.style.visibility='hidden'">
        <div class="feature-card-body">
          <h3>Rooms & Suites</h3>
          <p>Comfortable, clean rooms with pool access and beautiful views.</p>
          <a href="booking.php" class="btn">Book Your Stay</a>
        </div>
      </div>
    </div>
  </section>

  <!-- ✈️ AIRPORT STAYS — FULL WIDTH BACKGROUND, NO OUTER BOX -->
  <section class="airport-section">
    <div class="airport-inner">
      <div class="airport-label">Airport Stays</div>
      <h2>Early flight? Late flight?</h2>
      <p class="airport-subtitle">Stay 5 minutes from Siargao Airport and skip the long ride.</p>

      <div class="airport-grid">
        <div class="airport-card">
          <i class="far fa-clock"></i>
          <h3>Free early check-in & late check-out</h3>
          <p>Landed early or flying out late? If the room is available, it's at no extra charge.</p>
        </div>
        <div class="airport-card">
          <i class="fas fa-suitcase"></i>
          <h3>Free luggage storage</h3>
          <p>Leave your bags with us before check-in or after check-out — completely free.</p>
        </div>
        <div class="airport-card">
          <i class="fas fa-shuttle-van"></i>
          <h3>Airport transfer</h3>
          <p>₱200 per ride, about 5 minutes each way. Just message us your flight time.</p>
        </div>
      </div>
    </div>
  </section>
</main>

  <!-- 🦶 FOOTER -->
  <footer class="site-footer">
    <div class="footer-inner">
      <h3>Mariden Resort</h3>
      <p>Brgy. Lobogon, Del Carmen, Siargao Island, Philippines</p>
      <p>Email: info@maridenresort.com | Phone: +63 917 123 4567</p>
      <div class="footer-bottom">
        <p>&copy; 2026 Mariden Resort. All rights reserved.</p>
      </div>
    </div>
  </footer>

<script src="../js/script.js"></script>
<script src="../js/admin_header.js"></script>
</body>
</html>