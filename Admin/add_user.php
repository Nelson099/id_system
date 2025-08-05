<?php
session_start();
require_once '../database/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        echo json_encode(['type' => 'danger', 'message' => 'Unauthorized access']);
        exit();
    }
    header("Location: login.php");
    exit();
}

if (!isset($_GET['type'])) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        echo json_encode(['type' => 'danger', 'message' => 'Invalid or missing user type']);
        exit();
    }
    $_SESSION['message'] = "Invalid or missing user type";
    $_SESSION['type'] = "danger";
    header("Location: dashboard.php");
    exit();
}

$type = filter_input(INPUT_GET, 'type', FILTER_SANITIZE_STRING);
$valid_types = ['bursar', 'hod', 'printing_unit'];

if (!in_array($type, $valid_types)) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        echo json_encode(['type' => 'danger', 'message' => 'Invalid user type']);
        exit();
    }
    $_SESSION['message'] = "Invalid user type";
    $_SESSION['type'] = "danger";
    header("Location: dashboard.php");
    exit();
}

$departmentsBySchool = [
    'SACEM' => ['Building Economics', 'Architecture', 'Interior Design'],
    'SERBI' => ['Geospatial Sciences and Technology', 'Computer Systems and Mathematics', 'Business Studies', 'Land Management and Valuation'],
    'SEES' => ['Civil and Environmental Engineering', 'Environmental Science and Management'],
    'SSPSS' => ['Urban and Regional Planning', 'Economics and Social Studies']
];

