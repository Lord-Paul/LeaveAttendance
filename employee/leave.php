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
$pageTitle = 'Leave Request';
$activePage = 'leave';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = trim($_POST['leave_type'] ?? '');
    $start = trim($_POST['start_date'] ?? '');
    $end = trim($_POST['end_date'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    if ($type === '' || $start === '' || $end === '' || $reason === '') {
        $error = 'All leave request fields are required.';
    } elseif ($start > $end) {
        $error = 'End date must be after or equal to start date.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM leave_requests WHERE employee_id = ? AND status IN ('pending', 'approved') AND ((start_date BETWEEN ? AND ?) OR (end_date BETWEEN ? AND ?) OR (? BETWEEN start_date AND end_date) OR (? BETWEEN start_date AND end_date)) LIMIT 1");
        $stmt->bind_param('issssss', $employeeId, $start, $end, $start, $end, $start, $end);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();

        if ($existing) {
            $error = 'You already have a pending or approved leave request within the selected dates.';
        } else {
            $insert = $conn->prepare("INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $insert->bind_param('issss', $employeeId, $type, $start, $end, $reason);
            $insert->execute();
            $success = 'Leave request submitted successfully.';
        }
    }
}

$leaveHistory = $conn->query("SELECT * FROM leave_requests WHERE employee_id = {$employeeId} ORDER BY id DESC");
include '../includes/employee_header.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="glass-card form-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Submit Leave Request</h5>
                <span class="badge-soft">Dynamic form</span>
            </div>
            <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

            <form method="POST">
                <div class="mb-3">
    <label class="form-label">Leave Type</label>
    <select name="leave_type" class="form-select" required>
        <option value="">Select Leave Type</option>
        <?php
        $leaveTypes = $conn->query("SELECT leave_name FROM leave_types WHERE status = 'active' ORDER BY leave_name ASC");
        while ($type = $leaveTypes->fetch_assoc()):
        ?>
            <option value="<?= e($type['leave_name']) ?>"><?= e($type['leave_name']) ?></option>
        <?php endwhile; ?>
    </select>
</div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control" required></div>
                </div>
                <div class="mt-3 mb-3"><label class="form-label">Reason</label><textarea name="reason" class="form-control" rows="4" required placeholder="Explain your leave request"></textarea></div>
                <button class="btn btn-primary w-100">Submit Request</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="glass-card table-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Leave History</h5>
                <span class="table-hint">Auto-updates from database</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Type</th><th>Dates</th><th>Reason</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if ($leaveHistory->num_rows > 0): ?>
                        <?php while ($row = $leaveHistory->fetch_assoc()): ?>
                            <tr>
                                <td><?= e($row['leave_type']) ?></td>
                                <td><?= e($row['start_date']) ?> to <?= e($row['end_date']) ?></td>
                                <td style="min-width: 200px;"><?= e($row['reason']) ?></td>
                                <td><span class="badge-status <?= e($row['status']) ?>"><?= ucfirst(e($row['status'])) ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center text-muted">No leave requests yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
