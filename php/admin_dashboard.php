<?php
session_start();
require_once "db_connect.php";

// Redirect to login if not logged in
if (empty($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Restrict access to admin accounts only
$role = strtolower(trim($_SESSION['role'] ?? ''));
if ($role !== 'admin' && $role !== 'administrator') {
    header("Location: home.php");
    exit;
}

function buildSqlBackupDump(mysqli $conn, string $dbName = ''): string {
    $sql  = "-- Mariden Resort Database Backup\n";
    $sql .= "-- Generated: " . date("Y-m-d H:i:s") . "\n";
    if ($dbName !== '') {
        $sql .= "-- Database: `" . $dbName . "`\n";
    }
    $sql .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";

    $tables = [];
    $resT = @$conn->query("SHOW TABLES");
    if ($resT) {
        while ($row = $resT->fetch_array()) {
            $tables[] = $row[0];
        }
    }

    foreach ($tables as $table) {
        $sql .= "DROP TABLE IF EXISTS `" . $table . "`;\n";
        $resC = @$conn->query("SHOW CREATE TABLE `" . $table . "`");
        if ($resC && $cRow = $resC->fetch_assoc()) {
            $sql .= ($cRow['Create Table'] ?? '') . ";\n\n";
        }

        $resD = @$conn->query("SELECT * FROM `" . $table . "`");
        if ($resD && $resD->num_rows > 0) {
            while ($r = $resD->fetch_assoc()) {
                $vals = [];
                foreach ($r as $v) {
                    if ($v === null) {
                        $vals[] = "NULL";
                    } elseif (is_int($v) || is_float($v)) {
                        $vals[] = (string)$v;
                    } else {
                        $vals[] = "'" . $conn->real_escape_string((string)$v) . "'";
                    }
                }
                $sql .= "INSERT INTO `" . $table . "` VALUES (" . implode(", ", $vals) . ");\n";
            }
            $sql .= "\n";
        }
    }

    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $sql;
}

// Handle direct .SQL download
if (isset($_GET['download_backup']) && $_GET['download_backup'] === '1') {
    if (isset($conn) && $conn instanceof mysqli) {
        $dbRes = @$conn->query("SELECT DATABASE() AS db_name");
        $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
        $dbName = $dbRow['db_name'] ?? 'pool_db';

        $dump = buildSqlBackupDump($conn, $dbName);
        $fileName = $dbName . "_backup_" . date("Y-m-d_H-i-s") . ".sql";

        header("Content-Type: application/sql; charset=utf-8");
        header("Content-Disposition: attachment; filename=\"" . $fileName . "\"");
        header("Content-Length: " . strlen($dump));
        echo $dump;
        exit;
    }
    die("Database connection not available.");
}

// Handle Save Backup to server folder
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_server_backup'])) {
    if (isset($conn) && $conn instanceof mysqli) {
        $dbRes = @$conn->query("SELECT DATABASE() AS db_name");
        $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
        $dbName = $dbRow['db_name'] ?? 'pool_db';

        $dump = buildSqlBackupDump($conn, $dbName);
        $fileName = $dbName . "_backup_" . date("Y-m-d_H-i-s") . ".sql";
        $backupDir = __DIR__ . DIRECTORY_SEPARATOR . "backups";
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0777, true);
        }

        if (@file_put_contents($backupDir . DIRECTORY_SEPARATOR . $fileName, $dump) !== false) {
            $_SESSION['flash_feedback'] = "Backup saved to server: " . $fileName;
        } else {
            $_SESSION['flash_error'] = "Unable to save backup file to backups/ folder.";
        }
    } else {
        $_SESSION['flash_error'] = "Database connection not available.";
    }
    header("Location: admin_dashboard.php?tab=backup");
    exit;
}

$adminName   = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Admin';
$adminAvatar = $_SESSION['avatar'] ?? $_SESSION['profile_pic'] ?? '../img/flor.jpg';
$feedback    = "";
$errorMsg    = "";

if (!empty($_SESSION['flash_feedback'])) {
    $feedback = (string)$_SESSION['flash_feedback'];
    unset($_SESSION['flash_feedback']);
}
if (!empty($_SESSION['flash_error'])) {
    $errorMsg = (string)$_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

$activeTab = $_GET['tab'] ?? 'overview';
if (!in_array($activeTab, ['overview', 'bookings', 'guests', 'rooms', 'payments', 'staff', 'reports', 'backup'], true)) {
    $activeTab = 'overview';
}

// Helper functions for safe database reads
function safeScalar($conn, $sql, $default = 0) {
    if (!$conn) return $default;
    $res = @$conn->query($sql);
    if ($res && $row = $res->fetch_row()) {
        return $row[0] ?? $default;
    }
    return $default;
}

function safeRows($conn, $sql) {
    $rows = [];
    if (!$conn) return $rows;
    $res = @$conn->query($sql);
    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function getTableColumns(mysqli $conn, string $table): array {
    $cols = [];
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return $cols;
    }
    $res = @$conn->query("SHOW COLUMNS FROM `$table`");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            if (!empty($r['Field'])) {
                $cols[] = (string)$r['Field'];
            }
        }
    }
    return $cols;
}

function tableExists(mysqli $conn, string $table): bool {
    return count(getTableColumns($conn, $table)) > 0;
}

function computeBookingAmount(array $bRow): float {
    $amount = (float)($bRow['total_amount'] ?? $bRow['amount'] ?? 0);
    if ($amount > 0) {
        return $amount;
    }
    $rt = (string)($bRow['room_type'] ?? '');
    if ($rt !== '' && preg_match('/₱\s*([\d,]+(?:\.\d{1,2})?)/u', $rt, $m)) {
        $amount = (float)str_replace(',', '', $m[1]);
        $d1 = !empty($bRow['check_in']) ? strtotime((string)$bRow['check_in']) : false;
        $d2 = !empty($bRow['check_out']) ? strtotime((string)$bRow['check_out']) : false;
        $nights = ($d1 && $d2 && $d2 > $d1) ? (int)ceil(($d2 - $d1) / 86400) : 1;
        $isDayUse = (stripos($rt, 'Cottage') !== false || stripos($rt, 'Package') !== false);
        if (!$isDayUse) {
            $amount = $amount * max(1, $nights);
        }
    }
    return $amount;
}

