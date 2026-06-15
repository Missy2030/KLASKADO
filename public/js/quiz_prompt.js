/**
 * WaveTalk Édu — Quiz Obligatoire après écoute
 * Fichier : /public/js/quiz_prompt.js
 *
 * Logique :
 * - Quand un cours se termine, on propose un quiz
 * - L'élève peut refuser jusqu'à 3 fois
 * - Au 4ème appel, le quiz est obligatoire (pas de bouton "non merci")
 * - Les refus sont stockés en localStorage par course_id
 */

(function () {
    'use strict';

    const MAX_REFUSALS = 3;

    /* =============================================
       CLÉS LOCALSTORAGE
    ============================================= */
    function refusalKey(courseId) {
        return 'wt_quiz_refusals_' + courseId;
    }

    function getRefusals(courseId) {
        return parseInt(localStorage.getItem(refusalKey(courseId)) || '0', 10);
    }

    function incrementRefusals(courseId) {
        const current = getRefusals(courseId);
        localStorage.setItem(refusalKey(courseId), current + 1);
        return current + 1;
    }

    function resetRefusals(courseId) {
        localStorage.removeItem(refusalKey(courseId));
    }

    /* =============================================
       AFFICHER LE POPUP
    ============================================= */
    function showQuizPrompt(courseId, courseTitle, subject, quizUrl) {
        const refusals = getRefusals(courseId);
        const isMandatory = refusals >= MAX_REFUSALS;

        // Supprimer ancienne modale si elle existe
        const existing = document.getElementById('wt-quiz-modal');
        if (existing) existing.remove();

        const modal = document.createElement('div');
        modal.id = 'wt-quiz-modal';
        modal.style.cssText = `
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.6);
            display: flex; align-items: center; justify-content: center;
            z-index: 99999;
            padding: 20px;
            animation: wtFadeIn 0.3s ease;
        `;

        // Textes dynamiques selon le nombre de refus
        let headerColor = '#5B8DBE';
        let headerEmoji = '🎯';
        let headerTitle = 'Quiz disponible !';
        let bodyText = '';
        let refuseBtn = '';

        if (isMandatory) {
            headerColor = '#EF4444';
            headerEmoji = '🔒';
            headerTitle = 'Quiz obligatoire !';
            bodyText = `
                <p style="color:#374151;font-size:1rem;line-height:1.6;margin-bottom:8px;">
                    Tu as déjà refusé <strong>${MAX_REFUSALS} fois</strong> de passer le quiz.
                </p>
                <p style="color:#374151;font-size:1rem;line-height:1.6;">
                    Pour valider ta progression en <strong>${subject}</strong>, tu dois maintenant passer le quiz sur <strong>« ${courseTitle} »</strong>.
                </p>
            `;
            refuseBtn = ''; // Pas de bouton refus
        } else {
            const remaining = MAX_REFUSALS - refusals;
            const encourageMsg = refusals === 0
                ? 'C\'est le meilleur moment pour tester tes connaissances !'
                : `Il te reste <strong>${remaining} refus</strong> avant que le quiz devienne obligatoire.`;

            bodyText = `
                <p style="color:#374151;font-size:1rem;line-height:1.6;margin-bottom:10px;">
                    Tu viens de terminer <strong>« ${courseTitle} »</strong> en <strong>${subject}</strong>.
                </p>
                <p style="color:#6B7280;font-size:0.95rem;line-height:1.6;">
                    ${encourageMsg}
                </p>
            `;
            refuseBtn = `
                <button id="wt-quiz-refuse" style="
                    background: transparent;
                    color: #9CA3AF;
                    border: 1px solid #E5E7EB;
                    padding: 12px 22px;
                    border-radius: 10px;
                    font-size: 0.92rem;
                    font-weight: 500;
                    cursor: pointer;
                    transition: all 0.2s;
                ">Non merci (${refusals + 1}/${MAX_REFUSALS})</button>
            `;
        }

        // Barre de "pression" visuelle
        const pressureWidth = Math.min(100, (refusals / MAX_REFUSALS) * 100);
        const pressureColor = refusals === 0 ? '#10B981' : refusals < MAX_REFUSALS ? '#F59E0B' : '#EF4444';

        modal.innerHTML = `
            <style>
                @keyframes wtFadeIn { from { opacity: 0; } to { opacity: 1; } }
                @keyframes wtSlideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
                #wt-quiz-modal-box { animation: wtSlideUp 0.3s ease; }
                #wt-quiz-accept:hover { opacity: 0.88; transform: translateY(-2px); }
                #wt-quiz-refuse:hover { background: #F3F4F6 !important; color: #374151 !important; }
                #wt-quiz-close:hover { background: rgba(255,255,255,0.2); }
            </style>

            <div id="wt-quiz-modal-box" style="
                background: white;
                border-radius: 20px;
                max-width: 480px;
                width: 100%;
                overflow: hidden;
                box-shadow: 0 25px 60px rgba(0,0,0,0.25);
            ">
                <!-- Header coloré -->
                <div style="
                    background: ${headerColor};
                    padding: 25px 28px 20px;
                    position: relative;
                ">
                    ${!isMandatory ? `<button id="wt-quiz-close" style="
                        position: absolute; top: 14px; right: 14px;
                        background: rgba(255,255,255,0.15);
                        border: none; color: white; cursor: pointer;
                        width: 28px; height: 28px; border-radius: 50%;
                        font-size: 1rem; display: flex; align-items: center; justify-content: center;
                        transition: background 0.2s;
                    ">×</button>` : ''}

                    <div style="font-size: 2.8rem; margin-bottom: 10px;">${headerEmoji}</div>
                    <h3 style="color: white; font-size: 1.3rem; margin: 0; font-weight: 700;">
                        ${headerTitle}
                    </h3>
                    <p style="color: rgba(255,255,255,0.85); font-size: 0.9rem; margin: 6px 0 0;">
                        ${subject}
                    </p>
                </div>

                <!-- Barre de pression -->
                <div style="height: 5px; background: #F3F4F6;">
                    <div style="
                        height: 100%;
                        width: ${pressureWidth}%;
                        background: ${pressureColor};
                        transition: width 0.5s ease;
                    "></div>
                </div>

                <!-- Corps -->
                <div style="padding: 24px 28px;">
                    ${bodyText}

                    <!-- Avantages du quiz -->
                    <div style="
                        background: rgba(91,141,190,0.08);
                        border-radius: 12px;
                        padding: 14px 16px;
                        margin: 16px 0;
                        display: flex;
                        flex-direction: column;
                        gap: 8px;
                    ">
                        <div style="display:flex;align-items:center;gap:10px;color:#374151;font-size:0.88rem;">
                            <span style="font-size:1.1rem;">⭐</span> Gagne des points et débloques des badges
                        </div>
                        <div style="display:flex;align-items:center;gap:10px;color:#374151;font-size:0.88rem;">
                            <span style="font-size:1.1rem;">📊</span> Évalue ta compréhension du cours
                        </div>
                        <div style="display:flex;align-items:center;gap:10px;color:#374151;font-size:0.88rem;">
                            <span style="font-size:1.1rem;">🏆</span> Obtiens ton certificat de réussite
                        </div>
                    </div>
                </div>

                <!-- Footer boutons -->
                <div style="
                    padding: 0 28px 24px;
                    display: flex;
                    gap: 12px;
                    justify-content: ${isMandatory ? 'center' : 'space-between'};
                    align-items: center;
                ">
                    ${refuseBtn}
                    <a id="wt-quiz-accept" href="${quizUrl}" style="
                        background: ${headerColor};
                        color: white;
                        padding: 12px 28px;
                        border-radius: 10px;
                        font-size: 0.98rem;
                        font-weight: 700;
                        text-decoration: none;
                        display: inline-flex;
                        align-items: center;
                        gap: 8px;
                        transition: all 0.2s;
                        box-shadow: 0 4px 12px rgba(91,141,190,0.3);
                        ${isMandatory ? 'min-width: 200px; justify-content: center;' : ''}
                    ">
                        <span>🚀</span> Passer le quiz
                    </a>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        // Bouton refuser
        const refuseBtn2 = document.getElementById('wt-quiz-refuse');
        if (refuseBtn2) {
            refuseBtn2.addEventListener('click', function () {
                const newCount = incrementRefusals(courseId);
                closeModal();

                if (newCount >= MAX_REFUSALS) {
                    // Avertissement : prochain = obligatoire
                    setTimeout(() => showToast(
                        '⚠️ Le quiz sera obligatoire la prochaine fois !',
                        '#F59E0B'
                    ), 300);
                }
            });
        }

        // Bouton fermer (×)
        const closeBtn = document.getElementById('wt-quiz-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                incrementRefusals(courseId);
                closeModal();
            });
        }

        // Fermer en cliquant sur le fond (seulement si non obligatoire)
        if (!isMandatory) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    incrementRefusals(courseId);
                    closeModal();
                }
            });
        }

        // Marquer refus réinitialisés si l'élève accepte
        document.getElementById('wt-quiz-accept')?.addEventListener('click', function () {
            resetRefusals(courseId);
        });
    }

    /* =============================================
       FERMER LA MODALE
    ============================================= */
    function closeModal() {
        const modal = document.getElementById('wt-quiz-modal');
        if (modal) {
            modal.style.opacity = '0';
            modal.style.transition = 'opacity 0.2s';
            setTimeout(() => modal.remove(), 200);
        }
    }

    /* =============================================
       TOAST NOTIFICATION
    ============================================= */
    function showToast(message, color) {
        const toast = document.createElement('div');
        toast.style.cssText = `
            position: fixed;
            bottom: 30px; left: 50%;
            transform: translateX(-50%);
            background: ${color};
            color: white;
            padding: 14px 24px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            z-index: 99999;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            animation: wtSlideUp 0.3s ease;
            white-space: nowrap;
        `;
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.3s';
            setTimeout(() => toast.remove(), 300);
        }, 3500);
    }

    /* =============================================
       API PUBLIQUE
    ============================================= */

    /**
     * Appeler cette fonction quand un cours se termine.
     *
     * @param {object} options
     * @param {number}  options.courseId    - ID du cours
     * @param {string}  options.courseTitle - Titre du cours
     * @param {string}  options.subject     - Matière (ex: "Mathématiques")
     * @param {string}  options.quizUrl     - URL du quiz (ex: "quiz.php?course_id=5")
     * @param {number}  [options.delay=1500] - Délai avant d'afficher le popup (ms)
     */
    window.WTQuizPrompt = {
        show: function (options) {
            const delay = options.delay !== undefined ? options.delay : 1500;
            setTimeout(function () {
                showQuizPrompt(
                    options.courseId,
                    options.courseTitle,
                    options.subject,
                    options.quizUrl
                );
            }, delay);
        },

        getRefusals: getRefusals,
        reset: resetRefusals
    };

})();