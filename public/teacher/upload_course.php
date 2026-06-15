<?php

require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['teacher', 'admin'])) {
    header('Location: ../login.php'); exit();
}

// Vérifier que l'enseignant est approuvé
if ($_SESSION['user_role'] === 'teacher') {
    try {
        $chk = $pdo->prepare("SELECT is_verified FROM teacher_profiles WHERE user_id = ?");
        $chk->execute([$_SESSION['user_id']]);
        $tp = $chk->fetch();
        if (!$tp || !$tp['is_verified']) {
            header('Location: dashboard.php?error=not_approved'); exit();
        }
    } catch (Exception $e) {}
}

$success = ''; $error = ''; $tid = $_SESSION['user_id'];

// ── Charger les matières depuis la base EDUCLASS ──────────────
try {
    $subjectsRows = $pdo->query("SELECT id, name, slug, icon FROM subjects ORDER BY name")->fetchAll();
} catch (Exception $e) {
    $subjectsRows = [];
}

// Matières qui utilisent l'audio
$AUDIO_SLUGS = [ 'histgeo', 'philosophy'];

$grades = ['6ème','5ème','4ème','3ème','2nde','1ère','Terminale','Tous niveaux'];

$upload_errors = [
    1 => 'Fichier trop grand (limite PHP). Contactez l\'administrateur.',
    2 => 'Fichier trop grand (limite formulaire).',
    3 => 'Upload interrompu. Réessayez.',
    4 => 'Aucun fichier sélectionné.',
    6 => 'Dossier temporaire introuvable.',
    7 => 'Impossible d\'écrire sur le disque.',
];

// ── Traitement POST ───────────────────────────────────────────
// Detecter depassement post_max_size (tout le POST devient vide)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)) {
    $post_max = ini_get('post_max_size');
    $error = "Le fichier est trop volumineux pour le serveur (limite actuelle : {$post_max}). Utilisez un fichier plus petit ou augmentez post_max_size.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST)) {
    $title        = trim($_POST['title'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $subject_id   = intval($_POST['subject_id'] ?? 0);
    $subject_slug = trim($_POST['subject_slug'] ?? '');
    $grade        = trim($_POST['grade_level'] ?? '');
    $downloadable = isset($_POST['downloadable']) ? 1 : 0;

    // Déterminer le type forcé (audio ou video) selon la matière
    $forced_type = in_array($subject_slug, $AUDIO_SLUGS) ? 'audio' : 'video';

    if (!$title || !$subject_id || !$grade) {
        $error = "Le titre, la matière et la classe sont obligatoires.";
    } elseif (!isset($_FILES['media_file']) || $_FILES['media_file']['error'] === 4) {
        $error = "Veuillez sélectionner un fichier " . ($forced_type === 'audio' ? 'audio' : 'vidéo') . ".";
    } elseif ($_FILES['media_file']['error'] !== 0) {
        $error = $upload_errors[$_FILES['media_file']['error']] ?? "Erreur upload code " . $_FILES['media_file']['error'];
    } else {
        $file   = $_FILES['media_file'];
        $ext    = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $sizeMB = round($file['size'] / 1024 / 1024, 1);

        $allowed_video = ['mp4', 'webm', 'mkv', 'avi', 'mov'];
        $allowed_audio = ['mp3', 'ogg', 'wav', 'aac', 'm4a', 'flac'];
        $allowed       = $forced_type === 'audio' ? $allowed_audio : $allowed_video;

        if (!in_array($ext, $allowed)) {
            $error = "Format non autorisé. Formats acceptés : " . implode(', ', array_map('strtoupper', $allowed));
        } elseif ($file['size'] > 800 * 1024 * 1024) {
            $error = "Fichier trop grand ({$sizeMB} MB). Maximum 800 MB.";
        } else {
            // ── Dossier de destination ────────────────────────
            $subdir    = $forced_type === 'audio' ? 'audio/courses' : 'videos/courses';
            $uploadDir = __DIR__ . '/../uploads/' . $subdir . '/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Nom de fichier unique et sécurisé
            $safeName  = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
            $fileName  = uniqid('edu_', true) . '_' . $safeName;
            $destPath  = $uploadDir . $fileName;

            // Chemin relatif pour la base (servi depuis /public/)
            $mediaUrl  = '/uploads/' . $subdir . '/' . $fileName;
            $mediaFile = 'public/uploads/' . $subdir . '/' . $fileName;

            if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                $error = "Impossible de déplacer le fichier. Vérifiez les permissions de : uploads/{$subdir}/";
            } else {
                // ── Traiter la miniature (thumbnail_url) ─────
                $thumbnailUrl = '';
                if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === 0) {
                    $tExt = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
                    if (in_array($tExt, ['jpg','jpeg','png','webp']) && $_FILES['thumbnail']['size'] < 5 * 1024 * 1024) {
                        $thumbDir = __DIR__ . '/../uploads/thumbnails/';
                        if (!is_dir($thumbDir)) mkdir($thumbDir, 0755, true);
                        $thumbName = uniqid('thumb_', true) . '.' . $tExt;
                        if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $thumbDir . $thumbName)) {
                            $thumbnailUrl = '/uploads/thumbnails/' . $thumbName;
                        }
                    }
                }

                try {
                    // ── INSERT avec les vraies colonnes d'EDUCLASS ──
                    $pdo->prepare("
                        INSERT INTO courses
                            (title, description, subject_id, subject, grade_level,
                             teacher_id, content_type, media_url, media_file,
                             media_type, media_size, storage_type, storage_path,
                             thumbnail_url, is_active, is_downloadable, created_at)
                        VALUES
                            (?, ?, ?, ?, ?,
                             ?, ?, ?, ?,
                             ?, ?, 'filesystem', ?,
                             ?, 1, ?, NOW())
                    ")->execute([
                        $title, $description, $subject_id, $subject_slug, $grade,
                        $tid, $forced_type, $mediaUrl, $mediaFile,
                        $forced_type, $file['size'], $destPath,
                        $thumbnailUrl, $downloadable
                    ]);

                    $newId         = $pdo->lastInsertId();
                    $success       = 'ok';
                    $success_id    = $newId;
                    $success_title = htmlspecialchars($title);
                    $success_type  = $forced_type;

                } catch (Exception $e) {
                    @unlink($destPath);
                    $error = "Erreur base de données : " . $e->getMessage();
                }
            }
        }
    }
}

