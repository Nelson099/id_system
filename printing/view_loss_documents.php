<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['printing_unit_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
require_once('../database/db_connect.php');

// Check if student_id is provided
if (!isset($_GET['student_id'])) {
    die("Error: Student ID not provided.");
}

// Sanitize student_id
$student_id = intval($_GET['student_id']);

// Query to fetch the latest loss report for the student
$sql = "SELECT gepg_receipt, police_report 
        FROM loss_reports 
        WHERE student_id = ? 
        ORDER BY id DESC 
        LIMIT 1";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    error_log("Prepare failed: " . $conn->error);
    die("Database error: Unable to prepare statement.");
}
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>Loss Report Documents</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --primary-light: #3b82f6;
            --secondary-color: #64748b;
            --success-color: #059669;
            --warning-color: #d97706;
            --danger-color: #dc2626;
            --light-bg: #f8fafc;
            --white: #ffffff;
            --border-color: #e2e8f0;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --border-radius: 0.75rem;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .dropdown-menu,
        .dropdown-toggle,
        select,
        .form-select,
        .form-control[multiple],
        .dropdown-item {
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .dropdown-menu::-webkit-scrollbar,
        .dropdown-toggle::-webkit-scrollbar,
        select::-webkit-scrollbar,
        .form-select::-webkit-scrollbar,
        .form-control[multiple]::-webkit-scrollbar,
        .dropdown-item::-webkit-scrollbar {
            display: none;
        }

        .dropdown-menu {
            max-height: 200px;
            overflow-y: auto;
        }

        .main-container {
            width: 95vw;
            max-width: 1200px;
            height: 95vh;
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
        }

        .header-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: var(--white);
            padding: 1.5rem 2rem;
            position: relative;
            overflow: hidden;
        }

        .header-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.05)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .header-content {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .header-title {
            font-size: 1.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .back-button {
            color: var(--white);
            background: var(--primary-color);
            border: 1px solid var(--primary-dark);
            padding: 0.5rem 1.5rem;
            border-radius: 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .back-button:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .back-button:active {
            transform: translateY(0);
            box-shadow: var(--shadow-sm);
        }

        .content-section {
            flex: 1;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            overflow: hidden;
        }

        .document-viewer {
            width: 100%;
            max-width: 800px;
            height: calc(100% - 80px);
            background: var(--light-bg);
            border-radius: var(--border-radius);
            border: 2px solid var(--border-color);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .document-grid {
            display: flex;
            flex-direction: column;
            height: 100%;
            gap: 1rem;
            padding: 1rem;
        }

        .document-item {
            flex: 1;
            background: var(--white);
            border-radius: calc(var(--border-radius) - 0.25rem);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
        }

        .document-label {
            background: linear-gradient(90deg, var(--secondary-color) 0%, #475569 100%);
            color: var(--white);
            padding: 0.75rem 1rem;
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .document-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .document-content img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            border-radius: 0.5rem;
            box-shadow: var(--shadow-sm);
        }

        .document-content iframe {
            width: 100%;
            height: 100%;
            border: none;
            border-radius: 0.5rem;
        }

        .alert-custom {
            background: linear-gradient(135deg, var(--warning-color) 0%, #ea580c 100%);
            color: var(--white);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            text-align: center;
            font-weight: 600;
            box-shadow: var(--shadow-md);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            max-width: 600px;
            margin: 2rem auto;
        }

        .alert-danger {
            background: linear-gradient(135deg, var(--danger-color) 0%, #b91c1c 100%);
        }

        .button-container {
            width: 100%;
            max-width: 800px;
            display: flex;
            justify-content: flex-end;
            margin-top: 1rem;
        }

        .dashboard-embedded .main-container {
            width: 100%;
            height: 100vh;
            border-radius: 0;
            box-shadow: none;
        }

        .dashboard-embedded body {
            background: var(--white);
        }

        @media (max-width: 768px) {
            .main-container {
                width: 100vw;
                height: 100vh;
                border-radius: 0;
            }
            
            .header-title {
                font-size: 1.5rem;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .content-section {
                padding: 1rem;
            }
            
            .document-grid {
                gap: 0.5rem;
                padding: 0.5rem;
            }
            
            .button-container {
                justify-content: center;
            }
            
            .back-button {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="header-section">
            <div class="header-content">
                <h1 class="header-title">
                    <i class="fas fa-file-alt"></i>
                    Loss Report Documents
                </h1>
            </div>
        </div>
        
        <div class="content-section">
            <?php if ($result->num_rows > 0): ?>
                <?php $row = $result->fetch_assoc(); ?>
                <?php 
                $base_path = "../Uploads/loss_reports/";
                $gepg_receipt = $row['gepg_receipt'] ? $base_path . htmlspecialchars($row['gepg_receipt']) : null;
                $police_report = $row['police_report'] ? $base_path . htmlspecialchars($row['police_report']) : null;
                ?>
                
                <?php if (($police_report && file_exists($police_report)) || ($gepg_receipt && file_exists($gepg_receipt))): ?>
                    <div class="document-viewer" id="document-content">
                        <div class="document-grid">
                            <?php if ($police_report && file_exists($police_report)): ?>
                                <div class="document-item">
                                    <div class="document-label">
                                        <i class="fas fa-shield-alt"></i>
                                        Police Report
                                    </div>
                                    <div class="document-content">
                                        <?php 
                                        $police_ext = strtolower(pathinfo($police_report, PATHINFO_EXTENSION));
                                        if (in_array($police_ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                            <img src="<?php echo $police_report; ?>" alt="Police Report" loading="lazy">
                                        <?php elseif ($police_ext === 'pdf'): ?>
                                            <iframe src="<?php echo $police_report; ?>#toolbar=0&navpanes=0&scrollbar=0"></iframe>
                                        <?php else: ?>
                                            <div class="alert-custom">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                Unsupported file format
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($gepg_receipt && file_exists($gepg_receipt)): ?>
                                <div class="document-item">
                                    <div class="document-label">
                                        <i class="fas fa-receipt"></i>
                                        GePG Payment Receipt
                                    </div>
                                    <div class="document-content">
                                        <?php 
                                        $gepg_ext = strtolower(pathinfo($gepg_receipt, PATHINFO_EXTENSION));
                                        if (in_array($gepg_ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                            <img src="<?php echo $gepg_receipt; ?>" alt="GePG Receipt" loading="lazy">
                                        <?php elseif ($gepg_ext === 'pdf'): ?>
                                            <iframe src="<?php echo $gepg_receipt; ?>#toolbar=0&navpanes=0&scrollbar=0"></iframe>
                                        <?php else: ?>
                                            <div class="alert-custom">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                Unsupported file format
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert-custom">
                        <i class="fas fa-folder-open"></i>
                        No accessible documents found for this student
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert-custom alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    No loss report documents found for this student
                </div>
            <?php endif; ?>
            <div class="button-container">
                <a href="dashboard.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                    Back
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function initializeDashboardIntegration() {
            if (window.parent !== window) {
                document.body.classList.add('dashboard-embedded');
                window.parent.postMessage({
                    action: 'documentViewerLoaded',
                    studentId: <?php echo $student_id; ?>
                }, '*');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            initializeDashboardIntegration();
            
            const documentItems = document.querySelectorAll('.document-item');
            documentItems.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    item.style.transition = 'all 0.5s ease';
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>