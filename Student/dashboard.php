<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

include('../database/db_connect.php');
$student_id = $_SESSION['student_id'];

// Initialize all stats to 0
$total_payments = 0;
$rejected_payments = 0;
$total_loss_reports = 0;
$rejected_loss_reports = 0;

// Fetch student details
$sql = "SELECT first_name, second_name, last_name, profile_picture, year, hod_approval_status, is_printed FROM student WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$profile_picture = "default.jpg";
$full_name = "Student";
$student_year = 1;
$can_apply_loss = false;
$can_update_details = false;
if ($row = $result->fetch_assoc()) {
    if (!empty($row['profile_picture'])) {
        $profile_picture = $row['profile_picture'];
    }
    $full_name = htmlspecialchars($row['first_name'] . ' ' . ($row['second_name'] ? $row['second_name'] . ' ' : '') . $row['last_name']);
    $student_year = (int)$row['year'];
    $hod_approved = $row['hod_approval_status'] === 'approved';
    $is_printed = (int)$row['is_printed'] === 1;

    // Check if payment is verified by bursar
    $payment_sql = "SELECT COUNT(*) as verified FROM payments WHERE student_id = ? AND bursar_verified = 1";
    $payment_stmt = $conn->prepare($payment_sql);
    $payment_stmt->bind_param("i", $student_id);
    $payment_stmt->execute();
    $payment_result = $payment_stmt->get_result();
    $payment_stats = $payment_result->fetch_assoc();
    $is_payment_verified = $payment_stats['verified'] > 0;

    // Allow loss report and update details only if all conditions are met
    $can_apply_loss = $is_payment_verified && $hod_approved && $is_printed;
    $can_update_details = $is_payment_verified && $hod_approved && $is_printed;

    // Fetch payment stats
    $payment_sql = "SELECT 
        SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) as verified_payments, 
        SUM(CASE WHEN verification_status = 'bursar_rejected' THEN 1 ELSE 0 END) as rejected_payments 
        FROM payments WHERE student_id = ?";
    $payment_stmt = $conn->prepare($payment_sql);
    $payment_stmt->bind_param("i", $student_id);
    $payment_stmt->execute();
    $payment_result = $payment_stmt->get_result();
    $payment_stats = $payment_result->fetch_assoc();
    $total_payments = $payment_stats['verified_payments'] ?? 0;
    $rejected_payments = $payment_stats['rejected_payments'] ?? 0;

    // Fetch loss report stats
    $loss_sql = "SELECT 
        SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted_loss_reports, 
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_loss_reports 
        FROM loss_reports WHERE student_id = ?";
    $loss_stmt = $conn->prepare($loss_sql);
    $loss_stmt->bind_param("i", $student_id);
    $loss_stmt->execute();
    $loss_result = $loss_stmt->get_result();
    $loss_stats = $loss_result->fetch_assoc();
    $total_loss_reports = $loss_stats['accepted_loss_reports'] ?? 0;
    $rejected_loss_reports = $loss_stats['rejected_loss_reports'] ?? 0;
}

