<?php
require_once 'private/db_connection.php';
try {
    $courses      = $pdo->query("SELECT c.*,u.first_name,u.last_name FROM courses c LEFT JOIN users u ON c.teacher_id=u.id WHERE c.is_active=1 ORDER BY c.created_at DESC LIMIT 6")->fetchAll();
    $cnt_students = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
    $cnt_courses  = $pdo->query("SELECT COUNT(*) FROM courses WHERE is_active=1")->fetchColumn();
} catch(Exception $e){ $courses=[]; $cnt_students=0; $cnt_courses=0; }

$is_logged = isset($_SESSION['user_id']);
$page_title = 'KLASKADO — L\'éducation nouvelle génération au Bénin';
$active_page = 'home'; $depth = '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KLASKADO - Plateforme Éducative Interactive</title>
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

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--gray-bg);
            color: var(--gray-800);
            overflow-x: hidden;
        }

        /* Navigation */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: var(--light);
            border-bottom: 1px solid var(--gray-200);
        }

        .logout-btn {
            background: transparent;
            border: 1.5px solid var(--danger);
            color: var(--danger);
            padding: 8px 16px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: var(--danger);
            color: white;
            transform: translateY(-2px);
        }

        /* Hero Section - fond plus sombre pour meilleur contraste */
        .hero {
            min-height: 90vh;
            background: linear-gradient(135deg, #0F172A 0%, #1E1B2E 50%, #5B21B6 100%);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
        }

        .hero::before {
            content: '';
            position: absolute;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(124,58,237,0.15) 0%, transparent 70%);
            animation: rotateSlow 20s linear infinite;
        }

        .hero::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 100px;
            background: linear-gradient(to top, var(--gray-bg), transparent);
        }

        @keyframes rotateSlow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .hero-content {
            max-width: 1300px;
            margin: 0 auto;
            padding: 80px 40px;
            position: relative;
            z-index: 2;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
        }

        .hero-left {
            animation: slideInLeft 0.8s ease;
        }

        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            padding: 8px 20px;
            border-radius: 100px;
            font-size: 0.85rem;
            font-weight: 600;
            color: white;
            margin-bottom: 24px;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            color: white;
            line-height: 1.2;
            margin-bottom: 24px;
        }

        .hero h1 span {
            background: linear-gradient(135deg, var(--primary-light), var(--secondary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero-desc {
            font-size: 1.1rem;
            color: rgba(255,255,255,0.85);
            line-height: 1.6;
            margin-bottom: 32px;
        }

        .hero-stats {
            display: flex;
            gap: 40px;
            margin-bottom: 40px;
        }

        .stat-item {
            text-align: left;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--secondary);
            display: block;
        }

        .stat-label {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.8);
        }

        .hero-buttons {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 14px 32px;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
            cursor: pointer;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            box-shadow: 0 4px 15px rgba(124,58,237,0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(124,58,237,0.4);
        }

        .btn-outline {
            background: transparent;
            color: white;
            border: 2px solid rgba(255,255,255,0.3);
        }

        .btn-outline:hover {
            border-color: var(--primary-light);
            background: rgba(124,58,237,0.1);
            transform: translateY(-2px);
        }

        .hero-right {
            position: relative;
            animation: slideInRight 0.8s ease;
        }

        .hero-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(20px);
            border-radius: 32px;
            padding: 30px;
            border: 1px solid rgba(255,255,255,0.2);
            animation: float 4s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
        }

        .hero-card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .hero-card-icon {
            width: 50px;
            height: 50px;
            background: var(--primary);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .hero-card-title {
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .hero-card-sub {
            color: rgba(255,255,255,0.7);
            font-size: 0.85rem;
        }

        .hero-card-content {
            color: rgba(255,255,255,0.9);
            line-height: 1.6;
            margin-top: 20px;
        }

        /* Features Section */
        .features {
            padding: 80px 40px;
            max-width: 1300px;
            margin: 0 auto;
        }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-badge {
            display: inline-block;
            background: linear-gradient(135deg, var(--primary-light), var(--secondary));
            padding: 6px 16px;
            border-radius: 100px;
            font-size: 0.8rem;
            font-weight: 600;
            color: white;
            margin-bottom: 16px;
        }

        .section-header h2 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--gray-800);
            margin-bottom: 16px;
        }

        .section-header p {
            font-size: 1.1rem;
            color: var(--gray-500);
            max-width: 600px;
            margin: 0 auto;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
        }

        .feature-card {
            background: var(--light);
            border-radius: 24px;
            padding: 30px;
            text-align: center;
            transition: var(--transition);
            border: 1px solid var(--gray-200);
            cursor: pointer;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary-light);
        }

        .feature-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2rem;
            color: white;
            transition: var(--transition);
        }

        .feature-card:hover .feature-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .feature-card h3 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--gray-800);
        }

        .feature-card p {
            color: var(--gray-600);
            line-height: 1.6;
            font-size: 0.9rem;
        }

        /* Stats Section - fond plus contrasté */
        .stats-section {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            padding: 60px 40px;
            margin: 40px 0;
        }

        .stats-grid {
            max-width: 1300px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 40px;
            text-align: center;
        }

        .stat-card-white {
            color: white;
        }

        .stat-card-white .number {
            font-size: 3rem;
            font-weight: 800;
            display: block;
            margin-bottom: 8px;
        }

        .stat-card-white .label {
            font-size: 1rem;
            opacity: 0.9;
        }

        /* Courses Section */
        .courses {
            padding: 80px 40px;
            max-width: 1300px;
            margin: 0 auto;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));        
            gap: 30px;
        }

        .course-card {
            background: var(--light);
            border-radius: 24px;
            overflow: hidden;
            transition: var(--transition);
            border: 1px solid var(--gray-200);
            cursor: pointer;
        }

        .course-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
        }

        .course-image {
            height: 200px;
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            position: relative;
            overflow: hidden;
        }

        .course-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .course-card:hover .course-image::before {
            left: 100%;
        }

        .course-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(10px);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            color: white;
        }

        .course-info {
            padding: 20px;
        }

        .course-subject {
            display: inline-block;
            padding: 4px 12px;
            background: var(--gray-100);
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 12px;
        }

        .course-info h3 {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--gray-800);
        }

        .course-info p {
            color: var(--gray-600);
            font-size: 0.85rem;
            line-height: 1.5;
        }

        .course-meta {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--gray-200);
            font-size: 0.8rem;
            color: var(--gray-500);
        }

        /* Pricing Section */
        .pricing {
            background: var(--gray-100);
            padding: 80px 40px;
        }

        .pricing-grid {
            max-width: 1300px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
        }

        .pricing-card {
            background: var(--light);
            border-radius: 32px;
            padding: 40px 30px;
            text-align: center;
            transition: var(--transition);
            position: relative;
            border: 1px solid var(--gray-200);
        }

        .pricing-card.popular {
            border: 2px solid var(--primary);
            transform: scale(1.05);
        }

        .popular-badge {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--primary);
            color: white;
            padding: 4px 20px;
            border-radius: 100px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .pricing-card:hover {
            transform: translateY(-10px);
        }

        .pricing-card.popular:hover {
            transform: scale(1.05) translateY(-10px);
        }

        .price {
            font-size: 3rem;
            font-weight: 800;
            color: var(--primary);
            margin: 20px 0;
        }

        .price span {
            font-size: 1rem;
            font-weight: 400;
            color: var(--gray-500);
        }

        .pricing-features {
            list-style: none;
            margin: 30px 0;
            text-align: left;
        }

        .pricing-features li {
            padding: 8px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--gray-600);
        }

        .pricing-features i {
            color: var(--success);
            width: 20px;
        }

        /* CTA Section */
        .cta {
            background: linear-gradient(135deg, var(--gray-900), var(--primary-dark));
            margin: 60px 40px;
            border-radius: 48px;
            padding: 80px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .cta::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(124,58,237,0.15), transparent);
            animation: rotateSlow 30s linear infinite;
        }

        .cta h2 {
            color: white;
            font-size: 2.5rem;
            margin-bottom: 16px;
            position: relative;
            z-index: 1;
        }

        .cta p {
            color: rgba(255,255,255,0.85);
            margin-bottom: 32px;
            font-size: 1.1rem;
            position: relative;
            z-index: 1;
        }

        .cta .btn-primary {
            background: white;
            color: var(--primary);
            position: relative;
            z-index: 1;
        }

        .cta .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        
        /* Responsive */
        @media (max-width: 1024px) {
            .hero-content { grid-template-columns: 1fr; text-align: center; }
            .hero-stats { justify-content: center; }
            .hero-buttons { justify-content: center; }
            .features-grid,
            .courses-grid,
            .pricing-grid,
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 640px) {
            .features-grid,
            .courses-grid,
            .pricing-grid,
            .stats-grid { grid-template-columns: 1fr; }
            .hero h1 { font-size: 2rem; }
            .section-header h2 { font-size: 1.8rem; }
            .cta { margin: 40px 20px; padding: 40px 20px; }
            .hero-content { padding: 60px 20px; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div style="max-width: 1300px; margin: 0 auto; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center;">
        <a href="index.php" style="display: flex; align-items: center; gap: 8px; text-decoration: none;">
            <div style="width: 40px; height: 30px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-graduation-cap" style="color: white; font-size: 0.9rem;"></i>
            </div>
            <span style="font-weight: 800; font-size: 1.2rem; color: var(--primary);">KLASKADO</span>
        </a>
        
        <div style="display: flex; gap: 24px; align-items: center;">
            <a href="index.php" style="text-decoration: none; color: var(--gray-700); font-weight: 500;">Accueil</a>
            <a href="#features" style="text-decoration: none; color: var(--gray-700); font-weight: 500;">Fonctionnalités</a>
            <a href="#courses" style="text-decoration: none; color: var(--gray-700); font-weight: 500;">Cours</a>
            <a href="#pricing" style="text-decoration: none; color: var(--gray-700); font-weight: 500;">Tarifs</a>
            <?php if($is_logged): ?>
                <a href="student/dashboard.php" class="btn-primary" style="padding: 8px 20px; text-decoration: none; border-radius: 12px;">Dashboard</a>
                <a href="logout.php" class="logout-btn">Déconnexion</a>
            <?php else: ?>
                <a href="login.php" style="text-decoration: none; color: var(--primary); font-weight: 600;">Connexion</a>
                <a href="register.php" class="btn-primary" style="padding: 8px 20px; text-decoration: none; border-radius: 12px;">Inscription</a>
            <?php endif; ?>
            <button id="theme-toggle" style="background: none; border: none; font-size: 1.1rem; cursor: pointer; color: var(--gray-600);">
                <i class="fas fa-moon"></i>
            </button>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-left">
            <div class="hero-badge">
                <i class="fas fa-rocket"></i>
                Nouvelle frontière éducative
            </div>
            <h1>
                Révise comme un explorateur,<br>
                <span>réussis au Bénin.</span>
            </h1>
            <p class="hero-desc">
                Des vidéos conformes au contenu du MES, par des professeurs certifiés. 
                Gagne des pièces d'or 🪙 en réussissant tes quiz !
            </p>
            <div class="hero-stats">
                <div class="stat-item">
                    <span class="stat-number"><?php echo $cnt_courses ?: '50+';?></span>
                    <span class="stat-label">Cours disponibles</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">98%</span>
                    <span class="stat-label">Taux de réussite</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $cnt_students ?: '1000+';?></span>
                    <span class="stat-label">Élèves actifs</span>
                </div>
            </div>
            <div class="hero-buttons">
                <?php if($is_logged): ?>
                    <a href="student/dashboard.php" class="btn btn-primary">Mon tableau de bord</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-primary">Commencer l'aventure</a>
                    <a href="category.php" class="btn btn-outline">Découvrir les cours</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-right">
            <div class="hero-card">
                <div class="hero-card-header">
                    <div class="hero-card-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <div class="hero-card-title">Progression en temps réel</div>
                        <div class="hero-card-sub">+150% de réussite moyenne</div>
                    </div>
                </div>
                <div class="hero-card-content">
                    <div style="margin-bottom: 16px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span>Mathématiques</span>
                            <span>85%</span>
                        </div>
                        <div style="height: 8px; background: rgba(255,255,255,0.2); border-radius: 4px; overflow: hidden;">
                            <div style="width: 85%; height: 100%; background: var(--success); border-radius: 4px;"></div>
                        </div>
                    </div>
                    <div style="margin-bottom: 16px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span>Français</span>
                            <span>92%</span>
                        </div>
                        <div style="height: 8px; background: rgba(255,255,255,0.2); border-radius: 4px; overflow: hidden;">
                            <div style="width: 92%; height: 100%; background: var(--success); border-radius: 4px;"></div>
                        </div>
                    </div>
                    <div style="margin-top: 20px; text-align: center;">
                        <i class="fas fa-trophy" style="color: var(--secondary);"></i>
                        <span style="margin-left: 8px;">🏆 5 badges obtenus cette semaine</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="features">
    <div class="section-header">
        <span class="section-badge">Pourquoi KLASKADO ?</span>
        <h2>L'éducation moderne au service de ta réussite</h2>
        <p>100% adapté aux élèves béninois du secondaire</p>
    </div>
    <div class="features-grid">
        <?php foreach([
            ['fas fa-chalkboard-teacher', 'Professeurs certifiés', 'Enseignants du secondaire béninois, experts en pédagogie numérique.'],
            ['fas fa-mobile-alt', 'Apprentissage nomade', 'Accède à tes cours depuis n\'importe où, à tout moment.'],
            ['fas fa-download', 'Mode hors-ligne', 'Télécharge les cours et révise même sans connexion internet.'],
            ['fas fa-coins', 'Pièces d\'or 🪙', 'Gagne des pièces en réussissant tes quiz — convertibles en FCFA réels !'],
        ] as $feature): ?>
        <div class="feature-card">
            <div class="feature-icon">
                <i class="<?php echo $feature[0]; ?>"></i>
            </div>
            <h3><?php echo $feature[1]; ?></h3>
            <p><?php echo $feature[2]; ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
    <div class="stats-grid">
        <div class="stat-card-white">
            <span class="number" data-count="<?php echo $cnt_courses ?: 50; ?>">0</span>
            <span class="label">Cours disponibles</span>
        </div>
        <div class="stat-card-white">
            <span class="number" data-count="98">0</span>
            <span class="label">Taux de satisfaction</span>
        </div>
        <div class="stat-card-white">
            <span class="number" data-count="<?php echo $cnt_students ?: 1000; ?>">0</span>
            <span class="label">Élèves inscrits</span>
        </div>
        <div class="stat-card-white">
            <span class="number" data-count="5000">0</span>
            <span class="label">Pièces distribuées</span>
        </div>
    </div>
</section>

<!-- Courses Section -->
<section id="courses" class="courses">
    <div class="section-header">
        <span class="section-badge">Notre catalogue</span>
        <h2>Découvrez nos cours populaires</h2>
        <p>Sélectionnés par nos experts pédagogiques</p>
    </div>
    <div class="courses-grid">
        <?php if(!empty($courses)): ?>
            <?php foreach(array_slice($courses, 0, 3) as $course): ?>
            <div class="course-card">
                <div class="course-image">
                    <i class="fas fa-play-circle"></i>
                    <span class="course-badge"><?php echo $course['grade_level'] ?? 'Tous niveaux'; ?></span>
                </div>
                <div class="course-info">
                    <span class="course-subject"><?php echo ucfirst($course['subject']); ?></span>
                    <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($course['description'] ?? '', 0, 80)); ?>...</p>
                    <div class="course-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($course['first_name'] ?? 'Professeur'); ?></span>
                        <span><i class="fas fa-clock"></i> 45 min</span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="course-card">
                <div class="course-image"><i class="fas fa-calculator"></i></div>
                <div class="course-info">
                    <span class="course-subject">Mathématiques</span>
                    <h3>Les équations du 2ème degré</h3>
                    <p>Maîtrisez les équations avec notre méthode simple et efficace.</p>
                    <div class="course-meta"><span>📚 4ème</span><span>🎬 15 leçons</span></div>
                </div>
            </div>
            <div class="course-card">
                <div class="course-image"><i class="fas fa-book-open"></i></div>
                <div class="course-info">
                    <span class="course-subject">Français</span>
                    <h3>La conjugaison française</h3>
                    <p>Maîtrisez tous les temps et modes pour exceller en rédaction.</p>
                    <div class="course-meta"><span>📚 3ème</span><span>🎬 12 leçons</span></div>
                </div>
            </div>
            <div class="course-card">
                <div class="course-image"><i class="fas fa-microscope"></i></div>
                <div class="course-info">
                    <span class="course-subject">SVT</span>
                    <h3>La cellule et ses organites</h3>
                    <p>Plongez au cœur de la biologie cellulaire.</p>
                    <div class="course-meta"><span>📚 2nde</span><span>🎬 10 leçons</span></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Pricing Section -->
<section id="pricing" class="pricing">
    <div class="section-header">
        <span class="section-badge">Tarifs pour tous</span>
        <h2>Des formules adaptées à chaque famille</h2>
        <p>Simple, accessible, sans engagement</p>
    </div>
    <div class="pricing-grid">
        <div class="pricing-card">
            <h3>Découverte</h3>
            <div class="price">0 <span>FCFA/mois</span></div>
            <ul class="pricing-features">
                <li><i class="fas fa-check"></i> 5 vidéos / mois</li>
                <li><i class="fas fa-check"></i> Quiz limités</li>
                <li><i class="fas fa-times"></i> Pas de pièces d'or</li>
                <li><i class="fas fa-times"></i> Pas de certificats</li>
            </ul>
            <a href="<?php echo $is_logged ? 'student/dashboard.php' : 'register.php'; ?>" class="btn btn-outline" style="width: 100%; justify-content: center; background: var(--gray-100); color: var(--gray-700);">Commencer</a>
        </div>
        <div class="pricing-card popular">
            <div class="popular-badge">👑 Populaire</div>
            <h3>Élève</h3>
            <div class="price">4 000 <span>FCFA/mois</span></div>
            <ul class="pricing-features">
                <li><i class="fas fa-check"></i> Vidéos illimitées</li>
                <li><i class="fas fa-check"></i> Quiz + badges + 🪙</li>
                <li><i class="fas fa-check"></i> Certificats de réussite</li>
                <li><i class="fas fa-check"></i> Mode hors-ligne</li>
            </ul>
            <a href="<?php echo $is_logged ? 'subscribe.php?plan=eleve' : 'register.php?redirect=subscribe.php%3Fplan%3Deleve'; ?>" class="btn btn-primary" style="width: 100%; justify-content: center;">Je choisis</a>
        </div>
        <div class="pricing-card">
            <h3>Famille</h3>
            <div class="price">10 000 <span>FCFA/mois</span></div>
            <ul class="pricing-features">
                <li><i class="fas fa-check"></i> 3 profils enfants</li>
                <li><i class="fas fa-check"></i> Rapports parentaux</li>
                <li><i class="fas fa-check"></i> Tout de l'offre Élève</li>
                <li><i class="fas fa-check"></i> Économie 50%</li>
            </ul>
            <a href="<?php echo $is_logged ? 'subscribe.php?plan=famille' : 'register.php?redirect=subscribe.php%3Fplan%3Dfamille'; ?>" class="btn btn-outline" style="width: 100%; justify-content: center; background: var(--gray-100); color: var(--gray-700);">Choisir Famille</a>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta">
    <h2>Prêt à transformer votre apprentissage ?</h2>
    <p>Rejoignez des milliers d'élèves qui réussissent grâce à KLASKADO</p>
    <a href="register.php" class="btn btn-primary">Commencer maintenant <i class="fas fa-arrow-right"></i></a>
</section>

<!-- Footer Section -->
<footer class="klaskado-footer">
    <div class="footer-container">
        <div class="footer-grid">
            <!-- Colonne 1: Branding -->
            <div class="footer-brand">
                <div class="footer-logo">
                    <div class="logo-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <span>KLASKADO</span>
                </div>
                <p class="brand-description">
                    La plateforme éducative nouvelle génération pour les élèves du Bénin. 
                    Apprenez autrement, réussissez vos examens.
                </p>
                <div class="social-links">
                    <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>

            <!-- Colonne 2: Navigation -->
            <div class="footer-section">
                <h4>Navigation</h4>
                <ul>
                    <li><a href="#features"><i class="fas fa-chevron-right"></i> Fonctionnalités</a></li>
                    <li><a href="#courses"><i class="fas fa-chevron-right"></i> Cours</a></li>
                    <li><a href="#pricing"><i class="fas fa-chevron-right"></i> Tarifs</a></li>
                    <li><a href="category.php"><i class="fas fa-chevron-right"></i> Catalogue</a></li>
                    <li><a href="blog.php"><i class="fas fa-chevron-right"></i> Blog</a></li>
                </ul>
            </div>

            <!-- Colonne 3: Support -->
            <div class="footer-section">
                <h4>Support</h4>
                <ul>
                    <li><a href="faq.php"><i class="fas fa-chevron-right"></i> FAQ</a></li>
                    <li><a href="contact.php"><i class="fas fa-chevron-right"></i> Contact</a></li>
                    <li><a href="aide.php"><i class="fas fa-chevron-right"></i> Centre d'aide</a></li>
                    <li><a href="tutoriels.php"><i class="fas fa-chevron-right"></i> Tutoriels</a></li>
                </ul>
            </div>

            <!-- Colonne 4: Légal & Contact -->
            <div class="footer-section">
                <h4>Légal</h4>
                <ul>
                    <li><a href="cgu.php"><i class="fas fa-chevron-right"></i> CGU</a></li>
                    <li><a href="confidentialite.php"><i class="fas fa-chevron-right"></i> Confidentialité</a></li>
                    <li><a href="mentions-legales.php"><i class="fas fa-chevron-right"></i> Mentions légales</a></li>
                </ul>
                <div class="contact-info">
                    <p><i class="fas fa-envelope"></i> contact@klaskado.com</p>
                    <p><i class="fas fa-phone"></i> +229 97 00 00 00</p>
                    <p><i class="fas fa-map-marker-alt"></i> Cotonou, Bénin</p>
                </div>
            </div>
        </div>

        <!-- Newsletter -->
        <div class="newsletter-section">
            <div class="newsletter-content">
                <h4>📧 Restez informé</h4>
                <p>Recevez nos actualités et nouveaux cours directement dans votre boîte mail</p>
            </div>
            <form class="newsletter-form" action="newsletter.php" method="POST">
                <input type="email" name="email" placeholder="Votre adresse email" required>
                <button type="submit"><i class="fas fa-paper-plane"></i> S'abonner</button>
            </form>
        </div>

        <!-- Copyright -->
        <div class="footer-bottom">
            <div class="copyright">
                <p>&copy; <?php echo date('Y'); ?> KLASKADO. Tous droits réservés.</p>
            </div>
            <div class="footer-badges">
                <span class="badge"><i class="fas fa-shield-alt"></i> Paiement sécurisé</span>
                <span class="badge"><i class="fas fa-lock"></i> Données protégées</span>
            </div>
        </div>
    </div>
</footer>

 <style>
.klaskado-footer {
    margin-top: 60px;
    padding: 60px 0 0;
    position: relative;
    overflow: hidden;
    background: #0F172A; /* Fond sombre fixe pour tous les thèmes */
}

[data-theme="dark"] .klaskado-footer {
    background: #0A0A0F;
}

.klaskado-footer::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #7C3AED, #F59E0B, #7C3AED);
}

