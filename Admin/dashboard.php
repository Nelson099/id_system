<?php
session_start();
require_once '../database/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'];

// Fetch counts for dashboard cards
$student_count = $bursar_count = $hod_count = $printing_count = 0;

$sql = "SELECT COUNT(*) as count FROM student";
$result = $conn->query($sql);
if ($result) {
    $student_count = $result->fetch_assoc()['count'];
}

$sql = "SELECT COUNT(*) as count FROM bursar";
$result = $conn->query($sql);
if ($result) {
    $bursar_count = $result->fetch_assoc()['count'];
}

$sql = "SELECT COUNT(*) as count FROM hod";
$result = $conn->query($sql);
if ($result) {
    $hod_count = $result->fetch_assoc()['count'];
}

$sql = "SELECT COUNT(*) as count FROM printing_unit";
$result = $conn->query($sql);
if ($result) {
    $printing_count = $result->fetch_assoc()['count'];
}

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

$dashboard_content = '
    <div id="message-container"></div>
    <div class="card-container">
        <div class="card card-success">
            <div class="card-header">Total Students</div>
            <div class="card-value">' . htmlspecialchars($student_count) . '</div>
        </div>
        <div class="card card-info">
            <div class="card-header">Total Bursars</div>
            <div class="card-value">' . htmlspecialchars($bursar_count) . '</div>
        </div>
        <div class="card card-warning">
            <div class="card-header">Total HODs</div>
            <div class="card-value">' . htmlspecialchars($hod_count) . '</div>
        </div>
        <div class="card card-danger">
            <div class="card-header">Total Printing Unit Staff</div>
            <div class="card-value">' . htmlspecialchars($printing_count) . '</div>
        </div>
    </div>';

