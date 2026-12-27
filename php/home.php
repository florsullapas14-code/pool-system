<?php
require_once "db_connect.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Welcome to Mariden Resort</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    body {
      margin: 0;
      background: #f5f4f0;
      color: #1f2925;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      line-height: 1.6;
    }

    /* Top Header */
    .top-header {
      background: #ffffff;
      border-bottom: 1px solid #e7e5e0;
      padding: 14px 36px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      position: sticky;
      top: 0;
      z-index: 50;
    }
    .brand-box {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      color: #1b2421;
    }
    .brand-box img {
      height: 38px;
      width: auto;
      object-fit: contain;
    }
    .brand-title {
      font-size: 1.25rem;
      font-weight: 700;
      line-height: 1.1;
      letter-spacing: -0.2px;
      display: block;
    }
    .brand-sub {
      font-size: 0.65rem;
      letter-spacing: 1.5px;
      text-transform: uppercase;
      color: #7a766e;
      display: block;
      margin-top: 2px;
    }

    /* Hero Banner */
    .hero-banner {
      position: relative;
      min-height: calc(100vh - 68px);
      background:
        linear-gradient(90deg, rgba(10, 18, 15, 0.78) 0%, rgba(10, 18, 15, 0.45) 52%, rgba(10, 18, 15, 0.12) 100%),
        url('../img/Maridennnnn.jpg') center/cover no-repeat;
      display: flex;
      align-items: center;
      padding: 56px 48px;
      color: #ffffff;
    }
    .hero-content {
      max-width: 650px;
      margin-left: 16px;
    }
    .hero-top-text {
      font-size: 1.3rem;
      color: #ffffff;
      font-weight: 600;
      letter-spacing: 3px;
      text-transform: uppercase;
      margin-bottom: 12px;
      text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
    }
    .hero-content h1 {
      margin: 0 0 18px;
      font-size: 4.5rem;
      line-height: 1.1;
      font-weight: bold;
      text-transform: uppercase;
      font-family: Georgia, 'Times New Roman', Times, serif;
      color: #ffffff;
      text-shadow:
        -2px -2px 0 #d4a028,
        2px -2px 0 #d4a028,
        -2px 2px 0 #d4a028,
        2px 2px 0 #d4a028,
        0 4px 8px rgba(0,0,0,0.35);
    }
    .hero-content p {
      margin: 0 0 28px;
      font-size: 1.05rem;
      color: #f3f1ec;
      line-height: 1.6;
      text-shadow: 1px 1px 4px rgba(0,0,0,0.4);
    }
    .btn-hero {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: #c5965d;
      color: #ffffff;
      text-decoration: none;
      padding: 14px 30px;
      border-radius: 7px;
      font-weight: 600;
      font-size: 1rem;
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
      transition: background 0.2s ease, transform 0.15s ease;
    }
    .btn-hero:hover {
      background: #b0824a;
      transform: translateY(-2px);
    }

    /* Highlights Section */
    .highlights-section {
      background: #f5f4f0;
      padding: 64px 36px;
    }
    .highlights-grid {
      max-width: 1100px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
    }
    .highlight-item {
      background: #faf9f6;
      border: 1px solid #ebe8e0;
      border-radius: 12px;
      padding: 20px;
      text-align: center;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .highlight-item:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    }
    .highlight-item img {
      width: 100%;
      height: 180px;
      object-fit: cover;
      border-radius: 8px;
      margin-bottom: 20px;
    }
    .highlight-item h2 {
      font-size: 1.2rem;
      font-weight: 700;
      color: #1f2925;
      margin-bottom: 10px;
    }
    .highlight-item p {
      font-size: 0.9rem;
      color: #5a625e;
      line-height: 1.6;
    }

    /* AIRPORT STAYS SECTION */
    .airport-section {
      background: #ffffff;
      padding: 70px 36px;
      text-align: center;
    }
    .airport-inner {
      max-width: 1100px;
      margin: 0 auto;
    }
    .airport-label {
      font-size: 15px;
      color: #925b00;
      text-transform: uppercase;
      letter-spacing: 2px;
      margin-bottom: 10px;
      font-weight: 600;
    }
    .airport-section h2 {
      font-size: 42px;
      color: #2c2c2c;
      margin-bottom: 12px;
    }
    .airport-subtitle {
      font-size: 18px;
      color: #666;
      margin-bottom: 45px;
    }
    .airport-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 25px;
    }
    .airport-card {
      background: #fff9ee;
      border: 1px solid #ffebcc;
      border-radius: 12px;
      padding: 30px 25px;
    }
    .airport-card i {
      font-size: 26px;
      color: #925b00;
      margin-bottom: 18px;
    }
    .airport-card h3 {
      font-size: 18px;
      color: #2c2c2c;
      margin-bottom: 10px;
      line-height: 1.4;
    }
    .airport-card p {
      font-size: 14px;
      color: #666;
      line-height: 1.6;
    }

    /* WHY MARIDEN SECTION */
    .why-section {
      background: #f8f8f7;
      padding: 70px 36px;
      text-align: center;
    }
    .why-inner {
      max-width: 1300px;
      margin: 0 auto;
    }
    .why-label {
      font-size: 15px;
      color: #925b00;
      text-transform: uppercase;
      letter-spacing: 2px;
      margin-bottom: 10px;
      font-weight: 600;
    }
    .why-section h2 {
      font-size: 36px;
      color: #2c2c2c;
      margin-bottom: 50px;
    }
    .why-grid {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 22px;
    }
    .why-card {
      background: #ffffff;
      border-radius: 12px;
      padding: 35px 20px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    }
    .why-icon-circle {
      width: 65px;
      height: 65px;
      border-radius: 50%;
      background: #fff6e8;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 22px;
    }
    .why-icon-circle i {
      font-size: 24px;
      color: #925b00;
    }
    .why-card h3 {
      font-size: 17px;
      color: #2c2c2c;
      margin-bottom: 15px;
      line-height: 1.4;
    }
    .why-card p {
      font-size: 14px;
      color: #666;
      line-height: 1.7;
    }

    /* MORE WAYS TO STAY SECTION */
    .ways-section {
      background: #fffbf3;
      padding: 80px 36px;
      text-align: center;
    }
    .ways-inner {
      max-width: 900px;
      margin: 0 auto;
    }
    .ways-label {
      font-size: 15px;
      color: #925b00;
      text-transform: uppercase;
      letter-spacing: 2px;
      margin-bottom: 10px;
      font-weight: 600;
    }
    .ways-section h2 {
      font-size: 34px;
      color: #2c2c2c;
      margin-bottom: 50px;
    }
    .ways-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 30px;
    }
    .ways-card {
      background: #ffffff;
      border-radius: 16px;
      padding: 45px 35px;
      border: 2px solid #f9e7c8;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .ways-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 12px 30px rgba(146, 91, 0, 0.08);
    }
    .ways-icon {
      font-size: 32px;
      color: #925b00;
      margin-bottom: 20px;
    }
    .ways-card h3 {
      font-size: 20px;
      color: #2c2c2c;
      margin-bottom: 15px;
    }
    .ways-card p {
      font-size: 15px;
      color: #666;
      line-height: 1.8;
    }

    /* Footer */
    .site-footer {
      background: #174636;
      color: #e8efec;
      padding: 50px 36px 25px;
    }
    .footer-grid {
      max-width: 1100px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 40px;
      padding-bottom: 30px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    .site-footer h3 {
      font-size: 1.1rem;
      font-weight: 700;
      color: #e2b578;
      margin-bottom: 15px;
    }
    .site-footer p,
    .site-footer li {
      font-size: 0.9rem;
      line-height: 1.7;
      color: #dce6e2;
      margin-bottom: 8px;
    }
    .site-footer ul {
      list-style: none;
    }
    .site-footer a {
      color: #dce6e2;
      text-decoration: none;
      transition: color 0.2s ease;
    }
    .site-footer a:hover {
      color: #e2b578;
    }
    .footer-bottom {
      max-width: 1100px;
      margin: 25px auto 0;
      text-align: center;
      font-size: 0.85rem;
      color: #b7c7c0;
      padding-top: 10px;
    }

    /* Responsive */
    @media (max-width: 900px) {
      .ways-grid {
        grid-template-columns: 1fr;
      }
      .why-grid {
        grid-template-columns: repeat(2, 1fr);
      }
      .footer-grid {
        grid-template-columns: 1fr;
      }
    }
    @media (max-width: 600px) {
      .top-header {
        padding: 14px 20px;
      }
      .hero-banner {
        padding: 40px 20px;
      }
      .hero-content h1 {
        font-size: 2.5rem;
      }
      .highlights-section,
      .airport-section,
      .why-section,
      .ways-section,
      .site-footer {
        padding: 50px 20px 25px;
      }
      .highlights-grid,
      .airport-grid,
      .footer-grid,
      .why-grid {
        grid-template-columns: 1fr;
      }
      .airport-section h2,
      .why-section h2,
      .ways-section h2 {
        font-size: 26px;
      }
    }
  </style>
</head>
<body>

  <!-- Header -->
  <header class="top-header">
    <a class="brand-box" href="home.php">
      <img src="../img/logo.png" alt="Mariden Resort Logo" onerror="this.style.display='none'">
      <div>
        <span class="brand-title">Mariden</span>
        <span class="brand-sub">Resort &bull; Siargao</span>
      </div>
    </a>
  </header>

  <!-- Hero Section -->
  <section class="hero-banner">
    <div class="hero-content">
      <p class="hero-top-text">Your Tropical Escape</p>
      <h1>Welcome to<br>Mariden Resort</h1>
      <p>Thoughtful Spaces. Timeless Stays in Brgy. Lobogon, Del Carmen, Siargao.</p>
      <a href="login.php" class="btn-hero">
        <i class="fa-regular fa-user"></i> Log In / Sign In
      </a>
    </div>
  </section>

  <!-- MORE WAYS TO STAY SECTION -->
  <section class="ways-section">
    <div class="ways-inner">
      <div class="ways-label">More Ways to Stay</div>
      <h2>Just here for the pool, or staying a month?</h2>

      <div class="ways-grid">
        <div class="ways-card">
          <div class="ways-icon">
            <i class="fas fa-water"></i>
          </div>
          <h3>Pool Day Pass</h3>
          <p><strong>From ₱60.</strong> Ages 6 and up ₱60, ages 3 to 5 ₱30, under 3 free.<br><br>
          Open 8 AM to 8 PM. Cottages for groups from ₱500.</p>
        </div>
        <div class="ways-card">
          <div class="ways-icon">
            <i class="fas fa-calendar-alt"></i>
          </div>
          <h3>Monthly Stays</h3>
          <p><strong>From ₱15,000 a month.</strong> Starlink WiFi, Solar Backup, Water and electricity included.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Highlights Section -->
  <section class="highlights-section">
    <div class="highlights-grid">
      <div class="highlight-item">
        <img src="../img/family suite.jpg" alt="Comfortable Rooms">
        <h2>Comfortable Rooms</h2>
        <p>Spacious, clean, and cozy accommodations designed for your comfort and relaxation.</p>
      </div>

      <div class="highlight-item">
        <img src="../img/whole mariden picture.jpg" alt="Swimming Pools">
        <h2>Swimming Pools</h2>
        <p>Take a dip in our two large pools — perfect for cooling down and enjoying the sunshine.</p>
      </div>

      <div class="highlight-item">
        <img src="../img/Views.png" alt="Nature & Views">
        <h2>Nature &amp; Views</h2>
        <p>Surrounded by lush greenery and fresh air — your quiet getaway in Siargao.</p>
      </div>
    </div>
  </section>

  <!-- WHY MARIDEN SECTION -->
  <section class="why-section">
    <div class="why-inner">
      <div class="why-label">Why Mariden</div>
      <h2>Why guests stay here</h2>

      <div class="why-grid">
        <div class="why-card">
          <div class="why-icon-circle">
            <i class="fas fa-plane"></i>
          </div>
          <h3>5 Mins from Siargao Airport</h3>
          <p>Enjoy a stress-free arrival and departure, with Siargao Airport just a quick 5-minute drive away.</p>
        </div>
        <div class="why-card">
          <div class="why-icon-circle">
            <i class="fas fa-wifi"></i>
          </div>
          <h3>High-Speed Starlink</h3>
          <p>Work remotely or stream seamlessly with our fast and reliable Starlink Wi-Fi.</p>
        </div>
        <div class="why-card">
          <div class="why-icon-circle">
            <i class="fas fa-sun"></i>
          </div>
          <h3>Reliable Solar Power</h3>
          <p>Stay comfortable with our uninterrupted backup solar power system.</p>
        </div>
        <div class="why-card">
          <div class="why-icon-circle">
            <i class="fas fa-water"></i>
          </div>
          <h3>Cool Off in Our Pool</h3>
          <p>Our sparkling clean pool is the heart of the resort, perfect for a refreshing dip from 8 AM to 8 PM.</p>
        </div>
        <div class="why-card">
          <div class="why-icon-circle">
            <i class="fas fa-moon"></i>
          </div>
          <h3>Quiet &amp; Peaceful</h3>
          <p>Escape the crowds and relax in our calm, serene environment surrounded by nature.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="site-footer">
    <div class="footer-grid">
      <div>
        <h3>Mariden Resort</h3>
        <p>Thoughtful Spaces. Timeless Stays in Brgy. Lobogon, Del Carmen, Siargao Island, Philippines.</p>
        <p><i class="fa-solid fa-clock"></i> Pool Hours: 8:00 AM – 8:00 PM</p>
      </div>
      <div>
        <h3>Quick Links</h3>
        <ul>
          <li><a href="home.php">Home</a></li>
          <li><a href="booking.php">Bookings</a></li>
          <li><a href="services.php">Services</a></li>
          <li><a href="amenities.php">Amenities</a></li>
          <li><a href="calendar.php">Availability</a></li>
          <li><a href="support.php">Support</a></li>
        </ul>
      </div>
      <div>
        <h3>Contact Us</h3>
        <p><i class="fa-solid fa-location-dot"></i> Brgy. Lobogon, Del Carmen, Siargao</p>
        <p><i class="fa-solid fa-envelope"></i> info@maridenresort.com</p>
        <p><i class="fa-solid fa-phone"></i> +63 917 123 4567</p>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <?php echo date("Y"); ?> Mariden Resort. All rights reserved.</p>
    </div>
  </footer>

</body>
</html>