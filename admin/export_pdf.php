<?php
require_once '../includes/auth.php';
require_login('admin');
require_once '../assets/fpdf/fpdf.php';

$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');

$sql = "SELECT attendance.*, employees.full_name FROM attendance JOIN employees ON employees.id = attendance.employee_id WHERE 1=1";
$params = [];
$types = '';
if ($from !== '' && $to !== '') {
    $sql .= ' AND attendance.date BETWEEN ? AND ?';
    $types .= 'ss';
    $params[] = $from;
    $params[] = $to;
}
$sql .= ' ORDER BY attendance.date DESC, attendance.id DESC';
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, 'Smart Workforce Attendance Report', 0, 1, 'C');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 8, 'Generated: ' . date('F d, Y h:i A'), 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(70, 10, 'Employee', 1);
$pdf->Cell(40, 10, 'Date', 1);
$pdf->Cell(40, 10, 'Time In', 1);
$pdf->Cell(40, 10, 'Time Out', 1);
$pdf->Cell(40, 10, 'Hours Worked', 1);
$pdf->Ln();

$pdf->SetFont('Arial', '', 10);
while ($row = $result->fetch_assoc()) {
    $hours = '-';
    if (!empty($row['time_in']) && !empty($row['time_out'])) {
        $hours = number_format((strtotime($row['time_out']) - strtotime($row['time_in'])) / 3600, 2) . ' hrs';
    }
    $pdf->Cell(70, 10, $row['full_name'], 1);
    $pdf->Cell(40, 10, $row['date'], 1);
    $pdf->Cell(40, 10, $row['time_in'] ?: '-', 1);
    $pdf->Cell(40, 10, $row['time_out'] ?: '-', 1);
    $pdf->Cell(40, 10, $hours, 1);
    $pdf->Ln();
}

$pdf->Output('I', 'attendance_report.pdf');
exit();