function classifyBookingCategory(string $roomType): string {
    $rt = strtolower($roomType);
    if (strpos($rt, 'entrance') !== false) {
        return 'Entrance';
    }
    if (strpos($rt, 'cottage') !== false || strpos($rt, 'package') !== false) {
        return 'Cottage';
    }
    return 'Room';
}

// Detect actual primary key and status column in bookings table
$bookingCols = [];
$pkCol       = null;
$statusCol   = null;

if (isset($conn) && $conn instanceof mysqli) {
    $bookingCols = getTableColumns($conn, 'bookings');

    $pkRes = @$conn->query("SHOW KEYS FROM `bookings` WHERE Key_name = 'PRIMARY'");
    if ($pkRes && $pkRow = $pkRes->fetch_assoc()) {
        $pkCol = $pkRow['Column_name'];
    }
    if (!$pkCol) {
        foreach (['id', 'booking_id', 'reservation_id'] as $candPk) {
            if (in_array($candPk, $bookingCols, true)) {
                $pkCol = $candPk;
                break;
            }
        }
    }

    foreach (['status', 'booking_status', 'state'] as $candSt) {
        if (in_array($candSt, $bookingCols, true)) {
            $statusCol = $candSt;
            break;
        }
    }
}

// Handle Add Staff action + save directly to database
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_staff'])) {
    $staffName     = trim((string)($_POST['staff_name'] ?? ''));
    $staffUsername = trim((string)($_POST['staff_username'] ?? ''));
    $staffEmail    = trim((string)($_POST['staff_email'] ?? ''));
    $staffPhone    = trim((string)($_POST['staff_phone'] ?? ''));
    $staffRole     = trim((string)($_POST['staff_role'] ?? 'Staff'));
    $staffPass     = (string)($_POST['staff_password'] ?? '');

    if ($staffName === '' || ($staffUsername === '' && $staffEmail === '')) {
        $_SESSION['flash_error'] = "Please enter the staff member's name and username or email.";
        header("Location: admin_dashboard.php?tab=staff");
        exit;
    }

    if ($staffUsername === '' && $staffEmail !== '') {
        $staffUsername = strstr($staffEmail, '@', true) ?: $staffEmail;
    }

    if ($staffEmail !== '' && !filter_var($staffEmail, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash_error'] = "Please enter a valid email address for the staff member.";
        header("Location: admin_dashboard.php?tab=staff");
        exit;
    }

    $savedAny = false;
    $dbErr    = "";

    if (isset($conn) && $conn instanceof mysqli && tableExists($conn, 'staff')) {
        $staffCols = getTableColumns($conn, 'staff');
        $insertMap = [];

        foreach (['name', 'full_name', 'staff_name'] as $c) {
            if (in_array($c, $staffCols, true)) {
                $insertMap[$c] = $staffName;
            }
        }
        foreach (['username', 'user_name'] as $c) {
            if (in_array($c, $staffCols, true)) {
                $insertMap[$c] = $staffUsername;
            }
        }
        if ($staffEmail !== '') {
            foreach (['email', 'email_address'] as $c) {
                if (in_array($c, $staffCols, true)) {
                    $insertMap[$c] = $staffEmail;
                }
            }
        }
        if ($staffPhone !== '') {
            foreach (['phone', 'contact', 'contact_number', 'mobile'] as $c) {
                if (in_array($c, $staffCols, true)) {
                    $insertMap[$c] = $staffPhone;
                }
            }
        }
        foreach (['role', 'position', 'job_title', 'designation'] as $c) {
            if (in_array($c, $staffCols, true)) {
                $insertMap[$c] = ($staffRole !== '' ? $staffRole : 'Staff');
            }
        }
        if (in_array('status', $staffCols, true)) {
            $insertMap['status'] = 'Active';
        }
        if ($staffPass !== '') {
            $hashed = password_hash($staffPass, PASSWORD_DEFAULT);
            foreach (['password', 'password_hash'] as $c) {
                if (in_array($c, $staffCols, true)) {
                    $insertMap[$c] = $hashed;
                }
            }
        }

        if (!empty($insertMap)) {
            $fields = array_keys($insertMap);
            $placeholders = implode(', ', array_fill(0, count($fields), '?'));
            $types = str_repeat('s', count($fields));
            $values = array_values($insertMap);
            $quoted = implode(', ', array_map(fn($f) => "`$f`", $fields));

            $stmtS = @$conn->prepare("INSERT INTO `staff` ($quoted) VALUES ($placeholders)");
            if ($stmtS) {
                $stmtS->bind_param($types, ...$values);
                if ($stmtS->execute()) {
                    $savedAny = true;
                } else {
                    $dbErr = $stmtS->error;
                }
                $stmtS->close();
            } else {
                $dbErr = $conn->error;
            }
        }
    }

    if (isset($conn) && $conn instanceof mysqli && tableExists($conn, 'users')) {
        $userCols = getTableColumns($conn, 'users');
        $alreadyInUsers = false;

        if (in_array('username', $userCols, true)) {
            $chkU = @$conn->prepare("SELECT 1 FROM `users` WHERE `username` = ? LIMIT 1");
            if ($chkU) {
                $chkU->bind_param("s", $staffUsername);
                $chkU->execute();
                if ($chkU->get_result()->num_rows > 0) {
                    $alreadyInUsers = true;
                }
                $chkU->close();
            }
        }
        if (!$alreadyInUsers && $staffEmail !== '' && in_array('email', $userCols, true)) {
            $chkE = @$conn->prepare("SELECT 1 FROM `users` WHERE `email` = ? LIMIT 1");
            if ($chkE) {
                $chkE->bind_param("s", $staffEmail);
                $chkE->execute();
                if ($chkE->get_result()->num_rows > 0) {
                    $alreadyInUsers = true;
                }
                $chkE->close();
            }
        }

        if (!$alreadyInUsers) {
            $uMap = [];
            foreach (['name', 'full_name'] as $c) {
                if (in_array($c, $userCols, true)) {
                    $uMap[$c] = $staffName;
                }
            }
            if (in_array('username', $userCols, true)) {
                $uMap['username'] = $staffUsername;
            }
            if ($staffEmail !== '' && in_array('email', $userCols, true)) {
                $uMap['email'] = $staffEmail;
            }
            if ($staffPhone !== '') {
                foreach (['phone', 'contact', 'contact_number'] as $c) {
                    if (in_array($c, $userCols, true)) {
                        $uMap[$c] = $staffPhone;
                    }
                }
            }
            if (in_array('role', $userCols, true)) {
                $uMap['role'] = 'staff';
            }
            if (in_array('status', $userCols, true)) {
                $uMap['status'] = 'Active';
            }
            $rawSecret = ($staffPass !== '') ? $staffPass : bin2hex(random_bytes(8));
            $hashedPwd = password_hash($rawSecret, PASSWORD_DEFAULT);
            foreach (['password', 'password_hash'] as $c) {
                if (in_array($c, $userCols, true)) {
                    $uMap[$c] = $hashedPwd;
                }
            }

            if (!empty($uMap)) {
                $uFields = array_keys($uMap);
                $uMarks = implode(', ', array_fill(0, count($uFields), '?'));
                $uTypes = str_repeat('s', count($uFields));
                $uVals = array_values($uMap);
                $uQuoted = implode(', ', array_map(fn($f) => "`$f`", $uFields));

                $stmtU = @$conn->prepare("INSERT INTO `users` ($uQuoted) VALUES ($uMarks)");
                if ($stmtU) {
                    $stmtU->bind_param($uTypes, ...$uVals);
                    if ($stmtU->execute()) {
                        $savedAny = true;
                    } elseif (!$savedAny) {
                        $dbErr = $stmtU->error;
                    }
                    $stmtU->close();
                } elseif (!$savedAny) {
                    $dbErr = $conn->error;
                }
            }
        }
    }

    if ($savedAny) {
        $_SESSION['flash_feedback'] = "Staff member \"" . $staffName . "\" has been added and saved to the database.";
    } else {
        $_SESSION['flash_error'] = "Unable to save staff record" . ($dbErr !== "" ? ": " . $dbErr : ".");
    }
    header("Location: admin_dashboard.php?tab=staff");
    exit;
}

