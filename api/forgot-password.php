<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgot-password.php');
    exit;
}

$username         = trim($_POST['username'] ?? '');
$email            = trim($_POST['email'] ?? '');
$password         = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if ($username === '' || $email === '' || $password === '' || $confirm_password === '') {
    $_SESSION['error'] = 'Please fill in all fields.';
    header('Location: ../forgot-password.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Please enter a valid email address.';
    header('Location: ../forgot-password.php');
    exit;
}

if (strlen($password) < 6) {
    $_SESSION['error'] = 'Password must be at least 6 characters.';
    header('Location: ../forgot-password.php');
    exit;
}

if ($password !== $confirm_password) {
    $_SESSION['error'] = 'Password and confirmation do not match.';
    header('Location: ../forgot-password.php');
    exit;
}

// Find user by username AND email
$stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND email = ?');
$stmt->execute([$username, $email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['error'] = 'No account found with that username and email.';
    header('Location: ../forgot-password.php');
    exit;
}

// Update password hash
$newHash = hashPassword($password);
$update  = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
$update->execute([$newHash, $user['id']]);

$_SESSION['success'] = 'Password has been reset. You can now log in with your new password.';
header('Location: ../forgot-password.php');
exit;


