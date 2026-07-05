<?php
require_once __DIR__ . '/helpers/session.php';
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - SurveyFlow</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        
        <!-- Left Panel: Brand & Stats (Visible on desktop/tablet) -->
        <div class="col-lg-6 d-none d-lg-flex split-left-panel align-items-center justify-content-center p-5 position-relative">
            <div class="w-100" style="max-width: 500px; z-index: 10;">
                
                <!-- Logo & Tagline -->
                <div class="mb-5 app-logo-section">
                    <div class="d-flex align-items-center mb-3">
                        <div class="p-2 rounded-3 bg-glass border border-light-subtle me-3">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="url(#logoGrad)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <defs>
                                    <linearGradient id="logoGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#7C3AED" />
                                        <stop offset="100%" stop-color="#06B6D4" />
                                    </linearGradient>
                                </defs>
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                <line x1="8" y1="11" x2="8" y2="13"></line>
                                <line x1="12" y1="9" x2="12" y2="13"></line>
                                <line x1="16" y1="7" x2="16" y2="13"></line>
                            </svg>
                        </div>
                        <h1 class="h2 m-0 fw-extrabold tracking-tight" style="background: var(--gradient-main); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">SurveyFlow</h1>
                    </div>
                    <p class="fs-5 text-secondary">Opinions that matter. Build, share, and analyze surveys in seconds.</p>
                </div>
                
                <!-- Floating Stats Cards -->
                <div class="d-flex flex-column gap-4">
                    <div class="glass-card p-4 floating-stat-card border border-light-subtle" style="animation-delay: 0s; animation-duration: 5s;">
                        <div class="d-flex align-items-center">
                            <div class="fs-2 text-primary me-3"><i class="fa-solid fa-file-signature text-violet"></i></div>
                            <div>
                                <h3 class="h5 m-0 fw-bold mono-stat">2,847</h3>
                                <p class="small text-secondary m-0">Surveys taken today</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="glass-card p-4 floating-stat-card border border-light-subtle" style="animation-delay: 1.5s; animation-duration: 6s;">
                        <div class="d-flex align-items-center">
                            <div class="fs-2 text-primary me-3"><i class="fa-solid fa-face-smile text-cyan"></i></div>
                            <div>
                                <h3 class="h5 m-0 fw-bold mono-stat">94%</h3>
                                <p class="small text-secondary m-0">Satisfaction rate</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="glass-card p-4 floating-stat-card border border-light-subtle" style="animation-delay: 3s; animation-duration: 7s;">
                        <div class="d-flex align-items-center">
                            <div class="fs-2 text-primary me-3"><i class="fa-solid fa-users text-pink"></i></div>
                            <div>
                                <h3 class="h5 m-0 fw-bold mono-stat">12k+</h3>
                                <p class="small text-secondary m-0">Active users</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        
        <!-- Right Panel: Login Form -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5 auth-form-container">
            <div class="w-100 glass-card p-4 p-md-5 border border-light-subtle" style="max-width: 480px;">
                
                <!-- Form Header -->
                <div class="text-center mb-4 auth-logo-animate">
                    <div class="d-inline-flex p-3 rounded-circle bg-glass mb-3 border border-light-subtle">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-violet">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            <line x1="8" y1="11" x2="8" y2="13"></line>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="16" y1="7" x2="16" y2="13"></line>
                        </svg>
                    </div>
                    <h2 class="h3 fw-bold">Welcome back</h2>
                    <p class="text-secondary small">Sign in to your account</p>
                </div>
                
                <!-- Form fields -->
                <form id="login-form">
                    <div class="input-group-float auth-form-field">
                        <input type="email" id="login-email" name="email" placeholder=" " required autocomplete="email">
                        <label for="login-email">Email Address</label>
                    </div>
                    
                    <div class="input-group-float auth-form-field position-relative">
                        <input type="password" id="login-password" name="password" placeholder=" " required autocomplete="current-password" style="padding-right: 48px;">
                        <label for="login-password">Password</label>
                        <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y me-3 text-secondary" id="toggle-pwd" style="z-index: 10; border: none; background: none; text-decoration: none; padding: 0;">
                            <i class="fa-solid fa-eye" id="eye-icon"></i>
                        </button>
                    </div>
                    
                    <div class="d-flex align-items-center justify-content-between mb-3 auth-form-field">
                        <label class="custom-control">
                            <input type="checkbox" name="remember" id="remember-me">
                            <span class="custom-checkbox-box"></span>
                            <span class="small text-secondary">Remember me</span>
                        </label>
                        <a href="#" class="small text-decoration-none text-violet">Forgot password?</a>
                    </div>
                    
                    <button type="submit" class="btn btn-gradient btn-magnetic w-100 mb-3 auth-form-field">
                        Sign In
                    </button>
                    
                    <div class="text-center auth-form-field">
                        <p class="small text-secondary mb-0">Don't have an account? <a href="register.php" class="text-violet text-decoration-none fw-semibold">Sign up</a></p>
                    </div>
                </form>

            </div>
        </div>

    </div>
</div>

<!-- Toast Container -->
<div class="toast-container"></div>

<!-- GSAP Core & ScrollTrigger -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
<!-- Canvas Confetti -->
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Core App JS -->
<script src="app.js"></script>
<!-- GSAP Animations Trigger -->
<script src="gsap-animations.js"></script>

<script>
// Show/Hide password toggle logic
const togglePwd = document.getElementById('toggle-pwd');
const pwdInput = document.getElementById('login-password');
const eyeIcon = document.getElementById('eye-icon');

if (togglePwd && pwdInput && eyeIcon) {
    togglePwd.addEventListener('click', () => {
        if (pwdInput.type === 'password') {
            pwdInput.type = 'text';
            eyeIcon.classList.remove('fa-eye');
            eyeIcon.classList.add('fa-eye-slash');
        } else {
            pwdInput.type = 'password';
            eyeIcon.classList.remove('fa-eye-slash');
            eyeIcon.classList.add('fa-eye');
        }
    });
}
</script>

</body>
</html>
