
<?php
// public/paywall.php — Mur affiché quand quota gratuit dépassé
require_once 'private/db_connection.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$fname = explode(' ', $_SESSION['user_name'] ?? 'là')[0];
$page_title = 'Passe au Premium — Klaskado';
$active_page = ''; $depth = '';
include 'includes/navbar.php';
?>
<style>
.pw-wrap{max-width:580px;margin:60px auto;padding:0 20px 80px;text-align:center}
.pw-icon{font-size:5rem;margin-bottom:16px;display:block}
.pw-title{font-size:1.8rem;font-weight:900;color:var(--txt);margin-bottom:10px;line-height:1.3}
.pw-sub{color:var(--txt3);font-size:.95rem;line-height:1.7;margin-bottom:32px}
.pw-cards{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:28px}
.pw-card{background:var(--card);border:2px solid var(--border);border-radius:18px;padding:20px;text-align:left;position:relative;overflow:hidden;transition:.25s}
.pw-card:hover{transform:translateY(-3px);box-shadow:0 12px 32px rgba(0,0,0,.12)}
.pw-card.hot{border-color:var(--primary)}
.pw-card.hot::after{content:'⭐ Populaire';position:absolute;top:10px;right:10px;background:var(--primary);color:white;border-radius:50px;padding:2px 10px;font-size:.65rem;font-weight:800}
.pw-card-name{font-size:1.05rem;font-weight:900;color:var(--txt);margin-bottom:4px}
.pw-card-price{font-size:1.7rem;font-weight:900;color:var(--primary);line-height:1}
.pw-card-per{font-size:.75rem;color:var(--txt4);margin-bottom:12px}
.pw-feats{list-style:none;display:flex;flex-direction:column;gap:6px}
.pw-feats li{font-size:.78rem;color:var(--txt3);display:flex;align-items:center;gap:6px}
.pw-feats li i{color:#10B981;font-size:.65rem;flex-shrink:0}
.btn-pw{display:block;text-align:center;padding:15px;border-radius:14px;font-weight:800;font-size:1rem;text-decoration:none;background:linear-gradient(135deg,#f4b740,#e89c10);color:#1a1a1a;box-shadow:0 4px 18px rgba(244,183,64,.35);transition:.25s;margin-bottom:14px}
.btn-pw:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(244,183,64,.5);color:#1a1a1a}
.btn-back{font-size:.82rem;color:var(--txt4);text-decoration:none}
.btn-back:hover{color:var(--txt)}
.quota-bar{background:var(--bg);border:1.5px solid var(--border);border-radius:14px;padding:16px;margin-bottom:28px}
.quota-bar .label{font-size:.78rem;color:var(--txt4);margin-bottom:8px;display:flex;justify-content:space-between}
.quota-track{background:var(--border);border-radius:10px;height:8px;overflow:hidden}
.quota-fill{height:100%;border-radius:10px;background:linear-gradient(90deg,#10B981,#EF4444);width:100%}
@media(max-width:480px){.pw-cards{grid-template-columns:1fr}}
</style>

<div class="pw-wrap">
    <span class="pw-icon">🔒</span>
    <h1 class="pw-title">Tu as utilisé tes 5 vidéos gratuites, <?php echo htmlspecialchars($fname); ?> !</h1>
    <p class="pw-sub">
        Le plan gratuit te donne accès à <strong>5 vidéos par mois</strong>.<br>
        Passe au Premium pour accéder à <strong>tous les cours illimités</strong>, gagner des <strong>🪙 pièces d'or</strong> et obtenir tes <strong>certificats</strong> !
    </p>

    <!-- Barre quota plein -->
    <div class="quota-bar">
        <div class="label">
            <span>📹 Vidéos ce mois</span>
            <span style="color:#EF4444;font-weight:800">5/5 atteint</span>
        </div>
        <div class="quota-track"><div class="quota-fill"></div></div>
    </div>

    <!-- Cards plans -->
    <div class="pw-cards">
        <div class="pw-card hot">
            <div class="pw-card-name">🎓 Élève</div>
            <div class="pw-card-price">1 500</div>
            <div class="pw-card-per">FCFA / mois</div>
            <ul class="pw-feats">
                <li><i class="fas fa-check-circle"></i> Vidéos illimitées</li>
                <li><i class="fas fa-check-circle"></i> Quiz + 🪙 pièces d'or</li>
                <li><i class="fas fa-check-circle"></i> Certificats</li>
                <li><i class="fas fa-check-circle"></i> Mode hors-ligne</li>
            </ul>
        </div>
        <div class="pw-card">
            <div class="pw-card-name">👨‍👩‍👧‍👦 Famille</div>
            <div class="pw-card-price">3 500</div>
            <div class="pw-card-per">FCFA / mois</div>
            <ul class="pw-feats">
                <li><i class="fas fa-check-circle"></i> 3 profils enfants</li>
                <li><i class="fas fa-check-circle"></i> Rapports parentaux</li>
                <li><i class="fas fa-check-circle"></i> Tout de l'offre Élève</li>
                <li><i class="fas fa-check-circle"></i> Économie 20%</li>
            </ul>
        </div>
    </div>

    <a href="choose_plan.php" class="btn-pw">
        <i class="fas fa-bolt"></i> Débloquer l'accès illimité maintenant
    </a>
    <a href="student/dashboard.php" class="btn-back">← Retour au tableau de bord</a>
</div>
<?php include 'includes/footer.php'; ?>