.footer-container {
    max-width: 1300px;
    margin: 0 auto;
    padding: 0 40px;
}

/* Grid layout */
.footer-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr 1.2fr;
    gap: 40px;
    margin-bottom: 50px;
}

/* Brand column */
.footer-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.logo-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #7C3AED, #A78BFA);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    color: white;
}

.footer-logo span {
    font-size: 1.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, #7C3AED, #A78BFA);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.brand-description {
    color: #94A3B8; /* Gris clair lisible sur fond sombre */
    line-height: 1.7;
    margin-bottom: 25px;
    font-size: 0.9rem;
}

/* Social links */
.social-links {
    display: flex;
    gap: 12px;
}

.social-link {
    width: 38px;
    height: 38px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    text-decoration: none;
    transition: all 0.3s ease;
}

.social-link:hover {
    background: #7C3AED;
    transform: translateY(-3px);
}

/* Footer sections */
.footer-section h4 {
    font-size: 1rem;
    font-weight: 700;
    margin-bottom: 20px;
    position: relative;
    display: inline-block;
    color: #FFFFFF; /* Blanc pur pour les titres */
}

.footer-section h4::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 30px;
    height: 2px;
    background: #7C3AED;
}

.footer-section ul {
    list-style: none;
}

.footer-section ul li {
    margin-bottom: 12px;
}

