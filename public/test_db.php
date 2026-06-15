<?php
// TEST RAPIDE - Supprimer apres verification
require_once '../private/db_connection.php';
echo '<pre>';
echo 'DB Connection: OK
';
try {
    $n = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
    echo "Subjects: $n lignes
";
    $rows = $pdo->query("SELECT id, name, slug FROM subjects ORDER BY name")->fetchAll();
    foreach($rows as $r) echo "  id={$r['id']} slug={$r['slug']} name={$r['name']}
";
} catch(Exception $e) {
    echo "ERREUR subjects: " . $e->getMessage() . "
";
}
try {
    $n2 = $pdo->query("SELECT COUNT(*) FROM courses WHERE is_active=1")->fetchColumn();
    echo "Cours actifs: $n2
";
} catch(Exception $e) {
    echo "ERREUR courses: " . $e->getMessage() . "
";
}
echo '</pre>';