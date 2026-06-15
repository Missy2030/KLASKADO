<?php
/**
 * API — Récompenser les pièces d'or après quiz réussi
 * Appelée par submit_quizz.php
 */
require_once 'private/db_connection.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { echo json_encode(['error'=>'Non connecté']); exit(); }

$uid     = $_SESSION['user_id'];
$score   = floatval($_POST['score'] ?? 0);
$max     = floatval($_POST['max_score'] ?? 10);
$courseId= intval($_POST['course_id'] ?? 0);

if ($max <= 0) { echo json_encode(['error'=>'Score invalide']); exit(); }

$pct = $score / $max;
$coins_earned = 0;
$bonuses = [];

// Réussite (≥ 50%)
if ($pct >= 0.5) {
    $coins_earned += 10;
    $bonuses[] = ['amount'=>10, 'reason'=>'quiz_passed', 'desc'=>'Quiz réussi'];
}

// Score parfait
if ($pct >= 1.0) {
    $coins_earned += 15; // total 25 avec le bonus réussite
    $bonuses[] = ['amount'=>15, 'reason'=>'perfect_score', 'desc'=>'Score parfait ! Bonus'];
}

// Mettre à jour le streak
try {
    $st = $pdo->prepare("SELECT quiz_streak, last_quiz_date FROM users WHERE id=?");
    $st->execute([$uid]); $u = $st->fetch();
    $streak = $u['quiz_streak'] ?? 0;
    $lastDate = $u['last_quiz_date'];
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    if ($pct >= 0.5) {
        if ($lastDate === $yesterday || $lastDate === $today) {
            $streak++;
        } else {
            $streak = 1; // reset
        }

        // Bonus de série
        if ($streak == 3) {
            $coins_earned += 15;
            $bonuses[] = ['amount'=>15, 'reason'=>'streak_3', 'desc'=>'🔥 Série de 3 quiz ! Bonus'];
        } elseif ($streak == 7) {
            $coins_earned += 40;
            $bonuses[] = ['amount'=>40, 'reason'=>'streak_7', 'desc'=>'🔥🔥 Série de 7 quiz ! Méga bonus'];
        }

        $pdo->prepare("UPDATE users SET quiz_streak=?, last_quiz_date=?, coins=coins+?, coins_total_earned=coins_total_earned+? WHERE id=?")
            ->execute([$streak, $today, $coins_earned, $coins_earned, $uid]);
    } else {
        // Échec : reset streak
        $pdo->prepare("UPDATE users SET quiz_streak=0 WHERE id=?")->execute([$uid]);
        $streak = 0;
    }

    // Enregistrer chaque transaction
    foreach ($bonuses as $b) {
        $pdo->prepare("INSERT INTO coin_transactions (user_id,amount,reason,description,course_id) VALUES (?,?,?,?,?)")
            ->execute([$uid, $b['amount'], $b['reason'], $b['desc'], $courseId]);
    }

    // Nouveau total
    $st = $pdo->prepare("SELECT coins FROM users WHERE id=?"); $st->execute([$uid]);
    $total = $st->fetchColumn();

    echo json_encode([
        'success'      => true,
        'coins_earned' => $coins_earned,
        'total_coins'  => $total,
        'streak'       => $streak,
        'bonuses'      => $bonuses,
        'passed'       => $pct >= 0.5
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
