<?php
session_start();
require_once '../database/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['type' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

if (!isset($_GET['id']) || !isset($_GET['type'])) {
    echo json_encode(['type' => 'error', 'message' => 'Invalid or missing parameters']);
    exit();
}

$id = (int)$_GET['id'];
$type = filter_input(INPUT_GET, 'type', FILTER_SANITIZE_STRING);
$valid_types = ['student', 'bursar', 'hod', 'printing_unit'];

if (!in_array($type, $valid_types)) {
    echo json_encode(['type' => 'error', 'message' => 'Invalid user type']);
    exit();
}

$conn->begin_transaction();

try {
    if ($type === 'student') {
        $sql = "SELECT profile_picture, signature FROM student WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            throw new Exception("Prepare failed for student check: " . $conn->error);
        }
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            throw new Exception("Execute failed for student check: " . $stmt->error);
        }
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
        $stmt->close();

        if (!$student) {
            throw new Exception("No student found with ID: " . $id);
        }

        $sql = "DELETE FROM loss_reports WHERE student_id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            throw new Exception("Prepare failed for loss_reports: " . $conn->error);
        }
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            throw new Exception("Execute failed for loss_reports: " . $stmt->error);
        }
        $stmt->close();

        if ($student['profile_picture'] && file_exists($student['profile_picture'])) {
            unlink($student['profile_picture']);
        }
        if ($student['signature'] && file_exists($student['signature']) && strpos($student['signature'], 'signature_') !== false) {
            unlink($student['signature']);
        }
    }

    $sql = "DELETE FROM $type WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        throw new Exception("Prepare failed for $type: " . $conn->error);
    }
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        throw new Exception("Execute failed for $type: " . $stmt->error);
    }
    $affected_rows = $stmt->affected_rows;
    $stmt->close();

    if ($affected_rows === 0) {
        throw new Exception("No " . str_replace('_', ' ', $type) . " found with ID: " . $id);
    }

    $conn->commit();
    $_SESSION['message'] = ucfirst(str_replace('_', ' ', $type)) . " successfully deleted";
    $_SESSION['type'] = "success";
    echo json_encode(['type' => 'success', 'message' => ucfirst(str_replace('_', ' ', $type)) . ' successfully deleted', 'redirect' => "manage_{$type}s.php"]);
} catch (Exception $e) {
    $conn->rollback();
    error_log("Delete error: " . $e->getMessage());
    $_SESSION['message'] = "Error deleting " . str_replace('_', ' ', $type) . ": " . $e->getMessage();
    $_SESSION['type'] = "danger";
    echo json_encode(['type' => 'error', 'message' => 'Error deleting ' . str_replace('_', ' ', $type) . ': ' . $e->getMessage()]);
}

$conn->close();
exit();
?>