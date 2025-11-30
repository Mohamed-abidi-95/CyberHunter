<?php

namespace DataOPS\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use DataOPS\Core\Database;
use DataOPS\Services\LogAnalysisService;
use Slim\Views\Twig;

class DetailedAnalysisController
{
    private Twig $twig;
    private Database $database;
    private LogAnalysisService $analysisService;

    public function __construct(Twig $twig, Database $database, LogAnalysisService $analysisService)
    {
        $this->twig = $twig;
        $this->database = $database;
        $this->analysisService = $analysisService;
    }

    public function index(Request $request, Response $response): Response
    {
        $connection = $this->database->getConnection();

        $files = $connection->table('uploaded_files')
            ->where('status', '!=', 'uploaded')
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->twig->render($response, 'analysis/detailed.twig', [
            'title' => 'Analyse détaillée des événements',
            'files' => $files
        ]);
    }

    public function showDetailedAnalysis(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $connection = $this->database->getConnection();

        $file = $connection->table('uploaded_files')->find($fileId);
        if (!$file) {
            throw new \Slim\Exception\HttpNotFoundException($request);
        }

        // Paramètres de pagination et filtres
        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = min(100, max(10, (int)($params['per_page'] ?? 25)));
        $severityFilter = $params['severity'] ?? null;
        $actionFilter = $params['action'] ?? null;
        $sourceFilter = $params['source_ip'] ?? null;
        $destinationFilter = $params['destination_ip'] ?? null;
        $signatureFilter = $params['signature'] ?? null;
        $startDate = $params['start_date'] ?? null;
        $endDate = $params['end_date'] ?? null;

        // Construction de la requête avec filtres
        $query = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->orderBy('timestamp', 'desc');

        if ($severityFilter) {
            $query->where('severity', $severityFilter);
        }
        if ($actionFilter) {
            $query->where('action', $actionFilter);
        }
        if ($sourceFilter) {
            $query->where('src_ip', 'like', "%$sourceFilter%");
        }
        if ($destinationFilter) {
            $query->where('dst_ip', 'like', "%$destinationFilter%");
        }
        if ($signatureFilter) {
            $query->where('signature', 'like', "%$signatureFilter%");
        }
        if ($startDate) {
            $query->where('timestamp', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('timestamp', '<=', $endDate);
        }

        // Pagination
        $total = $query->count();
        $events = $query->offset(($page - 1) * $perPage)
                       ->limit($perPage)
                       ->get();

        // Statistiques pour les filtres
        $filters = $this->analysisService->getFilterOptions($fileId);

        // Analyse avancée des événements
        $analysis = $this->analysisService->performDetailedAnalysis($fileId, $params);

        return $this->twig->render($response, 'analysis/detailed_view.twig', [
            'title' => "Analyse détaillée: {$file->original_name}",
            'file' => $file,
            'events' => $events,
            'filters' => $filters,
            'analysis' => $analysis,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => ceil($total / $perPage)
            ],
            'current_filters' => $params
        ]);
    }

    public function exportAnalysis(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $format = $args['format'] ?? 'csv';

        $connection = $this->database->getConnection();
        $file = $connection->table('uploaded_files')->find($fileId);

        if (!$file) {
            throw new \Slim\Exception\HttpNotFoundException($request);
        }

        // Générer le rapport d'analyse
        $report = $this->analysisService->generateAnalysisReport($fileId, $format);

        // Enregistrer le progrès
        $this->analysisService->logProgress("Export analysis report for file {$file->original_name} in {$format} format");

        $filename = "analysis_report_{$file->original_name}_{$fileId}." . $format;

        $response = $response->withHeader('Content-Type', $this->getContentType($format))
                            ->withHeader('Content-Disposition', "attachment; filename=\"$filename\"");

        $response->getBody()->write($report);
        return $response;
    }

    public function getEventDetails(Request $request, Response $response, array $args): Response
    {
        $eventId = (int)$args['id'];
        $connection = $this->database->getConnection();

        $event = $connection->table('parsed_logs')
            ->leftJoin('geoip_enrichment as src_geo', 'parsed_logs.src_ip', '=', 'src_geo.ip_address')
            ->leftJoin('geoip_enrichment as dst_geo', 'parsed_logs.dst_ip', '=', 'dst_geo.ip_address')
            ->leftJoin('ip_reputation as src_rep', 'parsed_logs.src_ip', '=', 'src_rep.ip_address')
            ->leftJoin('ip_reputation as dst_rep', 'parsed_logs.dst_ip', '=', 'dst_rep.ip_address')
            ->leftJoin('mitre_mapping', 'parsed_logs.signature', '=', 'mitre_mapping.signature')
            ->select([
                'parsed_logs.*',
                'src_geo.country_name as src_country',
                'src_geo.city as src_city',
                'src_geo.latitude as src_lat',
                'src_geo.longitude as src_lng',
                'dst_geo.country_name as dst_country',
                'dst_geo.city as dst_city',
                'dst_geo.latitude as dst_lat',
                'dst_geo.longitude as dst_lng',
                'src_rep.reputation as src_reputation',
                'src_rep.abuse_score as src_abuse_score',
                'dst_rep.reputation as dst_reputation',
                'dst_rep.abuse_score as dst_abuse_score',
                'mitre_mapping.mitre_technique',
                'mitre_mapping.mitre_tactic',
                'mitre_mapping.technique_name',
                'mitre_mapping.tactic_name'
            ])
            ->where('parsed_logs.id', $eventId)
            ->first();

        if (!$event) {
            $response->getBody()->write(json_encode(['error' => 'Événement non trouvé']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
        }

        // Enrichir avec des analyses contextuelles
        $context = $this->analysisService->getEventContext($event);

        $response->getBody()->write(json_encode([
            'event' => $event,
            'context' => $context
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getProgressLog(Request $request, Response $response): Response
    {
        $progressLog = $this->analysisService->getProgressLog();
        $response->getBody()->write($progressLog);
        return $response->withHeader('Content-Type', 'text/plain; charset=utf-8');
    }

    public function clearProgressLog(Request $request, Response $response): Response
    {
        $this->analysisService->clearProgressLog();
        $response->getBody()->write(json_encode(['success' => true]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    private function getContentType(string $format): string
    {
        return match($format) {
            'csv' => 'text/csv',
            'json' => 'application/json',
            'pdf' => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            default => 'text/plain'
        };
    }
}
