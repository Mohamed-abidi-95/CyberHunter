<?php

namespace DataOPS\Services;

use GeoIp2\Database\Reader;
use GuzzleHttp\Client;
use Predis\Client as RedisClient;
use Monolog\Logger;

class EnrichmentService
{
    private RedisClient $redis;
    private Logger $logger;
    private ?Reader $geoipReader = null;
    private Client $httpClient;

    public function __construct(RedisClient $redis, Logger $logger)
    {
        $this->redis = $redis;
        $this->logger = $logger;
        $this->httpClient = new Client(['timeout' => 30]);
        $this->initializeGeoIP();
    }

    private function initializeGeoIP(): void
    {
        $geoipPath = $_ENV['GEOIP_DATABASE_PATH'] ?? null;
        if ($geoipPath && file_exists($geoipPath)) {
            try {
                $this->geoipReader = new Reader($geoipPath);
            } catch (\Exception $e) {
                $this->logger->warning("Impossible de charger la base GeoIP", ['error' => $e->getMessage()]);
            }
        }
    }

    public function enrichIPAddress(string $ipAddress): array
    {
        $cacheKey = "enrichment:ip:" . $ipAddress;

        // Vérifier le cache Redis
        $cached = $this->redis->get($cacheKey);
        if ($cached) {
            return json_decode($cached, true);
        }

        $enrichment = [
            'ip' => $ipAddress,
            'geoip' => $this->getGeoIPData($ipAddress),
            'reputation' => $this->getIPReputation($ipAddress),
            'reverse_dns' => $this->getReverseDNS($ipAddress),
            'asn' => $this->getASNData($ipAddress)
        ];

        // Mettre en cache pour 1 heure
        $this->redis->setex($cacheKey, 3600, json_encode($enrichment));

        return $enrichment;
    }

