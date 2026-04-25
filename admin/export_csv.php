<?php
require_once '../includes/auth.php';
require_login('admin');

$filename = 'smart_workforce_report_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=$filename");

$output = fopen('php://output', 'w');

fputcsv($output, [
    'Employee',
    'Date',
    'Time In',
    'Time Out',
    'Latitude',
    'Longitude',
    'Suspicious',
    'Suspicious Reason'
]);

$result = $conn->query("
    SELECT attendance.*, employees.full_name
    FROM attendance
    JOIN employees ON employees.id = attendance.employee_id
    ORDER BY attendance.date DESC, attendance.id DESC
");

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['full_name'],
        $row['date'],
        $row['time_in'],
        $row['time_out'],
        $row['latitude'] ?? '',
        $row['longitude'] ?? '',
        ((int)($row['suspicious'] ?? 0) === 1) ? 'Yes' : 'No',
        $row['suspicious_reason'] ?? ''
    ]);
}

fclose($output);
exit();