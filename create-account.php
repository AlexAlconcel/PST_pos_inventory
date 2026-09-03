<?php
require_once 'config.php';

// Check if already logged in, redirect to dashboard
if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error']);
unset($_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - Pastilan (PST)</title>
    <link rel="stylesheet" href="styles/main.css">
</head>
<body class="login-page create-account-page">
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
                    <h1>Create an Account</h1>
                    <p class="subtitle">Give access to your cashiers and admins</p>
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
            
            <form method="POST" action="api/create-account.php" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-with-icon">
                        <span class="field-icon"></span>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            required
                            placeholder="Enter username"
                            minlength="3"
                            maxlength="50">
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
                            placeholder="Enter email address">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-with-icon has-toggle">
                        <span class="field-icon"></span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            placeholder="Enter password"
                            minlength="6">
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
                            placeholder="Confirm password"
                            minlength="6">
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

                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="cashier">Cashier</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Create Account</button>
            </form>
            
            <div class="login-footer">
                <p class="text-muted">Already have an account? <a href="login.php" class="link-accent">Sign in here</a></p>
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
