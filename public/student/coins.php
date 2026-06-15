<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id'])||$_SESSION['user_role']==='parent'){header('Location: ../login.php');exit();}
$uid=$_SESSION['user_id'];

// Traitement demande de retrait
$msg=''; $msgType='info';
if ($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['request_withdrawal'])) {
    $amount = intval($_POST['coins_to_withdraw']??0);
    $phone  = trim($_POST['mobile_money_phone']??'');
    $provider = $_POST['provider']??'';
    $user_coins = $pdo->prepare("SELECT coins FROM users WHERE id=?");
    $user_coins->execute([$uid]); $user_coins=$user_coins->fetchColumn();
    if ($amount<100) { $msg="Minimum 100 pièces pour un retrait."; $msgType='error'; }
    elseif ($amount>$user_coins) { $msg="Vous n'avez pas assez de pièces."; $msgType='error'; }
    elseif (!$phone) { $msg="Numéro Mobile Money obligatoire."; $msgType='error'; }
    else {
        $fcfa = $amount * 5; // 1 pièce = 5 FCFA
        try {
            $pdo->prepare("UPDATE users SET coins=coins-? WHERE id=?")->execute([$amount,$uid]);
            $pdo->prepare("INSERT INTO coin_transactions (user_id,amount,reason,description) VALUES (?,-?,'withdrawal','Retrait Mobile Money (".$provider.") — '.$phone)")->execute([$uid,$amount]);
            $msg="✅ Demande de retrait de <strong>$fcfa FCFA</strong> enregistrée. Vous serez contacté sous 24-48h sur le <strong>$phone</strong>.";
            $msgType='success';
        } catch(Exception $e){ $msg="Erreur : ".$e->getMessage(); $msgType='error'; }
    }
}

