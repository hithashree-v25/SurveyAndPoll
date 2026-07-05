<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/session.php';
require_once __DIR__ . '/../helpers/sanitize.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET is public (anyone can list or view polls)
if ($method === 'GET') {
    $userId = $_SESSION['user_id'] ?? null;
    
    if (isset($_GET['id'])) {
        $pollId = (int)$_GET['id'];
        try {
            $stmt = $pdo->prepare("SELECT p.*, u.name as creator_name FROM polls p INNER JOIN users u ON p.user_id = u.id WHERE p.id = ?");
            $stmt->execute([$pollId]);
            $poll = $stmt->fetch();
            
            if (!$poll) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Poll not found.']);
                exit;
            }
            
            // Format options
            $options = json_decode($poll['options'], true);
            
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
            
            // Check if user voted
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
                $userVotedOption = $_SESSION['voted_polls'][$pollId];
            }
            
            // Expiry status
            $createdAtTime = strtotime($poll['created_at']);
            $expiresAtTime = $createdAtTime + ($poll['duration_hours'] * 3600);
            $isExpired = time() > $expiresAtTime;
            
            echo json_encode([
                'success' => true,
                'poll' => [
                    'id' => $poll['id'],
                    'question' => $poll['question'],
                    'options' => $options,
                    'vote_counts' => $voteCounts,
                    'total_votes' => $totalVotes,
                    'has_voted' => $hasVoted,
                    'user_voted_option' => $userVotedOption,
                    'is_expired' => $isExpired,
                    'expires_at' => date('Y-m-d H:i:s', $expiresAtTime),
                    'creator_name' => $poll['creator_name']
                ]
            ]);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    } else {
        // List all polls
        try {
            $stmt = $pdo->query("SELECT p.*, u.name as creator_name FROM polls p INNER JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
            $pollsRaw = $stmt->fetchAll();
            $polls = [];
            
            foreach ($pollsRaw as $p) {
                $pollId = $p['id'];
                $options = json_decode($p['options'], true);
                
                // Get votes count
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
                
                // Check if user voted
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
                    $userVotedOption = $_SESSION['voted_polls'][$pollId];
                }
                
                // Expiry status
                $createdAtTime = strtotime($p['created_at']);
                $expiresAtTime = $createdAtTime + ($p['duration_hours'] * 3600);
                $isExpired = time() > $expiresAtTime;
                
                $polls[] = [
                    'id' => $p['id'],
                    'question' => $p['question'],
                    'options' => $options,
                    'vote_counts' => $voteCounts,
                    'total_votes' => $totalVotes,
                    'has_voted' => $hasVoted,
                    'user_voted_option' => $userVotedOption,
                    'is_expired' => $isExpired,
                    'expires_at' => date('Y-m-d H:i:s', $expiresAtTime),
                    'creator_name' => $p['creator_name']
                ];
            }
            
            echo json_encode(['success' => true, 'polls' => $polls]);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }
}

// POST requires checking if it's a create or a vote action
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = trim($input['action'] ?? '');
    
    if ($action === 'vote') {
        $pollId = (int)($input['poll_id'] ?? 0);
        $optionIndex = isset($input['option_index']) ? (int)$input['option_index'] : -1;
        
        if (!$pollId || $optionIndex < 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'poll_id and option_index are required.']);
            exit;
        }
        
        try {
            // Verify poll exists
            $stmt = $pdo->prepare("SELECT * FROM polls WHERE id = ?");
            $stmt->execute([$pollId]);
            $poll = $stmt->fetch();
            
            if (!$poll) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Poll not found.']);
                exit;
            }
            
            // Check expiry
            $createdAtTime = strtotime($poll['created_at']);
            $expiresAtTime = $createdAtTime + ($poll['duration_hours'] * 3600);
            if (time() > $expiresAtTime) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'This poll has closed.']);
                exit;
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            
            // Check if already voted
            $hasVoted = false;
            if ($userId) {
                $chkStmt = $pdo->prepare("SELECT id FROM poll_votes WHERE poll_id = ? AND user_id = ? LIMIT 1");
                $chkStmt->execute([$pollId, $userId]);
                if ($chkStmt->fetch()) {
                    $hasVoted = true;
                }
            } else {
                if (isset($_SESSION['voted_polls'][$pollId])) {
                    $hasVoted = true;
                }
            }
            
            if ($hasVoted) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'You have already voted in this poll.']);
                exit;
            }
            
            // Insert vote
            $vInsStmt = $pdo->prepare("INSERT INTO poll_votes (poll_id, user_id, option_index) VALUES (?, ?, ?)");
            $vInsStmt->execute([$pollId, $userId, $optionIndex]);
            
            // If anonymous, track in session
            if (!$userId) {
                if (!isset($_SESSION['voted_polls'])) {
                    $_SESSION['voted_polls'] = [];
                }
                $_SESSION['voted_polls'][$pollId] = $optionIndex;
            }
            
            // Re-fetch vote distribution to return back
            $options = json_decode($poll['options'], true);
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
            
            // Update the JSON column in the polls table as cache
            $cacheStmt = $pdo->prepare("UPDATE polls SET votes = ? WHERE id = ?");
            $cacheStmt->execute([json_encode($voteCounts), $pollId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Vote recorded successfully.',
                'vote_counts' => $voteCounts,
                'total_votes' => $totalVotes
            ]);
            exit;
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    } else {
        // Create poll requires login
        requireLogin();
        $userId = $_SESSION['user_id'];
        
        $question = trim($input['question'] ?? '');
        $options = $input['options'] ?? [];
        $durationHours = isset($input['duration_hours']) ? (int)$input['duration_hours'] : 24;
        
        if (empty($question) || empty($options) || count($options) < 2) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Question text and at least 2 options are required.']);
            exit;
        }
        
        if (count($options) > 6) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Maximum 6 options allowed.']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO polls (user_id, question, options, duration_hours)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $question, json_encode($options), $durationHours]);
            $pollId = $pdo->lastInsertId();
            
            echo json_encode([
                'success' => true,
                'poll_id' => $pollId,
                'message' => 'Poll created successfully.'
            ]);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }
}
?>
