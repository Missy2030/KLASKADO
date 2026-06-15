<?php
/**
 * Réinitialiser le compteur de refus après quiz réussi
 */
session_start();
header('Content-Type: application/json');

require_once 'private/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false]);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        UPDATE users 
        SET quiz_refusals = 0, forced_quiz = 0 
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
