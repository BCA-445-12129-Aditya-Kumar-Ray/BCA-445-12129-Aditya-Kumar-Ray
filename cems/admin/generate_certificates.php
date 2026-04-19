<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security Check
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once '../config/db.php'; 

// =========================================================
// 🚀 AJAX ENDPOINT: FETCH PRESENT STUDENTS FOR CERTIFICATES
// =========================================================
if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_eligible_students') {
    $event_id = intval($_GET['event_id']);
    
    $sql = "SELECT r.reg_id, u.name, u.student_id, u.course, u.batch, e.event_name, e.event_date 
            FROM registrations r 
            JOIN users u ON r.student_id = u.id 
            JOIN events e ON r.event_id = e.event_id
            WHERE r.event_id = $event_id AND r.attendance = 'Present'
            ORDER BY u.name ASC";
            
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $student_count = $result->num_rows;
        
        // 🔥 FIX: Added 'flex-column flex-md-row', 'gap-3', and 'text-center' for perfect mobile responsiveness
        $html = '<div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 bg-primary-subtle p-3 rounded-3 mb-4 border border-primary-subtle text-center text-md-start">';
        $html .= '<div><h6 class="m-0 fw-bold text-primary"><i class="fa-solid fa-users me-2"></i>'.$student_count.' Eligible Students Found</h6></div>';
        $html .= '<button class="btn btn-primary fw-bold px-4 py-2 rounded-pill shadow-sm" style="width: 100%; max-width: 280px; white-space: nowrap;" onclick="generateBulkCertificates()"><i class="fa-solid fa-wand-magic-sparkles me-2"></i> Generate All (Bulk)</button>';
        $html .= '</div>';
        
        $html .= '<div class="table-responsive table-scrollable"><table class="table table-hover align-middle custom-table">';
        $html .= '<thead><tr><th>Student Info</th><th>Course & Batch</th><th>Status</th><th>Certificate Actions</th></tr></thead><tbody>';
        
        while ($row = $result->fetch_assoc()) {
            $certData = htmlspecialchars(json_encode([
                'reg_id' => $row['reg_id'],
                'student_id' => $row['student_id'],
                'name' => $row['name'],
                'course' => $row['course'],
                'event' => $row['event_name'],
                'date' => date("d-M-y", strtotime($row['event_date']))
            ]));
            
            $html .= '<tr id="row_'.$row['reg_id'].'">';
            $html .= '<td><div class="fw-bold text-dark">'.$row['name'].'</div><div class="small text-muted">ID: '.$row['student_id'].'</div></td>';
            $html .= '<td><div class="fw-semibold">'.$row['course'].'</div><div class="small text-muted">'.$row['batch'].'</div></td>';
            $html .= '<td><span class="badge bg-success rounded-pill"><i class="fa-solid fa-check me-1"></i> Verified Present</span></td>';
            
            $html .= '<td>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-light border fw-semibold text-primary" onclick="viewCertificate('.$certData.')"><i class="fa-solid fa-eye me-1"></i> View</button>
                            <button class="btn btn-sm btn-light border fw-semibold text-success" onclick="downloadSingleCertificate('.$certData.')"><i class="fa-solid fa-download me-1"></i> Download</button>
                        </div>
                      </td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
        echo $html;
    } else {
        echo '<div class="empty-state show"><i class="fa-solid fa-user-slash"></i><h5 class="fw-bold mt-3">No Eligible Students</h5><p class="text-muted">No students were marked present for this event yet.</p></div>';
    }
    exit;
}
// =========================================================

