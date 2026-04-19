<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security Check
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

require_once '../config/db.php'; 

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['user_name'];

// 1. Get Student's Course
$course_sql = "SELECT course FROM users WHERE id = $student_id";
$course_result = $conn->query($course_sql);
$student_course = "All";
if ($course_result && $course_result->num_rows > 0) {
    $student_course = $course_result->fetch_assoc()['course'];
}

// 2. Handle Registration Request
$msg = "";
if (isset($_POST['register_event_id'])) {
    $e_id = intval($_POST['register_event_id']);
    
    // YAHAN FIX KIYA HAI: 'id' ki jagah 'reg_id' use kiya hai
    $check_reg = $conn->query("SELECT reg_id FROM registrations WHERE student_id = $student_id AND event_id = $e_id");
    if ($check_reg->num_rows > 0) {
        $msg = "warning|You are already registered for this event!";
    } else {
        $reg_sql = "INSERT INTO registrations (student_id, event_id, status) VALUES ($student_id, $e_id, 'Approved')";
        if ($conn->query($reg_sql)) {
            $msg = "success|Registration Successful! See you at the event.";
        } else {
            $msg = "danger|Error: " . $conn->error;
        }
    }
}

// 3. Fetch Events for this Student
$today = date('Y-m-d');
$events_sql = "SELECT * FROM events 
               WHERE event_date >= '$today' 
               AND (target_course = 'All' OR target_course = '$student_course') 
               ORDER BY event_date ASC";
