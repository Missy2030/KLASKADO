<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: ../login.php'); exit(); }

$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        try {
            $pdo->prepare("INSERT INTO schools (name, city, contact_email, license_type, license_expires, is_active, created_at) VALUES (?,?,?,?,?,1,NOW())")
                ->execute([$_POST['name'], $_POST['city'], $_POST['email'], $_POST['license_type'], $_POST['expires']]);
            $success = "École ajoutée avec succès !";
        } catch (Exception $e) { $error = "Erreur : ".$e->getMessage(); }
    }
}

try {
    // Try schools table, fallback gracefully
    $schools = $pdo->query("SELECT * FROM schools ORDER BY created_at DESC")->fetchAll();
} catch (Exception $e) { $schools = []; }

$page_title = "Gestion des écoles — Admin"; $active_page = 'admin'; $depth = '../';
include '../includes/navbar.php';
?>
<div class="wt-page-header" style="background:linear-gradient(135deg,#7C3AED 0%,#DB2777 100%);">
    <div class="wt-page-header-inner" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
        <div><h1>🏫 Gestion des écoles</h1><p><?php echo count($schools); ?> établissement(s) enregistré(s)</p></div>
        <button onclick="document.getElementById('modal-add').style.display='flex'" class="wt-btn" style="background:white;color:#7C3AED;font-weight:800;"><i class="fas fa-plus"></i> Ajouter une école</button>
    </div>
</div>
<main class="wt-main">
<?php if ($success): ?><div class="wt-alert wt-alert-success"><i class="fas fa-check-circle"></i><?php echo $success; ?></div><?php endif; ?>
<?php if ($error): ?><div class="wt-alert wt-alert-error"><i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <?php if (empty($schools)): ?>
    <div class="wt-card"><div class="wt-card-body">
        <div class="wt-empty"><div class="wt-empty-icon">🏫</div><h3>Aucune école enregistrée</h3><p>Ajoutez le premier établissement partenaire.</p></div>
    </div></div>
    <?php else: ?>
    <div class="wt-card">
        <div class="wt-card-body" style="padding:0;">
            <table class="wt-table">
                <thead><tr><th>École</th><th>Ville</th><th>Licence</th><th>Expiration</th><th>Statut</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($schools as $s): ?>
                <tr>
                    <td><div style="font-weight:700;color:var(--gray-800);"><?php echo htmlspecialchars($s['name']); ?></div><div style="font-size:0.8rem;color:var(--gray-400);"><?php echo htmlspecialchars($s['contact_email']??''); ?></div></td>
                    <td><?php echo htmlspecialchars($s['city']??'—'); ?></td>
                    <td><span class="wt-badge wt-badge-purple"><?php echo htmlspecialchars($s['license_type']??'Basique'); ?></span></td>
                    <td style="color:var(--gray-500);font-size:0.9rem;"><?php echo isset($s['license_expires']) ? date('d/m/Y', strtotime($s['license_expires'])) : '—'; ?></td>
                    <td><?php echo ($s['is_active']??0) ? "<span class='wt-badge wt-badge-green'>✓ Active</span>" : "<span class='wt-badge wt-badge-red'>✕ Inactive</span>"; ?></td>
                    <td><a href="view_progress.php?school_id=<?php echo $s['id']; ?>" class="wt-action-btn wt-action-view" title="Voir progrès"><i class="fas fa-chart-bar"></i></a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</main>

<!-- Modal -->
<div id="modal-add" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;padding:20px;">
    <div style="background:white;border-radius:20px;padding:32px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
            <h3 style="font-size:1.3rem;font-weight:800;">🏫 Ajouter une école</h3>
            <button onclick="document.getElementById('modal-add').style.display='none'" style="background:var(--gray-100);border:none;width:36px;height:36px;border-radius:50%;cursor:pointer;">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="wt-form-group"><label class="wt-form-label">Nom de l'établissement *</label><input type="text" name="name" class="wt-form-control" required placeholder="Collège / Lycée..."></div>
            <div class="wt-form-group"><label class="wt-form-label">Ville</label><input type="text" name="city" class="wt-form-control" placeholder="Cotonou, Porto-Novo..."></div>
            <div class="wt-form-group"><label class="wt-form-label">Email de contact</label><input type="email" name="email" class="wt-form-control" placeholder="direction@ecole.bj"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="wt-form-group">
                    <label class="wt-form-label">Type de licence</label>
                    <select name="license_type" class="wt-form-control">
                        <option value="Basique">Basique</option>
                        <option value="Standard">Standard</option>
                        <option value="Premium">Premium</option>
                    </select>
                </div>
                <div class="wt-form-group"><label class="wt-form-label">Date d'expiration</label><input type="date" name="expires" class="wt-form-control"></div>
            </div>
            <div style="display:flex;gap:12px;margin-top:8px;">
                <button type="submit" class="wt-btn wt-btn-primary" style="flex:1;">✓ Enregistrer</button>
                <button type="button" onclick="document.getElementById('modal-add').style.display='none'" class="wt-btn wt-btn-outline">Annuler</button>
            </div>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
