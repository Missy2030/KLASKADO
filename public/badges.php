<?php
require_once 'private/db_connection.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
$uid = $_SESSION['user_id'];

// ── Valeurs par défaut ─────────────────────────────────────────────────
$coursesCompleted = 0;
$coursesTotal     = 0;
$subjects         = 0;
$quizPassed       = 0;
$perfectQuiz      = 0;
$streak           = 0;
$earnedIds        = [];

// ── 1. Cours terminés (user_progress) ─────────────────────────────────
try {
    $sCompleted = $pdo->prepare("SELECT COUNT(DISTINCT course_id) FROM user_progress WHERE user_id=? AND completed=1");
    $sCompleted->execute([$uid]);
    $coursesCompleted = intval($sCompleted->fetchColumn());
} catch(Exception $e){ $coursesCompleted = 0; }

// ── 2. Cours consultés ─────────────────────────────────────────────────
try {
    $sTotal = $pdo->prepare("SELECT COUNT(DISTINCT course_id) FROM user_progress WHERE user_id=?");
    $sTotal->execute([$uid]);
    $coursesTotal = intval($sTotal->fetchColumn());
} catch(Exception $e){ $coursesTotal = 0; }

// ── 3. Matières explorées ──────────────────────────────────────────────
try {
    $sMat = $pdo->prepare("SELECT COUNT(DISTINCT c.subject) FROM user_progress up JOIN courses c ON up.course_id=c.id WHERE up.user_id=?");
    $sMat->execute([$uid]);
    $subjects = intval($sMat->fetchColumn());
} catch(Exception $e){ $subjects = 0; }

// ── 4. Quiz réussis (table optionnelle) ───────────────────────────────
try {
    $sQuiz = $pdo->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE user_id=? AND score>=7");
    $sQuiz->execute([$uid]);
    $quizPassed = intval($sQuiz->fetchColumn());

    $sPerfect = $pdo->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE user_id=? AND score=10");
    $sPerfect->execute([$uid]);
    $perfectQuiz = intval($sPerfect->fetchColumn());
} catch(Exception $e){ $quizPassed = 0; $perfectQuiz = 0; }

// ── 5. Série de connexions (coin_transactions optionnelle) ─────────────
try {
    $sDays = $pdo->prepare("SELECT DISTINCT DATE(created_at) as d FROM coin_transactions WHERE user_id=? AND reason='daily_login' ORDER BY d DESC LIMIT 30");
    $sDays->execute([$uid]);
    $daysList = array_column($sDays->fetchAll(), 'd');
    if (!empty($daysList)) {
        $streak = 1;
        for ($i=1; $i<count($daysList); $i++) {
            if ((strtotime($daysList[$i-1]) - strtotime($daysList[$i])) / 86400 == 1) $streak++;
            else break;
        }
    }
} catch(Exception $e){ $streak = 0; }

// ── 6. Badges déjà gagnés en base ─────────────────────────────────────
try {
    $sEarned = $pdo->prepare("SELECT badge_id FROM user_badges WHERE user_id=? AND is_earned=1");
    $sEarned->execute([$uid]);
    $earnedIds = array_column($sEarned->fetchAll(), 'badge_id');
} catch(Exception $e){ $earnedIds = []; }

// ── Définition complète des badges ────────────────────────────────────
$badges = [
    ['id'=>1, 'name'=>'Débutant',    'icon'=>'🌱', 'cat'=>'progression', 'desc'=>'Premier cours complété',       'req'=>1,   'type'=>'courses'],
    ['id'=>2, 'name'=>'Studieux',    'icon'=>'📚', 'cat'=>'progression', 'desc'=>'5 cours complétés',            'req'=>5,   'type'=>'courses'],
    ['id'=>3, 'name'=>'Expert',      'icon'=>'🎓', 'cat'=>'progression', 'desc'=>'10 cours complétés',           'req'=>10,  'type'=>'courses'],
    ['id'=>4, 'name'=>'Maître',      'icon'=>'👑', 'cat'=>'progression', 'desc'=>'20 cours complétés',           'req'=>20,  'type'=>'courses'],
    ['id'=>5, 'name'=>'Centurion',   'icon'=>'💯', 'cat'=>'progression', 'desc'=>'100 cours complétés',          'req'=>100, 'type'=>'courses'],
    ['id'=>6, 'name'=>'Quiz Star',   'icon'=>'⭐', 'cat'=>'quiz',        'desc'=>'10 quiz réussis',              'req'=>10,  'type'=>'quiz'],
    ['id'=>7, 'name'=>'Parfait',     'icon'=>'🎯', 'cat'=>'quiz',        'desc'=>'Score parfait (10/10)',         'req'=>1,   'type'=>'quiz_perfect'],
    ['id'=>8, 'name'=>'Série 7',     'icon'=>'🔥', 'cat'=>'quiz',        'desc'=>"7 quiz réussis d'affilée",     'req'=>7,   'type'=>'quiz'],
    ['id'=>9, 'name'=>'Assidu',      'icon'=>'📅', 'cat'=>'engagement',  'desc'=>'7 connexions consécutives',    'req'=>7,   'type'=>'streak'],
    ['id'=>10,'name'=>'Explorateur', 'icon'=>'🗺️', 'cat'=>'engagement',  'desc'=>'3 matières différentes',      'req'=>3,   'type'=>'subjects'],
];

