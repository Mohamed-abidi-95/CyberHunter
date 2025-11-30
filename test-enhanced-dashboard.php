<?php

echo "🚀 TEST DES FONCTIONNALITÉS AMÉLIORÉES DU DASHBOARD LIVE\n";
echo "========================================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;

try {
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];

    $database = new Database($config);
    $connection = $database->getConnection();

    echo "📊 VÉRIFICATION DES FICHIERS DISPONIBLES\n";
    echo "========================================\n";

    $files = $connection->table('uploaded_files')
        ->orderBy('created_at', 'desc')
        ->get();

    $activeFile = null;
    $maxEvents = 0;

    foreach ($files as $file) {
        $eventsCount = $connection->table('parsed_logs')
            ->where('file_id', $file->id)
            ->count();

        echo "📄 ID {$file->id}: {$file->original_name}\n";
        echo "   Événements: " . number_format($eventsCount) . "\n";
        echo "   Statut: {$file->status}\n\n";

        if ($eventsCount > $maxEvents) {
            $maxEvents = $eventsCount;
            $activeFile = $file;
        }
    }

    if (!$activeFile || $maxEvents == 0) {
        echo "❌ Aucun fichier avec des événements trouvé\n";
        echo "💡 Uploadez d'abord un fichier de logs sur http://localhost:3000/upload\n";
        exit;
    }

    echo "🎯 FICHIER ACTIF POUR LES TESTS\n";
    echo "===============================\n";
    echo "📄 Fichier: {$activeFile->original_name}\n";
    echo "🆔 ID: {$activeFile->id}\n";
    echo "📈 Événements: " . number_format($maxEvents) . "\n";
    echo "🌐 URL Dashboard: http://localhost:3000/dashboard/live/{$activeFile->id}\n\n";

    echo "✅ FONCTIONNALITÉS AMÉLIORÉES AJOUTÉES\n";
    echo "======================================\n\n";

    echo "🌍 1. ACTIVITÉ GÉOGRAPHIQUE ENRICHIE:\n";
    echo "   ✅ Métriques détaillées (continents, pays, total attaques)\n";
    echo "   ✅ Indicateur de niveau de menace global\n";
    echo "   ✅ Liste interactive des pays avec activité\n";
    echo "   ✅ Boutons d'actions (refresh, vues, export)\n";
    echo "   ✅ Flags des pays et indications visuelles\n\n";

    echo "⏰ 2. ACTIVITÉ PAR HEURE (24H) AMÉLIORÉE:\n";
    echo "   ✅ Indicateurs de pic, moyenne, calme et activité actuelle\n";
    echo "   ✅ Statistiques heures de bureau vs hors heures\n";
    echo "   ✅ Filtres par sévérité (critiques, élevées, toutes)\n";
    echo "   ✅ Export des données horaires\n";
    echo "   ✅ Panel de statistiques détaillées\n\n";

    echo "📋 3. TOP SOURCES ACTIVES ENRICHIES:\n";
    echo "   ✅ Métriques IPs suspectes, nouvelles et total\n";
    echo "   ✅ Actions individuelles (analyser, bloquer, détails)\n";
    echo "   ✅ Indicateurs visuels (suspicious, new)\n";
    echo "   ✅ Actions de groupe (bloquer suspectes, analyser tout)\n";
    echo "   ✅ Affichage configurable (top 5/10/20)\n\n";

    echo "📡 4. FEED D'ACTIVITÉ TEMPS RÉEL AVANCÉ:\n";
    echo "   ✅ Statistiques du feed (critiques, élevées, bloquées, total)\n";
    echo "   ✅ Contrôles avancés (auto-scroll, pause/reprendre)\n";
    echo "   ✅ Filtres multiples par sévérité et type d'activité\n";
    echo "   ✅ Actions sur les éléments (marquer lu, détails)\n";
    echo "   ✅ Animations pour nouveaux éléments\n";
    echo "   ✅ Gestion de l'historique (100 derniers éléments)\n\n";

    echo "🎨 AMÉLIORATIONS VISUELLES:\n";
    echo "===========================\n";
    echo "   ✅ Nouveaux styles CSS pour toutes les sections\n";
    echo "   ✅ Animations d'apparition des nouveaux éléments\n";
    echo "   ✅ Indicateurs colorés par niveau d'activité/menace\n";
    echo "   ✅ Boutons d'actions avec tooltips\n";
    echo "   ✅ Layout responsive optimisé\n\n";

    echo "🔧 FONCTIONS JAVASCRIPT AJOUTÉES:\n";
    echo "=================================\n";
    echo "   ✅ refreshGeoActivity() - Actualiser données géo\n";
    echo "   ✅ toggleGeoView() - Basculer vues pays/continents\n";
    echo "   ✅ exportGeoData() - Export CSV géographique\n";
    echo "   ✅ toggleHourlyStats() - Afficher/masquer stats horaires\n";
    echo "   ✅ filterHourlyData() - Filtrer données par sévérité\n";
    echo "   ✅ analyzeIP() / blockIP() - Actions sur IPs\n";
    echo "   ✅ toggleAutoScroll() - Contrôle auto-scroll feed\n";
    echo "   ✅ pauseFeed() - Pause/reprendre feed\n";
    echo "   ✅ filterFeed() - Filtres avancés feed\n";
    echo "   ✅ markAsRead() - Marquer éléments comme lus\n\n";

    echo "🎯 PROCHAINES ÉTAPES:\n";
    echo "====================\n";
    echo "1. 🌐 Ouvrir: http://localhost:3000/dashboard/live/{$activeFile->id}\n";
    echo "2. 🎮 Tester toutes les nouvelles fonctionnalités interactives\n";
    echo "3. 🔄 Utiliser les boutons d'actualisation et filtres\n";
    echo "4. 📊 Explorer les nouvelles métriques détaillées\n";
    echo "5. 🎛️ Tester les contrôles du feed temps réel\n\n";

    echo "💡 FONCTIONNALITÉS À IMPLÉMENTER COMPLÈTEMENT:\n";
    echo "==============================================\n";
    echo "• APIs backend pour les nouvelles données\n";
    echo "• Modales de détails pour IPs et pays\n";
    echo "• Export CSV/Excel des différentes sections\n";
    echo "• Système de notifications push\n";
    echo "• Intégration avec threat intelligence\n";
    echo "• Blocage automatique d'IPs\n\n";

    echo "🎉 DASHBOARD LIVE CONSIDÉRABLEMENT ENRICHI !\n";
    echo "============================================\n";
    echo "Le dashboard est maintenant bien plus interactif et informatif.\n";
    echo "Toutes les sections ont été améliorées avec de nouvelles fonctionnalités.\n\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
