<?php
require_once '../includes/config.php';
requireRole('teacher');

$db = getDB();
$teacherId = $_SESSION['user_id'];

$examId = $_GET['exam_id'] ?? '';

if (!$examId) {
    flashMessage('No exam selected', 'error');
    redirect('results.php');
}

// Verify exam belongs to teacher
$stmt = $db->prepare("SELECT e.*, s.subject_name, c.class_name, ses.session_name, t.term_name FROM cbt_exams e JOIN subjects s ON e.subject_id = s.id JOIN classes c ON e.class_id = c.id JOIN sessions ses ON e.session_id = ses.id JOIN terms t ON e.term_id = t.id WHERE e.id = ? AND e.teacher_id = ?");
$stmt->execute([$examId, $teacherId]);
$exam = $stmt->fetch();

if (!$exam) {
    flashMessage('Exam not found or access denied', 'error');
    redirect('results.php');
}

// Get results for this exam
$stmt = $db->prepare("SELECT r.*, u.first_name, u.last_name, u.user_id, u.email, ea.time_taken_seconds 
                      FROM results r 
                      JOIN users u ON r.student_id = u.id 
                      LEFT JOIN exam_attempts ea ON r.student_id = ea.student_id AND r.exam_id = ea.exam_id AND ea.status = 'completed'
                      WHERE r.exam_id = ? 
                      ORDER BY r.percentage DESC");
$stmt->execute([$examId]);
$results = $stmt->fetchAll();

$passed = count(array_filter($results, fn($r) => $r['status'] === 'pass'));
$failed = count(array_filter($results, fn($r) => $r['status'] === 'fail'));
$avgPercentage = count($results) > 0 ? round(array_sum(array_column($results, 'percentage')) / count($results), 2) : 0;
$highest = count($results) > 0 ? max(array_column($results, 'percentage')) : 0;
$lowest = count($results) > 0 ? min(array_column($results, 'percentage')) : 0;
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Exam Results</span></div>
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
                        <h2><?php echo sanitize($exam['exam_title']); ?></h2>
                        <p><?php echo sanitize($exam['subject_name'] . ' | ' . $exam['class_name'] . ' | ' . $exam['session_name'] . ' - ' . $exam['term_name']); ?></p>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <a href="my-exams.php" class="btn btn-outline" style="color: var(--gray);"><i class="fas fa-arrow-left"></i> Back</a>
                        <button class="btn btn-primary" onclick="exportToCSV('resultsTable', '<?php echo sanitize($exam['exam_title']); ?>_results.csv')"><i class="fas fa-download"></i> Export</button>
                    </div>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                        <div class="stat-value"><?php echo count($results); ?></div>
                        <div class="stat-label">Students</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-value"><?php echo $passed; ?></div>
                        <div class="stat-label">Passed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
                        <div class="stat-value"><?php echo $failed; ?></div>
                        <div class="stat-label">Failed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon purple"><i class="fas fa-chart-line"></i></div>
                        <div class="stat-value"><?php echo $avgPercentage; ?>%</div>
                        <div class="stat-label">Average</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange"><i class="fas fa-arrow-up"></i></div>
                        <div class="stat-value"><?php echo $highest; ?>%</div>
                        <div class="stat-label">Highest</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon teal"><i class="fas fa-arrow-down"></i></div>
                        <div class="stat-value"><?php echo $lowest; ?>%</div>
                        <div class="stat-label">Lowest</div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-list" style="color: var(--primary); margin-right: 8px;"></i>Student Results</h3>
                        <input type="text" id="searchTable" placeholder="Search students..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php if (empty($results)): ?>
                            <div style="text-align: center; padding: 60px; color: var(--gray);">
                                <i class="fas fa-chart-bar" style="font-size: 3rem; margin-bottom: 15px;"></i>
                                <p>No results yet. Students haven't taken this exam.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table" id="resultsTable">
                                    <thead>
                                        <tr><th>#</th><th>Student</th><th>Score</th><th>%</th><th>Grade</th><th>Status</th><th>Time Taken</th><th>Date</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($results as $i => $r): ?>
                                            <tr>
                                                <td><?php echo $i + 1; ?></td>
                                                <td>
                                                    <strong><?php echo sanitize($r['first_name'] . ' ' . $r['last_name']); ?></strong>
                                                    <div style="font-size: 0.8rem; color: var(--gray);"><?php echo sanitize($r['user_id']); ?></div>
                                                </td>
                                                <td><?php echo $r['obtained_marks']; ?>/<?php echo $r['total_marks']; ?></td>
                                                <td><strong style="color: <?php echo $r['percentage'] >= 50 ? 'var(--success)' : 'var(--danger)'; ?>"><?php echo $r['percentage']; ?>%</strong></td>
                                                <td><span style="font-weight: 700; color: var(--primary);"><?php echo $r['grade']; ?></span></td>
                                                <td><span class="status-badge status-<?php echo $r['status']; ?>"><?php echo ucfirst($r['status']); ?></span></td>
                                                <td><?php echo $r['time_taken_seconds'] ? floor($r['time_taken_seconds'] / 60) . ' min' : '-'; ?></td>
                                                <td><?php echo formatDate($r['created_at'], 'M d, Y'); ?></td>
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
    <script>
        searchTable('searchTable', 'resultsTable');
    </script>
</body>
</html>
