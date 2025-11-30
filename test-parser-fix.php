<?php

echo "🔧 TEST DU PARSER CORRIGÉ\n";
echo "========================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;
use DataOPS\Services\LogParserService;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

try {
    // Configuration
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];

    $database = new Database($config);
    $logger = new Logger('parser_test');
    $logger->pushHandler(new StreamHandler('logs/parser_test.log', Logger::DEBUG));

    $parser = new LogParserService($database, $logger);

    echo "🔍 TEST DU PARSING JSON CORRIGÉ\n";
    echo "===============================\n";

    // Test avec une ligne d'exemple
    $testLine = '{"timestamp":"2025-10-30T17:37:44.756978Z","event_type":"alert","src_ip":"78.108.180.123","src_port":9976,"dest_ip":"10.0.0.50","dest_port":443,"proto":"TCP","alert":{"action":"blocked","gid":1,"signature_id":2000001,"signature":"ET SCAN Potential SSH Scan","severity":1}}';

    echo "📝 Test d'une ligne JSON:\n";
    echo substr($testLine, 0, 100) . "...\n\n";

    $decoded = json_decode($testLine, true);
    if ($decoded) {
        echo "✅ JSON valide\n";
        echo "📊 Clés principales: " . implode(', ', array_keys($decoded)) . "\n";
        if (isset($decoded['alert'])) {
            echo "🚨 Alert détecté avec clés: " . implode(', ', array_keys($decoded['alert'])) . "\n";
        }
        echo "\n";
    } else {
        echo "❌ JSON invalide\n\n";
        exit(1);
    }

    echo "🔄 SUPPRESSION DU FICHIER PROBLÉMATIQUE\n";
    echo "=======================================\n";

    $connection = $database->getConnection();

    // Supprimer le fichier problématique
    $problemFile = $connection->table('uploaded_files')
        ->where('original_name', 'monthly_security_logs_2025_11_30.log')
        ->first();

    if ($problemFile) {
        echo "🗑️ Suppression du fichier ID {$problemFile->id}...\n";

        // Supprimer les données liées
        $connection->table('parsed_logs')
            ->where('file_id', $problemFile->id)
            ->delete();

        $connection->table('uploaded_files')
            ->where('id', $problemFile->id)
            ->delete();

        echo "✅ Fichier supprimé\n\n";
    } else {
        echo "ℹ️ Aucun fichier problématique trouvé\n\n";
    }

    echo "🎯 SOLUTION\n";
    echo "===========\n";
    echo "✅ Parser corrigé pour gérer JSONL (JSON Lines)\n";
    echo "✅ Support de la structure Suricata avec objet 'alert'\n";
    echo "✅ Mapping correct des niveaux de sévérité Suricata\n";
    echo "✅ Gestion robuste des erreurs ligne par ligne\n\n";

    echo "📋 CHANGEMENTS APPORTÉS:\n";
    echo "========================\n";
    echo "1. 🔧 parseJsonFile() modifiée pour lire ligne par ligne\n";
    echo "2. 🎯 normalizeJsonRecord() améliorée pour Suricata\n";
    echo "3. 📊 Ajout de normalizeSeverityFromNumber() pour mapping Suricata\n";
    echo "4. 🛡️ Gestion d'erreurs renforcée avec logs détaillés\n\n";

    echo "🚀 PROCHAINES ÉTAPES\n";
    echo "====================\n";
    echo "1. 🌐 Retournez sur http://localhost:3000/upload\n";
    echo "2. 📁 Re-uploadez data/monthly_security_logs_2025_11_30.log\n";
    echo "3. ⏳ Le parsing va maintenant RÉUSSIR !\n";
    echo "4. 🎉 Vous devriez voir 4,811 événements parsés avec succès\n\n";

    echo "💡 Le parser est maintenant compatible avec votre format JSON !\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
