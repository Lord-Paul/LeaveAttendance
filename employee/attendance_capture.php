<?php
require_once '../includes/auth.php';
require_login('employee');

date_default_timezone_set('Asia/Manila');

$currentUser = get_current_user_row($conn);

$stmt = $conn->prepare('SELECT id FROM employees WHERE user_id = ? LIMIT 1');
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();

if (!$employee) {
    $_SESSION['employee_error'] = 'Employee profile not found.';
    header('Location: attendance.php');
    exit();
}

$employeeId = (int)$employee['id'];
$dateToday = date('Y-m-d');
$currentTime = date('H:i:s');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: attendance.php');
    exit();
}

if (empty($_POST['face_image'])) {
    $_SESSION['employee_error'] = 'No face capture detected.';
    header('Location: attendance.php');
    exit();
}

$latitude = trim($_POST['latitude'] ?? '');
$longitude = trim($_POST['longitude'] ?? '');
$faceCount = (int)($_POST['face_count'] ?? 0);

$suspicious = 0;
$suspiciousReason = null;

if ($faceCount > 1) {
    $suspicious = 1;
    $suspiciousReason = 'Multiple faces detected during capture.';
}

$base64 = $_POST['face_image'];
$base64 = preg_replace('#^data:image/\w+;base64,#i', '', $base64);
$base64 = str_replace(' ', '+', $base64);
$imageData = base64_decode($base64);

if (!$imageData) {
    $_SESSION['employee_error'] = 'Invalid image data.';
    header('Location: attendance.php');
    exit();
}

$uploadDir = '../uploads/attendance/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$filename = 'face_' . $employeeId . '_' . time() . '.png';
$savePath = $uploadDir . $filename;

if (file_put_contents($savePath, $imageData) === false) {
    $_SESSION['employee_error'] = 'Failed to save face capture.';
    header('Location: attendance.php');
    exit();
}

$relativePath = 'attendance/' . $filename;

$conn->begin_transaction();

try {
    $check = $conn->prepare("
        SELECT id, time_in, time_out
        FROM attendance
        WHERE employee_id = ? AND date = ?
        LIMIT 1
    ");
    $check->bind_param('is', $employeeId, $dateToday);
    $check->execute();
    $existing = $check->get_result()->fetch_assoc();

    if (!$existing) {
        $insert = $conn->prepare("
            INSERT INTO attendance (employee_id, date, time_in, face_image, latitude, longitude, suspicious, suspicious_reason)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insert->bind_param(
            'isssssis',
            $employeeId,
            $dateToday,
            $currentTime,
            $relativePath,
            $latitude,
            $longitude,
            $suspicious,
            $suspiciousReason
        );
        $insert->execute();

        $conn->commit();
        $_SESSION['employee_success'] = '✅ Time In captured at ' . date('h:i:s A');
        header('Location: attendance.php');
        exit();
    }

    if (!empty($existing['time_in']) && empty($existing['time_out'])) {
        $update = $conn->prepare("
            UPDATE attendance
            SET time_out = ?, face_image = ?, latitude = ?, longitude = ?, suspicious = ?, suspicious_reason = ?
            WHERE id = ?
        ");
        $update->bind_param(
            'ssssisi',
            $currentTime,
            $relativePath,
            $latitude,
            $longitude,
            $suspicious,
            $suspiciousReason,
            $existing['id']
        );
        $update->execute();

        $conn->commit();
        $_SESSION['employee_success'] = '✅ Time Out captured at ' . date('h:i:s A');
        header('Location: attendance.php');
        exit();
    }

    $conn->rollback();
    $_SESSION['employee_error'] = '⚠️ Attendance already completed for today.';
    header('Location: attendance.php');
    exit();

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['employee_error'] = 'System error. Please try again.';
    header('Location: attendance.php');
    exit();
}