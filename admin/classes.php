<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_class':
                $name = sanitize($_POST['class_name'] ?? '');
                $level = intval($_POST['class_level'] ?? 0);
                $desc = sanitize($_POST['description'] ?? '');
                
                if (empty($name)) {
                    $error = 'Class name is required';
                } else {
                    try {
                        $stmt = $db->prepare("INSERT INTO classes (class_name, class_level, description) VALUES (?, ?, ?)");
                        $stmt->execute([$name, $level, $desc]);
                        logActivity($_SESSION['user_id'], 'Create Class', "Created class: $name");
                        $success = 'Class created successfully';
                    } catch (PDOException $e) {
                        $error = 'Failed to create class';
                    }
                }
                break;
                
            case 'delete_class':
                $id = $_POST['id'] ?? '';
                try {
                    $stmt = $db->prepare("DELETE FROM classes WHERE id = ?");
                    $stmt->execute([$id]);
                    logActivity($_SESSION['user_id'], 'Delete Class', "Deleted class ID: $id");
                    $success = 'Class deleted successfully';
                } catch (PDOException $e) {
                    $error = 'Cannot delete class - it may have associated records';
                }
                break;
                
            case 'toggle_status':
                $id = $_POST['id'] ?? '';
                $status = $_POST['status'] ?? 'active';
                $newStatus = $status === 'active' ? 'inactive' : 'active';
                try {
                    $stmt = $db->prepare("UPDATE classes SET status = ? WHERE id = ?");
                    $stmt->execute([$newStatus, $id]);
                    $success = "Class status updated to " . ucfirst($newStatus);
                } catch (PDOException $e) {
                    $error = 'Failed to update status';
                }
                break;
        }
    }
}

$classes = $db->query("SELECT c.*, COUNT(se.id) as student_count 
                        FROM classes c 
                        LEFT JOIN student_enrollments se ON c.id = se.class_id 
                        GROUP BY c.id 
                        ORDER BY c.class_level, c.class_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classes - <?php echo SITE_NAME; ?></title>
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
                <a href="classes.php" class="menu-item active"><i class="fas fa-chalkboard"></i><span>Classes</span></a>
                <a href="subjects.php" class="menu-item"><i class="fas fa-book"></i><span>Subjects</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Classes</span></div>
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
                        <h2>Class Management</h2>
                        <p>Manage classes and view student enrollment</p>
                    </div>
                    <button class="btn btn-primary" data-modal="addClassModal"><i class="fas fa-plus"></i> Add Class</button>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($success); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chalkboard" style="color: var(--primary); margin-right: 8px;"></i>All Classes</h3>
                        <input type="text" id="searchTable" placeholder="Search classes..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table" id="classesTable">
                                <thead>
                                    <tr>
                                        <th>Class Name</th>
                                        <th>Level</th>
                                        <th>Description</th>
                                        <th>Students</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($classes as $class): ?>
                                        <tr>
                                            <td><strong><?php echo sanitize($class['class_name']); ?></strong></td>
                                            <td><?php echo $class['class_level']; ?></td>
                                            <td><?php echo sanitize($class['description'] ?? '-'); ?></td>
                                            <td>
                                                <span class="status-badge status-published">
                                                    <i class="fas fa-users"></i> <?php echo $class['student_count']; ?> students
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $class['status']; ?>">
                                                    <?php echo ucfirst($class['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-btns">
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="toggle_status">
                                                        <input type="hidden" name="id" value="<?php echo $class['id']; ?>">
                                                        <input type="hidden" name="status" value="<?php echo $class['status']; ?>">
                                                        <button type="submit" class="btn-icon btn-view" title="Toggle Status"><i class="fas fa-<?php echo $class['status'] === 'active' ? 'eye-slash' : 'eye'; ?>"></i></button>
                                                    </form>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="delete_class">
                                                        <input type="hidden" name="id" value="<?php echo $class['id']; ?>">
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
    
    <div class="modal-overlay" id="addClassModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Add New Class</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_class">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Class Name</label>
                        <input type="text" name="class_name" class="form-control" placeholder="e.g., JSS 1, SS 2A" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Class Level</label>
                        <input type="number" name="class_level" class="form-control" placeholder="e.g., 1, 2, 3" required min="1">
                        <div class="form-hint">Numeric level for ordering (1 = lowest)</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" placeholder="Optional class description"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline modal-close" style="color: var(--gray);">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Class</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        searchTable('searchTable', 'classesTable');
    </script>
</body>
</html>
