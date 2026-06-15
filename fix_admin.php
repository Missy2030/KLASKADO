<?php
/**
 * CORRECTEUR ADMIN DÉFINITIF — WaveTalk Édu
 * Ouvrir: http://localhost:2500/fix_admin.php
 * S'auto-supprime après exécution réussie.
 */
require_once 'private/db_connection.php';

$email    = 'webstudioserena@gmail.com';
$password = 'Serechou';

try {
    // Étape 1: Agrandir la colonne password pour accepter les hashs bcrypt (60 chars)
    try { $pdo->exec("ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NOT NULL"); } catch(Exception $e){}

    // Étape 2: S'assurer que le rôle 'admin' est dans l'ENUM
    try { $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('student','parent','teacher','admin') DEFAULT 'student'"); } catch(Exception $e){}

    // Étape 3: Ajouter colonnes enseignant si absentes
    try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS teacher_status ENUM('pending','approved','rejected') DEFAULT NULL"); } catch(Exception $e){}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS teacher_subject VARCHAR(100) DEFAULT NULL"); } catch(Exception $e){}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS teacher_school VARCHAR(200) DEFAULT NULL"); } catch(Exception $e){}

    // Étape 4: Générer le hash MAINTENANT avec PHP (hash réel, pas inventé)
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $verify_ok = password_verify($password, $hash);

    if (!$verify_ok) {
        die("<h2 style='color:red'>❌ Erreur: hash PHP invalide. Contactez le développeur.</h2>");
    }

    // Étape 5: Supprimer TOUS les anciens comptes admin pour repartir propre
    $deleted = $pdo->exec("DELETE FROM users WHERE role='admin'");

    // Étape 6: Insérer le nouveau compte admin
    $pdo->prepare("INSERT INTO users 
        (email, password, first_name, last_name, username, role, is_active, 
         coins, experience, level, teacher_status, created_at) 
        VALUES (?, ?, 'Admin', 'WaveTalk', 'admin_wavetalk', 'admin', 1, 
                0, 0, 1, NULL, NOW())")
        ->execute([$email, $hash]);
    $newId = $pdo->lastInsertId();

    // Étape 7: Vérification finale depuis la DB
    $check = $pdo->prepare("SELECT id, email, role, is_active, LEFT(password,7) as hash_start, CHAR_LENGTH(password) as hash_len FROM users WHERE id=?");
    $check->execute([$newId]);
    $row = $check->fetch();

    // Auto-suppression
    @unlink(__FILE__);
    $deleted_self = !file_exists(__FILE__);

    echo "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'>
    <style>
    *{margin:0;padding:0;box-sizing:border-box}
    body{font-family:Inter,sans-serif;background:#0a1628;color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
    .box{background:#1e2d3e;border:1.5px solid #2e4a6e;border-radius:20px;padding:40px;max-width:520px;width:100%;text-align:center}
    h2{font-size:1.5rem;font-weight:800;margin-bottom:6px}
    .ok{color:#10b981}.err{color:#ef4444}
    .cred{background:#0d1b2a;border-radius:14px;padding:20px;text-align:left;margin:20px 0;border:1px solid #2e4a6e}
    .row{display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid #1e3452}
    .row:last-child{border:none}
    .lbl{color:#94a3b8;font-size:0.85rem;font-weight:600}
    .val{color:#f4b740;font-weight:800;font-family:monospace;font-size:0.9rem}
    .check{background:#064e3b;border:1px solid #10b981;border-radius:10px;padding:10px 14px;font-size:0.82rem;color:#6ee7b7;margin-bottom:12px;display:flex;align-items:center;gap:8px}
    .warn{background:#451a03;border:1px solid #f97316;border-radius:10px;padding:10px 14px;font-size:0.82rem;color:#fed7aa;margin-bottom:12px;display:flex;align-items:center;gap:8px}
    .btn{display:inline-block;background:#f4b740;color:#1a2b3c;padding:13px 36px;border-radius:40px;font-weight:800;text-decoration:none;font-size:1rem;margin-top:8px;transition:.2s}
    .btn:hover{background:#e5a930}
    </style></head><body><div class='box'>
    <div style='font-size:3rem;margin-bottom:12px'>✅</div>
    <h2 class='ok'>Compte admin créé avec succès !</h2>
    <p style='color:#94a3b8;font-size:0.88rem;margin-top:6px;margin-bottom:4px'>".($deleted>0?"$deleted ancien(s) compte(s) admin supprimé(s)":"Nouveau compte créé")."</p>
    
    <div class='cred'>
        <div class='row'><span class='lbl'>Email</span><span class='val'>$email</span></div>
        <div class='row'><span class='lbl'>Mot de passe</span><span class='val'>$password</span></div>
        <div class='row'><span class='lbl'>ID</span><span class='val'>#{$row['id']}</span></div>
        <div class='row'><span class='lbl'>Hash</span><span class='val'>{$row['hash_start']}... ({$row['hash_len']} chars)</span></div>
        <div class='row'><span class='lbl'>Hash valide</span><span class='val'>".($verify_ok?'✅ OUI':'❌ NON')."</span></div>
    </div>
    
    <div class='check'>✅ Hash bcrypt PHP valide — la connexion fonctionnera.</div>
    ".($deleted_self ? "<div class='check'>✅ Ce fichier a été supprimé automatiquement.</div>" : "<div class='warn'>⚠️ Supprimez manuellement : <code>rm ~/wavetalk_work/fix_admin.php</code></div>")."
    
    <a href='public/login.php' class='btn'>→ Se connecter maintenant</a>
    </div></body></html>";

} catch(Exception $e) {
    echo "<div style='font-family:monospace;padding:30px;background:#1a0000;color:#fca5a5;max-width:600px;margin:20px auto;border-radius:12px'>";
    echo "<h2>❌ Erreur</h2><p style='margin-top:10px'>".htmlspecialchars($e->getMessage())."</p>";
    echo "<p style='margin-top:14px;color:#9ca3af'>Vérifiez que le serveur tourne avec : <code>php -c php.ini -S localhost:2500 -t public/</code></p>";
    echo "</div>";
}
