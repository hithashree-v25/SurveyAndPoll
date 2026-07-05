<?php
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/helpers/sanitize.php';

$userId = $_SESSION['user_id'] ?? null;
$userName = $_SESSION['user_name'] ?? null;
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

// Fetch all polls
$polls = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, u.name as creator_name 
        FROM polls p 
        INNER JOIN users u ON p.user_id = u.id 
        ORDER BY p.created_at DESC
    ");
    $pollsRaw = $stmt->fetchAll();
    
    foreach ($pollsRaw as $p) {
        $pollId = (int)$p['id'];
        $options = json_decode($p['options'], true) ?: [];
        
        // Count votes per option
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
        
        // Check if user has already voted
        $hasVoted = false;
        $userVotedOption = null;
        if ($userId) {
            $chkStmt = $pdo->prepare("SELECT option_index FROM poll_votes WHERE poll_id = ? AND user_id = ? LIMIT 1");
            $chkStmt->execute([$pollId, $userId]);
            $userVote = $chkStmt->fetch();
            if ($userVote) {
                $hasVoted = true;
                $userVotedOption = (int)$userVote['option_index'];
            }
        } elseif (isset($_SESSION['voted_polls'][$pollId])) {
            $hasVoted = true;
            $userVotedOption = (int)$_SESSION['voted_polls'][$pollId];
        }
        
        // Check if expired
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
            'creator_name' => $p['creator_name'],
            'created_at' => $p['created_at']
        ];
    }
} catch (PDOException $e) {
    $db_error = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Polls - SurveyFlow</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="styles.css">
    <style>
        .poll-card {
            transition: all 0.3s;
        }
        .poll-options-list {
            display: flex;
            flex-column: gap-12px;
            flex-direction: column;
            gap: 12px;
        }
        .poll-option-btn {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-glass);
            border-radius: 12px;
            padding: 14px 20px;
            color: var(--text-primary);
            font-weight: 600;
            width: 100%;
            text-align: left;
            transition: all 0.25s;
            cursor: pointer;
        }
        .poll-option-btn:hover {
            border-color: var(--accent-violet);
            background: rgba(124, 58, 237, 0.08);
            transform: translateX(4px);
        }
        .light-theme .poll-option-btn {
            background: rgba(0, 0, 0, 0.02);
        }
        .light-theme .poll-option-btn:hover {
            background: rgba(124, 58, 237, 0.05);
        }
        
        .creation-banner {
            background: linear-gradient(135deg, rgba(236, 72, 153, 0.1) 0%, rgba(6, 182, 212, 0.1) 100%);
            border: 1px solid var(--border-glass);
            border-radius: 24px;
            position: relative;
            overflow: hidden;
        }
        .creation-banner::before {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(236, 72, 153, 0.15) 0%, transparent 70%);
            top: -50px;
            right: -50px;
            z-index: 1;
        }
    </style>
</head>
<body>

<!-- Navigation Header -->
<nav class="navbar-frosted">
    <div class="container px-4 d-flex justify-content-between align-items-center">
        
        <!-- Logo -->
        <a href="index.php" class="d-flex align-items-center text-decoration-none text-white brand-logo-anim">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="url(#navLogoGrad)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="me-2">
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
            <a href="polls.php" class="nav-link active">Polls</a>
            <div class="nav-indicator"></div>
        </div>
        
        <!-- Profile Dropdown -->
        <div class="d-flex align-items-center gap-3">
            <button class="theme-switch" id="theme-toggle">☀️</button>
            
            <?php if ($userId): ?>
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
            <?php else: ?>
                <a href="login.php" class="btn btn-glass py-2 px-3 small" style="border-radius: 8px;">Log In</a>
            <?php endif; ?>
        </div>

    </div>
</nav>

