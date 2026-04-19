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

// Get Student's Course for UI display
$course_sql = "SELECT course, batch FROM users WHERE id = $student_id";
$course_result = $conn->query($course_sql);
$student_course = "N/A";
$student_batch = "N/A";
if ($course_result && $course_result->num_rows > 0) {
    $row_course = $course_result->fetch_assoc();
    $student_course = $row_course['course'];
    $student_batch = $row_course['batch'];
}

// Fetch Events WHERE the student was marked 'Present'
$cert_sql = "SELECT r.reg_id, e.event_id, e.event_name, e.event_date, e.poster_image 
             FROM registrations r 
             JOIN events e ON r.event_id = e.event_id 
             WHERE r.student_id = $student_id AND r.attendance = 'Present'
             ORDER BY e.event_date DESC";
            
$cert_result = $conn->query($cert_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Certificates - CEMS</title>
    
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
        .student-top-nav { display: flex; justify-content: space-between; align-items: center; background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(15px); padding: 15px 30px; border-radius: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.02); margin-bottom: 30px; position: sticky; top: 20px; z-index: 100; border: 1px solid rgba(255,255,255,0.6); }
        .menu-toggle { display: none; font-size: 1.5rem; color: #111827; cursor: pointer; background: none; border: none; padding: 0; margin-right: 20px;}
        .user-profile { display: flex; align-items: center; gap: 15px; }
        .user-profile .avatar { width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #05CD99, #43E97B); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 10px rgba(5, 205, 153, 0.3); }

        /* ✨ Certificate Cards */
        .cert-card-grid {
            background: white; border-radius: 24px; overflow: hidden; border: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: 0 10px 30px rgba(0,0,0,0.02); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex; flex-direction: column; height: 100%; position: relative;
        }
        .cert-card-grid:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.06); border-color: #4318FF; }
        
        .cert-img-box { height: 180px; width: 100%; overflow: hidden; position: relative; background: #f0f0f0; display: flex; align-items: center; justify-content: center;}
        .cert-img-box img { width: 100%; height: 100%; object-fit: cover; filter: brightness(0.6); transition: transform 0.6s ease; }
        .cert-card-grid:hover .cert-img-box img { transform: scale(1.1); filter: brightness(0.8); }
        
        .cert-icon-overlay { position: absolute; font-size: 4rem; color: rgba(255,255,255,0.9); text-shadow: 0 5px 15px rgba(0,0,0,0.3); z-index: 2; transition: all 0.3s;}
        .cert-card-grid:hover .cert-icon-overlay { transform: scale(1.1); color: #f3e5ab; }

        .cert-body { padding: 25px; flex-grow: 1; display: flex; flex-direction: column;}
        .cert-title { font-size: 1.15rem; font-weight: 800; color: #111827; margin-bottom: 10px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .cert-meta { font-size: 0.85rem; color: #64748B; margin-bottom: 5px; display: flex; align-items: center; gap: 8px; }
        .cert-meta i { color: #4318FF; width: 16px; }

        .cert-actions { margin-top: auto; padding-top: 20px; display: flex; gap: 10px; }
        .btn-view { flex: 1; background: #F1F5F9; color: #4318FF; border: 1px solid #E2E8F0; padding: 10px; border-radius: 12px; font-weight: 700; transition: all 0.3s; }
        .btn-view:hover { background: rgba(67, 24, 255, 0.1); border-color: #4318FF; }
        
        .btn-download { flex: 1; background: linear-gradient(135deg, #4318FF 0%, #868CFF 100%); color: white; border: none; padding: 10px; border-radius: 12px; font-weight: 700; transition: all 0.3s; box-shadow: 0 5px 15px rgba(67, 24, 255, 0.2);}
        .btn-download:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(67, 24, 255, 0.3); color: white;}

        /* Empty State */
        .empty-state { text-align: center; padding: 60px 20px; background: white; border-radius: 20px; border: 1px dashed #CBD5E1; width: 100%; box-shadow: 0 10px 30px rgba(0,0,0,0.02);}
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
            .student-top-nav { padding: 15px 20px; border-radius: 15px; top: 10px;}
            .premium-footer { flex-direction: column; gap: 15px; text-align: center;}
        }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(17, 24, 39, 0.4); backdrop-filter: blur(3px); z-index: 1040; display: none; opacity: 0; transition: opacity 0.3s; }
        .sidebar-overlay.show { display: block; opacity: 1; }
        
        /* ========================================================
           🎓 CANVA TEMPLATE CERTIFICATE CSS (FIXED POSITIONS)
           ======================================================== */
        
        .cert-container {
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

        /* 🖊️ Signature Placeholder Overlays (Since we don't have DB images yet) */
        .dynamic-sign-coord {
            position: absolute;
            bottom: 20%;
            left: 42%;
            transform: translateX(-50%);
            width: 160px;
            text-align: center;
            font-family: 'Dancing Script', cursive;
            font-size: 1.5rem;
            color: #475569;
            z-index: 10;
        }

        .dynamic-sign-dir {
            position: absolute;
            bottom: 20%;
            left: 81%; 
            transform: translateX(-50%);
            width: 160px;
            text-align: center;
            font-family: 'Dancing Script', cursive;
            font-size: 1.5rem;
            color: #475569;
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

        /* 🎯 Modal Specific Scale adjustment */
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
            max-width: 1123px; 
            max-height: 794px;
        }

        .cert-scale-container {
            position: relative;
            width: 100%;
            height: 0;
            padding-bottom: 70.7%; 
        }
        
        .cert-container {
            transform-origin: top left;
            position: absolute;
            top: 0; left: 0;
            transform: scale(calc(100% / 1123)); 
        }

        #hiddenDownloadArea { position: absolute; left: -9999px; top: -9999px; }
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
            <a href="scan_qr.php"><i class="fa-solid fa-expand"></i> Scan QR (Attendance)</a>
            <a href="my_certificates.php" class="active"><i class="fa-solid fa-award"></i> My Certificates</a>
        </div>
        <a href="../logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Secure Logout</a>
    </div>

    <div class="main-content">
        <div class="content-wrapper">
            
            <div class="student-top-nav">
                <div class="d-flex align-items-center">
                    <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars-staggered"></i></button>
                    <div>
                        <h4 class="m-0 fw-bold" style="color: #2b2d42; font-size: 1.4rem;">My Certificates</h4>
                        <p class="text-muted m-0 small fw-medium">View and download your earned credentials.</p>
                    </div>
                </div>
                
                <div class="user-profile">
                    <div class="d-none d-md-block text-end pe-2">
                        <h6 class="m-0 fw-bold" style="font-size: 0.95rem; color: #111827;"><?php echo htmlspecialchars($student_name); ?></h6>
                        <small style="color: #05CD99; font-weight: 700; font-size: 0.75rem;">STUDENT | <?php echo htmlspecialchars($student_course); ?></small>
                    </div>
                    <div class="avatar"><?php echo strtoupper(substr($student_name, 0, 1)); ?></div>
                </div>
            </div>

            <div class="row g-4">
                <?php 
                if ($cert_result && $cert_result->num_rows > 0) {
                    while($row = $cert_result->fetch_assoc()) {
                        
                        $img = (!empty($row['poster_image']) && file_exists("../".$row['poster_image'])) ? "../".$row['poster_image'] : "https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=800&q=80";
                        $formatted_date = date("d-M-y", strtotime($row['event_date']));
                        
                        // Encode Data for JS
                        $certData = htmlspecialchars(json_encode([
                            'reg_id' => $row['reg_id'],
                            'event_id' => $row['event_id'],
                            'name' => $student_name,
                            'event' => $row['event_name'],
                            'date' => $formatted_date
                        ]));
                ?>
                <div class="col-xl-4 col-md-6 fade-in-up">
                    <div class="cert-card-grid">
                        <div class="cert-img-box">
                            <img src="<?php echo $img; ?>" alt="Event Poster">
                            <i class="fa-solid fa-award cert-icon-overlay"></i>
                        </div>
                        <div class="cert-body">
                            <h4 class="cert-title"><?php echo htmlspecialchars($row['event_name']); ?></h4>
                            <div class="cert-meta"><i class="fa-solid fa-calendar-check"></i> Earned on: <?php echo $formatted_date; ?></div>
                            
                            <div class="cert-actions">
                                <button class="btn-view" onclick="viewMyCertificate(<?php echo $certData; ?>)">
                                    <i class="fa-solid fa-eye me-1"></i> Preview
                                </button>
                                <button class="btn-download" onclick="downloadMyCertificate(<?php echo $certData; ?>)">
                                    <i class="fa-solid fa-download me-1"></i> Download
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php 
                    }
                } else {
                    echo "<div class='col-12 fade-in-up'>
                            <div class='empty-state'>
                                <i class='fa-solid fa-file-circle-xmark'></i>
                                <h4 class='fw-bold' style='color: #2b2d42;'>No Certificates Yet</h4>
                                <p class='text-muted'>You haven't earned any certificates yet. Attend events and mark your presence to get them!</p>
                                <a href='browse_events.php' class='btn btn-primary mt-3 rounded-pill px-4' style='background: #4318FF; border:none;'>Discover Events</a>
                            </div>
                          </div>";
                }
                ?>
            </div>

        </div>

        <footer class="premium-footer">
            <div class="footer-brand"><i class="fa-solid fa-graduation-cap"></i> CEMS Student</div>
            <div class="footer-text">&copy; <?php echo date("Y"); ?> All Rights Reserved. Crafted with <i class="fa-solid fa-heart text-danger"></i> by Aditya Kumar Ray</div>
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
                                
                                <div class="dynamic-sign-coord">Approved</div>
                                <div class="dynamic-sign-dir">Verified</div>
                                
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

        let currentModalData = null;

        // Responsive Modal Scale
        function adjustModalScale() {
            const wrapper = document.getElementById('previewScaleWrapper');
            const scaleBox = document.getElementById('certScaleBox');
            const certContainer = document.getElementById('visualCertificate');
            
            if(!wrapper || !scaleBox || !certContainer) return;
            
            const availableWidth = wrapper.clientWidth;
            const baseWidth = 1123;
            
            if (availableWidth < baseWidth) {
                const scale = availableWidth / baseWidth;
                certContainer.style.transform = `scale(${scale})`;
                scaleBox.style.paddingBottom = `${70.7 * scale}%`; 
                scaleBox.style.height = `${794 * scale}px`;
            } else {
                certContainer.style.transform = `scale(1)`;
                scaleBox.style.height = `794px`;
                scaleBox.style.paddingBottom = `0`;
            }
        }
        window.addEventListener('resize', adjustModalScale);

        // Populate Certificate Logic
        function populateCertificateUI(containerId, data) {
            let uniqueCertNo = `27701/${new Date().getFullYear()}/E${data.event_id}/R${data.reg_id}`;
            
            let container = document.getElementById(containerId);
            container.querySelector('#dispName').innerText = data.name;
            container.querySelector('#dispEvent').innerText = data.event;
            container.querySelector('#dispDate').innerText = data.date;
            container.querySelector('#dispCertNo').innerText = uniqueCertNo;
        }

        // Action: VIEW
        function viewMyCertificate(data) {
            currentModalData = data; 
            populateCertificateUI('visualCertificate', data);
            
            var myModal = new bootstrap.Modal(document.getElementById('certModal'));
            myModal.show();
            
            setTimeout(adjustModalScale, 200);
        }

        // 📸 RENDER ENGINE
        function captureAndDownload(containerId, filename, callback) {
            let element = document.getElementById(containerId);
            const originalTransform = element.style.transform;
            element.style.transform = 'scale(1)';
            
            html2canvas(element, { 
                scale: 2, 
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
                
                element.style.transform = originalTransform;
                if(callback) callback();
            });
        }

        // Modal Download
        document.getElementById('modalDownloadBtn').addEventListener('click', function() {
            if(currentModalData) {
                let filename = `CIMAGE_Certificate_${currentModalData.event.replace(/\s+/g, '_')}`;
                Swal.fire({ title: 'Generating...', text: 'Preparing your high-quality certificate.', allowOutsideClick: false, didOpen: () => { Swal.showLoading() } });
                captureAndDownload('visualCertificate', filename, () => {
                    Swal.close();
                });
            }
        });

        // Direct Download
        function downloadMyCertificate(data) {
            Swal.fire({ title: 'Generating...', text: 'Preparing your high-quality certificate.', allowOutsideClick: false, didOpen: () => { Swal.showLoading() } });

            let hiddenArea = document.getElementById('hiddenDownloadArea');
            hiddenArea.innerHTML = document.getElementById('visualCertificate').outerHTML;
            hiddenArea.firstElementChild.id = "hiddenRenderCert";
            document.getElementById('hiddenRenderCert').style.transform = "scale(1)";
            
            populateCertificateUI('hiddenRenderCert', data);
            let filename = `CIMAGE_Certificate_${data.event.replace(/\s+/g, '_')}`;
            
            setTimeout(() => {
                captureAndDownload('hiddenRenderCert', filename, () => {
                    hiddenArea.innerHTML = ""; 
                    Swal.fire('Downloaded!', 'Your certificate has been saved.', 'success');
                });
            }, 300);
        }
    </script>
</body>
</html>