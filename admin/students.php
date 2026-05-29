<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_student':
                $firstName = sanitize($_POST['first_name'] ?? '');
                $lastName = sanitize($_POST['last_name'] ?? '');
                $email = sanitize($_POST['email'] ?? '');
                $phone = sanitize($_POST['phone'] ?? '');
                $address = sanitize($_POST['address'] ?? '');
                $gender = $_POST['gender'] ?? 'male';
                $dob = $_POST['date_of_birth'] ?? null;
                $classId = $_POST['class_id'] ?? '';
                $sessionId = $_POST['session_id'] ?? '';
                $termId = $_POST['term_id'] ?? '';
                $password = password_hash($_POST['password'] ?? 'student123', PASSWORD_DEFAULT);
                
                if (empty($firstName) || empty($lastName) || empty($email)) {
                    $error = 'First name, last name and email are required';
                } else {
                    try {
                        $db->beginTransaction();
                        
                        $userId = generateID('STD');
                        $stmt = $db->prepare("INSERT INTO users (user_id, first_name, last_name, email, password, role, phone, address, gender, date_of_birth) VALUES (?, ?, ?, ?, ?, 'student', ?, ?, ?, ?)");
                        $stmt->execute([$userId, $firstName, $lastName, $email, $password, $phone, $address, $gender, $dob]);
                        $studentId = $db->lastInsertId();
                        
                        // Auto-enroll if class/session/term provided
                        if ($classId && $sessionId && $termId) {
                            $rollNumber = generateID('');
                            $stmt = $db->prepare("INSERT INTO student_enrollments (student_id, class_id, session_id, term_id, roll_number) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$studentId, $classId, $sessionId, $termId, $rollNumber]);
                        }
                        
                        $db->commit();
                        logActivity($_SESSION['user_id'], 'Create Student', "Created student: $firstName $lastName");
                        $success = 'Student created successfully. Default password: student123';
                    } catch (PDOException $e) {
                        $db->rollBack();
                        $error = 'Email already exists or invalid data';
                    }
                }
                break;
                
            case 'delete_student':
                $id = $_POST['id'] ?? '';
                try {
                    $db->beginTransaction();
                    $stmt = $db->prepare("DELETE FROM student_enrollments WHERE student_id = ?");
                    $stmt->execute([$id]);
                    $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
                    $stmt->execute([$id]);
                    $db->commit();
                    logActivity($_SESSION['user_id'], 'Delete Student', "Deleted student ID: $id");
                    $success = 'Student deleted successfully';
                } catch (PDOException $e) {
                    $db->rollBack();
                    $error = 'Cannot delete student - they may have exam records';
                }
                break;
                
            case 'toggle_status':
                $id = $_POST['id'] ?? '';
                $status = $_POST['status'] ?? 'active';
                $newStatus = $status === 'active' ? 'inactive' : 'active';
                try {
                    $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'student'");
                    $stmt->execute([$newStatus, $id]);
                    $success = "Student status updated to " . ucfirst($newStatus);
                } catch (PDOException $e) {
                    $error = 'Failed to update status';
                }
                break;
        }
    }
}

$students = $db->query("SELECT u.*, COUNT(se.id) as enrollment_count, COUNT(ea.id) as exam_count 
                        FROM users u 
                        LEFT JOIN student_enrollments se ON u.id = se.student_id 
                        LEFT JOIN exam_attempts ea ON u.id = ea.student_id 
                        WHERE u.role = 'student' 
                        GROUP BY u.id 
                        ORDER BY u.created_at DESC")->fetchAll();

$classes = $db->query("SELECT * FROM classes WHERE status = 'active' ORDER BY class_level, class_name")->fetchAll();
$sessions = $db->query("SELECT * FROM sessions WHERE status = 'active' ORDER BY created_at DESC")->fetchAll();
$terms = $db->query("SELECT t.*, s.session_name FROM terms t JOIN sessions s ON t.session_id = s.id WHERE t.status = 'active' ORDER BY t.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students - <?php echo SITE_NAME; ?></title>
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
                <a href="students.php" class="menu-item active"><i class="fas fa-user-graduate"></i><span>Students</span></a>
                <a href="enrollments.php" class="menu-item"><i class="fas fa-user-plus"></i><span>Enrollments</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Students</span></div>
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
                        <h2>Student Management</h2>
                        <p>Manage students and their enrollments</p>
                    </div>
                    <button class="btn btn-primary" data-modal="addStudentModal"><i class="fas fa-plus"></i> Add Student</button>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($success); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-user-graduate" style="color: var(--primary); margin-right: 8px;"></i>All Students</h3>
                        <input type="text" id="searchTable" placeholder="Search students..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table" id="studentsTable">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>ID</th>
                                        <th>Email</th>
                                        <th>Gender</th>
                                        <th>Enrollments</th>
                                        <th>Exams</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                        <tr>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($student['first_name'] . '+' . $student['last_name']); ?>&background=059669&color=fff&size=32" alt="" style="border-radius: 50%;">
                                                    <div>
                                                        <strong><?php echo sanitize($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                                        <div style="font-size: 0.8rem; color: var(--gray);">DOB: <?php echo $student['date_of_birth'] ? formatDate($student['date_of_birth']) : '-'; ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px;"><?php echo sanitize($student['user_id']); ?></code></td>
                                            <td><?php echo sanitize($student['email']); ?></td>
                                            <td><?php echo ucfirst($student['gender'] ?? '-'); ?></td>
                                            <td><?php echo $student['enrollment_count']; ?></td>
                                            <td><?php echo $student['exam_count']; ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $student['status']; ?>">
                                                    <?php echo ucfirst($student['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-btns">
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="toggle_status">
                                                        <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                                                        <input type="hidden" name="status" value="<?php echo $student['status']; ?>">
                                                        <button type="submit" class="btn-icon btn-view" title="Toggle Status"><i class="fas fa-<?php echo $student['status'] === 'active' ? 'eye-slash' : 'eye'; ?>"></i></button>
                                                    </form>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="delete_student">
                                                        <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                                                        <button type="submit" class="btn-icon btn-delete btn-confirm-delete" title="Delete"><i class="fas fa-trash"></i></button>
                                                    </form>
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
    
    <div class="modal-overlay" id="addStudentModal">
        <div class="modal" style="max-width: 700px;">
            <div class="modal-header">
                <h3 class="modal-title">Add New Student</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_student">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">First Name</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Last Name</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-control">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-control">
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="text" name="password" class="form-control" value="student123" readonly>
                            <div class="form-hint">Default password</div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                    <hr style="margin: 20px 0;">
                    <div style="font-weight: 600; margin-bottom: 15px; color: var(--primary);"><i class="fas fa-user-plus"></i> Initial Enrollment (Optional)</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Class</label>
                            <select name="class_id" class="form-control">
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>"><?php echo sanitize($class['class_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Session</label>
                            <select name="session_id" class="form-control">
                                <option value="">Select Session</option>
                                <?php foreach ($sessions as $session): ?>
                                    <option value="<?php echo $session['id']; ?>"><?php echo sanitize($session['session_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Term</label>
                            <select name="term_id" class="form-control">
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
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Student</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        searchTable('searchTable', 'studentsTable');
    </script>
</body>
</html>
