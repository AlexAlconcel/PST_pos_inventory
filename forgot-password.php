<?php
require_once 'config.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Pastilan (PST)</title>
    <link rel="stylesheet" href="styles/main.css">
</head>
<body class="login-page forgot-password-page">
    <div class="theme-toggle-container">
        <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false">
            <span class="theme-toggle-icon" data-theme-icon>🌙</span>
            <span class="theme-toggle-label" data-theme-label>Dark</span>
        </button>
    </div>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="login-logo">
                    <span class="login-logo-mark">PST</span>
                </div>
                <div>
                    <h1>Forgot Password</h1>
                    <p class="subtitle">Reset the password for your account</p>
                </div>
            </div>



            <?php if ($error): ?>
                <div class="alert alert-error" data-alert>
                    <span class="alert-icon">✕</span>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success" data-alert>
                    <span class="alert-icon">✓</span>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="api/forgot-password.php" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-with-icon">
                        <span class="field-icon"></span>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            required
                            placeholder="Enter your username">
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-with-icon">
                        <span class="field-icon"></span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            required
                            placeholder="Enter your email address">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">New Password</label>
                    <div class="input-with-icon has-toggle">
                        <span class="field-icon"></span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            minlength="6"
                            placeholder="Enter a new password">
                        <button
                            type="button"
                            class="password-toggle"
                            aria-label="Show password"
                            data-password-toggle
                            data-target="password">
                            <span class="password-toggle-icon">👁</span>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-with-icon has-toggle">
                        <span class="field-icon"></span>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            required
                            minlength="6"
                            placeholder="Repeat the new password">
                        <button
                            type="button"
                            class="password-toggle"
                            aria-label="Show password"
                            data-password-toggle
                            data-target="confirm_password">
                            <span class="password-toggle-icon">👁</span>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
            </form>

            <div class="login-footer">
                <p class="text-muted">
                    Remembered your password?
                    <a href="login.php" class="link-accent">Back to login</a>
                </p>
            </div>
        </div>
    </div>
    <script src="js/theme.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        // Password toggle
        document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-target');
            var input = document.getElementById(targetId);
            if (!input) return;
            var isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            var icon = btn.querySelector('.password-toggle-icon');
            if (icon) {
              icon.textContent = isHidden ? '🙈' : '👁';
            }
          });
        });
        
        // Alert auto-dismiss with pop-out animation
        var alerts = document.querySelectorAll('[data-alert]');
        alerts.forEach(function(alert) {
          setTimeout(function() {
            alert.classList.add('alert-pop-out');
            setTimeout(function() {
              alert.remove();
            }, 300);
          }, 5000);
        });
      });
    </script>
</body>
</html>
