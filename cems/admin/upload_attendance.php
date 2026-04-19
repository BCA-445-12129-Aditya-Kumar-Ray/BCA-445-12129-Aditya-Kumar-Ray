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

// =========================================================
// 🚀 AJAX ENDPOINT: REAL-TIME LOG FETCHING (Background Task)
// =========================================================
if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_logs') {
    header('Content-Type: application/json');
    $event_id = intval($_GET['event_id']);
    $last_id = intval($_GET['last_id']);
    
    $logs = [];
    
    // Fetch newly added 'Present' attendances from the database
    $sql = "SELECT r.reg_id, r.attendance, u.name, u.student_id AS id, u.email, u.course, u.batch, u.phone 
            FROM registrations r 
            JOIN users u ON r.student_id = u.id 
            WHERE r.event_id = $event_id AND r.reg_id > $last_id AND r.attendance = 'Present'
            ORDER BY r.reg_id ASC";
            
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row['status'] = 'success'; // Since we are only fetching 'Present'
            $logs[] = $row;
        }
    }
    
    echo json_encode(['success' => true, 'logs' => $logs]);
    exit;
}

// 🚀 AJAX ENDPOINT: FETCH ALL EXISTING PRESENT STUDENTS FOR SELECTED EVENT
if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_all_present') {
    header('Content-Type: application/json');
    $event_id = intval($_GET['event_id']);
    
    $logs = [];
    $max_id = 0;
    
    // Fetch ALL 'Present' students for the selected event
    $sql = "SELECT r.reg_id, r.attendance, u.name, u.student_id AS id, u.email, u.course, u.batch, u.phone 
            FROM registrations r 
            JOIN users u ON r.student_id = u.id 
            WHERE r.event_id = $event_id AND r.attendance = 'Present'
            ORDER BY r.reg_id DESC";
            
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row['status'] = 'success';
            $logs[] = $row;
            if ($row['reg_id'] > $max_id) {
                $max_id = $row['reg_id'];
            }
        }
    }
    
    echo json_encode(['success' => true, 'logs' => $logs, 'max_id' => $max_id]);
    exit;
}
// =========================================================

