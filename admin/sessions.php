<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_session':
                $name = sanitize($_POST['session_name'] ?? '');
                $startDate = $_POST['start_date'] ?? '';
                $endDate = $_POST['end_date'] ?? '';
                
                if (empty($name) || empty($startDate) || empty($endDate)) {
                    $error = 'All fields are required';
                } else {
                    try {
                        $stmt = $db->prepare("INSERT INTO sessions (session_name, start_date, end_date) VALUES (?, ?, ?)");
                        $stmt->execute([$name, $startDate, $endDate]);
                        logActivity($_SESSION['user_id'], 'Create Session', "Created session: $name");
                        $success = 'Session created successfully';
                    } catch (PDOException $e) {
                        $error = 'Failed to create session';
                    }
                }
                break;
                
            case 'add_term':
                $name = sanitize($_POST['term_name'] ?? '');
                $sessionId = $_POST['session_id'] ?? '';
                $startDate = $_POST['term_start_date'] ?? '';
                $endDate = $_POST['term_end_date'] ?? '';
                
                if (empty($name) || empty($sessionId) || empty($startDate) || empty($endDate)) {
                    $error = 'All fields are required';
                } else {
                    try {
                        $stmt = $db->prepare("INSERT INTO terms (term_name, session_id, start_date, end_date) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $sessionId, $startDate, $endDate]);
                        logActivity($_SESSION['user_id'], 'Create Term', "Created term: $name");
                        $success = 'Term created successfully';
                    } catch (PDOException $e) {
                        $error = 'Failed to create term';
                    }
                }
                break;
                
            case 'delete_session':
                $id = $_POST['id'] ?? '';
                try {
                    $stmt = $db->prepare("DELETE FROM sessions WHERE id = ?");
                    $stmt->execute([$id]);
                    logActivity($_SESSION['user_id'], 'Delete Session', "Deleted session ID: $id");
                    $success = 'Session deleted successfully';
                } catch (PDOException $e) {
                    $error = 'Cannot delete session - it may have associated records';
                }
                break;
                
            case 'delete_term':
                $id = $_POST['id'] ?? '';
                try {
                    $stmt = $db->prepare("DELETE FROM terms WHERE id = ?");
                    $stmt->execute([$id]);
                    logActivity($_SESSION['user_id'], 'Delete Term', "Deleted term ID: $id");
                    $success = 'Term deleted successfully';
                } catch (PDOException $e) {
                    $error = 'Cannot delete term - it may have associated records';
                }
                break;
                
            case 'set_current':
                $sessionId = $_POST['session_id'] ?? '';
                $termId = $_POST['term_id'] ?? '';
                
                if ($sessionId) updateSetting('current_session', $sessionId);
                if ($termId) updateSetting('current_term', $termId);
                
                logActivity($_SESSION['user_id'], 'Update Settings', 'Updated current session/term');
                $success = 'Current session and term updated';
                break;
        }
    }
}

// Fetch all sessions
$sessions = $db->query("SELECT * FROM sessions ORDER BY created_at DESC")->fetchAll();

// Fetch all terms with session info
$terms = $db->query("SELECT t.*, s.session_name FROM terms t JOIN sessions s ON t.session_id = s.id ORDER BY t.created_at DESC")->fetchAll();

