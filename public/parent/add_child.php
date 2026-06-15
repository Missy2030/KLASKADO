<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id'])||$_SESSION['user_role']!=='parent') { header('Location: ../login.php'); exit(); }
$parent_id=$_SESSION['user_id'];
$error=''; $success='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $email     = trim($_POST['email']??'');
    $pwd       = $_POST['password']??'';
    $fname     = trim($_POST['first_name']??'');
    $lname     = trim($_POST['last_name']??'');
    $grade     = $_POST['grade']??'';

    if (!$email||!$pwd||!$fname||!$lname||!$grade) $error="Tous les champs sont obligatoires.";
    elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) $error="Email invalide.";
    elseif (strlen($pwd)<6) $error="Mot de passe trop court (min. 6 caractères).";
    else {
        try {
            $check=$pdo->prepare("SELECT id FROM users WHERE email=?"); $check->execute([$email]);
            if ($check->fetch()) { $error="Cet email est déjà utilisé."; }
            else {
                $hash=password_hash($pwd,PASSWORD_DEFAULT);
                $username=strtolower($fname.rand(100,999));
                $pdo->prepare("INSERT INTO users (email,password,first_name,last_name,username,role,grade,is_active,coins,experience,level) VALUES (?,?,?,?,?,'student',?,1,0,0,1)")
                    ->execute([$email,$hash,$fname,$lname,$username,$grade]);
                $child_id=$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO parent_children (parent_id,student_id,created_at) VALUES (?,?,NOW())")->execute([$parent_id,$child_id]);
                $success="Le compte de ".$fname." a été créé avec succès !";
            }
        } catch(Exception $e){ $error="Erreur : ".$e->getMessage(); }
    }
}

$page_title='Ajouter un enfant — WaveTalk Édu'; $active_page='parent'; $depth='../';
include '../includes/navbar.php';
?>
<style>
.auth-wrap{min-height:calc(100vh - 68px);display:flex;align-items:center;justify-content:center;padding:40px 20px;background:var(--g-hero)}
.auth-box{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-2xl);padding:48px;width:100%;max-width:520px;box-shadow:var(--s-lg);animation:wt-rise .4s ease}
</style>
<div class="auth-wrap">
<div class="auth-box">
    <div style="text-align:center;margin-bottom:28px">
        <div class="wt-logo-mark" style="width:56px;height:56px;font-size:1.4rem;margin:0 auto 12px;background:var(--g-parent,linear-gradient(135deg,#92400E,#D97706))"><i class="fas fa-child"></i></div>
        <h1 style="font-size:1.6rem;margin-bottom:6px">Ajouter votre enfant</h1>
        <p style="font-size:0.875rem;color:var(--txt4)">Créez un compte pour votre enfant — vous pourrez suivre sa progression</p>
    </div>

    <?php if($error):?><div class="wt-alert wt-alert-error"><i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error);?></div><?php endif;?>
    <?php if($success):?>
    <div class="wt-alert wt-alert-success"><i class="fas fa-check-circle"></i><?php echo htmlspecialchars($success);?></div>
    <div style="text-align:center;margin-top:20px;display:flex;gap:12px;justify-content:center">
        <a href="dashboard.php" class="wt-btn wt-btn-primary"><i class="fas fa-arrow-left"></i> Retour au dashboard</a>
        <a href="add_child.php" class="wt-btn wt-btn-ghost"><i class="fas fa-plus"></i> Ajouter un autre</a>
    </div>
    <?php else:?>
    <form method="POST">
        <div class="wt-grid-2" style="gap:14px">
            <div class="wt-form-group" style="margin:0"><label class="wt-form-label">Prénom *</label><input type="text" name="first_name" class="wt-form-control" required value="<?php echo htmlspecialchars($_POST['first_name']??'');?>"></div>
            <div class="wt-form-group" style="margin:0"><label class="wt-form-label">Nom *</label><input type="text" name="last_name" class="wt-form-control" required value="<?php echo htmlspecialchars($_POST['last_name']??'');?>"></div>
        </div>
        <div class="wt-form-group" style="margin-top:18px">
            <label class="wt-form-label">Email de l'enfant *</label>
            <input type="email" name="email" class="wt-form-control" required placeholder="enfant@exemple.com" value="<?php echo htmlspecialchars($_POST['email']??'');?>">
            <div style="font-size:0.78rem;color:var(--txt4);margin-top:4px"><i class="fas fa-info-circle"></i> L'enfant utilisera cette adresse pour se connecter</div>
        </div>
        <div class="wt-form-group">
            <label class="wt-form-label">Niveau scolaire *</label>
            <select name="grade" class="wt-form-control" required>
                <option value="">— Sélectionnez le niveau —</option>
                <?php foreach(['6ème','5ème','4ème','3ème','2nde','1ère','Terminale'] as $g):?>
                <option value="<?php echo $g;?>" <?php echo ($_POST['grade']??'')===$g?'selected':'';?>><?php echo $g;?></option>
                <?php endforeach;?>
            </select>
        </div>
        <div class="wt-form-group">
            <label class="wt-form-label">Mot de passe *</label>
            <input type="password" name="password" class="wt-form-control" required placeholder="Minimum 6 caractères">
            <div style="font-size:0.78rem;color:var(--txt4);margin-top:4px">Minimum 6 caractères</div>
        </div>

        <!-- AVERTISSEMENT FRAUDE -->
        <div class="wt-alert wt-alert-warning" style="align-items:flex-start;margin-bottom:20px">
            <i class="fas fa-shield-alt" style="margin-top:2px;flex-shrink:0"></i>
            <div style="font-size:0.82rem;line-height:1.6">
                <strong>⚠️ Règle importante sur la sécurité du compte :</strong><br>
                Le compte de votre enfant ne peut être utilisé que sur <strong>un seul appareil à la fois</strong>. Si quelqu'un se connecte ailleurs, la session précédente sera <strong>automatiquement déconnectée</strong>. Les tentatives de partage de compte entraîneront une <strong>suspension</strong> et la perte des pièces accumulées.
            </div>
        </div>

        <button type="submit" class="wt-btn wt-btn-primary wt-btn-lg" style="width:100%;justify-content:center"><i class="fas fa-user-plus"></i> Créer le compte</button>
    </form>
    <div style="text-align:center;margin-top:16px"><a href="dashboard.php" class="wt-btn wt-btn-ghost"><i class="fas fa-arrow-left"></i> Retour au dashboard</a></div>
    <?php endif;?>
</div>
</div>
<?php include '../includes/footer.php';?>