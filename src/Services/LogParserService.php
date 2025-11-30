<?php

namespace DataOPS\Services;

use DataOPS\Core\Database;
use Monolog\Logger;
use League\Csv\Reader;
use Carbon\Carbon;

class LogParserService
{
    private Database $database;
    private Logger $logger;
    private array $parsers = [];

    public function __construct(Database $database, Logger $logger)
    {
        $this->database = $database;
        $this->logger = $logger;
        $this->initializeParsers();
    }

    private function initializeParsers(): void
    {
        // Parser pour logs Suricata/Snort
        $this->parsers['suricata'] = [
            'pattern' => '/^(\d{2}\/\d{2}\/\d{4}-\d{2}:\d{2}:\d{2}\.\d+)\s+\[\*\*\]\s+\[(\d+:\d+:\d+)\]\s+(.+?)\s+\[\*\*\]\s+\[Classification:\s*(.+?)\]\s+\[Priority:\s*(\d+)\]\s+(\d+\.\d+\.\d+\.\d+):?(\d*)\s+->\s+(\d+\.\d+\.\d+\.\d+):?(\d*)/',
            'fields' => ['timestamp', 'alert_id', 'signature', 'classification', 'priority', 'src_ip', 'src_port', 'dst_ip', 'dst_port']
        ];

        // Parser pour logs Apache/Nginx
        $this->parsers['apache'] = [
            'pattern' => '/^(\d+\.\d+\.\d+\.\d+)\s+-\s+-\s+\[([^\]]+)\]\s+"([A-Z]+)\s+([^\s]+)[^"]*"\s+(\d+)\s+(\d+)\s+"([^"]*)"\s+"([^"]*)"/',
            'fields' => ['src_ip', 'timestamp', 'http_method', 'url', 'status_code', 'bytes', 'referer', 'user_agent']
        ];

        // Parser pour logs pfSense/OPNsense
        $this->parsers['pfsense'] = [
            'pattern' => '/^([A-Za-z]{3}\s+\d{1,2}\s+\d{2}:\d{2}:\d{2})\s+(\S+)\s+filterlog:\s+\d+,,[^,]*,([^,]*),([^,]*),([^,]*),([^,]*),([^,]*),([^,]*),([^,]*),([^,]*),([^,]*),([^,]*),([^,]*),([^,]*),([^,]*),([^,]*)/',
            'fields' => ['timestamp', 'hostname', 'action', 'interface', 'reason', 'rule', 'subrule', 'anchor', 'tracker', 'real_interface', 'reason2', 'act', 'direction', 'version', 'tos', 'ecn']
        ];

        // Parser pour logs Windows Security
        $this->parsers['windows_security'] = [
            'pattern' => '/^(\d{1,2}\/\d{1,2}\/\d{4}\s+\d{1,2}:\d{2}:\d{2}\s+[AP]M)\s+(\d+)\s+(.+?)Security\s+(.+?)\s+(\d+\.\d+\.\d+\.\d+)/',
            'fields' => ['timestamp', 'event_id', 'level', 'description', 'src_ip']
        ];

        // Parser JSON générique
        $this->parsers['json'] = [
            'type' => 'json'
        ];

        // Parser CSV
        $this->parsers['csv'] = [
            'type' => 'csv'
        ];
    }

