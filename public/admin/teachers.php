<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php'); exit();
}

// Actions approve / reject / suspend
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid    = intval($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($uid && in_array($action, ['approve','reject','suspend'])) {
        if ($action === 'approve') {
            $pdo->prepare("UPDATE users SET is_active=1 WHERE id=? AND role='teacher'")->execute([$uid]);
            $pdo->prepare("INSERT INTO teacher_profiles (user_id,is_verified,created_at) VALUES (?,1,NOW()) ON DUPLICATE KEY UPDATE is_verified=1,updated_at=NOW()")->execute([$uid]);
        } else {
            $pdo->prepare("UPDATE users SET is_active=0 WHERE id=? AND role='teacher'")->execute([$uid]);
            $pdo->prepare("UPDATE teacher_profiles SET is_verified=0 WHERE user_id=?")->execute([$uid]);
        }
    }
    header('Location: teachers.php'); exit();
}

// EDUCLASS : pas de teacher_status dans users
// On utilise is_active (users) + is_verified (teacher_profiles)
$base = "
    SELECT u.id, u.first_name, u.last_name, u.email, u.is_active, u.created_at,
           COALESCE(tp.subjects_taught,'Non renseignee') as subjects_taught,
           COALESCE(tp.school_name,'Non renseignee')     as school_name,
           COALESCE(tp.is_verified, 0)                   as is_verified,
           COALESCE(tp.total_courses, 0)                 as total_courses
    FROM users u
    LEFT JOIN teacher_profiles tp ON tp.user_id = u.id
    WHERE u.role = 'teacher'
";

$pending  = $pdo->query($base . " AND u.is_active=0 AND COALESCE(tp.is_verified,0)=0 ORDER BY u.created_at DESC")->fetchAll();
$approved = $pdo->query($base . " AND u.is_active=1 AND tp.is_verified=1 ORDER BY u.first_name")->fetchAll();
$rejected = $pdo->query($base . " AND u.is_active=0 AND tp.is_verified IS NOT NULL ORDER BY u.created_at DESC")->fetchAll();


// Helper: décoder le JSON de subjects_taught
function parseSubjects($val) {
    if (empty($val) || $val === 'Non renseignee') return 'Non renseignée';
    $decoded = json_decode($val, true);
    if (is_array($decoded)) return implode(', ', $decoded);
    return $val ?: 'Non renseignée';
}

