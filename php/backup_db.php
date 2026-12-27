<?php
require_once "db_connect.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$backupDir = __DIR__ . DIRECTORY_SEPARATOR . "backups";
if (!is_dir($backupDir)) {
    @mkdir($backupDir, 0777, true);
}

$message = "";

function generateSqlBackup(mysqli $conn, string $dbName = ''): string {
    $output = "-- Mariden Resort Database Backup\n";
    $output .= "-- Generated: " . date("Y-m-d H:i:s") . "\n";
    if ($dbName !== '') {
        $output .= "-- Database: `" . $dbName . "`\n";
    }
    $output .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";

    $tables = [];
    $resTables = $conn->query("SHOW TABLES");
    if ($resTables) {
        while ($row = $resTables->fetch_array()) {
            $tables[] = $row[0];
        }
    }

    foreach ($tables as $table) {
        $output .= "-- --------------------------------------------------------\n";
        $output .= "-- Table structure for `" . $table . "`\n";
        $output .= "-- --------------------------------------------------------\n";
        $output .= "DROP TABLE IF EXISTS `" . $table . "`;\n";

        $resCreate = $conn->query("SHOW CREATE TABLE `" . $table . "`");
        if ($resCreate && $createRow = $resCreate->fetch_assoc()) {
            $createSql = $createRow['Create Table'] ?? '';
            $output .= $createSql . ";\n\n";
        }

        $resData = $conn->query("SELECT * FROM `" . $table . "`");
        if ($resData && $resData->num_rows > 0) {
            $output .= "-- Dumping data for `" . $table . "`\n";
            while ($row = $resData->fetch_assoc()) {
                $vals = [];
                foreach ($row as $val) {
                    if ($val === null) {
                        $vals[] = "NULL";
                    } elseif (is_int($val) || is_float($val)) {
                        $vals[] = (string)$val;
                    } else {
                        $vals[] = "'" . $conn->real_escape_string((string)$val) . "'";
                    }
                }
                $output .= "INSERT INTO `" . $table . "` VALUES (" . implode(", ", $vals) . ");\n";
            }
            $output .= "\n";
        }
    }

    $output .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $output;
}

// Download backup .sql file
if (isset($_GET['download']) && isset($conn) && $conn instanceof mysqli) {
    $dbRes = $conn->query("SELECT DATABASE() AS db_name");
    $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
    $dbName = $dbRow['db_name'] ?? 'pool_db';

    $sqlDump = generateSqlBackup($conn, $dbName);
    $fileName = $dbName . "_backup_" . date("Y-m-d_H-i-s") . ".sql";

    header("Content-Type: application/sql; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"" . $fileName . "\"");
    header("Content-Length: " . strlen($sqlDump));
    echo $sqlDump;
    exit;
}

// Save backup to server folder
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['create_backup']) && isset($conn) && $conn instanceof mysqli) {
    $dbRes = $conn->query("SELECT DATABASE() AS db_name");
    $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
    $dbName = $dbRow['db_name'] ?? 'pool_db';

    $sqlDump = generateSqlBackup($conn, $dbName);
    $fileName = $dbName . "_backup_" . date("Y-m-d_H-i-s") . ".sql";
    $fullPath = $backupDir . DIRECTORY_SEPARATOR . $fileName;

    if (file_put_contents($fullPath, $sqlDump) !== false) {
        $message = "<div style='background:#e8f5e9; color:#2e7d32; padding:12px 16px; border-radius:8px; margin-bottom:20px;'>✅ Backup saved: <strong>" . htmlspecialchars($fileName) . "</strong></div>";
    } else {
        $message = "<div style='background:#ffe6e6; color:#c62828; padding:12px 16px; border-radius:8px; margin-bottom:20px;'>❌ Failed to save backup file in <code>backups/</code> folder.</div>";
    }
}

