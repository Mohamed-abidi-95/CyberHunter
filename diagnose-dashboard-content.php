<?php

echo "🔍 DIAGNOSTIC COMPLET - DASHBOARD LIVE SANS CONTENU\n";
echo "===================================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;

try {
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];

    $database = new Database($config);
    $connection = $database->getConnection();

    // Trouver le fichier actif
    $activeFile = $connection->table('uploaded_files')
        ->where('id', 5)
        ->first();

    if (!$activeFile) {
        echo "❌ Fichier ID 5 non trouvé\n";
        exit;
    }

    echo "📊 FICHIER ANALYSÉ\n";
    echo "==================\n";
    echo "ID: {$activeFile->id}\n";
    echo "Nom: {$activeFile->original_name}\n";
    echo "Statut: {$activeFile->status}\n\n";

    // Vérifier les événements
    $events = $connection->table('parsed_logs')
        ->where('file_id', 5)
        ->get();

    echo "📈 ÉVÉNEMENTS EN BASE\n";
    echo "=====================\n";
    echo "Total événements: " . $events->count() . "\n\n";

    if ($events->count() == 0) {
        echo "❌ PROBLÈME: Aucun événement trouvé !\n";
        echo "Le dashboard ne peut pas afficher de contenu sans événements.\n";
        exit;
    }

    // Analyser les 5 premiers événements
    echo "🔍 APERÇU DES DONNÉES\n";
    echo "=====================\n";
    $first5 = $events->take(5);

    foreach ($first5 as $i => $event) {
        echo "Événement " . ($i + 1) . ":\n";
        echo "  Timestamp: {$event->timestamp}\n";
        echo "  IP Source: {$event->src_ip}\n";
        echo "  IP Destination: {$event->dst_ip}\n";
        echo "  Signature: {$event->signature}\n";
        echo "  Sévérité: {$event->severity}\n";
        echo "  Action: {$event->action}\n\n";
    }

    // Tester les APIs une par une
    echo "🧪 TEST DES APIs DASHBOARD LIVE\n";
    echo "===============================\n";

    // 1. Métriques API
    echo "1. Test API Métriques...\n";
    $apiUrl = "http://localhost:3000/api/v1/live/metrics/5";
    $metricsData = testAPI($apiUrl);
    if ($metricsData) {
        echo "✅ API Métriques fonctionne\n";
        echo "   Données: " . substr(json_encode($metricsData), 0, 100) . "...\n";
    } else {
        echo "❌ API Métriques échoue\n";
    }

    // 2. Activity API
    echo "\n2. Test API Activité...\n";
    $apiUrl = "http://localhost:3000/api/v1/live/activity/5";
    $activityData = testAPI($apiUrl);
    if ($activityData) {
        echo "✅ API Activité fonctionne\n";
        echo "   Données: " . substr(json_encode($activityData), 0, 100) . "...\n";
    } else {
        echo "❌ API Activité échoue\n";
    }

    // 3. Events API
    echo "\n3. Test API Événements...\n";
    $apiUrl = "http://localhost:3000/api/v1/live/events/5";
    $eventsData = testAPI($apiUrl);
    if ($eventsData) {
        echo "✅ API Événements fonctionne\n";
        echo "   Données: " . substr(json_encode($eventsData), 0, 100) . "...\n";
    } else {
        echo "❌ API Événements échoue\n";
    }

    echo "\n📊 SIMULATION DES DONNÉES DASHBOARD\n";
    echo "===================================\n";

    // Générer des données de simulation comme le ferait l'API
    $simulatedMetrics = generateSimulatedMetrics($events);
    $simulatedActivity = generateSimulatedActivity($events);
    $simulatedGeo = generateSimulatedGeo($events);
    $simulatedHourly = generateSimulatedHourly($events);
    $simulatedSources = generateSimulatedSources($events);

    echo "✅ Métriques simulées générées: " . json_encode($simulatedMetrics) . "\n\n";
    echo "✅ Activité simulée générée: " . count($simulatedActivity) . " éléments\n\n";
    echo "✅ Données géo simulées: " . count($simulatedGeo['country_activity']) . " pays\n\n";
    echo "✅ Données horaires simulées: " . count($simulatedHourly) . " heures\n\n";
    echo "✅ Top sources simulées: " . count($simulatedSources) . " IPs\n\n";

    // Créer un fichier de test HTML
    echo "🔧 CRÉATION FICHIER TEST HTML\n";
    echo "=============================\n";

    $testHtml = generateTestDashboard($simulatedMetrics, $simulatedActivity, $simulatedGeo, $simulatedHourly, $simulatedSources);
    file_put_contents('test-dashboard-content.html', $testHtml);

    echo "✅ Fichier test-dashboard-content.html créé\n";
    echo "🌐 Ouvrir: file://" . realpath('test-dashboard-content.html') . "\n\n";

    echo "🎯 SOLUTIONS POSSIBLES\n";
    echo "======================\n";
    echo "1. 🔄 Les APIs ne retournent peut-être pas de données\n";
    echo "2. 🔧 Le JavaScript ne traite peut-être pas les réponses\n";
    echo "3. 📡 Le serveur peut ne pas être accessible pour les APIs\n";
    echo "4. ⚡ Les fonctions updateMetrics() peuvent échouer silencieusement\n\n";

    echo "💡 ACTIONS RECOMMANDÉES\n";
    echo "=======================\n";
    echo "1. 🌐 Ouvrir le dashboard: http://localhost:3000/dashboard/live/5\n";
    echo "2. 🔧 Ouvrir les outils développeur (F12)\n";
    echo "3. 📊 Regarder l'onglet Console pour les erreurs JavaScript\n";
    echo "4. 🌐 Regarder l'onglet Network pour voir si les APIs sont appelées\n";
    echo "5. 📋 Tester le fichier HTML statique généré\n\n";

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

