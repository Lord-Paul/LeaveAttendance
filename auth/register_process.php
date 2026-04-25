<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit();
}

if (!table_exists($conn, 'employee_registrations')) {
    $_SESSION['register_error'] = 'Run the SQL patch first to enable employee registration and OTP approval.';
    header('Location: register.php');
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$position = trim($_POST['position'] ?? '');

$_SESSION['old_register'] = [
    'username' => $username,
    'full_name' => $fullName,
    'email' => $email,
    'position' => $position
];

if ($username === '' || $password === '' || $fullName === '' || $email === '' || $position === '') {
    $_SESSION['register_error'] = 'All registration fields are required.';
    header('Location: register.php');
    exit();
}

$checkPosition = $conn->prepare('SELECT id FROM positions WHERE position_name = ? LIMIT 1');
$checkPosition->bind_param('s', $position);
$checkPosition->execute();
if (!$checkPosition->get_result()->fetch_assoc()) {
    $_SESSION['register_error'] = 'Invalid position selected.';
    header('Location: register.php');
    exit();
}

$checkUser = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
$checkUser->bind_param('s', $username);
$checkUser->execute();
if ($checkUser->get_result()->fetch_assoc()) {
    $_SESSION['register_error'] = 'Username is already used.';
    header('Location: register.php');
    exit();
}

$checkEmail = $conn->prepare('SELECT id FROM employees WHERE email = ? LIMIT 1');
$checkEmail->bind_param('s', $email);
$checkEmail->execute();
if ($checkEmail->get_result()->fetch_assoc()) {
    $_SESSION['register_error'] = 'Email is already used.';
    header('Location: register.php');
    exit();
}

$checkPending = $conn->prepare("
    SELECT id, status
    FROM employee_registrations
    WHERE username = ?
    ORDER BY id DESC
    LIMIT 1
");
$checkPending->bind_param('s', $username);
$checkPending->execute();
$pending = $checkPending->get_result()->fetch_assoc();

if ($pending && in_array($pending['status'], ['pending_otp', 'otp_verified', 'pending_admin'], true)) {
    $_SESSION['register_error'] = 'This username already has a pending registration request.';
    header('Location: register.php');
    exit();
}

$otp = (string) random_int(100000, 999999);
$otpExpiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("
    INSERT INTO employee_registrations
    (username, password_hash, full_name, email, position, otp_code, otp_expires_at, otp_verified, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'pending_otp')
");
$stmt->bind_param('sssssss', $username, $passwordHash, $fullName, $email, $position, $otp, $otpExpiresAt);
$stmt->execute();

$emailSent = sendOtpEmail($email, $fullName, $otp);

if ($emailSent) {
    unset($_SESSION['old_register']);
    $_SESSION['register_status'] = 'OTP has been sent to your email successfully.';
    $_SESSION['register_success_flash'] = true;
    $_SESSION['last_registration_username'] = $username;
    header('Location: verify_otp.php');
    exit();
} else {
    $_SESSION['register_error'] = 'Registration saved, but OTP email failed to send. Please check the sender email settings.';
    header('Location: register.php');
    exit();
}