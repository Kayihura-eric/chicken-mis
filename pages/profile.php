<?php
/**
 * User Profile Page
 * Allow user to update their profile and change password
 */

$page_title = 'My Profile';
include '../includes/header.php';

$success = '';
$error = '';

// Get current user data
$user_id = getCurrentUserId();
$query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'update_profile') {
        $username = sanitize($_POST['username'] ?? '');
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        
        // Validate inputs
        if (empty($username) || empty($full_name)) {
            $error = 'Username and full name are required';
        } else {
            // Check if username is taken by another user
            $checkQuery = "SELECT id FROM users WHERE username = ? AND id != ?";
            $checkStmt = mysqli_prepare($conn, $checkQuery);
            mysqli_stmt_bind_param($checkStmt, "si", $username, $user_id);
            mysqli_stmt_execute($checkStmt);
            $checkResult = mysqli_stmt_get_result($checkStmt);
            
            if (mysqli_num_rows($checkResult) > 0) {
                $error = 'Username is already taken by another user';
            } else {
                // Update profile
                $updateQuery = "UPDATE users SET username = ?, full_name = ?, email = ? WHERE id = ?";
                $updateStmt = mysqli_prepare($conn, $updateQuery);
                mysqli_stmt_bind_param($updateStmt, "sssi", $username, $full_name, $email, $user_id);
                
                if (mysqli_stmt_execute($updateStmt)) {
                    $success = 'Profile updated successfully!';
                    // Refresh user data
                    $_SESSION['username'] = $username;
                    $user['username'] = $username;
                    $user['full_name'] = $full_name;
                    $user['email'] = $email;
                } else {
                    $error = 'Failed to update profile. Please try again.';
                }
            }
        }
    }
    
    elseif ($_POST['action'] === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate inputs
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match';
        } elseif (strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters';
        } else {
            // Verify current password
            if (password_verify($current_password, $user['password'])) {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $updateQuery = "UPDATE users SET password = ? WHERE id = ?";
                $updateStmt = mysqli_prepare($conn, $updateQuery);
                mysqli_stmt_bind_param($updateStmt, "si", $hashed_password, $user_id);
                
                if (mysqli_stmt_execute($updateStmt)) {
                    $success = 'Password changed successfully!';
                } else {
                    $error = 'Failed to change password. Please try again.';
                }
            } else {
                $error = 'Current password is incorrect';
            }
        }
    }
}
?>

<?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>

<!-- Profile Information -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title"><i class="fas fa-user-edit"></i> Profile Information</h2>
    </div>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="update_profile">
        
        <div class="form-group">
            <label for="username"><i class="fas fa-user"></i> Username *</label>
            <input type="text" name="username" id="username" 
                   class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" 
                   required pattern="[a-zA-Z0-9_]+" 
                   title="Username can only contain letters, numbers, and underscores">
            <small style="color: #64748b;">Letters, numbers, and underscores only</small>
        </div>
        
        <div class="form-group">
            <label for="full_name"><i class="fas fa-id-card"></i> Full Name *</label>
            <input type="text" name="full_name" id="full_name" 
                   class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
            <input type="email" name="email" id="email" 
                   class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
        </div>
        
        <div class="btn-group">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
        </div>
    </form>
</div>

<!-- Change Password -->
<div class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h2 class="card-title"><i class="fas fa-lock"></i> Change Password</h2>
    </div>
    
    <div class="alert alert-info">
        <strong><i class="fas fa-info-circle"></i> Password Requirements:</strong><br>
        • Minimum 6 characters<br>
        • Use a strong password for security
    </div>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="change_password">
        
        <div class="form-group">
            <label for="current_password"><i class="fas fa-key"></i> Current Password *</label>
            <input type="password" name="current_password" id="current_password" 
                   class="form-control" required autocomplete="current-password">
        </div>
        
        <div class="form-group">
            <label for="new_password"><i class="fas fa-lock"></i> New Password *</label>
            <input type="password" name="new_password" id="new_password" 
                   class="form-control" minlength="6" required autocomplete="new-password">
        </div>
        
        <div class="form-group">
            <label for="confirm_password"><i class="fas fa-check-circle"></i> Confirm New Password *</label>
            <input type="password" name="confirm_password" id="confirm_password" 
                   class="form-control" minlength="6" required autocomplete="new-password">
        </div>
        
        <div class="btn-group">
            <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Change Password</button>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
