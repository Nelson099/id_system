<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once('../database/db_connect.php');

// Handle approval/disapproval actions
if (isset($_GET['action'], $_GET['student_id'], $_GET['csrf_token'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_GET['csrf_token'])) {
        $_SESSION['error_message'] = "Invalid CSRF token.";
        error_log("Invalid CSRF token for student ID: " . ($_GET['student_id'] ?? 'unknown'));
        header("Location: dashboard.php?load=approve.php");
        exit();
    }

    $action = $_GET['action'];
    $student_id = intval($_GET['student_id']);
    $hod_id = $_SESSION['admin_email'];

    if (!in_array($action, ['approve', 'disapprove'])) {
        $_SESSION['error_message'] = "Invalid action specified.";
        error_log("Invalid action '$action' for student ID: $student_id");
        header("Location: dashboard.php?load=approve.php");
        exit();
    }

    $status = ($action === 'approve') ? 'approved' : 'disapproved';

    $sql = "UPDATE student SET 
            hod_approval_status = ?, 
            hod_approved_by = ?, 
            hod_approved_at = NOW()
            WHERE id = ?";

    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        $_SESSION['error_message'] = "Database error: Prepare failed.";
        error_log("Prepare failed for approval update: " . $conn->error);
        header("Location: dashboard.php?load=approve.php");
        exit();
    }

    $stmt->bind_param("ssi", $status, $hod_id, $student_id);

    if ($stmt->execute()) {
        $_SESSION['success_message'] = ($action === 'approve') ? "Student approved successfully." : "Student disapproved successfully.";
        error_log("Successfully set $status for student ID: $student_id by HOD: $hod_id");
    } else {
        $_SESSION['error_message'] = "Error updating approval status.";
        error_log("Error updating approval status for student ID: $student_id - " . $stmt->error);
    }

    $stmt->close();
    header("Location: dashboard.php?load=approve.php");
    exit();
}

// Fetch students with their latest payment status for the HOD's department
$admin_department = $_SESSION['admin_department'];
$sql = "SELECT s.id, s.first_name, s.second_name, s.last_name, s.reg_no, s.school, s.department, s.course, s.year, 
        s.hod_approval_status, s.hod_approved_by, s.hod_approved_at, s.updated_at, s.created_at,
        p.id AS payment_id, p.verification_status, p.rejection_reason 
        FROM student s 
        LEFT JOIN (
            SELECT p1.*
            FROM payments p1
            WHERE p1.uploaded_at = (
                SELECT MAX(p2.uploaded_at)
                FROM payments p2
                WHERE p2.student_id = p1.student_id
            )
        ) p ON s.id = p.student_id 
        WHERE s.department = ?
        ORDER BY s.reg_no ASC";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    $_SESSION['error_message'] = "Database error: Failed to prepare student query.";
    error_log("Prepare failed for student query: " . $conn->error);
    die("Database error: Failed to prepare student query.");
}

$stmt->bind_param("s", $admin_department);
if (!$stmt->execute()) {
    $_SESSION['error_message'] = "Database error: Failed to execute student query.";
    error_log("Execute failed for student query: " . $stmt->error);
    die("Database error: Failed to execute student query.");
}

$result = $stmt->get_result();
if ($result === false) {
    $_SESSION['error_message'] = "Database error: Query failed.";
    error_log("Query failed: " . $conn->error);
    die("Database error: Query failed.");
}

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest';

