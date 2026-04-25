<?php
require_once '../includes/auth.php';
require_login('admin');

$currentUser = get_current_user_row($conn);
$pendingBadge = (int)$conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE status = 'pending'")->fetch_assoc()['total'];
$pageTitle = 'Edit Employee';
$activePage = 'employees';

$employeeId = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT employees.*, users.username FROM employees JOIN users ON users.id = employees.user_id WHERE employees.id = ? LIMIT 1');
$stmt->bind_param('i', $employeeId);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();

if (!$employee) {
    header('Location: employees.php');
    exit();
}

$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $fullName === '' || $email === '' || $position === '') {
        $error = 'Please complete all required fields.';
    } else {
        $check = $conn->prepare('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1');
        $check->bind_param('si', $username, $employee['user_id']);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $error = 'Username is already used by another account.';
        } else {
            $updateUser = $conn->prepare('UPDATE users SET username = ? WHERE id = ?');
            $updateUser->bind_param('si', $username, $employee['user_id']);
            $updateUser->execute();

            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $passStmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
                $passStmt->bind_param('si', $hash, $employee['user_id']);
                $passStmt->execute();
            }

            $updateEmp = $conn->prepare('UPDATE employees SET full_name = ?, email = ?, position = ? WHERE id = ?');
            $updateEmp->bind_param('sssi', $fullName, $email, $position, $employeeId);
            $updateEmp->execute();

            header('Location: employees.php');
            exit();
        }
    }
}

include '../includes/admin_header.php';
?>

<div class="glass-card form-card" style="max-width: 760px;">
    <h5 class="mb-3">Edit Employee</h5>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

    <form method="POST" class="row g-3">
        <div class="col-md-6"><label class="form-label">Username</label><input type="text" name="username" class="form-control" value="<?= e($employee['username']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">New Password</label><input type="text" name="password" class="form-control" placeholder="Leave blank to keep current"></div>
        <div class="col-md-6"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" value="<?= e($employee['full_name']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($employee['email']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Position</label><input type="text" name="position" class="form-control" value="<?= e($employee['position']) ?>" required></div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary">Update Employee</button>
            <a href="employees.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
