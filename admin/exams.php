<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete_exam':
                $id = $_POST['id'] ?? '';
                try {
                    $db->beginTransaction();
                    $stmt = $db->prepare("DELETE FROM student_answers WHERE attempt_id IN (SELECT id FROM exam_attempts WHERE exam_id = ?)");
                    $stmt->execute([$id]);
                    $stmt = $db->prepare("DELETE FROM exam_attempts WHERE exam_id = ?");
                    $stmt->execute([$id]);
                    $stmt = $db->prepare("DELETE FROM cbt_questions WHERE exam_id = ?");
                    $stmt->execute([$id]);
                    $stmt = $db->prepare("DELETE FROM cbt_exams WHERE id = ?");
                    $stmt->execute([$id]);
                    $db->commit();
                    logActivity($_SESSION['user_id'], 'Delete Exam', "Deleted exam ID: $id");
                    $success = 'Exam deleted successfully';
                } catch (PDOException $e) {
                    $db->rollBack();
                    $error = 'Failed to delete exam';
                }
                break;
                
            case 'change_status':
                $id = $_POST['id'] ?? '';
                $status = $_POST['new_status'] ?? '';
                try {
                    $stmt = $db->prepare("UPDATE cbt_exams SET status = ? WHERE id = ?");
                    $stmt->execute([$status, $id]);
                    $success = "Exam status updated to " . ucfirst($status);
                } catch (PDOException $e) {
                    $error = 'Failed to update status';
                }
                break;
        }
    }
}

$exams = $db->query("SELECT e.*, s.subject_name, c.class_name, u.first_name, u.last_name, ses.session_name, t.term_name,
                        (SELECT COUNT(*) FROM cbt_questions WHERE exam_id = e.id) as question_count,
                        (SELECT COUNT(*) FROM exam_attempts WHERE exam_id = e.id AND status = 'completed') as attempt_count
                        FROM cbt_exams e 
                        JOIN subjects s ON e.subject_id = s.id 
                        JOIN classes c ON e.class_id = c.id 
                        JOIN users u ON e.teacher_id = u.id 
                        JOIN sessions ses ON e.session_id = ses.id 
                        JOIN terms t ON e.term_id = t.id 
                        ORDER BY e.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exams - <?php echo SITE_NAME; ?></title>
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
                <a href="enrollments.php" class="menu-item"><i class="fas fa-user-plus"></i><span>Enrollments</span></a>
                <a href="exams.php" class="menu-item active"><i class="fas fa-file-alt"></i><span>All Exams</span></a>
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
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>CBT Exams</span></div>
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
                        <h2>CBT Exam Management</h2>
                        <p>View and manage all computer-based tests</p>
                    </div>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($success); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-file-alt" style="color: var(--primary); margin-right: 8px;"></i>All Exams</h3>
                        <input type="text" id="searchTable" placeholder="Search exams..." class="form-control" style="width: 250px;">
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table" id="examsTable">
                                <thead>
                                    <tr>
                                        <th>Exam</th>
                                        <th>Subject</th>
                                        <th>Class</th>
                                        <th>Teacher</th>
                                        <th>Questions</th>
                                        <th>Attempts</th>
                                        <th>Duration</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($exams as $exam): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo sanitize($exam['exam_title']); ?></strong>
                                                <div style="font-size: 0.8rem; color: var(--gray);"><?php echo sanitize($exam['session_name'] . ' - ' . $exam['term_name']); ?></div>
                                            </td>
                                            <td><?php echo sanitize($exam['subject_name']); ?></td>
                                            <td><?php echo sanitize($exam['class_name']); ?></td>
                                            <td><?php echo sanitize($exam['first_name'] . ' ' . $exam['last_name']); ?></td>
                                            <td><?php echo $exam['question_count']; ?></td>
                                            <td><?php echo $exam['attempt_count']; ?></td>
                                            <td><?php echo $exam['duration_minutes']; ?> min</td>
                                            <td>
                                                <span class="status-badge status-<?php echo $exam['status']; ?>">
                                                    <?php echo ucfirst($exam['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-btns">
                                                    <a href="view-exam.php?id=<?php echo $exam['id']; ?>" class="btn-icon btn-view" title="View"><i class="fas fa-eye"></i></a>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="change_status">
                                                        <input type="hidden" name="id" value="<?php echo $exam['id']; ?>">
                                                        <select name="new_status" onchange="this.form.submit()" style="padding: 4px; border-radius: 4px; border: 1px solid #e2e8f0; font-size: 0.8rem;">
                                                            <option value="">Change Status</option>
                                                            <option value="draft">Draft</option>
                                                            <option value="published">Published</option>
                                                            <option value="ongoing">Ongoing</option>
                                                            <option value="completed">Completed</option>
                                                            <option value="cancelled">Cancelled</option>
                                                        </select>
                                                    </form>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="delete_exam">
                                                        <input type="hidden" name="id" value="<?php echo $exam['id']; ?>">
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
    
    <script src="../js/main.js"></script>
    <script>
        searchTable('searchTable', 'examsTable');
    </script>
</body>
</html>