<!-- Page Content -->
<div class="container py-5">
    
    <!-- Header Block -->
    <div class="row align-items-center mb-5 g-4">
        <div class="col-lg-8">
            <h2 class="fw-extrabold display-6 m-0">Real-time Polls 📊</h2>
            <p class="text-secondary mt-2 mb-0">Cast your vote on quick-fire questions, see visual percentage counts instantly, or launch your own poll.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <a href="create-poll.php" class="btn btn-gradient btn-magnetic"><i class="fa-solid fa-plus me-2"></i> Create Poll</a>
        </div>
    </div>

    <!-- DB Error Handler -->
    <?php if (isset($db_error)): ?>
        <div class="glass-card p-4 text-center border-danger">
            <p class="text-danger m-0"><strong>Database Error:</strong> <?php echo htmlspecialchars($db_error); ?></p>
        </div>
    <?php endif; ?>

    <!-- Polls Grid -->
    <div class="row g-4" id="polls-grid">
        <?php if (!empty($polls)): ?>
            <?php foreach ($polls as $p): 
                $pollId = (int)$p['id'];
                $hasVoted = $p['has_voted'];
                $isExpired = $p['is_expired'];
                $totalVotes = $p['total_votes'];
                $userVotedOption = $p['user_voted_option'];
            ?>
                <div class="col-md-6" id="poll-card-<?php echo $pollId; ?>">
                    <div class="glass-card h-100 p-4 p-md-5 border border-light-subtle d-flex flex-column justify-content-between poll-card">
                        
                        <div>
                            <!-- Header / Metadata -->
                            <div class="d-flex justify-content-between align-items-center mb-3 text-secondary small">
                                <div><i class="fa-solid fa-user me-1 text-cyan"></i> Creator: <?php echo htmlspecialchars($p['creator_name']); ?></div>
                                <div class="d-flex gap-2">
                                    <?php if ($isExpired): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" style="font-size: 10px;">Closed</span>
                                    <?php else: ?>
                                        <span class="badge bg-glass border border-light-subtle text-success px-2 py-1" style="font-size: 10px;">Active</span>
                                    <?php endif; ?>
                                    <?php if ($hasVoted): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 10px;">Voted</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Question -->
                            <h4 class="h5 fw-bold mb-4"><?php echo htmlspecialchars($p['question']); ?></h4>
                            
                            <!-- Options Content (JS switches display depending on status) -->
                            <div class="poll-content-block">
                                <?php if ($hasVoted || $isExpired): ?>
                                    <!-- Results view -->
                                    <div class="poll-results-view d-flex flex-column gap-3">
                                        <?php foreach ($p['options'] as $idx => $opt): 
                                            $count = $p['vote_counts'][$idx];
                                            $pct = $totalVotes > 0 ? round(($count / $totalVotes) * 100) : 0;
                                            $isVotedOption = ($hasVoted && $userVotedOption === $idx);
                                        ?>
                                            <div class="poll-option-row">
                                                <div class="poll-option-bar border border-light-subtle d-flex justify-content-between align-items-center <?php echo $isVotedOption ? 'border-primary' : ''; ?>" style="height: 48px; border-radius: 12px;">
                                                    <div class="poll-option-fill" style="width: <?php echo $pct; ?>%; background: var(--gradient-glow);"></div>
                                                    <div class="poll-option-label px-3 font-semibold w-100 d-flex justify-content-between align-items-center" style="z-index: 2; font-size: 14px;">
                                                        <span>
                                                            <?php echo htmlspecialchars($opt); ?>
                                                            <?php if ($isVotedOption): ?>
                                                                <i class="fa-solid fa-circle-check text-violet ms-1"></i>
                                                            <?php endif; ?>
                                                        </span>
                                                        <span class="mono-stat"><?php echo $pct; ?>% (<?php echo $count; ?>)</span>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <!-- Voting Buttons view -->
                                    <div class="poll-voting-view poll-options-list">
                                        <?php foreach ($p['options'] as $idx => $opt): ?>
                                            <button type="button" class="poll-option-btn text-start" data-poll-id="<?php echo $pollId; ?>" data-option-index="<?php echo $idx; ?>">
                                                <?php echo htmlspecialchars($opt); ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Footer metadata -->
                        <div class="border-top border-light-subtle pt-3 mt-4 d-flex justify-content-between align-items-center text-secondary small">
                            <div class="poll-total-votes"><i class="fa-solid fa-square-poll-vertical me-1"></i> <span class="mono-stat font-bold"><?php echo $totalVotes; ?></span> votes cast</div>
                            <div><i class="fa-solid fa-clock me-1"></i> Created <?php echo date('M d, Y', strtotime($p['created_at'])); ?></div>
                        </div>
                        
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="glass-card p-5 text-center border-light-subtle">
                    <div class="fs-1 text-secondary mb-3"><i class="fa-solid fa-chart-bar"></i></div>
                    <h4 class="fw-bold">No active polls available</h4>
                    <p class="text-secondary mb-0">Be the first to launch a new poll!</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Premium Call to Action Banner -->
    <div class="mt-5 creation-banner p-4 p-md-5 text-center">
        <div class="position-relative" style="z-index: 10;">
            <h3 class="fw-extrabold h4 mb-2">Have a quick question for the community?</h3>
            <p class="text-secondary small mb-4" style="max-width: 600px; margin: 0 auto;">Create a real-time poll in seconds. Share it with friends and watch the results update with live animations.</p>
            <a href="create-poll.php" class="btn btn-gradient btn-magnetic">Launch a Live Poll</a>
        </div>
    </div>

