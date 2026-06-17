<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php'); exit();
}
try {
    $stats = [];
    $stats['users']    = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
    $stats['teachers'] = $pdo->query("SELECT COUNT(*) FROM users u JOIN teacher_profiles tp ON tp.user_id=u.id WHERE u.role='teacher' AND u.is_active=1 AND tp.is_verified=1")->fetchColumn();
    $stats['pending']  = $pdo->query("SELECT COUNT(*) FROM users u LEFT JOIN teacher_profiles tp ON tp.user_id=u.id WHERE u.role='teacher' AND u.is_active=0 AND COALESCE(tp.is_verified,0)=0")->fetchColumn();
    $stats['courses']  = $pdo->query("SELECT COUNT(*) FROM courses WHERE is_active=1")->fetchColumn();
    $stats['quizzes']  = $pdo->query("SELECT COUNT(*) FROM quiz_attempts")->fetchColumn();
    $recent_users = $pdo->query("SELECT id, first_name, last_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 8")->fetchAll();
    $top_courses = $pdo->query("SELECT title, subject, view_count as followers FROM courses WHERE is_active=1 ORDER BY view_count DESC LIMIT 5")->fetchAll();
} catch (Exception $e) {
    $stats = ['users'=>0,'teachers'=>0,'courses'=>0,'quizzes'=>0];
    $recent_users = []; $top_courses = [];
}
$page_title = "Administration — WaveTalk Édu";
$active_page = 'admin'; $depth = '../';
include '../includes/navbar.php';
?>
<div class="wt-page-header" style="background:linear-gradient(135deg,#7C3AED 0%,#DB2777 100%);">
    <div class="wt-page-header-inner">
        <div style="display:flex;align-items:center;gap:16px;">
            <div style="width:54px;height:54px;background:rgba(255,255,255,0.2);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.6rem;">⚙️</div>
            <div>
                <h1>Tableau de bord Admin</h1>
                <p>Bonjour <?php echo htmlspecialchars($_SESSION['user_name']); ?> — Vue d'ensemble de la plateforme</p>
            </div>
        </div>
    </div>
