<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit(); }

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

// ── 5. Série de connexions ─────────────────────────────────────────────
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
    $b['earned']  = ($val >= $b['req']) || in_array($b['id'], $earnedIds);

    if ($b['earned']) {
        $unlocked[] = $b;
        $byCategory[$b['cat']]++;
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

$page_title = 'Mes Badges — KLASKADO';
$active_page = 'badges';
$depth = '../';
include '../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Badges - KLASKADO</title>
    <style>
        .badges-hero {
            background: linear-gradient(135deg, #0F172A 0%, #1E1B2E 50%, #5B21B6 100%);
            padding: 120px 40px 60px;
            position: relative;
            overflow: hidden;
        }

        .badges-hero::before {
            content: '';
            position: absolute;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(124,58,237,0.15) 0%, transparent 70%);
            animation: rotateSlow 20s linear infinite;
        }

        @keyframes rotateSlow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .badges-hero-content {
            max-width: 1300px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }

        .badges-hero h1 {
            font-size: 3rem;
            font-weight: 800;
            color: white;
            margin-bottom: 16px;
            animation: fadeUp 0.6s ease;
        }

        .badges-hero p {
            font-size: 1.1rem;
            color: rgba(255,255,255,0.8);
            max-width: 600px;
            animation: fadeUp 0.6s ease 0.1s both;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .global-progress {
            margin-top: 30px;
            max-width: 500px;
        }

        .global-progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.85rem;
            color: rgba(255,255,255,0.7);
        }

        .global-progress-bar {
            height: 8px;
            background: rgba(255,255,255,0.2);
            border-radius: 4px;
            overflow: hidden;
        }

        .global-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-light), var(--secondary));
            border-radius: 4px;
            transition: width 0.5s ease;
        }

        /* Stats */
        .stats-badges {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            max-width: 1300px;
            margin: 40px auto 0;
            padding: 0 40px;
        }

        .stat-badge-card {
            background: var(--light-bg);
            border-radius: 24px;
            padding: 24px;
            text-align: center;
            border: 1px solid var(--border-light);
            transition: var(--transition);
        }

        .stat-badge-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 0.85rem;
            color: var(--text-tertiary);
        }

        /* Main content */
        .badges-main {
            max-width: 1300px;
            margin: 0 auto;
            padding: 40px;
        }

        .category-section {
            margin-bottom: 50px;
        }

        .category-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .category-title i {
            color: var(--primary);
        }

        .category-title span {
            background: var(--primary);
            color: white;
            padding: 2px 10px;
            border-radius: 100px;
            font-size: 0.8rem;
        }

        .badges-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 24px;
        }

        .badge-card {
            background: var(--light-bg);
            border-radius: 20px;
            padding: 24px;
            border: 1px solid var(--border-light);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .badge-card.earned {
            border-color: var(--primary-light);
            background: linear-gradient(135deg, var(--light-bg), rgba(124,58,237,0.05));
        }

        .badge-card.locked {
            opacity: 0.7;
        }

        .badge-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .badge-icon {
            font-size: 3rem;
            margin-bottom: 16px;
            display: inline-block;
        }

        .badge-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 6px;
        }

        .badge-desc {
            font-size: 0.8rem;
            color: var(--text-tertiary);
            margin-bottom: 16px;
            line-height: 1.5;
        }

        .badge-progress {
            margin-top: 16px;
        }

        .progress-bar-small {
            height: 6px;
            background: var(--border-light);
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 8px;
        }

        .progress-fill-small {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            border-radius: 3px;
            transition: width 0.5s ease;
        }

        .progress-text {
            font-size: 0.7rem;
            color: var(--text-tertiary);
            display: flex;
            justify-content: space-between;
        }

        .badge-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 100px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 12px;
        }

        .status-earned {
            background: rgba(16, 185, 129, 0.15);
            color: var(--accent);
        }

        .status-locked {
            background: rgba(100, 116, 139, 0.15);
            color: var(--text-tertiary);
        }

        .empty-state {
            text-align: center;
            padding: 60px 40px;
            background: var(--light-bg);
            border-radius: 24px;
            border: 1px solid var(--border-light);
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--text-tertiary);
            margin-bottom: 20px;
            display: block;
        }

        @media (max-width: 768px) {
            .badges-hero { padding: 100px 20px 50px; }
            .badges-hero h1 { font-size: 2rem; }
            .stats-badges { grid-template-columns: repeat(2, 1fr); padding: 0 20px; }
            .badges-main { padding: 20px; }
            .badges-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- Hero Section -->
<section class="badges-hero">
    <div class="badges-hero-content">
        <h1>🏆 Mes Badges</h1>
        <p>Collectionnez des badges en progressant dans votre apprentissage !</p>
        <div class="global-progress">
            <div class="global-progress-label">
                <span>Progression globale</span>
                <span><?php echo $earned_count; ?>/<?php echo $total_badges; ?> badges</span>
            </div>
            <div class="global-progress-bar">
                <div class="global-progress-fill" style="width: <?php echo $pct_global; ?>%"></div>
            </div>
        </div>
    </div>
</section>

<!-- Stats -->
<div class="stats-badges">
    <div class="stat-badge-card">
        <div class="stat-number"><?php echo $coursesCompleted; ?></div>
        <div class="stat-label">Cours terminés</div>
    </div>
    <div class="stat-badge-card">
        <div class="stat-number"><?php echo $quizPassed; ?></div>
        <div class="stat-label">Quiz réussis</div>
    </div>
    <div class="stat-badge-card">
        <div class="stat-number">🔥 <?php echo $streak; ?></div>
        <div class="stat-label">Série actuelle</div>
    </div>
</div>

<!-- Badges content -->
<div class="badges-main">
    
    <!-- Badges débloqués -->
    <?php if (!empty($unlocked)): ?>
    <div class="category-section">
        <div class="category-title">
            <i class="fas fa-trophy"></i>
            Badges débloqués
            <span><?php echo count($unlocked); ?></span>
        </div>
        <div class="badges-grid">
            <?php foreach ($unlocked as $b): ?>
            <div class="badge-card earned">
                <div class="badge-icon"><?php echo $b['icon']; ?></div>
                <div class="badge-name"><?php echo htmlspecialchars($b['name']); ?></div>
                <div class="badge-desc"><?php echo htmlspecialchars($b['desc']); ?></div>
                <span class="badge-status status-earned">
                    <i class="fas fa-check-circle"></i> Débloqué
                </span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Badges à débloquer -->
    <?php if (!empty($locked)): ?>
    <div class="category-section">
        <div class="category-title">
            <i class="fas fa-lock"></i>
            Badges à débloquer
            <span><?php echo count($locked); ?></span>
        </div>
        <div class="badges-grid">
            <?php foreach ($locked as $b): ?>
            <div class="badge-card locked">
                <div class="badge-icon" style="opacity: 0.5; filter: grayscale(0.3);"><?php echo $b['icon']; ?></div>
                <div class="badge-name"><?php echo htmlspecialchars($b['name']); ?></div>
                <div class="badge-desc"><?php echo htmlspecialchars($b['desc']); ?></div>
                <div class="badge-progress">
                    <div class="progress-bar-small">
                        <div class="progress-fill-small" style="width: <?php echo $b['pct']; ?>%"></div>
                    </div>
                    <div class="progress-text">
                        <span>Progression</span>
                        <span><?php echo $b['val']; ?>/<?php echo $b['req']; ?></span>
                    </div>
                </div>
                <span class="badge-status status-locked">
                    <i class="fas fa-clock"></i> <?php echo $b['pct']; ?>% complété
                </span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Message si aucun badge -->
    <?php if (empty($unlocked) && empty($locked)): ?>
    <div class="empty-state">
        <i class="fas fa-medal"></i>
        <h3>Aucun badge pour le moment</h3>
        <p>Terminez des cours et réussissez des quiz pour débloquer vos premiers badges !</p>
        <a href="../category.php" class="btn-generate" style="display: inline-block; margin-top: 16px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: white; padding: 12px 24px; border-radius: 12px; text-decoration: none;">
            <i class="fas fa-play"></i> Commencer un cours
        </a>
    </div>
    <?php endif; ?>

</div>

<script>
// Animation on scroll
const observerOptions = { threshold: 0.1 };
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

document.querySelectorAll('.stat-badge-card, .badge-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'all 0.5s ease';
    observer.observe(el);
});
</script>

<?php include '../includes/footer.php'; ?>
</body>
</html>