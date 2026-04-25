<?php
require_once '../includes/auth.php';
require_login('admin');

header('Content-Type: application/json');

$draw = (int)($_GET['draw'] ?? 1);
$start = (int)($_GET['start'] ?? 0);
$length = (int)($_GET['length'] ?? 10);
$searchValue = trim($_GET['search']['value'] ?? '');

$orderColumnIndex = (int)($_GET['order'][0]['column'] ?? 0);
$orderDirection = ($_GET['order'][0]['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';

$columns = [
    0 => 'full_name',
    1 => 'username',
    2 => 'email',
    3 => 'position',
    4 => 'otp_verified',
    5 => 'status',
    6 => 'id'
];

$orderColumn = $columns[$orderColumnIndex] ?? 'full_name';

$totalQuery = $conn->query("SELECT COUNT(*) AS total FROM employee_registrations");
$recordsTotal = (int)$totalQuery->fetch_assoc()['total'];

$where = '';
$params = [];
$types = '';

if ($searchValue !== '') {
    $where = "WHERE full_name LIKE ? OR username LIKE ? OR email LIKE ? OR position LIKE ? OR status LIKE ?";
    $searchLike = '%' . $searchValue . '%';
    $params = [$searchLike, $searchLike, $searchLike, $searchLike, $searchLike];
    $types = 'sssss';
}

$countSql = "SELECT COUNT(*) AS total FROM employee_registrations $where";
$countStmt = $conn->prepare($countSql);

if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}

$countStmt->execute();
$recordsFiltered = (int)$countStmt->get_result()->fetch_assoc()['total'];

$sql = "
    SELECT *
    FROM employee_registrations
    $where
    ORDER BY $orderColumn $orderDirection
    LIMIT ?, ?
";

$stmt = $conn->prepare($sql);

if ($types !== '') {
    $bindTypes = $types . 'ii';
    $bindParams = array_merge($params, [$start, $length]);
    $stmt->bind_param($bindTypes, ...$bindParams);
} else {
    $stmt->bind_param('ii', $start, $length);
}

$stmt->execute();
$result = $stmt->get_result();

$data = [];

while ($row = $result->fetch_assoc()) {
    $otp = ((int)($row['otp_verified'] ?? 0) === 1)
        ? '<span class="badge text-bg-success">Verified</span>'
        : '<span class="badge text-bg-warning">Not Verified</span>';

    if ($row['status'] === 'approved') {
        $status = '<span class="badge text-bg-success">Approved</span>';
    } elseif ($row['status'] === 'rejected') {
        $status = '<span class="badge text-bg-danger">Rejected</span>';
    } else {
        $status = '<span class="badge text-bg-warning">Pending</span>';
    }

    if (in_array($row['status'], ['otp_verified', 'pending_admin'], true)) {
        $action = '<div class="d-flex gap-2 flex-wrap">
            <a href="registrations.php?approve=' . (int)$row['id'] . '" class="btn btn-sm btn-success" onclick="return confirm(\'Approve this registration?\')">Approve</a>
            <a href="registrations.php?reject=' . (int)$row['id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Reject this registration?\')">Reject</a>
        </div>';
    } else {
        $action = '<span class="text-muted">No action</span>';
    }

    $data[] = [
        e($row['full_name']),
        e($row['username']),
        e($row['email']),
        e($row['position']),
        $otp,
        $status,
        $action
    ];
}

echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $recordsTotal,
    'recordsFiltered' => $recordsFiltered,
    'data' => $data
]);