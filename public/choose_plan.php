<?php
// public/choose_plan.php — Choix du plan après inscription
require_once 'private/db_connection.php';

// Doit être connecté (juste après inscription)
if (!isset($_SESSION['user_id'])) {
    header('Location: register.php'); exit;
}

// Si déjà abonné → dashboard
try {
    $s = $pdo->prepare("SELECT plan_slug, plan_expires FROM users WHERE id=?");
    $s->execute([$_SESSION['user_id']]);
    $u = $s->fetch();
    $has_plan = !empty($u['plan_slug']) && $u['plan_slug'] !== 'free' && $u['plan_slug'] !== null
                && (!empty($u['plan_expires']) && strtotime($u['plan_expires']) > time());
    if ($has_plan) { header('Location: student/dashboard.php'); exit; }
} catch(Exception $e){}

$fname = explode(' ', $_SESSION['user_name'] ?? '')[0];

$page_title  = 'Choisir votre abonnement — Klaskado';
$active_page = '';
$depth       = '';
include 'includes/navbar.php';
?>
<style>
/* ── Wrapper ── */
.cp-wrap{max-width:960px;margin:0 auto;padding:40px 20px 80px}

/* ── Hero ── */
.cp-hero{text-align:center;margin-bottom:40px}
.cp-hero .wave{font-size:2.8rem;margin-bottom:14px;display:block}
.cp-hero h1{font-size:2rem;font-weight:900;color:var(--txt);margin-bottom:10px;line-height:1.25}
.cp-hero h1 span{color:var(--primary)}
.cp-hero p{color:var(--txt3);font-size:1rem;max-width:480px;margin:0 auto;line-height:1.7}

/* ── Toggle mensuel/annuel ── */
.cycle-wrap{display:flex;justify-content:center;margin-bottom:36px}
.cycle-toggle{display:flex;background:var(--card);border:1.5px solid var(--border);border-radius:50px;padding:4px;gap:0}
.cycle-btn{padding:10px 28px;border-radius:50px;border:none;cursor:pointer;font-weight:700;font-size:.9rem;transition:.2s;background:transparent;color:var(--txt4);display:flex;align-items:center;gap:8px}
.cycle-btn.active{background:var(--primary);color:white;box-shadow:0 2px 12px rgba(102,126,234,.35)}
.eco-tag{background:#d1fae5;color:#059669;border-radius:50px;padding:2px 9px;font-size:.72rem;font-weight:800}
.cycle-btn.active .eco-tag{background:rgba(255,255,255,.25);color:white}

/* ── Grille plans ── */
.plans-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;align-items:start}
@media(max-width:768px){.plans-grid{grid-template-columns:1fr;max-width:400px;margin:0 auto}}

/* ── Card plan ── */
.plan-card{background:var(--card);border:2px solid var(--border);border-radius:24px;padding:28px;transition:.3s;position:relative;overflow:hidden}
.plan-card:hover{transform:translateY(-4px);box-shadow:0 16px 40px rgba(0,0,0,.15)}
.plan-card.popular{border-color:var(--primary);box-shadow:0 0 0 4px var(--primary-bg)}
.pop-label{position:absolute;top:-1px;left:50%;transform:translateX(-50%);background:var(--primary);color:white;padding:4px 18px;border-radius:0 0 14px 14px;font-size:.72rem;font-weight:800;white-space:nowrap}

/* En-tête card */
.plan-icon{font-size:2.2rem;margin-bottom:10px}
.plan-name{font-size:1.3rem;font-weight:900;color:var(--txt);margin-bottom:4px}
.plan-desc{font-size:.82rem;color:var(--txt4);margin-bottom:20px;line-height:1.5}

