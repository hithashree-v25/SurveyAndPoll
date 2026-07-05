<?php
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/config/db.php';

$surveyId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$surveyId) {
    die("Invalid Survey ID.");
}

try {
    // Fetch Survey
    $stmt = $pdo->prepare("SELECT * FROM surveys WHERE id = ?");
    $stmt->execute([$surveyId]);
    $survey = $stmt->fetch();
    
    if (!$survey) {
        die("Survey not found.");
    }
    
    $userId = $_SESSION['user_id'] ?? null;
    $hasVoted = false;
    
    // One response validation
    if ($survey['one_response']) {
        if ($userId) {
            $chkStmt = $pdo->prepare("SELECT id FROM responses WHERE survey_id = ? AND session_token = ? LIMIT 1");
            $chkStmt->execute([$surveyId, 'user_' . $userId]);
            if ($chkStmt->fetch()) {
                $hasVoted = true;
            }
        } else {
            if (isset($_SESSION['submitted_surveys'][$surveyId])) {
                $hasVoted = true;
            }
        }
    }
    
    // Check if expired
    $isExpired = false;
    if ($survey['expires_at'] && strtotime($survey['expires_at']) < time()) {
        $isExpired = true;
    }
    
    if ($survey['status'] === 'closed' || $survey['status'] === 'expired') {
        $isExpired = true;
    }
    
    // Fetch Questions from normalized layout
    $qStmt = $pdo->prepare("SELECT * FROM questions WHERE survey_id = ? ORDER BY sort_order ASC");
    $qStmt->execute([$surveyId]);
    $questions = $qStmt->fetchAll();
    
    foreach ($questions as &$q) {
        $qId = $q['id'];
        $optStmt = $pdo->prepare("SELECT option_text FROM options WHERE question_id = ? ORDER BY sort_order ASC");
        $optStmt->execute([$qId]);
        $q['options'] = $optStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }
    
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}

$coverColor = $survey['cover_color'] ?? '#7C3AED';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($survey['title']); ?> - SurveyFlow</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="styles.css">
    <style>
        .survey-header-cover {
            background: linear-gradient(135deg, <?php echo $coverColor; ?> 0%, rgba(10,10,15,0.9) 100%);
            padding: 80px 0 40px 0;
            border-bottom: 1px solid var(--border-glass);
            text-align: center;
        }
        .q-slide {
            display: none;
        }
        .q-slide.active {
            display: block;
        }
    </style>
</head>
<body>

<!-- Cover Header -->
<div class="survey-header-cover">
    <div class="container px-4">
        <h1 class="display-5 fw-extrabold text-white mb-2"><?php echo htmlspecialchars($survey['title']); ?></h1>
        <p class="fs-6 text-secondary mb-0" style="max-width: 600px; margin: 0 auto;"><?php echo htmlspecialchars($survey['description']); ?></p>
    </div>
</div>

