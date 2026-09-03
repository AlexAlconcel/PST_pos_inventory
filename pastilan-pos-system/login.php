<?php
require_once 'config.php';
if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Pastilan (PST)</title>
    <link rel="stylesheet" href="styles/main.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>PST Express</h1>
                <p class="subtitle">PST - Point of Sale System</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <span class="alert-icon">✕</span>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="api/login.php" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required 
                           placeholder="Enter your username" 
                           value="admin">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required 
                           placeholder="Enter your password">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>
            
            <!-- Added link to create account page -->
            <div class="login-footer">
                
                <hr style="margin: 15px 0; border: none; border-top: 1px solid var(--border); opacity: 0.5;">
                <p class="text-muted">Don't have an account? <a href="create-account.php" style="color: var(--primary);">Create one here</a></p>
            </div>
        </div>
    </div>
    <script src="js/theme.js"></script>
</body>
</html>
