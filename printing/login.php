<?php
session_start();
require_once('../database/db_connect.php');

$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Prepare SQL statement to prevent SQL injection
    $sql = "SELECT * FROM printing_unit WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        // Verify the password
        if (password_verify($password, $row['password'])) {
            // Set session variables
            $_SESSION['printing_unit_id'] = $row['id'];
            $_SESSION['printing_unit_email'] = $row['email'];
            $_SESSION['printing_unit_name'] = trim($row['first_name'] . ' ' . $row['last_name']);
            $_SESSION['printing_unit_role'] = $row['role'];
            
            // Redirect to dashboard
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid email or password";
        }
    } else {
        $error = "Invalid email or password";
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Printing Unit Login - Ardhi University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <?php include('../includes/header.php'); ?>

    <div class="container my-5 d-flex justify-content-center">
        <div class="card shadow w-100" style="max-width: 500px;">
            <div class="card-body bg-white">
                <div class="text-center mb-4">
                    <h3 class="text-success">Printing Unit Login</h3>
                    <p class="text-secondary">Enter your Email and Password</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger text-center mb-4"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" placeholder="e.g. printing@example.com" required />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required />
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-success">Login</button>
                    </div>
                </form>

                <div class="text-center mt-4">
                    <a href="../index.php" class="btn btn-outline-success">Back to Home Page</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include('../includes/footer.php'); ?>
</body>
</html>