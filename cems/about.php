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
    <title>About Us - CEMS</title>
    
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

        /* 1. Navbar */
        .custom-navbar { 
            background: #ffffff; 
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05); 
            padding: 15px 0;
        }
        .navbar-brand { font-size: 1.5rem; letter-spacing: 1px; }
        .nav-items-center { margin-right: 30px; } 
        .nav-item { margin: 0 10px; }
        .nav-link { 
            font-weight: 500; color: #2b2d42 !important; position: relative;
            padding-bottom: 5px; transition: color 0.3s ease;
        }
        .nav-link::after {
            content: ''; position: absolute; width: 0; height: 3px; bottom: 0; left: 50%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transition: width 0.3s ease, left 0.3s ease; border-radius: 5px;
        }
        .nav-link:hover { color: #667eea !important; }
        .nav-link:hover::after { width: 100%; left: 0; }

        @media (max-width: 991px) {
            .nav-items-center { margin-right: 0; margin-bottom: 15px; }
            .nav-item { margin: 8px 0; text-align: center; }
            .nav-link::after { display: none; }
            .navbar-collapse { padding: 15px 0; border-top: 1px solid #eee; margin-top: 10px;}
        }

        .btn-glow {
            background: linear-gradient(90deg, #ff416c, #ff4b2b);
            color: white !important; border: none;
            box-shadow: 0 0 15px rgba(255, 65, 108, 0.4);
            transition: all 0.3s ease; position: relative;
        }
        .btn-glow:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(255, 65, 108, 0.7); color: white;}

        /* 2. Inner Page Hero Section */
        .inner-hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; 
            padding: 80px 0 60px; 
            text-align: center;
            border-bottom-right-radius: 40px; 
            border-bottom-left-radius: 40px;
            box-shadow: 0 10px 30px rgba(118, 75, 162, 0.2);
            margin-bottom: 50px;
        }
        .inner-hero h1 { font-weight: 700; font-size: 2.8rem; }
        .inner-hero p { font-size: 1.1rem; opacity: 0.9; max-width: 600px; margin: 0 auto; }

        /* 3. About Page Content Styling */
        .about-image {
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            transition: transform 0.4s ease, box-shadow 0.4s ease;
            width: 100%; height: auto; object-fit: cover;
        }
        .about-image:hover { transform: translateY(-10px); box-shadow: 0 25px 45px rgba(102,126,234,0.3); }
        
        .about-heading { color: #2b2d42; font-weight: 700; position: relative; padding-bottom: 15px; margin-bottom: 25px; }
        .about-heading::after {
            content: ''; position: absolute; left: 0; bottom: 0; width: 60px; height: 4px; 
            background: linear-gradient(90deg, #667eea, #764ba2); border-radius: 2px;
        }
        
        .about-text { color: #6c757d; line-height: 1.8; font-size: 1.05rem; margin-bottom: 20px;}
        
        /* Custom List Items */
        .feature-list { list-style: none; padding-left: 0; }
        .feature-list li { margin-bottom: 15px; font-size: 1.05rem; color: #495057; display: flex; align-items: center;}
        .feature-list li i { 
            color: #ffffff; background: #667eea; 
            width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center;
            border-radius: 50%; margin-right: 15px; font-size: 0.8rem; box-shadow: 0 4px 10px rgba(102,126,234,0.3);
        }

        /* ==========================================
           MODIFIED: Animated Stats Section
           ========================================== */
        .stats-box {
            background: white; border-radius: 20px; padding: 40px 20px;
            text-align: center; box-shadow: 0 8px 25px rgba(0,0,0,0.04);
            border: 1px solid rgba(102, 126, 234, 0.05); 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative; overflow: hidden;
            z-index: 1;
        }
        
        /* Subtle Gradient Background on Hover */
        .stats-box::before {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05), rgba(118, 75, 162, 0.1));
            z-index: -1; opacity: 0; transition: opacity 0.4s ease;
        }

        .stats-box:hover { 
            transform: translateY(-12px); 
            box-shadow: 0 20px 40px rgba(102, 126, 234, 0.15); 
            border-color: rgba(102, 126, 234, 0.3);
        }
        .stats-box:hover::before { opacity: 1; }

        .stats-icon { 
            font-size: 3rem; 
            /* Gradient text for icon */
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 20px; 
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
            display: inline-block;
        }
        
        /* Icon Bounce Effect on Hover */
        .stats-box:hover .stats-icon { transform: scale(1.15) rotate(5deg); }

        .stats-number { font-size: 2.8rem; font-weight: 800; color: #2b2d42; margin-bottom: 5px; letter-spacing: -1px;}
        .stats-text { color: #6c757d; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; font-size: 0.9rem;}

        /* Footer */
        footer { 
            background: #1a1a2e; color: #f0f0f0; 
            padding: 60px 0 20px; margin-top: auto; position: relative;
        }
        .footer-heading { color: #ffffff; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 25px; position: relative; display: inline-block;}
        .footer-heading::after { content: ''; position: absolute; left: 0; bottom: -8px; width: 40px; height: 3px; background: #667eea; border-radius: 2px;}
        
        @media (max-width: 768px) {
            footer .text-md-start { text-align: center !important; }
            .footer-heading::after { left: 50%; transform: translateX(-50%); }
            .social-icons { justify-content: center; display: flex; }
            .inner-hero h1 { font-size: 2.2rem; }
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
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" style="color: #667eea !important; font-weight: 700;" href="about.php">About</a></li>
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

    <div class="inner-hero">
        <div class="container">
            <h1>About CEMS</h1>
            <p class="mt-2">Transforming the way college events are organized, managed, and experienced.</p>
        </div>
    </div>

    <div class="container mb-5 pb-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <img src="https://images.unsplash.com/photo-1523580494863-6f3031224c94?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="College Students" class="about-image img-fluid">
            </div>
            
            <div class="col-lg-6">
                <h2 class="about-heading">Our Story & Mission</h2>
                <p class="about-text">
                    Managing college events manually with paper forms, long queues, and confusing excel sheets is a thing of the past. 
                    <strong>College Event Management System (CEMS)</strong> was built to digitize and automate the entire campus event lifecycle.
                </p>
                <p class="about-text">
                    From simple 1-click student registrations to automated file-based attendance and instant e-certificate generation, 
                    we provide a seamless bridge between event coordinators and participating students.
                </p>
                
                <h5 class="fw-bold mt-4 mb-3" style="color: #2b2d42;">Why CEMS Stands Out:</h5>
                <ul class="feature-list">
                    <li><i class="fa-solid fa-check"></i> Paperless & Eco-friendly Registration Process</li>
                    <li><i class="fa-solid fa-check"></i> Bulk Attendance Upload via CSV/Excel Files</li>
                    <li><i class="fa-solid fa-check"></i> Automatic Verified Certificate Generation</li>
                    <li><i class="fa-solid fa-check"></i> Real-time Dashboard Analytics for Admins</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="container mb-5 pb-5">
        <div class="row g-4 justify-content-center">
            <div class="col-lg-4 col-md-6">
                <div class="stats-box">
                    <i class="fa-solid fa-calendar-check stats-icon"></i>
                    <div class="stats-number">50+</div>
                    <div class="stats-text">Events Managed</div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="stats-box">
                    <i class="fa-solid fa-users stats-icon"></i>
                    <div class="stats-number">5,000+</div>
                    <div class="stats-text">Active Students</div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="stats-box">
                    <i class="fa-solid fa-award stats-icon"></i>
                    <div class="stats-number">10k+</div>
                    <div class="stats-text">Certificates Issued</div>
                </div>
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