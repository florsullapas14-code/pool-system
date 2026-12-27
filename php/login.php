<?php
// Mariden Resort Login Page
session_start();

$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Log in | Mariden Resort</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}
body {
    font-family: Arial, sans-serif;
    min-height: 100vh;
}
.top-header {
    height: 75px;
    width: 100%;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 5%;
    border-bottom: 4px solid #d6a13e;
}
.brand-box {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
}
.brand-box img {
    width: 65px;
    height: 55px;
    object-fit: contain;
}
.brand-title {
    font-family: Georgia, serif;
    font-size: 30px;
    font-weight: bold;
    color: #064b3c;
}
.brand-sub {
    display: block;
    font-size: 11px;
    letter-spacing: 3px;
    color: #064b3c;
}
.header-tagline {
    font-family: Georgia, serif;
    font-style: italic;
    font-size: 25px;
    color: #064b3c;
}
.login-page {
    min-height: calc(100vh - 75px);
    width: 100%;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 35px;
    padding: 45px 6% 100px;
    background:
        linear-gradient(rgba(0, 0, 0, 0.08), rgba(0, 0, 0, 0.12)),
        url("../img/mariden resort.jpg");
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
}
.welcome-section {
    width: 58%;
    color: white;
    text-align: left;
}
.welcome-section .small-title {
    font-size: 28px;
    font-weight: bold;
    color: #ffffff;
    margin-bottom: 12px;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.65);
}
.welcome-section h1 {
    font-family: Georgia, serif;
    font-size: clamp(42px, 5vw, 76px);
    font-weight: bold;
    font-style: italic;
    line-height: 1.15;
    margin-bottom: 20px;
    color: #ffffff;
    text-shadow: 3px 3px 0px #c58a32, 4px 5px 9px rgba(0,0,0,0.65);
}
.welcome-section .description {
    font-size: 20px;
    font-weight: bold;
    font-style: italic;
    line-height: 1.6;
    color: #ffffff;
    max-width: 600px;
    margin-bottom: 60px;
    text-align: center;
    text-shadow: 2px 2px 5px rgba(0,0,0,0.75);
}
.features-container {
    position: relative;
    max-width: 780px;
    background: rgba(255,255,255,0.78);
    border: 2px solid rgba(255,255,255,0.8);
    border-radius: 25px;
    padding: 35px 18px 15px;
}
.features-title {
    position: absolute;
    top: -25px;
    left: 50%;
    transform: translateX(-50%);
    background: #fff9e8;
    padding: 10px 30px;
    border-radius: 30px;
    color: #064b3c;
    font-size: 21px;
    font-weight: bold;
    white-space: nowrap;
    border: 2px solid #d6a13e;
}
.features {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}
.feature {
    text-align: center;
    color: #064b3c;
    padding: 12px 5px;
}
.feature-icon {
    width: 90px;
    height: 90px;
    margin: 0 auto 10px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: #fff9e8;
    border: 2px solid #e5bd6d;
    border-radius: 50%;
    font-size: 42px;
    color: #064b3c;
}
.feature h3 {
    font-size: 15px;
    line-height: 1.4;
}
.login-card {
    width: 440px;
    max-width: 100%;
    background: rgba(255,255,255,0.94);
    padding: 30px 35px;
    border-radius: 22px;
    box-shadow: 0 10px 35px rgba(0,0,0,0.20);
    position: relative;
    z-index: 2;
}
.login-logo {
    text-align: center;
    color: #c58a32;
    font-size: 55px;
    margin-bottom: 5px;
}
.login-card h2 {
    text-align: center;
    font-family: Georgia, serif;
    font-size: 31px;
    color: #064b3c;
    margin-bottom: 15px;
}
.login-card .subtitle {
    text-align: center;
    color: #555;
    font-size: 15px;
    margin-bottom: 20px;
}
.error-box {
    background: #fde8e8;
    color: #b42318;
    border: 1px solid #f8b4b4;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 14px;
    margin-bottom: 16px;
    text-align: center;
}
.login-card form > label {
    display: block;
    font-size: 15px;
    font-weight: bold;
    color: #222;
    margin-bottom: 17px;
}
.input-container {
    position: relative;
    display: flex;
    align-items: center;
}
.login-card input:not([type="checkbox"]),
.login-card select {
    width: 100%;
    height: 47px;
    margin-top: 8px;
    padding: 10px 45px 10px 42px;
    border: 1px solid #cbd5df;
    border-radius: 9px;
    font-size: 15px;
    background: #fff;
    outline: none;
}
.login-card input:focus,
.login-card select:focus {
    border-color: #c59642;
    box-shadow: 0 0 5px rgba(197,150,66,0.3);
}
.input-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #888;
    font-size: 16px;
    z-index: 1;
    margin-top: 4px;
}
.password-toggle {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #888;
    font-size: 16px;
    z-index: 1;
    margin-top: 4px;
    user-select: none;
}
.password-toggle:hover {
    color: #c59642;
}
.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 5px 0 23px;
}
.remember {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 14px;
    color: #444;
}
.remember input {
    width: 17px;
    height: 17px;
}
.login-btn {
    width: 100%;
    height: 53px;
    border: none;
    border-radius: 9px;
    background: linear-gradient(135deg, #dfa943, #b77a19);
    color: white;
    font-size: 18px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
}
.login-btn:hover {
    background: #064b3c;
    transform: translateY(-2px);
}
.divider {
    display: flex;
    align-items: center;
    margin: 20px 0;
}
.divider hr {
    flex: 1;
    border: none;
    border-top: 1px solid #ddd;
}
.divider span {
    padding: 0 12px;
    color: #888;
    font-size: 14px;
}
.social-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 12px;
    border-radius: 9px;
    font-size: 15px;
    font-weight: 500;
    margin-bottom: 12px;
    border: none;
    cursor: pointer;
}
.google-btn {
    background: #ffffff;
    color: #444;
    border: 1px solid #ddd;
}
.google-btn:hover {
    background: #f1f1f1;
}
.facebook-btn {
    background: #1877f2;
    color: #ffffff;
}
.facebook-btn:hover {
    background: #1566d9;
}
.create-account {
    text-align: center;
    margin-top: 8px;
    font-size: 15px;
    color: #666;
}
.create-account a {
    color: #bd821c;
    text-decoration: none;
    font-weight: bold;
}
.create-account a:hover {
    text-decoration: underline;
}
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.55);
    z-index: 999;
    justify-content: center;
    align-items: center;
}
.modal-overlay.show {
    display: flex;
}
.modal-box {
    background: #ffffff;
    padding: 35px 40px;
    border-radius: 16px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
    text-align: center;
    max-width: 420px;
    width: 90%;
}
.modal-icon {
    font-size: 55px;
    color: #28a745;
    margin-bottom: 15px;
}
.modal-box h3 {
    font-size: 20px;
    color: #1f2925;
    margin-bottom: 10px;
}
.modal-box p {
    font-size: 16px;
    color: #555;
    margin-bottom: 25px;
    line-height: 1.5;
}
.modal-ok-btn {
    background: #28a745;
    color: white;
    border: none;
    padding: 10px 30px;
    font-size: 16px;
    font-weight: bold;
    border-radius: 8px;
    cursor: pointer;
}
.modal-ok-btn:hover {
    background: #218838;
}
.footer {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    background: #064b3c;
    color: white;
    padding: 18px 25px;
    border-top: 5px solid #d6a13e;
    font-size: 14px;
}
@media (max-width: 900px) {
    .login-page {
        flex-direction: column;
        padding: 40px 20px 100px;
    }
    .welcome-section {
        width: 100%;
        text-align: center;
    }
    .welcome-section .description {
        margin: 0 auto 40px;
    }
    .login-card {
        width: 440px;
    }
    .features-container {
        margin: 0 auto 30px;
    }
    .header-tagline {
        display: none;
    }
}
@media (max-width: 500px) {
    .brand-title {
        font-size: 23px;
    }
    .welcome-section .small-title {
        font-size: 21px;
    }
    .welcome-section h1 {
        font-size: 40px;
    }
    .features {
        grid-template-columns: repeat(2, 1fr);
    }
    .features-title {
        font-size: 15px;
    }
    .login-card {
        padding: 28px 22px;
    }
}
</style>
</head>

