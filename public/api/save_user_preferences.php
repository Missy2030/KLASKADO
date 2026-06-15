<?php
// ============================================
// SAUVEGARDER LES PRÉFÉRENCES UTILISATEUR
// Fichier: public/api/save_user_preferences.php
// ============================================

require_once 'private/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$theme = $data['theme'] ?? 'light';

// Valider le thème
if (!in_array($theme, ['light', 'dark'])) {
    echo json_encode(['success' => false, 'error' => 'Thème invalide']);
    exit;
}

try {
    // Vérifier si l'utilisateur a déjà des préférences
    $stmt = $pdo->prepare("SELECT id FROM user_preferences WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Mettre à jour
        $stmt = $pdo->prepare("
            UPDATE user_preferences 
            SET theme = ?, updated_at = NOW()
            WHERE user_id = ?
        ");
        $stmt->execute([$theme, $_SESSION['user_id']]);
    } else {
        // Insérer
        $stmt = $pdo->prepare("
            INSERT INTO user_preferences (user_id, theme) 
            VALUES (?, ?)
        ");
        $stmt->execute([$_SESSION['user_id'], $theme]);
    }
    
    echo json_encode([
        'success' => true,
        'theme' => $theme
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Erreur de sauvegarde: ' . $e->getMessage()
    ]);
}
?>