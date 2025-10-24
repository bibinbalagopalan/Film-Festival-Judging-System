<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/UserProfile.php';

Auth::checkAuth();
if (!Auth::isJudge()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$profile = new UserProfile($db);

$user_id = $_SESSION['user_id'];
$user_profile = $profile->getProfile($user_id);

$message = '';
$message_type = '';

// Handle profile update
if (isset($_POST['update_profile'])) {
    $profile->id = $user_id;
    $profile->name = $_POST['name'];
    $profile->email = $_POST['email'];
    $profile->phone = $_POST['phone'];
    
    // Check if email is unique
    if (!$profile->isEmailUnique($profile->email, $user_id)) {
        $message = "Email address is already in use by another user.";
        $message_type = 'danger';
    } else {
        if ($profile->updateProfile()) {
            // Update session with new name
            $_SESSION['user_name'] = $profile->name;
            $_SESSION['user_email'] = $profile->email;
            
            $message = "Profile updated successfully!";
            $message_type = 'success';
            // Refresh profile data
            $user_profile = $profile->getProfile($user_id);
        } else {
            $message = "Error updating profile. Please try again.";
            $message_type = 'danger';
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $profile->id = $user_id;
    $profile->current_password = $_POST['current_password'];
    $profile->new_password = $_POST['new_password'];
    $profile->confirm_password = $_POST['confirm_password'];
    
    // Validate passwords
    if (empty($profile->current_password)) {
        $message = "Current password is required.";
        $message_type = 'danger';
    } elseif (empty($profile->new_password)) {
        $message = "New password is required.";
        $message_type = 'danger';
    } elseif (strlen($profile->new_password) < 6) {
        $message = "New password must be at least 6 characters long.";
        $message_type = 'danger';
    } elseif ($profile->new_password !== $profile->confirm_password) {
        $message = "New password and confirmation password do not match.";
        $message_type = 'danger';
    } elseif (!$profile->verifyCurrentPassword($user_id)) {
        $message = "Current password is incorrect.";
        $message_type = 'danger';
    } else {
        if ($profile->changePassword()) {
            $message = "Password changed successfully!";
            $message_type = 'success';
        } else {
            $message = "Error changing password. Please try again.";
            $message_type = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Film Festival Judge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .profile-card {
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .profile-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 2rem;
        }
        .avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 1rem;
        }
        .nav-pills .nav-link.active {
            background-color: #28a745;
            border-color: #28a745;
        }
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 2px;
        }
        .strength-weak { background-color: #dc3545; width: 25%; }
        .strength-medium { background-color: #ffc107; width: 50%; }
        .strength-strong { background-color: #28a745; width: 75%; }
        .strength-very-strong { background-color: #20c997; width: 100%; }
    </style>
</head>
<body class="mobile-optimized">
    <nav class="navbar navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-user-circle"></i> Judge Profile
            </a>
            <div class="d-flex">
                <span class="navbar-text me-3 d-none d-sm-block">
                    <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </span>
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card profile-card">
            <div class="profile-header text-center">
                <div class="avatar">
                    <i class="fas fa-user-tie"></i>
                </div>
                <h3><?php echo htmlspecialchars($user_profile['name']); ?></h3>
                <p class="mb-0">Film Festival Judge</p>
                <small>Member since <?php echo date('F Y', strtotime($user_profile['created_at'])); ?></small>
            </div>
            
            <div class="card-body">
                <ul class="nav nav-pills mb-4" id="profileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab">
                            <i class="fas fa-user-edit"></i> Edit Profile
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab">
                            <i class="fas fa-lock"></i> Change Password
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="profileTabsContent">
                    <!-- Edit Profile Tab -->
                    <div class="tab-pane fade show active" id="profile" role="tabpanel">
                        <form method="post">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Full Name *</label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo htmlspecialchars($user_profile['name']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address *</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($user_profile['email']); ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="text" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($user_profile['phone'] ?? ''); ?>"
                                               placeholder="Optional phone number">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">User Role</label>
                                        <input type="text" class="form-control" value="Judge" readonly>
                                        <small class="form-text text-muted">Your role as a film festival judge</small>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" name="update_profile" class="btn btn-success">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                        </form>
                    </div>

                    <!-- Change Password Tab -->
                    <div class="tab-pane fade" id="password" role="tabpanel">
                        <form method="post">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Current Password *</label>
                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                        <div class="form-text">Enter your current password to make changes</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">New Password *</label>
                                        <input type="password" class="form-control" id="new_password" name="new_password" 
                                               minlength="6" required onkeyup="checkPasswordStrength(this.value)">
                                        <div class="password-strength" id="passwordStrength"></div>
                                        <div class="form-text">Minimum 6 characters</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Confirm New Password *</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                               minlength="6" required onkeyup="checkPasswordMatch()">
                                        <div class="form-text" id="passwordMatchText"></div>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" name="change_password" class="btn btn-warning">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Judge Statistics -->
        <div class="row mt-4">
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-primary">
                    <div class="card-body text-center">
                        <?php
                        $assigned_films = $db->prepare("SELECT COUNT(*) FROM judge_assignments WHERE judge_id = ?");
                        $assigned_films->execute([$user_id]);
                        ?>
                        <h3><?php echo $assigned_films->fetchColumn(); ?></h3>
                        <p>Films Assigned</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-success">
                    <div class="card-body text-center">
                        <?php
                        $scored_films = $db->prepare("SELECT COUNT(*) FROM scores WHERE judge_id = ?");
                        $scored_films->execute([$user_id]);
                        ?>
                        <h3><?php echo $scored_films->fetchColumn(); ?></h3>
                        <p>Films Scored</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-info">
                    <div class="card-body text-center">
                        <h3><?php echo date('M Y'); ?></h3>
                        <p>Current Month</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('passwordStrength');
            let strength = 0;
            
            if (password.length >= 6) strength++;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthBar.className = 'password-strength ';
            if (password.length === 0) {
                strengthBar.style.width = '0%';
            } else if (strength <= 2) {
                strengthBar.className += 'strength-weak';
            } else if (strength <= 3) {
                strengthBar.className += 'strength-medium';
            } else if (strength <= 4) {
                strengthBar.className += 'strength-strong';
            } else {
                strengthBar.className += 'strength-very-strong';
            }
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchText = document.getElementById('passwordMatchText');
            
            if (confirmPassword.length === 0) {
                matchText.textContent = '';
                matchText.className = 'form-text';
            } else if (password === confirmPassword) {
                matchText.textContent = '✓ Passwords match';
                matchText.className = 'form-text text-success';
            } else {
                matchText.textContent = '✗ Passwords do not match';
                matchText.className = 'form-text text-danger';
            }
        }
    </script>
</body>
</html>