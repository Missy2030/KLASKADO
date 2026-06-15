<?php
// /public/api/load_quizz.php
session_start();
header('Content-Type: application/json');
require_once 'private/db_connection.php';

$user_id = intval($_SESSION['user_id'] ?? 0);
if ($user_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Non connecté']); exit;
}

$quiz_id = intval($_GET['quiz_id'] ?? 0);
if ($quiz_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'quiz_id invalide']); exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT q.id, q.question_text as text, q.explanation,
               JSON_ARRAYAGG(
                   JSON_OBJECT('text', o.option_text, 'is_correct', o.is_correct)
                   ORDER BY o.id
               ) as options_raw,
               MAX(CASE WHEN o.is_correct = 1 THEN o.id END) as correct_option_id
        FROM quiz_questions q
        JOIN quiz_options o ON o.question_id = q.id
        WHERE q.quiz_id = ?
        GROUP BY q.id
        ORDER BY q.order_index, q.id
    ");
    $stmt->execute([$quiz_id]);
    $rows = $stmt->fetchAll();

    $questions = [];
    foreach ($rows as $row) {
        $opts_raw = json_decode($row['options_raw'], true) ?? [];
        $options  = [];
        $correct  = 0;
        foreach ($opts_raw as $i => $opt) {
            $options[] = $opt['text'];
            if ($opt['is_correct']) $correct = $i;
        }
        $questions[] = [
            'id'             => $row['id'],
            'text'           => $row['text'],
            'options'        => $options,
            'correct_answer' => $correct,
            'explanation'    => $row['explanation'] ?? ''
        ];
    }

    echo json_encode(['success' => true, 'questions' => $questions]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}