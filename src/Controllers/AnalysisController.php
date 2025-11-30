<?php

namespace DataOPS\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use DataOPS\Services\EnrichmentService;
use DataOPS\Core\Database;
use Slim\Views\Twig;

class AnalysisController
{
    private Twig $twig;
    private Database $database;
    private EnrichmentService $enrichmentService;

    public function __construct(Twig $twig, Database $database, EnrichmentService $enrichmentService)
    {
        $this->twig = $twig;
        $this->database = $database;
        $this->enrichmentService = $enrichmentService;
    }

    public function index(Request $request, Response $response): Response
    {
        $connection = $this->database->getConnection();

        $files = $connection->table('uploaded_files')
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->twig->render($response, 'analysis/index.twig', [
            'title' => 'Analyses de logs',
            'files' => $files
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $connection = $this->database->getConnection();

        $file = $connection->table('uploaded_files')->find($fileId);
        if (!$file) {
            throw new \Slim\Exception\HttpNotFoundException($request);
        }

        // Statistiques de base
        $stats = $connection->table('parsed_logs')
            ->select([
                $connection->raw('COUNT(*) as total_events'),
                $connection->raw('COUNT(DISTINCT src_ip) as unique_sources'),
                $connection->raw('COUNT(DISTINCT dst_ip) as unique_targets'),
                $connection->raw('MIN(timestamp) as first_event'),
                $connection->raw('MAX(timestamp) as last_event')
            ])
            ->where('file_id', $fileId)
            ->first();

        return $this->twig->render($response, 'analysis/show.twig', [
            'title' => "Analyse: {$file->original_name}",
            'file' => $file,
            'stats' => $stats,
            'fileId' => $fileId
        ]);
    }

    public function enrich(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $connection = $this->database->getConnection();

        try {
            // Mettre à jour le statut
            $connection->table('uploaded_files')
                ->where('id', $fileId)
                ->update(['status' => 'enriching', 'updated_at' => now()]);

            // Récupérer toutes les IPs uniques
            $ips = $connection->table('parsed_logs')
                ->where('file_id', $fileId)
                ->whereNotNull('src_ip')
                ->distinct()
                ->pluck('src_ip')
                ->toArray();

            // Enrichir les IPs par batch
            $batchSize = 50;
            $enrichedCount = 0;

            for ($i = 0; $i < count($ips); $i += $batchSize) {
                $batch = array_slice($ips, $i, $batchSize);
                $enrichments = $this->enrichmentService->batchEnrichIPs($batch);

                foreach ($enrichments as $ip => $data) {
                    // Sauvegarder les données GeoIP
                    if (isset($data['geoip']) && $data['geoip']) {
                        $geoData = $data['geoip'];
                        $connection->table('geoip_enrichment')
                            ->updateOrInsert(
                                ['ip_address' => $ip],
                                array_merge($geoData, [
                                    'ip_address' => $ip,
                                    'cached_at' => now(),
                                    'updated_at' => now()
                                ])
                            );
                    }

                    // Sauvegarder la réputation
                    if (isset($data['reputation']) && $data['reputation']['status'] !== 'unknown') {
                        $connection->table('ip_reputation')
                            ->updateOrInsert(
                                ['ip_address' => $ip],
                                [
                                    'ip_address' => $ip,
                                    'reputation' => $data['reputation']['status'],
                                    'abuse_score' => $data['reputation']['sources']['abuseipdb']['abuse_confidence'] ?? 0,
                                    'threat_types' => json_encode($data['reputation']['sources']),
                                    'source' => 'mixed',
                                    'last_checked' => now(),
                                    'updated_at' => now()
                                ]
                            );
                    }

                    // Mettre à jour les logs avec les données d'enrichissement
                    $connection->table('parsed_logs')
                        ->where('file_id', $fileId)
                        ->where('src_ip', $ip)
                        ->update(['enrichment_data' => json_encode($data)]);

                    $enrichedCount++;
                }
            }

            // Enrichir avec MITRE ATT&CK
            $this->enrichWithMitre($fileId);

            // Mettre à jour le statut final
            $connection->table('uploaded_files')
                ->where('id', $fileId)
                ->update(['status' => 'enriched', 'updated_at' => now()]);

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => "Enrichissement terminé. $enrichedCount IPs enrichies.",
                'enriched_count' => $enrichedCount
            ]));

            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            $connection->table('uploaded_files')
                ->where('id', $fileId)
                ->update(['status' => 'error', 'updated_at' => now()]);

            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]));

            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    private function enrichWithMitre(int $fileId): void
    {
        $connection = $this->database->getConnection();

        $logs = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereNotNull('signature')
            ->get();

        foreach ($logs as $log) {
            $mitreData = $this->enrichmentService->enrichSignatureWithMITRE($log->signature);

            if ($mitreData) {
                // Insérer ou mettre à jour le mapping MITRE
                $connection->table('mitre_mapping')
                    ->updateOrInsert(
                        ['signature' => $log->signature],
                        array_merge($mitreData, [
                            'signature' => $log->signature,
                            'updated_at' => now()
                        ])
                    );
            }
        }
    }
}