<div class="container py-5" style="max-width: 650px;">
    
    <!-- State/Message Cards -->
    <?php if ($isExpired): ?>
        <div class="glass-card p-5 text-center border border-danger">
            <div class="fs-1 text-danger mb-3"><i class="fa-solid fa-calendar-xmark"></i></div>
            <h3 class="h4 fw-bold">Survey Closed</h3>
            <p class="text-secondary small">This survey has expired or been closed by the creator. We are no longer accepting submissions.</p>
            <a href="dashboard.php" class="btn btn-glass mt-3">Back to Dashboard</a>
        </div>
    <?php elseif ($hasVoted): ?>
        <div class="glass-card p-5 text-center border border-light-subtle">
            <div class="fs-1 text-violet mb-3"><i class="fa-solid fa-envelope-circle-check"></i></div>
            <h3 class="h4 fw-bold">Response Already Submitted</h3>
            <p class="text-secondary small">You have already responded to this survey. The creator has restricted responses to one submission per user.</p>
            <?php if ($survey['show_results']): ?>
                <a href="results.php?id=<?php echo $surveyId; ?>" class="btn btn-gradient btn-magnetic mt-3">View Live Results</a>
            <?php endif; ?>
            <a href="dashboard.php" class="btn btn-glass mt-3 ms-2">Dashboard</a>
        </div>
    <?php else: ?>
        
        <!-- Progress Stepper -->
        <div class="mb-4">
            <div class="d-flex justify-content-between text-secondary small mb-2">
                <span>Answering Questions</span>
                <span id="progress-text">1 of <?php echo count($questions); ?></span>
            </div>
            <div class="progress bg-glass" style="height: 6px; border-radius: 3px;">
                <div class="progress-bar" id="survey-progress-bar" style="background: var(--gradient-main); width: <?php echo (1 / count($questions)) * 100; ?>%; border-radius: 3px;"></div>
            </div>
        </div>
        
        <form id="take-survey-form">
            <input type="hidden" name="survey_id" value="<?php echo $surveyId; ?>">
            
            <div id="survey-questions-slider">
                <?php foreach ($questions as $index => $q): ?>
                    <div class="q-slide <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>" data-qtype="<?php echo $q['question_type']; ?>" data-qid="<?php echo $q['id']; ?>">
                        <div class="glass-card p-4 p-md-5 border border-light-subtle mb-4">
                            <h3 class="h5 fw-bold mb-4">
                                <span class="text-violet me-2">Q<?php echo $index + 1 ?>.</span>
                                <?php echo htmlspecialchars($q['question_text']); ?>
                            </h3>
                            
                            <!-- Input rendering by type -->
                            <?php if ($q['question_type'] === 'text'): ?>
                                <div class="input-group-float mb-0">
                                    <textarea name="answer_<?php echo $q['id']; ?>" class="q-ans-input" rows="4" placeholder=" " style="resize:none;" required></textarea>
                                    <label>Write your answer here...</label>
                                </div>
                                
                            <?php elseif ($q['question_type'] === 'mcq'): ?>
                                <div class="d-flex flex-column gap-3">
                                    <?php foreach ($q['options'] as $oIdx => $opt): ?>
                                        <label class="custom-control">
                                            <input type="radio" name="answer_<?php echo $q['id']; ?>" class="q-ans-input" value="<?php echo htmlspecialchars($opt); ?>" required>
                                            <span class="custom-radio-box"></span>
                                            <span><?php echo htmlspecialchars($opt); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                
                            <?php elseif ($q['question_type'] === 'dropdown'): ?>
                                <select name="answer_<?php echo $q['id']; ?>" class="form-select bg-dark border-secondary text-light py-3 px-3 q-ans-input" style="border-radius: 12px; background: rgba(0,0,0,0.2);" required>
                                    <option value="" disabled selected>Select an option...</option>
                                    <?php foreach ($q['options'] as $opt): ?>
                                        <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                
                            <?php elseif ($q['question_type'] === 'checkbox'): ?>
                                <div class="d-flex flex-column gap-3 checkbox-group" data-qid="<?php echo $q['id']; ?>">
                                    <?php foreach ($q['options'] as $opt): ?>
                                        <label class="custom-control">
                                            <input type="checkbox" name="answer_<?php echo $q['id']; ?>[]" value="<?php echo htmlspecialchars($opt); ?>">
                                            <span class="custom-checkbox-box"></span>
                                            <span><?php echo htmlspecialchars($opt); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                
                            <?php elseif ($q['question_type'] === 'rating'): ?>
                                <div class="star-rating" data-qid="<?php echo $q['id']; ?>">
                                    <span class="star" data-value="1"><i class="fa-solid fa-star"></i></span>
                                    <span class="star" data-value="2"><i class="fa-solid fa-star"></i></span>
                                    <span class="star" data-value="3"><i class="fa-solid fa-star"></i></span>
                                    <span class="star" data-value="4"><i class="fa-solid fa-star"></i></span>
                                    <span class="star" data-value="5"><i class="fa-solid fa-star"></i></span>
                                </div>
                                <input type="hidden" name="answer_<?php echo $q['id']; ?>" class="q-ans-input rating-val" value="" required>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Form buttons -->
            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-glass" id="btn-survey-prev" style="visibility: hidden;">
                    <i class="fa-solid fa-arrow-left me-2"></i> Prev
                </button>
                <button type="button" class="btn btn-gradient btn-magnetic" id="btn-survey-next">
                    Next <i class="fa-solid fa-arrow-right ms-2"></i>
                </button>
            </div>
        </form>
        
        <!-- Success State Overlay -->
        <div id="survey-success-state" class="glass-card p-5 text-center border border-success" style="display: none;">
            <div class="success-checkmark mb-4">
                <svg class="success-checkmark-svg" viewBox="0 0 52 52">
                    <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none"/>
                    <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                </svg>
            </div>
            <h3 class="h4 fw-bold">Thank You!</h3>
            <p class="text-secondary small" id="success-custom-thanks">Your response was recorded successfully.</p>
            
            <div class="d-flex justify-content-center gap-3 mt-4">
                <?php if ($survey['show_results']): ?>
                    <a href="results.php?id=<?php echo $surveyId; ?>" class="btn btn-gradient btn-magnetic">View Live Results</a>
                <?php endif; ?>
                <a href="dashboard.php" class="btn btn-glass">Back to Dashboard</a>
            </div>
        </div>
        
    <?php endif; ?>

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
const slides = document.querySelectorAll('.q-slide');
const totalQuestions = slides.length;
let currentSlideIdx = 0;

const btnPrev = document.getElementById('btn-survey-prev');
const btnNext = document.getElementById('btn-survey-next');
const progressBar = document.getElementById('survey-progress-bar');
const progressText = document.getElementById('progress-text');
const form = document.getElementById('take-survey-form');
const successOverlay = document.getElementById('survey-success-state');

