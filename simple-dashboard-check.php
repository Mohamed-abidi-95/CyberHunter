<?php

echo "🔍 DIAGNOSTIC SIMPLE - DASHBOARD LIVE\n";
echo "=====================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;

try {
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];

    $database = new Database($config);
    $connection = $database->getConnection();

    echo "📊 FICHIERS DISPONIBLES\n";
    echo "=======================\n";

    $files = $connection->table('uploaded_files')->orderBy('created_at', 'desc')->get();

    if ($files->count() == 0) {
        echo "❌ AUCUN FICHIER EN BASE\n\n";
        echo "💡 SOLUTION: Uploadez d'abord un fichier sur http://localhost:3000/upload\n";
        exit;
    }

    foreach ($files as $file) {
        $eventsCount = $connection->table('parsed_logs')
            ->where('file_id', $file->id)
            ->count();

        echo "📄 ID {$file->id}: {$file->original_name}\n";
        echo "   Statut: {$file->status}\n";
        echo "   Événements: " . number_format($eventsCount) . "\n";
        echo "   URL Dashboard: http://localhost:3000/dashboard/live/{$file->id}\n\n";
    }

    // Trouver le fichier avec le plus d'événements
    $bestFile = null;
    $maxEvents = 0;

    foreach ($files as $file) {
        $eventsCount = $connection->table('parsed_logs')
            ->where('file_id', $file->id)
            ->count();

        if ($eventsCount > $maxEvents) {
            $maxEvents = $eventsCount;
            $bestFile = $file;
        }
    }

    if ($bestFile && $maxEvents > 0) {
        echo "🎯 MEILLEUR FICHIER POUR DASHBOARD LIVE\n";
        echo "=======================================\n";
        echo "📄 Fichier: {$bestFile->original_name}\n";
        echo "📊 ID: {$bestFile->id}\n";
        echo "📈 Événements: " . number_format($maxEvents) . "\n";
        echo "🌐 URL: http://localhost:3000/dashboard/live/{$bestFile->id}\n\n";

        // Vérifier quelques événements
        $sampleEvents = $connection->table('parsed_logs')
            ->where('file_id', $bestFile->id)
            ->limit(3)
            ->get();

        echo "📋 APERÇU DES DONNÉES:\n";
        echo "======================\n";
        foreach ($sampleEvents as $event) {
            echo "• {$event->timestamp} - {$event->src_ip} → {$event->dst_ip} - {$event->signature}\n";
        }
        echo "\n";

    } else {
        echo "❌ AUCUN FICHIER AVEC ÉVÉNEMENTS\n";
        echo "=================================\n";
        echo "Tous les fichiers ont 0 événements parsés.\n\n";

        echo "💡 SOLUTIONS:\n";
        echo "==============\n";
        echo "1. Re-uploadez un fichier de logs\n";
        echo "2. Vérifiez le parsing des fichiers existants\n";
        echo "3. Utilisez le fichier realistic_security_logs.log du dossier data/\n\n";
    }

    // Vérification des routes
    echo "🔧 VÉRIFICATION TECHNIQUE\n";
    echo "=========================\n";

    // Vérifier si le fichier de routes existe
    if (file_exists('config/routes.php')) {
        $routesContent = file_get_contents('config/routes.php');
        if (strpos($routesContent, 'dashboard/live') !== false) {
            echo "✅ Route dashboard/live trouvée dans config/routes.php\n";
        } else {
            echo "❌ Route dashboard/live manquante dans config/routes.php\n";
        }
    } else {
        echo "❌ Fichier config/routes.php manquant\n";
    }

    // Vérifier si le contrôleur existe
    if (file_exists('src/Controllers/LiveDashboardController.php')) {
        echo "✅ LiveDashboardController.php existe\n";
    } else {
        echo "❌ LiveDashboardController.php manquant\n";
    }

    // Vérifier si le template existe
    if (file_exists('templates/dashboard/live.twig')) {
        echo "✅ Template dashboard/live.twig existe\n";
    } else {
        echo "❌ Template dashboard/live.twig manquant\n";
    }

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