// Fetch Today's and Upcoming Events for the dropdown
$today = date('Y-m-d');
// Include past events too if you want to see their attendance logs later, but for scanning mostly future/today
$events_sql = "SELECT event_id, event_name, event_date FROM events ORDER BY event_date DESC";
$events_result = $conn->query($events_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dynamic QR Attendance - CEMS Admin</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <style>
        /* Base Styling */
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F4F7FE; overflow-x: hidden; margin: 0; padding: 0; }
        
        /* 🎨 Sidebar */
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

        /* 🖼️ Main Content */
        .main-content { margin-left: 280px; padding: 20px 40px; transition: all 0.4s ease; min-height: 100vh; display: flex; flex-direction: column; }
        .content-wrapper { flex: 1 0 auto; display: flex; flex-direction: column; }
        
        /* 🚀 Top Navbar */
        .admin-top-nav { display: flex; justify-content: space-between; align-items: center; background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(15px); padding: 15px 30px; border-radius: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.02); margin-bottom: 30px; position: sticky; top: 20px; z-index: 100; border: 1px solid rgba(255,255,255,0.6); }
        .menu-toggle { display: none; font-size: 1.5rem; color: #111827; cursor: pointer; background: none; border: none; padding: 0; margin-right: 20px;}
        .user-profile { display: flex; align-items: center; gap: 15px; }
        .user-profile .avatar { width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #4318FF, #868CFF); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 10px rgba(67, 24, 255, 0.3); }

        /* ✨ Dashboard Cards */
        .card-custom { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.02); border: 1px solid rgba(255,255,255,0.6); margin-bottom: 25px; transition: all 0.3s;}
        
        /* Geofence Setup */
        .geo-status-box { background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 15px; padding: 20px; text-align: center; transition: all 0.3s; }
        .geo-status-box.active { background: rgba(5, 205, 153, 0.05); border-color: #05CD99; border-style: solid; }
        .geo-status-box.active i { color: #05CD99; }
        .form-select { border-radius: 12px; padding: 12px 20px; border: 1px solid #E2E8F0; background-color: #F8FAFC; font-weight: 500; transition: all 0.3s;}
        .form-select:focus { border-color: #4318FF; box-shadow: 0 0 0 4px rgba(67, 24, 255, 0.1); }
        .btn-theme { background: linear-gradient(135deg, #4318FF 0%, #868CFF 100%); color: white; border: none; padding: 12px 25px; border-radius: 12px; font-weight: 600; box-shadow: 0 8px 20px rgba(67, 24, 255, 0.2); transition: all 0.3s; width: 100%;}
        .btn-theme:hover { transform: translateY(-3px); box-shadow: 0 12px 25px rgba(67, 24, 255, 0.3); color: white; }

        /* QR Code Display Area */
        .qr-display-box { text-align: center; padding: 20px; background: #F8FAFC; border-radius: 20px; border: 2px solid #E2E8F0; position: relative;}
        #qrcode { display: flex; justify-content: center; margin: 20px 0; padding: 15px; background: white; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); display: inline-block;}
        .timer-box { font-size: 1.5rem; font-weight: 800; color: #4318FF; margin-top: 10px; display: flex; align-items: center; justify-content: center; gap: 10px;}
        .timer-box.warning { color: #EF4444; animation: pulseRed 1s infinite; }
        @keyframes pulseRed { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
        
        .progress-container { width: 100%; height: 6px; background: #E2E8F0; border-radius: 10px; margin-top: 15px; overflow: hidden;}
        .progress-bar { height: 100%; background: #4318FF; width: 100%; transition: width 1s linear, background-color 0.3s; }

        /* Latest Scanned Student Profile */
        .profile-card { background: linear-gradient(135deg, #4318FF, #868CFF); border-radius: 15px; padding: 25px; color: white; display: flex; align-items: center; gap: 20px; box-shadow: 0 10px 25px rgba(67, 24, 255, 0.3); margin-bottom: 25px; display: none; animation: slideInRight 0.5s ease;}
        @keyframes slideInRight { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: translateX(0); } }
        .profile-avatar { width: 70px; height: 70px; border-radius: 50%; background: white; color: #4318FF; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: bold; flex-shrink: 0;}
        .profile-info h4 { margin: 0 0 5px; font-weight: 800; font-size: 1.4rem;}
        .profile-info p { margin: 0; font-size: 0.95rem; opacity: 0.9;}
        .profile-badges { display: flex; gap: 10px; margin-top: 10px;}
        .profile-badges span { background: rgba(255,255,255,0.2); padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; backdrop-filter: blur(5px);}

        /* Logs List */
        .log-list { max-height: 400px; overflow-y: auto; padding-right: 10px;}
        .log-item { display: flex; align-items: center; justify-content: space-between; padding: 15px; border-bottom: 1px solid #F1F5F9; animation: fadeIn 0.4s ease;}
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px);} to { opacity: 1; transform: translateY(0);} }
        .log-success { border-left: 4px solid #05CD99; background: rgba(5, 205, 153, 0.05); border-radius: 8px; margin-bottom: 8px;}
        .log-warning { border-left: 4px solid #FF9020; background: rgba(255, 144, 32, 0.05); border-radius: 8px; margin-bottom: 8px;}
        .log-failed { border-left: 4px solid #EF4444; background: rgba(239, 68, 68, 0.05); border-radius: 8px; margin-bottom: 8px;}

        /* 📝 Premium Footer */
        .premium-footer { flex-shrink: 0; margin-top: 40px; padding: 25px 30px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.02); border: 1px solid rgba(255,255,255,0.6); display: flex; justify-content: space-between; align-items: center; }
        .footer-brand { display: flex; align-items: center; gap: 10px; font-weight: 700; color: #111827; font-size: 1.1rem;}
        .footer-brand i { color: #4318FF; font-size: 1.3rem;}
        .footer-text { color: #64748B; font-size: 0.9rem; font-weight: 500;}
        .footer-text span { color: #4318FF; font-weight: 700; }
        .footer-links { display: flex; gap: 20px; align-items: center;}
        .footer-links a { color: #64748B; text-decoration: none; font-size: 0.9rem; font-weight: 600; transition: color 0.3s ease;}
        .footer-links a:hover { color: #4318FF; }

        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); width: 260px; }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 15px; }
            .menu-toggle { display: block; }
            .admin-top-nav { padding: 15px 20px; border-radius: 15px; top: 10px;}
            .premium-footer { flex-direction: column; gap: 15px; text-align: center;}
        }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(17, 24, 39, 0.4); backdrop-filter: blur(3px); z-index: 1040; display: none; opacity: 0; transition: opacity 0.3s; }
        .sidebar-overlay.show { display: block; opacity: 1; }
        
        /* Custom Scrollbar for Logs */
        .log-list::-webkit-scrollbar { width: 6px; }
        .log-list::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 10px;}
        .log-list::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px;}
        .log-list::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="sidebar" id="sidebar">
        <a href="dashboard.php" class="brand"><i class="fa-solid fa-graduation-cap me-2"></i><span>CEMS</span> Admin</a>
        <div class="nav-menu">
            <a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard Overview</a>
            <a href="create_event.php"><i class="fa-solid fa-calendar-plus"></i> Create New Event</a>
            <a href="manage_events.php"><i class="fa-solid fa-list-check"></i> Manage Events</a>
            <a href="upload_attendance.php" class="active"><i class="fa-solid fa-qrcode"></i> Geofence Display</a>
            <a href="generate_certificates.php"><i class="fa-solid fa-certificate"></i> Certificates</a>
        </div>
        <a href="../logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Secure Logout</a>
    </div>

    <div class="main-content">
        <div class="content-wrapper">
            
            <div class="admin-top-nav">
                <div class="d-flex align-items-center">
                    <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars-staggered"></i></button>
                    <div>
                        <h4 class="m-0 fw-bold" style="color: #2b2d42; font-size: 1.4rem;">Geofenced QR Display</h4>
                        <p class="text-muted m-0 small fw-medium">Generate dynamic QR for students to scan within 70m.</p>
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

            <div class="row g-4">
                
                <div class="col-lg-6">
                    
                    <div class="card-custom" id="setupCard">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-location-crosshairs text-primary me-2"></i> Step 1: Setup Geofence</h5>
                        <label class="form-label text-muted fw-semibold">Select Ongoing Event</label>
                        <select id="eventSelect" class="form-select mb-4">
                            <option value="" disabled selected>-- Choose Event to generate QR --</option>
                            <?php 
                            if ($events_result && $events_result->num_rows > 0) {
                                while($row = $events_result->fetch_assoc()) {
                                    echo "<option value='".$row['event_id']."'>".$row['event_name']." (".date("d M", strtotime($row['event_date'])).")</option>";
                                }
                            } else { echo "<option value='' disabled>No events found.</option>"; }
                            ?>
                        </select>

                        <div id="geoStatusBox" class="geo-status-box">
                            <i class="fa-solid fa-satellite-dish fs-1 text-muted mb-3" id="geoIcon"></i>
                            <h6 class="fw-bold mb-1" id="geoTitle">Location Not Locked</h6>
                            <p class="text-muted small mb-3">Allow location to set the 70m radius base for this classroom/venue.</p>
                            <button id="btnLockLocation" class="btn-theme"><i class="fa-solid fa-lock me-2"></i> Lock Location & Generate QR</button>
                        </div>
                    </div>

                    <div class="card-custom text-center" id="qrCard" style="display: none;">
                        <h5 class="fw-bold mb-1"><i class="fa-solid fa-qrcode text-primary me-2"></i> Scan to Mark Attendance</h5>
                        <p class="text-muted small mb-4">Ask students to scan this from their dashboard.</p>
                        
                        <div class="qr-display-box">
                            <div id="qrcode"></div>
                            
                            <div class="timer-box" id="timerDisplay"><i class="fa-regular fa-clock"></i> 02:00</div>
                            <div class="progress-container">
                                <div class="progress-bar" id="progressBar"></div>
                            </div>
                            <p class="text-muted small mt-3 mb-0"><i class="fa-solid fa-shield-halved text-success me-1"></i> QR Code auto-refreshes every 2 mins to prevent proxies.</p>
                        </div>
                        
                        <button class="btn btn-outline-danger mt-4 rounded-pill fw-bold px-4" onclick="location.reload();">End Session</button>
                    </div>

                </div>

                <div class="col-lg-6">
                    
                    <div class="profile-card" id="latestProfileCard">
                        <div class="profile-avatar" id="profInitial">?</div>
                        <div class="profile-info">
                            <div class="d-flex justify-content-between align-items-center">
                                <h4 id="profName">Waiting...</h4>
                                <span class="badge bg-success" style="font-size: 0.7rem;"><i class="fa-solid fa-check"></i> Present</span>
                            </div>
                            <p><i class="fa-solid fa-id-card me-2"></i><span id="profId">N/A</span> | <i class="fa-solid fa-envelope ms-2 me-1"></i><span id="profEmail">N/A</span></p>
                            <div class="profile-badges">
                                <span><i class="fa-solid fa-book me-1"></i> <b id="profCourse">Course</b></span>
                                <span><i class="fa-solid fa-layer-group me-1"></i> <b id="profBatch">Batch</b></span>
                                <span><i class="fa-solid fa-phone me-1"></i> <b id="profPhone">Phone</b></span>
                            </div>
                        </div>
                    </div>

                    <div class="card-custom h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold m-0"><i class="fa-solid fa-list-check text-primary me-2"></i> Attendance Logs</h5>
                            <div class="d-flex gap-2">
                                <span class="badge bg-primary rounded-pill d-flex align-items-center px-3" id="liveCount">0 Scans</span>
                                <button id="btnDownloadCSV" class="btn btn-success btn-sm rounded-pill px-3 fw-bold shadow-sm" style="display: none;"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</button>
                            </div>
                        </div>
                        
                        <div class="log-list flex-grow-1" id="attendanceLogs">
                            <div class="text-center text-muted mt-5" id="logEmptyState">
                                <i class="fa-solid fa-list-ul fs-1 mb-2 opacity-50"></i>
                                <p>Select an event to view present students.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <footer class="premium-footer">
            <div class="footer-brand"><i class="fa-solid fa-graduation-cap"></i> CEMS Panel</div>
            <div class="footer-text">&copy; <?php echo date("Y"); ?> All Rights Reserved. Crafted with <i class="fa-solid fa-heart text-danger"></i> by <span>Aditya Kumar Ray</span></div>
            <div class="footer-links"><a href="#">Support</a> <a href="#">Docs</a></div>
        </footer>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Sidebar Toggle
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        menuToggle.addEventListener('click', () => { sidebar.classList.toggle('show'); overlay.classList.toggle('show'); });
        overlay.addEventListener('click', () => { sidebar.classList.remove('show'); overlay.classList.remove('show'); });

        // Geofencing & QR Variables
        let baseLat = null;
        let baseLng = null;
        const RADIUS_M = 70;
        let qrCodeObj = null;
        let timeLeft = 120; // 2 minutes
        let timerInterval;
        
        // Polling Variables
        let pollingInterval = null;
        let lastRegId = 0; 
        let scanCount = 0;
        let allPresentStudentsData = []; // Array to store data for CSV

        // UI Elements
        const btnLockLocation = document.getElementById('btnLockLocation');
        const setupCard = document.getElementById('setupCard');
        const qrCard = document.getElementById('qrCard');
        const eventSelect = document.getElementById('eventSelect');
        
        const qrcodeDiv = document.getElementById('qrcode');
        const timerDisplay = document.getElementById('timerDisplay');
        const progressBar = document.getElementById('progressBar');
        
        const attendanceLogs = document.getElementById('attendanceLogs');
        const logEmptyState = document.getElementById('logEmptyState');
        const latestProfileCard = document.getElementById('latestProfileCard');
        const liveCountBadge = document.getElementById('liveCount');
        const btnDownloadCSV = document.getElementById('btnDownloadCSV');

        // 🚀 NEW LOGIC: When Event is Selected, Load Existing Attendance Immediately
        eventSelect.addEventListener('change', function() {
            const eventId = this.value;
            
            // Reset UI and Variables
            attendanceLogs.innerHTML = "";
            scanCount = 0;
            liveCountBadge.innerText = "0 Scans";
            allPresentStudentsData = [];
            btnDownloadCSV.style.display = "none";
            latestProfileCard.style.display = "none";
            
            if(!eventId) return;

            // Show loading state
            logEmptyState.style.display = 'block';
            logEmptyState.innerHTML = '<i class="fa-solid fa-spinner fa-spin fs-1 mb-2 text-primary"></i><p>Loading attendance data...</p>';

            // Fetch ALL existing 'Present' records for this event
            fetch(`upload_attendance.php?ajax=get_all_present&event_id=${eventId}`)
                .then(response => response.json())
                .then(data => {
                    logEmptyState.style.display = 'none';
                    if (data.success && data.logs.length > 0) {
                        lastRegId = data.max_id; // Set the baseline for future polling
                        
                        // Process logs in reverse so newest is at the top conceptually
                        data.logs.reverse().forEach(log => {
                            addLogToUI(log, false); // false means don't show the big profile card
                            allPresentStudentsData.push(log);
                        });
                        
                        scanCount = data.logs.length;
                        liveCountBadge.innerText = scanCount + " Scans";
                        btnDownloadCSV.style.display = "block"; // Show CSV button since we have data
                    } else {
                        logEmptyState.style.display = 'block';
                        logEmptyState.innerHTML = '<i class="fa-solid fa-users-slash fs-1 mb-2 opacity-50"></i><p>No students have marked attendance yet.</p>';
                    }
                })
                .catch(err => {
                    console.error("Error fetching initial logs:", err);
                    logEmptyState.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-danger fs-1 mb-2"></i><p class="text-danger">Failed to load data.</p>';
                });
        });

        // 🚀 Step 1: Start Session & Get Location
        btnLockLocation.addEventListener('click', () => {
            if (!eventSelect.value) { alert("Please select an Event first!"); return; }

            if (navigator.geolocation) {
                btnLockLocation.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Fetching GPS...';
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        baseLat = position.coords.latitude;
                        baseLng = position.coords.longitude;
                        
                        // Hide Setup, Show QR Code Box
                        setupCard.style.display = 'none';
                        qrCard.style.display = 'block';
                        
                        // Start the QR Engine & Live Polling
                        generateDynamicQR();
                        startQRTimer();
                        startLivePolling(); // 👈 Real-time DB Fetching starts here
                    },
                    (error) => {
                        alert("Error: Please allow location permissions in your browser.");
                        btnLockLocation.innerHTML = '<i class="fa-solid fa-lock me-2"></i> Lock Location & Generate QR';
                    },
                    { enableHighAccuracy: true }
                );
            } else { alert("Geolocation not supported."); }
        });

        // 🚀 Step 2: Generate Expiring QR Code Payload
        function generateDynamicQR() {
            qrcodeDiv.innerHTML = ""; 
            
            const uniqueToken = Math.random().toString(36).substring(2, 15);
            const payload = JSON.stringify({
                e_id: eventSelect.value,
                lat: baseLat.toFixed(6),
                lng: baseLng.toFixed(6),
                rad: RADIUS_M,
                token: uniqueToken,
                exp: Math.floor(Date.now() / 1000) + 120 // Expire in 120s
            });

            qrCodeObj = new QRCode(qrcodeDiv, {
                text: payload,
                width: 220,
                height: 220,
                colorDark : "#111827",
                colorLight : "#ffffff",
                correctLevel : QRCode.CorrectLevel.H
            });
        }

        // 🚀 Step 3: Manage the 2-Minute Timer
        function startQRTimer() {
            timeLeft = 120;
            updateTimerUI();
            
            clearInterval(timerInterval);
            timerInterval = setInterval(() => {
                timeLeft--;
                updateTimerUI();
                
                if (timeLeft <= 0) {
                    generateDynamicQR();
                    timeLeft = 120;
                    updateTimerUI();
                }
            }, 1000);
        }

        function updateTimerUI() {
            let minutes = Math.floor(timeLeft / 60);
            let seconds = timeLeft % 60;
            timerDisplay.innerHTML = `<i class="fa-regular fa-clock"></i> ${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            
            let percentage = (timeLeft / 120) * 100;
            progressBar.style.width = percentage + "%";
            
            if (timeLeft <= 15) {
                timerDisplay.classList.add('warning');
                progressBar.style.backgroundColor = '#EF4444';
            } else {
                timerDisplay.classList.remove('warning');
                progressBar.style.backgroundColor = '#4318FF';
            }
        }

        // 🚀 Step 4: REAL-TIME DB POLLING
        function startLivePolling() {
            if (pollingInterval) clearInterval(pollingInterval);
            // Check database every 3 seconds for NEW scans (based on lastRegId)
            pollingInterval = setInterval(fetchLiveLogs, 3000); 
        }

        function fetchLiveLogs() {
            const eventId = eventSelect.value;
            if (!eventId) return;

            fetch(`upload_attendance.php?ajax=get_logs&event_id=${eventId}&last_id=${lastRegId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.logs.length > 0) {
                        data.logs.forEach(log => {
                            addLogToUI(log, true); // true = show profile card for live scans
                            allPresentStudentsData.push(log); // Add to CSV array
                            
                            lastRegId = Math.max(lastRegId, parseInt(log.reg_id)); 
                        });
                        btnDownloadCSV.style.display = "block"; // Ensure CSV button is visible
                    }
                })
                .catch(err => console.error("Polling error:", err));
        }

        // 🚀 UI Update Functions
        function addLogToUI(data, isLiveScan = false) {
            logEmptyState.style.display = 'none';
            
            if(isLiveScan) {
                scanCount++; 
                liveCountBadge.innerText = scanCount + " Scans";
                showStudentProfile(data); 
            }

            const logHTML = `
                <div class="log-item log-success">
                    <div class="d-flex align-items-center gap-3">
                        <i class="fa-solid fa-circle-check text-success fs-4"></i>
                        <div>
                            <h6 class="m-0 fw-bold">${data.name} <span class="fw-normal text-muted">(${data.id})</span></h6>
                            <small class="fw-bold" style="font-size:0.75rem;">${data.course} | ${data.batch}</small>
                        </div>
                    </div>
                </div>
            `;
            attendanceLogs.insertAdjacentHTML('afterbegin', logHTML);
        }

        function showStudentProfile(data) {
            document.getElementById('profInitial').innerText = data.name.charAt(0);
            document.getElementById('profName').innerText = data.name;
            document.getElementById('profId').innerText = data.id; 
            document.getElementById('profEmail').innerText = data.email;
            document.getElementById('profCourse').innerText = data.course;
            document.getElementById('profBatch').innerText = data.batch;
            document.getElementById('profPhone').innerText = data.phone;
            
            latestProfileCard.style.display = 'flex';
            latestProfileCard.style.animation = 'none';
            latestProfileCard.offsetHeight; // trigger reflow
            latestProfileCard.style.animation = null; 
        }

        // 🚀 CSV DOWNLOAD LOGIC
        btnDownloadCSV.addEventListener('click', function() {
            if(allPresentStudentsData.length === 0) {
                alert("No data available to download.");
                return;
            }

            // CSV Header
            let csvContent = "data:text/csv;charset=utf-8,";
            csvContent += "Student Name,Student ID,Email,Phone,Course,Batch,Attendance Status\n";

            // CSV Rows
            allPresentStudentsData.forEach(function(student) {
                // Ensure text fields that might have commas are enclosed in quotes
                let row = `"${student.name}","${student.id}","${student.email}","${student.phone}","${student.course}","${student.batch}","Present"`;
                csvContent += row + "\n";
            });

            // Create download link and trigger click
            var encodedUri = encodeURI(csvContent);
            var link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            
            // Generate filename based on event selection
            var eventNameText = eventSelect.options[eventSelect.selectedIndex].text.replace(/[^a-z0-9]/gi, '_').toLowerCase();
            link.setAttribute("download", `attendance_report_${eventNameText}.csv`);
            
            document.body.appendChild(link); // Required for FF
            link.click();
            document.body.removeChild(link); 
        });
    </script>
</body> 
</html>