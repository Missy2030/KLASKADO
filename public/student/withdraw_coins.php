<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id'])||$_SESSION['user_role']==='parent'){header('Location: ../login.php');exit();}
$uid=$_SESSION['user_id'];

// Taux de conversion : 1 pièce = 5 FCFA, minimum 500 pièces = 2 500 FCFA
define('COIN_RATE', 5);     // FCFA par pièce
define('MIN_COINS', 500);   // minimum pour retirer

$error=''; $success='';

try {
    $u=$pdo->prepare("SELECT first_name,last_name,coins FROM users WHERE id=?"); $u->execute([$uid]); $user=$u->fetch();
    $coins = intval($user['coins']??0);

    // Historique retraits
    $stmt=$pdo->prepare("SELECT * FROM coin_withdrawals WHERE user_id=? ORDER BY requested_at DESC LIMIT 10");
    $stmt->execute([$uid]); $withdrawals=$stmt->fetchAll();
} catch(Exception $e){ $user=[]; $coins=0; $withdrawals=[]; }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $coins_req = intval($_POST['coins_amount']??0);
    $mobile    = trim($_POST['mobile_number']??'');
    $operator  = $_POST['operator']??'';

    if ($coins_req < MIN_COINS) $error="Minimum ".MIN_COINS." pièces pour effectuer un retrait.";
    elseif ($coins_req > $coins) $error="Vous n'avez pas suffisamment de pièces.";
    elseif (strlen($mobile) < 8) $error="Numéro de téléphone invalide.";
    elseif (!in_array($operator,['MTN','Moov','Wave'])) $error="Opérateur invalide.";
    else {
        try {
            $fcfa = $coins_req * COIN_RATE;
            $pdo->prepare("INSERT INTO coin_withdrawals (user_id,coins_spent,amount_fcfa,mobile_number,operator,status) VALUES (?,?,?,?,?,'pending')")
                ->execute([$uid,$coins_req,$fcfa,$mobile,$operator]);
            $pdo->prepare("UPDATE users SET coins=coins-? WHERE id=?")->execute([$coins_req,$uid]);
            $pdo->prepare("INSERT INTO coin_transactions (user_id,amount,reason,description) VALUES (?,-?,?,?)")
                ->execute([$uid,-$coins_req,'withdrawal','Retrait Mobile Money — '.$operator.' '.$mobile]);
            $coins -= $coins_req;
            $success = "Demande de retrait de <strong>".number_format($fcfa)." FCFA</strong> enregistrée ! Traitement sous 24-48h.";
        } catch(Exception $e){ $error="Erreur : ".$e->getMessage(); }
    }
}

$page_title='Convertir mes pièces — WaveTalk Édu'; $active_page='dashboard'; $depth='../';
include '../includes/navbar.php';
?>
<style>
.wh{background:linear-gradient(135deg,#78350F,#92400E,#D97706);padding:44px 28px;color:white;position:relative;overflow:hidden}
.wh::before{content:'';position:absolute;top:-60px;right:-60px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,0.08)}
.wh-in{max-width:900px;margin:0 auto;position:relative;z-index:1}
.wh h1{color:white;margin-bottom:6px}
.wh p{color:rgba(255,255,255,0.75)}

.rate-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:28px}
.rate-card{background:var(--card);border:1px solid var(--border);border-radius:var(--r-xl);padding:20px;text-align:center;cursor:pointer;transition:all var(--t)}
.rate-card:hover{border-color:var(--accent);box-shadow:var(--accent-glow);transform:translateY(-3px)}
.rate-card.selected{border-color:var(--accent);background:var(--accent-bg);box-shadow:var(--accent-glow)}
.rate-coins{font-size:1.4rem;font-weight:800;color:var(--txt);font-family:'Playfair Display',serif}
.rate-fcfa{font-size:0.85rem;color:var(--green);font-weight:700;margin:4px 0}
.rate-label{font-size:0.75rem;color:var(--txt4);font-weight:700}

.status-pending{background:var(--accent-bg);color:var(--accent-dark)}
.status-approved{background:var(--green-bg);color:var(--green)}
.status-paid{background:var(--primary-bg);color:var(--primary)}
.status-rejected{background:var(--red-bg);color:var(--red)}

@media(max-width:600px){.rate-cards{grid-template-columns:1fr 1fr}}
</style>

