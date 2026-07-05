// SurveyFlow Core Application Engine

document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initNavbarIndicator();
    initFormHandlers();
    initAvatarPicker();
    initPasswordStrength();
    initCopyButtons();
});

// 1. Toast Notifications
function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    let icon = 'ℹ️';
    if (type === 'success') icon = '✓';
    else if (type === 'error') icon = '✕';
    
    toast.innerHTML = `
        <span class="toast-icon">${icon}</span>
        <span class="toast-message">${message}</span>
    `;
    
    container.appendChild(toast);
    
    // Auto-remove after 4 seconds
    setTimeout(() => {
        toast.style.animation = 'toastIn 0.4s ease reverse forwards';
        toast.addEventListener('animationend', () => {
            toast.remove();
        });
    }, 4000);
}

// 2. Dark/Light Mode Theme Switcher
function initTheme() {
    const themeToggle = document.getElementById('theme-toggle');
    if (!themeToggle) return;
    
    const savedTheme = localStorage.getItem('theme') || 'dark';
    
    if (savedTheme === 'light') {
        document.body.classList.add('light-theme');
        themeToggle.innerHTML = '🌙'; // Switch icon to moon
    } else {
        document.body.classList.remove('light-theme');
        themeToggle.innerHTML = '☀️'; // Switch icon to sun
    }
    
    themeToggle.addEventListener('click', () => {
        if (document.body.classList.contains('light-theme')) {
            document.body.classList.remove('light-theme');
            themeToggle.innerHTML = '☀️';
            localStorage.setItem('theme', 'dark');
        } else {
            document.body.classList.add('light-theme');
            themeToggle.innerHTML = '🌙';
            localStorage.setItem('theme', 'light');
        }
    });
}

// 3. Sliding Active Link Underline
function initNavbarIndicator() {
    const nav = document.querySelector('.navbar-nav');
    const indicator = document.querySelector('.nav-indicator');
    if (!nav || !indicator) return;
    
    const activeLink = nav.querySelector('.nav-link.active');
    
    function setIndicator(link) {
        if (!link) return;
        const rect = link.getBoundingClientRect();
        const parentRect = nav.getBoundingClientRect();
        
        indicator.style.left = `${rect.left - parentRect.left}px`;
        indicator.style.width = `${rect.width}px`;
    }
    
    // Set initial position
    setTimeout(() => setIndicator(activeLink), 100);
    
    nav.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('mouseenter', (e) => setIndicator(e.target));
    });
    
    nav.addEventListener('mouseleave', () => {
        const currentActive = nav.querySelector('.nav-link.active');
        setIndicator(currentActive);
    });
    
    window.addEventListener('resize', () => {
        const currentActive = nav.querySelector('.nav-link.active');
        setIndicator(currentActive);
    });
}

// 4. Avatar Picker
function initAvatarPicker() {
    const picker = document.querySelector('.avatar-picker');
    if (!picker) return;
    
    const input = document.getElementById('selected-avatar');
    const options = picker.querySelectorAll('.avatar-option');
    
    options.forEach(opt => {
        opt.addEventListener('click', () => {
            options.forEach(o => o.classList.remove('selected'));
            opt.classList.add('selected');
            if (input) {
                input.value = opt.getAttribute('data-char');
            }
        });
    });
}

// 5. Password Strength Meter
function initPasswordStrength() {
    const pwdInput = document.getElementById('register-password');
    const strengthBar = document.querySelector('.strength-bar');
    const strengthText = document.querySelector('.strength-text');
    if (!pwdInput || !strengthBar || !strengthText) return;
    
    pwdInput.addEventListener('input', () => {
        const val = pwdInput.value;
        let score = 0;
        
        if (val.length >= 8) score++;
        if (/[A-Z]/.test(val)) score++;
        if (/[0-9]/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;
        
        let width = '0%';
        let color = '#EF4444';
        let text = 'Weak';
        
        if (val.length === 0) {
            width = '0%';
            text = '';
        } else if (score <= 1) {
            width = '25%';
            color = '#EF4444';
            text = 'Weak (Needs length, numbers, and uppercase)';
        } else if (score === 2) {
            width = '50%';
            color = '#F59E0B';
            text = 'Fair';
        } else if (score === 3) {
            width = '75%';
            color = '#3B82F6';
            text = 'Good';
        } else if (score === 4) {
            width = '100%';
            color = '#10B981';
            text = 'Strong';
        }
        
        strengthBar.style.width = width;
        strengthBar.style.backgroundColor = color;
        strengthText.textContent = text;
        strengthText.style.color = color;
    });
}

// 6. Copy Links & Embed Codes
function initCopyButtons() {
    document.body.addEventListener('click', (e) => {
        const copyBtn = e.target.closest('.btn-copy');
        if (copyBtn) {
            const textToCopy = copyBtn.getAttribute('data-copy');
            if (textToCopy) {
                navigator.clipboard.writeText(textToCopy).then(() => {
                    showToast('Link copied to clipboard!', 'success');
                }).catch(() => {
                    showToast('Failed to copy link.', 'error');
                });
            }
        }
    });
}

// 7. General AJAX Form submission
function initFormHandlers() {
    // AJAX for Login
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const formData = new FormData(loginForm);
            
            fetch('auth/login.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 1200);
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(err => {
                showToast('An error occurred during sign in. Please try again.', 'error');
            });
        });
    }
    
    // AJAX for Register
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const formData = new FormData(registerForm);
            
            fetch('auth/register.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    // Trigger confetti if library exists
                    if (typeof confetti === 'function') {
                        confetti({
                            particleCount: 150,
                            spread: 80,
                            origin: { y: 0.6 }
                        });
                    }
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 1500);
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(err => {
                showToast('An error occurred during account creation.', 'error');
            });
        });
    }
}
