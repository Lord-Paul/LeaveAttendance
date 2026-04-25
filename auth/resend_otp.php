<?php
session_start();
require_once '../config/db.php';
require_once '../includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: verify_otp.php');
    exit();
}

$username = trim($_POST['username'] ?? '');

if ($username === '') {
    $_SESSION['otp_error'] = 'Username is required to resend OTP.';
    header('Location: verify_otp.php');
    exit();
}

$stmt = $conn->prepare("
    SELECT id, full_name, email, status
    FROM employee_registrations
    WHERE username = ?
    ORDER BY id DESC
    LIMIT 1
");
$stmt->bind_param('s', $username);
$stmt->execute();
$registration = $stmt->get_result()->fetch_assoc();

if (!$registration) {
    $_SESSION['otp_error'] = 'No registration request found for that username.';
    header('Location: verify_otp.php');
    exit();
}

if (in_array($registration['status'], ['approved', 'rejected', 'disapproved'], true)) {
    $_SESSION['otp_error'] = 'This registration can no longer receive a new OTP.';
    header('Location: verify_otp.php');
    exit();
}

$newOtp = (string) random_int(100000, 999999);
$expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));

$update = $conn->prepare("
    UPDATE employee_registrations
    SET otp_code = ?, otp_verified = 0, status = 'pending_otp', otp_expires_at = ?
    WHERE id = ?
");
$update->bind_param('ssi', $newOtp, $expiresAt, $registration['id']);
$update->execute();

$emailSent = sendOtpEmail($registration['email'], $registration['full_name'], $newOtp);

$_SESSION['last_registration_username'] = $username;

if ($emailSent) {
    $_SESSION['otp_status'] = 'A new OTP has been sent to your email. It will expire in 5 minutes.';
    $_SESSION['otp_success_flash'] = true;
} else {
    $_SESSION['otp_error'] = 'OTP regenerated, but email sending failed. Please check mail settings.';
}

header('Location: verify_otp.php');
exit();