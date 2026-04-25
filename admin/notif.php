<?php
require_once '../includes/auth.php';
require_login('admin');

$result = $conn->query("SELECT leave_requests.status, employees.full_name FROM leave_requests JOIN employees ON employees.id = leave_requests.employee_id ORDER BY leave_requests.id DESC LIMIT 5");

while ($row = $result->fetch_assoc()) {
    echo "<li class='dropdown-item'>" . e($row['full_name']) . " - Leave " . e(ucfirst($row['status'])) . "</li>";
}
