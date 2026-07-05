<?php
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/config/db.php';

requireLogin();

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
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

// Fetch Metrics
try {
    // 1. Total Surveys
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM surveys WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalSurveys = (int)$stmt->fetch()['count'];

    // 2. Total Responses across all user's surveys
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM responses r 
        INNER JOIN surveys s ON r.survey_id = s.id 
        WHERE s.user_id = ?
    ");
    $stmt->execute([$userId]);
    $totalResponses = (int)$stmt->fetch()['count'];

    // 3. Active Polls
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM polls WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalPolls = (int)$stmt->fetch()['count'];

    // 4. Avg Completion Rate
    // Formula: (Total answers received / Total expected answers if all questions answered) * 100
    // Query sum of (question_count * submission_count) for each survey
    $stmt = $pdo->prepare("
        SELECT s.id,
               (SELECT COUNT(*) FROM questions q WHERE q.survey_id = s.id) as question_count,
               (SELECT COUNT(*) FROM responses r WHERE r.survey_id = s.id) as response_count,
               (SELECT COUNT(*) FROM answers a INNER JOIN responses r ON a.response_id = r.id WHERE r.survey_id = s.id) as answer_count
        FROM surveys s
        WHERE s.user_id = ?
    ");
    $stmt->execute([$userId]);
    $surveysMeta = $stmt->fetchAll();

    $expectedAnswers = 0;
    $actualAnswers = 0;
    foreach ($surveysMeta as $meta) {
        $expectedAnswers += $meta['question_count'] * $meta['response_count'];
        $actualAnswers += $meta['answer_count'];
    }

    $avgCompletionRate = $expectedAnswers > 0 ? round(($actualAnswers / $expectedAnswers) * 100) : 100;
    if ($avgCompletionRate > 100) $avgCompletionRate = 100;

    // Fetch Surveys List
    $stmt = $pdo->prepare("
        SELECT s.*, 
               (SELECT COUNT(*) FROM questions q WHERE q.survey_id = s.id) as question_count,
               (SELECT COUNT(*) FROM responses r WHERE r.survey_id = s.id) as response_count
        FROM surveys s
        WHERE s.user_id = ?
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$userId]);
    $surveys = $stmt->fetchAll();

    // Fetch Polls List
    $stmt = $pdo->prepare("
        SELECT p.*, u.name as creator_name 
        FROM polls p 
        INNER JOIN users u ON p.user_id = u.id 
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([]);
    $pollsRaw = $stmt->fetchAll();
    
    $polls = [];
    foreach ($pollsRaw as $p) {
        $pollId = $p['id'];
        $options = json_decode($p['options'], true);
        
        // Get votes
        $vStmt = $pdo->prepare("SELECT option_index, COUNT(*) as count FROM poll_votes WHERE poll_id = ? GROUP BY option_index");
        $vStmt->execute([$pollId]);
        $votesRaw = $vStmt->fetchAll();
        
        $voteCounts = array_fill(0, count($options), 0);
        $totalVotes = 0;
        foreach ($votesRaw as $vr) {
            $idx = (int)$vr['option_index'];
            $cnt = (int)$vr['count'];
            if (isset($voteCounts[$idx])) {
                $voteCounts[$idx] = $cnt;
                $totalVotes += $cnt;
            }
        }
        
        // Check if current user has voted
        $hasVoted = false;
        $userVotedOption = null;
        $chkStmt = $pdo->prepare("SELECT option_index FROM poll_votes WHERE poll_id = ? AND user_id = ? LIMIT 1");
        $chkStmt->execute([$pollId, $userId]);
        $userVote = $chkStmt->fetch();
        if ($userVote) {
            $hasVoted = true;
            $userVotedOption = (int)$userVote['option_index'];
        } elseif (isset($_SESSION['voted_polls'][$pollId])) {
            $hasVoted = true;
            $userVotedOption = $_SESSION['voted_polls'][$pollId];
        }
        
        $createdAtTime = strtotime($p['created_at']);
        $expiresAtTime = $createdAtTime + ($p['duration_hours'] * 3600);
        $isExpired = time() > $expiresAtTime;
        
        $polls[] = [
            'id' => $pollId,
            'question' => $p['question'],
            'options' => $options,
            'vote_counts' => $voteCounts,
            'total_votes' => $totalVotes,
            'has_voted' => $hasVoted,
            'user_voted_option' => $userVotedOption,
            'is_expired' => $isExpired,
            'creator_name' => $p['creator_name']
        ];
    }

} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}

