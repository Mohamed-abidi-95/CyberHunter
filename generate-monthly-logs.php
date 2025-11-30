<?php

// Générateur de logs de sécurité pour 1 mois
require_once __DIR__ . '/vendor/autoload.php';

use Carbon\Carbon;

echo "🗂️ GÉNÉRATION DE LOGS DE SÉCURITÉ - 1 MOIS COMPLET\n";
echo "================================================\n\n";

// Configuration
$startDate = Carbon::now()->subMonth(); // Il y a 1 mois
$endDate = Carbon::now();
$totalDays = $endDate->diffInDays($startDate);

echo "📅 Période: Du " . $startDate->format('d/m/Y') . " au " . $endDate->format('d/m/Y') . " ($totalDays jours)\n";
echo "🎯 Objectif: Générer ~50,000 événements de sécurité réalistes\n\n";

// Types d'attaques avec fréquences réalistes
$attackPatterns = [
    // Attaques très fréquentes (70% du trafic)
    'common' => [
        'weight' => 70,
        'attacks' => [
            'ET SCAN nmap TCP' => ['severity' => 'medium', 'weight' => 20],
            'GPL SCAN nmap UDP' => ['severity' => 'medium', 'weight' => 15],
            'ET SCAN Potential SSH Scan' => ['severity' => 'high', 'weight' => 18],
            'GPL ATTACK_RESPONSE id check returned root' => ['severity' => 'critical', 'weight' => 10],
            'ET TROJAN Suspicious inbound to port 443' => ['severity' => 'high', 'weight' => 12],
            'GPL WEB_ATTACKS /etc/passwd' => ['severity' => 'critical', 'weight' => 8],
            'ET POLICY PE EXE or DLL Windows file download' => ['severity' => 'medium', 'weight' => 17]
        ]
    ],
    // Attaques modérées (20% du trafic)
    'moderate' => [
        'weight' => 20,
        'attacks' => [
            'ET MALWARE User-Agent (Win32.Rbot)' => ['severity' => 'critical', 'weight' => 25],
            'GPL SQL worm propagation attempt' => ['severity' => 'critical', 'weight' => 20],
            'ET EXPLOIT Adobe Flash Player vulnerability' => ['severity' => 'critical', 'weight' => 15],
            'GPL BACKDOOR netbus active' => ['severity' => 'critical', 'weight' => 10],
            'ET TROJAN Backdoor family dropper' => ['severity' => 'critical', 'weight' => 15],
            'GPL ATTACK_RESPONSE command completed' => ['severity' => 'high', 'weight' => 15]
        ]
    ],
    // Attaques rares mais critiques (10% du trafic)
    'critical' => [
        'weight' => 10,
        'attacks' => [
            'ET EXPLOIT Windows SMB Remote Code Execution' => ['severity' => 'critical', 'weight' => 30],
            'GPL BACKDOOR QAZ Worm propagation' => ['severity' => 'critical', 'weight' => 20],
            'ET MALWARE Zeus Banking Trojan' => ['severity' => 'critical', 'weight' => 25],
            'GPL EXPLOIT NTPDX buffer overflow' => ['severity' => 'critical', 'weight' => 25]
        ]
    ]
];

// Plages d'IPs réalistes pour simulation géographique
$ipRanges = [
    'China' => ['202.96.128.0', '202.96.255.255', 'CN'],
    'Russia' => ['78.108.160.0', '78.108.191.255', 'RU'],
    'United States' => ['198.51.100.0', '198.51.100.255', 'US'],
    'Germany' => ['203.0.113.0', '203.0.113.127', 'DE'],
    'France' => ['192.168.1.0', '192.168.1.255', 'FR'],
    'United Kingdom' => ['198.51.100.128', '198.51.100.255', 'GB'],
    'Brazil' => ['200.144.0.0', '200.144.63.255', 'BR'],
    'India' => ['203.0.113.128', '203.0.113.191', 'IN'],
    'South Korea' => ['211.115.0.0', '211.115.127.255', 'KR'],
    'Japan' => ['202.248.0.0', '202.248.127.255', 'JP'],
    'Canada' => ['198.51.100.192', '198.51.100.223', 'CA'],
    'Australia' => ['203.0.113.192', '203.0.113.223', 'AU'],
    'Netherlands' => ['194.109.0.0', '194.109.63.255', 'NL'],
    'Turkey' => ['212.156.0.0', '212.156.127.255', 'TR'],
    'Iran' => ['5.23.0.0', '5.23.127.255', 'IR']
];

// Ports cibles réalistes
$targetPorts = [
    22 => 'SSH',
    80 => 'HTTP',
    443 => 'HTTPS',
    21 => 'FTP',
    23 => 'Telnet',
    25 => 'SMTP',
    53 => 'DNS',
    110 => 'POP3',
    143 => 'IMAP',
    993 => 'IMAPS',
    995 => 'POP3S',
    3389 => 'RDP',
    5900 => 'VNC',
    1433 => 'MSSQL',
    3306 => 'MySQL',
    5432 => 'PostgreSQL'
];

