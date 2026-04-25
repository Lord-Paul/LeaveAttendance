<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: verify_otp.php');
    exit();
}

$username = trim($_POST['username'] ?? '');
$otpCode = trim($_POST['otp_code'] ?? '');

$_SESSION['old_verify_otp'] = [
    'username' => $username,
    'otp_code' => $otpCode
];

if ($username === '' || $otpCode === '') {
    $_SESSION['otp_error'] = 'Username and OTP code are required.';
    $_SESSION['last_registration_username'] = $username;
    header('Location: verify_otp.php');
    exit();
}

$stmt = $conn->prepare("
    SELECT id, otp_code, otp_expires_at, status
    FROM employee_registrations
    WHERE username = ?
    ORDER BY id DESC
    LIMIT 1
");
$stmt->bind_param('s', $username);
$stmt->execute();
$registration = $stmt->get_result()->fetch_assoc();

if (!$registration) {
    $_SESSION['otp_error'] = 'No registration found for that username.';
    $_SESSION['last_registration_username'] = $username;
    header('Location: verify_otp.php');
    exit();
}

if (in_array($registration['status'], ['approved', 'rejected', 'disapproved'], true)) {
    $_SESSION['otp_error'] = 'This registration request is already closed.';
    $_SESSION['last_registration_username'] = $username;
    header('Location: verify_otp.php');
    exit();
}

if ($registration['otp_code'] !== $otpCode) {
    $_SESSION['otp_error'] = 'Invalid OTP code.';
    $_SESSION['last_registration_username'] = $username;
    header('Location: verify_otp.php');
    exit();
}

if (empty($registration['otp_expires_at']) || strtotime($registration['otp_expires_at']) < time()) {
    $_SESSION['otp_error'] = 'OTP has expired. Please click Resend OTP.';
    $_SESSION['last_registration_username'] = $username;
    header('Location: verify_otp.php');
    exit();
}

$update = $conn->prepare("
    UPDATE employee_registrations
    SET otp_verified = 1, status = 'pending_admin'
    WHERE id = ?
");
$update->bind_param('i', $registration['id']);
$update->execute();

unset($_SESSION['old_verify_otp']);
$_SESSION['otp_message'] = 'OTP verified successfully. Please wait for admin approval.';
$_SESSION['otp_login_flash'] = true;
header('Location: login.php');
exit();