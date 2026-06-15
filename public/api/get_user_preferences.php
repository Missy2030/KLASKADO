<?php
// ============================================
// RÉCUPÉRER LES PRÉFÉRENCES UTILISATEUR
// Fichier: public/api/get_user_preferences.php
// ============================================

require_once 'private/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT theme, font_size, notifications_enabled 
        FROM user_preferences 
        WHERE user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $preferences = $stmt->fetch();
    
    if ($preferences) {
        echo json_encode([
            'success' => true,
            'theme' => $preferences['theme'],
            'font_size' => $preferences['font_size'],
            'notifications_enabled' => (bool)$preferences['notifications_enabled']
        ]);
    } else {
        // Valeurs par défaut
        echo json_encode([
            'success' => true,
            'theme' => 'light',
            'font_size' => 'medium',
            'notifications_enabled' => true
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Erreur de récupération: ' . $e->getMessage()
    ]);
}
?>