// Handle Delete Booking action
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_booking_id'])) {
    $activeTab = 'bookings';
    $deleteId  = (int)$_POST['delete_booking_id'];

    if ($deleteId <= 0) {
        $errorMsg = "Invalid booking ID for deletion.";
    } elseif (!$pkCol) {
        $errorMsg = "Could not find primary key column in bookings table.";
    } else {
        $stmtDelPay = @$conn->prepare("DELETE FROM `payments` WHERE `booking_id` = ?");
        if ($stmtDelPay) {
            $stmtDelPay->bind_param("i", $deleteId);
            $stmtDelPay->execute();
            $stmtDelPay->close();
        }

        $stmtDel = @$conn->prepare("DELETE FROM `bookings` WHERE `$pkCol` = ?");
        if ($stmtDel) {
            $stmtDel->bind_param("i", $deleteId);
            if ($stmtDel->execute()) {
                if ($stmtDel->affected_rows > 0) {
                    $feedback = "Booking #" . $deleteId . " has been deleted.";
                } else {
                    $errorMsg = "No matching booking found for ID #" . $deleteId . ".";
                }
            } else {
                $errorMsg = "Unable to delete booking: " . $stmtDel->error;
            }
            $stmtDel->close();
        } else {
            $errorMsg = "Unable to prepare delete query: " . $conn->error;
        }
    }
}

// Handle Approve / Cancel Booking actions directly in dashboard + sync payment status
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['booking_action'], $_POST['booking_id'])) {
    $activeTab = 'bookings';
    $bookingId = (int)$_POST['booking_id'];
    $action    = strtolower(trim($_POST['booking_action']));
    $newStatus = '';

    if ($action === 'approve') {
        $newStatus = 'Confirmed';
    } elseif ($action === 'cancel') {
        $newStatus = 'Cancelled';
    }

    if ($bookingId <= 0 || $newStatus === '') {
        $errorMsg = "Invalid booking ID or action.";
    } elseif (!$pkCol || !$statusCol) {
        $errorMsg = "Could not find primary key or status column in bookings table.";
    } else {
        $sqlUpd = "UPDATE `bookings` SET `$statusCol` = ? WHERE `$pkCol` = ?";
        $stmtUpd = @$conn->prepare($sqlUpd);
        if ($stmtUpd) {
            $stmtUpd->bind_param("si", $newStatus, $bookingId);
            if ($stmtUpd->execute()) {
                if ($stmtUpd->affected_rows > 0) {
                    if ($newStatus === 'Confirmed') {
                        $bGuest  = 'Guest #' . $bookingId;
                        $bMethod = 'Cash';
                        $bAmount = 0.0;

                        $stmtB = @$conn->prepare("SELECT * FROM `bookings` WHERE `$pkCol` = ? LIMIT 1");
                        if ($stmtB) {
                            $stmtB->bind_param("i", $bookingId);
                            $stmtB->execute();
                            $resB = $stmtB->get_result();
                            if ($resB && $bRow = $resB->fetch_assoc()) {
                                $bGuest = trim((string)($bRow['guest_name'] ?? $bRow['customer_name'] ?? $bRow['full_name'] ?? ''));
                                if ($bGuest === '') {
                                    $bGuest = 'Guest #' . $bookingId;
                                }
                                $bMethod = trim((string)($bRow['payment_method'] ?? $bRow['method'] ?? 'Cash'));
                                $bAmount = computeBookingAmount($bRow);
                            }
                            $stmtB->close();
                        }

                        if (!in_array($bMethod, ['Cash', 'GCash', 'Maya'], true)) {
                            if (stripos($bMethod, 'gcash') !== false) {
                                $bMethod = 'GCash';
                            } elseif (stripos($bMethod, 'maya') !== false) {
                                $bMethod = 'Maya';
                            } else {
                                $bMethod = 'Cash';
                            }
                        }

                        $stmtChk = @$conn->prepare("SELECT `id` FROM `payments` WHERE `booking_id` = ? LIMIT 1");
                        if ($stmtChk) {
                            $stmtChk->bind_param("i", $bookingId);
                            $stmtChk->execute();
                            $resChk = $stmtChk->get_result();
                            $existsPay = ($resChk && $resChk->num_rows > 0);
                            $stmtChk->close();

                            if ($existsPay) {
                                $stmtPaySync = @$conn->prepare(
                                    "UPDATE `payments` SET `status` = 'Paid', `method` = COALESCE(NULLIF(?, ''), `method`), `amount` = IF(`amount` > 0, `amount`, ?) WHERE `booking_id` = ?"
                                );
                                if ($stmtPaySync) {
                                    $stmtPaySync->bind_param("sdi", $bMethod, $bAmount, $bookingId);
                                    $stmtPaySync->execute();
                                    $stmtPaySync->close();
                                }
                            } elseif ($bAmount > 0) {
                                $stmtInsPay = @$conn->prepare(
                                    "INSERT INTO `payments` (`booking_id`, `guest_name`, `method`, `amount`, `status`) VALUES (?, ?, ?, ?, 'Paid')"
                                );
                                if ($stmtInsPay) {
                                    $stmtInsPay->bind_param("issd", $bookingId, $bGuest, $bMethod, $bAmount);
                                    $stmtInsPay->execute();
                                    $stmtInsPay->close();
                                }
                            }
                        }
                    } elseif ($newStatus === 'Cancelled') {
                        $stmtPaySync = @$conn->prepare("UPDATE `payments` SET `status` = 'Cancelled' WHERE `booking_id` = ?");
                        if ($stmtPaySync) {
                            $stmtPaySync->bind_param("i", $bookingId);
                            $stmtPaySync->execute();
                            $stmtPaySync->close();
                        }
                    }
                    $feedback = "Booking #" . $bookingId . " marked as " . $newStatus . ".";
                } else {
                    $errorMsg = "No matching booking found for ID #" . $bookingId . ".";
                }
            } else {
                $errorMsg = "Unable to update booking status: " . $stmtUpd->error;
            }
            $stmtUpd->close();
        } else {
            $errorMsg = "Unable to prepare update query: " . $conn->error;
        }
    }
}