// ── Calculer progression et débloqués ─────────────────────────────────
$unlocked = []; $locked = [];
$byCategory = ['progression'=>0, 'quiz'=>0, 'engagement'=>0];

foreach ($badges as &$b) {
    $val = match($b['type']) {
        'courses'      => $coursesCompleted,
        'quiz'         => $quizPassed,
        'quiz_perfect' => $perfectQuiz,
        'streak'       => $streak,
        'subjects'     => $subjects,
        default        => 0
    };
    $b['val']     = $val;
    $b['pct']     = $b['req'] > 0 ? min(100, round($val / $b['req'] * 100)) : 0;
    // Badge débloqué si: critère actuel atteint OU déjà dans user_badges
    $b['earned']  = ($val >= $b['req']) || in_array($b['id'], $earnedIds);

    if ($b['earned']) {
        $unlocked[] = $b;
        $byCategory[$b['cat']]++;
        // Enregistrer en DB si pas encore fait
        if (!in_array($b['id'], $earnedIds)) {
            try {
                $pdo->prepare("INSERT IGNORE INTO user_badges (user_id,badge_id,is_earned,earned_at,created_at) VALUES (?,?,1,NOW(),NOW())")
                    ->execute([$uid, $b['id']]);
            } catch(Exception $e){}
        }
    } else {
        $locked[] = $b;
    }
}
unset($b);

$total_badges = count($badges);
$earned_count = count($unlocked);
$pct_global   = $total_badges > 0 ? round($earned_count / $total_badges * 100) : 0;

$page_title = 'Mes Badges — WaveTalk Édu'; $active_page='badges'; $depth='';
include 'includes/navbar.php';
?>
<style>
.bdg-hero{background:linear-gradient(135deg,var(--accent) 0%,#f97316 100%);padding:32px 28px;color:white}
.bdg-hero h1{color:white;font-size:1.8rem;margin-bottom:6px}
.bdg-hero p{color:rgba(255,255,255,.85);font-size:0.9rem;margin-bottom:18px}
.bdg-global-bar{height:10px;background:rgba(255,255,255,.3);border-radius:5px;overflow:hidden;max-width:400px}
.bdg-global-fill{height:100%;background:white;border-radius:5px;transition:width 1s ease}
.bdg-body{max-width:960px;margin:0 auto;padding:28px 20px}

/* Stats cohérentes */
.bdg-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-bottom:24px}
.bds{background:var(--card);border:1px solid var(--border);border-radius:var(--r-xl);padding:16px;text-align:center}
.bds-val{font-size:1.8rem;font-weight:800;color:var(--txt);line-height:1}
.bds-lbl{font-size:0.72rem;font-weight:700;color:var(--txt4);text-transform:uppercase;letter-spacing:.06em;margin-top:4px}
.bds-ico{font-size:1.3rem;margin-bottom:6px}

/* Catégories */
.bdg-cats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:24px}
.bdc{background:var(--card);border:1.5px solid var(--border);border-radius:var(--r-xl);padding:16px;display:flex;align-items:center;gap:12px}
.bdc-ico{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;color:white;flex-shrink:0}
.bdc-val{font-size:1.4rem;font-weight:800;color:var(--txt);line-height:1}
.bdc-lbl{font-size:0.73rem;font-weight:700;color:var(--txt4);text-transform:uppercase;letter-spacing:.05em}

/* Section title */
.bdg-stitle{font-size:1rem;font-weight:800;color:var(--txt);margin:24px 0 14px;display:flex;align-items:center;gap:8px}
.bdg-stitle span{background:var(--primary-bg);color:var(--primary);padding:3px 10px;border-radius:var(--r-full);font-size:0.8rem}

