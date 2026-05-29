<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_announcement':
                $title = sanitize($_POST['title'] ?? '');
                $content = sanitize($_POST['content'] ?? '');
                $audience = $_POST['audience'] ?? 'all';
                
                if (empty($title) || empty($content)) {
                    $error = 'Title and content are required';
                } else {
                    try {
                        $stmt = $db->prepare("INSERT INTO announcements (title, content, audience, posted_by) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$title, $content, $audience, $_SESSION['user_id']]);
                        logActivity($_SESSION['user_id'], 'Create Announcement', "Posted: $title");
                        $success = 'Announcement posted successfully';
                    } catch (PDOException $e) {
                        $error = 'Failed to post announcement';
                    }
                }
                break;
                
            case 'delete_announcement':
                $id = $_POST['id'] ?? '';
                try {
                    $stmt = $db->prepare("DELETE FROM announcements WHERE id = ?");
                    $stmt->execute([$id]);
                    $success = 'Announcement deleted';
                } catch (PDOException $e) {
                    $error = 'Failed to delete';
                }
                break;
        }
    }
}

$announcements = $db->query("SELECT a.*, u.first_name, u.last_name FROM announcements a JOIN users u ON a.posted_by = u.id ORDER BY a.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header"><h2><i class="fas fa-school"></i> <?php echo SITE_NAME; ?></h2></div>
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
                <a href="enrollments.php" class="menu-item"><i class="fas fa-user-plus"></i><span>Enrollments</span></a>
                <a href="exams.php" class="menu-item"><i class="fas fa-file-alt"></i><span>All Exams</span></a>
                <a href="results.php" class="menu-item"><i class="fas fa-chart-bar"></i><span>Results</span></a>
                <a href="announcements.php" class="menu-item active"><i class="fas fa-bullhorn"></i><span>Announcements</span></a>
                <a href="settings.php" class="menu-item"><i class="fas fa-cog"></i><span>Settings</span></a>
                <a href="../logout.php" class="menu-item" style="color: #ef4444;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar"><i class="fas fa-bars"></i></button>
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Announcements</span></div>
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
                    <div class="page-title"><h2>Announcements</h2><p>Post and manage school announcements</p></div>
                    <button class="btn btn-primary" data-modal="addAnnouncementModal"><i class="fas fa-plus"></i> New Announcement</button>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($success); ?></div>
                <?php endif; ?>
                
                <div class="grid-2">
                    <?php foreach ($announcements as $announcement): ?>
                        <div class="card">
                            <div class="card-header" style="align-items: flex-start;">
                                <div>
                                    <h3 class="card-title"><?php echo sanitize($announcement['title']); ?></h3>
                                    <div style="font-size: 0.8rem; color: var(--gray); margin-top: 5px;">
                                        <i class="fas fa-user"></i> <?php echo sanitize($announcement['first_name'] . ' ' . $announcement['last_name']); ?>
                                        <span style="margin: 0 8px;">|</span>
                                        <i class="fas fa-clock"></i> <?php echo timeAgo($announcement['created_at']); ?>
                                        <span style="margin: 0 8px;">|</span>
                                        <i class="fas fa-users"></i> <?php echo ucfirst($announcement['audience']); ?>
                                    </div>
                                </div>
                                <span class="status-badge status-<?php echo $announcement['status']; ?>"><?php echo ucfirst($announcement['status']); ?></span>
                            </div>
                            <div class="card-body">
                                <p><?php echo nl2br(sanitize($announcement['content'])); ?></p>
                            </div>
                            <div class="card-footer" style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-size: 0.8rem; color: var(--gray);">Posted on <?php echo formatDate($announcement['created_at'], 'M d, Y H:i'); ?></span>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="delete_announcement">
                                    <input type="hidden" name="id" value="<?php echo $announcement['id']; ?>">
                                    <button type="submit" class="btn-icon btn-delete btn-confirm-delete" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>
    
    <div class="modal-overlay" id="addAnnouncementModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">New Announcement</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_announcement">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Content</label>
                        <textarea name="content" class="form-control" rows="6" required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Audience</label>
                        <select name="audience" class="form-control">
                            <option value="all">Everyone</option>
                            <option value="teachers">Teachers Only</option>
                            <option value="students">Students Only</option>
                            <option value="admin">Admin Only</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline modal-close" style="color: var(--gray);">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Post Announcement</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
</body>
</html>
