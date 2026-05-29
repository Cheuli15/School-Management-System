<?php
require_once '../includes/config.php';
requireRole('student');

$db = getDB();
$studentId = $_SESSION['user_id'];

// Get announcements for students
$announcements = $db->query("SELECT a.*, u.first_name, u.last_name 
                              FROM announcements a 
                              JOIN users u ON a.posted_by = u.id 
                              WHERE a.audience IN ('all', 'students') AND a.status = 'active' 
                              ORDER BY a.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-school"></i> <?php echo SITE_NAME; ?></h2>
                <p>Student Portal</p>
            </div>
            <div class="sidebar-user">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=059669&color=fff" alt="Profile">
                <h4><?php echo sanitize($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></h4>
                <span>Student</span>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="exams.php" class="menu-item"><i class="fas fa-file-alt"></i><span>Available Exams</span></a>
                <a href="my-results.php" class="menu-item"><i class="fas fa-chart-bar"></i><span>My Results</span></a>
                <a href="announcements.php" class="menu-item active"><i class="fas fa-bullhorn"></i><span>Announcements</span></a>
                <a href="profile.php" class="menu-item"><i class="fas fa-user"></i><span>Profile</span></a>
                <div class="menu-divider"></div>
                <a href="../logout.php" class="menu-item" style="color: #ef4444;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar"><i class="fas fa-bars"></i></button>
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Announcements</span></div>
                </div>
                <div class="header-right">
                    <div class="header-user">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=059669&color=fff" alt="Profile">
                        <span style="font-weight: 600;"><?php echo sanitize($_SESSION['first_name']); ?></span>
                    </div>
                </div>
            </header>
            
            <div class="page-content">
                <div class="page-header">
                    <div class="page-title"><h2>Announcements</h2><p>Important notices from your school</p></div>
                </div>
                
                <?php if (empty($announcements)): ?>
                    <div style="text-align: center; padding: 60px; color: var(--gray);">
                        <i class="fas fa-bullhorn" style="font-size: 3rem; margin-bottom: 15px;"></i>
                        <p>No announcements at the moment.</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <?php foreach ($announcements as $ann): ?>
                            <div class="card">
                                <div class="card-header" style="align-items: flex-start;">
                                    <div>
                                        <h3 class="card-title"><?php echo sanitize($ann['title']); ?></h3>
                                        <div style="font-size: 0.8rem; color: var(--gray); margin-top: 5px;">
                                            <i class="fas fa-user"></i> <?php echo sanitize($ann['first_name'] . ' ' . $ann['last_name']); ?>
                                            <span style="margin: 0 8px;">|</span>
                                            <i class="fas fa-clock"></i> <?php echo timeAgo($ann['created_at']); ?>
                                            <span style="margin: 0 8px;">|</span>
                                            <i class="fas fa-users"></i> <?php echo ucfirst($ann['audience']); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <p style="font-size: 1rem; line-height: 1.7;"><?php echo nl2br(sanitize($ann['content'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
</body>
</html>
