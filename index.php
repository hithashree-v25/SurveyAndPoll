<?php
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/config/db.php';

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

// Fetch Active Polls
$polls = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, u.name as creator_name 
        FROM polls p 
        INNER JOIN users u ON p.user_id = u.id 
        ORDER BY p.created_at DESC 
        LIMIT 6
    ");
    $pollsRaw = $stmt->fetchAll();
    
    foreach ($pollsRaw as $p) {
        $pollId = $p['id'];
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
    $db_error = $e->getMessage();
}

// Fetch Global Stats for Stats Bar
$surveysCreatedCount = 1240;
$votesCastCount = 48300;
$activeTodayCount = 320;
try {
    $sCount = (int)$pdo->query("SELECT COUNT(*) FROM surveys")->fetchColumn();
    if ($sCount > 0) {
        $surveysCreatedCount = 1240 + $sCount;
    }
    
    $vCount = (int)$pdo->query("SELECT COUNT(*) FROM answers")->fetchColumn();
    $pvCount = (int)$pdo->query("SELECT COUNT(*) FROM poll_votes")->fetchColumn();
    if ($vCount > 0 || $pvCount > 0) {
        $votesCastCount = 48300 + $vCount + $pvCount;
    }
    
    $activeSurveys = (int)$pdo->query("SELECT COUNT(*) FROM surveys WHERE status='active'")->fetchColumn();
    $activePolls = (int)$pdo->query("SELECT COUNT(*) FROM polls")->fetchColumn(); // Seeded ones count as active
    if ($activeSurveys > 0 || $activePolls > 0) {
        $activeTodayCount = 320 + $activeSurveys + $activePolls;
    }
} catch (PDOException $e) {
    // Ignore, fallback to default
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SurveyFlow - Know What People Think</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome & Lucide Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet">
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="styles.css">
    
    <style>
        /* Typography overrides */
        h1, h2, h3, .display-headline {
            font-family: 'Space Grotesk', sans-serif !important;
            letter-spacing: -0.02em;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: #0A0A14 !important; /* Deep navy-black */
        }
        
        /* Aura breathing background glow */
        .aura-bg-container {
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
            height: 600px;
            overflow: hidden;
            z-index: -2;
            pointer-events: none;
        }
        .aura-glow {
            position: absolute;
            top: 20%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 70vw;
            height: 70vw;
            max-width: 800px;
            max-height: 800px;
            background: radial-gradient(circle, rgba(124,58,237,0.18) 0%, rgba(6,182,212,0.12) 40%, rgba(10,10,20,0) 70%);
            filter: blur(80px);
            animation: auraBreathe 4s ease-in-out infinite alternate;
        }
        @keyframes auraBreathe {
            0% {
                transform: translate(-50%, -50%) scale(0.9);
                opacity: 0.7;
            }
            100% {
                transform: translate(-50%, -50%) scale(1.1);
                opacity: 1.0;
            }
        }
        
        /* Particles Container */
        .particles-container {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: -1;
            overflow: hidden;
        }
        .particle {
            position: absolute;
            background: radial-gradient(circle, rgba(6, 182, 212, 0.5) 0%, rgba(124, 58, 237, 0.3) 100%);
            border-radius: 50%;
            box-shadow: 0 0 6px rgba(6, 182, 212, 0.4);
            animation: floatParticle linear infinite;
        }
        @keyframes floatParticle {
            0% {
                transform: translateY(105vh) translateX(0) scale(1);
                opacity: 0;
            }
            10% {
                opacity: 0.6;
            }
            90% {
                opacity: 0.6;
            }
            100% {
                transform: translateY(-10vh) translateX(60px) scale(0.5);
                opacity: 0;
            }
        }
        
        /* Premium custom labels */
        .badge-premium {
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-size: 11px;
            background: rgba(124, 58, 237, 0.12);
            color: #a78bfa;
            border: 1px solid rgba(124, 58, 237, 0.2);
            border-radius: 50px;
        }
        
        /* Card border violet glow hover */
        .poll-card-premium {
            transition: border-color 0.3s, box-shadow 0.3s, transform 0.3s;
            min-width: 320px;
            max-width: 320px;
        }
        .poll-card-premium:hover {
            transform: translateY(-4px);
            border-color: rgba(124, 58, 237, 0.5) !important;
            box-shadow: 0 0 20px rgba(124,58,237,0.3);
        }
        
        .nav-link-premium {
            font-family: 'Inter', sans-serif;
            font-weight: 500;
            color: var(--text-secondary);
            transition: color 0.3s;
        }
        .nav-link-premium:hover {
            color: #F1F5F9;
        }
        
        /* Horizontal row padding options */
        .scroll-row-container {
            position: relative;
        }
        .scroll-fade-left {
            position: absolute;
            left: 0; top: 0; bottom: 0; width: 40px;
            background: linear-gradient(to right, #0A0A14, transparent);
            pointer-events: none; z-index: 10;
        }
        .scroll-fade-right {
            position: absolute;
            right: 0; top: 0; bottom: 0; width: 40px;
            background: linear-gradient(to left, #0A0A14, transparent);
            pointer-events: none; z-index: 10;
        }
    </style>
</head>
<body>

<!-- Background Floating Particles -->
<div class="particles-container">
    <?php for ($i = 0; $i < 30; $i++): 
        $size = rand(3, 7);
        $left = rand(1, 99);
        $duration = rand(8, 20);
        $delay = rand(0, 15);
    ?>
        <div class="particle" style="width: <?php echo $size; ?>px; height: <?php echo $size; ?>px; left: <?php echo $left; ?>%; animation-duration: <?php echo $duration; ?>s; animation-delay: -<?php echo $delay; ?>s;"></div>
    <?php endfor; ?>
</div>

<!-- Header Aura Background -->
<div class="aura-bg-container">
    <div class="aura-glow"></div>
</div>

<!-- Navbar -->
<nav class="navbar-frosted sticky-top">
    <div class="container d-flex align-items-center justify-content-between">
        <!-- Logo Left -->
        <a href="index.php" class="d-flex align-items-center text-decoration-none logo-anim">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="url(#navLogoGrad)" stroke-width="2.5" class="me-2">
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
            <span class="h4 m-0 fw-extrabold" style="background: var(--gradient-main); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">SurveyFlow</span>
        </a>
        
        <!-- Nav Links Center -->
        <div class="d-none d-md-flex align-items-center gap-4 nav-links-anim">
            <a href="index.php" class="nav-link-premium text-decoration-none active">Home</a>
            <a href="surveys.php" class="nav-link-premium text-decoration-none">Surveys</a>
            <a href="polls.php" class="nav-link-premium text-decoration-none">Polls</a>
            <?php if (isLoggedIn()): ?>
                <a href="dashboard.php" class="nav-link-premium text-decoration-none">Dashboard</a>
            <?php endif; ?>
        </div>
        
        <!-- CTA button right -->
        <div class="d-flex align-items-center gap-3 nav-cta-anim">
            <?php if (isLoggedIn()): ?>
                <a href="dashboard.php" class="btn btn-gradient btn-magnetic btn-sm py-2">Go to Dashboard</a>
                <div class="avatar-option m-0" style="background: <?php echo getAvatarGradient($userAvatar); ?>; width: 36px; height: 36px; font-size: 14px; cursor: pointer;" onclick="window.location.href='profile.php'">
                    <?php echo htmlspecialchars($userAvatar); ?>
                </div>
            <?php else: ?>
                <a href="login.php" class="nav-link-premium text-decoration-none me-2">Log In</a>
                <a href="register.php" class="btn btn-gradient btn-magnetic btn-sm py-2">Create Survey</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<header class="py-5 overflow-hidden position-relative">
    <div class="container py-5 text-center position-relative" style="z-index: 10;">
        <span class="badge badge-premium px-3 py-2 mb-3 hero-tagline">✨ Real-time Public Opinion Platform</span>
        <h1 class="display-3 fw-extrabold text-white mb-3 hero-title" style="max-width: 800px; margin: 0 auto; line-height: 1.1;">
            Know What <br>
            <span style="background: var(--gradient-main); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">People Think.</span>
        </h1>
        <p class="fs-5 text-secondary mb-5 hero-desc" style="max-width: 600px; margin: 0 auto;">
            Create beautiful, responsive surveys and quick-fire polls in seconds. Get instant feedback and dive deep into real-time analytics.
        </p>
        
        <div class="d-flex flex-wrap justify-content-center gap-3 hero-ctas">
            <?php if (isLoggedIn()): ?>
                <a href="create-survey.php" class="btn btn-gradient btn-magnetic px-4 py-3"><i class="fa-solid fa-plus me-2"></i> Create New Survey</a>
            <?php else: ?>
                <a href="register.php" class="btn btn-gradient btn-magnetic px-4 py-3"><i class="fa-solid fa-rocket me-2"></i> Get Started Free</a>
            <?php endif; ?>
            <a href="#polls-section" class="btn btn-glass px-4 py-3"><i class="fa-solid fa-chart-simple me-2"></i> Browse Live Polls</a>
        </div>
    </div>
</header>

<!-- Featured Active Polls Section -->
<section id="polls-section" class="py-5 position-relative">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 px-2">
            <div>
                <span class="badge badge-premium px-3 py-1 mb-2">Live Activity</span>
                <h2 class="h3 fw-bold text-white m-0">Featured Active Polls</h2>
            </div>
            <p class="text-secondary small m-0 mt-2 mt-md-0"><i class="fa-solid fa-users text-cyan me-1"></i> Cast your vote directly below to see real-time results!</p>
        </div>
        
        <div class="scroll-row-container">
            <div class="scroll-fade-left d-none d-md-block"></div>
            <div class="scroll-fade-right d-none d-md-block"></div>
            
            <div class="polls-scroll-row px-2">
                <?php if (empty($polls)): ?>
                    <div class="glass-card p-5 text-center w-100 border border-light-subtle">
                        <p class="text-secondary m-0">No active polls available at the moment.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($polls as $pIdx => $poll): ?>
                        <div class="glass-card p-4 border border-light-subtle poll-card-premium d-flex flex-column justify-content-between" data-poll-id="<?php echo $poll['id']; ?>">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="small text-secondary"><i class="fa-regular fa-clock me-1 text-violet"></i> Active</span>
                                    <span class="badge bg-glass text-secondary font-semibold uppercase px-2 py-1" style="font-size: 9px;"><i class="fa-solid fa-user-tie me-1"></i> <?php echo htmlspecialchars($poll['creator_name']); ?></span>
                                </div>
                                <h3 class="h6 fw-bold text-white mb-3" style="line-height: 1.4; min-height: 48px;"><?php echo htmlspecialchars($poll['question']); ?></h3>
                            </div>
                            
                            <div class="poll-options-container" data-voted="<?php echo $poll['has_voted'] ? 'true' : 'false'; ?>">
                                <?php foreach ($poll['options'] as $oIdx => $opt): 
                                    $votes = $poll['vote_counts'][$oIdx] ?? 0;
                                    $pct = $poll['total_votes'] > 0 ? round(($votes / $poll['total_votes']) * 100) : 0;
                                    $isUserVote = ($poll['user_voted_option'] === $oIdx);
                                ?>
                                    <div class="poll-option-row" data-option-index="<?php echo $oIdx; ?>">
                                        <div class="poll-option-bar <?php echo $isUserVote ? 'border-violet' : ''; ?>" style="<?php echo $poll['has_voted'] ? 'cursor: default;' : ''; ?>">
                                            <div class="poll-option-fill" style="width: <?php echo $poll['has_voted'] ? $pct : 0; ?>%;"></div>
                                            <div class="poll-option-label">
                                                <span>
                                                    <?php if ($isUserVote): ?>
                                                        <i class="fa-solid fa-circle-check text-cyan me-1"></i>
                                                    <?php endif; ?>
                                                    <?php echo htmlspecialchars($opt); ?>
                                                </span>
                                                <span class="option-percent-label" style="display: <?php echo $poll['has_voted'] ? 'inline' : 'none'; ?>;"><?php echo $pct; ?>%</span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-light-subtle">
                                <span class="small text-secondary"><i class="fa-solid fa-envelope-open-text me-1 text-cyan"></i> <span class="total-votes-count mono-stat fw-bold"><?php echo number_format($poll['total_votes']); ?></span> votes</span>
                                <a href="#" class="small text-decoration-none text-violet font-semibold view-results-trigger" style="display: <?php echo $poll['has_voted'] ? 'inline' : 'none'; ?>;">Details <i class="fa-solid fa-arrow-right ms-1"></i></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Stats Bar Section -->
<section class="py-5 mt-4">
    <div class="container">
        <div class="glass-card p-5 border border-light-subtle">
            <div class="row g-4 text-center">
                <!-- Stat 1 -->
                <div class="col-md-4">
                    <p class="text-secondary small fw-semibold uppercase letter-spacing-1 mb-2">Surveys Created</p>
                    <h3 class="display-5 fw-extrabold text-white m-0 mono-stat" id="stat-surveys" data-target="<?php echo $surveysCreatedCount; ?>">0</h3>
                </div>
                <!-- Stat 2 -->
                <div class="col-md-4 border-start border-end border-light-subtle">
                    <p class="text-secondary small fw-semibold uppercase letter-spacing-1 mb-2">Votes Cast</p>
                    <h3 class="display-5 fw-extrabold text-white m-0 mono-stat" id="stat-votes" data-target="<?php echo $votesCastCount; ?>">0</h3>
                </div>
                <!-- Stat 3 -->
                <div class="col-md-4">
                    <p class="text-secondary small fw-semibold uppercase letter-spacing-1 mb-2">Active Today</p>
                    <h3 class="display-5 fw-extrabold text-white m-0 mono-stat" id="stat-active" data-target="<?php echo $activeTodayCount; ?>">0</h3>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="py-5 mt-5 border-top border-light-subtle bg-dark-glass">
    <div class="container text-center text-md-start">
        <div class="row g-5">
            <div class="col-md-4 text-center text-md-start">
                <div class="d-flex align-items-center justify-content-center justify-content-md-start mb-3">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="url(#footerLogoGrad)" stroke-width="2.5" class="me-2">
                        <defs>
                            <linearGradient id="footerLogoGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#7C3AED" />
                                <stop offset="100%" stop-color="#06B6D4" />
                            </linearGradient>
                        </defs>
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        <line x1="8" y1="11" x2="8" y2="13"></line>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="16" y1="7" x2="16" y2="13"></line>
                    </svg>
                    <span class="h5 m-0 fw-extrabold text-white">SurveyFlow</span>
                </div>
                <p class="small text-secondary" style="max-width: 300px;">Build interactive surveys and polls. Get instant feedback and analysis inside our modern dark dashboard.</p>
            </div>
            
            <div class="col-md-4 text-center">
                <h4 class="h6 fw-bold text-white uppercase letter-spacing-1 mb-3">Product</h4>
                <ul class="list-unstyled d-flex flex-column gap-2 small text-secondary">
                    <li><a href="login.php" class="text-decoration-none text-secondary hover-text-white">Create a Survey</a></li>
                    <li><a href="#polls-section" class="text-decoration-none text-secondary hover-text-white">Public Polls</a></li>
                    <li><a href="register.php" class="text-decoration-none text-secondary hover-text-white">Pricing (Free)</a></li>
                </ul>
            </div>
            
            <div class="col-md-4 text-center text-md-end">
                <h4 class="h6 fw-bold text-white uppercase letter-spacing-1 mb-3">Connect With Us</h4>
                <div class="d-flex justify-content-center justify-content-md-end gap-3 mb-3">
                    <a href="#" class="text-secondary hover-text-white fs-5"><i class="fa-brands fa-x-twitter"></i></a>
                    <a href="#" class="text-secondary hover-text-white fs-5"><i class="fa-brands fa-github"></i></a>
                    <a href="#" class="text-secondary hover-text-white fs-5"><i class="fa-brands fa-discord"></i></a>
                </div>
                <p class="small text-secondary m-0">&copy; <?php echo date('Y'); ?> SurveyFlow. All rights reserved.</p>
            </div>
        </div>
    </div>
</footer>

<!-- Success Toast notification template -->
<div class="toast-container"></div>

<!-- GSAP Core & CountTo -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Core App JS -->
<script src="app.js"></script>

<script>
// Lucide icons initialization
lucide.createIcons();

document.addEventListener('DOMContentLoaded', () => {
    // 1. Page Load Entrance GSAP Timeline
    const tl = gsap.timeline();
    
    tl.from('.logo-anim', { x: -30, opacity: 0, duration: 0.6, ease: 'power2.out' })
      .from('.nav-links-anim a', { y: -20, opacity: 0, duration: 0.4, stagger: 0.1, ease: 'power2.out' }, '-=0.4')
      .from('.nav-cta-anim', { x: 30, opacity: 0, duration: 0.5, ease: 'power2.out' }, '-=0.4')
      .from('.hero-tagline', { y: 20, opacity: 0, duration: 0.5, ease: 'power2.out' })
      .from('.hero-title', { y: 30, filter: 'blur(10px)', opacity: 0, duration: 0.8, ease: 'power3.out' }, '-=0.3')
      .from('.hero-desc', { y: 20, opacity: 0, duration: 0.6, ease: 'power2.out' }, '-=0.5')
      .from('.hero-ctas', { y: 20, opacity: 0, duration: 0.5, ease: 'power2.out' }, '-=0.4');

    // 2. Poll Cards Scroll Trigger Entrance
    gsap.registerPlugin(ScrollTrigger);
    
    gsap.from('.poll-card-premium', {
        scrollTrigger: {
            trigger: '.polls-scroll-row',
            start: 'top 85%'
        },
        scale: 0.92,
        opacity: 0,
        y: 30,
        duration: 0.6,
        stagger: 0.12,
        ease: 'power2.out'
    });

    // 3. Stats counter GSAP CountTo
    document.querySelectorAll('.mono-stat[data-target]').forEach(stat => {
        const target = parseFloat(stat.getAttribute('data-target'));
        gsap.to(stat, {
            scrollTrigger: {
                trigger: stat,
                start: 'top 90%'
            },
            innerText: target,
            duration: 2.0,
            snap: { innerText: 1 },
            ease: 'power1.out',
            onUpdate: function() {
                // Format numbers with commas
                stat.innerText = Math.ceil(this.targets()[0].innerText).toLocaleString();
            }
        });
    });

    // 4. Handle Poll Option Clicking (Direct Voting via AJAX)
    document.querySelectorAll('.poll-options-container[data-voted="false"]').forEach(container => {
        const card = container.closest('.poll-card-premium');
        const pollId = card.getAttribute('data-poll-id');
        
        container.querySelectorAll('.poll-option-bar').forEach(optionBar => {
            optionBar.addEventListener('click', function() {
                if (container.getAttribute('data-voted') === 'true') return;
                
                const optRow = optionBar.closest('.poll-option-row');
                const optIdx = parseInt(optRow.getAttribute('data-option-index'));
                
                // Submit vote via API
                fetch('api/polls.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'vote',
                        poll_id: pollId,
                        option_index: optIdx
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Mark as voted in frontend
                        container.setAttribute('data-voted', 'true');
                        optionBar.classList.add('border-violet');
                        
                        // Add checkmark symbol to the selected option label
                        const labelSpan = optionBar.querySelector('.poll-option-label span');
                        labelSpan.innerHTML = `<i class="fa-solid fa-circle-check text-cyan me-1"></i>` + labelSpan.innerText;
                        
                        // Show all option percents & animate vote bar fills
                        const voteCounts = data.vote_counts;
                        const totalVotes = data.total_votes;
                        
                        container.querySelectorAll('.poll-option-row').forEach((row, rIdx) => {
                            const pct = totalVotes > 0 ? Math.round((voteCounts[rIdx] / totalVotes) * 100) : 0;
                            const bar = row.querySelector('.poll-option-fill');
                            const label = row.querySelector('.option-percent-label');
                            const rowBar = row.querySelector('.poll-option-bar');
                            
                            rowBar.style.cursor = 'default';
                            label.innerText = pct + '%';
                            label.style.display = 'inline';
                            
                            // Animate bar width with elastic/spring easing using GSAP
                            gsap.to(bar, {
                                width: pct + '%',
                                duration: 1.2,
                                ease: 'elastic.out(1, 0.6)'
                            });
                        });
                        
                        // Update total votes count & animate it with GSAP CountTo
                        const votesCountSpan = card.querySelector('.total-votes-count');
                        const startVal = parseInt(votesCountSpan.innerText.replace(/,/g, '')) || 0;
                        gsap.fromTo(votesCountSpan, 
                            { innerText: startVal },
                            {
                                innerText: totalVotes,
                                duration: 0.8,
                                snap: { innerText: 1 },
                                onUpdate: function() {
                                    votesCountSpan.innerText = Math.ceil(this.targets()[0].innerText).toLocaleString();
                                }
                            }
                        );
                        
                        // Show details link
                        card.querySelector('.view-results-trigger').style.display = 'inline';
                        
                        // Display Success Toast with animated checkmark
                        showToastSuccess('Vote registered! Thanks for your feedback.');
                    } else {
                        showToast(data.message, 'error');
                    }
                })
                .catch(err => {
                    showToast('Failed to cast vote. Try again.', 'error');
                });
            });
        });
    });
    
    // Wire details link clicks to Dashboard or Results if logged in
    document.querySelectorAll('.view-results-trigger').forEach(trigger => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            const pollId = trigger.closest('.poll-card-premium').getAttribute('data-poll-id');
            <?php if (isLoggedIn()): ?>
                window.location.href = `dashboard.php#polls`;
            <?php else: ?>
                showToastInfo('Sign in to view detailed analytics graphs.');
                setTimeout(() => {
                    window.location.href = 'login.php';
                }, 1800);
            <?php endif; ?>
        });
    });
    
    // Custom Success Toast with SVG checkmark path draw animation
    function showToastSuccess(message) {
        const container = document.querySelector('.toast-container');
        const toast = document.createElement('div');
        toast.className = 'toast toast-success';
        
        toast.innerHTML = `
            <div style="width: 28px; height: 28px;">
                <svg class="success-checkmark-svg" viewBox="0 0 52 52" style="width:100%; height:100%;">
                    <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none" style="stroke: #10B981; stroke-width: 3; stroke-dasharray: 166; stroke-dashoffset: 166; animation: stroke 0.5s ease forwards;"/>
                    <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8" style="stroke: #10B981; stroke-width: 4; stroke-dasharray: 48; stroke-dashoffset: 48; animation: stroke 0.3s ease 0.4s forwards;"/>
                </svg>
            </div>
            <div>${message}</div>
        `;
        
        container.appendChild(toast);
        setTimeout(() => {
            toast.remove();
        }, 4000);
    }
    
    function showToastInfo(message) {
        const container = document.querySelector('.toast-container');
        const toast = document.createElement('div');
        toast.className = 'toast toast-info';
        toast.innerHTML = `<i class="fa-solid fa-circle-info text-cyan fs-5"></i> <div>${message}</div>`;
        container.appendChild(toast);
        setTimeout(() => {
            toast.remove();
        }, 4000);
    }
});
</script>
</body>
</html>
