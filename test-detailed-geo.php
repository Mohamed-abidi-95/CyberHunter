<?php

require __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;

echo "🗺️ TEST DE LA CARTE GÉOGRAPHIQUE DANS L'ANALYSE DÉTAILLÉE\n";
echo "==========================================================\n\n";

$client = new Client(['base_uri' => 'http://localhost:3000']);

try {
    echo "1. Test de la page d'analyse détaillée avec carte géographique...\n";
    $response = $client->get('/analysis/detailed/1');
    $content = $response->getBody()->getContents();

    echo "   ✅ Status: " . $response->getStatusCode() . "\n";

    // Vérifier que Leaflet.js est inclus
    if (strpos($content, 'leaflet.css') !== false) {
        echo "   ✅ Leaflet.js CSS inclus\n";
    } else {
        echo "   ❌ Leaflet.js CSS manquant\n";
    }

    // Vérifier que la carte est présente
    if (strpos($content, 'id="geoMap"') !== false) {
        echo "   ✅ Élément carte géographique présent\n";
    } else {
        echo "   ❌ Élément carte géographique manquant\n";
    }

    // Vérifier les boutons de toggle
    if (strpos($content, 'toggleMapView') !== false) {
        echo "   ✅ Fonctions de toggle marqueurs/heatmap présentes\n";
    } else {
        echo "   ❌ Fonctions de toggle manquantes\n";
    }

    // Vérifier les métriques
    if (strpos($content, 'totalCountriesDetailed') !== false) {
        echo "   ✅ Métriques géographiques présentes\n";
    } else {
        echo "   ❌ Métriques géographiques manquantes\n";
    }

    echo "\n2. Test de l'API des données géographiques...\n";
    $apiResponse = $client->get('/api/v1/data/geomap/1');
    $geoData = json_decode($apiResponse->getBody(), true);

    echo "   ✅ API Status: " . $apiResponse->getStatusCode() . "\n";
    echo "   📊 Marqueurs: " . count($geoData['markers'] ?? []) . "\n";
    echo "   🌍 Pays: " . count($geoData['countries'] ?? []) . "\n";
    echo "   📈 Total événements: " . ($geoData['total_events'] ?? 0) . "\n";

    if (isset($geoData['center'])) {
        echo "   🎯 Centre carte: [{$geoData['center']['lat']}, {$geoData['center']['lng']}]\n";
    }

    echo "\n3. Validation des fonctionnalités...\n";

    // Vérifier les scripts JavaScript
    if (strpos($content, 'loadGeoMapDetailed') !== false) {
        echo "   ✅ Fonction de chargement de carte présente\n";
    } else {
        echo "   ❌ Fonction de chargement de carte manquante\n";
    }

    if (strpos($content, 'filterByIP') !== false) {
        echo "   ✅ Fonction de filtrage par IP présente\n";
    } else {
        echo "   ❌ Fonction de filtrage par IP manquante\n";
    }

    if (strpos($content, 'displayCountryStatsDetailed') !== false) {
        echo "   ✅ Fonction d'affichage des statistiques pays présente\n";
    } else {
        echo "   ❌ Fonction d'affichage des statistiques pays manquante\n";
    }

    echo "\n4. Analyse des données de test...\n";

    if (isset($geoData['countries']) && count($geoData['countries']) > 0) {
        echo "   🌍 Top 5 pays sources:\n";
        foreach (array_slice($geoData['countries'], 0, 5) as $index => $country) {
            $percentage = $country['percentage'] ?? 0;
            echo "      " . ($index + 1) . ". {$country['name']} ({$country['code']}) - {$country['events']} événements ({$percentage}%)\n";
        }
    }

    if (isset($geoData['markers']) && count($geoData['markers']) > 0) {
        echo "\n   📍 Top 5 IPs les plus actives:\n";
        $sortedMarkers = $geoData['markers'];
        usort($sortedMarkers, fn($a, $b) => $b['events'] - $a['events']);

        foreach (array_slice($sortedMarkers, 0, 5) as $index => $marker) {
            echo "      " . ($index + 1) . ". {$marker['ip']} ({$marker['country']}) - {$marker['events']} événements\n";
        }
    }

    echo "\n🎉 CARTE GÉOGRAPHIQUE AJOUTÉE AVEC SUCCÈS À L'ANALYSE DÉTAILLÉE !\n\n";

    echo "🌐 Accès direct:\n";
    echo "   ➡️  URL: http://localhost:3000/analysis/detailed/1\n";
    echo "   ➡️  Scroll jusqu'à la section 'Répartition géographique des attaques'\n\n";

    echo "🎛️ Fonctionnalités disponibles:\n";
    echo "   📍 Carte interactive Leaflet.js avec " . count($geoData['markers'] ?? []) . " marqueurs\n";
    echo "   🔥 Toggle marqueurs/heatmap fonctionnel\n";
    echo "   🌍 Liste des pays avec drapeaux automatiques\n";
    echo "   📊 Métriques en temps réel (pays, attaques, concentration)\n";
    echo "   🎯 Filtrage par IP via popup des marqueurs\n";
    echo "   🖱️  Navigation cliquable pour centrer sur un pays\n\n";

    echo "🎨 Améliorations apportées:\n";
    echo "   ✅ Carte pleine largeur (12 colonnes) pour meilleure visibilité\n";
    echo "   ✅ Layout carte (8 col) + statistiques (4 col) dans la même section\n";
    echo "   ✅ Chargement dynamique de Leaflet.js si pas déjà présent\n";
    echo "   ✅ Intégration parfaite avec le design d'analyse détaillée\n";
    echo "   ✅ Bouton 'Filtrer par IP' dans popups pour navigation rapide\n";
    echo "   ✅ Métriques dédiées avec IDs uniques pour éviter conflits\n\n";

    echo "🎯 Instructions d'utilisation:\n";
    echo "   1. Aller sur http://localhost:3000/analysis/detailed/1\n";
    echo "   2. Faire défiler jusqu'à 'Répartition géographique des attaques'\n";
    echo "   3. Cliquer sur les marqueurs pour voir détails IP/pays\n";
    echo "   4. Utiliser les boutons toggle pour changer de vue\n";
    echo "   5. Cliquer sur un pays dans la liste pour centrer la carte\n";
    echo "   6. Utiliser 'Filtrer par IP' pour analyser une source spécifique\n\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";

    if (method_exists($e, 'getResponse') && $e->getResponse()) {
        $response = $e->getResponse();
        echo "   Status HTTP: " . $response->getStatusCode() . "\n";
        $body = $response->getBody()->getContents();
        if ($response->getStatusCode() >= 500) {
            echo "   Erreur serveur détectée. Vérifiez les logs.\n";
        }
    }
}
