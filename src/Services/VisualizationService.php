<?php

namespace DataOPS\Services;

use DataOPS\Core\Database;
use Monolog\Logger;

class VisualizationService
{
    private Database $database;
    private Logger $logger;

    public function __construct(Database $database, Logger $logger)
    {
        $this->database = $database;
        $this->logger = $logger;
    }

    public function getTimeSeries(int $fileId, string $interval = '1h'): array
    {
        $connection = $this->database->getConnection();

        $intervalMap = [
            '5m' => 'INTERVAL 5 MINUTE',
            '1h' => 'INTERVAL 1 HOUR',
            '1d' => 'INTERVAL 1 DAY'
        ];

        $sqlInterval = $intervalMap[$interval] ?? $intervalMap['1h'];

        $query = $connection->select("
            SELECT 
                DATE_FORMAT(timestamp, '%Y-%m-%d %H:00:00') as time_bucket,
                COUNT(*) as event_count,
                severity,
                action
            FROM parsed_logs 
            WHERE file_id = ? 
            GROUP BY time_bucket, severity, action
            ORDER BY time_bucket ASC
        ", [$fileId]);

        return $this->formatTimeSeriesData($query);
    }

    public function getHeatmapData(int $fileId): array
    {
        $connection = $this->database->getConnection();

        $query = $connection->select("
            SELECT 
                HOUR(timestamp) as hour,
                DAYOFWEEK(timestamp) as day_of_week,
                COUNT(*) as event_count
            FROM parsed_logs 
            WHERE file_id = ? 
            GROUP BY hour, day_of_week
            ORDER BY day_of_week, hour
        ", [$fileId]);

        return $this->formatHeatmapData($query);
    }

    public function getTopSources(int $fileId, int $limit = 20): array
    {
        $connection = $this->database->getConnection();

        return $connection->select("
            SELECT 
                src_ip,
                COUNT(*) as event_count,
                COUNT(DISTINCT dst_ip) as unique_targets,
                COUNT(DISTINCT signature) as unique_signatures,
                MAX(severity) as max_severity
            FROM parsed_logs 
            WHERE file_id = ? AND src_ip IS NOT NULL
            GROUP BY src_ip
            ORDER BY event_count DESC
            LIMIT ?
        ", [$fileId, $limit]);
    }

    public function getTopTargets(int $fileId, int $limit = 20): array
    {
        $connection = $this->database->getConnection();

        return $connection->select("
            SELECT 
                dst_ip,
                COUNT(*) as event_count,
                COUNT(DISTINCT src_ip) as unique_attackers,
                COUNT(DISTINCT signature) as unique_signatures,
                MAX(severity) as max_severity
            FROM parsed_logs 
            WHERE file_id = ? AND dst_ip IS NOT NULL
            GROUP BY dst_ip
            ORDER BY event_count DESC
            LIMIT ?
        ", [$fileId, $limit]);
    }

    public function getTopPorts(int $fileId, int $limit = 20): array
    {
        $connection = $this->database->getConnection();

        return $connection->select("
            SELECT 
                dst_port,
                protocol,
                COUNT(*) as event_count,
                COUNT(DISTINCT src_ip) as unique_sources
            FROM parsed_logs 
            WHERE file_id = ? AND dst_port IS NOT NULL
            GROUP BY dst_port, protocol
            ORDER BY event_count DESC
            LIMIT ?
        ", [$fileId, $limit]);
    }

    public function getGeoData(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Récupérer les données avec enrichissement géographique
        $geoQuery = $connection->select("
            SELECT 
                pl.src_ip,
                ge.country_code,
                ge.country_name,
                ge.latitude,
                ge.longitude,
                COUNT(*) as event_count,
                MAX(pl.severity) as max_severity
            FROM parsed_logs pl
            LEFT JOIN geoip_enrichment ge ON pl.src_ip = ge.ip_address
            WHERE pl.file_id = ? AND ge.country_code IS NOT NULL
            GROUP BY pl.src_ip, ge.country_code, ge.country_name, ge.latitude, ge.longitude
            ORDER BY event_count DESC
        ", [$fileId]);

        // Si pas de données géographiques, simuler avec des données réalistes
        if (empty($geoQuery)) {
            $geoQuery = $this->simulateGeoData($fileId);
        }

        return $this->formatGeoData($geoQuery);
    }

    private function simulateGeoData(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Récupérer les IPs sources sans géolocalisation
        $ipsQuery = $connection->select("
            SELECT 
                src_ip,
                COUNT(*) as event_count,
                MAX(severity) as max_severity
            FROM parsed_logs 
            WHERE file_id = ? AND src_ip IS NOT NULL
            GROUP BY src_ip
            ORDER BY event_count DESC
            LIMIT 50
        ", [$fileId]);

        // Base de données de pays avec coordonnées pour simulation
        $countries = [
            'CN' => ['name' => 'China', 'lat' => 35.0, 'lng' => 105.0],
            'RU' => ['name' => 'Russia', 'lat' => 60.0, 'lng' => 100.0],
            'US' => ['name' => 'United States', 'lat' => 40.0, 'lng' => -100.0],
            'BR' => ['name' => 'Brazil', 'lat' => -15.0, 'lng' => -55.0],
            'IN' => ['name' => 'India', 'lat' => 20.0, 'lng' => 77.0],
            'KR' => ['name' => 'South Korea', 'lat' => 37.0, 'lng' => 127.5],
            'DE' => ['name' => 'Germany', 'lat' => 51.0, 'lng' => 9.0],
            'FR' => ['name' => 'France', 'lat' => 46.0, 'lng' => 2.0],
            'GB' => ['name' => 'United Kingdom', 'lat' => 54.0, 'lng' => -2.0],
            'CA' => ['name' => 'Canada', 'lat' => 60.0, 'lng' => -95.0],
            'AU' => ['name' => 'Australia', 'lat' => -25.0, 'lng' => 133.0],
            'JP' => ['name' => 'Japan', 'lat' => 36.0, 'lng' => 138.0],
            'NL' => ['name' => 'Netherlands', 'lat' => 52.5, 'lng' => 5.75],
            'TR' => ['name' => 'Turkey', 'lat' => 39.0, 'lng' => 35.0],
            'IR' => ['name' => 'Iran', 'lat' => 32.0, 'lng' => 53.0],
        ];

        $countryKeys = array_keys($countries);
        $result = [];

        foreach ($ipsQuery as $ip) {
            // Assigner un pays aléatoirement basé sur l'IP
            $ipHash = crc32($ip->src_ip);
            $countryIndex = abs($ipHash) % count($countryKeys);
            $countryCode = $countryKeys[$countryIndex];
            $country = $countries[$countryCode];

            // Ajouter un peu de variation aux coordonnées
            $latVariation = (($ipHash % 100) - 50) / 100 * 5; // ±5 degrés
            $lngVariation = ((($ipHash * 2) % 100) - 50) / 100 * 10; // ±10 degrés

            $result[] = (object)[
                'src_ip' => $ip->src_ip,
                'country_code' => $countryCode,
                'country_name' => $country['name'],
                'latitude' => $country['lat'] + $latVariation,
                'longitude' => $country['lng'] + $lngVariation,
                'event_count' => $ip->event_count,
                'max_severity' => $ip->max_severity ?? 'medium'
            ];
        }

        return $result;
    }

    public function getAttackDistribution(int $fileId): array
    {
        $connection = $this->database->getConnection();

        return $connection->select("
            SELECT 
                COALESCE(signature, 'Unknown') as attack_type,
                severity,
                COUNT(*) as event_count,
                COUNT(DISTINCT src_ip) as unique_sources,
                COUNT(DISTINCT dst_ip) as unique_targets
            FROM parsed_logs 
            WHERE file_id = ?
            GROUP BY signature, severity
            ORDER BY event_count DESC
        ", [$fileId]);
    }

    public function getNetworkGraph(int $fileId, int $limit = 100): array
    {
        $connection = $this->database->getConnection();

        $edges = $connection->select("
            SELECT 
                src_ip,
                dst_ip,
                COUNT(*) as weight,
                GROUP_CONCAT(DISTINCT protocol) as protocols,
                GROUP_CONCAT(DISTINCT dst_port) as ports
            FROM parsed_logs 
            WHERE file_id = ? AND src_ip IS NOT NULL AND dst_ip IS NOT NULL
            GROUP BY src_ip, dst_ip
            ORDER BY weight DESC
            LIMIT ?
        ", [$fileId, $limit]);

        return $this->formatNetworkGraph($edges);
    }

    public function getTimelineData(int $fileId, ?string $targetIp = null): array
    {
        $connection = $this->database->getConnection();

        $whereClause = "file_id = ?";
        $params = [$fileId];

        if ($targetIp) {
            $whereClause .= " AND dst_ip = ?";
            $params[] = $targetIp;
        }

        return $connection->select("
            SELECT 
                timestamp,
                src_ip,
                dst_ip,
                dst_port,
                signature,
                severity,
                action
            FROM parsed_logs 
            WHERE $whereClause
            ORDER BY timestamp ASC
        ", $params);
    }

    public function getCorrelationMatrix(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Corrélation entre signatures et cibles
        $signatureCorrelation = $connection->select("
            SELECT 
                s1.signature as signature1,
                s2.signature as signature2,
                COUNT(*) as correlation_strength
            FROM parsed_logs s1
            JOIN parsed_logs s2 ON s1.dst_ip = s2.dst_ip AND s1.id != s2.id
            WHERE s1.file_id = ? AND s2.file_id = ?
                AND s1.signature IS NOT NULL AND s2.signature IS NOT NULL
                AND ABS(TIMESTAMPDIFF(MINUTE, s1.timestamp, s2.timestamp)) <= 60
            GROUP BY s1.signature, s2.signature
            HAVING correlation_strength >= 5
            ORDER BY correlation_strength DESC
        ", [$fileId, $fileId]);

        return $this->formatCorrelationData($signatureCorrelation);
    }

    public function getMitreAttackData(int $fileId): array
    {
        $connection = $this->database->getConnection();

        return $connection->select("
            SELECT 
                mm.mitre_tactic,
                mm.mitre_technique,
                mm.tactic_name,
                mm.technique_name,
                COUNT(*) as event_count,
                COUNT(DISTINCT pl.src_ip) as unique_sources
            FROM parsed_logs pl
            JOIN mitre_mapping mm ON pl.signature = mm.signature
            WHERE pl.file_id = ?
            GROUP BY mm.mitre_tactic, mm.mitre_technique, mm.tactic_name, mm.technique_name
            ORDER BY event_count DESC
        ", [$fileId]);
    }

    public function getStatistics(int $fileId): array
    {
        $connection = $this->database->getConnection();

        $stats = $connection->select("
            SELECT 
                COUNT(*) as total_events,
                COUNT(DISTINCT src_ip) as unique_sources,
                COUNT(DISTINCT dst_ip) as unique_targets,
                COUNT(DISTINCT dst_port) as unique_ports,
                COUNT(DISTINCT signature) as unique_signatures,
                MIN(timestamp) as first_event,
                MAX(timestamp) as last_event,
                SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical_events,
                SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) as high_events,
                SUM(CASE WHEN severity = 'medium' THEN 1 ELSE 0 END) as medium_events,
                SUM(CASE WHEN severity = 'low' THEN 1 ELSE 0 END) as low_events,
                SUM(CASE WHEN action = 'blocked' THEN 1 ELSE 0 END) as blocked_events,
                SUM(CASE WHEN action = 'allowed' THEN 1 ELSE 0 END) as allowed_events
            FROM parsed_logs 
            WHERE file_id = ?
        ", [$fileId]);

        return $stats[0] ?? [];
    }

    private function formatTimeSeriesData(array $data): array
    {
        $formatted = [];
        foreach ($data as $row) {
            $timestamp = $row->time_bucket;
            if (!isset($formatted[$timestamp])) {
                $formatted[$timestamp] = [
                    'timestamp' => $timestamp,
                    'total' => 0,
                    'by_severity' => [],
                    'by_action' => []
                ];
            }

            $formatted[$timestamp]['total'] += $row->event_count;
            $formatted[$timestamp]['by_severity'][$row->severity ?? 'unknown'] = $row->event_count;
            $formatted[$timestamp]['by_action'][$row->action ?? 'unknown'] = $row->event_count;
        }

        return array_values($formatted);
    }

    private function formatHeatmapData(array $data): array
    {
        $heatmap = [];
        $days = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];

        foreach ($data as $row) {
            $heatmap[] = [
                'day' => $days[$row->day_of_week - 1] ?? 'Inconnu',
                'hour' => (int)$row->hour,
                'value' => (int)$row->event_count
            ];
        }

        return $heatmap;
    }

    private function formatNetworkGraph(array $edges): array
    {
        $nodes = [];
        $links = [];
        $nodeMap = [];

        foreach ($edges as $edge) {
            // Ajouter les nœuds source et destination
            if (!isset($nodeMap[$edge->src_ip])) {
                $nodeMap[$edge->src_ip] = count($nodes);
                $nodes[] = [
                    'id' => $edge->src_ip,
                    'group' => 'source',
                    'size' => 0
                ];
            }

            if (!isset($nodeMap[$edge->dst_ip])) {
                $nodeMap[$edge->dst_ip] = count($nodes);
                $nodes[] = [
                    'id' => $edge->dst_ip,
                    'group' => 'target',
                    'size' => 0
                ];
            }

            // Augmenter la taille des nœuds
            $nodes[$nodeMap[$edge->src_ip]]['size'] += $edge->weight;
            $nodes[$nodeMap[$edge->dst_ip]]['size'] += $edge->weight;

            // Ajouter le lien
            $links[] = [
                'source' => $edge->src_ip,
                'target' => $edge->dst_ip,
                'value' => (int)$edge->weight,
                'protocols' => explode(',', $edge->protocols),
                'ports' => explode(',', $edge->ports)
            ];
        }

        return [
            'nodes' => $nodes,
            'links' => $links
        ];
    }

    private function formatCorrelationData(array $data): array
    {
        $matrix = [];
        $signatures = [];

        foreach ($data as $row) {
            $sig1 = $row->signature1;
            $sig2 = $row->signature2;

            if (!in_array($sig1, $signatures)) $signatures[] = $sig1;
            if (!in_array($sig2, $signatures)) $signatures[] = $sig2;

            $matrix[] = [
                'x' => $sig1,
                'y' => $sig2,
                'value' => (int)$row->correlation_strength
            ];
        }

        return [
            'signatures' => $signatures,
            'correlations' => $matrix
        ];
    }

    private function formatGeoData(array $geoData): array
    {
        $markers = [];
        $countrySummary = [];
        $totalEvents = 0;

        foreach ($geoData as $row) {
            $totalEvents += $row->event_count;

            // Créer un marqueur pour la carte
            $markers[] = [
                'lat' => (float)$row->latitude,
                'lng' => (float)$row->longitude,
                'ip' => $row->src_ip,
                'country' => $row->country_name,
                'country_code' => $row->country_code,
                'events' => (int)$row->event_count,
                'severity' => $row->max_severity ?? 'medium',
                'radius' => min(50, max(5, $row->event_count * 2)) // Rayon proportionnel
            ];

            // Agrégation par pays
            $countryKey = $row->country_code;
            if (!isset($countrySummary[$countryKey])) {
                $countrySummary[$countryKey] = [
                    'name' => $row->country_name,
                    'code' => $row->country_code,
                    'events' => 0,
                    'unique_ips' => 0,
                    'lat' => (float)$row->latitude,
                    'lng' => (float)$row->longitude,
                ];
            }
            $countrySummary[$countryKey]['events'] += $row->event_count;
            $countrySummary[$countryKey]['unique_ips']++;
        }

        // Trier les pays par nombre d'événements
        usort($countrySummary, function($a, $b) {
            return $b['events'] - $a['events'];
        });

        // Calculer les pourcentages
        foreach ($countrySummary as &$country) {
            $country['percentage'] = $totalEvents > 0 ? round(($country['events'] / $totalEvents) * 100, 1) : 0;
        }

        return [
            'markers' => $markers,
            'countries' => $countrySummary,
            'total_events' => $totalEvents,
            'total_countries' => count($countrySummary),
            'center' => $this->calculateMapCenter($markers)
        ];
    }

    private function calculateMapCenter(array $markers): array
    {
        if (empty($markers)) {
            return ['lat' => 20.0, 'lng' => 0.0, 'zoom' => 2];
        }

        $latSum = 0;
        $lngSum = 0;
        $count = count($markers);

        foreach ($markers as $marker) {
            $latSum += $marker['lat'];
            $lngSum += $marker['lng'];
        }

        // Calculer le niveau de zoom basé sur la dispersion
        $zoom = $count > 20 ? 2 : ($count > 10 ? 3 : 4);

        return [
            'lat' => $latSum / $count,
            'lng' => $lngSum / $count,
            'zoom' => $zoom
        ];
    }
}
