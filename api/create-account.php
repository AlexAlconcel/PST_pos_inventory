<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'cashier';

    // Validate inputs
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $_SESSION['error'] = 'All fields are required';
        header("Location: ../create-account.php");
        exit;
    }

    if (strlen($username) < 3) {
        $_SESSION['error'] = 'Username must be at least 3 characters';
        header("Location: ../create-account.php");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Please enter a valid email address';
        header("Location: ../create-account.php");
        exit;
    }

    if (strlen($password) < 6) {
        $_SESSION['error'] = 'Password must be at least 6 characters';
        header("Location: ../create-account.php");
        exit;
    }

    if ($password !== $confirm_password) {
        $_SESSION['error'] = 'Passwords do not match';
        header("Location: ../create-account.php");
        exit;
    }

    if ($role !== 'admin' && $role !== 'cashier') {
        $role = 'cashier';
    }

    // Check if username already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = 'Username already exists';
        header("Location: ../create-account.php");
        exit;
    }

    // Check if email already exists (if email column is present)
    try {
        $checkEmailStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkEmailStmt->execute([$email]);
        if ($checkEmailStmt->fetch()) {
            $_SESSION['error'] = 'Email is already in use';
            header("Location: ../create-account.php");
            exit;
        }
    } catch (PDOException $e) {
        // If the email column does not exist, ignore this check gracefully
    }

    // Hash password and insert user
    $password_hash = hashPassword($password);
    try {
        // Prefer inserting with email if the column exists
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $email, $password_hash, $role]);
        } catch (PDOException $inner) {
            // Fallback if email column is not available
            $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
            $stmt->execute([$username, $password_hash, $role]);
        }
        
        $_SESSION['success'] = 'Account created successfully! Redirecting to login...';
        header("Refresh: 2; url=../login.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Error creating account: ' . $e->getMessage();
        header("Location: ../create-account.php");
        exit;
    }
} else {
    header("Location: ../create-account.php");
    exit;
}
?>
