<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();

// Get statistics
$stats = [];

// Total students
$stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
$stats['students'] = $stmt->fetch()['count'];

// Total teachers
$stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'");
$stats['teachers'] = $stmt->fetch()['count'];

// Total classes
$stmt = $db->query("SELECT COUNT(*) as count FROM classes WHERE status = 'active'");
$stats['classes'] = $stmt->fetch()['count'];

// Total exams
$stmt = $db->query("SELECT COUNT(*) as count FROM cbt_exams");
$stats['exams'] = $stmt->fetch()['count'];

// Total subjects
$stmt = $db->query("SELECT COUNT(*) as count FROM subjects WHERE status = 'active'");
$stats['subjects'] = $stmt->fetch()['count'];

// Active sessions
$stmt = $db->query("SELECT COUNT(*) as count FROM sessions WHERE status = 'active'");
$stats['sessions'] = $stmt->fetch()['count'];

// Recent exams
$stmt = $db->query("SELECT e.*, s.subject_name, c.class_name, u.first_name, u.last_name 
                     FROM cbt_exams e 
                     JOIN subjects s ON e.subject_id = s.id 
                     JOIN classes c ON e.class_id = c.id 
                     JOIN users u ON e.teacher_id = u.id 
                     ORDER BY e.created_at DESC LIMIT 5");
$recentExams = $stmt->fetchAll();

// Recent students
$stmt = $db->query("SELECT * FROM users WHERE role = 'student' ORDER BY created_at DESC LIMIT 5");
$recentStudents = $stmt->fetchAll();

// Recent activity
$stmt = $db->query("SELECT a.*, u.first_name, u.last_name, u.role 
                     FROM activity_logs a 
                     LEFT JOIN users u ON a.user_id = u.id 
                     ORDER BY a.created_at DESC LIMIT 8");
$activities = $stmt->fetchAll();

// Exam statistics by status
$stmt = $db->query("SELECT status, COUNT(*) as count FROM cbt_exams GROUP BY status");
$examStats = $stmt->fetchAll();

// Get current session and term
$currentSession = getSetting('current_session');
$currentTerm = getSetting('current_term');

$currentSessionName = '';
$currentTermName = '';

if ($currentSession) {
    $stmt = $db->prepare("SELECT session_name FROM sessions WHERE id = ?");
    $stmt->execute([$currentSession]);
    $result = $stmt->fetch();
    if ($result) $currentSessionName = $result['session_name'];
}

if ($currentTerm) {
    $stmt = $db->prepare("SELECT t.term_name, s.session_name FROM terms t JOIN sessions s ON t.session_id = s.id WHERE t.id = ?");
    $stmt->execute([$currentTerm]);
    $result = $stmt->fetch();
    if ($result) {
        $currentTermName = $result['term_name'] . ' (' . $result['session_name'] . ')';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-school"></i> <?php echo SITE_NAME; ?></h2>
                <p>Administration Portal</p>
            </div>
            
            <div class="sidebar-user">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=1e3a8a&color=fff" alt="Profile">
                <h4><?php echo sanitize($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></h4>
                <span>Administrator</span>
            </div>
            
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                
                <div class="menu-divider"></div>
                <div class="menu-title">Management</div>
                
                <a href="sessions.php" class="menu-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Sessions & Terms</span>
                </a>
                <a href="classes.php" class="menu-item">
                    <i class="fas fa-chalkboard"></i>
                    <span>Classes</span>
                </a>
                <a href="subjects.php" class="menu-item">
                    <i class="fas fa-book"></i>
                    <span>Subjects</span>
                </a>
                
                <div class="menu-divider"></div>
                <div class="menu-title">Users</div>
                
                <a href="teachers.php" class="menu-item">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Teachers</span>
                </a>
                <a href="students.php" class="menu-item">
                    <i class="fas fa-user-graduate"></i>
                    <span>Students</span>
                </a>
                <a href="enrollments.php" class="menu-item">
                    <i class="fas fa-user-plus"></i>
                    <span>Enrollments</span>
                </a>
                
                <div class="menu-divider"></div>
                <div class="menu-title">CBT Exam</div>
                
                <a href="exams.php" class="menu-item">
                    <i class="fas fa-file-alt"></i>
                    <span>All Exams</span>
                </a>
                <a href="results.php" class="menu-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Results</span>
                </a>
                
                <div class="menu-divider"></div>
                <div class="menu-title">System</div>
                
                <a href="announcements.php" class="menu-item">
                    <i class="fas fa-bullhorn"></i>
                    <span>Announcements</span>
                </a>
                <a href="settings.php" class="menu-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="activity-logs.php" class="menu-item">
                    <i class="fas fa-history"></i>
                    <span>Activity Logs</span>
                </a>
                
                <div class="menu-divider"></div>
                
                <a href="../logout.php" class="menu-item" style="color: #ef4444;">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="breadcrumb">
                        <span>Home</span>
                        <i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i>
                        <span>Dashboard</span>
                    </div>
                </div>
                
                <div class="header-right">
                    <div class="header-icon">
                        <i class="fas fa-bell"></i>
                        <span class="badge">3</span>
                    </div>
                    <div class="header-user">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=1e3a8a&color=fff" alt="Profile">
                        <span style="font-weight: 600; font-size: 0.9rem;"><?php echo sanitize($_SESSION['first_name']); ?></span>
                    </div>
                </div>
            </header>
            
            <!-- Page Content -->
            <div class="page-content">
                <?php $flash = getFlash(); if ($flash): ?>
                    <div class="alert alert-<?php echo $flash['type']; ?>">
                        <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'info-circle'; ?>"></i>
                        <?php echo sanitize($flash['message']); ?>
                    </div>
                <?php endif; ?>
                
                <div class="page-header">
                    <div class="page-title">
                        <h2>Dashboard Overview</h2>
                        <p>Welcome back! Here's what's happening in your school.</p>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <?php if ($currentTermName): ?>
                            <span class="status-badge status-published">
                                <i class="fas fa-calendar"></i> <?php echo sanitize($currentTermName); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($stats['students']); ?></div>
                        <div class="stat-label">Total Students</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon green">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($stats['teachers']); ?></div>
                        <div class="stat-label">Total Teachers</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon purple">
                            <i class="fas fa-chalkboard"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($stats['classes']); ?></div>
                        <div class="stat-label">Active Classes</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon orange">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($stats['subjects']); ?></div>
                        <div class="stat-label">Subjects</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon teal">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($stats['exams']); ?></div>
                        <div class="stat-label">CBT Exams</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon red">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($stats['sessions']); ?></div>
                        <div class="stat-label">Active Sessions</div>
                    </div>
                </div>
                
                <div class="grid-2">
                    <!-- Recent Exams -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-file-alt" style="color: var(--primary); margin-right: 8px;"></i>Recent CBT Exams</h3>
                            <a href="exams.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Exam Title</th>
                                            <th>Subject</th>
                                            <th>Class</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentExams as $exam): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo sanitize($exam['exam_title']); ?></strong>
                                                    <div style="font-size: 0.8rem; color: var(--gray);">By <?php echo sanitize($exam['first_name'] . ' ' . $exam['last_name']); ?></div>
                                                </td>
                                                <td><?php echo sanitize($exam['subject_name']); ?></td>
                                                <td><?php echo sanitize($exam['class_name']); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $exam['status']; ?>">
                                                        <?php echo ucfirst($exam['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Students -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-user-graduate" style="color: var(--success); margin-right: 8px;"></i>Recent Students</h3>
                            <a href="students.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>ID</th>
                                            <th>Email</th>
                                            <th>Joined</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentStudents as $student): ?>
                                            <tr>
                                                <td>
                                                    <div style="display: flex; align-items: center; gap: 10px;">
                                                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($student['first_name'] . '+' . $student['last_name']); ?>&background=059669&color=fff&size=32" alt="" style="border-radius: 50%;">
                                                        <span><?php echo sanitize($student['first_name'] . ' ' . $student['last_name']); ?></span>
                                                    </div>
                                                </td>
                                                <td><?php echo sanitize($student['user_id']); ?></td>
                                                <td><?php echo sanitize($student['email']); ?></td>
                                                <td><?php echo timeAgo($student['created_at']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Activity Logs -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-history" style="color: var(--warning); margin-right: 8px;"></i>Recent Activity</h3>
                        <a href="activity-logs.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <?php foreach ($activities as $activity): ?>
                                <div style="display: flex; align-items: center; gap: 15px; padding: 12px; background: #f8fafc; border-radius: var(--radius-md);">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: 
                                        <?php echo $activity['role'] === 'admin' ? '#dbeafe' : ($activity['role'] === 'teacher' ? '#d1fae5' : '#fef3c7'); ?>;
                                        color: 
                                        <?php echo $activity['role'] === 'admin' ? 'var(--primary)' : ($activity['role'] === 'teacher' ? 'var(--success)' : 'var(--warning)'); ?>;
                                        display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-<?php echo strpos($activity['action'], 'Login') !== false ? 'sign-in-alt' : (strpos($activity['action'], 'Create') !== false ? 'plus' : (strpos($activity['action'], 'Delete') !== false ? 'trash' : 'edit')); ?>"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <div style="font-weight: 600; font-size: 0.9rem;">
                                            <?php echo sanitize($activity['first_name'] . ' ' . $activity['last_name'] ?? 'System'); ?>
                                            <span style="font-weight: 400; color: var(--gray);">- <?php echo sanitize($activity['action']); ?></span>
                                        </div>
                                        <div style="font-size: 0.8rem; color: var(--gray);">
                                            <?php echo sanitize($activity['description']); ?> - <?php echo timeAgo($activity['created_at']); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
</body>
</html>
