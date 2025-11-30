<?php

use DataOPS\Controllers\HomeController;
use DataOPS\Controllers\UploadController;
use DataOPS\Controllers\AnalysisController;
use DataOPS\Controllers\DetailedAnalysisController;
use DataOPS\Controllers\LiveDashboardController;
use DataOPS\Controllers\VisualizationController;
use DataOPS\Controllers\ApiController;

return function ($app) {
    // Route principale
    $app->get('/', [HomeController::class, 'index'])->setName('home');

    // Routes d'upload
    $app->get('/upload', [UploadController::class, 'showForm'])->setName('upload.form');
    $app->post('/upload', [UploadController::class, 'handleUpload'])->setName('upload.process');
    $app->get('/upload/progress/{id}', [UploadController::class, 'getProgress'])->setName('upload.progress');

    // Routes d'analyse - ORDRE IMPORTANT : statiques d'abord, puis variables
    $app->get('/analysis', [AnalysisController::class, 'index'])->setName('analysis.index');

    // Routes d'analyse détaillée (statiques d'abord)
    $app->get('/analysis/detailed', [DetailedAnalysisController::class, 'index'])->setName('analysis.detailed.index');
    $app->get('/analysis/detailed/{id}', [DetailedAnalysisController::class, 'showDetailedAnalysis'])->setName('analysis.detailed.show');
    $app->get('/analysis/detailed/{id}/export/{format}', [DetailedAnalysisController::class, 'exportAnalysis'])->setName('analysis.detailed.export');

    // Routes d'analyse générale (variables après)
    $app->get('/analysis/{id}', [AnalysisController::class, 'show'])->setName('analysis.show');
    $app->post('/analysis/{id}/enrich', [AnalysisController::class, 'enrich'])->setName('analysis.enrich');

    // Routes de visualisation
    $app->get('/visualization', [VisualizationController::class, 'index'])->setName('visualization.index');
    $app->get('/visualization/dashboard/{id}', [VisualizationController::class, 'dashboard'])->setName('visualization.dashboard');

    // Routes du dashboard temps réel
    $app->get('/dashboard/live/{id}', [LiveDashboardController::class, 'showLiveDashboard'])->setName('dashboard.live');

    // API Routes
    $app->group('/api/v1', function ($group) {
        // Données pour les graphiques
        $group->get('/data/timeseries/{id}', [ApiController::class, 'getTimeSeries']);
        $group->get('/data/heatmap/{id}', [ApiController::class, 'getHeatmap']);
        $group->get('/data/topsources/{id}', [ApiController::class, 'getTopSources']);
        $group->get('/data/topports/{id}', [ApiController::class, 'getTopPorts']);
        $group->get('/data/geomap/{id}', [ApiController::class, 'getGeoData']);
        $group->get('/data/attacks/{id}', [ApiController::class, 'getAttackTypes']);
        $group->get('/data/network/{id}', [ApiController::class, 'getNetworkGraph']);
        $group->get('/data/timeline/{id}', [ApiController::class, 'getTimeline']);
        $group->get('/data/correlation/{id}', [ApiController::class, 'getCorrelation']);
        $group->get('/data/mitre/{id}', [ApiController::class, 'getMitreData']);

        // Statistiques
        $group->get('/stats/{id}', [ApiController::class, 'getStats']);

        // Détails d'événements
        $group->get('/events/{id}/details', [DetailedAnalysisController::class, 'getEventDetails']);

        // Log de progression
        $group->get('/analysis/progress', [\DataOPS\Controllers\DetailedAnalysisController::class, 'getProgressLog']);
        $group->delete('/analysis/progress', [\DataOPS\Controllers\DetailedAnalysisController::class, 'clearProgressLog']);

        // Export
        $group->get('/export/{id}/{format}', [ApiController::class, 'exportData']);

        // APIs Dashboard Temps Réel
        $group->get('/live/metrics/{id}', [LiveDashboardController::class, 'getLiveMetrics']);
        $group->get('/live/stream/{id}', [LiveDashboardController::class, 'streamMetrics']);
        $group->get('/live/events/{id}', [LiveDashboardController::class, 'getRecentEvents']);
        $group->get('/live/activity/{id}', [LiveDashboardController::class, 'getActivityFeed']);
    });
};
