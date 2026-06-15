<?php
/**
 * Vérifier si l'utilisateur a un quiz forcé
 */
session_start();
header('Content-Type: application/json');

require_once 'private/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT quiz_refusals, forced_quiz 
        FROM users 
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    echo json_encode([
        'forced_quiz' => ($user['forced_quiz'] == 1) || ($user['quiz_refusals'] >= 3),
        'refusal_count' => (int)$user['quiz_refusals']
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