try {
    $u=$pdo->prepare("SELECT coins,coins_total_earned,quiz_streak FROM users WHERE id=?");
    $u->execute([$uid]); $u=$u->fetch();
    $coins=$u['coins']??0; $totalEarned=$u['coins_total_earned']??0; $streak=$u['quiz_streak']??0;
    $history=$pdo->prepare("SELECT * FROM coin_transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
    $history->execute([$uid]); $history=$history->fetchAll();
} catch(Exception $e){$coins=0;$totalEarned=0;$streak=0;$history=[];}

$fcfa_dispo = $coins * 5;
$can_withdraw = $coins >= 100;

$page_title='Mes pièces — WaveTalk Édu'; $active_page='dashboard'; $depth='../';
include '../includes/navbar.php';
?>
<style>
.coins-header{background:linear-gradient(135deg,#92400E,#d97706,#f59e0b);padding:44px 28px;color:white;position:relative;overflow:hidden}
.coins-header::before{content:'🪙';position:absolute;right:40px;top:50%;transform:translateY(-50%);font-size:8rem;opacity:0.12}
.coins-header h1{color:white;font-size:2rem;margin-bottom:6px}
.coins-header p{color:rgba(255,255,255,0.78)}
.coins-header-inner{max-width:1300px;margin:0 auto;position:relative;z-index:1}

.rate-card{background:var(--card);border:1px solid var(--border);border-radius:var(--r-xl);padding:20px;text-align:center;box-shadow:var(--s-sm)}
.rate-card-ico{font-size:2.2rem;margin-bottom:10px}
.rate-card-val{font-size:1.5rem;font-weight:800;color:var(--primary);font-family:'Playfair Display',serif;margin-bottom:4px}
.rate-card-lbl{font-size:0.78rem;color:var(--txt4);font-weight:700;text-transform:uppercase;letter-spacing:0.06em}

.withdraw-form{background:var(--card);border:1px solid var(--border);border-radius:var(--r-xl);padding:32px;box-shadow:var(--s-sm)}
</style>

<div class="coins-header">
    <div class="coins-header-inner">
        <h1>🪙 Mes pièces d'or</h1>
        <p>Gagnez des pièces en réussissant vos quiz et convertissez-les en argent réel !</p>
    </div>
</div>

<div class="wt-main">

<?php if($msg):?>
<div class="wt-alert wt-alert-<?php echo $msgType;?> wt-fade"><i class="fas fa-<?php echo $msgType==='success'?'check-circle':'exclamation-circle';?>"></i><?php echo $msg;?></div>
<?php endif;?>

<!-- Stats pièces -->
<div class="wt-grid-4 wt-fade" style="margin-bottom:28px">
    <div class="rate-card">
        <div class="rate-card-ico">🪙</div>
        <div class="rate-card-val"><?php echo number_format($coins);?></div>
        <div class="rate-card-lbl">Pièces disponibles</div>
    </div>
    <div class="rate-card">
        <div class="rate-card-ico">💰</div>
        <div class="rate-card-val"><?php echo number_format($fcfa_dispo);?> FCFA</div>
        <div class="rate-card-lbl">Valeur actuelle</div>
    </div>
    <div class="rate-card">
        <div class="rate-card-ico">📈</div>
        <div class="rate-card-val"><?php echo number_format($totalEarned);?></div>
        <div class="rate-card-lbl">Total gagné (historique)</div>
    </div>
    <div class="rate-card">
        <div class="rate-card-ico">🔥</div>
        <div class="rate-card-val"><?php echo $streak;?></div>
        <div class="rate-card-lbl">Série actuelle</div>
    </div>
</div>

<div class="wt-grid-2" style="align-items:start;gap:24px">

<!-- Tableau de taux de conversion -->
<div>
    <div class="wt-card wt-fade" style="margin-bottom:20px">
        <div class="wt-card-header"><span class="wt-card-title">💱 Taux de conversion</span></div>
        <div class="wt-card-body" style="padding:0">
            <?php foreach([
                ['100 🪙',   '500 FCFA',  'Seuil minimum de retrait'],
                ['200 🪙',   '1 000 FCFA',''],
                ['500 🪙',   '2 500 FCFA',''],
                ['1 000 🪙', '5 000 FCFA',''],
                ['2 000 🪙', '10 000 FCFA','Bonus fidélité : +500 FCFA'],
            ] as $r):?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:13px 20px;border-bottom:1px solid var(--border)">
                <span style="font-weight:800;color:var(--txt);font-size:0.95rem"><?php echo $r[0];?></span>
                <span style="font-weight:800;color:var(--green);font-size:0.95rem"><?php echo $r[1];?></span>
                <?php if($r[2]):?><span class="wt-badge wt-badge-gold"><?php echo $r[2];?></span><?php endif;?>
            </div>
            <?php endforeach;?>
        </div>
    </div>

    <div class="wt-card wt-fade-1">
        <div class="wt-card-header"><span class="wt-card-title">📋 Comment gagner des pièces</span></div>
        <div class="wt-card-body" style="padding:0">
            <?php foreach([
                ['✅','Quiz réussi (≥70%)','+10 🪙'],
                ['⭐','Score parfait (100%)','+25 🪙'],
                ['🔥','Série de 3 quiz d\'affilée','+15 🪙 bonus'],
                ['🔥🔥','Série de 7 quiz d\'affilée','+40 🪙 bonus'],
                ['📅','Connexion quotidienne','+2 🪙'],
                ['🎓','Premier cours terminé','+50 🪙'],
                ['🏆','Certification obtenue','+100 🪙'],
            ] as $r):?>
            <div style="display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid var(--border)">
                <span style="font-size:1.2rem;width:28px;text-align:center"><?php echo $r[0];?></span>
                <span style="flex:1;font-size:0.875rem;color:var(--txt2)"><?php echo $r[1];?></span>
                <span class="wt-badge wt-badge-gold"><?php echo $r[2];?></span>
            </div>
            <?php endforeach;?>
        </div>
    </div>
</div>

<!-- Formulaire de retrait + historique -->
<div>
    <!-- FORMULAIRE RETRAIT -->
    <div class="withdraw-form wt-fade" style="margin-bottom:20px">
        <h3 style="margin-bottom:18px;display:flex;align-items:center;gap:10px">
            <span style="width:38px;height:38px;border-radius:50%;background:var(--green-bg);display:flex;align-items:center;justify-content:center;font-size:1.1rem">💸</span>
            Demander un retrait
        </h3>

        <?php if(!$can_withdraw):?>
        <div class="wt-alert wt-alert-info">
            <i class="fas fa-info-circle"></i>
            Il vous faut au moins <strong>100 pièces</strong> pour retirer. Vous en avez <strong><?php echo $coins;?></strong>.
            <br>Plus que <strong><?php echo 100-$coins;?> pièces</strong> à gagner !
        </div>
        <?php else:?>
        <form method="POST">
            <div class="wt-form-group">
                <label class="wt-form-label">Nombre de pièces à convertir</label>
                <input type="number" name="coins_to_withdraw" class="wt-form-control" min="100" max="<?php echo $coins;?>" step="100" value="100" required>
                <p style="font-size:0.78rem;color:var(--txt4);margin-top:4px">1 pièce = 5 FCFA · Minimum 100 pièces</p>
            </div>
            <div class="wt-form-group">
                <label class="wt-form-label">Opérateur Mobile Money</label>
                <select name="provider" class="wt-form-control" required>
                    <option value="">— Choisir —</option>
                    <option>MTN Mobile Money</option>
                    <option>Moov Money</option>
                    <option>Wave</option>
                </select>
            </div>
            <div class="wt-form-group">
                <label class="wt-form-label">Numéro Mobile Money *</label>
                <input type="tel" name="mobile_money_phone" class="wt-form-control" placeholder="Ex: 97000000" required>
            </div>
            <button type="submit" name="request_withdrawal" class="wt-btn wt-btn-green wt-btn-lg" style="width:100%;justify-content:center">
                <i class="fas fa-paper-plane"></i> Demander le retrait
            </button>
        </form>
        <?php endif;?>

        <div style="margin-top:16px;background:var(--accent-bg);border-radius:var(--r);padding:12px 14px;font-size:0.78rem;color:var(--txt3);line-height:1.7">
            <strong style="color:var(--accent-dark)">⚠️ Anti-fraude :</strong> Les retraits sont vérifiés manuellement dans un délai de 24-48h. Tout comportement suspect (partage de compte, multi-comptes, robots) entraîne l'annulation du retrait et la suspension définitive du compte.
        </div>
    </div>

    <!-- Historique transactions -->
    <div class="wt-card wt-fade-1">
        <div class="wt-card-header"><span class="wt-card-title">📜 Historique des pièces</span></div>
        <div class="wt-card-body" style="padding:0">
            <?php if(empty($history)):?>
            <div class="wt-empty" style="padding:32px"><div class="wt-empty-icon">🪙</div><h3>Aucune transaction</h3></div>
            <?php else: foreach($history as $t):
                $pos=$t['amount']>0;
            ?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 20px;border-bottom:1px solid var(--border)">
                <div>
                    <div style="font-size:0.875rem;font-weight:700;color:var(--txt)"><?php echo htmlspecialchars($t['description']??$t['reason']);?></div>
                    <div style="font-size:0.75rem;color:var(--txt4)"><?php echo date('d/m/Y H:i',strtotime($t['created_at']));?></div>
                </div>
                <span style="font-weight:800;font-size:1rem;color:<?php echo $pos?'var(--green)':'var(--red)';?>">
                    <?php echo $pos?'+':'-';?><?php echo abs($t['amount']);?> 🪙
                </span>
            </div>
            <?php endforeach; endif;?>
        </div>
    </div>
</div>

</div>
</div>
<?php include '../includes/footer.php';?>
