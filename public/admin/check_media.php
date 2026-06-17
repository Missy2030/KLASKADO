<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php'); exit();
}

$courses = $pdo->query("SELECT id,title,subject,media_type,audio_url,video_path,content_mime FROM courses WHERE is_active=1 ORDER BY id DESC")->fetchAll();

$ok = 0; $missing = 0; $blob = 0;
foreach ($courses as &$c) {
    // Vérifier BLOB
    $b = $pdo->prepare("SELECT LENGTH(content_blob) as sz FROM courses WHERE id=?");
    $b->execute([$c['id']]); $brow = $b->fetch();
    if ($brow && $brow['sz'] > 100) { $c['status'] = 'blob'; $blob++; continue; }
    // Vérifier fichier local
    $path = $c['video_path'] ?: $c['audio_url'] ?: '';
    $path = preg_replace('#^/*public/#','',$path);
    $path = ltrim($path,'/');
    if (!$path) { $c['status'] = 'no_path'; $missing++; continue; }
    $disk = __DIR__ . '/../' . $path;
    if (file_exists($disk)) { $c['status'] = 'ok'; $c['path_clean'] = $path; $ok++; }
    else { $c['status'] = 'missing'; $c['path_clean'] = $path; $missing++; }
}
unset($c);

include '../includes/navbar.php';
?>
<style>
.chk{max-width:1000px;margin:24px auto;padding:0 20px}
.chk-stats{display:flex;gap:16px;margin-bottom:24px;flex-wrap:wrap}
.cs{padding:14px 20px;border-radius:12px;font-weight:800;flex:1;min-width:120px;text-align:center}
.cs-val{font-size:1.6rem}
.cs-lbl{font-size:0.75rem;opacity:.8}
table{width:100%;border-collapse:collapse;background:var(--card);border-radius:12px;overflow:hidden}
th{background:var(--bg);padding:10px 14px;font-size:0.78rem;font-weight:800;color:var(--txt4);text-align:left;text-transform:uppercase}
td{padding:9px 14px;font-size:0.82rem;border-top:1px solid var(--border);color:var(--txt)}
.tag-ok{background:#d1fae5;color:#065f46;padding:2px 10px;border-radius:20px;font-size:0.72rem;font-weight:800}
.tag-blob{background:#dbeafe;color:#1e40af;padding:2px 10px;border-radius:20px;font-size:0.72rem;font-weight:800}
.tag-miss{background:#fee2e2;color:#991b1b;padding:2px 10px;border-radius:20px;font-size:0.72rem;font-weight:800}
.tag-nop{background:#fef3c7;color:#92400e;padding:2px 10px;border-radius:20px;font-size:0.72rem;font-weight:800}
.path{font-family:monospace;font-size:0.78rem;color:var(--txt4);max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
</style>
<div class="chk">
<h2 style="margin-bottom:16px;font-size:1.3rem;font-weight:800">🔍 Diagnostic Médias</h2>
<div class="chk-stats">
    <div class="cs" style="background:#d1fae5;color:#065f46"><div class="cs-val"><?php echo $ok;?></div><div class="cs-lbl">✅ Fichier OK</div></div>
    <div class="cs" style="background:#dbeafe;color:#1e40af"><div class="cs-val"><?php echo $blob;?></div><div class="cs-lbl">💾 En base (BLOB)</div></div>
    <div class="cs" style="background:#fee2e2;color:#991b1b"><div class="cs-val"><?php echo $missing;?></div><div class="cs-lbl">❌ Introuvable</div></div>
</div>
<?php if($missing>0):?>
<div style="background:#fef2f2;border:1.5px solid #fca5a5;border-radius:10px;padding:14px 18px;margin-bottom:18px;font-size:0.88rem;color:#991b1b">
    <strong>⚠️ <?php echo $missing;?> cours ont des fichiers manquants.</strong>
    Copiez les fichiers dans les dossiers indiqués ou relancez l'upload.
</div>
<?php endif;?>
<table>
<thead><tr><th>ID</th><th>Titre</th><th>Type</th><th>Statut</th><th>Chemin</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($courses as $c):?>
<tr>
    <td><?php echo $c['id'];?></td>
    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo htmlspecialchars($c['title']);?></td>
    <td><?php echo $c['media_type']==='audio'?'🎧':'🎬';?> <?php echo $c['subject'];?></td>
    <td>
        <?php if($c['status']==='ok'):?><span class="tag-ok">✅ Fichier OK</span>
        <?php elseif($c['status']==='blob'):?><span class="tag-blob">💾 BLOB</span>
        <?php elseif($c['status']==='missing'):?><span class="tag-miss">❌ Manquant</span>
        <?php else:?><span class="tag-nop">⚠️ Pas de chemin</span>
        <?php endif;?>
    </td>
    <td class="path" title="<?php echo htmlspecialchars($c['path_clean']??($c['audio_url']?:$c['video_path']));?>">
        <?php echo htmlspecialchars($c['path_clean']??($c['audio_url']?:$c['video_path']));?>
    </td>
    <td>
        <a href="../course.php?id=<?php echo $c['id'];?>" style="font-size:0.78rem;color:var(--primary)" target="_blank">Voir</a>
    </td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</div>
<?php include '../includes/footer.php';?>
