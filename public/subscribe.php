<?php
// public/subscribe.php
require_once 'private/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode('subscribe.php?' . $_SERVER['QUERY_STRING']));
    exit;
}

$user_id   = $_SESSION['user_id'];
$plan_slug = $_GET['plan']  ?? 'eleve';
$cycle     = $_GET['cycle'] ?? 'monthly';

$plans = [
    'eleve'   => [
        'name'    => 'Élève',
        'emoji'   => '🎓',
        'month'   => 1500,
        'year'    => 15000,
        'saving'  => 17,
        'color'   => '#f4b740',
        'features'=> ['Vidéos illimitées','Quiz + badges + 🪙','Sans publicité','Assistance prioritaire','Mode hors-ligne'],
    ],
    'famille' => [
        'name'    => 'Famille',
        'emoji'   => '👨‍👩‍👧‍👦',
        'month'   => 3500,
        'year'    => 33600,
        'saving'  => 20,
        'color'   => '#8B5CF6',
        'features'=> ['3 profils enfants','Rapports parentaux','Tout de l\'offre Élève','Économie 20%'],
    ],
];

if (!isset($plans[$plan_slug])) { header('Location: index.php#tarifs'); exit; }

$plan   = $plans[$plan_slug];
$amount = $cycle === 'yearly' ? $plan['year'] : $plan['month'];

// Récupérer infos utilisateur
$urow = $pdo->prepare("SELECT first_name, last_name, email, plan_slug FROM users WHERE id=?");
$urow->execute([$user_id]);
$user = $urow->fetch();

$page_title  = 'Abonnement ' . $plan['name'] . ' — Klaskado';
$active_page = '';
$depth       = '';
include 'includes/navbar.php';
?>
<style>
.sub-wrap{max-width:700px;margin:36px auto;padding:0 20px 60px}
.sub-back{display:inline-flex;align-items:center;gap:7px;color:var(--txt3);font-weight:700;font-size:.85rem;text-decoration:none;padding:7px 16px;background:var(--card);border:1px solid var(--border);border-radius:50px;margin-bottom:28px;transition:.2s}
.sub-back:hover{border-color:var(--primary);color:var(--primary)}

/* Steps */
.steps{display:flex;gap:0;margin-bottom:28px;background:var(--card);border:1px solid var(--border);border-radius:14px;padding:4px}
.step{flex:1;padding:10px;text-align:center;font-size:.75rem;font-weight:700;color:var(--txt4);border-radius:10px;transition:.2s}
.step .snum{display:block;font-size:1rem;font-weight:900;margin-bottom:2px}
.step.active{background:var(--primary);color:white}
.step.done{color:var(--primary)}

/* Toggle cycle */
.cycle-toggle{display:flex;background:var(--bg);border-radius:50px;padding:4px;margin-bottom:24px;border:1.5px solid var(--border)}
.cycle-btn{flex:1;padding:11px 0;border-radius:50px;border:none;cursor:pointer;font-weight:700;font-size:.85rem;transition:.2s;background:transparent;color:var(--txt3);display:flex;align-items:center;justify-content:center;gap:7px}
.cycle-btn.active{background:var(--primary);color:white;box-shadow:0 2px 10px rgba(102,126,234,.35)}
.save-badge{background:rgba(255,255,255,.25);border-radius:50px;padding:2px 8px;font-size:.7rem}

