<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Employee Panel';
}
if (!isset($activePage)) {
    $activePage = '';
}
if (!isset($currentUser)) {
    $currentUser = [];
}
$pendingBadge = (int)($pendingBadge ?? 0);
$usernameDisplay = $currentUser['username'] ?? 'Employee';
$profilePic = !empty($currentUser['profile_pic']) ? $currentUser['profile_pic'] : 'default.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="sidebar">
    <div class="brand-wrap">
        <div class="brand-logo">SW</div>
        <div class="brand-text">
            <strong>Smart Workforce</strong>
            <small>Employee Panel</small>
        </div>
    </div>

    <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
        <i class="fas fa-chart-line me-2"></i><span>Dashboard</span>
    </a>

    <a class="<?= $activePage === 'account' ? 'active' : '' ?>" href="account.php">
        <i class="fas fa-user me-2"></i><span>Account</span>
    </a>

    <a class="<?= $activePage === 'attendance' ? 'active' : '' ?>" href="attendance.php">
        <i class="fas fa-camera me-2"></i><span>Face Attendance</span>
    </a>

    <a class="<?= $activePage === 'history' ? 'active' : '' ?>" href="history.php">
        <i class="fas fa-history me-2"></i><span>History</span>
    </a>

    <a class="<?= $activePage === 'leave' ? 'active' : '' ?>" href="leave.php">
        <i class="fas fa-file-alt me-2"></i><span>Leave Request</span>
    </a>
</div>

<div class="main-content">
    <div class="app-header">
        <div class="header-left">
            <div class="page-title"><?= e($pageTitle) ?></div>
            <div class="page-subtitle">Smart Workforce Leave and Attendance Management System</div>
        </div>

        <div class="header-right">
            <a href="leave.php" class="notification-pill">
                <i class="fas fa-bell"></i>
                <span>Pending</span>
                <span class="count-badge danger"><?= $pendingBadge ?></span>
            </a>

            <div class="user-chip">
                <img src="../uploads/<?= e($profilePic) ?>" alt="Profile">
                <div class="user-text">
                    <strong><?= e($usernameDisplay) ?></strong>
                    <small>Employee</small>
                </div>
            </div>

            <a href="../auth/logout.php" class="logout-soft">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </div>