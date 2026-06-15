<?php
// public/admin/payments.php — Gestion paiements & abonnements
require_once 'private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php'); exit;
}

// Action : valider un paiement manuel
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    $pid = intval($_POST['payment_id']);
    if ($_POST['action'] === 'approve') {
        $pdo->beginTransaction();
        try {
            // Marquer paiement comme success
            $pdo->prepare("UPDATE payments SET status='success', admin_note=?, updated_at=NOW() WHERE id=?")
                ->execute([$_POST['note']??'', $pid]);
            // Récupérer infos paiement
            $p = $pdo->prepare("SELECT * FROM payments WHERE id=?");
            $p->execute([$pid]); $pay = $p->fetch();
            // Calculer expiration
            $dur = $pay['billing_cycle']==='yearly' ? '+1 year' : '+1 month';
            $exp = date('Y-m-d H:i:s', strtotime($dur));
            // Activer/créer abonnement
            $pdo->prepare("INSERT INTO subscriptions (user_id,plan_slug,billing_cycle,status,started_at,expires_at)
                           VALUES (?,?,?,'active',NOW(),?)
                           ON DUPLICATE KEY UPDATE plan_slug=VALUES(plan_slug),status='active',started_at=NOW(),expires_at=VALUES(expires_at)")
                ->execute([$pay['user_id'], $pay['plan_slug'], $pay['billing_cycle'], $exp]);
            // Mettre à jour users
            $pdo->prepare("UPDATE users SET plan_slug=?, plan_expires=? WHERE id=?")
                ->execute([$pay['plan_slug'], $exp, $pay['user_id']]);
            $pdo->commit();
            $msg_ok = "✅ Abonnement activé pour l'utilisateur #" . $pay['user_id'];
        } catch(Exception $e) { $pdo->rollback(); $msg_err = "Erreur: ".$e->getMessage(); }
    }
    if ($_POST['action'] === 'reject') {
        $pdo->prepare("UPDATE payments SET status='failed', admin_note=?, updated_at=NOW() WHERE id=?")
            ->execute([$_POST['note']??'Refusé par admin', $pid]);
        $msg_ok = "Paiement #$pid refusé.";
    }
}

// Récupérer paiements
$payments = $pdo->query("SELECT p.*, CONCAT(u.first_name,' ',u.last_name) as user_name, u.email
                          FROM payments p JOIN users u ON p.user_id=u.id
                          ORDER BY p.created_at DESC LIMIT 100")->fetchAll();

$page_title = 'Paiements — Admin';
include '../includes/navbar.php';
?>
<style>
.adm-wrap{max-width:1100px;margin:0 auto;padding:28px 20px}
.adm-hero{background:linear-gradient(135deg,var(--primary),#8B5CF6);border-radius:20px;padding:28px;color:white;margin-bottom:28px}
.adm-hero h1{font-size:1.6rem;font-weight:900;margin-bottom:4px}
.tbl-card{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden}
table{width:100%;border-collapse:collapse}
th{background:var(--bg);padding:10px 14px;font-size:.75rem;font-weight:800;color:var(--txt4);text-transform:uppercase;text-align:left;border-bottom:1px solid var(--border)}
td{padding:12px 14px;font-size:.85rem;color:var(--txt);border-bottom:1px solid var(--border)}
tr:last-child td{border-bottom:none}
.badge{padding:3px 10px;border-radius:50px;font-size:.72rem;font-weight:800}
.badge-pending{background:#fef3c7;color:#d97706}
.badge-success{background:#d1fae5;color:#059669}
.badge-failed{background:#fee2e2;color:#dc2626}
.btn-sm{padding:5px 12px;border-radius:50px;font-size:.75rem;font-weight:700;cursor:pointer;border:none;transition:.15s}
.btn-approve{background:#10B981;color:white}
.btn-reject{background:#EF4444;color:white;margin-left:4px}
</style>
<div class="adm-wrap">
    <div class="adm-hero">
        <h1>💳 Gestion des paiements</h1>
        <p style="opacity:.8">Valider les paiements manuels et suivre les abonnements</p>
    </div>
    <?php if(isset($msg_ok)): ?><div style="background:#d1fae5;border:1px solid #10B981;border-radius:10px;padding:12px 16px;margin-bottom:16px;color:#065f46;font-weight:700"><?php echo $msg_ok; ?></div><?php endif; ?>
    <?php if(isset($msg_err)): ?><div style="background:#fee2e2;border:1px solid #EF4444;border-radius:10px;padding:12px 16px;margin-bottom:16px;color:#dc2626"><?php echo $msg_err; ?></div><?php endif; ?>

    <div class="tbl-card">
        <table>
            <thead><tr>
                <th>#</th><th>Utilisateur</th><th>Plan</th><th>Montant</th>
                <th>Opérateur</th><th>Téléphone</th><th>Date</th><th>Statut</th><th>Action</th>
            </tr></thead>
            <tbody>
            <?php foreach($payments as $p): ?>
            <tr>
                <td style="font-weight:700;color:var(--txt4)">#<?php echo $p['id']; ?></td>
                <td>
                    <div style="font-weight:700"><?php echo htmlspecialchars($p['user_name']); ?></div>
                    <div style="font-size:.75rem;color:var(--txt4)"><?php echo htmlspecialchars($p['email']); ?></div>
                </td>
                <td><strong><?php echo ucfirst($p['plan_slug']); ?></strong><br>
                    <span style="font-size:.72rem;color:var(--txt4)"><?php echo $p['billing_cycle']==='yearly'?'Annuel':'Mensuel'; ?></span></td>
                <td style="font-weight:800;color:var(--primary)"><?php echo number_format($p['amount'],0,'', ' '); ?> FCFA</td>
                <td style="text-transform:uppercase;font-weight:700"><?php echo $p['operator']; ?></td>
                <td><?php echo htmlspecialchars($p['phone_number']??'—'); ?></td>
                <td style="font-size:.78rem;color:var(--txt4)"><?php echo date('d/m/Y H:i', strtotime($p['created_at'])); ?></td>
                <td><span class="badge badge-<?php echo $p['status']; ?>"><?php echo ucfirst($p['status']); ?></span></td>
                <td>
                    <?php if($p['status']==='pending'): ?>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Valider ce paiement ?')">
                        <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="note" value="Validé par admin">
                        <button type="submit" class="btn-sm btn-approve">✅ Valider</button>
                    </form>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Refuser ce paiement ?')">
                        <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="note" value="Refusé par admin">
                        <button type="submit" class="btn-sm btn-reject">❌ Refuser</button>
                    </form>
                    <?php else: ?>
                    <span style="color:var(--txt4);font-size:.78rem">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/footer.php'; ?>