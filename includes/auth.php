<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

function require_login(string $role = ''): void
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../auth/login.php');
        exit();
    }

    if ($role !== '' && (!isset($_SESSION['role']) || $_SESSION['role'] !== $role)) {
        header('Location: ../auth/login.php');
        exit();
    }
}

function get_current_user_row(mysqli $conn): array
{
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $stmt = $conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc() ?: [];
}

function get_employee_by_user_id(mysqli $conn, int $userId): ?array
{
    $stmt = $conn->prepare('SELECT * FROM employees WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    return $row ?: null;
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function table_exists(mysqli $conn, string $tableName): bool
{
    $safe = $conn->real_escape_string($tableName);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}
