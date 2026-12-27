<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Support | Mariden Resort</title>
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
      max-width: 900px;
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

    /* 📦 GRID LAYOUT */
    .support-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 30px;
    }

    /* 📂 SECTION */
    .support-section h2 {
      font-size: 20px;
      color: #2c2c2c;
      margin-bottom: 20px;
      text-align: center;
    }

    /* 🃏 CARDS */
    .support-card {
      background: white;
      border-radius: 12px;
      padding: 22px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
      margin-bottom: 16px;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .support-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 6px 16px rgba(0,0,0,0.06);
    }
    .support-card i {
      font-size: 20px;
      color: #d4a028;
      margin-bottom: 10px;
      display: inline-block;
    }
    .support-card h3 {
      font-size: 16px;
      color: #2c2c2c;
      margin-bottom: 6px;
    }
    .support-card p {
      font-size: 14px;
      color: #666;
      line-height: 1.6;
    }
    .support-card p a {
      color: #d4a028;
      text-decoration: none;
    }
    .support-card p a:hover {
      text-decoration: underline;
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
    @media (max-width: 700px) {
      .support-grid {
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
  <a href="calendar.php">Calendar</a>
  <a href="support.php" aria-current="page">Support</a>
</nav>

<main>
  <!-- 📝 HEADER -->
  <div class="page-header">
    <h1>How Can We Help?</h1>
    <p>Have a question? Need assistance? We're here for you.</p>
  </div>

  <!-- 📦 TWO COLUMNS -->
  <div class="support-grid">
    <!-- 💬 ASSISTANCE -->
    <div class="support-section">
      <h2>Need Assistance?</h2>

      <div class="support-card">
        <i class="fas fa-concierge-bell"></i>
        <h3>Contact Front Desk</h3>
        <p>Talk to our team anytime during your stay.</p>
      </div>

      <div class="support-card">
        <i class="fas fa-bed"></i>
        <h3>Room Issues</h3>
        <p>Report maintenance or comfort concerns in your room.</p>
      </div>

      <div class="support-card">
        <i class="fas fa-file-invoice-dollar"></i>
        <h3>Payment Questions</h3>
        <p>Invoices, receipts, and payment concerns.</p>
      </div>

      <div class="support-card">
        <i class="fas fa-calendar-times"></i>
        <h3>Booking Help</h3>
        <p>Modify, reschedule, or cancel your reservation.</p>
      </div>
    </div>

    <!-- 📞 CONTACT INFO -->
    <div class="support-section">
      <h2>Contact Information</h2>

      <div class="support-card">
        <i class="fas fa-phone"></i>
        <h3>Phone</h3>
        <p><a href="tel:+639123135456">+63 912 313 5456</a></p>
      </div>

      <div class="support-card">
        <i class="fas fa-envelope"></i>
        <h3>Email</h3>
        <p><a href="mailto:maridenresort@gmail.com">maridenresort@gmail.com</a></p>
      </div>

      <div class="support-card">
        <i class="fas fa-map-marker-alt"></i>
        <h3>Address</h3>
        <p>Brgy. Lobogon, Del Carmen<br>Siargao, Surigao del Norte</p>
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