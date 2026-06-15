<?php
require_once 'private/db_connection.php';

// ── Vérifier abonnement ────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$_uplan = null;
$_uexp = null;
try {
    $sp = $pdo->prepare("SELECT plan_slug, plan_expires FROM users WHERE id=?");
    $sp->execute([$_SESSION['user_id']]);
    $srow = $sp->fetch();
    $_uplan = $srow['plan_slug'] ?? null;
    $_uexp  = $srow['plan_expires'] ?? null;
} catch (Exception $e) {}

$_is_premium = !empty($_uplan) && $_uplan !== 'free' && !empty($_uexp) && strtotime($_uexp) > time();

if (!$_is_premium) {
    $_vcnt = 0;
    try {
        $vc = $pdo->prepare("SELECT COUNT(DISTINCT course_id) as cnt FROM user_progress WHERE user_id=? AND created_at >= DATE_FORMAT(NOW(),'%Y-%m-01')");
        $vc->execute([$_SESSION['user_id']]);
        $_vcnt = intval($vc->fetch()['cnt'] ?? 0);
    } catch (Exception $e) {}
    if ($_vcnt >= 5) {
        $_SESSION['paywall_redirect'] = $_SERVER['REQUEST_URI'];
        header('Location: paywall.php');
        exit;
    }
}

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: category.php');
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT c.id,c.title,c.description,c.subject,c.grade_level,
        c.content_type,c.media_url,c.media_size,c.is_downloadable,
        c.thumbnail_url,c.created_at,c.duration,c.view_count,
        COALESCE(u.first_name,'') as first_name,COALESCE(u.last_name,'') as last_name,u.id as teacher_id
        FROM courses c LEFT JOIN users u ON c.teacher_id=u.id
        WHERE c.id=? AND c.is_active=1");
    $stmt->execute([$id]);
    $course = $stmt->fetch();
    if (!$course) {
        header('Location: category.php');
        exit();
    }

    // Progression
    $progress = ['last_position' => 0, 'listening_time' => 0, 'completed' => 0];
    if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student') {
        try {
            $p = $pdo->prepare("SELECT last_position,listening_time,completed FROM user_progress WHERE user_id=? AND course_id=?");
            $p->execute([$_SESSION['user_id'], $id]);
            $prow = $p->fetch();
            if ($prow) $progress = $prow;
            else $pdo->prepare("INSERT IGNORE INTO user_progress (user_id,course_id,completed,last_position,listening_time,updated_at) VALUES (?,?,0,0,0,NOW())")->execute([$_SESSION['user_id'], $id]);
        } catch (Exception $e) {}
    }

    // Quiz
    $quiz = null;
    try {
        $q = $pdo->prepare("SELECT id FROM quizzes WHERE course_id=? AND is_active=1 LIMIT 1");
        $q->execute([$id]);
        $quiz = $q->fetch();
    } catch (Exception $e) {}

    // Cours liés
    $related = [];
    try {
        $r = $pdo->prepare("SELECT id,title,subject,grade_level,content_type FROM courses WHERE teacher_id=? AND id!=? AND is_active=1 LIMIT 4");
        $r->execute([$course['teacher_id'], $id]);
        $related = $r->fetchAll();
    } catch (Exception $e) {}
} catch (Exception $e) {
    header('Location: category.php');
    exit();
}

// ── Déterminer type et URL du média ──────────────────────────
$AUDIO_SUBJECTS = ['anglais', 'histoire', 'philosophie', 'english', 'philosophy'];
$isAudio = ($course['content_type'] === 'audio') || in_array(strtolower($course['subject']), $AUDIO_SUBJECTS);

// ── CONSTRUCTION DE L'URL DU MÉDIA (SIMPLIFIÉE) ──
$mediaUrl = '';
$localFile = $course['media_url'] ?? '';

if (!empty($localFile)) {
    // On garde le chemin tel quel dans la base
    $mediaUrl = $localFile;
    // On remplace simplement les espaces pour l'URL
    $mediaUrl = str_replace(' ', '%20', $mediaUrl);
}

