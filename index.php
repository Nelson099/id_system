<!DOCTYPE html>
<html>
<head>
  <!-- Basic -->
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <!-- Mobile Metas -->
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <!-- Site Metas -->
  <meta name="keywords" content="" />
  <meta name="description" content="" />
  <meta name="author" content="" />

  <title>ARDHI UNIVERSITY STUDENT'S ID GENERATOR SYSTEM</title>

  <!-- Bootstrap core CSS -->
  <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />

  <!-- Fonts style -->
  <link href="https://fonts.googleapis.com/css?family=Roboto:400,700&display=swap" rel="stylesheet" />
  <!-- Custom styles for this template -->
  <link href="css/style.css" rel="stylesheet" />
  <!-- Responsive style -->
  <link href="css/responsive.css" rel="stylesheet" />

  <!-- Custom CSS for full-screen carousel -->
  <style>
    .carousel,
    .carousel-inner,
    .carousel-item {
      width: 100%;
      height: 100vh;
      margin: 0;
      padding: 0;
      overflow: hidden;
    }

    .carousel-item {
      background-size: cover !important;
      background-position: center center !important;
      background-repeat: no-repeat !important;
    }

    .carousel-inner {
      position: relative;
      height: 100vh;
    }

    @media (max-width: 768px) {
      .carousel-item {
        height: 100vh;
        background-size: cover !important;
      }
      .carousel-caption {
        padding: 20px;
        font-size: 0.9rem;
      }
    }
  </style>
</head>

<body>
  <div class="hero_area">
    <header class="header_section bg-light py-2 w-100">
      <div class="container-fluid px-0 mx-0">
        <nav class="navbar navbar-expand-lg navbar-light w-100 px-0">
          <!-- Left Side: Tanzania Logo -->
          <div class="d-flex align-items-center">
            <img src="assets/images/tz.jpg" alt="Tanzania Logo" style="height: 100px;">
          </div>

          <!-- Center Branding: Text + ARU Logo -->
          <div class="d-flex align-items-center flex-grow-1 justify-content-center">
            <span class="font-weight-bold" style="font-size: 20px; color: #333;">ARDHI UNIVERSITY</span>
            <img src="assets/images/aru.jpg" alt="Ardhi Logo" style="height: 100px; margin-left: 600px;">
          </div>

          <!-- Navbar Toggler -->
          <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
          </button>

          <!-- Right Side: Navbar Links -->
          <div class="collapse navbar-collapse flex-grow-0" id="navbarNav">
            <ul class="navbar-nav">
              <!-- Home -->
              <li class="nav-item mx-2">
                <a class="nav-link border rounded text-dark bg-white px-3 py-2"
                  href="#"
                  onmouseover="this.classList.replace('bg-white', 'bg-primary'); this.classList.replace('text-dark', 'text-white');"
                  onmouseout="this.classList.replace('bg-primary', 'bg-white'); this.classList.replace('text-white', 'text-dark');">
                  Home
                </a>
              </li>

              <!-- Login Dropdown -->
              <li class="nav-item dropdown mx-2">
                <a class="nav-link dropdown-toggle border rounded text-dark bg-white px-3 py-2"
                  href="#" id="loginDropdown"
                  role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                  onmouseover="this.classList.replace('bg-white', 'bg-primary'); this.classList.replace('text-dark', 'text-white');"
                  onmouseout="this.classList.replace('bg-primary', 'bg-white'); this.classList.replace('text-white', 'text-dark');">
                  Login
                </a>
                <div class="dropdown-menu" aria-labelledby="loginDropdown">
                  <a class="dropdown-item"
                    href="Student/login.php"
                    onmouseover="this.classList.add('bg-primary', 'text-white');"
                    onmouseout="this.classList.remove('bg-primary', 'text-white');">Student</a>
                  <a class="dropdown-item"
                    href="Hod/login.php"
                    onmouseover="this.classList.add('bg-primary', 'text-white');"
                    onmouseout="this.classList.remove('bg-primary', 'text-white');">Head Of Department(HOD)</a>
                  <a class="dropdown-item"
                    href="Bursar/login.php"
                    onmouseover="this.classList.add('bg-primary', 'text-white');"
                    onmouseout="this.classList.remove('bg-primary', 'text-white');">Director O Finance And Accountant(DFA)</a>
                  <a class="dropdown-item"
                    href="printing/login.php"
                    onmouseover="this.classList.add('bg-primary', 'text-white');"
                    onmouseout="this.classList.remove('bg-primary', 'text-white');">Head Of Printing Unit(HPU)</a>
                </div>
              </li>

              <!-- Sign Up (as plain link for Student only) -->
              <li class="nav-item mx-2">
                <a class="nav-link border rounded text-dark bg-white px-3 py-2"
                  href="Student/register.php"
                  onmouseover="this.classList.replace('bg-white', 'bg-primary'); this.classList.replace('text-dark', 'text-white');"
                  onmouseout="this.classList.replace('bg-primary', 'bg-white'); this.classList.replace('text-white', 'text-dark');">
                  Sign Up
                </a>
              </li>

              <!-- Lost ID Application -->
             <li class="nav-item mx-2">
  <a class="nav-link border rounded text-dark bg-white px-3 py-2"
    href="Admin/login.php"
    onmouseover="this.classList.replace('bg-white', 'bg-primary'); this.classList.replace('text-dark', 'text-white');"
    onmouseout="this.classList.replace('bg-primary', 'bg-white'); this.classList.replace('text-white', 'text-dark');">
    Admin
  </a>
