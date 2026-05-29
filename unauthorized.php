<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unauthorized Access - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .error-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1e3a8a 0%, #0f766e 100%);
            padding: 20px;
        }
        .error-card {
            background: white;
            border-radius: 16px;
            padding: 50px;
            text-align: center;
            max-width: 450px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .error-icon {
            font-size: 5rem;
            color: #dc2626;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="error-page">
        <div class="error-card">
            <div class="error-icon"><i class="fas fa-lock"></i></div>
            <h1 style="color: var(--dark); margin-bottom: 10px;">Access Denied</h1>
            <p style="color: var(--gray); margin-bottom: 25px;">You do not have permission to access this page. Please contact your administrator if you believe this is an error.</p>
            <a href="index.php" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Go to Login</a>
        </div>
    </div>
</body>
</html>
