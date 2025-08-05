<?php
session_start();

if (!isset($_SESSION['printing_unit_id'])) {
    header("Location: login.php");
    exit();
}

require_once('../database/db_connect.php');

// Check for approved students not yet printed
$sql = "SELECT id FROM student WHERE hod_approval_status = 'approved' AND is_printed = 0";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Prepare failed: " . $conn->error);
}
$stmt->execute();
$result = $stmt->get_result();
if ($result === false) {
    die("Query failed: " . $conn->error);
}

if ($result->num_rows > 0) {
    // Mark students as printed
    $update_sql = "UPDATE student SET is_printed = 1 WHERE hod_approval_status = 'approved' AND is_printed = 0";
    if ($conn->query($update_sql) === false) {
        die("Update failed: " . $conn->error);
    }
    // Set success message
    $_SESSION['generate_message'] = [
        'type' => 'success',
        'text' => 'All student IDs have been generated successfully.'
    ];
} else {
    // Check if there are approved students
    $check_approved = "SELECT id FROM student WHERE hod_approval_status = 'approved'";
    $approved_result = $conn->query($check_approved);
    if ($approved_result->num_rows > 0) {
        $_SESSION['generate_message'] = [
            'type' => 'warning',
            'text' => 'All approved student IDs have already been generated.'
        ];
    } else {
        $_SESSION['generate_message'] = [
            'type' => 'danger',
            'text' => 'No approved students found to generate IDs.'
        ];
    }
}

$stmt->close();
$conn->close();

// Redirect to dashboard with all_student.php and generated flag
header("Location: dashboard.php?load=all_student.php&generated=1");
exit();
?>