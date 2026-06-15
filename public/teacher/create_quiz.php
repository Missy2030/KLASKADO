<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    header('Location: ../login.php'); exit();
}
$tid = $_SESSION['user_id'];
$success = $error = '';

// Récupérer les cours de cet enseignant
try {
    $my_courses = $pdo->prepare("SELECT id,title,subject,grade_level FROM courses WHERE teacher_id=? AND is_active=1 ORDER BY created_at DESC");
    $my_courses->execute([$tid]);
    $my_courses = $my_courses->fetchAll();
} catch(Exception $e){ $my_courses=[]; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id     = intval($_POST['course_id'] ?? 0);
    $passing_score = intval($_POST['passing_score'] ?? 7);
    $questions_raw = $_POST['questions'] ?? [];

    if (!$course_id) { $error = "Sélectionnez un cours."; }
    elseif (empty($questions_raw)) { $error = "Ajoutez au moins une question."; }
    else {
        try {
            // Supprimer ancien quiz si existant
            $old = $pdo->prepare("SELECT id FROM quizzes WHERE course_id=? AND is_active=1");
            $old->execute([$course_id]); $old_quiz = $old->fetch();

            if ($old_quiz) {
                $pdo->prepare("DELETE FROM quiz_questions WHERE quiz_id=?")->execute([$old_quiz['id']]);
                $pdo->prepare("DELETE FROM quizzes WHERE id=?")->execute([$old_quiz['id']]);
            }

            // Créer nouveau quiz
            $course = $pdo->prepare("SELECT title FROM courses WHERE id=?")->execute([$course_id]);
            $pdo->prepare("INSERT INTO quizzes (title,description,course_id,passing_score,is_active) VALUES (?,?,?,?,1)")
                ->execute(['Quiz — '.$course_id, 'Quiz créé par l\'enseignant', $course_id, $passing_score]);
            $quiz_id = $pdo->lastInsertId();

            // Insérer les questions
            $count = 0;
            foreach ($questions_raw as $i => $q) {
                $qtext = trim($q['text'] ?? '');
                $opts  = $q['options'] ?? [];
                $correct = intval($q['correct'] ?? 0);
                if (!$qtext || count($opts) < 2) continue;

                $pdo->prepare("INSERT INTO quiz_questions (quiz_id,question_text,order_index) VALUES (?,?,?)")
                    ->execute([$quiz_id, $qtext, $i]);
                $qid = $pdo->lastInsertId();

                foreach ($opts as $j => $opt_text) {
                    if (trim($opt_text) === '') continue;
                    $pdo->prepare("INSERT INTO quiz_options (question_id,option_text,is_correct) VALUES (?,?,?)")
                        ->execute([$qid, trim($opt_text), $j === $correct ? 1 : 0]);
                }
                $count++;
            }

            if ($count === 0) { $error = "Aucune question valide. Vérifiez les champs."; }
            else { $success = "✅ Quiz créé avec <strong>$count question(s)</strong> ! Les élèves peuvent maintenant passer le quiz de ce cours."; }
        } catch(Exception $e){ $error = "Erreur : " . $e->getMessage(); }
    }
}

