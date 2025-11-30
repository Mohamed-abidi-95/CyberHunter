<?php

namespace DataOPS\Services;

use DataOPS\Core\Database;
use Monolog\Logger;
use Carbon\Carbon;

class LogAnalysisService
{
    private Database $database;
    private Logger $logger;
    private string $progressFile;

    public function __construct(Database $database, Logger $logger)
    {
        $this->database = $database;
        $this->logger = $logger;
        $this->progressFile = __DIR__ . '/../../logs/analysis_progress.txt';
        $this->initializeProgressFile();
    }

    private function initializeProgressFile(): void
    {
        $dir = dirname($this->progressFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (!file_exists($this->progressFile)) {
            file_put_contents($this->progressFile, "DataOPS Log Analyzer - Suivi des progrès d'analyse\n");
            file_put_contents($this->progressFile, "============================================\n\n", FILE_APPEND);
        }
    }

    public function logProgress(string $message, array $data = []): void
    {
        $timestamp = Carbon::now()->format('Y-m-d H:i:s');
        $logEntry = "[$timestamp] $message\n";

        if (!empty($data)) {
            $logEntry .= "   Données: " . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
        }

        $logEntry .= "\n";

        file_put_contents($this->progressFile, $logEntry, FILE_APPEND);
        $this->logger->info($message, $data);
    }

    public function getFilterOptions(int $fileId): array
    {
        $connection = $this->database->getConnection();

        $this->logProgress("Récupération des options de filtres", ['file_id' => $fileId]);

        return [
            'severities' => $connection->table('parsed_logs')
                ->where('file_id', $fileId)
                ->whereNotNull('severity')
                ->groupBy('severity')
                ->pluck('severity')
                ->toArray(),

            'actions' => $connection->table('parsed_logs')
                ->where('file_id', $fileId)
                ->whereNotNull('action')
                ->groupBy('action')
                ->pluck('action')
                ->toArray(),

            'top_sources' => $connection->table('parsed_logs')
                ->where('file_id', $fileId)
                ->whereNotNull('src_ip')
                ->groupBy('src_ip')
                ->selectRaw('src_ip, count(*) as count')
                ->orderBy('count', 'desc')
                ->limit(20)
                ->get()
                ->toArray(),

            'top_destinations' => $connection->table('parsed_logs')
                ->where('file_id', $fileId)
                ->whereNotNull('dst_ip')
                ->groupBy('dst_ip')
                ->selectRaw('dst_ip, count(*) as count')
                ->orderBy('count', 'desc')
                ->limit(20)
                ->get()
                ->toArray(),

            'top_signatures' => $connection->table('parsed_logs')
                ->where('file_id', $fileId)
                ->whereNotNull('signature')
                ->groupBy('signature')
                ->selectRaw('signature, count(*) as count')
                ->orderBy('count', 'desc')
                ->limit(30)
                ->get()
                ->toArray(),

            'date_range' => $connection->table('parsed_logs')
                ->where('file_id', $fileId)
                ->selectRaw('MIN(timestamp) as min_date, MAX(timestamp) as max_date')
                ->first()
        ];
    }

    public function performDetailedAnalysis(int $fileId, array $filters = []): array
    {
        $this->logProgress("Début de l'analyse détaillée", ['file_id' => $fileId, 'filters' => $filters]);

        $connection = $this->database->getConnection();

        // Analyse temporelle
        $temporalAnalysis = $this->analyzeTemporalPatterns($fileId);

        // Analyse des sources
        $sourceAnalysis = $this->analyzeSourceBehavior($fileId);

        // Analyse des attaques
        $attackAnalysis = $this->analyzeAttackPatterns($fileId);

        // Analyse de criticité
        $severityAnalysis = $this->analyzeSeverityDistribution($fileId);

        // Analyse des communications
        $communicationAnalysis = $this->analyzeCommunicationPatterns($fileId);

        // Détection d'anomalies
        $anomalies = $this->detectAnomalies($fileId);

        // Recommandations de sécurité
        $recommendations = $this->generateSecurityRecommendations($fileId);

        $analysis = [
            'temporal' => $temporalAnalysis,
            'sources' => $sourceAnalysis,
            'attacks' => $attackAnalysis,
            'severity' => $severityAnalysis,
            'communication' => $communicationAnalysis,
            'anomalies' => $anomalies,
            'recommendations' => $recommendations,
            'generated_at' => Carbon::now()->toISOString()
        ];

        $this->logProgress("Analyse détaillée terminée", [
            'file_id' => $fileId,
            'analysis_sections' => array_keys($analysis)
        ]);

        return $analysis;
    }

    private function analyzeTemporalPatterns(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Analyse par heure (compatible SQLite)
        $hourlyPattern = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->selectRaw('strftime("%H", timestamp) as hour, COUNT(*) as count, 
                        CAST(AVG(CASE WHEN severity = "critical" THEN 1.0 ELSE 0.0 END) AS REAL) as critical_rate')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        // Analyse par jour de la semaine (compatible SQLite)
        $weeklyPattern = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->selectRaw('strftime("%w", timestamp) as day_of_week, COUNT(*) as count')
            ->groupBy('day_of_week')
            ->orderBy('day_of_week')
            ->get();

        // Pics d'activité (compatible SQLite)
        $peaks = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->selectRaw('strftime("%Y-%m-%d %H:00:00", timestamp) as hour_bucket, COUNT(*) as count')
            ->groupBy('hour_bucket')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        return [
            'hourly_pattern' => $hourlyPattern,
            'weekly_pattern' => $weeklyPattern,
            'activity_peaks' => $peaks
        ];
    }

    private function analyzeSourceBehavior(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Sources les plus actives
        $topSources = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereNotNull('src_ip')
            ->selectRaw('src_ip, COUNT(*) as total_events, COUNT(DISTINCT dst_ip) as unique_targets, COUNT(DISTINCT signature) as unique_attacks, MAX(severity) as max_severity')
            ->groupBy('src_ip')
            ->orderBy('total_events', 'desc')
            ->limit(20)
            ->get();

        // Analyse géographique
        $geoAnalysis = $connection->table('parsed_logs')
            ->leftJoin('geoip_enrichment', 'parsed_logs.src_ip', '=', 'geoip_enrichment.ip_address')
            ->where('parsed_logs.file_id', $fileId)
            ->whereNotNull('geoip_enrichment.country_code')
            ->selectRaw('country_name, country_code, COUNT(*) as attack_count')
            ->groupBy('country_name', 'country_code')
            ->orderBy('attack_count', 'desc')
            ->limit(15)
            ->get();

        // Sources avec réputation
        $reputationAnalysis = $connection->table('parsed_logs')
            ->leftJoin('ip_reputation', 'parsed_logs.src_ip', '=', 'ip_reputation.ip_address')
            ->where('parsed_logs.file_id', $fileId)
            ->whereNotNull('ip_reputation.reputation')
            ->selectRaw('ip_reputation.reputation, COUNT(*) as count, AVG(ip_reputation.abuse_score) as avg_abuse_score')
            ->groupBy('ip_reputation.reputation')
            ->get();

        return [
            'top_sources' => $topSources,
            'geographic_distribution' => $geoAnalysis,
            'reputation_analysis' => $reputationAnalysis
        ];
    }

    private function analyzeAttackPatterns(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Types d'attaques les plus fréquents
        $attackTypes = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereNotNull('signature')
            ->selectRaw('signature, COUNT(*) as count, COUNT(DISTINCT src_ip) as unique_sources, severity')
            ->groupBy('signature', 'severity')
            ->orderBy('count', 'desc')
            ->limit(25)
            ->get();

        // Mapping MITRE ATT&CK
        $mitreAnalysis = $connection->table('parsed_logs')
            ->leftJoin('mitre_mapping', 'parsed_logs.signature', '=', 'mitre_mapping.signature')
            ->where('parsed_logs.file_id', $fileId)
            ->whereNotNull('mitre_mapping.mitre_tactic')
            ->selectRaw('mitre_tactic, tactic_name, COUNT(*) as count, COUNT(DISTINCT mitre_technique) as techniques_count')
            ->groupBy('mitre_tactic', 'tactic_name')
            ->orderBy('count', 'desc')
            ->get();

        // Séquences d'attaques
        $attackSequences = $connection->table('parsed_logs as p1')
            ->join('parsed_logs as p2', function($join) {
                $join->on('p1.src_ip', '=', 'p2.src_ip')
                     ->on('p1.file_id', '=', 'p2.file_id')
                     ->whereRaw('p2.timestamp > p1.timestamp')
                     ->whereRaw('(julianday(p2.timestamp) - julianday(p1.timestamp)) * 24 * 60 <= 60');
            })
            ->where('p1.file_id', $fileId)
            ->selectRaw('p1.signature as first_attack, p2.signature as second_attack, COUNT(*) as sequence_count')
            ->groupBy('p1.signature', 'p2.signature')
            ->orderBy('sequence_count', 'desc')
            ->limit(20)
            ->get();

        return [
            'attack_types' => $attackTypes,
            'mitre_mapping' => $mitreAnalysis,
            'attack_sequences' => $attackSequences
        ];
    }

    private function analyzeSeverityDistribution(int $fileId): array
    {
        $connection = $this->database->getConnection();

        $severityStats = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereNotNull('severity')
            ->selectRaw('severity, COUNT(*) as count, COUNT(DISTINCT src_ip) as unique_sources, COUNT(DISTINCT dst_ip) as unique_targets')
            ->groupBy('severity')
            ->orderBy(
                $connection->raw("CASE severity 
                    WHEN 'critical' THEN 1 
                    WHEN 'high' THEN 2 
                    WHEN 'medium' THEN 3 
                    WHEN 'low' THEN 4 
                    ELSE 5 END")
            )
            ->get();

        $severityTrends = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereNotNull('severity')
            ->selectRaw('strftime("%Y-%m-%d %H:00:00", timestamp) as time_bucket, severity, COUNT(*) as count')
            ->groupBy('time_bucket', 'severity')
            ->orderBy('time_bucket')
            ->get();

        return [
            'distribution' => $severityStats,
            'temporal_trends' => $severityTrends
        ];
    }

    private function analyzeCommunicationPatterns(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Ports les plus ciblés
        $topPorts = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereNotNull('dst_port')
            ->selectRaw('dst_port, protocol, COUNT(*) as count, COUNT(DISTINCT src_ip) as unique_sources')
            ->groupBy('dst_port', 'protocol')
            ->orderBy('count', 'desc')
            ->limit(20)
            ->get();

        // Analyse du trafic par protocole
        $protocolAnalysis = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereNotNull('protocol')
            ->selectRaw('protocol, COUNT(*) as count, SUM(bytes) as total_bytes, AVG(bytes) as avg_bytes')
            ->groupBy('protocol')
            ->orderBy('count', 'desc')
            ->get();

        // Communications internes vs externes
        $communicationType = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->selectRaw('
                CASE 
                    WHEN src_ip LIKE "192.168.%" OR src_ip LIKE "10.%" OR src_ip LIKE "172.%" THEN "internal_to_external"
                    WHEN dst_ip LIKE "192.168.%" OR dst_ip LIKE "10.%" OR dst_ip LIKE "172.%" THEN "external_to_internal"
                    ELSE "external_to_external"
                END as comm_type,
                COUNT(*) as count
            ')
            ->groupBy('comm_type')
            ->get();

        return [
            'top_ports' => $topPorts,
            'protocol_analysis' => $protocolAnalysis,
            'communication_type' => $communicationType
        ];
    }

    private function detectAnomalies(int $fileId): array
    {
        $connection = $this->database->getConnection();

        // Détection d'activités suspectes
        $anomalies = [];

        // Sources avec volume anormalement élevé
        $volumeAnomalies = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->selectRaw('src_ip, COUNT(*) as event_count')
            ->groupBy('src_ip')
            ->havingRaw('event_count > (SELECT AVG(cnt) * 5 FROM (SELECT COUNT(*) as cnt FROM parsed_logs WHERE file_id = ? GROUP BY src_ip) as subq)', [$fileId])
            ->orderBy('event_count', 'desc')
            ->get();

        // Ports inhabituels
        $unusualPorts = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereNotIn('dst_port', [21, 22, 23, 25, 53, 80, 110, 143, 443, 993, 995, 3389])
            ->whereNotNull('dst_port')
            ->selectRaw('dst_port, COUNT(*) as count, COUNT(DISTINCT src_ip) as unique_sources')
            ->groupBy('dst_port')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        // Activité en heures creuses (compatible SQLite)
        $offHoursActivity = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereRaw('CAST(strftime("%H", timestamp) AS INTEGER) NOT BETWEEN 7 AND 21')
            ->selectRaw('src_ip, COUNT(*) as count, GROUP_CONCAT(DISTINCT signature) as signatures')
            ->groupBy('src_ip')
            ->orderBy('count', 'desc')
            ->limit(15)
            ->get();

        return [
            'high_volume_sources' => $volumeAnomalies,
            'unusual_ports' => $unusualPorts,
            'off_hours_activity' => $offHoursActivity
        ];
    }

    private function generateSecurityRecommendations(int $fileId): array
    {
        $connection = $this->database->getConnection();

        $recommendations = [];

        // Analyser les top sources malveillantes
        $maliciousSources = $connection->table('parsed_logs')
            ->leftJoin('ip_reputation', 'parsed_logs.src_ip', '=', 'ip_reputation.ip_address')
            ->where('parsed_logs.file_id', $fileId)
            ->where(function($query) {
                $query->where('ip_reputation.reputation', 'malicious')
                      ->orWhere('ip_reputation.abuse_score', '>', 75);
            })
            ->selectRaw('parsed_logs.src_ip, COUNT(*) as attack_count, MAX(ip_reputation.abuse_score) as max_score')
            ->groupBy('parsed_logs.src_ip')
            ->orderBy('attack_count', 'desc')
            ->get();

        if ($maliciousSources->count() > 0) {
            $recommendations[] = [
                'type' => 'firewall',
                'priority' => 'high',
                'title' => 'Bloquer les sources malveillantes identifiées',
                'description' => 'Plusieurs adresses IP avec une réputation malveillante ont été détectées',
                'action' => 'Configurer des règles de firewall pour bloquer ces IPs',
                'ips' => $maliciousSources->pluck('src_ip')->toArray()
            ];
        }

        // Analyser les attaques critiques
        $criticalAttacks = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->where('severity', 'critical')
            ->selectRaw('signature, COUNT(*) as count')
            ->groupBy('signature')
            ->orderBy('count', 'desc')
            ->get();

        if ($criticalAttacks->count() > 0) {
            $recommendations[] = [
                'type' => 'monitoring',
                'priority' => 'critical',
                'title' => 'Surveillance renforcée des attaques critiques',
                'description' => 'Des tentatives d\'attaques critiques ont été détectées',
                'action' => 'Mettre en place une surveillance en temps réel pour ces signatures',
                'signatures' => $criticalAttacks->pluck('signature')->toArray()
            ];
        }

        // Analyser les ports exposés
        $exposedPorts = $connection->table('parsed_logs')
            ->where('file_id', $fileId)
            ->whereIn('dst_port', [21, 22, 23, 3389, 5432, 3306])
            ->selectRaw('dst_port, COUNT(DISTINCT src_ip) as attacker_count')
            ->groupBy('dst_port')
            ->having('attacker_count', '>', 5)
            ->get();

        if ($exposedPorts->count() > 0) {
            $recommendations[] = [
                'type' => 'hardening',
                'priority' => 'medium',
                'title' => 'Sécuriser les services exposés',
                'description' => 'Plusieurs services sensibles sont ciblés par de nombreux attaquants',
                'action' => 'Restreindre l\'accès, changer les ports par défaut, ou utiliser un VPN',
                'ports' => $exposedPorts->toArray()
            ];
        }

        return $recommendations;
    }

    public function generateAnalysisReport(int $fileId, string $format): string
    {
        $this->logProgress("Génération du rapport d'analyse", ['file_id' => $fileId, 'format' => $format]);

        $connection = $this->database->getConnection();
        $file = $connection->table('uploaded_files')->find($fileId);

        $analysis = $this->performDetailedAnalysis($fileId);

        switch ($format) {
            case 'json':
                return json_encode([
                    'file_info' => $file,
                    'analysis' => $analysis,
                    'generated_at' => Carbon::now()->toISOString()
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            case 'csv':
                return $this->generateCSVReport($fileId, $analysis);

            case 'txt':
                return $this->generateTextReport($fileId, $analysis, $file);

            default:
                return $this->generateTextReport($fileId, $analysis, $file);
        }
    }

    private function generateTextReport(int $fileId, array $analysis, $file): string
    {
        $report = "RAPPORT D'ANALYSE DETAILLEE\n";
        $report .= "===========================\n\n";
        $report .= "Fichier: {$file->original_name}\n";
        $report .= "Analysé le: " . Carbon::now()->format('d/m/Y à H:i:s') . "\n";
        $report .= "Statut: {$file->status}\n";
        $report .= "Événements parsés: {$file->parsed_lines}/{$file->total_lines}\n\n";

        // Section Recommandations
        $report .= "RECOMMANDATIONS DE SECURITE\n";
        $report .= "===========================\n";
        foreach ($analysis['recommendations'] as $rec) {
            $report .= "🔸 [{$rec['priority']}] {$rec['title']}\n";
            $report .= "   {$rec['description']}\n";
            $report .= "   Action: {$rec['action']}\n\n";
        }

        // Section Anomalies
        $report .= "ANOMALIES DETECTEES\n";
        $report .= "==================\n";
        $report .= "Sources à volume élevé: " . count($analysis['anomalies']['high_volume_sources']) . "\n";
        $report .= "Ports inhabituels: " . count($analysis['anomalies']['unusual_ports']) . "\n";
        $report .= "Activité hors heures: " . count($analysis['anomalies']['off_hours_activity']) . "\n\n";

        // Section Top Attaques
        $report .= "TOP SIGNATURES D'ATTAQUES\n";
        $report .= "=========================\n";
        foreach (array_slice($analysis['attacks']['attack_types']->toArray(), 0, 10) as $attack) {
            $report .= "• {$attack->signature} ({$attack->count} événements)\n";
        }

        return $report;
    }

    private function generateCSVReport(int $fileId, array $analysis): string
    {
        $connection = $this->database->getConnection();

        $events = $connection->table('parsed_logs')
            ->leftJoin('geoip_enrichment', 'parsed_logs.src_ip', '=', 'geoip_enrichment.ip_address')
            ->leftJoin('ip_reputation', 'parsed_logs.src_ip', '=', 'ip_reputation.ip_address')
            ->where('parsed_logs.file_id', $fileId)
            ->select([
                'parsed_logs.timestamp',
                'parsed_logs.src_ip',
                'parsed_logs.dst_ip',
                'parsed_logs.src_port',
                'parsed_logs.dst_port',
                'parsed_logs.protocol',
                'parsed_logs.signature',
                'parsed_logs.severity',
                'parsed_logs.action',
                'geoip_enrichment.country_name',
                'ip_reputation.reputation'
            ])
            ->get();

        $csv = "timestamp,src_ip,dst_ip,src_port,dst_port,protocol,signature,severity,action,country,reputation\n";

        foreach ($events as $event) {
            $csv .= implode(',', [
                $event->timestamp,
                $event->src_ip,
                $event->dst_ip,
                $event->src_port ?: '',
                $event->dst_port ?: '',
                $event->protocol ?: '',
                '"' . str_replace('"', '""', $event->signature ?: '') . '"',
                $event->severity ?: '',
                $event->action ?: '',
                $event->country_name ?: '',
                $event->reputation ?: ''
            ]) . "\n";
        }

        return $csv;
    }

    public function getEventContext($event): array
    {
        $context = [
            'timeline' => $this->getEventTimeline($event),
            'related_events' => $this->getRelatedEvents($event),
            'ip_analysis' => $this->getIPAnalysis($event),
            'signature_stats' => $this->getSignatureStatistics($event)
        ];

        return $context;
    }

    private function getEventTimeline($event): array
    {
        $connection = $this->database->getConnection();

        return $connection->table('parsed_logs')
            ->where('file_id', $event->file_id)
            ->where('src_ip', $event->src_ip)
            ->whereRaw('julianday(timestamp) >= julianday(?) - 1.0/24', [Carbon::parse($event->timestamp)->toDateTimeString()])
            ->whereRaw('julianday(timestamp) <= julianday(?) + 1.0/24', [Carbon::parse($event->timestamp)->toDateTimeString()])
            ->orderBy('timestamp')
            ->get()
            ->toArray();
    }

    private function getRelatedEvents($event): array
    {
        $connection = $this->database->getConnection();

        return $connection->table('parsed_logs')
            ->where('file_id', $event->file_id)
            ->where(function($query) use ($event) {
                $query->where('src_ip', $event->src_ip)
                      ->orWhere('dst_ip', $event->dst_ip)
                      ->orWhere('signature', $event->signature);
            })
            ->where('id', '!=', $event->id)
            ->orderBy('timestamp', 'desc')
            ->limit(20)
            ->get()
            ->toArray();
    }

    private function getIPAnalysis($event): array
    {
        $connection = $this->database->getConnection();

        return [
            'src_stats' => $connection->table('parsed_logs')
                ->where('file_id', $event->file_id)
                ->where('src_ip', $event->src_ip)
                ->selectRaw('COUNT(*) as total_events, COUNT(DISTINCT signature) as unique_attacks, COUNT(DISTINCT dst_ip) as targets_count')
                ->first(),
            'dst_stats' => $connection->table('parsed_logs')
                ->where('file_id', $event->file_id)
                ->where('dst_ip', $event->dst_ip)
                ->selectRaw('COUNT(*) as total_events, COUNT(DISTINCT src_ip) as attackers_count, COUNT(DISTINCT signature) as attack_types')
                ->first()
        ];
    }

    private function getSignatureStatistics($event): array
    {
        $connection = $this->database->getConnection();

        return $connection->table('parsed_logs')
            ->where('file_id', $event->file_id)
            ->where('signature', $event->signature)
            ->selectRaw('COUNT(*) as total_occurrences, COUNT(DISTINCT src_ip) as unique_sources, COUNT(DISTINCT dst_ip) as unique_targets')
            ->first()
            ->toArray();
    }

    public function getProgressLog(): string
    {
        if (file_exists($this->progressFile)) {
            return file_get_contents($this->progressFile);
        }
        return "Aucun log de progression disponible.";
    }

    public function clearProgressLog(): void
    {
        $this->initializeProgressFile();
        $this->logProgress("Log de progression réinitialisé");
    }
}
