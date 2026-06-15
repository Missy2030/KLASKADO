<?php
// Script temporaire - génère le hash et l'insère directement
// Ouvrir: http://localhost:2500/gen_hash.php
require_once 'private/db_connection.php';

$email    = 'webstudiomissy@gmail.com';
$password = 'Dadjudjuna2030';
$hash     = password_hash($password, PASSWORD_DEFAULT);

// Supprimer ancien admin avec ce mail si existant
$pdo->prepare("DELETE FROM users WHERE email=? OR (role='admin' AND email='admin@wavetalk.bj')")->execute([$email]);

// Insérer le vrai admin
$pdo->prepare("INSERT INTO users (email,password,first_name,last_name,username,role,is_active,coins,experience,level,created_at) VALUES (?,?,'Admin','WaveTalk','admin','admin',1,0,0,1,NOW())")
    ->execute([$email, $hash]);

$id = $pdo->lastInsertId();

// Afficher le SQL avec le vrai hash pour référence
echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><style>
body{font-family:monospace;background:#0d1b2a;color:#f0f5fa;padding:30px}
.box{background:#1e2d3e;border-radius:12px;padding:24px;max-width:700px;margin:0 auto}
h2{color:#f4b740;margin-bottom:16px} .ok{color:#10b981;font-size:1.1rem;font-weight:700}
.cred{background:#0d1b2a;padding:16px;border-radius:8px;margin:16px 0}
.row{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #2e4053}
.lbl{color:#9fb1c2} .val{color:#f4b740;font-weight:700}
code{background:#0d1b2a;padding:4px 10px;border-radius:4px;color:#6ee7b7;font-size:0.82rem}
.btn{display:inline-block;background:#f4b740;color:#1a2b3c;padding:10px 28px;border-radius:40px;font-weight:800;text-decoration:none;margin-top:16px}
.warn{background:#451a03;border-left:3px solid #f97316;padding:12px;border-radius:6px;color:#fed7aa;font-size:0.85rem;margin-top:16px}
</style></head><body><div class='box'>
<h2>✅ Compte admin créé (ID: $id)</h2>
<div class='cred'>
  <div class='row'><span class='lbl'>Email</span><span class='val'>$email</span></div>
  <div class='row'><span class='lbl'>Mot de passe</span><span class='val'>$password</span></div>
  <div class='row'><span class='lbl'>Rôle</span><span class='val'>admin</span></div>
</div>
<div class='warn'>⚠️ Supprime ce fichier après connexion : <code>rm ~/wavetalk_work/public/../gen_hash.php</code></div>
<a href='public/login.php' class='btn'>→ Se connecter</a>
</div></body></html>";
?>
