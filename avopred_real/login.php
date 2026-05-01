<?php

require_once 'helpers.php';
require_once 'connection.php';

if (is_logged_in()) {
    redirect('home.php');
}

$error = null;
$flashMessages = consume_flash_messages();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = normalize_email((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password === '') {
        $error = 'Please enter your password.';
    } else {
        $stmt = $conn->prepare(
            'SELECT id, firstname, lastname, email, password, role
             FROM user_signin
             WHERE email = ?
             LIMIT 1'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user === null || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } else {
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['firstname'];
            $_SESSION['role'] = $user['role'];
            if ($user['role'] === 'admin') {
            add_flash('success', 'Welcome back, Admin!');
                redirect('admin.php');
            } else {
            add_flash('success', 'Welcome back, ' . $user['firstname'] . '!');
                redirect('home.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AVOPRED | Login</title>
    <link rel="stylesheet" href="css/login.css">
    <link rel="stylesheet" href="css/auth-password.css">
    <link rel="shortcut icon" href="images/favicon.png" type="image/x-icon">
</head>
<body>

    <div class="login-wrapper">
        <div class="login-card">
            <div class="logo-section">
                <img src="images/avocado.png" alt="Avocado Logo">
                <h1>Avocado Ripeness Prediction System</h1>
                <p>Research-Based Fruit Classification System</p>
            </div>

            <?php foreach ($flashMessages as $message): ?>
                <div class="alert alert-<?php echo e($message['type']); ?>">
                    <?php echo e($message['message']); ?>
                </div>
            <?php endforeach; ?>

            <?php if ($error !== null): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter your email" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="password-field">
                        <input type="password" id="login-password" name="password" class="password-input" placeholder="Enter your password" required>
                        <button type="button" class="password-toggle" data-target="login-password" aria-label="Show password" title="Show password">
                            <span class="password-toggle-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false">
                                    <path d="M12 5C6.5 5 2.1 8.4 1 12c1.1 3.6 5.5 7 11 7s9.9-3.4 11-7c-1.1-3.6-5.5-7-11-7Zm0 11.2A4.2 4.2 0 1 1 12 7.8a4.2 4.2 0 0 1 0 8.4Zm0-6.5A2.3 2.3 0 1 0 12 14.3a2.3 2.3 0 0 0 0-4.6Z"/>
                                </svg>
                            </span>
                            <span class="password-toggle-text">Show</span>
                        </button>
                    </div>
                </div>

                <div class="form-links">
                    <a href="forgot.php" class="forgot-link">Forgot Password?</a>
                    <a href="register.php" class="register-link">Register</a>
                </div>

                <button type="submit" class="login-btn">Login</button>
            </form>

            <div class="footer">
                &copy; 2026 Avocado Ripeness Prediction System
            </div>

        </div>
    </div>

    <script src="js/password-toggle.js"></script>
</body>
</html>
