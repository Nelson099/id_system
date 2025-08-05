<?php
session_start();

if (!isset($_SESSION['printing_unit_id'])) {
    header("Location: login.php");
    exit();
}

require_once('../database/db_connect.php');

// Handle accept/reject/cancel actions
if (isset($_GET['action'], $_GET['loss_report_id'], $_GET['student_id'])) {
    $action = $_GET['action'];
    $loss_report_id = intval($_GET['loss_report_id']);
    $student_id = intval($_GET['student_id']);
    $printing_unit_id = $_SESSION['printing_unit_id'];

    if ($action === 'accept' || $action === 'reject') {
        $status = ($action === 'accept') ? 'approved' : 'rejected';

        // Begin transaction
        $conn->begin_transaction();

        try {
            // Update loss report status
            $sql = "UPDATE loss_reports SET 
                    status = ? 
                    WHERE id = ? AND student_id = ? AND status = 'pending'";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("sii", $status, $loss_report_id, $student_id);
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            if ($stmt->affected_rows > 0) {
                $_SESSION['success_message'] = "Loss report " . ($action === 'accept' ? 'accepted' : 'rejected') . " successfully";
                // If approved, reset is_printed to 0 to allow regeneration
                if ($action === 'accept') {
                    $sql_reset = "UPDATE student SET is_printed = 0 WHERE id = ?";
                    $stmt_reset = $conn->prepare($sql_reset);
                    if ($stmt_reset === false) {
                        throw new Exception("Prepare failed for reset: " . $conn->error);
                    }
                    $stmt_reset->bind_param("i", $student_id);
                    if (!$stmt_reset->execute()) {
                        throw new Exception("Execute failed for reset: " . $stmt_reset->error);
                    }
                    $stmt_reset->close();
                }
            } else {
                $_SESSION['error_message'] = "No changes made to the loss report. It may have already been processed.";
            }
            $stmt->close();
            $conn->commit();
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Transaction failed: " . $e->getMessage());
            $_SESSION['error_message'] = "Error updating loss report: " . $e->getMessage();
        }

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            $response = [
                'type' => isset($_SESSION['success_message']) ? 'success' : 'error',
                'message' => isset($_SESSION['success_message']) ? $_SESSION['success_message'] : ($_SESSION['error_message'] ?? 'Unknown error'),
                'action' => $action,
                'loss_report_id' => $loss_report_id,
                'student_id' => $student_id
            ];
            echo json_encode($response);
            exit();
        }

        header("Location: all_student.php");
        exit();
    }
}

// Handle cancellation message via AJAX
if (isset($_GET['set_cancel_message']) && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    $action_type = $_GET['action_type'] ?? 'unknown';
    $_SESSION['info_message'] = "The {$action_type} action was cancelled.";
    header('Content-Type: application/json');
    echo json_encode(['type' => 'info', 'message' => $_SESSION['info_message']]);
    exit();
}

// Fetch approved students with their latest loss report status and documents
$sql = "SELECT s.id, s.first_name, s.second_name, s.last_name, s.reg_no, s.school, s.department, s.course, s.year,
               lr.id AS loss_report_id, lr.status AS loss_report_status, lr.gepg_receipt, lr.police_report, lr.id_generated
        FROM student s
        LEFT JOIN loss_reports lr ON s.id = lr.student_id
        WHERE s.hod_approval_status = 'approved'
        AND (lr.id IS NULL OR lr.id = (SELECT MAX(id) FROM loss_reports WHERE student_id = s.id))
        ORDER BY s.reg_no ASC";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    error_log("Prepare failed for fetch query: " . $conn->error);
    die("Prepare failed: " . $conn->error);
}

$stmt->execute();
$result = $stmt->get_result();
if ($result === false) {
    error_log("Query failed: " . $conn->error);
    die("Query failed: " . $conn->error);
}

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

