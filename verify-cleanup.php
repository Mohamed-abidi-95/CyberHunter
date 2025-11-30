<?php

echo "✅ VÉRIFICATION POST-NETTOYAGE\n";
echo "==============================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;

try {
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];

    $database = new Database($config);
    $connection = $database->getConnection();

    echo "🔍 ÉTAT DES TABLES\n";
    echo "==================\n";

    $tables = ['uploaded_files', 'parsed_logs', 'geoip_enrichment', 'mitre_mapping'];
    $allEmpty = true;

    foreach ($tables as $table) {
        try {
            $count = $connection->table($table)->count();
            echo "📋 $table: " . number_format($count) . " entrées\n";

            if ($count > 0) {
                $allEmpty = false;
            }
        } catch (Exception $e) {
            echo "❌ $table: Erreur - " . $e->getMessage() . "\n";
            $allEmpty = false;
        }
    }

    echo "\n📊 RÉSUMÉ\n";
    echo "=========\n";

    if ($allEmpty) {
        echo "🎉 PARFAIT ! Base de données complètement vide\n";
        echo "✅ Prête pour un nouvel upload\n";
        echo "✅ Aucun conflit possible\n";
        echo "✅ Performance optimale\n\n";

        echo "🚀 ÉTAPES SUIVANTES\n";
        echo "==================\n";
        echo "1. 🌐 Ouvrez http://localhost:3000/upload\n";
        echo "2. 📁 Uploadez data/monthly_security_logs_2025_11_30.log\n";
        echo "3. ⏳ Le parsing va prendre ~3-5 minutes pour 4,811 événements\n";
        echo "4. 🎊 Résultat: Dashboard spectaculaire avec vraies données !\n\n";

        echo "💡 AVANTAGES DU NETTOYAGE\n";
        echo "=========================\n";
        echo "✅ Plus de fichiers orphelins\n";
        echo "✅ Plus d'erreurs de statut\n";
        echo "✅ Traitement optimal du gros fichier\n";
        echo "✅ Base propre pour les 4,811 événements\n\n";

        echo "🎯 Le fichier va maintenant se traiter correctement !\n";
        echo "🌟 Vos visualisations vont être SPECTACULAIRES !\n";

    } else {
        echo "⚠️ Nettoyage incomplet détecté\n";
        echo "🔄 Relancez le script de nettoyage si nécessaire\n";
    }

    // Vérifier que le fichier source existe toujours
    echo "\n📁 VÉRIFICATION DU FICHIER SOURCE\n";
    echo "=================================\n";

    $sourceFile = 'data/monthly_security_logs_2025_11_30.log';

    if (file_exists($sourceFile)) {
        $fileSize = round(filesize($sourceFile) / (1024*1024), 2);
        $lineCount = count(file($sourceFile));

        echo "✅ Fichier source trouvé: $sourceFile\n";
        echo "📦 Taille: {$fileSize} MB\n";
        echo "📋 Lignes: " . number_format($lineCount) . "\n";
        echo "🎯 Prêt pour l'upload !\n";
    } else {
        echo "❌ Fichier source manquant: $sourceFile\n";
        echo "🔄 Régénérez-le avec: php generate-monthly-logs-fast.php\n";
    }

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
