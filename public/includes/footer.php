<!-- Footer Section -->
<footer class="klaskado-footer">
    <div class="footer-container">
        <div class="footer-grid">
            <!-- Colonne 1: Branding -->
            <div class="footer-brand">
                <div class="footer-logo">
                    <div class="logo-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <span>KLASKADO</span>
                </div>
                <p class="brand-description">
                    La plateforme éducative nouvelle génération pour les élèves du Bénin. 
                    Apprenez autrement, réussissez vos examens.
                </p>
                <div class="social-links">
                    <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>

            <!-- Colonne 2: Navigation -->
            <div class="footer-section">
                <h4>Navigation</h4>
                <ul>
                    <li><a href="#features"><i class="fas fa-chevron-right"></i> Fonctionnalités</a></li>
                    <li><a href="#courses"><i class="fas fa-chevron-right"></i> Cours</a></li>
                    <li><a href="#pricing"><i class="fas fa-chevron-right"></i> Tarifs</a></li>
                    <li><a href="category.php"><i class="fas fa-chevron-right"></i> Catalogue</a></li>
                    <li><a href="blog.php"><i class="fas fa-chevron-right"></i> Blog</a></li>
                </ul>
            </div>

            <!-- Colonne 3: Support -->
            <div class="footer-section">
                <h4>Support</h4>
                <ul>
                    <li><a href="faq.php"><i class="fas fa-chevron-right"></i> FAQ</a></li>
                    <li><a href="contact.php"><i class="fas fa-chevron-right"></i> Contact</a></li>
                    <li><a href="aide.php"><i class="fas fa-chevron-right"></i> Centre d'aide</a></li>
                    <li><a href="tutoriels.php"><i class="fas fa-chevron-right"></i> Tutoriels</a></li>
                </ul>
            </div>

            <!-- Colonne 4: Légal & Contact -->
            <div class="footer-section">
                <h4>Légal</h4>
                <ul>
                    <li><a href="cgu.php"><i class="fas fa-chevron-right"></i> CGU</a></li>
                    <li><a href="confidentialite.php"><i class="fas fa-chevron-right"></i> Confidentialité</a></li>
                    <li><a href="mentions-legales.php"><i class="fas fa-chevron-right"></i> Mentions légales</a></li>
                </ul>
                <div class="contact-info">
                    <p><i class="fas fa-envelope"></i> contact@klaskado.com</p>
                    <p><i class="fas fa-phone"></i> +229 97 00 00 00</p>
                    <p><i class="fas fa-map-marker-alt"></i> Cotonou, Bénin</p>
                </div>
            </div>
        </div>

        <!-- Newsletter -->
        <div class="newsletter-section">
            <div class="newsletter-content">
                <h4>📧 Restez informé</h4>
                <p>Recevez nos actualités et nouveaux cours directement dans votre boîte mail</p>
            </div>
            <form class="newsletter-form" action="newsletter.php" method="POST">
                <input type="email" name="email" placeholder="Votre adresse email" required>
                <button type="submit"><i class="fas fa-paper-plane"></i> S'abonner</button>
            </form>
        </div>

        <!-- Copyright -->
        <div class="footer-bottom">
            <div class="copyright">
                <p>&copy; <?php echo date('Y'); ?> KLASKADO. Tous droits réservés.</p>
            </div>
            <div class="footer-badges">
                <span class="badge"><i class="fas fa-shield-alt"></i> Paiement sécurisé</span>
                <span class="badge"><i class="fas fa-lock"></i> Données protégées</span>
            </div>
        </div>
    </div>
</footer>

<style>
.klaskado-footer {
    margin-top: 60px;
    padding: 60px 0 0;
    position: relative;
    overflow: hidden;
    background: #0F172A; /* Fond sombre fixe pour tous les thèmes */
}

[data-theme="dark"] .klaskado-footer {
    background: #0A0A0F;
}

.klaskado-footer::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #7C3AED, #F59E0B, #7C3AED);
}

.footer-container {
    max-width: 1300px;
    margin: 0 auto;
    padding: 0 40px;
}

/* Grid layout */
.footer-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr 1.2fr;
    gap: 40px;
    margin-bottom: 50px;
}

/* Brand column */
.footer-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.logo-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #7C3AED, #A78BFA);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    color: white;
}

.footer-logo span {
    font-size: 1.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, #7C3AED, #A78BFA);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.brand-description {
    color: #94A3B8; /* Gris clair lisible sur fond sombre */
    line-height: 1.7;
    margin-bottom: 25px;
    font-size: 0.9rem;
}

