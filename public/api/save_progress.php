<?php
// ============================================================
// SAVE PROGRESS — VERSION CORRIGÉE
// Fix: SELECT + UPDATE/INSERT au lieu de ON DUPLICATE KEY UPDATE
//      (pas de UNIQUE KEY sur user_progress(user_id, course_id))
// Fix: rewarded=1 + XP + level correctement attribués
// ============================================================
require_once 'private/db_connection.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    echo json_encode(['ok'=>false,'msg'=>'Non autorisé']); exit();
}

$uid       = intval($_SESSION['user_id']);
$course_id = intval($_POST['course_id'] ?? 0);
$position  = floatval($_POST['position'] ?? 0);
$duration  = floatval($_POST['duration'] ?? 0);
$completed = ($duration > 0 && $position >= $duration * 0.9) ? 1 : 0;

if (!$course_id || $duration <= 0) {
    echo json_encode(['ok'=>false,'msg'=>'Données invalides']); exit();
}

try {
    // 1. Chercher la ligne existante (prendre la plus ancienne en cas de doublons)
    $sel = $pdo->prepare("SELECT id, completed, rewarded, listened_time
                          FROM user_progress
                          WHERE user_id = ? AND course_id = ?
                          ORDER BY id ASC LIMIT 1");
    $sel->execute([$uid, $course_id]);
    $existing = $sel->fetch();

    $was_rewarded  = $existing && $existing['rewarded'];
    $was_completed = $existing && $existing['completed'];

    // Temps écouté : max entre l'ancien et la position actuelle
    $new_listened = $existing
        ? max(intval($existing['listened_time']), intval($position))
        : intval($position);

    if ($existing) {
        // Mettre à jour la ligne principale
        $pdo->prepare("UPDATE user_progress
                       SET last_position = ?,
                           listened_time = ?,
                           completed     = IF(completed=1, 1, ?),
                           updated_at    = NOW()
                       WHERE id = ?")
            ->execute([$position, $new_listened, $completed, $existing['id']]);

        // Supprimer les doublons créés par l'ancien bug
        $pdo->prepare("DELETE FROM user_progress
                       WHERE user_id = ? AND course_id = ? AND id != ?")
            ->execute([$uid, $course_id, $existing['id']]);
    } else {
        // Créer la ligne
        $pdo->prepare("INSERT INTO user_progress
                       (user_id, course_id, completed, last_position, listened_time, rewarded, created_at, updated_at)
                       VALUES (?, ?, ?, ?, ?, 0, NOW(), NOW())")
            ->execute([$uid, $course_id, $completed, $position, $new_listened]);
    }

    // 2. Récompense XP — une seule fois par cours
    $xp_gained  = 0;
    $new_level  = null;
    $leveled_up = false;

    if ($completed && !$was_rewarded) {
        $xp_gained = 50;

        // Marquer rewarded=1 immédiatement pour éviter les doublons
        $pdo->prepare("UPDATE user_progress SET rewarded=1
                       WHERE user_id=? AND course_id=?")
            ->execute([$uid, $course_id]);

        // Ajouter XP
        $pdo->prepare("UPDATE users SET experience = experience + ? WHERE id=?")
            ->execute([$xp_gained, $uid]);

        // Recalculer niveau (1000 XP par niveau)
        $urow = $pdo->prepare("SELECT experience, level FROM users WHERE id=?");
        $urow->execute([$uid]);
        $udata = $urow->fetch();
        $computed = max(1, floor(($udata['experience'] ?? 0) / 1000) + 1);

        if ($computed != ($udata['level'] ?? 1)) {
            $pdo->prepare("UPDATE users SET level=? WHERE id=?")->execute([$computed, $uid]);
            $new_level  = $computed;
            $leveled_up = true;
        } else {
            $new_level = $udata['level'] ?? 1;
        }

        // Pièces d'or +5 par cours complété (si table existe)
        try {
            $pdo->prepare("INSERT INTO coin_transactions
                           (user_id, amount, reason, description, course_id, created_at)
                           VALUES (?, 5, 'course_complete', 'Cours complété', ?, NOW())")
                ->execute([$uid, $course_id]);
            $pdo->prepare("UPDATE users SET coins = coins + 5 WHERE id=?")->execute([$uid]);
        } catch (Exception $ce) { /* table optionnelle */ }
    }

    $pct = $duration > 0 ? round(($position / $duration) * 100) : 0;

    echo json_encode([
        'ok'        => true,
        'pct'       => $pct,
        'completed' => $completed,
        'xp'        => $xp_gained,
        'level'     => $new_level,
        'leveled_up'=> $leveled_up,
    ]);

} catch (Exception $e) {
    echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]);
}