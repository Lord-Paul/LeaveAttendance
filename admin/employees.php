<?php
require_once '../includes/auth.php';
require_login('admin');

$currentUser = get_current_user_row($conn);
$pendingBadge = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE status = 'pending'")->fetch_assoc()['total'];
$pageTitle = 'Employee Management';
$activePage = 'employees';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $position = trim($_POST['position'] ?? '');

    $_SESSION['old_employee'] = [
        'username' => $username,
        'full_name' => $fullName,
        'email' => $email,
        'position' => $position
    ];

    if ($username === '' || $password === '' || $fullName === '' || $email === '' || $position === '') {
        $error = 'All employee fields are required.';
    } else {
        $check = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $check->bind_param('s', $username);
        $check->execute();

        if ($check->get_result()->fetch_assoc()) {
            $error = 'Username already exists.';
        } else {
            $checkEmail = $conn->prepare('SELECT id FROM employees WHERE email = ? LIMIT 1');
            $checkEmail->bind_param('s', $email);
            $checkEmail->execute();

            if ($checkEmail->get_result()->fetch_assoc()) {
                $error = 'Email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmtUser = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'employee')");
                $stmtUser->bind_param('ss', $username, $hash);
                $stmtUser->execute();
                $userId = $conn->insert_id;

                $stmtEmp = $conn->prepare('INSERT INTO employees (user_id, full_name, email, position, status) VALUES (?, ?, ?, ?, "active")');
                $stmtEmp->bind_param('isss', $userId, $fullName, $email, $position);
                $stmtEmp->execute();

                unset($_SESSION['old_employee']);
                $success = 'Employee added successfully.';
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $employeeId = (int)$_GET['delete'];
    $find = $conn->prepare('SELECT user_id FROM employees WHERE id = ? LIMIT 1');
    $find->bind_param('i', $employeeId);
    $find->execute();
    $employee = $find->get_result()->fetch_assoc();

    if ($employee) {
        $conn->query("DELETE FROM attendance WHERE employee_id = {$employeeId}");
        $conn->query("DELETE FROM leave_requests WHERE employee_id = {$employeeId}");
        $conn->query("DELETE FROM employees WHERE id = {$employeeId}");
        $conn->query("DELETE FROM users WHERE id = " . (int)$employee['user_id']);
        header('Location: employees.php?deleted=1');
        exit();
    }
}

if (isset($_GET['disapprove'])) {
    $employeeId = (int)$_GET['disapprove'];
    $stmt = $conn->prepare("UPDATE employees SET status = 'disapproved' WHERE id = ?");
    $stmt->bind_param('i', $employeeId);
    $stmt->execute();
    header('Location: employees.php?disapproved=1');
    exit();
}

if (isset($_GET['approve'])) {
    $employeeId = (int)$_GET['approve'];
    $stmt = $conn->prepare("UPDATE employees SET status = 'active' WHERE id = ?");
    $stmt->bind_param('i', $employeeId);
    $stmt->execute();
    header('Location: employees.php?approved=1');
    exit();
}

if (isset($_GET['deleted'])) $success = 'Employee deleted successfully.';
if (isset($_GET['disapproved'])) $success = 'Employee disapproved successfully. Login access blocked.';
if (isset($_GET['approved'])) $success = 'Employee approved successfully. Login access restored.';

$positions = $conn->query("SELECT * FROM positions ORDER BY position_name ASC");
$old = $_SESSION['old_employee'] ?? [];
unset($_SESSION['old_employee']);

include '../includes/admin_header.php';
?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">

<div class="row g-4">
    <div class="col-lg-4">
        <div class="glass-card form-card">
            <h5 class="mb-3">Add Employee</h5>

            <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" value="<?= e($old['username'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="text" name="password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?= e($old['full_name'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($old['email'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Position</label>
                    <select name="position" class="form-select" required>
                        <option value="">Select Position</option>
                        <?php while ($p = $positions->fetch_assoc()): ?>
                            <option value="<?= e($p['position_name']) ?>" <?= (($old['position'] ?? '') === $p['position_name']) ? 'selected' : '' ?>>
                                <?= e($p['position_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <button type="submit" name="add" class="btn btn-primary w-100">Save Employee</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="glass-card table-card">
            <h5 class="mb-3">Employee List</h5>

            <div class="table-responsive">
                <table class="table align-middle mb-0" id="employeeTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Position</th>
                            <th>Status</th>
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
    $('#employeeTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: 'employees_data.php',
        pageLength: 10,
        order: [[0, 'asc']]
    });
});
</script>

<?php include '../includes/footer.php'; ?>