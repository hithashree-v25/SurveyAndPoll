<?php
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/helpers/sanitize.php';

requireLogin();

$userId = $_SESSION['user_id'];
$message = '';
$messageType = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $avatar = strtoupper(mb_substr($name, 0, 1)) ?: 'A';
        
        if (!empty($name)) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, bio = ?, avatar = ? WHERE id = ?");
                $stmt->execute([$name, $bio, $avatar, $userId]);
                
                $_SESSION['user_name'] = $name;
                $_SESSION['user_avatar'] = $avatar;
                
                $message = "Profile updated successfully!";
                $messageType = "success";
            } catch (PDOException $e) {
                $message = "Database error: " . $e->getMessage();
                $messageType = "error";
            }
        } else {
            $message = "Name cannot be empty.";
            $messageType = "error";
        }
    }
    
    elseif ($action === 'update_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $message = "Please fill in all password fields.";
            $messageType = "error";
        } elseif ($newPassword !== $confirmPassword) {
            $message = "New passwords do not match.";
            $messageType = "error";
        } elseif (strlen($newPassword) < 8 || !preg_match('/[A-Z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword) || !preg_match('/[^A-Za-z0-9]/', $newPassword)) {
            $message = "Password must be at least 8 characters and include uppercase, numbers, and special characters.";
            $messageType = "error";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT pw_hash FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($currentPassword, $user['pw_hash'])) {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $upd = $pdo->prepare("UPDATE users SET pw_hash = ? WHERE id = ?");
                    $upd->execute([$newHash, $userId]);
                    
                    $message = "Password changed successfully!";
                    $messageType = "success";
                } else {
                    $message = "Incorrect current password.";
                    $messageType = "error";
                }
            } catch (PDOException $e) {
                $message = "Database error: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
    
    elseif ($action === 'update_notifications') {
        $notifyLogin = isset($_POST['notify_login']) ? 1 : 0;
        $notifyResponse = isset($_POST['notify_response']) ? 1 : 0;
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET notify_login = ?, notify_response = ? WHERE id = ?");
            $stmt->execute([$notifyLogin, $notifyResponse, $userId]);
            
            $message = "Preferences saved successfully!";
            $messageType = "success";
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $messageType = "error";
        }
    }
    
    elseif ($action === 'delete_account') {
        try {
            $pdo->beginTransaction();
            
            // Delete logins
            $stmt = $pdo->prepare("DELETE FROM login_logs WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Delete poll votes cast by this user or on this user's polls
            $stmt = $pdo->prepare("DELETE FROM poll_votes WHERE user_id = ? OR poll_id IN (SELECT id FROM polls WHERE user_id = ?)");
            $stmt->execute([$userId, $userId]);
            
            // Delete polls
            $stmt = $pdo->prepare("DELETE FROM polls WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Delete responses to this user's surveys or responses cast by this user (answers cascade ON DELETE CASCADE)
            $stmt = $pdo->prepare("DELETE FROM responses WHERE session_token = ? OR survey_id IN (SELECT id FROM surveys WHERE user_id = ?)");
            $stmt->execute(['user_' . $userId, $userId]);
            
            // Delete surveys (cascades questions)
            $stmt = $pdo->prepare("DELETE FROM surveys WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Delete user
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            
            $pdo->commit();
            
            // Clear session and redirect
            $_SESSION = [];
            session_destroy();
            header("Location: login.php");
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Account deletion failed: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// Fetch current user details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        die("User record not found.");
    }
    
    // Fetch last 5 logins
    $logStmt = $pdo->prepare("SELECT * FROM login_logs WHERE user_id = ? ORDER BY logged_at DESC LIMIT 5");
    $logStmt->execute([$userId]);
    $loginLogs = $logStmt->fetchAll();
    
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}

$userAvatar = $user['avatar'] ?? 'A';

function getAvatarGradient($char) {
    $gradients = [
        'A' => 'linear-gradient(135deg, #FF6B6B, #FF8E53)',
        'B' => 'linear-gradient(135deg, #4E54C8, #8F94FB)',
        'C' => 'linear-gradient(135deg, #11998E, #38EF7D)',
        'D' => 'linear-gradient(135deg, #FC466B, #3F5EFB)',
        'E' => 'linear-gradient(135deg, #F857A6, #FF5858)',
        'F' => 'linear-gradient(135deg, #7F00FF, #E100FF)',
    ];
    return $gradients[strtoupper($char)] ?? 'linear-gradient(135deg, #7C3AED, #06B6D4)';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings - SurveyFlow</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar-frosted">
    <div class="container d-flex align-items-center justify-content-between">
        <a href="dashboard.php" class="d-flex align-items-center text-decoration-none">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="url(#navLogoGrad)" stroke-width="2.5" class="me-2">
                <defs>
                    <linearGradient id="navLogoGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#7C3AED" />
                        <stop offset="100%" stop-color="#06B6D4" />
                    </linearGradient>
                </defs>
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                <line x1="8" y1="11" x2="8" y2="13"></line>
                <line x1="12" y1="9" x2="12" y2="13"></line>
                <line x1="16" y1="7" x2="16" y2="13"></line>
            </svg>
            <span class="h5 m-0 fw-bold" style="background: var(--gradient-main); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">SurveyFlow</span>
        </a>
        
        <!-- Navigation Links -->
        <div class="d-flex align-items-center navbar-nav flex-row gap-4 position-relative">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="surveys.php" class="nav-link">Surveys</a>
            <a href="polls.php" class="nav-link">Polls</a>
            <div class="nav-indicator"></div>
        </div>
        
        <div class="d-flex align-items-center gap-3">
            <button class="theme-switch" id="theme-toggle">☀️</button>
            <div class="dropdown">
                <div class="avatar-option m-0 dropdown-toggle" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="background: <?php echo getAvatarGradient($userAvatar); ?>; width: 40px; height: 40px; font-size: 16px;">
                    <?php echo htmlspecialchars($userAvatar); ?>
                </div>
                <ul class="dropdown-menu dropdown-menu-end glass-card border border-light-subtle p-2 mt-2" aria-labelledby="profileDropdown">
                    <li><a class="dropdown-item text-primary small py-2 rounded-2" href="profile.php"><i class="fa-solid fa-user me-2 text-violet"></i> Profile Settings</a></li>
                    <li><hr class="dropdown-divider border-light-subtle"></li>
                    <li><a class="dropdown-item text-danger small py-2 rounded-2" href="auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Sign Out</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Content -->
<div class="container py-5" style="max-width: 800px;">
    
    <div class="mb-4">
        <h2 class="fw-extrabold h3">Account Settings</h2>
        <p class="text-secondary small">Manage your profile, login preferences, and account security.</p>
    </div>

    <!-- Feedback Message -->
    <?php if (!empty($message)): ?>
        <div class="alert <?php echo $messageType === 'success' ? 'alert-success' : 'alert-danger'; ?> bg-transparent border-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> text-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> rounded-4 mb-4 small">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Profile details Card -->
    <div class="glass-card p-4 p-md-5 border border-light-subtle mb-4">
        <h3 class="h5 fw-bold mb-4"><i class="fa-solid fa-user text-violet me-2"></i> Profile Details</h3>
        
        <form action="profile.php" method="POST">
            <input type="hidden" name="action" value="update_profile">
            

            
            <div class="input-group-float">
                <input type="text" id="profile-name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" placeholder=" " required autocomplete="name">
                <label for="profile-name">Display Name</label>
            </div>
            
            <div class="input-group-float">
                <input type="email" id="profile-email" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder=" " disabled class="opacity-50">
                <label for="profile-email">Email Address (Non-Editable)</label>
            </div>
            
            <div class="input-group-float">
                <textarea id="profile-bio" name="bio" rows="3" placeholder=" " style="resize: none;"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                <label for="profile-bio">Bio / Organization Description</label>
            </div>
            
            <button type="submit" class="btn btn-gradient btn-magnetic btn-sm py-2 px-4">
                Save Profile Changes
            </button>
        </form>
    </div>

    <!-- Password updates Card -->
    <div class="glass-card p-4 p-md-5 border border-light-subtle mb-4">
        <h3 class="h5 fw-bold mb-4"><i class="fa-solid fa-key text-cyan me-2"></i> Change Password</h3>
        
        <form action="profile.php" method="POST">
            <input type="hidden" name="action" value="update_password">
            
            <div class="input-group-float">
                <input type="password" id="current-pwd" name="current_password" placeholder=" " required autocomplete="current-password">
                <label for="current-pwd">Current Password</label>
            </div>
            
            <div class="input-group-float">
                <input type="password" id="register-password" name="new_password" placeholder=" " required autocomplete="new-password">
                <label for="register-password">New Password</label>
                <!-- Strength Meter -->
                <div class="strength-meter">
                    <div class="strength-bar"></div>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="strength-text"></span>
                </div>
            </div>
            
            <div class="input-group-float">
                <input type="password" id="confirm-pwd" name="confirm_password" placeholder=" " required autocomplete="new-password">
                <label for="confirm-pwd">Confirm New Password</label>
            </div>
            
            <button type="submit" class="btn btn-gradient btn-magnetic btn-sm py-2 px-4">
                Update Password
            </button>
        </form>
    </div>

    <!-- Notification Preferences Card -->
    <div class="glass-card p-4 p-md-5 border border-light-subtle mb-4">
        <h3 class="h5 fw-bold mb-4"><i class="fa-solid fa-bell text-pink me-2"></i> Notification Preferences</h3>
        
        <form action="profile.php" method="POST">
            <input type="hidden" name="action" value="update_notifications">
            
            <div class="mb-4">
                <label class="custom-control">
                    <input type="checkbox" name="notify_login" id="notify-login" <?php echo $user['notify_login'] ? 'checked' : ''; ?>>
                    <span class="custom-checkbox-box"></span>
                    <div>
                        <span class="fw-bold d-block">Login Alerts</span>
                        <span class="small text-secondary">Receive an email notification whenever your account is logged into.</span>
                    </div>
                </label>
            </div>
            
            <div class="mb-4">
                <label class="custom-control">
                    <input type="checkbox" name="notify_response" id="notify-response" <?php echo $user['notify_response'] ? 'checked' : ''; ?>>
                    <span class="custom-checkbox-box"></span>
                    <div>
                        <span class="fw-bold d-block">New Response Notifications</span>
                        <span class="small text-secondary">Receive updates when someone completes your surveys.</span>
                    </div>
                </label>
            </div>
            
            <button type="submit" class="btn btn-gradient btn-magnetic btn-sm py-2 px-4">
                Save Preferences
            </button>
        </form>
    </div>

    <!-- Login History Logs Card -->
    <div class="glass-card p-4 p-md-5 border border-light-subtle mb-4">
        <h3 class="h5 fw-bold mb-4"><i class="fa-solid fa-history text-success me-2"></i> Recent Login History</h3>
        
        <div class="table-responsive" style="border: 1px solid var(--border-glass); border-radius: 12px; overflow: hidden;">
            <table class="table table-dark table-striped table-hover mb-0 text-light small align-middle">
                <thead>
                    <tr class="table-active">
                        <th>Timestamp</th>
                        <th>IP Address</th>
                        <th>Device & Browser</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($loginLogs)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-secondary py-3">No login logs recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($loginLogs as $log): ?>
                            <tr>
                                <td class="mono-stat"><?php echo $log['logged_at']; ?></td>
                                <td class="mono-stat"><?php echo htmlspecialchars($log['ip']); ?></td>
                                <td style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($log['user_agent']); ?>">
                                    <?php echo htmlspecialchars($log['user_agent']); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Danger Zone Card -->
    <div class="glass-card p-4 p-md-5 border border-danger">
        <h3 class="h5 fw-bold text-danger mb-3"><i class="fa-solid fa-triangle-exclamation me-2"></i> Danger Zone</h3>
        <p class="text-secondary small mb-4">Deleting your account is permanent. This will erase all of your created surveys, questions, recorded responses, and active polls. This action cannot be undone.</p>
        
        <form action="profile.php" method="POST" onsubmit="return confirm('WARNING: Are you absolutely sure you want to delete your account? This action is permanent and cannot be undone.');">
            <input type="hidden" name="action" value="delete_account">
            <button type="submit" class="btn btn-outline-danger btn-sm py-2 px-4">
                Delete Account
            </button>
        </form>
    </div>

</div>

<!-- Toast Container -->
<div class="toast-container"></div>

<!-- GSAP Core -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Core App JS -->
<script src="app.js"></script>



</body>
</html>
