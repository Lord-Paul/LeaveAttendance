<?php
require_once '../includes/auth.php';
require_login('admin');

$currentUser = get_current_user_row($conn);
$pendingBadge = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE status = 'pending'")->fetch_assoc()['total'];
$pageTitle = 'Reports';
$activePage = 'reports';

include '../includes/admin_header.php';

$totalEmployees = (int)$conn->query("SELECT COUNT(*) AS total FROM employees")->fetch_assoc()['total'];
$totalAttendance = (int)$conn->query("SELECT COUNT(*) AS total FROM attendance")->fetch_assoc()['total'];
$totalLeaves = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests")->fetch_assoc()['total'];

$attendanceRows = $conn->query("
    SELECT attendance.*, employees.full_name
    FROM attendance
    JOIN employees ON employees.id = attendance.employee_id
    ORDER BY attendance.date DESC, attendance.id DESC
    LIMIT 10
");
?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="glass-card stats-card">
            <div class="label">Total Employees</div>
            <div class="value"><?= $totalEmployees ?></div>
        </div>
    </div>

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
</div>

<div class="glass-card table-card">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="mb-0">Reports Overview</h5>

        <select class="form-select" style="max-width: 180px;" onchange="handleExport(this.value)">
            <option value="">Print / Export</option>
            <option value="pdf">PDF</option>
            <option value="csv">CSV</option>
        </select>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Date</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>GPS</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($attendanceRows->num_rows > 0): ?>
                    <?php while ($row = $attendanceRows->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($row['full_name']) ?></td>
                            <td><?= e($row['date']) ?></td>
                            <td><?= !empty($row['time_in']) ? date('h:i:s A', strtotime($row['time_in'])) : '-' ?></td>
                            <td><?= !empty($row['time_out']) ? date('h:i:s A', strtotime($row['time_out'])) : '-' ?></td>
                            <td>
                                <?php if (!empty($row['latitude']) && !empty($row['longitude'])): ?>
                                    <?= e($row['latitude']) ?>, <?= e($row['longitude']) ?>
                                <?php else: ?>
                                    No GPS
                                <?php endif; ?>
                            </td>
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
                        <td colspan="6" class="text-center text-muted">No report data found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function handleExport(type) {
    if (type === 'pdf') {
        window.location.href = 'export_pdf.php';
    }

    if (type === 'csv') {
        window.location.href = 'export_csv.php';
    }
}
</script>

<?php include '../includes/footer.php'; ?>