// List existing backups
$savedBackups = [];
if (is_dir($backupDir)) {
    $files = glob($backupDir . DIRECTORY_SEPARATOR . "*.sql");
    if ($files) {
        rsort($files);
        foreach ($files as $f) {
            $savedBackups[] = [
                'name' => basename($f),
                'size' => filesize($f),
                'date' => date("M d, Y h:i A", filemtime($f))
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Database Backup | Mariden Resort</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Segoe UI', Roboto, sans-serif; background: #f4f6f5; color: #222; display: flex; min-height: 100vh; }
    .sidebar { width: 240px; background: #0c3b28; color: #fff; padding: 20px 12px; flex-shrink: 0; }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 17px; padding: 8px 12px 20px; }
    .brand img { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; }
    .nav-link { display: flex; align-items: center; gap: 12px; color: #dce7e2; text-decoration: none; padding: 12px 14px; border-radius: 10px; margin-bottom: 4px; font-size: 14px; }
    .nav-link:hover, .nav-link.active { background: #155239; color: #fff; }
    .main { flex: 1; padding: 32px; max-width: 1100px; }
    .card { background: #fff; border-radius: 12px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.04); margin-bottom: 24px; }
    .actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 16px; }
    .btn { display: inline-flex; align-items: center; gap: 8px; padding: 11px 18px; border-radius: 8px; border: none; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; }
    .btn-primary { background: #0f5132; color: #fff; }
    .btn-gold { background: #d4a028; color: #fff; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 14px; }
    th, td { text-align: left; padding: 12px; border-bottom: 1px solid #eee; }
    th { color: #555; font-size: 13px; text-transform: uppercase; }
  </style>
</head>
<body>
  <aside class="sidebar">
    <div class="brand">
      <img src="../img/logo.png" alt="Logo" onerror="this.style.display='none'">
      <span>Mariden Resort</span>
    </div>
    <a class="nav-link" href="dashboard.php"><i class="fas fa-th-large"></i> Dashboard Overview</a>
    <a class="nav-link" href="bookings.php"><i class="fas fa-calendar-check"></i> Manage Bookings</a>
    <a class="nav-link" href="guests.php"><i class="fas fa-users"></i> Manage Guests</a>
    <a class="nav-link" href="rooms.php"><i class="fas fa-bed"></i> Manage Rooms</a>
    <a class="nav-link" href="payments.php"><i class="fas fa-wallet"></i> Payments</a>
    <a class="nav-link" href="staff.php"><i class="fas fa-user-tie"></i> Staff Management</a>
    <a class="nav-link" href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
    <a class="nav-link active" href="backup.php"><i class="fas fa-database"></i> Backup</a>
  </aside>

  <main class="main">
    <h1 style="margin-bottom: 6px;">Database Backup</h1>
    <p style="color:#666; margin-bottom: 24px;">Create and download SQL backups of your resort database.</p>

    <?php if ($message) echo $message; ?>

    <div class="card">
      <h3>Create Backup</h3>
      <p style="color:#666; font-size:14px; margin-top:6px;">Save a `.sql` snapshot to the server or download it directly to your computer.</p>
      <form method="POST" class="actions">
        <button type="submit" name="create_backup" class="btn btn-primary">
          <i class="fas fa-save"></i> Save Backup to Server
        </button>
        <a href="backup_db.php?download=1" class="btn btn-gold">
         <i class="fas fa-download"></i> Download .SQL Now
        </a>
      </form>
    </div>

    <div class="card">
      <h3>Saved Backups</h3>
      <table>
        <thead>
          <tr>
            <th>File Name</th>
            <th>Date Created</th>
            <th>Size</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($savedBackups)): ?>
            <tr><td colspan="3" style="color:#777;">No server backups saved yet.</td></tr>
          <?php else: ?>
            <?php foreach ($savedBackups as $b): ?>
              <tr>
                <td><?php echo htmlspecialchars($b['name']); ?></td>
                <td><?php echo htmlspecialchars($b['date']); ?></td>
                <td><?php echo number_format($b['size'] / 1024, 2); ?> KB</td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>