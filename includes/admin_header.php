<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Admin Panel';
}
if (!isset($activePage)) {
    $activePage = '';
}
if (!isset($currentUser)) {
    $currentUser = [];
}
$pendingBadge = (int)($pendingBadge ?? 0);

if (!isset($pendingRegistrations)) {
    $pendingRegistrations = (function_exists('table_exists') && isset($conn) && table_exists($conn, 'employee_registrations'))
        ? (int)$conn->query("SELECT COUNT(*) AS total FROM employee_registrations WHERE status IN ('otp_verified','pending_admin')")->fetch_assoc()['total']
        : 0;
}

$pendingRegistrations = (int)$pendingRegistrations;
$usernameDisplay = $currentUser['username'] ?? 'Admin';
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
            <small>Admin Panel</small>
        </div>
    </div>

    <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php"><i class="fas fa-chart-line me-2"></i><span>Dashboard</span></a>
    <a class="<?= $activePage === 'account' ? 'active' : '' ?>" href="account.php"><i class="fas fa-user me-2"></i><span>Account</span></a>
    <a class="<?= $activePage === 'employees' ? 'active' : '' ?>" href="employees.php"><i class="fas fa-users me-2"></i><span>Employees</span></a>
    <a class="<?= $activePage === 'attendance' ? 'active' : '' ?>" href="attendance.php"><i class="fas fa-clock me-2"></i><span>Attendance</span></a>
    <a class="<?= $activePage === 'leave' ? 'active' : '' ?>" href="leave_requests.php"><i class="fas fa-file-alt me-2"></i><span>Leave Requests</span></a>
    <a class="<?= $activePage === 'leave_types' ? 'active' : '' ?>" href="leave_types.php"><i class="fas fa-list me-2"></i><span>Leave Types</span></a>
    <a class="<?= $activePage === 'registrations' ? 'active' : '' ?>" href="registrations.php"><i class="fas fa-user-check me-2"></i><span>For Approval</span></a>
    <a class="<?= $activePage === 'reports' ? 'active' : '' ?>" href="reports.php"><i class="fas fa-chart-bar me-2"></i><span>Reports</span></a>
    <a href="export_pdf.php"><i class="fas fa-file-pdf me-2"></i><span>Export PDF</span></a>
</div>

<div class="main-content">
    <div class="app-header improved-header">
        <div class="header-left">
            <div class="page-title"><?= e($pageTitle) ?></div>
            <div class="page-subtitle">Smart Workforce Leave and Attendance Management System</div>
        </div>

        <div class="header-right">
            <a class="notification-pill" href="leave_requests.php">
                <i class="fas fa-bell"></i>
                <span>Pending Leave</span>
                <span class="count-badge danger"><?= $pendingBadge ?></span>
            </a>

            <a class="notification-pill" href="registrations.php">
                <i class="fas fa-user-check"></i>
                <span>Pending Register</span>
                <span class="count-badge warning"><?= $pendingRegistrations ?></span>
            </a>

            <div class="user-chip">
                <img src="../uploads/<?= e($profilePic) ?>" alt="Profile">
                <div class="user-text">
                    <strong><?= e($usernameDisplay) ?></strong>
                    <small>Administrator</small>
                </div>
            </div>

            <a href="../auth/logout.php" class="logout-soft">
                <i class="fas fa-right-from-bracket me-1"></i> Logout
            </a>
        </div>
    </div>