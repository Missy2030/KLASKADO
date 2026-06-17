<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: ../login.php'); exit(); }

$search = trim($_GET['search'] ?? '');
$grade_f = $_GET['grade'] ?? '';
$sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.grade, u.level, u.experience,
        COUNT(DISTINCT up.course_id) as courses_started,
        SUM(CASE WHEN up.completed=1 THEN 1 ELSE 0 END) as courses_completed,
        COUNT(DISTINCT qa.id) as quizzes_taken,
        ROUND(AVG(qa.score),1) as avg_quiz,
        MAX(up.updated_at) as last_activity
        FROM users u
        LEFT JOIN user_progress up ON u.id=up.user_id
        LEFT JOIN quiz_attempts qa ON u.id=qa.user_id
        WHERE u.role='student'";
$params=[];
if ($search) { $sql.=" AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)"; $params[]="%$search%"; $params[]="%$search%"; $params[]="%$search%"; }
if ($grade_f) { $sql.=" AND u.grade=?"; $params[]=$grade_f; }
$sql.=" GROUP BY u.id ORDER BY u.experience DESC";
try { $stmt=$pdo->prepare($sql); $stmt->execute($params); $students=$stmt->fetchAll(); }
catch (Exception $e) { $students=[]; }
$grades=['6ème','5ème','4ème','3ème','2nde','1ère','Terminale'];

$page_title = "Suivi des élèves — Admin"; $active_page = 'admin'; $depth = '../';
include '../includes/navbar.php';
?>
<div class="wt-page-header" style="background:linear-gradient(135deg,#7C3AED 0%,#DB2777 100%);">
    <div class="wt-page-header-inner"><h1>👁️ Suivi des élèves</h1><p><?php echo count($students); ?> élève(s) — progression détaillée</p></div>
</div>
<main class="wt-main">
    <div class="wt-card" style="margin-bottom:24px;"><div class="wt-card-body">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
            <div style="flex:2;min-width:200px;"><label class="wt-form-label">Rechercher un élève</label><input type="text" name="search" class="wt-form-control" placeholder="Nom, prénom, email..." value="<?php echo htmlspecialchars($search); ?>"></div>
            <div style="flex:1;min-width:140px;">
                <label class="wt-form-label">Classe</label>
                <select name="grade" class="wt-form-control"><option value="">Toutes</option><?php foreach ($grades as $g): ?><option value="<?php echo $g; ?>" <?php echo $grade_f===$g?'selected':''; ?>><?php echo $g; ?></option><?php endforeach; ?></select>
            </div>
            <div><button type="submit" class="wt-btn wt-btn-primary"><i class="fas fa-search"></i> Rechercher</button></div>
        </form>
    </div></div>

    <div class="wt-card"><div class="wt-card-body" style="padding:0;">
        <?php if (empty($students)): ?>
        <div class="wt-empty"><div class="wt-empty-icon">🎓</div><h3>Aucun élève trouvé</h3></div>
        <?php else: ?>
        <table class="wt-table">
            <thead><tr><th>Élève</th><th>Classe</th><th>Niveau</th><th>Cours commencés</th><th>Cours terminés</th><th>Quiz</th><th>Moy. quiz</th><th>Dernière activité</th></tr></thead>
            <tbody>
            <?php foreach ($students as $s): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:36px;height:36px;border-radius:50%;background:var(--gradient-primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.9rem;flex-shrink:0;"><?php echo strtoupper(substr($s['first_name'],0,1)); ?></div>
                        <div><div style="font-weight:700;color:var(--gray-800);"><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?></div><div style="font-size:0.8rem;color:var(--gray-400);"><?php echo htmlspecialchars($s['email']); ?></div></div>
                    </div>
                </td>
                <td><span class="wt-badge wt-badge-blue"><?php echo htmlspecialchars($s['grade']??'—'); ?></span></td>
                <td><span class="wt-badge wt-badge-purple">Niv. <?php echo $s['level']??1; ?></span></td>
                <td style="font-weight:700;"><?php echo $s['courses_started']; ?></td>
                <td><span style="color:var(--secondary);font-weight:700;"><?php echo $s['courses_completed']; ?></span></td>
                <td><?php echo $s['quizzes_taken']; ?></td>
                <td><?php $avg=$s['avg_quiz']??0; $color=$avg>=7?'var(--secondary)':($avg>=5?'#F59E0B':'var(--danger)'); ?><strong style="color:<?php echo $color; ?>"><?php echo $avg>0?$avg.'/10':'—'; ?></strong></td>
                <td style="font-size:0.85rem;color:var(--gray-400);"><?php echo $s['last_activity']?date('d/m/Y',strtotime($s['last_activity'])):'Jamais'; ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div></div>
</main>
<?php include '../includes/footer.php'; ?>