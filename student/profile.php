<?php
require_once '../includes/config.php';
requireRole('student');

$db = getDB();
$studentId = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $phone = sanitize($_POST['phone'] ?? '');
                $address = sanitize($_POST['address'] ?? '');
                
                try {
                    $stmt = $db->prepare("UPDATE users SET phone = ?, address = ? WHERE id = ?");
                    $stmt->execute([$phone, $address, $studentId]);
                    logActivity($studentId, 'Update Profile', 'Updated profile information');
                    $success = 'Profile updated successfully';
                } catch (PDOException $e) {
                    $error = 'Failed to update profile';
                }
                break;
                
            case 'change_password':
                $current = $_POST['current_password'] ?? '';
                $new = $_POST['new_password'] ?? '';
                $confirm = $_POST['confirm_password'] ?? '';
                
                if (empty($current) || empty($new) || empty($confirm)) {
                    $error = 'All fields are required';
                } elseif ($new !== $confirm) {
                    $error = 'New passwords do not match';
                } elseif (strlen($new) < 6) {
                    $error = 'Password must be at least 6 characters';
                } else {
                    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->execute([$studentId]);
                    $user = $stmt->fetch();
                    
                    if ($user && password_verify($current, $user['password'])) {
                        $hash = password_hash($new, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([$hash, $studentId]);
                        logActivity($studentId, 'Change Password', 'Changed account password');
                        $success = 'Password changed successfully';
                    } else {
                        $error = 'Current password is incorrect';
                    }
                }
                break;
        }
    }
}

// Get user details
$stmt = $db->prepare("SELECT u.*, COUNT(se.id) as enrollment_count 
                      FROM users u 
                      LEFT JOIN student_enrollments se ON u.id = se.student_id 
                      WHERE u.id = ?");
$stmt->execute([$studentId]);
$user = $stmt->fetch();

// Get enrollments
$stmt = $db->prepare("SELECT se.*, c.class_name, s.session_name, t.term_name 
                      FROM student_enrollments se 
                      JOIN classes c ON se.class_id = c.id 
                      JOIN sessions s ON se.session_id = s.id 
                      JOIN terms t ON se.term_id = t.id 
                      WHERE se.student_id = ? 
                      ORDER BY se.created_at DESC");
$stmt->execute([$studentId]);
$enrollments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-school"></i> <?php echo SITE_NAME; ?></h2>
                <p>Student Portal</p>
            </div>
            <div class="sidebar-user">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=059669&color=fff" alt="Profile">
                <h4><?php echo sanitize($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></h4>
                <span>Student</span>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="exams.php" class="menu-item"><i class="fas fa-file-alt"></i><span>Available Exams</span></a>
                <a href="my-results.php" class="menu-item"><i class="fas fa-chart-bar"></i><span>My Results</span></a>
                <a href="announcements.php" class="menu-item"><i class="fas fa-bullhorn"></i><span>Announcements</span></a>
                <a href="profile.php" class="menu-item active"><i class="fas fa-user"></i><span>Profile</span></a>
                <div class="menu-divider"></div>
                <a href="../logout.php" class="menu-item" style="color: #ef4444;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar"><i class="fas fa-bars"></i></button>
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Profile</span></div>
                </div>
                <div class="header-right">
                    <div class="header-user">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=059669&color=fff" alt="Profile">
                        <span style="font-weight: 600;"><?php echo sanitize($_SESSION['first_name']); ?></span>
                    </div>
                </div>
            </header>
            
            <div class="page-content">
                <div class="page-header">
                    <div class="page-title"><h2>My Profile</h2><p>Manage your account information</p></div>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($success); ?></div>
                <?php endif; ?>
                
                <div class="grid-2">
                    <!-- Profile Info -->
                    <div class="card">
                        <div class="card-header"><h3 class="card-title"><i class="fas fa-user" style="color: var(--primary); margin-right: 8px;"></i>Personal Information</h3></div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_profile">
                                <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 25px;">
                                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['first_name'] . '+' . $user['last_name']); ?>&background=059669&color=fff&size=80" alt="Profile" style="border-radius: 50%;">
                                    <div>
                                        <h3 style="margin-bottom: 5px;"><?php echo sanitize($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                                        <span class="status-badge status-active"><?php echo ucfirst($user['role']); ?></span>
                                        <div style="color: var(--gray); margin-top: 5px; font-size: 0.9rem;"><?php echo sanitize($user['user_id']); ?></div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" value="<?php echo sanitize($user['first_name']); ?>" disabled>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" value="<?php echo sanitize($user['last_name']); ?>" disabled>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" value="<?php echo sanitize($user['email']); ?>" disabled>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" name="phone" class="form-control" value="<?php echo sanitize($user['phone'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Gender</label>
                                        <input type="text" class="form-control" value="<?php echo ucfirst($user['gender'] ?? '-'); ?>" disabled>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Address</label>
                                    <textarea name="address" class="form-control" rows="2"><?php echo sanitize($user['address'] ?? ''); ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="text" class="form-control" value="<?php echo $user['date_of_birth'] ? formatDate($user['date_of_birth']) : '-'; ?>" disabled>
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Password & Enrollments -->
                    <div>
                        <div class="card">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-lock" style="color: var(--danger); margin-right: 8px;"></i>Change Password</h3></div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="change_password">
                                    <div class="form-group">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" name="current_password" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">New Password</label>
                                        <input type="password" name="new_password" class="form-control" required minlength="6">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                    </div>
                                    <button type="submit" class="btn btn-danger"><i class="fas fa-key"></i> Change Password</button>
                                </form>
                            </div>
                        </div>
                        
                        <div class="card" style="margin-top: 20px;">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-user-plus" style="color: var(--success); margin-right: 8px;"></i>My Enrollments</h3></div>
                            <div class="card-body" style="padding: 0;">
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr><th>Class</th><th>Session</th><th>Term</th><th>Roll No</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($enrollments as $e): ?>
                                                <tr>
                                                    <td><?php echo sanitize($e['class_name']); ?></td>
                                                    <td><?php echo sanitize($e['session_name']); ?></td>
                                                    <td><?php echo sanitize($e['term_name']); ?></td>
                                                    <td><code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px;"><?php echo sanitize($e['roll_number']); ?></code></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
</body>
</html>
