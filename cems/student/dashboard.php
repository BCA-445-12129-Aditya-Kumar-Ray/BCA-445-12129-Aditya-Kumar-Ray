<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security Check: Sirf logged-in STUDENT hi is page ko dekh sakta hai
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

// Database Connection
require_once '../config/db.php'; 

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['user_name'];

// 1. Get Student's Course to filter relevant events
$course_sql = "SELECT course FROM users WHERE id = $student_id";
$course_result = $conn->query($course_sql);
$student_course = "All";
if ($course_result && $course_result->num_rows > 0) {
    $student_course = $course_result->fetch_assoc()['course'];
}

// ==========================================
// 📊 DYNAMIC DATA FETCHING FOR STUDENT
// ==========================================
$today = date('Y-m-d');

// Total Available Events (For their specific course or 'All')
$available_events = 0;
$avail_query = $conn->query("SELECT COUNT(*) AS total FROM events WHERE event_date >= '$today' AND (target_course = 'All' OR target_course = '$student_course')");
if ($avail_query) { $available_events = $avail_query->fetch_assoc()['total']; }

// Total Registered Events (For this student)
$registered_events = 0;
$reg_query = $conn->query("SELECT COUNT(*) AS total FROM registrations WHERE student_id = $student_id");
if ($reg_query) { $registered_events = $reg_query->fetch_assoc()['total']; }

