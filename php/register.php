<?php
session_start();
require_once "db_connect.php";

$errorMsg   = "";
$successMsg = "";

$columns = [];
if (isset($conn) && $conn instanceof mysqli) {
    $res = @$conn->query("SHOW COLUMNS FROM `users`");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $columns[] = strtolower($row['Field']);
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullName        = trim($_POST['full_name'] ?? '');
    $username        = trim($_POST['username'] ?? '');
    $password        = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($username === '' || $password === '' || $confirmPassword === '') {
        $errorMsg = "Palihog pun-i ang username, password, ug confirm password.";
    } elseif (strlen($password) < 4) {
        $errorMsg = "Ang password kinahanglan dili moubos sa 4 ka characters.";
    } elseif ($password !== $confirmPassword) {
        $errorMsg = "Dili parehas ang password ug confirm password.";
    } elseif (!isset($conn) || !($conn instanceof mysqli)) {
        $errorMsg = "Wala nakonektar ang database (`db_connect.php`).";
    } elseif (empty($columns)) {
        $errorMsg = "Wala nakit-an ang `users` table sa database.";
    } else {
        $checkStmt = $conn->prepare("SELECT * FROM `users` WHERE `username` = ? LIMIT 1");
        if (!$checkStmt) {
            $errorMsg = "Error sa pag-check sa username: " . $conn->error;
        } else {
            $checkStmt->bind_param("s", $username);
            $checkStmt->execute();
            $existingUser = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();

            if ($existingUser) {
                $errorMsg = "Gigamit na ang username nga '{$username}'. Pagpili og lain.";
            } else {
                $plainPassword = $password;
                $assignedRole  = "guest";
                $displayName   = ($fullName !== '' ? $fullName : $username);

                $insertCols = [];
                $marks      = [];
                $types      = "";
                $params     = [];

                if (in_array('username', $columns, true)) {
                    $insertCols[] = "`username`";
                    $marks[]      = "?";
                    $types       .= "s";
                    $params[]     = $username;
                }

                if (in_array('password', $columns, true)) {
                    $insertCols[] = "`password`";
                    $marks[]      = "?";
                    $types       .= "s";
                    $params[]     = $plainPassword;
                }

                if (in_array('full_name', $columns, true)) {
                    $insertCols[] = "`full_name`";
                    $marks[]      = "?";
                    $types       .= "s";
                    $params[]     = $displayName;
                } elseif (in_array('name', $columns, true)) {
                    $insertCols[] = "`name`";
                    $marks[]      = "?";
                    $types       .= "s";
                    $params[]     = $displayName;
                }

                if (in_array('role', $columns, true)) {
                    $insertCols[] = "`role`";
                    $marks[]      = "?";
                    $types       .= "s";
                    $params[]     = $assignedRole;
                }

                if (empty($insertCols)) {
                    $errorMsg = "Wala'y `username` o `password` column sa `users` table.";
                } else {
                    $sql = "INSERT INTO `users` (" . implode(", ", $insertCols) . ") VALUES (" . implode(", ", $marks) . ")";
                    $stmt = $conn->prepare($sql);

                    if (!$stmt) {
                        $errorMsg = "Error sa pag-prepare sa insert query: " . $conn->error;
                    } else {
                        $stmt->bind_param($types, ...$params);
                        if ($stmt->execute()) {
                            $newId = $conn->insert_id ?: 1;
                            $_SESSION['user_id']  = $newId;
                            $_SESSION['username'] = $username;
                            $_SESSION['name']     = $displayName;
                            $_SESSION['role']     = $assignedRole;

                            $successMsg = "You have already created your account.";
                            $_POST = [];
                        } else {
                            $errorMsg = "Napakyas pag-save sa database: " . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign Up — Mariden Resort</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --green-dark: #0f382c;
      --green-mid: #17493a;
      --gold: #c5965d;
      --gold-dark: #a67840;
      --bg: #f6f7f5;
      --card: #ffffff;
      --text: #1b2421;
      --muted: #66706b;
      --border: #dfe4e0;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      min-height: 100vh;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background:
        linear-gradient(rgba(15, 56, 44, 0.42), rgba(15, 56, 44, 0.42)),
        url("../img/mariden resort.jpg") center/cover no-repeat fixed;
      color: var(--text);
      display: flex;
      flex-direction: column;
    }

    .top-header {
      width: 100%;
      background: #ffffff;
      padding: 12px 5%;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 4px solid var(--gold);
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
    }

    .brand-box {
      display: inline-flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
    }

    .brand-box img {
      width: 52px;
      height: 44px;
      object-fit: contain;
    }

    .brand-title {
      font-family: Georgia, serif;
      font-size: 24px;
      font-weight: bold;
      color: var(--green-dark);
      line-height: 1.1;
    }

    .brand-sub {
      display: block;
      font-size: 10px;
      letter-spacing: 2.5px;
      color: var(--green-dark);
      font-weight: 600;
    }

    .header-tagline {
      font-family: Georgia, serif;
      font-style: italic;
      font-size: 18px;
      color: var(--green-dark);
    }

    .page-wrapper {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 28px 20px;
    }

    .auth-box {
      width: 100%;
      max-width: 430px;
      background: rgba(255, 255, 255, 0.96);
      border-radius: 14px;
      padding: 32px 28px;
      box-shadow: 0 14px 34px rgba(0, 0, 0, 0.25);
      border-top: 5px solid var(--gold);
    }

    .brand-head {
      text-align: center;
      margin-bottom: 22px;
    }

    .brand-head .icon-badge {
      width: 52px;
      height: 52px;
      margin: 0 auto 10px;
      border-radius: 50%;
      background: rgba(15, 56, 44, 0.08);
      color: var(--green-dark);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
    }

    .brand-head h1 {
      font-size: 24px;
      color: var(--green-dark);
      margin-bottom: 4px;
    }

    .brand-head p {
      font-size: 13px;
      color: var(--muted);
    }

    .msg-error {
      background: #fef2f2;
      color: #b91c1c;
      border: 1px solid #fecaca;
      padding: 10px 12px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 16px;
    }

    .msg-success {
      background: #ecfdf5;
      color: #065f46;
      border: 1px solid #a7f3d0;
      padding: 12px 14px;
      border-radius: 8px;
      font-size: 13.5px;
      font-weight: 600;
      margin-bottom: 16px;
    }

    .msg-success a {
      color: var(--green-dark);
      text-decoration: underline;
      margin-left: 4px;
    }

    .field {
      margin-bottom: 14px;
    }

    .field label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 6px;
      color: var(--text);
    }

    .field input {
      width: 100%;
      height: 42px;
      padding: 0 12px;
      border: 1px solid var(--border);
      border-radius: 8px;
      font-size: 14px;
      outline: none;
      transition: border-color 0.2s ease;
    }

    .field input:focus {
      border-color: var(--green-dark);
    }

    .submit-btn {
      width: 100%;
      height: 44px;
      border: none;
      border-radius: 8px;
      background: var(--green-dark);
      color: #ffffff;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 6px;
      transition: background 0.2s ease;
    }

    .submit-btn:hover {
      background: var(--green-mid);
    }

    .footer-link {
      text-align: center;
      margin-top: 18px;
      font-size: 13px;
      color: var(--muted);
    }

    .footer-link a {
      color: var(--gold-dark);
      font-weight: 700;
      text-decoration: none;
    }

    .footer-link a:hover {
      text-decoration: underline;
    }

    @media (max-width: 600px) {
      .header-tagline {
        display: none;
      }
      .brand-title {
        font-size: 20px;
      }
    }
  </style>
</head>
<body>
  <header class="top-header">
    <a class="brand-box" href="index.php">
      <img src="../img/logo.png" alt="Mariden Resort Logo" onerror="this.style.display='none'">
      <div>
        <span class="brand-title">Mariden Resort</span>
        <span class="brand-sub">DEL CARMEN • SIARGAO</span>
      </div>
    </a>
    <div class="header-tagline">Relax • Unwind • Enjoy</div>
  </header>

  <main class="page-wrapper">
    <div class="auth-box">
      <div class="brand-head">
        <div class="icon-badge">
          <i class="fa-solid fa-user-plus"></i>
        </div>
        <h1>Sign Up</h1>
        <p>Mariden Resort &bull; Create your account</p>
      </div>

      <?php if ($errorMsg !== ""): ?>
        <div class="msg-error">
          <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($errorMsg); ?>
        </div>
      <?php endif; ?>

      <?php if ($successMsg !== ""): ?>
        <div class="msg-success">
          <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($successMsg); ?>
          <a href="index.php">Log in now</a>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="field">
          <label for="full_name">Full Name</label>
          <input
            type="text"
            id="full_name"
            name="full_name"
            placeholder="Enter full name"
            value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
          >
        </div>

        <div class="field">
          <label for="username">Username</label>
          <input
            type="text"
            id="username"
            name="username"
            required
            placeholder="Enter username"
            value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
          >
        </div>

        <div class="field">
          <label for="password">Password</label>
          <input
            type="password"
            id="password"
            name="password"
            required
            placeholder="Enter password"
          >
        </div>

        <div class="field">
          <label for="confirm_password">Confirm Password</label>
          <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            required
            placeholder="Confirm password"
          >
        </div>

        <button type="submit" class="submit-btn">
          Create Account
        </button>
      </form>

      <div class="footer-link">
        Already have an account? <a href="login.php">Log in here</a>
      </div>
    </div>
  </main>
</body>
</html>