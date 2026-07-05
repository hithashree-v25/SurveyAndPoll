<?php
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/config/db.php';
requireLogin();

$userAvatar = $_SESSION['user_avatar'] ?? 'A';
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
    <title>Create Survey - SurveyFlow</title>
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
<div class="container py-5" style="max-width: 800px;">
    
    <!-- Stepper Top Header -->
    <div class="step-stepper">
        <div class="step-node active" id="node-1">1<span class="step-label">Details</span></div>
        <div class="step-node" id="node-2">2<span class="step-label">Questions</span></div>
        <div class="step-node" id="node-3">3<span class="step-label">Settings</span></div>
    </div>
    
    <!-- Step 1 Pane: Survey Details -->
    <div class="step-pane active" id="pane-1">
        <div class="glass-card p-4 p-md-5 border border-light-subtle mb-4">
            <h3 class="h4 fw-bold mb-4"><i class="fa-solid fa-file-lines text-violet me-2"></i> Survey Details</h3>
            
            <div class="input-group-float">
                <input type="text" id="survey-title" placeholder=" " required>
                <label for="survey-title">Survey Title</label>
            </div>
            
            <div class="input-group-float">
                <textarea id="survey-desc" rows="4" placeholder=" " style="resize: none;"></textarea>
                <label for="survey-desc">Description</label>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-4">
                    <label class="small text-secondary mb-2 d-block">Category</label>
                    <select class="form-select bg-dark border-secondary text-light py-3 px-3" id="survey-category" style="border-radius: 12px; background: rgba(0,0,0,0.2);">
                        <option value="Education">Education</option>
                        <option value="Feedback">Feedback</option>
                        <option value="Customer Satisfaction">Customer Satisfaction</option>
                        <option value="Market Research">Market Research</option>
                        <option value="General">General</option>
                    </select>
                </div>
                
                <div class="col-md-6 mb-4">
                    <label class="small text-secondary mb-2 d-block">Theme Cover Color</label>
                    <div class="d-flex align-items-center gap-3">
                        <input type="color" class="form-control-color border-0 bg-transparent" id="survey-color" value="#7C3AED" style="width: 50px; height: 50px;">
                        <span class="small text-secondary">Choose a header gradient accent</span>
                    </div>
                </div>
            </div>
            
            <div class="input-group-float mb-0">
                <input type="datetime-local" id="survey-expiry" placeholder=" ">
                <label for="survey-expiry">Expiry Date & Time (Optional)</label>
            </div>
        </div>
    </div>
    
    <!-- Step 2 Pane: Question Builder -->
    <div class="step-pane" id="pane-2">
        <div class="glass-card p-4 p-md-5 border border-light-subtle mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="h4 fw-bold m-0"><i class="fa-solid fa-list-ol text-cyan me-2"></i> Survey Questions</h3>
                <button type="button" class="btn btn-glass btn-sm" id="btn-add-question">
                    <i class="fa-solid fa-plus me-1"></i> Add Question
                </button>
            </div>
            
            <!-- List of Questions -->
            <div id="questions-list-container">
                <!-- Dynamic questions go here -->
            </div>
        </div>
    </div>
    
    <!-- Step 3 Pane: Settings -->
    <div class="step-pane" id="pane-3">
        <div class="glass-card p-4 p-md-5 border border-light-subtle mb-4">
            <h3 class="h4 fw-bold mb-4"><i class="fa-solid fa-sliders text-pink me-2"></i> Survey Settings</h3>
            
            <div class="mb-4">
                <label class="custom-control">
                    <input type="checkbox" id="survey-anon">
                    <span class="custom-checkbox-box"></span>
                    <div>
                        <span class="fw-bold d-block">Anonymous Responses</span>
                        <span class="small text-secondary">Don't record participant names or email addresses.</span>
                    </div>
                </label>
            </div>
            
            <div class="mb-4">
                <label class="custom-control">
                    <input type="checkbox" id="survey-oneresp" checked>
                    <span class="custom-checkbox-box"></span>
                    <div>
                        <span class="fw-bold d-block">Limit to One Response</span>
                        <span class="small text-secondary">Restrict authenticated users from taking this survey multiple times.</span>
                    </div>
                </label>
            </div>
            
            <div class="mb-4">
                <label class="custom-control">
                    <input type="checkbox" id="survey-showresults" checked>
                    <span class="custom-checkbox-box"></span>
                    <div>
                        <span class="fw-bold d-block">Show Aggregated Results</span>
                        <span class="small text-secondary">Let participants view live analytics charts after submitting.</span>
                    </div>
                </label>
            </div>
            
            <div class="input-group-float mb-0">
                <input type="text" id="survey-thanks" value="Thank you! Your response has been recorded." placeholder=" ">
                <label for="survey-thanks">Thank You Message</label>
            </div>
        </div>
    </div>
    
    <!-- Wizard Navigation buttons -->
    <div class="d-flex justify-content-between align-items-center">
        <button type="button" class="btn btn-glass" id="btn-back" style="visibility: hidden;">
            <i class="fa-solid fa-arrow-left me-2"></i> Back
        </button>
        <button type="button" class="btn btn-gradient btn-magnetic" id="btn-next">
            Next <i class="fa-solid fa-arrow-right ms-2"></i>
        </button>
    </div>

