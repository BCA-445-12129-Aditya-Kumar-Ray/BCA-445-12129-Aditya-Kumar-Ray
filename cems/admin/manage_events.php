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

$success = "";
$error = "";

// Handle Delete Request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_event_id'])) {
    $del_id = intval($_POST['delete_event_id']);
    
    // Pehle poster image ka path nikal kar server se delete karte hain (Storage bachane ke liye)
    $img_sql = "SELECT poster_image FROM events WHERE event_id = $del_id";
    $img_res = $conn->query($img_sql);
    if ($img_res && $img_res->num_rows > 0) {
        $img_row = $img_res->fetch_assoc();
        if (!empty($img_row['poster_image']) && file_exists("../" . $img_row['poster_image'])) {
            unlink("../" . $img_row['poster_image']); // Delete image file
        }
    }

    // Ab database se event delete karo
    $del_sql = "DELETE FROM events WHERE event_id = $del_id";
    if ($conn->query($del_sql) === TRUE) {
        $success = "Event successfully deleted!";
    } else {
        $error = "Error deleting event: " . $conn->error;
    }
}

// Fetch All Events
$today = date('Y-m-d');
$events_sql = "SELECT * FROM events ORDER BY event_date ASC";
$events_result = $conn->query($events_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - CEMS Admin</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* Base Styling */
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F4F7FE; overflow-x: hidden; margin: 0; padding: 0; }
        
        /* 🎨 Sidebar */
        .sidebar {
            height: 100vh; width: 280px; position: fixed; top: 0; left: 0;
            background: #111827; color: #fff; padding: 30px 20px; 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 4px 0 25px rgba(0,0,0,0.1); z-index: 1050; display: flex; flex-direction: column;
        }
        .sidebar .brand { font-size: 1.8rem; font-weight: 800; text-align: center; margin-bottom: 40px; color: #fff; text-decoration: none; display: block; letter-spacing: 1px; }
        .sidebar .brand span { background: linear-gradient(135deg, #4318FF, #868CFF); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-menu { flex-grow: 1; }
        .sidebar a {
            padding: 16px 20px; text-decoration: none; font-size: 1.05rem; font-weight: 500;
            color: #9CA3AF; display: flex; align-items: center; border-radius: 15px; transition: all 0.3s ease; margin-bottom: 8px;
        }
        .sidebar a i { margin-right: 15px; font-size: 1.2rem; transition: transform 0.3s ease; width: 25px; text-align: center;}
        .sidebar a:hover, .sidebar a.active { color: #fff; background: linear-gradient(135deg, rgba(67, 24, 255, 0.1), rgba(67, 24, 255, 0.0)); }
        .sidebar a.active { background: #4318FF; box-shadow: 0 10px 20px rgba(67, 24, 255, 0.3); }
        .sidebar a:hover i { transform: scale(1.15); color: #fff;}
        .logout-btn { background: rgba(239, 68, 68, 0.1); color: #EF4444 !important; margin-top: auto; border-radius: 15px; }
        .logout-btn:hover { background: #EF4444 !important; color: white !important; box-shadow: 0 10px 20px rgba(239, 68, 68, 0.3); }

        /* 🖼️ Main Content - UPDATED FOR FOOTER FIX */
        .main-content { 
            margin-left: 280px; 
            padding: 20px 40px; 
            transition: all 0.4s ease; 
            min-height: 100vh; 
            display: flex; 
            flex-direction: column; 
        }
        
        /* Forces the container holding events to expand, pushing footer down */
        .content-wrapper { flex: 1 0 auto; display: flex; flex-direction: column; }
        
        /* 🚀 Top Navbar */
        .admin-top-nav { 
            display: flex; justify-content: space-between; align-items: center; 
            background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(15px); 
            padding: 15px 30px; border-radius: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.02); 
            margin-bottom: 30px; position: sticky; top: 20px; z-index: 100; border: 1px solid rgba(255,255,255,0.6);
        }
        .menu-toggle { display: none; font-size: 1.5rem; color: #111827; cursor: pointer; background: none; border: none; padding: 0; margin-right: 20px;}
        .user-profile { display: flex; align-items: center; gap: 15px; }
        .user-profile .avatar { 
            width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #4318FF, #868CFF); 
            display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 10px rgba(67, 24, 255, 0.3);
        }

        /* 🏷️ Filter Tabs */
        .filter-tabs { display: flex; gap: 15px; margin-bottom: 30px; overflow-x: auto; padding-bottom: 5px; }
        .filter-btn {
            background: white; border: 1px solid #E2E8F0; padding: 10px 25px; border-radius: 30px;
            font-weight: 600; color: #64748B; cursor: pointer; transition: all 0.3s ease; white-space: nowrap;
        }
        .filter-btn:hover { border-color: #4318FF; color: #4318FF; }
        .filter-btn.active { background: #4318FF; color: white; border-color: #4318FF; box-shadow: 0 5px 15px rgba(67, 24, 255, 0.3); }

        /* ✨ Event Cards */
        .event-card {
            background: white; border-radius: 20px; overflow: hidden; border: 1px solid #E2E8F0;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02); transition: all 0.4s ease; display: flex; flex-direction: column; height: 100%;
        }
        .event-card:hover { transform: translateY(-8px); box-shadow: 0 15px 35px rgba(0,0,0,0.08); border-color: rgba(67, 24, 255, 0.3); }
        
        .event-img-container { height: 180px; width: 100%; position: relative; overflow: hidden; background: linear-gradient(135deg, #fdfbfb 0%, #ebedee 100%); }
        .event-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .event-card:hover .event-img { transform: scale(1.05); }
        
        .default-img { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #E2E8F0, #CBD5E1); color: #9CA3AF; font-size: 3rem; }
        
        /* Status Badges */
        .status-badge { position: absolute; top: 15px; right: 15px; padding: 6px 15px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; color: white; backdrop-filter: blur(5px); box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .badge-upcoming { background: rgba(67, 24, 255, 0.85); }
        .badge-ongoing { background: rgba(5, 205, 153, 0.85); animation: pulseGreen 2s infinite; }
        .badge-past { background: rgba(100, 116, 139, 0.85); }
        
        @keyframes pulseGreen { 0% { box-shadow: 0 0 0 0 rgba(5, 205, 153, 0.4); } 70% { box-shadow: 0 0 0 10px rgba(5, 205, 153, 0); } 100% { box-shadow: 0 0 0 0 rgba(5, 205, 153, 0); } }

        .event-details { padding: 25px; flex-grow: 1; display: flex; flex-direction: column; }
        .event-title { font-size: 1.2rem; font-weight: 800; color: #111827; margin-bottom: 10px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;}
        
        .info-row { display: flex; align-items: center; gap: 10px; color: #64748B; font-size: 0.9rem; margin-bottom: 8px; }
        .info-row i { color: #4318FF; width: 15px; text-align: center; }
        
        .course-tag { background: #F1F5F9; color: #4318FF; padding: 4px 10px; border-radius: 8px; font-size: 0.8rem; font-weight: 700; display: inline-block; margin-top: 10px;}

        .event-actions { border-top: 1px solid #F1F5F9; padding: 15px 25px; background: #F8FAFC; display: flex; justify-content: space-between; gap: 10px;}
        
        .btn-edit { background: rgba(67, 24, 255, 0.1); color: #4318FF; border: none; padding: 8px 15px; border-radius: 10px; font-weight: 600; transition: all 0.3s; flex-grow: 1; text-align: center; text-decoration: none;}
        .btn-edit:hover { background: #4318FF; color: white; }
        
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: #EF4444; border: none; padding: 8px 15px; border-radius: 10px; font-weight: 600; transition: all 0.3s; flex-grow: 1; text-align: center;}
        .btn-delete:hover { background: #EF4444; color: white; }

        /* Empty State */
        .empty-state { text-align: center; padding: 60px 20px; background: white; border-radius: 20px; border: 1px dashed #CBD5E1; width: 100%; display: none;}
        .empty-state.show { display: block; }
        .empty-state i { font-size: 4rem; color: #CBD5E1; margin-bottom: 15px; }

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
            <a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard Overview</a>
            <a href="create_event.php"><i class="fa-solid fa-calendar-plus"></i> Create New Event</a>
            <a href="manage_events.php" class="active"><i class="fa-solid fa-list-check"></i> Manage Events</a>
            <a href="upload_attendance.php"><i class="fa-solid fa-file-csv"></i> Attendance Portal</a>
            <a href="generate_certificates.php"><i class="fa-solid fa-certificate"></i> Certificates</a>
        </div>
        
        <a href="../logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Secure Logout</a>
    </div>

    <div class="main-content">
        
        <div class="admin-top-nav">
            <div class="d-flex align-items-center">
                <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars-staggered"></i></button>
                <div>
                    <h4 class="m-0 fw-bold" style="color: #2b2d42; font-size: 1.4rem;">Manage Events</h4>
                    <p class="text-muted m-0 small fw-medium">View, edit, and organize campus events.</p>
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

        <div class="content-wrapper">
            
            <?php 
                if($error != "") { echo "<div class='alert alert-danger shadow-sm border-0 py-3 fw-medium mb-4'><i class='fa-solid fa-circle-exclamation me-2'></i> $error</div>"; } 
                if($success != "") { echo "<div class='alert alert-success shadow-sm border-0 py-3 fw-medium mb-4'><i class='fa-solid fa-circle-check me-2'></i> $success</div>"; }
            ?>

            <div class="filter-tabs">
                <button class="filter-btn active" data-filter="all">All Events</button>
                <button class="filter-btn" data-filter="upcoming">Upcoming</button>
                <button class="filter-btn" data-filter="ongoing">Ongoing Today</button>
                <button class="filter-btn" data-filter="past">Past Events</button>
            </div>

            <div class="row g-4 mb-4" id="eventsContainer">
                
                <?php 
                $has_events = false;
                if ($events_result && $events_result->num_rows > 0) {
                    $has_events = true;
                    while($row = $events_result->fetch_assoc()) {
                        
                        $event_date = $row['event_date'];
                        if ($event_date > $today) {
                            $status = 'upcoming';
                            $badge_class = 'badge-upcoming';
                            $badge_text = 'Upcoming';
                        } else if ($event_date == $today) {
                            $status = 'ongoing';
                            $badge_class = 'badge-ongoing';
                            $badge_text = 'Ongoing Today';
                        } else {
                            $status = 'past';
                            $badge_class = 'badge-past';
                            $badge_text = 'Past Event';
                        }

                        $formatted_date = date("d M, Y", strtotime($event_date));
                        $img_src = (!empty($row['poster_image']) && file_exists("../".$row['poster_image'])) ? "../".$row['poster_image'] : null;
                ?>
                
                <div class="col-xl-4 col-lg-6 event-item" data-status="<?php echo $status; ?>">
                    <div class="event-card">
                        <div class="event-img-container">
                            <span class="status-badge <?php echo $badge_class; ?>"><?php echo $badge_text; ?></span>
                            
                            <?php if($img_src): ?>
                                <img src="<?php echo $img_src; ?>" class="event-img" alt="Event Poster">
                            <?php else: ?>
                                <div class="default-img"><i class="fa-solid fa-image"></i></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="event-details">
                            <h4 class="event-title"><?php echo htmlspecialchars($row['event_name']); ?></h4>
                            
                            <div class="info-row">
                                <i class="fa-regular fa-calendar"></i> <?php echo $formatted_date; ?>
                            </div>
                            <div class="info-row">
                                <i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($row['venue']); ?>
                            </div>
                            <div class="info-row">
                                <i class="fa-solid fa-users"></i> Max <?php echo htmlspecialchars($row['max_participants']); ?> Participants
                            </div>
                            
                            <div>
                                <span class="course-tag"><i class="fa-solid fa-bullseye me-1"></i> For: <?php echo htmlspecialchars($row['target_course']); ?></span>
                            </div>
                        </div>
                        
                        <div class="event-actions">
                            <a href="edit_event.php?id=<?php echo $row['event_id']; ?>" class="btn-edit"><i class="fa-solid fa-pen"></i> Edit</a>
                            
                            <form action="manage_events.php" method="POST" class="d-inline flex-grow-1" onsubmit="return confirm('Are you sure you want to permanently delete this event? This cannot be undone.');">
                                <input type="hidden" name="delete_event_id" value="<?php echo $row['event_id']; ?>">
                                <button type="submit" class="btn-delete w-100"><i class="fa-solid fa-trash-can"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div>

                <?php 
                    } // End While Loop
                }
                ?>
                
                <div class="col-12 empty-state <?php echo !$has_events ? 'show' : ''; ?>" id="emptyStateMsg">
                    <i class="fa-solid fa-box-open"></i>
                    <h4 class="fw-bold" style="color: #2b2d42;">No Events Found</h4>
                    <p class="text-muted">No events match your current filter.</p>
                    <?php if(!$has_events): ?>
                        <a href="create_event.php" class="btn btn-primary mt-2" style="background: #4318FF; border: none; padding: 10px 25px; border-radius: 10px;">Create First Event</a>
                    <?php endif; ?>
                </div>

            </div> </div> <footer class="premium-footer">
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
        // Sidebar Logic
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        menuToggle.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar); 

        // Dynamic Filtering Logic WITH Empty State Check
        const filterBtns = document.querySelectorAll('.filter-btn');
        const eventItems = document.querySelectorAll('.event-item');
        const emptyStateMsg = document.getElementById('emptyStateMsg');

        filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                filterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filterValue = this.getAttribute('data-filter');
                let visibleCount = 0;
                
                eventItems.forEach(item => {
                    if(filterValue === 'all' || item.getAttribute('data-status') === filterValue) {
                        item.style.display = 'block';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });

                // Handle Empty Message display if filter yields no results
                if(visibleCount === 0 && eventItems.length > 0) {
                    emptyStateMsg.classList.add('show');
                } else if (eventItems.length > 0) {
                    emptyStateMsg.classList.remove('show');
                }
            });
        });
    </script>
</body>
</html>