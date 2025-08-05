<?php
session_start();
include '../database/db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$error_message = "";
$success_message = "";
$student_id = (int)$_SESSION['student_id'];

// Define course durations
$courseDurations = [
    'Bachelor of Architecture' => 5,
    'Bachelor of Science in Interior Design' => 4,
    'Bachelor of Science in Landscape Architecture' => 4,
    'Bachelor of Science in Geomatics' => 4,
    'Bachelor of Science in Environmental Engineering' => 4,
    'Bachelor of Science in Environmental Science and Management' => 4,
    'Bachelor of Science in Housing and Infrastructure Planning' => 4,
    'Bachelor of Science in Land Management and Valuation' => 4,
    'Bachelor of Science in Municipal and Industrial Services Engineering' => 4,
    'Bachelor of Science in Property and Facility Management' => 4,
    'Bachelor of Science in Regional Development Planning' => 4,
    'Bachelor of Science in Real Estate, Finance and Investment' => 4,
    'Bachelor of Science in Urban and Regional Planning' => 4,
    'Bachelor of Arts in Economics' => 3,
    'Bachelor of Science in Information Systems Management' => 3,
    'Bachelor of Science in Civil Engineering' => 4,
    'Bachelor of Science in Accounting and Finance' => 3,
    'Bachelor of Arts in Community Development Studies' => 3,
    'Bachelor of Science in Geographical Information Systems and Remote Sensing' => 3,
    'Bachelor of Science in Quantity Surveying and Construction Economics' => 4,
    'Bachelor of Science in Environmental Laboratory Science and Technology' => 4,
    'Bachelor of Science in Computer Systems and Networks' => 3
];

// Ensure upload directory exists and is writable
$upload_dir = 'uploads/';
if (!file_exists($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        $error_message = 'Failed to create upload directory. Please check server permissions.';
        error_log("Failed to create upload directory: $upload_dir");
    }
}
if (file_exists($upload_dir) && !is_writable($upload_dir)) {
    if (!chmod($upload_dir, 0755)) {
        $error_message = 'Upload directory is not writable, and permission change failed. Please set permissions to 755 for the uploads/ directory.';
        error_log("Upload directory not writable: $upload_dir");
    }
}

// Fetch student details
$stmt = $conn->prepare("SELECT first_name, second_name, last_name, email, phone, reg_no, year, sex, school, department, course, profile_picture, signature, registration_date, updated_at FROM student WHERE id = ?");
if (!$stmt) {
    $error_message = "Database error: Failed to prepare student query.";
    error_log("Prepare failed: " . $conn->error);
} else {
    $stmt->bind_param("i", $student_id);
    if (!$stmt->execute()) {
        $error_message = "Database error: Failed to execute student query.";
        error_log("Execute failed: " . $stmt->error);
    } else {
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $error_message = "No student found with ID $student_id.";
            error_log("No student found for ID: $student_id");
        } else {
            $student = $result->fetch_assoc();
        }
    }
    $stmt->close();
}

