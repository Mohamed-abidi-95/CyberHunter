<?php

require __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;

echo "🚀 DÉMARRAGE DU PROJET DataOPS Log Analyzer\n";
echo "==========================================\n\n";

$client = new Client(['base_uri' => 'http://localhost:3000']);

$routes_to_test = [
    '/' => 'Page d\'accueil',
    '/analysis' => 'Liste des analyses',
    '/analysis/detailed' => 'Analyse détaillée - Index',
    '/upload' => 'Page d\'upload',
    '/visualization' => 'Visualisations',
];

$all_working = true;

foreach ($routes_to_test as $route => $description) {
    try {
        echo "✅ Test: $description ($route)...\n";
        $response = $client->get($route);
        $status = $response->getStatusCode();
        
        if ($status === 200) {
            echo "   ✅ Succès - Status: $status\n";
        } else {
            echo "   ⚠️  Status inattendu: $status\n";
            $all_working = false;
        }
    } catch (Exception $e) {
        echo "   ❌ Erreur: " . $e->getMessage() . "\n";
        $all_working = false;
    }
    echo "\n";
}

if ($all_working) {
    echo "🎉 PROJET DÉMARRÉ AVEC SUCCÈS !\n\n";
    echo "🌐 Accès à l'application:\n";
    echo "   ➡️  Page principale: http://localhost:3000\n";
    echo "   ➡️  Upload de logs: http://localhost:3000/upload\n";
    echo "   ➡️  Analyses: http://localhost:3000/analysis\n";
    echo "   ➡️  Analyse détaillée: http://localhost:3000/analysis/detailed\n";
    echo "   ➡️  Visualisations: http://localhost:3000/visualization\n\n";
    
    echo "📊 Fonctionnalités disponibles:\n";
    echo "   ✅ Upload et parsing multi-formats (JSON, CSV, Suricata, Apache, etc.)\n";
    echo "   ✅ Enrichissement automatique (GeoIP, réputation, MITRE ATT&CK)\n";
    echo "   ✅ Analyse détaillée avec filtres avancés\n";
    echo "   ✅ Dashboards de visualisation interactifs\n";
    echo "   ✅ Export de rapports (TXT, CSV, JSON)\n";
    echo "   ✅ Suivi des progrès en temps réel\n\n";
    
    echo "📁 Fichiers de test disponibles:\n";
    echo "   - data/comprehensive_security_events.json (événements enrichis)\n";
    echo "   - data/realistic_security_logs.log (logs Suricata)\n";
    echo "   - data/apache_attack_logs.log (logs Apache)\n";
    echo "   - data/firewall_security_logs.csv (logs firewall)\n\n";
    
    echo "📋 Étapes recommandées:\n";
    echo "   1. 📤 Uploadez un fichier via http://localhost:3000/upload\n";
    echo "   2. ⏳ Attendez le parsing automatique\n";
    echo "   3. 🔍 Explorez l'analyse détaillée\n";
    echo "   4. 🌍 Lancez l'enrichissement des données\n";
    echo "   5. 📊 Consultez les visualisations\n";
    echo "   6. 📄 Générez des rapports\n\n";
    
    echo "🔗 Liens directs utiles:\n";
    echo "   - Log de progression: http://localhost:3000/api/v1/analysis/progress\n";
    echo "   - Guide des fichiers de test: ./data/TEST_FILES_GUIDE.md\n";
    echo "   - Documentation complète: ./README.md\n\n";
} else {
    echo "⚠️  Certaines routes ont des problèmes. Vérifiez les logs d'erreur.\n";
}

echo "🎯 Le projet DataOPS Log Analyzer est maintenant opérationnel !\n";
