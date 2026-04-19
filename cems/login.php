<?php
session_start();
require_once 'config/db.php'; // Database se connect kar rahe hain

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    
    // Database se user ko email ke through dhundh rahe hain
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        // User mil gaya, ab password check karenge
        $row = $result->fetch_assoc();
        
        // password_verify() function encrypted password ko check karta hai
        if (password_verify($password, $row['password'])) {
            
            // Login Success! Session variables set kar rahe hain
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['name'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['logged_in'] = true;
            
            // Role ke hisaab se Smart Redirection
            if ($row['role'] == 'admin') {
                header("Location: admin/dashboard.php"); 
                exit();
            } else if ($row['role'] == 'student') {
                header("Location: student/dashboard.php");
                exit();
            }
            
        } else {
            $error = "Incorrect Password! Please try again.";
        }
    } else {
        $error = "No account found with this email. Please Sign Up first.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CEMS</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* Base Styling */
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; display: flex; flex-direction: column; min-height: 100vh; overflow-x: hidden; }

        /* Navbar */
        .custom-navbar { background: #ffffff; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05); padding: 15px 0; }
        .navbar-brand { font-size: 1.5rem; letter-spacing: 1px; }
        .nav-items-center { margin-right: 30px; } 
        .nav-item { margin: 0 10px; }
        .nav-link { font-weight: 500; color: #2b2d42 !important; position: relative; padding-bottom: 5px; transition: color 0.3s ease; }
        .nav-link::after { content: ''; position: absolute; width: 0; height: 3px; bottom: 0; left: 50%; background: linear-gradient(90deg, #667eea, #764ba2); transition: width 0.3s ease, left 0.3s ease; border-radius: 5px; }
        .nav-link:hover { color: #667eea !important; }
        .nav-link:hover::after { width: 100%; left: 0; }
        
        .btn-glow { background: linear-gradient(90deg, #ff416c, #ff4b2b); color: white !important; border: none; box-shadow: 0 0 15px rgba(255, 65, 108, 0.4); transition: all 0.3s ease; position: relative; }
        .btn-glow:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(255, 65, 108, 0.7); color: white;}

        @media (max-width: 991px) {
            .nav-items-center { margin-right: 0; margin-bottom: 15px; }
            .nav-item { margin: 8px 0; text-align: center; }
            .nav-link::after { display: none; }
            .navbar-collapse { padding: 15px 0; border-top: 1px solid #eee; margin-top: 10px;}
        }

        /* Unified Login Card Styling */
        .login-wrapper {
            background: white; border-radius: 20px; overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.08); margin: 60px auto;
            max-width: 1000px;
        }
        
        .login-img-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            color: white; padding: 40px; position: relative; overflow: hidden;
        }
        .login-img-container::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: url('https://images.unsplash.com/photo-1541339907198-e08756dedf3f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80') center/cover;
            opacity: 0.15; z-index: 1; mix-blend-mode: overlay;
        }
        .login-img-content { z-index: 2; text-align: center; }
        
        .login-form-container { padding: 60px 50px; }
        
        /* Inputs */
        .form-control {
            border-radius: 10px; padding: 12px 20px 12px 45px; border: 1px solid #e0e0e0;
            background-color: #f8f9fa; transition: all 0.3s ease; height: 50px;
        }
        .form-control:focus { background-color: white; border-color: #667eea; box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1); }
        
        .input-group-custom { position: relative; margin-bottom: 22px; }
        .input-group-custom i.icon-left { position: absolute; left: 15px; top: 16px; color: #a0a0a0; font-size: 1.1rem; z-index: 10; transition: color 0.3s ease;}
        .form-control:focus + i.icon-left, .form-control:focus ~ i.icon-left { color: #667eea; }

        /* Animated Submit Button Hover Effect */
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; color: white;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative; overflow: hidden;
        }
        .btn-login:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6); color: white;}
        .btn-login i { transition: transform 0.3s ease; }
        .btn-login:hover i { transform: translateX(5px); }

        /* Footer */
        footer { background: #1a1a2e; color: #f0f0f0; padding: 60px 0 20px; margin-top: auto; position: relative; }
        .footer-heading { color: #ffffff; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 25px; position: relative; display: inline-block;}
        .footer-heading::after { content: ''; position: absolute; left: 0; bottom: -8px; width: 40px; height: 3px; background: #667eea; border-radius: 2px;}
        .footer-text { color: #b3b3c4; font-size: 0.95rem; line-height: 1.6;} 
        .footer-link { color: #b3b3c4; text-decoration: none; display: block; margin-bottom: 12px; transition: all 0.3s ease; font-size: 0.95rem;} 
        .footer-link:hover { color: #ffffff; padding-left: 5px; }
        .social-icons a {
            display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%;
            background: rgba(255,255,255,0.08); color: white; margin-right: 10px; font-size: 1.1rem; transition: all 0.3s ease; text-decoration: none;
        }
        .social-icons a:hover { background: #667eea; transform: translateY(-3px); }
        
        @media (max-width: 768px) {
            .login-img-container { padding: 40px 20px; text-align: center; }
            .login-form-container { padding: 40px 20px; }
            footer .text-md-start { text-align: center !important; }
            .footer-heading::after { left: 50%; transform: translateX(-50%); }
            .social-icons { justify-content: center; display: flex; }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg custom-navbar sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <span style="background: linear-gradient(90deg, #667eea, #764ba2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    <i class="fa-solid fa-graduation-cap me-1"></i> CEMS
                </span>
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <i class="fa-solid fa-bars fs-3 text-dark"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center nav-items-center">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-outline-dark rounded-pill px-4 fw-medium shadow-sm w-100" style="background-color: #2b2d42; color:white;" href="login.php">Login</a>
                    </li>
                    <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                        <a class="btn btn-glow rounded-pill px-4 fw-medium shadow-sm w-100" href="register.php">Sign Up <i class="fa-solid fa-rocket ms-1"></i></a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="login-wrapper row g-0">
            <div class="col-lg-5 login-img-container d-none d-lg-flex">
                <div class="login-img-content">
                    <i class="fa-solid fa-users-gear mb-4" style="font-size: 4.5rem; text-shadow: 0 5px 15px rgba(0,0,0,0.2);"></i>
                    <h2 class="fw-bold mb-3 text-white">Welcome Back!</h2>
                    <p class="mb-0 fs-6 text-white opacity-75">Enter your credentials to securely access your portal. We'll automatically route you to your dashboard.</p>
                </div>
            </div>
            
            <div class="col-lg-7 login-form-container">
                <div class="text-center mb-4 pb-2">
                    <h3 class="fw-bold" style="color: #2b2d42;">Account Login</h3>
                    <p class="text-muted">Enter your credentials to access your dashboard.</p>
                </div>
                
                <?php if($error != "") { echo "<div class='alert alert-danger shadow-sm border-0'><i class='fa-solid fa-circle-exclamation me-2'></i> $error</div>"; } ?>

                <form action="login.php" method="POST">
                    
                    <div class="input-group-custom">
                        <input type="email" name="email" class="form-control" required placeholder="Email Address">
                        <i class="fa-solid fa-envelope icon-left"></i>
                    </div>
                    
                    <div class="input-group-custom mb-3">
                        <input type="password" name="password" class="form-control" required placeholder="Password">
                        <i class="fa-solid fa-lock icon-left"></i>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="rememberMe">
                            <label class="form-check-label text-muted small" for="rememberMe">Remember me</label>
                        </div>
                        <a href="#" class="text-primary small text-decoration-none fw-medium" style="color: #667eea!important;">Forgot Password?</a>
                    </div>
                    
                    <button type="submit" class="btn btn-login w-100 py-3 rounded-pill fw-bold fs-6 mb-4">
                        Sign In to Dashboard <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>
                    
                    <div class="text-center">
                        <p class="text-muted small">New user? <a href="register.php" class="fw-bold text-decoration-none" style="color: #764ba2;">Create an account here</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer>
        <div class="container text-center text-md-start">
            <div class="row g-4 mb-4">
                <div class="col-lg-4 col-md-6">
                    <h4 class="footer-heading mb-4">
                        <span style="background: linear-gradient(90deg, #8ec5fc, #e0c3fc); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                            <i class="fa-solid fa-graduation-cap me-2"></i>CEMS
                        </span>
                    </h4>
                    <p class="footer-text pe-lg-4">Revolutionizing college events. From seamless registration to instant certification, we are your ultimate campus experience manager.</p>
                    <div class="social-icons mt-3">
                        <a href="#"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
                        <a href="#"><i class="fa-brands fa-github"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6">
                    <h5 class="footer-heading mb-4">Quick Links</h5>
                    <a href="index.php" class="footer-link"><i class="fa-solid fa-angle-right me-2 small text-primary opacity-75"></i>Home</a>
                    <a href="about.php" class="footer-link"><i class="fa-solid fa-angle-right me-2 small text-primary opacity-75"></i>About Us</a>
                    <a href="contact.php" class="footer-link"><i class="fa-solid fa-angle-right me-2 small text-primary opacity-75"></i>Contact</a>
                    <a href="login.php" class="footer-link text-white"><i class="fa-solid fa-angle-right me-2 small text-primary opacity-75"></i>Login Portal</a>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-heading mb-4">Features</h5>
                    <a href="#" class="footer-link">Online Registration</a>
                    <a href="#" class="footer-link">File Attendance</a>
                    <a href="#" class="footer-link">Auto Certificates</a>
                    <a href="#" class="footer-link">Analytics Dashboard</a>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-heading mb-4">Contact Us</h5>
                    <p class="footer-text mb-2"><i class="fa-solid fa-location-dot me-2 text-primary opacity-75"></i> 123 College Campus, Tech IT</p>
                    <p class="footer-text mb-2"><i class="fa-solid fa-envelope me-2 text-primary opacity-75"></i> support@cems.com</p>
                    <p class="footer-text"><i class="fa-solid fa-phone me-2 text-primary opacity-75"></i> +91 9876543210</p>
                </div>
            </div>
            
            <hr style="border-color: rgba(255,255,255,0.1);">
            
            <div class="text-center footer-text small mt-3">
                &copy; <?php echo date("Y"); ?> College Event Management System. Crafted with ❤️ by <span class="text-white fw-medium">Aditya Kumar Ray</span>.
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>