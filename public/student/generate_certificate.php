<?php
/**
 * Génération de certificats - VERSION CORRIGÉE
 */

session_start();
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php?error=auth_required');
    exit();
}

$user_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

if ($course_id <= 0) {
    header('Location: ../student/certificates.php?error=invalid_course');
    exit();
}

try {
    // Vérifier si le cours est complété
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.title as course_title,
            c.description,
            c.subject,
            c.grade_level,
            u.first_name,
            u.last_name,
            u.email,
            up.completed,
            up.listened_time,
            c.duration
        FROM courses c
        JOIN users u ON u.id = ?
        LEFT JOIN user_progress up ON c.id = up.course_id AND up.user_id = ?
        WHERE c.id = ? AND c.is_active = 1
    ");
    $stmt->execute([$user_id, $user_id, $course_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$data) {
        header('Location: ../student/certificates.php?error=course_not_found');
        exit();
    }
    
    // Vérifier que le cours est complété
    if (!$data['completed']) {
        header('Location: ../student/certificates.php?error=course_not_completed');
        exit();
    }
    
    // Vérifier si le certificat existe déjà
    $stmt = $pdo->prepare("
        SELECT id, certificate_url, certificate_code 
        FROM certificates 
        WHERE user_id = ? AND course_id = ?
    ");
    $stmt->execute([$user_id, $course_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing && !empty($existing['certificate_url']) && file_exists('../../' . $existing['certificate_url'])) {
        // Mettre à jour le compteur de téléchargements
        $stmt = $pdo->prepare("
            UPDATE certificates 
            SET download_count = download_count + 1,
                last_downloaded = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$existing['id']]);
        
        // Rediriger vers le certificat existant
        header('Location: /' . $existing['certificate_url']);
        exit();
    }
    
    // Générer un code unique pour le certificat
    $certificate_code = 'CERT-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 12));
    
    // Créer le dossier certificates s'il n'existe pas
    $cert_dir = '../../public/certificates';
    if (!is_dir($cert_dir)) {
        mkdir($cert_dir, 0777, true);
    }
    
    // Générer le nom de fichier
    $filename = "certificate_" . $user_id . "_" . $course_id . "_" . time() . ".html";
    $filepath = "public/certificates/" . $filename;
    $full_path = "../../" . $filepath;
    
    // Créer le HTML du certificat
    $html = generateCertificateHTML($data, $certificate_code);
    
    // Sauvegarder le fichier
    if (file_put_contents($full_path, $html) === false) {
        throw new Exception("Impossible d'écrire le fichier certificat.");
    }
    
    // Enregistrer dans la base de données
    if ($existing) {
        $stmt = $pdo->prepare("
            UPDATE certificates 
            SET certificate_url = ?,
                certificate_code = ?,
                download_count = download_count + 1,
                issued_at = NOW(),
                last_downloaded = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$filepath, $certificate_code, $existing['id']]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO certificates 
            (user_id, course_id, certificate_url, certificate_code, issued_at, download_count, last_downloaded)
            VALUES (?, ?, ?, ?, NOW(), 1, NOW())
        ");
        $stmt->execute([$user_id, $course_id, $filepath, $certificate_code]);
    }
    
    // Rediriger vers le certificat
    header('Location: /' . $filepath);
    exit();
    
} catch (Exception $e) {
    error_log("Erreur génération certificat: " . $e->getMessage());
    header('Location: ../student/certificates.php?error=certificate_generation&msg=' . urlencode($e->getMessage()));
    exit();
}

/**
 * Génère le HTML du certificat
 */
function generateCertificateHTML($data, $certificate_code) {
    $student_name  = htmlspecialchars($data['first_name'] . ' ' . $data['last_name']);
    $course_title  = htmlspecialchars($data['course_title']);
    $grade_level   = htmlspecialchars($data['grade_level'] ?? '');
    $subject       = htmlspecialchars($data['subject'] ?? '');
    $issue_date    = date('d/m/Y');
    
    return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificat de Réussite – {$course_title}</title>
    <style>
        @page { size: A4 landscape; margin: 0; }
        @media print { .print-btn { display: none !important; } body { padding: 0; background: white; } }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Georgia', 'Times New Roman', serif;
            background: linear-gradient(135deg, #3B82F6 0%, #10B981 100%);
            padding: 40px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .certificate {
            background: #ffffff;
            width: 100%;
            max-width: 1100px;
            padding: 60px 70px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            border: 14px solid #F59E0B;
            position: relative;
        }

        .certificate::before {
            content: '';
            position: absolute;
            top: 25px; left: 25px; right: 25px; bottom: 25px;
            border: 2px solid #3B82F6;
            border-radius: 8px;
            pointer-events: none;
        }

        /* Coins décoratifs */
        .corner {
            position: absolute;
            width: 40px; height: 40px;
            border-color: #F59E0B;
            border-style: solid;
        }
        .corner-tl { top: 10px; left: 10px; border-width: 4px 0 0 4px; }
        .corner-tr { top: 10px; right: 10px; border-width: 4px 4px 0 0; }
        .corner-bl { bottom: 10px; left: 10px; border-width: 0 0 4px 4px; }
        .corner-br { bottom: 10px; right: 10px; border-width: 0 4px 4px 0; }

        .header { text-align: center; margin-bottom: 35px; }
        .logo { font-size: 30px; font-weight: bold; color: #3B82F6; letter-spacing: 3px; }
        .subtitle { color: #6B7280; font-size: 13px; font-style: italic; margin-top: 5px; }

        .divider { border: none; border-top: 2px solid #F59E0B; margin: 20px auto; width: 200px; }

        .title {
            font-size: 48px;
            font-weight: bold;
            color: #1E293B;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 4px;
            margin: 15px 0;
        }

        .awarded-to { text-align: center; font-size: 18px; color: #6B7280; margin: 18px 0 8px; font-style: italic; }

        .student-name {
            text-align: center;
            font-size: 44px;
            font-weight: bold;
            color: #3B82F6;
            padding-bottom: 10px;
            border-bottom: 3px solid #F59E0B;
            display: inline-block;
            min-width: 55%;
        }

        .description { text-align: center; font-size: 18px; color: #475569; margin: 22px auto; max-width: 750px; line-height: 1.6; }
        .course-title { text-align: center; font-size: 28px; font-weight: bold; color: #10B981; margin: 10px 0 25px; }

        .details {
            display: flex;
            justify-content: space-around;
            background: #F8FAFC;
            border-radius: 10px;
            padding: 18px;
            margin: 20px 0;
        }
        .detail-label { font-size: 12px; color: #6B7280; text-transform: uppercase; letter-spacing: 1px; }
        .detail-value { font-size: 17px; font-weight: bold; color: #1E293B; margin-top: 4px; }

        .cert-code-box {
            text-align: center;
            background: #1E293B;
            color: white;
            padding: 14px;
            border-radius: 8px;
            margin: 20px auto;
            max-width: 460px;
        }
        .code-label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.7; }
        .code-value { font-size: 22px; font-weight: bold; font-family: 'Courier New', monospace; letter-spacing: 3px; margin-top: 4px; }

        .footer { text-align: center; margin-top: 30px; color: #6B7280; font-size: 12px; line-height: 1.7; }

        .print-btn {
            position: fixed;
            top: 20px; right: 20px;
            background: #3B82F6;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(59,130,246,0.4);
            z-index: 100;
        }
        .print-btn:hover { background: #2563EB; }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">📥 Télécharger PDF</button>

    <div class="certificate">
        <div class="corner corner-tl"></div>
        <div class="corner corner-tr"></div>
        <div class="corner corner-bl"></div>
        <div class="corner corner-br"></div>

        <div class="header">
            <div class="logo">🎧 WAVETALK ÉDU</div>
            <div class="subtitle">Plateforme d'Apprentissage Audio Interactive</div>
        </div>

        <hr class="divider">
        <div class="title">CERTIFICAT DE RÉUSSITE</div>
        <hr class="divider">

        <div class="awarded-to">Décerné avec honneur à</div>
        <div style="text-align:center;">
            <span class="student-name">{$student_name}</span>
        </div>

        <div class="description">pour avoir complété avec succès le cours</div>
        <div class="course-title">« {$course_title} »</div>

        <div class="details">
            <div>
                <div class="detail-label">Matière</div>
                <div class="detail-value">{$subject}</div>
            </div>
            <div>
                <div class="detail-label">Niveau</div>
                <div class="detail-value">{$grade_level}</div>
            </div>
            <div>
                <div class="detail-label">Date d'obtention</div>
                <div class="detail-value">{$issue_date}</div>
            </div>
        </div>

        <div class="cert-code-box">
            <div class="code-label">Code de vérification</div>
            <div class="code-value">{$certificate_code}</div>
        </div>

        <div class="footer">
            Ce certificat atteste de la réussite complète du cours sur la plateforme WaveTalk Édu<br>
            Vérifiez l'authenticité sur : <strong>www.wavetalk-edu.com/verify</strong>
        </div>
    </div>
</body>
</html>
HTML;
}
?>