<?php
/**
 * EduClass — Creation du compte ADMINISTRATEUR PRINCIPAL
 * USAGE : http://votre-serveur/CREATE_ADMIN.php
 * IMPORTANT : Supprimer ce fichier apres execution !
 */
require_once 'private/db_connection.php';

$ADMIN_EMAIL    = 'webstudioserena@gmail.com';
$ADMIN_PASSWORD = 'Serechou';
$ADMIN_FNAME    = 'Serena';
$ADMIN_LNAME    = 'Admin';
$ADMIN_USERNAME = 'serena.admin';

$hash = password_hash($ADMIN_PASSWORD, PASSWORD_DEFAULT);

try {
    $chk = $pdo->prepare("SELECT id, role FROM users WHERE email = ?");
    $chk->execute([$ADMIN_EMAIL]);
    $existing = $chk->fetch();

    if ($existing) {
        $pdo->prepare("UPDATE users SET role='admin', is_active=1, password=?, first_name=?, last_name=? WHERE email=?")
            ->execute([$hash, $ADMIN_FNAME, $ADMIN_LNAME, $ADMIN_EMAIL]);
        $action  = "mis a jour en ADMIN";
        $adminId = $existing['id'];
    } else {
        $pdo->prepare("INSERT INTO users (username,email,password,first_name,last_name,role,is_active,coins,experience,level,newsletter,notifications,created_at) VALUES (?,?,?,?,?,'admin',1,0,0,1,1,1,NOW())")
            ->execute([$ADMIN_USERNAME, $ADMIN_EMAIL, $hash, $ADMIN_FNAME, $ADMIN_LNAME]);
        $action  = "cree avec succes";
        $adminId = $pdo->lastInsertId();
    }

    try {
        $pdo->prepare("INSERT IGNORE INTO teacher_profiles (user_id, is_verified, created_at) VALUES (?, 1, NOW())")
            ->execute([$adminId]);
    } catch (Exception $e) {}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Created - EduClass</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:sans-serif;background:#0d1b2a;color:#f0f5fa;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.box{background:#1e2d3e;border:1.5px solid #2e4053;border-radius:20px;padding:40px;max-width:520px;width:100%;text-align:center}
.title{font-size:1.5rem;font-weight:800;color:#10b981;margin:14px 0 6px}
.sub{color:#9fb1c2;font-size:0.9rem;margin-bottom:26px}
.cred{background:#0d1b2a;border-radius:12px;padding:18px;text-align:left;margin-bottom:18px}
.row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #2e4053;gap:12px}
.row:last-child{border:none}
.lbl{color:#9fb1c2;font-size:0.85rem;font-weight:600;flex-shrink:0}
.val{color:#f4b740;font-weight:800;font-family:monospace;word-break:break-all;text-align:right}
.perms{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:20px}
.perm{background:#0d1b2a;border-radius:8px;padding:9px 12px;font-size:0.78rem;color:#6ee7b7;font-weight:700;text-align:left}
.warn{background:#3f2d0a;border-left:3px solid #f4b740;border-radius:8px;padding:14px 16px;font-size:0.81rem;color:#fcd34d;text-align:left;margin-bottom:20px;line-height:1.7}
.code{background:#0d1b2a;padding:7px 12px;border-radius:6px;font-family:monospace;font-size:0.78rem;color:#6ee7b7;display:block;margin-top:8px}
.btn{display:inline-block;background:#10b981;color:white;padding:13px 36px;border-radius:40px;font-weight:800;text-decoration:none;font-size:0.95rem}
</style>
</head>
<body>
<div class="box">
  <div style="font-size:3rem">&#x2705;</div>
  <div class="title">Compte admin <?php echo $action; ?> !</div>
  <div class="sub">Connectez-vous a EduClass avec ces identifiants</div>
  <div class="cred">
    <div class="row"><span class="lbl">&#x1F4E7; Email</span><span class="val"><?php echo htmlspecialchars($ADMIN_EMAIL); ?></span></div>
    <div class="row"><span class="lbl">&#x1F510; Mot de passe</span><span class="val"><?php echo htmlspecialchars($ADMIN_PASSWORD); ?></span></div>
    <div class="row"><span class="lbl">&#x1F464; Role</span><span class="val" style="color:#10b981">ADMIN</span></div>
    <div class="row"><span class="lbl">ID</span><span class="val">#<?php echo $adminId; ?></span></div>
  </div>
  <div style="font-size:0.82rem;color:#9fb1c2;font-weight:700;margin-bottom:10px;text-align:left">Acces complets :</div>
  <div class="perms">
    <div class="perm">Gestion enseignants</div>
    <div class="perm">Tous les cours</div>
    <div class="perm">Gestion ecoles</div>
    <div class="perm">Statistiques</div>
    <div class="perm">Tous les utilisateurs</div>
    <div class="perm">Configuration</div>
  </div>
  <div class="warn">
    <strong>Securite :</strong> Supprimez ce fichier immediatement apres connexion.
    <span class="code">rm CREATE_ADMIN.php</span>
  </div>
  <a href="public/login.php" class="btn">Se connecter &rarr;</a>
</div>
</body>
</html>
<?php

} catch (Exception $e) {
    echo "<div style='padding:30px;background:#1a0000;color:#fca5a5;font-family:monospace;min-height:100vh'>";
    echo "<h2>Erreur</h2><p style='margin-top:12px'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p style='margin-top:16px;color:#9ca3af'>Verifiez que la base EDUCLASS existe et que private/db_connection.php est correct.</p>";
    echo "</div>";
}
?>