<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

require_once '../config/db.php';

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['user_name'];

// --- AJAX ENDPOINT: PROCESS ATTENDANCE ---
if (isset($_GET['ajax']) && $_GET['ajax'] == 'mark_attendance') {
    header('Content-Type: application/json');
    $student_db_id = $_SESSION['user_id'];
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Check if data is valid
    if(!isset($data['e_id']) || !isset($data['lat'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid QR Code Data! Please scan a valid CEMS event QR.']);
        exit;
    }

    $event_id = intval($data['e_id']);
    $qr_lat = floatval($data['lat']);
    $qr_lng = floatval($data['lng']);
    $qr_exp = intval($data['exp']);
    $student_lat = floatval($data['s_lat']);
    $student_lng = floatval($data['s_lng']);

    // 1. Check QR Expiry
    if (time() > $qr_exp) {
        echo json_encode(['success' => false, 'message' => 'QR Code has expired! Please scan the newly generated QR on the screen.']);
        exit;
    }

    // 2. Geofence Check (Testing ke liye 5000m rakha hai, baad me 70m kar dena)
    function getDistance($lat1, $lon1, $lat2, $lon2) {
        $earth_radius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return $earth_radius * $c;
    }

    $distance = getDistance($qr_lat, $qr_lng, $student_lat, $student_lng);
    if ($distance > 5000) { // <--- Change back to 70 for production
        echo json_encode(['success' => false, 'message' => 'Geofence Failed! You are outside the allowed radius (Distance: ' . round($distance) . 'm).']);
        exit;
    }

    // 3. Database Updates
    $check_reg = $conn->query("SELECT reg_id, attendance FROM registrations WHERE student_id = $student_db_id AND event_id = $event_id");
    if ($check_reg->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Access Denied: You are not registered for this specific event!']);
    } else {
        $reg_data = $check_reg->fetch_assoc();
        if ($reg_data['attendance'] == 'Present') {
            echo json_encode(['success' => true, 'message' => 'Your attendance is already marked!']);
        } else {
            $conn->query("UPDATE registrations SET attendance = 'Present' WHERE reg_id = " . $reg_data['reg_id']);
            echo json_encode(['success' => true, 'message' => 'Attendance verified and marked successfully!']);
        }
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Attendance - CEMS</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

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
        .content-wrapper { flex: 1 0 auto; display: flex; flex-direction: column; align-items: center;}
        
        /* 🚀 Top Navbar */
        .student-top-nav { width: 100%; display: flex; justify-content: space-between; align-items: center; background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(15px); padding: 15px 30px; border-radius: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.02); margin-bottom: 40px; position: sticky; top: 20px; z-index: 100; border: 1px solid rgba(255,255,255,0.6); }
        .menu-toggle { display: none; font-size: 1.5rem; color: #111827; cursor: pointer; background: none; border: none; padding: 0; margin-right: 20px;}
        .user-profile { display: flex; align-items: center; gap: 15px; }
        .user-profile .avatar { width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #05CD99, #43E97B); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 10px rgba(5, 205, 153, 0.3); }

        /* ✨ Scanner Card Design */
        .scanner-container {
            background: white; border-radius: 24px; padding: 40px; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.04); border: 1px solid rgba(255,255,255,0.6); 
            text-align: center; width: 100%; max-width: 600px;
            animation: fadeInUp 0.6s ease forwards;
        }

        #gpsStatusBox { 
            font-weight: 700; font-size: 0.9rem; padding: 12px 25px; 
            border-radius: 30px; display: inline-flex; align-items: center; gap: 10px;
            margin-bottom: 30px; transition: all 0.3s ease; border: 1px solid transparent;
        }
        
        #reader { 
            width: 100%; max-width: 350px; margin: 0 auto 30px; 
            border-radius: 20px; overflow: hidden; border: 4px solid #E2E8F0;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05); background: #F8FAFC;
        }
        
        #reader video { object-fit: cover; border-radius: 15px; }

        .choice-ui { display: flex; flex-direction: column; gap: 15px; align-items: center; margin-top: 20px;}
        
        .btn-action { 
            padding: 16px 30px; border-radius: 15px; font-weight: 700; font-size: 1.05rem;
            transition: all 0.3s ease; border: none; width: 100%; max-width: 300px;
            display: flex; align-items: center; justify-content: center; gap: 10px;
        }
        .btn-camera { background: linear-gradient(135deg, #4318FF 0%, #868CFF 100%); color: white; box-shadow: 0 10px 20px rgba(67, 24, 255, 0.2); }
        .btn-camera:hover { transform: translateY(-3px); box-shadow: 0 15px 25px rgba(67, 24, 255, 0.3); color: white;}
        
        .btn-upload { background: #F1F5F9; color: #4318FF; border: 2px dashed #CBD5E1; cursor: pointer; }
        .btn-upload:hover { border-color: #4318FF; background: rgba(67, 24, 255, 0.05); }

        #resultBox { margin-top: 25px; border-radius: 15px; overflow: hidden; animation: fadeInUp 0.4s ease; }
        .alert { border: none; padding: 20px; font-size: 1.05rem; margin: 0; display: flex; align-items: center; justify-content: center; gap: 12px;}

        /* Animations */
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        /* 📝 Premium Footer */
        .premium-footer { width: 100%; margin-top: auto; padding: 25px 30px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.02); border: 1px solid rgba(255,255,255,0.6); display: flex; justify-content: space-between; align-items: center; margin-top: 40px; }
        .footer-brand { display: flex; align-items: center; gap: 10px; font-weight: 700; color: #111827; font-size: 1.1rem;}
        .footer-text { color: #64748B; font-size: 0.9rem; font-weight: 500;}

        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); width: 260px; }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 15px; }
            .menu-toggle { display: block; }
            .student-top-nav { padding: 15px 20px; border-radius: 15px; top: 10px;}
            .scanner-container { padding: 30px 20px; }
            .premium-footer { flex-direction: column; gap: 15px; text-align: center; }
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
            <a href="browse_events.php"><i class="fa-solid fa-compass"></i> Discover Events</a>
            <a href="my_registrations.php"><i class="fa-solid fa-ticket"></i> My Registrations</a>
            <a href="scan_qr.php" class="active"><i class="fa-solid fa-expand"></i> Scan QR (Attendance)</a>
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
                        <h4 class="m-0 fw-bold" style="color: #2b2d42; font-size: 1.4rem;">Live Attendance</h4>
                        <p class="text-muted m-0 small fw-medium">Scan event QR to mark your presence.</p>
                    </div>
                </div>
                <div class="user-profile">
                    <div class="d-none d-md-block text-end pe-2">
                        <h6 class="m-0 fw-bold" style="font-size: 0.95rem; color: #111827;"><?php echo htmlspecialchars($student_name); ?></h6>
                        <small style="color: #05CD99; font-weight: 700; font-size: 0.75rem;">STUDENT</small>
                    </div>
                    <div class="avatar"><?php echo strtoupper(substr($student_name, 0, 1)); ?></div>
                </div>
            </div>

            <div class="scanner-container">
                <div id="gpsStatusBox" class="bg-light text-muted">
                    <i class="fa-solid fa-satellite-dish pulse-icon"></i> <span id="gpsStatus">Fetching GPS Location...</span>
                </div>
                
                <h3 class="fw-bold" style="color: #111827;">Mark Your Presence</h3>
                <p class="text-muted mb-4">Ensure you are near the venue to pass the geofence check.</p>

                <div id="reader" style="display: none;"></div>

                <div class="choice-ui" id="choiceUI">
                    <button onclick="startCamera()" class="btn-action btn-camera">
                        <i class="fa-solid fa-camera-viewfinder"></i> Launch Scanner
                    </button>
                    
                    <label for="qr-input-file" class="btn-action btn-upload">
                        <i class="fa-regular fa-image"></i> Upload QR Image
                    </label>
                    <input type="file" id="qr-input-file" accept="image/*" style="display:none;">
                </div>

                <div id="resultBox" style="display: none;">
                    <div class="alert fw-bold" id="resultMsg"></div>
                </div>
            </div>

        </div>

        <footer class="premium-footer">
            <div class="footer-brand"><i class="fa-solid fa-graduation-cap"></i> CEMS Student</div>
            <div class="footer-text">&copy; <?php echo date("Y"); ?> All Rights Reserved. Crafted with <i class="fa-solid fa-heart text-danger"></i> by <span>Aditya Kumar Ray</span></div>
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

        // Logic
        let studentLat, studentLng;
        const gpsStatus = document.getElementById('gpsStatus');
        const gpsBox = document.getElementById('gpsStatusBox');

        // 1. Fetch GPS immediately
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition((position) => {
                studentLat = position.coords.latitude;
                studentLng = position.coords.longitude;
                gpsStatus.innerText = "Location Verified";
                gpsBox.className = "bg-success-subtle text-success border-success";
                gpsBox.innerHTML = '<i class="fa-solid fa-shield-check me-2"></i> Location Verified';
            }, (err) => {
                gpsStatus.innerText = "GPS Access Denied";
                gpsBox.className = "bg-danger-subtle text-danger border-danger";
                gpsBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-2"></i> GPS Access Denied';
            }, { enableHighAccuracy: true });
        } else {
            gpsStatus.innerText = "Geolocation not supported";
        }

        // 2. Setup Scanner
        const html5QrCode = new Html5Qrcode("reader");

        function startCamera() {
            if(!studentLat) return alert("Please allow GPS location permission first!");
            document.getElementById('reader').style.display = 'block';
            document.getElementById('choiceUI').style.display = 'none';
            html5QrCode.start({ facingMode: "environment" }, { fps: 10, qrbox: {width: 250, height: 250} }, onScanSuccess);
        }

        const fileInput = document.getElementById('qr-input-file');
        fileInput.addEventListener('change', e => {
            if(!studentLat) return alert("Please allow GPS location permission first!");
            if (e.target.files.length == 0) return;
            const imageFile = e.target.files[0];
            html5QrCode.scanFile(imageFile, true)
                .then(onScanSuccess)
                .catch(err => alert("Could not read QR code from this image. Please try again."));
        });

        function onScanSuccess(decodedText) {
            if(html5QrCode.isScanning) html5QrCode.stop();
            document.getElementById('reader').style.display = 'none';
            document.getElementById('choiceUI').style.display = 'none';
            
            const resultBox = document.getElementById('resultBox');
            const resultMsg = document.getElementById('resultMsg');
            resultBox.style.display = 'block';
            resultMsg.className = "alert alert-primary bg-primary-subtle text-primary";
            resultMsg.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin fs-4"></i> Verifying details...';

            try {
                const qrData = JSON.parse(decodedText);
                qrData.s_lat = studentLat;
                qrData.s_lng = studentLng;

                fetch('scan_qr.php?ajax=mark_attendance', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(qrData)
                })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        resultMsg.className = "alert alert-success bg-success-subtle text-success border-success";
                        resultMsg.innerHTML = `<i class="fa-solid fa-circle-check fs-4"></i> ${data.message}`;
                    } else {
                        resultMsg.className = "alert alert-danger bg-danger-subtle text-danger border-danger";
                        resultMsg.innerHTML = `<i class="fa-solid fa-circle-xmark fs-4"></i> ${data.message}`;
                        setTimeout(() => location.reload(), 4000);
                    }
                });
            } catch (e) {
                resultMsg.className = "alert alert-warning bg-warning-subtle text-warning border-warning";
                resultMsg.innerHTML = '<i class="fa-solid fa-triangle-exclamation fs-4"></i> Invalid QR Code scanned!';
                setTimeout(() => location.reload(), 3000);
            }
        }
    </script>
</body>
</html>