</li>
            </ul>
          </div>
        </nav>
      </div>
    </header>

    <!-- Login Modal -->
    <div class="modal fade" id="loginModal" tabindex="-1" role="dialog" aria-labelledby="loginModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="loginModalLabel">Choose Login Role</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span>×</span>
            </button>
          </div>
          <div class="modal-body text-center">
            <a href="login_student.html" class="btn btn-primary btn-block my-2">Student</a>
            <a href="login_hod.html" class="btn btn-secondary btn-block my-2">Head Of Department</a>
            <a href="login_bursar.html" class="btn btn-info btn-block my-2">Bursar</a>
            <a href="login_printing.html" class="btn btn-dark btn-block my-2">Head Of Printing Unit</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Sign Up Modal -->
    <div class="modal fade" id="signupModal" tabindex="-1" role="dialog" aria-labelledby="signupModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="signupModalLabel">Choose Sign Up Role</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span>×</span>
            </button>
          </div>
          <div class="modal-body text-center">
            <a href="signup_student.html" class="btn btn-primary btn-block my-2">Student</a>
            <a href="signup_hod.html" class="btn btn-secondary btn-block my-2">Head Of Department</a>
            <a href="signup_bursar.html" class="btn btn-info btn-block my-2">Bursar</a>
            <a href="signup_printing.html" class="btn btn-dark btn-block my-2">Printing Unit</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Slider section -->
    <section class="slider_section position-relative">
      <div id="carouselExampleIndicators" class="carousel slide" data-ride="carousel" data-interval="4000">
        <ol class="carousel-indicators">
          <li data-target="#carouselExampleIndicators" data-slide-to="0" class="active"></li>
          <li data-target="#carouselExampleIndicators" data-slide-to="1"></li>
          <li data-target="#carouselExampleIndicators" data-slide-to="2"></li>
          <li data-target="#carouselExampleIndicators" data-slide-to="3"></li>
        </ol>

        <div class="carousel-inner">
          <!-- Slide 1 -->
          <div class="carousel-item active">
            <div class="d-flex align-items-center" style="height: 100vh; background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('assets/images/home.jpg') center center / cover no-repeat;">
              <div class="container">
                <div class="row">
                  <div class="col-md-8 text-white">
                    <h1 class="display-4 fw-bold text-warning">Student ID Generator</h1>
                    <h2 class="h4 fw-light text-light">Get your official student identity instantly</h2>
                    <p class="lead">This platform allows you to create your student ID by entering your details quickly and securely. Your ID links to your academic, personal, and security records for easy access and verification.</p>
                    <a href="Student/register.php" class="btn btn-warning btn-lg text-dark fw-bold mt-3">Generate Now</a>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Slide 2: Lost ID Recovery -->
          <div class="carousel-item">
            <div class="d-flex align-items-center" style="height: 100vh; background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('assets/images/loss.jpg') center center / cover no-repeat;">
              <div class="container">
                <div class="row">
                  <div class="col-md-8 text-light">
                    <h1 class="fw-bold text-info">Lost Your Student ID?</h1>
                    <p class="lead">If you have lost your student ID card, don’t worry. Use our ID Loss Reporting system to submit a report instantly. You’ll be issued with a temporary digital ID while your replacement is being processed.</p>
                    <a href="Student/login.php" class="btn btn-outline-info btn-lg mt-3">Report Lost ID</a>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Slide 3: Payment & Collection Process -->
          <div class="carousel-item">
            <div class="d-flex align-items-center" style="height: 100vh; background: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('assets/images/payment.jpg') center center / cover no-repeat;">
              <div class="container">
                <div class="row">
                  <div class="col-md-8 text-white">
                    <h1 class="fw-bold text-warning">Payment & Collection Process</h1>
                    <p class="lead">Before requesting your student ID, make sure you’ve completed your fee payments and any related costs. Your ID will be available for collection through your course representative after confirmation. IDs will be distributed by department, ensuring easy and organized collection.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Slide 4: Benefits of the ID System -->
          <div class="carousel-item">
            <div class="d-flex align-items-center" style="height: 100vh; background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('assets/images/happy.jpg') center center / cover no-repeat;">
              <div class="container">
                <div class="row">
                  <div class="col-md-8 text-light">
                    <h1 class="fw-bold text-success">System Benefits</h1>
                    <p class="lead">Our student ID system ensures that no records are misplaced. By submitting your profile picture and relevant details, the system guarantees accurate, secure, and fast access to your academic and personal data. With easy ID retrieval and tracking, students can always stay up to date with their records.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <a class="carousel-control-prev" href="#carouselExampleIndicators" role="button" data-slide="prev">
          <span class="carousel-control-prev-icon bg-dark rounded-circle p-2" aria-hidden="true"></span>
          <span class="sr-only">Previous</span>
        </a>
        <a class="carousel-control-next" href="#carouselExampleIndicators" role="button" data-slide="next">
          <span class="carousel-control-next-icon bg-dark rounded-circle p-2" aria-hidden="true"></span>
          <span class="sr-only">Next</span>
        </a>
      </div>
    </section>
  </div>

  <section class="how_section layout_padding py-5">
    <div class="heading_container text-center mb-5">
      <h2 class="text-primary fw-bold">How to Get Your ID?</h2>
      <p class="fs-5 text-muted">Follow the process to easily obtain your official student ID.</p>
    </div>

    <div class="how_container d-flex justify-content-center flex-wrap gap-4">
      <div class="box shadow-lg p-4 rounded-3 bg-light">
        <div class="img-box mb-3">
          <img src="assets/images/student.jpg" alt="Student Icon" width="350px" height="200px" class="img-fluid">
        </div>
        <div class="detail-box text-center">
          <h5 class="fw-bold text-warning">For Students</h5>
          <p class="fs-6 text-dark">Complete your registration form, pay the necessary fees, and submit your application to receive your student ID.</p>
          <a href="Student/register.php" class="btn btn-outline-warning btn-lg mt-2 text-dark">Start Registration</a>
        </div>
      </div>
      
      <div class="box shadow-lg p-4 rounded-3 bg-light">
        <div class="img-box mb-3">
          <img src="assets/images/bursar.jpg" alt="Bursar Icon" width="350px" height="200px" class="img-fluid">
        </div>
        <div class="detail-box text-center">
          <h5 class="fw-bold text-success">For Director Of Finance And Accountant(DFA)</h5>
          <p class="fs-6 text-dark">The Director Of Finance And Accountant(DFA) will verify payment status before issuing the student ID to ensure eligibility.</p>
          <a href="Bursar/verify.php" class="btn btn-outline-success btn-lg mt-2 text-dark">Verify Payments</a>
        </div>
      </div>

      <div class="box shadow-lg p-4 rounded-3 bg-light">
        <div class="img-box mb-3">
          <img src="assets/images/hod.jpg" alt="Admin Icon" width="350px" height="200px" class="img-fluid">
        </div>
        <div class="detail-box text-center">
          <h5 class="fw-bold text-info">For Head Of Department(HOD)</h5>
          <p class="fs-6 text-dark">As the Head Of Department(HOD), review and approve student applications to verify their eligibility for receiving IDs.</p>
          <a href="Hod/approve.php" class="btn btn-outline-info btn-lg mt-2 text-dark">Approve Applications</a>
        </div>
      </div>

      <div class="box shadow-lg p-4 rounded-3 bg-light">
        <div class="img-box mb-3">
          <img src="assets/images/print.jpg" alt="Printing Unit Icon" width="350px" height="200px" class="img-fluid">
        </div>
        <div class="detail-box text-center">
          <h5 class="fw-bold text-danger">Head Of Printing Unit(HPU)</h5>
          <p class="fs-6 text-dark">Once all approvals are in place, the Head Of Printing Unit(HPU) will print and issue the student ID cards.</p>
          <a href="Printing/all_student.php" class="btn btn-outline-danger btn-lg mt-2 text-dark">Print IDs</a>
        </div>
      </div>
    </div>
  </section>

  <section class="about_section py-5" style="background-color: #f9f9f9;">
    <div class="container">
      <div class="text-center mb-4">
        <h2 class="fw-bold" style="color: #2c3e50; position: relative; display: inline-block;">
          About the Ardhi University ID Generator System
          <span style="display: block; height: 4px; background-color: #007bff; width: 60%; margin: 0 auto; border-radius: 2px; margin-top: 8px;"></span>
        </h2>
        <p class="fs-5 text-muted mt-3">Simple. Smart. Made for Ardhi University students.</p>
      </div>

      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
          <p class="fs-6 text-dark mb-3">
            The <strong>Ardhi University ID Generator</strong> is a modern solution tailored specifically for Ardhi University. It was designed to make it easier and faster for students to apply and receive their ID cards without unnecessary delays.
          </p>

          <p class="fs-6 text-dark mb-3">
            Built with the needs of Ardhi University in mind, this system simplifies communication between students and university departments — ensuring a seamless ID generation experience.
          </p>

          <p class="fs-6 text-dark mb-4">
            With its user-friendly interface and strong focus on efficiency, the system stands as a step forward in embracing digital services at Ardhi University.
          </p>

          <div class="text-center">
          </div>
        </div>
      </div>
    </div>
  </section>
