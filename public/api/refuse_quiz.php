<?php
session_start();
header('Content-Type: application/json');
require_once 'private/db_connection.php';

$input = json_decode(file_get_contents('php://input'), true);
$user_id = $input['user_id'] ?? 0;

if ($user_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'User ID invalide']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE users 
        SET quiz_refusals = quiz_refusals + 1,
            forced_quiz = IF(quiz_refusals + 1 >= 3, 1, 0)
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>