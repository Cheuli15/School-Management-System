<?php
require_once '../includes/config.php';
requireRole('teacher');

$db = getDB();
$teacherId = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT r.*, u.first_name, u.last_name, u.user_id, e.exam_title, e.total_marks as exam_total, s.subject_name, c.class_name
                        FROM results r 
                        JOIN users u ON r.student_id = u.id 
                        JOIN cbt_exams e ON r.exam_id = e.id 
                        JOIN subjects s ON r.subject_id = s.id 
                        JOIN classes c ON r.class_id = c.id 
                        WHERE e.teacher_id = ? 
                        ORDER BY r.created_at DESC");
$stmt->execute([$teacherId]);
$results = $stmt->fetchAll();

// Stats
$passed = array_filter($results, fn($r) => $r['status'] === 'pass');
$failed = array_filter($results, fn($r) => $r['status'] === 'fail');
$avgPercentage = count($results) > 0 ? round(array_sum(array_column($results, 'percentage')) / count($results), 2) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Results - <?php echo SITE_NAME; ?></title>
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
                <a href="results.php" class="menu-item active"><i class="fas fa-chart-bar"></i><span>Exam Results</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Results</span></div>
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
                        <h2>Exam Results</h2>
                        <p>View student performance on your exams</p>
                    </div>
                    <button class="btn btn-primary" onclick="exportToCSV('resultsTable', 'my_exam_results.csv')"><i class="fas fa-download"></i> Export CSV</button>
                </div>
                
                <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-value"><?php echo count($passed); ?></div>
                        <div class="stat-label">Passed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
                        <div class="stat-value"><?php echo count($failed); ?></div>
                        <div class="stat-label">Failed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-chart-line"></i></div>
                        <div class="stat-value"><?php echo $avgPercentage; ?>%</div>
                        <div class="stat-label">Average Score</div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-bar" style="color: var(--primary); margin-right: 8px;"></i>Student Results</h3>
                        <input type="text" id="searchTable" placeholder="Search results..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table" id="resultsTable">
                                <thead>
                                    <tr><th>Student</th><th>Exam</th><th>Subject</th><th>Class</th><th>Score</th><th>%</th><th>Grade</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results as $r): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo sanitize($r['first_name'] . ' ' . $r['last_name']); ?></strong>
                                                <div style="font-size: 0.8rem; color: var(--gray);"><?php echo sanitize($r['user_id']); ?></div>
                                            </td>
                                            <td><?php echo sanitize($r['exam_title']); ?></td>
                                            <td><?php echo sanitize($r['subject_name']); ?></td>
                                            <td><?php echo sanitize($r['class_name']); ?></td>
                                            <td><?php echo $r['obtained_marks']; ?>/<?php echo $r['exam_total']; ?></td>
                                            <td><strong style="color: <?php echo $r['percentage'] >= 50 ? 'var(--success)' : 'var(--danger)'; ?>"><?php echo $r['percentage']; ?>%</strong></td>
                                            <td><span style="font-weight: 700; color: var(--primary);"><?php echo $r['grade']; ?></span></td>
                                            <td><span class="status-badge status-<?php echo $r['status']; ?>"><?php echo ucfirst($r['status']); ?></span></td>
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
