<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Include database connection
require_once '../database/db_connect.php';

// Initialize variables
$admin_name = $_SESSION['admin_name'] ?? 'Head of Department';
$admin_department = $_SESSION['admin_department'] ?? '';
$total_registered_students = 0;
$total_verified_by_bursar = 0;
$total_students_disapproved = 0;
$total_students_approved = 0;

// Fetch payment and approval stats
$payment_sql = "SELECT 
    (SELECT COUNT(*) 
     FROM student s 
     WHERE s.department = ?) as total_students,
    (SELECT COUNT(DISTINCT p2.student_id)
     FROM payments p2
     INNER JOIN student s2 ON p2.student_id = s2.id
     WHERE p2.verification_status = 'bursar_verified'
     AND s2.department = ?
     AND p2.id = (SELECT MAX(p3.id)
                  FROM payments p3
                  WHERE p3.student_id = p2.student_id)) as verified_by_bursar,
    (SELECT COUNT(DISTINCT s3.id)
     FROM student s3
     WHERE s3.hod_approval_status = 'disapproved'
     AND s3.department = ?) as students_disapproved,
    (SELECT COUNT(DISTINCT s4.id)
     FROM student s4
     WHERE s4.hod_approval_status = 'approved'
     AND s4.department = ?) as students_approved";

$payment_stmt = mysqli_prepare($conn, $payment_sql);
if ($payment_stmt) {
    mysqli_stmt_bind_param($payment_stmt, "ssss", $admin_department, $admin_department, $admin_department, $admin_department);
    mysqli_stmt_execute($payment_stmt);
    $payment_result = mysqli_stmt_get_result($payment_stmt);
    if ($payment_stats = mysqli_fetch_assoc($payment_result)) {
        $total_registered_students = $payment_stats['total_students'] ?? 0;
        $total_verified_by_bursar = $payment_stats['verified_by_bursar'] ?? 0;
        $total_students_disapproved = $payment_stats['students_disapproved'] ?? 0;
        $total_students_approved = $payment_stats['students_approved'] ?? 0;
    }
    mysqli_stmt_close($payment_stmt);
}

// Close database connection
mysqli_close($conn);