// 1. Dashboard Overview KPIs
$totalBookings = (int) safeScalar($conn, "SELECT COUNT(*) FROM bookings", 0);
if ($statusCol) {
    $pendingCount = (int) safeScalar($conn, "SELECT COUNT(*) FROM bookings WHERE LOWER(`$statusCol`) = 'pending'", 0);
    $totalRevenue = (float) safeScalar($conn, "SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE LOWER(`$statusCol`) IN ('confirmed', 'completed', 'paid')", 0);
} else {
    $pendingCount = 0;
    $totalRevenue = 0.0;
}

$totalRooms = (int) safeScalar($conn, "SELECT COUNT(*) FROM rooms", 0);
$availRooms = (int) safeScalar($conn, "SELECT COUNT(*) FROM rooms WHERE LOWER(COALESCE(status, availability, 'available')) IN ('available', 'vacant', 'active')", $totalRooms);

if ($totalRevenue == 0) {
    $totalRevenue = (float) safeScalar($conn, "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE LOWER(TRIM(status)) != 'cancelled'", 0);
}

$totalGuests = (int) safeScalar($conn, "SELECT COUNT(*) FROM guests", 0);
if ($totalGuests == 0) {
    $totalGuests = (int) safeScalar($conn, "SELECT COUNT(*) FROM users WHERE LOWER(COALESCE(role, 'guest')) NOT IN ('admin', 'administrator', 'staff')", 0);
}

// 2. Bookings Data
$bookings = safeRows($conn, "SELECT * FROM bookings ORDER BY 1 DESC");

$userNamesById = [];
foreach (safeRows($conn, "SELECT * FROM users") as $uRow) {
    $uid = (string)($uRow['id'] ?? $uRow['user_id'] ?? '');
    $uname = trim((string)($uRow['name'] ?? $uRow['full_name'] ?? $uRow['username'] ?? ''));
    if ($uid !== '' && $uname !== '') {
        $userNamesById[$uid] = $uname;
    }
}

// 3. Guests Data
$guests = safeRows($conn, "SELECT * FROM guests ORDER BY 1 DESC LIMIT 20");
if (empty($guests)) {
    $guests = safeRows($conn, "SELECT * FROM users WHERE LOWER(COALESCE(role, 'guest')) NOT IN ('admin', 'administrator', 'staff') ORDER BY 1 DESC LIMIT 20");
}

// 4. Rooms & Cottages Data
$rooms = safeRows($conn, "SELECT * FROM rooms ORDER BY 1 ASC LIMIT 20");

// 5. Payments Data
$payments   = safeRows($conn, "SELECT * FROM payments ORDER BY 1 DESC LIMIT 20");
$cashTotal  = (float) safeScalar($conn, "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE LOWER(TRIM(method)) LIKE '%cash%' AND LOWER(TRIM(status)) != 'cancelled'", 0);
$gcashTotal = (float) safeScalar($conn, "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE LOWER(TRIM(method)) LIKE '%gcash%' AND LOWER(TRIM(status)) != 'cancelled'", 0);
$mayaTotal  = (float) safeScalar($conn, "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE LOWER(TRIM(method)) LIKE '%maya%' AND LOWER(TRIM(status)) != 'cancelled'", 0);
$paymentSum = $cashTotal + $gcashTotal + $mayaTotal;

// 6. Staff Management Data
$staffList = safeRows($conn, "SELECT * FROM staff ORDER BY 1 DESC LIMIT 50");
if (empty($staffList)) {
    $staffList = safeRows($conn, "SELECT * FROM users WHERE LOWER(COALESCE(role, '')) = 'staff' ORDER BY 1 DESC LIMIT 50");
}

function resolveBookingGuest(array $b, array $userNamesById): string {
    $direct = trim((string)($b['guest_name'] ?? $b['customer_name'] ?? $b['full_name'] ?? ''));
    if ($direct !== '') {
        return $direct;
    }
    $uid = (string)($b['user_id'] ?? '');
    if ($uid !== '' && isset($userNamesById[$uid])) {
        return $userNamesById[$uid];
    }
    return 'Guest #' . ($uid !== '' ? $uid : 'N/A');
}

// 7. Report Filters & Filtered Income Calculation
$filterFrom     = trim($_GET['from'] ?? '');
$filterTo       = trim($_GET['to'] ?? '');
$filterCategory = strtolower(trim($_GET['category'] ?? 'all'));
$filterStatus   = strtolower(trim($_GET['r_status'] ?? 'all'));
$filterSearch   = trim($_GET['q'] ?? '');

$filteredReportRows = [];
$repTotalBookings   = 0;
$repPendingCount    = 0;
$repTotalRevenue    = 0.0;
$entranceIncome     = 0.0;
$roomIncome         = 0.0;
$cottageIncome      = 0.0;

$entranceExtra = (float) safeScalar($conn, "SELECT COALESCE(SUM(amount), 0) FROM entrance_fees WHERE LOWER(COALESCE(status, 'paid')) != 'cancelled'", 0);
if ($filterCategory === 'all' || $filterCategory === 'entrance') {
    $entranceIncome += $entranceExtra;
}

