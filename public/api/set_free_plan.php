<?php
// public/api/set_free_plan.php
require_once 'private/db_connection.php';
if (!isset($_SESSION['user_id'])) { http_response_code(401); exit; }
try {
    $pdo->prepare("UPDATE users SET plan_slug='free', plan_expires=NULL WHERE id=? AND (plan_slug IS NULL OR plan_slug='')")
        ->execute([$_SESSION['user_id']]);
} catch(Exception $e){}
echo json_encode(['ok' => true]);