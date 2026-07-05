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

// Fetch all active surveys
$surveys = [];
try {
    $stmt = $pdo->query("
        SELECT s.*, 
               u.name as creator_name,
               (SELECT COUNT(*) FROM questions q WHERE q.survey_id = s.id) as question_count,
               (SELECT COUNT(*) FROM responses r WHERE r.survey_id = s.id) as response_count
        FROM surveys s
        INNER JOIN users u ON s.user_id = u.id
        WHERE s.status = 'active'
        ORDER BY s.created_at DESC
    ");
    $surveys = $stmt->fetchAll();
} catch (PDOException $e) {
    $db_error = $e->getMessage();
}

// Check which surveys the user has already completed
$completedSurveys = [];
if ($userId) {
    try {
        $chk = $pdo->prepare("SELECT survey_id FROM responses WHERE session_token = ?");
        $chk->execute(['user_' . $userId]);
        $completedSurveys = $chk->fetchAll(PDO::FETCH_COLUMN) ?: [];
    } catch (PDOException $e) {}
} elseif (isset($_SESSION['submitted_surveys'])) {
    $completedSurveys = array_keys($_SESSION['submitted_surveys']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surveys - SurveyFlow</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="styles.css">
    <style>
        .category-pill {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 4px 10px;
            border-radius: 6px;
            display: inline-block;
        }
        .cat-technology { background: rgba(6, 182, 212, 0.1); color: var(--accent-cyan); border: 1px solid rgba(6, 182, 212, 0.2); }
        .cat-education { background: rgba(124, 58, 237, 0.1); color: var(--accent-violet); border: 1px solid rgba(124, 58, 237, 0.2); }
        .cat-feedback { background: rgba(16, 185, 129, 0.1); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); }
        .cat-fun { background: rgba(236, 72, 153, 0.1); color: var(--accent-pink); border: 1px solid rgba(236, 72, 153, 0.2); }
        .cat-general { background: rgba(148, 163, 184, 0.1); color: var(--text-secondary); border: 1px solid rgba(148, 163, 184, 0.2); }
        .cat-other { background: rgba(245, 158, 11, 0.1); color: #F59E0B; border: 1px solid rgba(245, 158, 11, 0.2); }
        
        .search-container input {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-glass);
            border-radius: 12px;
            padding: 12px 20px 12px 48px;
            color: var(--text-primary);
            transition: all 0.3s;
        }
        .search-container input:focus {
            background: rgba(255, 255, 255, 0.06);
            border-color: var(--accent-violet);
            box-shadow: 0 0 15px rgba(124, 58, 237, 0.2);
            color: var(--text-primary);
        }
        .light-theme .search-container input {
            background: rgba(15, 23, 42, 0.04);
            color: var(--text-primary);
        }
        
        .category-filter-btn {
            border-radius: 20px;
            padding: 8px 18px;
            font-size: 14px;
            font-weight: 600;
            background: var(--bg-glass);
            border: 1px solid var(--border-glass);
            color: var(--text-secondary);
            transition: all 0.3s;
        }
        .category-filter-btn:hover, .category-filter-btn.active {
            background: var(--gradient-main);
            border-color: transparent;
            color: #FFFFFF !important;
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
        }
        .creation-banner {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.1) 0%, rgba(6, 182, 212, 0.1) 100%);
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
            background: radial-gradient(circle, rgba(124, 58, 237, 0.2) 0%, transparent 70%);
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
            <a href="surveys.php" class="nav-link active">Surveys</a>
            <a href="polls.php" class="nav-link">Polls</a>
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
            <h2 class="fw-extrabold display-6 m-0">Explore Surveys 📑</h2>
            <p class="text-secondary mt-2 mb-0">Browse through active surveys, share your opinions, or build your own research form.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <a href="create-survey.php" class="btn btn-gradient btn-magnetic"><i class="fa-solid fa-plus me-2"></i> Create Survey</a>
        </div>
    </div>
    
    <!-- Search & Filter Area -->
    <div class="d-flex flex-column flex-xl-row gap-4 justify-content-between align-items-stretch align-items-xl-center mb-5">
        <!-- Category Filter Tabs -->
        <div class="d-flex flex-wrap gap-2" id="category-filters">
            <button class="btn category-filter-btn active" data-category="all">All Categories</button>
            <button class="btn category-filter-btn" data-category="Technology">Technology</button>
            <button class="btn category-filter-btn" data-category="Education">Education</button>
            <button class="btn category-filter-btn" data-category="Feedback">Feedback</button>
            <button class="btn category-filter-btn" data-category="Fun">Fun</button>
            <button class="btn category-filter-btn" data-category="Other">Other</button>
        </div>
        
        <!-- Search Bar -->
        <div class="position-relative search-container" style="width: 100%; max-width: 400px;">
            <input type="text" id="survey-search" class="form-control w-100" placeholder="Search surveys by title...">
            <i class="fa-solid fa-magnifying-glass position-absolute start-0 top-50 translate-middle-y ms-3 text-secondary"></i>
        </div>
    </div>

    <!-- DB Error Handler -->
    <?php if (isset($db_error)): ?>
        <div class="glass-card p-4 text-center border-danger">
            <p class="text-danger m-0"><strong>Database Error:</strong> <?php echo htmlspecialchars($db_error); ?></p>
        </div>
    <?php endif; ?>

    <!-- Surveys Cards Grid -->
    <div class="row g-4" id="surveys-grid">
        <?php if (!empty($surveys)): ?>
            <?php foreach ($surveys as $idx => $s): 
                $surveyId = (int)$s['id'];
                $cat = htmlspecialchars($s['category'] ?? 'General');
                $isCompleted = in_array($surveyId, $completedSurveys);
                $isCreator = ($userId && (int)$s['user_id'] === (int)$userId);
                
                // Color codes
                $catClass = 'cat-' . strtolower($cat);
                if (!in_array($cat, ['Technology', 'Education', 'Feedback', 'Fun', 'Other'])) {
                    $catClass = 'cat-general';
                }
            ?>
                <div class="col-md-6 col-lg-4 survey-card-item glass-card-reveal" data-category="<?php echo $cat; ?>" data-title="<?php echo htmlspecialchars(strtolower($s['title'])); ?>">
                    <div class="glass-card h-100 p-4 border border-light-subtle d-flex flex-column justify-content-between glass-card-hover">
                        <div>
                            <!-- Header / Category -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="category-pill <?php echo $catClass; ?>"><?php echo $cat; ?></span>
                                <div class="d-flex gap-2">
                                    <?php if ($isCreator): ?>
                                        <span class="badge bg-glass border border-light-subtle text-violet px-2 py-1" style="font-size: 10px;">My Survey</span>
                                    <?php endif; ?>
                                    <?php if ($isCompleted): ?>
                                        <span class="badge bg-success-subtle text-success px-2 py-1" style="font-size: 10px; border: 1px solid rgba(16, 185, 129, 0.2);">Completed</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Title & Desc -->
                            <h4 class="h5 fw-bold mb-2 text-truncate-2"><?php echo htmlspecialchars($s['title']); ?></h4>
                            <p class="text-secondary small mb-4 text-truncate-3" style="min-height: 54px;"><?php echo htmlspecialchars($s['description']); ?></p>
                        </div>
                        
                        <div>
                            <!-- Metadata -->
                            <div class="d-flex justify-content-between align-items-center border-top border-light-subtle pt-3 mb-3 text-secondary small">
                                <div><i class="fa-solid fa-list-check me-1"></i> <?php echo (int)$s['question_count']; ?> Questions</div>
                                <div><i class="fa-solid fa-users me-1"></i> <?php echo (int)$s['response_count']; ?> Responses</div>
                            </div>
                            
                            <!-- Action button -->
                            <div class="d-flex gap-2 w-100">
                                <?php if ($isCompleted): ?>
                                    <?php if ($s['show_results']): ?>
                                        <a href="results.php?id=<?php echo $surveyId; ?>&type=survey" class="btn btn-glass w-100 py-2.5 small" style="border-radius: 10px;">View Results</a>
                                    <?php else: ?>
                                        <button class="btn btn-glass w-100 py-2.5 small disabled" style="border-radius: 10px;">Response Submitted</button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="take-survey.php?id=<?php echo $surveyId; ?>" class="btn btn-gradient btn-magnetic w-100 py-2.5 small" style="border-radius: 10px;">Attend Survey</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12" id="no-surveys-found">
                <div class="glass-card p-5 text-center border-light-subtle">
                    <div class="fs-1 text-secondary mb-3"><i class="fa-solid fa-folder-open"></i></div>
                    <h4 class="fw-bold">No active surveys available</h4>
                    <p class="text-secondary mb-0">Check back later or launch your own survey right now!</p>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Empty state placeholder for JS searches -->
        <div class="col-12 d-none" id="empty-search-state">
            <div class="glass-card p-5 text-center border-light-subtle">
                <div class="fs-1 text-secondary mb-3"><i class="fa-solid fa-magnifying-glass-minus"></i></div>
                <h4 class="fw-bold">No matching surveys found</h4>
                <p class="text-secondary mb-0">Try adjusting your filters or search keywords.</p>
            </div>
        </div>
    </div>

    <!-- Premium Call to Action Banner -->
    <div class="mt-5 creation-banner p-4 p-md-5 text-center">
        <div class="position-relative" style="z-index: 10;">
            <h3 class="fw-extrabold h4 mb-2">Want to collect your own data?</h3>
            <p class="text-secondary small mb-4" style="max-width: 600px; margin: 0 auto;">Build beautiful interactive surveys, customize question templates, and view real-time visual charts instantly.</p>
            <a href="create-survey.php" class="btn btn-gradient btn-magnetic">Get Started for Free</a>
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
    const searchInput = document.getElementById('survey-search');
    const filterButtons = document.querySelectorAll('.category-filter-btn');
    const cards = document.querySelectorAll('.survey-card-item');
    const emptyState = document.getElementById('empty-search-state');
    
    let activeCategory = 'all';
    let searchQuery = '';

    function filterGrid() {
        let visibleCount = 0;
        
        cards.forEach(card => {
            const cardCategory = card.getAttribute('data-category');
            const cardTitle = card.getAttribute('data-title');
            
            const categoryMatch = (activeCategory === 'all' || cardCategory === activeCategory);
            const searchMatch = (cardTitle.includes(searchQuery));
            
            if (categoryMatch && searchMatch) {
                card.classList.remove('d-none');
                visibleCount++;
            } else {
                card.classList.add('d-none');
            }
        });
        
        if (visibleCount === 0 && cards.length > 0) {
            emptyState.classList.remove('d-none');
        } else {
            emptyState.classList.add('d-none');
        }
    }

    // Category buttons event listener
    filterButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            filterButtons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeCategory = btn.getAttribute('data-category');
            filterGrid();
        });
    });

    // Search input keyup
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            searchQuery = e.target.value.toLowerCase().trim();
            filterGrid();
        });
    }
});
</script>

</body>
</html>
