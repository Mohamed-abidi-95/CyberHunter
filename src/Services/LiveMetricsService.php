<?php

namespace DataOPS\Services;

use DataOPS\Core\Database;
use Carbon\Carbon;

class LiveMetricsService
{
    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function getLiveMetrics(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Métriques de base
        $baseStats = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->selectRaw('
                COUNT(*) as total_events,
                COUNT(DISTINCT src_ip) as unique_sources,
                COUNT(DISTINCT dst_ip) as unique_targets,
                COUNT(DISTINCT dst_port) as unique_ports,
                SUM(CASE WHEN severity = "critical" THEN 1 ELSE 0 END) as critical_events,
                SUM(CASE WHEN severity = "high" THEN 1 ELSE 0 END) as high_events,
                SUM(CASE WHEN severity = "medium" THEN 1 ELSE 0 END) as medium_events,
                SUM(CASE WHEN severity = "low" THEN 1 ELSE 0 END) as low_events,
                MAX(timestamp) as last_event_time
            ')
            ->first();

        // Événements des dernières minutes (simulation d'activité récente)
        $recentActivity = $this->getRecentActivitySimulation($fileId);

        // Top sources en temps réel
        $topSources = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereNotNull('src_ip')
            ->selectRaw('src_ip, COUNT(*) as event_count')
            ->groupBy('src_ip')
            ->orderBy('event_count', 'desc')
            ->limit(5)
            ->get();

        // Activité par heure des dernières 24h (simulation)
        $hourlyActivity = $this->getHourlyActivityData($fileId);

        // Métriques géographiques en temps réel
        $geoMetrics = $this->getLiveGeoMetrics($fileId);

        return [
            'timestamp' => Carbon::now()->toISOString(),
            'file_id' => $fileId,
            'total_events' => (int)$baseStats->total_events,
            'unique_sources' => (int)$baseStats->unique_sources,
            'unique_targets' => (int)$baseStats->unique_targets,
            'unique_ports' => (int)$baseStats->unique_ports,
            'critical_events' => (int)$baseStats->critical_events,
            'high_events' => (int)$baseStats->high_events,
            'medium_events' => (int)$baseStats->medium_events,
            'low_events' => (int)$baseStats->low_events,
            'last_event_time' => $baseStats->last_event_time,
            'recent_activity' => $recentActivity,
            'top_sources' => $topSources->toArray(),
            'hourly_activity' => $hourlyActivity,
            'geo_metrics' => $geoMetrics,
            'threat_level' => $this->calculateThreatLevel($baseStats),
            'activity_score' => $this->calculateActivityScore($recentActivity)
        ];
    }

    private function getRecentActivitySimulation(int $fileId): array
    {
        // Simulation d'activité récente avec variation aléatoire
        $now = Carbon::now();
        $activity = [];

        for ($i = 0; $i < 12; $i++) { // Dernières 12 minutes
            $time = $now->copy()->subMinutes($i);
            $events = rand(0, 8); // 0-8 événements par minute

            $activity[] = [
                'time' => $time->format('H:i'),
                'timestamp' => $time->toISOString(),
                'events' => $events,
                'critical' => rand(0, min(2, $events)),
                'high' => rand(0, min(3, $events))
            ];
        }

        return array_reverse($activity); // Ordre chronologique
    }

    private function getHourlyActivityData(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Données réelles + simulation pour les heures récentes
        $realData = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->selectRaw('strftime("%H", timestamp) as hour, COUNT(*) as count')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->keyBy('hour')
            ->toArray();

        $hourlyData = [];
        $currentHour = Carbon::now()->hour;

        for ($h = 0; $h < 24; $h++) {
            $hour = str_pad($h, 2, '0', STR_PAD_LEFT);
            $baseCount = isset($realData[$hour]) ? $realData[$hour]->count : 0;

            // Ajouter une variation pour les heures récentes (simulation temps réel)
            $variation = 0;
            if ($h >= $currentHour - 2 && $h <= $currentHour) {
                $variation = rand(-2, 5); // Variation pour simuler l'activité temps réel
            }

            $hourlyData[] = [
                'hour' => $hour,
                'count' => max(0, $baseCount + $variation),
                'is_current' => $h == $currentHour
            ];
        }

        return $hourlyData;
    }

    private function getLiveGeoMetrics(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Simulation de métriques géographiques mises à jour
        $countries = ['DE', 'FR', 'GB', 'CA', 'US', 'CN', 'RU', 'IN'];
        $geoActivity = [];

        foreach ($countries as $country) {
            $geoActivity[] = [
                'country' => $country,
                'events' => rand(0, 10),
                'trend' => rand(-3, 5) // Tendance (+/- événements depuis dernière mise à jour)
            ];
        }

        return [
            'active_countries' => count(array_filter($geoActivity, fn($c) => $c['events'] > 0)),
            'country_activity' => $geoActivity,
            'total_geo_events' => array_sum(array_column($geoActivity, 'events'))
        ];
    }

    public function getRecentEvents(int $fileId, ?string $since = null): array
    {
        $connection = $this->database->getConnection();

        $query = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->select(['id', 'timestamp', 'src_ip', 'dst_ip', 'signature', 'severity'])
            ->orderBy('timestamp', 'desc')
            ->limit(50);

        if ($since) {
            $query->where('timestamp', '>', $since);
        }

        $events = $query->get()->toArray();

        // Simulation de nouveaux événements si nécessaire
        if (count($events) < 5) {
            $events = array_merge($events, $this->generateSimulatedEvents($fileId, 5));
        }

        return $events;
    }

    public function getActivityFeed(int $fileId): array
    {
        $feed = [];
        $now = Carbon::now();

        // Simulation d'un feed d'activité
        $activities = [
            ['type' => 'critical_alert', 'message' => 'Attaque critique détectée depuis 203.0.113.45', 'severity' => 'critical'],
            ['type' => 'geo_alert', 'message' => 'Nouvelle activité détectée depuis Allemagne', 'severity' => 'medium'],
            ['type' => 'volume_alert', 'message' => 'Pic d\'activité: +25% d\'événements', 'severity' => 'high'],
            ['type' => 'new_source', 'message' => 'Nouvelle source IP: 198.51.100.89', 'severity' => 'medium'],
            ['type' => 'signature_alert', 'message' => 'Signature suspecte: SQL Injection détectée', 'severity' => 'high']
        ];

        foreach (array_slice($activities, 0, rand(2, 4)) as $i => $activity) {
            $feed[] = [
                'id' => uniqid(),
                'timestamp' => $now->copy()->subMinutes(rand(1, 30))->toISOString(),
                'type' => $activity['type'],
                'message' => $activity['message'],
                'severity' => $activity['severity'],
                'read' => rand(0, 1) === 1
            ];
        }

        return $feed;
    }

    private function calculateThreatLevel($stats): string
    {
        $criticalRatio = $stats->total_events > 0 ? $stats->critical_events / $stats->total_events : 0;
        $highRatio = $stats->total_events > 0 ? $stats->high_events / $stats->total_events : 0;

        if ($criticalRatio > 0.3) return 'critical';
        if ($criticalRatio > 0.1 || $highRatio > 0.4) return 'high';
        if ($highRatio > 0.2) return 'medium';
        return 'low';
    }

    private function calculateActivityScore(array $activity): int
    {
        $total = array_sum(array_column($activity, 'events'));
        return min(100, $total * 5); // Score sur 100
    }

    private function generateSimulatedEvents(int $fileId, int $count): array
    {
        $events = [];
        $ips = ['203.0.113.45', '198.51.100.23', '192.168.1.100', '10.0.0.50'];
        $signatures = ['SQL Injection', 'XSS Attack', 'Port Scan', 'Brute Force', 'DDoS'];
        $severities = ['critical', 'high', 'medium', 'low'];

        for ($i = 0; $i < $count; $i++) {
            $events[] = [
                'id' => rand(1000, 9999),
                'timestamp' => Carbon::now()->subMinutes(rand(1, 5))->toISOString(),
                'src_ip' => $ips[array_rand($ips)],
                'dst_ip' => '192.168.1.1',
                'signature' => $signatures[array_rand($signatures)],
                'severity' => $severities[array_rand($severities)]
            ];
        }

        return $events;
    }
}
