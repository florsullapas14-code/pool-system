<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Amenities & Event Packages | Mariden Resort</title>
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

    /* 📦 SECTION HEADER */
    .section-header {
      text-align: center;
      margin: 60px 0 35px;
    }
    .section-label {
      font-size: 14px;
      color: #d4a028;
      text-transform: uppercase;
      letter-spacing: 2px;
      font-weight: 600;
      margin-bottom: 8px;
    }
    .section-header h2 {
      font-size: 28px;
      color: #2c2c2c;
    }

    /* 📦 GRIDS */
    .packages-grid, .cottages-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
    }

    /* 🃏 CARDS */
    .package-card, .cottage-card {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .package-card:hover, .cottage-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.08);
    }

    .card-img {
      width: 100%;
      height: 220px;
      object-fit: cover;
      display: block;
    }

    .card-body {
      padding: 22px;
    }
    .card-body h3 {
      font-size: 20px;
      color: #2c2c2c;
      margin-bottom: 8px;
    }
    .price-tag {
      font-size: 22px;
      font-weight: 700;
      color: #d4a028;
      margin-bottom: 12px;
    }
    .guest-tag {
      display: inline-block;
      background: #fff4d6;
      color: #925b00;
      font-size: 13px;
      padding: 5px 14px;
      border-radius: 20px;
      font-weight: 500;
      margin-bottom: 14px;
    }
    .card-body p {
      font-size: 14px;
      color: #666;
      line-height: 1.7;
      margin-bottom: 8px;
    }
    .card-body strong {
      color: #2c2c2c;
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

    /* 📱 RESPONSIVE */
    @media (max-width: 900px) {
      .packages-grid, .cottages-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    @media (max-width: 600px) {
      .packages-grid, .cottages-grid {
        grid-template-columns: 1fr;
      }
      .page-header h1 {
        font-size: 28px;
      }
      .section-header h2 {
        font-size: 24px;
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
  <a href="amenities.php" aria-current="page">Amenities</a>
  <a href="calendar.php">Calendar</a>
  <a href="support.php">Support</a>
</nav>

<main>
  <!-- 📝 PAGE HEADER -->
  <div class="page-header">
    <h1>Event Packages & Cottages</h1>
    <p>Find the perfect space and package for your special occasion</p>
  </div>

  <!-- 🎉 EVENT PACKAGES -->
  <div class="packages-grid">
    <!-- Package A -->
    <div class="package-card">
      <img src="../img/package A cottage.jpg" alt="Package A" class="card-img" onerror="this.style.visibility='hidden'">
      <div class="card-body">
        <h3>Package A</h3>
        <div class="price-tag">₱4,000</div>
        <span class="guest-tag">20 – 30 Guests</span>
        <p>Perfect for small gatherings and celebrations with family and friends.</p>
        <p><strong>Includes:</strong> ₱1,000 Cottage + FREE Videoke + Free Entrance for All Guests</p>
      </div>
    </div>

    <!-- Package B -->
    <div class="package-card">
      <img src="../img/package B cottage.jpg" alt="Package B" class="card-img" onerror="this.style.visibility='hidden'">
      <div class="card-body">
        <h3>Package B</h3>
        <div class="price-tag">₱5,000</div>
        <span class="guest-tag">50 – 60 Guests</span>
        <p>Ideal for company outings, reunions, and bigger celebrations.</p>
        <p><strong>Includes:</strong> ₱1,500 Cottage + FREE Videoke + Free Entrance for All Guests</p>
      </div>
    </div>

    <!-- Package C -->
    <div class="package-card">
      <img src="../img/whole mariden picture.jpg" alt="Package C" class="card-img" onerror="this.style.visibility='hidden'">
      <div class="card-body">
        <h3>Package C</h3>
        <div class="price-tag">₱10,000</div>
        <span class="guest-tag">Whole Resort</span>
        <p>Exclusive use of the entire resort — weddings, corporate events & special celebrations.</p>
        <p><strong>Includes:</strong> All Cottages Rental + FREE Videoke + Free Entrance for All Guests</p>
      </div>
    </div>
  </div>

  <!-- 🏡 COTTAGES SECTION -->
  <div class="section-header">
    <div class="section-label">Our Cottages</div>
    <h2>Day Use Cottages</h2>
  </div>

  <div class="cottages-grid">
    <!-- Cottage ₱1,500 -->
    <div class="cottage-card">
      <img src="../img/Views.png" alt="Large Cottage" class="card-img" onerror="this.style.visibility='hidden'">
      <div class="card-body">
        <h3>Large Cottage</h3>
        <div class="price-tag">₱1,500</div>
        <span class="guest-tag">50 – 60 Guests</span>
        <p>Our largest cottage — spacious and perfect for big family reunions and events.</p>
      </div>
    </div>

    <!-- Cottage ₱1,000 -->
    <div class="cottage-card">
      <img src="../img/packageee a.jpg" alt="Medium Cottage" class="card-img" onerror="this.style.visibility='hidden'">
      <div class="card-body">
        <h3>Medium Cottage</h3>
        <div class="price-tag">₱1,000</div>
        <span class="guest-tag">20 – 30 Guests</span>
        <p>Roomy and comfortable — great for birthdays and small group gatherings.</p>
      </div>
    </div>

    <!-- Cottage ₱500 -->
    <div class="cottage-card">
      <img src="../img/cotaggeee.jpg" alt="Small Cottage" class="card-img" onerror="this.style.visibility='hidden'">
      <div class="card-body">
        <h3>Small Cottage</h3>
        <div class="price-tag">₱500</div>
        <span class="guest-tag">10 – 15 Guests</span>
        <p>Cozy and intimate — perfect for a family picnic or a quiet day by the pool.</p>
      </div>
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