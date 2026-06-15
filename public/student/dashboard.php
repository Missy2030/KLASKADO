<?php
ini_set('display_errors', 1);
ini_set('error_reporting', E_ALL);
error_reporting(E_ALL);

require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
if ($_SESSION['user_role'] === 'parent') {
    header('Location: /parent/dashboard.php');
    exit();
}
if ($_SESSION['user_role'] === 'teacher') {
    header('Location: /teacher/dashboard.php');
    exit();
}

$uid = $_SESSION['user_id'];

$user = [];
$stats = ['started' => 0, 'completed' => 0, 'avg_quiz' => null];
$courses = [];
$badges = [];
$reco = [];
$leaderboard = [];
$coinHistory = [];
$myGrade = '';

try {
    $stmt = $pdo->prepare("SELECT u.*,COALESCE(u.coins,0) as coins,COALESCE(u.quiz_streak,0) as streak FROM users u WHERE u.id=?");
    $stmt->execute([$uid]);
    $user = $stmt->fetch();
    $myGrade = $user['grade'] ?? '';
} catch (Exception $e) {
    $user = [];
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT up.course_id) as started, COUNT(DISTINCT CASE WHEN up.completed=1 THEN up.course_id END) as completed, ROUND(AVG(up.quiz_score),1) as avg_quiz FROM user_progress up WHERE up.user_id=?");
    $stmt->execute([$uid]);
    $stats = $stmt->fetch();
} catch (Exception $e) {
    $stats = ['started' => 0, 'completed' => 0, 'avg_quiz' => null];
}

try {
    $stmt = $pdo->prepare("SELECT c.*, MAX(up.updated_at) as last_activity, MAX(up.listened_time) as listened_time, MAX(up.completed) as is_completed FROM courses c JOIN user_progress up ON c.id=up.course_id AND up.user_id=? WHERE c.is_active=1 GROUP BY c.id ORDER BY last_activity DESC LIMIT 5");
    $stmt->execute([$uid]);
    $courses = $stmt->fetchAll();
} catch (Exception $e) {
    $courses = [];
}

try {
    $stmt = $pdo->prepare("SELECT b.*,ub.earned_at FROM user_badges ub JOIN badges b ON ub.badge_id=b.id WHERE ub.user_id=? AND ub.is_earned=1 ORDER BY ub.earned_at DESC LIMIT 4");
    $stmt->execute([$uid]);
    $badges = $stmt->fetchAll();
} catch (Exception $e) {
    $badges = [];
}

