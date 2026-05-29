<?php
require_once '../includes/config.php';
requireRole('student');

$db = getDB();
$studentId = $_SESSION['user_id'];

// Get my results
$stmt = $db->prepare("SELECT r.*, e.exam_title, s.subject_name, c.class_name, ses.session_name, t.term_name, e.duration_minutes
                      FROM results r 
                      JOIN cbt_exams e ON r.exam_id = e.id 
                      JOIN subjects s ON r.subject_id = s.id 
                      JOIN classes c ON r.class_id = c.id 
                      JOIN sessions ses ON r.session_id = ses.id 
                      JOIN terms t ON r.term_id = t.id 
                      WHERE r.student_id = ? 
                      ORDER BY r.created_at DESC");
$stmt->execute([$studentId]);
$results = $stmt->fetchAll();

// Get attempts for additional details
$stmt = $db->prepare("SELECT ea.*, e.exam_title, s.subject_name 
                        FROM exam_attempts ea 
                        JOIN cbt_exams e ON ea.exam_id = e.id 
                        JOIN subjects s ON e.subject_id = s.id 
                        WHERE ea.student_id = ? AND ea.status = 'completed'
                        ORDER BY ea.end_time DESC");
$stmt->execute([$studentId]);
$attempts = $stmt->fetchAll();

// Stats
$passed = count(array_filter($results, fn($r) => $r['status'] === 'pass'));
$failed = count(array_filter($results, fn($r) => $r['status'] === 'fail'));
$avgPercentage = count($results) > 0 ? round(array_sum(array_column($results, 'percentage')) / count($results), 2) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results - <?php echo SITE_NAME; ?></title>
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
                <a href="my-results.php" class="menu-item active"><i class="fas fa-chart-bar"></i><span>My Results</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>My Results</span></div>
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
                    <div class="page-title">
                        <h2>My Exam Results</h2>
                        <p>View your performance across all exams</p>
                    </div>
                </div>
                
                <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr);">
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-file-alt"></i></div>
                        <div class="stat-value"><?php echo count($results); ?></div>
                        <div class="stat-label">Total Exams</div>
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
                        <div class="stat-icon purple"><i class="fas fa-star"></i></div>
                        <div class="stat-value"><?php echo $avgPercentage; ?>%</div>
                        <div class="stat-label">Average Score</div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-bar" style="color: var(--primary); margin-right: 8px;"></i>Result History</h3>
                        <input type="text" id="searchTable" placeholder="Search results..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php if (empty($results)): ?>
                            <div style="text-align: center; padding: 60px; color: var(--gray);">
                                <i class="fas fa-chart-bar" style="font-size: 3rem; margin-bottom: 15px;"></i>
                                <p>No results available yet. Take an exam to see your results!</p>
                                <a href="exams.php" class="btn btn-primary" style="margin-top: 15px;"><i class="fas fa-play"></i> View Available Exams</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table" id="resultsTable">
                                    <thead>
                                        <tr><th>Exam</th><th>Subject</th><th>Class</th><th>Score</th><th>Percentage</th><th>Grade</th><th>Status</th><th>Session</th><th>Date</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($results as $r): ?>
                                            <tr>
                                                <td><strong><?php echo sanitize($r['exam_title']); ?></strong></td>
                                                <td><?php echo sanitize($r['subject_name']); ?></td>
                                                <td><?php echo sanitize($r['class_name']); ?></td>
                                                <td><?php echo $r['obtained_marks']; ?>/<?php echo $r['total_marks']; ?></td>
                                                <td>
                                                    <div style="display: flex; align-items: center; gap: 10px;">
                                                        <div style="width: 60px; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
                                                            <div style="width: <?php echo min(100, $r['percentage']); ?>%; height: 100%; background: <?php echo $r['percentage'] >= 50 ? 'var(--success)' : 'var(--danger)'; ?>; border-radius: 4px;"></div>
                                                        </div>
                                                        <strong style="color: <?php echo $r['percentage'] >= 50 ? 'var(--success)' : 'var(--danger)'; ?>"><?php echo $r['percentage']; ?>%</strong>
                                                    </div>
                                                </td>
                                                <td><span style="font-weight: 700; font-size: 1.1rem; color: var(--primary);"><?php echo $r['grade']; ?></span></td>
                                                <td><span class="status-badge status-<?php echo $r['status']; ?>"><?php echo ucfirst($r['status']); ?></span></td>
                                                <td><?php echo sanitize($r['session_name'] . ' - ' . $r['term_name']); ?></td>
                                                <td><?php echo formatDate($r['created_at'], 'M d, Y'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!empty($attempts)): ?>
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-history" style="color: var(--warning); margin-right: 8px;"></i>Attempt History</h3></div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Exam</th><th>Subject</th><th>Score</th><th>Percentage</th><th>Grade</th><th>Time Taken</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attempts as $a): ?>
                                        <tr>
                                            <td><strong><?php echo sanitize($a['exam_title']); ?></strong></td>
                                            <td><?php echo sanitize($a['subject_name']); ?></td>
                                            <td><?php echo $a['total_score']; ?></td>
                                            <td><strong style="color: <?php echo $a['percentage'] >= 50 ? 'var(--success)' : 'var(--danger)'; ?>"><?php echo $a['percentage']; ?>%</strong></td>
                                            <td><strong><?php echo $a['grade']; ?></strong></td>
                                            <td><?php echo floor($a['time_taken_seconds'] / 60); ?> min <?php echo $a['time_taken_seconds'] % 60; ?> sec</td>
                                            <td><?php echo formatDate($a['end_time'], 'M d, Y H:i'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        searchTable('searchTable', 'resultsTable');
    </script>
</body>
</html>
