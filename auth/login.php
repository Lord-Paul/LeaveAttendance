<?php
session_start();

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? '../admin/dashboard.php' : '../employee/dashboard.php'));
    exit();
}

$error = $_SESSION['error'] ?? '';
$status = $_SESSION['otp_message'] ?? '';
$successFlash = !empty($_SESSION['otp_login_flash']);
$old = $_SESSION['old_login'] ?? [];

$num1 = random_int(1, 9);
$num2 = random_int(1, 9);
$_SESSION['captcha_answer'] = $num1 + $num2;

unset($_SESSION['error'], $_SESSION['otp_message'], $_SESSION['otp_login_flash'], $_SESSION['old_login']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Smart Workforce</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-brand">SW</div>
        <h2 class="mb-1">Smart Workforce</h2>
        <p class="help-text mb-4">Leave and Attendance Management System</p>

        <?php if ($successFlash && $status): ?>
            <div class="alert alert-success"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></div>
        <?php elseif ($status): ?>
            <div class="alert alert-success"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form action="login_process.php" method="POST" autocomplete="off" id="loginForm">
            <div class="mb-3 floating-group">
                <input
                    type="text"
                    name="username"
                    id="username"
                    class="form-control"
                    placeholder=" "
                    value="<?= htmlspecialchars($old['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
                <label for="username">Username</label>
            </div>

            <div class="mb-3 floating-group password-wrap">
                <input type="password" name="password" id="password" class="form-control" placeholder=" " value="<?= htmlspecialchars($old['password'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                <label for="password">Password</label>
                <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
                    <i class="fa-solid fa-eye" id="eyeIcon"></i>
                </button>
            </div>

            <div class="mb-4 floating-group">
                <input type="number" name="captcha" id="captcha" class="form-control" placeholder=" " required>
                <label for="captcha">Captcha: <?= $num1 ?> + <?= $num2 ?> = ?</label>
            </div>

<button type="submit" class="btn btn-primary w-100 mb-3 submit-btn" id="loginSubmitBtn">
    <span class="btn-text" id="loginBtnText">Login</span>
    <span class="spinner-wrap" id="loginSpinner">
        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
        <span>Logging in...</span>
    </span>
</button>
        </form>

        <div class="text-center auth-links">
            <a href="register.php" class="btn btn-outline-light w-100 mb-2">Employee Register</a>
            <a href="verify_otp.php" class="text-decoration-none text-light">Already registered? Verify OTP here</a>
        </div>
    </div>

<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

document.getElementById('loginForm').addEventListener('submit', function () {
    const btn = document.getElementById('loginSubmitBtn');
    btn.classList.add('loading');
    btn.disabled = true;
});
</script>
</body>
</html>