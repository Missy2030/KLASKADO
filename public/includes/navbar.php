<?php
$active_page = $active_page ?? '';
$depth       = $depth ?? '';

if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    header('ngrok-skip-browser-warning: true');
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?php echo htmlspecialchars($page_title ?? 'KLASKADO - Éducation nouvelle génération'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Playfair+Display:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $depth; ?>css/klaskado.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #7C3AED;
            --primary-dark: #5B21B6;
            --primary-light: #A78BFA;
            --secondary: #F59E0B;
            --accent: #10B981;
            --danger: #EF4444;
            --warning: #F59E0B;
            --info: #3B82F6;
            --dark-bg: #0F172A;
            --dark-surface: #1E293B;
            --light-bg: #FFFFFF;
            --light-surface: #F8FAFC;
            --text-primary: #1E293B;
            --text-secondary: #475569;
            --text-tertiary: #64748B;
            --text-white: #FFFFFF;
            --border-light: #E2E8F0;
            --border-dark: #334155;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
            --radius-2xl: 32px;
        }

        [data-theme="dark"] {
            --primary: #A78BFA;
            --primary-dark: #8B5CF6;
            --primary-light: #C4B5FD;
            --light-bg: #1E1B2E;
            --light-surface: #2D2A3E;
            --text-primary: #F3F0FF;
            --text-secondary: #CDCAFE;
            --text-tertiary: #8D8A9E;
            --border-light: #4D4A5E;
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.3);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.3);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--light-surface);
            color: var(--text-primary);
            overflow-x: hidden;
            padding-top: 70px;
        }

        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-light);
            transition: var(--transition);
        }

        [data-theme="dark"] .navbar {
            background: rgba(30, 27, 46, 0.98);
        }

        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 14px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .logo-icon i {
            color: white;
            font-size: 1.2rem;
        }

        .logo span {
            font-weight: 800;
            font-size: 1.3rem;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .nav-links {
            display: flex;
            gap: 28px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-secondary);
            font-weight: 500;
            transition: var(--transition);
            font-size: 0.95rem;
        }

        .nav-links a:hover {
            color: var(--primary);
        }

        .nav-links a.active {
            color: var(--primary);
            font-weight: 600;
        }

        .btn-nav-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white !important;
            padding: 8px 24px;
            border-radius: 12px;
            transition: var(--transition);
        }

        .btn-nav-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);
        }

        .btn-logout {
            border: 1.5px solid var(--danger);
            color: var(--danger) !important;
            padding: 8px 20px;
            border-radius: 12px;
            transition: var(--transition);
            background: transparent;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-logout:hover {
            background: var(--danger);
            color: white !important;
        }

        .theme-toggle {
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            color: var(--text-secondary);
            padding: 8px;
            border-radius: 50%;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .theme-toggle:hover {
            background: var(--border-light);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 0.9rem;
        }

        .user-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.9rem;
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-primary);
        }

        .alert-bar {
            background: linear-gradient(90deg, #1e2f3f, #2e4053);
            border-bottom: 2px solid var(--primary);
            color: rgba(255,255,255,0.9);
            padding: 10px 28px;
            font-size: 0.78rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-align: center;
            flex-wrap: wrap;
        }

        .alert-bar i {
            color: var(--primary-light);
        }

        .switch-bar {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: white;
            padding: 8px 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .switch-bar a {
            color: white;
            text-decoration: underline;
        }

        @media (max-width: 900px) {
            body { padding-top: 60px; }
            .navbar-container { padding: 12px 20px; }
            .nav-links { 
                position: fixed;
                top: 60px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 60px);
                background: var(--light-bg);
                flex-direction: column;
                padding: 30px 20px;
                transition: var(--transition);
                gap: 20px;
                z-index: 999;
                overflow-y: auto;
            }
            .nav-links.active {
                left: 0;
            }
            .mobile-menu-btn {
                display: block;
            }
            .user-name { display: none; }
            .user-menu { width: 100%; justify-content: space-between; }
        }


        @media (max-width: 600px) {
            .alert-bar { font-size: 0.7rem; padding: 8px 16px; }
            .switch-bar { font-size: 0.7rem; padding: 6px 16px; }
        }
        .mobile-menu-btn {
    display: none;
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--primary);
}

@media (max-width: 768px) {
    .mobile-menu-btn {
        display: block;
    }
    .nav-links {
        display: none;
        position: absolute;
        top: 70px;
        left: 0;
        width: 100%;
        background: var(--light);
        flex-direction: column;
        padding: 20px;
        box-shadow: var(--shadow-md);
    }
    .nav-links.active {
        display: flex;
    }
}
    </style>
    <?php if (isset($extra_head)) echo $extra_head; ?>
</head>
<body>

