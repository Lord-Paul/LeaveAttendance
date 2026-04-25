<?php
require_once '../includes/auth.php';
require_login('admin');

$currentUser = get_current_user_row($conn);
$pendingBadge = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE status = 'pending'")->fetch_assoc()['total'];
$pageTitle = 'For Approval';
$activePage = 'registrations';

if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];

    $stmt = $conn->prepare("SELECT * FROM employee_registrations WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $reg = $stmt->get_result()->fetch_assoc();

    if ($reg) {
        $hash = $reg['password_hash'];

        $insertUser = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'employee')");
        $insertUser->bind_param('ss', $reg['username'], $hash);
        $insertUser->execute();
        $userId = $conn->insert_id;

        $insertEmp = $conn->prepare("INSERT INTO employees (user_id, full_name, email, position, status) VALUES (?, ?, ?, ?, 'active')");
        $insertEmp->bind_param('isss', $userId, $reg['full_name'], $reg['email'], $reg['position']);
        $insertEmp->execute();

        $update = $conn->prepare("UPDATE employee_registrations SET status = 'approved' WHERE id = ?");
        $update->bind_param('i', $id);
        $update->execute();

        header('Location: registrations.php?approved=1');
        exit();
    }
}

if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    $stmt = $conn->prepare("UPDATE employee_registrations SET status = 'rejected' WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: registrations.php?rejected=1');
    exit();
}

$success = '';
if (isset($_GET['approved'])) $success = 'Registration approved.';
if (isset($_GET['rejected'])) $success = 'Registration rejected.';

include '../includes/admin_header.php';
?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">

<div class="glass-card table-card">
    <h5 class="mb-3">For Approval</h5>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table align-middle mb-0" id="registrationsTable">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Position</th>
                    <th>OTP</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script>
$(document).ready(function () {
    $('#registrationsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: 'registrations_data.php',
        pageLength: 10,
        order: [[0, 'asc']]
    });
});
</script>

<?php include '../includes/footer.php'; ?>