$page_title  = 'Publier un cours — EduClass';
$active_page = 'teacher';
$depth       = '../';
include '../includes/navbar.php';
?>
<style>
.up-wrap{max-width:780px;margin:0 auto;padding:28px 20px}
.up-card{background:var(--card);border:1.5px solid var(--border);border-radius:var(--r-2xl);overflow:hidden;box-shadow:var(--s-hover)}
.up-head{padding:24px 28px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:14px}
.up-head h1{font-size:1.35rem;font-weight:800;color:var(--txt);margin:0}
.up-body{padding:28px}
.field{margin-bottom:20px}
.field label{display:block;font-size:0.82rem;font-weight:800;color:var(--txt3);text-transform:uppercase;letter-spacing:.06em;margin-bottom:7px}
.field input,.field select,.field textarea{width:100%;padding:11px 14px;background:var(--bg);border:1.5px solid var(--border2);border-radius:var(--r);color:var(--txt);font-size:0.92rem;outline:none;transition:border-color .2s;box-sizing:border-box}
.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--primary)}
.field textarea{min-height:90px;resize:vertical}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.type-banner{border-radius:var(--r);padding:10px 16px;margin-bottom:18px;font-size:0.85rem;font-weight:700;display:flex;align-items:center;gap:10px;border-left:4px solid}
.banner-audio{background:#e0f7fa;border-color:#0891B2;color:#0e4f62}
.banner-video{background:#e8f0fe;border-color:#3a5f8b;color:#1a3a5c}
[data-theme="dark"] .banner-audio{background:rgba(8,145,178,.15);color:#67e8f9}
[data-theme="dark"] .banner-video{background:rgba(58,95,139,.2);color:#93c5fd}
.dz{border:2px dashed var(--border2);border-radius:var(--r-xl);padding:32px;text-align:center;cursor:pointer;transition:all .2s;background:var(--bg);position:relative}
.dz:hover,.dz.over{border-color:var(--primary);background:var(--primary-bg)}
.dz.selected{border-color:#10b981;background:#f0fdf4}
[data-theme="dark"] .dz.selected{background:rgba(16,185,129,.1)}
.dz-ico{font-size:2.5rem;margin-bottom:10px}
.dz-label{font-weight:700;color:var(--txt);margin-bottom:4px;font-size:0.95rem}
.dz-hint{font-size:0.78rem;color:var(--txt4)}
.dz input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
.dz-preview{display:none;align-items:center;gap:12px;padding:12px 16px;background:var(--card);border:1.5px solid #10b981;border-radius:var(--r);margin-top:12px}
.dz-preview.show{display:flex}
.progress-bar-wrap{display:none;margin-top:14px}
.progress-bar-wrap.show{display:block}
.progress-bar-bg{background:var(--border2);border-radius:99px;height:8px;overflow:hidden}
.progress-bar-fill{background:var(--primary);height:100%;border-radius:99px;width:0%;transition:width .3s}
.progress-label{font-size:0.78rem;color:var(--txt4);margin-top:6px;text-align:center}
.thumb-row{display:flex;gap:16px;align-items:flex-start}
.thumb-preview-wrap img{width:100px;height:64px;object-fit:cover;border-radius:var(--r);border:1.5px solid var(--border);display:none}
.up-err{background:#fef2f2;border:1.5px solid #fca5a5;border-radius:var(--r);padding:12px 16px;color:#991b1b;font-size:0.88rem;margin-bottom:18px;display:flex;align-items:center;gap:10px}
[data-theme="dark"] .up-err{background:rgba(239,68,68,.12);border-color:#f87171;color:#fca5a5}
.up-ok{background:#f0fdf4;border:1.5px solid #86efac;border-radius:var(--r-xl);padding:24px;text-align:center;margin-bottom:24px}
[data-theme="dark"] .up-ok{background:rgba(16,185,129,.1);border-color:#34d399}
@media(max-width:600px){.row2{grid-template-columns:1fr}}
</style>

<div class="up-wrap">

<?php if ($success === 'ok'): ?>
<div class="up-ok wt-fade">
    <div style="font-size:2.5rem;margin-bottom:10px"><?= $success_type === 'audio' ? '🎧' : '🎬' ?></div>
    <h2 style="color:var(--txt);margin-bottom:6px">Cours publié avec succès !</h2>
    <p style="color:var(--txt3);margin-bottom:18px">« <?= $success_title ?> » est maintenant visible par les élèves.</p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a href="../course.php?id=<?= $success_id ?>" class="wt-btn wt-btn-primary">
            <i class="fas fa-eye"></i> Voir le cours
        </a>
        <a href="upload_course.php" class="wt-btn" style="background:var(--card);border:1.5px solid var(--border);color:var(--txt)">
            <i class="fas fa-plus"></i> Publier un autre cours
        </a>
        <a href="dashboard.php" class="wt-btn" style="background:var(--card);border:1.5px solid var(--border);color:var(--txt)">
            <i class="fas fa-home"></i> Mon tableau de bord
        </a>
    </div>
</div>
<?php endif; ?>

<div class="up-card wt-fade">
    <div class="up-head">
        <span style="font-size:1.8rem">📤</span>
        <div>
            <h1>Publier un cours</h1>
            <p style="color:var(--txt4);font-size:0.82rem;margin:2px 0 0">Vidéo ou audio selon la matière — max 800 MB</p>
        </div>
    </div>
    <div class="up-body">

        <?php if ($error): ?>
        <div class="up-err">
            <i class="fas fa-exclamation-triangle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="uploadForm">

            <div class="row2">
                <div class="field">
                    <label>Matière *</label>
                    <select name="subject_id" id="subjectSel" required onchange="updateMediaType()">
                        <option value="">Choisir une matière…</option>
                        <?php foreach ($subjectsRows as $s):
                            $isAudio = in_array($s['slug'], $AUDIO_SLUGS);
                            $type    = $isAudio ? 'audio' : 'video';
                            $typeLabel = $isAudio ? '🎧 Audio' : '🎬 Vidéo';
                        ?>
                        <option value="<?= $s['id'] ?>"
                                data-slug="<?= htmlspecialchars($s['slug']) ?>"
                                data-type="<?= $type ?>"
                                <?= (($_POST['subject_id'] ?? '') == $s['id']) ? 'selected' : '' ?>>
                            <?= $s['icon'] . ' ' . htmlspecialchars($s['name']) ?> (<?= $typeLabel ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="subject_slug" id="subjectSlug" value="<?= htmlspecialchars($_POST['subject_slug'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Niveau / Classe *</label>
                    <select name="grade_level" required>
                        <option value="">Choisir…</option>
                        <?php foreach ($grades as $g): ?>
                        <option value="<?= $g ?>" <?= (($_POST['grade_level'] ?? '') === $g) ? 'selected' : '' ?>><?= $g ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="field">
                <label>Titre du cours *</label>
                <input type="text" name="title" placeholder="Ex : Les compléments circonstanciels — 5ème"
                       required maxlength="200"
                       value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
            </div>

            <div class="field">
                <label>Description (optionnel)</label>
                <textarea name="description" placeholder="Décrivez brièvement ce cours, ses objectifs…"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <!-- Bannière type -->
            <div class="type-banner banner-video" id="typeBanner">
                <span id="typeIco">🎬</span>
                <div>
                    <strong id="typeLabel">Sélectionnez une matière pour voir le format requis</strong>
                    <span id="typeHint" style="font-weight:400;margin-left:6px;opacity:.8"></span>
                </div>
            </div>

            <!-- Dropzone -->
            <div class="field">
                <label id="dzLabel">🎬 Fichier vidéo *</label>
                <div class="dz" id="dropzone"
                     ondragover="dzOver(event)" ondragleave="dzLeave()" ondrop="dzDrop(event)">
                    <div class="dz-ico" id="dzIco">🎬</div>
                    <div class="dz-label" id="dzText">Glissez votre fichier ici ou cliquez pour choisir</div>
                    <div class="dz-hint" id="dzFormats">MP4, WebM, AVI, MOV, MKV — max 800 MB</div>
                    <input type="file" name="media_file" id="mediaInput"
                           accept=".mp4,.webm,.mkv,.avi,.mov"
                           onchange="fileChosen(this)">
                </div>
                <div class="dz-preview" id="dzPreview">
                    <span id="dzPrevIco" style="font-size:1.5rem">🎬</span>
                    <div style="flex:1;min-width:0">
                        <div id="dzPrevName" style="font-weight:700;font-size:0.88rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"></div>
                        <div id="dzPrevSize" style="font-size:0.75rem;color:var(--txt4)"></div>
                    </div>
                    <span style="color:#10b981;font-weight:700">✅</span>
                </div>
                <!-- Barre de progression pendant l'envoi -->
                <div class="progress-bar-wrap" id="progressWrap">
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fill" id="progressFill"></div>
                    </div>
                    <div class="progress-label" id="progressLabel">Envoi en cours…</div>
                </div>
            </div>

            <!-- Miniature -->
            <div class="field">
                <label>🖼️ Image de couverture (optionnel)</label>
                <div class="thumb-row">
                    <div style="flex:1">
                        <input type="file" name="thumbnail" accept=".jpg,.jpeg,.png,.webp"
                               style="padding:8px;font-size:0.85rem" onchange="previewThumb(this)">
                        <div style="font-size:0.75rem;color:var(--txt4);margin-top:4px">
                            JPG, PNG, WebP — max 5 MB. Recommandé : 1280×720 px
                        </div>
                    </div>
                    <div class="thumb-preview-wrap">
                        <img id="thumbPreview" src="" alt="Aperçu">
                    </div>
                </div>
            </div>

            <!-- Option téléchargement -->
            <div class="field" style="display:flex;align-items:center;gap:12px;background:var(--bg);border-radius:var(--r);padding:14px 16px;border:1.5px solid var(--border2)">
                <input type="checkbox" name="downloadable" id="dlCheck" value="1"
                       style="width:20px;height:20px;accent-color:var(--primary);cursor:pointer"
                       <?= isset($_POST['downloadable']) ? 'checked' : '' ?>>
                <label for="dlCheck" style="text-transform:none;font-size:0.9rem;letter-spacing:0;cursor:pointer;margin:0">
                    <strong>📥 Autoriser le téléchargement hors-ligne</strong><br>
                    <span style="font-size:0.8rem;color:var(--txt4)">Les élèves pourront accéder à ce cours sans connexion</span>
                </label>
            </div>

            <button type="submit" id="submitBtn" class="wt-btn wt-btn-primary"
                    style="width:100%;justify-content:center;font-size:1rem;padding:14px;margin-top:8px">
                <i class="fas fa-upload"></i> Publier le cours
            </button>

        </form>
    </div>
</div>
</div>

<script>
var AUDIO_SLUGS = <?= json_encode($AUDIO_SLUGS) ?>;
var AUDIO_FMT   = '.mp3,.wav,.ogg,.aac,.m4a,.flac';
var VIDEO_FMT   = '.mp4,.webm,.mkv,.avi,.mov';

function updateMediaType() {
    const sel  = document.getElementById('subjectSel');
    const opt  = sel.options[sel.selectedIndex];
    const slug = (opt ? opt.dataset.slug : '') || '';
    const type = (opt ? opt.dataset.type : 'video') || 'video';

    document.getElementById('subjectSlug').value = slug;

    const isAudio = type === 'audio';
    const banner  = document.getElementById('typeBanner');
    const input   = document.getElementById('mediaInput');

    if (isAudio) {
        banner.className = 'type-banner banner-audio';
        document.getElementById('typeIco').textContent   = '🎧';
        document.getElementById('typeLabel').textContent = 'Cette matière utilise le format AUDIO';
        document.getElementById('typeHint').textContent  = '(MP3, M4A, WAV, AAC, OGG, FLAC)';
        document.getElementById('dzLabel').textContent   = '🎧 Fichier audio *';
        document.getElementById('dzIco').textContent     = '🎧';
        document.getElementById('dzText').textContent    = 'Glissez votre fichier audio ici ou cliquez';
        document.getElementById('dzFormats').textContent = 'MP3, M4A, WAV, AAC, OGG — max 800 MB';
        document.getElementById('dzPrevIco').textContent = '🎧';
        input.accept = AUDIO_FMT;
    } else {
        banner.className = 'type-banner banner-video';
        document.getElementById('typeIco').textContent   = '🎬';
        document.getElementById('typeLabel').textContent = (opt && opt.value) ? 'Cette matière utilise le format VIDÉO' : 'Sélectionnez une matière pour voir le format requis';
        document.getElementById('typeHint').textContent  = (opt && opt.value) ? '(MP4, WebM, MOV, AVI, MKV)' : '';
        document.getElementById('dzLabel').textContent   = '🎬 Fichier vidéo *';
        document.getElementById('dzIco').textContent     = '🎬';
        document.getElementById('dzText').textContent    = 'Glissez votre vidéo ici ou cliquez pour choisir';
        document.getElementById('dzFormats').textContent = 'MP4, WebM, AVI, MOV, MKV — max 800 MB';
        document.getElementById('dzPrevIco').textContent = '🎬';
        input.accept = VIDEO_FMT;
    }

    document.getElementById('dropzone').classList.remove('selected');
    document.getElementById('dzPreview').classList.remove('show');
}

function fileChosen(input) {
    if (!input.files[0]) return;
    const f = input.files[0];
    document.getElementById('dropzone').classList.add('selected');
    document.getElementById('dzPrevName').textContent = f.name;
    document.getElementById('dzPrevSize').textContent = (f.size / 1024 / 1024).toFixed(1) + ' MB';
    document.getElementById('dzPreview').classList.add('show');
}

function dzOver(e)  { e.preventDefault(); document.getElementById('dropzone').classList.add('over'); }
function dzLeave()  { document.getElementById('dropzone').classList.remove('over'); }
function dzDrop(e) {
    e.preventDefault(); dzLeave();
    const fi = document.getElementById('mediaInput');
    const dt = new DataTransfer();
    dt.items.add(e.dataTransfer.files[0]);
    fi.files = dt.files;
    fileChosen(fi);
}

function previewThumb(input) {
    if (!input.files[0]) return;
    const img = document.getElementById('thumbPreview');
    img.src = URL.createObjectURL(input.files[0]);
    img.style.display = 'block';
}

// Barre de progression lors de l'envoi (XHR)
document.getElementById('uploadForm').addEventListener('submit', function(e) {
    const fi = document.getElementById('mediaInput');
    if (!fi.files || !fi.files[0]) return;
    const f = fi.files[0];
    const maxBytes = 650 * 1024 * 1024; // 650 MB = limite post_max_size
    if (f.size > maxBytes) {
        e.preventDefault();
        alert('Fichier trop volumineux : ' + (f.size/1024/1024).toFixed(0) + ' MB. Limite max: 650 MB. Compressez votre video avant envoi.');
        return;
    }
    const btn = document.getElementById('submitBtn');
    btn.disabled  = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi en cours (' + (f.size/1024/1024).toFixed(0) + ' MB)... ne pas fermer la page';
});

// Init
updateMediaType();
</script>

<?php include '../includes/footer.php'; ?>