// Miniature
$thumbUrl = !empty($course['thumbnail_url']) ? htmlspecialchars($course['thumbnail_url']) : '';

// Téléchargement
$downloadUrl = '';
if ($course['is_downloadable'] && $mediaUrl) {
    $downloadUrl = $mediaUrl;
}

$sizeMB = !empty($course['media_size']) ? round($course['media_size'] / 1024 / 1024, 1) : 0;
$durationMin = $course['duration'] ? round($course['duration'] / 60) : 0;

$icons = [
    'maths' => '🔢',
    'français' => '📝',
    'francais' => '📝',
    'anglais' => '🗣️',
    'english' => '🗣️',
    'svt' => '🧬',
    'physique' => '⚛️',
    'histoire' => '📚',
    'philosophie' => '🤔',
    'philosophy' => '🤔',
    'pct' => '💻'
];
$subIco   = $icons[strtolower($course['subject'])] ?? '🎓';
$initials = strtoupper(substr($course['first_name'] ?? 'P', 0, 1) . substr($course['last_name'] ?? 'R', 0, 1));

$page_title = htmlspecialchars($course['title']) . ' — Klaskado';
$active_page = 'courses';
$depth = '';
include 'includes/navbar.php';
?>

<style>
    /* TES STYLES EXISTANTS (je les garde identiques) */
    .crs-wrap { max-width: 1060px; margin: 0 auto; padding: 24px 20px; }
    .back-btn { display: inline-flex; align-items: center; gap: 8px; color: var(--txt3); font-weight: 700; font-size: 0.85rem; text-decoration: none; padding: 8px 16px; border-radius: var(--r-full); background: var(--card); border: 1px solid var(--border); transition: all var(--t); margin-bottom: 22px; }
    .back-btn:hover { border-color: var(--primary); color: var(--primary); }
    .crs-grid { display: grid; grid-template-columns: 1fr 320px; gap: 22px; align-items: start; }
    .course-banner { width: 100%; aspect-ratio: 16/9; border-radius: var(--r-xl) var(--r-xl) 0 0; overflow: hidden; position: relative; background: #000; }
    .course-banner img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .banner-overlay { position: absolute; inset: 0; background: linear-gradient(to bottom, transparent 40%, rgba(0, 0, 0, .75)); }
    .banner-type-badge { position: absolute; top: 14px; left: 14px; display: flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: var(--r-full); font-size: 0.8rem; font-weight: 800; backdrop-filter: blur(8px); }
    .badge-video { background: rgba(29, 78, 216, .85); color: white; }
    .badge-audio { background: rgba(8, 145, 178, .85); color: white; }
    .banner-title { position: absolute; bottom: 16px; left: 18px; right: 18px; color: white; font-size: 1.15rem; font-weight: 800; line-height: 1.3; text-shadow: 0 1px 4px rgba(0, 0, 0, .6); }
    .banner-no-img { width: 100%; aspect-ratio: 16/9; display: flex; align-items: center; justify-content: center; font-size: 5rem; border-radius: var(--r-xl) var(--r-xl) 0 0; }
    .banner-video-bg { background: linear-gradient(135deg, #1D4ED8, #1e2d3e); }
    .banner-audio-bg { background: linear-gradient(135deg, #0891B2, #0D9488); }
    .video-player-card { background: #000; border-radius: 0 0 var(--r-xl) var(--r-xl); overflow: hidden; box-shadow: var(--s-hover); margin-bottom: 20px; }
    .video-player-card video { width: 100%; display: block; max-height: 420px; }
    .video-controls-bar { background: #111827; padding: 12px 16px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .video-tag { background: #1D4ED8; color: white; padding: 4px 14px; border-radius: var(--r-full); font-size: 0.75rem; font-weight: 800; }
    .video-meta-inline { color: #9ca3af; font-size: 0.8rem; flex: 1; }
    .audio-player-card { background: var(--card); border: 1.5px solid var(--border); border-radius: 0 0 var(--r-xl) var(--r-xl); overflow: hidden; box-shadow: var(--s-hover); margin-bottom: 20px; }
    .audio-ui { background: linear-gradient(135deg, #0891B2 0%, #0D9488 100%); padding: 22px 20px; }
    .audio-now-playing { color: rgba(255, 255, 255, .75); font-size: 0.73rem; font-weight: 800; text-transform: uppercase; letter-spacing: .1em; margin-bottom: 8px; display: flex; align-items: center; gap: 6px; }
    .audio-dot { width: 6px; height: 6px; background: #f4b740; border-radius: 50%; animation: pulse 1.2s infinite; }
    @keyframes pulse { 0%,100% { opacity: 1; transform: scale(1); } 50% { opacity: .5; transform: scale(.8); } }
    .audio-track-title { color: white; font-size: 1.05rem; font-weight: 800; margin-bottom: 6px; line-height: 1.35; }
    .audio-track-meta { color: rgba(255, 255, 255, .65); font-size: 0.8rem; margin-bottom: 16px; }
    .audio-waveform { display: flex; align-items: center; gap: 2px; height: 32px; margin-bottom: 14px; overflow: hidden; }
    .wf-bar { flex: 1; background: rgba(255, 255, 255, .25); border-radius: 1px; transition: height .1s; }
    .audio-controls { display: flex; align-items: center; gap: 10px; }
    .audio-ctrl-btn { width: 36px; height: 36px; border-radius: 50%; background: rgba(255, 255, 255, .2); color: white; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; transition: .2s; flex-shrink: 0; }
    .audio-ctrl-btn:hover { background: rgba(255, 255, 255, .35); }
    .audio-play-btn { width: 52px; height: 52px; background: white; color: #0891B2; font-size: 1.1rem; box-shadow: 0 2px 12px rgba(0, 0, 0, .25); }
    .audio-play-btn:hover { transform: scale(1.08); }
    .audio-progress-wrap { flex: 1; min-width: 0; }
    .audio-prog-track { height: 4px; background: rgba(255, 255, 255, .3); border-radius: 2px; cursor: pointer; position: relative; margin-bottom: 4px; }
    .audio-prog-fill { height: 100%; background: white; border-radius: 2px; pointer-events: none; transition: width .2s; }
    .audio-time { color: rgba(255, 255, 255, .7); font-size: 0.72rem; display: flex; justify-content: space-between; }
    .audio-speed-bar { padding: 10px 14px; display: flex; align-items: center; gap: 8px; font-size: 0.78rem; color: var(--txt3); border-top: 1px solid var(--border); }
    .speed-btn { padding: 3px 10px; border-radius: var(--r-full); border: 1.5px solid var(--border); background: transparent; font-size: 0.75rem; font-weight: 700; cursor: pointer; color: var(--txt3); transition: .15s; }
    .speed-btn.active, .speed-btn:hover { background: var(--primary); color: white; border-color: var(--primary); }
    .prog-card { background: var(--card); border: 1px solid var(--border); border-radius: var(--r-xl); padding: 16px 18px; margin-bottom: 14px; }
    .prog-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
    .prog-lbl { font-size: 0.85rem; font-weight: 800; color: var(--txt); }
    .prog-pct-val { font-size: 1rem; font-weight: 800; color: var(--primary); }
    .prog-track { height: 8px; background: var(--bg); border-radius: 4px; overflow: hidden; margin-bottom: 6px; }
    .prog-fill { height: 100%; background: linear-gradient(90deg, var(--primary), var(--accent)); border-radius: 4px; transition: width .4s ease; min-width: 2px; }
    .prog-sub { font-size: 0.75rem; color: var(--txt4); }
    .side-card { background: var(--card); border: 1px solid var(--border); border-radius: var(--r-xl); overflow: hidden; margin-bottom: 14px; }
    .side-head { padding: 12px 16px; border-bottom: 1px solid var(--border); font-weight: 800; font-size: 0.85rem; color: var(--txt); }
    .side-body { padding: 10px; }
    .rel-item { display: flex; gap: 10px; align-items: center; padding: 8px; border-radius: var(--r); text-decoration: none; transition: all var(--t); }
    .rel-item:hover { background: var(--bg); }
    .rel-ico { width: 36px; height: 36px; border-radius: var(--r); background: var(--primary-bg); display: flex; align-items: center; justify-content: center; font-size: .9rem; flex-shrink: 0; }
    .dl-card { background: linear-gradient(135deg, var(--primary-bg), var(--accent-bg)); border: 1.5px solid var(--border2); border-radius: var(--r-xl); padding: 16px; text-align: center; margin-bottom: 14px; }
    .quiz-card { background: linear-gradient(135deg, var(--accent-bg), #fef9e7); border: 2px solid var(--accent); border-radius: var(--r-xl); padding: 18px; text-align: center; margin-bottom: 14px; }
    @media(max-width:860px) { .crs-grid { grid-template-columns: 1fr; } }
</style>

<div class="crs-wrap">
    <a href="category.php" class="back-btn wt-fade"><i class="fas fa-arrow-left"></i> Retour aux cours</a>
    <div class="crs-grid">
        <div>
            <?php if ($isAudio): ?>
                <!-- Bannière audio -->
                <div class="wt-fade">
                    <?php if ($thumbUrl): ?>
                        <div class="course-banner">
                            <img src="<?php echo $thumbUrl; ?>" alt="Bannière" onerror="this.style.display='none'">
                            <div class="banner-overlay"></div>
                            <div class="banner-type-badge badge-audio"><i class="fas fa-headphones"></i> Audio · <?php echo ucfirst($course['subject']); ?></div>
                            <div class="banner-title"><?php echo htmlspecialchars($course['title']); ?></div>
                        </div>
                    <?php else: ?>
                        <div class="banner-no-img banner-audio-bg">
                            <div style="text-align:center">
                                <div style="font-size:4rem;margin-bottom:8px">🎧</div>
                                <div class="banner-type-badge badge-audio" style="position:static;display:inline-flex;margin:0 auto"><i class="fas fa-headphones"></i> Cours Audio — <?php echo ucfirst($course['subject']); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Lecteur audio -->
                <div class="audio-player-card wt-fade">
                    <div class="audio-ui">
                        <div class="audio-now-playing"><span class="audio-dot"></span> En cours de lecture</div>
                        <div class="audio-track-title"><?php echo htmlspecialchars($course['title']); ?></div>
                        <div class="audio-track-meta"><?php echo ucfirst($course['subject']); ?> · <?php echo $course['grade_level']; ?><?php if ($durationMin): ?> · <?php echo $durationMin; ?> min<?php endif; ?></div>
                        <div class="audio-waveform" id="waveform"><?php for ($i = 0; $i < 40; $i++): $h = rand(20, 90); ?><div class="wf-bar" id="wfb<?php echo $i; ?>" style="height:<?php echo $h; ?>%"></div><?php endfor; ?></div>
                        <audio id="audioEl" preload="metadata" style="display:none"><?php if ($mediaUrl): ?><source src="<?php echo htmlspecialchars($mediaUrl); ?>" type="audio/mpeg"><?php endif; ?></audio>
                        <div class="audio-controls">
                            <button class="audio-ctrl-btn" onclick="skipAudio(-30)" title="-30s"><i class="fas fa-backward"></i><span style="font-size:0.55rem;display:block;margin-top:1px">-30s</span></button>
                            <button class="audio-play-btn audio-ctrl-btn" id="playPauseBtn" onclick="togglePlayPause()"><i class="fas fa-play" id="playIcon"></i></button>
                            <button class="audio-ctrl-btn" onclick="skipAudio(30)" title="+30s"><i class="fas fa-forward"></i><span style="font-size:0.55rem;display:block;margin-top:1px">+30s</span></button>
                            <div class="audio-progress-wrap">
                                <div class="audio-prog-track" id="progTrack" onclick="seekAudio(event)"><div class="audio-prog-fill" id="audioFill" style="width:0%"></div></div>
                                <div class="audio-time"><span id="curTime">0:00</span><span id="totTime">--:--</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="audio-speed-bar"><span><i class="fas fa-tachometer-alt"></i> Vitesse :</span><?php foreach (['0.75', '1', '1.25', '1.5', '2'] as $sp): ?><button class="speed-btn <?php echo $sp === '1' ? 'active' : ''; ?>" onclick="setSpeed(<?php echo $sp; ?>,this)"><?php echo $sp; ?>x</button><?php endforeach; ?></div>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student'): ?>
                        <div style="padding:12px 16px;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
                            <span style="font-size:0.78rem;color:var(--txt3)"><i class="fas fa-chart-line"></i> Progression</span>
                            <span id="progPct" style="font-size:0.85rem;font-weight:800;color:var(--primary)">0%</span>
                        </div>
                        <div class="prog-track" style="margin:0 16px 12px;border-radius:4px;height:6px;background:var(--bg)"><div class="prog-fill" id="progFill" style="width:<?php echo $progress['completed'] ? '100' : '0'; ?>%"></div></div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Bannière vidéo -->
                <div class="wt-fade">
                    <?php if ($thumbUrl): ?>
                        <div class="course-banner" id="videoBanner" style="cursor:pointer" onclick="document.getElementById('videoEl').play();this.style.display='none'">
                            <img src="<?php echo $thumbUrl; ?>" alt="Bannière">
                            <div class="banner-overlay"></div>
                            <div class="banner-type-badge badge-video"><i class="fas fa-video"></i> Vidéo · <?php echo ucfirst($course['subject']); ?></div>
                            <div class="banner-title"><?php echo htmlspecialchars($course['title']); ?></div>
                            <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center"><div style="width:64px;height:64px;background:rgba(255,255,255,0.9);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.5rem;color:#1D4ED8;box-shadow:0 4px 20px rgba(0,0,0,0.4)">▶</div></div>
                        </div>
                    <?php else: ?>
                        <div style="width:100%;aspect-ratio:16/9;background:linear-gradient(135deg,#1D4ED8 0%,#1e2d3e 100%);border-radius:var(--r-xl) var(--r-xl) 0 0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px;cursor:pointer" id="videoBanner" onclick="document.getElementById('videoEl').play();this.style.display='none'">
                            <div style="width:72px;height:72px;background:rgba(255,255,255,0.15);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2.5rem;border:2px solid rgba(255,255,255,0.3)"><?php echo $subIco; ?></div>
                            <div style="text-align:center"><div style="color:white;font-size:1.1rem;font-weight:800;margin-bottom:6px"><?php echo htmlspecialchars($course['title']); ?></div><div style="color:rgba(255,255,255,0.7);font-size:0.8rem"><?php echo ucfirst($course['subject']); ?> · <?php echo $course['grade_level']; ?></div></div>
                            <div style="width:56px;height:56px;background:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:#1D4ED8;box-shadow:0 4px 20px rgba(0,0,0,0.3)">▶</div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Lecteur vidéo -->
                <div class="video-player-card wt-fade">
                    <?php if ($mediaUrl): ?>
                        <video id="videoEl" controls preload="metadata" style="width:100%;max-height:400px;background:#000" <?php if ($progress['last_position'] > 5): ?>onloadedmetadata="this.currentTime=<?php echo floatval($progress['last_position']); ?>"<?php endif; ?>>
                            <source src="<?php echo htmlspecialchars($mediaUrl); ?>" type="video/mp4">
                            <p style="color:white;padding:20px">Format vidéo non supporté par votre navigateur.</p>
                        </video>
                        <div style="background:#111827;padding:10px 16px;display:flex;align-items:center;justify-content:center;gap:12px">
                            <button onclick="skipVideo(-30)" style="background:#374151;color:white;border:none;border-radius:8px;padding:6px 14px;cursor:pointer;font-size:0.8rem;font-weight:700;display:flex;align-items:center;gap:5px" title="Reculer de 30s"><i class="fas fa-backward"></i> −30s</button>
                            <button onclick="skipVideo(-10)" style="background:#374151;color:white;border:none;border-radius:8px;padding:6px 14px;cursor:pointer;font-size:0.8rem;font-weight:700;display:flex;align-items:center;gap:5px" title="Reculer de 10s"><i class="fas fa-backward"></i> −10s</button>
                            <button onclick="skipVideo(10)" style="background:#1D4ED8;color:white;border:none;border-radius:8px;padding:6px 14px;cursor:pointer;font-size:0.8rem;font-weight:700;display:flex;align-items:center;gap:5px" title="Avancer de 10s">+10s <i class="fas fa-forward"></i></button>
                            <button onclick="skipVideo(30)" style="background:#1D4ED8;color:white;border:none;border-radius:8px;padding:6px 14px;cursor:pointer;font-size:0.8rem;font-weight:700;display:flex;align-items:center;gap:5px" title="Avancer de 30s">+30s <i class="fas fa-forward"></i></button>
                        </div>
                    <?php else: ?>
                        <div style="height:280px;display:flex;align-items:center;justify-content:center;color:#9ca3af"><div style="text-align:center"><i class="fas fa-exclamation-triangle" style="font-size:2.5rem;margin-bottom:10px;display:block"></i>Vidéo non disponible</div></div>
                    <?php endif; ?>
                    <div class="video-controls-bar">
                        <span class="video-tag"><i class="fas fa-video"></i> Vidéo</span>
                        <span class="video-meta-inline"><?php echo ucfirst($course['subject']); ?> · <?php echo $course['grade_level']; ?> · Par <?php echo htmlspecialchars(($course['first_name'] ?? '') . ' ' . ($course['last_name'] ?? '')); ?></span>
                        <?php if ($sizeMB): ?><span style="color:#6b7280;font-size:0.78rem"><?php echo $sizeMB; ?> MB</span><?php endif; ?>
                    </div>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student'): ?>
                        <div style="padding:10px 16px;border-top:1px solid #1f2937;display:flex;justify-content:space-between;align-items:center;background:#0f172a">
                            <span style="font-size:0.78rem;color:#9ca3af"><i class="fas fa-chart-line"></i> Progression</span>
                            <span id="progPct" style="font-size:0.85rem;font-weight:800;color:#60a5fa">0%</span>
                        </div>
                        <div style="height:4px;background:#1f2937;margin:0"><div id="progFill" style="height:100%;background:linear-gradient(90deg,#3b82f6,#f4b740);width:<?php echo $progress['completed'] ? '100' : '0'; ?>%;transition:width .4s"></div></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Info cours -->
            <div class="side-card wt-fade">
                <div class="side-head"><i class="fas <?php echo $isAudio ? 'fa-headphones' : 'fa-video'; ?>" style="color:var(--primary)"></i> <?php echo $isAudio ? 'À propos de ce cours audio' : 'À propos de cette vidéo'; ?></div>
                <div style="padding:16px">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
                        <div style="width:36px;height:36px;background:var(--primary);color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:0.8rem;font-weight:800"><?php echo $initials; ?></div>
                        <div><div style="font-weight:700;color:var(--txt)"><?php echo htmlspecialchars(($course['first_name'] ?? '') . ' ' . ($course['last_name'] ?? '')); ?></div><div style="font-size:0.75rem;color:var(--txt4)">Enseignant Klaskado</div></div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
                        <span style="background:var(--bg);border:1px solid var(--border);border-radius:var(--r-full);padding:3px 10px;font-size:0.75rem;font-weight:700;color:var(--txt3)"><i class="fas fa-graduation-cap"></i> <?php echo $course['grade_level']; ?></span>
                        <?php if ($durationMin): ?><span style="background:var(--bg);border:1px solid var(--border);border-radius:var(--r-full);padding:3px 10px;font-size:0.75rem;font-weight:700;color:var(--txt3)"><i class="fas fa-clock"></i> ~<?php echo $durationMin; ?> min</span><?php endif; ?>
                        <?php if ($course['is_downloadable']): ?><span style="background:var(--bg);border:1px solid var(--border);border-radius:var(--r-full);padding:3px 10px;font-size:0.75rem;font-weight:700;color:var(--txt3)"><i class="fas fa-download"></i> Téléchargeable</span><?php endif; ?>
                    </div>
                    <?php if ($course['description']): ?>
                        <p style="color:var(--txt3);font-size:0.88rem;line-height:1.7"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student'): ?>
                <div class="prog-card wt-fade">
                    <div class="prog-head"><span class="prog-lbl"><i class="fas fa-chart-line"></i> Votre progression</span><span class="prog-pct-val" id="progPctSide"><?php echo $progress['completed'] ? '100%' : '0%'; ?></span></div>
                    <div class="prog-track"><div class="prog-fill" id="progFillSide" style="width:<?php echo $progress['completed'] ? '100' : '0'; ?>%"></div></div>
                    <div class="prog-sub" id="progSub"><?php echo $progress['listening_time'] > 0 ? round($progress['listening_time'] / 60) . ' min écouté' : 'Pas encore commencé'; ?></div>
                    <?php if ($progress['completed']): ?><div style="margin-top:8px;background:#d1fae5;border-radius:var(--r-full);padding:4px 12px;font-size:0.73rem;font-weight:800;color:#065f46;text-align:center" id="completedBadge">✅ Cours terminé · +50 XP</div><?php else: ?><div style="display:none" id="completedBadge">✅ Cours terminé · +50 XP</div><?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($downloadUrl): ?>
                <div class="dl-card wt-fade">
                    <div style="font-size:1.6rem;margin-bottom:6px"><?php echo $isAudio ? '🎧' : '🎬'; ?></div>
                    <div style="font-weight:800;color:var(--txt);margin-bottom:4px">Télécharger ce cours</div>
                    <div style="font-size:0.78rem;color:var(--txt3);margin-bottom:12px"><?php echo $isAudio ? 'Écoutez' : 'Regardez'; ?> hors ligne<?php echo $sizeMB ? " · $sizeMB MB" : ''; ?></div>
                    <a href="<?php echo $downloadUrl; ?>" class="wt-btn wt-btn-primary" style="width:100%;justify-content:center" download><i class="fas fa-download"></i> Télécharger <?php echo $isAudio ? "l'audio" : "la vidéo"; ?></a>
                </div>
            <?php endif; ?>

            <?php if ($quiz): ?>
                <div class="quiz-card wt-fade">
                    <div style="font-size:2rem;margin-bottom:8px">🏆</div>
                    <div style="font-weight:800;color:var(--txt);margin-bottom:4px">Quiz disponible</div>
                    <div style="font-size:0.8rem;color:var(--txt3);margin-bottom:12px">Réussissez le quiz et gagnez des 🪙 pièces d'or !</div>
                    <a href="quiz.php?course_id=<?php echo $id; ?>" class="wt-btn wt-btn-accent" style="width:100%;justify-content:center"><i class="fas fa-play-circle"></i> Démarrer le quiz</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($related)): ?>
                <div class="side-card wt-fade">
                    <div class="side-head">Autres cours de cet enseignant</div>
                    <div class="side-body"><?php foreach ($related as $r): $ri = $icons[strtolower($r['subject'])] ?? '🎓'; $ra = ($r['content_type'] === 'audio'); ?><a href="course.php?id=<?php echo $r['id']; ?>" class="rel-item"><div class="rel-ico"><?php echo $ri; ?></div><div style="flex:1;min-width:0"><div style="font-weight:700;font-size:0.8rem;color:var(--txt);overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo htmlspecialchars($r['title']); ?></div><div style="font-size:0.72rem;color:var(--txt4)"><?php echo ucfirst($r['subject']); ?> · <?php echo $r['grade_level']; ?> · <?php echo $ra ? '🎧' : '🎬'; ?></div></div></a><?php endforeach; ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const COURSE_ID = <?php echo $id; ?>;
const IS_STU = <?php echo (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student') ? 'true' : 'false'; ?>;
const IS_AUDIO = <?php echo $isAudio ? 'true' : 'false'; ?>;
const SAVE_URL = 'api/save_progress.php';
const LAST_POS = <?php echo floatval($progress['last_position']); ?>;

if (IS_AUDIO) {
    const audio = document.getElementById('audioEl');
    const playIco = document.getElementById('playIcon');
    const fill = document.getElementById('audioFill');
    const curT = document.getElementById('curTime');
    const totT = document.getElementById('totTime');
    let lastSave = 0;

    function fmt(s){ s=Math.floor(s||0); return Math.floor(s/60)+':'+(s%60<10?'0':'')+(s%60); }

    audio.addEventListener('loadedmetadata', ()=>{ totT.textContent = fmt(audio.duration); if(LAST_POS>5) audio.currentTime = LAST_POS; });
    audio.addEventListener('timeupdate', ()=>{
        const pct = audio.duration ? (audio.currentTime/audio.duration)*100 : 0;
        fill.style.width = pct+'%';
        curT.textContent = fmt(audio.currentTime);
        if(IS_STU){ updateProgUI(pct); if(audio.currentTime - lastSave >= 10){ saveProgress(audio.currentTime, audio.duration); lastSave = audio.currentTime; } }
    });
    audio.addEventListener('ended', ()=>{ playIco.className='fas fa-play'; if(IS_STU) saveProgress(audio.duration,audio.duration); });
    audio.addEventListener('play', ()=>{ playIco.className='fas fa-pause'; });
    audio.addEventListener('pause', ()=>{ playIco.className='fas fa-play'; });

    window.togglePlayPause = ()=>{ audio.paused ? audio.play() : audio.pause(); };
    window.skipAudio = s=>{ audio.currentTime = Math.max(0, Math.min(audio.duration||0, audio.currentTime+s)); lastSave=audio.currentTime; };
    window.seekAudio = e=>{ const r = e.currentTarget.getBoundingClientRect(); audio.currentTime = ((e.clientX-r.left)/r.width)*(audio.duration||0); };
    window.setSpeed = (s,btn)=>{ audio.playbackRate=s; document.querySelectorAll('.speed-btn').forEach(b=>b.classList.remove('active')); btn.classList.add('active'); };
}

if (!IS_AUDIO) {
    const video = document.getElementById('videoEl');
    if(video){
        let lastSave=0;
        video.addEventListener('play', ()=>{ const b=document.getElementById('videoBanner'); if(b) b.style.display='none'; });
        video.addEventListener('timeupdate', ()=>{ const pct=video.duration?(video.currentTime/video.duration)*100:0; if(IS_STU){ updateProgUI(pct); if(video.currentTime-lastSave>=10){ saveProgress(video.currentTime,video.duration); lastSave=video.currentTime; } } });
        window.addEventListener('beforeunload', ()=>{ if(video.currentTime>0) saveProgress(video.currentTime,video.duration); });
    }
    window.skipVideo = s => { const v = document.getElementById('videoEl'); if(v) v.currentTime = Math.max(0, Math.min(v.duration||0, v.currentTime + s)); };
}

function updateProgUI(pct){
    pct = Math.round(pct);
    ['progPct','progPctSide'].forEach(id=>{ const e=document.getElementById(id); if(e) e.textContent=pct+'%'; });
    ['progFill','progFillSide'].forEach(id=>{ const e=document.getElementById(id); if(e) e.style.width=pct+'%'; });
    if(pct>=90){ const b=document.getElementById('completedBadge'); if(b){ b.style.display='block'; b.style.background='#d1fae5'; b.style.borderRadius='999px'; b.style.padding='4px 12px'; b.style.fontSize='0.73rem'; b.style.fontWeight='800'; b.style.color='#065f46'; b.style.textAlign='center'; b.style.marginTop='8px'; } }
}

function saveProgress(pos,dur){
    if(!IS_STU) return;
    const fd=new FormData();
    fd.append('course_id',COURSE_ID);
    fd.append('position',Math.round(pos));
    fd.append('duration',Math.round(dur||0));
    navigator.sendBeacon?navigator.sendBeacon(SAVE_URL,fd):fetch(SAVE_URL,{method:'POST',body:fd}).catch(()=>{});
}
window.addEventListener('beforeunload', ()=>{
    if(IS_AUDIO){ const a=document.getElementById('audioEl'); if(a&&a.currentTime>0) saveProgress(a.currentTime,a.duration); }
});
</script>
<?php include 'includes/footer.php'; ?>