/* Social links */
.social-links {
    display: flex;
    gap: 12px;
}

.social-link {
    width: 38px;
    height: 38px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    text-decoration: none;
    transition: all 0.3s ease;
}

.social-link:hover {
    background: #7C3AED;
    transform: translateY(-3px);
}

/* Footer sections */
.footer-section h4 {
    font-size: 1rem;
    font-weight: 700;
    margin-bottom: 20px;
    position: relative;
    display: inline-block;
    color: #FFFFFF; /* Blanc pur pour les titres */
}

.footer-section h4::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 30px;
    height: 2px;
    background: #7C3AED;
}

.footer-section ul {
    list-style: none;
}

.footer-section ul li {
    margin-bottom: 12px;
}

.footer-section ul li a {
    color: #94A3B8; /* Gris clair lisible */
    text-decoration: none;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.footer-section ul li a i {
    font-size: 0.7rem;
    opacity: 0;
    transition: all 0.3s ease;
    color: #7C3AED;
}

.footer-section ul li a:hover {
    color: #A78BFA; /* Violet clair au survol */
    transform: translateX(5px);
}

.footer-section ul li a:hover i {
    opacity: 1;
}

/* Contact info */
.contact-info {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.contact-info p {
    color: #94A3B8; /* Gris clair lisible */
    font-size: 0.85rem;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.contact-info p i {
    width: 25px;
    color: #A78BFA;
}

/* Newsletter */
.newsletter-section {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 20px;
    padding: 30px 35px;
    margin-bottom: 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.newsletter-content h4 {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 5px;
    color: #FFFFFF;
}

.newsletter-content p {
    color: #94A3B8;
    font-size: 0.85rem;
}

.newsletter-form {
    display: flex;
    gap: 10px;
}

.newsletter-form input {
    padding: 12px 18px;
    border-radius: 12px;
    border: none;
    background: rgba(255, 255, 255, 0.1);
    color: #FFFFFF;
    width: 260px;
    font-size: 0.9rem;
    outline: none;
    transition: all 0.3s ease;
}

.newsletter-form input::placeholder {
    color: #64748B;
}

.newsletter-form input:focus {
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid #7C3AED;
}

.newsletter-form button {
    padding: 12px 24px;
    border-radius: 12px;
    border: none;
    background: linear-gradient(135deg, #7C3AED, #A78BFA);
    color: white;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}

.newsletter-form button:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(124, 58, 237, 0.4);
}

/* Footer bottom */
.footer-bottom {
    padding: 25px 0;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.copyright p {
    color: #64748B;
    font-size: 0.85rem;
}

.footer-badges {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.badge {
    color: #94A3B8;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

.badge i {
    color: #A78BFA;
}

/* Responsive */
@media (max-width: 1024px) {
    .footer-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .footer-container {
        padding: 0 30px;
    }
}

@media (max-width: 768px) {
    .footer-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    .newsletter-section {
        flex-direction: column;
        text-align: center;
        padding: 25px;
    }
    .footer-bottom {
        flex-direction: column;
        text-align: center;
    }
    .footer-container {
        padding: 0 20px;
    }
}

@media (max-width: 550px) {
    .newsletter-form {
        flex-direction: column;
        width: 100%;
    }
    .newsletter-form input {
        width: 100%;
    }
    .footer-badges {
        justify-content: center;
    }
}
 </style>



<script>
// Animations au scroll — IntersectionObserver avec fallback
(function(){
    var reveals = document.querySelectorAll('.wt-reveal');
    if (!reveals.length) return;
    
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function(entries){
            entries.forEach(function(e){
                if(e.isIntersecting){ 
                    e.target.classList.add('visible');
                    io.unobserve(e.target);
                }
            });
        },{threshold:0.08, rootMargin:'0px 0px -30px 0px'});
        
        reveals.forEach(function(el){ io.observe(el); });
    } else {
        // Fallback: tout afficher directement
        reveals.forEach(function(el){ el.classList.add('visible'); });
    }
    
    // Forcer la visibilité après 2s si toujours invisible (protection)
    setTimeout(function(){
        reveals.forEach(function(el){ el.classList.add('visible'); });
    }, 2000);
})();

// Déclencher pour éléments déjà visibles dans le viewport au chargement
window.addEventListener('load', function(){
    document.querySelectorAll('.wt-reveal').forEach(function(el){
        var r = el.getBoundingClientRect();
        if(r.top < window.innerHeight) el.classList.add('visible');
    });
});
</script>
</body></html>