<div class="wh">
<div class="wh-in wt-fade">
    <h1>🪙 Convertir mes pièces en argent</h1>
    <p>Vos efforts en cours méritent une vraie récompense — recevez votre argent via Mobile Money</p>
    <div style="display:flex;gap:20px;margin-top:20px;flex-wrap:wrap">
        <div style="background:rgba(255,255,255,0.15);border-radius:var(--r-xl);padding:14px 22px;text-align:center">
            <div style="font-size:2rem;font-weight:800;font-family:'Playfair Display',serif">🪙 <?php echo number_format($coins);?></div>
            <div style="font-size:0.72rem;opacity:.7;font-weight:700;text-transform:uppercase;letter-spacing:.08em">Pièces disponibles</div>
        </div>
        <div style="background:rgba(255,255,255,0.15);border-radius:var(--r-xl);padding:14px 22px;text-align:center">
            <div style="font-size:2rem;font-weight:800;font-family:'Playfair Display',serif"><?php echo number_format($coins*COIN_RATE);?> FCFA</div>
            <div style="font-size:0.72rem;opacity:.7;font-weight:700;text-transform:uppercase;letter-spacing:.08em">Valeur totale</div>
        </div>
    </div>
</div>
</div>

<div class="wt-main" style="max-width:900px">

<?php if($error):?><div class="wt-alert wt-alert-error"><i class="fas fa-exclamation-circle"></i><?php echo $error;?></div><?php endif;?>
<?php if($success):?><div class="wt-alert wt-alert-success"><i class="fas fa-check-circle"></i><?php echo $success;?></div><?php endif;?>

<!-- RÈGLES -->
<div class="wt-card wt-fade" style="margin-bottom:24px;border-left:4px solid var(--accent)">
    <div class="wt-card-body" style="display:flex;gap:16px;align-items:flex-start">
        <div style="font-size:2rem;flex-shrink:0">💡</div>
        <div>
            <h4 style="margin-bottom:10px">Comment ça marche ?</h4>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:0.875rem;color:var(--txt2)">
                <div>📌 <strong>Taux :</strong> 1 🪙 = <?php echo COIN_RATE;?> FCFA</div>
                <div>📌 <strong>Minimum :</strong> <?php echo MIN_COINS;?> pièces (<?php echo number_format(MIN_COINS*COIN_RATE);?> FCFA)</div>
                <div>📌 <strong>Délai :</strong> 24 à 48 heures ouvrables</div>
                <div>📌 <strong>Opérateurs :</strong> MTN, Moov, Wave</div>
            </div>
            <div class="wt-alert wt-alert-warning" style="margin:12px 0 0;font-size:0.82rem">
                <i class="fas fa-shield-alt"></i>
                <strong>Anti-fraude :</strong> Toute tentative de manipulation du système de pièces (partage de compte, bots, multiples connexions) entraîne l'<strong>annulation immédiate</strong> des pièces et la <strong>suspension définitive</strong> du compte.
            </div>
        </div>
    </div>
</div>

