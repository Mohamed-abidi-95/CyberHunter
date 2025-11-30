<?php

echo "🔄 MONITORING AUTOMATIQUE DE L'ENRICHISSEMENT\n";
echo "=============================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;
use Carbon\Carbon;

// Configuration de rafraîchissement
$maxChecks = 20; // Maximum 20 vérifications
$checkInterval = 5; // Toutes les 5 secondes
$currentCheck = 0;

while ($currentCheck < $maxChecks) {
    $currentCheck++;
    $timestamp = Carbon::now()->format('H:i:s');

    echo "🕐 [$timestamp] Vérification #$currentCheck/$maxChecks\n";
    echo "==========================================\n";

    try {
        $config = [
            'driver' => 'sqlite',
            'database' => './database.sqlite'
        ];

        $database = new Database($config);
        $connection = $database->getConnection();

        // Fichier le plus récent
        $latestFile = $connection->table('uploaded_files')
            ->orderBy('created_at', 'desc')
            ->first();

        if ($latestFile) {
            echo "📁 Fichier: {$latestFile->original_name}\n";
            echo "📊 Statut: " . strtoupper($latestFile->status) . "\n";

            // Compter les événements parsés
            $parsedEvents = $connection->table('parsed_logs')
                ->where('file_id', $latestFile->id)
                ->count();

            echo "📈 Événements parsés: " . number_format($parsedEvents) . "\n";

            // Statut détaillé
            if ($latestFile->status === 'parsing') {
                echo "🔄 En cours de parsing...\n";
                $progress = $latestFile->total_lines > 0 ?
                    ($latestFile->parsed_lines / $latestFile->total_lines) * 100 : 0;
                echo "📊 Progrès: " . round($progress, 1) . "%\n";

            } elseif ($latestFile->status === 'parsed') {
                echo "⏳ Parsing terminé, enrichissement en cours...\n";
                echo "🔍 Traitement des géolocalisations et signatures...\n";

            } elseif ($latestFile->status === 'enriching') {
                echo "🌍 Enrichissement en cours...\n";
                echo "📍 Ajout des données géographiques et MITRE mapping...\n";

            } elseif ($latestFile->status === 'completed' || $latestFile->status === 'enriched') {
                echo "🎉 ENRICHISSEMENT TERMINÉ ! ✅\n\n";

                // Statistiques finales
                echo "📊 RÉSULTATS FINAUX\n";
                echo "==================\n";
                echo "📈 Total événements: " . number_format($parsedEvents) . "\n";

                if ($parsedEvents > 0) {
                    // Répartition par sévérité
                    $severities = $connection->table('parsed_logs')
                        ->where('file_id', $latestFile->id)
                        ->selectRaw('severity, COUNT(*) as count')
                        ->groupBy('severity')
                        ->get();

                    echo "🚨 Répartition sévérité:\n";
                    foreach ($severities as $sev) {
                        if ($sev->severity) {
                            $emoji = match($sev->severity) {
                                'critical' => '🔴',
                                'high' => '🟠',
                                'medium' => '🟡',
                                default => '⚪'
                            };
                            $percentage = round(($sev->count / $parsedEvents) * 100, 1);
                            echo "   $emoji " . ucfirst($sev->severity) . ": {$sev->count} ({$percentage}%)\n";
                        }
                    }

                    // Sources IP uniques
                    $uniqueIPs = $connection->table('parsed_logs')
                        ->where('file_id', $latestFile->id)
                        ->whereNotNull('src_ip')
                        ->distinct('src_ip')
                        ->count();
                    echo "🌐 IPs sources uniques: " . number_format($uniqueIPs) . "\n";

                    // Période couverte
                    $timeRange = $connection->table('parsed_logs')
                        ->where('file_id', $latestFile->id)
                        ->selectRaw('MIN(timestamp) as min_time, MAX(timestamp) as max_time')
                        ->first();

                    if ($timeRange && $timeRange->min_time) {
                        $start = Carbon::parse($timeRange->min_time);
                        $end = Carbon::parse($timeRange->max_time);
                        $days = $start->diffInDays($end) + 1;
                        echo "📅 Période: $days jours (du " . $start->format('d/m/Y') . " au " . $end->format('d/m/Y') . ")\n";
                        echo "⚡ Moyenne: " . round($parsedEvents / $days, 1) . " événements/jour\n";
                    }
                }

                echo "\n🚀 ACCÈS AUX DASHBOARDS\n";
                echo "=======================\n";
                echo "📊 Dashboard Temps Réel (RECOMMANDÉ):\n";
                echo "   🌐 http://localhost:3000/dashboard/live/{$latestFile->id}\n\n";
                echo "🔍 Analyse Détaillée:\n";
                echo "   🌐 http://localhost:3000/analysis/detailed/{$latestFile->id}\n\n";
                echo "📈 Visualisations Standard:\n";
                echo "   🌐 http://localhost:3000/visualization/dashboard/{$latestFile->id}\n\n";

                echo "🎊 VOS " . number_format($parsedEvents) . " ÉVÉNEMENTS SONT PRÊTS !\n";
                echo "🎯 Vos visualisations vont être SPECTACULAIRES !\n";

                break; // Sortir de la boucle

            } elseif ($latestFile->status === 'error') {
                echo "❌ ERREUR détectée dans le traitement\n";
                break;

            } else {
                echo "🔄 Statut: {$latestFile->status}\n";
            }

            // Vérification de l'enrichissement en cours
            $geoCount = $connection->table('geoip_enrichment')->count();
            if ($geoCount > 0) {
                echo "🌍 Enrichissement géographique: $geoCount entrées\n";
            }

        } else {
            echo "⚠️ Aucun fichier trouvé en base\n";
        }

    } catch (Exception $e) {
        echo "⚠️ Erreur: " . $e->getMessage() . "\n";
    }

    echo "\n";

    // Attendre avant la prochaine vérification (sauf si c'est terminé)
    if ($currentCheck < $maxChecks && !in_array($latestFile->status ?? '', ['completed', 'enriched', 'error'])) {
        echo "⏳ Attente de {$checkInterval} secondes avant prochaine vérification...\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        sleep($checkInterval);
    } else {
        break;
    }
}

if ($currentCheck >= $maxChecks) {
    echo "⏰ Timeout atteint. Le processus peut prendre plus de temps que prévu.\n";
    echo "💡 Vérifiez directement sur http://localhost:3000/analysis\n";
}
