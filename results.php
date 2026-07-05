<?php
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/config/db.php';
requireLogin();

$surveyId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$surveyId) {
    die("Invalid Survey ID.");
}

$userAvatar = $_SESSION['user_avatar'] ?? 'A';
$userId = $_SESSION['user_id'];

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

try {
    // Verify Ownership
    $stmt = $pdo->prepare("SELECT * FROM surveys WHERE id = ? AND user_id = ?");
    $stmt->execute([$surveyId, $userId]);
    $survey = $stmt->fetch();
    
    if (!$survey) {
        die("Survey not found or you don't have access to this results dashboard.");
    }
    
    $takeLink = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/take-survey.php?id=" . $survey['id'];
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results Dashboard - SurveyFlow</title>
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
<div class="container py-5" style="max-width: 900px;">
    
    <!-- Results Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5">
        <div>
            <span class="badge bg-glass border border-light-subtle text-violet px-3 py-1 font-semibold small mb-2"><?php echo htmlspecialchars($survey['category']); ?></span>
            <h2 class="fw-extrabold display-6 m-0"><?php echo htmlspecialchars($survey['title']); ?></h2>
            <p class="text-secondary small m-0 mt-1"><?php echo htmlspecialchars($survey['description']); ?></p>
        </div>
        
        <!-- Export & Options buttons -->
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-glass btn-sm" id="btn-export-csv"><i class="fa-solid fa-file-csv me-1 text-success"></i> Export CSV</button>
            <button type="button" class="btn btn-glass btn-sm" onclick="window.print()"><i class="fa-solid fa-file-pdf me-1 text-danger"></i> Print / PDF</button>
            <button type="button" class="btn btn-glass btn-sm btn-copy" data-copy="<?php echo $takeLink; ?>"><i class="fa-solid fa-share-nodes"></i> Share Link</button>
        </div>
    </div>
    
    <!-- Global Stats Overview Row -->
    <div class="row g-4 mb-5">
        <!-- Responses Count -->
        <div class="col-md-6 col-lg-4">
            <div class="glass-card p-4 border border-light-subtle text-center">
                <p class="text-secondary small fw-semibold mb-1">Total Responses</p>
                <h3 class="display-5 fw-bold m-0 mono-stat text-violet" id="meta-total-responses">0</h3>
                <span class="small text-secondary"><i class="fa-solid fa-arrows-spin fa-spin me-1 text-cyan"></i> Live updating...</span>
            </div>
        </div>
        
        <!-- Completion Rate -->
        <div class="col-md-6 col-lg-4">
            <div class="glass-card p-4 border border-light-subtle text-center">
                <p class="text-secondary small fw-semibold mb-1">Avg. Completion Rate</p>
                <h3 class="display-5 fw-bold m-0 mono-stat text-cyan" id="meta-completion-rate">100%</h3>
                <span class="small text-secondary">Expected questions answered</span>
            </div>
        </div>
        
        <!-- Status -->
        <div class="col-md-12 col-lg-4">
            <div class="glass-card p-4 border border-light-subtle text-center">
                <p class="text-secondary small fw-semibold mb-1">Survey Status</p>
                <h3 class="display-6 fw-bold m-0 text-success text-capitalize mb-1" id="meta-status"><?php echo htmlspecialchars($survey['status']); ?></h3>
                <span class="small text-secondary">Created: <?php echo date('M d, Y', strtotime($survey['created_at'])); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Real-time QR and iframe sharing block -->
    <div class="glass-card p-4 border border-light-subtle mb-5">
        <h4 class="h5 fw-bold mb-3"><i class="fa-solid fa-qrcode text-violet me-2"></i> Distribution Channels</h4>
        <div class="row g-4 align-items-center">
            <div class="col-sm-4 text-center">
                <div id="qrcode" class="border border-light-subtle"></div>
                <p class="small text-secondary mt-2 mb-0">Scan QR Code to take survey</p>
            </div>
            <div class="col-sm-8">
                <label class="small text-secondary mb-2">Embed Code (<iframe>)</label>
                <div class="input-group">
                    <input type="text" class="form-control bg-dark border-secondary text-light py-2" id="embed-iframe-code" readonly style="border-radius: 8px 0 0 8px;">
                    <button class="btn btn-outline-violet btn-copy" type="button" id="btn-copy-embed"><i class="fa-solid fa-copy"></i></button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Question Analytics Container -->
    <div id="questions-analytics-container">
        <!-- Dynamic Chart Cards go here -->
    </div>

</div>

<!-- Toast Container -->
<div class="toast-container"></div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- QRCode.js CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<!-- GSAP -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Core App JS -->
<script src="app.js"></script>

<script>
const surveyId = <?php echo $surveyId; ?>;
const qrElement = document.getElementById('qrcode');
const embedInput = document.getElementById('embed-iframe-code');
const btnCopyEmbed = document.getElementById('btn-copy-embed');

// Build Embed iframe text
const surveyLink = "<?php echo $takeLink; ?>";
const iframeCode = `<iframe src="${surveyLink}" width="100%" height="600" style="border:1px solid #ddd; border-radius:12px;"></iframe>`;
embedInput.value = iframeCode;
btnCopyEmbed.setAttribute('data-copy', iframeCode);

// Generate QR Code
if (qrElement) {
    new QRCode(qrElement, {
        text: surveyLink,
        width: 120,
        height: 120,
        colorDark : "#0A0A0F",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.H
    });
}

// Analytics and Chart.js handler
let charts = {}; // Track initialized chart instances to update or destroy
let currentTotalResponses = -1;

function fetchAnalytics(isInitial = false) {
    fetch(`api/responses.php?survey_id=${surveyId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // If response count has not changed, don't re-render charts
                if (data.total_responses === currentTotalResponses && !isInitial) {
                    return;
                }
                
                // Update response counters with GSAP
                const el = document.getElementById('meta-total-responses');
                if (isInitial) {
                    el.textContent = data.total_responses;
                } else {
                    gsap.to({ val: currentTotalResponses }, {
                        val: data.total_responses,
                        duration: 1,
                        ease: 'power2.out',
                        onUpdate: function() {
                            el.textContent = Math.round(this.targets()[0].val);
                        }
                    });
                }
                
                currentTotalResponses = data.total_responses;
                
                // Calculate completion rates if needed
                renderAnalyticsCards(data.analytics);
            }
        })
        .catch(err => console.error("Error fetching analytics:", err));
}

function renderAnalyticsCards(questions) {
    const container = document.getElementById('questions-analytics-container');
    
    // Destroy previous charts before wiping container
    Object.keys(charts).forEach(key => {
        charts[key].destroy();
    });
    charts = {};
    
    container.innerHTML = '';
    
    questions.forEach((q, idx) => {
        const card = document.createElement('div');
        card.className = 'glass-card p-4 p-md-5 border border-light-subtle mb-4';
        
        let visualContent = '';
        
        if (q.type === 'mcq' || q.type === 'dropdown' || q.type === 'checkbox') {
            visualContent = `
                <div style="max-height: 250px; position: relative;">
                    <canvas id="chart-${q.id}"></canvas>
                </div>
            `;
        } else if (q.type === 'rating') {
            visualContent = `
                <div class="row align-items-center">
                    <div class="col-md-7 mb-4 mb-md-0" style="max-height: 200px; position: relative;">
                        <canvas id="chart-${q.id}"></canvas>
                    </div>
                    <div class="col-md-5 text-center">
                        <div class="p-3 bg-glass border border-light-subtle rounded-4 d-inline-block">
                            <span class="small text-secondary mb-1 d-block">Average Rating</span>
                            <span class="display-5 fw-bold text-warning">${q.data.average}</span>
                            <span class="fs-4 text-warning">/ 5 ★</span>
                        </div>
                    </div>
                </div>
            `;
        } else if (q.type === 'text') {
            let listItems = '';
            if (q.data.length === 0) {
                listItems = `<li class="text-secondary small py-2">No text answers received yet.</li>`;
            } else {
                q.data.forEach(item => {
                    listItems += `
                        <li class="list-group-item bg-transparent text-light border-light-subtle py-3">
                            <div class="d-flex justify-content-between small text-secondary mb-1">
                                <span><i class="fa-regular fa-clock me-1"></i> ${item.time}</span>
                            </div>
                            <p class="m-0 small" style="white-space: pre-line;">${item.text}</p>
                        </li>
                    `;
                });
            }
            visualContent = `
                <div style="max-height: 250px; overflow-y: auto; border: 1px solid var(--border-glass); border-radius: 12px;">
                    <ul class="list-group list-group-flush bg-transparent">
                        ${listItems}
                    </ul>
                </div>
            `;
        }
        
        card.innerHTML = `
            <div class="d-flex justify-content-between align-items-start mb-4">
                <h4 class="h5 fw-bold mb-0">Q${idx + 1}. ${q.text}</h4>
                <span class="badge bg-glass border border-light-subtle text-cyan text-capitalize">${q.type === 'mcq' ? 'MCQ' : q.type}</span>
            </div>
            ${visualContent}
        `;
        
        container.appendChild(card);
        
        // Render charts via Chart.js
        if (q.type === 'mcq' || q.type === 'dropdown' || q.type === 'checkbox') {
            const ctx = document.getElementById(`chart-${q.id}`).getContext('2d');
            const labels = Object.keys(q.data);
            const datasetValues = Object.values(q.data);
            
            const isDark = !document.body.classList.contains('light-theme');
            const fontColor = isDark ? '#94A3B8' : '#475569';
            
            charts[q.id] = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Votes',
                        data: datasetValues,
                        backgroundColor: '#7C3AED',
                        borderColor: '#06B6D4',
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: {
                            ticks: { color: fontColor, precision: 0 },
                            grid: { color: 'rgba(255, 255, 255, 0.05)' }
                        },
                        y: {
                            ticks: { color: fontColor },
                            grid: { display: false }
                        }
                    }
                }
            });
        } else if (q.type === 'rating') {
            const ctx = document.getElementById(`chart-${q.id}`).getContext('2d');
            const rawCounts = q.data.counts;
            const labels = ['1 Star', '2 Stars', '3 Stars', '4 Stars', '5 Stars'];
            const datasetValues = [rawCounts[1], rawCounts[2], rawCounts[3], rawCounts[4], rawCounts[5]];
            
            charts[q.id] = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: datasetValues,
                        backgroundColor: ['#EF4444', '#F59E0B', '#3B82F6', '#10B981', '#7C3AED'],
                        borderWidth: 2,
                        borderColor: 'transparent'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: document.body.classList.contains('light-theme') ? '#475569' : '#94A3B8',
                                boxWidth: 12
                            }
                        }
                    }
                }
            });
        }
    });
}

// CSV Export Logic
document.getElementById('btn-export-csv').addEventListener('click', () => {
    fetch(`api/responses.php?survey_id=${surveyId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                let csvContent = "data:text/csv;charset=utf-8,";
                
                // Write Header
                const headers = ["Question", "Type", "Response Value", "Total Count / Value"];
                csvContent += headers.join(",") + "\n";
                
                // Rows
                data.analytics.forEach(q => {
                    if (q.type === 'text') {
                        q.data.forEach(item => {
                            const escapedText = `"${item.text.replace(/"/g, '""')}"`;
                            const row = [`"${q.text.replace(/"/g, '""')}"`, q.type, escapedText, `"${item.time}"`].join(",");
                            csvContent += row + "\n";
                        });
                    } else if (q.type === 'rating') {
                        Object.keys(q.data.counts).forEach(star => {
                            const row = [`"${q.text.replace(/"/g, '""')}"`, q.type, `"${star} Stars"`, q.data.counts[star]].join(",");
                            csvContent += row + "\n";
                        });
                    } else {
                        Object.keys(q.data).forEach(opt => {
                            const row = [`"${q.text.replace(/"/g, '""')}"`, q.type, `"${opt.replace(/"/g, '""')}"`, q.data[opt]].join(",");
                            csvContent += row + "\n";
                        });
                    }
                });
                
                // Download
                const encodedUri = encodeURI(csvContent);
                const link = document.createElement("a");
                link.setAttribute("href", encodedUri);
                link.setAttribute("download", `survey_${surveyId}_results.csv`);
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        });
});

// Setup JS Polling (every 10 seconds)
setInterval(() => {
    fetchAnalytics();
}, 10000);

// Load data initially
fetchAnalytics(true);
</script>

</body>
</html>
