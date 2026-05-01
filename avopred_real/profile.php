<?php

require_once 'helpers.php';
require_once 'connection.php';

require_login();

$userId = current_user_id();
$error = null;
$flashMessages = consume_flash_messages();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bio = trim((string) ($_POST['bio'] ?? ''));

    if (strlen($bio) > 500) {
        $error = 'Bio must be 500 characters or fewer.';
    } else {
        try {
            $newProfilePicture = store_image_upload($_FILES['profile_pic'] ?? []);

            if ($newProfilePicture !== null) {
                $stmt = $conn->prepare('UPDATE user_signin SET bio = ?, profile_pic = ? WHERE id = ?');
                $stmt->bind_param('ssi', $bio, $newProfilePicture, $userId);
            } else {
                $stmt = $conn->prepare('UPDATE user_signin SET bio = ? WHERE id = ?');
                $stmt->bind_param('si', $bio, $userId);
            }

            $stmt->execute();
            $stmt->close();

            add_flash('success', 'Profile updated successfully.');
            redirect('profile.php');
        } catch (Throwable $throwable) {
            $error = $throwable->getMessage();
        }
    }
}

$stmt = $conn->prepare(
    'SELECT id, lastname, firstname, dob, email, gender, contact, profile_pic, bio, role
     FROM user_signin
     WHERE id = ?
     LIMIT 1'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if ($user === null) {
    add_flash('error', 'The requested profile could not be found.');
    redirect('logout.php');
}

$profileImage = 'images/myprofile.jpg';
if (!empty($user['profile_pic']) && file_exists(__DIR__ . DIRECTORY_SEPARATOR . $user['profile_pic'])) {
    $profileImage = $user['profile_pic'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile | AVOPRED</title>
    <link rel="stylesheet" href="css/profile.css">
    <link rel="shortcut icon" href="images/favicon.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="profile-container">
    <?php foreach ($flashMessages as $message): ?>
        <div class="alert alert-<?php echo e($message['type']); ?>">
            <?php echo e($message['message']); ?>
        </div>
    <?php endforeach; ?>

    <?php if ($error !== null): ?>
        <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="profile-top">
        <img src="<?php echo e($profileImage); ?>" class="profile-img" alt="Profile picture">

        <div class="profile-info">
            <h2><?php echo e($user['firstname'] . ' ' . $user['lastname']); ?>
            <small style="font-size:14px; color:gray;">
                (<?php echo e(ucfirst($user['role'])); ?>)
            </small>
        </h2>
            <p class="bio"><?php echo e($user['bio'] ?: 'Tell us a little about yourself.'); ?></p>
            <button class="edit-btn btn btn-success" data-bs-toggle="modal" data-bs-target="#editModal">Edit Profile</button>
        </div>
    </div>

    <div class="details">
        <h3>Personal Details</h3>
        <p><strong>Email:</strong> <?php echo e($user['email']); ?></p>
        <p><strong>Birthday:</strong> <?php echo e($user['dob']); ?></p>
        <p><strong>Contact:</strong> <?php echo e($user['contact']); ?></p>
        <p><strong>Gender:</strong> <?php echo e($user['gender']); ?></p>
        <p><strong>Role:</strong> 
            <span style="color: <?php echo $user['role'] === 'admin' ? 'red' : 'green'; ?>;">
        <?php echo e(ucfirst($user['role'])); ?>
    </span>
</p>
    </div>

    <div class="profile-actions">
        <a href="home.php" class="buttons">Home</a>
        <a href="dashboard.php" class="buttons">Prediction</a>
        <a href="logout.php" class="buttons secondary-btn">Logout</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title">Edit Profile</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <form action="profile.php" method="POST" enctype="multipart/form-data">
        <div class="modal-body">
          <div class="mb-3">
            <label>Bio</label>
            <textarea name="bio" class="form-control" maxlength="500"><?php echo e($user['bio'] ?? ''); ?></textarea>
          </div>
          <div class="mb-3">
            <label>Profile Picture</label>
            <input type="file" name="profile_pic" class="form-control" accept="image/png,image/jpeg,image/webp">
          </div>
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Save Changes</button>
        </div>
      </form>

    </div>
  </div>
</div>

</body>
</html>
