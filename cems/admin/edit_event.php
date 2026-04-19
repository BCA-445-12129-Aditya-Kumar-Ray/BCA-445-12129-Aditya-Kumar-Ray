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

$error = "";
$success = "";
$event = null;

// 1. Get Event ID from URL or POST data
$event_id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['event_id']) ? intval($_POST['event_id']) : 0);

if ($event_id === 0) {
    header("Location: manage_events.php");
    exit();
}

// 2. Handle Form Submission (UPDATE logic)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $event_name = $conn->real_escape_string(trim($_POST['event_name']));
    $event_date = $conn->real_escape_string($_POST['event_date']);
    $venue = $conn->real_escape_string(trim($_POST['venue']));
    $max_participants = $conn->real_escape_string($_POST['max_participants']);
    $target_course = $conn->real_escape_string($_POST['target_course']);
    $description = $conn->real_escape_string(trim($_POST['description']));
    
    $poster_update_query = "";

    // Image Upload Logic (Only if a NEW image is selected)
    if (isset($_FILES['poster_image']) && $_FILES['poster_image']['error'] == 0) {
        $target_dir = "../uploads/";
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $file_name = time() . "_" . basename($_FILES["poster_image"]["name"]);
        $target_file = $target_dir . $file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        $allowed_types = array("jpg", "jpeg", "png", "gif");
        if (in_array($imageFileType, $allowed_types)) {
            if (move_uploaded_file($_FILES["poster_image"]["tmp_name"], $target_file)) {
                $poster_path = "uploads/" . $file_name; 
                $poster_update_query = ", poster_image = '$poster_path'";
            } else {
                $error = "Failed to upload the new poster image.";
            }
        } else {
            $error = "Only JPG, JPEG, PNG & GIF files are allowed.";
        }
    }

    if (empty($error)) {
        // UPDATE Database Query
        $sql = "UPDATE events SET 
                event_name = '$event_name', 
                description = '$description', 
                event_date = '$event_date', 
                venue = '$venue', 
                max_participants = '$max_participants', 
                target_course = '$target_course' 
                $poster_update_query 
                WHERE event_id = $event_id";
        
        if ($conn->query($sql) === TRUE) {
            $success = "🎉 Event updated successfully!";
        } else {
            $error = "Database Error: " . $conn->error;
        }
    }
}

// 3. Fetch Event Details to display in the form
$fetch_sql = "SELECT * FROM events WHERE event_id = $event_id";
$result = $conn->query($fetch_sql);

