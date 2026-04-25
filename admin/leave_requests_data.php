<?php
require_once '../includes/auth.php';
require_login('admin');

header('Content-Type: application/json');

$draw = (int)($_GET['draw'] ?? 1);
$start = (int)($_GET['start'] ?? 0);
$length = (int)($_GET['length'] ?? 10);
$searchValue = trim($_GET['search']['value'] ?? '');

$orderColumnIndex = (int)($_GET['order'][0]['column'] ?? 2);
$orderDirection = ($_GET['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$columns = [
    0 => 'employees.full_name',
    1 => 'leave_requests.leave_type',
    2 => 'leave_requests.start_date',
    3 => 'leave_requests.end_date',
    4 => 'leave_requests.reason',
    5 => 'leave_requests.status',
    6 => 'leave_requests.id'
];

$orderColumn = $columns[$orderColumnIndex] ?? 'leave_requests.start_date';

$totalQuery = $conn->query("SELECT COUNT(*) AS total FROM leave_requests");
$recordsTotal = (int)$totalQuery->fetch_assoc()['total'];

$where = '';
$params = [];
$types = '';

if ($searchValue !== '') {
    $where = "WHERE employees.full_name LIKE ? OR leave_requests.leave_type LIKE ? OR leave_requests.status LIKE ? OR leave_requests.reason LIKE ?";
    $searchLike = '%' . $searchValue . '%';
    $params = [$searchLike, $searchLike, $searchLike, $searchLike];
    $types = 'ssss';
}

$countSql = "
    SELECT COUNT(*) AS total
    FROM leave_requests
    JOIN employees ON employees.id = leave_requests.employee_id
    $where
";

$countStmt = $conn->prepare($countSql);
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$recordsFiltered = (int)$countStmt->get_result()->fetch_assoc()['total'];

$sql = "
    SELECT leave_requests.*, employees.full_name
    FROM leave_requests
    JOIN employees ON employees.id = leave_requests.employee_id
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
    if ($row['status'] === 'approved') {
        $status = '<span class="badge text-bg-success">Approved</span>';
    } elseif ($row['status'] === 'rejected') {
        $status = '<span class="badge text-bg-danger">Rejected</span>';
    } else {
        $status = '<span class="badge text-bg-warning">Pending</span>';
    }

    if ($row['status'] === 'pending') {
        $action = '<div class="d-flex gap-2 flex-wrap">
            <a href="leave_requests.php?approve=' . (int)$row['id'] . '" class="btn btn-sm btn-success" onclick="return confirm(\'Approve this leave request?\')">Approve</a>
            <a href="leave_requests.php?reject=' . (int)$row['id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Reject this leave request?\')">Reject</a>
        </div>';
    } else {
        $action = '<span class="text-muted">No action</span>';
    }

    $data[] = [
        e($row['full_name']),
        e($row['leave_type']),
        e($row['start_date']),
        e($row['end_date']),
        e($row['reason']),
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