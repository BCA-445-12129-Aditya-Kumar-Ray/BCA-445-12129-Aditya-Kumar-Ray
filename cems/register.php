<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/db.php'; 

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Inputs (Trim & Escape)
    $name = $conn->real_escape_string(trim($_POST['name']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $phone = $conn->real_escape_string(trim($_POST['phone']));
    $role = $conn->real_escape_string($_POST['role']);
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    
    // Dynamic fields
    $course = (isset($_POST['course']) && !empty($_POST['course'])) ? $conn->real_escape_string($_POST['course']) : NULL;
    $batch = (isset($_POST['batch']) && !empty($_POST['batch'])) ? $conn->real_escape_string($_POST['batch']) : NULL;
    $student_id = (isset($_POST['student_id']) && !empty($_POST['student_id'])) ? $conn->real_escape_string(trim($_POST['student_id'])) : NULL;

    // --- Validations ---
    
    // Phone Validation
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        $error = "Please enter a valid 10-digit Indian phone number.";
    } 
    // Admin Validation
    else if ($role == 'admin') {
        $admin_code = $_POST['admin_code'];
        if ($admin_code !== 'ADMIN@9546') {
            $error = "Invalid Admin Code! You cannot register as an Admin/Teacher.";
        }
    } 
    // Student Validation (Course, Batch, & Custom Student ID)
    else if ($role == 'student') {
        if(empty($course) || empty($batch)) {
            $error = "Please select your Course and Batch.";
        } else if (empty($student_id) || !preg_match('/^\d{3}-\d{3,5}$/', $student_id)) {
            // Updated Regex: 3 digits, hyphen, then 3 to 5 digits
            $error = "Invalid Student ID! Format: 000-000 to 000-00000.";
        }
    }
    
    // Password Strength & Match Check
    if ($error == "") {
        if (!preg_match('/^(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $password)) {
            $error = "Password must be min 8 chars, contain 1 Capital, 1 Number & 1 Special character.";
        } 
        else if ($password !== $cpassword) {
            $error = "Passwords do not match! Please try again.";
        } 
        else {
            // Database Checks (Email & Student ID uniqueness)
            $check_email = "SELECT id FROM users WHERE email = '$email'";
            $result = $conn->query($check_email);
            
            if ($result && $result->num_rows > 0) {
                $error = "This Email is already registered! Please Login.";
            } else {
                // If student, check if Student ID is already taken
                $id_duplicate = false;
                if ($role == 'student' && $student_id != NULL) {
                    $check_id = "SELECT id FROM users WHERE student_id = '$student_id'";
                    $id_res = $conn->query($check_id);
                    if ($id_res && $id_res->num_rows > 0) {
                        $id_duplicate = true;
                        $error = "This Student ID is already registered! Please verify.";
                    }
                }
                
                if(!$id_duplicate) {
                    // All good! Hash Password and Insert
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Format NULLs for SQL
                    $course_val = $course ? "'$course'" : "NULL";
                    $batch_val = $batch ? "'$batch'" : "NULL";
                    $std_id_val = $student_id ? "'$student_id'" : "NULL";
                    
                    $sql = "INSERT INTO users (name, email, student_id, phone, password, role, course, batch) 
                            VALUES ('$name', '$email', $std_id_val, '$phone', '$hashed_password', '$role', $course_val, $batch_val)";
                    
                    if ($conn->query($sql) === TRUE) {
                        $success = "Registration Successful! Welcome $name, you can now Log in.";
                    } else {
                        $error = "Database Error: " . $conn->error;
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Sign Up - CEMS</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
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

        /* Register Card Layout */
        .login-wrapper { background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 15px 35px rgba(0,0,0,0.08); margin: 60px auto; max-width: 1050px; }
        
        .login-img-container {
            background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
            display: flex; flex-direction: column; justify-content: center; align-items: center; color: white; padding: 40px; position: relative; overflow: hidden;
        }
        .login-img-container::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: url('https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80') center/cover;
            opacity: 0.15; z-index: 1; mix-blend-mode: overlay;
        }
        .login-img-content { z-index: 2; text-align: center; }
        
        .login-form-container { padding: 40px 50px; }
        
        /* Inputs & Controls */
        .form-control, .form-select { 
            border-radius: 10px; padding: 12px 20px 12px 45px; border: 1px solid #e0e0e0; 
            background-color: #f8f9fa; transition: all 0.3s ease; height: 50px; 
        }
        .form-select { padding-left: 45px; cursor: pointer; color: #4a4a4a; }
        .form-control:focus, .form-select:focus { background-color: white; border-color: #ff416c; box-shadow: 0 0 0 4px rgba(255, 65, 108, 0.1); }
        
        .input-group-custom { position: relative; margin-bottom: 20px; } 
        .input-group-custom i.icon-left { position: absolute; left: 16px; top: 16px; color: #a0a0a0; font-size: 1.1rem; z-index: 10; transition: color 0.3s ease;}
        .form-control:focus + i.icon-left, .form-select:focus ~ i.icon-left, .form-control:focus ~ i.icon-left { color: #ff416c; }

        .btn-register {
            background: linear-gradient(90deg, #ff416c, #ff4b2b); border: none; color: white;
            box-shadow: 0 5px 15px rgba(255, 65, 108, 0.3); transition: all 0.4s ease; position: relative; overflow: hidden;
        }
        .btn-register:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(255, 65, 108, 0.6); color: white;}
        .btn-register i { transition: transform 0.3s ease; }
        .btn-register:hover i { transform: translateX(6px); }

        #studentFields, #adminFields, #studentIdField { transition: all 0.3s ease; }
        
        /* Footer */
        footer { background: #1a1a2e; color: #f0f0f0; padding: 60px 0 20px; margin-top: auto; position: relative; }
        .footer-heading { color: #ffffff; font-weight: 600; margin-bottom: 25px; position: relative; display: inline-block;}
        .footer-heading::after { content: ''; position: absolute; left: 0; bottom: -8px; width: 40px; height: 3px; background: #667eea; border-radius: 2px;}
        .footer-text { color: #b3b3c4; font-size: 0.95rem; line-height: 1.6;} 
        .footer-link { color: #b3b3c4; text-decoration: none; display: block; margin-bottom: 12px; transition: all 0.3s ease; font-size: 0.95rem;} 
        .footer-link:hover { color: #ffffff; padding-left: 5px; }

        @media (max-width: 768px) {
            .login-form-container { padding: 40px 20px; }
            footer .text-md-start { text-align: center !important; }
            .footer-heading::after { left: 50%; transform: translateX(-50%); }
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
                        <a class="btn btn-outline-dark rounded-pill px-4 fw-medium shadow-sm w-100" href="login.php">Login</a>
                    </li>
                    <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                        <a class="btn btn-glow rounded-pill px-4 fw-medium shadow-sm w-100" style="background: linear-gradient(90deg, #ff416c, #ff4b2b);" href="register.php">Sign Up <i class="fa-solid fa-rocket ms-1"></i></a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="login-wrapper row g-0">
            <div class="col-lg-5 login-img-container d-none d-lg-flex">
                <div class="login-img-content">
                    <i class="fa-solid fa-user-shield mb-4" style="font-size: 4.5rem; text-shadow: 0 5px 15px rgba(0,0,0,0.2);"></i>
                    <h2 class="fw-bold mb-3 text-white">Join the Network!</h2>
                    <p class="mb-0 fs-6 text-white opacity-75">Create a secure account to access CEMS features. Ensure you select the correct role.</p>
                </div>
            </div>
            
            <div class="col-lg-7 login-form-container">
                <div class="text-center mb-3 pb-2">
                    <h3 class="fw-bold" style="color: #2b2d42;">Create Account</h3>
                </div>
                
                <?php 
                    if($error != "") { echo "<div class='alert alert-danger shadow-sm border-0 py-2'><i class='fa-solid fa-circle-exclamation me-2'></i> $error</div>"; } 
                    if($success != "") { echo "<div class='alert alert-success shadow-sm border-0 py-2'><i class='fa-solid fa-circle-check me-2'></i> $success</div>"; }
                ?>

                <form action="register.php" method="POST">
                    
                    <div class="input-group-custom">
                        <select name="role" id="roleSelect" class="form-select fw-medium" required>
                            <option value="student" selected>👨‍🎓 Register as Student</option>
                            <option value="admin">🛡️ Register as Admin / Teacher</option>
                        </select>
                        <i class="fa-solid fa-users icon-left"></i>
                    </div>

                    <div class="row gx-3">
                        <div class="col-md-6">
                            <div class="input-group-custom">
                                <input type="text" name="name" class="form-control" required placeholder="Full Name">
                                <i class="fa-solid fa-user icon-left"></i>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group-custom">
                                <input type="tel" name="phone" pattern="[6-9][0-9]{9}" title="Enter a valid 10-digit Indian phone number" class="form-control" required placeholder="Phone Number">
                                <i class="fa-solid fa-phone icon-left"></i>
                            </div>
                        </div>
                    </div>

                    <div class="row gx-3">
                        <div class="col-md-12" id="emailCol">
                            <div class="input-group-custom">
                                <input type="email" name="email" class="form-control" required placeholder="Valid Email Address">
                                <i class="fa-solid fa-envelope icon-left"></i>
                            </div>
                        </div>
                        
                        <div class="col-md-6" id="studentIdField">
                            <div class="input-group-custom">
                                <input type="text" name="student_id" id="studentIdInput" class="form-control" placeholder="Student ID (000-000)" pattern="\d{3}-\d{3,5}" title="Format: 000-000 to 000-00000">
                                <i class="fa-solid fa-id-card icon-left"></i>
                            </div>
                        </div>
                    </div>

                    <div class="row gx-3" id="studentFields">
                        <div class="col-md-6">
                            <div class="input-group-custom">
                                <select name="course" id="courseSelect" class="form-select">
                                    <option value="" disabled selected>Select CIMAGE Course</option>
                                    <option value="BCA">BCA</option>
                                    <option value="BBA">BBA</option>
                                    <option value="BScIT">BSc.IT</option>
                                    <option value="BBM">BBM</option>
                                </select>
                                <i class="fa-solid fa-book icon-left"></i>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group-custom">
                                <select name="batch" id="batchSelect" class="form-select">
                                    <option value="" disabled selected>Select Batch</option>
                                    <option value="Batch 1">Batch 1</option>
                                    <option value="Batch 2">Batch 2</option>
                                    <option value="Batch 3">Batch 3</option>
                                </select>
                                <i class="fa-solid fa-layer-group icon-left"></i>
                            </div>
                        </div>
                    </div>

                    <div class="input-group-custom" id="adminFields" style="display: none;">
                        <input type="password" name="admin_code" id="adminCode" class="form-control" placeholder="Secret Admin Code">
                        <i class="fa-solid fa-key icon-left"></i>
                        <small class="text-danger ms-2 mt-1 d-block" style="font-size: 0.75rem;">* Required for Authorized Admin/Teachers only</small>
                    </div>

                    <p class="text-muted mb-2 mt-2" style="font-size: 0.8rem;"><i class="fa-solid fa-shield-cat text-success me-1"></i> Security: Min 8 chars, 1 Uppercase, 1 Number, 1 Symbol.</p>
                    
                    <div class="row gx-3">
                        <div class="col-md-6">
                            <div class="input-group-custom mb-3">
                                <input type="password" name="password" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_]).{8,}" title="Must contain at least one number, one uppercase, one lowercase letter, one special character, and at least 8 or more characters" class="form-control" required placeholder="Create Password">
                                <i class="fa-solid fa-lock icon-left"></i>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group-custom mb-3">
                                <input type="password" name="cpassword" class="form-control" required placeholder="Confirm Password">
                                <i class="fa-solid fa-check-double icon-left"></i>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-register w-100 py-3 rounded-pill fw-bold fs-6 mb-3">
                        Secure Sign Up <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>
                    
                    <div class="text-center">
                        <p class="text-muted small mb-0">Already registered? <a href="login.php" class="fw-bold text-decoration-none" style="color: #ff416c;">Log in here</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer>
        <div class="container text-center text-md-start">
            <div class="row g-4 mb-4">
                <div class="col-lg-4 col-md-6">
                    <h4 class="footer-heading mb-4"><span style="background: linear-gradient(90deg, #8ec5fc, #e0c3fc); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><i class="fa-solid fa-graduation-cap me-2"></i>CEMS</span></h4>
                    <p class="footer-text pe-lg-4">Revolutionizing college events. From seamless registration to instant certification, we are your ultimate campus experience manager.</p>
                </div>
                <div class="col-lg-2 col-md-6">
                    <h5 class="footer-heading mb-4">Quick Links</h5>
                    <a href="index.php" class="footer-link">Home</a> <a href="about.php" class="footer-link">About Us</a> <a href="contact.php" class="footer-link">Contact</a>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-heading mb-4">Features</h5>
                    <a href="#" class="footer-link">Online Registration</a> <a href="#" class="footer-link">File Attendance</a> <a href="#" class="footer-link">Analytics Dashboard</a>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-heading mb-4">Contact Us</h5>
                    <p class="footer-text mb-2"><i class="fa-solid fa-envelope me-2 text-primary opacity-75"></i> support@cems.com</p>
                    <p class="footer-text"><i class="fa-solid fa-phone me-2 text-primary opacity-75"></i> +91 9876543210</p>
                </div>
            </div>
            <hr style="border-color: rgba(255,255,255,0.1);">
            <div class="text-center footer-text small mt-3">
                &copy; <?php echo date("Y"); ?> CEMS. Crafted with ❤️ by <span class="text-white fw-medium">Aditya Kumar Ray</span>.
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.getElementById('roleSelect').addEventListener('change', function() {
            var role = this.value;
            var studentFields = document.getElementById('studentFields');
            var adminFields = document.getElementById('adminFields');
            var studentIdField = document.getElementById('studentIdField');
            var emailCol = document.getElementById('emailCol');
            
            var courseSelect = document.getElementById('courseSelect');
            var batchSelect = document.getElementById('batchSelect');
            var studentIdInput = document.getElementById('studentIdInput');
            var adminCode = document.getElementById('adminCode');

            if (role === 'student') {
                // Show Student UI
                studentFields.style.display = 'flex';
                adminFields.style.display = 'none';
                studentIdField.style.display = 'block';
                
                // Adjust Email Column to take half width next to Student ID
                emailCol.className = 'col-md-6';
                
                // Constraints
                courseSelect.required = true;
                batchSelect.required = true;
                studentIdInput.required = true;
                
                adminCode.required = false;
                adminCode.value = ""; 
            } 
            else if (role === 'admin') {
                // Show Admin UI
                studentFields.style.display = 'none';
                adminFields.style.display = 'block';
                studentIdField.style.display = 'none';
                
                // Adjust Email Column to take full width
                emailCol.className = 'col-md-12';
                
                // Constraints
                courseSelect.required = false;
                batchSelect.required = false;
                studentIdInput.required = false;
                courseSelect.value = "";
                batchSelect.value = "";
                studentIdInput.value = "";
                
                adminCode.required = true;
            }
        });
        
        document.getElementById('roleSelect').dispatchEvent(new Event('change'));
        
        // Auto-formatting Student ID (Adds hyphen automatically)
        document.getElementById('studentIdInput').addEventListener('input', function (e) {
            var target = e.target;
            var input = target.value.replace(/\D/g, '').substring(0,8); // keep only digits, max 8
            var zip = input.substring(0,3);
            var plus = input.substring(3,8);

            if(input.length > 3){target.value = zip + '-' + plus;}
            else{target.value = zip;}
        });
    </script>
</body>
</html>