    public function createFileRecord(array $data): array
    {
        $connection = $this->database->getConnection();

        $id = $connection->table('uploaded_files')->insertGetId([
            'filename' => $data['filename'],
            'original_name' => $data['original_name'],
            'file_path' => $data['file_path'],
            'file_size' => $data['file_size'],
            'mime_type' => $data['mime_type'],
            'file_hash' => $data['file_hash'],
            'status' => 'uploaded',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return array_merge($data, ['id' => $id]);
    }

    public function parseFileAsync(int $fileId): void
    {
        // En production, ceci devrait être géré par une queue (Redis/RabbitMQ)
        // Pour le moment, nous simulons le parsing asynchrone
        $this->parseFile($fileId);
    }

    public function parseFile(int $fileId): array
    {
        $connection = $this->database->getConnection();
        $file = $connection->table('uploaded_files')->find($fileId);

        if (!$file) {
            throw new \InvalidArgumentException("Fichier non trouvé: $fileId");
        }

        try {
            // Mettre à jour le statut
            $connection->table('uploaded_files')
                ->where('id', $fileId)
                ->update(['status' => 'parsing', 'updated_at' => now()]);

            $results = $this->parseFileContent($file->file_path, $file->original_name);

            // Insérer les logs parsés
            foreach ($results['logs'] as $log) {
                $log['file_id'] = $fileId;
                $connection->table('parsed_logs')->insert($log);
            }

            // Mettre à jour les statistiques
            $connection->table('uploaded_files')
                ->where('id', $fileId)
                ->update([
                    'status' => 'parsed',
                    'total_lines' => $results['total_lines'],
                    'parsed_lines' => $results['parsed_lines'],
                    'error_lines' => $results['error_lines'],
                    'updated_at' => now()
                ]);

            $this->logger->info("Fichier parsé avec succès", ['file_id' => $fileId, 'results' => $results]);
            return $results;

        } catch (\Exception $e) {
            $connection->table('uploaded_files')
                ->where('id', $fileId)
                ->update(['status' => 'error', 'updated_at' => now()]);

            $this->logger->error("Erreur lors du parsing", ['file_id' => $fileId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    private function parseFileContent(string $filePath, string $originalName): array
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $totalLines = 0;
        $parsedLines = 0;
        $errorLines = 0;
        $logs = [];

        if ($extension === 'csv') {
            return $this->parseCsvFile($filePath);
        } elseif ($extension === 'json') {
            return $this->parseJsonFile($filePath);
        } else {
            return $this->parseLogFile($filePath);
        }
    }

    private function parseLogFile(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \RuntimeException("Impossible d'ouvrir le fichier: $filePath");
        }

        $totalLines = 0;
        $parsedLines = 0;
        $errorLines = 0;
        $logs = [];

        while (($line = fgets($handle)) !== false) {
            $totalLines++;
            $line = trim($line);

            if (empty($line)) continue;

            $parsed = $this->parseLogLine($line);
            if ($parsed) {
                $logs[] = $parsed;
                $parsedLines++;
            } else {
                $errorLines++;
            }
        }

        fclose($handle);

        return [
            'total_lines' => $totalLines,
            'parsed_lines' => $parsedLines,
            'error_lines' => $errorLines,
            'logs' => $logs
        ];
    }

    private function parseLogLine(string $line): ?array
    {
        foreach ($this->parsers as $parserName => $parser) {
            if (isset($parser['pattern'])) {
                if (preg_match($parser['pattern'], $line, $matches)) {
                    $result = [
                        'raw_message' => $line,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];

                    foreach ($parser['fields'] as $index => $field) {
                        if (isset($matches[$index + 1])) {
                            $value = $matches[$index + 1];

                            // Normalisation des données
                            if ($field === 'timestamp') {
                                $result['timestamp'] = $this->normalizeTimestamp($value);
                            } elseif (in_array($field, ['src_port', 'dst_port']) && !empty($value)) {
                                $result[$field] = (int) $value;
                            } elseif (in_array($field, ['bytes', 'packets']) && !empty($value)) {
                                $result[$field] = (int) $value;
                            } elseif ($field === 'severity' || $field === 'priority') {
                                $result['severity'] = $this->normalizeSeverity($value);
                            } else {
                                $result[$field] = $value;
                            }
                        }
                    }

                    return $result;
                }
            }
        }

        return null;
    }

    private function parseCsvFile(string $filePath): array
    {
        $csv = Reader::createFromPath($filePath, 'r');
        $csv->setHeaderOffset(0);
        $records = $csv->getRecords();

        $logs = [];
        $totalLines = 0;
        $parsedLines = 0;

        foreach ($records as $record) {
            $totalLines++;

            $log = [
                'timestamp' => isset($record['timestamp']) ? $this->normalizeTimestamp($record['timestamp']) : now(),
                'src_ip' => $record['src_ip'] ?? null,
                'dst_ip' => $record['dst_ip'] ?? null,
                'src_port' => isset($record['src_port']) ? (int) $record['src_port'] : null,
                'dst_port' => isset($record['dst_port']) ? (int) $record['dst_port'] : null,
                'protocol' => $record['protocol'] ?? null,
                'signature' => $record['signature'] ?? $record['alert_name'] ?? null,
                'severity' => isset($record['severity']) ? $this->normalizeSeverity($record['severity']) : null,
                'action' => $record['action'] ?? null,
                'raw_message' => json_encode($record),
                'created_at' => now(),
                'updated_at' => now()
            ];

            $logs[] = $log;
            $parsedLines++;
        }

        return [
            'total_lines' => $totalLines,
            'parsed_lines' => $parsedLines,
            'error_lines' => 0,
            'logs' => $logs
        ];
    }

    private function parseJsonFile(string $filePath): array
    {
        $logs = [];
        $totalLines = 0;
        $parsedLines = 0;
        $errorLines = 0;

        // Lire le fichier ligne par ligne pour le format JSONL/NDJSON
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new \RuntimeException("Impossible d'ouvrir le fichier: $filePath");
        }

        while (($line = fgets($handle)) !== false) {
            $line = trim($line);
            if (empty($line)) {
                continue; // Ignorer les lignes vides
            }

            $totalLines++;

            // Tenter de décoder chaque ligne JSON
            $data = json_decode($line, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                try {
                    $logs[] = $this->normalizeJsonRecord($data);
                    $parsedLines++;
                } catch (\Exception $e) {
                    $errorLines++;
                    $this->logger->warning("Erreur normalisation JSON ligne $totalLines", [
                        'error' => $e->getMessage(),
                        'line' => substr($line, 0, 200)
                    ]);
                }
            } else {
                $errorLines++;
                $this->logger->warning("Ligne JSON invalide: $totalLines", [
                    'json_error' => json_last_error_msg(),
                    'line' => substr($line, 0, 200)
                ]);
            }
        }

        fclose($handle);

        $this->logger->info("Parsing JSON terminé", [
            'total_lines' => $totalLines,
            'parsed_lines' => $parsedLines,
            'error_lines' => $errorLines
        ]);

        return [
            'total_lines' => $totalLines,
            'parsed_lines' => $parsedLines,
            'error_lines' => $errorLines,
            'logs' => $logs
        ];
    }

    private function normalizeJsonRecord(array $record): array
    {
        // Extraction des données de l'objet alert pour Suricata JSON
        $alert = $record['alert'] ?? [];

        return [
            'timestamp' => isset($record['timestamp']) ? $this->normalizeTimestamp($record['timestamp']) : now(),
            'src_ip' => $record['src_ip'] ?? $record['source_ip'] ?? null,
            'dst_ip' => $record['dst_ip'] ?? $record['dest_ip'] ?? $record['destination_ip'] ?? null,
            'src_port' => isset($record['src_port']) ? (int) $record['src_port'] : null,
            'dst_port' => isset($record['dst_port']) ? (int) $record['dst_port'] : (isset($record['dest_port']) ? (int) $record['dest_port'] : null),
            'protocol' => $record['protocol'] ?? $record['proto'] ?? null,
            'signature' => $alert['signature'] ?? $record['signature'] ?? $record['alert_name'] ?? $record['rule'] ?? null,
            'severity' => isset($alert['severity']) ? $this->normalizeSeverityFromNumber($alert['severity']) :
                         (isset($record['severity']) ? $this->normalizeSeverity($record['severity']) : null),
            'action' => $alert['action'] ?? $record['action'] ?? null,
            'bytes' => isset($record['bytes']) ? (int) $record['bytes'] : null,
            'packets' => isset($record['packets']) ? (int) $record['packets'] : null,
            'http_method' => $record['http_method'] ?? $record['method'] ?? null,
            'http_host' => $record['http_host'] ?? $record['host'] ?? null,
            'url' => $record['url'] ?? $record['uri'] ?? null,
            'user_agent' => $record['user_agent'] ?? null,
            'event_type' => $record['event_type'] ?? null,
            'raw_message' => json_encode($record),
            'created_at' => now(),
            'updated_at' => now()
        ];
    }

    private function normalizeTimestamp(string $timestamp): string
    {
        try {
            $carbon = \Carbon\Carbon::parse($timestamp);
            return $carbon->toDateTimeString();
        } catch (\Exception $e) {
            return now()->toDateTimeString();
        }
    }

    private function normalizeSeverity($severity): string
    {
        if (is_numeric($severity)) {
            $level = (int) $severity;
            if ($level >= 1 && $level <= 2) return 'critical';
            if ($level >= 3 && $level <= 4) return 'high';
            if ($level >= 5 && $level <= 7) return 'medium';
            return 'low';
        }

        $severity = strtolower($severity);
        if (in_array($severity, ['critical', 'high', 'medium', 'low'])) {
            return $severity;
        }

        return 'medium';
    }

    private function normalizeSeverityFromNumber($severity): string
    {
        // Mapping spécifique Suricata: 1=Critical, 2=High, 3=Medium, 4=Low
        $level = (int) $severity;
        switch ($level) {
            case 1:
                return 'critical';
            case 2:
                return 'high';
            case 3:
                return 'medium';
            case 4:
            default:
                return 'low';
        }
    }

    public function getParsingProgress(int $fileId): array
    {
        $connection = $this->database->getConnection();
        $file = $connection->table('uploaded_files')->find($fileId);

        if (!$file) {
            return ['error' => 'Fichier non trouvé'];
        }

        return [
            'status' => $file->status,
            'total_lines' => $file->total_lines,
            'parsed_lines' => $file->parsed_lines,
            'error_lines' => $file->error_lines,
            'progress' => $file->total_lines > 0 ? ($file->parsed_lines / $file->total_lines) * 100 : 0
        ];
    }
}
