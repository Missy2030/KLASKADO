<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit(); }

$uid = $_SESSION['user_id'];
try {
    $u = $pdo->prepare("SELECT first_name,last_name,grade,level,experience,COALESCE(coins,0) as coins FROM users WHERE id=?");
    $u->execute([$uid]); $user=$u->fetch();

    // Stats principales — requêtes séparées pour éviter les doublons JOIN
    $s1 = $pdo->prepare("SELECT COUNT(DISTINCT course_id) as started, SUM(CASE WHEN completed=1 THEN 1 ELSE 0 END) as completed, ROUND(AVG(CASE WHEN quiz_score IS NOT NULL THEN quiz_score END),1) as avg_score FROM user_progress WHERE user_id=?");
    $s1->execute([$uid]); $stats=$s1->fetch();

    $s2 = $pdo->prepare("SELECT COUNT(*) as total, SUM(passed) as passed FROM quiz_attempts WHERE user_id=?");
    $s2->execute([$uid]); $qstats=$s2->fetch();
    $stats['quizzes_taken']  = $qstats['total']??0;
    $stats['quizzes_passed'] = $qstats['passed']??0;

    // Progression par matière
    $by_sub = $pdo->prepare("SELECT c.subject, COUNT(DISTINCT up.course_id) as total, SUM(CASE WHEN up.completed=1 THEN 1 ELSE 0 END) as done, ROUND(AVG(up.quiz_score),1) as avg FROM user_progress up JOIN courses c ON up.course_id=c.id WHERE up.user_id=? GROUP BY c.subject ORDER BY total DESC");
    $by_sub->execute([$uid]); $by_subject=$by_sub->fetchAll();

    // Historique quiz — utiliser attempted_at (pas created_at!)
    $qh = $pdo->prepare("SELECT qa.score, qa.total_questions, qa.passed, qa.attempted_at, c.title as course_title, c.subject FROM quiz_attempts qa LEFT JOIN courses c ON qa.course_id=c.id WHERE qa.user_id=? ORDER BY qa.attempted_at DESC LIMIT 10");
    $qh->execute([$uid]); $quiz_history=$qh->fetchAll();

    // Badges
    $bg = $pdo->prepare("SELECT b.*,ub.earned_at FROM user_badges ub JOIN badges b ON ub.badge_id=b.id WHERE ub.user_id=? AND ub.is_earned=1 ORDER BY ub.earned_at DESC");
    $bg->execute([$uid]); $badges=$bg->fetchAll();

    $xp = $user['experience']??0;
    $lvl = $user['level']??1;
    $xp_next = $lvl * 1000;
    $xp_pct = min(100, ($xp % $xp_next) / max(1,$xp_next) * 100);

} catch(Exception $e) {
    $user=[]; $stats=[]; $by_subject=[]; $quiz_history=[]; $badges=[];
    $xp=0; $lvl=1; $xp_pct=0; $xp_next=1000;
}

