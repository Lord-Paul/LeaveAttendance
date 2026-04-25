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
$pageTitle = 'Attendance History';
$activePage = 'history';

function formatDuration($timeIn, $timeOut)
{
    if (empty($timeIn) || empty($timeOut)) {
        return '-';
    }

    $seconds = strtotime($timeOut) - strtotime($timeIn);
    if ($seconds < 0) {
        return '-';
    }

    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $secs = $seconds % 60;

    return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
}

$result = $conn->query("
    SELECT id, date, time_in, time_out, face_image
    FROM attendance
    WHERE employee_id = {$employeeId}
    ORDER BY date DESC, id DESC
");

include '../includes/employee_header.php';
?>

<div class="glass-card table-card">
    <h5 class="mb-3">Attendance History</h5>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>Total Time</th>
                    <th>Face Capture</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($row['date']) ?></td>
                            <td><?= !empty($row['time_in']) ? date('h:i:s A', strtotime($row['time_in'])) : '-' ?></td>
                            <td><?= !empty($row['time_out']) ? date('h:i:s A', strtotime($row['time_out'])) : '-' ?></td>
                            <td><?= e(formatDuration($row['time_in'], $row['time_out'])) ?></td>
                            <td>
                                <?php if (!empty($row['face_image'])): ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-info"
                                        data-bs-toggle="modal"
                                        data-bs-target="#captureModal"
                                        data-image="../uploads/<?= e($row['face_image']) ?>"
                                        data-date="<?= e($row['date']) ?>"
                                    >
                                        View
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">None</span>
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
                        <td colspan="6" class="text-center text-muted">No attendance history found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="captureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-light border border-secondary rounded-4">
            <div class="modal-header border-secondary">
                <h5 class="modal-title">Face Capture</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <p class="text-secondary mb-3" id="modalCaptureDate"></p>
                <img id="modalCaptureImage" src="" alt="Face Capture" class="img-fluid rounded-3 border border-secondary">
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('captureModal');

    modal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const image = button.getAttribute('data-image');
        const date = button.getAttribute('data-date');

        document.getElementById('modalCaptureImage').src = image;
        document.getElementById('modalCaptureDate').textContent = date;
    });
});
</script>

<?php include '../includes/footer.php'; ?>