</div>

<!-- GSAP Core & ScrollTrigger -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Core App JS -->
<script src="app.js"></script>
<!-- GSAP Animations Trigger -->
<script src="gsap-animations.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // AJax Voting handler
    document.querySelectorAll('.poll-option-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const pollId = btn.getAttribute('data-poll-id');
            const optionIndex = btn.getAttribute('data-option-index');
            const cardBody = btn.closest('.poll-card');
            
            if (!pollId || optionIndex === null) return;
            
            // Send AJAX Vote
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
                    showToast(data.message || 'Vote registered!', 'success');
                    
                    // Fetch updated details for this specific poll to show results instantly
                    fetch(`api/polls.php?id=${pollId}`)
                    .then(r => r.json())
                    .then(pollData => {
                        if (pollData.success) {
                            renderPollResults(cardBody, pollData.poll);
                        }
                    });
                } else {
                    showToast(data.message || 'Failed to submit vote.', 'error');
                }
            })
            .catch(err => {
                showToast('An error occurred. Please try again.', 'error');
            });
        });
    });

    function renderPollResults(card, poll) {
        const contentBlock = card.querySelector('.poll-content-block');
        const totalVotesSpan = card.querySelector('.poll-total-votes .mono-stat');
        
        if (!contentBlock || !totalVotesSpan) return;
        
        // Update total votes count
        totalVotesSpan.textContent = poll.total_votes;
        
        // Build the results markup
        let resultsHtml = `<div class="poll-results-view d-flex flex-column gap-3">`;
        
        poll.options.forEach((opt, idx) => {
            const count = poll.vote_counts[idx];
            const pct = poll.total_votes > 0 ? Math.round((count / poll.total_votes) * 100) : 0;
            const isVotedOption = (poll.user_voted_option === idx);
            
            resultsHtml += `
                <div class="poll-option-row">
                    <div class="poll-option-bar border border-light-subtle d-flex justify-content-between align-items-center ${isVotedOption ? 'border-primary' : ''}" style="height: 48px; border-radius: 12px; overflow: hidden; position: relative;">
                        <div class="poll-option-fill" style="width: 0%; background: var(--gradient-glow); position: absolute; left:0; top:0; bottom:0; z-index: 1;"></div>
                        <div class="poll-option-label px-3 font-semibold w-100 d-flex justify-content-between align-items-center" style="z-index: 2; font-size: 14px;">
                            <span>
                                ${escapeHtml(opt)}
                                ${isVotedOption ? '<i class="fa-solid fa-circle-check text-violet ms-1"></i>' : ''}
                            </span>
                            <span class="mono-stat">${pct}% (${count})</span>
                        </div>
                    </div>
                </div>
            `;
        });
        
        resultsHtml += `</div>`;
        
        // Update content block with results
        contentBlock.innerHTML = resultsHtml;
        
        // Animate the result bars using animatePollBar or GSAP directly
        const fills = contentBlock.querySelectorAll('.poll-option-fill');
        poll.options.forEach((opt, idx) => {
            const count = poll.vote_counts[idx];
            const pct = poll.total_votes > 0 ? Math.round((count / poll.total_votes) * 100) : 0;
            const fill = fills[idx];
            
            if (typeof animatePollBar === 'function') {
                animatePollBar(fill, pct);
            } else {
                fill.style.width = pct + '%';
            }
        });
        
        // Add a "Voted" badge to the card header
        const headerBadgeArea = card.querySelector('.d-flex.gap-2');
        if (headerBadgeArea) {
            headerBadgeArea.innerHTML += `<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 10px;">Voted</span>`;
        }
    }

    function escapeHtml(text) {
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
});
</script>

</body>
</html>
