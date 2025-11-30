<?php

namespace DataOPS\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use DataOPS\Services\VisualizationService;

class ApiController
{
    private VisualizationService $visualizationService;

    public function __construct(VisualizationService $visualizationService)
    {
        $this->visualizationService = $visualizationService;
    }

    public function getTimeSeries(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $params = $request->getQueryParams();
        $interval = $params['interval'] ?? '1h';

        $data = $this->visualizationService->getTimeSeries($fileId, $interval);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getHeatmap(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $data = $this->visualizationService->getHeatmapData($fileId);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getTopSources(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $params = $request->getQueryParams();
        $limit = (int)($params['limit'] ?? 20);

        $data = $this->visualizationService->getTopSources($fileId, $limit);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getTopPorts(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $params = $request->getQueryParams();
        $limit = (int)($params['limit'] ?? 20);

        $data = $this->visualizationService->getTopPorts($fileId, $limit);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getGeoData(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $data = $this->visualizationService->getGeoData($fileId);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getAttackTypes(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $data = $this->visualizationService->getAttackDistribution($fileId);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getNetworkGraph(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $params = $request->getQueryParams();
        $limit = (int)($params['limit'] ?? 100);

        $data = $this->visualizationService->getNetworkGraph($fileId, $limit);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getTimeline(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $params = $request->getQueryParams();
        $targetIp = $params['target_ip'] ?? null;

        $data = $this->visualizationService->getTimelineData($fileId, $targetIp);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getCorrelation(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $data = $this->visualizationService->getCorrelationMatrix($fileId);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getMitreData(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $data = $this->visualizationService->getMitreAttackData($fileId);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getStats(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $data = $this->visualizationService->getStatistics($fileId);

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function exportData(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $format = $args['format'];

        // TODO: Implémenter l'export en différents formats (CSV, JSON, PDF)

        $response->getBody()->write(json_encode(['message' => 'Export functionality coming soon']));
        return $response->withHeader('Content-Type', 'application/json');
    }
}