</div>

<!-- Toast Container -->
<div class="toast-container"></div>

<!-- GSAP Core & ScrollTrigger -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Core App JS -->
<script src="app.js"></script>

<script>
let currentStep = 1;
const totalSteps = 3;
let questionCount = 0;

// Step Navigation
const btnNext = document.getElementById('btn-next');
const btnBack = document.getElementById('btn-back');

btnNext.addEventListener('click', () => {
    if (currentStep === 1) {
        // Validate details
        const title = document.getElementById('survey-title').value.trim();
        if (!title) {
            showToast('Please enter a survey title', 'error');
            return;
        }
    } else if (currentStep === 2) {
        // Validate questions
        const blocks = document.querySelectorAll('.question-block');
        if (blocks.length === 0) {
            showToast('Please add at least one question', 'error');
            return;
        }
        let hasEmptyQuestion = false;
        blocks.forEach(b => {
            const input = b.querySelector('.q-text-input').value.trim();
            if (!input) hasEmptyQuestion = true;
        });
        if (hasEmptyQuestion) {
            showToast('Please fill in all question text fields', 'error');
            return;
        }
    }
    
    if (currentStep < totalSteps) {
        transitionStep(currentStep, currentStep + 1);
        currentStep++;
    } else {
        publishSurvey();
    }
});

btnBack.addEventListener('click', () => {
    if (currentStep > 1) {
        transitionStep(currentStep, currentStep - 1);
        currentStep--;
    }
});

function transitionStep(from, to) {
    const fromPane = document.getElementById(`pane-${from}`);
    const toPane = document.getElementById(`pane-${to}`);
    
    // Nodes
    const fromNode = document.getElementById(`node-${from}`);
    const toNode = document.getElementById(`node-${to}`);
    
    // Slide transition with GSAP
    gsap.timeline()
        .to(fromPane, { x: to > from ? -50 : 50, opacity: 0, duration: 0.3, onComplete: () => {
            fromPane.classList.remove('active');
            toPane.classList.add('active');
            gsap.fromTo(toPane, { x: to > from ? 50 : -50, opacity: 0 }, { x: 0, opacity: 1, duration: 0.4 });
        }});
        
    // Update stepper classes
    if (to > from) {
        fromNode.classList.remove('active');
        fromNode.classList.add('completed');
        toNode.classList.add('active');
    } else {
        fromNode.classList.remove('active');
        toNode.classList.remove('completed');
        toNode.classList.add('active');
    }
    
    // Update button states
    btnBack.style.visibility = to === 1 ? 'hidden' : 'visible';
    btnNext.innerHTML = to === totalSteps ? 'Publish Survey <i class="fa-solid fa-cloud-arrow-up ms-2"></i>' : 'Next <i class="fa-solid fa-arrow-right ms-2"></i>';
}