<body>

<div id="successModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-icon"><i class="fa-solid fa-circle-check"></i></div>
        <h3>Successfully Connected!</h3>
        <p id="modalMessage">YOU ARE NOW CONNECTED TO YOUR ACCOUNT.</p>
        <button type="button" class="modal-ok-btn" onclick="closeModal()">OK</button>
    </div>
</div>

<header class="top-header">
    <a class="brand-box" href="home.php">
        <img src="../img/logo.png" alt="Mariden Resort Logo" onerror="this.style.display='none'">
        <div>
            <span class="brand-title">Mariden</span>
            <span class="brand-sub">RESORT • SIARGAO</span>
        </div>
    </a>
    <div class="header-tagline">Relax • Unwind • Enjoy</div>
</header>

<main class="login-page">
    <section class="welcome-section">
        <p class="small-title">YOUR TROPICAL ESCAPE</p>
        <h1>Welcome to<br>Mariden Resort</h1>
        <p class="description">Relax, unwind, and enjoy a peaceful getaway surrounded by nature.</p>
        <div class="features-container">
            <div class="features-title">Discover what awaits you:</div>
            <div class="features">
                <div class="feature">
                    <div class="feature-icon"><i class="fa-solid fa-water"></i></div>
                    <h3>Swimming<br>Pool</h3>
                </div>
                <div class="feature">
                    <div class="feature-icon"><i class="fa-solid fa-house"></i></div>
                    <h3>Comfortable<br>Accommodation</h3>
                </div>
                <div class="feature">
                    <div class="feature-icon"><i class="fa-solid fa-tree"></i></div>
                    <h3>Peaceful Tropical<br>Environment</h3>
                </div>
                <div class="feature">
                    <div class="feature-icon"><i class="fa-solid fa-location-dot"></i></div>
                    <h3>Brgy. Lobogon,<br>Del Carmen, Siargao</h3>
                </div>
            </div>
        </div>
    </section>

    <section class="login-card">
        <div class="login-logo"><i class="fa-solid fa-umbrella-beach"></i></div>
        <h2>MARIDEN RESORT</h2>
        <p class="subtitle">Welcome to Mariden Resort. Log in to your account.</p>

        <?php if ($error !== ''): ?>
            <div class="error-box">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form id="f" action="process_login.php" method="POST">
            <label>
                Email or username
                <div class="input-container">
                    <i class="fa-solid fa-user input-icon"></i>
                    <input id="u" name="username" placeholder="Enter your username" autocomplete="username" required>
                </div>
            </label>
            <label>
                Password
                <div class="input-container">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input id="passwordField" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>
                    <i class="fa-solid fa-eye password-toggle" id="eyeIcon" onclick="togglePassword()"></i>
                </div>
            </label>
            <label>
                Log in as
                <div class="input-container">
                    <i class="fa-solid fa-users input-icon"></i>
                    <select id="role" name="role" style="padding-left: 42px;">
                        <option value="Guest">Guest</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
            </label>
            <div class="form-options">
                <label class="remember"><input type="checkbox" id="rem"> Remember me</label>
            </div>
            <button class="login-btn" type="submit"><i class="fa-solid fa-right-to-bracket"></i> Log in</button>
        </form>

        <div class="divider"><hr><span>or continue with</span><hr></div>

        <button type="button" class="social-btn google-btn" onclick="showGoogleMessage()">
            <i class="fab fa-google" style="color: #4285F4;"></i> Continue with Google
        </button>
        <button type="button" class="social-btn facebook-btn" onclick="showFacebookMessage()">
            <i class="fab fa-facebook-f"></i> Continue with Facebook
        </button>

        <div class="create-account">
            Don't have an account? <a href="register.php">Create an Account</a>
        </div>
    </section>

    <footer class="footer">
        © <?php echo date("Y"); ?> Mariden Resort. All Rights Reserved.
    </footer>
</main>

<script>
function showGoogleMessage() {
    document.getElementById('modalMessage').innerText = '✅ YOU ARE NOW CONNECTED TO YOUR GOOGLE ACCOUNT.';
    document.getElementById('successModal').classList.add('show');
}
function showFacebookMessage() {
    document.getElementById('modalMessage').innerText = '✅ YOU ARE NOW CONNECTED TO YOUR FACEBOOK ACCOUNT.';
    document.getElementById('successModal').classList.add('show');
}
function closeModal() {
    document.getElementById('successModal').classList.remove('show');
    window.location.href = 'index.php';
}

function togglePassword() {
    var pass = document.getElementById('passwordField');
    var eye = document.getElementById('eyeIcon');

    if (pass.type === 'password') {
        pass.type = 'text';
        eye.classList.remove('fa-eye');
        eye.classList.add('fa-eye-slash');
    } else {
        pass.type = 'password';
        eye.classList.remove('fa-eye-slash');
        eye.classList.add('fa-eye');
    }
}
</script>

</body>
</html>