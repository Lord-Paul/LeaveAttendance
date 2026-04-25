<?php
require_once '../includes/auth.php';
require_login('admin');

$currentUser = get_current_user_row($conn);
$pendingBadge = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE status = 'pending'")->fetch_assoc()['total'];
$pageTitle = 'Attendance Records';
$activePage = 'attendance';

include '../includes/admin_header.php';
?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">

<div class="glass-card table-card">
    <h5 class="mb-3">Attendance Records</h5>

    <div class="table-responsive">
        <table class="table align-middle mb-0" id="attendanceTable">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Date</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>Total Time</th>
                    <th>GPS</th>
                    <th>Flag</th>
                    <th>Face Scan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="captureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-light border border-secondary rounded-4">
            <div class="modal-header border-secondary">
                <h5 class="modal-title">Attendance Capture</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <p class="mb-1"><strong id="modalEmployeeName"></strong></p>
                <p class="text-secondary mb-3" id="modalAttendanceDate"></p>
                <img id="modalCaptureImage" src="" alt="Capture" class="img-fluid rounded-3 border border-secondary">
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script>
$(document).ready(function () {
    $('#attendanceTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: 'attendance_data.php',
        pageLength: 10,
        order: [[1, 'desc']]
    });
});

document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('captureModal');

    modal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        document.getElementById('modalCaptureImage').src = button.getAttribute('data-image');
        document.getElementById('modalEmployeeName').textContent = button.getAttribute('data-name');
        document.getElementById('modalAttendanceDate').textContent = button.getAttribute('data-date');
    });
});
</script>

<?php include '../includes/footer.php'; ?>