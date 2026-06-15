<?php
/**
 * Enregistrer un refus de quiz
 */
session_start();
header('Content-Type: application/json');

require_once 'private/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non autorisé']);
    exit;
}

$user_id = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);
$course_id = $input['course_id'] ?? 0;
$refusal_count = $input['refusal_count'] ?? 0;

try {
    // Incrémenter le compteur de refus
    $stmt = $pdo->prepare("
        UPDATE users 
        SET quiz_refusals = quiz_refusals + 1,
            forced_quiz = CASE WHEN quiz_refusals + 1 >= 3 THEN 1 ELSE 0 END
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    
    // Récupérer le nouveau état
    $stmt = $pdo->prepare("SELECT quiz_refusals, forced_quiz FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'refusal_count' => (int)$user['quiz_refusals'],
        'forced_quiz' => ($user['forced_quiz'] == 1)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
