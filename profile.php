<?php
require_once 'security.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

require_once 'db.php';

$user_id = (int)$_SESSION['user_id'];

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verify_csrf()) {
        $error_msg = 'Invalid request. Please refresh and try again.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $password = trim((string)($_POST['password'] ?? ''));

        if ($name === '' || $phone === '') {
            $error_msg = 'Name and phone are required.';
        } elseif ($password !== '' && strlen($password) < 6) {
            $error_msg = 'New password must be at least 6 characters.';
        } else {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = mysqli_prepare($conn, "UPDATE USERS SET Name = ?, Phone = ?, Password = ? WHERE UserID = ?");
                mysqli_stmt_bind_param($stmt, "sssi", $name, $phone, $hash, $user_id);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE USERS SET Name = ?, Phone = ? WHERE UserID = ?");
                mysqli_stmt_bind_param($stmt, "ssi", $name, $phone, $user_id);
            }
            if ($stmt && mysqli_stmt_execute($stmt)) {
                $success_msg = 'Profile updated successfully.';
            } else {
                error_log("Profile update failed: " . ($stmt ? mysqli_stmt_error($stmt) : mysqli_error($conn)));
                $error_msg = 'Error updating profile. Please try again.';
            }
            if ($stmt) mysqli_stmt_close($stmt);
        }
    }
}

$ustmt = mysqli_prepare($conn, "SELECT UserID, Name, Email, Phone, Role FROM USERS WHERE UserID = ? LIMIT 1");
mysqli_stmt_bind_param($ustmt, "i", $user_id);
mysqli_stmt_execute($ustmt);
$res = mysqli_stmt_get_result($ustmt);
$user = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($ustmt);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>My Profile</title>
    <link rel="stylesheet" href="style.css">
    <style>.container{padding:20px;} table{width:auto;}</style>
</head>
<body>
    <div class="container">
        <h2>My Profile</h2>
        <?php if ($success_msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
        <?php if ($error_msg): ?><div class="alert alert-error"><?php echo htmlspecialchars($error_msg); ?></div><?php endif; ?>
        <?php if ($user): ?>
            <form method="POST" action="profile.php">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input id="name" name="name" type="text" value="<?php echo htmlspecialchars($user['Name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email (readonly)</label>
                        <input id="email" type="email" value="<?php echo htmlspecialchars($user['Email']); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input id="phone" name="phone" type="text" value="<?php echo htmlspecialchars($user['Phone']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="password">New Password (leave blank to keep)</label>
                        <input id="password" name="password" type="password" placeholder="Enter new password">
                    </div>
                </div>
                <div style="margin-top:12px;">
                    <button class="btn btn-primary" type="submit" name="update_profile">Update Profile</button>
                    <a href="user_dashboard.php" class="btn" style="background:#eee; margin-left:8px;">Back</a>
                </div>
            </form>
        <?php else: ?>
            <p>User not found.</p>
        <?php endif; ?>
    </div>
</body>
</html>