<nav class="navbar">
    <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
    <div class="navbar-container">
        <a href="<?php echo $depth; ?>index.php" class="logo">
            <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
            <span>KLASKADO</span>
        </a>
        <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="fas fa-bars"></i></button>
        <div class="nav-links" id="navLinks">
            <a href="<?php echo $depth; ?>index.php" class="<?php echo $active_page === 'home' ? 'active' : ''; ?>">Accueil</a>
            <a href="<?php echo $depth; ?>category.php" class="<?php echo $active_page === 'courses' ? 'active' : ''; ?>">Cours</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <a href="<?php echo $depth; ?>admin/index.php" class="<?php echo $active_page === 'admin' ? 'active' : ''; ?>"><i class="fas fa-cog"></i> Admin</a>
                <?php elseif ($_SESSION['user_role'] === 'teacher'): ?>
                    <a href="<?php echo $depth; ?>teacher/dashboard.php" class="<?php echo $active_page === 'teacher' ? 'active' : ''; ?>"><i class="fas fa-chalkboard-teacher"></i> Dashboard</a>
                    <a href="<?php echo $depth; ?>teacher/my_students.php" class="<?php echo $active_page === 'students' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Mes élèves</a>
                <?php elseif ($_SESSION['user_role'] === 'parent'): ?>
                    <a href="<?php echo $depth; ?>parent/dashboard.php" class="<?php echo $active_page === 'parent' ? 'active' : ''; ?>"><i class="fas fa-child"></i> Mes enfants</a>
                <?php else: ?>
                    <a href="<?php echo $depth; ?>student/dashboard.php" class="<?php echo $active_page === 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-th-large"></i> Dashboard</a>
                    <a href="<?php echo $depth; ?>student/my_courses.php" class="<?php echo $active_page === 'my_courses' ? 'active' : ''; ?>">Mes cours</a>
                    <a href="<?php echo $depth; ?>badges.php" class="<?php echo $active_page === 'badges' ? 'active' : ''; ?>">🏆 Badges</a>
                    <a href="<?php echo $depth; ?>student/certificates.php" class="<?php echo $active_page === 'certificates' ? 'active' : ''; ?>">📜 Certificats</a>
                    <a href="<?php echo $depth; ?>student/coins.php" class="<?php echo $active_page === 'coins' ? 'active' : ''; ?>">🪙 Pièces</a>
                <?php endif; ?>
                <div class="user-menu">
                    <span class="user-name"><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'] ?? 'User')[0]); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?></div>
                    <a href="<?php echo $depth; ?>logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                </div>
            <?php else: ?>
                <a href="<?php echo $depth; ?>about.php">À propos</a>
                <a href="<?php echo $depth; ?>login.php" class="btn-logout" style="border-color: var(--primary); color: var(--primary) !important;">Connexion</a>
                <a href="<?php echo $depth; ?>register.php" class="btn-nav-primary">Inscription</a>
            <?php endif; ?>
            <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i></button>
        </div>
    </div>
</nav>

<?php if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'student' && !($_SESSION['fraud_warned'] ?? false)): 
    $_SESSION['fraud_warned'] = true; ?>
<div class="alert-bar"><i class="fas fa-shield-alt"></i><span>⚠️ <strong>Règle sécurité :</strong> Un seul appareil autorisé par compte. Tout partage ou fraude entraîne la <strong>suspension du compte et la perte des pièces</strong>. Les connexions multiples sont détectées automatiquement.</span></div>
<?php endif; ?>

<?php if (isset($_SESSION['is_switched']) && $_SESSION['is_switched']): ?>
<div class="switch-bar"><i class="fas fa-user-secret"></i> Mode aperçu — vous visualisez l'espace de <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong><a href="<?php echo $depth; ?>switch_account.php?switch_back=1"><i class="fas fa-arrow-left"></i> Revenir</a></div>
<?php endif; ?>

<script>
const themeToggle = document.getElementById('themeToggle');
const savedTheme = localStorage.getItem('wt-theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
if(themeToggle){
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
const mobileMenuBtn = document.getElementById('mobileMenuBtn');
const navLinks = document.getElementById('navLinks');
if(mobileMenuBtn){
    mobileMenuBtn.addEventListener('click', () => {
        navLinks.classList.toggle('active');
        const icon = mobileMenuBtn.querySelector('i');
        if(navLinks.classList.contains('active')){
            icon.className = 'fas fa-times';
        } else {
            icon.className = 'fas fa-bars';
        }
    });
}
document.querySelectorAll('.nav-links a, .nav-links .btn-logout, .nav-links .btn-nav-primary, .theme-toggle').forEach(link => {
    link.addEventListener('click', () => {
        navLinks.classList.remove('active');
        if(mobileMenuBtn){
            mobileMenuBtn.querySelector('i').className = 'fas fa-bars';
        }
    });
});
</script>