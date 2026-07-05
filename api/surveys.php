<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/session.php';
require_once __DIR__ . '/../helpers/sanitize.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        // Fetch single survey
        $surveyId = (int)$_GET['id'];
        try {
            $stmt = $pdo->prepare("SELECT * FROM surveys WHERE id = ?");
            $stmt->execute([$surveyId]);
            $survey = $stmt->fetch();
            
            if (!$survey) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Survey not found']);
                exit;
            }
            
            // Get questions from the normalized layout
            $qStmt = $pdo->prepare("SELECT id, question_text, question_type, sort_order FROM questions WHERE survey_id = ? ORDER BY sort_order ASC");
            $qStmt->execute([$surveyId]);
            $questions = $qStmt->fetchAll();
            
            // Fetch options for each question
            foreach ($questions as &$q) {
                $qId = $q['id'];
                $optStmt = $pdo->prepare("SELECT option_text FROM options WHERE question_id = ? ORDER BY sort_order ASC");
                $optStmt->execute([$qId]);
                $q['options'] = $optStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            }
            
            $survey['questions'] = $questions;
            echo json_encode(['success' => true, 'survey' => $survey]);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    } else {
        // Requires login to list user's surveys
        requireLogin();
        $userId = $_SESSION['user_id'];
        
        try {
            // Count unique submissions by counting responses directly under normalized schema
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
            
            echo json_encode(['success' => true, 'surveys' => $surveys]);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }
}

// Write operations require login
requireLogin();
$userId = $_SESSION['user_id'];

if ($method === 'POST') {
    // Read JSON payload
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    $title = trim($input['title'] ?? '');
    $description = trim($input['description'] ?? '');
    $category = trim($input['category'] ?? 'General');
    $cover_color = trim($input['cover_color'] ?? '#7C3AED');
    $is_anonymous = isset($input['is_anonymous']) ? (int)$input['is_anonymous'] : 0;
    $one_response = isset($input['one_response']) ? (int)$input['one_response'] : 1;
    $show_results = isset($input['show_results']) ? (int)$input['show_results'] : 1;
    $thank_you_msg = trim($input['thank_you_msg'] ?? 'Thank you! Your response has been recorded.');
    $status = trim($input['status'] ?? 'active');
    $expires_at = !empty($input['expires_at']) ? $input['expires_at'] : null;
    $questions = $input['questions'] ?? [];
    
    if (empty($title)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Survey title is required']);
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("
            INSERT INTO surveys (user_id, title, description, category, cover_color, is_anonymous, one_response, show_results, thank_you_msg, status, expires_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $title, $description, $category, $cover_color, $is_anonymous, $one_response, $show_results, $thank_you_msg, $status, $expires_at]);
        $surveyId = $pdo->lastInsertId();
        
        // Insert questions and options
        if (!empty($questions) && is_array($questions)) {
            $qStmt = $pdo->prepare("
                INSERT INTO questions (survey_id, question_text, question_type, sort_order)
                VALUES (?, ?, ?, ?)
            ");
            
            $oStmt = $pdo->prepare("
                INSERT INTO options (question_id, option_text, sort_order)
                VALUES (?, ?, ?)
            ");
            
            $pos = 0;
            foreach ($questions as $q) {
                $qText = trim($q['question_text'] ?? $q['text'] ?? '');
                $qType = trim($q['question_type'] ?? $q['type'] ?? 'mcq');
                $qOpts = $q['options'] ?? [];
                
                if (!empty($qText)) {
                    $qStmt->execute([$surveyId, $qText, $qType, $pos]);
                    $questionId = $pdo->lastInsertId();
                    
                    // Insert options
                    if (is_array($qOpts)) {
                        $optPos = 0;
                        foreach ($qOpts as $opt) {
                            $optText = trim($opt);
                            if ($optText !== '') {
                                $oStmt->execute([$questionId, $optText, $optPos]);
                                $optPos++;
                            }
                        }
                    }
                    $pos++;
                }
            }
        }
        
        $pdo->commit();
        echo json_encode(['success' => true, 'survey_id' => $surveyId, 'message' => 'Survey created successfully']);
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database failure: ' . $e->getMessage()]);
        exit;
    }
}

if ($method === 'DELETE') {
    $surveyId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if (!$surveyId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Survey ID is required']);
        exit;
    }
    
    try {
        // Verify owner
        $stmt = $pdo->prepare("SELECT id FROM surveys WHERE id = ? AND user_id = ?");
        $stmt->execute([$surveyId, $userId]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'You do not have permission to delete this survey']);
            exit;
        }
        
        // Delete survey (foreign keys ON DELETE CASCADE will handle questions, options, responses, etc.)
        $delStmt = $pdo->prepare("DELETE FROM surveys WHERE id = ?");
        $delStmt->execute([$surveyId]);
        
        echo json_encode(['success' => true, 'message' => 'Survey deleted successfully']);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}
?>
