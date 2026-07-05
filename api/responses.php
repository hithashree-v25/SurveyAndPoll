<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/session.php';
require_once __DIR__ . '/../helpers/sanitize.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    // Submit response
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    
    $surveyId = (int)($input['survey_id'] ?? 0);
    $answers = $input['answers'] ?? []; // Map of question_id => answer text or array
    
    if (!$surveyId || empty($answers)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'survey_id and answers are required.']);
        exit;
    }
    
    try {
        // Fetch survey settings
        $stmt = $pdo->prepare("SELECT * FROM surveys WHERE id = ?");
        $stmt->execute([$surveyId]);
        $survey = $stmt->fetch();
        
        if (!$survey) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Survey not found.']);
            exit;
        }
        
        // Expiry date check
        if ($survey['expires_at'] && strtotime($survey['expires_at']) < time()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'This survey has expired and is closed for submissions.']);
            exit;
        }
        
        if ($survey['status'] === 'closed' || $survey['status'] === 'expired') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'This survey is closed.']);
            exit;
        }
        
        $userId = $_SESSION['user_id'] ?? null;
        $sessionToken = session_id() ?: bin2hex(random_bytes(16));
        
        // One response check (using session_token or logged in user's session identifier)
        if ($survey['one_response']) {
            if ($userId) {
                // If logged in, check if user has submitted (we can store user identity in session_token like 'user_ID')
                $chkStmt = $pdo->prepare("SELECT id FROM responses WHERE survey_id = ? AND session_token = ? LIMIT 1");
                $chkStmt->execute([$surveyId, 'user_' . $userId]);
                if ($chkStmt->fetch()) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'You have already submitted a response for this survey.']);
                    exit;
                }
            } else {
                // If guest, check session token
                if (isset($_SESSION['submitted_surveys'][$surveyId])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'You have already submitted a response for this survey.']);
                    exit;
                }
            }
        }
        
        $pdo->beginTransaction();
        
        $submittedAt = date('Y-m-d H:i:s');
        $saveToken = $userId ? 'user_' . $userId : $sessionToken;
        
        // Insert response row
        $insRespStmt = $pdo->prepare("
            INSERT INTO responses (survey_id, session_token, submitted_at)
            VALUES (?, ?, ?)
        ");
        $insRespStmt->execute([$surveyId, $saveToken, $submittedAt]);
        $responseId = $pdo->lastInsertId();
        
        // Insert answers rows
        $insAnsStmt = $pdo->prepare("
            INSERT INTO answers (response_id, question_id, option_id, text_answer, rating_value)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        foreach ($answers as $qId => $ans) {
            $qId = (int)$qId;
            
            // Get question type
            $qTypeStmt = $pdo->prepare("SELECT question_type FROM questions WHERE id = ?");
            $qTypeStmt->execute([$qId]);
            $qType = $qTypeStmt->fetchColumn();
            
            if (!$qType) continue;
            
            if ($qType === 'mcq' || $qType === 'dropdown' || $qType === 'yes_no') {
                $optText = trim((string)$ans);
                $optStmt = $pdo->prepare("SELECT id FROM options WHERE question_id = ? AND option_text = ? LIMIT 1");
                $optStmt->execute([$qId, $optText]);
                $optionId = $optStmt->fetchColumn() ?: null;
                
                $insAnsStmt->execute([$responseId, $qId, $optionId, null, null]);
                
            } elseif ($qType === 'checkbox') {
                if (is_array($ans)) {
                    foreach ($ans as $optVal) {
                        $optText = trim((string)$optVal);
                        $optStmt = $pdo->prepare("SELECT id FROM options WHERE question_id = ? AND option_text = ? LIMIT 1");
                        $optStmt->execute([$qId, $optText]);
                        $optionId = $optStmt->fetchColumn() ?: null;
                        
                        $insAnsStmt->execute([$responseId, $qId, $optionId, null, null]);
                    }
                } else {
                    $optText = trim((string)$ans);
                    $optStmt = $pdo->prepare("SELECT id FROM options WHERE question_id = ? AND option_text = ? LIMIT 1");
                    $optStmt->execute([$qId, $optText]);
                    $optionId = $optStmt->fetchColumn() ?: null;
                    
                    $insAnsStmt->execute([$responseId, $qId, $optionId, null, null]);
                }
                
            } elseif ($qType === 'rating') {
                $ratingVal = (int)$ans;
                $insAnsStmt->execute([$responseId, $qId, null, null, $ratingVal]);
                
            } else {
                // short_text or other text type
                $textAns = trim((string)$ans);
                $insAnsStmt->execute([$responseId, $qId, null, $textAns, null]);
            }
        }
        
        $pdo->commit();
        
        // Record submission in session for guest users
        if (!$userId) {
            if (!isset($_SESSION['submitted_surveys'])) {
                $_SESSION['submitted_surveys'] = [];
            }
            $_SESSION['submitted_surveys'][$surveyId] = true;
        }
        
        echo json_encode(['success' => true, 'message' => $survey['thank_you_msg'] ?: 'Thank you! Your response was recorded.']);
        exit;
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Submission failed: ' . $e->getMessage()]);
        exit;
    }
}

