<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
require_once "../db_connect.php";

// Get statistics
$total_customers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users"))['count'] ?? 0;
$total_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings"))['count'] ?? 0;
$pending_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE status='pending'"))['count'] ?? 0;
$approved_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE status='approved'"))['count'] ?? 0;

// Get recent bookings
$recent_bookings = mysqli_query($conn, "SELECT * FROM bookings ORDER BY created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard | Mariden Resort Admin</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Roboto, sans-serif;
    }

    body {
      background: #fefdf9;
      color: #2c2c2c;
      display: flex;
      min-height: 100vh;
    }

    /* 📌 SIDEBAR */
    .sidebar {
      width: 260px;
      background: #1a4034;
      color: white;
      display: flex;
      flex-direction: column;
      position: fixed;
      height: 100vh;
      left: 0;
      top: 0;
    }

    .sidebar-header {
      padding: 25px 20px;
      border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .sidebar-header .logo-wrap {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .sidebar-header img {
      width: 42px;
      height: 42px;
      border-radius: 8px;
      object-fit: cover;
      background: white;
      padding: 4px;
    }

    .sidebar-header h2 {
      font-size: 16px;
      font-weight: 600;
      line-height: 1.4;
    }

    .sidebar-header span {
      font-size: 12px;
      color: #94b0a6;
      font-weight: 400;
    }

    .sidebar-nav {
      flex: 1;
      padding: 20px 0;
    }

    .sidebar-nav a {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 14px 24px;
      color: #c8d3ce;
      text-decoration: none;
      font-size: 14px;
      transition: all 0.25s ease;
      border-left: 3px solid transparent;
    }

    .sidebar-nav a:hover {
      background: rgba(255,255,255,0.05);
      color: white;
    }

    .sidebar-nav a.active {
      background: rgba(212, 160, 40, 0.12);
      color: #e6c26f;
      border-left-color: #d4a028;
    }

    .sidebar-nav a i {
      width: 18px;
      text-align: center;
      font-size: 16px;
    }

    .sidebar-footer {
      padding: 20px;
      border-top: 1px solid rgba(255,255,255,0.1);
    }

    .sidebar-footer a {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 0;
      color: #94b0a6;
      text-decoration: none;
      font-size: 14px;
      transition: color 0.2s;
    }

    .sidebar-footer a:hover {
      color: white;
    }

    /* 📌 MAIN CONTENT */
    .main-content {
      flex: 1;
      margin-left: 260px;
      padding: 30px 40px;
    }

    .page-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 35px;
    }

    .page-title small {
      color: #999;
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    .page-title h1 {
      font-size: 34px;
      color: #2c2c2c;
      margin-top: 4px;
    }

    .admin-badge {
      display: flex;
      align-items: center;
      gap: 10px;
      background: white;
      padding: 8px 16px;
      border-radius: 8px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.04);
    }

    .admin-badge i {
      color: #d4a028;
      font-size: 18px;
    }

    .admin-badge span {
      font-size: 14px;
      font-weight: 500;
    }

    /* 📊 STATS GRID */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
      margin-bottom: 35px;
    }

    .stat-card {
      background: white;
      padding: 25px;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    }

    .stat-icon {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      margin-bottom: 15px;
    }

    .stat-icon.blue { background: #eef4ff; color: #3b7cd3; }
    .stat-icon.orange { background: #fff6e7; color: #d4a028; }
    .stat-icon.green { background: #e8f5e9; color: #4c955f; }
    .stat-icon.purple { background: #f4efff; color: #8b5cf6; }

    .stat-card h3 {
      font-size: 30px;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .stat-card p {
      font-size: 13px;
      color: #888;
    }

    /* 📋 CONTENT GRIDS */
    .content-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 25px;
    }

    .panel {
      background: white;
      border-radius: 12px;
      padding: 25px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    }

    .panel-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 12px;
      border-bottom: 1px solid #f2f2f2;
    }

    .panel-header h3 {
      font-size: 15px;
      color: #996e00;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-weight: 600;
    }

    .panel-header a {
      font-size: 13px;
      color: #d4a028;
      text-decoration: none;
      font-weight: 500;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    table th {
      text-align: left;
      font-size: 12px;
      color: #aaa;
      text-transform: uppercase;
      padding-bottom: 12px;
      letter-spacing: 0.5px;
    }

    table td {
      padding: 12px 0;
      font-size: 14px;
      border-bottom: 1px solid #f7f7f7;
    }

    .status {
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
      display: inline-block;
    }

    .status.approved, .status.confirmed, .status.active {
      background: #e8f5e9;
      color: #2e7d32;
    }

    .status.pending, .status.inreview {
      background: #fff6e7;
      color: #b8860b;
    }

    .status.cancelled, .status.unavailable {
      background: #fde8e8;
      color: #c62828;
    }

    .empty-state {
      text-align: center;
      padding: 30px;
      color: #aaa;
      font-size: 14px;
    }

    /* RESPONSIVE */
    @media (max-width: 1200px) {
      .stats-grid { grid-template-columns: repeat(2, 1fr); }
      .content-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 768px) {
      .sidebar { width: 220px; }
      .main-content { margin-left: 220px; padding: 20px; }
      .stats-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<!-- 📌 SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-header">
    <div class="logo-wrap">
      <img src="../img/logo.png" alt="Mariden Resort" onerror="this.style.display='none'">
      <div>
        <h2>Mariden Resort<br><span>ADMIN PORTAL</span></h2>
      </div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="bookings.php"><i class="fas fa-calendar-check"></i> Reservation Management</a>
    <a href="customers.php"><i class="fas fa-users"></i> Customer Management</a>
    <a href="inquiries.php"><i class="fas fa-envelope"></i> Inquiries</a>
    <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
  </nav>

  <div class="sidebar-footer">
    <a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> View Website</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</aside>

<!-- 📌 MAIN CONTENT -->
<div class="main-content">
  <div class="page-top">
    <div class="page-title">
      <small>Mariden Resort Operations</small>
      <h1>Dashboard</h1>
    </div>
    <div class="admin-badge">
      <i class="fas fa-user-circle"></i>
      <span>Resort Owner — Super Admin</span>
    </div>
  </div>

  <!-- 📊 STATS -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-users"></i></div>
      <h3><?= $total_customers ?></h3>
      <p>Total Customers</p>
    </div>
    <div class="stat-card">
      <div class="stat-icon orange"><i class="fas fa-calendar-alt"></i></div>
      <h3><?= $total_bookings ?></h3>
      <p>Total Bookings</p>
    </div>
    <div class="stat-card">
      <div class="stat-icon purple"><i class="fas fa-clock"></i></div>
      <h3><?= $pending_bookings ?></h3>
      <p>Pending Bookings</p>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
      <h3><?= $approved_bookings ?></h3>
      <p>Approved</p>
    </div>
  </div>

  <!-- 📋 PANELS -->
  <div class="content-grid">
    <!-- RECENT RESERVATIONS -->
    <div class="panel">
      <div class="panel-header">
        <h3>Recent Reservations</h3>
        <a href="bookings.php">Manage reservations</a>
      </div>
      <table>
        <thead>
          <tr>
            <th>REF</th>
            <th>GUEST</th>
            <th>DATE</th>
            <th>GUESTS</th>
            <th>STATUS</th>
          </tr>
        </thead>
        <tbody>
          <?php if (mysqli_num_rows($recent_bookings) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($recent_bookings)): ?>
            <tr>
              <td><strong>#<?= substr($row['id'] ?? '000', 0, 8) ?></strong></td>
              <td><?= htmlspecialchars($row['full_name'] ?? 'Guest') ?></td>
              <td><?= date('M j, Y', strtotime($row['check_in'] ?? 'now')) ?></td>
              <td><?= $row['guests'] ?? 1 ?></td>
              <td>
                <span class="status <?= ($row['status'] ?? 'pending') ?>">
                  <?= ucfirst($row['status'] ?? 'pending') ?>
                </span>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5" class="empty-state">No reservations yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- NEW CUSTOMERS -->
    <div class="panel">
      <div class="panel-header">
        <h3>New Customers</h3>
        <a href="customers.php">Manage customers</a>
      </div>
      <table>
        <thead>
          <tr>
            <th>NAME</th>
            <th>EMAIL</th>
            <th>STATUS</th>
            <th>JOINED</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $recent_users = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC LIMIT 5");
          if (mysqli_num_rows($recent_users) > 0):
            while ($user = mysqli_fetch_assoc($recent_users)):
          ?>
          <tr>
            <td><strong><?= htmlspecialchars($user['firstname'] . ' ' . ($user['lastname'] ?? '')) ?></strong></td>
            <td><?= htmlspecialchars($user['email']) ?></td>
            <td><span class="status active">Active</span></td>
            <td><?= date('M j, Y', strtotime($user['created_at'] ?? 'now')) ?></td>
          </tr>
          <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="4" class="empty-state">No customers yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- RECENT INQUIRIES -->
    <div class="panel">
      <div class="panel-header">
        <h3>Recent Inquiries</h3>
        <a href="inquiries.php">Manage inquiries</a>
      </div>
      <table>
        <thead>
          <tr>
            <th>NAME</th>
            <th>SUBJECT</th>
            <th>MESSAGE</th>
            <th>DATE</th>
            <th>STATUS</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td colspan="5" class="empty-state">Inquiries will appear here.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- QUICK INFO -->
    <div class="panel">
      <div class="panel-header">
        <h3>Quick Overview</h3>
        <span style="font-size:12px; color:#999;"><?= date('l, F j, Y') ?></span>
      </div>
      <table>
        <tbody>
          <tr>
            <td><strong>Pending Bookings</strong></td>
            <td><?= $pending_bookings ?></td>
          </tr>
          <tr>
            <td><strong>Today's Bookings</strong></td>
            <td>—</td>
          </tr>
          <tr>
            <td><strong>Total Revenue</strong></td>
            <td>₱ —</td>
          </tr>
          <tr>
            <td><strong>Active Guests</strong></td>
            <td>—</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

</body>
</html>
