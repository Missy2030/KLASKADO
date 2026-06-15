// ============================================
// MODE SOMBRE/CLAIR - JAVASCRIPT
// À ajouter dans public/js/dark-mode.js
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    // Créer le bouton de toggle
    createThemeToggle();
    
    // Charger le thème sauvegardé
    loadSavedTheme();
    
    // Écouter les changements
    setupThemeListeners();
});

// Créer le bouton de toggle
function createThemeToggle() {
    const toggle = document.createElement('div');
    toggle.className = 'theme-toggle';
    toggle.innerHTML = `
        <span class="theme-toggle-icon">🌙</span>
        <span class="theme-toggle-text">Mode sombre</span>
    `;
    toggle.onclick = toggleTheme;
    document.body.appendChild(toggle);
}

// Charger le thème sauvegardé
function loadSavedTheme() {
    // Vérifier localStorage d'abord
    const savedTheme = localStorage.getItem('theme');
    
    if (savedTheme) {
        applyTheme(savedTheme);
    } else {
        // Charger depuis la base de données
        fetch('/public/api/get_user_preferences.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.theme) {
                    applyTheme(data.theme);
                }
            })
            .catch(error => {
                console.log('Thème par défaut appliqué');
            });
    }
}

// Appliquer un thème
function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('theme', theme);
    updateToggleButton(theme);
}

// Mettre à jour le bouton
function updateToggleButton(theme) {
    const icon = document.querySelector('.theme-toggle-icon');
    const text = document.querySelector('.theme-toggle-text');
    
    if (theme === 'dark') {
        icon.textContent = '☀️';
        text.textContent = 'Mode clair';
    } else {
        icon.textContent = '🌙';
        text.textContent = 'Mode sombre';
    }
}

// Basculer entre les thèmes
function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    
    applyTheme(newTheme);
    
    // Sauvegarder dans la base de données
    saveThemePreference(newTheme);
}

// Sauvegarder la préférence en base de données
function saveThemePreference(theme) {
    fetch('/public/api/save_user_preferences.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ theme: theme })
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            console.error('Erreur de sauvegarde du thème');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
    });
}

// Détecter la préférence système
function setupThemeListeners() {
    // Détecter si l'utilisateur préfère le mode sombre au niveau système
    const darkModeMediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    
    darkModeMediaQuery.addEventListener('change', (e) => {
        if (!localStorage.getItem('theme')) {
            applyTheme(e.matches ? 'dark' : 'light');
        }
    });
}

// Fonction utile pour forcer un thème depuis n'importe où
window.setTheme = function(theme) {
    if (theme === 'light' || theme === 'dark') {
        applyTheme(theme);
        saveThemePreference(theme);
    }
};