// Total Attended Events (For this student)
$attended_events = 0;
$att_query = $conn->query("SELECT COUNT(*) AS total FROM registrations WHERE student_id = $student_id AND attendance = 'Present'");
if ($att_query) { $attended_events = $att_query->fetch_assoc()['total']; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - CEMS</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* Base Styling */
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F4F7FE; overflow-x: hidden; margin: 0; padding: 0; }
        
        /* 🎨 1. Premium Sidebar */
        .sidebar {
            height: 100vh; width: 280px; position: fixed; top: 0; left: 0;
            background: #111827; color: #fff; padding: 30px 20px; 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 4px 0 25px rgba(0,0,0,0.1); z-index: 1050;
            display: flex; flex-direction: column;
        }
        .sidebar .brand { 
            font-size: 1.8rem; font-weight: 800; text-align: center; 
            margin-bottom: 40px; color: #fff; text-decoration: none; display: block; letter-spacing: 1px;
        }
        .sidebar .brand span { 
            background: linear-gradient(135deg, #4318FF, #868CFF); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; 
        }
        
        .nav-menu { flex-grow: 1; }
        .sidebar a {
            padding: 16px 20px; text-decoration: none; font-size: 1.05rem; font-weight: 500;
            color: #9CA3AF; display: flex; align-items: center; border-radius: 15px;
            transition: all 0.3s ease; margin-bottom: 8px; position: relative;
        }
        .sidebar a i { margin-right: 15px; font-size: 1.2rem; transition: transform 0.3s ease; width: 25px; text-align: center;}
        
        .sidebar a:hover, .sidebar a.active { 
            color: #fff; background: linear-gradient(135deg, rgba(67, 24, 255, 0.1), rgba(67, 24, 255, 0.0)); 
        }
        .sidebar a.active { background: #4318FF; box-shadow: 0 10px 20px rgba(67, 24, 255, 0.3); }
        .sidebar a:hover i { transform: scale(1.15); color: #fff;}
        .sidebar a.active i { color: #fff; }

        .logout-btn {
            background: rgba(239, 68, 68, 0.1); color: #EF4444 !important;
            margin-top: auto; border-radius: 15px;
        }
        .logout-btn:hover { background: #EF4444 !important; color: white !important; box-shadow: 0 10px 20px rgba(239, 68, 68, 0.3); }

        /* 🖼️ 2. Main Content Area */
        .main-content { 
            margin-left: 280px; padding: 20px 40px; 
            transition: all 0.4s ease; min-height: 100vh; 
            display: flex; flex-direction: column; 
        }
        .content-wrapper { flex: 1 0 auto; display: flex; flex-direction: column; }
        
        /* 🚀 3. Glassmorphism Top Navbar */
        .student-top-nav { 
            display: flex; justify-content: space-between; align-items: center; 
            background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(15px); 
            padding: 15px 30px; border-radius: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.02); 
            margin-bottom: 40px; position: sticky; top: 20px; z-index: 100;
            border: 1px solid rgba(255,255,255,0.6);
        }
        
        .menu-toggle { display: none; font-size: 1.5rem; color: #111827; cursor: pointer; background: none; border: none; padding: 0; margin-right: 20px;}
        
        .user-profile { display: flex; align-items: center; gap: 15px; cursor: pointer;}
        .user-profile .avatar { 
            width: 45px; height: 45px; border-radius: 50%; 
            background: linear-gradient(135deg, #05CD99, #43E97B); 
            display: flex; align-items: center; justify-content: center; 
            color: white; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 10px rgba(5, 205, 153, 0.3);
        }

        /* ✨ 4. Animated Stats Cards */
        .stat-card { 
            border-radius: 20px; padding: 30px; color: white; position: relative; 
            overflow: hidden; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.05); 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
            z-index: 1; height: 100%;
        }
        .fade-in-up { animation: fadeInUp 0.8s ease forwards; opacity: 0; transform: translateY(20px); }
        .delay-1 { animation-delay: 0.1s; } .delay-2 { animation-delay: 0.2s; } .delay-3 { animation-delay: 0.3s; }
        @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }

        .stat-card::before {
            content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 60%);
            opacity: 0; transition: opacity 0.5s; z-index: -1;
        }
        .stat-card:hover { transform: translateY(-10px) scale(1.02); }
        .stat-card:hover::before { opacity: 1; }
        
        .stat-card i.bg-icon { position: absolute; right: -15px; bottom: -25px; font-size: 7rem; opacity: 0.15; transform: rotate(-15deg); transition: transform 0.4s ease; }
        .stat-card:hover i.bg-icon { transform: rotate(0deg) scale(1.1); }
        
        .stat-card h3 { font-size: 3rem; font-weight: 800; margin-bottom: 5px; letter-spacing: -1px; text-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .stat-card p { font-size: 1.1rem; font-weight: 500; margin: 0; opacity: 0.9; letter-spacing: 0.5px; }
        
        .card-blue { background: linear-gradient(135deg, #4318FF 0%, #868CFF 100%); box-shadow: 0 15px 30px rgba(67, 24, 255, 0.2); }
        .card-green { background: linear-gradient(135deg, #05CD99 0%, #43E97B 100%); box-shadow: 0 15px 30px rgba(5, 205, 153, 0.2); }
        .card-purple { background: linear-gradient(135deg, #9D50BB 0%, #6E48AA 100%); box-shadow: 0 15px 30px rgba(157, 80, 187, 0.2); }

        /* 🛠️ 5. Interactive Action Section */
        .action-section { background: white; border-radius: 20px; padding: 35px; box-shadow: 0 10px 40px rgba(0,0,0,0.03); margin-top: 20px; border: 1px solid rgba(255,255,255,0.6);}
        .action-card {
            border: 1px solid #E2E8F0; border-radius: 15px; padding: 25px 20px; text-align: center;
            transition: all 0.3s ease; text-decoration: none; color: #111827; display: block; height: 100%;
        }
        .action-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.05); border-color: #4318FF; }
        .action-icon {
            width: 65px; height: 65px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 1.6rem; margin: 0 auto 15px; transition: all 0.3s ease;
        }
        .action-card:hover .action-icon { background: #4318FF !important; color: white !important; transform: scale(1.1); box-shadow: 0 10px 20px rgba(67, 24, 255, 0.3); }

        /* 📝 6. Dedicated Student Footer */
        .premium-footer { 
            margin-top: auto; padding: 25px 30px; background: white; border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02); border: 1px solid rgba(255,255,255,0.6);
            display: flex; justify-content: space-between; align-items: center; margin-top: 40px;
        }
        .footer-brand { display: flex; align-items: center; gap: 10px; font-weight: 700; color: #111827; font-size: 1.1rem;}
        .footer-brand i { color: #4318FF; font-size: 1.3rem;}
        .footer-text { color: #64748B; font-size: 0.9rem; font-weight: 500;}
        .footer-text span { color: #4318FF; font-weight: 700; }
        .footer-links { display: flex; gap: 20px; align-items: center;}
        .footer-links a { color: #64748B; text-decoration: none; font-size: 0.9rem; font-weight: 600; transition: color 0.3s ease;}
        .footer-links a:hover { color: #4318FF; }

        /* 📱 Mobile Responsiveness */
        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); width: 260px; }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 15px; }
            .menu-toggle { display: block; }
            .student-top-nav { padding: 15px 20px; border-radius: 15px; top: 10px;}
            .premium-footer { flex-direction: column; gap: 15px; text-align: center; padding: 20px;}
            .footer-links { flex-direction: column; gap: 10px; }
        }
        
        .sidebar-overlay {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(17, 24, 39, 0.4); backdrop-filter: blur(3px);
            z-index: 1040; display: none; opacity: 0; transition: opacity 0.3s;
        }
        .sidebar-overlay.show { display: block; opacity: 1; }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="sidebar" id="sidebar">
        <a href="dashboard.php" class="brand"><i class="fa-solid fa-graduation-cap me-2"></i><span>CEMS</span></a>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="active"><i class="fa-solid fa-house-user"></i> My Dashboard</a>
            <a href="browse_events.php"><i class="fa-solid fa-compass"></i> Discover Events</a>
            <a href="my_registrations.php"><i class="fa-solid fa-ticket"></i> My Registrations</a>
            <a href="scan_qr.php"><i class="fa-solid fa-expand"></i> Scan QR (Attendance)</a>
            <a href="my_certificates.php"><i class="fa-solid fa-award"></i> My Certificates</a>
        </div>
        
        <a href="../logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Secure Logout</a>
    </div>

    <div class="main-content">
        <div class="content-wrapper">
            
            <div class="student-top-nav">
                <div class="d-flex align-items-center">
                    <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars-staggered"></i></button>
                    <div>
                        <h4 class="m-0 fw-bold" style="color: #2b2d42; font-size: 1.4rem;">Student Portal</h4>
                        <p class="text-muted m-0 small fw-medium">Manage your campus activities and events.</p>
                    </div>
                </div>
                
                <div class="user-profile">
                    <div class="d-none d-md-block text-end pe-2">
                        <h6 class="m-0 fw-bold" style="font-size: 0.95rem; color: #111827;"><?php echo htmlspecialchars($student_name); ?></h6>
                        <small style="color: #05CD99; font-weight: 700; font-size: 0.75rem;">STUDENT | <?php echo htmlspecialchars($student_course); ?></small>
                    </div>
                    <div class="avatar">
                        <?php echo strtoupper(substr($student_name, 0, 1)); ?>
                    </div>
                </div>
            </div>

            <div class="mb-4 fade-in-up delay-1">
                <h3 class="fw-bold" style="color: #2b2d42;">Welcome back, <?php echo explode(' ', trim($student_name))[0]; ?>! 👋</h3>
                <p class="text-muted">Here is your campus event summary at a glance.</p>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-xl-4 col-md-6">
                    <div class="stat-card card-blue fade-in-up delay-1">
                        <h3><?php echo $available_events; ?></h3>
                        <p>Available Events</p>
                        <i class="fa-solid fa-compass bg-icon"></i>
                    </div>
                </div>
                <div class="col-xl-4 col-md-6">
                    <div class="stat-card card-purple fade-in-up delay-2">
                        <h3><?php echo $registered_events; ?></h3>
                        <p>My Registrations</p>
                        <i class="fa-solid fa-ticket bg-icon"></i>
                    </div>
                </div>
                <div class="col-xl-4 col-md-12">
                    <div class="stat-card card-green fade-in-up delay-3">
                        <h3><?php echo $attended_events; ?></h3>
                        <p>Events Attended</p>
                        <i class="fa-solid fa-check-double bg-icon"></i>
                    </div>
                </div>
            </div>

            <div class="action-section fade-in-up delay-3">
                <h5 class="fw-bold mb-4" style="color: #2b2d42;">Student Actions</h5>
                <div class="row g-4">
                    <div class="col-md-4">
                        <a href="browse_events.php" class="action-card">
                            <div class="action-icon" style="background: rgba(67, 24, 255, 0.1); color: #4318FF;">
                                <i class="fa-solid fa-calendar-check"></i>
                            </div>
                            <h6 class="fw-bold">Browse Events</h6>
                            <small class="text-muted">Discover and register for new events.</small>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="scan_qr.php" class="action-card">
                            <div class="action-icon" style="background: rgba(157, 80, 187, 0.1); color: #9D50BB;">
                                <i class="fa-solid fa-expand"></i>
                            </div>
                            <h6 class="fw-bold">Mark Attendance</h6>
                            <small class="text-muted">Scan the venue QR code from your phone.</small>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="my_certificates.php" class="action-card">
                            <div class="action-icon" style="background: rgba(5, 205, 153, 0.1); color: #05CD99;">
                                <i class="fa-solid fa-award"></i>
                            </div>
                            <h6 class="fw-bold">My Certificates</h6>
                            <small class="text-muted">Download e-certificates for attended events.</small>
                        </a>
                    </div>
                </div>
            </div>
            
        </div> <footer class="premium-footer fade-in-up delay-3">
            <div class="footer-brand"><i class="fa-solid fa-graduation-cap"></i> CEMS Student</div>
            <div class="footer-text">&copy; <?php echo date("Y"); ?> All Rights Reserved. Crafted with <i class="fa-solid fa-heart text-danger"></i> by <span>Aditya Kumar Ray</span></div>
            <div class="footer-links">
                <a href="#">Help Desk</a>
                <a href="../contact.php">Contact Admin</a>
            </div>
        </footer>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        menuToggle.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar); 
    </script>
</body>
</html>