foreach ($bookings as $bRow) {
    $rawSt   = (string)($bRow[$statusCol ?? 'status'] ?? 'Pending');
    $stLower = strtolower(trim($rawSt));
    $rt      = (string)($bRow['room_type'] ?? $bRow['room_name'] ?? '');
    $cat     = classifyBookingCategory($rt);
    $catLow  = strtolower($cat);
    $dateVal = substr((string)($bRow['check_in'] ?? $bRow['created_at'] ?? ''), 0, 10);
    $guestNm = resolveBookingGuest($bRow, $userNamesById);
    $amt     = computeBookingAmount($bRow);

    if ($filterFrom !== '' && $dateVal !== '' && $dateVal < $filterFrom) continue;
    if ($filterTo !== '' && $dateVal !== '' && $dateVal > $filterTo) continue;
    if ($filterCategory !== 'all' && $catLow !== $filterCategory) continue;
    if ($filterStatus !== 'all' && $stLower !== $filterStatus) continue;
    if ($filterSearch !== '') {
        $haystack = strtolower($guestNm . ' ' . $rt . ' ' . ($bRow['payment_method'] ?? ''));
        if (strpos($haystack, strtolower($filterSearch)) === false) continue;
    }

    $filteredReportRows[] = [
        'id'       => ($pkCol && isset($bRow[$pkCol])) ? $bRow[$pkCol] : ($bRow['id'] ?? '-'),
        'guest'    => $guestNm,
        'category' => $cat,
        'item'     => $rt,
        'check_in' => $bRow['check_in'] ?? '-',
        'check_out'=> $bRow['check_out'] ?? '-',
        'method'   => $bRow['payment_method'] ?? '-',
        'amount'   => $amt,
        'status'   => $rawSt,
    ];

    $repTotalBookings++;
    if ($stLower === 'pending') $repPendingCount++;
    if ($stLower !== 'cancelled') {
        $repTotalRevenue += $amt;
        if ($cat === 'Entrance') $entranceIncome += $amt;
        elseif ($cat === 'Cottage') $cottageIncome += $amt;
        else $roomIncome += $amt;
    }
}
if ($filterCategory === 'all' || $filterCategory === 'entrance') {
    $repTotalRevenue += $entranceExtra;
}