</div>
<main class="wt-main">
    <div class="wt-grid-4" style="margin-bottom:32px;">
        <a href="view_progress.php" style="text-decoration:none;">
        <div class="wt-stat-card" style="cursor:pointer;transition:transform .2s,box-shadow .2s" onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 30px rgba(0,0,0,0.12)'" onmouseout="this.style.transform='';this.style.boxShadow=''"><div class="wt-stat-icon" style="background:var(--gradient-primary)"><i class="fas fa-user-graduate"></i></div><div><div class="wt-stat-value"><?php echo $stats['users']; ?></div><div class="wt-stat-label">Élèves inscrits</div></div></div>
        </a>
        <a href="teachers.php" style="text-decoration:none;">
        <div class="wt-stat-card" style="cursor:pointer;transition:transform .2s,box-shadow .2s" onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 30px rgba(0,0,0,0.12)'" onmouseout="this.style.transform='';this.style.boxShadow=''"><div class="wt-stat-icon" style="background:linear-gradient(135deg,#0891B2,#0D9488)"><i class="fas fa-chalkboard-teacher"></i></div><div><div class="wt-stat-value"><?php echo $stats['teachers']; ?></div><div class="wt-stat-label">Enseignants</div></div></div>
        </a>
        <a href="manage_courses.php" style="text-decoration:none;">
        <div class="wt-stat-card" style="cursor:pointer;transition:transform .2s,box-shadow .2s" onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 30px rgba(0,0,0,0.12)'" onmouseout="this.style.transform='';this.style.boxShadow=''"><div class="wt-stat-icon" style="background:linear-gradient(135deg,#D97706,#DC2626)"><i class="fas fa-book-open"></i></div><div><div class="wt-stat-value"><?php echo $stats['courses']; ?></div><div class="wt-stat-label">Cours actifs</div></div></div>
        </a>
        <a href="reports.php" style="text-decoration:none;">
        <div class="wt-stat-card" style="cursor:pointer;transition:transform .2s,box-shadow .2s" onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 30px rgba(0,0,0,0.12)'" onmouseout="this.style.transform='';this.style.boxShadow=''"><div class="wt-stat-icon" style="background:linear-gradient(135deg,#F59E0B,#EF4444)"><i class="fas fa-check-circle"></i></div><div><div class="wt-stat-value"><?php echo $stats['quizzes']; ?></div><div class="wt-stat-label">Quiz passés</div></div></div>
        </a>
    </div>
    <div class="wt-grid-3" style="margin-bottom:32px;">
        <?php
        $shortcuts = [
            ['manage_courses.php','📚','Gérer les cours','Ajouter, modifier, supprimer','59,130,246'],
            ['teachers.php','👨‍🏫','Enseignants en attente','Valider les candidatures','139,92,246'],
            ['reports.php','📊','Rapports','Statistiques & exports','16,185,129'],
        ];
        foreach($shortcuts as $s):
        ?>
        <a href="<?php echo $s[0]; ?>" style="text-decoration:none;">
            <div class="wt-card" style="padding:24px;display:flex;align-items:center;gap:16px;cursor:pointer;transition:all 0.2s;" onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 30px rgba(0,0,0,0.12)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
                <div style="width:48px;height:48px;background:rgba(<?php echo $s[4]; ?>,0.1);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0;"><?php echo $s[1]; ?></div>
                <div style="flex:1"><div style="font-weight:800;color:var(--gray-800);margin-bottom:2px;"><?php echo $s[2]; ?></div><div style="font-size:0.85rem;color:var(--gray-500);"><?php echo $s[3]; ?></div></div>
                <i class="fas fa-chevron-right" style="color:var(--gray-300);"></i>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="wt-grid-2">
        <div class="wt-card">
            <div class="wt-card-header">
                <span class="wt-card-title"><i class="fas fa-users" style="color:var(--primary);"></i> Derniers inscrits</span>
                <a href="view_progress.php" class="wt-btn wt-btn-outline" style="padding:6px 14px;font-size:0.85rem;">Voir tout</a>
            </div>
            <div class="wt-card-body" style="padding:0;">
                <?php if (empty($recent_users)): ?><div class="wt-empty"><div class="wt-empty-icon">👤</div><p>Aucun utilisateur</p></div>
                <?php else: ?>
                <table class="wt-table"><thead><tr><th>Nom</th><th>Rôle</th><th>Date</th></tr></thead><tbody>
                <?php foreach ($recent_users as $u): $roleMap=['student'=>['🎓','blue'],'teacher'=>['👨‍🏫','purple'],'parent'=>['👪','orange'],'admin'=>['⚙️','red']]; $r=$roleMap[$u['role']]??['?','blue']; ?>
                <tr>
                    <td><div style="font-weight:700;color:var(--gray-800);"><?php echo htmlspecialchars($u['first_name'].' '.$u['last_name']); ?></div><div style="font-size:0.8rem;color:var(--gray-400);"><?php echo htmlspecialchars($u['email']); ?></div></td>
                    <td><span class="wt-badge wt-badge-<?php echo $r[1]; ?>"><?php echo $r[0].' '.$u['role']; ?></span></td>
                    <td style="color:var(--gray-400);font-size:0.85rem;"><?php echo date('d/m/Y',strtotime($u['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?></tbody></table>
                <?php endif; ?>
            </div>
        </div>
        <div class="wt-card">
            <div class="wt-card-header"><span class="wt-card-title"><i class="fas fa-fire" style="color:#F59E0B;"></i> Cours populaires</span></div>
            <div class="wt-card-body">
                <?php if (empty($top_courses)): ?><div class="wt-empty"><div class="wt-empty-icon">📚</div><p>Aucun cours encore</p></div>
                <?php else: ?>
                <?php foreach ($top_courses as $i => $c): ?>
                <div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--gray-100);">
                    <div style="width:32px;height:32px;border-radius:8px;background:var(--gradient-primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.9rem;flex-shrink:0;"><?php echo $i+1; ?></div>
                    <div style="flex:1;min-width:0;"><div style="font-weight:700;color:var(--gray-800);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars($c['title']); ?></div><div style="font-size:0.8rem;color:var(--gray-500);"><?php echo htmlspecialchars($c['subject']); ?></div></div>
                    <span class="wt-badge wt-badge-green"><?php echo $c['followers']; ?> élèves</span>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?>v