$events_result = $conn->query($events_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discover Events - CEMS</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F4F7FE; overflow-x: hidden; margin: 0; padding: 0; }
        
        .sidebar { height: 100vh; width: 280px; position: fixed; top: 0; left: 0; background: #111827; color: #fff; padding: 30px 20px; transition: all 0.4s ease; box-shadow: 4px 0 25px rgba(0,0,0,0.1); z-index: 1050; display: flex; flex-direction: column; }
        .sidebar .brand { font-size: 1.8rem; font-weight: 800; text-align: center; margin-bottom: 40px; color: #fff; text-decoration: none; display: block; letter-spacing: 1px; }
        .sidebar .brand span { background: linear-gradient(135deg, #4318FF, #868CFF); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-menu { flex-grow: 1; }
        .sidebar a { padding: 16px 20px; text-decoration: none; font-size: 1.05rem; font-weight: 500; color: #9CA3AF; display: flex; align-items: center; border-radius: 15px; transition: all 0.3s ease; margin-bottom: 8px; }
        .sidebar a i { margin-right: 15px; font-size: 1.2rem; transition: transform 0.3s ease; width: 25px; text-align: center;}
        .sidebar a:hover, .sidebar a.active { color: #fff; background: linear-gradient(135deg, rgba(67, 24, 255, 0.1), rgba(67, 24, 255, 0.0)); }
        .sidebar a.active { background: #4318FF; box-shadow: 0 10px 20px rgba(67, 24, 255, 0.3); }
        .logout-btn { background: rgba(239, 68, 68, 0.1); color: #EF4444 !important; margin-top: auto; border-radius: 15px; }
        .logout-btn:hover { background: #EF4444 !important; color: white !important; box-shadow: 0 10px 20px rgba(239, 68, 68, 0.3); }

        .main-content { margin-left: 280px; padding: 20px 40px; transition: all 0.4s ease; min-height: 100vh; display: flex; flex-direction: column; }
        .content-wrapper { flex: 1 0 auto; display: flex; flex-direction: column; }
        
        .student-top-nav { display: flex; justify-content: space-between; align-items: center; background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(15px); padding: 15px 30px; border-radius: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.02); margin-bottom: 40px; position: sticky; top: 20px; z-index: 100; border: 1px solid rgba(255,255,255,0.6); }
        .menu-toggle { display: none; font-size: 1.5rem; color: #111827; cursor: pointer; background: none; border: none; padding: 0; margin-right: 20px;}
        
        .user-profile { display: flex; align-items: center; gap: 15px; }
        .user-profile .avatar { width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #05CD99, #43E97B); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 10px rgba(5, 205, 153, 0.3); }

        .event-card {
            background: white; border-radius: 24px; overflow: hidden; border: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: 0 10px 30px rgba(0,0,0,0.02); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex; flex-direction: column; height: 100%; position: relative;
        }
        .event-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.06); border-color: #4318FF; }
        
        .event-img-box { height: 200px; width: 100%; overflow: hidden; position: relative; background: #f0f0f0; }
        .event-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; }
        .event-card:hover .event-img { transform: scale(1.1); }
        
        .course-badge { position: absolute; top: 15px; left: 15px; padding: 6px 14px; border-radius: 12px; background: rgba(17, 24, 39, 0.7); color: white; font-size: 0.75rem; font-weight: 700; backdrop-filter: blur(8px); }
        
        .event-body { padding: 25px; flex-grow: 1; }
        .event-title { font-size: 1.25rem; font-weight: 800; color: #111827; margin-bottom: 12px; line-height: 1.4; }
        .event-meta { font-size: 0.9rem; color: #64748B; margin-bottom: 8px; display: flex; align-items: center; gap: 10px; }
        .event-meta i { color: #4318FF; width: 16px; }

        .btn-register { 
            background: linear-gradient(135deg, #4318FF 0%, #868CFF 100%); color: white; border: none; 
            padding: 12px; border-radius: 15px; font-weight: 700; width: 100%; margin-top: 15px;
            transition: all 0.3s ease; box-shadow: 0 8px 20px rgba(67, 24, 255, 0.2);
        }
        .btn-register:hover { transform: scale(1.02); box-shadow: 0 12px 25px rgba(67, 24, 255, 0.3); color: white;}
        
        .btn-registered { background: #F1F5F9; color: #05CD99; pointer-events: none; border: 1px solid #E2E8F0; width: 100%; padding: 12px; border-radius: 15px; font-weight: 700; margin-top: 15px;}

        .fade-in-up { animation: fadeInUp 0.6s ease forwards; opacity: 0; transform: translateY(20px); }
        @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }

        .premium-footer { margin-top: auto; padding: 25px 30px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.02); border: 1px solid rgba(255,255,255,0.6); display: flex; justify-content: space-between; align-items: center; margin-top: 40px; }
        .footer-brand { display: flex; align-items: center; gap: 10px; font-weight: 700; color: #111827; font-size: 1.1rem;}
        .footer-text { color: #64748B; font-size: 0.9rem; font-weight: 500;}

        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); width: 260px; }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 15px; }
            .menu-toggle { display: block; }
            .student-top-nav { padding: 15px 20px; border-radius: 15px; top: 10px;}
        }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(17, 24, 39, 0.4); backdrop-filter: blur(3px); z-index: 1040; display: none; opacity: 0; transition: opacity 0.3s; }
        .sidebar-overlay.show { display: block; opacity: 1; }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="sidebar" id="sidebar">
        <a href="dashboard.php" class="brand"><i class="fa-solid fa-graduation-cap me-2"></i><span>CEMS</span></a>
        <div class="nav-menu">
            <a href="dashboard.php"><i class="fa-solid fa-house-user"></i> My Dashboard</a>
            <a href="browse_events.php" class="active"><i class="fa-solid fa-compass"></i> Discover Events</a>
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
                        <h4 class="m-0 fw-bold" style="color: #2b2d42; font-size: 1.4rem;">Browse Events</h4>
                        <p class="text-muted m-0 small fw-medium">Upcoming events for <b><?php echo $student_course; ?></b></p>
                    </div>
                </div>
                <div class="user-profile">
                    <div class="d-none d-md-block text-end pe-2">
                        <h6 class="m-0 fw-bold" style="font-size: 0.95rem; color: #111827;"><?php echo htmlspecialchars($student_name); ?></h6>
                        <small style="color: #05CD99; font-weight: 700; font-size: 0.75rem;">STUDENT | <?php echo $student_course; ?></small>
                    </div>
                    <div class="avatar"><?php echo strtoupper(substr($student_name, 0, 1)); ?></div>
                </div>
            </div>

            <?php 
                if ($msg != "") {
                    list($type, $text) = explode('|', $msg);
                    echo "<div class='alert alert-$type shadow-sm border-0 mb-4 fade-in-up'>$text</div>";
                }
            ?>

            <div class="row g-4">
                <?php 
                if ($events_result && $events_result->num_rows > 0) {
                    while($row = $events_result->fetch_assoc()) {
                        $e_id = $row['event_id'];
                        // FIX: 'id' column replaced with 'reg_id' based on your DB schema
                        $check_query = "SELECT reg_id FROM registrations WHERE student_id = $student_id AND event_id = $e_id";
                        $is_registered = $conn->query($check_query)->num_rows > 0;
                        
                        $img = (!empty($row['poster_image']) && file_exists("../".$row['poster_image'])) ? "../".$row['poster_image'] : "https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=800&q=80";
                ?>
                <div class="col-xl-4 col-md-6 fade-in-up">
                    <div class="event-card">
                        <div class="event-img-box">
                            <span class="course-badge">Target: <?php echo $row['target_course']; ?></span>
                            <img src="<?php echo $img; ?>" class="event-img" alt="Event Poster">
                        </div>
                        <div class="event-body">
                            <h4 class="event-title"><?php echo htmlspecialchars($row['event_name']); ?></h4>
                            <div class="event-meta"><i class="fa-regular fa-calendar-days"></i> <?php echo date("d M, Y", strtotime($row['event_date'])); ?></div>
                            <div class="event-meta"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($row['venue']); ?></div>
                            <div class="event-meta"><i class="fa-solid fa-users"></i> Limit: <?php echo $row['max_participants']; ?> students</div>
                            
                            <p class="text-muted small mt-3" style="line-height: 1.6;"><?php echo substr(htmlspecialchars($row['description']), 0, 100); ?>...</p>

                            <?php if ($is_registered): ?>
                                <div class="btn-registered text-center"><i class="fa-solid fa-circle-check"></i> Already Registered</div>
                            <?php else: ?>
                                <form action="browse_events.php" method="POST">
                                    <input type="hidden" name="register_event_id" value="<?php echo $e_id; ?>">
                                    <button type="submit" class="btn-register">Register for Event <i class="fa-solid fa-arrow-right-long ms-2"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php 
                    }
                } else {
                    echo "<div class='col-12 text-center py-5'><i class='fa-solid fa-calendar-xmark fs-1 text-muted mb-3'></i><h4 class='text-muted'>No upcoming events for you right now!</h4></div>";
                }
                ?>
            </div>

        </div>

        <footer class="premium-footer">
            <div class="footer-brand"><i class="fa-solid fa-graduation-cap"></i> CEMS Student</div>
            <div class="footer-text">&copy; <?php echo date("Y"); ?> All Rights Reserved. Crafted with <i class="fa-solid fa-heart text-danger"></i> by <span>Aditya Kumar Ray</span></div>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        menuToggle.addEventListener('click', () => { sidebar.classList.toggle('show'); overlay.classList.toggle('show'); });
        overlay.addEventListener('click', () => { sidebar.classList.remove('show'); overlay.classList.remove('show'); });
    </script>
</body>
</html>