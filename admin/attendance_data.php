<?php
require_once '../includes/auth.php';
require_login('admin');

header('Content-Type: application/json');

function formatDuration($timeIn, $timeOut)
{
    if (empty($timeIn) || empty($timeOut)) return '-';

    $seconds = strtotime($timeOut) - strtotime($timeIn);
    if ($seconds < 0) return '-';

    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $secs = $seconds % 60;

    return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
}

$draw = (int)($_GET['draw'] ?? 1);
$start = (int)($_GET['start'] ?? 0);
$length = (int)($_GET['length'] ?? 10);
$searchValue = trim($_GET['search']['value'] ?? '');

$orderColumnIndex = (int)($_GET['order'][0]['column'] ?? 1);
$orderDirection = ($_GET['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$columns = [
    0 => 'employees.full_name',
    1 => 'attendance.date',
    2 => 'attendance.time_in',
    3 => 'attendance.time_out',
    4 => 'attendance.id',
    5 => 'attendance.latitude',
    6 => 'attendance.suspicious',
    7 => 'attendance.face_image',
    8 => 'attendance.id'
];

$orderColumn = $columns[$orderColumnIndex] ?? 'attendance.date';

$totalQuery = $conn->query("SELECT COUNT(*) AS total FROM attendance");
$recordsTotal = (int)$totalQuery->fetch_assoc()['total'];

$where = '';
$params = [];
$types = '';

if ($searchValue !== '') {
    $where = "WHERE employees.full_name LIKE ? OR attendance.date LIKE ? OR attendance.time_in LIKE ? OR attendance.time_out LIKE ?";
    $searchLike = '%' . $searchValue . '%';
    $params = [$searchLike, $searchLike, $searchLike, $searchLike];
    $types = 'ssss';
}

$countSql = "
    SELECT COUNT(*) AS total
    FROM attendance
    JOIN employees ON employees.id = attendance.employee_id
    $where
";

$countStmt = $conn->prepare($countSql);
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$recordsFiltered = (int)$countStmt->get_result()->fetch_assoc()['total'];

$sql = "
    SELECT attendance.*, employees.full_name
    FROM attendance
    JOIN employees ON employees.id = attendance.employee_id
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
    $gps = (!empty($row['latitude']) && !empty($row['longitude']))
        ? '<small>' . e($row['latitude']) . '<br>' . e($row['longitude']) . '</small>'
        : '<span class="text-muted">No GPS</span>';

    $flag = ((int)($row['suspicious'] ?? 0) === 1)
        ? '<span class="badge text-bg-danger">Suspicious</span><div><small class="text-warning">' . e($row['suspicious_reason'] ?? '') . '</small></div>'
        : '<span class="badge text-bg-success">Clean</span>';

    $face = !empty($row['face_image'])
        ? '<button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#captureModal" data-image="../uploads/' . e($row['face_image']) . '" data-name="' . e($row['full_name']) . '" data-date="' . e($row['date']) . '">View Capture</button>'
        : '<span class="text-muted">No capture</span>';

    if (!empty($row['time_in']) && !empty($row['time_out'])) {
        $status = '<span class="badge text-bg-success">Completed</span>';
    } elseif (!empty($row['time_in'])) {
        $status = '<span class="badge text-bg-warning">Time In Only</span>';
    } else {
        $status = '<span class="badge text-bg-secondary">No Record</span>';
    }

    $data[] = [
        e($row['full_name']),
        e($row['date']),
        !empty($row['time_in']) ? date('h:i:s A', strtotime($row['time_in'])) : '-',
        !empty($row['time_out']) ? date('h:i:s A', strtotime($row['time_out'])) : '-',
        formatDuration($row['time_in'], $row['time_out']),
        $gps,
        $flag,
        $face,
        $status
    ];
}

echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $recordsTotal,
    'recordsFiltered' => $recordsFiltered,
    'data' => $data
]);