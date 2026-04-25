<?php
require_once '../includes/auth.php';
require_login('employee');

$currentUser = get_current_user_row($conn);
$employee = get_employee_by_user_id($conn, (int)$_SESSION['user_id']);

if (!$employee) {
    die('Employee record not found.');
}

$employeeId = (int)$employee['id'];
$pendingBadge = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE employee_id = {$employeeId} AND status = 'pending'")->fetch_assoc()['total'];
$pageTitle = 'Dashboard';
$activePage = 'dashboard';

$totalAttendance = (int)$conn->query("SELECT COUNT(*) AS total FROM attendance WHERE employee_id = {$employeeId}")->fetch_assoc()['total'];
$totalLeaves = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE employee_id = {$employeeId}")->fetch_assoc()['total'];
$approvedLeaves = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE employee_id = {$employeeId} AND status = 'approved'")->fetch_assoc()['total'];

$today = date('Y-m-d');
$todayData = $conn->query("SELECT * FROM attendance WHERE employee_id = {$employeeId} AND date = '$today' LIMIT 1")->fetch_assoc();
$recentHistory = $conn->query("SELECT date, time_in, time_out FROM attendance WHERE employee_id = {$employeeId} ORDER BY date DESC, id DESC LIMIT 6");

include '../includes/employee_header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="glass-card stats-card">
            <div class="label">Attendance Records</div>
            <div class="value"><?= $totalAttendance ?></div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="glass-card stats-card">
            <div class="label">Leave Requests</div>
            <div class="value"><?= $totalLeaves ?></div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="glass-card stats-card">
            <div class="label">Approved Leaves</div>
            <div class="value"><?= $approvedLeaves ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="glass-card content-card h-100">
            <h5 class="mb-3">Today's Status</h5>
            <p class="mb-2"><strong>Name:</strong> <?= e($employee['full_name']) ?></p>
            <p class="mb-2"><strong>Position:</strong> <?= e($employee['position']) ?></p>

            <p class="mb-0">
                <strong>Attendance:</strong>
                <?php if (!$todayData): ?>
                    <span class="badge text-bg-secondary">Not Yet Captured</span>
                <?php elseif (!empty($todayData['time_in']) && empty($todayData['time_out'])): ?>
                    <span class="badge text-bg-warning">Time In Only</span>
                <?php elseif (!empty($todayData['time_in']) && !empty($todayData['time_out'])): ?>
                    <span class="badge text-bg-success">Completed</span>
                <?php else: ?>
                    <span class="badge text-bg-secondary">No Record</span>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="glass-card content-card h-100">
            <h5 class="mb-3">Quick Actions</h5>
            <div class="d-grid gap-3">
                <a href="attendance.php" class="btn btn-primary">Open Face Attendance Scanner</a>
                <a href="leave.php" class="btn btn-outline-light">Submit Leave Request</a>
                <a href="history.php" class="btn btn-outline-info">View Attendance History</a>
            </div>
        </div>
    </div>
</div>

<div class="glass-card table-card mt-4">
    <h5 class="mb-3">Recent Attendance History</h5>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentHistory->num_rows > 0): ?>
                    <?php while ($row = $recentHistory->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($row['date']) ?></td>
                            <td><?= !empty($row['time_in']) ? date('h:i:s A', strtotime($row['time_in'])) : '-' ?></td>
                            <td><?= !empty($row['time_out']) ? date('h:i:s A', strtotime($row['time_out'])) : '-' ?></td>
                            <td>
                                <?php if (!empty($row['time_in']) && !empty($row['time_out'])): ?>
                                    <span class="badge text-bg-success">Completed</span>
                                <?php elseif (!empty($row['time_in'])): ?>
                                    <span class="badge text-bg-warning">Time In Only</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">No Record</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">No attendance history yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>