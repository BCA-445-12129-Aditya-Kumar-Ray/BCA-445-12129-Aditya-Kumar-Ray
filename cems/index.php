<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CEMS - College Event Management</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* Base Styling */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* 1. Solid Clean Navbar */
        .custom-navbar { 
            background: #ffffff; 
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05); 
            padding: 15px 0;
        }
        .navbar-brand { font-size: 1.5rem; letter-spacing: 1px; }
        
        /* Navbar Links Alignment */
        .nav-items-center { margin-right: 30px; } 
        .nav-item { margin: 0 10px; }
        
        /* Navbar Link Hover Effect */
        .nav-link { 
            font-weight: 500; 
            color: #2b2d42 !important; 
            position: relative;
            padding-bottom: 5px;
            transition: color 0.3s ease;
        }
        .nav-link::after {
            content: ''; position: absolute; width: 0; height: 3px; bottom: 0; left: 50%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transition: width 0.3s ease, left 0.3s ease; border-radius: 5px;
        }
        .nav-link:hover { color: #667eea !important; }
        .nav-link:hover::after { width: 100%; left: 0; }

        /* Mobile specific adjustments for navbar */
        @media (max-width: 991px) {
            .nav-items-center { margin-right: 0; margin-bottom: 15px; }
            .nav-item { margin: 8px 0; text-align: center; }
            .nav-link::after { display: none; }
            .navbar-collapse { padding: 15px 0; border-top: 1px solid #eee; margin-top: 10px;}
        }

        /* 2. Fixed Gradient Hero Section (Removed Animation) */
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; 
            padding: 120px 0 80px; 
            text-align: center;
            border-bottom-right-radius: 60px; 
            border-bottom-left-radius: 60px;
            box-shadow: 0 10px 30px rgba(118, 75, 162, 0.3);
            position: relative;
        }
        .hero-title { font-weight: 800; font-size: 3.5rem; text-shadow: 1px 2px 8px rgba(0,0,0,0.2); margin-bottom: 20px;}
        .hero-subtitle { font-size: 1.15rem; font-weight: 300; opacity: 0.95; max-width: 700px; margin: 0 auto 40px auto; line-height: 1.6;}

        /* Hero Responsive Text */
        @media (max-width: 768px) {
            .hero-section { padding: 80px 15px 60px; border-bottom-right-radius: 40px; border-bottom-left-radius: 40px;}
            .hero-title { font-size: 2.2rem; }
            .hero-subtitle { font-size: 1rem; }
            .d-flex.gap-3 { flex-direction: column; width: 100%; max-width: 300px; margin: 0 auto; }
            .btn { width: 100%; }
        }

        /* 3. Glowing Buttons */
        .btn-glow {
            background: linear-gradient(90deg, #ff416c, #ff4b2b);
            color: white !important; border: none;
            box-shadow: 0 0 15px rgba(255, 65, 108, 0.4);
            transition: all 0.3s ease; position: relative;
        }
        .btn-glow:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(255, 65, 108, 0.7); color: white;}
        
        .btn-outline-glow {
            border: 2px solid rgba(255,255,255,0.8); color: white; background: transparent; transition: all 0.3s ease;
        }
        .btn-outline-glow:hover { background: white; color: #764ba2; transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1);}

        /* 4. Feature Cards */
        .feature-card { 
            border-radius: 15px; padding: 40px 30px; transition: all 0.3s ease; 
            background: white; border: 1px solid rgba(0,0,0,0.05); box-shadow: 0 8px 25px rgba(0,0,0,0.03);
            height: 100%;
        }
        .feature-card:hover { transform: translateY(-10px); box-shadow: 0 15px 35px rgba(102, 126, 234, 0.1); border-color: rgba(102, 126, 234, 0.2);}
        
        .icon-wrapper {
            width: 70px; height: 70px; margin: 0 auto 20px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.15) 0%, rgba(118, 75, 162, 0.15) 100%);
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            transition: transform 0.3s ease;
        }
        .icon-box { font-size: 2rem; color: #764ba2; }
        .feature-card:hover .icon-wrapper { transform: scale(1.1); background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);}
        .feature-card:hover .icon-box { color: white; }

        /* 5. Footer Design */
        footer { 
            background: #1a1a2e; color: #f0f0f0; 
            padding: 60px 0 20px; margin-top: auto; position: relative;
        }
        .footer-heading { color: #ffffff; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 25px; position: relative; display: inline-block;}
        .footer-heading::after { content: ''; position: absolute; left: 0; bottom: -8px; width: 40px; height: 3px; background: #667eea; border-radius: 2px;}
        
        /* Center footer content on mobile */
        @media (max-width: 768px) {
            footer .text-md-start { text-align: center !important; }
            .footer-heading::after { left: 50%; transform: translateX(-50%); }
            .social-icons { justify-content: center; display: flex; }
        }

        .footer-text { color: #b3b3c4; font-size: 0.95rem; line-height: 1.6;} 
        
        .footer-link { color: #b3b3c4; text-decoration: none; display: block; margin-bottom: 12px; transition: all 0.3s ease; font-size: 0.95rem;} 
        .footer-link:hover { color: #ffffff; padding-left: 5px; }
        
        .social-icons a {
            display: inline-flex; align-items: center; justify-content: center;
            width: 38px; height: 38px; border-radius: 50%;
            background: rgba(255,255,255,0.08); color: white; 
            margin-right: 10px; font-size: 1.1rem; transition: all 0.3s ease; text-decoration: none;
        }
        .social-icons a:hover { background: #667eea; transform: translateY(-3px); }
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
                    <li class="nav-item"><a class="nav-link" style="color: #667eea !important; font-weight: 700;" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>
                
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-outline-dark rounded-pill px-4 fw-medium shadow-sm w-100" href="login.php">Login</a>
                    </li>
                    <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                        <a class="btn btn-glow rounded-pill px-4 fw-medium shadow-sm w-100" href="register.php">Sign Up <i class="fa-solid fa-rocket ms-1"></i></a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <section class="hero-section">
        <div class="container">
            <h1 class="hero-title">Elevate Your Campus Experience</h1>
            <p class="hero-subtitle">Discover, register, and participate in exciting college events seamlessly. Experience automated attendance and instant verified e-certificates.</p>
            
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="register.php" class="btn btn-glow rounded-pill px-4 py-2 fw-semibold fs-6">Get Started Now</a>
                <a href="#features" class="btn btn-outline-glow rounded-pill px-4 py-2 fw-semibold fs-6">Explore Features</a>
            </div>
        </div>
    </section>

    <section id="features" class="container py-5 my-md-4">
        <div class="text-center mb-5 pb-2">
            <h2 class="fw-bold fs-2" style="color: #2b2d42;">Why Choose CEMS?</h2>
            <p class="text-muted fs-6">Everything you need to manage and enjoy campus events flawlessly.</p>
        </div>
        <div class="row g-4 text-center">
            <div class="col-lg-4 col-md-6">
                <div class="feature-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-bolt icon-box"></i></div>
                    <h5 class="fw-bold mb-3">1-Click Registration</h5>
                    <p class="text-muted small mb-0">Say goodbye to long queues and paper forms. Register for hackathons, seminars, and fests instantly.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="feature-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-file-csv icon-box"></i></div>
                    <h5 class="fw-bold mb-3">Smart Attendance</h5>
                    <p class="text-muted small mb-0">Automated attendance marking via CSV/Excel file uploads. Ensuring 100% accuracy and saving time.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="feature-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-certificate icon-box"></i></div>
                    <h5 class="fw-bold mb-3">Auto Certificates</h5>
                    <p class="text-muted small mb-0">Attended the event? Your personalized and verifiable e-certificate will be generated and emailed instantly.</p>
                </div>
            </div>
        </div>
    </section>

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
                    <a href="login.php" class="footer-link"><i class="fa-solid fa-angle-right me-2 small text-primary opacity-75"></i>Login</a>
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