$destinationIPs = [
    '192.168.1.10', '192.168.1.20', '192.168.1.30',
    '10.0.0.50', '10.0.0.100', '172.16.1.10'
];

// Fonction pour générer une IP dans une plage
function generateIPInRange($startIP, $endIP) {
    $start = ip2long($startIP);
    $end = ip2long($endIP);
    return long2ip(rand($start, $end));
}

// Fonction pour sélectionner une attaque pondérée
function selectWeightedAttack($attackPatterns) {
    $totalWeight = 0;
    foreach ($attackPatterns as $category) {
        $totalWeight += $category['weight'];
    }

    $random = rand(1, $totalWeight);
    $current = 0;

    foreach ($attackPatterns as $category) {
        $current += $category['weight'];
        if ($random <= $current) {
            // Sélectionner une attaque dans cette catégorie
            $attacks = $category['attacks'];
            $attackWeights = array_column($attacks, 'weight');
            $attackTotal = array_sum($attackWeights);
            $attackRandom = rand(1, $attackTotal);

            $attackCurrent = 0;
            foreach ($attacks as $signature => $details) {
                $attackCurrent += $details['weight'];
                if ($attackRandom <= $attackCurrent) {
                    return [$signature, $details['severity']];
                }
            }
        }
    }

    return ['Unknown Attack', 'medium'];
}

// Générer les logs
$logEntries = [];
$totalEvents = 0;

echo "⏳ Génération en cours...\n";

for ($day = 0; $day < $totalDays; $day++) {
    $currentDate = $startDate->copy()->addDays($day);
    $dayOfWeek = $currentDate->dayOfWeek;
    $isWeekend = ($dayOfWeek == Carbon::SATURDAY || $dayOfWeek == Carbon::SUNDAY);

    // Patterns d'activité réalistes
    // Weekends: moins d'activité (50-150 événements/jour)
    // Jours ouvrables: plus d'activité (150-400 événements/jour)
    $baseDailyEvents = $isWeekend ? rand(50, 150) : rand(150, 400);

    // Heures de pic d'activité (9h-18h en semaine, réparti le weekend)
    for ($hour = 0; $hour < 24; $hour++) {
        $hourlyMultiplier = 1;

        if (!$isWeekend) {
            // Heures de bureau: plus d'activité
            if ($hour >= 9 && $hour <= 18) {
                $hourlyMultiplier = rand(150, 300) / 100; // 1.5x à 3x plus d'activité
            } elseif ($hour >= 19 && $hour <= 23) {
                $hourlyMultiplier = rand(80, 120) / 100; // Activité modérée en soirée
            } else {
                $hourlyMultiplier = rand(20, 50) / 100; // Faible activité la nuit
            }
        } else {
            // Weekend: activité plus répartie
            if ($hour >= 10 && $hour <= 22) {
                $hourlyMultiplier = rand(80, 150) / 100;
            } else {
                $hourlyMultiplier = rand(30, 80) / 100;
            }
        }

        $hourlyEvents = max(1, intval(($baseDailyEvents / 24) * $hourlyMultiplier));

        for ($event = 0; $event < $hourlyEvents; $event++) {
            // Timestamp précis avec secondes aléatoires
            $timestamp = $currentDate->copy()
                ->setHour($hour)
                ->setMinute(rand(0, 59))
                ->setSecond(rand(0, 59));

            // Sélectionner une IP source géographiquement distribuée
            $countryNames = array_keys($ipRanges);
            $selectedCountry = $countryNames[array_rand($countryNames)];
            $ipRange = $ipRanges[$selectedCountry];
            $srcIP = generateIPInRange($ipRange[0], $ipRange[1]);

            // IP de destination
            $dstIP = $destinationIPs[array_rand($destinationIPs)];

            // Port de destination
            $dstPort = array_rand($targetPorts);
            $service = $targetPorts[$dstPort];

            // Sélectionner le type d'attaque
            [$signature, $severity] = selectWeightedAttack($attackPatterns);

            // Protocole (principalement TCP)
            $protocol = rand(1, 100) <= 85 ? 'TCP' : (rand(1, 100) <= 60 ? 'UDP' : 'ICMP');

            // Action (la plupart bloquées par le firewall/IDS)
            $actions = ['blocked', 'allowed', 'detected'];
            $actionWeights = [70, 15, 15]; // 70% bloquées, 15% autorisées, 15% détectées
            $actionRand = rand(1, 100);
            if ($actionRand <= 70) $action = 'blocked';
            elseif ($actionRand <= 85) $action = 'allowed';
            else $action = 'detected';

            // Formats de logs alternés (Suricata JSON + formats texte)
            if (rand(1, 100) <= 60) {
                // Format Suricata JSON
                $logEntry = json_encode([
                    'timestamp' => $timestamp->toISOString(),
                    'event_type' => 'alert',
                    'src_ip' => $srcIP,
                    'src_port' => rand(1024, 65535),
                    'dest_ip' => $dstIP,
                    'dest_port' => $dstPort,
                    'proto' => $protocol,
                    'alert' => [
                        'action' => $action,
                        'gid' => rand(1, 100),
                        'signature_id' => rand(2000000, 2999999),
                        'rev' => rand(1, 10),
                        'signature' => $signature,
                        'category' => 'Attempted Administrator Privilege Gain',
                        'severity' => rand(1, 4)
                    ],
                    'payload_printable' => 'Sample payload data',
                    'stream' => rand(0, 2),
                    'host' => 'security-sensor-01'
                ]);
            } else {
                // Format texte traditionnel
                $logEntry = sprintf(
                    "%s [%s] %s: %s %s:%d -> %s:%d (%s) [Priority: %d]",
                    $timestamp->format('Y-m-d H:i:s'),
                    strtoupper($action),
                    $severity,
                    $protocol,
                    $srcIP,
                    rand(1024, 65535),
                    $dstIP,
                    $dstPort,
                    $signature,
                    $severity == 'critical' ? 1 : ($severity == 'high' ? 2 : 3)
                );
            }

            $logEntries[] = $logEntry;
            $totalEvents++;
        }
    }

    // Affichage du progrès
    if ($day % 3 == 0 || $day == $totalDays - 1) {
        $progress = round(($day + 1) / $totalDays * 100, 1);
        echo "   📊 Jour " . ($day + 1) . "/$totalDays ($progress%) - Événements générés: " . number_format($totalEvents) . "\n";
    }
}