$page_title='Gestion enseignants - Admin'; $active_page='admin'; $depth='../';
include '../includes/navbar.php';
?>
<style>
.adm-header{background:linear-gradient(135deg,#7C3AED,#DB2777);padding:36px 28px;color:white}
.adm-header h1{color:white;margin-bottom:4px}
.adm-header p{color:rgba(255,255,255,.75)}
.t-card{background:var(--card);border:1.5px solid var(--border);border-radius:var(--r-xl);padding:20px;margin-bottom:14px;display:flex;gap:16px;align-items:flex-start;transition:all var(--t)}
.t-card:hover{border-color:var(--primary);box-shadow:var(--s-hover)}
.t-avatar{width:52px;height:52px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-size:1.3rem;font-weight:800;flex-shrink:0}
.t-info{flex:1}
.t-name{font-weight:800;font-size:1rem;color:var(--txt);margin-bottom:3px}
.t-meta{font-size:0.82rem;color:var(--txt4);margin-bottom:8px;line-height:1.8}
.t-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:var(--r-full);font-size:0.75rem;font-weight:800}
.badge-pending{background:#fef3c7;color:#92400e}
.badge-approved{background:#d1fae5;color:#065f46}
.badge-rejected{background:#fee2e2;color:#991b1b}
.t-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:6px}
.empty-state{text-align:center;padding:48px;color:var(--txt4)}
.tab-btns{display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap}
.tab-btn{padding:8px 20px;border-radius:var(--r-full);border:2px solid var(--border);background:var(--bg);font-weight:700;font-size:0.85rem;cursor:pointer;transition:all var(--t);color:var(--txt3)}
.tab-btn.active{border-color:var(--primary);background:var(--primary-bg);color:var(--primary)}
.tab-content{display:none}
.tab-content.active{display:block}
.cnt-badge{background:#ef4444;color:white;border-radius:10px;padding:1px 7px;font-size:0.7rem;font-weight:800;margin-left:5px}
.reject-form{display:none;width:100%;margin-top:12px;padding-top:12px;border-top:1px solid var(--border)}
.reject-form.show{display:block}
</style>

<div class="adm-header">
    <div style="max-width:920px;margin:0 auto">
        <h1>&#x1F468;&#x200D;&#x1F3EB; Gestion des enseignants</h1>
        <p>Validez ou refusez les candidatures d'enseignants</p>
    </div>
</div>

<div class="wt-main" style="max-width:920px">

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:24px">
    <?php foreach([
        [count($pending), 'En attente',  '#f59e0b', 'fas fa-hourglass-half'],
        [count($approved),'Approuves',   '#10b981', 'fas fa-check-circle'],
        [count($rejected),'Suspendus',   '#ef4444', 'fas fa-ban'],
    ] as $s): ?>
    <div style="background:var(--card);border:1px solid var(--border);border-radius:var(--r-xl);padding:18px;display:flex;gap:14px;align-items:center">
        <div style="width:44px;height:44px;border-radius:12px;background:<?php echo $s[2];?>22;display:flex;align-items:center;justify-content:center;font-size:1.2rem;color:<?php echo $s[2];?>">
            <i class="<?php echo $s[3];?>"></i>
        </div>
        <div>
            <div style="font-size:1.8rem;font-weight:800;color:var(--txt)"><?php echo $s[0];?></div>
            <div style="font-size:0.8rem;color:var(--txt4);font-weight:600"><?php echo $s[1];?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Tabs -->
<div class="tab-btns">
    <button class="tab-btn active" onclick="showTab('pending',this)">
        &#x23F3; En attente<?php if(count($pending)):?><span class="cnt-badge"><?php echo count($pending);?></span><?php endif;?>
    </button>
    <button class="tab-btn" onclick="showTab('approved',this)">&#x2705; Approuves</button>
    <button class="tab-btn" onclick="showTab('rejected',this)">&#x1F6AB; Suspendus</button>
</div>

<!-- EN ATTENTE -->
<div id="tab-pending" class="tab-content active">
<?php if(empty($pending)): ?>
<div class="empty-state"><div style="font-size:2.5rem;margin-bottom:12px">&#x2705;</div><p>Aucune candidature en attente</p></div>
<?php else: foreach($pending as $t):
    $init = strtoupper(substr($t['first_name'],0,1).substr($t['last_name'],0,1)); ?>
<div class="t-card wt-fade">
    <div class="t-avatar"><?php echo $init;?></div>
    <div class="t-info">
        <div class="t-name">
            <?php echo htmlspecialchars($t['first_name'].' '.$t['last_name']);?>
            <span class="t-badge badge-pending" style="margin-left:8px">En attente</span>
        </div>
        <div class="t-meta">
            &#x1F4E7; <?php echo htmlspecialchars($t['email']);?><br>
            &#x1F4DA; <?php echo htmlspecialchars(parseSubjects($t['subjects_taught']));?> &nbsp;&middot;&nbsp;
            &#x1F3EB; <?php echo htmlspecialchars($t['school_name']);?> &nbsp;&middot;&nbsp;
            &#x1F4C5; Inscrit le <?php echo date('d/m/Y',strtotime($t['created_at']));?>
        </div>
        <div class="t-actions">
            <form method="POST" style="display:inline" onsubmit="return confirm('Approuver cet enseignant ?')">
                <input type="hidden" name="user_id" value="<?php echo $t['id'];?>">
                <input type="hidden" name="action" value="approve">
                <button class="wt-btn wt-btn-sm" style="background:#10b981;color:white;border:none;cursor:pointer">
                    <i class="fas fa-check"></i> Approuver
                </button>
            </form>
            <button class="wt-btn wt-btn-sm wt-btn-ghost" onclick="showReject(<?php echo $t['id'];?>)">
                <i class="fas fa-times"></i> Refuser
            </button>
        </div>
        <div class="reject-form" id="reject-<?php echo $t['id'];?>">
            <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap">
                <input type="hidden" name="user_id" value="<?php echo $t['id'];?>">
                <input type="hidden" name="action" value="reject">
                <input type="text" name="note" class="wt-form-control" style="flex:1;min-width:200px"
                       placeholder="Motif du refus (optionnel)...">
                <button type="submit" class="wt-btn wt-btn-sm" style="background:#ef4444;color:white;border:none;cursor:pointer">
                    Confirmer le refus
                </button>
                <button type="button" class="wt-btn wt-btn-sm wt-btn-ghost"
                        onclick="document.getElementById('reject-<?php echo $t['id'];?>').classList.remove('show')">
                    Annuler
                </button>
            </form>
        </div>
    </div>
</div>
<?php endforeach; endif; ?>
</div>

<!-- APPROUVES -->
<div id="tab-approved" class="tab-content">
<?php if(empty($approved)): ?>
<div class="empty-state"><p>Aucun enseignant approuve</p></div>
<?php else: foreach($approved as $t):
    $init = strtoupper(substr($t['first_name'],0,1).substr($t['last_name'],0,1)); ?>
<div class="t-card">
    <div class="t-avatar" style="background:#10b981"><?php echo $init;?></div>
    <div class="t-info">
        <div class="t-name">
            <?php echo htmlspecialchars($t['first_name'].' '.$t['last_name']);?>
            <span class="t-badge badge-approved" style="margin-left:8px"><i class="fas fa-check-circle"></i> Approuve</span>
        </div>
        <div class="t-meta">
            &#x1F4E7; <?php echo htmlspecialchars($t['email']);?><br>
            &#x1F4DA; <?php echo htmlspecialchars(parseSubjects($t['subjects_taught']));?> &nbsp;&middot;&nbsp;
            &#x1F3EB; <?php echo htmlspecialchars($t['school_name']);?> &nbsp;&middot;&nbsp;
            <?php echo $t['total_courses'];?> cours publies
        </div>
        <div class="t-actions">
            <form method="POST" style="display:inline" onsubmit="return confirm('Suspendre cet enseignant ?')">
                <input type="hidden" name="user_id" value="<?php echo $t['id'];?>">
                <input type="hidden" name="action" value="suspend">
                <button class="wt-btn wt-btn-sm wt-btn-ghost" style="font-size:0.78rem">
                    <i class="fas fa-ban"></i> Suspendre
                </button>
            </form>
        </div>
    </div>
</div>
<?php endforeach; endif; ?>
</div>

<!-- SUSPENDUS -->
<div id="tab-rejected" class="tab-content">
<?php if(empty($rejected)): ?>
<div class="empty-state"><p>Aucun compte suspendu</p></div>
<?php else: foreach($rejected as $t):
    $init = strtoupper(substr($t['first_name'],0,1).substr($t['last_name'],0,1)); ?>
<div class="t-card">
    <div class="t-avatar" style="background:#ef4444"><?php echo $init;?></div>
    <div class="t-info">
        <div class="t-name">
            <?php echo htmlspecialchars($t['first_name'].' '.$t['last_name']);?>
            <span class="t-badge badge-rejected" style="margin-left:8px"><i class="fas fa-ban"></i> Suspendu</span>
        </div>
        <div class="t-meta">
            &#x1F4E7; <?php echo htmlspecialchars($t['email']);?> &nbsp;&middot;&nbsp;
            &#x1F4DA; <?php echo htmlspecialchars(parseSubjects($t['subjects_taught']));?>
        </div>
        <div class="t-actions">
            <form method="POST" style="display:inline" onsubmit="return confirm('Re-approuver cet enseignant ?')">
                <input type="hidden" name="user_id" value="<?php echo $t['id'];?>">
                <input type="hidden" name="action" value="approve">
                <button class="wt-btn wt-btn-sm" style="background:#10b981;color:white;border:none;cursor:pointer;font-size:0.78rem">
                    <i class="fas fa-undo"></i> Re-approuver
                </button>
            </form>
        </div>
    </div>
</div>
<?php endforeach; endif; ?>
</div>

</div>

<script>
function showTab(name,btn){
    document.querySelectorAll('.tab-content').forEach(function(e){e.classList.remove('active');});
    document.querySelectorAll('.tab-btn').forEach(function(e){e.classList.remove('active');});
    document.getElementById('tab-'+name).classList.add('active');
    btn.classList.add('active');
}
function showReject(id){
    document.getElementById('reject-'+id).classList.add('show');
}
</script>

<?php include '../includes/footer.php'; ?>