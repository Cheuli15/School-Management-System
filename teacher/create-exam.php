<?php
require_once '../includes/config.php';
requireRole('teacher');

$db = getDB();
$error = '';
$success = '';

$teacherId = $_SESSION['user_id'];

// Get teacher's assigned subjects and classes
$assignments = $db->prepare("SELECT ta.*, s.id as subject_id, s.subject_name, c.id as class_id, c.class_name, ses.id as session_id, ses.session_name, t.id as term_id, t.term_name 
                            FROM teacher_assignments ta 
                            JOIN subjects s ON ta.subject_id = s.id 
                            JOIN classes c ON ta.class_id = c.id 
                            JOIN sessions ses ON ta.session_id = ses.id 
                            JOIN terms t ON ta.term_id = t.id 
                            WHERE ta.teacher_id = ? AND s.status = 'active' AND c.status = 'active'");
$assignments->execute([$teacherId]);
$myAssignments = $assignments->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'create_exam') {
        $title = sanitize($_POST['exam_title'] ?? '');
        $subjectId = $_POST['subject_id'] ?? '';
        $classId = $_POST['class_id'] ?? '';
        $sessionId = $_POST['session_id'] ?? '';
        $termId = $_POST['term_id'] ?? '';
        $duration = intval($_POST['duration'] ?? 60);
        $totalMarks = floatval($_POST['total_marks'] ?? 100);
        $passMark = floatval($_POST['pass_mark'] ?? 40);
        $examDate = $_POST['exam_date'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $instructions = sanitize($_POST['instructions'] ?? '');
        $shuffle = isset($_POST['shuffle_questions']) ? 1 : 0;
        $showResult = isset($_POST['show_result']) ? 1 : 0;
        $maxAttempts = intval($_POST['max_attempts'] ?? 1);
        
        if (empty($title) || empty($subjectId) || empty($classId) || empty($sessionId) || empty($termId)) {
            $error = 'All required fields must be filled';
        } else {
            try {
                $examCode = 'EXM' . strtoupper(substr(uniqid(), -6));
                $stmt = $db->prepare("INSERT INTO cbt_exams (exam_title, exam_code, subject_id, class_id, teacher_id, session_id, term_id, duration_minutes, total_marks, pass_mark, exam_date, start_time, end_time, instructions, shuffle_questions, show_result_immediately, max_attempts, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')");
                $stmt->execute([$title, $examCode, $subjectId, $classId, $teacherId, $sessionId, $termId, $duration, $totalMarks, $passMark, $examDate, $startTime, $endTime, $instructions, $shuffle, $showResult, $maxAttempts]);
                $examId = $db->lastInsertId();
                
                logActivity($teacherId, 'Create Exam', "Created exam: $title (ID: $examId)");
                flashMessage('Exam created successfully! Now add questions to it.', 'success');
                redirect('add-questions.php?exam_id=' . $examId);
            } catch (PDOException $e) {
                $error = 'Failed to create exam: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Exam - <?php echo SITE_NAME; ?></title>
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
                <a href="create-exam.php" class="menu-item active"><i class="fas fa-plus-circle"></i><span>Create Exam</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Create Exam</span></div>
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
                        <h2>Create New CBT Exam</h2>
                        <p>Set up a new computer-based test for your students</p>
                    </div>
                    <a href="my-exams.php" class="btn btn-outline" style="color: var(--gray);"><i class="fas fa-arrow-left"></i> Back to Exams</a>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-edit" style="color: var(--primary); margin-right: 8px;"></i>Exam Details</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" data-validate>
                            <input type="hidden" name="action" value="create_exam">
                            
                            <div class="form-group">
                                <label class="form-label required">Exam Title</label>
                                <input type="text" name="exam_title" class="form-control" placeholder="e.g., First Term Mathematics Test" required>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label required">Subject</label>
                                    <select name="subject_id" class="form-control" required>
                                        <option value="">Select Subject</option>
                                        <?php 
                                        $uniqueSubjects = [];
                                        foreach ($myAssignments as $a) {
                                            if (!in_array($a['subject_id'], $uniqueSubjects)) {
                                                $uniqueSubjects[] = $a['subject_id'];
                                                echo '<option value="' . $a['subject_id'] . '">' . sanitize($a['subject_name']) . '</option>';
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label required">Class</label>
                                    <select name="class_id" class="form-control" required>
                                        <option value="">Select Class</option>
                                        <?php 
                                        $uniqueClasses = [];
                                        foreach ($myAssignments as $a) {
                                            if (!in_array($a['class_id'], $uniqueClasses)) {
                                                $uniqueClasses[] = $a['class_id'];
                                                echo '<option value="' . $a['class_id'] . '">' . sanitize($a['class_name']) . '</option>';
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label required">Session</label>
                                    <select name="session_id" class="form-control" required>
                                        <option value="">Select Session</option>
                                        <?php 
                                        $uniqueSessions = [];
                                        foreach ($myAssignments as $a) {
                                            if (!in_array($a['session_id'], $uniqueSessions)) {
                                                $uniqueSessions[] = $a['session_id'];
                                                echo '<option value="' . $a['session_id'] . '">' . sanitize($a['session_name']) . '</option>';
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label required">Term</label>
                                    <select name="term_id" class="form-control" required>
                                        <option value="">Select Term</option>
                                        <?php 
                                        $uniqueTerms = [];
                                        foreach ($myAssignments as $a) {
                                            $key = $a['term_id'];
                                            if (!in_array($key, $uniqueTerms)) {
                                                $uniqueTerms[] = $key;
                                                echo '<option value="' . $a['term_id'] . '">' . sanitize($a['term_name'] . ' (' . $a['session_name'] . ')') . '</option>';
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            
                            <hr style="margin: 25px 0;">
                            
                            <div style="font-weight: 600; margin-bottom: 15px; color: var(--primary);"><i class="fas fa-cog"></i> Exam Configuration</div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label required">Duration (minutes)</label>
                                    <input type="number" name="duration" class="form-control" value="60" required min="5">
                                </div>
                                <div class="form-group">
                                    <label class="form-label required">Total Marks</label>
                                    <input type="number" name="total_marks" class="form-control" value="100" required min="1" step="0.01">
                                </div>
                                <div class="form-group">
                                    <label class="form-label required">Pass Mark (%)</label>
                                    <input type="number" name="pass_mark" class="form-control" value="40" required min="0" max="100" step="0.01">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Max Attempts</label>
                                    <input type="number" name="max_attempts" class="form-control" value="1" min="1">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Exam Date</label>
                                    <input type="date" name="exam_date" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Start Time</label>
                                    <input type="time" name="start_time" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">End Time</label>
                                    <input type="time" name="end_time" class="form-control">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Instructions</label>
                                <textarea name="instructions" class="form-control" rows="4" placeholder="Enter exam instructions for students...">Answer all questions. Each question carries equal marks. No external materials allowed.</textarea>
                            </div>
                            
                            <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="checkbox" name="shuffle_questions" value="1" style="width: 18px; height: 18px;">
                                    <span>Shuffle questions for each student</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="checkbox" name="show_result" value="1" checked style="width: 18px; height: 18px;">
                                    <span>Show result immediately after exam</span>
                                </label>
                            </div>
                            
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Create & Add Questions</button>
                                <a href="my-exams.php" class="btn btn-outline" style="color: var(--gray);">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
</body>
</html>
