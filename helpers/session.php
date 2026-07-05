<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function checkLoginRateLimit() {
    $now = time();
    
    // Check if locked out
    if (isset($_SESSION['lockout_until']) && $_SESSION['lockout_until'] > $now) {
        $remaining = $_SESSION['lockout_until'] - $now;
        return [
            'locked' => true,
            'remaining' => $remaining
        ];
    }
    
    // Clear expired lockout
    if (isset($_SESSION['lockout_until']) && $_SESSION['lockout_until'] <= $now) {
        unset($_SESSION['lockout_until']);
        $_SESSION['login_attempts'] = 0;
    }
    
    return [
        'locked' => false,
        'remaining' => 0
    ];
}

function recordLoginAttempt($success) {
    if ($success) {
        unset($_SESSION['login_attempts']);
        unset($_SESSION['lockout_until']);
        unset($_SESSION['last_attempt_time']);
        return;
    }
    
    $now = time();
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
    }
    
    $_SESSION['login_attempts']++;
    $_SESSION['last_attempt_time'] = $now;
    
    if ($_SESSION['login_attempts'] >= 3) {
        $_SESSION['lockout_until'] = $now + 30; // 30 seconds lockout
    }
}
?>
