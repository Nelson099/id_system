<?php
session_start();

// Check if the student is logged in
if (!isset($_SESSION['student_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['type' => 'danger', 'message' => 'Unauthorized access']);
    exit();
}

// Include database connection
require_once '../database/db_connect.php';

$student_id = $_SESSION['student_id'];
$upload_dir = '../Uploads/loss_reports/';
$response = ['type' => 'danger', 'message' => 'Unexpected error occurred'];

// Create upload directory if it doesn't exist
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0775, true)) {
        $response['message'] = 'Failed to create upload directory';
        echo json_encode($response);
        exit();
    }
}

// Check if both files are uploaded
if (!isset($_FILES['gepg_receipt']) || !isset($_FILES['police_file'])) {
    $response['message'] = 'Both GePG receipt and police report are required';
    echo json_encode($response);
    exit();
}

$gepg_file = $_FILES['gepg_receipt'];
$police_file = $_FILES['police_file'];

// Validate file types
if ($gepg_file['type'] !== 'application/pdf' || $police_file['type'] !== 'application/pdf') {
    $response['message'] = 'Both files must be PDF format';
    echo json_encode($response);
    exit();
}

// Validate GePG receipt filename
if (strpos(strtolower($gepg_file['name']), 'gepg') === false) {
    $response['message'] = 'Please upload a valid GePG receipt';
    // Debug: Log the filename for troubleshooting
    error_log("Invalid GePG filename: " . $gepg_file['name']);
    echo json_encode($response);
    exit();
}

// Check for upload errors
if ($gepg_file['error'] !== UPLOAD_ERR_OK || $police_file['error'] !== UPLOAD_ERR_OK) {
    $response['message'] = 'Error uploading files: ' . ($gepg_file['error'] ?: $police_file['error']);
    echo json_encode($response);
    exit();
}

// Generate unique filenames
$gepg_filename = 'gepg_' . $student_id . '_' . time() . '.pdf';
$police_filename = 'police_' . $student_id . '_' . time() . '.pdf';
$gepg_path = $upload_dir . $gepg_filename;
$police_path = $upload_dir . $police_filename;

// Move uploaded files to the upload directory
if (move_uploaded_file($gepg_file['tmp_name'], $gepg_path) && move_uploaded_file($police_file['tmp_name'], $police_path)) {
    // Insert record into loss_reports table
    $sql = "INSERT INTO loss_reports (student_id, gepg_receipt, police_report, status, created_at, updated_at) 
            VALUES (?, ?, ?, 'pending', NOW(), NOW())";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $response['message'] = 'Database error: Failed to prepare statement';
        unlink($gepg_path);
        unlink($police_path);
        echo json_encode($response);
        exit();
    }

    $stmt->bind_param("iss", $student_id, $gepg_filename, $police_filename);

    if ($stmt->execute()) {
        $response = [
            'type' => 'success',
            'message' => 'You have successfully uploaded documents for loss report, wait for response from printing unit'
        ];
    } else {
        $response['message'] = 'Error saving to database';
        unlink($gepg_path);
        unlink($police_path);
    }

    $stmt->close();
} else {
    $response['message'] = 'Failed to upload files';
    // Debug: Log file upload errors
    error_log("File upload failed: GePG path: $gepg_path, Police path: $police_path");
}

// Close database connection
$conn->close();

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>