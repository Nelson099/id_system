<?php
session_start();
require_once '../database/db_connect.php';

// Initialize variables
$success_message = '';
$error_message = '';
$upload_dir = 'uploads/';
$allowed_types = ['image/jpeg', 'image/png'];
$max_file_size = 5 * 1024 * 1024; // 5MB

// Remove.bg API key (store securely, e.g., in environment variable or config file)
$remove_bg_api_key = 'T67xE5utsHZmbzoGtQetb5xn'; // 

// Ensure upload directory exists and is writable
if (!file_exists($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        $error_message = 'Failed to create upload directory. Please check server permissions.';
    }
}

// Check if directory is writable
if (file_exists($upload_dir) && !is_writable($upload_dir)) {
    // Attempt to set permissions
    if (!chmod($upload_dir, 0755)) {
        $error_message = 'Upload directory is not writable, and permission change failed. Please set permissions to 755 for the uploads/ directory.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $first_name = trim($_POST['first_name'] ?? '');
    $second_name = trim($_POST['second_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $reg_no = trim($_POST['reg_no'] ?? '');
    $confirm_reg_no = trim($_POST['confirm_reg_no'] ?? '');
    $sex = trim($_POST['sex'] ?? '');
    $school = trim($_POST['school'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $course = trim($_POST['course'] ?? '');
    $year = (int)($_POST['year'] ?? 0);
    $signature_type = trim($_POST['signature_type'] ?? '');
    $signature_text = trim($_POST['signature_text'] ?? '');
    $registration_date = trim($_POST['registration_date'] ?? date('Y-m-d'));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $photo_data = $_POST['photo_data'] ?? '';
    $signature_data = $_POST['signature_data'] ?? '';
    $photo_type = trim($_POST['photo_type'] ?? '');

    $errors = [];

    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($reg_no) || empty($sex) || empty($school) || empty($department) || empty($course) || empty($year) || empty($signature_type) || empty($registration_date) || empty($password)) {
        $errors[] = 'All required fields must be filled.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    }

    if ($reg_no !== $confirm_reg_no) {
        $errors[] = 'Registration numbers do not match.';
    }

    if (!preg_match('/^\d+\/[A-Z]\.\d{4}$/', $reg_no)) {
        $errors[] = 'Invalid registration number format. Use e.g., 29974/T.2022';
    }

    if (!preg_match('/^[0-9]{10,12}$/', $phone)) {
        $errors[] = 'Invalid phone number format (10-12 digits required).';
    }

    if (strlen($password) < 4) {
        $errors[] = 'Password must be at least 4 characters long.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    if (!empty($second_name) && !preg_match('/^[a-zA-Z\s]+$/', $second_name)) {
        $errors[] = 'Second name must contain only letters and spaces if provided.';
    }

    if ($year < 1 || $year > 5) {
        $errors[] = 'Invalid year of study. Choose a valid year.';
    }

    // Signature validation
    $signature = '';
    if ($signature_type === 'text') {
        if (empty($signature_text)) {
            $errors[] = 'Please provide a signature text.';
        } else {
            $signature = $signature_text;
        }
    } elseif ($signature_type === 'image') {
        if (empty($_FILES['signature_image']['name'])) {
            $errors[] = 'Please upload a signature image.';
        } else {
            $signature_file = $_FILES['signature_image'];
            $signature_file_type = $signature_file['type'];
            $signature_file_size = $signature_file['size'];
            $signature_tmp_name = $signature_file['tmp_name'];
            $signature_error = $signature_file['error'];

            if ($signature_error === UPLOAD_ERR_OK) {
                if (!in_array($signature_file_type, $allowed_types)) {
                    $errors[] = 'Signature image must be JPEG or PNG.';
                }
                if ($signature_file_size > $max_file_size) {
                    $errors[] = 'Signature image size exceeds 5MB.';
                }
                if (empty($errors)) {
                    $signature_filename = uniqid('signature_') . '.' . ($signature_file_type === 'image/jpeg' ? 'jpg' : 'png');
                    $signature_path = $upload_dir . $signature_filename;
                    if (!move_uploaded_file($signature_tmp_name, $signature_path)) {
                        $errors[] = 'Failed to upload signature image.';
                    } else {
                        $signature = $signature_path;
                    }
                }
            } else {
                $errors[] = 'Error uploading signature image.';
            }
        }
    } elseif ($signature_type === 'drawn') {
        if (empty($signature_data)) {
            $errors[] = 'Please draw your signature.';
        } else {
            if (preg_match('/^data:image\/(png);base64,/', $signature_data, $matches)) {
                $image_data = str_replace('data:image/png;base64,', '', $signature_data);
                $image_data = base64_decode($image_data);

                if ($image_data === false) {
                    $errors[] = 'Invalid drawn signature data.';
                } else {
                    $file_size = strlen($image_data);
                    if ($file_size > $max_file_size) {
                        $errors[] = 'Drawn signature size exceeds 5MB.';
                    } else {
                        $signature_filename = uniqid('signature_') . '.png';
                        $signature_path = $upload_dir . $signature_filename;
                        if (!file_put_contents($signature_path, $image_data)) {
                            $errors[] = 'Failed to save drawn signature.';
                        } else {
                            $signature = $signature_path;
                        }
                    }
                }
            } else {
                $errors[] = 'Invalid drawn signature format. Only PNG allowed.';
            }
        }
    } else {
        $errors[] = 'Please select a signature type (text, image, or drawn).';
    }

    // Check for existing registration number
    $stmt = $conn->prepare("SELECT id FROM student WHERE reg_no = ?");
    $stmt->bind_param("s", $reg_no);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors[] = 'Registration number already exists.';
    }
    $stmt->close();

    // Handle photo
    $photo_path = '';
    $image_data = null;

    if ($photo_type === 'webcam') {
        if (!empty($photo_data)) {
            if (preg_match('/^data:image\/(jpeg|png);base64,/', $photo_data, $matches)) {
                $image_type = $matches[1];
                $image_data = str_replace('data:image/' . $image_type . ';base64,', '', $photo_data);
                $image_data = base64_decode($image_data);

                if ($image_data === false) {
                    $errors[] = 'Invalid photo data from webcam.';
                } else {
                    $file_size = strlen($image_data);
                    if ($file_size > $max_file_size) {
                        $errors[] = 'Webcam photo size exceeds 5MB.';
                    }
                }
            } else {
                $errors[] = 'Invalid webcam photo format. Only JPEG or PNG allowed.';
            }
        } else {
            $errors[] = 'Profile picture is required (capture using webcam).';
        }
    } elseif ($photo_type === 'upload') {
        if (empty($_FILES['profile_image']['name'])) {
            $errors[] = 'Please upload a profile picture.';
        } else {
            $profile_file = $_FILES['profile_image'];
            $profile_file_type = $profile_file['type'];
            $profile_file_size = $profile_file['size'];
            $profile_tmp_name = $profile_file['tmp_name'];
            $profile_error = $profile_file['error'];

            if ($profile_error === UPLOAD_ERR_OK) {
                if (!in_array($profile_file_type, $allowed_types)) {
                    $errors[] = 'Profile picture must be JPEG or PNG.';
                }
                if ($profile_file_size > $max_file_size) {
                    $errors[] = 'Profile picture size exceeds 5MB.';
                }
                if (empty($errors)) {
                    $image_data = file_get_contents($profile_tmp_name);
                    if ($image_data === false) {
                        $errors[] = 'Failed to read uploaded profile picture.';
                    } else {
                        // Save uploaded image directly without Remove.bg processing
                        $photo_filename = uniqid('profile_') . '.' . ($profile_file_type === 'image/jpeg' ? 'jpg' : 'png');
                        $photo_path = $upload_dir . $photo_filename;
                        if (!file_put_contents($photo_path, $image_data)) {
                            $errors[] = 'Failed to save uploaded profile picture.';
                        } elseif (!@getimagesize($photo_path)) {
                            $errors[] = 'Saved uploaded photo is corrupted or invalid.';
                            unlink($photo_path);
                            $photo_path = '';
                        }
                    }
                }
            } else {
                $errors[] = 'Error uploading profile picture: ' . ($profile_error === UPLOAD_ERR_INI_SIZE ? 'File size exceeds server limit.' : 'Unknown error.');
            }
        }
    } else {
        $errors[] = 'Please select a photo type (webcam or upload).';
    }

    // Process webcam image with Remove.bg if no errors
    if ($photo_type === 'webcam' && empty($errors) && $image_data) {
        $ch = curl_init('https://api.remove.bg/v1.0/removebg');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'X-Api-Key: ' . $remove_bg_api_key,
            'Accept: image/png'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            'image_file_b64' => base64_encode($image_data),
            'bg_color' => 'ffffff',
            'size' => 'regular',
            'format' => 'png'
        ]);
        curl_setopt($ch, CURLOPT_FAILONERROR, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($http_code === 200 && $response) {
            // Verify the response is a valid PNG image
            $image_info = @getimagesizefromstring($response);
            if ($image_info === false || $image_info['mime'] !== 'image/png') {
                $errors[] = 'Remove.bg API returned invalid or non-PNG image data.';
            } else {
                $photo_filename = uniqid('profile_') . '.png';
                $photo_path = $upload_dir . $photo_filename;

                if (!is_writable($upload_dir)) {
                    $errors[] = 'Upload directory is not writable. Please set permissions to 755 for the uploads/ directory.';
                } elseif (!file_put_contents($photo_path, $response)) {
                    $errors[] = 'Failed to save processed photo.';
                } else {
                    // Verify the saved file is a valid image
                    if (!@getimagesize($photo_path)) {
                        $errors[] = 'Saved processed photo is corrupted or invalid.';
                        unlink($photo_path);
                        $photo_path = '';
                    }
                }
            }
        }

        // Fallback for webcam if Remove.bg fails
        if (empty($photo_path) && $image_data) {
            $error_message = 'Failed to process photo background: ';
            if ($curl_error) {
                $error_message .= 'cURL error - ' . $curl_error;
            } elseif ($http_code !== 200) {
                $error_data = json_decode($response, true);
                $error_message .= ($error_data && isset($error_data['errors'][0]['title']))
                    ? $error_data['errors'][0]['title']
                    : "HTTP $http_code - Unable to process photo with Remove.bg.";
            } else {
                $error_message .= 'Empty response from Remove.bg API.';
            }

            // Save original webcam image as fallback
            $photo_filename = uniqid('profile_') . '.jpg';
            $photo_path = $upload_dir . $photo_filename;
            if (!file_put_contents($photo_path, $image_data)) {
                $errors[] = $error_message . ' Failed to save fallback photo.';
                $photo_path = '';
            } elseif (!@getimagesize($photo_path)) {
                $errors[] = $error_message . ' Saved fallback photo is corrupted or invalid.';
                unlink($photo_path);
                $photo_path = '';
            } else {
                $errors[] = $error_message . ' Using original photo as fallback.';
            }
        }
    }

    if (empty($errors) && empty($photo_path)) {
        $errors[] = 'No valid photo available for registration.';
    }

    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO student (first_name, second_name, last_name, email, phone, reg_no, sex, school, department, course, year, signature, registration_date, password, profile_picture) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssssissss", $first_name, $second_name, $last_name, $email, $phone, $reg_no, $sex, $school, $department, $course, $year, $signature, $registration_date, $password_hash, $photo_path);

        if ($stmt->execute()) {
            $success_message = 'Registration successful! You can now <a href="login.php" class="alert-link">log in</a>.';
            $_POST = [];
        } else {
            $errors[] = 'Failed to register. Please try again later.';
        }
        $stmt->close();
    }

    if (!empty($errors)) {
        $error_message = implode('<br>', $errors);
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Registration - Ardhi University</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #e0f2fe, #f8fafc);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .container {
            max-width: 900px;
            padding: 20px;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            background: #ffffff;
            overflow: hidden;
        }
        .card-header {
            background: transparent;
            text-align: center;
            padding: 2rem;
            border-bottom: none;
            position: relative;
        }
        .card-header h2 {
            color:rgb(30, 127, 138);
            font-weight: 700;
            font-size: 2.5rem;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .card-body {
            padding: 2rem;
        }
        .form-label {
            font-weight: 500;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #d1d5db;
            padding: 10px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 6px rgba(37, 99, 235, 0.2);
            outline: none;
        }
        .btn-primary {
            background: linear-gradient(45deg, #007bff, #00aaff);
            border: none;
            border-radius: 8px;
            padding: 12px 30px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: linear-gradient(45deg, #0056b3, #007bff);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.4);
        }
        .btn-primary:disabled {
            background: #b0bec5;
            cursor: not-allowed;
        }
        .btn-secondary {
            background: linear-gradient(45deg, #6b7280, #9ca3af);
            border: none;
            border-radius: 6px;
            padding: 10px 25px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .btn-secondary:hover {
            background: linear-gradient(45deg, #4b5563, #6b7280);
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(107, 114, 128, 0.3);
        }
        .alert {
            border-radius: 6px;
            padding: 1rem;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }
        .webcam-container {
            background: linear-gradient(135deg, #3b82f6, #1e40af);
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 15px;
        }
        .webcam-preview {
            border-radius: 10px;
            overflow: hidden;
            background: #000;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }
        #webcam-video {
            width: 100%;
            max-width: 450px;
            height: 300px;
            object-fit: cover;
            border-radius: 10px;
            transform: scaleX(-1);
        }
        #photo-preview {
            width: 100%;
            max-width: 450px;
            height: 300px;
            object-fit: cover;
            border-radius: 10px;
            display: none;
        }
        .webcam-overlay {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 10px;
        }
        .face-guide {
            width: 160px;
            height: 220px;
            border: 2px dashed rgba(255, 255, 255, 0.8);
            border-radius: 50%;
        }
        .webcam-instructions {
            background: rgba(0, 0, 0, 0.5);
            color: #fff;
            padding: 10px;
            border-radius: 6px;
            font-size: 0.85rem;
            margin-bottom: 12px;
        }
        .webcam-controls {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-capture {
            background: linear-gradient(45deg, #ef4444, #f97316);
            border: none;
            color: white;
            padding: 10px 25px;
            border-radius: 20px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .btn-capture:hover:not(:disabled) {
            background: linear-gradient(45deg, #dc2626, #ea580c);
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(239, 68, 68, 0.3);
        }
        .btn-capture:disabled {
            background: #d1d5db;
            cursor: not-allowed;
        }
        .btn-retake {
            background: linear-gradient(45deg, #06b6d4, #22d3ee);
            border: none;
            color: white;
            padding: 10px 25px;
            border-radius: 20px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .btn-retake:hover {
            background: linear-gradient(45deg, #0891b2, #06b6d4);
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(6, 182, 212, 0.3);
        }
        .camera-status {
            background: rgba(0, 0, 0, 0.5);
            color: white;
            padding: 8px 16px;
            border-radius: 15px;
            font-size: 0.85rem;
        }
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #ef4444;
            animation: pulse 2s infinite;
        }
        .status-indicator.active {
            background: #22c55e;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        #webcam-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            padding: 12px;
            border-radius: 6px;
            color: #b91c1c;
            font-size: 0.85rem;
            margin-top: 12px;
            display: none;
        }
        .photo-quality-info {
            background: rgba(255, 255, 255, 0.9);
            color: #374151;
            padding: 10px;
            border-radius: 6px;
            font-size: 0.8rem;
        }
        .signature-container {
            margin-bottom: 15px;
        }
        .signature-preview img {
            max-width: 200px;
            max-height: 100px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            margin-top: 8px;
        }
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 10000;
            justify-content: center;
            align-items: center;
        }
        .spinner {
            border: 8px solid #e5e7eb;
            border-top: 8px solid #2563eb;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .canvas-container {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            background: #fff;
            margin-top: 8px;
        }
        #signature-canvas {
            width: 100%;
            height: 150px;
            cursor: crosshair;
        }
        .canvas-controls {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-top: 12px;
        }
        .btn-clear {
            background: linear-gradient(45deg, #ef4444, #f87171);
            border: none;
            color: white;
            padding: 8px 20px;
            border-radius: 15px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .btn-clear:hover {
            background: linear-gradient(45deg, #dc2626, #ef4444);
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(239, 68, 68, 0.3);
        }
        .btn-save {
            background: linear-gradient(45deg, #22c55e, #4ade80);
            border: none;
            color: white;
            padding: 8px 20px;
            border-radius: 15px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .btn-save:hover {
            background: linear-gradient(45deg, #16a34a, #22c55e);
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(34, 197, 94, 0.3);
        }
        .navbar {
            background: #1e3a8a;
            padding: 0.8rem;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .navbar-brand, .nav-link {
            color: white !important;
            font-weight: 500;
        }
        .nav-link:hover {
            color: #93c5fd !important;
        }
        .link-primary {
            color: #2563eb !important;
            transition: color 0.2s ease;
        }
        .link-primary:hover {
            color: #1e40af !important;
        }
        .link-secondary {
            color: #6b7280 !important;
            transition: color 0.2s ease;
        }
        .link-secondary:hover {
            color: #4b5563 !important;
        }
        @media (max-width: 768px) {
            .card-body {
                padding: 1.5rem;
            }
            #webcam-video, #photo-preview {
                max-width: 350px;
                height: 250px;
            }
            .face-guide {
                width: 140px;
                height: 190px;
            }
            .webcam-controls, .canvas-controls {
                flex-direction: column;
                align-items: center;
            }
        }
        @media (max-width: 576px) {
            #webcam-video, #photo-preview {
                max-width: 280px;
                height: 200px;
            }
            .row > div {
                margin-bottom: 1rem;
            }
            #signature-canvas {
                height: 120px;
            }
        }
    </style>
</head>
<body>

    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>
    <div class="container my-5">
        <div class="card">
            <div class="card-header">
                <h2>Student Registration</h2>
            </div>
            <div class="card-body">
                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <p class="text-center text-warning fw-semibold mb-4 fs-5">Fill your informations to create an account for your identity card</p>

                <form id="registrationForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="register">
                    <div class="row g-4">
                        <div class="col-md-4">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="second_name" class="form-label">Second Name</label>
                            <input type="text" id="second_name" class="form-control" name="second_name" value="<?php echo htmlspecialchars($_POST['second_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" id="last_name" class="form-control" name="last_name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" class="form-control" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" id="phone" class="form-control" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="reg_no" class="form-label">Reg No#</label>
                            <input type="text" id="reg_no" class="form-control" name="reg_no" value="<?php echo htmlspecialchars($_POST['reg_no'] ?? ''); ?>" required placeholder="e.g., 29974/T.2022">
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_reg_no" class="form-label">Confirm Reg No#</label>
                            <input type="text" id="confirm_reg_no" class="form-control" name="confirm_reg_no" value="<?php echo htmlspecialchars($_POST['confirm_reg_no'] ?? ''); ?>" required placeholder="e.g., 29974/T.2022">
                        </div>
                        <div class="col-md-6">
                            <label for="sex" class="form-label">Sex</label>
                            <select id="sex" class="form-select" name="sex" required>
                                <option value="">Select sex</option>
                                <option value="Male" <?php echo ($_POST['sex'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo ($_POST['sex'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="school" class="form-label">School</label>
                            <select id="school" class="form-select" name="school" onchange="updateDepartments()" required>
                                <option value="">Select school</option>
                                <option value="SACEM" <?php echo ($_POST['school'] ?? '') === 'SACEM' ? 'selected' : ''; ?>>SACEM</option>
                                <option value="SERBI" <?php echo ($_POST['school'] ?? '') === 'SERBI' ? 'selected' : ''; ?>>SERBI</option>
                                <option value="SEES" <?php echo ($_POST['school'] ?? '') === 'SEES' ? 'selected' : ''; ?>>SEES</option>
                                <option value="SSPSS" <?php echo ($_POST['school'] ?? '') === 'SSPSS' ? 'selected' : ''; ?>>SSPSS</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="department" class="form-label">Department</label>
                            <select id="department" class="form-select" name="department" onchange="updateCourses()" required>
                                <option value="">Select department</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="course" class="form-label">Programme</label>
                            <select id="course" class="form-select" name="course" onchange="updateYears()" required>
                                <option value="">Select programme</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="year" class="form-label">Year of Study</label>
                            <select id="year" class="form-select" name="year" required>
                                <option value="">Select year</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label for="registration_date" class="form-label">Registration Date</label>
                            <input type="text" class="form-control" id="registration_date" name="registration_date" value="<?php echo date('Y-m-d'); ?>" readonly>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Profile Picture</label>
                            <div class="mb-3">
                                <label for="photo_type" class="form-label">Photo Type</label>
                                <select id="photo_type" class="form-select" name="photo_type" onchange="togglePhotoInput()" required>
                                    <option value="">Select photo type</option>
                                    <option value="webcam" <?php echo ($_POST['photo_type'] ?? '') === 'webcam' ? 'selected' : ''; ?>>Webcam Capture</option>
                                    <option value="upload" <?php echo ($_POST['photo_type'] ?? '') === 'upload' ? 'selected' : ''; ?>>Upload Image</option>
                                </select>
                            </div>
                            <div id="webcam_container" style="display: none;">
                                <div class="webcam-container">
                                    <div class="camera-status">
                                        <div class="status-indicator" id="camera-indicator"></div>
                                        <span id="camera-status-text">Initializing camera...</span>
                                    </div>
                                    <div class="webcam-instructions">
                                        <strong>Camera Instructions:</strong><br>
                                        • Ensure good lighting on your face<br>
                                        • Remove sunglasses and hat<br>
                                        • Look straight into the camera<br>
                                        • Background will be automatically removed
                                    </div>
                                    <div class="webcam-preview">
                                        <video id="webcam-video" autoplay playsinline muted></video>
                                        <img id="photo-preview" alt="Captured Photo">
                                        <div class="webcam-overlay" id="webcam-overlay">
                                            <div class="face-guide"></div>
                                        </div>
                                    </div>
                                    <div class="webcam-controls">
                                        <button type="button" id="capture-btn" class="btn btn-capture" disabled>📸 Capture Photo</button>
                                        <button type="button" id="retake-btn" class="btn btn-retake" style="display:none;">🔄 Retake Photo</button>
                                    </div>
                                    <div id="webcam-error"></div>
                                    <div class="photo-quality-info">
                                        <small><strong>Photo Requirements:</strong> Clear, well-lit face photo for student ID card. Background will be removed and replaced with a plain white background if possible.</small>
                                    </div>
                                </div>
                            </div>
                            <div id="photo_upload_container" style="display: none;">
                                <label for="profile_image" class="form-label">Upload Profile Picture</label>
                                <input type="file" id="profile_image" class="form-control" name="profile_image" accept="image/jpeg,image/png">
                                <div id="photo-upload-preview" class="signature-preview"></div>
                            </div>
                            <input type="hidden" id="photo-data" name="photo_data">
                        </div>
                        <div class="col-md-12 signature-container">
                            <label class="form-label">Signature (for ID)</label>
                            <div class="mb-3">
                                <label for="signature_type" class="form-label">Signature Type</label>
                                <select id="signature_type" class="form-select" name="signature_type" onchange="toggleSignatureInput()" required>
                                    <option value="">Select signature type</option>
                                    <option value="text" <?php echo ($_POST['signature_type'] ?? '') === 'text' ? 'selected' : ''; ?>>Text Signature</option>
                                    <option value="image" <?php echo ($_POST['signature_type'] ?? '') === 'image' ? 'selected' : ''; ?>>Image Signature</option>
                                    <option value="drawn" <?php echo ($_POST['signature_type'] ?? '') === 'drawn' ? 'selected' : ''; ?>>Drawn Signature</option>
                                </select>
                            </div>
                            <div id="signature_text_container" style="display: none;">
                                <label for="signature_text" class="form-label">Enter Signature</label>
                                <input type="text" id="signature_text" class="form-control" name="signature_text" value="<?php echo htmlspecialchars($_POST['signature_text'] ?? ''); ?>" placeholder="e.g., N.gadson">
                            </div>
                            <div id="signature_image_container" style="display: none;">
                                <label for="signature_image" class="form-label">Upload Signature Image</label>
                                <input type="file" id="signature_image" class="form-control" name="signature_image" accept="image/jpeg,image/png">
                                <div id="signature-preview" class="signature-preview"></div>
                            </div>
                            <div id="signature_draw_container" style="display: none;">
                                <label class="form-label">Draw Your Signature</label>
                                <div class="canvas-container">
                                    <canvas id="signature-canvas"></canvas>
                                </div>
                                <div class="canvas-controls">
                                    <button type="button" id="clear-canvas-btn" class="btn btn-clear">Clear</button>
                                    <button type="button" id="save-canvas-btn" class="btn btn-save">Save Signature</button>
                                </div>
                            </div>
                            <input type="hidden" id="signature-data" name="signature_data">
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" class="form-control" name="password" required>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input type="password" id="confirm_password" class="form-control" name="confirm_password" required>
                        </div>
                    </div>
                    <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                         <button type="submit" class="btn btn-success" id="submit-btn" style="height: 50px; width: 200px;">Register</button>



                    <div class="d-flex justify-content-center gap-3 mt-4">
    <a href="login.php" class="btn btn-outline-info">Already have an account? Login</a>
    <a href="../index.php" class="btn btn-outline-warning">Back to Home</a>
</div>

                    </div>
                </form>
                 
            </div>
             
        </div>
         <?php include('../includes/footer.php'); ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const departmentsBySchool = {
            'SACEM': ['Building Economics', 'Architecture', 'Interior Design'],
            'SERBI': ['Geospatial Sciences and Technology', 'Computer Systems and Mathematics', 'Business Studies', 'Land Management and Valuation'],
            'SEES': ['Civil and Environmental Engineering', 'Environmental Science and Management'],
            'SSPSS': ['Urban and Regional Planning', 'Economics and Social Studies']
        };

        const coursesByDepartment = {
            'Building Economics': ['Bachelor of Science in Quantity Surveying and Construction Economics'],
            'Architecture': ['Bachelor of Architecture'],
            'Interior Design': ['Bachelor of Science in Interior Design', 'Bachelor of Science in Landscape Architecture'],
            'Geospatial Sciences and Technology': ['Bachelor of Science in Geomatics', 'Bachelor of Science in Geographical Information Systems and Remote Sensing'],
            'Computer Systems and Mathematics': ['Bachelor of Science in Information Systems Management', 'Bachelor of Science in Computer Systems and Networks'],
            'Business Studies': ['Bachelor of Science in Accounting and Finance', 'Bachelor of Science in Real Estate, Finance and Investment'],
            'Land Management and Valuation': ['Bachelor of Science in Land Management and Valuation', 'Bachelor of Science in Property and Facility Management'],
            'Civil and Environmental Engineering': ['Bachelor of Science in Civil Engineering', 'Bachelor of Science in Environmental Engineering', 'Bachelor of Science in Municipal and Industrial Services Engineering'],
            'Environmental Science and Management': ['Bachelor of Science in Environmental Science and Management', 'Bachelor of Science in Environmental Laboratory Science and Technology'],
            'Urban and Regional Planning': ['Bachelor of Science in Urban and Regional Planning', 'Bachelor of Science in Regional Development Planning', 'Bachelor of Science in Housing and Infrastructure Planning'],
            'Economics and Social Studies': ['Bachelor of Arts in Economics', 'Bachelor of Arts in Community Development Studies']
        };

        const courseDurations = {
            'Bachelor of Architecture': 5,
            'Bachelor of Science in Interior Design': 4,
            'Bachelor of Science in Landscape Architecture': 4,
            'Bachelor of Science in Geomatics': 4,
            'Bachelor of Science in Environmental Engineering': 4,
            'Bachelor of Science in Environmental Science and Management': 4,
            'Bachelor of Science in Housing and Infrastructure Planning': 4,
            'Bachelor of Science in Land Management and Valuation': 4,
            'Bachelor of Science in Municipal and Industrial Services Engineering': 4,
            'Bachelor of Science in Property and Facility Management': 4,
            'Bachelor of Science in Regional Development Planning': 4,
            'Bachelor of Science in Real Estate, Finance and Investment': 4,
            'Bachelor of Science in Urban and Regional Planning': 4,
            'Bachelor of Arts in Economics': 3,
            'Bachelor of Science in Information Systems Management': 3,
            'Bachelor of Science in Civil Engineering': 4,
            'Bachelor of Science in Accounting and Finance': 3,
            'Bachelor of Arts in Community Development Studies': 3,
            'Bachelor of Science in Geographical Information Systems and Remote Sensing': 3,
            'Bachelor of Science in Quantity Surveying and Construction Economics': 4,
            'Bachelor of Science in Environmental Laboratory Science and Technology': 4,
            'Bachelor of Science in Computer Systems and Networks': 3
        };

        function updateDepartments() {
            const school = document.getElementById('school').value;
            const departmentSelect = document.getElementById('department');
            departmentSelect.innerHTML = '<option value="">Select department</option>';
            if (departmentsBySchool[school]) {
                departmentsBySchool[school].forEach(dept => {
                    const opt = document.createElement('option');
                    opt.value = dept;
                    opt.text = dept;
                    departmentSelect.appendChild(opt);
                });
                departmentSelect.disabled = false;
            } else {
                departmentSelect.disabled = true;
            }
            updateCourses();
        }

        function updateCourses() {
            const department = document.getElementById('department').value;
            const courseSelect = document.getElementById('course');
            courseSelect.innerHTML = '<option value="">Select programme</option>';
            if (coursesByDepartment[department]) {
                coursesByDepartment[department].forEach(course => {
                    const opt = document.createElement('option');
                    opt.value = course;
                    opt.text = course;
                    courseSelect.appendChild(opt);
                });
                courseSelect.disabled = false;
            } else {
                courseSelect.disabled = true;
            }
            updateYears();
        }

        function updateYears() {
            const course = document.getElementById('course').value;
            const yearSelect = document.getElementById('year');
            yearSelect.innerHTML = '<option value="">Select year</option>';
            if (course && courseDurations[course]) {
                const maxYears = courseDurations[course];
                for (let i = 1; i <= maxYears; i++) {
                    const opt = document.createElement('option');
                    opt.value = i;
                    opt.text = i + (i === 1 ? 'st' : (i === 2 ? 'nd' : (i === 3 ? 'rd' : 'th'))) + ' Year';
                    yearSelect.appendChild(opt);
                }
                yearSelect.disabled = false;
            } else {
                yearSelect.disabled = true;
            }
        }

        function togglePhotoInput() {
            const photoType = document.getElementById('photo_type').value;
            const webcamContainer = document.getElementById('webcam_container');
            const uploadContainer = document.getElementById('photo_upload_container');
            const photoDataInput = document.getElementById('photo-data');
            const photoUploadPreview = document.getElementById('photo-upload-preview');

            webcamContainer.style.display = photoType === 'webcam' ? 'block' : 'none';
            uploadContainer.style.display = photoType === 'upload' ? 'block' : 'none';
            photoDataInput.value = '';
            photoUploadPreview.innerHTML = '';

            if (photoType === 'upload') {
                const input = document.getElementById('profile_image');
                input.value = '';
                input.addEventListener('change', previewProfileImage, false);
            } else if (photoType === 'webcam') {
                if (!webcam || !webcam.stream || !webcam.stream.active) {
                    webcam = new WebcamCapture();
                }
            }
        }

        function previewProfileImage(event) {
            const input = event.target;
            const preview = document.getElementById('photo-upload-preview');
            preview.innerHTML = '';

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.maxWidth = '200px';
                    img.style.maxHeight = '100px';
                    preview.appendChild(img);
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function toggleSignatureInput() {
            const signatureType = document.getElementById('signature_type').value;
            const textContainer = document.getElementById('signature_text_container');
            const imageContainer = document.getElementById('signature_image_container');
            const drawContainer = document.getElementById('signature_draw_container');
            const signaturePreview = document.getElementById('signature-preview');
            const signatureDataInput = document.getElementById('signature-data');

            textContainer.style.display = signatureType === 'text' ? 'block' : 'none';
            imageContainer.style.display = signatureType === 'image' ? 'block' : 'none';
            drawContainer.style.display = signatureType === 'drawn' ? 'block' : 'none';
            signaturePreview.innerHTML = '';
            signatureDataInput.value = '';

            if (signatureType === 'image') {
                const input = document.getElementById('signature_image');
                input.value = '';
                input.addEventListener('change', previewSignatureImage, false);
            } else if (signatureType === 'drawn') {
                initializeCanvas();
            }
        }

        function previewSignatureImage(event) {
            const input = event.target;
            const preview = document.getElementById('signature-preview');
            preview.innerHTML = '';

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    preview.appendChild(img);
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        let canvas, ctx, isDrawing = false;

        function initializeCanvas() {
            canvas = document.getElementById('signature-canvas');
            ctx = canvas.getContext('2d');

            // Set canvas size based on container
            const container = canvas.parentElement;
            canvas.width = container.offsetWidth;
            canvas.height = 150;

            ctx.strokeStyle = '#000';
            ctx.lineWidth = 2;
            ctx.lineCap = 'round';

            canvas.addEventListener('mousedown', startDrawing);
            canvas.addEventListener('mousemove', draw);
            canvas.addEventListener('mouseup', stopDrawing);
            canvas.addEventListener('mouseout', stopDrawing);

            canvas.addEventListener('touchstart', handleTouchStart, { passive: false });
            canvas.addEventListener('touchmove', handleTouchMove, { passive: false });
            canvas.addEventListener('touchend', stopDrawing);

            document.getElementById('clear-canvas-btn').addEventListener('click', clearCanvas);
            document.getElementById('save-canvas-btn').addEventListener('click', saveSignature);
        }

        function startDrawing(e) {
            isDrawing = true;
            ctx.beginPath();
            ctx.moveTo(e.offsetX, e.offsetY);
        }

        function draw(e) {
            if (!isDrawing) return;
            ctx.lineTo(e.offsetX, e.offsetY);
            ctx.stroke();
        }

        function stopDrawing() {
            if (isDrawing) {
                ctx.closePath();
                isDrawing = false;
            }
        }

        function handleTouchStart(e) {
            e.preventDefault();
            const rect = canvas.getBoundingClientRect();
            const touch = e.touches[0];
            isDrawing = true;
            ctx.beginPath();
            ctx.moveTo(touch.clientX - rect.left, touch.clientY - rect.top);
        }

        function handleTouchMove(e) {
            e.preventDefault();
            if (!isDrawing) return;
            const rect = canvas.getBoundingClientRect();
            const touch = e.touches[0];
            ctx.lineTo(touch.clientX - rect.left, touch.clientY - rect.top);
            ctx.stroke();
        }

        function clearCanvas() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            document.getElementById('signature-data').value = '';
        }

        function saveSignature() {
            const dataURL = canvas.toDataURL('image/png');
            document.getElementById('signature-data').value = dataURL;
            alert('Signature saved successfully!');
        }

        class WebcamCapture {
            constructor() {
                this.stream = null;
                this.video = document.getElementById('webcam-video');
                this.captureBtn = document.getElementById('capture-btn');
                this.retakeBtn = document.getElementById('retake-btn');
                this.photoPreview = document.getElementById('photo-preview');
                this.photoDataInput = document.getElementById('photo-data');
                this.errorDiv = document.getElementById('webcam-error');
                this.statusIndicator = document.getElementById('camera-indicator');
                this.statusText = document.getElementById('camera-status-text');
                this.overlay = document.getElementById('webcam-overlay');
                this.init();
            }

            async init() {
                try {
                    await this.startCamera();
                    this.setupEventListeners();
                } catch (error) {
                    this.showError('Failed to initialize camera: ' + error.message);
                }
            }

            async startCamera() {
                try {
                    this.statusText.textContent = 'Requesting camera access...';
                    const constraints = {
                        video: { width: { ideal: 800, max: 1280 }, height: { ideal: 600, max: 720 }, facingMode: 'user', frameRate: { ideal: 30 } },
                        audio: false
                    };
                    this.stream = await navigator.mediaDevices.getUserMedia(constraints);
                    this.video.srcObject = this.stream;
                    this.video.onloadedmetadata = () => {
                        this.video.play();
                        this.statusIndicator.classList.add('active');
                        this.statusText.textContent = 'Camera ready - Position yourself and capture';
                        this.captureBtn.disabled = false;
                        this.overlay.style.display = 'flex';
                        this.hideError();
                    };
                } catch (error) {
                    this.handleCameraError(error);
                }
            }

            handleCameraError(error) {
                this.statusIndicator.classList.remove('active');
                if (error.name === 'NotAllowedError') {
                    this.statusText.textContent = 'Camera access denied';
                    this.showError('Please allow camera access and refresh the page. Check your browser settings if the camera permission was permanently denied.');
                } else if (error.name === 'NotFoundError') {
                    this.statusText.textContent = 'No camera found';
                    this.showError('No camera device found. Please connect a webcam or use a device with a built-in camera.');
                } else if (error.name === 'NotSupportedError') {
                    this.statusText.textContent = 'Camera not supported';
                    this.showError('Your browser does not support camera access. Please use a modern browser like Chrome, Firefox, or Safari.');
                } else {
                    this.statusText.textContent = 'Camera error';
                    this.showError('Camera error: ' + error.message);
                }
            }

            setupEventListeners() {
                this.captureBtn.addEventListener('click', () => this.capturePhoto());
                this.retakeBtn.addEventListener('click', () => this.retakePhoto());
            }

            capturePhoto() {
                try {
                    const canvas = document.createElement('canvas');
                    const context = canvas.getContext('2d');
                    canvas.width = this.video.videoWidth;
                    canvas.height = this.video.videoHeight;
                    context.scale(-1, 1);
                    context.drawImage(this.video, -canvas.width, 0, canvas.width, canvas.height);
                    const dataURL = canvas.toDataURL('image/jpeg', 0.95);
                    this.photoPreview.src = dataURL;
                    this.photoDataInput.value = dataURL;
                    this.video.style.display = 'none';
                    this.photoPreview.style.display = 'block';
                    this.overlay.style.display = 'none';
                    this.captureBtn.style.display = 'none';
                    this.retakeBtn.style.display = 'inline-block';
                    this.statusText.textContent = 'Photo captured successfully!';
                    this.statusIndicator.style.background = '#22c55e';
                } catch (error) {
                    this.showError('Error capturing photo: ' + error.message);
                }
            }

            async retakePhoto() {
                try {
                    this.photoPreview.style.display = 'none';
                    this.video.style.display = 'block';
                    this.overlay.style.display = 'flex';
                    this.captureBtn.style.display = 'inline-block';
                    this.retakeBtn.style.display = 'none';
                    this.photoDataInput.value = '';
                    if (!this.stream || !this.stream.active) {
                        await this.startCamera();
                    } else {
                        this.statusText.textContent = 'Camera ready - Position yourself and capture';
                        this.statusIndicator.style.background = '#22c55e';
                        this.captureBtn.disabled = false;
                    }
                    this.hideError();
                } catch (error) {
                    this.showError('Error restarting camera: ' + error.message);
                }
            }

            showError(message) {
                this.errorDiv.textContent = message;
                this.errorDiv.style.display = 'block';
            }

            hideError() {
                this.errorDiv.style.display = 'none';
            }

            cleanup() {
                if (this.stream) {
                    this.stream.getTracks().forEach(track => track.stop());
                }
            }
        }

        let webcam = null;

        document.addEventListener('DOMContentLoaded', function() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                document.getElementById('webcam-error').textContent = 'Your browser does not support camera access. Please use a modern browser like Chrome, Firefox, or Safari.';
                document.getElementById('webcam-error').style.display = 'block';
            }

            const form = document.getElementById('registrationForm');
            const submitBtn = document.getElementById('submit-btn');
            const loadingOverlay = document.getElementById('loadingOverlay');

            form.addEventListener('submit', function(e) {
                const photoType = document.getElementById('photo_type').value;
                const signatureType = document.getElementById('signature_type').value;

                if (photoType === 'webcam' && !document.getElementById('photo-data').value) {
                    e.preventDefault();
                    alert('Please capture your profile picture using the webcam before submitting the form.');
                    return false;
                }
                if (photoType === 'upload' && !document.getElementById('profile_image').files.length) {
                    e.preventDefault();
                    alert('Please upload a profile picture before submitting the form.');
                    return false;
                }
                if (signatureType === 'image' && !document.getElementById('signature_image').files.length) {
                    e.preventDefault();
                    alert('Please upload a signature image.');
                    return false;
                }
                if (signatureType === 'drawn' && !document.getElementById('signature-data').value) {
                    e.preventDefault();
                    alert('Please draw and save your signature before submitting the form.');
                    return false;
                }
                submitBtn.disabled = true;
                loadingOverlay.style.display = 'flex';
            });

            const selectedSchool = document.getElementById('school').value;
            if (selectedSchool) {
                updateDepartments();
                <?php if (isset($_POST['department']) && !empty($_POST['department'])): ?>
                    setTimeout(() => {
                        const departmentSelect = document.getElementById('department');
                        for (let i = 0; i < departmentSelect.options.length; i++) {
                            if (departmentSelect.options[i].value === "<?php echo htmlspecialchars($_POST['department']); ?>") {
                                departmentSelect.selectedIndex = i;
                                break;
                            }
                        }
                        updateCourses();
                        <?php if (isset($_POST['course']) && !empty($_POST['course'])): ?>
                            setTimeout(() => {
                                const courseSelect = document.getElementById('course');
                                for (let i = 0; i < courseSelect.options.length; i++) {
                                    if (courseSelect.options[i].value === "<?php echo htmlspecialchars($_POST['course']); ?>") {
                                        courseSelect.selectedIndex = i;
                                        break;
                                    }
                                }
                                updateYears();
                                <?php if (isset($_POST['year']) && !empty($_POST['year'])): ?>
                                    setTimeout(() => {
                                        const yearSelect = document.getElementById('year');
                                        for (let i = 0; i < yearSelect.options.length; i++) {
                                            if (yearSelect.options[i].value === "<?php echo htmlspecialchars($_POST['year']); ?>") {
                                                yearSelect.selectedIndex = i;
                                                break;
                                            }
                                        }
                                    }, 50);
                                <?php endif; ?>
                            }, 50);
                        <?php endif; ?>
                    }, 50);
                <?php endif; ?>
            }

            togglePhotoInput();
            document.getElementById('photo_type').addEventListener('change', togglePhotoInput);
            toggleSignatureInput();
            document.getElementById('signature_type').addEventListener('change', toggleSignatureInput);
            window.addEventListener('beforeunload', () => webcam && webcam.cleanup());
        });
    </script>
</body>
</html>