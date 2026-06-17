<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'parent') { header('Location: ../login.php'); exit(); }

$parent_id = $_SESSION['user_id'];

try {
    // Enfants
    $stmt = $pdo->prepare("SELECT u.id,u.first_name,u.last_name,u.grade,u.coins,u.level,u.experience FROM parent_children pc JOIN users u ON pc.student_id=u.id WHERE pc.parent_id=? ORDER BY u.first_name");
    $stmt->execute([$parent_id]); $children=$stmt->fetchAll();

    // Pour chaque enfant : stats + dernière activité
    $childStats = [];
    foreach ($children as $c) {
        $sid = $c['id'];
        $st = $pdo->prepare("SELECT COUNT(DISTINCT up.course_id) as started, COUNT(DISTINCT CASE WHEN up.completed=1 THEN up.course_id END) as completed, ROUND(AVG(up.quiz_score),1) as avg_score, MAX(up.updated_at) as last_active FROM user_progress up WHERE up.user_id=?");
        $st->execute([$sid]); $s=$st->fetch();

        // Jours d'inactivité
        $lastActive = $s['last_active'] ? strtotime($s['last_active']) : 0;
        $inactiveDays = $lastActive ? (int)((time()-$lastActive)/86400) : 999;

        // Cours cette semaine
        $st2 = $pdo->prepare("SELECT COUNT(*) FROM user_progress WHERE user_id=? AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $st2->execute([$sid]); $weekActivity=$st2->fetchColumn();

        $childStats[$sid] = array_merge($s??[], ['inactive_days'=>$inactiveDays,'week_activity'=>$weekActivity]);
    }

    // Alertes non lues
    $alertCount = 0;
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM parent_alerts WHERE parent_id=? AND is_read=0");
        $st->execute([$parent_id]); $alertCount=$st->fetchColumn();
    } catch(Exception $e){}

} catch (Exception $e) { $children=[]; $childStats=[]; $alertCount=0; }