function generateSimulatedMetrics($events) {
    $total = $events->count();
    $critical = $events->where('severity', 'critical')->count();
    $sources = $events->pluck('src_ip')->unique()->count();

    return [
        'total_events' => $total,
        'critical_events' => $critical,
        'unique_sources' => $sources,
        'threat_level' => $critical > 20 ? 'CRITICAL' : 'HIGH',
        'activity_score' => min(100, $total * 2)
    ];
}

function generateSimulatedActivity($events) {
    $activity = [];

    foreach ($events->take(10) as $i => $event) {
        $activity[] = [
            'id' => $i + 1,
            'timestamp' => $event->timestamp,
            'message' => "Attaque détectée: " . $event->signature,
            'ip' => $event->src_ip,
            'severity' => $event->severity ?: 'medium',
            'action' => $event->action ?: 'detected',
            'type' => 'security_event'
        ];
    }

    return $activity;
}

function generateSimulatedGeo($events) {
    $countries = ['FR', 'US', 'DE', 'CN', 'RU', 'GB', 'CA', 'JP', 'BR', 'IN'];
    $activity = [];

    foreach ($countries as $i => $country) {
        $count = rand(1, 15);
        $activity[] = [
            'country' => $country,
            'events' => $count,
            'trend' => rand(-2, 3)
        ];
    }

    return [
        'active_countries' => count($activity),
        'active_continents' => 5,
        'total_geo_events' => array_sum(array_column($activity, 'events')),
        'country_activity' => $activity
    ];
}

function generateSimulatedHourly($events) {
    $hourly = [];

    for ($h = 0; $h < 24; $h++) {
        $count = ($h >= 9 && $h <= 18) ? rand(3, 12) : rand(0, 5);
        $hourly[] = [
            'hour' => $h,
            'count' => $count
        ];
    }

    return $hourly;
}

function generateSimulatedSources($events) {
    $sources = [];
    $ips = $events->pluck('src_ip')->unique()->take(10);

    foreach ($ips as $i => $ip) {
        $eventCount = $events->where('src_ip', $ip)->count();
        $sources[] = [
            'src_ip' => $ip,
            'event_count' => $eventCount,
            'country' => ['fr', 'us', 'de', 'cn'][rand(0, 3)],
            'is_suspicious' => rand(0, 1) == 1,
            'is_new' => rand(0, 1) == 1
        ];
    }

    return $sources;
}

function generateTestDashboard($metrics, $activity, $geo, $hourly, $sources) {
    return '<!DOCTYPE html>
<html>
<head>
    <title>Test Dashboard Content</title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 8px; }
        .metric { display: inline-block; margin: 10px; padding: 15px; background: #f8f9fa; border-radius: 5px; }
        .country-item { padding: 5px 0; border-bottom: 1px solid #eee; }
        .activity-item { padding: 8px; margin: 5px 0; background: #f1f3f4; border-radius: 4px; }
        h3 { color: #333; }
    </style>
</head>
<body>
    <h1>🎯 Test Dashboard Live - Contenu Simulé</h1>
    
    <div class="section">
        <h3>📊 Métriques Principales</h3>
        <div class="metric">Total Événements: <strong>' . $metrics['total_events'] . '</strong></div>
        <div class="metric">Événements Critiques: <strong>' . $metrics['critical_events'] . '</strong></div>
        <div class="metric">Sources Uniques: <strong>' . $metrics['unique_sources'] . '</strong></div>
        <div class="metric">Niveau Menace: <strong>' . $metrics['threat_level'] . '</strong></div>
    </div>
    
    <div class="section">
        <h3>🌍 Activité Géographique</h3>
        <p>Pays actifs: ' . $geo['active_countries'] . ' | Total attaques: ' . $geo['total_geo_events'] . '</p>';

        foreach ($geo['country_activity'] as $country) {
            if ($country['events'] > 0) {
                $html .= '<div class="country-item">' . $country['country'] . ': ' . $country['events'] . ' événements</div>';
            }
        }

    $html .= '</div>
    
    <div class="section">
        <h3>📋 Top Sources Actives</h3>';

        foreach ($sources as $source) {
            $html .= '<div class="country-item">
                IP: ' . $source['src_ip'] . ' | 
                Événements: ' . $source['event_count'] . ' | 
                Pays: ' . strtoupper($source['country']) . ' |
                ' . ($source['is_suspicious'] ? '🚨 Suspecte' : '') . '
                ' . ($source['is_new'] ? '🆕 Nouvelle' : '') . '
            </div>';
        }

    $html .= '</div>
    
    <div class="section">
        <h3>📡 Feed d\'Activité</h3>';

        foreach ($activity as $item) {
            $html .= '<div class="activity-item">
                <strong>' . date('H:i:s', strtotime($item['timestamp'])) . '</strong> - 
                ' . $item['message'] . ' | 
                IP: ' . $item['ip'] . ' | 
                Sévérité: ' . $item['severity'] . '
            </div>';
        }

    $html .= '</div>
    
    <div class="section">
        <h3>⏰ Activité par Heure</h3>';

        foreach ($hourly as $hour) {
            if ($hour['count'] > 0) {
                $html .= '<div class="country-item">' . sprintf('%02d', $hour['hour']) . ':00 - ' . $hour['count'] . ' événements</div>';
            }
        }

    $html .= '</div>
    
    <p><strong>🔧 Ce fichier simule le contenu que devrait afficher votre dashboard live.</strong></p>
    <p>Si vous voyez ce contenu ici mais pas sur le dashboard, le problème vient des APIs ou du JavaScript.</p>
    
</body>
</html>';

    return $html;
}