$icons=['français'=>'📝','maths'=>'🔢','english'=>'🗣️','svt'=>'🧬','physique'=>'⚛️','histoire'=>'📚','philosophy'=>'🤔','other'=>'✨'];
$page_title='Ma progression — WaveTalk Édu'; $active_page='progress'; $depth='../';
include '../includes/navbar.php';
?>
<style>
.ph{background:var(--g-primary);padding:44px 28px 38px;color:white;position:relative;overflow:hidden}
.ph::before,.ph::after{content:'';position:absolute;border-radius:50%;pointer-events:none}
.ph::before{top:-80px;right:-80px;width:300px;height:300px;background:rgba(255,255,255,0.07)}
.ph::after{bottom:-100px;left:20%;width:250px;height:250px;background:rgba(255,255,255,0.05)}
.ph-in{max-width:1300px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap;position:relative;z-index:1}
.ph-info h1{color:white;font-size:1.8rem;margin-bottom:6px}
.ph-info p{color:rgba(255,255,255,0.72);margin:0}
.ph-level{background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.2);border-radius:var(--r-xl);padding:16px 24px;text-align:center;min-width:140px}
.ph-level-val{font-size:1.7rem;font-weight:800;color:white;font-family:'Playfair Display',serif;line-height:1}
.ph-level-lbl{font-size:0.72rem;color:rgba(255,255,255,0.6);font-weight:700;text-transform:uppercase;letter-spacing:0.08em;margin-top:4px}
.xp-bar{height:5px;background:rgba(255,255,255,0.2);border-radius:9999px;overflow:hidden;margin-top:8px;width:120px}
.xp-fill{height:100%;background:linear-gradient(90deg,#fde68a,#f59e0b);border-radius:9999px}

.sub-card{background:var(--card);border:1px solid var(--border);border-radius:var(--r-xl);padding:20px;transition:all var(--t)}
.sub-card:hover{box-shadow:var(--s-md);transform:translateY(-3px)}
.sub-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.sub-ico{width:44px;height:44px;border-radius:var(--r);background:var(--primary-bg);display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0}

.qh-row{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-radius:var(--r);margin-bottom:6px;transition:background var(--t)}
.qh-row:hover{background:var(--primary-bg)}
</style>

<!-- HEADER -->
<div class="ph">
    <div class="ph-in">
        <div class="ph-info wt-fade">
            <h1>📊 Ma progression</h1>
            <p>Suivi détaillé de votre parcours d'apprentissage</p>
        </div>
        <div class="wt-fade-1" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
            <div class="ph-level">
                <div class="ph-level-val">Niv. <?php echo $lvl;?></div>
                <div class="ph-level-lbl"><?php echo number_format($xp);?> XP</div>
                <div class="xp-bar"><div class="xp-fill" style="width:<?php echo $xp_pct;?>%"></div></div>
            </div>
            <div class="ph-level">
                <div class="ph-level-val">🪙 <?php echo $user['coins']??0;?></div>
                <div class="ph-level-lbl">Pièces d'or</div>
            </div>
        </div>
    </div>
</div>

<div class="wt-main">

<!-- STATS -->
<div class="wt-grid-4 wt-fade" style="margin-bottom:28px">
    <?php foreach([
        ['fas fa-book-open','var(--g-primary)',$stats['started']??0,'Cours commencés'],
        ['fas fa-check-circle','var(--g-teacher)',$stats['completed']??0,'Cours terminés'],
        [null,'var(--g-accent)',($stats['quizzes_passed']??0).'/'.($stats['quizzes_taken']??0),'Quiz réussis'],
        ['fas fa-star','linear-gradient(135deg,#7C3AED,#6D28D9)',$stats['avg_score']??'—','Score moyen'],
    ] as $s):?>
    <div class="wt-stat-card" style="--stat-accent:<?php echo $s[1];?>">
        <div class="wt-stat-icon" style="background:<?php echo $s[1];?>">
            <?php if($s[0]):?><i class="<?php echo $s[0];?>"></i><?php else:?>🏆<?php endif;?>
        </div>
        <div><div class="wt-stat-value"><?php echo $s[2];?></div><div class="wt-stat-label"><?php echo $s[3];?></div></div>
    </div>
    <?php endforeach;?>
</div>

<div class="wt-grid-2" style="align-items:start;gap:24px">

<!-- PROGRESSION PAR MATIÈRE -->
<div class="wt-card wt-fade">
    <div class="wt-card-header">
        <span class="wt-card-title"><i class="fas fa-chart-bar" style="color:var(--primary)"></i> Progression par matière</span>
    </div>
    <div class="wt-card-body">
    <?php if(empty($by_subject)):?>
    <div class="wt-empty">
        <div class="wt-empty-icon">📊</div>
        <h3>Aucune progression enregistrée</h3>
        <p>Commencez des cours pour voir votre progression !</p>
        <a href="../category.php" class="wt-btn wt-btn-primary" style="margin-top:14px">Explorer les cours</a>
    </div>
    <?php else: foreach($by_subject as $s):
        $pct = $s['total']>0 ? round($s['done']/$s['total']*100) : 0;
        $sc = ($s['avg']??0)>=7?'var(--green)':(($s['avg']??0)>=5?'var(--accent-dark)':'var(--red)');
    ?>
    <div class="sub-card wt-reveal" style="margin-bottom:12px">
        <div class="sub-header">
            <div style="display:flex;align-items:center;gap:12px">
                <div class="sub-ico"><?php echo $icons[$s['subject']]??'✨';?></div>
                <div>
                    <div style="font-weight:800;color:var(--txt)"><?php echo htmlspecialchars(ucfirst($s['subject']));?></div>
                    <div style="font-size:0.78rem;color:var(--txt4)"><?php echo $s['done']??0;?>/<?php echo $s['total'];?> cours terminés</div>
                </div>
            </div>
            <div style="text-align:right">
                <div style="font-size:1.1rem;font-weight:800;color:var(--txt)"><?php echo $pct;?>%</div>
                <?php if($s['avg']):?>
                <div style="font-size:0.75rem;font-weight:700;color:<?php echo $sc;?>">Moy. <?php echo $s['avg'];?>/10</div>
                <?php endif;?>
            </div>
        </div>
        <div class="wt-progress">
            <div class="wt-progress-fill" style="width:<?php echo $pct;?>%"></div>
        </div>
    </div>
    <?php endforeach;endif;?>
    </div>
</div>

<!-- COL DROITE -->
<div>
<!-- HISTORIQUE QUIZ -->
<div class="wt-card wt-fade-1" style="margin-bottom:20px">
    <div class="wt-card-header">
        <span class="wt-card-title">🎯 Historique des quiz</span>
    </div>
    <div class="wt-card-body" style="padding:12px">
    <?php if(empty($quiz_history)):?>
    <div class="wt-empty" style="padding:24px">
        <div class="wt-empty-icon">🎯</div>
        <h3>Aucun quiz passé</h3>
        <p>Terminez un cours pour passer son quiz</p>
    </div>
    <?php else: foreach($quiz_history as $q):
        $pct = $q['total_questions']>0 ? round($q['score']/$q['total_questions']*100) : 0;
        $col = $q['passed']?'var(--green)':'var(--red)';
    ?>
    <div class="qh-row">
        <div>
            <div style="font-size:0.875rem;font-weight:800;color:var(--txt);margin-bottom:2px"><?php echo htmlspecialchars($q['course_title']??'Cours supprimé');?></div>
            <div style="font-size:0.75rem;color:var(--txt4)"><?php echo date('d/m/Y', strtotime($q['attempted_at']));?> · <?php echo htmlspecialchars(ucfirst($q['subject']??''));?></div>
        </div>
        <div style="text-align:right;flex-shrink:0">
            <div style="font-size:1rem;font-weight:800;color:<?php echo $col;?>"><?php echo $q['score'];?>/<?php echo $q['total_questions'];?></div>
            <span class="wt-badge <?php echo $q['passed']?'wt-badge-green':'wt-badge-red';?>"><?php echo $q['passed']?'✓ Réussi':'✗ Échoué';?></span>
        </div>
    </div>
    <?php endforeach;endif;?>
    </div>
</div>

<!-- BADGES -->
<div class="wt-card wt-fade-2">
    <div class="wt-card-header">
        <span class="wt-card-title">🏅 Mes badges</span>
        <a href="../badges.php" class="wt-btn wt-btn-ghost wt-btn-sm">Tous les badges</a>
    </div>
    <div class="wt-card-body">
    <?php if(empty($badges)):?>
    <div class="wt-empty" style="padding:24px">
        <div class="wt-empty-icon">🏅</div>
        <h3>Aucun badge encore</h3>
        <p>Terminez des cours pour en obtenir !</p>
    </div>
    <?php else: foreach($badges as $b):?>
    <div style="display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--border)">
        <div style="width:44px;height:44px;border-radius:50%;background:var(--g-accent);display:flex;align-items:center;justify-content:center;font-size:1.3rem"><?php echo htmlspecialchars($b['icon']??'🏅');?></div>
        <div>
            <div style="font-weight:800;color:var(--txt);font-size:0.875rem"><?php echo htmlspecialchars($b['name']);?></div>
            <div style="font-size:0.75rem;color:var(--txt4)"><?php echo date('d/m/Y',strtotime($b['earned_at']));?></div>
        </div>
        <span class="wt-badge wt-badge-gold" style="margin-left:auto"><?php echo htmlspecialchars($b['category']??'');?></span>
    </div>
    <?php endforeach;endif;?>
    </div>
</div>
</div><!-- fin col droite -->

</div><!-- fin grid -->
</div><!-- fin main -->
<?php include '../includes/footer.php';?>