// Greeting calculation
$hour = date('H');
if ($hour < 12) {
    $greeting = "Good morning";
} elseif ($hour < 17) {
    $greeting = "Good afternoon";
} else {
    $greeting = "Good evening";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SurveyFlow</title>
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
    <div class="container d-flex align-items-center justify-content-between position-relative">
        
        <!-- Logo -->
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
            <a href="dashboard.php" class="nav-link active">Dashboard</a>
            <a href="surveys.php" class="nav-link">Surveys</a>
            <a href="polls.php" class="nav-link">Polls</a>
            <div class="nav-indicator"></div>
        </div>
        
        <!-- User Dropdown & Mode Switch -->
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
<div class="container py-5">
    
    <!-- Hero Header -->
    <div class="mb-5">
        <h2 class="fw-extrabold display-6"><?php echo $greeting; ?>, <?php echo htmlspecialchars($userName); ?> 👋</h2>
        <p class="text-secondary">Here is an overview of your active surveys and research metrics.</p>
    </div>
    
    <!-- Metric Cards Grid -->
    <div class="row g-4 mb-5">
        
        <!-- Total Surveys -->
        <div class="col-md-6 col-xl-3">
            <div class="glass-card p-4 border border-light-subtle position-relative overflow-hidden">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-secondary small fw-semibold m-0">Surveys Created</p>
                        <h3 class="display-6 fw-bold m-0 mono-stat" id="stat-surveys">0</h3>
                    </div>
                    <div class="p-3 rounded-3 bg-glass text-violet border border-light-subtle">
                        <i class="fa-solid fa-file-invoice"></i>
                    </div>
                </div>
                <!-- Sparkline SVG -->
                <svg viewBox="0 0 100 25" class="w-100" style="height: 30px;">
                    <path d="M0,20 Q15,5 30,15 T60,5 T90,12 T100,8" fill="none" stroke="var(--accent-violet)" stroke-width="2.5" stroke-linecap="round"></path>
                </svg>
            </div>
        </div>
        
        <!-- Total Responses -->
        <div class="col-md-6 col-xl-3">
            <div class="glass-card p-4 border border-light-subtle position-relative overflow-hidden">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-secondary small fw-semibold m-0">Responses</p>
                        <h3 class="display-6 fw-bold m-0 mono-stat" id="stat-responses">0</h3>
                    </div>
                    <div class="p-3 rounded-3 bg-glass text-cyan border border-light-subtle">
                        <i class="fa-solid fa-users-viewfinder"></i>
                    </div>
                </div>
                <!-- Sparkline SVG -->
                <svg viewBox="0 0 100 25" class="w-100" style="height: 30px;">
                    <path d="M0,22 Q20,10 40,18 T80,4 T100,10" fill="none" stroke="var(--accent-cyan)" stroke-width="2.5" stroke-linecap="round"></path>
                </svg>
            </div>
        </div>
        
        <!-- Active Polls -->
        <div class="col-md-6 col-xl-3">
            <div class="glass-card p-4 border border-light-subtle position-relative overflow-hidden">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-secondary small fw-semibold m-0">Active Polls</p>
                        <h3 class="display-6 fw-bold m-0 mono-stat" id="stat-polls">0</h3>
                    </div>
                    <div class="p-3 rounded-3 bg-glass text-pink border border-light-subtle">
                        <i class="fa-solid fa-square-poll-horizontal"></i>
                    </div>
                </div>
                <!-- Sparkline SVG -->
                <svg viewBox="0 0 100 25" class="w-100" style="height: 30px;">
                    <path d="M0,15 Q30,5 50,20 T80,10 T100,5" fill="none" stroke="var(--accent-pink)" stroke-width="2.5" stroke-linecap="round"></path>
                </svg>
            </div>
        </div>
        
        <!-- Completion Rate -->
        <div class="col-md-6 col-xl-3">
            <div class="glass-card p-4 border border-light-subtle position-relative overflow-hidden">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-secondary small fw-semibold m-0">Avg. Completion Rate</p>
                        <h3 class="display-6 fw-bold m-0 mono-stat"><span id="stat-rate">0</span>%</h3>
                    </div>
                    <div class="p-3 rounded-3 bg-glass text-success border border-light-subtle">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
                <!-- Sparkline SVG -->
                <svg viewBox="0 0 100 25" class="w-100" style="height: 30px;">
                    <path d="M0,18 Q20,15 40,8 T70,5 T100,2" fill="none" stroke="var(--success)" stroke-width="2.5" stroke-linecap="round"></path>
                </svg>
            </div>
        </div>

    </div>
    
    <!-- Survey Grid Section -->
    <div class="mb-5" id="surveys-section">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold m-0">My Surveys</h3>
            <a href="create-survey.php" class="btn btn-gradient btn-magnetic d-flex align-items-center gap-2">
                <i class="fa-solid fa-plus"></i> Create Survey
            </a>
        </div>
        
        <?php if (empty($surveys)): ?>
            <div class="glass-card p-5 text-center border border-light-subtle">
                <div class="fs-1 mb-3 text-secondary"><i class="fa-regular fa-clipboard"></i></div>
                <h4 class="h5">No surveys created yet</h4>
                <p class="text-secondary small mb-4">Create your first custom questionnaire to gather user insights.</p>
                <a href="create-survey.php" class="btn btn-glass">Get Started</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($surveys as $survey): ?>
                    <?php 
                        $statusClass = 'bg-secondary text-light';
                        if ($survey['status'] === 'active') $statusClass = 'bg-success-subtle text-success';
                        elseif ($survey['status'] === 'closed') $statusClass = 'bg-danger-subtle text-danger';
                        
                        // Progress calculation against target of 100 responses
                        $target = 100;
                        $progressPercent = min(($survey['response_count'] / $target) * 100, 100);
                        
                        $takeLink = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/take-survey.php?id=" . $survey['id'];
                    ?>
                    <div class="col-md-6 glass-card-reveal">
                        <div class="glass-card p-4 border border-light-subtle h-100 d-flex flex-column justify-content-between glass-card-hover">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <span class="badge rounded-pill bg-glass border border-light-subtle text-violet px-3 py-1 font-semibold small"><?php echo htmlspecialchars($survey['category']); ?></span>
                                    <span class="badge rounded-pill <?php echo $statusClass; ?> px-3 py-1 text-capitalize small"><?php echo htmlspecialchars($survey['status']); ?></span>
                                </div>
                                <h4 class="h5 fw-bold mb-2"><?php echo htmlspecialchars($survey['title']); ?></h4>
                                <p class="text-secondary small mb-4 line-clamp-2"><?php echo htmlspecialchars($survey['description']); ?></p>
                            </div>
                            
                            <div>
                                <div class="d-flex justify-content-between text-secondary small mb-2">
                                    <span><?php echo $survey['question_count']; ?> Question(s)</span>
                                    <span><?php echo $survey['response_count']; ?> response(s) / <?php echo $target; ?> target</span>
                                </div>
                                <div class="progress bg-glass mb-4" style="height: 6px; border-radius: 3px;">
                                    <div class="progress-bar" style="background: var(--gradient-main); width: <?php echo $progressPercent; ?>%; border-radius: 3px;"></div>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <a href="results.php?id=<?php echo $survey['id']; ?>" class="btn btn-glass btn-sm py-2 px-3 flex-grow-1 text-center"><i class="fa-solid fa-chart-pie me-2"></i> Results</a>
                                    <button class="btn btn-glass btn-sm py-2 px-3 btn-copy" data-copy="<?php echo $takeLink; ?>"><i class="fa-solid fa-share-nodes"></i></button>
                                    <button class="btn btn-glass btn-sm py-2 px-3 text-danger btn-delete-survey" data-id="<?php echo $survey['id']; ?>"><i class="fa-solid fa-trash-can"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Poll Section -->
    <div id="polls-section">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold m-0">Live Polls</h3>
            <a href="create-poll.php" class="btn btn-gradient btn-magnetic d-flex align-items-center gap-2">
                <i class="fa-solid fa-plus"></i> Create Poll
            </a>
        </div>
        
        <?php if (empty($polls)): ?>
            <div class="glass-card p-5 text-center border border-light-subtle">
                <div class="fs-1 mb-3 text-secondary"><i class="fa-solid fa-square-poll-vertical"></i></div>
                <h4 class="h5">No polls available</h4>
                <p class="text-secondary small mb-4">Start a quick-fire poll to instantly collect votes from your community.</p>
                <a href="create-poll.php" class="btn btn-glass">Create Poll</a>
            </div>
        <?php else: ?>
            <div class="polls-scroll-row">
                <?php foreach ($polls as $poll): ?>
                    <div class="glass-card p-4 border border-light-subtle glass-card-hover" style="min-width: 320px; max-width: 360px; flex-shrink: 0;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="small text-secondary"><i class="fa-regular fa-user text-violet me-1"></i> <?php echo htmlspecialchars($poll['creator_name']); ?></span>
                            <?php if ($poll['is_expired']): ?>
                                <span class="badge bg-danger-subtle text-danger px-2 py-1 small">Ended</span>
                            <?php else: ?>
                                <span class="badge bg-success-subtle text-success px-2 py-1 small">Live</span>
                            <?php endif; ?>
                        </div>
                        <h4 class="h6 fw-bold mb-3" style="min-height: 44px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"><?php echo htmlspecialchars($poll['question']); ?></h4>
                        
                        <div class="poll-options-container" data-poll-id="<?php echo $poll['id']; ?>">
                            <?php foreach ($poll['options'] as $idx => $opt): ?>
                                <?php
                                    $votes = $poll['vote_counts'][$idx];
                                    $percent = $poll['total_votes'] > 0 ? round(($votes / $poll['total_votes']) * 100) : 0;
                                    $isVotedOption = $poll['has_voted'] && $poll['user_voted_option'] === $idx;
                                ?>
                                <div class="poll-option-row">
                                    <div class="poll-option-bar <?php echo $poll['has_voted'] || $poll['is_expired'] ? 'disabled' : ''; ?>" data-option-index="<?php echo $idx; ?>">
                                        <div class="poll-option-fill" style="width: <?php echo ($poll['has_voted'] || $poll['is_expired']) ? $percent . '%' : '0'; ?>;"></div>
                                        <div class="poll-option-label">
                                            <span>
                                                <?php if ($isVotedOption): ?>
                                                    <i class="fa-solid fa-circle-check text-violet me-1"></i>
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($opt); ?>
                                            </span>
                                            <span class="mono-stat"><?php echo $percent; ?>%</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top border-light-subtle text-secondary small">
                            <span><i class="fa-solid fa-check-to-slot text-cyan me-1"></i> <span class="mono-stat"><?php echo $poll['total_votes']; ?></span> votes</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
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
// Animate counters on dashboard load
window.addEventListener('load', () => {
    animateCounter(document.getElementById('stat-surveys'), <?php echo $totalSurveys; ?>);
    animateCounter(document.getElementById('stat-responses'), <?php echo $totalResponses; ?>);
    animateCounter(document.getElementById('stat-polls'), <?php echo $totalPolls; ?>);
    animateCounter(document.getElementById('stat-rate'), <?php echo $avgCompletionRate; ?>);
});

// AJAX Delete Survey
document.querySelectorAll('.btn-delete-survey').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        if (confirm('Are you sure you want to delete this survey? All associated responses will be lost.')) {
            fetch(`api/surveys.php?id=${id}`, {
                method: 'DELETE'
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    btn.closest('.glass-card-reveal').style.transform = 'scale(0.95)';
                    btn.closest('.glass-card-reveal').style.opacity = '0';
                    setTimeout(() => {
                        btn.closest('.glass-card-reveal').remove();
                        // Reload if empty
                        location.reload();
                    }, 500);
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(err => showToast('Failed to delete survey', 'error'));
        }
    });
});

