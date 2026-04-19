<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Simple PHP to handle form submission message (demo)
$form_status = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ye baad me database ya email se connect kar sakte ho
    $form_status = "<div class='alert alert-success mt-3'>Thank you! Your message has been sent successfully. We will get back to you soon.</div>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - CEMS</title>
    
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

        /* 3. Contact Form & Info Styling */
        .contact-card {
            background: white; border-radius: 20px; padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,0.03);
            height: 100%;
        }
        
        .contact-heading { color: #2b2d42; font-weight: 700; margin-bottom: 25px; }
        
        /* Form Controls */
        .form-control {
            border-radius: 10px; padding: 12px 20px; border: 1px solid #e0e0e0;
            background-color: #f8f9fa; transition: all 0.3s ease;
        }
        .form-control:focus {
            background-color: white; border-color: #667eea; box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        .form-label { font-weight: 500; color: #4a4a4a; margin-bottom: 8px; }
        
        /* Info Info List */
        .info-list { list-style: none; padding: 0; margin-top: 30px;}
        .info-list li { display: flex; margin-bottom: 25px; }
        .info-icon {
            width: 50px; height: 50px; border-radius: 12px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            color: #667eea; font-size: 1.2rem; display: flex; align-items: center; justify-content: center;
            margin-right: 20px; flex-shrink: 0;
        }
        .info-text h6 { font-weight: 700; color: #2b2d42; margin-bottom: 5px;}
        .info-text p { color: #6c757d; margin: 0; font-size: 0.95rem;}

        /* Contact Image */
        .contact-image {
            width: 100%; max-width: 450px; height: auto; display: block; margin: 0 auto;
            border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.08);
            transition: transform 0.4s ease;
        }
        .contact-image:hover { transform: translateY(-10px); }

        /* 4. Footer Design */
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
                    <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                    <li class="nav-item"><a class="nav-link" style="color: #667eea !important; font-weight: 700;" href="contact.php">Contact</a></li>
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
            <h1>Get in Touch</h1>
            <p class="mt-2">Have questions about an event or need technical support? We're here to help.</p>
        </div>
    </div>

    <div class="container mb-5 pb-5">
        <div class="row g-5 align-items-center">
            
            <div class="col-lg-6">
                <div class="contact-card">
                    <h3 class="contact-heading">Send us a Message</h3>
                    <p class="text-muted mb-4">Fill out the form below and our support team will get back to you within 24 hours.</p>
                    
                    <?php echo $form_status; ?>
                    
                    <form action="contact.php" method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" required placeholder="Aditya Kumar">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" required placeholder="Ray">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email" required placeholder="aditya@example.com">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Your Message</label>
                            <textarea class="form-control" name="message" rows="4" required placeholder="How can we help you?"></textarea>
                        </div>
                        <button type="submit" class="btn btn-glow w-100 py-3 rounded-pill fw-bold fs-6">
                            Send Message <i class="fa-solid fa-paper-plane ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="col-lg-6">
                <img src="https://images.unsplash.com/photo-1596524430615-b46475ddff6e?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Contact Us" class="contact-image mb-5">
                
                <div class="ps-lg-4">
                    <h4 class="fw-bold" style="color: #2b2d42;">Contact Information</h4>
                    <p class="text-muted">Feel free to reach out to us directly through the channels below.</p>
                    
                    <ul class="info-list">
                        <li>
                            <div class="info-icon"><i class="fa-solid fa-location-dot"></i></div>
                            <div class="info-text">
                                <h6>Our Location</h6>
                                <p>123 College Campus, Tech IT Building<br>Patna, Bihar, India 800001</p>
                            </div>
                        </li>
                        <li>
                            <div class="info-icon"><i class="fa-solid fa-envelope"></i></div>
                            <div class="info-text">
                                <h6>Email Address</h6>
                                <p>support@cems.com<br>admin@cems.com</p>
                            </div>
                        </li>
                        <li>
                            <div class="info-icon"><i class="fa-solid fa-phone"></i></div>
                            <div class="info-text">
                                <h6>Phone Number</h6>
                                <p>+91 9876543210<br>Available Mon-Fri, 9am - 5pm</p>
                            </div>
                        </li>
                    </ul>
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