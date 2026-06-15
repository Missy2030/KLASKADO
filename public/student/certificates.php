<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'] ?? 'student';

// Redirection si ce n'est pas un étudiant
if ($user_role !== 'student') {
    if ($user_role === 'teacher') header('Location: ../teacher/dashboard.php');
    if ($user_role === 'parent') header('Location: ../parent/dashboard.php');
    if ($user_role === 'admin') header('Location: ../admin/index.php');
}

// Récupérer les certificats de l'utilisateur
try {
    $stmt = $pdo->prepare("
        SELECT 
            cert.id,
            cert.certificate_url,
            cert.certificate_code,
            cert.issued_at,
            cert.download_count,
            c.id as course_id,
            c.title as course_title,
            c.subject,
            c.grade_level,
            c.description as course_desc
        FROM certificates cert
        JOIN courses c ON cert.course_id = c.id
        WHERE cert.user_id = ?
        ORDER BY cert.issued_at DESC
    ");
    $stmt->execute([$user_id]);
    $certificates = $stmt->fetchAll();

    // Cours complétés sans certificat encore
    $stmt = $pdo->prepare("
        SELECT 
            c.id as course_id,
            c.title,
            c.subject,
            c.grade_level,
            up.completed,
            MAX(up.updated_at) as completed_at
        FROM courses c
        JOIN user_progress up ON c.id = up.course_id AND up.user_id = ?
        LEFT JOIN certificates cert ON c.id = cert.course_id AND cert.user_id = ?
        WHERE c.is_active = 1 AND up.completed = 1 AND cert.id IS NULL
        GROUP BY c.id
    ");
    $stmt->execute([$user_id, $user_id]);
    $completedWithoutCert = $stmt->fetchAll();

} catch (Exception $e) {
    error_log("Certificates error: " . $e->getMessage());
    $certificates = [];
    $completedWithoutCert = [];
}

$cert_count = count($certificates);
$page_title = 'Mes Certificats — KLASKADO';
$active_page = 'certificates';
$depth = '../';
include '../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Certificats - KLASKADO</title>
    <style>
        /* Additional styles for certificates page */
        .cert-hero {
            background: linear-gradient(135deg, #0F172A 0%, #1E1B2E 50%, #5B21B6 100%);
            padding: 120px 40px 60px;
            position: relative;
            overflow: hidden;
            margin-top: 0;
        }

        .cert-hero::before {
            content: '';
            position: absolute;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(124,58,237,0.15) 0%, transparent 70%);
            animation: rotateSlow 20s linear infinite;
        }

        @keyframes rotateSlow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .cert-hero-content {
            max-width: 1300px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }

        .cert-hero h1 {
            font-size: 3rem;
            font-weight: 800;
            color: white;
            margin-bottom: 16px;
            animation: fadeUp 0.6s ease;
        }

        .cert-hero p {
            font-size: 1.1rem;
            color: rgba(255,255,255,0.8);
            max-width: 600px;
            animation: fadeUp 0.6s ease 0.1s both;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stats-grid-cert {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-bottom: 40px;
        }

        .stat-card-cert {
            background: var(--light-bg);
            border-radius: 24px;
            padding: 24px;
            text-align: center;
            border: 1px solid var(--border-light);
            transition: var(--transition);
        }

        .stat-card-cert:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .stat-number-cert {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .stat-label-cert {
            font-size: 0.85rem;
            color: var(--text-tertiary);
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 40px 0 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: var(--primary);
        }

        .cert-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 28px;
            margin-bottom: 40px;
        }

        .cert-card {
            background: var(--light-bg);
            border-radius: 24px;
            overflow: hidden;
            border: 1px solid var(--border-light);
            transition: var(--transition);
            position: relative;
        }

        .cert-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary-light);
        }

        .cert-card-header {
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            padding: 30px 20px;
            text-align: center;
            color: white;
            position: relative;
        }

        .cert-card-header i {
            font-size: 3rem;
            margin-bottom: 10px;
            display: block;
        }

        .cert-card-header h3 {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .cert-card-body {
            padding: 20px;
        }

        .cert-subject {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(124, 58, 237, 0.1);
            border-radius: 100px;
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 12px;
        }

        .cert-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .cert-code {
            background: var(--light-surface);
            border-radius: 12px;
            padding: 12px;
            font-family: 'Courier New', monospace;
            font-size: 0.8rem;
            color: var(--text-secondary);
            text-align: center;
            margin: 12px 0;
            border: 1px solid var(--border-light);
        }

        .cert-date {
            font-size: 0.75rem;
            color: var(--text-tertiary);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .cert-actions {
            display: flex;
            gap: 10px;
            margin-top: 16px;
        }

        .btn-cert {
            flex: 1;
            padding: 10px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-cert-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
        }

        .btn-cert-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);
        }

        .btn-cert-outline {
            border: 1.5px solid var(--border-light);
            color: var(--text-secondary);
            background: transparent;
        }

        .btn-cert-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .available-card {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.05));
            border: 2px dashed var(--accent);
            border-radius: 20px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 16px;
            transition: var(--transition);
        }

        .available-card:hover {
            transform: translateX(5px);
            background: rgba(16, 185, 129, 0.15);
        }

        .available-info h4 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .available-info p {
            font-size: 0.8rem;
            color: var(--text-tertiary);
        }

        .badge-success {
            background: var(--accent);
            color: white;
            padding: 4px 12px;
            border-radius: 100px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .btn-generate {
            background: linear-gradient(135deg, var(--accent), #059669);
            color: white;
            padding: 10px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-generate:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .empty-state-cert {
            text-align: center;
            padding: 60px 40px;
            background: var(--light-bg);
            border-radius: 24px;
            border: 1px solid var(--border-light);
        }

        .empty-state-cert i {
            font-size: 4rem;
            color: var(--text-tertiary);
            margin-bottom: 20px;
            display: block;
        }

        .empty-state-cert h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
        }

        .empty-state-cert p {
            color: var(--text-tertiary);
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .cert-hero { padding: 100px 20px 50px; }
            .cert-hero h1 { font-size: 2rem; }
            .stats-grid-cert { grid-template-columns: repeat(2, 1fr); }
            .cert-grid { grid-template-columns: 1fr; }
            .available-card { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>

<!-- Hero Section -->
<section class="cert-hero">
    <div class="cert-hero-content">
        <h1>📜 Mes Certificats</h1>
        <p>Vos attestations de réussite pour chaque cours complété</p>
    </div>
</section>

<main style="max-width: 1300px; margin: 0 auto; padding: 0 40px 60px;">
    
    <!-- Stats -->
    <div class="stats-grid-cert">
        <div class="stat-card-cert">
            <div class="stat-number-cert"><?php echo $cert_count; ?></div>
            <div class="stat-label-cert">Certificats obtenus</div>
        </div>
        <div class="stat-card-cert">
            <div class="stat-number-cert"><?php echo count($completedWithoutCert); ?></div>
            <div class="stat-label-cert">Disponibles à générer</div>
        </div>
        <div class="stat-card-cert">
            <div class="stat-number-cert"><?php echo array_sum(array_column($certificates, 'download_count')); ?></div>
            <div class="stat-label-cert">Téléchargements</div>
        </div>
    </div>

    <!-- Certificats disponibles à générer -->
    <?php if (!empty($completedWithoutCert)): ?>
    <div class="section-title">
        <i class="fas fa-gift"></i>
        Certificats à générer
        <span class="badge-success" style="background: var(--accent);"><?php echo count($completedWithoutCert); ?> nouveau(x)</span>
    </div>
    
    <?php foreach ($completedWithoutCert as $c): ?>
    <div class="available-card">
        <div class="available-info">
            <h4><?php echo htmlspecialchars($c['title']); ?></h4>
            <p><?php echo htmlspecialchars(ucfirst($c['subject'] ?? '')); ?> <?php echo $c['grade_level'] ? '· ' . htmlspecialchars($c['grade_level']) : ''; ?></p>
        </div>
        <a href="../student/generate_certificate.php?course_id=<?php echo $c['course_id']; ?>" class="btn-generate">
            <i class="fas fa-certificate"></i> Générer mon certificat
        </a>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <!-- Certificats obtenus -->
    <?php if (!empty($certificates)): ?>
    <div class="section-title">
        <i class="fas fa-award"></i>
        Mes certificats
        <span class="badge-success" style="background: var(--primary);"><?php echo $cert_count; ?> obtenu(s)</span>
    </div>
    
    <div class="cert-grid">
        <?php foreach ($certificates as $cert): ?>
        <div class="cert-card">
            <div class="cert-card-header">
                <i class="fas fa-scroll"></i>
                <h3>Certificat de Réussite</h3>
            </div>
            <div class="cert-card-body">
                <span class="cert-subject"><?php echo htmlspecialchars(ucfirst($cert['subject'] ?? 'Cours')); ?></span>
                <h4 class="cert-title"><?php echo htmlspecialchars($cert['course_title']); ?></h4>
                
                <div class="cert-code">
                    <i class="fas fa-qrcode"></i> <?php echo htmlspecialchars($cert['certificate_code']); ?>
                </div>
                
                <div class="cert-date">
                    <i class="far fa-calendar-check"></i>
                    Émis le <?php echo date('d/m/Y', strtotime($cert['issued_at'])); ?>
                    <span style="margin-left: auto;">
                        <i class="fas fa-download"></i> <?php echo $cert['download_count']; ?>
                    </span>
                </div>
                
                <div class="cert-actions">
                    <?php if ($cert['certificate_url'] && file_exists('../../' . $cert['certificate_url'])): ?>
                    <a href="/<?php echo htmlspecialchars($cert['certificate_url']); ?>" target="_blank" class="btn-cert btn-cert-primary">
                        <i class="fas fa-eye"></i> Voir
                    </a>
                    <a href="../student/generate_certificate.php?course_id=<?php echo $cert['course_id']; ?>" class="btn-cert btn-cert-outline">
                        <i class="fas fa-redo"></i> Re-générer
                    </a>
                    <?php else: ?>
                    <a href="../student/generate_certificate.php?course_id=<?php echo $cert['course_id']; ?>" class="btn-cert btn-cert-primary" style="width: 100%;">
                        <i class="fas fa-redo"></i> Générer le certificat
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Message si aucun certificat -->
    <?php if (empty($certificates) && empty($completedWithoutCert)): ?>
    <div class="empty-state-cert">
        <i class="fas fa-scroll"></i>
        <h3>Aucun certificat pour le moment</h3>
        <p>Terminez un cours pour obtenir votre premier certificat de réussite !</p>
        <a href="../category.php" class="btn-generate" style="background: linear-gradient(135deg, var(--primary), var(--primary-light));">
            <i class="fas fa-play"></i> Découvrir les cours
        </a>
    </div>
    <?php endif; ?>

    <!-- Guide -->
    <div style="margin-top: 40px; background: linear-gradient(135deg, var(--primary-dark), var(--primary)); border-radius: 24px; padding: 30px; color: white;">
        <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
            <div style="width: 50px; height: 50px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-lightbulb"></i>
            </div>
            <div style="flex: 1;">
                <h3 style="color: white; margin-bottom: 8px;">Comment obtenir un certificat ?</h3>
                <p style="color: rgba(255,255,255,0.85);">
                    Complétez 100% d'un cours (regardez toute la vidéo/écoutez tout l'audio) 
                    et réussissez le quiz associé pour débloquer votre certificat personnalisé.
                </p>
            </div>
        </div>
    </div>
    
</main>

<script>
// Animation on scroll
const observerOptions = { threshold: 0.1 };
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

document.querySelectorAll('.stat-card-cert, .cert-card, .available-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'all 0.5s ease';
    observer.observe(el);
});
</script>

<?php include '../includes/footer.php'; ?>
</body>
</html>