ob_start();
?>
<style>
    .container {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #ffffff;
        border-radius: 10px;
        box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        padding: 30px;
        margin: 20px auto;
        max-width: 1200px;
    }
    h2 {
        color: #1565c0;
        font-weight: 500;
        margin-bottom: 20px;
        text-align: center;
    }
    .alert {
        padding: 12px 15px;
        margin-bottom: 20px;
        border-radius: 4px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        opacity: 1;
        transition: opacity 0.5s ease-in-out;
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
    .card {
        border: none;
        border-radius: 10px;
        overflow: hidden;
    }
    .card-body {
        padding: 20px;
    }
    .table {
        background: #ffffff;
        border-radius: 8px;
        overflow: hidden;
    }
    .table-primary {
        background: linear-gradient(to right, #42a5f5, #1e88e5);
        color: white;
    }
    .table th, .table td {
        vertical-align: middle;
        padding: 12px;
    }
    .badge {
        padding: 8px 12px;
        font-size: 14px;
        border-radius: 4px;
    }
    .text-muted {
        color: #6c757d !important;
        font-style: italic;
    }
    .icon-status {
        font-size: 18px;
        display: inline-block;
        width: 24px;
        text-align: center;
    }
</style>
<div class="container">
    <h2>Approve Students - <?php echo htmlspecialchars($admin_department); ?></h2>
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_message']); ?></div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error_message']); ?></div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>Sno</th>
                            <th>Student Name</th>
                            <th>Reg No#</th>
                            <th>School</th>
                            <th>Department</th>
                            <th>Programme</th>
                            <th>Year</th>
                            <th>Payment Status</th>
                            <th>Approval Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sno = 1; 
                        if ($result->num_rows === 0) {
                            echo '<tr><td colspan="10" class="text-center">No students found for ' . htmlspecialchars($admin_department) . '</td></tr>';
                        } else {
                            while ($row = $result->fetch_assoc()): 
                                // Check if student details were updated after approval
                                $details_updated_after_approval = false;
                                if (!empty($row['hod_approved_at']) && !empty($row['updated_at'])) {
                                    $approval_time = strtotime($row['hod_approved_at']);
                                    $update_time = strtotime($row['updated_at']);
                                    $details_updated_after_approval = $update_time > $approval_time;
                                }
                                
                                // Determine payment verification status
                                $is_verified = false;
                                if ($row['payment_id'] && $row['verification_status'] === 'bursar_verified') {
                                    $is_verified = true;
                                }
                                
                                // Determine if actions should be shown
                                $show_actions = true;
                                if ($row['hod_approval_status'] === 'approved' && !$details_updated_after_approval) {
                                    $show_actions = false;
                                } elseif ($row['hod_approval_status'] === 'disapproved' && !$is_verified && !$details_updated_after_approval) {
                                    $show_actions = false;
                                }
                        ?>
                            <tr>
                                <td><?php echo $sno++; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($row['first_name'] . ' ' . ($row['second_name'] ? $row['second_name'] . ' ' : '') . $row['last_name']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['reg_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['school']); ?></td>
                                <td><?php echo htmlspecialchars($row['department']); ?></td>
                                <td><?php echo htmlspecialchars($row['course']); ?></td>
                                <td><?php echo htmlspecialchars($row['year'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php
                                    $status_class = 'bg-secondary';
                                    $status_text = 'No Payment';
                                    if ($row['payment_id']) {
                                        switch ($row['verification_status']) {
                                            case 'bursar_verified':
                                                $status_class = 'bg-success';
                                                $status_text = 'Verified';
                                                break;
                                            case 'bursar_rejected':
                                                $status_class = 'bg-danger';
                                                $status_text = 'Rejected';
                                                break;
                                            default:
                                                $status_class = 'bg-warning';
                                                $status_text = 'Pending';
                                        }
                                    }
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                    <?php if ($row['rejection_reason']): ?>
                                        <br><small class="text-danger"><?php echo htmlspecialchars($row['rejection_reason']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $approval_class = 'bg-secondary';
                                    $approval_text = 'Pending';
                                    
                                    if (!empty($row['hod_approval_status'])) {
                                        if ($details_updated_after_approval) {
                                            $approval_class = 'bg-warning';
                                            $approval_text = 'Pending';
                                        } else {
                                            switch ($row['hod_approval_status']) {
                                                case 'approved':
                                                    $approval_class = 'bg-success';
                                                    $approval_text = 'Approved';
                                                    break;
                                                case 'disapproved':
                                                    $approval_class = 'bg-danger';
                                                    $approval_text = 'Disapproved';
                                                    break;
                                            }
                                        }
                                    }
                                    ?>
                                    <span class="badge <?php echo $approval_class; ?>"><?php echo $approval_text; ?></span>
                                </td>
                                <td>
                                    <?php if ($show_actions): ?>
                                        <div class="d-flex gap-2">
                                            <a href="approve.php?action=approve&student_id=<?php echo $row['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" 
                                               class="btn btn-sm btn-success"
                                               onclick="return confirm('Are you sure you want to APPROVE this student?');">
                                                Approve
                                            </a>
                                            <a href="approve.php?action=disapprove&student_id=<?php echo $row['id']; ?>&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Are you sure you want to DISAPPROVE this student?');">
                                                Disapprove
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <?php if ($row['hod_approval_status'] === 'approved'): ?>
                                            <span class="text-success icon-status">✓</span>
                                        <?php elseif ($row['hod_approval_status'] === 'disapproved'): ?>
                                            <span class="text-danger icon-status">✗</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => {
                    alert.remove();
                }, 500);
            }, 5000);
        });
    });
</script>
<?php
$stmt->close();
$content = ob_get_clean();

if ($isAjax) {
    echo $content;
} else {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Approve Students - HOD Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <?php echo $content; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}
?>