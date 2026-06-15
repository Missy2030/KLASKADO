<?php
// public/api/initiate_payment.php
// Reçoit le POST de subscribe.php et redirige vers l'opérateur
require_once 'private/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php'); exit;
}

$user_id  = $_SESSION['user_id'];
$operator = $_POST['operator'] ?? '';
$plan     = $_POST['plan']     ?? 'eleve';
$cycle    = $_POST['cycle']    ?? 'monthly';
$amount   = intval($_POST['amount'] ?? 0);

if (!$operator || $amount <= 0) {
    header('Location: ../subscribe.php?plan='.$plan.'&cycle='.$cycle.'&error=donnees_manquantes'); exit;
}

// Récupérer email/nom utilisateur
$urow = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE id=?");
$urow->execute([$user_id]);
$user = $urow->fetch();

// Référence unique pour ce paiement
$ref = 'KLAS-' . strtoupper($operator) . '-' . $user_id . '-' . time();

// Enregistrer paiement en base (statut pending)
$stmt = $pdo->prepare("INSERT INTO payments (user_id, operator, amount, plan_slug, billing_cycle, status, operator_ref, created_at)
                        VALUES (?, ?, ?, ?, ?, 'pending', ?, NOW())");
$stmt->execute([$user_id, $operator, $amount, $plan, $cycle, $ref]);
$payment_id = $pdo->lastInsertId();

// Stocker en session pour récupérer après retour opérateur
$_SESSION['pending_payment_id'] = $payment_id;
$_SESSION['pending_plan']       = $plan;
$_SESSION['pending_cycle']      = $cycle;

$callback_url = 'http://' . $_SERVER['HTTP_HOST'] . '/public/payment_callback.php';
$cancel_url   = 'http://' . $_SERVER['HTTP_HOST'] . '/public/subscribe.php?plan='.$plan.'&cycle='.$cycle.'&cancelled=1';

// ══════════════════════════════════════════════════════════════
// MTN Mobile Money — via FedaPay (agrégateur officiel Bénin)
// ══════════════════════════════════════════════════════════════
if ($operator === 'mtn') {
    /*
     * FedaPay Docs : https://docs.fedapay.com
     * 
     * 1. composer require fedapay/fedapay-php
     * 2. Remplacer 'YOUR_FEDAPAY_SECRET_KEY' par votre clé
     * 
     * require_once '../../vendor/autoload.php';
     * \FedaPay\FedaPay::setApiKey('YOUR_FEDAPAY_SECRET_KEY');
     * \FedaPay\FedaPay::setEnvironment('live'); // ou 'sandbox' pour test
     *
     * $transaction = \FedaPay\Transaction::create([
     *     'description'  => 'Abonnement Klaskado ' . ucfirst($plan),
     *     'amount'       => $amount,
     *     'currency'     => ['iso' => 'XOF'],
     *     'callback_url' => $callback_url,
     *     'customer'     => [
     *         'firstname' => $user['first_name'],
     *         'lastname'  => $user['last_name'],
     *         'email'     => $user['email'],
     *     ]
     * ]);
     * $token = $transaction->generateToken();
     * header('Location: ' . $token->url);
     * exit;
     */

    // ─── SIMULATION (à supprimer quand FedaPay configuré) ───
    // Rediriger vers page de test locale
    header('Location: ../payment_callback.php?ref='.$ref.'&status=approved&payment_id='.$payment_id);
    exit;
}

// ══════════════════════════════════════════════════════════════
// Moov Flooz — via FedaPay aussi (supporte Moov Bénin)
// ══════════════════════════════════════════════════════════════
if ($operator === 'moov') {
    /*
     * Même intégration FedaPay, FedaPay détecte MTN vs Moov
     * selon le numéro entré par l'utilisateur sur leur page.
     * 
     * Ou utiliser l'API Moov directement :
     * POST https://developer.moov-africa.com/api/payment/init
     * Headers: Authorization: Bearer YOUR_MOOV_API_KEY
     * Body: { "amount": $amount, "currency": "XOF",
     *         "reference": $ref, "callback_url": $callback_url,
     *         "description": "Klaskado Abonnement" }
     */

    // ─── SIMULATION ───
    header('Location: ../payment_callback.php?ref='.$ref.'&status=approved&payment_id='.$payment_id);
    exit;
}

// ══════════════════════════════════════════════════════════════
// Celtis / Réseau SBIN — Portail de paiement béninois
// ══════════════════════════════════════════════════════════════
if ($operator === 'celtis') {
    /*
     * Quand l'API Celtis/SBIN sera disponible, remplacer par :
     * 
     * $params = http_build_query([
     *     'merchant_id'  => 'YOUR_CELTIS_MERCHANT_ID',
     *     'amount'       => $amount,
     *     'currency'     => 'XOF',
     *     'reference'    => $ref,
     *     'description'  => 'Klaskado Abonnement ' . ucfirst($plan),
     *     'callback_url' => $callback_url,
     *     'cancel_url'   => $cancel_url,
     *     'customer_email' => $user['email'],
     * ]);
     * header('Location: https://pay.celtis.bj/checkout?' . $params);
     * exit;
     */

    // ─── SIMULATION ───
    header('Location: ../payment_callback.php?ref='.$ref.'&status=approved&payment_id='.$payment_id);
    exit;
}

// Opérateur inconnu
header('Location: ../subscribe.php?plan='.$plan.'&cycle='.$cycle.'&error=operateur_inconnu');
exit;