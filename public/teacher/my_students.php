<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') { header('Location: ../login.php'); exit(); }

$teacher_id = $_SESSION['user_id'];
try {
    $students = $pdo->prepare("
        SELECT u.first_name, u.last_name, u.email, u.grade, u.level,
               COUNT(DISTINCT up.course_id) as courses_followed,
               SUM(CASE WHEN up.completed=1 THEN 1 ELSE 0 END) as completed,
               ROUND(AVG(up.quiz_score),1) as avg_score,
               MAX(up.updated_at) as last_seen
        FROM users u
        JOIN user_progress up ON u.id=up.user_id
        JOIN courses c ON up.course_id=c.id AND c.teacher_id=?
        WHERE u.role='student'
        GROUP BY u.id ORDER BY last_seen DESC
    ");
    $students->execute([$teacher_id]); $students=$students->fetchAll();
} catch (Exception $e) { $students=[]; }

$page_title = "Mes élèves — Enseignant"; $active_page = 'teacher'; $depth = '../';
include '/includes/navbar.php';
?>
<div class="wt-page-header" style="background:linear-gradient(135deg,#0891B2 0%,#0D9488 100%);">
    <div class="wt-page-header-inner"><h1>🎓 Mes élèves</h1><p><?php echo count($students); ?> élève(s) suivent vos cours</p></div>
</div>
<main class="wt-main">
    <div class="wt-card"><div class="wt-card-body" style="padding:0;">
        <?php if (empty($students)): ?>
        <div class="wt-empty"><div class="wt-empty-icon">🎓</div><h3>Aucun élève pour l'instant</h3><p>Ils apparaîtront ici quand ils consulteront vos cours.</p></div>
        <?php else: ?>
        <table class="wt-table">
            <thead><tr><th>Élève</th><th>Classe</th><th>Cours suivis</th><th>Terminés</th><th>Moy. quiz</th><th>Dernière activité</th></tr></thead>
            <tbody>
            <?php foreach ($students as $s): ?>
            <tr>
                <td><div style="display:flex;align-items:center;gap:10px;"><div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#0891B2,#0D9488);color:white;display:flex;align-items:center;justify-content:center;font-weight:800;flex-shrink:0;"><?php echo strtoupper(substr($s['first_name'],0,1)); ?></div><div style="font-weight:700;color:var(--gray-800);"><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?></div></div></td>
                <td><span class="wt-badge wt-badge-blue"><?php echo htmlspecialchars($s['grade']??'—'); ?></span></td>
                <td style="font-weight:700;"><?php echo $s['courses_followed']; ?></td>
                <td><span style="color:var(--secondary);font-weight:700;"><?php echo $s['completed']; ?></span></td>
                <td><?php $avg=$s['avg_score']??0; $color=$avg>=7?'var(--secondary)':($avg>=5?'#F59E0B':'var(--danger)'); ?><strong style="color:<?php echo $color; ?>"><?php echo $avg>0?$avg.'/10':'—'; ?></strong></td>
                <td style="font-size:0.85rem;color:var(--gray-400);"><?php echo $s['last_seen']?date('d/m/Y',strtotime($s['last_seen'])):'—'; ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div></div>
</main>
<?php include '../includes/footer.php'; ?>