$xp = $user['experience'] ?? 0;
$level = $user['level'] ?? 1;
$coins = $user['coins'] ?? 0;
$streak = $user['streak'] ?? 0;
$xp_pct = min(100, ($xp % 1000) / 10);
$page_title = 'Tableau de bord — KLASKADO';
$active_page = 'dashboard';
include '../includes/navbar.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Dashboard - KLASKADO</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #7C3AED;
            --primary-dark: #5B21B6;
            --primary-light: #A78BFA;
            --secondary: #F59E0B;
            --accent: #10B981;
            --dark: #1E1B2E;
            --dark-bg: #0F0D1A;
            --light: #FFFFFF;
            --gray-bg: #F8FAFC;
            --gray-100: #F1F5F9;
            --gray-200: #E2E8F0;
            --gray-300: #CBD5E1;
            --gray-400: #94A3B8;
            --gray-500: #64748B;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1E293B;
            --gray-900: #0F172A;
            --success: #10B981;
            --danger: #EF4444;
            --warning: #F59E0B;
            --info: #3B82F6;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1);
        }

        [data-theme="dark"] {
            --primary: #A78BFA;
            --primary-dark: #8B5CF6;
            --primary-light: #C4B5FD;
            --light: #1E1B2E;
            --gray-bg: #2D2A3E;
            --gray-100: #3D3A4E;
            --gray-200: #4D4A5E;
            --gray-300: #6D6A8E;
            --gray-400: #8D8A9E;
            --gray-500: #ADAABE;
            --gray-600: #CDCAFE;
            --gray-700: #E5E2FE;
            --gray-800: #F3F0FF;
            --gray-900: #FFFFFF;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--gray-bg);
            color: var(--gray-800);
        }

        /* Dashboard Container */
        .dashboard {
            max-width: 1400px;
            margin: 0 auto;
            padding: 100px 30px 40px;
        }

        /* Welcome Header */
        .welcome-header {
            margin-bottom: 32px;
            animation: slideDown 0.5s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .welcome-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gray-800);
            margin-bottom: 8px;
        }

        .welcome-header p {
            color: var(--gray-600);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--light);
            border-radius: 24px;
            padding: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: var(--transition);
            border: 1px solid var(--gray-200);
            cursor: pointer;
            animation: fadeUp 0.5s ease;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-light);
        }

        .stat-info h3 {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--gray-600);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 8px;
        }

        .stat-info .value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--gray-800);
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        /* Main Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 30px;
        }

        /* Cards */
        .card {
            background: var(--light);
            border-radius: 24px;
            border: 1px solid var(--gray-200);
            overflow: hidden;
            transition: var(--transition);
            animation: fadeUp 0.5s ease;
        }

        .card-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .card-header h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--gray-800);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-header h3 i {
            color: var(--primary);
        }

        .card-body {
            padding: 0;
        }

        /* Course Items */
        .course-item {
            padding: 20px 24px;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: var(--transition);
            cursor: pointer;
        }

        .course-item:hover {
            background: var(--gray-100);
        }

        .course-icon {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            flex-shrink: 0;
        }

        .course-info {
            flex: 1;
        }

        .course-info h4 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 4px;
            color: var(--gray-800);
        }

        .course-meta {
            display: flex;
            gap: 16px;
            font-size: 0.75rem;
            color: var(--gray-500);
            flex-wrap: wrap;
        }

        .progress-bar {
            margin-top: 8px;
            height: 6px;
            background: var(--gray-200);
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            border-radius: 3px;
            transition: width 0.5s ease;
        }

        /* Badge Items */
        .badge-item {
            padding: 16px 24px;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            align-items: center;
            gap: 14px;
            transition: var(--transition);
        }

        .badge-item:hover {
            background: var(--gray-100);
        }

        .badge-icon {
            width: 48px;
            height: 48px;
            background: var(--gray-100);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        /* Coin Card */
        .coin-card {
            background: linear-gradient(135deg, #78350F, #92400E, #B45309);
            border-radius: 24px;
            padding: 24px;
            margin-bottom: 24px;
            color: white;
            position: relative;
            overflow: hidden;
            cursor: pointer;
            transition: var(--transition);
        }

        .coin-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 40px rgba(180, 83, 9, 0.4);
        }

        .coin-card::before {
            content: '🪙';
            position: absolute;
            right: -20px;
            top: -20px;
            font-size: 100px;
            opacity: 0.1;
        }

        .coin-value {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .coin-label {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .streak-badge {
            margin-top: 16px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 8px 12px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        /* Leaderboard */
        .leaderboard-item {
            padding: 14px 24px;
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 1px solid var(--gray-200);
            transition: var(--transition);
        }

        .leaderboard-item:hover {
            background: var(--gray-100);
        }

        .rank {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .rank-1 {
            background: var(--warning);
            color: white;
        }

        .rank-2 {
            background: var(--gray-400);
            color: white;
        }

        .rank-3 {
            background: #cd7f32;
            color: white;
        }

        .rank-other {
            background: var(--gray-200);
            color: var(--gray-600);
        }

        /* Empty State */
        .empty-state {
            padding: 48px 24px;
            text-align: center;
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--gray-300);
            margin-bottom: 16px;
            display: block;
        }

        .empty-state h4 {
            color: var(--gray-700);
            margin-bottom: 8px;
        }

        .empty-state p {
            color: var(--gray-500);
            font-size: 0.85rem;
        }

        /* Buttons */
        .btn-sm {
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
        }

        .btn-primary-sm {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
        }

        .btn-primary-sm:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);
        }

        .btn-ghost-sm {
            color: var(--gray-600);
        }

        .btn-ghost-sm:hover {
            color: var(--primary);
        }

        /* ========== RESPONSIVE STYLES ========== */
        
        @media (max-width: 1024px) {
            .dashboard {
                padding: 90px 25px 40px;
            }
            .dashboard-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
        }

        @media (max-width: 768px) {
            .dashboard {
                padding: 80px 16px 30px;
            }
            .welcome-header h1 {
                font-size: 1.5rem;
            }
            .welcome-header p {
                font-size: 0.85rem;
            }
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            .stat-card {
                padding: 16px 20px;
            }
            .stat-info .value {
                font-size: 1.5rem;
            }
            .stat-icon {
                width: 45px;
                height: 45px;
                font-size: 1.2rem;
            }
            .card-header {
                padding: 15px 18px;
            }
            .course-item {
                flex-direction: column;
                align-items: flex-start;
                padding: 16px;
                gap: 12px;
            }
            .course-info {
                width: 100%;
            }
            .btn-primary-sm, .btn-ghost-sm {
                align-self: flex-start;
            }
            .badge-item {
                padding: 12px 18px;
            }
            .badge-icon {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }
            .coin-card {
                padding: 18px;
                text-align: center;
            }
            .coin-value {
                font-size: 2rem;
            }
            .leaderboard-item {
                padding: 12px 18px;
            }
            .rank {
                width: 28px;
                height: 28px;
                font-size: 0.75rem;
            }
        }

        @media (max-width: 480px) {
            .dashboard {
                padding: 70px 12px 20px;
            }
            .welcome-header h1 {
                font-size: 1.3rem;
            }
            .stat-info .value {
                font-size: 1.3rem;
            }
            .stat-icon {
                width: 38px;
                height: 38px;
                font-size: 1rem;
            }
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .course-meta {
                flex-direction: column;
                gap: 4px;
            }
            .coin-value {
                font-size: 1.5rem;
            }
            .empty-state {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>

<div class="dashboard">
    <!-- Welcome Header -->
    <div class="welcome-header">
        <h1>Bonjour, <?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?> 👋</h1>
        <p>Continuez là où vous vous êtes arrêté — chaque cours vous rapproche de votre objectif.</p>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3>Cours commencés</h3>
                <div class="value"><?php echo $stats['started'] ?? 0; ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-book-open"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>Cours terminés</h3>
                <div class="value"><?php echo $stats['completed'] ?? 0; ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>Moyenne quiz</h3>
                <div class="value"><?php echo ($stats['avg_quiz'] ?? 0) ? $stats['avg_quiz'] . '/10' : '—'; ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-star"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>Points XP</h3>
                <div class="value"><?php echo number_format($xp); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-bolt"></i></div>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="dashboard-grid">
        <!-- Left Column -->
        <div>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-play-circle"></i> Mes cours récents</h3>
                    <a href="my_courses.php" class="btn-ghost-sm btn-sm">Voir tout</a>
                </div>
                <div class="card-body">
                    <?php if (empty($courses)): ?>
                        <div class="empty-state">
                            <i class="fas fa-book"></i>
                            <h4>Aucun cours commencé</h4>
                            <p>Commencez votre premier cours dès maintenant !</p>
                            <a href="../category.php" class="btn-primary-sm btn-sm" style="display: inline-block; margin-top: 12px;">Explorer les cours</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($courses as $c):
                            $pct = $c['is_completed'] ? 100 : min(95, round(($c['listened_time'] / 3600) * 100));
                        ?>
                            <div class="course-item" onclick="location.href='../course.php?id=<?php echo $c['id']; ?>'">
                                <div class="course-icon"><i class="fas fa-graduation-cap"></i></div>
                                <div class="course-info">
                                    <h4><?php echo htmlspecialchars($c['title']); ?></h4>
                                    <div class="course-meta">
                                        <span><?php echo htmlspecialchars(ucfirst($c['subject'])); ?></span>
                                        <span><?php echo htmlspecialchars($c['grade_level'] ?? ''); ?></span>
                                    </div>
                                    <div class="progress-bar"><div class="progress-fill" style="width: <?php echo $pct; ?>%"></div></div>
                                </div>
                                <?php if ($c['is_completed']): ?>
                                    <span class="btn-primary-sm btn-sm">✓ Terminé</span>
                                <?php else: ?>
                                    <span class="btn-primary-sm btn-sm">Continuer</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div>
            <div class="coin-card" onclick="location.href='coins.php'">
                <div class="coin-value">🪙 <?php echo number_format($coins); ?></div>
                <div class="coin-label">Vos pièces d'or</div>
                <?php if ($streak >= 2): ?>
                    <div class="streak-badge"><i class="fas fa-fire"></i> Série de <?php echo $streak; ?> quiz réussis</div>
                <?php endif; ?>
                <div style="margin-top: 16px; font-size: 0.75rem; opacity: 0.9;">1 🪙 = 5 FCFA · Minimum 100 🪙 pour retirer</div>
            </div>

            <div class="card" style="margin-bottom: 24px;">
                <div class="card-header">
                    <h3><i class="fas fa-trophy"></i> Mes badges récents</h3>
                    <a href="badges.php" class="btn-ghost-sm btn-sm">Voir tout</a>
                </div>
                <div class="card-body">
                    <?php if (empty($badges)): ?>
                        <div class="empty-state">
                            <i class="fas fa-medal"></i>
                            <h4>Aucun badge encore</h4>
                            <p>Terminez des cours pour en obtenir !</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($badges as $b): ?>
                            <div class="badge-item">
                                <div class="badge-icon"><?php echo $b['icon'] ?? '🏅'; ?></div>
                                <div>
                                    <div style="font-weight: 700;"><?php echo htmlspecialchars($b['name']); ?></div>
                                    <div style="font-size: 0.75rem; color: var(--gray-500);"><?php echo date('d/m/Y', strtotime($b['earned_at'])); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-line"></i> Classement <?php echo $myGrade ? '(' . $myGrade . ')' : ''; ?></h3>
                </div>
                <div class="card-body">
                    <?php if (empty($leaderboard)): ?>
                        <div class="empty-state">
                            <i class="fas fa-users"></i>
                            <h4>Classement vide</h4>
                            <p>Revenez plus tard !</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($leaderboard as $i => $lb):
                            $rank = $i + 1;
                            $isMe = ($lb['id'] == $uid);
                        ?>
                            <div class="leaderboard-item" style="<?php echo $isMe ? 'background: var(--gray-100);' : ''; ?>">
                                <div class="rank rank-<?php echo $rank <= 3 ? $rank : 'other'; ?>"><?php echo $rank; ?></div>
                                <div style="flex: 1; font-weight: <?php echo $isMe ? '700' : '500'; ?>">
                                    <?php echo htmlspecialchars($lb['first_name'] ?? ''); ?> <?php echo htmlspecialchars(substr($lb['last_name'] ?? '', 0, 1)); ?>.
                                </div>
                                <div style="font-weight: 700; color: var(--warning);">🪙 <?php echo number_format($lb['coins'] ?? 0); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const themeToggle = document.getElementById('theme-toggle');
    const savedTheme = localStorage.getItem('wt-theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
    if (themeToggle) {
        const icon = themeToggle.querySelector('i');
        icon.className = savedTheme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
        themeToggle.addEventListener('click', () => {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('wt-theme', newTheme);
            const newIcon = themeToggle.querySelector('i');
            newIcon.className = newTheme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
        });
    }

    const observerOptions = { threshold: 0.1 };
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    document.querySelectorAll('.stat-card, .card').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'all 0.5s ease';
        observer.observe(el);
    });
</script>

<?php include '../includes/footer.php'; ?>
</body>
</html>