<?php

require_once 'helpers.php';

$flashMessages = consume_flash_messages();
$loggedIn = is_logged_in();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AVOPRED | Home</title>
    <link rel="stylesheet" href="css/home.css">
    <link rel="shortcut icon" href="images/favicon.png" type="image/x-icon">
</head>
<body>

    <aside class="sidebar">
        <h2 class="logo"><span>&#129361;</span> AVOPRED</h2>

        <a href="home.php" class="active">Home</a>
        <a href="dashboard.php">Prediction</a>
        <?php if ($loggedIn && ($_SESSION['role'] ?? '') === 'admin'): ?>
            <a href="admin_access.php">All User Predictions</a>
        <?php endif; ?>
        <?php if ($loggedIn): ?>
            <a href="profile.php">Profile</a>
            <a href="about.php">About</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Log in</a>
            <a href="register.php">Register</a>
            <a href="about.php">About</a>
        <?php endif; ?>
    </aside>

    <main class="main-content">
        <h1>Welcome to AVOPRED</h1>

        <?php foreach ($flashMessages as $message): ?>
            <div class="alert alert-<?php echo e($message['type']); ?>">
                <?php echo e($message['message']); ?>
            </div>
        <?php endforeach; ?>

        <div class="home-center">
            <img src="images/avocado.png" alt="AVOPRED logo">

            <p>
                AVOPRED is a web-based avocado ripeness prediction system that uses measurable
                fruit parameters such as firmness, hue, saturation, brightness, sound, weight,
                and size to classify ripeness stages.
            </p>

            <?php if ($loggedIn): ?>
                <a href="dashboard.php" class="cta-btn">Open Prediction Dashboard</a>
            <?php else: ?>
                <div class="cta-group">
                    <a href="login.php" class="cta-btn">Log In</a>
                    <a href="register.php" class="cta-btn secondary">Create Account</a>
                </div>
            <?php endif; ?>
        </div>

        <footer>
            &copy; 2026 Avocado Ripeness Prediction System
        </footer>
    </main>

</body>
</html>
