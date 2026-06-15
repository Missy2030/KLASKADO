<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') { header('Location: ../login.php'); exit(); }

$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $subject = $_POST['subject'] ?? '';
    $grade = $_POST['grade_level'] ?? '';
    $video_url = trim($_POST['video_url'] ?? '');
    $downloadable = isset($_POST['downloadable']) ? 1 : 0;

    if (!$title || !$subject || !$grade) {
        $error = "Le titre, la matière et la classe sont obligatoires.";
    } else {
        // Convertir URL YouTube en embed si nécessaire
        if (strpos($video_url, 'watch?v=') !== false) {
            preg_match('/watch\?v=([^&]+)/', $video_url, $m);
            $video_url = 'https://www.youtube.com/embed/' . ($m[1] ?? '');
        } elseif (strpos($video_url, 'youtu.be/') !== false) {
            preg_match('/youtu\.be\/([^?]+)/', $video_url, $m);
            $video_url = 'https://www.youtube.com/embed/' . ($m[1] ?? '');
        }
        try {
            $pdo->prepare("INSERT INTO courses (title, description, subject, grade_level, audio_url, is_active, is_downloadable, teacher_id, created_at) VALUES (?,?,?,?,?,1,?,?,NOW())")
                ->execute([$title, $description, $subject, $grade, $video_url, $downloadable, $_SESSION['user_id']]);
            $success = "Cours ajouté avec succès ! Il est maintenant visible par les élèves.";
        } catch (Exception $e) { $error = "Erreur lors de l'enregistrement : " . $e->getMessage(); }
    }
}

$subjects = ['français'=>'📝 Français','maths'=>'🔢 Mathématiques','english'=>'🗣️ Anglais','svt'=>'🧬 SVT','physique'=>'⚛️ Physique-Chimie','histoire'=>'📚 Histoire-Géo','philosophy'=>'🤔 Philosophie','spanish'=>'🇪🇸 Espagnol','pct'=>'💻 Informatique','other'=>'✨ Autre'];
$grades = ['6ème','5ème','4ème','3ème','2nde','1ère','Terminale','Tous niveaux'];

$page_title = "Ajouter un cours — Enseignant"; $active_page = 'teacher'; $depth = '../';
include '../includes/navbar.php';
?>
<div class="wt-page-header" style="background:linear-gradient(135deg,#0891B2 0%,#0D9488 100%);">
    <div class="wt-page-header-inner"><h1>📹 Ajouter un cours vidéo</h1><p>Partagez vos explications avec les élèves du Bénin</p></div>
</div>
<main class="wt-main" style="max-width:760px;">

<?php if ($success): ?>
<div class="wt-alert wt-alert-success" style="margin-bottom:24px;">
    <i class="fas fa-check-circle" style="font-size:1.2rem;"></i>
    <div><?php echo $success; ?> <a href="dashboard.php" style="color:inherit;text-decoration:underline;">Retour au dashboard →</a></div>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="wt-alert wt-alert-error"><i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

    <div class="wt-card">
        <div class="wt-card-header"><span class="wt-card-title"><i class="fas fa-video" style="color:#0891B2;"></i> Informations du cours</span></div>
        <div class="wt-card-body">
            <form method="POST">
                <div class="wt-form-group">
                    <label class="wt-form-label">Titre du cours *</label>
                    <input type="text" name="title" class="wt-form-control" required placeholder="Ex : Les équations du 2ème degré — 1ère" value="<?php echo htmlspecialchars($_POST['title']??''); ?>">
                </div>
                <div class="wt-form-group">
                    <label class="wt-form-label">Description (facultative)</label>
                    <textarea name="description" class="wt-form-control" rows="3" placeholder="Brève présentation du contenu, des objectifs..."><?php echo htmlspecialchars($_POST['description']??''); ?></textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="wt-form-group">
                        <label class="wt-form-label">Matière *</label>
                        <select name="subject" class="wt-form-control" required>
                            <option value="">Choisir une matière...</option>
                            <?php foreach ($subjects as $val => $label): ?>
                            <option value="<?php echo $val; ?>" <?php echo ($_POST['subject']??'')===$val?'selected':''; ?>><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="wt-form-group">
                        <label class="wt-form-label">Classe *</label>
                        <select name="grade_level" class="wt-form-control" required>
                            <option value="">Choisir une classe...</option>
                            <?php foreach ($grades as $g): ?>
                            <option value="<?php echo $g; ?>" <?php echo ($_POST['grade_level']??'')===$g?'selected':''; ?>><?php echo $g; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- URL Vidéo -->
                <div class="wt-form-group">
                    <label class="wt-form-label">🎬 URL de la vidéo YouTube</label>
                    <input type="url" name="video_url" id="video_url" class="wt-form-control" placeholder="https://www.youtube.com/watch?v=... ou https://youtu.be/..." value="<?php echo htmlspecialchars($_POST['video_url']??''); ?>" oninput="previewVideo(this.value)">
                    <p style="font-size:0.82rem;color:var(--gray-400);margin-top:6px;">Les URLs youtube.com/watch et youtu.be sont automatiquement converties.</p>
                </div>

                <!-- Prévisualisation vidéo -->
                <div id="video-preview" style="display:none;margin-bottom:20px;">
                    <label class="wt-form-label">Prévisualisation</label>
                    <div style="position:relative;padding-bottom:56.25%;border-radius:12px;overflow:hidden;background:#000;">
                        <iframe id="preview-iframe" style="position:absolute;inset:0;width:100%;height:100%;border:none;" allowfullscreen></iframe>
                    </div>
                </div>

                <div style="background:var(--gray-50);border-radius:12px;padding:16px;display:flex;align-items:center;gap:12px;margin-bottom:20px;">
                    <input type="checkbox" name="downloadable" id="dl" style="width:20px;height:20px;cursor:pointer;">
                    <label for="dl" style="cursor:pointer;">
                        <div style="font-weight:700;color:var(--gray-800);">📥 Autoriser le téléchargement hors-ligne</div>
                        <div style="font-size:0.85rem;color:var(--gray-500);">Les élèves pourront accéder à ce cours sans connexion</div>
                    </label>
                </div>

                <div style="display:flex;gap:12px;">
                    <button type="submit" class="wt-btn wt-btn-primary" style="flex:1;padding:14px;">✓ Publier le cours</button>
                    <a href="dashboard.php" class="wt-btn wt-btn-outline" style="padding:14px 24px;">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
function previewVideo(url) {
    let embedUrl = '';
    const watchMatch = url.match(/watch\?v=([^&]+)/);
    const shortMatch = url.match(/youtu\.be\/([^?]+)/);
    const embedMatch = url.match(/embed\/([^?]+)/);
    if (watchMatch) embedUrl = 'https://www.youtube.com/embed/' + watchMatch[1];
    else if (shortMatch) embedUrl = 'https://www.youtube.com/embed/' + shortMatch[1];
    else if (embedMatch) embedUrl = url;
    if (embedUrl) {
        document.getElementById('preview-iframe').src = embedUrl;
        document.getElementById('video-preview').style.display = 'block';
    } else {
        document.getElementById('video-preview').style.display = 'none';
    }
}
// Prévisualiser au chargement si URL déjà présente
window.addEventListener('DOMContentLoaded', () => {
    const v = document.getElementById('video_url').value;
    if (v) previewVideo(v);
});
</script>

<?php include '../includes/footer.php'; ?>
