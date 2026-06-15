/**
 * SYSTÈME DE QUIZ AUTOMATIQUE - WAVETALK ÉDU
 * ============================================
 * - Popup quiz après écoute complète
 * - Système de refus (3 max)
 * - Quiz forcé après 3 refus
 * - Attribution de points/badges
 * - Blocage accès autres cours si quiz forcé
 */

// ============================================================
// VARIABLES GLOBALES
// ============================================================
let quizRefusalCount = 0;
let isQuizForced = false;
let courseCompleted = false;

// ============================================================
// VÉRIFIER SI QUIZ FORCÉ AU CHARGEMENT
// ============================================================
async function checkForcedQuiz() {
    try {
        const response = await fetch('/public/api/check_forced_quiz.php');
        const data = await response.json();
        
        if (data.forced_quiz) {
            isQuizForced = true;
            quizRefusalCount = data.refusal_count || 0;
            
            // Bloquer l'accès si on n'est pas sur une page de quiz
            if (!window.location.href.includes('quiz') && !window.location.href.includes('course.php')) {
                showForcedQuizMessage();
            }
        }
    } catch (error) {
        console.error('Erreur vérification quiz forcé:', error);
    }
}

// ============================================================
// POPUP QUIZ APRÈS ÉCOUTE COMPLÈTE
// ============================================================
function showQuizPrompt(courseId, courseTitle, subject) {
    // Ne rien faire si le popup existe déjà
    if (document.getElementById('quiz-prompt-overlay')) {
        return;
    }
    
    const forcedMode = quizRefusalCount >= 3;
    
    const overlay = document.createElement('div');
    overlay.id = 'quiz-prompt-overlay';
    overlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.85);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
        animation: fadeIn 0.3s;
    `;
    
    const popup = document.createElement('div');
    popup.style.cssText = `
        background: white;
        padding: 40px;
        border-radius: 24px;
        max-width: 550px;
        width: 90%;
        text-align: center;
        animation: scaleIn 0.5s;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    `;
    
    const iconEmoji = forcedMode ? '⚠️' : '🎯';
    const titleText = forcedMode ? 'Quiz Obligatoire !' : 'Bravo ! Cours terminé 🎉';
    const descriptionText = forcedMode 
        ? `Tu as refusé ${quizRefusalCount} fois de faire un quiz. Cette fois, c'est obligatoire pour continuer !`
        : `Tu veux tester tes connaissances en ${subject} ?`;
    
    popup.innerHTML = `
        <div style="font-size: 5rem; margin-bottom: 20px;">${iconEmoji}</div>
        <h2 style="color: #1E293B; margin-bottom: 15px; font-size: 2rem; font-weight: 700;">
            ${titleText}
        </h2>
        <p style="color: #64748B; font-size: 1.1rem; margin-bottom: 10px; line-height: 1.6;">
            ${descriptionText}
        </p>
        ${!forcedMode ? `
            <p style="color: #3B82F6; font-size: 0.9rem; margin-bottom: 30px; font-weight: 600;">
                📊 Refus restants : ${3 - quizRefusalCount}/3
            </p>
        ` : `
            <p style="color: #EF4444; font-size: 1rem; margin-bottom: 30px; font-weight: 600;">
                🔒 Tu ne peux plus refuser
            </p>
        `}
        
        <div style="background: linear-gradient(135deg, #DBEAFE 0%, #D1FAE5 100%); 
                    padding: 20px; border-radius: 16px; margin-bottom: 30px;">
            <div style="display: flex; justify-content: space-around; text-align: center;">
                <div>
                    <div style="font-size: 2rem; font-weight: 700; color: #3B82F6;">+50</div>
                    <div style="font-size: 0.85rem; color: #64748B;">Points XP</div>
                </div>
                <div>
                    <div style="font-size: 2rem; font-weight: 700; color: #10B981;">🏆</div>
                    <div style="font-size: 0.85rem; color: #64748B;">Badges</div>
                </div>
                <div>
                    <div style="font-size: 2rem; font-weight: 700; color: #F59E0B;">📜</div>
                    <div style="font-size: 0.85rem; color: #64748B;">Certificat</div>
                </div>
            </div>
        </div>
        
        <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
            <button id="start-quiz-btn" 
                    style="background: linear-gradient(135deg, #3B82F6 0%, #10B981 100%);
                           color: white; padding: 16px 40px; border-radius: 50px;
                           border: none; cursor: pointer; font-weight: 700;
                           font-size: 1.1rem; transition: all 0.3s;
                           box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);">
                🎯 Commencer le quiz !
            </button>
            ${!forcedMode ? `
                <button id="refuse-quiz-btn"
                        style="background: #F1F5F9; color: #64748B; padding: 16px 40px;
                               border-radius: 50px; border: none; cursor: pointer;
                               font-weight: 600; font-size: 1.1rem; transition: all 0.3s;">
                    Plus tard
                </button>
            ` : ''}
        </div>
        
        ${!forcedMode ? `
            <p style="color: #94A3B8; font-size: 0.85rem; margin-top: 20px;">
                💡 Astuce : Faire le quiz maintenant te permet de mieux retenir !
            </p>
        ` : ''}
    `;
    
    overlay.appendChild(popup);
    document.body.appendChild(overlay);
    
    // Événement : Commencer le quiz
    document.getElementById('start-quiz-btn').addEventListener('click', () => {
        overlay.remove();
        window.location.href = `/public/quiz.php?course_id=${courseId}`;
    });
    
    // Événement : Refuser le quiz (si pas forcé)
    if (!forcedMode) {
        document.getElementById('refuse-quiz-btn').addEventListener('click', async () => {
            quizRefusalCount++;
            
            // Enregistrer le refus dans la base
            await recordQuizRefusal(courseId);
            
            overlay.remove();
            
            // Si c'était le 3ème refus
            if (quizRefusalCount >= 3) {
                setTimeout(() => {
                    showFinalWarning();
                }, 500);
            }
        });
    }
    
    // Empêcher la fermeture en cliquant à l'extérieur si forcé
    if (!forcedMode) {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.remove();
            }
        });
    }
}

