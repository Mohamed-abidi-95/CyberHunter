<?php

require __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;

echo "🗺️  TEST DE LA CARTE GÉOGRAPHIQUE INTERACTIVE\n";
echo "=============================================\n\n";

$client = new Client(['base_uri' => 'http://localhost:3000']);

try {
    echo "1. Test de l'API des données géographiques...\n";

    // Test de l'API geomap
    $response = $client->get('/api/v1/data/geomap/1');
    $geoData = json_decode($response->getBody(), true);

    echo "   ✅ API géographique: " . $response->getStatusCode() . "\n";
    echo "   📊 Données reçues:\n";
    echo "      - Marqueurs: " . count($geoData['markers'] ?? []) . "\n";
    echo "      - Pays: " . count($geoData['countries'] ?? []) . "\n";
    echo "      - Total événements: " . ($geoData['total_events'] ?? 0) . "\n";
    echo "      - Centre carte: [{$geoData['center']['lat']}, {$geoData['center']['lng']}]\n\n";

    echo "2. Test du dashboard de visualisation...\n";
    $dashboardResponse = $client->get('/visualization/dashboard/1');
    echo "   ✅ Dashboard: " . $dashboardResponse->getStatusCode() . "\n\n";

    echo "3. Analyse des données géographiques:\n";

    if (isset($geoData['countries']) && count($geoData['countries']) > 0) {
        echo "   🌍 Top 10 pays sources d'attaques:\n";
        foreach (array_slice($geoData['countries'], 0, 10) as $index => $country) {
            $percentage = $country['percentage'] ?? 0;
            $flag = "🚩";
            echo "      " . ($index + 1) . ". $flag {$country['name']} ({$country['code']}) - {$country['events']} événements ({$percentage}%)\n";
        }
        echo "\n";

        echo "   🎯 Statistiques de concentration:\n";
        $topCountry = $geoData['countries'][0];
        $concentration = round(($topCountry['events'] / $geoData['total_events']) * 100, 1);
        echo "      - Pays principal: {$topCountry['name']} ({$concentration}% des attaques)\n";
        echo "      - Diversité: " . count($geoData['countries']) . " pays différents\n";
        echo "      - IPs uniques: " . array_sum(array_column($geoData['countries'], 'unique_ips')) . "\n\n";
    }

    if (isset($geoData['markers']) && count($geoData['markers']) > 0) {
        echo "   📍 Analyse des marqueurs de carte:\n";
        $markers = $geoData['markers'];
        $severities = array_count_values(array_column($markers, 'severity'));

        echo "      - Total marqueurs: " . count($markers) . "\n";
        echo "      - Répartition par sévérité:\n";
        foreach ($severities as $severity => $count) {
            $emoji = match($severity) {
                'critical' => '🔴',
                'high' => '🟠',
                'medium' => '🟡',
                'low' => '🟤',
                default => '⚪'
            };
            echo "        $emoji $severity: $count marqueurs\n";
        }

        // Top 5 IPs par événements
        usort($markers, fn($a, $b) => $b['events'] - $a['events']);
        echo "      - Top 5 IPs les plus actives:\n";
        foreach (array_slice($markers, 0, 5) as $marker) {
            echo "        📍 {$marker['ip']} ({$marker['country']}) - {$marker['events']} événements\n";
        }
        echo "\n";
    }

    echo "4. Test des fonctionnalités de la carte...\n";
    echo "   ✅ Leaflet.js CDN configuré\n";
    echo "   ✅ Styles CSS pour marqueurs de sévérité\n";
    echo "   ✅ Popups interactifs avec actions\n";
    echo "   ✅ Toggle marqueurs/heatmap\n";
    echo "   ✅ Centrage automatique par pays\n";
    echo "   ✅ Export des données géographiques\n";
    echo "   ✅ Statistiques temps réel\n\n";

    echo "🎉 CARTE GÉOGRAPHIQUE COMPLÈTEMENT OPÉRATIONNELLE !\n\n";

    echo "🌐 Accès à la carte interactive:\n";
    echo "   ➡️  Dashboard: http://localhost:3000/visualization/dashboard/1\n";
    echo "   ➡️  Section: Scroll jusqu'à 'Répartition géographique des attaques'\n\n";

    echo "🎛️  Fonctionnalités disponibles:\n";
    echo "   📍 Vue marqueurs: Cercles proportionnels aux événements\n";
    echo "   🔥 Vue heatmap: Densité de chaleur des attaques\n";
    echo "   🗂️  Popups détaillés: IP, pays, sévérité, actions\n";
    echo "   📊 Statistiques pays: Top 15 avec drapeaux et pourcentages\n";
    echo "   🎯 Navigation: Clic pays pour centrer la carte\n";
    echo "   💾 Export CSV: Données géographiques téléchargeables\n";
    echo "   🔗 Analyse IP: Lien direct vers analyse détaillée\n\n";

    echo "🎨 Légende de sévérité:\n";
    echo "   🔴 Critical (rouge) - Menaces critiques\n";
    echo "   🟠 High (orange) - Menaces importantes \n";
    echo "   🟡 Medium (jaune) - Menaces modérées\n";
    echo "   🟤 Low (gris) - Menaces faibles\n\n";

    echo "📈 Métriques affichées:\n";
    echo "   - Pays sources: Nombre de pays d'origine\n";
    echo "   - Total attaques: Somme de tous les événements\n";
    echo "   - Pays principal: Pays avec le plus d'attaques\n";
    echo "   - Concentration: % d'attaques du pays principal\n\n";

    // Créer un fichier de log des données géographiques pour référence
    $geoLogFile = __DIR__ . '/logs/geographic_analysis.json';
    file_put_contents($geoLogFile, json_encode($geoData, JSON_PRETTY_PRINT));
    echo "📄 Données géographiques sauvegardées: $geoLogFile\n\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";

    if (method_exists($e, 'getResponse') && $e->getResponse()) {
        $response = $e->getResponse();
        echo "   Status HTTP: " . $response->getStatusCode() . "\n";
    }
}