$schools = array_keys($departmentsBySchool);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $required_fields = [];
        switch ($type) {
            case 'bursar':
                $required_fields = ['first_name', 'last_name', 'email', 'password', 'confirm_password'];
                break;
            case 'hod':
                $required_fields = ['first_name', 'last_name', 'email', 'school', 'department', 'password', 'confirm_password'];
                break;
            case 'printing_unit':
                $required_fields = ['first_name', 'last_name', 'email', 'role', 'password', 'confirm_password'];
                break;
        }

        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception(ucfirst(str_replace('_', ' ', $field)) . " is required");
            }
        }

        if ($_POST['password'] !== $_POST['confirm_password']) {
            throw new Exception("Passwords do not match");
        }

        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        if (!$email) {
            throw new Exception("Invalid email address");
        }

        // Validate school and department for HOD
        if ($type === 'hod') {
            if (!isset($departmentsBySchool[$_POST['school']]) || !in_array($_POST['department'], $departmentsBySchool[$_POST['school']])) {
                throw new Exception("Invalid school or department selection");
            }
        }

        $check_email_sql = "SELECT id FROM $type WHERE email = ?";
        $check_stmt = $conn->prepare($check_email_sql);
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        if ($check_result->num_rows > 0) {
            throw new Exception("Email already exists");
        }
        $check_stmt->close();

        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $sql = "";
        $params = [];
        $types = "";
        switch ($type) {
            case 'bursar':
                $sql = "INSERT INTO bursar (first_name, last_name, email, password) VALUES (?, ?, ?, ?)";
                $params = [$_POST['first_name'], $_POST['last_name'], $email, $password];
                $types = "ssss";
                break;
            case 'hod':
                $sql = "INSERT INTO hod (first_name, last_name, email, school, department, password) VALUES (?, ?, ?, ?, ?, ?)";
                $params = [$_POST['first_name'], $_POST['last_name'], $email, $_POST['school'], $_POST['department'], $password];
                $types = "ssssss";
                break;
            case 'printing_unit':
                $sql = "INSERT INTO printing_unit (first_name, last_name, email, role, password) VALUES (?, ?, ?, ?, ?)";
                $params = [$_POST['first_name'], $_POST['last_name'], $email, $_POST['role'], $password];
                $types = "sssss";
                break;
        }

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        if ($stmt->execute()) {
            echo json_encode([
                'type' => 'success',
                'message' => ucfirst(str_replace('_', ' ', $type)) . " added successfully",
                'redirect' => "manage_{$type}s.php"
            ]);
        } else {
            throw new Exception("Failed to add " . str_replace('_', ' ', $type));
        }
        $stmt->close();
        $conn->close();
        exit();
    } catch (Exception $e) {
        echo json_encode(['type' => 'danger', 'message' => $e->getMessage()]);
        $conn->close();
        exit();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add <?php echo ucfirst(str_replace('_', ' ', $type)); ?> - Ardhi ID's System</title>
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
            padding: 15px;
            text-align: center;
            background-color: rgba(0,0,0,0.1);
            font-weight: bold;
            font-size: 16px;
            letter-spacing: 0.5px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .sidebar-menu {
            flex-grow: 1;
            padding-top: 15px;
        }
        .menu-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            color: #e3f2fd;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 14px;
            cursor: pointer;
        }
        .menu-item i {
            margin-right: 10px;
            font-size: 16px;
            width: 20px;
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
            padding: 20px;
            background: #fdfdfd;
            height: 100vh;
            overflow-y: auto;
        }
        .header {
            background-color: #ffffff;
            padding: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 8px;
        }
        .user-info {
            display: flex;
            align-items: center;
        }
        .user-text {
            color: #1565c0;
            font-size: 16px;
            font-weight: 500;
            margin-right: 10px;
        }
        .welcome-text {
            color: #90a4ae;
            font-size: 13px;
            font-style: italic;
            display: block;
        }
        .content-area {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            min-height: 400px;
        }
        .form-container {
            max-width: 400px;
            margin: 0 auto;
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background-color: #f9f9f9;
        }
        .form-label {
            font-size: 14px;
            font-weight: 500;
            color: #333;
            margin-bottom: 5px;
        }
        .form-control, .form-select {
            font-size: 14px;
            padding: 8px;
            height: 38px;
            border-radius: 6px;
            max-width: 100%;
        }
        .form-control:focus, .form-select:focus {
            border-color: #1565c0;
            box-shadow: 0 0 5px rgba(21, 101, 192, 0.3);
        }
        .btn-primary {
            background-color: #1565c0;
            border: none;
            padding: 8px 16px;
            font-size: 14px;
            border-radius: 6px;
            transition: background-color 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #0d47a1;
        }
        .btn-secondary {
            background-color: #6c757d;
            border: none;
            padding: 8px 16px;
            font-size: 14px;
            border-radius: 6px;
            transition: background-color 0.3s ease;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        .alert {
            padding: 10px 12px;
            margin-bottom: 15px;
            border-radius: 4px;
            position: relative;
            max-width: 98%;
            margin-left: auto;
            margin-right: auto;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        .alert-dismissible .btn-close {
            position: absolute;
            top: 8px;
            right: 8px;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">ARU ID's SYSTEM - Admin</div>
        <div class="sidebar-menu">
            <a class="menu-item" data-page="home.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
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
            <h2>Add <?php echo ucfirst(str_replace('_', ' ', $type)); ?></h2>
            <div class="user-info">
                <div class="user-text">
                    <span class="welcome-text">Welcome:</span>
                    <b><?php echo htmlspecialchars($_SESSION['admin_name']); ?></b>
                </div>
            </div>
        </div>
        <div class="content-area" id="content-area">
            <div id="message-container">
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($_SESSION['type']); ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($_SESSION['message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['message'], $_SESSION['type']); ?>
                <?php endif; ?>
            </div>
            <div class="form-container">
                <h4>Add <?php echo ucfirst(str_replace('_', ' ', $type)); ?></h4>
                <form id="add-user-form" method="POST" action="">
                    <?php if ($type === 'bursar'): ?>
                        <div class="mb-3">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                    <?php elseif ($type === 'hod'): ?>
                        <div class="mb-3">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="school" class="form-label">School</label>
                            <select class="form-select" id="school" name="school" required>
                                <option value="">Select School</option>
                                <?php foreach ($schools as $school): ?>
                                    <option value="<?php echo htmlspecialchars($school); ?>"><?php echo htmlspecialchars($school); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="department" class="form-label">Department</label>
                            <select class="form-select" id="department" name="department" required>
                                <option value="">Select Department</option>
                            </select>
                        </div>
                    <?php elseif ($type === 'printing_unit'): ?>
                        <div class="mb-3">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="role" class="form-label">Role</label>
                            <input type="text" class="form-control" id="role" name="role" required>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    <div class="d-flex justify-content-between">
                        <button type="submit" class="btn btn-primary">Add <?php echo ucfirst(str_replace('_', ' ', $type)); ?></button>
                        <a href="manage_<?php echo $type; ?>s.php" class="btn btn-secondary" data-page="manage_<?php echo $type; ?>s.php">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // School-to-department mapping
        const schoolDepartments = <?php echo json_encode($departmentsBySchool); ?>;

        // Update department dropdown based on selected school
        document.getElementById('school')?.addEventListener('change', function() {
            const school = this.value;
            const departmentSelect = document.getElementById('department');
            departmentSelect.innerHTML = '<option value="">Select Department</option>';
            if (school && schoolDepartments[school]) {
                schoolDepartments[school].forEach(dept => {
                    const option = document.createElement('option');
                    option.value = dept;
                    option.textContent = dept;
                    departmentSelect.appendChild(option);
                });
            }
        });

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

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('add-user-form');
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                const messageContainer = ensureMessageContainer();

                if (password !== confirmPassword) {
                    messageContainer.innerHTML = `<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        Passwords do not match
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>`;
                    setTimeout(() => dismissAlerts(messageContainer), 5000);
                    return;
                }

                const formData = new FormData(form);
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData,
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
                    if (data.type === 'success' && data.redirect) {
                        setTimeout(() => {
                            loadPage(data.redirect);
                            const menuItems = document.querySelectorAll('.menu-item');
                            menuItems.forEach(item => {
                                if (item.getAttribute('data-page') === data.redirect) {
                                    menuItems.forEach(i => i.classList.remove('active'));
                                    item.classList.add('active');
                                }
                            });
                        }, 1000);
                    }
                })
                .catch(error => {
                    messageContainer.innerHTML = `<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        Error: ${error.message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>`;
                    setTimeout(() => dismissAlerts(messageContainer), 5000);
                });
            });

            const menuItems = document.querySelectorAll('.menu-item');
            menuItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    if (this.getAttribute('href')) return;
                    e.preventDefault();
                    menuItems.forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    const page = this.getAttribute('data-page');
                    loadPage(page);
                });
            });
        });
    </script>
</body>
</html>