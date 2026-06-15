# 🚀 Guide d'installation WaveTalk Édu v4

## ⚠️ IMPORTANT — Pourquoi les anciens styles apparaissent encore ?
Ton serveur local tourne encore avec les ANCIENS fichiers.  
Tu dois **extraire le nouveau ZIP et redémarrer**.

---

## Étape 1 — Arrêter le serveur
```
Ctrl + C  (dans le terminal où php -S est lancé)
```

## Étape 2 — Extraire le ZIP (remplace les anciens fichiers)
```bash
cd ~
unzip -o WaveTalk_Edu_v4_FINAL.zip
```
L'option `-o` écrase automatiquement les anciens fichiers.

## Étape 3 — Créer le dossier uploads
```bash
mkdir -p ~/wavetalk_work/public/uploads/videos
chmod 755 ~/wavetalk_work/public/uploads/videos
```

## Étape 4 — Importer le SQL dans phpMyAdmin
Importer ce fichier : `SQL_CORRECTIONS_V3.sql`

**Tables créées :**
- `quiz_questions` + `quiz_options` → corrige l'erreur 500 des quiz
- `coin_transactions` → historique des pièces d'or
- `coin_withdrawals` → demandes de retrait en argent réel
- `user_sessions` → anti-double connexion
- `teacher_profiles` → profils enseignants

## Étape 5 — Relancer le serveur
```bash
php -S localhost:2500 -t ~/wavetalk_work/public/
```

## Étape 6 — Vider le cache navigateur
```
Ctrl + Shift + R  (hard refresh)
```

---

## ✅ Ce qui est corrigé dans cette version

| Problème | Correction |
|----------|-----------|
| Quiz → erreur 500 | `session_start()` en double supprimé + table `quiz_questions` ajoutée |
| Progression vide | Requête SQL corrigée (`attempted_at` au lieu de `created_at`) |
| Style non uniforme | `progress.php`, `badges.php`, `add_child.php` entièrement réécrits |
| YouTube dans upload | Remplacé par upload vidéo direct (MP4, WebM, etc.) |
| Pièces sans valeur | 1 🪙 = 5 FCFA, retrait via MTN/Moov/Wave |
| Fraude non signalée | Bannière anti-fraude + avertissement dans add_child.php |
| Classement = tous élèves | Limité au Top 10 + utilisateur mis en surbrillance |

---

## 💰 Système de pièces → Argent réel
- **1 pièce = 5 FCFA**
- **Minimum : 500 pièces = 2 500 FCFA**
- Retrait via : MTN Mobile Money, Moov Money, Wave
- Délai : 24-48h (tu approuves manuellement dans `admin/`)
- Page retrait : `/student/withdraw_coins.php`

---

## 🔒 Anti-fraude
- **Session unique** : connexion sur 2 appareils = ancienne session déconnectée
- **Bannière automatique** visible dès la 1ère connexion de chaque élève
- **Avertissement** dans le formulaire d'ajout d'enfant (pour les parents)
- **Suspension + annulation des pièces** en cas de fraude détectée

