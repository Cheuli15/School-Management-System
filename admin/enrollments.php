<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'enroll_student':
                $studentId = $_POST['student_id'] ?? '';
                $classId = $_POST['class_id'] ?? '';
                $sessionId = $_POST['session_id'] ?? '';
                $termId = $_POST['term_id'] ?? '';
                
                if (empty($studentId) || empty($classId) || empty($sessionId) || empty($termId)) {
                    $error = 'All fields are required';
                } else {
                    try {
                        $rollNumber = generateID('');
                        $stmt = $db->prepare("INSERT INTO student_enrollments (student_id, class_id, session_id, term_id, roll_number) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$studentId, $classId, $sessionId, $termId, $rollNumber]);
                        logActivity($_SESSION['user_id'], 'Enroll Student', "Enrolled student ID: $studentId to class ID: $classId");
                        $success = 'Student enrolled successfully';
                    } catch (PDOException $e) {
                        $error = 'Student already enrolled in this class/session/term';
                    }
                }
                break;
                
            case 'delete_enrollment':
                $id = $_POST['id'] ?? '';
                try {
                    $stmt = $db->prepare("DELETE FROM student_enrollments WHERE id = ?");
                    $stmt->execute([$id]);
                    logActivity($_SESSION['user_id'], 'Delete Enrollment', "Deleted enrollment ID: $id");
                    $success = 'Enrollment removed successfully';
                } catch (PDOException $e) {
                    $error = 'Cannot remove enrollment';
                }
                break;
        }
    }
}

// Get all enrollments
$enrollments = $db->query("SELECT se.*, u.first_name, u.last_name, u.user_id, c.class_name, s.session_name, t.term_name 
                            FROM student_enrollments se 
                            JOIN users u ON se.student_id = u.id 
                            JOIN classes c ON se.class_id = c.id 
                            JOIN sessions s ON se.session_id = s.id 
                            JOIN terms t ON se.term_id = t.id 
                            ORDER BY se.created_at DESC")->fetchAll();

$students = $db->query("SELECT * FROM users WHERE role = 'student' AND status = 'active' ORDER BY first_name, last_name")->fetchAll();
$classes = $db->query("SELECT * FROM classes WHERE status = 'active' ORDER BY class_level, class_name")->fetchAll();
$sessions = $db->query("SELECT * FROM sessions WHERE status = 'active' ORDER BY created_at DESC")->fetchAll();
$terms = $db->query("SELECT t.*, s.session_name FROM terms t JOIN sessions s ON t.session_id = s.id WHERE t.status = 'active' ORDER BY t.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enrollments - <?php echo SITE_NAME; ?></title>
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
                <a href="enrollments.php" class="menu-item active"><i class="fas fa-user-plus"></i><span>Enrollments</span></a>
                <a href="exams.php" class="menu-item"><i class="fas fa-file-alt"></i><span>All Exams</span></a>
                <a href="results.php" class="menu-item"><i class="fas fa-chart-bar"></i><span>Results</span></a>
                <a href="announcements.php" class="menu-item"><i class="fas fa-bullhorn"></i><span>Announcements</span></a>
                <a href="settings.php" class="menu-item"><i class="fas fa-cog"></i><span>Settings</span></a>
                <a href="../logout.php" class="menu-item" style="color: #ef4444;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar"><i class="fas fa-bars"></i></button>
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Enrollments</span></div>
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
                        <h2>Student Enrollments</h2>
                        <p>Enroll students into classes for sessions and terms</p>
                    </div>
                    <button class="btn btn-primary" data-modal="addEnrollmentModal"><i class="fas fa-plus"></i> New Enrollment</button>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($success); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-user-plus" style="color: var(--primary); margin-right: 8px;"></i>All Enrollments</h3>
                        <input type="text" id="searchTable" placeholder="Search enrollments..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table" id="enrollmentsTable">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Roll No</th>
                                        <th>Class</th>
                                        <th>Session</th>
                                        <th>Term</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($enrollments as $enrollment): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo sanitize($enrollment['first_name'] . ' ' . $enrollment['last_name']); ?></strong>
                                                <div style="font-size: 0.8rem; color: var(--gray);"><?php echo sanitize($enrollment['user_id']); ?></div>
                                            </td>
                                            <td><code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px;"><?php echo sanitize($enrollment['roll_number']); ?></code></td>
                                            <td><?php echo sanitize($enrollment['class_name']); ?></td>
                                            <td><?php echo sanitize($enrollment['session_name']); ?></td>
                                            <td><?php echo sanitize($enrollment['term_name']); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $enrollment['status']; ?>">
                                                    <?php echo ucfirst($enrollment['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="delete_enrollment">
                                                    <input type="hidden" name="id" value="<?php echo $enrollment['id']; ?>">
                                                    <button type="submit" class="btn-icon btn-delete btn-confirm-delete" title="Remove"><i class="fas fa-trash"></i></button>
                                                </form>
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
    
    <div class="modal-overlay" id="addEnrollmentModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Enroll Student</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="enroll_student">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Student</label>
                        <select name="student_id" class="form-control" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>"><?php echo sanitize($student['first_name'] . ' ' . $student['last_name'] . ' (' . $student['user_id'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Class</label>
                        <select name="class_id" class="form-control" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"><?php echo sanitize($class['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Session</label>
                            <select name="session_id" class="form-control" required>
                                <option value="">Select Session</option>
                                <?php foreach ($sessions as $session): ?>
                                    <option value="<?php echo $session['id']; ?>"><?php echo sanitize($session['session_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Term</label>
                            <select name="term_id" class="form-control" required>
                                <option value="">Select Term</option>
                                <?php foreach ($terms as $term): ?>
                                    <option value="<?php echo $term['id']; ?>"><?php echo sanitize($term['term_name'] . ' (' . $term['session_name'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline modal-close" style="color: var(--gray);">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enroll Student</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        searchTable('searchTable', 'enrollmentsTable');
    </script>
</body>
</html>
