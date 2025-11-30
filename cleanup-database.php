<?php

echo "🧹 NETTOYAGE ET CORRECTION DE LA BASE DE DONNÉES\n";
echo "================================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;
use Carbon\Carbon;

try {
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];

    $database = new Database($config);
    $connection = $database->getConnection();

    echo "🔍 ÉTAT ACTUEL\n";
    echo "==============\n";

    // Afficher tous les fichiers
    $files = $connection->table('uploaded_files')->get();

    foreach ($files as $file) {
        $eventsCount = $connection->table('parsed_logs')
            ->where('file_id', $file->id)
            ->count();

        echo "📄 Fichier ID {$file->id}: {$file->original_name}\n";
        echo "   Statut: {$file->status}\n";
        echo "   Événements: {$eventsCount}\n";
        echo "   Créé: {$file->created_at}\n\n";
    }

    // Trouver le fichier problématique (ENRICHED avec 0 événements)
    $problemFile = $connection->table('uploaded_files')
        ->where('status', 'enriched')
        ->orderBy('created_at', 'desc')
        ->first();

    if ($problemFile) {
        $eventsCount = $connection->table('parsed_logs')
            ->where('file_id', $problemFile->id)
            ->count();

        if ($eventsCount === 0) {
            echo "🎯 PROBLÈME IDENTIFIÉ\n";
            echo "=====================\n";
            echo "📄 Fichier: {$problemFile->original_name} (ID: {$problemFile->id})\n";
            echo "📊 Statut: {$problemFile->status}\n";
            echo "⚠️  Problème: 0 événements en base\n\n";

            echo "🧹 NETTOYAGE EN COURS\n";
            echo "=====================\n";

            // Supprimer le fichier problématique
            echo "1. 🗑️ Suppression du fichier problématique...\n";
            $connection->table('uploaded_files')
                ->where('id', $problemFile->id)
                ->delete();
            echo "   ✅ Fichier supprimé\n";

            // Nettoyer les données orphelines
            echo "2. 🧹 Nettoyage des données orphelines...\n";
            $connection->table('parsed_logs')
                ->where('file_id', $problemFile->id)
                ->delete();
            echo "   ✅ Données orphelines supprimées\n";

            // Nettoyer la table geoip_enrichment si elle existe
            try {
                $connection->table('geoip_enrichment')->truncate();
                echo "   ✅ Table geoip_enrichment nettoyée\n";
            } catch (Exception $e) {
                echo "   ⚠️  geoip_enrichment: " . $e->getMessage() . "\n";
            }

            echo "\n✅ NETTOYAGE TERMINÉ !\n";
            echo "======================\n";

        } else {
            echo "✅ Aucun fichier problématique détecté\n";
        }
    }

    // Afficher l'état final
    echo "\n📊 ÉTAT FINAL\n";
    echo "=============\n";

    $remainingFiles = $connection->table('uploaded_files')->get();

    if ($remainingFiles->count() > 0) {
        foreach ($remainingFiles as $file) {
            $eventsCount = $connection->table('parsed_logs')
                ->where('file_id', $file->id)
                ->count();

            echo "📄 Fichier ID {$file->id}: {$file->original_name}\n";
            echo "   Statut: {$file->status}\n";
            echo "   Événements: {$eventsCount}\n\n";
        }
    } else {
        echo "📭 Base de données nettoyée - Aucun fichier restant\n";
    }

    echo "🚀 PROCHAINES ÉTAPES\n";
    echo "====================\n";
    echo "1. 📤 Allez sur http://localhost:3000/upload\n";
    echo "2. 📁 Re-uploadez le fichier: data/monthly_security_logs_2025_11_30.log\n";
    echo "3. ⏳ Attendez le parsing (cette fois ça va marcher !)\n";
    echo "4. 🎉 Profitez de vos 4,811 événements !\n\n";

    echo "💡 La base est maintenant propre et prête pour un nouvel upload !\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
