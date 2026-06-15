<?php
// private/db_connection.php

// Chemin absolu vers le dossier sessions du projet
// session_save_path DOIT être appelé AVANT tout session_start()
$_SESSION_DIR = dirname(__DIR__) . '/sessions';

// Créer le dossier si inexistant
if (!is_dir($_SESSION_DIR)) {
    @mkdir($_SESSION_DIR, 0755, true);
}

// Définir le chemin AVANT session_start
session_save_path($_SESSION_DIR);

// Démarrer la session seulement si pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure'   => false, // false car HTTP localhost
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

$host     = 'localhost';
$dbname   = 'KLASKADO';
$username = 'Serena';
$password = 'serechou';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log("Erreur DB: " . $e->getMessage());
    die("Erreur de connexion à la base de données.");
}

function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']));
define('BASE_PATH', dirname(__DIR__));