<?php
session_start();


if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

include('../database/db_connect.php');


$message = "";
$message_type = "";


$student_id = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = "All fields are required.";
        $message_type = "error";
    } elseif (strlen($new_password) < 4) {
        $message = "Password must have atleast 4 characters";
        $message_type = "error";
    } else {
        
        $sql = "SELECT password FROM student WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $stored_password = $row['password'];
            
            
            if (password_verify($current_password, $stored_password)) {
                
                if ($new_password === $confirm_password) {
                    
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                    
                    $update_sql = "UPDATE student SET password = ? WHERE id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("si", $hashed_password, $student_id);

                    if ($update_stmt->execute()) {
                        $message = "Password updated successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error updating password. Please try again.";
                        $message_type = "error";
                        error_log("Error updating password for student ID: " . $student_id . " - " . $conn->error);
                    }
                    $update_stmt->close();
                } else {
                    $message = "New password and confirmation do not match.";
                    $message_type = "error";
                }
            } else {
                $message = "Current password is incorrect.";
                $message_type = "error";
                error_log("Incorrect password attempt for student ID: " . $student_id);
            }
        } else {
            $message = "User not found.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

$conn->close();


$response = [
    'message' => $message,
    'type' => $message_type === 'success' ? 'success' : 'error'
];

header('Content-Type: application/json');
echo json_encode($response);
exit();
?>