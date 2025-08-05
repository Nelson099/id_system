<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['printing_unit_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
require_once '../database/db_connect.php';

// Initialize variables
$printing_unit_name = "Printing Unit"; // Default fallback
$total_allowed_students = 0;
$total_generated_ids = 0;
$total_loss_reports = 0;
$total_loss_reports_rejected = 0;

// Fetch name from session or database
if (isset($_SESSION['printing_unit_name'])) {
    $printing_unit_name = $_SESSION['printing_unit_name'];
} else {
    $printing_unit_id = $_SESSION['printing_unit_id'];
    $query = "SELECT first_name, last_name FROM printing_unit WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $printing_unit_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($result)) {
            $printing_unit_name = trim($row['first_name'] . ' ' . $row['last_name']);
            $_SESSION['printing_unit_name'] = $printing_unit_name; // Cache in session
        }
        mysqli_stmt_close($stmt);
    }
}

// Fetch statistics for cards
$stats_sql = "SELECT 
    (SELECT COUNT(DISTINCT id) 
     FROM student 
     WHERE hod_approval_status = 'approved') as total_allowed_students,
    (SELECT COUNT(DISTINCT s.id)
     FROM student s
     LEFT JOIN loss_reports lr ON s.id = lr.student_id
     WHERE s.is_printed = 1
     OR (lr.id = (SELECT MAX(id) FROM loss_reports WHERE student_id = s.id) AND lr.status = 'approved')) as total_generated_ids,
    (SELECT COUNT(*) 
     FROM loss_reports) as total_loss_reports,
    (SELECT COUNT(*) 
     FROM loss_reports 
     WHERE status = 'rejected') as total_loss_reports_rejected";

$stats_stmt = mysqli_prepare($conn, $stats_sql);
if ($stats_stmt) {
    mysqli_stmt_execute($stats_stmt);
    $stats_result = mysqli_stmt_get_result($stats_stmt);
    if ($stats_row = mysqli_fetch_assoc($stats_result)) {
        $total_allowed_students = $stats_row['total_allowed_students'] ?? 0;
        $total_generated_ids = $stats_row['total_generated_ids'] ?? 0;
        $total_loss_reports = $stats_row['total_loss_reports'] ?? 0;
        $total_loss_reports_rejected = $stats_row['total_loss_reports_rejected'] ?? 0;
    }
    mysqli_stmt_close($stats_stmt);
}

// Close database connection
mysqli_close($conn);

