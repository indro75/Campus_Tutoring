<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Tutoring Matcher</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-graduation-cap"></i>
                <span>TutorMatch</span>
            </div>
            
            <?php if (isLoggedIn()): ?>
            <div class="nav-menu">
                <div class="nav-user">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                    </div>
                    <div class="user-info">
                        <span class="user-name"><?php echo sanitize($_SESSION['full_name']); ?></span>
                        <span class="user-role"><?php echo strtolower($_SESSION['role']); ?></span>
                    </div>
                </div>
                <a href="../logout.php" class="btn btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
            <?php endif; ?>
        </div>
    </nav>

    <?php
    $msg = getMessage();
    if ($msg):
    ?>
    <div class="alert alert-<?php echo $msg['type']; ?> alert-dismissible">
        <span><?php echo sanitize($msg['message']); ?></span>
        <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
    </div>
    <?php endif; ?>

    <main class="main-content">