/* Résumé plan */
.order-card{background:var(--card);border:2px solid var(--border);border-radius:20px;padding:22px;margin-bottom:22px;position:relative;overflow:hidden}
.order-card::before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:<?php echo $plan['color']; ?>}
.order-head{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px}
.plan-badge{display:inline-flex;align-items:center;gap:8px;font-size:1.2rem;font-weight:900;color:var(--txt)}
.price-big{text-align:right}
.price-big .num{font-size:2.2rem;font-weight:900;color:var(--primary);line-height:1}
.price-big .per{font-size:.78rem;color:var(--txt4);margin-top:2px}
.economy-tag{background:#d1fae5;color:#059669;border-radius:50px;padding:3px 10px;font-size:.72rem;font-weight:800;display:inline-block;margin-bottom:12px}
.feats{list-style:none;display:flex;flex-direction:column;gap:7px;border-top:1px solid var(--border);padding-top:14px}
.feats li{display:flex;align-items:center;gap:8px;font-size:.85rem;color:var(--txt3)}
.feats li i{color:#10B981;font-size:.72rem;flex-shrink:0}

/* Opérateurs */
.ops-title{font-size:.75rem;font-weight:800;color:var(--txt4);text-transform:uppercase;letter-spacing:.08em;margin-bottom:12px;display:flex;align-items:center;gap:6px}
.ops-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:22px}
.op-card{border:2px solid var(--border);border-radius:16px;padding:18px 10px;text-align:center;cursor:pointer;transition:.25s;background:var(--bg);position:relative}
.op-card:hover{border-color:var(--primary);transform:translateY(-3px);box-shadow:0 8px 24px rgba(0,0,0,.12)}
.op-card.selected{border-color:var(--primary);background:var(--primary-bg)}
.op-card.selected::after{content:'✓';position:absolute;top:8px;right:10px;color:var(--primary);font-weight:900;font-size:.8rem}
.op-logo{font-size:2rem;margin-bottom:8px}
.op-name{font-size:.82rem;font-weight:800;color:var(--txt)}
.op-label{font-size:.7rem;color:var(--txt4);margin-top:2px}
.op-badge-new{position:absolute;top:-6px;left:50%;transform:translateX(-50%);background:#dc2626;color:white;border-radius:50px;padding:2px 8px;font-size:.62rem;font-weight:800;white-space:nowrap}

/* Bouton paiement */
.btn-pay{width:100%;padding:16px;background:linear-gradient(135deg,#f4b740,#e89c10);color:#1a1a1a;border:none;border-radius:14px;font-size:1rem;font-weight:900;cursor:pointer;transition:.25s;display:flex;align-items:center;justify-content:center;gap:10px;margin-top:16px;box-shadow:0 4px 16px rgba(244,183,64,.3)}
.btn-pay:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(244,183,64,.45)}
.btn-pay:disabled{opacity:.5;cursor:not-allowed;transform:none;box-shadow:none}
.btn-pay i{font-size:1.1rem}

/* Garantie */
.guarantee{display:flex;gap:16px;margin-top:18px;flex-wrap:wrap;justify-content:center}
.g-item{display:flex;align-items:center;gap:5px;font-size:.74rem;color:var(--txt4)}
.g-item i{color:var(--primary)}

@media(max-width:500px){
    .ops-grid{grid-template-columns:1fr 1fr 1fr}
    .op-logo{font-size:1.5rem}
    .op-name{font-size:.72rem}
}
</style>

<div class="sub-wrap">
    <a href="index.php#tarifs" class="sub-back"><i class="fas fa-arrow-left"></i> Changer de formule</a>

    <!-- Étapes -->
    <div class="steps">
        <div class="step done"><span class="snum">①</span>Formule</div>
        <div class="step active"><span class="snum">②</span>Paiement</div>
        <div class="step"><span class="snum">③</span>Confirmation</div>
    </div>

    <!-- Toggle mensuel / annuel -->
    <div class="cycle-toggle">
        <button class="cycle-btn <?php echo $cycle==='monthly'?'active':''; ?>" onclick="setCycle('monthly')">
            <i class="fas fa-calendar"></i> Mensuel
        </button>
        <button class="cycle-btn <?php echo $cycle==='yearly'?'active':''; ?>" onclick="setCycle('yearly')">
            <i class="fas fa-calendar-alt"></i> Annuel
            <span class="save-badge" style="background:<?php echo $cycle==='yearly'?'rgba(255,255,255,.25)':'#d1fae5'; ?>;color:<?php echo $cycle==='yearly'?'white':'#059669'; ?>">
                -<?php echo $plan['saving']; ?>%
            </span>
        </button>
    </div>

    <!-- Résumé commande -->
    <div class="order-card">
        <div class="order-head">
            <div class="plan-badge"><?php echo $plan['emoji']; ?> <?php echo $plan['name']; ?></div>
            <div class="price-big">
                <div class="num"><?php echo number_format($amount,0,'', ' '); ?></div>
                <div class="per">FCFA / <?php echo $cycle==='yearly'?'an':'mois'; ?></div>
            </div>
        </div>
        <?php if($cycle==='yearly'): ?>
        <div class="economy-tag">
            🎉 Tu économises <?php echo number_format($plan['month']*12 - $plan['year'],0,'', ' '); ?> FCFA par rapport au mensuel !
        </div>
        <?php endif; ?>
        <ul class="feats">
            <?php foreach($plan['features'] as $f): ?>
            <li><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($f); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- Choisir opérateur -->
    <div class="ops-title"><i class="fas fa-mobile-alt"></i> Moyen de paiement</div>
    <div class="ops-grid">
        <div class="op-card selected" id="op-mtn" onclick="selectOp('mtn')">
            <div class="op-logo">🟡</div>
            <div class="op-name">MTN MoMo</div>
            <div class="op-label">Mobile Money</div>
        </div>
        <div class="op-card" id="op-moov" onclick="selectOp('moov')">
            <div class="op-logo">🔵</div>
            <div class="op-name">Moov Flooz</div>
            <div class="op-label">Flooz</div>
        </div>
        <div class="op-card" id="op-celtis" onclick="selectOp('celtis')">
            <span class="op-badge-new">NOUVEAU</span>
            <div class="op-logo">🇧🇯</div>
            <div class="op-name">Celtis</div>
            <div class="op-label">Réseau SBIN</div>
        </div>
    </div>

    <!-- Bouton payer --> 
    <button class="btn-pay" id="btnPay" onclick="startPayment()">
        <i class="fas fa-lock"></i>
        <span id="btnLabel">Payer avec MTN MoMo — <?php echo number_format($amount,0,'', ' '); ?> FCFA</span>
    </button>

    <div class="guarantee">
        <span class="g-item"><i class="fas fa-shield-alt"></i> Paiement 100% sécurisé</span>
        <span class="g-item"><i class="fas fa-undo"></i> Remboursement sous 7 jours</span>
        <span class="g-item"><i class="fas fa-lock"></i> Sans engagement</span>
    </div>
</div>

<!-- Formulaire caché POST vers API -->
<form id="payForm" method="POST" action="initiate_payment.php" style="display:none">
    <input type="hidden" name="operator" id="fOperator" value="mtn">
    <input type="hidden" name="plan"     value="<?php echo $plan_slug; ?>">
    <input type="hidden" name="cycle"    value="<?php echo $cycle; ?>">
    <input type="hidden" name="amount"   value="<?php echo $amount; ?>">
</form>

<script>
const PLAN   = '<?php echo $plan_slug; ?>';
const CYCLE  = '<?php echo $cycle; ?>';
const AMOUNT = <?php echo $amount; ?>;
const LABELS = {mtn:'MTN MoMo', moov:'Moov Flooz', celtis:'Celtis'};
let   selOp  = 'mtn';

function selectOp(op) {
    selOp = op;
    document.querySelectorAll('.op-card').forEach(c => c.classList.remove('selected'));
    document.getElementById('op-' + op).classList.add('selected');
    document.getElementById('fOperator').value = op;
    document.getElementById('btnLabel').textContent =
        'Payer avec ' + LABELS[op] + ' — ' + AMOUNT.toLocaleString('fr') + ' FCFA';
}

function setCycle(c) {
    window.location.href = 'subscribe.php?plan=' + PLAN + '&cycle=' + c;
}

function startPayment() {
    const btn = document.getElementById('btnPay');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Redirection en cours...';
    document.getElementById('payForm').submit();
}
</script>
<?php include 'includes/footer.php'; ?>