if (totalQuestions > 0) {
    updateButtonStates();
    
    // Star Rating Event Listener
    document.querySelectorAll('.star-rating').forEach(starContainer => {
        const stars = starContainer.querySelectorAll('.star');
        const qId = starContainer.getAttribute('data-qid');
        const input = starContainer.nextElementSibling;
        
        stars.forEach(star => {
            star.addEventListener('mouseenter', () => {
                const val = parseInt(star.getAttribute('data-value'));
                highlightStars(stars, val, 'hover');
            });
            
            star.addEventListener('mouseleave', () => {
                const activeVal = parseInt(input.value) || 0;
                highlightStars(stars, activeVal, 'hover', true);
            });
            
            star.addEventListener('click', () => {
                const val = parseInt(star.getAttribute('data-value'));
                input.value = val;
                highlightStars(stars, val, 'active');
                
                // Trigger change to validate
                input.dispatchEvent(new Event('input'));
            });
        });
    });
    
    function highlightStars(stars, val, className, clearHover = false) {
        stars.forEach(s => {
            const starVal = parseInt(s.getAttribute('data-value'));
            if (clearHover) {
                s.classList.remove('hover');
            } else {
                if (starVal <= val) {
                    s.classList.add(className);
                } else {
                    s.classList.remove(className);
                }
            }
        });
    }

    btnNext.addEventListener('click', () => {
        // Validate current slide answers
        const currentSlide = slides[currentSlideIdx];
        const qtype = currentSlide.getAttribute('data-qtype');
        const qid = currentSlide.getAttribute('data-qid');
        
        let valid = false;
        if (qtype === 'mcq') {
            const selected = currentSlide.querySelector('input[type="radio"]:checked');
            if (selected) valid = true;
        } else if (qtype === 'dropdown') {
            const select = currentSlide.querySelector('select');
            if (select.value) valid = true;
        } else if (qtype === 'checkbox') {
            const checked = currentSlide.querySelectorAll('input[type="checkbox"]:checked');
            if (checked.length > 0) valid = true;
        } else if (qtype === 'rating') {
            const val = currentSlide.querySelector('.rating-val').value;
            if (val) valid = true;
        } else if (qtype === 'text') {
            const textVal = currentSlide.querySelector('textarea').value.trim();
            if (textVal) valid = true;
        }
        
        if (!valid) {
            showToast('Please answer the question to proceed.', 'error');
            return;
        }
        
        if (currentSlideIdx < totalQuestions - 1) {
            transitionSlide(currentSlideIdx, currentSlideIdx + 1);
            currentSlideIdx++;
        } else {
            submitSurvey();
        }
    });

    btnPrev.addEventListener('click', () => {
        if (currentSlideIdx > 0) {
            transitionSlide(currentSlideIdx, currentSlideIdx - 1);
            currentSlideIdx--;
        }
    });
}

function transitionSlide(from, to) {
    const fromSlide = slides[from];
    const toSlide = slides[to];
    
    gsap.timeline()
        .to(fromSlide, { x: to > from ? -40 : 40, opacity: 0, duration: 0.25, onComplete: () => {
            fromSlide.classList.remove('active');
            toSlide.classList.add('active');
            gsap.fromTo(toSlide, { x: to > from ? 40 : -40, opacity: 0 }, { x: 0, opacity: 1, duration: 0.35 });
        }});
        
    setTimeout(() => {
        updateButtonStates();
    }, 100);
}

function updateButtonStates() {
    btnPrev.style.visibility = currentSlideIdx === 0 ? 'hidden' : 'visible';
    btnNext.innerHTML = currentSlideIdx === totalQuestions - 1 ? 'Submit Responses <i class="fa-solid fa-cloud-arrow-up ms-2"></i>' : 'Next <i class="fa-solid fa-arrow-right ms-2"></i>';
    
    // Update progress
    progressText.textContent = `${currentSlideIdx + 1} of ${totalQuestions}`;
    progressBar.style.width = `${((currentSlideIdx + 1) / totalQuestions) * 100}%`;
}

function submitSurvey() {
    // Construct answers object
    const answers = {};
    slides.forEach(slide => {
        const qid = slide.getAttribute('data-qid');
        const qtype = slide.getAttribute('data-qtype');
        
        if (qtype === 'mcq') {
            const input = slide.querySelector('input[type="radio"]:checked');
            answers[qid] = input.value;
        } else if (qtype === 'dropdown') {
            const select = slide.querySelector('select');
            answers[qid] = select.value;
        } else if (qtype === 'checkbox') {
            const checked = [];
            slide.querySelectorAll('input[type="checkbox"]:checked').forEach(c => checked.push(c.value));
            answers[qid] = checked;
        } else if (qtype === 'rating') {
            answers[qid] = slide.querySelector('.rating-val').value;
        } else if (qtype === 'text') {
            answers[qid] = slide.querySelector('textarea').value.trim();
        }
    });
    
    const payload = {
        survey_id: <?php echo $surveyId; ?>,
        answers: answers
    };
    
    fetch('api/responses.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            document.getElementById('success-custom-thanks').textContent = data.message;
            
            // Hide Form and show Success state with animation
            gsap.to(form, { opacity: 0, y: -20, duration: 0.3, onComplete: () => {
                form.remove();
                btnPrev.remove();
                btnNext.remove();
                
                successOverlay.style.display = 'block';
                gsap.fromTo(successOverlay, { scale: 0.95, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.4 });
            }});
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(err => showToast('Failed to submit response.', 'error'));
}
</script>

</body>
</html>
