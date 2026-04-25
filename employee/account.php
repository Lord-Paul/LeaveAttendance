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
$pageTitle = 'Account Settings';
$activePage = 'account';
$success = '';
$error = '';
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $name = trim($_POST['name'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($name === '') {
        $error = 'Username is required.';
    } else {
        $stmt = $conn->prepare('UPDATE users SET username = ? WHERE id = ?');
        $stmt->bind_param('si', $name, $userId);
        $stmt->execute();

        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $passStmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $passStmt->bind_param('si', $hash, $userId);
            $passStmt->execute();
        }

        if (isset($_FILES['img']) && $_FILES['img']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png'];
            $ext = strtolower(pathinfo($_FILES['img']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                $error = 'Only JPG, JPEG, and PNG files are allowed.';
            } elseif ($_FILES['img']['size'] > 2 * 1024 * 1024) {
                $error = 'Image must not exceed 2MB.';
            } else {
                if (!is_dir('../uploads')) {
                    mkdir('../uploads', 0777, true);
                }
                $newName = uniqid('profile_', true) . '.' . $ext;
                move_uploaded_file($_FILES['img']['tmp_name'], '../uploads/' . $newName);
                $imgStmt = $conn->prepare('UPDATE users SET profile_pic = ? WHERE id = ?');
                $imgStmt->bind_param('si', $newName, $userId);
                $imgStmt->execute();
            }
        }

        if ($error === '') {
            $success = 'Account updated successfully.';
            $currentUser = get_current_user_row($conn);
        }
    }
}

include '../includes/employee_header.php';
?>

<div class="glass-card form-card" style="max-width: 760px;">
    <h5 class="mb-3">Account Settings</h5>
    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <div class="text-center mb-4">
        <img src="../uploads/<?= e($currentUser['profile_pic'] ?? 'default.png') ?>" alt="Profile" style="width:110px;height:110px;object-fit:cover;border-radius:50%;border:4px solid rgba(255,255,255,.15);">
    </div>

    <form method="POST" enctype="multipart/form-data" class="row g-3">
        <div class="col-md-6"><label class="form-label">Username</label><input type="text" name="name" class="form-control" value="<?= e($currentUser['username'] ?? '') ?>" required></div>
        <div class="col-md-6"><label class="form-label">New Password</label><input type="text" name="password" class="form-control" placeholder="Leave blank to keep current"></div>
        <div class="col-12"><label class="form-label">Profile Image</label><input type="file" name="img" class="form-control"></div>
        <div class="col-12"><button class="btn btn-primary" name="update">Save Changes</button></div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