if ($result && $result->num_rows > 0) {
    $event = $result->fetch_assoc();
} else {
    // If event doesn't exist, send back to manage page
    header("Location: manage_events.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - Admin Dashboard</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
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
        .content-wrapper { flex: 1 0 auto; }
        
        /* 🚀 Top Navbar */
        .admin-top-nav { display: flex; justify-content: space-between; align-items: center; background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(15px); padding: 15px 30px; border-radius: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.02); margin-bottom: 40px; position: sticky; top: 20px; z-index: 100; border: 1px solid rgba(255,255,255,0.6); }
        .menu-toggle { display: none; font-size: 1.5rem; color: #111827; cursor: pointer; background: none; border: none; padding: 0; margin-right: 20px;}
        .user-profile { display: flex; align-items: center; gap: 15px; }
        .user-profile .avatar { width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #4318FF, #868CFF); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 10px rgba(67, 24, 255, 0.3); }

        /* ✨ Form Styling */
        .form-card { background: white; border-radius: 20px; padding: 40px; box-shadow: 0 10px 40px rgba(0,0,0,0.03); border: 1px solid rgba(255,255,255,0.6); margin-bottom: 30px; animation: fadeInUp 0.6s ease forwards; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        .form-label { font-weight: 600; color: #2b2d42; margin-bottom: 8px; font-size: 0.95rem;}
        .form-control, .form-select { border-radius: 12px; padding: 12px 20px; border: 1px solid #E2E8F0; background-color: #F8FAFC; transition: all 0.3s ease; font-size: 0.95rem; }
        .form-select { padding-left: 50px; cursor: pointer; }
        .form-control:focus, .form-select:focus { background-color: white; border-color: #4318FF; box-shadow: 0 0 0 4px rgba(67, 24, 255, 0.1); }
        
        .input-group-custom { position: relative; margin-bottom: 25px; }
        .input-group-custom i.icon-left { position: absolute; left: 18px; top: 16px; color: #9CA3AF; font-size: 1.1rem; z-index: 10; transition: color 0.3s ease;}
        .form-control.with-icon, .form-select.with-icon { padding-left: 50px; }
        .form-control:focus + i.icon-left, .form-control:focus ~ i.icon-left, .form-select:focus ~ i.icon-left { color: #4318FF; }

        .btn-submit { background: linear-gradient(135deg, #4318FF 0%, #868CFF 100%); border: none; color: white; box-shadow: 0 8px 20px rgba(67, 24, 255, 0.3); transition: all 0.3s ease; padding: 14px; border-radius: 12px; font-weight: 700; font-size: 1.05rem; width: 100%; }
        .btn-submit:hover { transform: translateY(-3px); box-shadow: 0 12px 25px rgba(67, 24, 255, 0.4); color: white;}
        .btn-back { background: #F1F5F9; color: #64748B; border: none; padding: 14px; border-radius: 12px; font-weight: 700; font-size: 1.05rem; width: 100%; display: inline-block; text-align: center; text-decoration: none; transition: all 0.3s;}
        .btn-back:hover { background: #E2E8F0; color: #111827;}

        /* Custom File Upload */
        .file-upload-wrapper { position: relative; margin-bottom: 25px; }
        .file-upload-input { position: relative; z-index: 2; width: 100%; height: 120px; opacity: 0; cursor: pointer; }
        .file-upload-design { position: absolute; top: 0; left: 0; width: 100%; height: 120px; border: 2px dashed #CBD5E1; border-radius: 15px; background: #F8FAFC; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #64748B; transition: all 0.3s ease; z-index: 1; }
        .file-upload-design i { font-size: 2rem; color: #4318FF; margin-bottom: 10px; }
        .file-upload-input:hover + .file-upload-design { border-color: #4318FF; background: rgba(67, 24, 255, 0.02); }

        .current-poster { width: 120px; height: 80px; object-fit: cover; border-radius: 10px; border: 2px solid #E2E8F0; margin-left: 15px;}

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
            .form-card { padding: 25px 20px; }
            .premium-footer { flex-direction: column; gap: 15px; text-align: center; padding: 20px;}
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
            <a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard Overview</a>
            <a href="create_event.php"><i class="fa-solid fa-calendar-plus"></i> Create New Event</a>
            <a href="manage_events.php" class="active"><i class="fa-solid fa-list-check"></i> Manage Events</a>
            <a href="upload_attendance.php"><i class="fa-solid fa-file-csv"></i> Attendance Portal</a>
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
                        <h4 class="m-0 fw-bold" style="color: #2b2d42; font-size: 1.4rem;">Edit Event</h4>
                        <p class="text-muted m-0 small fw-medium">Update details for <?php echo htmlspecialchars($event['event_name']); ?></p>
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

            <div class="form-card">
                <?php 
                    if($error != "") { echo "<div class='alert alert-danger shadow-sm border-0 py-3 fw-medium'><i class='fa-solid fa-circle-exclamation me-2'></i> $error</div>"; } 
                    if($success != "") { echo "<div class='alert alert-success shadow-sm border-0 py-3 fw-medium'><i class='fa-solid fa-circle-check me-2'></i> $success</div>"; }
                ?>

                <form action="edit_event.php?id=<?php echo $event_id; ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Event Title / Name <span class="text-danger">*</span></label>
                            <div class="input-group-custom">
                                <input type="text" name="event_name" class="form-control with-icon" required value="<?php echo htmlspecialchars($event['event_name']); ?>">
                                <i class="fa-solid fa-heading icon-left"></i>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Event Date <span class="text-danger">*</span></label>
                            <div class="input-group-custom">
                                <input type="date" name="event_date" class="form-control with-icon" required value="<?php echo htmlspecialchars($event['event_date']); ?>">
                                <i class="fa-regular fa-calendar icon-left"></i>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Venue / Location <span class="text-danger">*</span></label>
                            <div class="input-group-custom">
                                <input type="text" name="venue" class="form-control with-icon" required value="<?php echo htmlspecialchars($event['venue']); ?>">
                                <i class="fa-solid fa-location-dot icon-left"></i>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Max Capacity <span class="text-danger">*</span></label>
                            <div class="input-group-custom">
                                <input type="number" name="max_participants" min="1" class="form-control with-icon" required value="<?php echo htmlspecialchars($event['max_participants']); ?>">
                                <i class="fa-solid fa-users icon-left"></i>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Target Audience <span class="text-danger">*</span></label>
                            <div class="input-group-custom">
                                <select name="target_course" class="form-select with-icon" required>
                                    <option value="All" <?php if($event['target_course'] == 'All') echo 'selected'; ?>>🌐 All Courses</option>
                                    <option value="BCA" <?php if($event['target_course'] == 'BCA') echo 'selected'; ?>>💻 BCA</option>
                                    <option value="BBA" <?php if($event['target_course'] == 'BBA') echo 'selected'; ?>>📊 BBA</option>
                                    <option value="BScIT" <?php if($event['target_course'] == 'BScIT') echo 'selected'; ?>>🖥️ BSc.IT</option>
                                    <option value="BBM" <?php if($event['target_course'] == 'BBM') echo 'selected'; ?>>📈 BBM</option>
                                </select>
                                <i class="fa-solid fa-users-viewfinder icon-left"></i>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Event Description & Rules <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($event['description']); ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-end mb-2">
                        <label class="form-label mb-0">Update Event Poster (Optional)</label>
                        <?php if(!empty($event['poster_image'])): ?>
                            <small class="text-success fw-bold"><i class="fa-solid fa-check-circle"></i> Has existing poster</small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-flex align-items-center mb-4">
                        <div class="file-upload-wrapper flex-grow-1 mb-0">
                            <input type="file" name="poster_image" class="file-upload-input" accept="image/*" id="posterInput">
                            <div class="file-upload-design" id="uploadDesign" style="height: 80px;">
                                <div><i class="fa-solid fa-cloud-arrow-up fs-4 mb-0"></i></div>
                                <span class="fw-bold" style="color: #2b2d42; font-size: 0.9rem;">Upload new poster to replace old</span>
                            </div>
                        </div>
                        <?php if(!empty($event['poster_image'])): ?>
                            <img src="../<?php echo $event['poster_image']; ?>" class="current-poster" alt="Current Poster">
                        <?php endif; ?>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6 mb-2">
                            <a href="manage_events.php" class="btn-back"><i class="fa-solid fa-arrow-left me-2"></i> Back to Events</a>
                        </div>
                        <div class="col-md-6 mb-2">
                            <button type="submit" class="btn-submit">Update Event <i class="fa-solid fa-floppy-disk ms-2"></i></button>
                        </div>
                    </div>
                </form>
            </div>
            
        </div> <footer class="premium-footer">
            <div class="footer-brand"><i class="fa-solid fa-graduation-cap"></i> CEMS Panel</div>
            <div class="footer-text">&copy; <?php echo date("Y"); ?> All Rights Reserved. Crafted with <i class="fa-solid fa-heart" style="color: #EF4444;"></i> by <span>Aditya Kumar Ray</span></div>
            <div class="footer-links">
                <a href="#">Support</a>
                <a href="#">Docs</a>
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

        // File Upload UI Update
        const posterInput = document.getElementById('posterInput');
        const uploadDesign = document.getElementById('uploadDesign');

        posterInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const fileName = this.files[0].name;
                uploadDesign.innerHTML = `<i class="fa-solid fa-circle-check text-success fs-4 mb-0"></i><span class="fw-bold text-success ms-2">${fileName}</span>`;
                uploadDesign.style.borderColor = '#05CD99';
                uploadDesign.style.background = 'rgba(5, 205, 153, 0.05)';
                uploadDesign.style.flexDirection = 'row';
            }
        });
    </script>
</body>
</html>