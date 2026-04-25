<?php
require_once '../includes/auth.php';
require_login('admin');

header('Content-Type: application/json');

$draw = (int)($_GET['draw'] ?? 1);
$start = (int)($_GET['start'] ?? 0);
$length = (int)($_GET['length'] ?? 10);
$searchValue = trim($_GET['search']['value'] ?? '');

$orderDirection = ($_GET['order'][0]['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';

$totalQuery = $conn->query("SELECT COUNT(*) AS total FROM leave_types");
$recordsTotal = (int)$totalQuery->fetch_assoc()['total'];

$where = '';
$params = [];
$types = '';

if ($searchValue !== '') {
    $where = "WHERE leave_name LIKE ?";
    $searchLike = '%' . $searchValue . '%';
    $params = [$searchLike];
    $types = 's';
}

$countSql = "SELECT COUNT(*) AS total FROM leave_types $where";
$countStmt = $conn->prepare($countSql);

if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}

$countStmt->execute();
$recordsFiltered = (int)$countStmt->get_result()->fetch_assoc()['total'];

$sql = "
    SELECT *
    FROM leave_types
    $where
    ORDER BY leave_name $orderDirection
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
    $action = '<a href="leave_types.php?delete=' . (int)$row['id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Delete this leave type?\')">Delete</a>';

    $data[] = [
        e($row['leave_name']),
        $action
    ];
}

echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $recordsTotal,
    'recordsFiltered' => $recordsFiltered,
    'data' => $data
]);