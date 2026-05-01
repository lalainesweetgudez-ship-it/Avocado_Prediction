<?php

require_once 'helpers.php';
require_once 'connection.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$tokenHash = $token !== '' ? hash('sha256', $token) : '';
$resetLinkExpired = false;
$tokenRecord = null;
$error = null;
$success = null;

if ($tokenHash !== '') {
    $stmt = $conn->prepare(
        'SELECT prt.id, prt.user_id, prt.expires_at, prt.used_at, us.email
         FROM password_reset_tokens prt
         INNER JOIN user_signin us ON us.id = prt.user_id
         WHERE prt.token_hash = ?
         LIMIT 1'
    );
    $stmt->bind_param('s', $tokenHash);
    $stmt->execute();
    $result = $stmt->get_result();
    $tokenRecord = $result->fetch_assoc();
    $stmt->close();

    if ($tokenRecord !== null) {
        $expiresAt = strtotime((string) $tokenRecord['expires_at']);
        $usedAt = $tokenRecord['used_at'];

        if ($usedAt !== null || $expiresAt === false || $expiresAt < time()) {
            $resetLinkExpired = true;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($token === '' || $tokenRecord === null || $resetLinkExpired) {
        $error = 'This password reset link is invalid or expired.';
    } elseif (strlen($password) < 8) {
        $error = 'Your new password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'The password confirmation does not match.';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $conn->begin_transaction();

        try {
            $updateUser = $conn->prepare('UPDATE user_signin SET password = ? WHERE id = ?');
            $updateUser->bind_param('si', $hashedPassword, $tokenRecord['user_id']);
            $updateUser->execute();
            $updateUser->close();

            $consumeToken = $conn->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?');
            $consumeToken->bind_param('i', $tokenRecord['id']);
            $consumeToken->execute();
            $consumeToken->close();

            $conn->commit();

            add_flash('success', 'Password updated successfully. You can now log in.');
            redirect('login.php');
        } catch (Throwable $throwable) {
            $conn->rollback();
            $error = 'The password could not be updated right now. Please try again.';
        }
    }
}

$flashMessages = consume_flash_messages();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AVOPRED | Reset Password</title>
    <link rel="stylesheet" href="css/forgot.css">
    <link rel="stylesheet" href="css/auth-password.css">
    <link rel="shortcut icon" href="images/favicon.png" type="image/x-icon">
</head>
<body>

    <div class="forgot-wrapper">
        <div class="forgot-card">
            <div class="logo-section">
                <img src="images/avocado.png" alt="Avocado Logo">
                <h1>Avocado Ripeness Prediction System</h1>
                <p>Choose a new password</p>
            </div>

            <?php foreach ($flashMessages as $message): ?>
                <div class="alert alert-<?php echo e($message['type']); ?>">
                    <?php echo e($message['message']); ?>
                </div>
            <?php endforeach; ?>

            <?php if ($error !== null): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <?php if ($success !== null): ?>
                <div class="alert alert-success"><?php echo e($success); ?></div>
            <?php endif; ?>

            <?php if ($token === '' || $tokenRecord === null || $resetLinkExpired): ?>
                <div class="alert alert-error">This reset link is not available anymore. Request a new one below.</div>
                <div class="switch-page">
                    <a href="forgot.php">Request a new reset link</a>
                </div>
            <?php else: ?>
                <form action="reset_password.php" method="POST">
                    <input type="hidden" name="token" value="<?php echo e($token); ?>">

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" value="<?php echo e($tokenRecord['email']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label>New Password</label>
                        <div class="password-field">
                            <input type="password" id="reset-password" name="password" class="password-input" placeholder="Enter a new password" minlength="8" required>
                            <button type="button" class="password-toggle" data-target="reset-password" aria-label="Show password" title="Show password">
                                <span class="password-toggle-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" focusable="false">
                                        <path d="M12 5C6.5 5 2.1 8.4 1 12c1.1 3.6 5.5 7 11 7s9.9-3.4 11-7c-1.1-3.6-5.5-7-11-7Zm0 11.2A4.2 4.2 0 1 1 12 7.8a4.2 4.2 0 0 1 0 8.4Zm0-6.5A2.3 2.3 0 1 0 12 14.3a2.3 2.3 0 0 0 0-4.6Z"/>
                                    </svg>
                                </span>
                                <span class="password-toggle-text">Show</span>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Confirm Password</label>
                        <div class="password-field">
                            <input type="password" id="reset-confirm-password" name="confirm_password" class="password-input" placeholder="Confirm your new password" minlength="8" required>
                            <button type="button" class="password-toggle" data-target="reset-confirm-password" aria-label="Show password" title="Show password">
                                <span class="password-toggle-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" focusable="false">
                                        <path d="M12 5C6.5 5 2.1 8.4 1 12c1.1 3.6 5.5 7 11 7s9.9-3.4 11-7c-1.1-3.6-5.5-7-11-7Zm0 11.2A4.2 4.2 0 1 1 12 7.8a4.2 4.2 0 0 1 0 8.4Zm0-6.5A2.3 2.3 0 1 0 12 14.3a2.3 2.3 0 0 0 0-4.6Z"/>
                                    </svg>
                                </span>
                                <span class="password-toggle-text">Show</span>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="forgot-btn">Update Password</button>
                </form>

                <div class="switch-page">
                    Remembered it?
                    <a href="login.php">Back to Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="js/password-toggle.js"></script>
</body>
</html>