if (empty($error_message)) {
    $first_name = $student['first_name'] ?? '';
    $second_name = $student['second_name'] ?? '';
    $last_name = $student['last_name'] ?? '';
    $email = $student['email'] ?? '';
    $phone = $student['phone'] ?? '';
    $current_year = (int)($student['year'] ?? 0);
    $sex = $student['sex'] ?? '';
    $school = $student['school'] ?? '';
    $department = $student['department'] ?? '';
    $course = $student['course'] ?? '';
    $reg_no = $student['reg_no'] ?? '';
    $profile_picture = $student['profile_picture'] ?? '';
    $signature = $student['signature'] ?? '';

    // Handle profile picture path
    $image_path = !empty($profile_picture) && preg_match('/\.(png|jpg|jpeg)$/i', $profile_picture) ? $profile_picture : '';
    if ($image_path && !preg_match('#^uploads/#', $image_path)) {
        $image_path = 'uploads/' . basename($image_path);
    }
    $full_server_path = $_SERVER['DOCUMENT_ROOT'] . '/id_system/Student/' . $image_path;
    $image_exists = !empty($image_path) && file_exists($full_server_path) && is_readable($full_server_path);
    $is_image = !empty($image_path) && preg_match('/\.(png|jpg|jpeg)$/i', $image_path);

    // Validate profile picture dimensions
    $is_likely_signature = false;
    if ($image_exists && $is_image) {
        $image_info = @getimagesize($full_server_path);
        if ($image_info) {
            $width = $image_info[0];
            $height = $image_info[1];
            if ($height <= 100 || ($width / $height > 5 && $height <= 120)) {
                $is_likely_signature = true;
                error_log("Profile picture rejected due to signature-like dimensions for student ID $student_id: $image_path (width: $width, height: $height)");
                $image_exists = false;
                $is_image = false;
            } elseif (!preg_match('/profile_/', $image_path)) {
                $is_likely_signature = true;
                error_log("Profile picture rejected due to non-profile filename for student ID $student_id: $image_path");
                $image_exists = false;
                $is_image = false;
            }
        } else {
            $image_exists = false;
            $is_image = false;
            error_log("Invalid or corrupted image file for profile picture for student ID $student_id: $image_path");
        }
    }

    $web_image_path = $image_exists && $is_image ? '/id_system/Student/' . $image_path : '';
    if (!$image_exists && !empty($image_path)) {
        error_log("Profile picture not found or inaccessible for student ID $student_id: $full_server_path");
    }

    // Handle signature path
    $is_signature_image = !empty($signature) && preg_match('/\.(png|jpg|jpeg)$/i', $signature);
    $signature_path = $is_signature_image ? $signature : '';
    if ($signature_path && !preg_match('#^uploads/#', $signature_path)) {
        $signature_path = 'Uploads/' . basename($signature_path);
    }
    $full_signature_server_path = $is_signature_image ? $_SERVER['DOCUMENT_ROOT'] . '/id_system/Student/' . $signature_path : '';
    $signature_exists = $is_signature_image && file_exists($full_signature_server_path) && is_readable($full_signature_server_path) && @getimagesize($full_signature_server_path);
    $web_signature_path = $signature_exists ? '/id_system/Student/' . $signature_path : '';
    $is_signature_text = !$is_signature_image && !empty($signature);

    // Prevent profile picture from using signature path
    if ($image_exists && $is_image && $is_signature_image && $image_path === $signature_path) {
        $image_exists = false;
        $is_image = false;
        error_log("Profile picture path matches signature path for student ID $student_id: $image_path");
    }

    // Log database issues
    if ($image_path && $signature_path && $image_path === $signature_path) {
        error_log("Database issue detected: profile_picture and signature are identical for student ID $student_id: $image_path");
        if (preg_match('/profile_/', $signature_path)) {
            $image_path = $signature_path;
            $full_server_path = $_SERVER['DOCUMENT_ROOT'] . '/id_system/Student/' . $image_path;
            $image_exists = file_exists($full_server_path) && is_readable($full_server_path);
            $is_image = preg_match('/\.(png|jpg|jpeg)$/i', $image_path);
            $web_image_path = $image_exists && $is_image ? '/id_system/Student/' . $image_path : '';
            error_log("Corrected profile picture to use $image_path for student ID $student_id");
        }
    }

    // Check if student has completed their course
    $is_completed = isset($courseDurations[$course]) && $current_year >= $courseDurations[$course];

    // Determine academic year (for display purposes only)
    $registration_date = strtotime($student['registration_date'] ?? date('Y-m-d'));
    $current_date = time();
    $current_month = date('m', $current_date);
    $current_academic_year_start = ($current_month >= 11) ? date('Y', $current_date) : date('Y', $current_date) - 1;
    $current_academic_year = "$current_academic_year_start/" . ($current_academic_year_start + 1);
    $next_academic_year_start = $current_academic_year_start + 1;
    $next_academic_year = "$next_academic_year_start/" . ($next_academic_year_start + 1);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && !$is_completed && empty($error_message)) {
    $email = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
    $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? '');
    $year = (int)($_POST['year'] ?? 0);

    // Validate inputs
    if (empty($year)) {
        $error_message = "Year is required.";
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif (!empty($phone) && !preg_match('/^[0-9]{10,12}$/', $phone)) {
        $error_message = "Invalid phone number format (10-12 digits required).";
    } elseif ($year != $current_year + 1 || $year > 5) {
        $error_message = "You can only update to the next year of study and not exceed 5th year.";
    } elseif ($year > $courseDurations[$course]) {
        $error_message = "Selected year exceeds the duration of your course ($course).";
    }

    if (empty($error_message)) {
        $email = !empty($email) ? $email : null;
        $phone = !empty($phone) ? $phone : null;

        // Start transaction to ensure atomicity
        $conn->begin_transaction();
        try {
            // Update student details
            $stmt = $conn->prepare("UPDATE student SET email = ?, phone = ?, year = ?, updated_at = NOW() WHERE id = ?");
            if (!$stmt) {
                throw new Exception("Database error: Failed to prepare update query. " . $conn->error);
            }
            $stmt->bind_param("ssii", $email, $phone, $year, $student_id);
            if (!$stmt->execute()) {
                throw new Exception("Error updating details: " . $stmt->error);
            }
            $stmt->close();

            // Delete existing payment records to require new payment
            $payment_stmt = $conn->prepare("DELETE FROM payments WHERE student_id = ?");
            if (!$payment_stmt) {
                throw new Exception("Database error: Failed to prepare payment deletion query. " . $conn->error);
            }
            $payment_stmt->bind_param("i", $student_id);
            if (!$payment_stmt->execute()) {
                throw new Exception("Error deleting payment records: " . $payment_stmt->error);
            }
            $payment_stmt->close();

            // Commit transaction
            $conn->commit();
            $success_message = "Registration updated successfully for the $next_academic_year academic year! Please upload a new payment receipt.";
            error_log("Successfully updated details and reset payments for student ID $student_id: email=$email, phone=$phone, year=$year");
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = $e->getMessage();
            error_log("Update failed for student ID $student_id: " . $error_message);
        }
    }

    // AJAX response
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'type' => empty($error_message) ? 'success' : 'danger',
            'message' => !empty($success_message) ? htmlspecialchars($success_message) : htmlspecialchars($error_message)
        ]);
        exit;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Update Registration - Ardhi University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        .card-container {
            max-width: 900px;
            margin: 50px auto;
        }
        .form-label {
            font-weight: bold;
            color: #333;
        }
        .btn-primary {
            background-color: #0066cc;
            border-color: #0066cc;
            transition: all 0.2s ease;
        }
        .btn-primary:hover {
            background-color: #0052a3 !important;
            border-color: #0052a3;
            transform: translateY(-1px);
        }
        .readonly-field {
            background-color: #f8f9fa;
            border: 1px solid #ced4da;
            padding: 0.375rem 0.75rem;
            border-radius: 0.25rem;
            text-align: center;
            color: #333;
        }
        .profile-section {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #dee2e6;
        }
        .profile-img-container {
            position: relative;
            width: 180px;
            height: 180px;
            margin: 0 auto 15px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            border: 3px solid #ffffff;
            border-radius: 10px;
        }
        .profile-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 7px;
        }
        .no-profile-img {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #e9ecef;
            color: #6c757d;
            font-size: 2rem;
            border-radius: 7px;
        }
        .signature-container, .sex-container {
            background-color: #f8f9fa;
            border: 1px solid #ced4da;
            padding: 0.5rem 1rem;
            border-radius: 0.25rem;
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            width: 100%;
        }
        .signature-img {
            max-width: 250px;
            max-height: 50px;
            object-fit: contain;
            display: block;
        }
        .signature-text {
            font-family: 'Brush Script MT', 'Comic Sans MS', cursive;
            font-size: 1.5rem;
            color: #333;
            text-align: center;
            padding: 0 10px;
            word-break: break-all;
        }
        .alert {
            margin-bottom: 20px;
            border-radius: 4px;
        }
        @media (max-width: 768px) {
            .card-container {
                margin: 20px;
            }
            .profile-img-container {
                width: 150px;
                height: 150px;
            }
            .signature-img {
                max-width: 200px;
                max-height: 40px;
            }
        }
    </style>