// ============================================================
// MESSAGE D'AVERTISSEMENT FINAL (3ème refus)
// ============================================================
function showFinalWarning() {
    const overlay = document.createElement('div');
    overlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(239, 68, 68, 0.95);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10001;
        animation: fadeIn 0.3s;
    `;
    
    overlay.innerHTML = `
        <div style="background: white; padding: 50px; border-radius: 24px; 
                    max-width: 500px; text-align: center; animation: shakeWarning 0.5s;">
            <div style="font-size: 6rem; margin-bottom: 20px;">⚠️</div>
            <h2 style="color: #DC2626; margin-bottom: 20px; font-size: 2.2rem; font-weight: 800;">
                Attention !
            </h2>
            <p style="color: #1E293B; font-size: 1.2rem; margin-bottom: 30px; line-height: 1.6;">
                Tu as refusé <strong>3 fois</strong> de faire un quiz.<br>
                <br>
                À partir de maintenant, tu <strong>devras</strong> faire un quiz 
                avant d'accéder à d'autres cours !
            </p>
            <button onclick="this.parentElement.parentElement.remove()"
                    style="background: #DC2626; color: white; padding: 16px 40px;
                           border-radius: 50px; border: none; cursor: pointer;
                           font-weight: 700; font-size: 1.1rem;">
                J'ai compris
            </button>
        </div>
    `;
    
    document.body.appendChild(overlay);
    
    setTimeout(() => {
        overlay.remove();
    }, 5000);
}

// ============================================================
// MESSAGE DE BLOCAGE (si quiz forcé et essaie d'accéder à autre cours)
// ============================================================
function showForcedQuizMessage() {
    const overlay = document.createElement('div');
    overlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10002;
    `;
    
    overlay.innerHTML = `
        <div style="background: white; padding: 50px; border-radius: 24px; 
                    max-width: 500px; text-align: center;">
            <div style="font-size: 6rem; margin-bottom: 20px;">🔒</div>
            <h2 style="color: #DC2626; margin-bottom: 20px; font-size: 2rem; font-weight: 800;">
                Accès Bloqué
            </h2>
            <p style="color: #1E293B; font-size: 1.1rem; margin-bottom: 30px; line-height: 1.6;">
                Tu dois d'abord faire un <strong>quiz</strong> avant de continuer !
            </p>
            <button onclick="window.location.href='/public/student/dashboard.php'"
                    style="background: linear-gradient(135deg, #3B82F6 0%, #10B981 100%);
                           color: white; padding: 16px 40px; border-radius: 50px;
                           border: none; cursor: pointer; font-weight: 700; font-size: 1.1rem;">
                Aller faire un quiz
            </button>
        </div>
    `;
    
    document.body.appendChild(overlay);
}

