<?php
session_start();

if (!isset($_SESSION['bursar_id'])) {
    header("Location: login.php");
    exit();
}

require_once('../database/db_connect.php');

// Handle payment verification or rejection
if (isset($_GET['action'], $_GET['payment_id'], $_GET['student_id'])) {
    $action = $_GET['action'];
    $payment_id = intval($_GET['payment_id']);
    $student_id = intval($_GET['student_id']);
    $bursar_id = $_SESSION['bursar_id'];

    if ($action === 'verify' || $action === 'reject') {
        $status = ($action === 'verify') ? 'bursar_verified' : 'bursar_rejected';
        $bursar_verified = ($action === 'verify') ? TRUE : FALSE;
        $rejection_reason = ($action === 'reject') ? 'invalid payment' : '';

        $sql = "UPDATE payments SET 
                verification_status = ?, 
                bursar_verified = ?, 
                bursar_verified_by = ?, 
                bursar_verified_at = NOW(), 
                rejection_reason = ?
                WHERE id = ? AND student_id = ?";

        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            die("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("siissi", $status, $bursar_verified, $bursar_id, $rejection_reason, $payment_id, $student_id);

        if ($stmt->execute()) {
            $_SESSION['success_message'] = ($action === 'verify') ? "Student's payment has been verified successfully" : "Student's payment has been rejected successfully";
        } else {
            $_SESSION['error_message'] = "Error updating payment status: " . $stmt->error;
        }

        $stmt->close();

        header("Location: dashboard.php?load=verify.php");
        exit();
    }
}

// SQL query to fetch payments and loss reports, checking is_printed
$sql = "SELECT s.*, p.id AS payment_id, p.file_path, p.verification_status, p.rejection_reason, 
               lr.id AS loss_report_id, lr.status AS loss_report_status
        FROM student s 
        INNER JOIN (
            SELECT p1.*
            FROM payments p1
            WHERE p1.uploaded_at = (
                SELECT MAX(p2.uploaded_at)
                FROM payments p2
                WHERE p2.student_id = p1.student_id
            )
        ) p ON s.id = p.student_id 
        LEFT JOIN (
            SELECT lr1.*
            FROM loss_reports lr1
            WHERE lr1.id = (
                SELECT MAX(lr2.id)
                FROM loss_reports lr2
                WHERE lr2.student_id = lr1.student_id
            )
        ) lr ON s.id = lr.student_id
        WHERE p.file_path IS NOT NULL
        ORDER BY p.uploaded_at DESC, s.reg_no ASC";

$result = $conn->query($sql);
if ($result === false) {
    die("Query failed: " . $conn->error);
}

// Check if any student has a loss report and is_printed = 1
$has_loss_report = false;
$result->data_seek(0);
while ($row = $result->fetch_assoc()) {
    if (!empty($row['loss_report_id']) && $row['is_printed'] == 1 && $row['loss_report_status'] != 'approved') {
        $has_loss_report = true;
        break;
    }
}
$result->data_seek(0);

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
    .badge-paid {
        background-color: #d4edda;
        color: #155724;
    }
    .badge-not-paid {
        background-color: #f8d7da;
        color: #721c24;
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
    <h2>Student Payment Verification</h2>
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
                            <th>Registration Number</th>
                            <th>School</th>
                            <th>Department</th>
                            <th>Programme</th>
                            <th>Year of Study</th>
                            <th>GePG Receipt</th>
                            <th>Status</th>
                            <th>Actions</th>
                            <?php if ($has_loss_report): ?>
                                <th>Loss Report Payment Status</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sno = 1; 
                        while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $sno++; ?></td>
                            <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['second_name'] . ' ' . $row['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['reg_no']); ?></td>
                            <td><?php echo htmlspecialchars($row['school']); ?></td>
                            <td><?php echo htmlspecialchars($row['department']); ?></td>
                            <td><?php echo htmlspecialchars($row['course']); ?></td>
                            <td><?php echo htmlspecialchars($row['year'] ?? 'N/A'); ?></td>
                            <td>
                                <?php 
                                $fileFullPath = __DIR__ . '/../' . $row['file_path'];
                                if ($row['file_path'] && file_exists($fileFullPath)): ?>
                                    <a href="view_receipt.php?student_id=<?php echo $row['id']; ?>&payment_id=<?php echo $row['payment_id']; ?>" target="_blank" class="btn btn-info btn-sm">
                                        <i class="fas fa-file-pdf"></i> View Receipt
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No Receipt</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $status_class = 'bg-secondary';
                                $status_text = 'No Payment';

                                if ($row['file_path']) {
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
                            </td>
                            <td>
                                <?php if ($row['file_path']): ?>
                                    <?php if (empty($row['verification_status']) || $row['verification_status'] === 'pending'): ?>
                                        <a href="verify.php?action=verify&payment_id=<?php echo $row['payment_id']; ?>&student_id=<?php echo $row['id']; ?>" 
                                           class="btn btn-success btn-sm me-1"
                                           onclick="return confirm('Are you sure you want to VERIFY this payment?');"
                                           title="Verify Payment">
                                            Verify
                                        </a>
                                        <a href="verify.php?action=reject&payment_id=<?php echo $row['payment_id']; ?>&student_id=<?php echo $row['id']; ?>" 
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Are you sure you want to REJECT this payment?');"
                                           title="Reject Payment">
                                            Reject
                                        </a>
                                    <?php elseif ($row['verification_status'] === 'bursar_rejected'): ?>
                                        <i class="fas fa-times text-danger icon-status" title="Rejected"></i>
                                    <?php elseif ($row['verification_status'] === 'bursar_verified'): ?>
                                        <i class="fas fa-check text-success icon-status" title="Verified"></i>
                                    <?php else: ?>
                                        <span class="text-muted">No action</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">No action</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($has_loss_report && $row['loss_report_id'] && $row['is_printed'] == 1 && $row['loss_report_status'] != 'approved'): ?>
                                <td>
                                    <span class="badge <?php echo $row['loss_report_status'] === 'approved' ? 'badge-paid' : 'badge-not-paid'; ?>">
                                        <?php echo $row['loss_report_status'] === 'approved' ? 'Paid' : 'Not Paid'; ?>
                                    </span>
                                </td>
                            <?php else: ?>
                                <td><span class="text-muted">-</span></td>
                            <?php endif; ?>
                        </tr>
                        <?php endwhile; ?>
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
        <title>Verify Students - Bursar Dashboard</title>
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