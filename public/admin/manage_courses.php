<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php'); exit();
}

$success = $error = '';

// Ajout d'un cours
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        try {
            $stmt = $pdo->prepare("INSERT INTO courses (title, description, subject, grade_level, audio_url, is_active, is_downloadable, created_at) VALUES (?,?,?,?,?,1,?,NOW())");
            $stmt->execute([$_POST['title'], $_POST['description'], $_POST['subject'], $_POST['grade_level'], $_POST['video_url'], isset($_POST['downloadable'])?1:0]);
            $success = "Cours ajouté avec succès !";
        } catch (Exception $e) { $error = "Erreur : " . $e->getMessage(); }
    } elseif ($_POST['action'] === 'delete' && isset($_POST['course_id'])) {
        try {
            $pdo->prepare("UPDATE courses SET is_active=0 WHERE id=?")->execute([$_POST['course_id']]);
            $success = "Cours désactivé.";
        } catch (Exception $e) { $error = "Erreur : " . $e->getMessage(); }
    } elseif ($_POST['action'] === 'toggle' && isset($_POST['course_id'])) {
        try {
            $pdo->prepare("UPDATE courses SET is_active = NOT is_active WHERE id=?")->execute([$_POST['course_id']]);
            $success = "Statut modifié.";
        } catch (Exception $e) { $error = "Erreur."; }
    }
}

// Filtres
$search = trim($_GET['search'] ?? '');
$subject_f = $_GET['subject'] ?? '';
$grade_f = $_GET['grade'] ?? '';

$sql = "SELECT *, (SELECT COUNT(*) FROM user_progress WHERE course_id=courses.id) as enrolled FROM courses WHERE 1=1";
$params = [];
if ($search) { $sql .= " AND (title LIKE ? OR description LIKE ?)"; $params[]="%$search%"; $params[]="%$search%"; }
if ($subject_f) { $sql .= " AND subject=?"; $params[]=$subject_f; }
if ($grade_f) { $sql .= " AND grade_level=?"; $params[]=$grade_f; }
$sql .= " ORDER BY created_at DESC";

try { $stmt=$pdo->prepare($sql); $stmt->execute($params); $courses=$stmt->fetchAll(); }
catch (Exception $e) { $courses=[]; }

$subjects = ['français','maths','english','svt','physique','histoire','philosophy','spanish','pct','other'];
$grades = ['6ème','5ème','4ème','3ème','2nde','1ère','Terminale','Tous niveaux'];

$page_title = "Gestion des cours — Admin"; $active_page = 'admin'; $depth = '../';
include '../includes/navbar.php';
?>
<div class="wt-page-header" style="background:linear-gradient(135deg,#7C3AED 0%,#DB2777 100%);">
    <div class="wt-page-header-inner" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
        <div>
            <h1>📚 Gestion des cours</h1>
            <p><?php echo count($courses); ?> cours trouvés</p>
        </div>
        <button onclick="document.getElementById('modal-add').style.display='flex'" class="wt-btn" style="background:white;color:#7C3AED;font-weight:800;">
            <i class="fas fa-plus"></i> Ajouter un cours
        </button>
    </div>
</div>

<main class="wt-main">