$page_title='Suivi parental — WaveTalk Édu'; $active_page='parent'; $depth='../';
include '../includes/navbar.php';
?>
<style>
.ph{background:var(--g-parent,linear-gradient(135deg,#92400E,#D97706));padding:44px 28px 38px;color:white;position:relative;overflow:hidden}
.ph::before{content:'';position:absolute;top:-60px;right:-60px;width:280px;height:280px;border-radius:50%;background:rgba(255,255,255,0.07)}
.ph-inner{max-width:1300px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px;position:relative;z-index:1}
.ph h1{color:white;margin-bottom:6px;font-size:1.9rem}
.ph p{color:rgba(255,255,255,0.78);margin:0}

.child-card{
    background:var(--card);border:1px solid var(--border);border-radius:var(--r-xl);
    overflow:hidden;box-shadow:var(--s-sm);transition:all var(--t);
}
.child-card:hover{box-shadow:var(--s-hover);transform:translateY(-4px)}
.child-card-header{padding:20px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:14px}
.child-avatar{
    width:52px;height:52px;border-radius:50%;
    background:var(--g-primary);
    display:flex;align-items:center;justify-content:center;
    color:white;font-size:1.3rem;font-weight:800;flex-shrink:0;
}
.child-name{font-size:1.05rem;font-weight:800;color:var(--txt);margin-bottom:3px}
.child-grade{font-size:0.82rem;color:var(--txt4);font-weight:600}

.child-stats{display:grid;grid-template-columns:repeat(2,1fr);gap:1px;background:var(--border)}
.child-stat{background:var(--card);padding:14px 16px;text-align:center}
.child-stat-val{font-size:1.4rem;font-weight:800;color:var(--txt);font-family:'Playfair Display',serif;line-height:1;margin-bottom:3px}
.child-stat-lbl{font-size:0.72rem;color:var(--txt4);font-weight:700;text-transform:uppercase;letter-spacing:0.06em}

.inactive-warn{background:var(--red-bg);border-left:4px solid var(--red);color:var(--red);padding:9px 14px;font-size:0.82rem;font-weight:700;display:flex;align-items:center;gap:7px}
.inactive-ok  {background:var(--green-bg);border-left:4px solid var(--green);color:var(--green);padding:9px 14px;font-size:0.82rem;font-weight:700;display:flex;align-items:center;gap:7px}

.child-actions{padding:16px 20px;display:flex;gap:10px}
.child-actions .wt-btn{flex:1;justify-content:center;font-size:0.82rem;padding:9px 12px}

[data-theme="dark"] .child-card{border-color:var(--border)}
[data-theme="dark"] .ph{background:linear-gradient(135deg,#5c2a06,#8a5a0e)}
</style>

<div class="ph">
    <div class="ph-inner">
        <div>
            <h1>👪 Bonjour, <?php echo htmlspecialchars(explode(' ',$_SESSION['user_name'])[0]);?> !</h1>
            <p>Suivez la progression de vos enfants en temps réel</p>
        </div>
        <div style="display:flex;gap:12px;flex-wrap:wrap">
            <?php if($alertCount>0):?>
            <div class="wt-btn wt-btn-accent" style="position:relative">
                <i class="fas fa-bell"></i> <?php echo $alertCount;?> alerte(s)
            </div>
            <?php endif;?>
            <a href="add_child.php" class="wt-btn" style="background:rgba(255,255,255,0.2);color:white;border:1.5px solid rgba(255,255,255,0.4)">
                <i class="fas fa-user-plus"></i> Ajouter un enfant
            </a>
        </div>
    </div>
</div>

<div class="wt-main">

<?php if(empty($children)):?>
<div class="wt-card" style="max-width:500px;margin:40px auto">
    <div class="wt-card-body" style="text-align:center;padding:52px 32px">
        <div style="font-size:3.5rem;margin-bottom:16px">👨‍👦</div>
        <h2 style="margin-bottom:10px;font-size:1.4rem">Aucun enfant associé</h2>
        <p style="margin-bottom:28px">Associez le compte de votre enfant pour suivre sa progression.</p>
        <a href="add_child.php" class="wt-btn wt-btn-primary wt-btn-lg"><i class="fas fa-user-plus"></i> Ajouter un enfant</a>
    </div>
</div>
<?php else:?>

<!-- Résumé global -->
<div class="wt-grid-4 wt-fade" style="margin-bottom:32px">
    <?php
    $totalCoins=0; $totalCompleted=0; $avgScore=0; $scoreCount=0;
    foreach($children as $c){ $s=$childStats[$c['id']]??[]; $totalCoins+=$c['coins']??0; $totalCompleted+=$s['completed']??0; if(($s['avg_score']??0)>0){$avgScore+=$s['avg_score'];$scoreCount++;} }
    $avgScore=$scoreCount?round($avgScore/$scoreCount,1):0;
    foreach([
        ['fas fa-child','var(--g-primary)','var(--g-primary)',count($children),'Enfant(s)'],
        ['fas fa-check-circle','var(--g-teacher)','var(--g-teacher)',$totalCompleted,'Cours terminés'],
        ['fas fa-star','var(--g-accent)','var(--g-accent)',$avgScore?$avgScore.'/10':'—','Score moyen'],
        ['fas fa-coins','var(--g-coin)','var(--g-coin)',$totalCoins,'Pièces cumulées'],
    ] as $s):?>
    <div class="wt-stat-card" style="--stat-accent:<?php echo $s[2];?>">
        <div class="wt-stat-icon" style="background:<?php echo $s[1];?>"><?php echo $s[4]==='Pièces cumulées'?'🪙':'';?><i class="<?php echo $s[4]==='Pièces cumulées'?'':$s[0];?>"></i></div>
        <div><div class="wt-stat-value"><?php echo $s[3];?></div><div class="wt-stat-label"><?php echo $s[4];?></div></div>
    </div>
    <?php endforeach;?>
</div>

<h3 style="margin-bottom:20px;color:var(--txt)"><i class="fas fa-child" style="color:var(--primary)"></i> Vos enfants (<?php echo count($children);?>)</h3>

<div class="wt-grid-3">
<?php foreach($children as $c):
    $sid=$c['id']; $s=$childStats[$sid]??[];
    $inactive=$s['inactive_days']??999;
    $score=$s['avg_score']??0;
    $scoreColor=$score>=7?'var(--green)':($score>=5?'var(--accent-dark)':'var(--red)');
?>
<div class="child-card wt-reveal">
    <div class="child-card-header">
        <div class="child-avatar"><?php echo strtoupper(substr($c['first_name'],0,1));?></div>
        <div style="flex:1">
            <div class="child-name"><?php echo htmlspecialchars($c['first_name'].' '.$c['last_name']);?></div>
            <div class="child-grade"><i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($c['grade']??'—');?></div>
        </div>
        <div class="wt-coin"><span class="wt-coin-icon">🪙</span><?php echo $c['coins']??0;?></div>
    </div>

    <!-- Alerte inactivité -->
    <?php if($inactive>=3&&$inactive<999):?>
    <div class="inactive-warn"><i class="fas fa-exclamation-triangle"></i>Inactif depuis <?php echo $inactive;?> jour(s)</div>
    <?php elseif($inactive<3):?>
    <div class="inactive-ok"><i class="fas fa-check-circle"></i>Actif cette semaine — <?php echo $s['week_activity']??0;?> activités</div>
    <?php endif;?>

    <div class="child-stats">
        <div class="child-stat"><div class="child-stat-val"><?php echo $s['started']??0;?></div><div class="child-stat-lbl">Cours commencés</div></div>
        <div class="child-stat"><div class="child-stat-val"><?php echo $s['completed']??0;?></div><div class="child-stat-lbl">Terminés</div></div>
        <div class="child-stat"><div class="child-stat-val" style="color:<?php echo $scoreColor;?>"><?php echo $score?$score.'/10':'—';?></div><div class="child-stat-lbl">Score moyen</div></div>
        <div class="child-stat"><div class="child-stat-val"><?php echo $c['level']??1;?></div><div class="child-stat-lbl">Niveau</div></div>
    </div>

    <div class="child-actions">
        <a href="view_student.php?student_id=<?php echo $sid;?>" class="wt-btn wt-btn-primary"><i class="fas fa-chart-line"></i> Détails</a>
        <a href="/../switch_account.php?switch_to=student&target_id=<?php echo $sid;?>" class="wt-btn wt-btn-outline"><i class="fas fa-eye"></i> Voir son espace</a>
    </div>
</div>
<?php endforeach;?>
</div>

<!-- Conseil parental -->
<div class="wt-card wt-reveal" style="margin-top:32px;border-left:4px solid var(--accent)">
    <div class="wt-card-body" style="display:flex;align-items:flex-start;gap:18px">
        <div style="font-size:2rem;flex-shrink:0">💡</div>
        <div>
            <h4 style="margin-bottom:8px">Suggestions pour encourager vos enfants</h4>
            <p style="margin-bottom:10px">Le système de <strong>pièces d'or 🪙</strong> récompense vos enfants pour chaque quiz réussi. Voici comment les motiver davantage :</p>
            <ul style="color:var(--txt3);font-size:0.875rem;padding-left:18px;line-height:2">
                <li>Fixez un objectif hebdomadaire de pièces avec une récompense à la clé (sortie, cadeau...)</li>
                <li>Encouragez les séries : 3 quiz réussis d'affilée = <strong>bonus 15 pièces</strong></li>
                <li>Un score parfait (10/10) vaut <strong>25 pièces</strong> contre 10 pièces normalement</li>
                <li>La connexion quotidienne donne <strong>2 pièces</strong> — encouragez-les à se connecter chaque jour</li>
            </ul>
        </div>
    </div>
</div>

<?php endif;?>
</div>
<?php include '../includes/footer.php';?>