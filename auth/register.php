<?php
session_start();
require_once '../config/db.php';

$old = $_SESSION['old_register'] ?? [];
unset($_SESSION['old_register']);

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? '../admin/dashboard.php' : '../employee/dashboard.php'));
    exit();
}

$status = $_SESSION['register_status'] ?? '';
$error = $_SESSION['register_error'] ?? '';
$successFlash = !empty($_SESSION['register_success_flash']);
unset($_SESSION['register_status'], $_SESSION['register_error'], $_SESSION['register_success_flash']);

$positions = [];
$posQuery = $conn->query("SELECT * FROM positions ORDER BY position_name ASC");
if ($posQuery) {
    while ($row = $posQuery->fetch_assoc()) {
        $positions[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Register - Smart Workforce</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .floating-group {
            position: relative;
        }

        .floating-group .form-control,
        .floating-group .form-select {
            height: 58px;
            padding: 22px 14px 10px 14px;
        }

        .floating-group label {
            position: absolute;
            top: 50%;
            left: 14px;
            transform: translateY(-50%);
            font-size: 14px;
            color: rgba(255,255,255,0.65);
            pointer-events: none;
            transition: 0.2s ease;
        }

        .floating-group .form-control:focus + label,
        .floating-group .form-control:not(:placeholder-shown) + label,
        .floating-group .form-select:focus + label,
        .floating-group .form-select.has-value + label {
            top: 8px;
            font-size: 11px;
            color: #93c5fd;
        }

        .password-wrap {
            position: relative;
        }

        .password-wrap .form-control {
            padding-right: 48px;
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 14px;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #9fb1d1;
            cursor: pointer;
        }

        .toggle-password:hover {
            color: #fff;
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

        @keyframes popIn {
            0% { opacity: 0; transform: scale(0.96) translateY(10px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }
    </style>
</head>
<body class="auth-page">
<div class="auth-card">

    <div class="auth-brand">SW</div>
    <h2 class="mb-1">Employee Registration</h2>
    <p class="help-text mb-4">Create your account → OTP will be sent to your email → verify → wait for approval</p>

    <?php if ($successFlash && $status): ?>
        <div class="success-banner success-pop">
            <i class="fa-solid fa-circle-check me-2"></i>
            <?= htmlspecialchars($status) ?>
        </div>
    <?php elseif ($status): ?>
        <div class="alert alert-success"><?= htmlspecialchars($status) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="register_process.php" method="POST" autocomplete="off" id="registerForm">

        <div class="mb-3 floating-group">
            <input type="text" name="username" class="form-control" placeholder=" " value="<?= htmlspecialchars($old['username'] ?? '') ?>" required>
            <label>Username</label>
        </div>

        <div class="mb-3 floating-group password-wrap">
            <input type="password" name="password" id="password" class="form-control" placeholder=" " required>
            <label>Password</label>
            <button type="button" class="toggle-password" onclick="togglePassword()">
                <i class="fa-solid fa-eye" id="eyeIcon"></i>
            </button>
        </div>

        <div class="mb-3 floating-group">
            <input type="text" name="full_name" class="form-control" placeholder=" " value="<?= htmlspecialchars($old['full_name'] ?? '') ?>" required>
            <label>Full Name</label>
        </div>

        <div class="mb-3 floating-group">
            <input type="email" name="email" class="form-control" placeholder=" " value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
            <label>Email</label>
        </div>

        <div class="mb-4 floating-group">
            <select name="position" id="position" class="form-select" required>
                <option value=""></option>
                <?php foreach ($positions as $position): ?>
                    <option value="<?= htmlspecialchars($position['position_name']) ?>"
                        <?= (($old['position'] ?? '') === $position['position_name']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($position['position_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label>Position</label>
        </div>

        <button class="btn btn-primary w-100 mb-3 submit-btn" id="registerSubmitBtn" type="submit">
            <span class="btn-text">Register and Send OTP</span>
            <span class="spinner-wrap">
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                Sending OTP...
            </span>
        </button>

    </form>

    <div class="text-center">
        <a href="verify_otp.php" class="btn btn-outline-light w-100 mb-2">
            Already have OTP? Verify here
        </a>
        <a href="login.php" class="text-light text-decoration-none">
            Back to login
        </a>
    </div>

</div>

<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

const position = document.getElementById('position');
function updateSelect() {
    if (position.value) {
        position.classList.add('has-value');
    } else {
        position.classList.remove('has-value');
    }
}
position.addEventListener('change', updateSelect);
updateSelect();

const registerForm = document.getElementById('registerForm');
const registerSubmitBtn = document.getElementById('registerSubmitBtn');

registerForm.addEventListener('submit', function () {
    registerSubmitBtn.classList.add('loading');
});
</script>

</body>
</html>