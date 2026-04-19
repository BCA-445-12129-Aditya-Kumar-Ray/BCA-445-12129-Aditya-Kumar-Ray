<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security Check
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Database Connection
require_once '../config/db.php'; 

// ==========================================
// 🚀 AJAX ENDPOINT: FETCH REGISTERED STUDENTS
// ==========================================
if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_students') {
    $event_id = intval($_GET['event_id']);
    
    // Fetch students registered for this specific event
    $sql = "SELECT u.name, u.student_id, u.course, u.batch, u.email, u.phone, r.status, r.attendance 
            FROM registrations r 
            JOIN users u ON r.student_id = u.id 
            WHERE r.event_id = $event_id 
            ORDER BY r.reg_id DESC";
            
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        // ADDED: 'table-scrollable' class for max 10 rows with scroll
        $html = '<div class="table-responsive table-scrollable"><table class="table table-hover align-middle custom-table">';
        $html .= '<thead><tr><th>Student</th><th>Course Info</th><th>Contact</th><th>Registration</th><th>Attendance</th></tr></thead><tbody>';
        
        while ($row = $result->fetch_assoc()) {
            $badge_status = ($row['status'] == 'Approved') ? 'bg-success' : 'bg-warning text-dark';
            $badge_att = ($row['attendance'] == 'Present') ? 'bg-primary' : 'bg-secondary';
            
            $html .= '<tr>';
            $html .= '<td><div class="fw-bold text-dark">'.$row['name'].'</div><div class="small text-muted">ID: '.$row['student_id'].'</div></td>';
            $html .= '<td><div class="fw-semibold">'.$row['course'].'</div><div class="small text-muted">'.$row['batch'].'</div></td>';
            $html .= '<td><div class="small"><i class="fa-solid fa-phone me-1 text-muted"></i> '.$row['phone'].'</div><div class="small"><i class="fa-solid fa-envelope me-1 text-muted"></i> '.$row['email'].'</div></td>';
            $html .= '<td><span class="badge rounded-pill '.$badge_status.'">'.$row['status'].'</span></td>';
            $html .= '<td><span class="badge rounded-pill '.$badge_att.'">'.$row['attendance'].'</span></td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
        echo $html;
    } else {
        echo '<div class="text-center py-5 text-muted"><i class="fa-solid fa-users-slash fs-1 mb-3"></i><h5>No students registered for this event yet.</h5></div>';
    }
    exit;
}

// ==========================================
// 📊 DYNAMIC DATA FETCHING (REAL-TIME COUNTS)
// ==========================================

// 1. Total Events Count
$event_count = 0;
$event_query = $conn->query("SELECT COUNT(*) AS total FROM events");
if ($event_query) { $event_count = $event_query->fetch_assoc()['total']; }

// 2. Total Students Count
$student_count = 0;
$student_query = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'student'");
if ($student_query) { $student_count = $student_query->fetch_assoc()['total']; }

// 3. Pending Approvals Count
$pending_count = 0;
$val = $conn->query("SHOW TABLES LIKE 'registrations'");
if($val->num_rows > 0) {
    $pending_query = $conn->query("SELECT COUNT(*) AS total FROM registrations WHERE status = 'Pending'");
    if ($pending_query) { $pending_count = $pending_query->fetch_assoc()['total']; }
}