// Define the dashboard content (cards)
$dashboard_content = '
    <div class="card-container">
        <div class="card card-success">
            <div class="card-header">TOTAL ALLOWED STUDENTS FOR IDs</div>
            <div class="card-value">' . htmlspecialchars($total_allowed_students) . '</div>
        </div>
        <div class="card card-info">
            <div class="card-header">TOTAL GENERATED IDs</div>
            <div class="card-value">' . htmlspecialchars($total_generated_ids) . '</div>
        </div>
        <div class="card card-danger">
            <div class="card-header">TOTAL LOSS REPORTS IDs</div>
            <div class="card-value">' . htmlspecialchars($total_loss_reports) . '</div>
        </div>
        <div class="card card-warning">
            <div class="card-header">TOTAL LOSS REPORTS REJECTED</div>
            <div class="card-value">' . htmlspecialchars($total_loss_reports_rejected) . '</div>
        </div>
    </div>';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ardhi ID's SYSTEM - Printing Unit Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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
            background: linear-gradient(to bottom,rgb(13, 50, 161), #1976d2);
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

        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            border-left: 5px solid #17a2b8;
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

        .custom-swal-popup {
            background-color: #f0f8ff;
            border: 1px solid #d3d3d3;
            border-radius: 5px;
            padding: 20px;
        }

        .custom-swal-title {
            font-size: 16px;
            font-weight: 500;
            color: #333;
            margin-bottom: 10px;
        }

        .custom-swal-text {
            font-size: 14px;
            color: #555;
            margin-bottom: 20px;
        }

        .custom-swal-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .custom-swal-confirm {
            background-color: #ffffff;
            color: #007bff;
            border: 1px solid #007bff;
            padding: 8px 16px;
            border-radius: 3px;
            font-size: 14px;
            cursor: pointer;
        }

        .custom-swal-confirm:hover {
            background-color: #e6f0ff;
            color: #0056b3;
        }

        .custom-swal-cancel {
            background-color: #ffffff;
            color: #6c757d;
            border: 1px solid #6c757d;
            padding: 8px 16px;
            border-radius: 3px;
            font-size: 14px;
            cursor: pointer;
        }

        .custom-swal-cancel:hover {
            background-color: #f8f9fa;
            color: #5a6268;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">ARU ID's SYSTEM</div>
        <div class="sidebar-menu">
            <a href="#" class="menu-item active" data-page="board.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="#" class="menu-item" data-page="all_student.php">
                <i class="fas fa-money-check-alt"></i> All Verified Students for IDs
            </a>
            <a href="#" class="menu-item" data-page="view.php">
                <i class="fas fa-eye"></i> View Printed IDs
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
            <h2>Printing Unit Dashboard</h2>
            <div class="user-info">
                <div class="user-text">
                    <b>Welcome: <?php echo htmlspecialchars($printing_unit_name); ?></b>
                </div>
            </div>
        </div>

        <div class="content-area">
            <?php echo $dashboard_content; ?>
        </div>

        <?php include('../includes/footer.php'); ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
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

            // Function to refresh dashboard cards
            function refreshDashboardCards() {
                fetch('board.php', {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {
                    if (!response.ok) throw new Error('Failed to load dashboard');
                    return response.text();
                })
                .then(data => {
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = data;
                    const newCardContainer = tempDiv.querySelector('.card-container');
                    if (newCardContainer) {
                        const currentCardContainer = contentArea.querySelector('.card-container');
                        if (currentCardContainer) {
                            currentCardContainer.replaceWith(newCardContainer);
                            animateCards();
                        }
                    }
                })
                .catch(error => {
                    console.error('Error refreshing dashboard:', error);
                });
            }

            // Function to load page content
            function loadPage(page) {
                if (page === 'board.php') {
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
                    const isViewPage = page === 'view.php';
                    const header = document.querySelector('.header');
                    if (isViewPage) {
                        header.style.backgroundColor = 'transparent';
                        header.style.boxShadow = 'none';
                        header.style.borderRadius = '0';
                    } else {
                        header.style.backgroundColor = '#ffffff';
                        header.style.boxShadow = '0 2px 12px rgba(0,0,0,0.08)';
                        header.style.borderRadius = '10px';
                    }
                    contentArea.innerHTML = data;
                    initializeFormHandlers();
                    initializeActionHandlers();

                    // Adjust "Generate All IDs" button position
                    const tableFoot = contentArea.querySelector('.table tfoot td .d-flex');
                    if (tableFoot) {
                        tableFoot.classList.remove('justify-content-between');
                        tableFoot.classList.add('justify-content-end');
                    }

                    // Handle session messages
                    <?php if (isset($_SESSION['success_message'])): ?>
                        contentArea.insertAdjacentHTML('afterbegin', `<div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_message']); ?></div>`);
                        <?php unset($_SESSION['success_message']); ?>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['error_message'])): ?>
                        contentArea.insertAdjacentHTML('afterbegin', `<div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error_message']); ?></div>`);
                        <?php unset($_SESSION['error_message']); ?>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['info_message'])): ?>
                        contentArea.insertAdjacentHTML('afterbegin', `<div class="alert alert-info"><?php echo htmlspecialchars($_SESSION['info_message']); ?></div>`);
                        <?php unset($_SESSION['info_message']); ?>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['generate_message'])): ?>
                        let alertClass = 'alert-danger';
                        const generateType = '<?php echo htmlspecialchars($_SESSION['generate_message']['type']); ?>';
                        const generateText = '<?php echo htmlspecialchars($_SESSION['generate_message']['text']); ?>'.toLowerCase();
                        if (generateType === 'success') {
                            alertClass = 'alert-success';
                        } else if (generateType === 'warning' || generateText.includes('already generated')) {
                            alertClass = 'alert-warning';
                        }
                        contentArea.insertAdjacentHTML('afterbegin', `<div class="alert ${alertClass}" id="generate-message"><?php echo htmlspecialchars($_SESSION['generate_message']['text']); ?></div>`);
                        <?php unset($_SESSION['generate_message']); ?>
                    <?php endif; ?>

                    // Auto-dismiss alerts
                    setTimeout(() => {
                        const alerts = contentArea.querySelectorAll('.alert');
                        alerts.forEach(alert => {
                            alert.style.transition = 'opacity 1s';
                            alert.style.opacity = '0';
                            setTimeout(() => alert.remove(), 1000);
                        });
                    }, 5000);

                    // Re-run scripts for all_student.php
                    if (page === 'all_student.php') {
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

            // Initialize form handlers for change password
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

            // Initialize action handlers for accept/reject loss reports
            function initializeActionHandlers() {
                const messageContainer = contentArea.querySelector('#message-container');
                if (!messageContainer) return;

                function handleAction(event, element, actionType) {
                    event.preventDefault();
                    const url = element.href;

                    Swal.fire({
                        title: 'Confirm Action',
                        text: `Are you sure you want to ${actionType.toUpperCase()} this loss report?`,
                        showCancelButton: true,
                        confirmButtonText: 'OK',
                        cancelButtonText: 'Cancel',
                        buttonsStyling: false,
                        customClass: {
                            popup: 'custom-swal-popup',
                            title: 'custom-swal-title',
                            htmlContainer: 'custom-swal-text',
                            actions: 'custom-swal-actions',
                            confirmButton: 'custom-swal-confirm',
                            cancelButton: 'custom-swal-cancel'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch(url, {
                                method: 'GET',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(response => {
                                if (!response.ok) {
                                    throw new Error('Network response was not ok: ' + response.statusText);
                                }
                                return response.json();
                            })
                            .then(data => {
                                messageContainer.innerHTML = `<div class="alert alert-${data.type}">${data.message}</div>`;
                                // Refresh the table
                                fetch('all_student.php', {
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest'
                                    }
                                })
                                .then(response => {
                                    if (!response.ok) {
                                        throw new Error('Failed to reload table');
                                    }
                                    return response.text();
                                })
                                .then(html => {
                                    contentArea.innerHTML = html;
                                    // Adjust "Generate All IDs" button position
                                    const tableFoot = contentArea.querySelector('.table tfoot td .d-flex');
                                    if (tableFoot) {
                                        tableFoot.classList.remove('justify-content-between');
                                        tableFoot.classList.add('justify-content-end');
                                    }
                                    // Re-run scripts for all_student.php
                                    const scripts = contentArea.getElementsByTagName('script');
                                    for (let script of scripts) {
                                        try {
                                            eval(script.innerHTML);
                                        } catch (e) {
                                            console.error('Script evaluation error:', e);
                                        }
                                    }
                                    // Refresh dashboard cards if on dashboard
                                    if (document.querySelector('.menu-item.active').getAttribute('data-page') === 'board.php') {
                                        refreshDashboardCards();
                                    }
                                })
                                .catch(error => {
                                    console.error('Reload error:', error);
                                    messageContainer.innerHTML = `<div class="alert alert-danger">Error reloading table: ${error.message}</div>`;
                                });
                            })
                            .catch(error => {
                                console.error('Action error:', error);
                                messageContainer.innerHTML = `<div class="alert alert-danger">Error processing request: ${error.message}</div>`;
                            });
                        } else {
                            // Send cancellation message
                            fetch(`all_student.php?set_cancel_message=1&action_type=${actionType}`, {
                                method: 'GET',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(response => {
                                if (!response.ok) {
                                    throw new Error('Network response was not ok: ' + response.statusText);
                                }
                                return response.json();
                            })
                            .then(data => {
                                messageContainer.innerHTML = `<div class="alert alert-${data.type}">${data.message}</div>`;
                                // Auto-dismiss alert
                                setTimeout(() => {
                                    const alerts = messageContainer.querySelectorAll('.alert');
                                    alerts.forEach(alert => {
                                        alert.style.transition = 'opacity 1s';
                                        alert.style.opacity = '0';
                                        setTimeout(() => alert.remove(), 1000);
                                    });
                                }, 5000);
                            })
                            .catch(error => {
                                console.error('Cancel error:', error);
                                messageContainer.innerHTML = `<div class="alert alert-danger">Error processing cancellation: ${error.message}</div>`;
                            });
                        }
                    });
                }

                contentArea.addEventListener('click', function(event) {
                    const target = event.target.closest('.accept-loss-report, .reject-loss-report');
                    if (target) {
                        const actionType = target.classList.contains('accept-loss-report') ? 'accept' : 'reject';
                        handleAction(event, target, actionType);
                    }
                });
            }

            // Menu item click handlers
            menuItems.forEach(item => {
                item.addEventListener('click', function (e) {
                    e.preventDefault();
                    menuItems.forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    const page = this.getAttribute('data-page');
                    if (page) loadPage(page);
                });
            });

            // Load page based on URL parameter or default to first menu item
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