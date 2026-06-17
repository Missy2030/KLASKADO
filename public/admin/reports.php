<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: ../login.php'); exit(); }

try {
    $total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
    $total_courses = $pdo->query("SELECT COUNT(*) FROM courses WHERE is_active=1")->fetchColumn();
    $total_quizzes = $pdo->query("SELECT COUNT(*) FROM quiz_attempts")->fetchColumn();
    $avg_score = $pdo->query("SELECT ROUND(AVG(score),1) FROM quiz_attempts")->fetchColumn() ?? 0;
    $total_completions = $pdo->query("SELECT COUNT(*) FROM user_progress WHERE completed=1")->fetchColumn();

    // Par matière
    $by_subject = $pdo->query("SELECT subject, COUNT(*) as total, AVG(up.quiz_score) as avg_score
        FROM courses c LEFT JOIN user_progress up ON c.id=up.course_id
        WHERE c.is_active=1 GROUP BY c.subject ORDER BY total DESC")->fetchAll();

    // Par classe
    $by_grade = $pdo->query("SELECT grade, COUNT(DISTINCT u.id) as students
        FROM users u WHERE u.role='student' AND grade IS NOT NULL
        GROUP BY grade ORDER BY grade")->fetchAll();

    // Top élèves
    $top_students = $pdo->query("SELECT u.first_name, u.last_name, u.experience, u.level,
        COUNT(DISTINCT up.course_id) as courses_done
        FROM users u LEFT JOIN user_progress up ON u.id=up.user_id AND up.completed=1
        WHERE u.role='student' GROUP BY u.id ORDER BY u.experience DESC LIMIT 8")->fetchAll();

} catch (Exception $e) {
    $by_subject=[]; $by_grade=[]; $top_students=[];
    $total_users=$total_courses=$total_quizzes=$avg_score=$total_completions=0;
}

$page_title = "Rapports — Admin"; $active_page = 'admin'; $depth = '../';
include '../includes/navbar.php';
?>
<div class="wt-page-header" style="background:linear-gradient(135deg,#7C3AED 0%,#DB2777 100%);">
    <div class="wt-page-header-inner"><h1>📊 Rapports & Statistiques</h1><p>Vue d'ensemble des performances de la plateforme</p></div>
</div>
<main class="wt-main">
    <!-- KPI -->
    <div class="wt-grid-4" style="margin-bottom:32px;">
        <div class="wt-stat-card"><div class="wt-stat-icon" style="background:var(--gradient-primary)"><i class="fas fa-users"></i></div><div><div class="wt-stat-value"><?php echo $total_users; ?></div><div class="wt-stat-label">Élèves actifs</div></div></div>
        <div class="wt-stat-card"><div class="wt-stat-icon" style="background:linear-gradient(135deg,#10B981,#0D9488)"><i class="fas fa-check-double"></i></div><div><div class="wt-stat-value"><?php echo $total_completions; ?></div><div class="wt-stat-label">Cours complétés</div></div></div>
        <div class="wt-stat-card"><div class="wt-stat-icon" style="background:linear-gradient(135deg,#F59E0B,#F97316)"><i class="fas fa-clipboard-check"></i></div><div><div class="wt-stat-value"><?php echo $total_quizzes; ?></div><div class="wt-stat-label">Quiz passés</div></div></div>
        <div class="wt-stat-card"><div class="wt-stat-icon" style="background:linear-gradient(135deg,#8B5CF6,#EC4899)"><i class="fas fa-star"></i></div><div><div class="wt-stat-value"><?php echo $avg_score; ?>/10</div><div class="wt-stat-label">Score moyen</div></div></div>
    </div>

    <div class="wt-grid-2" style="margin-bottom:24px;">
        <!-- Par matière -->
        <div class="wt-card">
            <div class="wt-card-header"><span class="wt-card-title"><i class="fas fa-book" style="color:var(--primary);"></i> Répartition par matière</span></div>
            <div class="wt-card-body">
                <?php if (empty($by_subject)): ?>
                <div class="wt-empty"><div class="wt-empty-icon">📚</div><p>Pas encore de données</p></div>
                <?php else: ?>
                <?php
                $icons = ['français'=>'📝','maths'=>'🔢','english'=>'🗣️','svt'=>'🧬','physique'=>'⚛️','histoire'=>'📚','philosophy'=>'🤔','other'=>'✨'];
                foreach ($by_subject as $s):
                    $pct = $total_courses > 0 ? round(($s['total']/$total_courses)*100) : 0;
                ?>
                <div style="margin-bottom:16px;">
                    <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                        <span style="font-weight:700;color:var(--gray-800);"><?php echo ($icons[$s['subject']]??'📖').' '.ucfirst($s['subject']); ?></span>
                        <span style="font-size:0.85rem;color:var(--gray-500);"><?php echo $s['total']; ?> cours · score moy. <?php echo round($s['avg_score']??0,1); ?>/10</span>
                    </div>
                    <div class="wt-progress"><div class="wt-progress-fill" style="width:<?php echo $pct; ?>%"></div></div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Top élèves -->
        <div class="wt-card">
            <div class="wt-card-header"><span class="wt-card-title"><i class="fas fa-trophy" style="color:#F59E0B;"></i> Top élèves</span></div>
            <div class="wt-card-body" style="padding:0;">
                <?php if (empty($top_students)): ?>
                <div class="wt-empty"><div class="wt-empty-icon">🏆</div><p>Pas encore de données</p></div>
                <?php else: ?>
                <table class="wt-table">
                    <thead><tr><th>#</th><th>Élève</th><th>Niveau</th><th>Cours finis</th><th>XP</th></tr></thead>
                    <tbody>
                    <?php foreach ($top_students as $i => $s): ?>
                    <tr>
                        <td style="font-weight:800;color:<?php echo $i===0?'#F59E0B':($i===1?'#94A3B8':($i===2?'#CD7C2F':'var(--gray-500)')); ?>;"><?php echo $i+1; ?></td>
                        <td style="font-weight:700;color:var(--gray-800);"><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?></td>
                        <td><span class="wt-badge wt-badge-purple">Niv. <?php echo $s['level']??1; ?></span></td>
                        <td><?php echo $s['courses_done']; ?></td>
                        <td style="font-weight:700;color:var(--primary);"><?php echo number_format($s['experience']??0); ?> XP</td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Par classe -->
    <?php if (!empty($by_grade)): ?>
    <div class="wt-card">
        <div class="wt-card-header"><span class="wt-card-title"><i class="fas fa-graduation-cap" style="color:var(--secondary);"></i> Élèves par classe</span></div>
        <div class="wt-card-body" style="display:flex;gap:16px;flex-wrap:wrap;">
            <?php foreach ($by_grade as $g): ?>
            <div style="background:var(--gray-50);border-radius:12px;padding:16px 20px;text-align:center;min-width:100px;">
                <div style="font-size:1.6rem;font-weight:800;color:var(--primary);"><?php echo $g['students']; ?></div>
                <div style="font-size:0.85rem;color:var(--gray-500);font-weight:600;"><?php echo htmlspecialchars($g['grade']); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</main>
<?php include '../includes/footer.php'; ?>