// 8. Saved Server Backups List
$backupDir = __DIR__ . DIRECTORY_SEPARATOR . "backups";
$savedBackups = [];
if (is_dir($backupDir)) {
    $list = glob($backupDir . DIRECTORY_SEPARATOR . "*.sql");
    if ($list) {
        rsort($list);
        foreach ($list as $f) {
            $savedBackups[] = [
                'name' => basename($f),
                'size' => filesize($f),
                'date' => date("M d, Y h:i A", filemtime($f)),
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Dashboard — Mariden Resort</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --green-dark: #0f382c;
      --green-mid: #17493a;
      --gold: #c5965d;
      --gold-light: #e2b578;
      --bg: #f6f7f5;
      --surface: #ffffff;
      --text: #1b2421;
      --muted: #6a736e;
      --border: #e6e8e5;
    }
    *, *::before, *::after { box-sizing: border-box; }
    body { margin: 0; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }
    .sidebar { width: 250px; background: var(--green-dark); color: #fff; position: fixed; top: 0; bottom: 0; left: 0; display: flex; flex-direction: column; z-index: 100; transition: transform 0.25s ease; }
    .sidebar-brand { padding: 20px 18px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid rgba(255,255,255,0.1); text-decoration: none; color: #fff; }
    .sidebar-brand img { width: 34px; height: 34px; object-fit: contain; }
    .sidebar-brand span { font-size: 0.95rem; font-weight: 700; line-height: 1.2; }
    .sidebar-nav { padding: 14px 12px; flex: 1; display: flex; flex-direction: column; gap: 4px; overflow-y: auto; }
    .nav-btn { width: 100%; background: transparent; border: none; display: flex; align-items: center; gap: 11px; padding: 10px 14px; border-radius: 7px; color: #d6e0dc; font-size: 0.87rem; font-weight: 500; text-align: left; cursor: pointer; transition: background 0.18s ease, color 0.18s ease; }
    .nav-btn i { width: 16px; text-align: center; font-size: 0.88rem; }
    .nav-btn:hover { background: rgba(255,255,255,0.08); color: #fff; }
    .nav-btn.active { background: var(--green-mid); color: #fff; font-weight: 600; border-left: 3px solid var(--gold-light); }
    .sidebar-bottom { padding: 14px 12px; border-top: 1px solid rgba(255,255,255,0.1); }
    .logout-link { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 7px; color: #f4c7c7; text-decoration: none; font-size: 0.87rem; font-weight: 600; }
    .logout-link:hover { background: rgba(220,53,69,0.22); color: #fff; }
    .main-area { margin-left: 250px; flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .top-bar { background: var(--surface); border-bottom: 1px solid var(--border); padding: 15px 28px; display: flex; align-items: center; justify-content: space-between; gap: 16px; position: sticky; top: 0; z-index: 40; }
    .top-left { display: flex; align-items: center; gap: 12px; }
    .mobile-btn { display: none; background: var(--surface); border: 1px solid var(--border); border-radius: 6px; padding: 7px 10px; cursor: pointer; color: var(--text); }
    .top-title h1 { margin: 0; font-size: 1.2rem; font-weight: 700; }
    .top-title p { margin: 2px 0 0; font-size: 0.78rem; color: var(--muted); }
    .top-actions { display: flex; align-items: center; gap: 12px; }
    .btn-view-site, .btn-backup { display: inline-flex; align-items: center; gap: 6px; text-decoration: none; background: var(--surface); color: var(--text); border: 1px solid #d5d8d4; padding: 7px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; cursor: pointer; }
    .btn-backup { background: var(--green-dark); color: #fff; border-color: var(--green-dark); }
    .btn-view-site:hover { background: #f2f3f1; }
    .btn-backup:hover { background: var(--green-mid); }
    .user-chip { display: inline-flex; align-items: center; gap: 8px; font-size: 0.84rem; font-weight: 600; background: #f3f5f3; padding: 4px 12px 4px 5px; border-radius: 20px; }
    .user-avatar { width: 26px; height: 26px; border-radius: 50%; object-fit: cover; display: block; border: 1.5px solid var(--gold); }
    .page-body { padding: 22px 28px 36px; max-width: 1280px; width: 100%; }
    .alert-ok { background: #e6f4ec; color: #166534; border: 1px solid #b7e4c7; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 0.85rem; font-weight: 600; }
    .alert-err { background: #fdecec; color: #b91c1c; border: 1px solid #f5c2c2; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 0.85rem; font-weight: 600; }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; }
    .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
    .kpi-card { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 16px 18px; }
    .kpi-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; color: var(--muted); font-size: 0.78rem; font-weight: 600; }
    .kpi-top i { color: var(--green-dark); }
    .kpi-value { font-size: 1.45rem; font-weight: 700; }
    .kpi-sub { margin-top: 4px; font-size: 0.74rem; color: var(--muted); }
    .card-box { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
    .card-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; gap: 12px; flex-wrap: wrap; }
    .card-head h2 { margin: 0; font-size: 1rem; font-weight: 700; }
    table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
    th, td { padding: 10px 8px; border-bottom: 1px solid var(--border); text-align: left; }
    th { color: var(--muted); font-size: 0.76rem; text-transform: uppercase; }
    .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 0.74rem; font-weight: 600; background: #fff4d6; color: #9a6700; }
    @media (max-width: 900px) {
      .sidebar { transform: translateX(-100%); }
      .sidebar.open { transform: translateX(0); }
      .main-area { margin-left: 0; }
      .mobile-btn { display: inline-flex; }
      .kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 560px) {
      .kpi-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <aside class="sidebar" id="sidebar">
    <a class="sidebar-brand" href="admin_dashboard.php">
      <img src="../img/logo.png" alt="Mariden Resort" onerror="this.style.display='none'">
      <span>Mariden Resort</span>
    </a>

    <nav class="sidebar-nav">
      <button type="button" class="nav-btn <?php echo $activeTab === 'overview' ? 'active' : ''; ?>" data-tab="overview" onclick="switchTab('overview', this)">
        <i class="fas fa-th-large"></i> Dashboard Overview
      </button>
      <button type="button" class="nav-btn <?php echo $activeTab === 'bookings' ? 'active' : ''; ?>" data-tab="bookings" onclick="switchTab('bookings', this)">
        <i class="fas fa-calendar-check"></i> Manage Bookings
      </button>
      <button type="button" class="nav-btn <?php echo $activeTab === 'guests' ? 'active' : ''; ?>" data-tab="guests" onclick="switchTab('guests', this)">
        <i class="fas fa-users"></i> Manage Guests
      </button>
      <button type="button" class="nav-btn <?php echo $activeTab === 'rooms' ? 'active' : ''; ?>" data-tab="rooms" onclick="switchTab('rooms', this)">
        <i class="fas fa-bed"></i> Manage Rooms
      </button>
      <button type="button" class="nav-btn <?php echo $activeTab === 'payments' ? 'active' : ''; ?>" data-tab="payments" onclick="switchTab('payments', this)">
        <i class="fas fa-wallet"></i> Payments
      </button>
      <button type="button" class="nav-btn <?php echo $activeTab === 'staff' ? 'active' : ''; ?>" data-tab="staff" onclick="switchTab('staff', this)">
        <i class="fas fa-user-tie"></i> Staff Management
      </button>
      <button type="button" class="nav-btn <?php echo $activeTab === 'reports' ? 'active' : ''; ?>" data-tab="reports" onclick="switchTab('reports', this)">
        <i class="fas fa-chart-bar"></i> Reports
<button
  type="button"
  class="nav-btn <?php echo $activeTab === 'backup' ? 'active' : ''; ?>"
  data-tab="backup"
  onclick="window.location.href='admin_dashboard.php?tab=backup'">
  <i class="fas fa-database"></i> Backup
</button>
    </nav>

    <div class="sidebar-bottom">
      <a class="logout-link" href="../logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </div>
  </aside>

  <div class="main-area">
    <header class="top-bar">
      <div class="top-left">
        <button type="button" class="mobile-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">
          <i class="fas fa-bars"></i>
        </button>
        <div class="top-title">
          <h1 id="pageTitle"><?php echo $activeTab === 'backup' ? 'Database Backup' : 'Dashboard Overview'; ?></h1>
          <p>Mariden Resort &bull; Brgy. Lobogon, Del Carmen, Siargao</p>
        </div>
      </div>

      <div class="top-actions">
        <a class="btn-view-site" href="index.php" target="_blank">
          <i class="fas fa-external-link-alt"></i> View Website
        </a>
        <div class="user-chip">
          <img class="user-avatar" src="<?php echo htmlspecialchars($adminAvatar); ?>" alt="Admin" onerror="this.style.display='none'">
          <span><?php echo htmlspecialchars($adminName); ?></span>
        </div>
      </div>
    </header>

    <main class="page-body">
      <?php if ($feedback !== ''): ?>
        <div class="alert-ok"><?php echo htmlspecialchars($feedback); ?></div>
      <?php endif; ?>
      <?php if ($errorMsg !== ''): ?>
        <div class="alert-err"><?php echo htmlspecialchars($errorMsg); ?></div>
      <?php endif; ?>

      <!-- OVERVIEW TAB -->
      <section id="tab-overview" class="tab-panel <?php echo $activeTab === 'overview' ? 'active' : ''; ?>">
        <div class="kpi-grid">
          <div class="kpi-card">
            <div class="kpi-top"><span>Total Bookings</span><i class="far fa-calendar"></i></div>
            <div class="kpi-value"><?php echo $totalBookings; ?></div>
            <div class="kpi-sub"><?php echo $pendingCount; ?> pending reservations</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-top"><span>Total Guests</span><i class="fas fa-users"></i></div>
            <div class="kpi-value"><?php echo $totalGuests; ?></div>
            <div class="kpi-sub">guest records</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-top"><span>Total Rooms</span><i class="fas fa-bed"></i></div>
            <div class="kpi-value"><?php echo $totalRooms; ?></div>
            <div class="kpi-sub"><?php echo $availRooms; ?> available</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-top"><span>Total Revenue</span><i class="fas fa-peso-sign"></i></div>
            <div class="kpi-value">&#8369;<?php echo number_format($totalRevenue, 2); ?></div>
            <div class="kpi-sub">confirmed &amp; paid</div>
          </div>
        </div>

        <div class="card-box">
          <div class="card-head">
            <h2>Recent Reservations</h2>
            <button type="button" class="btn-backup" onclick="switchTab('bookings')">Manage All Bookings</button>
          </div>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Guest</th>
                  <th>Room / Cottage</th>
                  <th>Check-in</th>
                  <th>Amount</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($bookings)): ?>
                  <tr><td colspan="6" style="color:var(--muted);">No reservations yet.</td></tr>
                <?php else: ?>
                  <?php foreach (array_slice($bookings, 0, 5) as $b): ?>
                    <?php
                      $bid = ($pkCol && isset($b[$pkCol])) ? $b[$pkCol] : ($b['id'] ?? '-');
                      $bst = (string)($b[$statusCol ?? 'status'] ?? 'Pending');
                    ?>
                    <tr>
                      <td>#<?php echo htmlspecialchars((string)$bid); ?></td>
                      <td><?php echo htmlspecialchars(resolveBookingGuest($b, $userNamesById)); ?></td>
                      <td><?php echo htmlspecialchars((string)($b['room_type'] ?? '-')); ?></td>
                      <td><?php echo htmlspecialchars((string)($b['check_in'] ?? '-')); ?></td>
                      <td>&#8369;<?php echo number_format(computeBookingAmount($b), 2); ?></td>
                      <td><span class="badge"><?php echo htmlspecialchars($bst); ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- BOOKINGS TAB -->
      <section id="tab-bookings" class="tab-panel <?php echo $activeTab === 'bookings' ? 'active' : ''; ?>">
        <div class="card-box">
          <div class="card-head"><h2>Manage Bookings</h2></div>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Guest</th>
                  <th>Room / Cottage</th>
                  <th>Check-in</th>
                  <th>Check-out</th>
                  <th>Amount</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($bookings as $b): ?>
                  <?php
                    $bid = (int)(($pkCol && isset($b[$pkCol])) ? $b[$pkCol] : ($b['id'] ?? 0));
                    $bst = (string)($b[$statusCol ?? 'status'] ?? 'Pending');
                  ?>
                  <tr>
                    <td>#<?php echo $bid; ?></td>
                    <td><?php echo htmlspecialchars(resolveBookingGuest($b, $userNamesById)); ?></td>
                    <td><?php echo htmlspecialchars((string)($b['room_type'] ?? '-')); ?></td>
                    <td><?php echo htmlspecialchars((string)($b['check_in'] ?? '-')); ?></td>
                    <td><?php echo htmlspecialchars((string)($b['check_out'] ?? '-')); ?></td>
                    <td>&#8369;<?php echo number_format(computeBookingAmount($b), 2); ?></td>
                    <td><span class="badge"><?php echo htmlspecialchars($bst); ?></span></td>
                    <td style="white-space:nowrap;">
                      <form method="POST" style="display:inline;">
                        <input type="hidden" name="booking_id" value="<?php echo $bid; ?>">
                        <button type="submit" name="booking_action" value="approve" class="btn-view-site" style="padding:4px 8px;">Approve</button>
                        <button type="submit" name="booking_action" value="cancel" class="btn-view-site" style="padding:4px 8px;">Cancel</button>
                      </form>
                      <form method="POST" style="display:inline;" onsubmit="return confirm('Delete booking #<?php echo $bid; ?>?');">
                        <button type="submit" name="delete_booking_id" value="<?php echo $bid; ?>" class="btn-view-site" style="padding:4px 8px; color:#b91c1c;">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- GUESTS TAB -->
      <section id="tab-guests" class="tab-panel <?php echo $activeTab === 'guests' ? 'active' : ''; ?>">
        <div class="card-box">
          <div class="card-head"><h2>Manage Guests</h2></div>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr><th>Name</th><th>Email / Username</th><th>Phone</th></tr>
              </thead>
              <tbody>
                <?php if (empty($guests)): ?>
                  <tr><td colspan="3" style="color:var(--muted);">No guest records found.</td></tr>
                <?php else: ?>
                  <?php foreach ($guests as $g): ?>
                    <tr>
                      <td><?php echo htmlspecialchars((string)($g['name'] ?? $g['full_name'] ?? $g['username'] ?? '-')); ?></td>
                      <td><?php echo htmlspecialchars((string)($g['email'] ?? $g['username'] ?? '-')); ?></td>
                      <td><?php echo htmlspecialchars((string)($g['phone'] ?? $g['contact'] ?? '-')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ROOMS TAB -->
      <section id="tab-rooms" class="tab-panel <?php echo $activeTab === 'rooms' ? 'active' : ''; ?>">
        <div class="card-box">
          <div class="card-head"><h2>Manage Rooms</h2></div>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr><th>Room / Cottage</th><th>Rate</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php if (empty($rooms)): ?>
                  <tr><td colspan="3" style="color:var(--muted);">No room records found.</td></tr>
                <?php else: ?>
                  <?php foreach ($rooms as $r): ?>
                    <tr>
                      <td><?php echo htmlspecialchars((string)($r['room_name'] ?? $r['name'] ?? $r['room_type'] ?? '-')); ?></td>
                      <td>&#8369;<?php echo number_format((float)($r['price'] ?? $r['rate'] ?? 0), 2); ?></td>
                      <td><?php echo htmlspecialchars((string)($r['status'] ?? $r['availability'] ?? 'Available')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- PAYMENTS TAB -->
      <section id="tab-payments" class="tab-panel <?php echo $activeTab === 'payments' ? 'active' : ''; ?>">
        <div class="card-box">
          <div class="card-head"><h2>Payments Summary</h2></div>
          <p style="margin:0 0 12px; font-size:0.88rem;">
            Cash: <strong>&#8369;<?php echo number_format($cashTotal, 2); ?></strong> &bull;
            GCash: <strong>&#8369;<?php echo number_format($gcashTotal, 2); ?></strong> &bull;
            Maya: <strong>&#8369;<?php echo number_format($mayaTotal, 2); ?></strong>
          </p>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr><th>Booking ID</th><th>Guest</th><th>Method</th><th>Amount</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php foreach ($payments as $p): ?>
                  <tr>
                    <td>#<?php echo htmlspecialchars((string)($p['booking_id'] ?? '-')); ?></td>
                    <td><?php echo htmlspecialchars((string)($p['guest_name'] ?? '-')); ?></td>
                    <td><?php echo htmlspecialchars((string)($p['method'] ?? '-')); ?></td>
                    <td>&#8369;<?php echo number_format((float)($p['amount'] ?? 0), 2); ?></td>
                    <td><?php echo htmlspecialchars((string)($p['status'] ?? '-')); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- STAFF TAB -->
      <section id="tab-staff" class="tab-panel <?php echo $activeTab === 'staff' ? 'active' : ''; ?>">
        <div class="card-box">
          <div class="card-head"><h2>Add Staff</h2></div>
          <form method="POST" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:10px;">
            <input type="text" name="staff_name" placeholder="Full Name" required style="padding:8px 10px; border:1px solid #d5d8d4; border-radius:6px;">
            <input type="text" name="staff_username" placeholder="Username" style="padding:8px 10px; border:1px solid #d5d8d4; border-radius:6px;">
            <input type="email" name="staff_email" placeholder="Email" style="padding:8px 10px; border:1px solid #d5d8d4; border-radius:6px;">
            <input type="text" name="staff_phone" placeholder="Phone" style="padding:8px 10px; border:1px solid #d5d8d4; border-radius:6px;">
            <input type="password" name="staff_password" placeholder="Password (optional)" style="padding:8px 10px; border:1px solid #d5d8d4; border-radius:6px;">
            <button type="submit" name="add_staff" class="btn-backup" style="justify-content:center;">Add Staff</button>
          </form>
        </div>

        <div class="card-box">
          <div class="card-head"><h2>Staff List</h2></div>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr><th>Name</th><th>Username</th><th>Email</th></tr>
              </thead>
              <tbody>
                <?php if (empty($staffList)): ?>
                  <tr><td colspan="3" style="color:var(--muted);">No staff members found.</td></tr>
                <?php else: ?>
                  <?php foreach ($staffList as $s): ?>
                    <tr>
                      <td><?php echo htmlspecialchars((string)($s['name'] ?? $s['full_name'] ?? '-')); ?></td>
                      <td><?php echo htmlspecialchars((string)($s['username'] ?? '-')); ?></td>
                      <td><?php echo htmlspecialchars((string)($s['email'] ?? '-')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- REPORTS TAB -->
      <section id="tab-reports" class="tab-panel <?php echo $activeTab === 'reports' ? 'active' : ''; ?>">
        <div class="card-box">
          <div class="card-head"><h2>Income &amp; Booking Reports</h2></div>
          <p style="margin:0 0 14px; font-size:0.88rem;">
            Total Filtered Revenue: <strong>&#8369;<?php echo number_format($repTotalRevenue, 2); ?></strong> &bull;
            Rooms: <strong>&#8369;<?php echo number_format($roomIncome, 2); ?></strong> &bull;
            Cottages/Packages: <strong>&#8369;<?php echo number_format($cottageIncome, 2); ?></strong> &bull;
            Entrance: <strong>&#8369;<?php echo number_format($entranceIncome, 2); ?></strong>
          </p>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr><th>ID</th><th>Guest</th><th>Category</th><th>Room / Package</th><th>Check-in</th><th>Amount</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php foreach ($filteredReportRows as $rr): ?>
                  <tr>
                    <td>#<?php echo htmlspecialchars((string)$rr['id']); ?></td>
                    <td><?php echo htmlspecialchars((string)$rr['guest']); ?></td>
                    <td><?php echo htmlspecialchars((string)$rr['category']); ?></td>
                    <td><?php echo htmlspecialchars((string)$rr['item']); ?></td>
                    <td><?php echo htmlspecialchars((string)$rr['check_in']); ?></td>
                    <td>&#8369;<?php echo number_format((float)$rr['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars((string)$rr['status']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>
      

      <!-- BACKUP TAB -->

      <section id="tab-backup" class="tab-panel <?php echo $activeTab === 'backup' ? 'active' : ''; ?>">
        <div class="card-box">
          <div class="card-head"><h2>Database Backup</h2></div>
          <p style="margin:0 0 14px; color:var(--muted); font-size:0.85rem;">
            Download a full <code>.sql</code> backup of your database or save a copy to the server's <code>backups/</code> folder.
          </p>
          <form method="POST" style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="admin_dashboard.php?tab=backup&download_backup=1" class="btn-backup">
              <i class="fas fa-download"></i> Download .SQL Backup
            </a>
            <button type="submit" name="save_server_backup" value="1" class="btn-view-site">
              <i class="fas fa-save"></i> Save to Server
            </button>
          </form>
        </div>

        <div class="card-box">
          <div class="card-head"><h2>Saved Server Backups</h2></div>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr><th>File Name</th><th>Date</th><th>Size</th></tr>
              </thead>
              <tbody>
                <?php if (empty($savedBackups)): ?>
                  <tr><td colspan="3" style="color:var(--muted);">No backups saved on server yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($savedBackups as $sb): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($sb['name']); ?></td>
                      <td><?php echo htmlspecialchars($sb['date']); ?></td>
                      <td><?php echo number_format($sb['size'] / 1024, 2); ?> KB</td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </main>
  </div>
  

  <script>
    const tabTitles = {
      overview: 'Dashboard Overview',
      bookings: 'Manage Bookings',
      guests: 'Manage Guests',
      rooms: 'Manage Rooms',
      payments: 'Payments',
      staff: 'Staff Management',
      reports: 'Reports',
      backup: 'Database Backup'
    };

    function switchTab(tabName, btnEl) {
      document.querySelectorAll('.tab-panel').forEach(panel => {
        panel.classList.remove('active');
      });
      const target = document.getElementById('tab-' + tabName);
      if (target) {
        target.classList.add('active');
      }

      document.querySelectorAll('.nav-btn').forEach(btn => {
        btn.classList.remove('active');
      });
      if (btnEl) {
        btnEl.classList.add('active');
      } else {
        const matchBtn = document.querySelector('.nav-btn[data-tab="' + tabName + '"]');
        if (matchBtn) matchBtn.classList.add('active');
      }

      const titleEl = document.getElementById('pageTitle');
      if (titleEl && tabTitles[tabName]) {
        titleEl.textContent = tabTitles[tabName];
      }

      const sidebar = document.getElementById('sidebar');
      if (sidebar && window.innerWidth <= 900) {
        sidebar.classList.remove('open');
      }

      const url = new URL(window.location.href);
      url.searchParams.set('tab', tabName);
      window.history.replaceState({}, '', url.toString());
    }
  </script>
</body>
</html>