<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;

$totalStmt = $db->query("SELECT COUNT(*) as count FROM activity_logs");
$total = $totalStmt->fetch()['count'];
$pagination = paginate($page, $perPage, $total);

$logs = $db->query("SELECT a.*, u.first_name, u.last_name, u.role 
                     FROM activity_logs a 
                     LEFT JOIN users u ON a.user_id = u.id 
                     ORDER BY a.created_at DESC 
                     LIMIT {$pagination['offset']}, {$pagination['perPage']}")-&gt;fetchAll();
?&gt;
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - <?php echo SITE_NAME; ?></title>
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
                <a href="announcements.php" class="menu-item"><i class="fas fa-bullhorn"></i><span>Announcements</span></a>
                <a href="settings.php" class="menu-item"><i class="fas fa-cog"></i><span>Settings</span></a>
                <a href="activity-logs.php" class="menu-item active"><i class="fas fa-history"></i><span>Activity Logs</span></a>
                <a href="../logout.php" class="menu-item" style="color: #ef4444;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar"><i class="fas fa-bars"></i></button>
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Activity Logs</span></div>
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
                    <div class="page-title"><h2>Activity Logs</h2><p>System activity and audit trail</p></div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-history" style="color: var(--primary); margin-right: 8px;"></i>All Activities</h3>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr><th>User</th><th>Role</th><th>Action</th><th>Description</th><th>IP Address</th><th>Time</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logs as $log): ?>
                                        <tr>
                                            <td><strong><?php echo sanitize(($log['first_name'] ?? 'System') . ' ' . ($log['last_name'] ?? '')); ?></strong></td>
                                            <td><span class="status-badge status-published"><?php echo ucfirst($log['role'] ?? 'system'); ?></span></td>
                                            <td><?php echo sanitize($log['action']); ?></td>
                                            <td><?php echo sanitize($log['description'] ?? '-'); ?></td>
                                            <td><code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px;"><?php echo sanitize($log['ip_address'] ?? '-'); ?></code></td>
                                            <td><?php echo formatDate($log['created_at'], 'M d, Y H:i'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php if ($pagination['totalPages'] > 1): ?>
                        <div class="card-footer" style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.85rem; color: var(--gray);">Page <?php echo $pagination['page']; ?> of <?php echo $pagination['totalPages']; ?></span>
                            <div style="display: flex; gap: 8px;">
                                <?php if ($pagination['hasPrev']): ?>
                                    <a href="?page=<?php echo $pagination['page'] - 1; ?>" class="btn btn-sm btn-outline" style="color: var(--gray);"><i class="fas fa-chevron-left"></i> Prev</a>
                                <?php endif; ?>
                                <?php if ($pagination['hasNext']): ?>
                                    <a href="?page=<?php echo $pagination['page'] + 1; ?>" class="btn btn-sm btn-outline" style="color: var(--gray);">Next <i class="fas fa-chevron-right"></i></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
</body>
</html>
