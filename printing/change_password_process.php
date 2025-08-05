<?php
session_start();
require_once('../database/db_connect.php');

header('Content-Type: application/json');

if (!isset($_SESSION['printing_unit_id'])) {
    echo json_encode(['type' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['type' => 'error', 'message' => 'Invalid request method']);
    exit();
}

$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    echo json_encode(['type' => 'error', 'message' => 'All fields are required']);
    exit();
}

if ($new_password !== $confirm_password) {
    echo json_encode(['type' => 'error', 'message' => 'New password and confirmation do not match']);
    exit();
}

// Fetch current password
$printing_unit_id = $_SESSION['printing_unit_id'];
$query = "SELECT password FROM printing_unit WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $printing_unit_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['type' => 'error', 'message' => 'User not found']);
    $stmt->close();
    exit();
}

$user = $result->fetch_assoc();
if (!password_verify($current_password, $user['password'])) {
    echo json_encode(['type' => 'error', 'message' => 'Incorrect current password']);
    $stmt->close();
    exit();
}

// Update password
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
$update_query = "UPDATE printing_unit SET password = ? WHERE id = ?";
$update_stmt = $conn->prepare($update_query);
$update_stmt->bind_param("si", $hashed_password, $printing_unit_id);

if ($update_stmt->execute()) {
    echo json_encode(['type' => 'success', 'message' => 'Password changed successfully']);
} else {
    echo json_encode(['type' => 'error', 'message' => 'Failed to update password']);
}

$stmt->close();
$update_stmt->close();
$conn->close();
?>