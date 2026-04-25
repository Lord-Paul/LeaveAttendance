<?php
require_once '../includes/auth.php';
require_login('employee');

$employee = get_employee_by_user_id($conn, (int)$_SESSION['user_id']);
if (!$employee) {
    exit();
}

$employeeId = (int)$employee['id'];
$stmt = $conn->prepare('SELECT status, leave_type FROM leave_requests WHERE employee_id = ? ORDER BY id DESC LIMIT 5');
$stmt->bind_param('i', $employeeId);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    echo "<li class='dropdown-item'>" . e($row['leave_type']) . " - " . e(ucfirst($row['status'])) . "</li>";
}