ob_start();
?>
<style>
body {
    font-size: 14px;
}
.container-fluid {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #ffffff;
    border-radius: 10px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
    padding: 20px;
    margin: 15px auto;
    max-width: 98%;
    overflow-x: auto;
}
h2 {
    color: #1565c0;
    font-weight: 500;
    margin-bottom: 20px;
    text-align: center;
    font-size: 1.5rem;
}
.card {
    border: none;
    border-radius: 10px;
    overflow: hidden;
}
.card-body {
    padding: 15px;
    overflow-x: auto;
}
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    margin-bottom: 0;
}
.table {
    background: #ffffff;
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 0;
    min-width: 1100px;
    width: 100%;
    font-size: 13px;
}
.table-primary {
    background: linear-gradient(to right, #42a5f5, #1e88e5);
    color: white;
}
.table th, .table td {
    vertical-align: middle;
    padding: 8px 6px;
    border: 1px solid #dee2e6;
    word-wrap: break-word;
    max-width: 150px;
}
.table th {
    font-weight: 600;
    font-size: 12px;
    text-align: center;
    white-space: nowrap;
}
.table td {
    font-size: 12px;
}
.col-sn { width: 40px; max-width: 40px; }
.col-name { width: 180px; max-width: 180px; }
.col-reg { width: 120px; max-width: 120px; }
.col-school { width: 120px; max-width: 120px; }
.col-dept { width: 140px; max-width: 140px; }
.col-course { width: 140px; max-width: 140px; }
.col-year { width: 60px; max-width: 60px; text-align: center; }
.col-status { width: 100px; max-width: 100px; text-align: center; }
.col-docs { width: 100px; max-width: 100px; text-align: center; }
.col-actions { width: 120px; max-width: 120px; text-align: center; }
.table th.col-actions, .table td.col-actions {
    border: none;
}
.table tfoot td {
    padding: 15px;
    text-align: right;
    background: #f8f9fa;
    border-top: 2px solid #dee2e6;
}
.alert {
    padding: 12px 15px;
    margin-bottom: 15px;
    border-radius: 4px;
    max-width: 98%;
    margin-left: auto;
    margin-right: auto;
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
.alert-info {
    background-color: #d1ecf1;
    color: #0c5460;
    border-left: 5px solid #17a2b8;
}
.status-pending {
    color: #856404;
    background-color: #fff3cd;
    padding: 3px 6px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 500;
    display: inline-block;
    min-width: 60px;
    text-align: center;
}
.status-accepted {
    color: #155724;
    background-color: #d4edda;
    padding: 3px 6px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 500;
    display: inline-block;
    min-width: 60px;
    text-align: center;
}
.status-accepted::before {
    content: '✓ ';
}
.status-rejected {
    color: #721c24;
    background-color: #f8d7da;
    padding: 3px 6px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 500;
    display: inline-block;
    min-width: 60px;
    text-align: center;
}
.status-rejected::before {
    content: '✗ ';
}
.status-no-report {
    color: #6c757d;
    background-color: #f8f9fa;
    padding: 3px 6px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 500;
    display: inline-block;
    min-width: 60px;
    text-align: center;
}
.document-links a {
    color: #1976d2;
    text-decoration: none;
    font-size: 11px;
    padding: 2px 6px;
    border-radius: 3px;
    background-color: #e3f2fd;
    display: inline-block;
}
.document-links a:hover {
    text-decoration: none;
    background-color: #bbdefb;
}
.action-links {
    display: flex;
    flex-direction: row;
    gap: 4px;
    align-items: center;
    justify-content: center;
    flex-wrap: nowrap;
}
.action-links a {
    text-decoration: none;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 10px;
    font-weight: 500;
    min-width: 45px;
    text-align: center;
    line-height: 1.4;
}
.action-links .accept {
    color: #fff;
    background-color: #28a745;
    border: 1px solid #218838;
}
.action-links .reject {
    color: #fff;
    background-color: #dc3545;
    border: 1px solid #c82333;
}
.action-links a:hover {
    opacity: 0.8;
    transform: translateY(-1px);
}
.btn-generate {
    background: linear-gradient(45deg, #28a745, #20c997);
    border: none;
    color: white;
    font-weight: 600;
    padding: 10px 20px;
    border-radius: 6px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}
.btn-generate:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    color: white;
}
.text-truncate-custom {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    display: block;
}
@media (max-width: 768px) {
    .container-fluid {
        padding: 10px;
        margin: 10px;
    }
    .table {
        font-size: 11px;
        min-width: 1000px;
    }
    .table th, .table td {
        padding: 6px 4px;
    }
    h2 {
        font-size: 1.3rem;
    }
}
</style>
<div class="container-fluid">
    <h2>All Approved Students for IDs</h2>
    <div id="message-container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_message']); ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error_message']); ?></div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['info_message'])): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($_SESSION['info_message']); ?></div>
            <?php unset($_SESSION['info_message']); ?>
        <?php endif; ?>
    </div>
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-bordered">
                    <thead class="table-primary">
                        <tr>
                            <th class="col-sn">S/N</th>
                            <th class="col-name">Student Name</th>
                            <th class="col-reg">Reg No</th>
                            <th class="col-school">School</th>
                            <th class="col-dept">Department</th>
                            <th class="col-course">Programme</th>
                            <th class="col-year">Year</th>
                            <th class="col-status">Loss Report Status</th>
                            <th class="col-docs">Documents</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sno = 1;
                        if ($result->num_rows === 0) {
                            echo '<tr><td colspan="10" class="text-center py-4">No approved students found.</td></tr>';
                        } else {
                            while ($row = $result->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="col-sn text-center"><?php echo $sno++; ?></td>
                                <td class="col-name">
                                    <span class="text-truncate-custom" title="<?php echo htmlspecialchars($row['first_name'] . ' ' . ($row['second_name'] ? $row['second_name'] . ' ' : '') . $row['last_name']); ?>">
                                        <?php echo htmlspecialchars($row['first_name'] . ' ' . ($row['second_name'] ? $row['second_name'] . ' ' : '') . $row['last_name']); ?>
                                    </span>
                                </td>
                                <td class="col-reg">
                                    <span class="text-truncate-custom" title="<?php echo htmlspecialchars($row['reg_no']); ?>">
                                        <?php echo htmlspecialchars($row['reg_no']); ?>
                                    </span>
                                </td>
                                <td class="col-school">
                                    <span class="text-truncate-custom" title="<?php echo htmlspecialchars($row['school']); ?>">
                                        <?php echo htmlspecialchars($row['school']); ?>
                                    </span>
                                </td>
                                <td class="col-dept">
                                    <span class="text-truncate-custom" title="<?php echo htmlspecialchars($row['department']); ?>">
                                        <?php echo htmlspecialchars($row['department']); ?>
                                    </span>
                                </td>
                                <td class="col-course">
                                    <span class="text-truncate-custom" title="<?php echo htmlspecialchars($row['course']); ?>">
                                        <?php echo htmlspecialchars($row['course']); ?>
                                    </span>
                                </td>
                                <td class="col-year text-center"><?php echo htmlspecialchars($row['year']); ?></td>
                                <td class="col-status">
                                    <?php
                                    if (!$row['loss_report_id']) {
                                        echo '<span class="status-no-report">No loss report application</span>';
                                    } else {
                                        $loss_status = $row['loss_report_status'] ?? 'rejected';
                                        $status_class = match($loss_status) {
                                            'approved' => 'status-accepted',
                                            'pending' => 'status-pending',
                                            default => 'status-rejected'
                                        };
                                        $status_text = match($loss_status) {
                                            'approved' => 'Accepted' . ($row['id_generated'] ? ' (ID Generated)' : ''),
                                            'pending' => 'Pending',
                                            default => 'Rejected'
                                        };
                                        echo "<span class=\"$status_class\">$status_text</span>";
                                    }
                                    ?>
                                </td>
                                <td class="col-docs document-links">
                                    <?php if ($row['loss_report_id'] && $row['gepg_receipt'] && $row['police_report']): ?>
                                        <a href="view_loss_documents.php?student_id=<?php echo $row['id']; ?>" target="_blank" title="View Documents">
                                            View Documents
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-actions action-links">
                                    <?php if ($row['loss_report_id'] && $row['gepg_receipt'] && $row['police_report'] && $row['loss_report_status'] === 'pending'): ?>
                                        <a href="all_student.php?action=accept&loss_report_id=<?php echo $row['loss_report_id']; ?>&student_id=<?php echo $row['id']; ?>" 
                                           class="btn btn-success btn-sm me-1 accept-loss-report"
                                           title="Accept Report">
                                            Accept
                                        </a>
                                        <a href="all_student.php?action=reject&loss_report_id=<?php echo $row['loss_report_id']; ?>&student_id=<?php echo $row['id']; ?>" 
                                           class="btn btn-danger btn-sm reject-loss-report"
                                           title="Reject Report">
                                            Reject
                                        </a>
                                    <?php elseif ($row['loss_report_status'] === 'approved'): ?>
                                        <i class="fas fa-check text-success icon-status" title="Accepted<?php echo $row['id_generated'] ? ' (ID Generated)' : ''; ?>"></i>
                                    <?php elseif ($row['loss_report_status'] === 'rejected'): ?>
                                        <i class="fas fa-times text-danger icon-status" title="Rejected"></i>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        <?php } ?>
                    </tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <tfoot>
                            <tr>
                                <td colspan="10">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <button class="btn btn-generate btn-lg shadow-sm" onclick="window.location.href='print_all_ids.php'">
                                            <i class="fas fa-print me-2"></i>Generate All IDs
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

    function handleAction(event, element, actionType) {
        event.preventDefault();
        const url = element.href;
        const messageContainer = document.getElementById('message-container');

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
                        document.querySelector('.content-area').innerHTML = html;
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
                // Send cancellation message via AJAX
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
                        document.querySelector('.content-area').innerHTML = html;
                    })
                    .catch(error => {
                        console.error('Reload error:', error);
                        messageContainer.innerHTML = `<div class="alert alert-danger">Error reloading table: ${error.message}</div>`;
                    });
                })
                .catch(error => {
                    console.error('Cancel error:', error);
                    messageContainer.innerHTML = `<div class="alert alert-danger">Error processing cancellation: ${error.message}</div>`;
                });
            }
        });

        return false;
    }

    document.querySelectorAll('.accept-loss-report, .reject-loss-report').forEach(link => {
        link.addEventListener('click', function(event) {
            const actionType = this.classList.contains('accept-loss-report') ? 'accept' : 'reject';
            handleAction(event, this, actionType);
        });
    });
});
</script>
<style>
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
}
.custom-swal-confirm {
    background-color: #007bff;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 3px;
    font-size: 14px;
    margin-right: 10px;
    cursor: pointer;
}
.custom-swal-confirm:hover {
    background-color: #0056b3;
}
.custom-swal-cancel {
    background-color: #6c757d;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 3px;
    font-size: 14px;
    cursor: pointer;
}
.custom-swal-cancel:hover {
    background-color: #5a6268;
}
</style>
<?php
$stmt->close();
$conn->close();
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
    <title>All Approved Students for IDs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <?php echo $content; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}
?>