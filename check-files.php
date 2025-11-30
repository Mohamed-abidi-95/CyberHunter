<?php

require __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;
use Dotenv\Dotenv;

// Charger les variables d'environnement
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}

echo "🔍 Vérification des fichiers uploadés\n";
echo "=====================================\n\n";

try {
    $config = [
        'driver' => $_ENV['DB_CONNECTION'],
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ];

    if ($_ENV['DB_CONNECTION'] === 'sqlite') {
        $config['database'] = $_ENV['DB_DATABASE'];
    } else {
        $config = array_merge($config, [
            'host' => $_ENV['DB_HOST'],
            'port' => $_ENV['DB_PORT'],
            'database' => $_ENV['DB_DATABASE'],
            'username' => $_ENV['DB_USERNAME'],
            'password' => $_ENV['DB_PASSWORD'],
        ]);
    }

    $database = new Database($config);
    $connection = $database->getConnection();

    echo "📋 Fichiers dans la base de données:\n";

    $files = $connection->table('uploaded_files')->get();

    if ($files->count() === 0) {
        echo "   Aucun fichier trouvé.\n";
    } else {
        foreach ($files as $index => $file) {
            echo "   " . ($index + 1) . ". ID: {$file->id}\n";
            echo "      📄 Nom: {$file->original_name}\n";
            echo "      🆔 Hash: {$file->file_hash}\n";
            echo "      📊 Statut: {$file->status}\n";
            echo "      📅 Créé: {$file->created_at}\n";
            echo "      📈 Parsing: {$file->parsed_lines}/{$file->total_lines} lignes\n";
            echo "\n";
        }
    }

    // Calculer le hash du fichier qu'on veut uploader
    $testFile = __DIR__ . '/data/realistic_security_logs.log';
    if (file_exists($testFile)) {
        $testHash = md5_file($testFile);
        echo "🎯 Hash du fichier à uploader: $testHash\n\n";

        // Vérifier si ce hash existe déjà
        $existingFile = $connection->table('uploaded_files')
            ->where('file_hash', $testHash)
            ->first();

        if ($existingFile) {
            echo "⚠️  Ce fichier a déjà été uploadé:\n";
            echo "   📄 Nom original: {$existingFile->original_name}\n";
            echo "   📅 Date: {$existingFile->created_at}\n";
            echo "   📊 Statut: {$existingFile->status}\n\n";

            echo "🛠️  Options:\n";
            echo "   1. Utiliser le fichier existant (ID: {$existingFile->id})\n";
            echo "   2. Supprimer l'ancien et re-uploader\n";
            echo "   3. Modifier le fichier de test pour avoir un hash différent\n\n";

            // Option automatique: supprimer l'ancien
            echo "🗑️  Suppression de l'ancien fichier...\n";

            // Supprimer les logs parsés associés
            $deletedLogs = $connection->table('parsed_logs')
                ->where('file_id', $existingFile->id)
                ->delete();
            echo "   📝 Logs supprimés: $deletedLogs\n";

            // Supprimer le fichier uploadé
            $deletedFiles = $connection->table('uploaded_files')
                ->where('id', $existingFile->id)
                ->delete();
            echo "   📄 Fichier supprimé: $deletedFiles\n";

            // Supprimer le fichier physique
            if (file_exists($existingFile->file_path)) {
                unlink($existingFile->file_path);
                echo "   🗂️  Fichier physique supprimé: {$existingFile->file_path}\n";
            }

            echo "\n✅ Nettoyage terminé! Vous pouvez maintenant re-uploader le fichier.\n";
        } else {
            echo "✅ Ce fichier n'a pas encore été uploadé.\n";
        }
    }

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
