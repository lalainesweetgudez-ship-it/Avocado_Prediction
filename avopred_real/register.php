<?php

require_once 'helpers.php';
require_once 'connection.php';

$error = null;
$formValues = [
    'lastname' => '',
    'firstname' => '',
    'dob' => '',
    'email' => '',
    'gender' => '',
    'contact' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formValues = [
        'lastname' => normalize_name((string) ($_POST['lastname'] ?? '')),
        'firstname' => normalize_name((string) ($_POST['firstname'] ?? '')),
        'dob' => (string) ($_POST['dob'] ?? ''),
        'email' => normalize_email((string) ($_POST['email'] ?? '')),
        'gender' => strtoupper(trim((string) ($_POST['gender'] ?? ''))),
        'contact' => trim((string) ($_POST['contact'] ?? '')),
    ];

    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($formValues['lastname'] === '' || $formValues['firstname'] === '') {
        $error = 'First name and last name are required.';
    } elseif (!preg_match('/^[A-Za-z\s]+$/', $formValues['lastname']) || !preg_match('/^[A-Za-z\s]+$/', $formValues['firstname'])) {
        $error = 'Names may only contain letters and spaces.';
    } elseif ($formValues['dob'] === '') {
        $error = 'Please provide your date of birth.';
    } elseif (!filter_var($formValues['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!in_array($formValues['gender'], ['M', 'F'], true)) {
        $error = 'Please choose a valid gender.';
    } elseif (!validate_contact_number($formValues['contact'])) {
        $error = 'Contact number must follow the format 09XXXXXXXXX.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $checkEmail = $conn->prepare('SELECT id FROM user_signin WHERE email = ? LIMIT 1');
        $checkEmail->bind_param('s', $formValues['email']);
        $checkEmail->execute();
        $existingUser = $checkEmail->get_result()->fetch_assoc();
        $checkEmail->close();

        if ($existingUser !== null) {
            $error = 'That email address is already registered.';
        } else {
            try {
                $profilePicture = store_image_upload($_FILES['profile_pic'] ?? []);
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    'INSERT INTO user_signin
                        (lastname, firstname, dob, email, password, gender, contact, profile_pic, bio)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );

                $bio = null;
                $stmt->bind_param(
                    'sssssssss',
                    $formValues['lastname'],
                    $formValues['firstname'],
                    $formValues['dob'],
                    $formValues['email'],
                    $hashedPassword,
                    $formValues['gender'],
                    $formValues['contact'],
                    $profilePicture,
                    $bio
                );
                $stmt->execute();
                $newUserId = (int) $stmt->insert_id;
                $stmt->close();

                $_SESSION['user_id'] = $newUserId;
                $_SESSION['user_name'] = $formValues['firstname'];
                add_flash('success', 'Registration successful. Welcome to AVOPRED, ' . $formValues['firstname'] . '!');
                redirect('dashboard.php');
            } catch (Throwable $throwable) {
                $error = $throwable->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AVOPRED | Register</title>
    <link rel="stylesheet" href="css/register.css">
    <link rel="stylesheet" href="css/auth-password.css">
    <link rel="shortcut icon" href="images/favicon.png" type="image/x-icon">
</head>
<body>

<div class="register-wrapper">
    <div class="register-card">

        <div class="logo-section">
            <img src="images/avocado.png" alt="Avocado Logo">
            <h1>Avocado Ripeness Prediction System</h1>
            <p>Create Your Account</p>
        </div>

        <form action="register.php" method="POST" enctype="multipart/form-data">
            <?php if ($error !== null): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <div class="form-group">
                <input type="text" name="lastname" pattern="[A-Za-z\s]+" placeholder="Enter your last name" value="<?php echo e($formValues['lastname']); ?>" required>
            </div>

            <div class="form-group">
                <input type="text" name="firstname" pattern="[A-Za-z\s]+" placeholder="Enter your first name" value="<?php echo e($formValues['firstname']); ?>" required>
            </div>

            <div class="form-group">
                <input type="date" name="dob" placeholder="Date of Birth" max="<?php echo e(date('Y-m-d')); ?>" value="<?php echo e($formValues['dob']); ?>" required>
            </div>

            <div class="form-group">
                <select name="gender" required>
                    <option value="" disabled <?php echo $formValues['gender'] === '' ? 'selected' : ''; ?>>Gender</option>
                    <option value="M" <?php echo $formValues['gender'] === 'M' ? 'selected' : ''; ?>>M</option>
                    <option value="F" <?php echo $formValues['gender'] === 'F' ? 'selected' : ''; ?>>F</option>
                </select>
            </div>

            <div class="form-group">
                <input type="file" name="profile_pic" accept="image/png,image/jpeg,image/webp">
            </div>

            <div class="form-group">
                <input type="text" name="contact" placeholder="09XXXXXXXXX" inputmode="numeric" maxlength="11" value="<?php echo e($formValues['contact']); ?>" required>
            </div>

            <div class="form-group">
                <input type="email" name="email" placeholder="Enter your email" value="<?php echo e($formValues['email']); ?>" required>
            </div>

            <div class="form-group">
                <div class="password-field">
                    <input type="password" id="register-password" name="password" class="password-input" placeholder="Create password" minlength="8" required>
                    <button type="button" class="password-toggle" data-target="register-password" aria-label="Show password" title="Show password">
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
                <div class="password-field">
                    <input type="password" id="register-confirm-password" name="confirm_password" class="password-input" placeholder="Confirm password" minlength="8" required>
                    <button type="button" class="password-toggle" data-target="register-confirm-password" aria-label="Show password" title="Show password">
                        <span class="password-toggle-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" focusable="false">
                                <path d="M12 5C6.5 5 2.1 8.4 1 12c1.1 3.6 5.5 7 11 7s9.9-3.4 11-7c-1.1-3.6-5.5-7-11-7Zm0 11.2A4.2 4.2 0 1 1 12 7.8a4.2 4.2 0 0 1 0 8.4Zm0-6.5A2.3 2.3 0 1 0 12 14.3a2.3 2.3 0 0 0 0-4.6Z"/>
                            </svg>
                        </span>
                        <span class="password-toggle-text">Show</span>
                    </button>
                </div>
            </div>

            <button type="submit" class="register-btn">Register</button>
        </form>

        <div class="switch-page">
            Already have an account?
            <a href="login.php">Login</a>
        </div>
    </div>
</div>

<script src="js/password-toggle.js"></script>
</body>
</html>
