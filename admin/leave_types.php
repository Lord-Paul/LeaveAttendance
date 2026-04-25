<?php
require_once '../includes/auth.php';
require_login('admin');

$currentUser = get_current_user_row($conn);
$pendingBadge = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE status = 'pending'")->fetch_assoc()['total'];
$pageTitle = 'Leave Types';
$activePage = 'leave_types';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $leaveName = trim($_POST['leave_name'] ?? '');

    if ($leaveName === '') {
        $error = 'Leave type is required.';
    } else {
        $check = $conn->prepare("SELECT id FROM leave_types WHERE leave_name = ? LIMIT 1");
        $check->bind_param('s', $leaveName);
        $check->execute();

        if ($check->get_result()->fetch_assoc()) {
            $error = 'Leave type already exists.';
        } else {
            $stmt = $conn->prepare("INSERT INTO leave_types (leave_name) VALUES (?)");
            $stmt->bind_param('s', $leaveName);
            $stmt->execute();
            $success = 'Leave type added successfully.';
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM leave_types WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();

    header('Location: leave_types.php?deleted=1');
    exit();
}

if (isset($_GET['deleted'])) {
    $success = 'Leave type deleted successfully.';
}

include '../includes/admin_header.php';
?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">

<div class="row g-4">
    <div class="col-lg-4">
        <div class="glass-card form-card">
            <h5 class="mb-3">Add Leave Type</h5>

            <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Leave Type</label>
                    <input type="text" name="leave_name" class="form-control" required>
                </div>

                <button class="btn btn-primary w-100" name="add">Save Leave Type</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="glass-card table-card">
            <h5 class="mb-3">Leave Type List</h5>

            <div class="table-responsive">
                <table class="table align-middle mb-0" id="leaveTypesTable">
                    <thead>
                        <tr>
                            <th>Leave Type</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script>
$(document).ready(function () {
    $('#leaveTypesTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: 'leave_types_data.php',
        pageLength: 10,
        order: [[0, 'asc']]
    });
});
</script>

<?php include '../includes/footer.php'; ?>