<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'parent') {
    header('Location: ../login.php'); exit();
}

$parent_id  = $_SESSION['user_id'];
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

// ── Vérifier que ce parent peut voir cet élève ─────────────────────────
try {
    $stmt = $pdo->prepare("
        SELECT pc.*, u.first_name, u.last_name, u.grade, u.email
        FROM parent_children pc
        JOIN users u ON pc.student_id = u.id
        WHERE pc.parent_id = ? AND pc.student_id = ?
        LIMIT 1
    ");
    $stmt->execute([$parent_id, $student_id]);
    $authorization = $stmt->fetch();

    if (!$authorization) {
        header('Location: dashboard.php'); exit();
    }

    $student_name  = $authorization['first_name'] . ' ' . $authorization['last_name'];
    $student_grade = $authorization['grade'] ?? '';

} catch (Exception $e) {
    header('Location: dashboard.php'); exit();
}

// ── Statistiques globales (user_progress + courses) ────────────────────
$global_stats = ['courses_started'=>0,'courses_completed'=>0,'total_listening_time'=>0,'avg_quiz_score'=>0];
try {
    $stmt = $pdo->prepare("
        SELECT
            COUNT(DISTINCT up.course_id)                                        AS courses_started,
            COUNT(DISTINCT CASE WHEN up.completed=1 THEN up.course_id END)     AS courses_completed,
            COALESCE(SUM(up.listened_time), 0)                                 AS total_listening_time,
            ROUND(AVG(CASE WHEN up.quiz_score IS NOT NULL THEN up.quiz_score END), 1) AS avg_quiz_score
        FROM user_progress up
        WHERE up.user_id = ?
    ");
    $stmt->execute([$student_id]);
    $global_stats = $stmt->fetch() ?: $global_stats;
} catch(Exception $e){}

// ── Progression par cours ──────────────────────────────────────────────
$student_progress = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            c.id,
            c.title        AS course_title,
            c.subject,
            c.grade_level,
            up.completed,
            up.listened_time,
            up.quiz_score,
            up.updated_at
        FROM courses c
        JOIN user_progress up ON c.id = up.course_id AND up.user_id = ?
        WHERE c.is_active = 1
        ORDER BY up.updated_at DESC
    ");
    $stmt->execute([$student_id]);
    $student_progress = $stmt->fetchAll();
} catch(Exception $e){}

// ── Badges obtenus ─────────────────────────────────────────────────────
$student_badges = [];
try {
    $stmt = $pdo->prepare("
        SELECT b.*, ub.earned_at
        FROM user_badges ub
        JOIN badges b ON ub.badge_id = b.id
        WHERE ub.user_id = ? AND ub.is_earned = 1
        ORDER BY ub.earned_at DESC
        LIMIT 6
    ");
    $stmt->execute([$student_id]);
    $student_badges = $stmt->fetchAll();
} catch(Exception $e){}

$page_title = 'Résultats de '.htmlspecialchars($student_name).' — WaveTalk Édu';
$active_page = 'parent'; $depth = '../';
include '../includes/navbar.php';
?>
<style>
.vs-header{background:linear-gradient(135deg,#4C1D95,#7C3AED);padding:44px 28px;color:white;position:relative;overflow:hidden}
.vs-header::before{content:'';position:absolute;top:-60px;right:-60px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,0.07)}
.vs-header-in{max-width:1300px;margin:0 auto;display:flex;align-items:center;gap:20px;position:relative;z-index:1}
.vs-av{width:70px;height:70px;border-radius:50%;background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:800;flex-shrink:0;border:3px solid rgba(255,255,255,0.3)}
.vs-header h1{color:white;font-size:1.7rem;margin-bottom:5px}
.vs-header p{color:rgba(255,255,255,0.75);margin:0}
</style>

<div class="vs-header">
    <div class="vs-header-in">
        <div class="vs-av"><?php echo strtoupper(substr($student_name,0,1));?></div>
        <div>
            <a href="dashboard.php" style="color:rgba(255,255,255,0.7);font-size:0.82rem;font-weight:700;margin-bottom:8px;display:inline-flex;align-items:center;gap:6px">
                <i class="fas fa-arrow-left"></i> Retour à mes enfants
            </a>
            <h1><?php echo htmlspecialchars($student_name);?></h1>
            <p><i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($student_grade);?> · Élève de <?php echo htmlspecialchars($_SESSION['user_name']);?></p>
        </div>
    </div>
</div>

<div class="wt-main">

<!-- Stats globales -->
<div class="wt-grid-4 wt-fade" style="margin-bottom:28px">
    <?php
    $listeningH = floor(($global_stats['total_listening_time']??0)/3600);
    $listeningM = floor((($global_stats['total_listening_time']??0)%3600)/60);
    $listeningStr = $listeningH > 0 ? $listeningH.'h'.($listeningM>0?$listeningM.'m':'') : $listeningM.'m';
    foreach([
        ['fas fa-book-open',    'var(--g-primary)',  $global_stats['courses_started']??0,                          'Cours commencés'],
        ['fas fa-check-circle', 'var(--g-teacher)',  $global_stats['courses_completed']??0,                        'Cours terminés'],
        ['fas fa-clock',        'var(--g-accent)',   $listeningStr,                                                 "Temps d'écoute"],
        ['fas fa-star',         'linear-gradient(135deg,#4C1D95,#7C3AED)', ($global_stats['avg_quiz_score']??0)?($global_stats['avg_quiz_score'].'/10'):'—', 'Score moyen quiz'],
    ] as $s):?>
    <div class="wt-stat-card" style="--stat-accent:<?php echo $s[1];?>">
        <div class="wt-stat-icon" style="background:<?php echo $s[1];?>"><i class="<?php echo $s[0];?>"></i></div>
        <div><div class="wt-stat-value"><?php echo $s[2];?></div><div class="wt-stat-label"><?php echo $s[3];?></div></div>
    </div>
    <?php endforeach;?>
</div>

<!-- Progression par cours -->
<div class="wt-card wt-fade" style="margin-bottom:24px">
    <div class="wt-card-header">
        <span class="wt-card-title"><i class="fas fa-chart-line" style="color:var(--primary)"></i> Progression dans les cours</span>
    </div>
    <div class="wt-card-body" style="padding:0">
    <?php if(empty($student_progress)):?>
    <div class="wt-empty"><div class="wt-empty-icon">📚</div><h3>Aucun cours commencé</h3><p>Cet élève n'a pas encore commencé de cours.</p></div>
    <?php else: foreach($student_progress as $c):
        $pct = $c['completed'] ? 100 : min(95, $c['listened_time']>0 ? round($c['listened_time']/3600*100) : 0);
        $score = $c['quiz_score'];
        $sc = $score!==null ? ($score>=7?'wt-badge-green':($score>=5?'wt-badge-gold':'wt-badge-red')) : '';
    ?>
    <div style="display:flex;align-items:center;gap:14px;padding:14px 20px;border-bottom:1px solid var(--border)">
        <div style="flex:1;min-width:0">
            <div style="font-size:0.9rem;font-weight:800;color:var(--txt);margin-bottom:3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                <?php echo htmlspecialchars($c['course_title']);?>
            </div>
            <div style="font-size:0.75rem;color:var(--txt4);margin-bottom:8px">
                <?php echo htmlspecialchars(ucfirst($c['subject']));?> · <?php echo htmlspecialchars($c['grade_level']??'');?>
            </div>
            <div class="wt-progress"><div class="wt-progress-fill" style="width:<?php echo $pct;?>%"></div></div>
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex-shrink:0">
            <?php if($c['completed']):?>
                <span class="wt-badge wt-badge-green">✓ Terminé</span>
            <?php else:?>
                <span class="wt-badge wt-badge-gold">⏳ En cours</span>
            <?php endif;?>
            <?php if($score !== null):?>
                <span class="wt-badge <?php echo $sc;?>"><?php echo $score;?>/10</span>
            <?php endif;?>
        </div>
    </div>
    <?php endforeach; endif;?>
    </div>
</div>

<!-- Badges -->
<?php if(!empty($student_badges)):?>
<div class="wt-card wt-fade">
    <div class="wt-card-header">
        <span class="wt-card-title"><i class="fas fa-trophy" style="color:var(--accent-dark)"></i> Badges obtenus (<?php echo count($student_badges);?>)</span>
    </div>
    <div class="wt-card-body" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px">
        <?php foreach($student_badges as $b):?>
        <div style="display:flex;align-items:center;gap:10px;padding:10px 12px;background:var(--accent-bg);border-radius:var(--r);border:1px solid var(--accent)">
            <div style="font-size:1.5rem"><?php echo $b['icon']??'🏅';?></div>
            <div>
                <div style="font-size:0.85rem;font-weight:800;color:var(--txt)"><?php echo htmlspecialchars($b['name']);?></div>
                <div style="font-size:0.75rem;color:var(--txt4)"><?php echo $b['earned_at'] ? date('d/m/Y',strtotime($b['earned_at'])) : '—';?></div>
            </div>
        </div>
        <?php endforeach;?>
    </div>
</div>
<?php endif;?>

</div>
<?php include '../includes/footer.php';?>