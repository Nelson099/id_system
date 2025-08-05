<?php
session_start();
require_once('../database/db_connect.php');

header('Content-Type: application/json');

// Check for valid session
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['type' => 'error', 'message' => 'Unauthorized access. Please log in.']);
    exit();
}

// Enforce POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['type' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

// Validate CSRF token
$csrf_token = $_POST['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_token']) || $csrf_token !== $_SESSION['csrf_token']) {
    echo json_encode(['type' => 'error', 'message' => 'Invalid CSRF token.']);
    exit();
}

// Get and sanitize input
$current_password = trim($_POST['current_password'] ?? '');
$new_password = trim($_POST['new_password'] ?? '');
$confirm_password = trim($_POST['confirm_password'] ?? '');

// Validate inputs
if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    echo json_encode(['type' => 'error', 'message' => 'All fields are required.']);
    exit();
}

if ($new_password !== $confirm_password) {
    echo json_encode(['type' => 'error', 'message' => 'New password and confirmation do not match.']);
    exit();
}

// Fetch admin's current password
$admin_id = $_SESSION['admin_id'];
$query = "SELECT password FROM admin WHERE id = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    echo json_encode(['type' => 'error', 'message' => 'Database error: Unable to prepare statement.']);
    exit();
}
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['type' => 'error', 'message' => 'User not found.']);
    $stmt->close();
    exit();
}

$admin = $result->fetch_assoc();
if (!password_verify($current_password, $admin['password'])) {
    echo json_encode(['type' => 'error', 'message' => 'Incorrect current password.']);
    $stmt->close();
    exit();
}

// Update password
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
$update_query = "UPDATE admin SET password = ? WHERE id = ?";
$update_stmt = $conn->prepare($update_query);
if (!$update_stmt) {
    echo json_encode(['type' => 'error', 'message' => 'Database error: Unable to prepare update statement.']);
    $stmt->close();
    exit();
}
$update_stmt->bind_param("si", $hashed_password, $admin_id);

if ($update_stmt->execute()) {
    // Regenerate CSRF token after successful update
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    echo json_encode(['type' => 'success', 'message' => 'Password changed successfully.']);
} else {
    echo json_encode(['type' => 'error', 'message' => 'Failed to update password.']);
}

$stmt->close();
$update_stmt->close();
$conn->close();
?>