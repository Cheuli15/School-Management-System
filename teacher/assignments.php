<?php
require_once '../includes/config.php';
requireRole('teacher');

$db = getDB();
$teacherId = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT ta.*, s.subject_name, c.class_name, ses.session_name, t.term_name 
                      FROM teacher_assignments ta 
                      JOIN subjects s ON ta.subject_id = s.id 
                      JOIN classes c ON ta.class_id = c.id 
                      JOIN sessions ses ON ta.session_id = ses.id 
                      JOIN terms t ON ta.term_id = t.id 
                      WHERE ta.teacher_id = ? 
                      ORDER BY ta.created_at DESC");
$stmt->execute([$teacherId]);
$assignments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Assignments - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-school"></i> <?php echo SITE_NAME; ?></h2>
                <p>Teacher Portal</p>
            </div>
            <div class="sidebar-user">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=0f766e&color=fff" alt="Profile">
                <h4><?php echo sanitize($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></h4>
                <span>Teacher</span>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="my-exams.php" class="menu-item"><i class="fas fa-file-alt"></i><span>My Exams</span></a>
                <a href="create-exam.php" class="menu-item"><i class="fas fa-plus-circle"></i><span>Create Exam</span></a>
                <a href="questions.php" class="menu-item"><i class="fas fa-question-circle"></i><span>Question Bank</span></a>
                <a href="results.php" class="menu-item"><i class="fas fa-chart-bar"></i><span>Exam Results</span></a>
                <a href="assignments.php" class="menu-item active"><i class="fas fa-tasks"></i><span>My Assignments</span></a>
                <a href="announcements.php" class="menu-item"><i class="fas fa-bullhorn"></i><span>Announcements</span></a>
                <a href="profile.php" class="menu-item"><i class="fas fa-user"></i><span>Profile</span></a>
                <div class="menu-divider"></div>
                <a href="../logout.php" class="menu-item" style="color: #ef4444;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar"><i class="fas fa-bars"></i></button>
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>My Assignments</span></div>
                </div>
                <div class="header-right">
                    <div class="header-user">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=0f766e&color=fff" alt="Profile">
                        <span style="font-weight: 600;"><?php echo sanitize($_SESSION['first_name']); ?></span>
                    </div>
                </div>
            </header>
            
            <div class="page-content">
                <div class="page-header">
                    <div class="page-title">
                        <h2>My Class Assignments</h2>
                        <p>Subjects and classes assigned to you</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-tasks" style="color: var(--primary); margin-right: 8px;"></i>Assignments</h3>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php if (empty($assignments)): ?>
                            <div style="text-align: center; padding: 60px; color: var(--gray);">
                                <i class="fas fa-tasks" style="font-size: 3rem; margin-bottom: 15px;"></i>
                                <p>No class assignments yet. Contact admin for assignments.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr><th>Subject</th><th>Class</th><th>Session</th><th>Term</th><th>Assigned</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($assignments as $a): ?>
                                            <tr>
                                                <td><strong><?php echo sanitize($a['subject_name']); ?></strong></td>
                                                <td><?php echo sanitize($a['class_name']); ?></td>
                                                <td><?php echo sanitize($a['session_name']); ?></td>
                                                <td><?php echo sanitize($a['term_name']); ?></td>
                                                <td><?php echo timeAgo($a['created_at']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
</body>
</html>