// Add Question Click
const btnAddQuestion = document.getElementById('btn-add-question');
const qContainer = document.getElementById('questions-list-container');

btnAddQuestion.addEventListener('click', () => {
    addQuestionDOM();
});

function addQuestionDOM() {
    questionCount++;
    const qBlock = document.createElement('div');
    qBlock.className = 'question-block mb-3 glass-card border border-light-subtle';
    qBlock.setAttribute('draggable', 'true');
    qBlock.setAttribute('data-id', questionCount);
    
    qBlock.innerHTML = `
        <div class="drag-handle"><i class="fa-solid fa-grip-lines"></i></div>
        <div class="ms-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fw-bold text-violet q-number-label">Question ${qContainer.children.length + 1}</span>
                <button type="button" class="btn btn-link text-danger btn-remove-q p-0" style="text-decoration:none;"><i class="fa-solid fa-trash-can"></i></button>
            </div>
            
            <div class="input-group-float mb-3">
                <input type="text" class="q-text-input" placeholder=" " required>
                <label>Question Text</label>
            </div>
            
            <div class="row align-items-center mb-3">
                <div class="col-md-6 mb-2 mb-md-0">
                    <label class="small text-secondary d-block mb-1">Answer Type</label>
                    <select class="form-select bg-dark border-secondary text-light q-type-select" style="border-radius: 8px;">
                        <option value="mcq">Multiple Choice (MCQ)</option>
                        <option value="text">Short Text</option>
                        <option value="rating">Rating (1-5 Stars)</option>
                        <option value="dropdown">Dropdown Selection</option>
                        <option value="checkbox">Checkboxes</option>
                    </select>
                </div>
            </div>
            
            <!-- MCQ/Dropdown Options Builder -->
            <div class="options-builder-section">
                <label class="small text-secondary d-block mb-2">Options</label>
                <div class="options-list-inputs">
                    <div class="input-group mb-2">
                        <input type="text" class="form-control bg-dark border-secondary text-light opt-val" value="Option 1" style="border-radius: 8px 0 0 8px;">
                        <button type="button" class="btn btn-outline-danger btn-remove-opt"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                    <div class="input-group mb-2">
                        <input type="text" class="form-control bg-dark border-secondary text-light opt-val" value="Option 2" style="border-radius: 8px 0 0 8px;">
                        <button type="button" class="btn btn-outline-danger btn-remove-opt"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </div>
                <button type="button" class="btn btn-glass btn-sm mt-2 btn-add-opt"><i class="fa-solid fa-plus me-1"></i> Add Option</button>
            </div>
        </div>
    `;
    
    qContainer.appendChild(qBlock);
    
    // Setup listeners for the new question block
    initQuestionListeners(qBlock);
}

