<?php
session_start();
header('Content-Type: application/json');
require_once 'private/db_connection.php';

$user_id = $_GET['user_id'] ?? 0;

if ($user_id <= 0) {
    echo json_encode(['refusal_count' => 0, 'forced_quiz' => false]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT quiz_refusals, forced_quiz FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    echo json_encode([
        'refusal_count' => $user ? intval($user['quiz_refusals']) : 0,
        'forced_quiz' => $user ? boolval($user['forced_quiz']) : false
    ]);
    
} catch (Exception $e) {
    echo json_encode(['refusal_count' => 0, 'forced_quiz' => false, 'error' => $e->getMessage()]);
}
?>