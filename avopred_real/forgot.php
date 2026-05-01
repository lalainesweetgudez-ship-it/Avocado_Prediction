<?php

require_once 'helpers.php';
require_once 'connection.php';

$error = null;
$success = null;
$resetLink = null;
$email = '';
$flashMessages = consume_flash_messages();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = normalize_email((string) ($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM user_signin WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        $success = 'If the email exists in the system, a reset link has been prepared.';

        if ($user !== null) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 day'));

            $deleteExisting = $conn->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
            $deleteExisting->bind_param('i', $user['id']);
            $deleteExisting->execute();
            $deleteExisting->close();

            $insertToken = $conn->prepare(
                'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                 VALUES (?, ?, ?)'
            );
            $insertToken->bind_param('iss', $user['id'], $tokenHash, $expiresAt);
            $insertToken->execute();
            $insertToken->close();

            $resetLink = build_reset_link($token);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AVOPRED | Forgot Password</title>
    <link rel="stylesheet" href="css/forgot.css">
    <link rel="shortcut icon" href="images/favicon.png" type="image/x-icon">
</head>
<body>

    <div class="forgot-wrapper">
        <div class="forgot-card">

            <div class="logo-section">
                <img src="images/avocado.png" alt="Avocado Logo">
                <h1>Avocado Ripeness Prediction System</h1>
                <p>Password Recovery</p>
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

            <?php if ($resetLink !== null): ?>
                <div class="alert alert-info">
                    Local development mode does not send email automatically yet. Use this reset link:
                    <a href="<?php echo e($resetLink); ?>" class="inline-link">Reset Password</a>
                </div>
            <?php endif; ?>

            <form action="forgot.php" method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter your registered email" value="<?php echo e($email); ?>" required>
                </div>

                <button type="submit" class="forgot-btn">
                    Generate Reset Link
                </button>

            </form>

            <div class="switch-page">
                Remember your password?
                <a href="login.php">Back to Login</a>
            </div>
        </div>
    </div>

</body>
</html>