function initQuestionListeners(block) {
    const typeSelect = block.querySelector('.q-type-select');
    const optsBuilder = block.querySelector('.options-builder-section');
    const btnRemoveQ = block.querySelector('.btn-remove-q');
    const btnAddOpt = block.querySelector('.btn-add-opt');
    const optList = block.querySelector('.options-list-inputs');
    
    // Type change listener
    typeSelect.addEventListener('change', (e) => {
        const type = e.target.value;
        if (type === 'mcq' || type === 'dropdown' || type === 'checkbox') {
            optsBuilder.style.display = 'block';
        } else {
            optsBuilder.style.display = 'none';
        }
    });
    
    // Remove Question
    btnRemoveQ.addEventListener('click', () => {
        if (confirm('Delete this question?')) {
            block.remove();
            reindexQuestions();
        }
    });
    
    // Add Option
    btnAddOpt.addEventListener('click', () => {
        const optCount = optList.children.length + 1;
        const optDiv = document.createElement('div');
        optDiv.className = 'input-group mb-2';
        optDiv.innerHTML = `
            <input type="text" class="form-control bg-dark border-secondary text-light opt-val" value="Option ${optCount}" style="border-radius: 8px 0 0 8px;">
            <button type="button" class="btn btn-outline-danger btn-remove-opt"><i class="fa-solid fa-xmark"></i></button>
        `;
        optList.appendChild(optDiv);
        
        optDiv.querySelector('.btn-remove-opt').addEventListener('click', () => {
            optDiv.remove();
        });
    });
    
    // Remove existing default options
    block.querySelectorAll('.btn-remove-opt').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.target.closest('.input-group').remove();
        });
    });
    
    // HTML5 Drag and Drop listeners
    block.addEventListener('dragstart', (e) => {
        e.dataTransfer.setData('text/plain', block.getAttribute('data-id'));
        block.style.opacity = '0.5';
    });
    
    block.addEventListener('dragend', () => {
        block.style.opacity = '1';
    });
    
    block.addEventListener('dragover', (e) => {
        e.preventDefault();
        const draggingBlock = qContainer.querySelector(`[data-id="${e.dataTransfer.getData('text/plain')}"]`);
        const bounding = block.getBoundingClientRect();
        const offset = e.clientY - bounding.top - bounding.height / 2;
        if (offset < 0) {
            block.parentNode.insertBefore(draggingBlock, block);
        } else {
            block.parentNode.insertBefore(draggingBlock, block.nextSibling);
        }
    });
    
    block.addEventListener('drop', (e) => {
        e.preventDefault();
        reindexQuestions();
    });
}

function reindexQuestions() {
    qContainer.querySelectorAll('.question-block').forEach((block, index) => {
        block.querySelector('.q-number-label').textContent = `Question ${index + 1}`;
    });
}

// Pre-fill with one question block
addQuestionDOM();

// Publish Survey payload constructor
function publishSurvey() {
    const title = document.getElementById('survey-title').value.trim();
    const description = document.getElementById('survey-desc').value.trim();
    const category = document.getElementById('survey-category').value;
    const coverColor = document.getElementById('survey-color').value;
    const expiry = document.getElementById('survey-expiry').value;
    
    const isAnonymous = document.getElementById('survey-anon').checked ? 1 : 0;
    const limitOne = document.getElementById('survey-oneresp').checked ? 1 : 0;
    const showResults = document.getElementById('survey-showresults').checked ? 1 : 0;
    const thankYouMsg = document.getElementById('survey-thanks').value.trim();
    
    // Questions parser
    const questionBlocks = qContainer.querySelectorAll('.question-block');
    const questions = [];
    
    questionBlocks.forEach(b => {
        const text = b.querySelector('.q-text-input').value.trim();
        const type = b.querySelector('.q-type-select').value;
        let options = [];
        
        if (type === 'mcq' || type === 'dropdown' || type === 'checkbox') {
            b.querySelectorAll('.opt-val').forEach(opt => {
                const optVal = opt.value.trim();
                if (optVal) options.push(optVal);
            });
        }
        
        questions.push({
            question_text: text,
            question_type: type,
            options: options
        });
    });
    
    const payload = {
        title: title,
        description: description,
        category: category,
        cover_color: coverColor,
        expires_at: expiry,
        is_anonymous: isAnonymous,
        one_response: limitOne,
        show_results: showResults,
        thank_you_msg: thankYouMsg,
        questions: questions
    };
    
    fetch('api/surveys.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast('Survey published successfully!', 'success');
            setTimeout(() => {
                window.location.href = 'dashboard.php';
            }, 1200);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(err => showToast('Failed to publish survey', 'error'));
}
</script>

</body>
</html>