echo "\n✅ Génération terminée!\n";
echo "📈 Total événements: " . number_format($totalEvents) . "\n";
echo "📅 Période couverte: $totalDays jours\n";
echo "⚡ Moyenne: " . round($totalEvents / $totalDays, 1) . " événements/jour\n\n";

// Sauvegarder le fichier
$filename = 'data/comprehensive_security_logs_' . date('Y_m_d') . '.log';
$logContent = implode("\n", $logEntries);

// S'assurer que le dossier data existe
if (!is_dir('data')) {
    mkdir('data', 0755, true);
    echo "📁 Dossier 'data' créé\n";
}

file_put_contents($filename, $logContent);

echo "💾 Fichier sauvegardé: $filename\n";
echo "📦 Taille du fichier: " . round(filesize($filename) / (1024*1024), 2) . " MB\n\n";

// Statistiques détaillées
echo "📊 STATISTIQUES DÉTAILLÉES\n";
echo "==========================\n";

// Analyser les types d'attaques
$signatureCounts = [];
$severityCounts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0];
$countryCounts = array_fill_keys(array_keys($ipRanges), 0);

foreach ($logEntries as $entry) {
    // Extraction des infos (approximative pour les stats)
    if (strpos($entry, '"signature"') !== false) {
        // JSON format
        $data = json_decode($entry, true);
        if (isset($data['alert']['signature'])) {
            $sig = $data['alert']['signature'];
            $signatureCounts[$sig] = ($signatureCounts[$sig] ?? 0) + 1;
        }
    } else {
        // Format texte - extraction basique
        foreach ($attackPatterns as $category) {
            foreach ($category['attacks'] as $signature => $details) {
                if (strpos($entry, $signature) !== false) {
                    $signatureCounts[$signature] = ($signatureCounts[$signature] ?? 0) + 1;
                    $severityCounts[$details['severity']]++;
                    break 2;
                }
            }
        }
    }
}

// Afficher top 10 des attaques
arsort($signatureCounts);
echo "🎯 Top 10 Types d'Attaques:\n";
$i = 1;
foreach (array_slice($signatureCounts, 0, 10, true) as $signature => $count) {
    $percentage = round($count / $totalEvents * 100, 1);
    echo "   $i. $signature: " . number_format($count) . " ($percentage%)\n";
    $i++;
}

echo "\n🚨 Répartition par Sévérité:\n";
foreach ($severityCounts as $severity => $count) {
    if ($count > 0) {
        $percentage = round($count / $totalEvents * 100, 1);
        echo "   " . ucfirst($severity) . ": " . number_format($count) . " ($percentage%)\n";
    }
}

echo "\n🎉 FICHIER DE LOGS 1 MOIS GÉNÉRÉ AVEC SUCCÈS!\n\n";
echo "📋 Instructions d'utilisation:\n";
echo "   1. 📤 Uploadez le fichier via http://localhost:3000/upload\n";
echo "   2. ⏳ Attendez l'analyse automatique\n";
echo "   3. 🚀 Consultez le dashboard temps réel avec " . number_format($totalEvents) . " événements!\n";
echo "   4. 🗺️  Explorez la répartition géographique mondiale\n";
echo "   5. 📊 Analysez les tendances sur 1 mois complet\n\n";

echo "🔗 Fichier généré: $filename\n";
echo "🎯 Prêt pour l'upload et l'analyse!\n";
