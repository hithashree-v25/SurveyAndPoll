<?php
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/config/db.php';
requireLogin();

$userAvatar = $_SESSION['user_avatar'] ?? 'A';
$userName = $_SESSION['user_name'];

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
    <title>Create Poll - SurveyFlow</title>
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
            <div class="avatar-option m-0" style="background: <?php echo getAvatarGradient($userAvatar); ?>; width: 40px; height: 40px; font-size: 16px; cursor: default;">
                <?php echo htmlspecialchars($userAvatar); ?>
            </div>
        </div>
    </div>
</nav>

<!-- Content -->
<div class="container py-5">
    <div class="row g-5">
        
        <!-- Left Column: Poll Creator Form -->
        <div class="col-lg-7">
            <div class="glass-card p-4 p-md-5 border border-light-subtle">
                <h3 class="h4 fw-bold mb-4"><i class="fa-solid fa-square-plus text-violet me-2"></i> Create a Live Poll</h3>
                
                <form id="create-poll-form">
                    <div class="input-group-float">
                        <input type="text" id="poll-question" name="question" placeholder=" " required maxlength="150">
                        <label for="poll-question">Poll Question</label>
                    </div>
                    
                    <div class="mb-4">
                        <label class="small text-secondary mb-2 d-block">Poll Options (2-6)</label>
                        <div id="poll-options-inputs-container">
                            <div class="input-group mb-2">
                                <input type="text" class="form-control bg-dark border-secondary text-light opt-input" value="Yes" placeholder="Option 1" style="border-radius: 8px 0 0 8px;" required>
                                <button type="button" class="btn btn-outline-danger btn-remove-opt-poll" disabled><i class="fa-solid fa-xmark"></i></button>
                            </div>
                            <div class="input-group mb-2">
                                <input type="text" class="form-control bg-dark border-secondary text-light opt-input" value="No" placeholder="Option 2" style="border-radius: 8px 0 0 8px;" required>
                                <button type="button" class="btn btn-outline-danger btn-remove-opt-poll" disabled><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        </div>
                        <button type="button" class="btn btn-glass btn-sm mt-2" id="btn-add-opt-poll"><i class="fa-solid fa-plus me-1"></i> Add Option</button>
                    </div>
                    
                    <div class="mb-4">
                        <label class="small text-secondary mb-2 d-block">Poll Duration</label>
                        <select class="form-select bg-dark border-secondary text-light py-3 px-3" name="duration_hours" id="poll-duration" style="border-radius: 12px; background: rgba(0,0,0,0.2);">
                            <option value="1">1 Hour</option>
                            <option value="6">6 Hours</option>
                            <option value="24" selected>24 Hours (1 Day)</option>
                            <option value="168">7 Days (1 Week)</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-gradient btn-magnetic w-100 py-3">
                        Publish Live Poll <i class="fa-solid fa-paper-plane ms-2"></i>
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Right Column: Real-time Live Preview Card -->
        <div class="col-lg-5">
            <div class="sticky-top" style="top: 100px;">
                <h4 class="h5 fw-bold text-secondary mb-3"><i class="fa-regular fa-eye me-2"></i> Live Preview</h4>
                
                <div class="glass-card p-4 border border-light-subtle">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="small text-secondary"><i class="fa-regular fa-user text-violet me-1"></i> <?php echo htmlspecialchars($userName); ?></span>
                        <span class="badge bg-success-subtle text-success px-2 py-1 small">Live</span>
                    </div>
                    
                    <!-- Question Preview -->
                    <h4 class="h6 fw-bold mb-3" id="preview-question">What is your favorite programming language?</h4>
                    
                    <!-- Options Preview Container -->
                    <div id="preview-options-container">
                        <!-- Options filled by JS -->
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top border-light-subtle text-secondary small">
                        <span><i class="fa-solid fa-check-to-slot text-cyan me-1"></i> <span class="mono-stat">0</span> votes</span>
                    </div>
                </div>
            </div>
        </div>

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

<script>
const maxOptions = 6;
const minOptions = 2;

const optContainer = document.getElementById('poll-options-inputs-container');
const btnAdd = document.getElementById('btn-add-opt-poll');
const questionInput = document.getElementById('poll-question');
const previewQuestion = document.getElementById('preview-question');
const previewOptions = document.getElementById('preview-options-container');
const form = document.getElementById('create-poll-form');

// Update preview question
questionInput.addEventListener('input', () => {
    previewQuestion.textContent = questionInput.value.trim() || 'Poll question text...';
});

// Add Option
btnAdd.addEventListener('click', () => {
    const count = optContainer.children.length;
    if (count >= maxOptions) {
        showToast('Maximum 6 options allowed.', 'error');
        return;
    }
    
    const div = document.createElement('div');
    div.className = 'input-group mb-2';
    div.innerHTML = `
        <input type="text" class="form-control bg-dark border-secondary text-light opt-input" placeholder="Option ${count + 1}" style="border-radius: 8px 0 0 8px;" required>
        <button type="button" class="btn btn-outline-danger btn-remove-opt-poll"><i class="fa-solid fa-xmark"></i></button>
    `;
    optContainer.appendChild(div);
    
    // Add remove listener
    div.querySelector('.btn-remove-opt-poll').addEventListener('click', () => {
        div.remove();
        updatePreview();
        updateRemoveButtons();
    });
    
    // Update listeners
    div.querySelector('.opt-input').addEventListener('input', updatePreview);
    
    updatePreview();
    updateRemoveButtons();
});

// Update button disable/enable states
function updateRemoveButtons() {
    const buttons = optContainer.querySelectorAll('.btn-remove-opt-poll');
    const count = optContainer.children.length;
    buttons.forEach(btn => {
        btn.disabled = count <= minOptions;
    });
}

// Attach input change listener to default option inputs
optContainer.querySelectorAll('.opt-input').forEach(input => {
    input.addEventListener('input', updatePreview);
});

// Update Preview Panel options
function updatePreview() {
    previewOptions.innerHTML = '';
    const inputs = optContainer.querySelectorAll('.opt-input');
    
    inputs.forEach((input, index) => {
        const text = input.value.trim() || `Option ${index + 1}`;
        const optionBar = document.createElement('div');
        optionBar.className = 'poll-option-row';
        optionBar.innerHTML = `
            <div class="poll-option-bar disabled">
                <div class="poll-option-fill" style="width: 0%;"></div>
                <div class="poll-option-label">
                    <span>${text}</span>
                    <span class="mono-stat">0%</span>
                </div>
            </div>
        `;
        previewOptions.appendChild(optionBar);
    });
}

// Form Publish
form.addEventListener('submit', (e) => {
    e.preventDefault();
    
    const question = questionInput.value.trim();
    const duration = document.getElementById('poll-duration').value;
    const options = [];
    
    optContainer.querySelectorAll('.opt-input').forEach(input => {
        const val = input.value.trim();
        if (val) options.push(val);
    });
    
    if (options.length < 2) {
        showToast('Please provide at least 2 options.', 'error');
        return;
    }
    
    fetch('api/polls.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            question: question,
            options: options,
            duration_hours: duration
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast('Poll published successfully!', 'success');
            setTimeout(() => {
                window.location.href = 'dashboard.php#polls-section';
            }, 1200);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(err => showToast('Failed to create poll.', 'error'));
});

// Initial Render
updatePreview();
updateRemoveButtons();
previewQuestion.textContent = questionInput.value || 'What is your favorite programming language?';
</script>

</body>
</html>
