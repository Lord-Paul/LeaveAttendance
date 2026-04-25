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
    0 => 'employees.full_name',
    1 => 'users.username',
    2 => 'employees.email',
    3 => 'employees.position',
    4 => 'employees.status',
    5 => 'employees.id'
];

$orderColumn = $columns[$orderColumnIndex] ?? 'employees.full_name';

$totalQuery = $conn->query("SELECT COUNT(*) AS total FROM employees");
$recordsTotal = (int)$totalQuery->fetch_assoc()['total'];

$where = '';
$params = [];
$types = '';

if ($searchValue !== '') {
    $where = "WHERE employees.full_name LIKE ? OR users.username LIKE ? OR employees.email LIKE ? OR employees.position LIKE ?";
    $searchLike = '%' . $searchValue . '%';
    $params = [$searchLike, $searchLike, $searchLike, $searchLike];
    $types = 'ssss';
}

$countSql = "
    SELECT COUNT(*) AS total
    FROM employees
    JOIN users ON users.id = employees.user_id
    $where
";

$countStmt = $conn->prepare($countSql);
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$recordsFiltered = (int)$countStmt->get_result()->fetch_assoc()['total'];

$sql = "
    SELECT employees.*, users.username
    FROM employees
    JOIN users ON users.id = employees.user_id
    $where
    ORDER BY $orderColumn $orderDirection
    LIMIT ?, ?
";

$stmt = $conn->prepare($sql);

if ($types !== '') {
    $typesWithLimit = $types . 'ii';
    $paramsWithLimit = array_merge($params, [$start, $length]);
    $stmt->bind_param($typesWithLimit, ...$paramsWithLimit);
} else {
    $stmt->bind_param('ii', $start, $length);
}

$stmt->execute();
$result = $stmt->get_result();

$data = [];

while ($row = $result->fetch_assoc()) {
    $status = ($row['status'] ?? 'active') === 'active'
        ? '<span class="badge-status approved">Active</span>'
        : '<span class="badge-status rejected">Disapproved</span>';

    $action = '<div class="d-flex gap-2 flex-wrap">';
    $action .= '<a href="edit_employee.php?id=' . (int)$row['id'] . '" class="btn btn-sm btn-warning">Edit</a>';

    if (($row['status'] ?? 'active') === 'active') {
        $action .= '<a href="employees.php?disapprove=' . (int)$row['id'] . '" class="btn btn-sm btn-secondary" onclick="return confirm(\'Disapprove this employee? This will block login access.\')">Disapprove</a>';
    } else {
        $action .= '<a href="employees.php?approve=' . (int)$row['id'] . '" class="btn btn-sm btn-success" onclick="return confirm(\'Approve this employee again? This will restore login access.\')">Approve</a>';
    }

    $action .= '<a href="employees.php?delete=' . (int)$row['id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Delete this employee?\')">Delete</a>';
    $action .= '</div>';

    $data[] = [
        e($row['full_name']),
        e($row['username']),
        e($row['email']),
        e($row['position']),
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