<!-- FORMULAIRE RETRAIT -->
<?php if($coins >= MIN_COINS):?>
<div class="wt-card wt-fade-1" style="margin-bottom:24px">
<div class="wt-card-header"><span class="wt-card-title"><i class="fas fa-money-bill-wave" style="color:var(--green)"></i> Demande de retrait</span></div>
<div class="wt-card-body">
<form method="POST">
    <div class="wt-form-group">
        <label class="wt-form-label">Montant à retirer</label>
        <div class="rate-cards">
            <?php foreach([[500,2500],[1000,5000],[2000,10000]] as [$c,$f]):?>
            <?php if($coins>=$c):?>
            <div class="rate-card <?php echo ($_POST['coins_amount']??0)==$c?'selected':'';?>" onclick="document.getElementById('coinsInput').value=<?php echo $c;?>;this.parentNode.querySelectorAll('.rate-card').forEach(e=>e.classList.remove('selected'));this.classList.add('selected')">
                <div class="rate-coins">🪙 <?php echo number_format($c);?></div>
                <div class="rate-fcfa">= <?php echo number_format($f);?> FCFA</div>
                <div class="rate-label">Retrait</div>
            </div>
            <?php endif;?>
            <?php endforeach;?>
        </div>
        <input type="number" name="coins_amount" id="coinsInput" class="wt-form-control" placeholder="Autre montant en pièces (min. <?php echo MIN_COINS;?>)" min="<?php echo MIN_COINS;?>" max="<?php echo $coins;?>" value="<?php echo $_POST['coins_amount']??'';?>">
        <div style="font-size:0.78rem;color:var(--txt4);margin-top:6px">
            ↳ <span id="fcfaCalc">Saisissez un montant pour voir la valeur en FCFA</span>
        </div>
    </div>
    <div class="wt-grid-2" style="gap:14px">
        <div class="wt-form-group" style="margin:0">
            <label class="wt-form-label">Opérateur Mobile Money *</label>
            <select name="operator" class="wt-form-control" required>
                <option value="">— Choisir —</option>
                <option value="MTN" <?php echo ($_POST['operator']??'')==='MTN'?'selected':'';?>>📱 MTN Mobile Money</option>
                <option value="Moov" <?php echo ($_POST['operator']??'')==='Moov'?'selected':'';?>>📱 Moov Money</option>
                <option value="Wave" <?php echo ($_POST['operator']??'')==='Wave'?'selected':'';?>>📱 Wave</option>
            </select>
        </div>
        <div class="wt-form-group" style="margin:0">
            <label class="wt-form-label">Numéro de téléphone *</label>
            <input type="tel" name="mobile_number" class="wt-form-control" placeholder="Ex: 97XXXXXX" value="<?php echo htmlspecialchars($_POST['mobile_number']??'');?>" required>
        </div>
    </div>
    <button type="submit" class="wt-btn wt-btn-accent wt-btn-lg" style="margin-top:8px">
        <i class="fas fa-paper-plane"></i> Soumettre ma demande
    </button>
</form>
</div>
</div>
<?php else:?>
<div class="wt-card wt-fade-1" style="margin-bottom:24px">
<div class="wt-card-body" style="text-align:center;padding:40px">
    <div style="font-size:3rem;margin-bottom:14px">🪙</div>
    <h3 style="margin-bottom:10px">Pas encore assez de pièces</h3>
    <p style="margin-bottom:20px">Il vous faut <strong><?php echo MIN_COINS-$coins;?> pièces de plus</strong> pour faire un retrait (minimum <?php echo MIN_COINS;?> pièces = <?php echo number_format(MIN_COINS*COIN_RATE);?> FCFA).</p>
    <a href="../student/dashboard.php" class="wt-btn wt-btn-primary">Gagner des pièces</a>
</div>
</div>
<?php endif;?>

<!-- HISTORIQUE RETRAITS -->
<?php if(!empty($withdrawals)):?>
<div class="wt-card wt-fade-2">
<div class="wt-card-header"><span class="wt-card-title"><i class="fas fa-history" style="color:var(--primary)"></i> Historique des retraits</span></div>
<div class="wt-card-body" style="padding:0">
<table class="wt-table">
<thead><tr><th>Date</th><th>Pièces</th><th>Montant</th><th>Opérateur</th><th>Statut</th></tr></thead>
<tbody>
<?php foreach($withdrawals as $w):?>
<tr>
    <td><?php echo date('d/m/Y',strtotime($w['requested_at']));?></td>
    <td><strong>🪙 <?php echo number_format($w['coins_spent']);?></strong></td>
    <td><strong><?php echo number_format($w['amount_fcfa']);?> FCFA</strong></td>
    <td><?php echo htmlspecialchars($w['operator']);?> — <?php echo htmlspecialchars($w['mobile_number']);?></td>
    <td><span class="wt-badge status-<?php echo $w['status'];?>"><?php echo ['pending'=>'⏳ En attente','approved'=>'✅ Approuvé','paid'=>'💸 Payé','rejected'=>'❌ Refusé'][$w['status']]??$w['status'];?></span></td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</div>
</div>
<?php endif;?>

</div>
<script>
document.getElementById('coinsInput')?.addEventListener('input', function(){
    const v = parseInt(this.value)||0;
    const el = document.getElementById('fcfaCalc');
    if (el && v>=<?php echo MIN_COINS;?>) el.innerHTML = '💰 Vous recevrez <strong>'+v.toLocaleString()+'×<?php echo COIN_RATE;?> = '+(v*<?php echo COIN_RATE;?>).toLocaleString()+' FCFA</strong>';
    else if(el) el.textContent = 'Minimum <?php echo MIN_COINS;?> pièces requises';
});
</script>
<?php include '../includes/footer.php';?>
