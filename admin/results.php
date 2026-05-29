<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();

// Fetch all results with details
$results = $db->query("SELECT r.*, u.first_name, u.last_name, u.user_id, e.exam_title, s.subject_name, c.class_name, ses.session_name, t.term_name
                        FROM results r 
                        JOIN users u ON r.student_id = u.id 
                        JOIN cbt_exams e ON r.exam_id = e.id 
                        JOIN subjects s ON r.subject_id = s.id 
                        JOIN classes c ON r.class_id = c.id 
                        JOIN sessions ses ON r.session_id = ses.id 
                        JOIN terms t ON r.term_id = t.id 
                        ORDER BY r.created_at DESC LIMIT 200")->fetchAll();

// Get statistics
$stats = [];
$stmt = $db->query("SELECT COUNT(*) as count FROM results WHERE status = 'pass'");
$stats['passed'] = $stmt->fetch()['count'];
$stmt = $db->query("SELECT COUNT(*) as count FROM results WHERE status = 'fail'");
$stats['failed'] = $stmt->fetch()['count'];
$stmt = $db->query("SELECT AVG(percentage) as avg FROM results");
$stats['average'] = round($stmt->fetch()['avg'] ?? 0, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-school"></i> <?php echo SITE_NAME; ?></h2>
            </div>
            <div class="sidebar-user">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=1e3a8a&color=fff" alt="Profile">
                <h4><?php echo sanitize($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></h4>
                <span>Administrator</span>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="sessions.php" class="menu-item"><i class="fas fa-calendar-alt"></i><span>Sessions & Terms</span></a>
                <a href="classes.php" class="menu-item"><i class="fas fa-chalkboard"></i><span>Classes</span></a>
                <a href="subjects.php" class="menu-item"><i class="fas fa-book"></i><span>Subjects</span></a>
                <a href="teachers.php" class="menu-item"><i class="fas fa-chalkboard-teacher"></i><span>Teachers</span></a>
                <a href="students.php" class="menu-item"><i class="fas fa-user-graduate"></i><span>Students</span></a>
                <a href="enrollments.php" class="menu-item"><i class="fas fa-user-plus"></i><span>Enrollments</span></a>
                <a href="exams.php" class="menu-item"><i class="fas fa-file-alt"></i><span>All Exams</span></a>
                <a href="results.php" class="menu-item active"><i class="fas fa-chart-bar"></i><span>Results</span></a>
                <a href="announcements.php" class="menu-item"><i class="fas fa-bullhorn"></i><span>Announcements</span></a>
                <a href="settings.php" class="menu-item"><i class="fas fa-cog"></i><span>Settings</span></a>
                <a href="../logout.php" class="menu-item" style="color: #ef4444;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar"><i class="fas fa-bars"></i></button>
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Results</span></div>
                </div>
                <div class="header-right">
                    <div class="header-user">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=1e3a8a&color=fff" alt="Profile">
                        <span style="font-weight: 600;"><?php echo sanitize($_SESSION['first_name']); ?></span>
                    </div>
                </div>
            </header>
            
            <div class="page-content">
                <div class="page-header">
                    <div class="page-title">
                        <h2>Exam Results</h2>
                        <p>View and manage all CBT exam results</p>
                    </div>
                    <button class="btn btn-primary" onclick="exportToCSV('resultsTable', 'exam_results.csv')"><i class="fas fa-download"></i> Export CSV</button>
                </div>
                
                <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-value"><?php echo number_format($stats['passed']); ?></div>
                        <div class="stat-label">Passed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
                        <div class="stat-value"><?php echo number_format($stats['failed']); ?></div>
                        <div class="stat-label">Failed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-chart-line"></i></div>
                        <div class="stat-value"><?php echo $stats['average']; ?>%</div>
                        <div class="stat-label">Average Score</div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-bar" style="color: var(--primary); margin-right: 8px;"></i>All Results</h3>
                        <input type="text" id="searchTable" placeholder="Search results..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table" id="resultsTable">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Exam</th>
                                        <th>Subject</th>
                                        <th>Class</th>
                                        <th>Score</th>
                                        <th>%</th>
                                        <th>Grade</th>
                                        <th>Status</th>
                                        <th>Session</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results as $result): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo sanitize($result['first_name'] . ' ' . $result['last_name']); ?></strong>
                                                <div style="font-size: 0.8rem; color: var(--gray);"><?php echo sanitize($result['user_id']); ?></div>
                                            </td>
                                            <td><?php echo sanitize($result['exam_title']); ?></td>
                                            <td><?php echo sanitize($result['subject_name']); ?></td>
                                            <td><?php echo sanitize($result['class_name']); ?></td>
                                            <td><?php echo $result['obtained_marks']; ?>/<?php echo $result['total_marks']; ?></td>
                                            <td>
                                                <strong style="color: <?php echo $result['percentage'] >= 50 ? 'var(--success)' : 'var(--danger)'; ?>"><?php echo $result['percentage']; ?>%</strong>
                                            </td>
                                            <td><span style="font-weight: 700; color: var(--primary);"><?php echo $result['grade']; ?></span></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $result['status']; ?>">
                                                    <?php echo ucfirst($result['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo sanitize($result['session_name'] . ' - ' . $result['term_name']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        searchTable('searchTable', 'resultsTable');
    </script>
</body>
</html>