// AJAX Poll Vote click handler
document.querySelectorAll('.poll-option-bar').forEach(bar => {
    bar.addEventListener('click', function() {
        const parent = this.closest('.poll-options-container');
        if (this.classList.contains('disabled')) return;
        
        const pollId = parent.getAttribute('data-poll-id');
        const optionIndex = this.getAttribute('data-option-index');
        
        fetch('api/polls.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: 'vote',
                poll_id: pollId,
                option_index: optionIndex
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                // Animate bars with new distributions
                const totalVotes = data.total_votes;
                const bars = parent.querySelectorAll('.poll-option-bar');
                
                bars.forEach((b, index) => {
                    b.classList.add('disabled');
                    const fill = b.querySelector('.poll-option-fill');
                    const labelPercent = b.querySelector('.mono-stat');
                    
                    const votes = data.vote_counts[index];
                    const percent = totalVotes > 0 ? Math.round((votes / totalVotes) * 100) : 0;
                    
                    animatePollBar(fill, percent);
                    labelPercent.textContent = percent + '%';
                });
                
                // Add checks
                const currentLabel = this.querySelector('.poll-option-label span');
                currentLabel.innerHTML = `<i class="fa-solid fa-circle-check text-violet me-1"></i>` + currentLabel.innerHTML;
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(err => showToast('Error submitting vote', 'error'));
    });
});
</script>

</body>
</html>
