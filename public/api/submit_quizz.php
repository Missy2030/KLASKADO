<?php
session_start();
header('Content-Type: application/json');
require_once 'private/db_connection.php';

$user_id = intval($_SESSION['user_id'] ?? 0);
if ($user_id <= 0) { echo json_encode(['success'=>false,'error'=>'Non connecté']); exit; }

$input     = json_decode(file_get_contents('php://input'), true) ?? [];
$quiz_id   = intval($input['quiz_id']   ?? 0);
$course_id = intval($input['course_id'] ?? 0);
$score     = intval($input['score']     ?? 0);
$total     = intval($input['total']     ?? 10);

if ($quiz_id <= 0 || $course_id <= 0) {
    echo json_encode(['success'=>false,'error'=>'Paramètres invalides']); exit;
}

try {
    $pct    = round(($score / max($total,1)) * 100);
    $passed = $pct >= 70;

    // 1. Mettre à jour user_progress
    $stmt = $pdo->prepare("UPDATE user_progress SET quiz_score=GREATEST(COALESCE(quiz_score,0),?), updated_at=NOW() WHERE user_id=? AND course_id=?");
    $stmt->execute([$score, $user_id, $course_id]);
    if ($stmt->rowCount() === 0) {
        $pdo->prepare("INSERT INTO user_progress (user_id,course_id,quiz_score,created_at,updated_at) VALUES (?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE quiz_score=GREATEST(COALESCE(quiz_score,0),VALUES(quiz_score))")
            ->execute([$user_id, $course_id, $score]);
    }

    // 2. Enregistrer quiz_attempts — BUG CORRIGÉ: 6 paramètres, pas 7
    try {
        $pdo->prepare("INSERT INTO quiz_attempts (user_id,quiz_id,course_id,score,total_questions,passed) VALUES (?,?,?,?,?,?)")
            ->execute([$user_id, $quiz_id, $course_id, $score, $total, $passed?1:0]);
    } catch(Exception $e) { /* ignore */ }

    // 3. XP + level (sur la table users directement)
    $exp_gained = 0; $level_up = false; $new_level = 1;
    if ($passed) {
        $exp_gained = max(10, round($pct/10)*5);
        $pdo->prepare("UPDATE users SET experience=experience+? WHERE id=?")->execute([$exp_gained, $user_id]);
        $u = $pdo->prepare("SELECT experience,level FROM users WHERE id=?");
        $u->execute([$user_id]); $u=$u->fetch();
        $new_level = max(1, intval(($u['experience']??0)/500)+1);
        if ($new_level > ($u['level']??1)) {
            $pdo->prepare("UPDATE users SET level=? WHERE id=?")->execute([$new_level,$user_id]);
            $level_up = true;
        }
    }

    // 4. PIÈCES D'OR
    $coins_earned = 0; $bonuses = [];
    if ($passed) {
        $coins_earned += 10;
        $bonuses[] = ['amount'=>10,'reason'=>'quiz_passed','desc'=>'✅ Quiz réussi'];
        if ($pct >= 100) {
            $coins_earned += 15;
            $bonuses[] = ['amount'=>15,'reason'=>'perfect_score','desc'=>'⭐ Score parfait !'];
        }
        // Streak
        try {
            $us = $pdo->prepare("SELECT quiz_streak,last_quiz_date FROM users WHERE id=?");
            $us->execute([$user_id]); $us=$us->fetch();
            $streak = $us['quiz_streak']??0;
            $lastD  = $us['last_quiz_date'];
            $today  = date('Y-m-d');
            $yest   = date('Y-m-d', strtotime('-1 day'));
            $streak = ($lastD===$yest||$lastD===$today) ? $streak+1 : 1;
            if ($streak==3)  { $coins_earned+=15; $bonuses[]=['amount'=>15,'reason'=>'streak_3','desc'=>'🔥 Série de 3 quiz !']; }
            if ($streak==7)  { $coins_earned+=40; $bonuses[]=['amount'=>40,'reason'=>'streak_7','desc'=>'🔥🔥 Série de 7 quiz !']; }
            $pdo->prepare("UPDATE users SET quiz_streak=?,last_quiz_date=?,coins=coins+?,coins_total_earned=coins_total_earned+? WHERE id=?")
                ->execute([$streak,$today,$coins_earned,$coins_earned,$user_id]);
            foreach($bonuses as $b) {
                try { $pdo->prepare("INSERT INTO coin_transactions (user_id,amount,reason,description,course_id) VALUES (?,?,?,?,?)")
                    ->execute([$user_id,$b['amount'],$b['reason'],$b['desc'],$course_id]);
                } catch(Exception $e){}
            }
        } catch(Exception $e){}
    } else {
        try { $pdo->prepare("UPDATE users SET quiz_streak=0 WHERE id=?")->execute([$user_id]); } catch(Exception $e){}
    }

    $total_coins = $pdo->prepare("SELECT coins FROM users WHERE id=?");
    $total_coins->execute([$user_id]);
    $total_coins = $total_coins->fetchColumn();

    echo json_encode([
        'success'    => true,
        'passed'     => $passed,
        'pct'        => $pct,
        'exp_gained' => $exp_gained,
        'level_up'   => $level_up,
        'new_level'  => $new_level,
        'coins_earned'=> $coins_earned,
        'total_coins' => $total_coins,
        'bonuses'    => $bonuses
    ]);
} catch(Exception $e) {
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
