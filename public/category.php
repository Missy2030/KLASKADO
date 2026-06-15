<?php
require_once 'private/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'teacher') {
    header('Location: teacher/dashboard.php');
    exit();
}

$is_logged_in = isset($_SESSION['user_id']);

$user_grade = null;
if ($is_logged_in && ($_SESSION['user_role'] ?? '') === 'student') {
    try {
        $s = $pdo->prepare("SELECT grade FROM users WHERE id = ?");
        $s->execute([$_SESSION['user_id']]);
        $u = $s->fetch();
        $user_grade = $u['grade'] ?? null;
    } catch (Exception $e) {}
}

$subject_filter = isset($_GET['subject']) && $_GET['subject'] !== '' ? $_GET['subject'] : null;
$grade_filter   = isset($_GET['grade'])   && $_GET['grade']   !== '' ? $_GET['grade']   : null;
$search_query   = isset($_GET['search'])  && $_GET['search']  !== '' ? trim($_GET['search']) : null;
$type_filter    = isset($_GET['type'])    && $_GET['type']    !== '' ? $_GET['type']    : null;

$sql = "SELECT c.id, c.title, c.description, c.subject, c.grade_level,
        c.content_type, c.media_url, c.thumbnail_url,
        c.duration, c.is_downloadable, c.view_count,
        COALESCE(u.first_name,'') as teacher_first, COALESCE(u.last_name,'') as teacher_last
        FROM courses c
        LEFT JOIN users u ON c.teacher_id = u.id
        WHERE c.is_active = 1";
$params = [];

if ($grade_filter) {
    $sql .= " AND (c.grade_level = ? OR c.grade_level = 'Tous niveaux' OR c.grade_level IS NULL OR c.grade_level = '')";
    $params[] = $grade_filter;
}
if ($subject_filter) {
    $sql .= " AND c.subject = ?";
    $params[] = $subject_filter;
}
if ($type_filter) {
    $sql .= " AND c.content_type = ?";
    $params[] = $type_filter;
}
if ($search_query) {
    $sql .= " AND (c.title LIKE ? OR c.description LIKE ? OR c.subject LIKE ?)";
    $p = "%$search_query%";
    $params[] = $p; $params[] = $p; $params[] = $p;
}
$sql .= " ORDER BY c.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $courses = $stmt->fetchAll();
} catch (Exception $e) {
    $courses = [];
    error_log("category.php error: " . $e->getMessage());
}

$subjects = [
    'maths'      => ['icon' => '🔢', 'name' => 'Mathématiques', 'color' => '#3B82F6'],
    'francais'   => ['icon' => '📖', 'name' => 'Français', 'color' => '#8B5CF6'],
    'anglais'    => ['icon' => '🗣️', 'name' => 'Anglais', 'color' => '#10B981'],
    'svt'        => ['icon' => '🔬', 'name' => 'SVT', 'color' => '#059669'],
    'physique'   => ['icon' => '⚛️', 'name' => 'Physique-Chimie', 'color' => '#F59E0B'],
    'histoire'   => ['icon' => '📚', 'name' => 'Histoire-Géo', 'color' => '#EF4444'],
    'philosophy' => ['icon' => '🤔', 'name' => 'Philosophie', 'color' => '#8B5CF6'],
    'informatique'=> ['icon' => '💻', 'name' => 'Informatique', 'color' => '#06B6D4'],
];
$grade_levels = ['6ème', '5ème', '4ème', '3ème', '2nde', '1ère', 'Terminale'];
$types = ['video' => ['icon' => '🎬', 'name' => 'Vidéo'], 'audio' => ['icon' => '🎧', 'name' => 'Audio']];