$stmt->close();
if (isset($payment_stmt)) $payment_stmt->close();
if (isset($loss_stmt)) $loss_stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ardhi ID's SYSTEM - Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            display: flex;
            height: 100vh;
            overflow: hidden;
            background: linear-gradient(to right, #e3f2fd, #f5f5f5);
        }
        .sidebar {
            width: 240px;
            background: linear-gradient(to bottom, #0d47a1, #1976d2);
            color: white;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.2);
            display: flex;
            flex-direction: column;
        }
        .sidebar-header {
            padding: 20px;
            text-align: center;
            background-color: rgba(0,0,0,0.1);
            font-weight: bold;
            font-size: 17px;
            letter-spacing: 0.5px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .sidebar-menu {
            flex-grow: 1;
            padding-top: 20px;
        }
        .menu-item {
            padding: 15px 25px;
            display: flex;
            align-items: center;
            color: #e3f2fd;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 15px;
        }
        .menu-item i {
            margin-right: 12px;
            font-size: 17px;
            width: 22px;
            text-align: center;
            color: #bbdefb;
        }
        .menu-item:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 4px solid #90caf9;
        }
        .menu-item.active {
            background-color: rgba(255, 255, 255, 0.2);
            border-left: 4px solid #ffca28;
        }
        .menu-item.disabled {
            color: #90a4ae;
            pointer-events: none;
            opacity: 0.6;
        }
        .main-content {
            flex: 1;
            margin-left: 240px;
            padding: 25px;
            background: #fdfdfd;
            height: 100vh;
            overflow-y: auto;
        }
        .header {
            background-color: #ffffff;
            padding: 20px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 10px;
        }
        .user-info {
            display: flex;
            align-items: center;
        }
        .user-text {
            color: #1565c0;
            font-size: 17px;
            font-weight: 500;
            margin-right: 10px;
        }
        .welcome-text {
            color: #90a4ae;
            font-size: 14px;
            font-style: italic;
            display: block;
        }
        .content-area {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            min-height: 400px;
        }
        .card-container {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 20px;
        }
        .card {
            flex: 1;
            background-color: #ffffff;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .card.animate-kudunda {
            animation: kudunda-dunda 0.6s ease-in-out;
        }
        @keyframes kudunda-dunda {
            0% { transform: translateY(0); }
            30% { transform: translateY(-20px); }
            60% { transform: translateY(10px); }
            80% { transform: translateY(-5px); }
            100% { transform: translateY(0); }
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 5px;
        }
        .card-success::before {
            background-color: green;
        }
        .card-danger::before {
            background-color: red;
        }
        .card-info::before {
            background-color: green;
        }
        .card-warning::before {
            background-color: red;
        }
        .card-header {
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        .card-value {
            font-size: 24px;
            color: #333;
        }
        .footer {
            background-color: #ffffff;
            padding: 15px;
            text-align: center;
            color: #666;
            font-size: 14px;
            border-top: 1px solid #eee;
            position: fixed;
            bottom: 0;
            width: calc(100% - 240px);
            margin-left: 240px;
            left: 50%;
            transform: translateX(-50%);
        }
        .password-container {
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        .form-control:focus {
            border-color: #1976d2;
            outline: none;
            box-shadow: 0 0 0 2px rgba(25, 118, 210, 0.2);
        }
        .btn {
            padding: 10px 16px;
            font-size: 14px;
            border-radius: 4px;
            cursor: pointer;
            border: none;
            transition: background-color 0.3s;
        }
        .btn-primary {
            background-color: #1976d2;
            color: white;
        }
        .btn-primary:hover {
            background-color: #1565c0;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">ARU ID'S SYSTEM</div>
        <div class="sidebar-menu">
            <a href="#" class="menu-item active" data-page="board.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="#" class="menu-item" data-page="payment.php">
                <i class="fas fa-money-check-alt"></i> Student's payment
            </a>
            <a href="#" class="menu-item <?php echo !$can_apply_loss ? 'disabled' : ''; ?>" data-page="loss.php" <?php echo !$can_apply_loss ? 'title="Available after ID is generated"' : ''; ?>>
                <i class="fas fa-exclamation-triangle"></i> Loss report(application)
            </a>
            <a href="#" class="menu-item <?php echo !$can_update_details ? 'disabled' : ''; ?>" data-page="update_details.php" <?php echo !$can_update_details ? 'title="Available after ID is generated"' : ''; ?>>
                <i class="fas fa-user"></i> Update Details for new academic year
            </a>
            <a href="#" class="menu-item" data-page="change_password.php">
                <i class="fas fa-key"></i> Change Password
            </a>
            <a href="logout.php" class="menu-item">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    <div class="main-content">
        <div class="header">
            <h2>Student Dashboard</h2>
            <div class="user-info">
                <div class="user-text">
                    <span class="welcome-text">Welcome:</span>
                    <b><?php echo $full_name; ?></b>
                </div>
            </div>
        </div>
        <div class="content-area">
            <div class="card-container">
                <div class="card card-success">
                    <div class="card-header">TOTAL PAYMENTS DONE</div>
                    <div class="card-value"><?php echo $total_payments; ?></div>
                </div>
                <div class="card card-danger">
                    <div class="card-header">TOTAL REJECTED PAYMENTS</div>
                    <div class="card-value"><?php echo $rejected_payments; ?></div>
                </div>
                <div class="card card-info">
                    <div class="card-header">TOTAL LOSS REPORTS APPLIED</div>
                    <div class="card-value"><?php echo $total_loss_reports; ?></div>
                </div>
                <div class="card card-warning">
                    <div class="card-header">TOTAL LOSS REPORTS REJECTED</div>
                    <div class="card-value"><?php echo $rejected_loss_reports; ?></div>
                </div>
            </div>
        </div>
        <div class="footer">
            © <?php echo date('Y'); ?> Ardhi ID's System. All rights reserved.
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Function to trigger kudunda dunda animation
            function animateCards() {
                const cards = document.querySelectorAll('.card');
                cards.forEach((card, index) => {
                    setTimeout(() => {
                        card.classList.add('animate-kudunda');
                        // Remove the animation class after it completes to allow re-animation
                        setTimeout(() => {
                            card.classList.remove('animate-kudunda');
                        }, 600); // Matches animation duration
                    }, index * 200); // Staggered delay for each card
                });
            }

            // Trigger animation on page load
            animateCards();

            function loadContent(page) {
                const contentArea = document.querySelector('.content-area');
                if (!contentArea) return;
                fetch(page)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.text();
                    })
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const newContent = doc.querySelector('.content-area');
                        if (newContent) {
                            contentArea.innerHTML = newContent.innerHTML;
                            if (page === 'change_password.php') {
                                const passwordContainer = contentArea.querySelector('.password-container');
                                if (passwordContainer) {
                                    passwordContainer.style.margin = '0 auto';
                                    passwordContainer.style.maxWidth = '500px';
                                }
                            }
                        } else {
                            contentArea.innerHTML = html;
                        }
                        initializeForms();
                        localStorage.setItem('activePage', page);
                        document.querySelectorAll('.menu-item').forEach(item => item.classList.remove('active'));
                        const activeItem = document.querySelector(`.menu-item[data-page="${page}"]`);
                        if (activeItem && !activeItem.classList.contains('disabled')) activeItem.classList.add('active');
                        // Re-trigger card animation after content load if dashboard is loaded
                        if (page === 'board.php') {
                            animateCards();
                        }
                    })
                    .catch(error => {
                        console.error('Error loading content:', error);
                        contentArea.innerHTML = '<div class="alert alert-danger">Error loading content</div>';
                    });
            }

            function showMessage(containerId, message, type) {
                const container = document.getElementById(containerId);
                if (!container) return;
                container.innerHTML = `
                    <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                        ${message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>`;
                setTimeout(() => {
                    const alert = container.querySelector('.alert');
                    if (alert) {
                        alert.classList.remove('show');
                        setTimeout(() => container.innerHTML = '', 150);
                    }
                }, 5000);
            }

            function initializeForms() {
                const passwordForm = document.getElementById('changePasswordForm');
                if (passwordForm) {
                    passwordForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const submitBtn = this.querySelector('button[type="submit"]');
                        if (submitBtn) submitBtn.disabled = true;
                        const formData = new FormData(this);
                        fetch('change_password_process.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            showMessage('password-message-container', data.message, data.type === 'success' ? 'success' : 'danger');
                            if (data.type === 'success') {
                                this.reset();
                                localStorage.setItem('activePage', 'change_password.php');
                            }
                        })
                        .catch(error => {
                            showMessage('password-message-container', 'Error changing password', 'danger');
                        })
                        .finally(() => {
                            if (submitBtn) submitBtn.disabled = false;
                        });
                    });
                }

                const paymentForm = document.getElementById('lisitiForm');
                if (paymentForm) {
                    paymentForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const submitBtn = document.getElementById('submitBtn');
                        const loadingSpinner = document.getElementById('loadingSpinner');
                        const buttonText = document.getElementById('buttonText');
                        const fileInput = document.getElementById('lisiti');
                        if (!fileInput || !fileInput.files.length) {
                            showMessage('message-container', 'Please select a file to upload', 'danger');
                            return;
                        }
                        const file = fileInput.files[0];
                        if (file.type !== 'application/pdf') {
                            showMessage('message-container', 'Please upload PDF files only', 'danger');
                            return;
                        }
                        if (!file.name.toLowerCase().includes('gepg')) {
                            showMessage('message-container', 'Please upload a valid GePG receipt', 'danger');
                            return;
                        }
                        submitBtn.disabled = true;
                        loadingSpinner.classList.remove('d-none');
                        buttonText.textContent = 'Uploading...';
                        const formData = new FormData(this);
                        fetch('payment_process.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            showMessage('message-container', data.message, data.type === 'success' ? 'success' : 'danger');
                            if (data.type === 'success') {
                                this.reset();
                                localStorage.setItem('activePage', 'payment.php');
                                setTimeout(() => loadContent('payment.php'), 2000);
                            }
                        })
                        .catch(error => {
                            showMessage('message-container', 'Error uploading file', 'danger');
                        })
                        .finally(() => {
                            submitBtn.disabled = false;
                            loadingSpinner.classList.add('d-none');
                            buttonText.textContent = 'Upload Receipt';
                        });
                    });

                    const fileInput = document.getElementById('lisiti');
                    if (fileInput) {
                        fileInput.addEventListener('change', function() {
                            if (this.files.length) {
                                const file = this.files[0];
                                if (file.type !== 'application/pdf') {
                                    showMessage('message-container', 'Please upload PDF files only', 'danger');
                                    this.value = '';
                                } else if (!file.name.toLowerCase().includes('gepg')) {
                                    showMessage('message-container', 'Please upload a valid GePG receipt', 'danger');
                                    this.value = '';
                                }
                            }
                        });
                    }
                }

                const updateDetailsForm = document.getElementById('updateDetailsForm');
                if (updateDetailsForm) {
                    updateDetailsForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const submitBtn = this.querySelector('button[type="submit"]');
                        if (submitBtn) submitBtn.disabled = true;
                        const formData = new FormData(this);
                        fetch('update_details.php', {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            showMessage('update-message-container', data.message, data.type);
                            if (data.type === 'success') {
                                localStorage.setItem('activePage', 'update_details.php');
                                setTimeout(() => loadContent('update_details.php'), 2000);
                            }
                        })
                        .catch(error => {
                            showMessage('update-message-container', 'Error updating details', 'danger');
                        })
                        .finally(() => {
                            if (submitBtn) submitBtn.disabled = false;
                        });
                    });
                }

                const lossReportForm = document.getElementById('lossReportForm');
                if (lossReportForm) {
                    lossReportForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const submitBtn = document.getElementById('submitBtn');
                        const loadingSpinner = document.getElementById('loadingSpinner');
                        const buttonText = document.getElementById('buttonText');
                        const gepgInput = document.getElementById('gepg_receipt');
                        const policeInput = document.getElementById('police_file');
                        if (!gepgInput.files.length || !policeInput.files.length) {
                            showMessage('message-container', 'Please upload both files', 'danger');
                            return;
                        }
                        const gepgFile = gepgInput.files[0];
                        const policeFile = policeInput.files[0];
                        if (gepgFile.type !== 'application/pdf' || policeFile.type !== 'application/pdf') {
                            showMessage('message-container', 'Please upload PDF files only', 'danger');
                            return;
                        }
                        if (!gepgFile.name.toLowerCase().includes('gepg')) {
                            showMessage('message-container', 'Please upload a valid GePG receipt', 'danger');
                            return;
                        }
                        submitBtn.disabled = true;
                        loadingSpinner.classList.remove('d-none');
                        buttonText.textContent = 'Submitting...';
                        const formData = new FormData(this);
                        fetch('loss_report_process.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            showMessage('message-container', data.message, data.type);
                            if (data.type === 'success') {
                                this.reset();
                                localStorage.setItem('activePage', 'loss.php');
                                setTimeout(() => loadContent('loss.php'), 2000);
                            }
                        })
                        .catch(error => {
                            showMessage('message-container', 'Error submitting loss report', 'danger');
                        })
                        .finally(() => {
                            submitBtn.disabled = false;
                            loadingSpinner.classList.add('d-none');
                            buttonText.textContent = 'Submit Loss Report';
                        });
                    });

                    const gepgInput = document.getElementById('gepg_receipt');
                    if (gepgInput) {
                        gepgInput.addEventListener('change', function() {
                            if (this.files.length) {
                                const file = this.files[0];
                                if (file.type !== 'application/pdf') {
                                    showMessage('message-container', 'Please upload a PDF file for GePG receipt', 'danger');
                                    this.value = '';
                                } else if (!file.name.toLowerCase().includes('gepg')) {
                                    showMessage('message-container', 'Please upload a valid GePG receipt', 'danger');
                                    this.value = '';
                                }
                            }
                        });
                    }

                    const policeInput = document.getElementById('police_file');
                    if (policeInput) {
                        policeInput.addEventListener('change', function() {
                            if (this.files.length) {
                                const file = this.files[0];
                                if (file.type !== 'application/pdf') {
                                    showMessage('message-container', 'Please upload a PDF file for police loss report', 'danger');
                                    this.value = '';
                                }
                            }
                        });
                    }
                }
            }

            const initialPage = localStorage.getItem('activePage') || 'board.php';
            loadContent(initialPage);

            document.querySelectorAll('.menu-item[data-page]').forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const page = this.getAttribute('data-page');
                    if (page && !this.classList.contains('disabled')) {
                        history.pushState(null, '', page);
                        loadContent(page);
                    }
                });
            });

            window.addEventListener('popstate', function() {
                const currentPage = window.location.pathname.split('/').pop() || 'board.php';
                loadContent(currentPage);
            });
        });
    </script>
</body>
</html>