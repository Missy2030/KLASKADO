#!/bin/bash
# Script d'installation WaveTalk Édu v4
# Exécuter depuis le dossier wavetalk_work/
echo "🚀 Installation WaveTalk Édu v4..."
echo "📁 Dossier courant: $(pwd)"

# Créer dossiers manquants
mkdir -p public/uploads/videos
mkdir -p public/uploads/thumbnails
chmod -R 755 public/uploads/

echo "✅ Dossiers créés"
echo ""
echo "📋 ÉTAPES SUIVANTES:"
echo "1. Importez SQL_CORRECTIONS_V3.sql dans votre base de données"
echo "2. Relancez: php -S localhost:2500 -t public/"
echo "3. Videz le cache navigateur: Ctrl+Shift+R"
echo "4. Testez: http://localhost:2500/public/quiz.php?course_id=56"
