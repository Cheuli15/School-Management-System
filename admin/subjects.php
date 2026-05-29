<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_subject':
                $name = sanitize($_POST['subject_name'] ?? '');
                $code = sanitize($_POST['subject_code'] ?? '');
                $desc = sanitize($_POST['description'] ?? '');
                
                if (empty($name)) {
                    $error = 'Subject name is required';
                } else {
                    try {
                        $stmt = $db->prepare("INSERT INTO subjects (subject_name, subject_code, description) VALUES (?, ?, ?)");
                        $stmt->execute([$name, $code, $desc]);
                        logActivity($_SESSION['user_id'], 'Create Subject', "Created subject: $name");
                        $success = 'Subject created successfully';
                    } catch (PDOException $e) {
                        $error = 'Failed to create subject (code may already exist)';
                    }
                }
                break;
                
            case 'delete_subject':
                $id = $_POST['id'] ?? '';
                try {
                    $stmt = $db->prepare("DELETE FROM subjects WHERE id = ?");
                    $stmt->execute([$id]);
                    logActivity($_SESSION['user_id'], 'Delete Subject', "Deleted subject ID: $id");
                    $success = 'Subject deleted successfully';
                } catch (PDOException $e) {
                    $error = 'Cannot delete subject - it may have associated records';
                }
                break;
                
            case 'toggle_status':
                $id = $_POST['id'] ?? '';
                $status = $_POST['status'] ?? 'active';
                $newStatus = $status === 'active' ? 'inactive' : 'active';
                try {
                    $stmt = $db->prepare("UPDATE subjects SET status = ? WHERE id = ?");
                    $stmt->execute([$newStatus, $id]);
                    $success = "Subject status updated to " . ucfirst($newStatus);
                } catch (PDOException $e) {
                    $error = 'Failed to update status';
                }
                break;
        }
    }
}

$subjects = $db->query("SELECT s.*, COUNT(e.id) as exam_count, COUNT(ta.id) as teacher_count 
                        FROM subjects s 
                        LEFT JOIN cbt_exams e ON s.id = e.subject_id 
                        LEFT JOIN teacher_assignments ta ON s.id = ta.subject_id 
                        GROUP BY s.id 
                        ORDER BY s.subject_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subjects - <?php echo SITE_NAME; ?></title>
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
                <a href="subjects.php" class="menu-item active"><i class="fas fa-book"></i><span>Subjects</span></a>
                <a href="teachers.php" class="menu-item"><i class="fas fa-chalkboard-teacher"></i><span>Teachers</span></a>
                <a href="students.php" class="menu-item"><i class="fas fa-user-graduate"></i><span>Students</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Subjects</span></div>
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
                        <h2>Subject Management</h2>
                        <p>Manage subjects taught in your school</p>
                    </div>
                    <button class="btn btn-primary" data-modal="addSubjectModal"><i class="fas fa-plus"></i> Add Subject</button>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($success); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-book" style="color: var(--primary); margin-right: 8px;"></i>All Subjects</h3>
                        <input type="text" id="searchTable" placeholder="Search subjects..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table" id="subjectsTable">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Code</th>
                                        <th>Description</th>
                                        <th>Exams</th>
                                        <th>Teachers</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subjects as $subject): ?>
                                        <tr>
                                            <td><strong><?php echo sanitize($subject['subject_name']); ?></strong></td>
                                            <td><code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px;"><?php echo sanitize($subject['subject_code'] ?? '-'); ?></code></td>
                                            <td><?php echo sanitize($subject['description'] ?? '-'); ?></td>
                                            <td><?php echo $subject['exam_count']; ?></td>
                                            <td><?php echo $subject['teacher_count']; ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $subject['status']; ?>">
                                                    <?php echo ucfirst($subject['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-btns">
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="toggle_status">
                                                        <input type="hidden" name="id" value="<?php echo $subject['id']; ?>">
                                                        <input type="hidden" name="status" value="<?php echo $subject['status']; ?>">
                                                        <button type="submit" class="btn-icon btn-view" title="Toggle Status"><i class="fas fa-<?php echo $subject['status'] === 'active' ? 'eye-slash' : 'eye'; ?>"></i></button>
                                                    </form>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="delete_subject">
                                                        <input type="hidden" name="id" value="<?php echo $subject['id']; ?>">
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
    
    <div class="modal-overlay" id="addSubjectModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Add New Subject</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_subject">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Subject Name</label>
                        <input type="text" name="subject_name" class="form-control" placeholder="e.g., Mathematics" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subject Code</label>
                        <input type="text" name="subject_code" class="form-control" placeholder="e.g., MATH101">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" placeholder="Optional description"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline modal-close" style="color: var(--gray);">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Subject</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        searchTable('searchTable', 'subjectsTable');
    </script>
</body>
</html>