$events_sql = "SELECT event_id, event_name, event_date FROM events ORDER BY event_date DESC";
$events_result = $conn->query($events_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue Certificates - CEMS Admin</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <style>
        /* Base Styling */
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F4F7FE; overflow-x: hidden; margin: 0; padding: 0; }
        
        /* 🎨 Sidebar */
        .sidebar { height: 100vh; width: 280px; position: fixed; top: 0; left: 0; background: #111827; color: #fff; padding: 30px 20px; transition: all 0.4s ease; box-shadow: 4px 0 25px rgba(0,0,0,0.1); z-index: 1050; display: flex; flex-direction: column; }
        .sidebar .brand { font-size: 1.8rem; font-weight: 800; text-align: center; margin-bottom: 40px; color: #fff; text-decoration: none; display: block; letter-spacing: 1px; }
        .sidebar .brand span { background: linear-gradient(135deg, #4318FF, #868CFF); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-menu { flex-grow: 1; }
        .sidebar a { padding: 16px 20px; text-decoration: none; font-size: 1.05rem; font-weight: 500; color: #9CA3AF; display: flex; align-items: center; border-radius: 15px; transition: all 0.3s ease; margin-bottom: 8px; position: relative;}
        .sidebar a i { margin-right: 15px; font-size: 1.2rem; transition: transform 0.3s ease; width: 25px; text-align: center;}
        .sidebar a:hover, .sidebar a.active { color: #fff; background: linear-gradient(135deg, rgba(67, 24, 255, 0.1), rgba(67, 24, 255, 0.0)); }
        .sidebar a.active { background: #4318FF; box-shadow: 0 10px 20px rgba(67, 24, 255, 0.3); }
        .sidebar a:hover i { transform: scale(1.15); color: #fff;}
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

        /* ✨ UI Elements */
        .card-custom { background: white; border-radius: 20px; padding: 35px; box-shadow: 0 10px 40px rgba(0,0,0,0.03); margin-top: 20px; border: 1px solid rgba(255,255,255,0.6); }
        
        /* 🔥 FIXED: Added event-box-wrapper and modified event-selector for strict container bounds */
        .event-box-wrapper { width: 100%; max-width: 400px; }
        .event-selector { 
            border-radius: 12px; 
            padding: 12px 20px; 
            border: 1px solid #E2E8F0; 
            background-color: #F8FAFC; 
            font-weight: 500; 
            transition: all 0.3s; 
            width: 100%; 
            cursor: pointer;
            text-overflow: ellipsis;
            white-space: nowrap;
            overflow: hidden;
            display: block;
            box-sizing: border-box; 
        }
        .event-selector option { max-width: 100%; text-overflow: ellipsis; overflow: hidden; }
        .event-selector:focus { border-color: #4318FF; box-shadow: 0 0 0 4px rgba(67, 24, 255, 0.1); background-color: white;}
        
        .table-scrollable { max-height: 400px; overflow-y: auto; border-radius: 10px; border: 1px solid #F1F5F9; }
        .table-scrollable::-webkit-scrollbar { width: 6px; }
        .table-scrollable::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .custom-table th { background-color: #F8FAFC; color: #64748B; font-weight: 600; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #E2E8F0; padding: 15px; position: sticky; top: 0; z-index: 10;}
        .custom-table td { padding: 15px; vertical-align: middle; border-bottom: 1px solid #F1F5F9; font-size: 0.95rem;}
        .custom-table tbody tr:hover { background-color: #F8FAFC; }

        /* Empty State */
        .empty-state { text-align: center; padding: 60px 20px; background: #F8FAFC; border-radius: 20px; border: 1px dashed #CBD5E1; width: 100%; display: none;}
        .empty-state.show { display: block; }
        .empty-state i { font-size: 4rem; color: #CBD5E1; margin-bottom: 15px; }

        /* 📝 Premium Footer */
        .premium-footer { flex-shrink: 0; margin-top: 40px; padding: 25px 30px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.02); border: 1px solid rgba(255,255,255,0.6); display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;}
        .footer-brand { display: flex; align-items: center; gap: 10px; font-weight: 700; color: #111827; font-size: 1.1rem;}
        .footer-text { color: #64748B; font-size: 0.9rem; font-weight: 500;}

        /* Animations */
        .fade-in-up { animation: fadeInUp 0.6s ease forwards; opacity: 0; transform: translateY(20px); }
        @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }

        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); width: 260px; }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 15px; }
            .menu-toggle { display: block; }
            .admin-top-nav { padding: 15px 20px; border-radius: 15px; top: 10px;}
            .premium-footer { flex-direction: column; gap: 15px; text-align: center;}
            
            /* 🔥 FIX FOR DROPDOWN RESPONSIVENESS ON MOBILE */
            .event-box-wrapper { max-width: 100%; }
            .event-selector { max-width: 100%; box-sizing: border-box; } 
        }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(17, 24, 39, 0.4); backdrop-filter: blur(3px); z-index: 1040; display: none; opacity: 0; transition: opacity 0.3s; }
        .sidebar-overlay.show { display: block; opacity: 1; }
        
        /* ========================================================
           🎓 CANVA TEMPLATE CERTIFICATE CSS (FIXED POSITIONS)
           ======================================================== */
        
        .cert-container {
            /* USING THE PROVIDED TEMPLATE AS BACKGROUND */
            background-image: url('../Cimage Certificate format.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            width: 1123px; /* Standard A4 Width */
            height: 794px; /* Standard A4 Height */
            position: relative;
            overflow: hidden;
            box-sizing: border-box;
            background-color: white; 
        }

        /* 📸 The Template Image (Ensure it prints correctly) */
        .cert-bg-img {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            object-fit: cover;
            z-index: 0;
        }

        /* 📝 Text Overlays */
        .dynamic-name {
            position: absolute;
            top: 39.3%;
            left: 50%;
            transform: translateX(-50%);
            width: 70%;
            text-align: center;
            font-family: 'Dancing Script', cursive;
            font-size: 3.2rem;
            font-weight: 700;
            color: #111827;
            z-index: 10;
        }

        .dynamic-event {
            position: absolute;
            top: 60.6%;
            left: 50%;
            transform: translateX(-50%);
            width: 70%;
            text-align: center;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.6rem;
            font-weight: 800;
            color: #2563eb;
            text-transform: uppercase;
            letter-spacing: 2px;
            z-index: 10;
        }

        /* 🖊️ Signature Overlays */
        .dynamic-sign-coord {
            position: absolute;
            bottom: 20%;
            left: 42%;
            transform: translateX(-50%);
            max-width: 160px;
            max-height: 50px;
            object-fit: contain;
            mix-blend-mode: multiply;
            filter: grayscale(100%) contrast(200%);
            z-index: 10;
        }

        .dynamic-sign-dir {
            position: absolute;
            bottom: 20%;
            left: 81%; 
            transform: translateX(-50%);
            max-width: 160px;
            max-height: 50px;
            object-fit: contain;
            mix-blend-mode: multiply;
            filter: grayscale(100%) contrast(200%);
            z-index: 10;
        }

        /* 📄 Meta Details Overlays */
        .dynamic-cert-no {
            position: absolute;
            bottom: 9%;
            left: 45.7%; 
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            color: #111827;
            z-index: 10;
        }

        .dynamic-date {
            position: absolute;
            bottom: 9%;
            left: 75%; 
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            color: #111827;
            z-index: 10;
        }

        /* ========================================================
           🎯 PERFECT RESPONSIVE SCALING FOR MOBILE/LAPTOP MODAL
           ======================================================== */
        #certModal .modal-body { 
            overflow: hidden; 
            display: flex; 
            justify-content: center; 
            align-items: center;
            background: #e2e8f0 !important; 
            padding: 30px;
        }
        
        .modal-cert-wrapper { 
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            /* By setting a max-width and max-height we bound the aspect ratio container */
            max-width: 1123px; 
            max-height: 794px;
        }

        .cert-scale-container {
            position: relative;
            width: 100%;
            height: 0;
            padding-bottom: 70.7%; /* 794/1123 aspect ratio trick */
        }
        
        .cert-container {
            /* Force the internal 1123x794 cert to scale down and fit inside the bounded box */
            transform-origin: top left;
            position: absolute;
            top: 0; left: 0;
            /* Magic calculation: scale relative to 1123 base width */
            transform: scale(calc(100% / 1123)); 
            /* Note: JavaScript will handle the exact scale value for reliable cross-browser support */
        }

        /* Hidden Div for rendering High Quality Downloads */
        #hiddenDownloadArea { position: absolute; left: -9999px; top: -9999px; }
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
            <a href="upload_attendance.php"><i class="fa-solid fa-qrcode"></i> Geofence Display</a>
            <a href="generate_certificates.php" class="active"><i class="fa-solid fa-certificate"></i> Certificates</a>
        </div>
        
        <a href="../logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Secure Logout</a>
    </div>

    <div class="main-content">
        <div class="content-wrapper">
            
            <div class="admin-top-nav">
                <div class="d-flex align-items-center">
                    <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars-staggered"></i></button>
                    <div>
                        <h4 class="m-0 fw-bold" style="color: #2b2d42; font-size: 1.4rem;">Issue Certificates</h4>
                        <p class="text-muted m-0 small fw-medium">Upload Signatures and Generate Certificates.</p>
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

            <div class="card-custom fade-in-up mb-4" id="signatureSection">
                <h5 class="fw-bold mb-3" style="color: #2b2d42;"><i class="fa-solid fa-file-signature text-primary me-2"></i> Setup Authorities Signatures</h5>
                <p class="text-muted small mb-4">Please upload the signatures (White background is fine, system will extract the text automatically).</p>
                
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-dark">Workshop Co-ordinator Signature</label>
                        <input type="file" class="form-control bg-light border-primary-subtle" id="coordSignInput" accept="image/*">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-dark">Director Signature</label>
                        <input type="file" class="form-control bg-light border-primary-subtle" id="dirSignInput" accept="image/*">
                    </div>
                </div>
            </div>

            <div class="card-custom fade-in-up delay-1">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                    <div>
                        <h5 class="fw-bold mb-1" style="color: #2b2d42;"><i class="fa-solid fa-award text-warning me-2"></i> Certificate Center</h5>
                        <small class="text-muted">Select an event to load eligible students and generate bulk certificates.</small>
                    </div>
                    
                    <div class="event-box-wrapper">
                        <select id="eventSelector" class="event-selector">
                            <option value="" disabled selected>-- Select Event --</option>
                            <?php 
                            if ($events_result && $events_result->num_rows > 0) {
                                while($row = $events_result->fetch_assoc()) {
                                    echo "<option value='".$row['event_id']."'>".$row['event_name']." (".date("d M Y", strtotime($row['event_date'])).")</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div id="certificateContainer">
                    <div class="empty-state show">
                        <i class="fa-solid fa-hand-pointer opacity-50"></i>
                        <h5 class="fw-bold mt-3">Select an event</h5>
                        <p class="text-muted">Choose an event from the dropdown to load the list of students eligible for certificates.</p>
                    </div>
                </div>
            </div>

        </div>

        <footer class="premium-footer">
            <div class="footer-brand"><i class="fa-solid fa-graduation-cap"></i> CEMS Panel</div>
            <div class="footer-text">&copy; <?php echo date("Y"); ?> All Rights Reserved. Crafted with <i class="fa-solid fa-heart" style="color: #EF4444;"></i> by Aditya Kumar Ray</div>
        </footer>
    </div>

    <div class="modal fade" id="certModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 bg-transparent">
                
                <div class="modal-header border-0 bg-white rounded-top-3 shadow-sm" style="z-index: 10;">
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-eye text-primary me-2"></i> Certificate Preview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-0 pt-4" id="modalBodyRender">
                    <div class="modal-cert-wrapper" id="previewScaleWrapper">
                        
                        <div class="cert-scale-container" id="certScaleBox">
                            
                            <div class="cert-container" id="visualCertificate">
                                <img src="../Cimage Certificate format.png" class="cert-bg-img" alt="Template">
                                
                                <div class="dynamic-name" id="dispName">Student Name</div>
                                <div class="dynamic-event" id="dispEvent">Event Name</div>
                                
                                <img src="" id="dispSignCoord" class="dynamic-sign-coord" style="display:none;" alt="Coord Sign">
                                <img src="" id="dispSignDir" class="dynamic-sign-dir" style="display:none;" alt="Dir Sign">
                                
                                <span class="dynamic-cert-no" id="dispCertNo">XXX</span>
                                <span class="dynamic-date" id="dispDate">XXX</span>
                            </div>
                            
                        </div>
                        
                    </div>
                </div>

                <div class="modal-footer border-0 bg-white rounded-bottom-3 d-flex justify-content-center">
                    <button type="button" class="btn btn-secondary px-4 fw-bold rounded-pill me-2" data-bs-dismiss="modal">Close Preview</button>
                    <button type="button" class="btn btn-success px-4 fw-bold rounded-pill" id="modalDownloadBtn"><i class="fa-solid fa-download me-2"></i> Download High Quality</button>
                </div>
            </div>
        </div>
    </div>

    <div id="hiddenDownloadArea"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Sidebar Logic
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        menuToggle.addEventListener('click', () => { sidebar.classList.toggle('show'); overlay.classList.toggle('show'); });
        overlay.addEventListener('click', () => { sidebar.classList.remove('show'); overlay.classList.remove('show'); });

        // Global State Variables
        let coordSignBase64 = null;
        let dirSignBase64 = null;
        let allEligibleStudents = []; 
        let currentModalData = null;

        // Handle Signature Uploads
        document.getElementById('coordSignInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if(file) {
                const reader = new FileReader();
                reader.onload = function(event) { coordSignBase64 = event.target.result; }
                reader.readAsDataURL(file);
            }
        });

        document.getElementById('dirSignInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if(file) {
                const reader = new FileReader();
                reader.onload = function(event) { dirSignBase64 = event.target.result; }
                reader.readAsDataURL(file);
            }
        });

        // AJAX Fetch Eligible Students
        document.getElementById('eventSelector').addEventListener('change', function() {
            const eventId = this.value;
            const container = document.getElementById('certificateContainer');
            
            container.innerHTML = '<div class="text-center py-5"><i class="fa-solid fa-circle-notch fa-spin fs-1 text-primary mb-3"></i><p class="text-muted">Fetching eligible students...</p></div>';
            
            fetch(`generate_certificates.php?ajax=get_eligible_students&event_id=${eventId}`)
                .then(response => response.text())
                .then(html => {
                    container.innerHTML = html;
                })
                .catch(error => {
                    container.innerHTML = '<div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i> Error fetching data. Please try again.</div>';
                });
        });

        // PERFECT MOBILE RESPONSIVE SCALING FIX 
        // We dynamically calculate scale relative to the container width (1123px base)
        function adjustModalScale() {
            const wrapper = document.getElementById('previewScaleWrapper');
            const scaleBox = document.getElementById('certScaleBox');
            const certContainer = document.getElementById('visualCertificate');
            
            if(!wrapper || !scaleBox || !certContainer) return;
            
            // Get available width from modal wrapper
            const availableWidth = wrapper.clientWidth;
            
            // Base width of the certificate is 1123
            const baseWidth = 1123;
            
            if (availableWidth < baseWidth) {
                const scale = availableWidth / baseWidth;
                certContainer.style.transform = `scale(${scale})`;
                // Adjust the height of the parent to match the scaled height
                scaleBox.style.paddingBottom = `${70.7 * scale}%`; 
                scaleBox.style.height = `${794 * scale}px`;
            } else {
                certContainer.style.transform = `scale(1)`;
                scaleBox.style.height = `794px`;
                scaleBox.style.paddingBottom = `0`;
            }
        }
        
        // Listen to resize events
        window.addEventListener('resize', adjustModalScale);

        // Helper to Populate Certificate Data
        function populateCertificateUI(containerId, data) {
            let eventId = document.getElementById('eventSelector').value;
            let uniqueCertNo = `27701/${new Date().getFullYear()}/E${eventId}/R${data.reg_id}`;
            
            let container = document.getElementById(containerId);
            container.querySelector('#dispName').innerText = data.name;
            container.querySelector('#dispEvent').innerText = data.event;
            container.querySelector('#dispDate').innerText = data.date;
            container.querySelector('#dispCertNo').innerText = uniqueCertNo;

            let coordImg = container.querySelector('#dispSignCoord');
            let dirImg = container.querySelector('#dispSignDir');
            
            if(coordSignBase64) { coordImg.src = coordSignBase64; coordImg.style.display = 'block'; }
            if(dirSignBase64) { dirImg.src = dirSignBase64; dirImg.style.display = 'block'; }
        }

        // Action: VIEW SINGLE CERTIFICATE
        function viewCertificate(data) {
            if(!coordSignBase64 || !dirSignBase64) {
                Swal.fire('Signatures Required', 'Please upload signatures before previewing!', 'warning');
                return;
            }
            
            currentModalData = data; 
            populateCertificateUI('visualCertificate', data);
            
            var myModal = new bootstrap.Modal(document.getElementById('certModal'));
            myModal.show();
            
            // Adjust scale exactly after modal appears
            setTimeout(adjustModalScale, 200);
        }

        // 📸 RENDER ENGINE
        function captureAndDownload(containerId, filename, callback) {
            let element = document.getElementById(containerId);
            
            // Temporarily remove transform to take a full size 1123x794 shot
            const originalTransform = element.style.transform;
            element.style.transform = 'scale(1)';
            
            html2canvas(element, { 
                scale: 2, // High DPI rendering
                useCORS: true, 
                allowTaint: true,
                backgroundColor: null 
            }).then(canvas => {
                let imgData = canvas.toDataURL("image/jpeg", 1.0);
                let link = document.createElement("a");
                link.download = filename + ".jpg";
                link.href = imgData;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Put transform back
                element.style.transform = originalTransform;
                if(callback) callback();
            });
        }

        // Modal Download Button Event
        document.getElementById('modalDownloadBtn').addEventListener('click', function() {
            if(currentModalData) {
                let filename = `Certificate_${currentModalData.name.replace(/\s+/g, '_')}_${currentModalData.reg_id}`;
                Swal.fire({ title: 'Generating...', text: 'Creating high-quality certificate.', allowOutsideClick: false, didOpen: () => { Swal.showLoading() } });
                captureAndDownload('visualCertificate', filename, () => {
                    Swal.close();
                });
            }
        });

        // Action: DOWNLOAD SINGLE (Directly from table)
        function downloadSingleCertificate(data) {
            if(!coordSignBase64 || !dirSignBase64) {
                Swal.fire('Signatures Required', 'Please upload signatures before downloading!', 'warning');
                return;
            }
            
            Swal.fire({ title: 'Generating...', text: 'Creating high-quality certificate.', allowOutsideClick: false, didOpen: () => { Swal.showLoading() } });

            let hiddenArea = document.getElementById('hiddenDownloadArea');
            hiddenArea.innerHTML = document.getElementById('visualCertificate').outerHTML;
            hiddenArea.firstElementChild.id = "hiddenRenderCert";
            
            // Ensure no transform exists on the hidden render target
            document.getElementById('hiddenRenderCert').style.transform = "scale(1)";
            
            populateCertificateUI('hiddenRenderCert', data);
            let filename = `Certificate_${data.name.replace(/\s+/g, '_')}_${data.reg_id}`;
            
            setTimeout(() => {
                captureAndDownload('hiddenRenderCert', filename, () => {
                    hiddenArea.innerHTML = ""; 
                    Swal.fire('Downloaded!', 'Certificate saved successfully.', 'success');
                });
            }, 300);
        }

        // Action: BULK GENERATE
        function generateBulkCertificates() {
            if(!coordSignBase64 || !dirSignBase64) {
                Swal.fire('Signatures Required', 'Please upload both Signatures to generate certificates in bulk.', 'warning');
                return;
            }

            const allButtons = document.querySelectorAll('button[onclick^="downloadSingleCertificate"]');
            if(allButtons.length === 0) return;

            const allData = Array.from(allButtons).map(btn => {
                const funcStr = btn.getAttribute('onclick');
                const jsonStr = funcStr.substring(funcStr.indexOf('{'), funcStr.lastIndexOf('}') + 1);
                return JSON.parse(jsonStr.replace(/&quot;/g, '"'));
            });

            Swal.fire({
                title: 'Generate Bulk Certificates?',
                text: `This will process and download ${allData.length} certificates one by one.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Generate All!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({ title: 'Generating...', text: 'Please do not close this tab. Please "Allow" multiple downloads if your browser asks.', allowOutsideClick: false, didOpen: () => { Swal.showLoading() } });
                    
                    let hiddenArea = document.getElementById('hiddenDownloadArea');
                    let currentIndex = 0;

                    function processNext() {
                        if (currentIndex >= allData.length) {
                            hiddenArea.innerHTML = "";
                            Swal.fire('Success!', `All ${allData.length} certificates generated!`, 'success');
                            return;
                        }

                        let data = allData[currentIndex];
                        hiddenArea.innerHTML = document.getElementById('visualCertificate').outerHTML;
                        hiddenArea.firstElementChild.id = "hiddenRenderCert";
                        document.getElementById('hiddenRenderCert').style.transform = "scale(1)";
                        populateCertificateUI('hiddenRenderCert', data);
                        
                        let filename = `Certificate_${data.name.replace(/\s+/g, '_')}_${data.reg_id}`;
                        
                        setTimeout(() => {
                            captureAndDownload('hiddenRenderCert', filename, () => {
                                currentIndex++;
                                processNext(); 
                            });
                        }, 500); 
                    }
                    
                    processNext(); 
                }
            });
        }
    </script>
</body>
</html>