$page_title = 'Créer un quiz — Enseignant'; $active_page = 'teacher'; $depth = '../';
include '/includes/navbar.php';
?>
<style>
.qz-header{background:linear-gradient(135deg,#1D4ED8,#3B82F6);padding:40px 28px;color:white;position:relative;overflow:hidden}
.qz-header::before{content:'';position:absolute;top:-50px;right:-50px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,0.08)}
.qz-header h1{color:white;margin-bottom:6px}
.qz-header p{color:rgba(255,255,255,.75)}

.q-block{background:var(--card);border:2px solid var(--border);border-radius:var(--r-xl);padding:24px;margin-bottom:18px;position:relative;transition:border-color var(--t)}
.q-block:focus-within{border-color:var(--primary)}
.q-num{position:absolute;top:-12px;left:20px;background:var(--primary);color:white;padding:2px 14px;border-radius:var(--r-full);font-size:0.8rem;font-weight:800}
.q-remove{position:absolute;top:16px;right:16px;background:var(--red-bg);color:var(--red);border:none;border-radius:var(--r);padding:6px 12px;cursor:pointer;font-size:0.8rem;font-weight:700;transition:all var(--t)}
.q-remove:hover{background:var(--red);color:white}

.opt-row{display:flex;gap:10px;align-items:center;margin-bottom:10px}
.opt-row input[type=radio]{width:18px;height:18px;accent-color:var(--green);flex-shrink:0;cursor:pointer}
.opt-row input[type=text]{flex:1}
.opt-row label{font-size:0.82rem;color:var(--txt4);white-space:nowrap;font-weight:600}
.add-opt{background:var(--bg);border:1.5px dashed var(--border2);color:var(--txt3);border-radius:var(--r);padding:8px 16px;cursor:pointer;font-size:0.85rem;font-weight:600;transition:all var(--t);margin-top:4px}
.add-opt:hover{border-color:var(--primary);color:var(--primary)}
</style>

<div class="qz-header">
    <div style="max-width:900px;margin:0 auto;position:relative;z-index:1" class="wt-fade">
        <h1>🎯 Créer un quiz</h1>
        <p>Créez les questions pour évaluer vos élèves après le cours</p>
    </div>
</div>

<div class="wt-main" style="max-width:900px">

<?php if($error):?><div class="wt-alert wt-alert-error"><i class="fas fa-exclamation-circle"></i><?php echo $error;?></div><?php endif;?>
<?php if($success):?>
<div class="wt-alert wt-alert-success"><i class="fas fa-check-circle"></i><?php echo $success;?></div>
<div style="display:flex;gap:12px;margin-bottom:20px">
    <a href="dashboard.php" class="wt-btn wt-btn-primary"><i class="fas fa-arrow-left"></i> Retour au dashboard</a>
    <a href="create_quiz.php" class="wt-btn wt-btn-ghost"><i class="fas fa-plus"></i> Créer un autre quiz</a>
</div>
<?php endif;?>

<?php if(empty($my_courses)):?>
<div class="wt-card wt-fade">
<div class="wt-card-body" style="text-align:center;padding:40px">
    <div style="font-size:3rem;margin-bottom:14px">📹</div>
    <h3>Aucun cours disponible</h3>
    <p style="margin-bottom:20px">Publiez d'abord un cours avant de créer un quiz.</p>
    <a href="upload_course.php" class="wt-btn wt-btn-primary"><i class="fas fa-plus"></i> Ajouter un cours</a>
</div>
</div>
<?php else:?>
<div class="wt-card wt-fade">
<div class="wt-card-header"><span class="wt-card-title"><i class="fas fa-cog" style="color:var(--primary)"></i> Configuration du quiz</span></div>
<div class="wt-card-body">
<form method="POST" id="quizForm">

    <div class="wt-grid-2" style="gap:16px;margin-bottom:20px">
        <div class="wt-form-group" style="margin:0">
            <label class="wt-form-label">Cours associé *</label>
            <select name="course_id" class="wt-form-control" required>
                <option value="">— Choisir un cours —</option>
                <?php foreach($my_courses as $c):?>
                <option value="<?php echo $c['id'];?>" <?php echo ($_POST['course_id']??'')==$c['id']?'selected':'';?>>
                    <?php echo htmlspecialchars($c['title'].' ('.$c['grade_level'].')');?>
                </option>
                <?php endforeach;?>
            </select>
        </div>
        <div class="wt-form-group" style="margin:0">
            <label class="wt-form-label">Score minimum pour réussir</label>
            <select name="passing_score" class="wt-form-control">
                <?php for($i=5;$i<=10;$i++):?>
                <option value="<?php echo $i;?>" <?php echo ($i===7)?'selected':'';?>><?php echo $i;?>/10</option>
                <?php endfor;?>
            </select>
        </div>
    </div>

    <div style="margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
        <h3 style="margin:0">Questions</h3>
        <div style="display:flex;gap:10px">
            <button type="button" onclick="addQuestion()" class="wt-btn wt-btn-primary wt-btn-sm">
                <i class="fas fa-plus"></i> Ajouter une question
            </button>
            <button type="button" onclick="addQuestions5()" class="wt-btn wt-btn-ghost wt-btn-sm">
                <i class="fas fa-layer-group"></i> +5 questions
            </button>
        </div>
    </div>

    <div id="questionsContainer"></div>

    <div class="wt-alert" style="background:var(--primary-bg);border-color:var(--primary);margin-bottom:20px">
        <i class="fas fa-lightbulb" style="color:var(--accent)"></i>
        <div style="font-size:0.85rem">
            <strong>Comment créer un bon quiz :</strong> Ajoutez 10 questions, proposez 4 options par question, 
            cochez le bouton radio à côté de la bonne réponse. Les élèves gagnent des 🪙 pièces d'or s'ils réussissent.
        </div>
    </div>

    <button type="submit" class="wt-btn wt-btn-primary wt-btn-lg" id="submitBtn">
        <i class="fas fa-save"></i> Publier le quiz
    </button>
    <a href="dashboard.php" class="wt-btn wt-btn-ghost wt-btn-lg" style="margin-left:10px">Annuler</a>

</form>
</div>
</div>
<?php endif;?>
</div>

<script>
let qCount = 0;

function addQuestion(text='', opts=['','','',''], correct=0){
    const i = qCount++;
    const el = document.createElement('div');
    el.className = 'q-block wt-fade';
    el.id = 'q-'+i;
    el.innerHTML = `
        <div class="q-num">Question ${i+1}</div>
        <button type="button" class="q-remove" onclick="removeQ('q-${i}')">✕ Supprimer</button>
        <div class="wt-form-group" style="margin-bottom:16px;margin-top:8px">
            <label class="wt-form-label">Texte de la question *</label>
            <input type="text" name="questions[${i}][text]" class="wt-form-control" 
                   placeholder="Ex : Quelle est la formule de l'eau ?" value="${escHtml(text)}" required>
        </div>
        <div class="wt-form-label" style="margin-bottom:10px">
            Options <span style="color:var(--txt4);font-weight:400">(cochez la bonne réponse)</span>
        </div>
        <div id="opts-${i}">
            ${opts.map((o,j)=>`
            <div class="opt-row">
                <input type="radio" name="questions[${i}][correct]" value="${j}" ${j===correct?'checked':''} id="r${i}${j}">
                <label for="r${i}${j}">Réponse ${j+1}</label>
                <input type="text" name="questions[${i}][options][]" class="wt-form-control" 
                       placeholder="Option ${j+1}" value="${escHtml(o)}">
            </div>`).join('')}
        </div>
    `;
    document.getElementById('questionsContainer').appendChild(el);
    el.scrollIntoView({behavior:'smooth',block:'nearest'});
}

function removeQ(id){ document.getElementById(id)?.remove(); }
function escHtml(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function addQuestions5(){
    for(let i=0;i<5;i++) addQuestion();
}

// Préremplir avec 5 questions vides au chargement
for(let i=0;i<5;i++) addQuestion();

document.getElementById('quizForm').addEventListener('submit', function(){
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
});
</script>
<?php include '../includes/footer.php'; ?>
