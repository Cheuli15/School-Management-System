<?php
require_once '../includes/config.php';
requireRole('student');

$db = getDB();
$studentId = $_SESSION['user_id'];

// Get student's active enrollments
$stmt = $db->prepare("SELECT se.*, c.class_name, s.session_name, t.term_name 
                      FROM student_enrollments se 
                      JOIN classes c ON se.class_id = c.id 
                      JOIN sessions s ON se.session_id = s.id 
                      JOIN terms t ON se.term_id = t.id 
                      WHERE se.student_id = ? AND se.status = 'active'
                      ORDER BY se.created_at DESC");
$stmt->execute([$studentId]);
$enrollments = $stmt->fetchAll();

// Get available exams for student's classes
$availableExams = [];
if (!empty($enrollments)) {
    $classIds = array_column($enrollments, 'class_id');
    $sessionIds = array_column($enrollments, 'session_id');
    $termIds = array_column($enrollments, 'term_id');
    
    $placeholders = implode(',', array_fill(0, count($classIds), '?'));
    $sql = "SELECT e.*, s.subject_name, c.class_name, u.first_name, u.last_name,
            (SELECT COUNT(*) FROM cbt_questions WHERE exam_id = e.id) as question_count,
            (SELECT COUNT(*) FROM exam_attempts WHERE exam_id = e.id AND student_id = ? AND status = 'completed') as my_attempts
            FROM cbt_exams e 
            JOIN subjects s ON e.subject_id = s.id 
            JOIN classes c ON e.class_id = c.id 
            JOIN users u ON e.teacher_id = u.id 
            WHERE e.status = 'published' 
            AND e.class_id IN ($placeholders)
            AND e.session_id IN (" . implode(',', array_fill(0, count($sessionIds), '?')) . ")
            AND e.term_id IN (" . implode(',', array_fill(0, count($termIds), '?')) . ")
            ORDER BY e.exam_date DESC";
    
    $params = array_merge([$studentId], $classIds, $sessionIds, $termIds);
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $availableExams = $stmt->fetchAll();
}

// Get my completed attempts
$stmt = $db->prepare("SELECT ea.*, e.exam_title, s.subject_name, e.total_marks, e.pass_mark
                      FROM exam_attempts ea 
                      JOIN cbt_exams e ON ea.exam_id = e.id 
                      JOIN subjects s ON e.subject_id = s.id 
                      WHERE ea.student_id = ? AND ea.status = 'completed'
                      ORDER BY ea.end_time DESC LIMIT 5");
$stmt->execute([$studentId]);
$myAttempts = $stmt->fetchAll();

// Get announcements
$announcements = $db->query("SELECT * FROM announcements WHERE audience IN ('all', 'students') AND status = 'active' ORDER BY created_at DESC LIMIT 3")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - <?php echo SITE_NAME; ?></title>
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
                <a href="dashboard.php" class="menu-item active"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="exams.php" class="menu-item"><i class="fas fa-file-alt"></i><span>Available Exams</span></a>
                <a href="my-results.php" class="menu-item"><i class="fas fa-chart-bar"></i><span>My Results</span></a>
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
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=059669&color=fff" alt="Profile">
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
                        <h2>Student Dashboard</h2>
                        <p>Welcome back! Here are your exams and results.</p>
                    </div>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-file-alt"></i></div>
                        <div class="stat-value"><?php echo count($availableExams); ?></div>
                        <div class="stat-label">Available Exams</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-value"><?php echo count($myAttempts); ?></div>
                        <div class="stat-label">Completed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange"><i class="fas fa-chalkboard"></i></div>
                        <div class="stat-value"><?php echo count($enrollments); ?></div>
                        <div class="stat-label">My Classes</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon purple"><i class="fas fa-star"></i></div>
                        <div class="stat-value">
                            <?php 
                            $avg = count($myAttempts) > 0 ? round(array_sum(array_column($myAttempts, 'percentage')) / count($myAttempts), 1) : 0;
                            echo $avg . '%';
                            ?>
                        </div>
                        <div class="stat-label">Average Score</div>
                    </div>
                </div>
                
                <!-- Announcements -->
                <?php if (!empty($announcements)): ?>
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-bullhorn" style="color: var(--warning); margin-right: 8px;"></i>Announcements</h3></div>
                    <div class="card-body">
                        <?php foreach ($announcements as $ann): ?>
                            <div style="padding: 12px; background: #f8fafc; border-radius: 8px; margin-bottom: 10px;">
                                <strong style="color: var(--primary);"><?php echo sanitize($ann['title']); ?></strong>
                                <p style="margin: 5px 0 0; font-size: 0.9rem; color: var(--gray);"><?php echo nl2br(sanitize($ann['content'])); ?></p>
                                <small style="color: var(--gray);"><?php echo timeAgo($ann['created_at']); ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="grid-2">
                    <!-- Available Exams -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-file-alt" style="color: var(--primary); margin-right: 8px;"></i>Available Exams</h3>
                            <a href="exams.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <?php if (empty($availableExams)): ?>
                                <div style="text-align: center; padding: 40px; color: var(--gray);">
                                    <i class="fas fa-file-alt" style="font-size: 3rem; margin-bottom: 15px;"></i>
                                    <p>No exams available at the moment.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr><th>Exam</th><th>Subject</th><th>Questions</th><th>Duration</th><th>Action</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (array_slice($availableExams, 0, 5) as $exam): ?>
                                                <tr>
                                                    <td><strong><?php echo sanitize($exam['exam_title']); ?></strong></td>
                                                    <td><?php echo sanitize($exam['subject_name']); ?></td>
                                                    <td><?php echo $exam['question_count']; ?></td>
                                                    <td><?php echo $exam['duration_minutes']; ?> min</td>
                                                    <td>
                                                        <?php if ($exam['my_attempts'] >= $exam['max_attempts']): ?>
                                                            <span class="status-badge status-completed">Completed</span>
                                                        <?php else: ?>
                                                            <a href="take-exam.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-success"><i class="fas fa-play"></i> Take Exam</a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Recent Results -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-chart-bar" style="color: var(--success); margin-right: 8px;"></i>Recent Results</h3>
                            <a href="my-results.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <?php if (empty($myAttempts)): ?>
                                <div style="text-align: center; padding: 40px; color: var(--gray);">
                                    <i class="fas fa-chart-bar" style="font-size: 3rem; margin-bottom: 15px;"></i>
                                    <p>No completed exams yet. Take an exam to see results!</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr><th>Exam</th><th>Subject</th><th>Score</th><th>Grade</th><th>Date</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($myAttempts as $attempt): ?>
                                                <tr>
                                                    <td><strong><?php echo sanitize($attempt['exam_title']); ?></strong></td>
                                                    <td><?php echo sanitize($attempt['subject_name']); ?></td>
                                                    <td>
                                                        <strong style="color: <?php echo $attempt['percentage'] >= 50 ? 'var(--success)' : 'var(--danger)'; ?>">
                                                            <?php echo $attempt['total_score']; ?>/<?php echo $attempt['total_marks']; ?>
                                                        </strong>
                                                    </td>
                                                    <td><span style="font-weight: 700; color: var(--primary);"><?php echo $attempt['grade']; ?></span></td>
                                                    <td><?php echo timeAgo($attempt['end_time']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
</body>
</html>