// Fetch all events for the dropdown
$all_events_sql = "SELECT event_id, event_name FROM events ORDER BY event_date DESC";
$all_events_result = $conn->query($all_events_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CEMS</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* Base Styling */
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F4F7FE; overflow-x: hidden; margin: 0; padding: 0; }
        
        /* 🎨 1. Premium Sidebar */
        .sidebar { height: 100vh; width: 280px; position: fixed; top: 0; left: 0; background: #111827; color: #fff; padding: 30px 20px; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); box-shadow: 4px 0 25px rgba(0,0,0,0.1); z-index: 1050; display: flex; flex-direction: column; }
        .sidebar .brand { font-size: 1.8rem; font-weight: 800; text-align: center; margin-bottom: 40px; color: #fff; text-decoration: none; display: block; letter-spacing: 1px; }
        .sidebar .brand span { background: linear-gradient(135deg, #4318FF, #868CFF); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-menu { flex-grow: 1; }
        .sidebar a { padding: 16px 20px; text-decoration: none; font-size: 1.05rem; font-weight: 500; color: #9CA3AF; display: flex; align-items: center; border-radius: 15px; transition: all 0.3s ease; margin-bottom: 8px; position: relative; }
        .sidebar a i { margin-right: 15px; font-size: 1.2rem; transition: transform 0.3s ease; width: 25px; text-align: center;}
        .sidebar a:hover, .sidebar a.active { color: #fff; background: linear-gradient(135deg, rgba(67, 24, 255, 0.1), rgba(67, 24, 255, 0.0)); }
        .sidebar a.active { background: #4318FF; box-shadow: 0 10px 20px rgba(67, 24, 255, 0.3); }
        .sidebar a:hover i { transform: scale(1.15); color: #fff;}
        .sidebar a.active i { color: #fff; }
        .logout-btn { background: rgba(239, 68, 68, 0.1); color: #EF4444 !important; margin-top: auto; border-radius: 15px; }
        .logout-btn:hover { background: #EF4444 !important; color: white !important; box-shadow: 0 10px 20px rgba(239, 68, 68, 0.3); }

        /* 🖼️ 2. Main Content Area */
        .main-content { margin-left: 280px; padding: 20px 40px; transition: all 0.4s ease; min-height: 100vh; display: flex; flex-direction: column; }
        
        /* 🚀 3. Glassmorphism Top Navbar */
        .admin-top-nav { display: flex; justify-content: space-between; align-items: center; background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(15px); padding: 15px 30px; border-radius: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.02); margin-bottom: 40px; position: sticky; top: 20px; z-index: 100; border: 1px solid rgba(255,255,255,0.6); }
        .menu-toggle { display: none; font-size: 1.5rem; color: #111827; cursor: pointer; background: none; border: none; padding: 0; margin-right: 20px;}
        .search-bar { background: #F4F7FE; border-radius: 30px; padding: 10px 20px; display: flex; align-items: center; width: 300px; border: 1px solid #E2E8F0;}
        .search-bar input { border: none; background: none; outline: none; margin-left: 10px; width: 100%; font-size: 0.9rem;}
        .user-profile { display: flex; align-items: center; gap: 15px; cursor: pointer;}
        .user-profile .avatar { width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #4318FF, #868CFF); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 10px rgba(67, 24, 255, 0.3); }

        /* ✨ 4. Animated Stats Cards */
        .stat-card { border-radius: 20px; padding: 30px; color: white; position: relative; overflow: hidden; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.05); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); z-index: 1; height: 100%; }
        .fade-in-up { animation: fadeInUp 0.8s ease forwards; opacity: 0; transform: translateY(20px); }
        .delay-1 { animation-delay: 0.1s; } .delay-2 { animation-delay: 0.2s; } .delay-3 { animation-delay: 0.3s; }
        @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
        .stat-card::before { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 60%); opacity: 0; transition: opacity 0.5s; z-index: -1; }
        .stat-card:hover { transform: translateY(-10px) scale(1.02); }
        .stat-card:hover::before { opacity: 1; }
        .stat-card i.bg-icon { position: absolute; right: -15px; bottom: -25px; font-size: 7rem; opacity: 0.15; transform: rotate(-15deg); transition: transform 0.4s ease; }
        .stat-card:hover i.bg-icon { transform: rotate(0deg) scale(1.1); }
        .stat-card h3 { font-size: 3rem; font-weight: 800; margin-bottom: 5px; letter-spacing: -1px; text-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .stat-card p { font-size: 1.1rem; font-weight: 500; margin: 0; opacity: 0.9; letter-spacing: 0.5px; }
        
        .card-blue { background: linear-gradient(135deg, #4318FF 0%, #868CFF 100%); box-shadow: 0 15px 30px rgba(67, 24, 255, 0.2); }
        .card-green { background: linear-gradient(135deg, #05CD99 0%, #43E97B 100%); box-shadow: 0 15px 30px rgba(5, 205, 153, 0.2); }
        .card-orange { background: linear-gradient(135deg, #FFCE20 0%, #FF9020 100%); box-shadow: 0 15px 30px rgba(255, 206, 32, 0.2); }

        /* 🛠️ 5. Interactive Action Section */
        .action-section { background: white; border-radius: 20px; padding: 35px; box-shadow: 0 10px 40px rgba(0,0,0,0.03); margin-top: 20px; margin-bottom: 30px;}
        .action-card { border: 1px solid #E2E8F0; border-radius: 15px; padding: 25px 20px; text-align: center; transition: all 0.3s ease; text-decoration: none; color: #111827; display: block; height: 100%; }
        .action-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.05); border-color: #4318FF; }
        .action-icon { width: 65px; height: 65px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; margin: 0 auto 15px; transition: all 0.3s ease; }
        .action-card:hover .action-icon { background: #4318FF !important; color: white !important; transform: scale(1.1); box-shadow: 0 10px 20px rgba(67, 24, 255, 0.3); }

        /* 📋 6. Registered Students Table Section (SCROLLABLE UPDATE) */
        .registration-section { background: white; border-radius: 20px; padding: 35px; box-shadow: 0 10px 40px rgba(0,0,0,0.03); margin-top: 20px; border: 1px solid rgba(255,255,255,0.6); }
        .event-selector { border-radius: 12px; padding: 12px 20px; border: 1px solid #E2E8F0; background-color: #F8FAFC; font-weight: 500; transition: all 0.3s; width: 100%; max-width: 400px; cursor: pointer;}
        .event-selector:focus { border-color: #4318FF; box-shadow: 0 0 0 4px rgba(67, 24, 255, 0.1); background-color: white;}
        
        /* Smooth Scroll logic */
        .table-scrollable { max-height: 500px; overflow-y: auto; border-radius: 10px; border: 1px solid #F1F5F9; }
        .table-scrollable::-webkit-scrollbar { width: 8px; }
        .table-scrollable::-webkit-scrollbar-track { background: #f8fafc; border-radius: 10px; }
        .table-scrollable::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .table-scrollable::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        .custom-table th { background-color: #F8FAFC; color: #64748B; font-weight: 600; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; padding: 15px; position: sticky; top: 0; z-index: 10; box-shadow: 0 2px 5px rgba(0,0,0,0.02);}
        .custom-table td { padding: 15px; vertical-align: middle; border-bottom: 1px solid #F1F5F9; font-size: 0.95rem;}
        .custom-table tbody tr { transition: all 0.2s ease; }
        .custom-table tbody tr:hover { background-color: #F8FAFC; }

        /* 📝 7. Premium Footer */
        .premium-footer { margin-top: auto; padding: 25px 30px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.02); border: 1px solid rgba(255,255,255,0.6); display: flex; justify-content: space-between; align-items: center; transition: all 0.3s ease; margin-bottom: 10px; margin-top: 40px;}
        .premium-footer:hover { transform: translateY(-3px); box-shadow: 0 15px 35px rgba(67, 24, 255, 0.05); }
        .footer-brand { display: flex; align-items: center; gap: 10px; font-weight: 700; color: #111827; font-size: 1.1rem;}
        .footer-brand i { color: #4318FF; font-size: 1.3rem;}
        .footer-text { color: #64748B; font-size: 0.9rem; font-weight: 500;}
        .footer-text span { color: #4318FF; font-weight: 700; }
        .footer-text .heart { color: #EF4444; animation: pulse 1.5s infinite; display: inline-block;}
        @keyframes pulse { 0% { transform: scale(1); } 50% { transform: scale(1.2); } 100% { transform: scale(1); } }
        .footer-links { display: flex; gap: 20px; align-items: center;}
        .footer-links a { color: #64748B; text-decoration: none; font-size: 0.9rem; font-weight: 600; transition: color 0.3s ease;}
        .footer-links a:hover { color: #4318FF; }
        .footer-socials { display: flex; gap: 10px; }
        .footer-socials a { width: 35px; height: 35px; border-radius: 10px; background: #F1F5F9; color: #64748B; display: flex; justify-content: center; align-items: center; transition: all 0.3s ease; }
        .footer-socials a:hover { background: #4318FF; color: white; transform: translateY(-3px); box-shadow: 0 5px 15px rgba(67, 24, 255, 0.2);}

        /* 📱 Mobile Responsiveness */
        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); width: 260px; }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 15px; }
            .menu-toggle { display: block; }
            .search-bar { display: none; }
            .admin-top-nav { padding: 15px 20px; border-radius: 15px; top: 10px;}
            .premium-footer { flex-direction: column; gap: 15px; text-align: center; padding: 20px;}
            .footer-links { flex-direction: column; gap: 10px; }
        }
        
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(17, 24, 39, 0.4); backdrop-filter: blur(3px); z-index: 1040; display: none; opacity: 0; transition: opacity 0.3s; }
        .sidebar-overlay.show { display: block; opacity: 1; }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="sidebar" id="sidebar">
        <a href="dashboard.php" class="brand"><i class="fa-solid fa-graduation-cap me-2"></i><span>CEMS</span> Admin</a>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="active"><i class="fa-solid fa-chart-pie"></i> Dashboard Overview</a>
            <a href="create_event.php"><i class="fa-solid fa-calendar-plus"></i> Create New Event</a>
            <a href="manage_events.php"><i class="fa-solid fa-list-check"></i> Manage Events</a>
            <a href="upload_attendance.php"><i class="fa-solid fa-qrcode"></i> Geofence Display</a>
            <a href="generate_certificates.php"><i class="fa-solid fa-certificate"></i> Certificates</a>
        </div>
        
        <a href="../logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Secure Logout</a>
    </div>

    <div class="main-content">
        
        <div class="admin-top-nav">
            <div class="d-flex align-items-center">
                <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars-staggered"></i></button>
                <div class="search-bar">
                    <i class="fa-solid fa-magnifying-glass text-muted"></i>
                    <input type="text" placeholder="Search events, students...">
                </div>
            </div>
            
            <div class="user-profile">
                <div class="d-none d-md-block text-end pe-2">
                    <h6 class="m-0 fw-bold" style="font-size: 0.95rem; color: #111827;"><?php echo $_SESSION['user_name']; ?></h6>
                    <small style="color: #4318FF; font-weight: 700; font-size: 0.75rem;">ADMINISTRATOR</small>
                </div>
                <div class="avatar">
                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                </div>
            </div>
        </div>

        <div class="mb-4 fade-in-up delay-1">
            <h3 class="fw-bold" style="color: #2b2d42;">Overview</h3>
            <p class="text-muted">Real-time statistics from your CEMS database.</p>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-xl-4 col-md-6">
                <div class="stat-card card-blue fade-in-up delay-1">
                    <h3><?php echo $event_count; ?></h3>
                    <p>Total Events Managed</p>
                    <i class="fa-solid fa-calendar-days bg-icon"></i>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="stat-card card-green fade-in-up delay-2">
                    <h3><?php echo $student_count; ?></h3>
                    <p>Registered Students</p>
                    <i class="fa-solid fa-users bg-icon"></i>
                </div>
            </div>
            <div class="col-xl-4 col-md-12">
                <div class="stat-card card-orange fade-in-up delay-3">
                    <h3><?php echo $pending_count; ?></h3>
                    <p>Pending Approvals</p>
                    <i class="fa-solid fa-clock-rotate-left bg-icon"></i>
                </div>
            </div>
        </div>

        <div class="action-section fade-in-up delay-3">
            <h5 class="fw-bold mb-4" style="color: #2b2d42;">Quick Operations</h5>
            <div class="row g-4">
                <div class="col-md-4">
                    <a href="create_event.php" class="action-card">
                        <div class="action-icon" style="background: rgba(67, 24, 255, 0.1); color: #4318FF;">
                            <i class="fa-solid fa-calendar-plus"></i>
                        </div>
                        <h6 class="fw-bold">Create Event</h6>
                        <small class="text-muted">Draft a new hackathon, seminar or fest.</small>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="manage_events.php" class="action-card">
                        <div class="action-icon" style="background: rgba(5, 205, 153, 0.1); color: #05CD99;">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </div>
                        <h6 class="fw-bold">Manage Events</h6>
                        <small class="text-muted">Edit details or view student registrations.</small>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="upload_attendance.php" class="action-card">
                        <div class="action-icon" style="background: rgba(255, 206, 32, 0.1); color: #FF9020;">
                            <i class="fa-solid fa-qrcode"></i>
                        </div>
                        <h6 class="fw-bold">QR Attendance</h6>
                        <small class="text-muted">Generate Geofenced QR for live scanning.</small>
                    </a>
                </div>
            </div>
        </div>

        <div class="registration-section fade-in-up delay-3 mb-5">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                <div>
                    <h5 class="fw-bold mb-1" style="color: #2b2d42;"><i class="fa-solid fa-users-viewfinder text-primary me-2"></i> Event Registrations</h5>
                    <small class="text-muted">Select an event to view registered students.</small>
                </div>
                
                <select id="eventSelector" class="event-selector">
                    <option value="" disabled selected>-- Choose Event --</option>
                    <?php 
                    if ($all_events_result && $all_events_result->num_rows > 0) {
                        while($row = $all_events_result->fetch_assoc()) {
                            echo "<option value='".$row['event_id']."'>".$row['event_name']."</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <div id="studentTableContainer">
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-mouse-pointer fs-1 mb-3 opacity-50"></i>
                    <h5>Please select an event from the dropdown above.</h5>
                </div>
            </div>
        </div>

        <footer class="premium-footer fade-in-up delay-3">
            <div class="footer-brand">
                <i class="fa-solid fa-graduation-cap"></i> CEMS Panel
            </div>
            
            <div class="footer-text">
                &copy; <?php echo date("Y"); ?> All Rights Reserved. Crafted with <i class="fa-solid fa-heart heart"></i> by <span>Aditya Kumar Ray</span>
            </div>
            
            <div class="footer-links">
                <a href="#">Support</a>
                <a href="#">Documentation</a>
                <div class="footer-socials ms-2">
                    <a href="#"><i class="fa-brands fa-github"></i></a>
                    <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
                </div>
            </div>
        </footer>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Sidebar Toggle Logic
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        menuToggle.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar); 

        // 🚀 AJAX Logic to Fetch Students based on Selected Event
        document.getElementById('eventSelector').addEventListener('change', function() {
            const eventId = this.value;
            const container = document.getElementById('studentTableContainer');
            
            // Show loading spinner
            container.innerHTML = '<div class="text-center py-5"><i class="fa-solid fa-circle-notch fa-spin fs-2 text-primary mb-3"></i><p class="text-muted">Loading students...</p></div>';
            
            // Fetch data
            fetch(`dashboard.php?ajax=get_students&event_id=${eventId}`)
                .then(response => response.text())
                .then(html => {
                    container.innerHTML = html;
                })
                .catch(error => {
                    container.innerHTML = '<div class="alert alert-danger">Error fetching data. Please try again.</div>';
                });
        });
    </script>
</body>
</html>