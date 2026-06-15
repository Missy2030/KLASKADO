<?php
// private/check_subscription.php
// Inclure dans category.php et course.php pour vérifier l'abonnement
// Usage : require_once '../private/check_subscription.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $depth . 'login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Récupérer plan et expiration
$_plan_slug    = null;
$_plan_expires = null;
$_videos_this_month = 0;

try {
    $sp = $pdo->prepare("SELECT plan_slug, plan_expires FROM users WHERE id=?");
    $sp->execute([$_SESSION['user_id']]);
    $srow = $sp->fetch();
    $_plan_slug    = $srow['plan_slug']    ?? null;
    $_plan_expires = $srow['plan_expires'] ?? null;
} catch(Exception $e) {}

// Vérifier si abonnement payant actif
$_is_premium = !empty($_plan_slug)
               && $_plan_slug !== 'free'
               && !empty($_plan_expires)
               && strtotime($_plan_expires) > time();

// Plan free : compter les vidéos regardées ce mois
if (!$_is_premium) {
    try {
        $vm = $pdo->prepare("SELECT COUNT(*) as cnt FROM user_progress
                              WHERE user_id=? AND created_at >= DATE_FORMAT(NOW(),'%Y-%m-01')");
        $vm->execute([$_SESSION['user_id']]);
        $_videos_this_month = intval($vm->fetch()['cnt'] ?? 0);
    } catch(Exception $e) {}
}

// Si plan free et quota dépassé → mur de paiement
$FREE_LIMIT = 5;
if (!$_is_premium && $_videos_this_month >= $FREE_LIMIT) {
    // Mémoriser la page demandée pour rediriger après paiement
    $_SESSION['paywall_redirect'] = $_SERVER['REQUEST_URI'];
    header('Location: ' . $depth . 'paywall.php');
    exit;
}