<section id="contact" class="py-5" style="background-color: #f8f9fa;">
  <div class="container">
    <div class="text-center mb-4">
      <h2 class="fw-bold position-relative d-inline-block pb-2" style="color: #2c3e50; border-bottom: 3px solid #c1892d;">
        Contact Ardhi University
      </h2>
      <p class="text-muted mt-2">We’d love to hear from you — feel free to reach out with your questions or suggestions.</p>
    </div>

    <div class="row justify-content-center">
      <div class="col-md-8">
        <div class="card shadow-sm border-0">
          <div class="card-body">
            <ul class="list-unstyled fs-5">
              <li class="mb-3">
                <strong>📍 Address:</strong><br>
                Ardhi University, P.O. Box 35176, Dar es Salaam, Tanzania
              </li>
              <li class="mb-3">
                <strong>📞 Phone:</strong><br>
                +255 22 277 5391 / +255 22 277 5090
              </li>
              <li class="mb-3">
                <strong>📧 Email:</strong><br>
                <a href="mailto:info@aru.ac.tz" class="text-decoration-none text-dark">info@aru.ac.tz</a>
              </li>
              <li>
                <strong>🌐 Website:</strong><br>
                <a href="https://www.aru.ac.tz" target="_blank" class="text-decoration-none text-dark">www.aru.ac.tz</a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>


  <!-- Bootstrap & jQuery Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    $(document).ready(function () {
      // Prevent URL hash updates on carousel slide
      $('#carouselExampleIndicators').on('slide.bs.carousel', function (e) {
        history.replaceState(null, null, ' '); // Clear the hash
      });
    });
  </script>

  <?php include 'includes/footer.php'; ?>
</body>
</html>