<?php
session_start();
require_once '../database/db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Fetch latest loss report
$loss_report = null;
$query = "SELECT * FROM loss_reports WHERE student_id = ? ORDER BY created_at DESC LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $loss_report = $result->fetch_assoc();
}
$stmt->close();
$conn->close();
?>

<div class="container-center">
    <div class="form-container">
        <h2 class="text-center mb-4">Loss Report Application</h2>

        <div id="message-container"></div>

        <?php if ($loss_report && !empty($loss_report['created_at'])): ?>
            <div class="upload-status <?php 
                echo ($loss_report['status'] === 'approved') ? 'verified' : 
                     ($loss_report['status'] === 'rejected' ? 'rejected' : 'pending'); ?>">
                <h5 class="mb-3">
                    <i class="fas <?php 
                        echo match($loss_report['status']) {
                            'approved' => 'fa-check-circle text-success',
                            'rejected' => 'fa-times-circle text-danger',
                            default => 'fa-clock text-warning'
                        };
                    ?>"></i>
                    Latest Loss Report Status
                </h5>
                <p class="mb-2">Uploaded: <?php echo date('F j, Y, g:i a', strtotime($loss_report['created_at'])); ?></p>
                <p class="mb-2">Status: 
                    <?php 
                        echo match($loss_report['status']) {
                            'approved' => '<span class="text-success">Approved</span>',
                            'rejected' => '<span class="text-danger">Rejected</span>',
                            default => '<span class="text-warning">Pending Verification</span>'
                        };
                    ?>
                </p>
            </div>
        <?php endif; ?>

        <?php if (!$loss_report || $loss_report['status'] === 'rejected' || $loss_report['status'] === 'approved'): ?>
            <form id="lossReportForm" enctype="multipart/form-data" method="POST" novalidate>
                <div class="mb-3">
                    <label for="gepg_receipt" class="form-label">GePG Receipt (PDF only)</label>
                    <input type="file" class="form-control" id="gepg_receipt" name="gepg_receipt" accept=".pdf" required>
                </div>
                <div class="mb-3">
                    <label for="police_file" class="form-label">Police Loss Report (PDF only)</label>
                    <input type="file" class="form-control" id="police_file" name="police_file" accept=".pdf" required>
                </div>
                <button type="submit" class="btn btn-primary w-100" id="submitBtn">
                    <span class="spinner-border spinner-border-sm d-none" role="status" id="loadingSpinner"></span>
                    <span id="buttonText">Submit Loss Report</span>
                </button>
            </form>
        <?php else: ?>
            <div class="alert alert-warning mt-3 text-center">
                Your loss report is pending verification. Please wait for a response from the printing unit before submitting a new report.
            </div>
        <?php endif; ?>

        <div class="mt-3 text-info text-center fw-semibold">
            Your submission will be reviewed by the printing unit. Please wait for response/approval.
        </div>
    </div>
</div>

<style scoped>
.container-center {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding-top: 30px;
}
.form-container {
    background-color: #fff;
    padding: 30px 35px;
    border-radius: 8px;
    box-shadow: 0 0 15px rgba(0,0,0,0.1);
    max-width: 500px;
    width: 100%;
}
#message-container {
    min-height: 50px;
    margin-bottom: 15px;
}
.upload-status {
    margin-top: 20px;
    padding: 15px;
    border-radius: 5px;
}
.upload-status.pending {
    background-color: #fff3cd;
    border: 1px solid #ffeeba;
}
.upload-status.verified {
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
}
.upload-status.rejected {
    background-color: #f8d7da;
    border: 1px solid #f5c6cb;
}
</style>