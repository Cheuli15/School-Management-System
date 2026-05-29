<?php
require_once '../includes/config.php';
requireRole('teacher');

$db = getDB();

// Teacher stats
$teacherId = $_SESSION['user_id'];
$stats = [];

$stmt = $db->prepare("SELECT COUNT(*) as count FROM cbt_exams WHERE teacher_id = ?");
$stmt->execute([$teacherId]);
$stats['total_exams'] = $stmt->fetch()['count'];

$stmt = $db->prepare("SELECT COUNT(*) as count FROM cbt_exams WHERE teacher_id = ? AND status = 'published'");
$stmt->execute([$teacherId]);
$stats['published'] = $stmt->fetch()['count'];

$stmt = $db->prepare("SELECT COUNT(*) as count FROM cbt_exams WHERE teacher_id = ? AND status = 'completed'");
$stmt->execute([$teacherId]);
$stats['completed'] = $stmt->fetch()['count'];

$stmt = $db->prepare("SELECT COUNT(*) as count FROM exam_attempts ea JOIN cbt_exams e ON ea.exam_id = e.id WHERE e.teacher_id = ? AND ea.status = 'completed'");
$stmt->execute([$teacherId]);
$stats['attempts'] = $stmt->fetch()['count'];

// Recent exams
$stmt = $db->prepare("SELECT e.*, s.subject_name, c.class_name, ses.session_name, t.term_name,
                       (SELECT COUNT(*) FROM cbt_questions WHERE exam_id = e.id) as question_count
                       FROM cbt_exams e 
                       JOIN subjects s ON e.subject_id = s.id 
                       JOIN classes c ON e.class_id = c.id 
                       JOIN sessions ses ON e.session_id = ses.id 
                       JOIN terms t ON e.term_id = t.id 
                       WHERE e.teacher_id = ? 
                       ORDER BY e.created_at DESC LIMIT 5");
$stmt->execute([$teacherId]);
$recentExams = $stmt->fetchAll();

// Teacher assignments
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
    <title>Teacher Dashboard - <?php echo SITE_NAME; ?></title>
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
                <a href="dashboard.php" class="menu-item active"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="my-exams.php" class="menu-item"><i class="fas fa-file-alt"></i><span>My Exams</span></a>
                <a href="create-exam.php" class="menu-item"><i class="fas fa-plus-circle"></i><span>Create Exam</span></a>
                <a href="questions.php" class="menu-item"><i class="fas fa-question-circle"></i><span>Question Bank</span></a>
                <a href="results.php" class="menu-item"><i class="fas fa-chart-bar"></i><span>Exam Results</span></a>
                <a href="assignments.php" class="menu-item"><i class="fas fa-tasks"></i><span>My Assignments</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Dashboard</span></div>
                </div>
                <div class="header-right">
                    <div class="header-user">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=0f766e&color=fff" alt="Profile">
                        <span style="font-weight: 600;"><?php echo sanitize($_SESSION['first_name']); ?></span>
                    </div>
                </div>
            </header>
            
            <div class="page-content">
                <?php $flash = getFlash(); if ($flash): ?>
                    <div class="alert alert-<?php echo $flash['type']; ?>">
                        <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'info-circle'; ?>"></i>
                        <?php echo sanitize($flash['message']); ?>
                    </div>
                <?php endif; ?>
                
                <div class="page-header">
                    <div class="page-title">
                        <h2>Teacher Dashboard</h2>
                        <p>Welcome back! Manage your exams and track student performance.</p>
                    </div>
                    <a href="create-exam.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create New Exam</a>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-file-alt"></i></div>
                        <div class="stat-value"><?php echo number_format($stats['total_exams']); ?></div>
                        <div class="stat-label">Total Exams</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-value"><?php echo number_format($stats['published']); ?></div>
                        <div class="stat-label">Published</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange"><i class="fas fa-check-double"></i></div>
                        <div class="stat-value"><?php echo number_format($stats['completed']); ?></div>
                        <div class="stat-label">Completed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon purple"><i class="fas fa-user-check"></i></div>
                        <div class="stat-value"><?php echo number_format($stats['attempts']); ?></div>
                        <div class="stat-label">Student Attempts</div>
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-file-alt" style="color: var(--primary); margin-right: 8px;"></i>Recent Exams</h3>
                            <a href="my-exams.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr><th>Exam</th><th>Subject</th><th>Class</th><th>Questions</th><th>Status</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentExams as $exam): ?>
                                            <tr>
                                                <td><strong><?php echo sanitize($exam['exam_title']); ?></strong></td>
                                                <td><?php echo sanitize($exam['subject_name']); ?></td>
                                                <td><?php echo sanitize($exam['class_name']); ?></td>
                                                <td><?php echo $exam['question_count']; ?></td>
                                                <td><span class="status-badge status-<?php echo $exam['status']; ?>"><?php echo ucfirst($exam['status']); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-tasks" style="color: var(--success); margin-right: 8px;"></i>My Class Assignments</h3>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr><th>Subject</th><th>Class</th><th>Session</th><th>Term</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($assignments as $assignment): ?>
                                            <tr>
                                                <td><strong><?php echo sanitize($assignment['subject_name']); ?></strong></td>
                                                <td><?php echo sanitize($assignment['class_name']); ?></td>
                                                <td><?php echo sanitize($assignment['session_name']); ?></td>
                                                <td><?php echo sanitize($assignment['term_name']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-rocket" style="color: var(--warning); margin-right: 8px;"></i>Quick Actions</h3></div>
                    <div class="card-body">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                            <a href="create-exam.php" class="btn btn-primary" style="justify-content: flex-start; gap: 12px;">
                                <i class="fas fa-plus-circle" style="font-size: 1.2rem;"></i>
                                <div style="text-align: left;">
                                    <div style="font-weight: 700;">Create Exam</div>
                                    <div style="font-size: 0.8rem; opacity: 0.9;">Set up a new CBT</div>
                                </div>
                            </a>
                            <a href="questions.php" class="btn btn-success" style="justify-content: flex-start; gap: 12px;">
                                <i class="fas fa-question-circle" style="font-size: 1.2rem;"></i>
                                <div style="text-align: left;">
                                    <div style="font-weight: 700;">Question Bank</div>
                                    <div style="font-size: 0.8rem; opacity: 0.9;">Manage questions</div>
                                </div>
                            </a>
                            <a href="results.php" class="btn btn-info" style="justify-content: flex-start; gap: 12px;">
                                <i class="fas fa-chart-bar" style="font-size: 1.2rem;"></i>
                                <div style="text-align: left;">
                                    <div style="font-weight: 700;">View Results</div>
                                    <div style="font-size: 0.8rem; opacity: 0.9;">Student performance</div>
                                </div>
                            </a>
                            <a href="my-exams.php" class="btn btn-warning" style="justify-content: flex-start; gap: 12px;">
                                <i class="fas fa-list" style="font-size: 1.2rem;"></i>
                                <div style="text-align: left;">
                                    <div style="font-weight: 700;">My Exams</div>
                                    <div style="font-size: 0.8rem; opacity: 0.9;">All your exams</div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
</body>
</html>
