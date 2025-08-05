<?php
session_start();
require_once '../database/db_connect.php';

// Ensure $payment is defined before use
$payment = null;

// Assuming you're using session to identify the student
if (isset($_SESSION['student_id'])) {
    $student_id = $_SESSION['student_id'];

    // Fetch latest payment
    $query = "SELECT * FROM payments WHERE student_id = ? ORDER BY uploaded_at DESC LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $payment = $result->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Upload GePG Receipt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
    <style>
        body, html {
            height: 100%;
            margin: 0;
            background-color: #f8f9fa;
        }
        .container-center {
            height: 100vh;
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
</head>
<body>

<div class="container-center">
    <div class="form-container">
        <h2 class="text-center mb-4">Upload GePG Receipt</h2>

        <div id="message-container"></div>

        <?php if ($payment && !empty($payment['uploaded_at'])): ?>
            <div class="upload-status <?php 
                echo ($payment['verification_status'] === 'bursar_verified') ? 'verified' : 
                     ($payment['verification_status'] === 'bursar_rejected' ? 'rejected' : 'pending'); ?>">
                <h5 class="mb-3">
                    <i class="fas <?php 
                        echo match($payment['verification_status']) {
                            'bursar_verified' => 'fa-check-circle text-success',
                            'bursar_rejected' => 'fa-times-circle text-danger',
                            default => 'fa-clock text-warning'
                        };
                    ?>"></i>
                    Latest Upload Status
                </h5>
                <p class="mb-2">Uploaded: <?php echo date('F j, Y, g:i a', strtotime($payment['uploaded_at'])); ?></p>
                <p class="mb-2">Status: 
                    <?php 
                        echo match($payment['verification_status']) {
                            'bursar_verified' => '<span class="text-success">Verified</span>',
                            'bursar_rejected' => '<span class="text-danger">Rejected</span>',
                            default => '<span class="text-warning">Pending Verification</span>'
                        };
                    ?>
                </p>
                <?php if ($payment['verification_status'] === 'bursar_rejected' && !empty($payment['rejection_reason'])): ?>
                    <p class="mb-0 text-danger">Reason: <?php echo htmlspecialchars($payment['rejection_reason']); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form id="lisitiForm" enctype="multipart/form-data" method="POST" novalidate>
            <div class="mb-3">
                <label for="lisiti" class="form-label">Select GePG Receipt (PDF only)</label>
                <input type="file" class="form-control" id="lisiti" name="lisiti" accept=".pdf" required>
            </div>

            <button type="submit" class="btn btn-primary w-100" id="submitBtn">
                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true" id="loadingSpinner"></span>
                <span id="buttonText">Upload Receipt</span>
            </button>
        </form>

        <div class="mt-3 text-info text-center fw-semibold">
            Your receipt will be reviewed by the bursar. Please wait for response/approval.
        </div>
    </div>
</div>

<script>
document.getElementById('lisitiForm')?.addEventListener('submit', function(e) {
    e.preventDefault();

    const messageContainer = document.getElementById('message-container');
    const submitBtn = document.getElementById('submitBtn');
    const loadingSpinner = document.getElementById('loadingSpinner');
    const buttonText = document.getElementById('buttonText');
    const fileInput = document.getElementById('lisiti');
    const file = fileInput.files[0];

    messageContainer.innerHTML = '';

    if (!file) {
        messageContainer.innerHTML = '<div class="alert alert-danger">Please select a PDF file to upload.</div>';
        return;
    }

    if (file.type !== "application/pdf") {
        messageContainer.innerHTML = '<div class="alert alert-danger">Only PDF files are allowed.</div>';
        return;
    }

    submitBtn.disabled = true;
    loadingSpinner.classList.remove('d-none');
    buttonText.textContent = 'Uploading...';
    messageContainer.innerHTML = '<div class="alert alert-info">Uploading receipt...</div>';

    const formData = new FormData(this);

    fetch('payment_process.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        messageContainer.innerHTML = `<div class="alert alert-${data.type}">${data.message}</div>`;
        if (data.type === 'success') {
            fileInput.value = '';
            setTimeout(() => window.location.reload(), 2000);
        }
    })
    .catch(error => {
        messageContainer.innerHTML = '<div class="alert alert-danger">Error uploading file. Please try again.</div>';
    })
    .finally(() => {
        submitBtn.disabled = false;
        loadingSpinner.classList.add('d-none');
        buttonText.textContent = 'Upload Receipt';
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>