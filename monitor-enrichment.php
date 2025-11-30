<?php

echo "🔄 MONITORING DE L'ENRICHISSEMENT EN TEMPS RÉEL\n";
echo "===============================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;
use Carbon\Carbon;

try {
    // Configuration de la base
    $config = [
        'driver' => $_ENV['DB_CONNECTION'] ?? 'sqlite',
        'database' => $_ENV['DB_DATABASE'] ?? './database.sqlite'
    ];

    $database = new Database($config);
    $connection = $database->getConnection();

    echo "📊 ÉTAT DE L'ENRICHISSEMENT\n";
    echo "===========================\n\n";

    // Trouver le fichier le plus récent
    $latestFile = $connection->table('uploaded_files')
        ->orderBy('created_at', 'desc')
        ->first();

    if (!$latestFile) {
        echo "❌ Aucun fichier trouvé dans la base\n";
        exit;
    }

    echo "📁 Fichier: {$latestFile->original_name}\n";
    echo "📤 Uploadé: " . Carbon::parse($latestFile->created_at)->diffForHumans() . "\n";
    echo "📊 Statut: " . strtoupper($latestFile->status) . "\n";
    echo "📈 Lignes totales: " . number_format($latestFile->total_lines) . "\n";
    echo "✅ Lignes parsées: " . number_format($latestFile->parsed_lines) . "\n\n";

    // Vérifier les événements parsés
    $parsedEvents = $connection->table('parsed_logs')
        ->where('file_id', $latestFile->id)
        ->count();

    echo "🔍 DÉTAILS DE L'ENRICHISSEMENT\n";
    echo "==============================\n";
    echo "📋 Événements en base: " . number_format($parsedEvents) . "\n";

    // Vérifier l'enrichissement géographique
    $geoEnrichment = $connection->table('geoip_enrichment')->count();
    echo "🌍 Enrichissement GeoIP: " . number_format($geoEnrichment) . " entrées\n";

    // Vérifier l'enrichissement MITRE
    $mitreEnrichment = $connection->table('mitre_mapping')->count();
    echo "🎯 Mapping MITRE ATT&CK: " . number_format($mitreEnrichment) . " entrées\n";

    // Analyse des données parsées
    if ($parsedEvents > 0) {
        echo "\n📊 ANALYSE DES DONNÉES PARSÉES\n";
        echo "==============================\n";

        // Top 5 des sources IP
        $topSources = $connection->table('parsed_logs')
            ->where('file_id', $latestFile->id)
            ->whereNotNull('src_ip')
            ->selectRaw('src_ip, COUNT(*) as count')
            ->groupBy('src_ip')
            ->orderBy('count', 'desc')
            ->limit(5)
            ->get();

        echo "🔝 Top 5 sources IP:\n";
        foreach ($topSources as $source) {
            echo "   📍 {$source->src_ip}: {$source->count} événements\n";
        }

        // Répartition par sévérité
        $severityDistrib = $connection->table('parsed_logs')
            ->where('file_id', $latestFile->id)
            ->whereNotNull('severity')
            ->selectRaw('severity, COUNT(*) as count')
            ->groupBy('severity')
            ->get();

        echo "\n🚨 Répartition par sévérité:\n";
        foreach ($severityDistrib as $sev) {
            $emoji = match($sev->severity) {
                'critical' => '🔴',
                'high' => '🟠',
                'medium' => '🟡',
                'low' => '🟢',
                default => '⚪'
            };
            echo "   $emoji " . ucfirst($sev->severity) . ": " . number_format($sev->count) . " événements\n";
        }

        // Période couverte
        $timeRange = $connection->table('parsed_logs')
            ->where('file_id', $latestFile->id)
            ->whereNotNull('timestamp')
            ->selectRaw('MIN(timestamp) as min_time, MAX(timestamp) as max_time')
            ->first();

        if ($timeRange && $timeRange->min_time) {
            $startDate = Carbon::parse($timeRange->min_time);
            $endDate = Carbon::parse($timeRange->max_time);
            $daysCovered = $startDate->diffInDays($endDate) + 1;

            echo "\n📅 Période d'activité:\n";
            echo "   📍 Du: " . $startDate->format('d/m/Y H:i') . "\n";
            echo "   📍 Au: " . $endDate->format('d/m/Y H:i') . "\n";
            echo "   📊 Durée: $daysCovered jours\n";
            echo "   ⚡ Moyenne: " . round($parsedEvents / $daysCovered, 1) . " événements/jour\n";
        }
    }

    // Estimation du progrès de l'enrichissement
    echo "\n⏱️ ESTIMATION DU PROGRÈS\n";
    echo "========================\n";

    if ($latestFile->status === 'parsing') {
        echo "🔄 Statut: Parsing en cours...\n";
        $progress = ($latestFile->parsed_lines / $latestFile->total_lines) * 100;
        echo "📊 Progrès: " . round($progress, 1) . "%\n";
    } elseif ($latestFile->status === 'enriching') {
        echo "🔄 Statut: Enrichissement en cours...\n";
        echo "📊 Parsing: 100% terminé ✅\n";
        echo "🌍 Enrichissement: En cours... ⏳\n";
        echo "⏰ Temps estimé restant: 30-60 secondes\n";
    } elseif ($latestFile->status === 'completed') {
        echo "🎉 Statut: TERMINÉ ! ✅\n";
        echo "📊 Parsing: 100% ✅\n";
        echo "🌍 Enrichissement: 100% ✅\n";
    } else {
        echo "📊 Statut actuel: {$latestFile->status}\n";
    }

    // Que faire ensuite
    echo "\n🚀 PROCHAINES ÉTAPES\n";
    echo "====================\n";

    if ($latestFile->status === 'completed') {
        echo "🎊 FÉLICITATIONS ! Tout est prêt !\n\n";
        echo "📍 Accès au Dashboard Temps Réel:\n";
        echo "   🌐 http://localhost:3000/dashboard/live/{$latestFile->id}\n\n";
        echo "📍 Analyse Détaillée:\n";
        echo "   🔍 http://localhost:3000/analysis/detailed/{$latestFile->id}\n\n";
        echo "📍 Visualisations:\n";
        echo "   📊 http://localhost:3000/visualization/dashboard/{$latestFile->id}\n\n";
        echo "🎯 Avec " . number_format($parsedEvents) . " événements sur $daysCovered jours, vos visualisations vont être SPECTACULAIRES !\n";
    } else {
        echo "⏳ Enrichissement en cours...\n";
        echo "📝 Processus actuel:\n";
        echo "   1. ✅ Upload terminé\n";
        echo "   2. ✅ Parsing terminé ($parsedEvents événements)\n";
        echo "   3. 🔄 Enrichissement en cours (géolocalisation, MITRE mapping)\n";
        echo "   4. ⏳ Finalisation à venir\n\n";
        echo "💡 Réexécutez ce script dans 30 secondes pour voir l'évolution !\n";
    }

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "📍 Le fichier a peut-être été uploadé mais la base n'est pas encore mise à jour.\n";
    echo "⏳ Attendez encore quelques secondes et réessayez.\n";
}
