
<?php
session_start();
require_once "db_connect.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$loginInput = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');
$selectedRole = strtolower(trim($_POST['role'] ?? 'guest'));

if ($loginInput === '' || $password === '') {
    $_SESSION['login_error'] = "Please enter your username and password.";
    header("Location: login.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");

if (!$stmt) {
    $_SESSION['login_error'] = "Database query error.";
    header("Location: login.php");
    exit;
}

$stmt->bind_param("s", $loginInput);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    $_SESSION['login_error'] = "Account not found.";
    header("Location: login.php");
    exit;
}

$storedPass = (string)($user['password'] ?? '');

$validPassword = false;

if ($storedPass !== '' && password_verify($password, $storedPass)) {
    $validPassword = true;
} elseif ($storedPass !== '' && hash_equals($storedPass, $password)) {
    $validPassword = true;
} elseif ($storedPass !== '' && hash_equals($storedPass, md5($password))) {
    $validPassword = true;
}

if (!$validPassword) {
    $_SESSION['login_error'] = "Incorrect password.";
    header("Location: login.php");
    exit;
}

$dbRole = strtolower(trim((string)($user['role'] ?? $user['user_type'] ?? '')));

if (!in_array($dbRole, ['admin', 'administrator', 'guest'], true)) {
    $_SESSION['login_error'] = "Invalid account role.";
    header("Location: login.php");
    exit;
}

if ($selectedRole === 'admin' && !in_array($dbRole, ['admin', 'administrator'], true)) {
    $_SESSION['login_error'] = "This account is not an Admin account.";
    header("Location: login.php");
    exit;
}

if ($selectedRole === 'guest' && in_array($dbRole, ['admin', 'administrator'], true)) {
    $_SESSION['login_error'] = "Please select Admin for this account.";
    header("Location: login.php");
    exit;
}

$userId = $user['id'] ?? $user['user_id'] ?? null;

if (!$userId) {
    $_SESSION['login_error'] = "Account ID is missing in the database.";
    header("Location: login.php");
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id'] = $userId;
$_SESSION['username'] = $user['username'];
$_SESSION['name'] = $user['full_name'] ?? $user['name'] ?? $user['username'];
$_SESSION['role'] = $dbRole;

if (in_array($dbRole, ['admin', 'administrator'], true)) {
    header("Location: admin_dashboard.php");
    exit;
}

header("Location: index.php");
exit;