if ($method === 'GET') {
    // Get aggregated analytics results
    $surveyId = isset($_GET['survey_id']) ? (int)$_GET['survey_id'] : 0;
    if (!$surveyId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'survey_id is required']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM surveys WHERE id = ?");
        $stmt->execute([$surveyId]);
        $survey = $stmt->fetch();
        
        if (!$survey) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Survey not found.']);
            exit;
        }
        
        $userId = $_SESSION['user_id'] ?? null;
        
        // Verify permission: only owner can see results if show_results = 0
        if (!$survey['show_results'] && $survey['user_id'] !== $userId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'You do not have permission to view this survey\'s results.']);
            exit;
        }
        
        // 1. Total responses count
        $respCountStmt = $pdo->prepare("
            SELECT COUNT(*) as cnt 
            FROM responses 
            WHERE survey_id = ?
        ");
        $respCountStmt->execute([$surveyId]);
        $totalResponses = (int)$respCountStmt->fetch()['cnt'];
        
        // 2. Fetch all questions
        $qStmt = $pdo->prepare("SELECT id, question_text, question_type, sort_order FROM questions WHERE survey_id = ? ORDER BY sort_order ASC");
        $qStmt->execute([$surveyId]);
        $questions = $qStmt->fetchAll();
        
        $analytics = [];
        
        foreach ($questions as $q) {
            $qId = $q['id'];
            $qType = $q['question_type'];
            $qText = $q['question_text'];
            
            // Get options
            $optStmt = $pdo->prepare("SELECT option_text FROM options WHERE question_id = ? ORDER BY sort_order ASC");
            $optStmt->execute([$qId]);
            $opts = $optStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            
            // Get all answers for this question
            $rStmt = $pdo->prepare("
                SELECT a.text_answer, a.rating_value, o.option_text as option_val, r.submitted_at 
                FROM answers a
                INNER JOIN responses r ON a.response_id = r.id
                LEFT JOIN options o ON a.option_id = o.id
                WHERE a.question_id = ?
            ");
            $rStmt->execute([$qId]);
            $answers = $rStmt->fetchAll();
            
            $questionData = [
                'id' => $qId,
                'type' => $qType,
                'text' => $qText,
                'total_answers' => count($answers),
                'data' => []
            ];
            
            if ($qType === 'mcq' || $qType === 'dropdown' || $qType === 'yes_no' || $qType === 'checkbox') {
                // Initialize option counts
                $counts = [];
                foreach ($opts as $opt) {
                    $counts[$opt] = 0;
                }
                
                foreach ($answers as $ans) {
                    $val = $ans['option_val'];
                    if ($val !== null) {
                        if (isset($counts[$val])) {
                            $counts[$val]++;
                        } else {
                            $counts[$val] = 1;
                        }
                    }
                }
                $questionData['data'] = $counts;
                
            } elseif ($qType === 'rating') {
                $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
                $sum = 0;
                $countWithScore = 0;
                
                foreach ($answers as $ans) {
                    $val = $ans['rating_value'] !== null ? (int)$ans['rating_value'] : 0;
                    if ($val >= 1 && $val <= 5) {
                        $counts[$val]++;
                        $sum += $val;
                        $countWithScore++;
                    }
                }
                
                $questionData['data'] = [
                    'counts' => $counts,
                    'average' => $countWithScore > 0 ? round($sum / $countWithScore, 2) : 0
                ];
                
            } else {
                // Text answers: return list of text responses
                $textList = [];
                foreach ($answers as $ans) {
                    if ($ans['text_answer'] !== null && trim($ans['text_answer']) !== '') {
                        $textList[] = [
                            'text' => $ans['text_answer'],
                            'time' => $ans['submitted_at']
                        ];
                    }
                }
                $questionData['data'] = $textList;
            }
            
            $analytics[] = $questionData;
        }
        
        echo json_encode([
            'success' => true,
            'survey_title' => $survey['title'],
            'survey_description' => $survey['description'],
            'total_responses' => $totalResponses,
            'analytics' => $analytics
        ]);
        exit;
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}
?>
