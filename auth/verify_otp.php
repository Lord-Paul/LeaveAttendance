<?php
session_start();
require_once '../config/db.php';

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? '../admin/dashboard.php' : '../employee/dashboard.php'));
    exit();
}

$error = $_SESSION['otp_error'] ?? '';
$status = $_SESSION['otp_status'] ?? '';
$lastUsername = $_SESSION['last_registration_username'] ?? '';
$oldOtp = $_SESSION['old_verify_otp']['otp_code'] ?? '';
$oldVerifyUsername = $_SESSION['old_verify_otp']['username'] ?? $lastUsername;
$successFlash = !empty($_SESSION['otp_success_flash']) || !empty($_SESSION['register_success_flash']);

unset(
    $_SESSION['otp_error'],
    $_SESSION['otp_status'],
    $_SESSION['old_verify_otp'],
    $_SESSION['otp_success_flash'],
    $_SESSION['register_success_flash']
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Smart Workforce</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .success-pop {
            animation: popIn 0.55s ease;
        }

        .success-banner {
            border: 1px solid rgba(34, 197, 94, 0.25);
            background: rgba(34, 197, 94, 0.12);
            color: #dcfce7;
            border-radius: 16px;
            padding: 14px 16px;
            margin-bottom: 16px;
            box-shadow: 0 12px 30px rgba(0,0,0,0.18);
        }

        .submit-btn {
            position: relative;
            min-height: 48px;
        }

        .submit-btn.loading {
            pointer-events: none;
            opacity: 0.9;
        }

        .submit-btn .btn-text {
            transition: opacity 0.2s ease;
        }

        .submit-btn.loading .btn-text {
            opacity: 0;
        }

        .submit-btn .spinner-wrap {
            position: absolute;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 600;
        }

        .submit-btn.loading .spinner-wrap {
            display: flex;
        }

        @keyframes popIn {
            0% { opacity: 0; transform: scale(0.96) translateY(10px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }
    </style>
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-brand">SW</div>
        <h2 class="mb-1">Verify OTP</h2>
        <p class="help-text mb-4">Enter your username and OTP code. OTP is valid for 5 minutes.</p>

        <?php if ($successFlash && $status): ?>
            <div class="success-banner success-pop">
                <i class="fa-solid fa-envelope-circle-check me-2"></i>
                <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php elseif ($status): ?>
            <div class="alert alert-success"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form action="verify_otp_process.php" method="POST" autocomplete="off" id="verifyOtpForm">
            <div class="mb-3 floating-group">
                <input
                    type="text"
                    name="username"
                    id="username"
                    class="form-control"
                    placeholder=" "
                    value="<?= htmlspecialchars($oldVerifyUsername, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
                <label for="username">Username</label>
            </div>

            <div class="mb-4 floating-group">
                <input
                    type="text"
                    name="otp_code"
                    id="otp_code"
                    class="form-control"
                    placeholder=" "
                    maxlength="6"
                    value="<?= htmlspecialchars($oldOtp, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
                <label for="otp_code">OTP Code</label>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-3 submit-btn" id="verifySubmitBtn">
                <span class="btn-text">Verify OTP</span>
                <span class="spinner-wrap">
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    Verifying...
                </span>
            </button>
        </form>

        <form action="resend_otp.php" method="POST" class="mb-3">
            <input type="hidden" name="username" value="<?= htmlspecialchars($oldVerifyUsername, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-outline-warning w-100">Resend OTP</button>
        </form>

        <div class="text-center auth-links">
            <a href="register.php" class="btn btn-outline-light w-100 mb-2">Back to Register</a>
            <a href="login.php" class="text-decoration-none text-light">Back to login</a>
        </div>
    </div>

    <script>
    const verifyOtpForm = document.getElementById('verifyOtpForm');
    const verifySubmitBtn = document.getElementById('verifySubmitBtn');

    verifyOtpForm.addEventListener('submit', function () {
        verifySubmitBtn.classList.add('loading');
    });
    </script>
</body>
</html>