/* Grille badges */
.bdg-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px}
.bdg-card{border-radius:var(--r-xl);padding:20px 16px;text-align:center;border:2px solid var(--border);background:var(--card);transition:all var(--t)}
.bdg-card:hover{transform:translateY(-4px);box-shadow:var(--s-hover)}
.bdg-card.earned{border-color:var(--accent);background:linear-gradient(135deg,var(--accent-bg),var(--card))}
.bdg-card.locked{opacity:.65}
.bdg-ico{font-size:2.6rem;margin-bottom:8px}
.bdg-name{font-weight:800;font-size:0.9rem;color:var(--txt);margin-bottom:4px}
.bdg-desc{font-size:0.75rem;color:var(--txt4);margin-bottom:10px;line-height:1.4}
.bdg-bar{height:5px;background:var(--bg);border-radius:3px;overflow:hidden;margin-bottom:6px}
.bdg-bar-fill{height:100%;border-radius:3px;background:linear-gradient(90deg,var(--primary),var(--accent));transition:width 1s .3s ease}
.bdg-status{font-size:0.72rem;font-weight:800}
.bdg-status.done{color:#10b981}
.bdg-status.prog{color:var(--txt4)}

@media(max-width:640px){.bdg-cats{grid-template-columns:1fr}.bdg-stats{grid-template-columns:repeat(2,1fr)}}
</style>

<!-- HERO -->
<div class="bdg-hero">
    <div style="max-width:960px;margin:0 auto">
        <h1>🏆 Mes Badges</h1>
        <p>Collectionnez des badges en progressant dans votre apprentissage !</p>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
            <div class="bdg-global-bar" style="flex:1;max-width:360px">
                <div class="bdg-global-fill" style="width:<?php echo $pct_global;?>%"></div>
            </div>
            <span style="font-weight:800;font-size:1rem"><?php echo $earned_count;?>/<?php echo $total_badges;?> badges (<?php echo $pct_global;?>%)</span>
        </div>
    </div>
</div>

<div class="bdg-body">

<!-- Stats — cohérentes avec my_courses et dashboard -->
<div class="bdg-stats wt-fade">
    <div class="bds"><div class="bds-ico">📖</div><div class="bds-val"><?php echo $coursesTotal;?></div><div class="bds-lbl">Cours consultés</div></div>
    <div class="bds"><div class="bds-ico">✅</div><div class="bds-val"><?php echo $coursesCompleted;?></div><div class="bds-lbl">Cours terminés</div></div>
    <div class="bds"><div class="bds-ico">🎯</div><div class="bds-val"><?php echo $quizPassed;?></div><div class="bds-lbl">Quiz réussis</div></div>
    <div class="bds"><div class="bds-ico">📅</div><div class="bds-val"><?php echo $streak;?></div><div class="bds-lbl">Jours consécutifs</div></div>
    <div class="bds"><div class="bds-ico">🗺️</div><div class="bds-val"><?php echo $subjects;?></div><div class="bds-lbl">Matières</div></div>
    <div class="bds"><div class="bds-ico">🏅</div><div class="bds-val"><?php echo $earned_count;?></div><div class="bds-lbl">Badges gagnés</div></div>
</div>

<!-- Catégories -->
<div class="bdg-cats wt-fade">
    <?php foreach([
        ['progression','📈','Progression','linear-gradient(135deg,#3a5f8b,#2563eb)'],
        ['quiz','🎯','Quiz','linear-gradient(135deg,#f59e0b,#ef4444)'],
        ['engagement','🔥','Engagement','linear-gradient(135deg,#dc2626,#f97316)'],
    ] as [$cat,$ico,$lbl,$grad]):?>
    <div class="bdc wt-fade">
        <div class="bdc-ico" style="background:<?php echo $grad;?>"><?php echo $ico;?></div>
        <div>
            <div class="bdc-val"><?php echo $byCategory[$cat]??0;?></div>
            <div class="bdc-lbl">Badges <?php echo $lbl;?></div>
        </div>
    </div>
    <?php endforeach;?>
</div>

<!-- Badges débloqués -->
<?php if(!empty($unlocked)):?>
<div class="bdg-stitle wt-fade">✅ Badges débloqués <span><?php echo $earned_count;?></span></div>
<div class="bdg-grid">
    <?php foreach($unlocked as $b):?>
    <div class="bdg-card earned wt-fade">
        <div class="bdg-ico"><?php echo $b['icon'];?></div>
        <div class="bdg-name"><?php echo htmlspecialchars($b['name']);?></div>
        <div class="bdg-desc"><?php echo htmlspecialchars($b['desc']);?></div>
        <div class="bdg-bar"><div class="bdg-bar-fill" style="width:100%"></div></div>
        <div class="bdg-status done">✅ Débloqué</div>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>

<!-- Badges verrouillés -->
<?php if(!empty($locked)):?>
<div class="bdg-stitle wt-fade">🔒 À débloquer <span><?php echo count($locked);?></span></div>
<div class="bdg-grid">
    <?php foreach($locked as $b):?>
    <div class="bdg-card locked wt-fade">
        <div class="bdg-ico" style="filter:grayscale(1)"><?php echo $b['icon'];?></div>
        <div class="bdg-name"><?php echo htmlspecialchars($b['name']);?></div>
        <div class="bdg-desc"><?php echo htmlspecialchars($b['desc']);?></div>
        <div class="bdg-bar"><div class="bdg-bar-fill" style="width:<?php echo $b['pct'];?>%"></div></div>
        <div class="bdg-status prog"><?php echo $b['val'];?>/<?php echo $b['req'];?> — <?php echo $b['pct'];?>%</div>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>

</div>
<?php include 'includes/footer.php';?>