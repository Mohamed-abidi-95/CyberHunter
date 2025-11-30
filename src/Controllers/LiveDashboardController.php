<?php

namespace DataOPS\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use DataOPS\Core\Database;
use DataOPS\Services\LiveMetricsService;
use Slim\Views\Twig;

class LiveDashboardController
{
    private Database $database;
    private LiveMetricsService $liveMetricsService;
    private Twig $twig;

    public function __construct(Database $database, LiveMetricsService $liveMetricsService, Twig $twig)
    {
        $this->database = $database;
        $this->liveMetricsService = $liveMetricsService;
        $this->twig = $twig;
    }

    public function showLiveDashboard(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $connection = $this->database->getConnection();

        $file = $connection->table('uploaded_files')->find($fileId);
        if (!$file) {
            throw new \Slim\Exception\HttpNotFoundException($request);
        }

        return $this->twig->render($response, 'dashboard/live.twig', [
            'title' => 'Dashboard Temps Réel',
            'file' => $file
        ]);
    }

    public function streamMetrics(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];

        // Configuration Server-Sent Events
        $response = $response
            ->withHeader('Content-Type', 'text/event-stream')
            ->withHeader('Cache-Control', 'no-cache')
            ->withHeader('Connection', 'keep-alive')
            ->withHeader('Access-Control-Allow-Origin', '*')
            ->withHeader('Access-Control-Allow-Headers', 'Cache-Control');

        // Stream de données en temps réel
        $stream = $response->getBody();

        // Envoyer les données initiales
        $metrics = $this->liveMetricsService->getLiveMetrics($fileId);
        $stream->write("data: " . json_encode($metrics) . "\n\n");

        // Simulation de mise à jour continue (en production, ceci serait géré différemment)
        for ($i = 0; $i < 10; $i++) {
            sleep(2); // Attendre 2 secondes

            // Obtenir les nouvelles métriques
            $metrics = $this->liveMetricsService->getLiveMetrics($fileId);
            $metrics['timestamp'] = time();
            $metrics['heartbeat'] = $i + 1;

            // Envoyer les données
            $stream->write("data: " . json_encode($metrics) . "\n\n");

            // Flush pour envoyer immédiatement
            if (ob_get_level()) {
                ob_flush();
            }
            flush();
        }

        return $response;
    }

    public function getLiveMetrics(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $metrics = $this->liveMetricsService->getLiveMetrics($fileId);

        $response->getBody()->write(json_encode($metrics));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getRecentEvents(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $params = $request->getQueryParams();
        $since = $params['since'] ?? null;

        $events = $this->liveMetricsService->getRecentEvents($fileId, $since);

        $response->getBody()->write(json_encode($events));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getActivityFeed(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $feed = $this->liveMetricsService->getActivityFeed($fileId);

        $response->getBody()->write(json_encode($feed));
        return $response->withHeader('Content-Type', 'application/json');
    }
}