// ============================================================
// ENREGISTRER LE REFUS DE QUIZ
// ============================================================
async function recordQuizRefusal(courseId) {
    try {
        const response = await fetch('/public/api/record_quiz_refusal.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                course_id: courseId,
                refusal_count: quizRefusalCount
            })
        });
        
        const data = await response.json();
        if (data.forced_quiz) {
            isQuizForced = true;
        }
    } catch (error) {
        console.error('Erreur enregistrement refus:', error);
    }
}

// ============================================================
// ATTRIBUTION DE POINTS/BADGES APRÈS COURS
// ============================================================
async function awardPointsForCompletion(courseId) {
    try {
        const response = await fetch('/public/api/award_completion_points.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                course_id: courseId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Afficher les points gagnés
            showPointsEarned(data.points_earned, data.badges_unlocked);
        }
    } catch (error) {
        console.error('Erreur attribution points:', error);
    }
}

// ============================================================
// AFFICHER LES POINTS GAGNÉS
// ============================================================
function showPointsEarned(points, badges) {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 100px;
        right: 20px;
        background: linear-gradient(135deg, #10B981 0%, #3B82F6 100%);
        color: white;
        padding: 25px 30px;
        border-radius: 16px;
        box-shadow: 0 20px 40px rgba(16, 185, 129, 0.4);
        z-index: 9999;
        animation: slideInRight 0.5s ease-out;
        max-width: 350px;
    `;
    
    notification.innerHTML = `
        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
            <div style="font-size: 3rem;">🎉</div>
            <div>
                <div style="font-weight: 700; font-size: 1.3rem;">Bravo !</div>
                <div style="font-size: 0.9rem; opacity: 0.9;">Cours terminé</div>
            </div>
        </div>
        <div style="background: rgba(255, 255, 255, 0.2); padding: 15px; border-radius: 12px;">
            <div style="font-size: 2rem; font-weight: 800; margin-bottom: 5px;">
                +${points} XP
            </div>
            ${badges && badges.length > 0 ? `
                <div style="margin-top: 10px; display: flex; gap: 10px; flex-wrap: wrap;">
                    ${badges.map(badge => `
                        <div style="background: white; color: #10B981; padding: 5px 12px; 
                                    border-radius: 20px; font-size: 0.85rem; font-weight: 600;">
                            ${badge.icon} ${badge.name}
                        </div>
                    `).join('')}
                </div>
            ` : ''}
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.5s ease-in';
        setTimeout(() => notification.remove(), 500);
    }, 5000);
}

// ============================================================
// ANIMATIONS CSS
// ============================================================
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    @keyframes scaleIn {
        from { transform: scale(0.8); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    
    @keyframes slideInRight {
        from { transform: translateX(400px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(400px); opacity: 0; }
    }
    
    @keyframes shakeWarning {
        0%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-10px); }
        20%, 40%, 60%, 80% { transform: translateX(10px); }
    }
    
    #start-quiz-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 15px 30px rgba(59, 130, 246, 0.4);
    }
    
    #refuse-quiz-btn:hover {
        background: #E2E8F0;
    }
`;
document.head.appendChild(style);

// ============================================================
// INITIALISATION
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    checkForcedQuiz();
});

// ============================================================
// EXPORT POUR UTILISATION DANS course.php
// ============================================================
window.WaveTalkQuiz = {
    showQuizPrompt,
    awardPointsForCompletion,
    checkForcedQuiz
};
