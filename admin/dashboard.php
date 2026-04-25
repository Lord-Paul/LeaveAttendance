<?php
require_once '../includes/auth.php';
require_login('admin');

$currentUser = get_current_user_row($conn);
$pendingBadge = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE status = 'pending'")->fetch_assoc()['total'];
$pageTitle = 'Dashboard';
$activePage = 'dashboard';

$totalEmployees = (int)$conn->query('SELECT COUNT(*) AS total FROM employees')->fetch_assoc()['total'];
$today = date('Y-m-d');
$todayAttendance = (int)$conn->query("SELECT COUNT(*) AS total FROM attendance WHERE date = '$today'")->fetch_assoc()['total'];
$totalApprovedLeaves = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE status = 'approved'")->fetch_assoc()['total'];

$chartRows = $conn->query("SELECT date, COUNT(*) AS total FROM attendance GROUP BY date ORDER BY date DESC LIMIT 7");
$chartLabels = [];
$chartValues = [];
while ($row = $chartRows->fetch_assoc()) {
    $chartLabels[] = date('M d', strtotime($row['date']));
    $chartValues[] = (int)$row['total'];
}
$chartLabels = array_reverse($chartLabels);
$chartValues = array_reverse($chartValues);

$recentAttendance = $conn->query("SELECT e.full_name, a.date, a.time_in, a.time_out FROM attendance a JOIN employees e ON e.id = a.employee_id ORDER BY a.date DESC, a.id DESC LIMIT 8");
$recentLeaves = $conn->query("SELECT e.full_name, l.leave_type, l.start_date, l.end_date, l.status FROM leave_requests l JOIN employees e ON e.id = l.employee_id ORDER BY l.id DESC LIMIT 6");

include '../includes/admin_header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="glass-card stats-card"><div class="label">Total Employees</div><div class="value"><?= $totalEmployees ?></div></div></div>
    <div class="col-md-4"><div class="glass-card stats-card"><div class="label">Today's Attendance</div><div class="value"><?= $todayAttendance ?></div></div></div>
    <div class="col-md-4"><div class="glass-card stats-card"><div class="label">Approved Leaves</div><div class="value"><?= $totalApprovedLeaves ?></div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="glass-card content-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Attendance Overview</h5>
                <span class="badge-soft">Last 7 recorded days</span>
            </div>
            <canvas id="attendanceChart" height="130"></canvas>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="glass-card content-card h-100">
            <h5 class="mb-3">Recent Leave Activity</h5>
            <?php if ($recentLeaves->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr><th>Employee</th><th>Type</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                        <?php while ($leave = $recentLeaves->fetch_assoc()): ?>
                            <tr>
                                <td><?= e($leave['full_name']) ?></td>
                                <td><?= e($leave['leave_type']) ?></td>
                                <td>
                                    <?php if ($leave['status'] === 'approved'): ?>
                                        <span class="badge text-bg-success">Approved</span>
                                    <?php elseif ($leave['status'] === 'rejected'): ?>
                                        <span class="badge text-bg-danger">Rejected</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-warning">Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">No leave activity yet.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="glass-card table-card mt-4">
    <h5 class="mb-3">Recent Attendance Records</h5>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Employee</th><th>Date</th><th>Time In</th><th>Time Out</th></tr>
            </thead>
            <tbody>
                <?php while ($row = $recentAttendance->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($row['full_name']) ?></td>
                        <td><?= e($row['date']) ?></td>
                        <td><?= $row['time_in'] ? date('h:i A', strtotime($row['time_in'])) : '-' ?></td>
                        <td><?= $row['time_out'] ? date('h:i A', strtotime($row['time_out'])) : '-' ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('attendanceChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Attendance',
            data: <?= json_encode($chartValues) ?>,
            borderColor: '#60a5fa',
            backgroundColor: 'rgba(96, 165, 250, 0.15)',
            fill: true,
            tension: 0.35
        }]
    },
    options: {
        plugins: { legend: { labels: { color: '#e5eefc' } } },
        scales: {
            x: { ticks: { color: '#cbd5e1' }, grid: { color: 'rgba(148,163,184,.1)' } },
            y: { ticks: { color: '#cbd5e1', precision: 0 }, grid: { color: 'rgba(148,163,184,.1)' } }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>
