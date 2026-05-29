<?php
require_once '../includes/config.php';
requireRole('admin');

$db = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_settings':
                $schoolName = sanitize($_POST['school_name'] ?? '');
                $address = sanitize($_POST['school_address'] ?? '');
                $phone = sanitize($_POST['school_phone'] ?? '');
                $email = sanitize($_POST['school_email'] ?? '');
                $timezone = $_POST['timezone'] ?? 'UTC';
                
                updateSetting('school_name', $schoolName);
                updateSetting('school_address', $address);
                updateSetting('school_phone', $phone);
                updateSetting('school_email', $email);
                updateSetting('timezone', $timezone);
                
                date_default_timezone_set($timezone);
                
                logActivity($_SESSION['user_id'], 'Update Settings', 'Updated school settings');
                $success = 'Settings updated successfully';
                break;
                
            case 'change_password':
                $current = $_POST['current_password'] ?? '';
                $new = $_POST['new_password'] ?? '';
                $confirm = $_POST['confirm_password'] ?? '';
                
                if (empty($current) || empty($new) || empty($confirm)) {
                    $error = 'All password fields are required';
                } elseif ($new !== $confirm) {
                    $error = 'New passwords do not match';
                } elseif (strlen($new) < 6) {
                    $error = 'Password must be at least 6 characters';
                } else {
                    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    $user = $stmt->fetch();
                    
                    if ($user && password_verify($current, $user['password'])) {
                        $hash = password_hash($new, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([$hash, $_SESSION['user_id']]);
                        logActivity($_SESSION['user_id'], 'Change Password', 'Changed account password');
                        $success = 'Password changed successfully';
                    } else {
                        $error = 'Current password is incorrect';
                    }
                }
                break;
        }
    }
}

$settings = [
    'school_name' => getSetting('school_name'),
    'school_address' => getSetting('school_address'),
    'school_phone' => getSetting('school_phone'),
    'school_email' => getSetting('school_email'),
    'timezone' => getSetting('timezone')
];

$timezones = timezone_identifiers_list();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo SITE_NAME; ?></title>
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
                <a href="settings.php" class="menu-item active"><i class="fas fa-cog"></i><span>Settings</span></a>
                <a href="../logout.php" class="menu-item" style="color: #ef4444;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar"><i class="fas fa-bars"></i></button>
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Settings</span></div>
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
                    <div class="page-title"><h2>System Settings</h2><p>Configure your school management system</p></div>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($success); ?></div>
                <?php endif; ?>
                
                <div class="grid-2">
                    <div class="card">
                        <div class="card-header"><h3 class="card-title"><i class="fas fa-school" style="color: var(--primary); margin-right: 8px;"></i>School Information</h3></div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_settings">
                                <div class="form-group">
                                    <label class="form-label">School Name</label>
                                    <input type="text" name="school_name" class="form-control" value="<?php echo sanitize($settings['school_name']); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Address</label>
                                    <textarea name="school_address" class="form-control" rows="2"><?php echo sanitize($settings['school_address']); ?></textarea>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Phone</label>
                                        <input type="text" name="school_phone" class="form-control" value="<?php echo sanitize($settings['school_phone']); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="school_email" class="form-control" value="<?php echo sanitize($settings['school_email']); ?>">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Timezone</label>
                                    <select name="timezone" class="form-control">
                                        <?php foreach ($timezones as $tz): ?>
                                            <option value="<?php echo $tz; ?>" <?php echo $settings['timezone'] === $tz ? 'selected' : ''; ?>><?php echo $tz; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
                            </form>
                        </div>
                    </div>
                    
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
                </div>
                
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle" style="color: var(--info); margin-right: 8px;"></i>System Information</h3></div>
                    <div class="card-body">
                        <div class="grid-2">
                            <div>
                                <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
                                <p><strong>Database:</strong> MySQL</p>
                                <p><strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></p>
                            </div>
                            <div>
                                <p><strong>Current Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                                <p><strong>Timezone:</strong> <?php echo date_default_timezone_get(); ?></p>
                                <p><strong>Document Root:</strong> <?php echo $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown'; ?></p>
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
