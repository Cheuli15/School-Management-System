<?php
require_once '../includes/config.php';
requireRole('student');

$db = getDB();
$studentId = $_SESSION['user_id'];

// Get available exams
$stmt = $db->prepare("SELECT e.*, s.subject_name, c.class_name, u.first_name, u.last_name,
                      (SELECT COUNT(*) FROM cbt_questions WHERE exam_id = e.id) as question_count,
                      (SELECT COUNT(*) FROM exam_attempts WHERE exam_id = e.id AND student_id = ? AND status = 'completed') as my_attempts,
                      (SELECT COUNT(*) FROM exam_attempts WHERE exam_id = e.id AND student_id = ? AND status = 'in_progress') as in_progress
                      FROM cbt_exams e 
                      JOIN subjects s ON e.subject_id = s.id 
                      JOIN classes c ON e.class_id = c.id 
                      JOIN users u ON e.teacher_id = u.id 
                      WHERE e.status = 'published' 
                      AND e.class_id IN (SELECT class_id FROM student_enrollments WHERE student_id = ? AND status = 'active')
                      AND e.session_id IN (SELECT session_id FROM student_enrollments WHERE student_id = ? AND status = 'active')
                      AND e.term_id IN (SELECT term_id FROM student_enrollments WHERE student_id = ? AND status = 'active')
                      ORDER BY e.exam_date DESC");
$stmt->execute([$studentId, $studentId, $studentId, $studentId, $studentId]);
$exams = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Exams - <?php echo SITE_NAME; ?></title>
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
                <a href="exams.php" class="menu-item active"><i class="fas fa-file-alt"></i><span>Available Exams</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Available Exams</span></div>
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
                        <h2>Available Exams</h2>
                        <p>Exams ready for you to take</p>
                    </div>
                </div>
                
                <?php $flash = getFlash(); if ($flash): ?>
                    <div class="alert alert-<?php echo $flash['type']; ?>"><i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'info-circle'; ?>"></i> <?php echo sanitize($flash['message']); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-file-alt" style="color: var(--primary); margin-right: 8px;"></i>Exams</h3>
                        <input type="text" id="searchTable" placeholder="Search exams..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php if (empty($exams)): ?>
                            <div style="text-align: center; padding: 60px; color: var(--gray);">
                                <i class="fas fa-file-alt" style="font-size: 3rem; margin-bottom: 15px;"></i>
                                <p>No exams available at the moment.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table" id="examsTable">
                                    <thead>
                                        <tr><th>Exam</th><th>Subject</th><th>Class</th><th>Teacher</th><th>Questions</th><th>Duration</th><th>Attempts</th><th>Status</th><th>Action</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($exams as $exam): ?>
                                            <tr>
                                                <td><strong><?php echo sanitize($exam['exam_title']); ?></strong></td>
                                                <td><?php echo sanitize($exam['subject_name']); ?></td>
                                                <td><?php echo sanitize($exam['class_name']); ?></td>
                                                <td><?php echo sanitize($exam['first_name'] . ' ' . $exam['last_name']); ?></td>
                                                <td><?php echo $exam['question_count']; ?></td>
                                                <td><?php echo $exam['duration_minutes']; ?> min</td>
                                                <td><?php echo $exam['my_attempts']; ?>/<?php echo $exam['max_attempts']; ?></td>
                                                <td>
                                                    <?php if ($exam['in_progress'] > 0): ?>
                                                        <span class="status-badge status-ongoing">In Progress</span>
                                                    <?php elseif ($exam['my_attempts'] >= $exam['max_attempts']): ?>
                                                        <span class="status-badge status-completed">Completed</span>
                                                    <?php else: ?>
                                                        <span class="status-badge status-published">Ready</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($exam['my_attempts'] >= $exam['max_attempts']): ?>
                                                        <span style="color: var(--gray); font-size: 0.85rem;">No attempts left</span>
                                                    <?php else: ?>
                                                        <a href="take-exam.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-success"><i class="fas fa-play"></i> <?php echo $exam['in_progress'] > 0 ? 'Resume' : 'Start'; ?></a>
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
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        searchTable('searchTable', 'examsTable');
    </script>
</body>
</html>