<?php if ($success): ?><div class="wt-alert wt-alert-success"><i class="fas fa-check-circle"></i><?php echo $success; ?></div><?php endif; ?>
<?php if ($error): ?><div class="wt-alert wt-alert-error"><i class="fas fa-exclamation-circle"></i><?php echo $error; ?></div><?php endif; ?>

    <!-- Filtres -->
    <div class="wt-card" style="margin-bottom:24px;">
        <div class="wt-card-body">
            <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                <div style="flex:2;min-width:200px;">
                    <label class="wt-form-label">Rechercher</label>
                    <input type="text" name="search" class="wt-form-control" placeholder="Titre, description..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div style="flex:1;min-width:140px;">
                    <label class="wt-form-label">Matière</label>
                    <select name="subject" class="wt-form-control">
                        <option value="">Toutes</option>
                        <?php foreach ($subjects as $s): ?><option value="<?php echo $s; ?>" <?php echo $subject_f===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div style="flex:1;min-width:140px;">
                    <label class="wt-form-label">Classe</label>
                    <select name="grade" class="wt-form-control">
                        <option value="">Toutes</option>
                        <?php foreach ($grades as $g): ?><option value="<?php echo $g; ?>" <?php echo $grade_f===$g?'selected':''; ?>><?php echo $g; ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><button type="submit" class="wt-btn wt-btn-primary"><i class="fas fa-search"></i> Filtrer</button></div>
                <?php if ($search||$subject_f||$grade_f): ?><div><a href="manage_courses.php" class="wt-btn wt-btn-outline">✕ Effacer</a></div><?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Table des cours -->
    <div class="wt-card">
        <div class="wt-card-body" style="padding:0;">
            <?php if (empty($courses)): ?>
            <div class="wt-empty"><div class="wt-empty-icon">📚</div><h3>Aucun cours trouvé</h3><p>Ajoutez votre premier cours ou modifiez les filtres.</p></div>
            <?php else: ?>
            <table class="wt-table">
                <thead><tr><th>Cours</th><th>Matière</th><th>Classe</th><th>Élèves</th><th>Statut</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($courses as $c): ?>
                <tr>
                    <td><div style="font-weight:700;color:var(--gray-800);"><?php echo htmlspecialchars($c['title']); ?></div><div style="font-size:0.8rem;color:var(--gray-400);margin-top:2px;"><?php echo htmlspecialchars(substr($c['description']??'',0,60)).'...'; ?></div></td>
                    <td><span class="wt-badge wt-badge-blue"><?php echo htmlspecialchars($c['subject']); ?></span></td>
                    <td><span class="wt-badge wt-badge-purple"><?php echo htmlspecialchars($c['grade_level']??'—'); ?></span></td>
                    <td><strong style="color:var(--gray-800);"><?php echo $c['enrolled']; ?></strong></td>
                    <td>
                        <?php if ($c['is_active']): ?>
                        <span class="wt-badge wt-badge-green">✓ Actif</span>
                        <?php else: ?>
                        <span class="wt-badge wt-badge-red">✕ Inactif</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="../course.php?id=<?php echo $c['id']; ?>" class="wt-action-btn wt-action-view" title="Voir"><i class="fas fa-eye"></i></a>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="course_id" value="<?php echo $c['id']; ?>">
                                <button type="submit" class="wt-action-btn wt-action-edit" title="Activer/Désactiver"><i class="fas fa-power-off"></i></button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Désactiver ce cours ?')" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="course_id" value="<?php echo $c['id']; ?>">
                                <button type="submit" class="wt-action-btn wt-action-delete" title="Supprimer"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Modal Ajout de cours -->
<div id="modal-add" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;padding:20px;">
    <div style="background:white;border-radius:20px;padding:32px;width:100%;max-width:580px;max-height:90vh;overflow-y:auto;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
            <h3 style="font-size:1.3rem;font-weight:800;color:var(--gray-800);">➕ Ajouter un cours</h3>
            <button onclick="document.getElementById('modal-add').style.display='none'" style="background:var(--gray-100);border:none;width:36px;height:36px;border-radius:50%;cursor:pointer;font-size:1.1rem;">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="wt-form-group"><label class="wt-form-label">Titre du cours *</label><input type="text" name="title" class="wt-form-control" required placeholder="Ex: Fonctions du 2nd degré"></div>
            <div class="wt-form-group"><label class="wt-form-label">Description</label><textarea name="description" class="wt-form-control" rows="3" placeholder="Brève description du cours..."></textarea></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="wt-form-group">
                    <label class="wt-form-label">Matière *</label>
                    <select name="subject" class="wt-form-control" required>
                        <option value="">Choisir...</option>
                        <?php foreach ($subjects as $s): ?><option value="<?php echo $s; ?>"><?php echo ucfirst($s); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="wt-form-group">
                    <label class="wt-form-label">Classe *</label>
                    <select name="grade_level" class="wt-form-control" required>
                        <option value="">Choisir...</option>
                        <?php foreach ($grades as $g): ?><option value="<?php echo $g; ?>"><?php echo $g; ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="wt-form-group"><label class="wt-form-label">URL de la vidéo (YouTube embed)</label><input type="url" name="video_url" class="wt-form-control" placeholder="https://www.youtube.com/embed/..."></div>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:20px;">
                <input type="checkbox" name="downloadable" id="dl" style="width:18px;height:18px;">
                <label for="dl" style="font-weight:600;color:var(--gray-700);cursor:pointer;">Autoriser le téléchargement hors-ligne</label>
            </div>
            <div style="display:flex;gap:12px;">
                <button type="submit" class="wt-btn wt-btn-primary" style="flex:1;">✓ Ajouter le cours</button>
                <button type="button" onclick="document.getElementById('modal-add').style.display='none'" class="wt-btn wt-btn-outline">Annuler</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
