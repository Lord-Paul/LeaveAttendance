<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

if (!isset($_SESSION['attempts'])) {
    $_SESSION['attempts'] = 0;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$captcha = trim($_POST['captcha'] ?? '');

$_SESSION['old_login'] = [
    'username' => $username,
    'password' => $password
];

if ($_SESSION['attempts'] >= 5) {
    $_SESSION['error'] = 'Too many login attempts. Please try again later.';
    header('Location: login.php');
    exit();
}

if ($username === '' || $password === '' || $captcha === '') {
    $_SESSION['error'] = 'Username, password, and captcha are required.';
    header('Location: login.php');
    exit();
}

if (!isset($_SESSION['captcha_answer']) || (int)$captcha !== (int)$_SESSION['captcha_answer']) {
    $_SESSION['attempts']++;
    $_SESSION['error'] = 'Captcha answer is incorrect.';
    header('Location: login.php');
    exit();
}

unset($_SESSION['captcha_answer']);

$stmt = $conn->prepare('SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    $_SESSION['attempts']++;
    $_SESSION['error'] = 'User not found.';
    header('Location: login.php');
    exit();
}

$isValid = false;

if (password_verify($password, $user['password'])) {
    $isValid = true;
} elseif (md5($password) === $user['password']) {
    $isValid = true;

    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $update = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
    $update->bind_param('si', $newHash, $user['id']);
    $update->execute();
}

if (!$isValid) {
    $_SESSION['attempts']++;
    $_SESSION['error'] = 'Invalid password.';
    header('Location: login.php');
    exit();
}

if ($user['role'] === 'employee') {
    $empCheck = $conn->prepare("SELECT status FROM employees WHERE user_id = ? LIMIT 1");
    $empCheck->bind_param('i', $user['id']);
    $empCheck->execute();
    $emp = $empCheck->get_result()->fetch_assoc();

    if (!$emp) {
        $_SESSION['error'] = 'Employee account record not found.';
        header('Location: login.php');
        exit();
    }

    if (($emp['status'] ?? 'active') !== 'active') {
        $_SESSION['error'] = 'Your account has been disapproved. Please contact the administrator.';
        header('Location: login.php');
        exit();
    }
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['role'] = $user['role'];
$_SESSION['attempts'] = 0;

unset($_SESSION['old_login']);

header('Location: ' . ($user['role'] === 'admin' ? '../admin/dashboard.php' : '../employee/dashboard.php'));
exit();