$currentSession = getSetting('current_session');
$currentTerm = getSetting('current_term');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sessions & Terms - <?php echo SITE_NAME; ?></title>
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
                <a href="sessions.php" class="menu-item active"><i class="fas fa-calendar-alt"></i><span>Sessions & Terms</span></a>
                <a href="classes.php" class="menu-item"><i class="fas fa-chalkboard"></i><span>Classes</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Sessions & Terms</span></div>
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
                        <h2>Sessions & Terms Management</h2>
                        <p>Manage academic sessions and terms for your school</p>
                    </div>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($success); ?></div>
                <?php endif; ?>
                
                <!-- Current Session/Term Selector -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-crosshairs" style="color: var(--primary); margin-right: 8px;"></i>Set Current Session & Term</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="form-row">
                            <input type="hidden" name="action" value="set_current">
                            <div class="form-group">
                                <label class="form-label">Current Session</label>
                                <select name="session_id" class="form-control" required>
                                    <option value="">Select Session</option>
                                    <?php foreach ($sessions as $session): ?>
                                        <option value="<?php echo $session['id']; ?>" <?php echo $currentSession == $session['id'] ? 'selected' : ''; ?>>
                                            <?php echo sanitize($session['session_name']); ?> <?php echo $session['status'] === 'active' ? '(Active)' : ''; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Current Term</label>
                                <select name="term_id" class="form-control" required>
                                    <option value="">Select Term</option>
                                    <?php foreach ($terms as $term): ?>
                                        <option value="<?php echo $term['id']; ?>" <?php echo $currentTerm == $term['id'] ? 'selected' : ''; ?>>
                                            <?php echo sanitize($term['term_name'] . ' - ' . $term['session_name']); ?> <?php echo $term['status'] === 'active' ? '(Active)' : ''; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="display: flex; align-items: flex-end;">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Current</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="grid-2">
                    <!-- Sessions -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-calendar" style="color: var(--primary); margin-right: 8px;"></i>Academic Sessions</h3>
                            <button class="btn btn-sm btn-primary" data-modal="addSessionModal"><i class="fas fa-plus"></i> Add Session</button>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr><th>Session</th><th>Duration</th><th>Status</th><th>Actions</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sessions as $session): ?>
                                            <tr>
                                                <td><strong><?php echo sanitize($session['session_name']); ?></strong></td>
                                                <td><?php echo formatDate($session['start_date']); ?> - <?php echo formatDate($session['end_date']); ?></td>
                                                <td><span class="status-badge status-<?php echo $session['status']; ?>"><?php echo ucfirst($session['status']); ?></span></td>
                                                <td>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="delete_session">
                                                        <input type="hidden" name="id" value="<?php echo $session['id']; ?>">
                                                        <button type="submit" class="btn-icon btn-delete btn-confirm-delete"><i class="fas fa-trash"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Terms -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-calendar-alt" style="color: var(--success); margin-right: 8px;"></i>Terms</h3>
                            <button class="btn btn-sm btn-success" data-modal="addTermModal"><i class="fas fa-plus"></i> Add Term</button>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr><th>Term</th><th>Session</th><th>Duration</th><th>Status</th><th>Actions</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($terms as $term): ?>
                                            <tr>
                                                <td><strong><?php echo sanitize($term['term_name']); ?></strong></td>
                                                <td><?php echo sanitize($term['session_name']); ?></td>
                                                <td><?php echo formatDate($term['start_date']); ?> - <?php echo formatDate($term['end_date']); ?></td>
                                                <td><span class="status-badge status-<?php echo $term['status']; ?>"><?php echo ucfirst($term['status']); ?></span></td>
                                                <td>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="delete_term">
                                                        <input type="hidden" name="id" value="<?php echo $term['id']; ?>">
                                                        <button type="submit" class="btn-icon btn-delete btn-confirm-delete"><i class="fas fa-trash"></i></button>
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
            </div>
        </main>
    </div>
    
    <!-- Add Session Modal -->
    <div class="modal-overlay" id="addSessionModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Add New Session</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_session">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Session Name</label>
                        <input type="text" name="session_name" class="form-control" placeholder="e.g., 2024/2025 Academic Session" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Start Date</label>
                            <input type="date" name="start_date" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">End Date</label>
                            <input type="date" name="end_date" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline modal-close" style="color: var(--gray);">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Session</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Add Term Modal -->
    <div class="modal-overlay" id="addTermModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Add New Term</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_term">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Term Name</label>
                        <input type="text" name="term_name" class="form-control" placeholder="e.g., First Term" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Session</label>
                        <select name="session_id" class="form-control" required>
                            <option value="">Select Session</option>
                            <?php foreach ($sessions as $session): ?>
                                <option value="<?php echo $session['id']; ?>"><?php echo sanitize($session['session_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Start Date</label>
                            <input type="date" name="term_start_date" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">End Date</label>
                            <input type="date" name="term_end_date" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline modal-close" style="color: var(--gray);">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Create Term</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
</body>
</html>