if ($isAjax) {
    echo $dashboard_content;
    $conn->close();
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Ardhi ID's System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
            cursor: pointer;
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
        .card-info::before {
            background-color: blue;
        }
        .card-warning::before {
            background-color: orange;
        }
        .card-danger::before {
            background-color: purple;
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
            position: relative;
            max-width: 98%;
            margin-left: auto;
            margin-right: auto;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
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
        .alert-dismissible .btn-close {
            position: absolute;
            top: 10px;
            right: 10px;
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
        .swal2-popup {
            margin-top: 0px !important;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">ARU ID's SYSTEM - Admin</div>
        <div class="sidebar-menu">
            <a class="menu-item active" data-page="home.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a class="menu-item" data-page="manage_students.php"><i class="fas fa-users"></i> Manage Students</a>
            <a class="menu-item" data-page="manage_bursars.php"><i class="fas fa-user-tie"></i> Manage Bursars</a>
            <a class="menu-item" data-page="manage_hods.php"><i class="fas fa-user-cog"></i> Manage HODs</a>
            <a class="menu-item" data-page="manage_printing_units.php"><i class="fas fa-print"></i> Manage Printing Units</a>
            <a class="menu-item" data-page="change_password.php"><i class="fas fa-key"></i> Change Password</a>
            <a href="logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    <div class="main-content">
        <div class="header">
            <h2>Admin Dashboard</h2>
            <div class="user-info">
                <div class="user-text">
                    <span class="welcome-text">Welcome:</span>
                    <b><?php echo htmlspecialchars($admin_name); ?></b>
                </div>
            </div>
        </div>
        <div class="content-area" id="content-area">
            <?php echo $dashboard_content; ?>
        </div>
        <div class="footer">
            © <?php echo date('Y'); ?> Ardhi ID's System. All rights reserved.
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function animateCards() {
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('animate-kudunda');
                    setTimeout(() => card.classList.remove('animate-kudunda'), 600);
                }, index * 200);
            });
        }

        function ensureMessageContainer() {
            let messageContainer = document.getElementById('message-container');
            if (!messageContainer) {
                messageContainer = document.createElement('div');
                messageContainer.id = 'message-container';
                document.getElementById('content-area').prepend(messageContainer);
            }
            return messageContainer;
        }

        function dismissAlerts(container) {
            container.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 1s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 1000);
            });
        }

        function loadPage(page, callback) {
            fetch(page, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(response => {
                    if (!response.ok) throw new Error(`HTTP error! Status: ${response.status} ${response.statusText}`);
                    return response.text();
                })
                .then(data => {
                    const contentArea = document.getElementById('content-area');
                    contentArea.innerHTML = data;
                    const messageContainer = ensureMessageContainer();
                    if (callback) callback();
                    initializeDeleteHandlers();
                    const scripts = contentArea.getElementsByTagName('script');
                    for (let script of scripts) {
                        try {
                            eval(script.innerHTML);
                        } catch (e) {
                            console.error('Script evaluation error:', e);
                        }
                    }
                })
                .catch(error => {
                    const messageContainer = ensureMessageContainer();
                    messageContainer.innerHTML = `<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        Error loading content: ${error.message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>`;
                    setTimeout(() => dismissAlerts(messageContainer), 5000);
                });
        }

        function initializeDeleteHandlers() {
            const deleteButtons = document.querySelectorAll('.delete-user');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const url = this.href;
                    const typeMatch = url.match(/type=([^&]+)/);
                    const userType = typeMatch ? typeMatch[1].replace('_', ' ') : 'user';
                    const pageToLoad = `manage_${typeMatch ? typeMatch[1] : 'students'}s.php`;
                    const messageContainer = ensureMessageContainer();

                    Swal.fire({
                        title: `Confirm Deletion of ${userType}`,
                        text: `Are you sure you want to delete this ${userType}?`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Delete',
                        cancelButtonText: 'Cancel',
                        buttonsStyling: false,
                        position: 'top',
                        customClass: {
                            popup: 'custom-swal-popup',
                            title: 'custom-swal-title',
                            htmlContainer: 'custom-swal-text',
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
                                        return response.text().then(text => {
                                            throw new Error(`HTTP error! Status: ${response.status} ${response.statusText} - ${text}`);
                                        });
                                    }
                                    return response.json();
                                })
                                .then(data => {
                                    messageContainer.innerHTML = `<div class="alert alert-${data.type} alert-dismissible fade show" role="alert">
                                        ${data.message}
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>`;
                                    setTimeout(() => dismissAlerts(messageContainer), 5000);
                                    if (data.type === 'success') {
                                        setTimeout(() => {
                                            const tableContainer = document.querySelector('.table-container');
                                            const page = tableContainer ? tableContainer.getAttribute('data-page') : pageToLoad;
                                            loadPage(page, animateCards);
                                        }, 1000);
                                    }
                                })
                                .catch(error => {
                                    console.error('Delete error:', error);
                                    messageContainer.innerHTML = `<div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        Error deleting ${userType}: ${error.message}
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>`;
                                    setTimeout(() => dismissAlerts(messageContainer), 5000);
                                });
                        }
                    });
                });
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            animateCards();

            const menuItems = document.querySelectorAll('.menu-item');
            menuItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    if (this.getAttribute('href')) return;
                    e.preventDefault();
                    menuItems.forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    const page = this.getAttribute('data-page');
                    loadPage(page, animateCards);
                });
            });

            <?php if (isset($_SESSION['message'])): ?>
                const messageContainer = ensureMessageContainer();
                messageContainer.innerHTML = `<div class="alert alert-<?php echo htmlspecialchars($_SESSION['type']); ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($_SESSION['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>`;
                setTimeout(() => dismissAlerts(messageContainer), 5000);
                <?php unset($_SESSION['message'], $_SESSION['type']); ?>
            <?php endif; ?>
        });
    </script>
    <style>
        .custom-swal-popup {
            background-color: #f0f8ff;
            border: 1px solid #d3d3d3;
            border-radius: 5px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            margin-top: 0px !important;
        }
        .custom-swal-title {
            font-size: 18px;
            font-weight: 500;
            color: #333;
            margin-bottom: 10px;
        }
        .custom-swal-text {
            font-size: 14px;
            color: #555;
        }
        .custom-swal-confirm {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: bold;
            margin-right: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .custom-swal-confirm:hover {
            background: linear-gradient(45deg, #ee5a24, #ff6b6b);
            transform: translateY(-2px);
        }
        .custom-swal-cancel {
            background: linear-gradient(45deg, #74b9ff, #0984e3);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .custom-swal-cancel:hover {
            background: linear-gradient(45deg, #0984e3, #74b9ff);
            transform: translateY(-2px);
        }
    </style>
</body>
</html>