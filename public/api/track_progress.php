<?php
// ============================================
// TRACK PROGRESS - VERSION CORRIGÉE
// Fix: user_id lu depuis la SESSION (pas le client)
// ============================================

session_start();
header('Content-Type: application/json');
require_once 'private/db_connection.php';

// CORRECTION PRINCIPALE : user_id vient de la SESSION (sécurité + fix bug)
$user_id = intval($_SESSION['user_id'] ?? 0);

if ($user_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Non connecté']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$course_id        = intval($input['course_id'] ?? 0);
$listened_time    = floatval($input['listened_time'] ?? 0);
$current_position = floatval($input['current_position'] ?? 0);
$is_completed     = !empty($input['is_completed']);

if ($course_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'course_id invalide']);
    exit;
}

try {
    // ===========================================
    // 1. SAUVEGARDER LA PROGRESSION
    // ===========================================
    $stmt = $pdo->prepare("SELECT id, listened_time, completed FROM user_progress WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$user_id, $course_id]);
    $existing = $stmt->fetch();
    
    $was_completed_before = $existing && $existing['completed'] == 1;
    $is_newly_completed = $is_completed && !$was_completed_before;
    
    if ($existing) {
        $new_time = max($existing['listened_time'], $listened_time);
        $stmt = $pdo->prepare("
            UPDATE user_progress 
            SET listened_time = ?, 
                last_position = ?, 
                completed = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$new_time, $current_position, $is_completed ? 1 : 0, $existing['id']]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO user_progress (user_id, course_id, listened_time, last_position, completed, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([$user_id, $course_id, $listened_time, $current_position, $is_completed ? 1 : 0]);
    }
    
    // ===========================================
    // 2. ENREGISTRER L'ACTIVITÉ RÉCENTE
    // ===========================================
    $activity_type = $is_completed ? 'audio_complete' : 'audio_play';
    $activity_data = json_encode([
        'listened_time' => $listened_time,
        'progress' => round($current_position * 100, 1) // current_position est entre 0 et 1
    ]);
    
    $stmt = $pdo->prepare("
        INSERT INTO recent_activity (user_id, course_id, activity_type, activity_data, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$user_id, $course_id, $activity_type, $activity_data]);
    
    // ===========================================
    // 3. POINTS + BADGES (seulement si nouveau cours complété)
    // ===========================================
    $points_earned = 0;
    $new_badges = [];
    
    if ($is_newly_completed) {
        $points_earned = 10;
        
        $stmt = $pdo->prepare("SELECT id, total_points, total_courses_completed, current_streak FROM user_points WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user_points = $stmt->fetch();
        
        if ($user_points) {
            $stmt = $pdo->prepare("
                UPDATE user_points 
                SET total_points = total_points + ?,
                    total_courses_completed = total_courses_completed + 1,
                    last_activity_date = CURDATE()
                WHERE user_id = ?
            ");
            $stmt->execute([$points_earned, $user_id]);
            $new_total_points = $user_points['total_points'] + $points_earned;
            $new_courses_count = $user_points['total_courses_completed'] + 1;
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO user_points (user_id, total_points, total_courses_completed, current_level, last_activity_date)
                VALUES (?, ?, 1, 1, CURDATE())
            ");
            $stmt->execute([$user_id, $points_earned]);
            $new_total_points = $points_earned;
            $new_courses_count = 1;
        }
        
        // Historique des points
        $stmt = $pdo->prepare("
            INSERT INTO points_history (user_id, points_earned, reason, reference_id, created_at)
            VALUES (?, ?, 'Cours complété', ?, NOW())
        ");
        $stmt->execute([$user_id, $points_earned, $course_id]);
        
        // Vérifier badges
        $stmt = $pdo->query("SELECT * FROM badges ORDER BY requirement_value ASC");
        $all_badges = $stmt->fetchAll();
        
        foreach ($all_badges as $badge) {
            $stmt = $pdo->prepare("SELECT id FROM user_badges WHERE user_id = ? AND badge_id = ? AND is_earned = 1");
            $stmt->execute([$user_id, $badge['id']]);
            if ($stmt->fetch()) continue;
            
            $earned = false;
            switch ($badge['requirement_type']) {
                case 'courses': $earned = $new_courses_count >= $badge['requirement_value']; break;
                case 'points':  $earned = $new_total_points >= $badge['requirement_value']; break;
                case 'streak':
                    $streak = $user_points['current_streak'] ?? 0;
                    $earned = $streak >= $badge['requirement_value'];
                    break;
            }
            
            if ($earned) {
                $stmt = $pdo->prepare("SELECT id FROM user_badges WHERE user_id = ? AND badge_id = ?");
                $stmt->execute([$user_id, $badge['id']]);
                $existing_badge = $stmt->fetch();
                
                if ($existing_badge) {
                    $stmt = $pdo->prepare("UPDATE user_badges SET is_earned = 1, earned_at = NOW() WHERE id = ?");
                    $stmt->execute([$existing_badge['id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO user_badges (user_id, badge_id, is_earned, earned_at, created_at) VALUES (?, ?, 1, NOW(), NOW())");
                    $stmt->execute([$user_id, $badge['id']]);
                }
                
                $stmt = $pdo->prepare("INSERT INTO recent_activity (user_id, course_id, activity_type, activity_data, created_at) VALUES (?, ?, 'badge_earned', ?, NOW())");
                $stmt->execute([$user_id, $course_id, json_encode(['badge_id' => $badge['id'], 'badge_name' => $badge['name']])]);
                
                $new_badges[] = ['id' => $badge['id'], 'name' => $badge['name'], 'description' => $badge['description'], 'icon' => $badge['icon']];
            }
        }
    }
    
    echo json_encode([
        'success'      => true,
        'points_earned'=> $points_earned,
        'new_badges'   => $new_badges,
        'data'         => ['is_completed' => $is_completed, 'listened_time' => $listened_time]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage()
    ]);
}