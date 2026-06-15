/**
 * GESTIONNAIRE DE THÈME SIMPLE ET EFFICACE
 */

(function() {
    'use strict';
    
    // Récupérer le thème sauvegardé ou utiliser 'light'
    let currentTheme = localStorage.getItem('theme') || 'light';
    
    // Appliquer le thème immédiatement
    document.documentElement.setAttribute('data-theme', currentTheme);
    
    // Créer le bouton toggle dès que possible
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', createToggleButton);
    } else {
        createToggleButton();
    }
    
    function createToggleButton() {
        // Ne créer qu'une seule fois
        if (document.getElementById('theme-toggle-btn')) return;
        
        const button = document.createElement('button');
        button.id = 'theme-toggle-btn';
        button.className = 'theme-toggle';
        button.setAttribute('aria-label', 'Changer de thème');
        button.innerHTML = `<span class="theme-toggle-icon">${currentTheme === 'dark' ? '☀️' : '🌙'}</span>`;
        
        button.onclick = toggleTheme;
        
        document.body.appendChild(button);
        
        console.log('✅ Bouton thème créé ! Thème actuel:', currentTheme);
    }
    
    function toggleTheme() {
        currentTheme = currentTheme === 'light' ? 'dark' : 'light';
        
        console.log('🔄 Changement de thème vers:', currentTheme);
        
        // Appliquer le thème
        document.documentElement.setAttribute('data-theme', currentTheme);
        
        // Sauvegarder
        localStorage.setItem('theme', currentTheme);
        
        // Mettre à jour l'icône
        const icon = document.querySelector('.theme-toggle-icon');
        if (icon) {
            icon.textContent = currentTheme === 'dark' ? '☀️' : '🌙';
        }
        
        // Animation de transition
        document.body.style.transition = 'none';
        setTimeout(() => {
            document.body.style.transition = '';
        }, 10);
    }
    
    // Exposer globalement
    window.toggleTheme = toggleTheme;
    
    console.log('✅ Gestionnaire de thème chargé');
})();