$page_title = 'Catalogue de cours — KLASKADO';
$active_page = 'courses';
$depth = '';
include 'includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue - KLASKADO</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #7C3AED; --primary-dark: #5B21B6; --primary-light: #A78BFA; --secondary: #F59E0B; --accent: #10B981; --danger: #EF4444; --warning: #F59E0B; --info: #3B82F6; --dark-bg: #0F172A; --dark-surface: #1E293B; --light-bg: #FFFFFF; --light-surface: #F8FAFC; --text-primary: #1E293B; --text-secondary: #475569; --text-tertiary: #64748B; --text-white: #FFFFFF; --border-light: #E2E8F0; --border-dark: #334155; --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05); --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1); --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1); --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1); }
        [data-theme="dark"] { --primary: #A78BFA; --primary-dark: #8B5CF6; --primary-light: #C4B5FD; --light-bg: #1E1B2E; --light-surface: #2D2A3E; --text-primary: #F3F0FF; --text-secondary: #CDCAFE; --text-tertiary: #8D8A9E; --border-light: #4D4A5E; --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.3); --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.3); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--light-surface); color: var(--text-primary); overflow-x: hidden; }
        .navbar { position: fixed; top: 0; left: 0; right: 0; z-index: 1000; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); border-bottom: 1px solid var(--border-light); }
        [data-theme="dark"] .navbar { background: rgba(30, 27, 46, 0.95); }
        .catalog-hero { background: linear-gradient(135deg, #0F172A 0%, #1E1B2E 50%, #5B21B6 100%); padding: 120px 40px 60px; position: relative; overflow: hidden; margin-top: 0; }
        .catalog-hero::before { content: ''; position: absolute; width: 200%; height: 200%; background: radial-gradient(circle, rgba(124,58,237,0.15) 0%, transparent 70%); animation: rotateSlow 20s linear infinite; }
        @keyframes rotateSlow { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .catalog-hero-content { max-width: 1300px; margin: 0 auto; position: relative; z-index: 2; text-align: center; }
        .catalog-hero h1 { font-size: 3rem; font-weight: 800; color: white; margin-bottom: 16px; animation: fadeUp 0.6s ease; }
        .catalog-hero p { font-size: 1.1rem; color: rgba(255,255,255,0.8); max-width: 600px; margin: 0 auto; animation: fadeUp 0.6s ease 0.1s both; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .filters-section { background: var(--light-bg); border-bottom: 1px solid var(--border-light); }
        [data-theme="dark"] .filters-section { background: var(--light-bg); }
        .filters-container { max-width: 1300px; margin: 0 auto; padding: 30px 40px; }
        .search-bar { margin-bottom: 25px; position: relative; }
        .search-bar i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-tertiary); }
        .search-bar input { width: 100%; padding: 14px 16px 14px 48px; border: 2px solid var(--border-light); border-radius: 16px; font-size: 1rem; background: var(--light-surface); color: var(--text-primary); transition: var(--transition); outline: none; }
        .search-bar input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1); }
        .filter-row { display: flex; flex-wrap: wrap; gap: 30px; margin-top: 10px; }
        .filter-group { flex: 1; min-width: 200px; }
        .filter-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-tertiary); margin-bottom: 12px; display: flex; align-items: center; gap: 6px; }
        .filter-pills { display: flex; flex-wrap: wrap; gap: 10px; }
        .pill { padding: 8px 20px; border-radius: 100px; font-size: 0.85rem; font-weight: 600; text-decoration: none; transition: var(--transition); background: var(--light-surface); color: var(--text-secondary); border: 1.5px solid var(--border-light); cursor: pointer; display: inline-block; }
        .pill:hover { border-color: var(--primary); color: var(--primary); transform: translateY(-2px); }
        .pill.active { background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: white; border-color: transparent; }
        .pill-clear { background: rgba(239, 68, 68, 0.1); border-color: var(--danger); color: var(--danger); }
        .pill-clear:hover { background: var(--danger); color: white; }
        .results-info { max-width: 1300px; margin: 30px auto 20px; padding: 0 40px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .results-count { font-size: 0.9rem; color: var(--text-tertiary); }
        .results-count strong { color: var(--primary); font-size: 1.1rem; }
        .active-filters { display: flex; flex-wrap: wrap; gap: 8px; }
        .filter-tag { background: var(--light-bg); border: 1px solid var(--border-light); border-radius: 100px; padding: 5px 14px; font-size: 0.75rem; display: flex; align-items: center; gap: 8px; }
        .filter-tag i { cursor: pointer; color: var(--danger); transition: var(--transition); }
        .filter-tag i:hover { color: var(--danger); transform: scale(1.1); }
        .courses-container { max-width: 1300px; margin: 0 auto; padding: 0 40px 80px; }
        .courses-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 30px; }
        .course-card { background: var(--light-bg); border-radius: 24px; overflow: hidden; transition: var(--transition); border: 1px solid var(--border-light); text-decoration: none; display: block; animation: fadeUp 0.5s ease; }
        .course-card:hover { transform: translateY(-8px); box-shadow: var(--shadow-xl); border-color: var(--primary-light); }
        .course-image { height: 180px; display: flex; align-items: center; justify-content: center; font-size: 3.5rem; position: relative; overflow: hidden; }
        .course-image img { width: 100%; height: 100%; object-fit: cover; position: absolute; top: 0; left: 0; }
        .course-image .placeholder-icon { font-size: 3.5rem; z-index: 1; }
        .course-image::before { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent); transition: left 0.5s; z-index: 2; }
        .course-card:hover .course-image::before { left: 100%; }
        .course-badge { position: absolute; top: 12px; right: 12px; background: rgba(0,0,0,0.6); backdrop-filter: blur(8px); padding: 4px 12px; border-radius: 100px; font-size: 0.7rem; font-weight: 600; color: white; z-index: 3; }
        .course-type { position: absolute; bottom: 12px; left: 12px; background: rgba(0,0,0,0.6); backdrop-filter: blur(8px); padding: 4px 12px; border-radius: 100px; font-size: 0.7rem; font-weight: 600; color: white; z-index: 3; }
        .course-info { padding: 20px; }
        .course-subject { display: inline-block; padding: 4px 12px; background: rgba(124, 58, 237, 0.1); border-radius: 100px; font-size: 0.7rem; font-weight: 700; color: var(--primary); margin-bottom: 12px; }
        .course-title { font-size: 1rem; font-weight: 700; color: var(--text-primary); margin-bottom: 8px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .course-description { font-size: 0.85rem; color: var(--text-tertiary); line-height: 1.5; margin-bottom: 16px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .course-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 16px; border-top: 1px solid var(--border-light); }
        .course-meta { display: flex; gap: 12px; font-size: 0.75rem; color: var(--text-tertiary); }
        .course-meta i { margin-right: 4px; }
        .course-btn { background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: white; padding: 8px 16px; border-radius: 12px; font-size: 0.8rem; font-weight: 600; transition: var(--transition); }
        .course-card:hover .course-btn { transform: scale(1.05); }
        .empty-state { text-align: center; padding: 80px 40px; background: var(--light-bg); border-radius: 32px; border: 1px solid var(--border-light); }
        .empty-state i { font-size: 4rem; color: var(--text-tertiary); margin-bottom: 20px; display: block; }
        .empty-state h3 { font-size: 1.3rem; margin-bottom: 10px; color: var(--text-primary); }
        .empty-state p { color: var(--text-tertiary); margin-bottom: 25px; }
        @media (max-width: 768px) { .catalog-hero { padding: 100px 20px 50px; } .catalog-hero h1 { font-size: 2rem; } .filters-container { padding: 20px; } .filter-row { flex-direction: column; gap: 20px; } .results-info { padding: 0 20px; flex-direction: column; align-items: flex-start; } .courses-container { padding: 0 20px 40px; } .courses-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<nav class="navbar">
    <div style="max-width: 1300px; margin: 0 auto; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center;">
        <a href="index.php" style="display: flex; align-items: center; gap: 10px; text-decoration: none;"><div style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); border-radius: 12px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-graduation-cap" style="color: white;"></i></div><span style="font-weight: 800; font-size: 1.3rem; background: linear-gradient(135deg, var(--primary), var(--primary-light)); -webkit-background-clip: text; background-clip: text; color: transparent;">KLASKADO</span></a>
        <div style="display: flex; gap: 24px; align-items: center;">
            <a href="index.php" style="text-decoration: none; color: var(--text-secondary); font-weight: 500;">Accueil</a>
            <a href="category.php" style="text-decoration: none; color: var(--primary); font-weight: 600;">Cours</a>
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="student/dashboard.php" style="background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: white; padding: 8px 24px; border-radius: 12px; text-decoration: none; font-weight: 600;">Dashboard</a>
                <a href="logout.php" style="border: 1.5px solid var(--danger); color: var(--danger); padding: 8px 20px; border-radius: 12px; text-decoration: none; font-weight: 600;">Déconnexion</a>
            <?php else: ?>
                <a href="login.php" style="color: var(--primary); font-weight: 600; text-decoration: none;">Connexion</a>
                <a href="register.php" style="background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: white; padding: 8px 24px; border-radius: 12px; text-decoration: none; font-weight: 600;">Inscription</a>
            <?php endif; ?>
            <button id="theme-toggle" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: var(--text-secondary);"><i class="fas fa-moon"></i></button>
        </div>
    </div>
</nav>

<section class="catalog-hero">
    <div class="catalog-hero-content">
        <h1>📚 Catalogue de cours</h1>
        <p>Découvrez tous nos cours et progressez à votre rythme</p>
        <?php if($user_grade): ?><p style="margin-top: 12px; font-size: 0.9rem;"><span class="pill active" style="background: rgba(255,255,255,0.2); border: none;">🎓 Niveau : <?php echo htmlspecialchars($user_grade); ?></span></p><?php endif; ?>
    </div>
</section>

<section class="filters-section">
    <div class="filters-container">
        <form method="GET" action="category.php" id="filter-form">
            <div class="search-bar"><i class="fas fa-search"></i><input type="text" name="search" placeholder="Rechercher un cours par titre, matière ou description..." value="<?php echo htmlspecialchars($search_query ?? ''); ?>"></div>
            <div class="filter-row">
                <div class="filter-group"><div class="filter-label"><i class="fas fa-graduation-cap"></i> Niveau</div><div class="filter-pills"><button type="button" class="pill <?php echo !$grade_filter ? 'active' : ''; ?>" data-filter="grade" data-value="">Tous</button><?php foreach($grade_levels as $g): ?><button type="button" class="pill <?php echo $grade_filter === $g ? 'active' : ''; ?>" data-filter="grade" data-value="<?php echo $g; ?>"><?php echo $g; ?></button><?php endforeach; ?></div></div>
                <div class="filter-group"><div class="filter-label"><i class="fas fa-book"></i> Matière</div><div class="filter-pills"><button type="button" class="pill <?php echo !$subject_filter ? 'active' : ''; ?>" data-filter="subject" data-value="">Toutes</button><?php foreach($subjects as $slug => $s): ?><button type="button" class="pill <?php echo $subject_filter === $slug ? 'active' : ''; ?>" data-filter="subject" data-value="<?php echo $slug; ?>"><?php echo $s['icon'] . ' ' . $s['name']; ?></button><?php endforeach; ?></div></div>
                <div class="filter-group"><div class="filter-label"><i class="fas fa-headphones"></i> Type</div><div class="filter-pills"><button type="button" class="pill <?php echo !$type_filter ? 'active' : ''; ?>" data-filter="type" data-value="">Tous</button><button type="button" class="pill <?php echo $type_filter === 'video' ? 'active' : ''; ?>" data-filter="type" data-value="video">🎬 Vidéo</button><button type="button" class="pill <?php echo $type_filter === 'audio' ? 'active' : ''; ?>" data-filter="type" data-value="audio">🎧 Audio</button></div></div>
            </div>
            <input type="hidden" name="grade" id="grade-input" value="<?php echo htmlspecialchars($grade_filter ?? ''); ?>">
            <input type="hidden" name="subject" id="subject-input" value="<?php echo htmlspecialchars($subject_filter ?? ''); ?>">
            <input type="hidden" name="type" id="type-input" value="<?php echo htmlspecialchars($type_filter ?? ''); ?>">
            <input type="hidden" name="search" id="search-input" value="<?php echo htmlspecialchars($search_query ?? ''); ?>">
        </form>
    </div>
</section>

<div class="results-info">
    <div class="results-count"><strong><?php echo count($courses); ?></strong> cours trouvé<?php echo count($courses) > 1 ? 's' : ''; ?></div>
    <?php if($grade_filter || $subject_filter || $type_filter || $search_query): ?>
    <div class="active-filters">
        <?php if($grade_filter): ?><span class="filter-tag">🎓 <?php echo htmlspecialchars($grade_filter); ?> <i class="fas fa-times" onclick="removeFilter('grade')"></i></span><?php endif; ?>
        <?php if($subject_filter && isset($subjects[$subject_filter])): ?><span class="filter-tag">📖 <?php echo $subjects[$subject_filter]['name']; ?> <i class="fas fa-times" onclick="removeFilter('subject')"></i></span><?php endif; ?>
        <?php if($type_filter): ?><span class="filter-tag"><?php echo $type_filter === 'video' ? '🎬 Vidéo' : '🎧 Audio'; ?> <i class="fas fa-times" onclick="removeFilter('type')"></i></span><?php endif; ?>
        <?php if($search_query): ?><span class="filter-tag">🔍 "<?php echo htmlspecialchars($search_query); ?>" <i class="fas fa-times" onclick="removeFilter('search')"></i></span><?php endif; ?>
        <a href="category.php" class="pill pill-clear" style="font-size: 0.75rem; padding: 5px 14px;">Réinitialiser tout</a>
    </div>
    <?php endif; ?>
</div>

<div class="courses-container">
    <?php if(!empty($courses)): ?>
    <div class="courses-grid">
        <?php foreach($courses as $c):
            $subInfo = $subjects[$c['subject']] ?? ['icon' => '📌', 'name' => ucfirst($c['subject'] ?? 'Cours'), 'color' => '#7C3AED'];
            $isAudio = ($c['content_type'] === 'audio');
            $typeIco = $isAudio ? '🎧' : '🎬';
            $typeLabel = $isAudio ? 'Audio' : 'Vidéo';
            $duration = intval($c['duration'] ?? 0);
            $durationLabel = $duration > 0 ? floor($duration / 60) . 'min' : '';
            $hasThumb = !empty($c['thumbnail_url']);
            $bgColor = $subInfo['color'];
        ?>
        <a href="course.php?id=<?php echo $c['id']; ?>" class="course-card">
            <div class="course-image" style="background: linear-gradient(135deg, <?php echo $bgColor; ?>, var(--primary));">
                <?php if($hasThumb): ?>
                    <img src="<?php echo htmlspecialchars($c['thumbnail_url']); ?>" alt="Miniature" onerror="this.style.display='none';this.parentNode.querySelector('.placeholder-icon').style.display='flex';">
                    <div class="placeholder-icon" style="display:none; position:absolute; font-size:3rem; z-index:1;"><?php echo $subInfo['icon']; ?></div>
                <?php else: ?>
                    <div class="placeholder-icon"><?php echo $subInfo['icon']; ?></div>
                <?php endif; ?>
                <span class="course-badge"><?php echo $c['grade_level'] ?? 'Tous niveaux'; ?></span>
                <span class="course-type"><?php echo $typeIco; ?> <?php echo $typeLabel; ?></span>
            </div>
            <div class="course-info">
                <span class="course-subject"><?php echo $subInfo['icon']; ?> <?php echo $subInfo['name']; ?></span>
                <h3 class="course-title"><?php echo htmlspecialchars($c['title']); ?></h3>
                <p class="course-description"><?php echo htmlspecialchars(substr($c['description'] ?? '', 0, 100)); ?>...</p>
                <div class="course-footer">
                    <div class="course-meta"><?php if($durationLabel): ?><span><i class="fas fa-clock"></i> <?php echo $durationLabel; ?></span><?php endif; ?><?php if($c['is_downloadable']): ?><span><i class="fas fa-download"></i> Hors-ligne</span><?php endif; ?></div>
                    <span class="course-btn">Commencer <i class="fas fa-arrow-right"></i></span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state"><i class="fas fa-search"></i><h3>Aucun cours trouvé</h3><p>Essayez de modifier vos critères de recherche ou vos filtres.</p><a href="category.php" class="pill pill-clear" style="display: inline-block; padding: 10px 24px;">Voir tous les cours</a></div>
    <?php endif; ?>
</div>

<script>
     // Gestion des filtres (corrigée)
const gradeInput = document.getElementById('grade-input');
const subjectInput = document.getElementById('subject-input');
const typeInput = document.getElementById('type-input');
const searchInput = document.getElementById('search-input');
const filterForm = document.getElementById('filter-form');

function submitForm() {
    filterForm.submit();
}

// Gestion des clics sur les pills de filtre
document.querySelectorAll('.pill[data-filter]').forEach(btn => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
        const filter = btn.dataset.filter;
        const value = btn.dataset.value || '';
        
        if (filter === 'grade') {
            gradeInput.value = value;
        }
        if (filter === 'subject') {
            subjectInput.value = value;
        }
        if (filter === 'type') {
            typeInput.value = value;
        }
        
        submitForm();
    });
});

// Gestion de la recherche avec debounce
const searchField = document.querySelector('.search-bar input');
let searchTimeout;
if (searchField) {
    searchField.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            searchInput.value = searchField.value;
            submitForm();
        }, 500);
    });
}

// Suppression d’un filtre
window.removeFilter = (filter) => {
    if (filter === 'grade') gradeInput.value = '';
    if (filter === 'subject') subjectInput.value = '';
    if (filter === 'type') typeInput.value = '';
    if (filter === 'search') {
        searchInput.value = '';
        if (searchField) searchField.value = '';
    }
    submitForm();
};

</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>