// Define the dashboard content (cards) without messages
$dashboard_content = '
    <div class="card-container">
        <div class="card card-success">
            <div class="card-header">TOTAL REGISTERED STUDENTS</div>
            <div class="card-value">' . htmlspecialchars($total_registered_students) . '</div>
        </div>
        <div class="card card-info">
            <div class="card-header">TOTAL VERIFIED BY BURSAR</div>
            <div class="card-value">' . htmlspecialchars($total_verified_by_bursar) . '</div>
        </div>
        <div class="card card-danger">
            <div class="card-header">TOTAL STUDENTS DISAPPROVED</div>
            <div class="card-value">' . htmlspecialchars($total_students_disapproved) . '</div>
        </div>
        <div class="card card-warning">
            <div class="card-header">TOTAL STUDENTS APPROVED</div>
            <div class="card-value">' . htmlspecialchars($total_students_approved) . '</div>
        </div>
    </div>';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ardhi ID's SYSTEM - HOD Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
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

        .card-info::before {
            background-color: blue;
        }

        .card-danger::before {
            background-color: red;
        }

        .card-warning::before {
            background-color: orange;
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

        .alert {
            padding: 12px 15px;
            margin-bottom: 15px;
            border-radius: 4px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 5px solid #28a745;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 5px solid #dc3545;
        }

        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border-left: 5px solid #ffc107;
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
            <a href="#" class="menu-item" data-page="approve.php">
                <i class="fas fa-money-check-alt"></i> Approve Students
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
            <h2>HOD Dashboard</h2>
            <div class="user-info">
                <div class="user-text">
                    <b>Welcome: <?php echo htmlspecialchars($admin_name); ?></b>
                </div>
            </div>
        </div>

        <div class="content-area">
            <?php echo $dashboard_content; ?>
        </div>

        <?php include('../includes/footer.php'); ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const menuItems = document.querySelectorAll('.menu-item[data-page]');
            const contentArea = document.querySelector('.content-area');

            // Function to trigger kudunda dunda animation
            function animateCards() {
                const cards = document.querySelectorAll('.card');
                cards.forEach((card, index) => {
                    setTimeout(() => {
                        card.classList.add('animate-kudunda');
                        setTimeout(() => {
                            card.classList.remove('animate-kudunda');
                        }, 600); // Matches animation duration
                    }, index * 200); // Staggered delay for each card
                });
            }

            // Trigger animation on page load
            animateCards();

            function loadPage(page) {
                if (page === 'board.php') {
                    // Load dashboard content (cards) without messages
                    contentArea.innerHTML = <?php echo json_encode($dashboard_content); ?>;
                    animateCards();
                    return;
                }

                contentArea.innerHTML = '<p>Loading...</p>';
                fetch(page, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(response => {
                        if (!response.ok) throw new Error('Failed to load: ' + response.statusText);
                        return response.text();
                    })
                    .then(data => {
                        contentArea.innerHTML = data;
                        initializeFormHandlers();

                        // Display messages only for approve.php
                        if (page === 'approve.php') {
                            <?php if (isset($_SESSION['generate_message'])): ?>
                                // Determine alert class based on type or text
                                let alertClass = 'alert-danger'; // Default to error
                                const generateType = '<?php echo htmlspecialchars($_SESSION['generate_message']['type']); ?>';
                                const generateText = '<?php echo htmlspecialchars($_SESSION['generate_message']['text']); ?>'.toLowerCase();
                                if (generateType === 'success') {
                                    alertClass = 'alert-success';
                                } else if (generateType === 'warning' || generateText.includes('already generated')) {
                                    alertClass = 'alert-warning';
                                }
                                const generateMessageHtml = `<div class="alert ${alertClass}" id="generate-message"><?php echo htmlspecialchars($_SESSION['generate_message']['text']); ?></div>`;
                                contentArea.insertAdjacentHTML('afterbegin', generateMessageHtml);
                                setTimeout(() => {
                                    const generateMessage = document.getElementById('generate-message');
                                    if (generateMessage) {
                                        generateMessage.style.transition = 'opacity 1s';
                                        generateMessage.style.opacity = '0';
                                        setTimeout(() => generateMessage.remove(), 1000);
                                    }
                                }, 5000);
                                <?php unset($_SESSION['generate_message']); ?>
                            <?php endif; ?>
                            <?php if (isset($_SESSION['success_message'])): ?>
                                const successMessageHtml = `<div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_message']); ?></div>`;
                                contentArea.insertAdjacentHTML('afterbegin', successMessageHtml);
                                setTimeout(() => {
                                    const alerts = contentArea.querySelectorAll('.alert');
                                    alerts.forEach(alert => {
                                        alert.style.transition = 'opacity 1s';
                                        alert.style.opacity = '0';
                                        setTimeout(() => alert.remove(), 1000);
                                    });
                                }, 5000);
                                <?php unset($_SESSION['success_message']); ?>
                            <?php endif; ?>
                            <?php if (isset($_SESSION['error_message'])): ?>
                                const errorMessageHtml = `<div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error_message']); ?></div>`;
                                contentArea.insertAdjacentHTML('afterbegin', errorMessageHtml);
                                setTimeout(() => {
                                    const alerts = contentArea.querySelectorAll('.alert');
                                    alerts.forEach(alert => {
                                        alert.style.transition = 'opacity 1s';
                                        alert.style.opacity = '0';
                                        setTimeout(() => alert.remove(), 1000);
                                    });
                                }, 5000);
                                <?php unset($_SESSION['error_message']); ?>
                            <?php endif; ?>
                        }

                        // Re-run scripts for approve.php if needed
                        if (page === 'approve.php') {
                            const scripts = contentArea.getElementsByTagName('script');
                            for (let script of scripts) {
                                try {
                                    eval(script.innerHTML);
                                } catch (e) {
                                    console.error('Script evaluation error:', e);
                                }
                            }
                        }
                    })
                    .catch(error => {
                        contentArea.innerHTML = '<p style="color:red;">Error loading page: ' + error.message + '</p>';
                        console.error('Load error:', error);
                    });
            }

            function initializeFormHandlers() {
                const changePasswordForm = document.getElementById('changePasswordForm');
                if (changePasswordForm) {
                    changePasswordForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        
                        const formData = new FormData(changePasswordForm);
                        const messageContainer = document.getElementById('password-message-container');

                        fetch('change_password_process.php', {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            messageContainer.innerHTML = '';
                            const alertDiv = document.createElement('div');
                            alertDiv.className = data.type === 'success' ? 'alert alert-success' : 'alert alert-danger';
                            alertDiv.textContent = data.message;
                            
                            messageContainer.appendChild(alertDiv);

                            if (data.type === 'success') {
                                changePasswordForm.reset();
                            }

                            setTimeout(() => {
                                alertDiv.style.transition = 'opacity 1s';
                                alertDiv.style.opacity = '0';
                                setTimeout(() => {
                                    messageContainer.innerHTML = '';
                                }, 1000);
                            }, 5000);
                        })
                        .catch(error => {
                            console.error('Password form error:', error);
                            messageContainer.innerHTML = '<div class="alert alert-danger">Error processing request.</div>';
                        });
                    });
                }
            }

            menuItems.forEach(item => {
                item.addEventListener('click', function (e) {
                    e.preventDefault();
                    menuItems.forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    const page = this.getAttribute('data-page');
                    if (page) loadPage(page);
                });
            });

            const urlParams = new URLSearchParams(window.location.search);
            const loadPageParam = urlParams.get('load');
            if (loadPageParam && document.querySelector(`.menu-item[data-page="${loadPageParam}"]`)) {
                document.querySelector(`.menu-item[data-page="${loadPageParam}"]`).click();
            } else if (menuItems.length > 0) {
                menuItems[0].click();
            }
        });
    </script>
</body>
</html>