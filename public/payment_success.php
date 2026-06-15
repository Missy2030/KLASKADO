<?php
// public/payment_success.php
require_once 'private/db_connection.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$plan_slug = $_GET['plan'] ?? 'eleve';
$plans = [
    'eleve'   => ['name'=>'Élève',   'emoji'=>'🎓', 'color'=>'#f4b740'],
    'famille' => ['name'=>'Famille', 'emoji'=>'👨‍👩‍👧‍👦', 'color'=>'#8B5CF6'],
];
$plan = $plans[$plan_slug] ?? $plans['eleve'];

// Dernier paiement de l'utilisateur
$pay = null;
try {
    $s = $pdo->prepare("SELECT * FROM payments WHERE user_id=? AND status='success' ORDER BY created_at DESC LIMIT 1");
    $s->execute([$_SESSION['user_id']]);
    $pay = $s->fetch();
} catch(Exception $e){}

// Expiration abonnement
$exp = null;
try {
    $s2 = $pdo->prepare("SELECT plan_expires FROM users WHERE id=?");
    $s2->execute([$_SESSION['user_id']]);
    $urow = $s2->fetch();
    $exp = $urow['plan_expires'] ?? null;
} catch(Exception $e){}

$page_title = 'Abonnement activé — Klaskado';
$active_page = ''; $depth = '';
include 'includes/navbar.php';
?>
<style>
.success-wrap{max-width:520px;margin:50px auto;padding:0 20px 60px;text-align:center}
.confetti{font-size:4.5rem;margin-bottom:16px;animation:bounce .6s ease infinite alternate}
@keyframes bounce{from{transform:translateY(0)}to{transform:translateY(-12px)}}
.success-card{background:var(--card);border:2px solid #10B981;border-radius:24px;padding:32px;margin:24px 0;position:relative;overflow:hidden}
.success-card::before{content:'';position:absolute;top:0;left:0;right:0;height:5px;background:linear-gradient(90deg,#10B981,<?php echo $plan['color']; ?>)}
.receipt-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;font-size:.88rem;border-bottom:1px solid var(--border)}
.receipt-row:last-child{border-bottom:none}
.receipt-row .lbl{color:var(--txt4)}
.receipt-row .val{font-weight:700;color:var(--txt)}
.btn-start{background:linear-gradient(135deg,#f4b740,#e89c10);color:#1a1a1a;padding:15px 40px;border-radius:50px;font-weight:900;font-size:1.05rem;text-decoration:none;display:inline-flex;align-items:center;gap:10px;transition:.25s;box-shadow:0 4px 18px rgba(244,183,64,.35)}
.btn-start:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(244,183,64,.5)}
</style>

<div class="success-wrap">
    <div class="confetti">🎉</div>
    <h1 style="color:var(--txt);font-size:1.9rem;font-weight:900;margin-bottom:8px">Bienvenue dans Klaskado <?php echo $plan['name']; ?> !</h1>
    <p style="color:var(--txt3);font-size:.95rem;line-height:1.7;margin-bottom:0">
        Ton abonnement est actif. Profite de toutes les vidéos, quiz et pièces d'or !
    </p>

    <div class="success-card">
        <div style="font-size:2.5rem;margin-bottom:12px"><?php echo $plan['emoji']; ?></div>
        <?php if($pay): ?>
        <div class="receipt-row"><span class="lbl">Formule</span><span class="val"><?php echo $plan['name']; ?></span></div>
        <div class="receipt-row"><span class="lbl">Durée</span><span class="val"><?php echo $pay['billing_cycle']==='yearly'?'1 an':'1 mois'; ?></span></div>
        <div class="receipt-row"><span class="lbl">Montant</span><span class="val" style="color:var(--primary)"><?php echo number_format($pay['amount'],0,'', ' '); ?> FCFA</span></div>
        <div class="receipt-row"><span class="lbl">Opérateur</span><span class="val"><?php echo strtoupper($pay['operator']); ?></span></div>
        <?php if($exp): ?>
        <div class="receipt-row"><span class="lbl">Valable jusqu'au</span><span class="val" style="color:#10B981"><?php echo date('d/m/Y', strtotime($exp)); ?></span></div>
        <?php endif; ?>
        <div class="receipt-row"><span class="lbl">Référence</span><span class="val" style="font-size:.78rem;color:var(--txt4)"><?php echo htmlspecialchars($pay['operator_ref']); ?></span></div>
        <?php endif; ?>
    </div>

    <a href="category.php" class="btn-start">
        <i class="fas fa-play-circle"></i> Commencer à apprendre maintenant
    </a>

    <p style="margin-top:20px;font-size:.78rem;color:var(--txt4)">
        Un reçu a été envoyé à ton adresse email.<br>
        Des questions ? <a href="mailto:support@klaskado.bj" style="color:var(--primary)">support@klaskado.bj</a>
    </p>
</div>
<?php include 'includes/footer.php'; ?>