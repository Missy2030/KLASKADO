<?php
/**
 * Attribuer des points après complétion d'un cours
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

try {
    // Vérifier si le cours est déjà marqué comme récompensé
    $stmt = $pdo->prepare("
        SELECT completed, rewarded 
        FROM user_progress 
        WHERE user_id = ? AND course_id = ?
    ");
    $stmt->execute([$user_id, $course_id]);
    $progress = $stmt->fetch();
    
    // Si déjà récompensé, ne rien faire
    if ($progress && $progress['rewarded']) {
        echo json_encode([
            'success' => true,
            'points_earned' => 0,
            'message' => 'Déjà récompensé'
        ]);
        exit;
    }
    
    // Points de base pour complétion
    $points_earned = 30;
    $badges_unlocked = [];
    
    // Ajouter les points
    $stmt = $pdo->prepare("
        UPDATE users 
        SET experience = experience + ? 
        WHERE id = ?
    ");
    $stmt->execute([$points_earned, $user_id]);
    
    // Marquer comme récompensé
    $stmt = $pdo->prepare("
        UPDATE user_progress 
        SET rewarded = 1 
        WHERE user_id = ? AND course_id = ?
    ");
    $stmt->execute([$user_id, $course_id]);
    
    // Vérifier les badges à débloquer
    $stmt = $pdo->prepare("
        SELECT experience, level FROM users WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    // Calculer le nouveau niveau
    $new_level = floor($user['experience'] / 1000) + 1;
    
    if ($new_level > $user['level']) {
        $stmt = $pdo->prepare("UPDATE users SET level = ? WHERE id = ?");
        $stmt->execute([$new_level, $user_id]);
        
        // Badge montée de niveau
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO user_badges (user_id, badge_id, unlocked_at)
            VALUES (?, 3, NOW())
        ");
        $stmt->execute([$user_id]);
        
        $badges_unlocked[] = [
            'icon' => '⬆️',
            'name' => 'Niveau ' . $new_level
        ];
    }
    
    // Badge premier cours
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM user_progress 
        WHERE user_id = ? AND completed = 1
    ");
    $stmt->execute([$user_id]);
    $completed_count = $stmt->fetch()['count'];
    
    if ($completed_count == 1) {
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO user_badges (user_id, badge_id, unlocked_at)
            VALUES (?, 1, NOW())
        ");
        $stmt->execute([$user_id]);
        
        $badges_unlocked[] = [
            'icon' => '🌟',
            'name' => 'Premier Cours'
        ];
    }
    
    // Badge 10 cours
    if ($completed_count == 10) {
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO user_badges (user_id, badge_id, unlocked_at)
            VALUES (?, 6, NOW())
        ");
        $stmt->execute([$user_id]);
        
        $badges_unlocked[] = [
            'icon' => '🏆',
            'name' => '10 Cours'
        ];
    }
    
    echo json_encode([
        'success' => true,
        'points_earned' => $points_earned,
        'badges_unlocked' => $badges_unlocked,
        'new_level' => $new_level,
        'total_xp' => $user['experience'] + $points_earned
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
