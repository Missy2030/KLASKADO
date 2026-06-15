<?php
require_once 'private/db_connection.php';

if (isset($_SESSION['user_id'])) { header('Location: student/dashboard.php'); exit(); }

$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $email     = trim($_POST['email']??'');
    $pwd       = $_POST['password']??'';
    $cpwd      = $_POST['confirm_password']??'';
    $fname     = trim($_POST['first_name']??'');
    $lname     = trim($_POST['last_name']??'');
    $role      = in_array($_POST['role']??'',['student','parent','teacher'])?$_POST['role']:'student';
    $grade     = $_POST['grade_level'] ?? null; // colonne 'grade' dans EDUCLASS
    $t_subject = trim($_POST['teacher_subject']??'');
    $t_school  = trim($_POST['teacher_school']??'');

    if (!$email||!$pwd||!$fname||!$lname) $error="Tous les champs obligatoires doivent être remplis.";
    elseif ($role==='teacher' && (!$t_subject||!$t_school)) $error="Les enseignants doivent renseigner leur matière principale et leur établissement.";
    elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) $error="Email invalide.";
    elseif ($pwd!==$cpwd) $error="Les mots de passe ne correspondent pas.";
    elseif (strlen($pwd)<6) $error="Mot de passe trop court (min. 6 caractères).";
    else {
        try {
            $st=$pdo->prepare("SELECT id FROM users WHERE email=?"); $st->execute([$email]);
            if ($st->fetch()) { $error="Cet email est déjà utilisé."; }
            else {
                $hash     = password_hash($pwd,PASSWORD_DEFAULT);
                $username = strtolower($fname.'.'.rand(100,999));
                // Enseignant = compte BLOQUÉ jusqu'à validation admin
                $is_active = ($role==='teacher') ? 0 : 1;
                $t_status  = ($role==='teacher') ? 'pending' : null;

                $pdo->prepare("INSERT INTO users (email,password,first_name,last_name,username,role,grade,is_active,coins,experience,level,newsletter,notifications,created_at) VALUES (?,?,?,?,?,?,?,?,0,0,1,1,1,NOW())")
                    ->execute([$email,$hash,$fname,$lname,$username,$role,$grade,$is_active]);
                $newId = $pdo->lastInsertId();

                if ($role==='teacher') {
                    try { $pdo->prepare("INSERT INTO teacher_profiles (user_id,subjects_taught,school_name,is_verified,created_at) VALUES (?,?,?,0,NOW())")->execute([$newId,$t_subject,$t_school]); } catch(Exception $e){}
                    $success = "pending_teacher";
                } else {
                    // Connecter directement l'élève/parent
                    $_SESSION['user_id']   = $newId;
                    $_SESSION['user_role'] = $role;
                    $_SESSION['user_name'] = $fname . ' ' . $lname;
                    // Rediriger vers le choix d'abonnement
                    header('Location: choose_plan.php');
                    exit;
                }
            }
        } catch(Exception $e){ $error="Erreur lors de l'inscription : ".$e->getMessage(); }
    }
}
$page_title='Inscription — Klaskado'; $active_page=''; $depth='';
include 'includes/navbar.php';
?>
<style>
.auth-wrap{min-height:calc(100vh - 68px);display:flex;align-items:center;justify-content:center;padding:40px 20px;background:var(--g-hero)}
.auth-box{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-2xl);padding:44px;width:100%;max-width:560px;box-shadow:var(--s-lg);animation:wt-rise .4s ease}
.role-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:6px}
.role-opt{border:2px solid var(--border2);border-radius:var(--r);padding:14px 10px;text-align:center;cursor:pointer;transition:all var(--t);font-size:0.82rem;font-weight:700;color:var(--txt3)}
.role-opt:hover{border-color:var(--primary);color:var(--primary)}
.role-opt.selected{border-color:var(--primary);background:var(--primary-bg);color:var(--primary)}
.role-ico{font-size:1.6rem;margin-bottom:6px}
/* Champs enseignant */
#teacher-fields{display:none;background:var(--primary-bg);border:1.5px solid var(--primary);border-radius:var(--r-xl);padding:16px;margin-top:4px;margin-bottom:16px}
#teacher-fields.show{display:block;animation:wt-rise .3s ease}
.teacher-badge{background:linear-gradient(135deg,#065F46,#059669);color:white;border-radius:var(--r);padding:10px 14px;font-size:0.82rem;font-weight:600;margin-bottom:14px;display:flex;gap:8px;align-items:flex-start}
</style>
<div class="auth-wrap">
<div class="auth-box">
    <div style="text-align:center;margin-bottom:28px">
        <div class="wt-logo-mark" style="width:56px;height:56px;font-size:1.4rem;margin:0 auto 12px"><i class="fas fa-graduation-cap"></i></div>
        <h1 style="font-size:1.6rem;margin-bottom:6px">Créer un compte</h1>
        <p style="font-size:0.875rem;color:var(--txt4)">Créez votre compte pour accéder aux cours</p>
    </div>

    <?php if($error):?>
    <div class="wt-alert wt-alert-error"><i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error);?></div>
    <?php endif;?>

    <?php if($success==='pending_teacher'):?>
    <div style="text-align:center;padding:20px 0">
        <div style="font-size:3.5rem;margin-bottom:16px">⏳</div>
        <h2 style="margin-bottom:10px">Demande envoyée !</h2>
        <p style="color:var(--txt3);margin-bottom:20px;line-height:1.7">
            Votre compte enseignant est <strong>en cours de validation</strong>.<br>
            L'administrateur vérifiera votre profil sous <strong>24-48h</strong>.<br>
            Vous pourrez vous connecter une fois approuvé.
        </p>
        <a href="login.php" class="wt-btn wt-btn-primary"><i class="fas fa-arrow-left"></i> Retour à la connexion</a>
    </div>
    <?php elseif($success==='ok'):?>
    <div class="wt-alert wt-alert-success" style="font-size:1rem"><i class="fas fa-check-circle"></i>
        Compte créé avec succès ! <a href="login.php" style="color:var(--green);font-weight:800">Se connecter →</a>
    </div>
    <?php else:?>
    <form method="POST" id="regForm">
        <!-- RÔLE -->
        <div class="wt-form-group">
            <label class="wt-form-label">Vous êtes :</label>
            <div class="role-grid">
                <?php foreach([['student','🎓','Élève'],['parent','👪','Parent'],['teacher','👨‍🏫','Enseignant']] as $r):
                $sel=($_POST['role']??'student')===$r[0];?>
                <div class="role-opt <?php echo $sel?'selected':'';?>"
                     onclick="selectRole('<?php echo $r[0];?>')">
                    <div class="role-ico"><?php echo $r[1];?></div>
                    <?php echo $r[2];?>
                    <input type="radio" name="role" id="role_<?php echo $r[0];?>" value="<?php echo $r[0];?>" <?php echo $sel?'checked':'';?> style="display:none">
                </div>
                <?php endforeach;?>
            </div>
        </div>

        <!-- CHAMPS ENSEIGNANT SPÉCIFIQUES -->
        <div id="teacher-fields" class="<?php echo ($_POST['role']??'')==='teacher'?'show':'';?>">
            <div class="teacher-badge">
                <i class="fas fa-shield-alt" style="flex-shrink:0;margin-top:2px"></i>
                <div>Votre compte sera <strong>examiné par l'administrateur</strong> avant activation.
                Seuls les enseignants qualifiés du secondaire béninois sont acceptés.</div>
            </div>
            <div class="wt-form-group" style="margin-bottom:12px">
                <label class="wt-form-label">Matière principale *</label>
                <select name="teacher_subject" class="wt-form-control" id="tSubject">
                    <option value="">— Choisir votre matière —</option>
                    <?php foreach(['Mathématiques','Français','Anglais','SVT','Physique-Chimie','Histoire-Géographie','Philosophie','Informatique','Autre'] as $s):?>
                    <option value="<?php echo $s;?>" <?php echo ($_POST['teacher_subject']??'')===$s?'selected':'';?>><?php echo $s;?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <div class="wt-form-group" style="margin:0">
                <label class="wt-form-label">Établissement d'enseignement *</label>
                <input type="text" name="teacher_school" id="tSchool" class="wt-form-control"
                       placeholder="Ex: CEG Akpakpa, Lycée Béhanzin..."
                       value="<?php echo htmlspecialchars($_POST['teacher_school']??'');?>">
            </div>
        </div>

        <!-- CHAMPS COMMUNS -->
        <div class="wt-grid-2" style="gap:14px">
            <div class="wt-form-group" style="margin:0"><label class="wt-form-label">Prénom *</label>
                <input type="text" name="first_name" class="wt-form-control" required value="<?php echo htmlspecialchars($_POST['first_name']??'');?>"></div>
            <div class="wt-form-group" style="margin:0"><label class="wt-form-label">Nom *</label>
                <input type="text" name="last_name" class="wt-form-control" required value="<?php echo htmlspecialchars($_POST['last_name']??'');?>"></div>
        </div>
        <div class="wt-form-group" style="margin-top:14px">
            <label class="wt-form-label">Email *</label>
            <input type="email" name="email" class="wt-form-control" required value="<?php echo htmlspecialchars($_POST['email']??'');?>">
        </div>
        <div id="grade-field" style="<?php echo ($_POST['role']??'student')==='teacher'?'display:none':'';?>">
            <div class="wt-form-group">
                <label class="wt-form-label">Classe <span style="color:var(--txt4)">(pour les élèves)</span></label>
                <select name="grade_level" class="wt-form-control">
                    <option value="">— Choisir —</option>
                    <?php foreach(['6ème','5ème','4ème','3ème','2nde','1ère','Terminale'] as $g):?>
                    <option value="<?php echo $g;?>" <?php echo ($_POST['grade_level']??'')===$g?'selected':'';?>><?php echo $g;?></option>
                    <?php endforeach;?>
                </select>
            </div>
        </div>
        <div class="wt-grid-2" style="gap:14px">
            <div class="wt-form-group" style="margin:0"><label class="wt-form-label">Mot de passe *</label>
                <input type="password" name="password" class="wt-form-control" required placeholder="Min. 6 caractères"></div>
            <div class="wt-form-group" style="margin:0"><label class="wt-form-label">Confirmer *</label>
                <input type="password" name="confirm_password" class="wt-form-control" required></div>
        </div>

        <button type="submit" class="wt-btn wt-btn-primary wt-btn-lg" style="width:100%;justify-content:center;margin-top:12px" id="submitBtn">
            <i class="fas fa-arrow-right"></i> <span id="submitTxt">Continuer vers le choix du plan</span>
        </button>

        <div style="margin-top:14px;background:var(--accent-bg);border:1.5px solid var(--accent);border-radius:var(--r-lg);padding:12px 14px;font-size:0.78rem;color:var(--txt3);line-height:1.7">
            <strong style="color:var(--accent-dark)">⚠️ Règles de la plateforme :</strong><br>
            • Un seul compte actif par appareil · Connexion multiple = déconnexion automatique<br>
            • Les pièces d'or ne sont attribuées que pour des quiz réellement réussis<br>
            • Toute fraude entraîne la suspension définitive du compte
        </div>
    </form>
    <?php endif;?>
    <div style="text-align:center;margin-top:18px;font-size:0.875rem;color:var(--txt4)">
        Déjà un compte ? <a href="login.php" style="color:var(--primary);font-weight:800">Se connecter</a>
    </div>
</div>
</div>
<script>
function selectRole(r){
    document.querySelectorAll('.role-opt').forEach(e=>e.classList.remove('selected'));
    document.querySelector('[onclick*="\''+r+'\'"]').classList.add('selected');
    document.getElementById('role_'+r).checked=true;
    // Afficher/masquer champs enseignant
    var tf=document.getElementById('teacher-fields');
    var gf=document.getElementById('grade-field');
    var sb=document.getElementById('submitTxt');
    if(r==='teacher'){
        tf.classList.add('show');
        if(gf) gf.style.display='none';
        sb.textContent='Soumettre ma candidature';
        document.getElementById('tSubject').required=true;
        document.getElementById('tSchool').required=true;
    } else {
        tf.classList.remove('show');
        if(gf) gf.style.display='';
        sb.textContent='Créer mon compte';
        document.getElementById('tSubject').required=false;
        document.getElementById('tSchool').required=false;
    }
}
// Init au chargement
(function(){ var r=document.querySelector('input[name=role]:checked'); if(r) selectRole(r.value); })();
</script>
<?php include 'includes/footer.php';?>