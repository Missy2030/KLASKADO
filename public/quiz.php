<?php
// quiz.php — /public/quiz.php

require_once 'private/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id   = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

if ($course_id <= 0) {
    header('Location: student/dashboard.php');
    exit;
}

// Récupérer le cours
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND is_active = 1");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: student/dashboard.php');
    exit;
}

// Récupérer ou créer le quiz
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE course_id = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$course_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    $stmt = $pdo->prepare("
        INSERT INTO quizzes (title, description, course_id, passing_score, is_active)
        VALUES (?, 'Testez vos connaissances', ?, 7, 1)
    ");
    $stmt->execute(['Quiz — ' . $course['title'], $course_id]);
    $quiz_id = $pdo->lastInsertId();
    $passing_score = 7;
} else {
    $quiz_id       = $quiz['id'];
    $passing_score = intval($quiz['passing_score'] ?? 7);
}

// Récupérer les questions directement ici (plus fiable que l'API séparée)
$stmt = $pdo->prepare("
    SELECT q.*, GROUP_CONCAT(
        JSON_OBJECT('id', o.id, 'text', o.option_text, 'is_correct', o.is_correct)
        ORDER BY o.id
    ) as options_json
    FROM quiz_questions q
    LEFT JOIN quiz_options o ON o.question_id = q.id
    WHERE q.quiz_id = ?
    GROUP BY q.id
    ORDER BY q.order_index, q.id
");
$stmt->execute([$quiz_id]);
$questions_raw = $stmt->fetchAll();

$questions = [];
foreach ($questions_raw as $q) {
    $options = [];
    $correct_index = 0;
    if ($q['options_json']) {
        $opts_array = json_decode('[' . $q['options_json'] . ']', true) ?? [];
        foreach ($opts_array as $i => $opt) {
            $options[] = $opt['text'];
            if ($opt['is_correct']) $correct_index = $i;
        }
    }
    $questions[] = [
        'id'             => $q['id'],
        'text'           => $q['question_text'],
        'options'        => $options,
        'correct_answer' => $correct_index,
        'explanation'    => $q['explanation'] ?? ''
    ];
}

// Score précédent de l'élève (si déjà passé)
$stmt = $pdo->prepare("
    SELECT quiz_score, completed FROM user_progress
    WHERE user_id = ? AND course_id = ?
");
$stmt->execute([$user_id, $course_id]);
$prev_progress = $stmt->fetch();
$prev_score    = $prev_progress ? intval($prev_progress['quiz_score']) : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz — <?= htmlspecialchars($course['title']) ?></title>
    <link rel="stylesheet" href="css/wavetalk.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>(function(){var t=localStorage.getItem('wt-theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter',-apple-system, system-ui, sans-serif;
            background: var(--g-primary,linear-gradient(135deg,#3a5f8b,#2e4f7a));
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 30px 20px;
        }
        [data-theme="dark"] body {background: linear-gradient(135deg,#0f1923,#162030)}

        .quiz-wrap {
            background: var(--surface,white);
            max-width: 780px;
            width: 100%;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.35);
        }

        /* ── En-tête ── */
        .quiz-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .quiz-emoji { font-size: 3rem; margin-bottom: 12px; }
        .quiz-header h1 {
            color: var(--txt,#1E293B);
            font-size: 1.7rem;
            margin-bottom: 6px;
            line-height: 1.3;
        }
        .quiz-header .meta {
            color: var(--txt4,#64748B);
            font-size: 0.95rem;
        }
        .quiz-header .meta span {
            background: var(--bg,#F1F5F9);
            padding: 3px 10px;
            border-radius: 20px;
            margin: 0 3px;
        }

        /* ── Barre progression ── */
        .prog-wrap {
            margin-bottom: 28px;
        }
        .prog-info {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            color: var(--txt4,#64748B);
            margin-bottom: 6px;
            font-weight: 600;
        }
        .prog-bar {
            height: 8px;
            background: var(--border,#E2E8F0);
            border-radius: 10px;
            overflow: hidden;
        }
        .prog-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #10B981 100%);
            border-radius: 10px;
            transition: width 0.4s ease;
        }

        /* ── Carte question ── */
        .question-card {
            display: none;
            animation: slideIn 0.3s ease;
        }
        .question-card.active { display: block; }

        .q-number {
            font-size: 0.82rem;
            font-weight: 700;
            color: #667eea;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 10px;
        }
        .q-text {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--txt,#1E293B);
            line-height: 1.55;
            margin-bottom: 24px;
        }

        /* ── Options ── */
        .options { display: grid; gap: 11px; }

        .option {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 20px;
            border-radius: 12px;
            border: 2px solid #E2E8F0;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 1rem;
            color: var(--txt2,#374151);
            background: white;
            user-select: none;
        }
        .option:hover:not(.disabled) {
            border-color: #667eea;
            background: #EEF2FF;
            transform: translateX(4px);
        }
        .option-letter {
            width: 32px; height: 32px;
            border-radius: 50%;
            background: var(--bg,#F1F5F9);
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 0.88rem;
            flex-shrink: 0;
            transition: all 0.2s;
            color: #667eea;
        }
        .option.selected {
            border-color: #667eea;
            background: #EEF2FF;
        }
        .option.selected .option-letter {
            background: #667eea;
            color: white;
        }
        /* Feedback après validation */
        .option.correct {
            border-color: var(--green,#10B981);
            background: #ECFDF5;
        }
        .option.correct .option-letter { background: #10B981; color: white; }
        .option.wrong {
            border-color: #EF4444;
            background: #FEF2F2;
        }
        .option.wrong .option-letter { background: #EF4444; color: white; }
        .option.disabled { cursor: default; pointer-events: none; }

        /* Explication */
        .explanation {
            display: none;
            margin-top: 16px;
            padding: 14px 18px;
            background: var(--bg,#F8FAFC);
            border-left: 4px solid #667eea;
            border-radius: 0 10px 10px 0;
            color: var(--txt2,#374151);
            font-size: 0.92rem;
            line-height: 1.6;
        }
        .explanation.show { display: block; animation: fadeIn 0.3s; }

        /* ── Navigation ── */
        .quiz-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            gap: 12px;
        }
        .btn {
            padding: 13px 28px;
            border-radius: 50px;
            border: none;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.25s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #10B981 100%);
            color: white;
            box-shadow: 0 4px 14px rgba(102,126,234,0.3);
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(102,126,234,0.35); }
        .btn-secondary { background: var(--bg,#F1F5F9); color: var(--txt4,#64748B); }
        .btn-secondary:hover { background: var(--border,#E2E8F0); }
        .btn:disabled { opacity: 0.4; cursor: not-allowed; transform: none !important; }

        /* ── Écran résultat ── */
        .result-screen {
            display: none;
            text-align: center;
            animation: scaleIn 0.5s ease;
        }
        .result-screen.show { display: block; }

        .result-emoji { font-size: 5rem; margin-bottom: 16px; }
        .result-screen h2 { font-size: 2rem; color: var(--txt,#1E293B); margin-bottom: 8px; }
        .result-screen .sub { color: var(--txt4,#64748B); font-size: 1rem; margin-bottom: 28px; }

        .score-ring {
            width: 160px; height: 160px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #10B981 100%);
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            margin: 0 auto 28px;
            box-shadow: 0 16px 40px rgba(102,126,234,0.35);
            color: white;
        }
        .score-ring .score-num { font-size: 2.8rem; font-weight: 800; line-height: 1; }
        .score-ring .score-lbl { font-size: 0.85rem; opacity: 0.85; margin-top: 2px; }

        .result-details {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 28px;
        }
        .rdet {
            background: var(--bg,#F8FAFC);
            border-radius: 12px;
            padding: 16px 10px;
            text-align: center;
        }
        .rdet .val { font-size: 1.5rem; font-weight: 800; color: var(--txt,#1E293B); }
        .rdet .lbl { font-size: 0.78rem; color: var(--txt4,#64748B); margin-top: 3px; font-weight: 600; }

        .passed-badge {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 22px; border-radius: 50px;
            font-weight: 700; font-size: 0.95rem;
            margin-bottom: 28px;
        }
        .passed-badge.ok   { background: #ECFDF5; color: #059669; border: 2px solid #10B981; }
        .passed-badge.fail { background: #FEF2F2; color: #DC2626; border: 2px solid #EF4444; }

        .xp-box {
            background: linear-gradient(135deg, #EEF2FF 0%, #ECFDF5 100%);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 24px;
        }
        .xp-box .xp-num { font-size: 2.2rem; font-weight: 800; color: #667eea; }
        .xp-box .xp-lbl { color: var(--txt4,#64748B); font-size: 0.9rem; margin-top: 2px; }

        .result-actions {
            display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;
        }
        .result-actions a {
            padding: 13px 28px; border-radius: 50px;
            text-decoration: none; font-weight: 700;
            font-size: 0.95rem; transition: all 0.25s;
            display: inline-flex; align-items: center; gap: 8px;
        }
        .btn-dashboard {
            background: linear-gradient(135deg, #667eea 0%, #10B981 100%);
            color: white;
            box-shadow: 0 4px 14px rgba(102,126,234,0.3);
        }
        .btn-dashboard:hover { transform: translateY(-2px); color: white !important; }
        .btn-courses  { background: var(--bg,#F1F5F9); color: var(--txt4,#64748B); }
        .btn-courses:hover { background: var(--border,#E2E8F0); color: #374151 !important; }
        .btn-retry    { background: #FEF2F2; color: #DC2626; border: 2px solid #EF4444; }
        .btn-retry:hover { background: #FEE2E2; color: #DC2626 !important; }

        /* ── État vide (pas de questions en DB) ── */
        .no-questions {
            text-align: center;
            padding: 40px 20px;
        }
        .no-questions .icon { font-size: 4rem; margin-bottom: 16px; opacity: 0.4; }
        .no-questions h3 { color: var(--txt2,#374151); margin-bottom: 8px; font-size: 1.3rem; }
        .no-questions p  { color: var(--txt4,#64748B); line-height: 1.6; margin-bottom: 24px; }

        /* ── Animations ── */
        @keyframes slideIn  { from { opacity: 0; transform: translateX(24px); } to { opacity: 1; transform: none; } }
        @keyframes scaleIn  { from { opacity: 0; transform: scale(0.88); }       to { opacity: 1; transform: none; } }
        @keyframes fadeIn   { from { opacity: 0; }                                to { opacity: 1; } }

        /* ── Responsive ── */
        @media (max-width: 560px) {
            .quiz-wrap { padding: 24px 18px; }
            .quiz-header h1 { font-size: 1.3rem; }
            .q-text { font-size: 1.1rem; }
            .result-details { grid-template-columns: 1fr 1fr; }
            .score-ring { width: 130px; height: 130px; }
            .score-ring .score-num { font-size: 2.2rem; }
        }
    </style>
</head>
<body>

<div class="quiz-wrap">

    <!-- En-tête -->
    <div class="quiz-header">
        <div class="quiz-emoji">🎯</div>
        <h1><?= htmlspecialchars($course['title']) ?></h1>
        <p class="meta">
            <span><?= htmlspecialchars($course['subject']) ?></span>
            <span><?= htmlspecialchars($course['grade_level'] ?? '') ?></span>
            <?php if (!empty($questions)): ?>
            <span><?= count($questions) ?> question<?= count($questions) > 1 ? 's' : '' ?></span>
            <?php endif; ?>
        </p>
    </div>

    <!-- Score précédent si déjà passé -->
    <?php if ($prev_score !== null && !empty($questions)): ?>
    <div style="background:#F0FDF4;border:1px solid #10B981;border-radius:12px;padding:12px 18px;margin-bottom:20px;text-align:center;font-size:0.9rem;color:#065F46;">
        <i class="fas fa-history"></i>
        Ton meilleur score : <strong><?= $prev_score ?>/<?= count($questions) ?></strong>
    </div>
    <?php endif; ?>

    <!-- Barre de progression -->
    <div class="prog-wrap" id="progWrap">
        <div class="prog-info">
            <span id="progLabel">Question 1</span>
            <span id="progPct">0%</span>
        </div>
        <div class="prog-bar"><div class="prog-fill" id="progFill"></div></div>
    </div>

    <!-- Zone questions -->
    <div id="quizZone">
        <?php if (empty($questions)): ?>
        <!-- Pas de questions dans la DB -->
        <div class="no-questions">
            <div class="icon">📝</div>
            <h3>Pas encore de questions pour ce cours</h3>
            <p>Le quiz de ce cours n'a pas encore été configuré par ton professeur.<br>
               Reviens plus tard ou retourne au tableau de bord.</p>
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="student/dashboard.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Tableau de bord
                </a>
                <a href="category.php" class="btn btn-secondary">
                    <i class="fas fa-book"></i> Autres cours
                </a>
            </div>
        </div>
        <?php else: ?>
        <?php foreach ($questions as $i => $q): ?>
        <div class="question-card <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>">
            <div class="q-number">Question <?= $i + 1 ?> / <?= count($questions) ?></div>
            <div class="q-text"><?= htmlspecialchars($q['text']) ?></div>
            <div class="options">
                <?php foreach ($q['options'] as $j => $opt): ?>
                <div class="option" onclick="selectOption(<?= $i ?>, <?= $j ?>)" data-q="<?= $i ?>" data-o="<?= $j ?>">
                    <div class="option-letter"><?= chr(65 + $j) ?></div>
                    <span><?= htmlspecialchars($opt) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($q['explanation'])): ?>
            <div class="explanation" id="expl-<?= $i ?>">
                💡 <?= htmlspecialchars($q['explanation']) ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Navigation -->
    <?php if (!empty($questions)): ?>
    <div class="quiz-nav" id="quizNav">
        <button class="btn btn-secondary" id="prevBtn" onclick="prevQ()" disabled>
            <i class="fas fa-arrow-left"></i> Précédent
        </button>
        <button class="btn btn-primary" id="nextBtn" onclick="nextQ()">
            Suivant <i class="fas fa-arrow-right"></i>
        </button>
    </div>
    <?php endif; ?>

    <!-- Résultat -->
    <div class="result-screen" id="resultScreen"></div>

</div><!-- /.quiz-wrap -->

<?php if (!empty($questions)): ?>
<script>
(function () {
    'use strict';

    const QUESTIONS     = <?= json_encode($questions) ?>;
    const QUIZ_ID       = <?= $quiz_id ?>;
    const COURSE_ID     = <?= $course_id ?>;
    const PASSING_SCORE = <?= $passing_score ?>;
    const TOTAL         = QUESTIONS.length;

    let current   = 0;
    let answers   = new Array(TOTAL).fill(null);
    let confirmed = new Array(TOTAL).fill(false); // question validée ?

    const prevBtn  = document.getElementById('prevBtn');
    const nextBtn  = document.getElementById('nextBtn');
    const progFill = document.getElementById('progFill');
    const progLabel= document.getElementById('progLabel');
    const progPct  = document.getElementById('progPct');

    // ── Sélectionner une option ───────────────────────
    window.selectOption = function (qIdx, oIdx) {
        if (confirmed[qIdx]) return; // déjà validée
        answers[qIdx] = oIdx;

        document.querySelectorAll(`[data-q="${qIdx}"]`).forEach((el, i) => {
            el.classList.toggle('selected', i === oIdx);
        });

        // Sur la dernière question, le bouton "Suivant" devient "Valider"
        updateButtons();
    };

    // ── Question précédente ───────────────────────────
    window.prevQ = function () {
        if (current > 0) showQuestion(current - 1);
    };

    // ── Question suivante / Soumettre ─────────────────
    window.nextQ = function () {
        if (answers[current] === null) {
            shakeMissingAnswer();
            return;
        }
        // Confirmer la réponse avec feedback visuel
        confirmAnswer(current);

        if (current < TOTAL - 1) {
            setTimeout(() => showQuestion(current + 1), 500);
        } else {
            setTimeout(submitQuiz, 700);
        }
    };

    // ── Feedback visuel après validation ──────────────
    function confirmAnswer(qIdx) {
        confirmed[qIdx] = true;
        const correct   = QUESTIONS[qIdx].correct_answer;
        const chosen    = answers[qIdx];

        document.querySelectorAll(`[data-q="${qIdx}"]`).forEach((el, i) => {
            el.classList.add('disabled');
            if (i === correct) el.classList.add('correct');
            else if (i === chosen && chosen !== correct) el.classList.add('wrong');
        });

        // Afficher explication si disponible
        const expl = document.getElementById('expl-' + qIdx);
        if (expl) expl.classList.add('show');
    }

    // ── Afficher une question ──────────────────────────
    function showQuestion(idx) {
        document.querySelectorAll('.question-card').forEach(c => c.classList.remove('active'));
        document.querySelector(`[data-index="${idx}"]`).classList.add('active');
        current = idx;
        updateProgress();
        updateButtons();
    }

    // ── Mettre à jour la barre de progression ─────────
    function updateProgress() {
        const answered = answers.filter(a => a !== null).length;
        const pct      = Math.round(((current + 1) / TOTAL) * 100);
        progFill.style.width  = pct + '%';
        progLabel.textContent = `Question ${current + 1} / ${TOTAL}`;
        progPct.textContent   = answered + ' répondu' + (answered > 1 ? 's' : '');
    }

    // ── Mettre à jour les boutons ──────────────────────
    function updateButtons() {
        prevBtn.disabled = current === 0;

        const isLast     = current === TOTAL - 1;
        const hasAnswer  = answers[current] !== null;

        nextBtn.innerHTML = isLast
            ? '<i class="fas fa-check"></i> Terminer'
            : 'Suivant <i class="fas fa-arrow-right"></i>';

        nextBtn.style.opacity = hasAnswer ? '1' : '0.6';
    }

    // ── Animation si on clique "Suivant" sans répondre ─
    function shakeMissingAnswer() {
        const card = document.querySelector('.question-card.active');
        card.style.animation = 'none';
        card.offsetHeight; // reflow
        card.style.animation = 'shake 0.4s ease';
        setTimeout(() => { card.style.animation = ''; }, 400);

        // Ajouter keyframe shake dynamiquement
        if (!document.getElementById('shake-style')) {
            const s = document.createElement('style');
            s.id = 'shake-style';
            s.textContent = '@keyframes shake { 0%,100%{transform:translateX(0)} 20%,60%{transform:translateX(-8px)} 40%,80%{transform:translateX(8px)} }';
            document.head.appendChild(s);
        }
    }

    // ── Soumettre le quiz ──────────────────────────────
    async function submitQuiz() {
        // Confirmer la dernière si pas encore fait
        if (!confirmed[TOTAL - 1] && answers[TOTAL - 1] !== null) {
            confirmAnswer(TOTAL - 1);
        }

        // Calculer le score
        let score = 0;
        QUESTIONS.forEach((q, i) => {
            if (answers[i] === q.correct_answer) score++;
        });

        const pct    = Math.round((score / TOTAL) * 100);
        const passed = score >= PASSING_SCORE || pct >= 70;

        // Cacher les questions et nav
        document.getElementById('quizZone').style.display = 'none';
        document.getElementById('quizNav').style.display  = 'none';
        document.getElementById('progWrap').style.display = 'none';

        // Appel API pour sauvegarder le quiz
        let apiData = {};
        try {
            const res = await fetch('/public/api/submit_quizz.php', {
                method:  'POST',
                headers: { 'Content-Type': 'application/json' },
                body:    JSON.stringify({ quiz_id: QUIZ_ID, course_id: COURSE_ID, score, total: TOTAL })
            });
            apiData = await res.json();
        } catch (e) {
            console.warn('API submit indisponible, affichage local');
        }

        // Appel API pièces d'or
        let coinsData = {};
        try {
            const fd = new FormData();
            fd.append('score', score);
            fd.append('max_score', TOTAL);
            fd.append('course_id', COURSE_ID);
            const res2 = await fetch('/public/api/award_points.php', { method: 'POST', body: fd });
            coinsData = await res2.json();
        } catch (e) {}
        apiData.coins_earned = coinsData.coins_earned || 0;
        apiData.total_coins  = coinsData.total_coins  || 0;
        apiData.bonuses      = coinsData.bonuses      || [];
        apiData.streak       = coinsData.streak       || 0;

        showResult(score, pct, passed, apiData);
    }

    // ── Afficher le résultat ───────────────────────────
    function showResult(score, pct, passed, data) {
        const screen = document.getElementById('resultScreen');

        const wrongAnswers = TOTAL - score;
        const xp           = data.exp_gained || (passed ? Math.round(pct / 10) * 5 : 0);
        const levelUp      = data.level_up || false;
        const newLevel     = data.new_level || '';
        const coinsEarned  = data.coins_earned || 0;
        const totalCoins   = data.total_coins  || 0;
        const streak       = data.streak || 0;
        const bonuses      = data.bonuses || [];

        screen.innerHTML = `
            <div class="result-emoji">${passed ? '🎉' : '💪'}</div>
            <h2>${passed ? 'Félicitations !' : 'Continue tes efforts !'}</h2>
            <p class="sub">${passed
                ? 'Tu as réussi ce quiz avec brio !'
                : 'Tu peux repasser le quiz pour améliorer ton score.'
            }</p>

            <div class="score-ring">
                <div class="score-num">${pct}%</div>
                <div class="score-lbl">${score}/${TOTAL}</div>
            </div>

            <div class="passed-badge ${passed ? 'ok' : 'fail'}">
                <i class="fas ${passed ? 'fa-check-circle' : 'fa-times-circle'}"></i>
                ${passed ? 'Quiz réussi !' : 'Score insuffisant'}
            </div>

            <div class="result-details">
                <div class="rdet">
                    <div class="val" style="color:#10B981;">${score}</div>
                    <div class="lbl">✅ Bonnes rép.</div>
                </div>
                <div class="rdet">
                    <div class="val" style="color:#EF4444;">${wrongAnswers}</div>
                    <div class="lbl">❌ Mauvaises</div>
                </div>
                <div class="rdet">
                    <div class="val" style="color:#667eea;">${PASSING_SCORE}/${TOTAL}</div>
                    <div class="lbl">🎯 Seuil réussite</div>
                </div>
            </div>

            ${coinsEarned > 0 ? `
            <div class="xp-box" style="background:linear-gradient(135deg,#92400E,#d97706);border:none;">
                <div class="xp-num">🪙 +${coinsEarned} pièces gagnées !</div>
                <div class="xp-lbl">Total : ${totalCoins} pièces · ${streak > 1 ? '🔥 Série de '+streak : ''}</div>
                ${bonuses.filter(b=>b.reason!=='quiz_passed').map(b=>`<div style="font-size:0.82rem;margin-top:4px;opacity:.9">${b.desc}</div>`).join('')}
                <div style="font-size:0.8rem;margin-top:8px;opacity:.75">Ces pièces sont convertibles en argent réel dans votre espace</div>
            </div>` : ''}

            ${xp > 0 ? `
            <div class="xp-box">
                <div class="xp-num">+${xp} XP</div>
                <div class="xp-lbl">Points d'expérience gagnés</div>
                ${levelUp ? `<div style="margin-top:8px;color:#10B981;font-weight:700;">🎊 Niveau ${newLevel} atteint !</div>` : ''}
            </div>` : ''}

            <div class="result-actions">
                <a href="/public/student/dashboard.php" class="btn-dashboard">
                    <i class="fas fa-home"></i> Tableau de bord
                </a>
                ${!passed ? `
                <a href="/public/quiz.php?course_id=${COURSE_ID}" class="btn-retry">
                    <i class="fas fa-redo"></i> Réessayer
                </a>` : `
                <a href="/public/course.php?id=${COURSE_ID}" class="btn-courses">
                    <i class="fas fa-headphones"></i> Réécouter
                </a>`}
                <a href="/public/category.php" class="btn-courses">
                    <i class="fas fa-book"></i> Autres cours
                </a>
            </div>
        `;

        screen.classList.add('show');
    }

    // Init
    updateProgress();
    updateButtons();
})();
</script>
<?php endif; ?>

</body>
</html>