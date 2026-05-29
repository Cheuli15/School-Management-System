<?php
require_once '../includes/config.php';
requireRole('teacher');

$db = getDB();
$teacherId = $_SESSION['user_id'];

$exams = $db->prepare("SELECT e.*, s.subject_name, c.class_name, ses.session_name, t.term_name,
                        (SELECT COUNT(*) FROM cbt_questions WHERE exam_id = e.id) as question_count,
                        (SELECT COUNT(*) FROM exam_attempts WHERE exam_id = e.id AND status = 'completed') as attempt_count
                        FROM cbt_exams e 
                        JOIN subjects s ON e.subject_id = s.id 
                        JOIN classes c ON e.class_id = c.id 
                        JOIN sessions ses ON e.session_id = ses.id 
                        JOIN terms t ON e.term_id = t.id 
                        WHERE e.teacher_id = ? 
                        ORDER BY e.created_at DESC");
$exams->execute([$teacherId]);
$myExams = $exams->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Exams - <?php echo SITE_NAME; ?></title>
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
                <a href="my-exams.php" class="menu-item active"><i class="fas fa-file-alt"></i><span>My Exams</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>My Exams</span></div>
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
                        <h2>My Exams</h2>
                        <p>Manage all your CBT exams</p>
                    </div>
                    <a href="create-exam.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create New Exam</a>
                </div>
                
                <?php $flash = getFlash(); if ($flash): ?>
                    <div class="alert alert-<?php echo $flash['type']; ?>"><i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'info-circle'; ?>"></i> <?php echo sanitize($flash['message']); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-file-alt" style="color: var(--primary); margin-right: 8px;"></i>All My Exams</h3>
                        <input type="text" id="searchTable" placeholder="Search exams..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table" id="examsTable">
                                <thead>
                                    <tr><th>Exam</th><th>Subject</th><th>Class</th><th>Questions</th><th>Attempts</th><th>Duration</th><th>Status</th><th>Actions</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($myExams as $exam): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo sanitize($exam['exam_title']); ?></strong>
                                                <div style="font-size: 0.8rem; color: var(--gray);"><?php echo sanitize($exam['exam_code']); ?></div>
                                            </td>
                                            <td><?php echo sanitize($exam['subject_name']); ?></td>
                                            <td><?php echo sanitize($exam['class_name']); ?></td>
                                            <td><?php echo $exam['question_count']; ?></td>
                                            <td><?php echo $exam['attempt_count']; ?></td>
                                            <td><?php echo $exam['duration_minutes']; ?> min</td>
                                            <td><span class="status-badge status-<?php echo $exam['status']; ?>"><?php echo ucfirst($exam['status']); ?></span></td>
                                            <td>
                                                <div class="action-btns">
                                                    <a href="add-questions.php?exam_id=<?php echo $exam['id']; ?>" class="btn-icon btn-edit" title="Edit Questions"><i class="fas fa-question-circle"></i></a>
                                                    <a href="view-results.php?exam_id=<?php echo $exam['id']; ?>" class="btn-icon btn-view" title="View Results"><i class="fas fa-chart-bar"></i></a>
                                                </div>
                                            </td>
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
        searchTable('searchTable', 'examsTable');
    </script>
</body>
</html>
