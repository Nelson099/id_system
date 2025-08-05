<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

include('../database/db_connect.php');

$message = "";
$message_type = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_SESSION['student_id'];

    // Check if the student already uploaded a receipt
    $check_sql = "SELECT * FROM payments WHERE student_id = ? ORDER BY uploaded_at DESC LIMIT 1";
    $check_stmt = $conn->prepare($check_sql);
    if (!$check_stmt) {
        $message = "Database error: failed to prepare statement.";
        $message_type = "error";
    } else {
        $check_stmt->bind_param("i", $student_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $existing_payment = $result->fetch_assoc();
    }

    if ($message === "") {
        if ($existing_payment && $existing_payment['verification_status'] === 'pending') {
            $message = "You have already uploaded a receipt. Please wait for bursar verification.";
            $message_type = "error";
        }
    }

    if ($message === "") {
        if (isset($_FILES['lisiti']) && $_FILES['lisiti']['error'] == 0) {
            $file = $_FILES['lisiti'];
            $file_type = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if ($file_type != "pdf") {
                $message = "Only PDF files are allowed.";
                $message_type = "error";
            } else {
                $upload_dir = "../Uploads/receipts/";
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                if (!file_exists($file['tmp_name'])) {
                    $message = "Temporary uploaded file not found. Please try again.";
                    $message_type = "error";
                } else {
                    $new_filename = time() . '_' . $student_id . '.pdf';
                    $upload_path = $upload_dir . $new_filename;

                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        $file_path = 'Uploads/receipts/' . $new_filename;

                        // Clean up old rejected records for this student (except the latest)
                        $cleanup_sql = "DELETE FROM payments WHERE student_id = ? AND verification_status = 'bursar_rejected'";
                        $cleanup_stmt = $conn->prepare($cleanup_sql);
                        if ($cleanup_stmt) {
                            $cleanup_stmt->bind_param("i", $student_id);
                            $cleanup_stmt->execute();
                            $cleanup_stmt->close();
                        }

                        // If there's an existing payment (verified or not), delete its file if it exists
                        if ($existing_payment && file_exists(__DIR__ . '/../' . $existing_payment['file_path'])) {
                            unlink(__DIR__ . '/../' . $existing_payment['file_path']);
                        }

                        // Insert new payment record
                        $insert_sql = "INSERT INTO payments (student_id, file_path, uploaded_at, verification_status) VALUES (?, ?, NOW(), 'pending')";
                        $insert_stmt = $conn->prepare($insert_sql);
                        if ($insert_stmt) {
                            $insert_stmt->bind_param("is", $student_id, $file_path);
                            if ($insert_stmt->execute()) {
                                $message = "Payment receipt uploaded successfully! Waiting for bursar verification.";
                                $message_type = "success";
                            } else {
                                $message = "Error recording payment information.";
                                $message_type = "error";
                                unlink($upload_path);
                            }
                        } else {
                            $message = "Database error: failed to prepare insert.";
                            $message_type = "error";
                            unlink($upload_path);
                        }
                    } else {
                        $php_error_code = $_FILES['lisiti']['error'];
                        $message = "Error uploading file. PHP upload error code: " . $php_error_code;
                        $message_type = "error";
                    }
                }
            }
        } else {
            if (isset($_FILES['lisiti']['error']) && $_FILES['lisiti']['error'] !== 0) {
                $php_error_code = $_FILES['lisiti']['error'];
                $message = "File upload error. PHP error code: " . $php_error_code;
                $message_type = "error";
            } else {
                $message = "Please select a file to upload.";
                $message_type = "error";
            }
        }
    }
}

header('Content-Type: application/json');
echo json_encode([
    'message' => $message,
    'type' => $message_type === 'success' ? 'success' : 'error'
]);
exit();
?>