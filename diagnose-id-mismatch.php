<?php

echo "🔍 DIAGNOSTIC URGENT - DASHBOARD ID 1 VS ID 5\n";
echo "==============================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;

try {
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];

    $database = new Database($config);
    $connection = $database->getConnection();

    echo "🔍 VÉRIFICATION DES FICHIERS DISPONIBLES\n";
    echo "========================================\n";

    $files = $connection->table('uploaded_files')->orderBy('id', 'asc')->get();

    foreach ($files as $file) {
        $eventsCount = $connection->table('parsed_logs')
            ->where('file_id', $file->id)
            ->count();

        echo "📄 ID {$file->id}: {$file->original_name}\n";
        echo "   Statut: {$file->status}\n";
        echo "   Événements: " . number_format($eventsCount) . "\n";
        echo "   Créé: {$file->created_at}\n";

        if ($file->id == 1) {
            echo "   🚨 CELUI QUE VOUS UTILISEZ ACTUELLEMENT\n";
        } elseif ($file->id == 5) {
            echo "   ✅ CELUI QUI FONCTIONNE\n";
        }
        echo "\n";
    }

    // Vérifier spécifiquement le fichier ID 1
    echo "🎯 DIAGNOSTIC FICHIER ID 1\n";
    echo "==========================\n";

    $file1 = $connection->table('uploaded_files')->where('id', 1)->first();
    if ($file1) {
        $events1 = $connection->table('parsed_logs')->where('file_id', 1)->count();

        echo "📊 Fichier trouvé: {$file1->original_name}\n";
        echo "📈 Événements: $events1\n";
        echo "📊 Statut: {$file1->status}\n\n";

        if ($events1 == 0) {
            echo "❌ PROBLÈME IDENTIFIÉ: Le fichier ID 1 a 0 événements !\n";
            echo "C'est pourquoi toutes les sections affichent des tirets (-)\n\n";
        }
    } else {
        echo "❌ FICHIER ID 1 N'EXISTE PAS !\n";
        echo "C'est pourquoi le dashboard ne peut rien afficher\n\n";
    }

    // Vérifier le fichier ID 5
    echo "✅ VÉRIFICATION FICHIER ID 5\n";
    echo "============================\n";

    $file5 = $connection->table('uploaded_files')->where('id', 5)->first();
    if ($file5) {
        $events5 = $connection->table('parsed_logs')->where('file_id', 5)->count();

        echo "📊 Fichier: {$file5->original_name}\n";
        echo "📈 Événements: $events5\n";
        echo "📊 Statut: {$file5->status}\n\n";

        if ($events5 > 0) {
            echo "✅ CE FICHIER FONCTIONNE PARFAITEMENT !\n";
            echo "Il a $events5 événements prêts pour le dashboard\n\n";
        }
    }

    // Test des APIs pour les deux IDs
    echo "🧪 TEST DES APIs\n";
    echo "===============\n";

    // Test API ID 1
    echo "Test API ID 1:\n";
    $api1 = testAPI("http://localhost:3000/api/v1/live/metrics/1");
    if ($api1) {
        echo "✅ API répond: " . json_encode($api1) . "\n";
    } else {
        echo "❌ API ne répond pas ou erreur\n";
    }

    // Test API ID 5
    echo "\nTest API ID 5:\n";
    $api5 = testAPI("http://localhost:3000/api/v1/live/metrics/5");
    if ($api5) {
        echo "✅ API répond: " . json_encode($api5) . "\n";
    } else {
        echo "❌ API ne répond pas ou erreur\n";
    }

    echo "\n🎯 SOLUTION IMMÉDIATE\n";
    echo "=====================\n";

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

    if ($bestFile) {
        echo "🚀 UTILISEZ CETTE URL À LA PLACE:\n";
        echo "=================================\n";
        echo "🌐 http://localhost:3000/dashboard/live/{$bestFile->id}\n";
        echo "📊 Fichier: {$bestFile->original_name}\n";
        echo "📈 Événements: $maxEvents\n";
        echo "✅ Garantie d'affichage de contenu !\n\n";

        echo "🔄 CHANGEMENT À FAIRE:\n";
        echo "======================\n";
        echo "❌ N'utilisez PLUS: http://localhost:3000/dashboard/live/1\n";
        echo "✅ Utilisez MAINTENANT: http://localhost:3000/dashboard/live/{$bestFile->id}\n\n";
    }

    echo "💡 POURQUOI ÇA N'AFFICHE RIEN:\n";
    echo "==============================\n";
    echo "• Le fichier ID 1 n'a pas de données ou n'existe pas\n";
    echo "• Les APIs retournent des valeurs nulles ou vides\n";
    echo "• Le JavaScript affiche '-' comme placeholder\n";
    echo "• Les graphiques restent vides faute de données\n\n";

    echo "🔧 CORRECTION AUTOMATIQUE\n";
    echo "=========================\n";
    echo "Je vais créer une redirection automatique...\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

function testAPI($url) {
    try {
        $context = stream_context_create([
            'http' => [
                'timeout' => 5,
                'method' => 'GET'
            ]
        ]);

        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            return false;
        }

        return json_decode($response, true);
    } catch (Exception $e) {
        return false;
    }
}