    public function getGeoIPData(string $ipAddress): ?array
    {
        if (!$this->geoipReader) {
            return null;
        }

        try {
            $record = $this->geoipReader->city($ipAddress);
            return [
                'country_code' => $record->country->isoCode,
                'country_name' => $record->country->name,
                'region' => $record->mostSpecificSubdivision->name,
                'city' => $record->city->name,
                'latitude' => $record->location->latitude,
                'longitude' => $record->location->longitude,
                'timezone' => $record->location->timeZone,
                'postal_code' => $record->postal->code
            ];
        } catch (\Exception $e) {
            $this->logger->debug("Erreur GeoIP pour $ipAddress", ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getIPReputation(string $ipAddress): array
    {
        $reputation = ['status' => 'unknown', 'sources' => []];

        // Vérifier avec AbuseIPDB
        $abuseData = $this->checkAbuseIPDB($ipAddress);
        if ($abuseData) {
            $reputation['sources']['abuseipdb'] = $abuseData;
        }

        // Vérifier avec VirusTotal
        $vtData = $this->checkVirusTotal($ipAddress);
        if ($vtData) {
            $reputation['sources']['virustotal'] = $vtData;
        }

        // Déterminer le statut global
        $reputation['status'] = $this->calculateReputationStatus($reputation['sources']);

        return $reputation;
    }

    private function checkAbuseIPDB(string $ipAddress): ?array
    {
        $apiKey = $_ENV['ABUSEIPDB_API_KEY'] ?? null;
        if (!$apiKey) {
            return null;
        }

        try {
            $response = $this->httpClient->get('https://api.abuseipdb.com/api/v2/check', [
                'headers' => [
                    'Key' => $apiKey,
                    'Accept' => 'application/json',
                ],
                'query' => [
                    'ipAddress' => $ipAddress,
                    'maxAgeInDays' => 90,
                    'verbose' => ''
                ]
            ]);

            $data = json_decode($response->getBody(), true);

            if (isset($data['data'])) {
                return [
                    'abuse_confidence' => $data['data']['abuseConfidencePercentage'],
                    'is_public' => $data['data']['isPublic'],
                    'usage_type' => $data['data']['usageType'],
                    'isp' => $data['data']['isp'],
                    'domain' => $data['data']['domain'],
                    'total_reports' => $data['data']['totalReports'],
                    'num_distinct_users' => $data['data']['numDistinctUsers']
                ];
            }
        } catch (\Exception $e) {
            $this->logger->debug("Erreur AbuseIPDB pour $ipAddress", ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function checkVirusTotal(string $ipAddress): ?array
    {
        $apiKey = $_ENV['VIRUSTOTAL_API_KEY'] ?? null;
        if (!$apiKey) {
            return null;
        }

        try {
            $response = $this->httpClient->get("https://www.virustotal.com/vtapi/v2/ip-address/report", [
                'query' => [
                    'apikey' => $apiKey,
                    'ip' => $ipAddress
                ]
            ]);

            $data = json_decode($response->getBody(), true);

            if (isset($data['response_code']) && $data['response_code'] === 1) {
                return [
                    'detected_urls' => count($data['detected_urls'] ?? []),
                    'detected_samples' => count($data['detected_samples'] ?? []),
                    'resolutions' => count($data['resolutions'] ?? []),
                    'country' => $data['country'] ?? null,
                    'as_owner' => $data['as_owner'] ?? null,
                    'asn' => $data['asn'] ?? null
                ];
            }
        } catch (\Exception $e) {
            $this->logger->debug("Erreur VirusTotal pour $ipAddress", ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function calculateReputationStatus(array $sources): string
    {
        $score = 0;
        $totalSources = 0;

        if (isset($sources['abuseipdb'])) {
            $totalSources++;
            $confidence = $sources['abuseipdb']['abuse_confidence'];
            if ($confidence >= 75) $score += 3;
            elseif ($confidence >= 25) $score += 2;
            elseif ($confidence > 0) $score += 1;
        }

        if (isset($sources['virustotal'])) {
            $totalSources++;
            $detectedUrls = $sources['virustotal']['detected_urls'];
            $detectedSamples = $sources['virustotal']['detected_samples'];

            if ($detectedUrls > 10 || $detectedSamples > 5) $score += 3;
            elseif ($detectedUrls > 0 || $detectedSamples > 0) $score += 2;
        }

        if ($totalSources === 0) return 'unknown';

        $avgScore = $score / $totalSources;

        if ($avgScore >= 2.5) return 'malicious';
        if ($avgScore >= 1.5) return 'suspicious';
        return 'clean';
    }

    public function getReverseDNS(string $ipAddress): ?string
    {
        try {
            $hostname = gethostbyaddr($ipAddress);
            return $hostname !== $ipAddress ? $hostname : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getASNData(string $ipAddress): ?array
    {
        // Utilise un service gratuit pour les données ASN
        try {
            $response = $this->httpClient->get("https://ipapi.co/$ipAddress/json/");
            $data = json_decode($response->getBody(), true);

            if (isset($data['org'])) {
                return [
                    'asn' => $data['asn'] ?? null,
                    'org' => $data['org'] ?? null,
                    'isp' => $data['org'] ?? null
                ];
            }
        } catch (\Exception $e) {
            $this->logger->debug("Erreur ASN pour $ipAddress", ['error' => $e->getMessage()]);
        }

        return null;
    }

    public function enrichSignatureWithMITRE(string $signature): ?array
    {
        // Mapping basique MITRE ATT&CK - en production, utiliser une base plus complète
        $mitrePatterns = [
            // Reconnaissance
            '/port.?scan|network.?scan|discovery/i' => [
                'technique' => 'T1046',
                'tactic' => 'reconnaissance',
                'technique_name' => 'Network Service Scanning',
                'tactic_name' => 'Reconnaissance'
            ],

            // Initial Access
            '/brute.?force|password.?attack|login.?attempt/i' => [
                'technique' => 'T1110',
                'tactic' => 'initial-access',
                'technique_name' => 'Brute Force',
                'tactic_name' => 'Initial Access'
            ],

            // Execution
            '/command.?injection|code.?injection|script.?execution/i' => [
                'technique' => 'T1059',
                'tactic' => 'execution',
                'technique_name' => 'Command and Scripting Interpreter',
                'tactic_name' => 'Execution'
            ],

            // Persistence
            '/backdoor|persistent|startup/i' => [
                'technique' => 'T1547',
                'tactic' => 'persistence',
                'technique_name' => 'Boot or Logon Autostart Execution',
                'tactic_name' => 'Persistence'
            ],

            // Defense Evasion
            '/encoding|obfuscat|steganography/i' => [
                'technique' => 'T1027',
                'tactic' => 'defense-evasion',
                'technique_name' => 'Obfuscated Files or Information',
                'tactic_name' => 'Defense Evasion'
            ],

            // Credential Access
            '/credential|password.?dump|hash.?extract/i' => [
                'technique' => 'T1003',
                'tactic' => 'credential-access',
                'technique_name' => 'OS Credential Dumping',
                'tactic_name' => 'Credential Access'
            ],

            // Lateral Movement
            '/remote.?desktop|psexec|wmi/i' => [
                'technique' => 'T1021',
                'tactic' => 'lateral-movement',
                'technique_name' => 'Remote Services',
                'tactic_name' => 'Lateral Movement'
            ],

            // Collection
            '/data.?collect|file.?enum|screen.?capture/i' => [
                'technique' => 'T1005',
                'tactic' => 'collection',
                'technique_name' => 'Data from Local System',
                'tactic_name' => 'Collection'
            ],

            // Exfiltration
            '/data.?exfiltrat|file.?transfer|upload/i' => [
                'technique' => 'T1041',
                'tactic' => 'exfiltration',
                'technique_name' => 'Exfiltration Over C2 Channel',
                'tactic_name' => 'Exfiltration'
            ],

            // Impact
            '/dos|ddos|denial.?of.?service|resource.?exhaustion/i' => [
                'technique' => 'T1499',
                'tactic' => 'impact',
                'technique_name' => 'Endpoint Denial of Service',
                'tactic_name' => 'Impact'
            ]
        ];

        foreach ($mitrePatterns as $pattern => $mapping) {
            if (preg_match($pattern, $signature)) {
                return $mapping;
            }
        }

        return null;
    }

    public function batchEnrichIPs(array $ipAddresses): array
    {
        $results = [];

        foreach ($ipAddresses as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                $results[$ip] = $this->enrichIPAddress($ip);
            }
        }

        return $results;
    }
}
