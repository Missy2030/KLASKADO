<?php
// public/payment_callback.php
// L'opérateur (FedaPay/Celtis) redirige ici après paiement
require_once 'private/db_connection.php';

$ref        = $_GET['ref']        ?? $_POST['ref']        ?? '';
$status_raw = $_GET['status']     ?? $_POST['status']     ?? '';
$payment_id = intval($_GET['payment_id'] ?? $_SESSION['pending_payment_id'] ?? 0);

// Vérifier que le paiement nous appartient
$pay = null;
if ($payment_id) {
    $s = $pdo->prepare("SELECT * FROM payments WHERE id=? AND operator_ref=?");
    $s->execute([$payment_id, $ref]);
    $pay = $s->fetch();
    // Fallback : chercher par ref seulement
    if (!$pay) {
        $s2 = $pdo->prepare("SELECT * FROM payments WHERE operator_ref=? ORDER BY created_at DESC LIMIT 1");
        $s2->execute([$ref]);
        $pay = $s2->fetch();
    }
}

if (!$pay) {
    header('Location: index.php?error=paiement_introuvable'); exit;
}

// ── Vérification signature (à activer avec la vraie API) ────────────
// FedaPay envoie un header X-FEDAPAY-SIGNATURE à vérifier :
// $signature = hash_hmac('sha256', file_get_contents('php://input'), 'YOUR_WEBHOOK_SECRET');
// if (!hash_equals($_SERVER['HTTP_X_FEDAPAY_SIGNATURE'] ?? '', $signature)) {
//     http_response_code(401); die('Invalid signature');
// }

// ── Déterminer si paiement approuvé ─────────────────────────────────
// FedaPay: status = 'approved' | 'declined' | 'cancelled'
// Celtis : status = 'success'  | 'failed'   | 'cancelled'
$is_success = in_array(strtolower($status_raw), ['approved', 'success', '1', 'true']);
$is_cancel  = in_array(strtolower($status_raw), ['cancelled', 'cancel', 'canceled']);

if ($is_cancel) {
    $pdo->prepare("UPDATE payments SET status='failed', admin_note='Annulé par l utilisateur', updated_at=NOW() WHERE id=?")
        ->execute([$pay['id']]);
    header('Location: subscribe.php?plan='.$pay['plan_slug'].'&cycle='.$pay['billing_cycle'].'&cancelled=1');
    exit;
}

if ($is_success) {
    $pdo->beginTransaction();
    try {
        // 1. Marquer paiement comme success
        $pdo->prepare("UPDATE payments SET status='success', updated_at=NOW() WHERE id=?")
            ->execute([$pay['id']]);

        // 2. Calculer date expiration
        $dur     = $pay['billing_cycle'] === 'yearly' ? '+1 year' : '+1 month';
        $expires = date('Y-m-d H:i:s', strtotime($dur));

        // 3. Créer ou renouveler abonnement
        $pdo->prepare("INSERT INTO subscriptions (user_id, plan_slug, billing_cycle, status, started_at, expires_at, created_at)
                        VALUES (?, ?, ?, 'active', NOW(), ?, NOW())
                        ON DUPLICATE KEY UPDATE
                            plan_slug=VALUES(plan_slug), billing_cycle=VALUES(billing_cycle),
                            status='active', started_at=NOW(), expires_at=VALUES(expires_at), updated_at=NOW()")
            ->execute([$pay['user_id'], $pay['plan_slug'], $pay['billing_cycle'], $expires]);

        // 4. Mettre à jour users
        $pdo->prepare("UPDATE users SET plan_slug=?, plan_expires=? WHERE id=?")
            ->execute([$pay['plan_slug'], $expires, $pay['user_id']]);

        $pdo->commit();

        // Nettoyer session
        unset($_SESSION['pending_payment_id'], $_SESSION['pending_plan'], $_SESSION['pending_cycle']);

        header('Location: payment_success.php?plan='.$pay['plan_slug']);
        exit;

    } catch(Exception $e) {
        $pdo->rollback();
        error_log('Payment callback error: ' . $e->getMessage());
        header('Location: subscribe.php?error=activation_echouee');
        exit;
    }
}

// Statut inconnu ou failed
$pdo->prepare("UPDATE payments SET status='failed', admin_note=?, updated_at=NOW() WHERE id=?")
    ->execute(['Statut opérateur: '.$status_raw, $pay['id']]);
header('Location: subscribe.php?plan='.$pay['plan_slug'].'&cycle='.$pay['billing_cycle'].'&error=paiement_refuse');
exit;