/* Prix */
.plan-price{margin-bottom:20px}
.plan-price .amount{font-size:2.6rem;font-weight:900;color:var(--txt);line-height:1}
.plan-price .amount.free{color:var(--primary)}
.plan-price .per{font-size:.82rem;color:var(--txt4);margin-top:4px}
.plan-price .yearly-equiv{font-size:.78rem;color:var(--txt4);margin-top:2px}
.plan-price .strike{text-decoration:line-through;color:var(--txt4);font-size:.9rem;margin-right:4px}
.saving-pill{background:#d1fae5;color:#059669;border-radius:50px;padding:2px 9px;font-size:.72rem;font-weight:800;margin-left:6px}

/* Features */
.plan-feats{list-style:none;display:flex;flex-direction:column;gap:9px;margin-bottom:24px;border-top:1px solid var(--border);padding-top:18px}
.plan-feats li{display:flex;align-items:flex-start;gap:9px;font-size:.85rem;color:var(--txt3);line-height:1.4}
.plan-feats li i{color:#10B981;font-size:.75rem;flex-shrink:0;margin-top:3px}
.plan-feats li.no i{color:#EF4444}
.plan-feats li.no{color:var(--txt4)}

/* Bouton CTA */
.plan-btn{display:block;text-align:center;padding:14px;border-radius:14px;font-weight:800;font-size:.95rem;text-decoration:none;transition:.25s;cursor:pointer;border:none;width:100%}
.plan-btn-primary{background:linear-gradient(135deg,#f4b740,#e89c10);color:#1a1a1a;box-shadow:0 4px 16px rgba(244,183,64,.3)}
.plan-btn-primary:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(244,183,64,.45);color:#1a1a1a}
.plan-btn-outline{background:transparent;color:var(--primary);border:2px solid var(--border)}
.plan-btn-outline:hover{border-color:var(--primary);background:var(--primary-bg)}
.plan-btn-free{background:var(--bg);color:var(--txt4);border:1.5px solid var(--border)}
.plan-btn-free:hover{background:var(--border)}

/* Badge "Recommandé" */
.recommended-wrap{text-align:center;margin-bottom:8px;min-height:20px}
.recommended-tag{background:linear-gradient(135deg,#f4b740,#e89c10);color:#1a1a1a;border-radius:50px;padding:4px 14px;font-size:.72rem;font-weight:800;display:inline-block}

/* Info accès limité */
.free-warning{background:#fef3c7;border:1.5px solid #f59e0b;border-radius:12px;padding:12px 14px;font-size:.78rem;color:#92400e;margin-top:12px;line-height:1.6;text-align:center}

/* Skip link */
.skip-wrap{text-align:center;margin-top:24px}
.skip-link{font-size:.82rem;color:var(--txt4);text-decoration:none;padding:6px 16px;border-radius:50px;border:1px solid var(--border);transition:.2s}
.skip-link:hover{color:var(--txt);border-color:var(--txt4)}
</style>

<div class="cp-wrap">

    <!-- Hero -->
    <div class="cp-hero">
        <span class="wave">👋</span>
        <h1>Bienvenue <?php echo htmlspecialchars($fname); ?> !<br>Choisis ton <span>abonnement</span></h1>
        <p>Accède aux vidéos de cours conformes au programme béninois MEMP, gagne des pièces d'or et réussis tes examens.</p>
    </div>

    <!-- Toggle cycle -->
    <div class="cycle-wrap">
        <div class="cycle-toggle">
            <button class="cycle-btn active" id="btnMonthly" onclick="setCycle('monthly')">
                <i class="fas fa-calendar"></i> Mensuel
            </button>
            <button class="cycle-btn" id="btnYearly" onclick="setCycle('yearly')">
                <i class="fas fa-calendar-alt"></i> Annuel
                <span class="eco-tag">Économise 20%</span>
            </button>
        </div>
    </div>

    <!-- Grille des plans -->
    <div class="plans-grid">

        <!-- ── Plan DÉCOUVERTE (gratuit limité) ── -->
        <div class="plan-card">
            <div class="recommended-wrap"></div>
            <div class="plan-icon">🔓</div>
            <div class="plan-name">Découverte</div>
            <div class="plan-desc">Pour essayer la plateforme</div>
            <div class="plan-price">
                <div class="amount free">0</div>
                <div class="per">FCFA / toujours gratuit</div>
            </div>
            <ul class="plan-feats">
                <li><i class="fas fa-check-circle"></i> <span><strong>5 vidéos</strong> par mois seulement</span></li>
                <li><i class="fas fa-check-circle"></i> <span>Quiz limités</span></li>
                <li class="no"><i class="fas fa-times-circle"></i> <span>Pas de pièces d'or</span></li>
                <li class="no"><i class="fas fa-times-circle"></i> <span>Pas de certificats</span></li>
                <li class="no"><i class="fas fa-times-circle"></i> <span>Pas de mode hors-ligne</span></li>
            </ul>
            <a href="student/dashboard.php?plan=free" class="plan-btn plan-btn-free" onclick="chooseFree()">
                Commencer gratuitement
            </a>
            <div class="free-warning">
                ⚠️ Accès très limité — tu ne pourras voir que 5 vidéos ce mois-ci
            </div>
        </div>

        <!-- ── Plan ÉLÈVE ── -->
        <div class="plan-card popular" id="cardEleve">
            <div class="pop-label">👑 Populaire</div>
            <div class="recommended-wrap">
                <span class="recommended-tag">✨ Recommandé pour toi</span>
            </div>
            <div class="plan-icon">🎓</div>
            <div class="plan-name">Élève</div>
            <div class="plan-desc">Tout ce qu'il faut pour réussir</div>
            <div class="plan-price">
                <div class="amount" id="priceEleve">1 500</div>
                <div class="per" id="perEleve">FCFA / mois</div>
                <div class="yearly-equiv" id="equivEleve" style="display:none"></div>
            </div>
            <ul class="plan-feats">
                <li><i class="fas fa-check-circle"></i> <span><strong>Vidéos illimitées</strong> — tous sujets</span></li>
                <li><i class="fas fa-check-circle"></i> <span>Quiz + badges + <strong>🪙 pièces d'or</strong></span></li>
                <li><i class="fas fa-check-circle"></i> <span>Certificats de réussite</span></li>
                <li><i class="fas fa-check-circle"></i> <span>Mode hors-ligne</span></li>
                <li><i class="fas fa-check-circle"></i> <span>Sans publicité</span></li>
                <li><i class="fas fa-check-circle"></i> <span>Assistance prioritaire</span></li>
            </ul>
            <a href="subscribe.php?plan=eleve&cycle=monthly" class="plan-btn plan-btn-primary" id="btnEleve">
                <i class="fas fa-bolt"></i> Choisir ce plan
            </a>
        </div>

        <!-- ── Plan FAMILLE ── -->
        <div class="plan-card" id="cardFamille">
            <div class="recommended-wrap"></div>
            <div class="plan-icon">👨‍👩‍👧‍👦</div>
            <div class="plan-name">Famille</div>
            <div class="plan-desc">Pour plusieurs enfants</div>
            <div class="plan-price">
                <div class="amount" id="priceFamille">3 500</div>
                <div class="per" id="perFamille">FCFA / mois</div>
                <div class="yearly-equiv" id="equivFamille" style="display:none"></div>
            </div>
            <ul class="plan-feats">
                <li><i class="fas fa-check-circle"></i> <span><strong>3 profils enfants</strong></span></li>
                <li><i class="fas fa-check-circle"></i> <span>Rapports parentaux détaillés</span></li>
                <li><i class="fas fa-check-circle"></i> <span>Tout de l'offre Élève</span></li>
                <li><i class="fas fa-check-circle"></i> <span>Économie de <strong>20%</strong> vs 3 abonnements</span></li>
                <li><i class="fas fa-check-circle"></i> <span>1 seul paiement pour toute la famille</span></li>
            </ul>
            <a href="subscribe.php?plan=famille&cycle=monthly" class="plan-btn plan-btn-outline" id="btnFamille">
                Choisir Famille
            </a>
        </div>

    </div>

    <!-- Lien skip (discret) -->
    <div class="skip-wrap">
        <a href="student/dashboard.php" class="skip-link" onclick="return confirm('Tu auras accès à seulement 5 vidéos par mois. Continuer quand même ?')">
            Continuer avec l'accès gratuit limité →
        </a>
    </div>

</div>

<script>
let currentCycle = 'monthly';

const prices = {
    monthly: { eleve: '1 500', famille: '3 500', eleveHref: 'subscribe.php?plan=eleve&cycle=monthly', familleHref: 'subscribe.php?plan=famille&cycle=monthly' },
    yearly:  { eleve: '15 000', famille: '33 600', eleveHref: 'subscribe.php?plan=eleve&cycle=yearly',  familleHref: 'subscribe.php?plan=famille&cycle=yearly' }
};

function setCycle(c) {
    currentCycle = c;
    document.getElementById('btnMonthly').classList.toggle('active', c === 'monthly');
    document.getElementById('btnYearly').classList.toggle('active',  c === 'yearly');

    const p = prices[c];

    // Élève
    document.getElementById('priceEleve').textContent = p.eleve;
    document.getElementById('perEleve').textContent   = c === 'yearly' ? 'FCFA / an (1 250 FCFA/mois)' : 'FCFA / mois';
    document.getElementById('btnEleve').href          = p.eleveHref;

    // Famille
    document.getElementById('priceFamille').textContent = p.famille;
    document.getElementById('perFamille').textContent   = c === 'yearly' ? 'FCFA / an (2 800 FCFA/mois)' : 'FCFA / mois';
    document.getElementById('btnFamille').href          = p.familleHref;

    // Badge économie
    const pill = document.querySelector('.eco-tag');
    if (c === 'yearly') {
        pill.textContent = '✓ Économie activée !';
    } else {
        pill.textContent = 'Économise 20%';
    }
}

function chooseFree() {
    // Enregistrer plan free en session côté serveur
    fetch('api/set_free_plan.php', { method: 'POST' }).catch(() => {});
}
</script>
<?php include 'includes/footer.php'; ?>