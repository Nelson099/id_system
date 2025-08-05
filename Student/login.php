<?php
session_start();
include('../database/db_connect.php');


if (isset($_SESSION['student_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $registration_number = mysqli_real_escape_string($conn, $_POST['registration_number']);
    $password = $_POST['password'];
    
    
    if (empty($registration_number) || empty($password)) {
        $error = "Registration number and password are required";
    } else {
        
        $sql = "SELECT * FROM student WHERE reg_no = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $registration_number);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            
            if (password_verify($password, $user['password'])) {
                
                $_SESSION['student_id'] = $user['id'];
                $_SESSION['student_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['student_reg_no'] = $user['reg_no'];
                
                
                session_regenerate_id(true);
                
                
                header("Location: dashboard.php");
                exit();
            } else {
                
                $error = "Invalid credentials. Please try again.";
            }
        } else {
            
            $error = "Invalid credentials. Please try again.";
        }
        
        $stmt->close();
    }
    
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Student Login - Ardhi University</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script>
    
    setTimeout(function() {
        var errorMessage = document.getElementById('error-message');
        if (errorMessage) {
            errorMessage.style.display = 'none';
        }
    }, 5000);
  </script>
</head>
<body class="bg-light d-flex flex-column min-vh-100">

  
  <?php include('../includes/header.php'); ?>


  <main class="flex-fill">
    <div class="container d-flex justify-content-center align-items-center py-5">
      <div class="col-md-6">
        <div class="card shadow-sm">
          <div class="card-body">
            <h3 class="text-center mb-4 text-primary">Student Login</h3>
            
            
            <?php if (!empty($error)): ?>
              <div id="error-message" class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="post" action="">
              <div class="mb-3">
                <label for="registrationNumber" class="form-label">Registration Number</label>
                <input type="text" class="form-control" id="registrationNumber" name="registration_number" required>
              </div>
              <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
              </div>
              <div class="d-grid">
                <button type="submit" class="btn btn-primary">Login</button>
              </div>
            </form>

            <div class="d-flex justify-content-between mt-4">
              <a href="../index.php" class="btn btn-outline-secondary">← Back to Home</a>
              <a href="register.php" class="btn btn-outline-success">Register</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  
  <?php include('../includes/footer.php'); ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