.footer-section ul li a {
    color: #94A3B8; /* Gris clair lisible */
    text-decoration: none;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.footer-section ul li a i {
    font-size: 0.7rem;
    opacity: 0;
    transition: all 0.3s ease;
    color: #7C3AED;
}

.footer-section ul li a:hover {
    color: #A78BFA; /* Violet clair au survol */
    transform: translateX(5px);
}

.footer-section ul li a:hover i {
    opacity: 1;
}

/* Contact info */
.contact-info {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.contact-info p {
    color: #94A3B8; /* Gris clair lisible */
    font-size: 0.85rem;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.contact-info p i {
    width: 25px;
    color: #A78BFA;
}

/* Newsletter */
.newsletter-section {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 20px;
    padding: 30px 35px;
    margin-bottom: 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.newsletter-content h4 {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 5px;
    color: #FFFFFF;
}

.newsletter-content p {
    color: #94A3B8;
    font-size: 0.85rem;
}

.newsletter-form {
    display: flex;
    gap: 10px;
}

.newsletter-form input {
    padding: 12px 18px;
    border-radius: 12px;
    border: none;
    background: rgba(255, 255, 255, 0.1);
    color: #FFFFFF;
    width: 260px;
    font-size: 0.9rem;
    outline: none;
    transition: all 0.3s ease;
}

.newsletter-form input::placeholder {
    color: #64748B;
}

.newsletter-form input:focus {
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid #7C3AED;
}

.newsletter-form button {
    padding: 12px 24px;
    border-radius: 12px;
    border: none;
    background: linear-gradient(135deg, #7C3AED, #A78BFA);
    color: white;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}

.newsletter-form button:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(124, 58, 237, 0.4);
}

/* Footer bottom */
.footer-bottom {
    padding: 25px 0;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.copyright p {
    color: #64748B;
    font-size: 0.85rem;
}

.footer-badges {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.badge {
    color: #94A3B8;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

.badge i {
    color: #A78BFA;
}

/* Responsive */
@media (max-width: 1024px) {
    .footer-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .footer-container {
        padding: 0 30px;
    }
}

@media (max-width: 768px) {
    .footer-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    .newsletter-section {
        flex-direction: column;
        text-align: center;
        padding: 25px;
    }
    .footer-bottom {
        flex-direction: column;
        text-align: center;
    }
    .footer-container {
        padding: 0 20px;
    }
}

@media (max-width: 550px) {
    .newsletter-form {
        flex-direction: column;
        width: 100%;
    }
    .newsletter-form input {
        width: 100%;
    }
    .footer-badges {
        justify-content: center;
    }
}

/* ========== RESPONSIVE FIXES ========== */

/* Écrans tablettes (max 1024px) */
@media (max-width: 1024px) {
    .hero-content {
        grid-template-columns: 1fr;
        text-align: center;
        padding: 60px 20px;
    }
    .hero-stats {
        justify-content: center;
    }
    .hero-buttons {
        justify-content: center;
    }
    .features-grid,
    .courses-grid,
    .pricing-grid,
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }
    .navbar-container {
        padding: 12px 20px;
    }
    .nav-links {
        gap: 16px;
    }
    .footer-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 30px;
    }
}

/* Écrans mobiles (max 768px) */
@media (max-width: 768px) {
    body {
        padding-top: 60px;
    }
    .hero h1 {
        font-size: 2rem;
    }
    .hero-desc {
        font-size: 1rem;
    }
    .hero-stats {
        flex-wrap: wrap;
        gap: 20px;
    }
    .stat-item {
        text-align: center;
        flex: 1;
        min-width: 80px;
    }
    .hero-buttons {
        flex-direction: column;
        align-items: center;
    }
    .btn {
        width: 100%;
        justify-content: center;
    }
    .features-grid,
    .courses-grid,
    .pricing-grid,
    .stats-grid {
        grid-template-columns: 1fr;
    }
    .section-header h2 {
        font-size: 1.5rem;
    }
    .section-header p {
        font-size: 0.9rem;
    }
    .pricing-card.popular {
        transform: scale(1);
    }
    .cta {
        margin: 20px;
        padding: 40px 20px;
    }
    .cta h2 {
        font-size: 1.5rem;
    }
    .footer-grid {
        grid-template-columns: 1fr;
        text-align: center;
    }
    .footer-section h4::after {
        left: 50%;
        transform: translateX(-50%);
    }
    .footer-section ul li a {
        justify-content: center;
    }
    .newsletter-section {
        flex-direction: column;
        text-align: center;
    }
    .newsletter-form {
        flex-direction: column;
        width: 100%;
    }
    .newsletter-form input {
        width: 100%;
    }
    .footer-bottom {
        flex-direction: column;
        text-align: center;
    }
    .footer-badges {
        justify-content: center;
    }
}

/* Très petits écrans (max 480px) */
@media (max-width: 480px) {
    .hero h1 {
        font-size: 1.6rem;
    }
    .stat-number {
        font-size: 1.5rem;
    }
    .stat-label {
        font-size: 0.7rem;
    }
    .course-card {
        margin: 0 10px;
    }
    .course-image {
        height: 150px;
    }
    .course-title {
        font-size: 0.9rem;
    }
}

 </style>


<script>
// Counter animation
function animateNumbers() {
    const counters = document.querySelectorAll('.stat-card-white .number');
    counters.forEach(counter => {
        const target = parseInt(counter.getAttribute('data-count'));
        let current = 0;
        const increment = target / 50;
        const updateCounter = () => {
            if (current < target) {
                current += increment;
                counter.textContent = Math.ceil(current);
                setTimeout(updateCounter, 20);
            } else {
                counter.textContent = target;
            }
        };
        updateCounter();
    });
}

// Theme toggle
const themeToggle = document.getElementById('theme-toggle');
const savedTheme = localStorage.getItem('wt-theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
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

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

// Start animations on load
window.addEventListener('load', () => {
    animateNumbers();
});
</script>

</body>
</html>