<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/session.php';
require_once __DIR__ . '/../helpers/sanitize.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET can be public (for take-survey page)
if ($method === 'GET') {
    $surveyId = isset($_GET['survey_id']) ? (int)$_GET['survey_id'] : 0;
    if (!$surveyId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'survey_id is required']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT id, question_text, question_type, sort_order FROM questions WHERE survey_id = ? ORDER BY sort_order ASC");
        $stmt->execute([$surveyId]);
        $questions = $stmt->fetchAll();
        
        foreach ($questions as &$q) {
            $qId = $q['id'];
            $optStmt = $pdo->prepare("SELECT option_text FROM options WHERE question_id = ? ORDER BY sort_order ASC");
            $optStmt->execute([$qId]);
            $q['options'] = $optStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }
        
        echo json_encode(['success' => true, 'questions' => $questions]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Write endpoints require login
requireLogin();
$userId = $_SESSION['user_id'];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    
    // Check if reordering positions
    if (isset($input['positions']) && is_array($input['positions'])) {
        try {
            $pdo->beginTransaction();
            
            // Database-agnostic UPDATE query compatible with MySQL and SQLite
            $stmt = $pdo->prepare("
                UPDATE questions 
                SET sort_order = ? 
                WHERE id = ? AND survey_id IN (SELECT id FROM surveys WHERE user_id = ?)
            ");
            
            foreach ($input['positions'] as $index => $qId) {
                $stmt->execute([$index, (int)$qId, $userId]);
            }
            
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Question order updated successfully']);
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }
    
    // Add/Update single question
    $id = isset($input['id']) ? (int)$input['id'] : 0;
    $surveyId = (int)($input['survey_id'] ?? 0);
    $text = trim($input['question_text'] ?? '');
    $type = trim($input['question_type'] ?? 'mcq');
    $options = $input['options'] ?? [];
    $sortOrder = isset($input['position']) ? (int)$input['position'] : 0;
    
    if (!$surveyId || empty($text)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'survey_id and question_text are required']);
        exit;
    }
    
    try {
        // Verify ownership
        $vStmt = $pdo->prepare("SELECT id FROM surveys WHERE id = ? AND user_id = ?");
        $vStmt->execute([$surveyId, $userId]);
        if (!$vStmt->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $pdo->beginTransaction();
        
        if ($id > 0) {
            // Update question row
            $stmt = $pdo->prepare("
                UPDATE questions 
                SET question_text = ?, question_type = ?, sort_order = ? 
                WHERE id = ? AND survey_id = ?
            ");
            $stmt->execute([$text, $type, $sortOrder, $id, $surveyId]);
            $questionId = $id;
            
            // Delete existing options
            $delOptStmt = $pdo->prepare("DELETE FROM options WHERE question_id = ?");
            $delOptStmt->execute([$questionId]);
        } else {
            // Insert question row
            $stmt = $pdo->prepare("
                INSERT INTO questions (survey_id, question_text, question_type, sort_order)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$surveyId, $text, $type, $sortOrder]);
            $questionId = $pdo->lastInsertId();
        }
        
        // Insert new options
        if (is_array($options) && !empty($options)) {
            $oStmt = $pdo->prepare("
                INSERT INTO options (question_id, option_text, sort_order)
                VALUES (?, ?, ?)
            ");
            $optPos = 0;
            foreach ($options as $opt) {
                $optText = trim($opt);
                if ($optText !== '') {
                    $oStmt->execute([$questionId, $optText, $optPos]);
                    $optPos++;
                }
            }
        }
        
        $pdo->commit();
        echo json_encode([
            'success' => true, 
            'id' => $questionId, 
            'message' => ($id > 0 ? 'Question updated' : 'Question added') . ' successfully'
        ]);
        exit;
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

if ($method === 'DELETE') {
    $qId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if (!$qId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'id is required']);
        exit;
    }
    
    try {
        // Verify owner database-agnostically
        $stmt = $pdo->prepare("
            SELECT id FROM questions 
            WHERE id = ? AND survey_id IN (SELECT id FROM surveys WHERE user_id = ?)
        ");
        $stmt->execute([$qId, $userId]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        // Delete question (ON DELETE CASCADE handles options)
        $delStmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
        $delStmt->execute([$qId]);
        
        echo json_encode(['success' => true, 'message' => 'Question deleted successfully']);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}
?>