</head>
<body class="bg-light">
<div class="card-container">
    <div class="card shadow-lg">
        <div class="card-body p-4">
            <!-- Message Container -->
            <div id="update-message-container" class="mb-4">
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($error_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($success_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if ($is_completed): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        You have completed your course (<?= htmlspecialchars($course) ?>) and can no longer update your registration as a student.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Profile Image Section -->
            <div class="profile-section">
                <div class="profile-img-container">
                    <?php if ($image_exists && $is_image): ?>
                        <img src="<?= htmlspecialchars($web_image_path) ?>" alt="Profile Photo" class="profile-img">
                    <?php else: ?>
                        <div class="no-profile-img">
                            <?= strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <form id="updateDetailsForm" method="POST" action="update_details.php" class="needs-validation" novalidate>
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="first_name" class="form-label">First Name</label>
                            <div class="readonly-field"><?= htmlspecialchars($first_name) ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="second_name" class="form-label">Second Name</label>
                            <div class="readonly-field"><?= htmlspecialchars($second_name) ?: 'N/A' ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="last_name" class="form-label">Last Name</label>
                            <div class="readonly-field"><?= htmlspecialchars($last_name) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="school" class="form-label">School</label>
                            <div class="readonly-field"><?= htmlspecialchars($school) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="department" class="form-label">Department</label>
                            <div class="readonly-field"><?= htmlspecialchars($department) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="course" class="form-label">Programme</label>
                            <div class="readonly-field"><?= htmlspecialchars($course) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="sex" class="form-label">Sex</label>
                            <div class="sex-container"><?= htmlspecialchars($sex) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="signature" class="form-label">Signature</label>
                            <div class="signature-container">
                                <?php if ($is_signature_image && $signature_exists): ?>
                                    <img src="<?= htmlspecialchars($web_signature_path) ?>" alt="Signature" class="signature-img">
                                <?php elseif ($is_signature_text): ?>
                                    <span class="signature-text"><?= htmlspecialchars($signature) ?></span>
                                <?php else: ?>
                                    <span class="signature-text">No signature provided</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" <?= $is_completed ? 'disabled' : '' ?>>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($phone) ?>" pattern="[0-9]{10,12}" <?= $is_completed ? 'disabled' : '' ?>>
                            <div class="invalid-feedback">Please enter a valid phone number (10-12 digits).</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="year" class="form-label">Year of Study (<?= htmlspecialchars($next_academic_year) ?>)</label>
                            <select class="form-control" id="year" name="year" required <?= $is_completed ? 'disabled' : '' ?>>
                                <option value="">Select year</option>
                                <?php if (!$is_completed): ?>
                                    <?php $next_year = $current_year + 1; if ($next_year <= 5 && $next_year <= $courseDurations[$course]): ?>
                                        <option value="<?= $next_year ?>">
                                            <?= $next_year . ($next_year == 1 ? "st" : ($next_year == 2 ? "nd" : ($next_year == 3 ? "rd" : "th"))) ?> Year
                                        </option>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </select>
                            <div class="invalid-feedback">Please select a valid year.</div>
                        </div>
                    </div>
                </div>
                <div class="mt-4 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary" <?= $is_completed ? 'disabled' : '' ?>>Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script>
    // Bootstrap validation
    (function() {
        'use strict';
        var forms = document.querySelectorAll('.needs-validation');
        Array.prototype.slice.call(forms).forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    })();
</script>
</body>
</html>