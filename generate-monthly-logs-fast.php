<?php

// Générateur rapide de logs de sécurité - 1 mois
require_once __DIR__ . '/vendor/autoload.php';

use Carbon\Carbon;

echo "🗂️ GÉNÉRATION RAPIDE DE LOGS 1 MOIS\n";
echo "===================================\n\n";

$startDate = Carbon::now()->subMonth();
$endDate = Carbon::now();

// Patterns d'attaques condensés
$attacks = [
    'ET SCAN nmap TCP' => 'medium',
    'GPL SCAN nmap UDP' => 'medium',
    'ET SCAN Potential SSH Scan' => 'high',
    'GPL ATTACK_RESPONSE id check returned root' => 'critical',
    'ET TROJAN Suspicious inbound to port 443' => 'high',
    'GPL WEB_ATTACKS /etc/passwd' => 'critical',
    'ET POLICY PE EXE or DLL Windows file download' => 'medium',
    'ET MALWARE User-Agent (Win32.Rbot)' => 'critical',
    'GPL SQL worm propagation attempt' => 'critical',
    'ET EXPLOIT Adobe Flash Player vulnerability' => 'critical',
    'GPL BACKDOOR netbus active' => 'critical',
    'ET TROJAN Backdoor family dropper' => 'critical',
    'ET EXPLOIT Windows SMB Remote Code Execution' => 'critical',
    'GPL BACKDOOR QAZ Worm propagation' => 'critical',
    'ET MALWARE Zeus Banking Trojan' => 'critical'
];

$countries = [
    'CN' => '202.96.150',
    'RU' => '78.108.180',
    'US' => '198.51.100',
    'DE' => '203.0.113',
    'FR' => '192.168.1',
    'GB' => '198.51.100',
    'BR' => '200.144.30',
    'IN' => '203.0.113',
    'JP' => '202.248.60',
    'CA' => '198.51.100'
];

$targetIPs = ['192.168.1.10', '10.0.0.50', '172.16.1.10'];
$ports = [22, 80, 443, 21, 23, 25, 3389, 1433, 3306];

$logs = [];
$totalEvents = 0;
$daysCount = $endDate->diffInDays($startDate);

echo "📅 Génération de ~30,000 événements sur $daysCount jours...\n\n";

for ($day = 0; $day < $daysCount; $day++) {
    $date = $startDate->copy()->addDays($day);
    $isWeekend = $date->isWeekend();

    // 100-200 événements par jour (moins le weekend)
    $dailyEvents = $isWeekend ? rand(80, 120) : rand(150, 200);

    for ($i = 0; $i < $dailyEvents; $i++) {
        $timestamp = $date->copy()
            ->setHour(rand(0, 23))
            ->setMinute(rand(0, 59))
            ->setSecond(rand(0, 59));

        // IP source aléatoire
        $countryCode = array_rand($countries);
        $ipBase = $countries[$countryCode];
        $srcIP = $ipBase . '.' . rand(1, 254);

        $dstIP = $targetIPs[array_rand($targetIPs)];
        $dstPort = $ports[array_rand($ports)];

        $signature = array_rand($attacks);
        $severity = $attacks[$signature];

        $actions = ['blocked', 'allowed', 'detected'];
        $action = $actions[array_rand($actions)];

        // Format Suricata simplifié
        $logEntry = json_encode([
            'timestamp' => $timestamp->toISOString(),
            'event_type' => 'alert',
            'src_ip' => $srcIP,
            'src_port' => rand(1024, 65535),
            'dest_ip' => $dstIP,
            'dest_port' => $dstPort,
            'proto' => 'TCP',
            'alert' => [
                'action' => $action,
                'gid' => 1,
                'signature_id' => rand(2000000, 2999999),
                'signature' => $signature,
                'severity' => $severity == 'critical' ? 1 : ($severity == 'high' ? 2 : 3)
            ]
        ]);

        $logs[] = $logEntry;
        $totalEvents++;
    }

    if ($day % 5 == 0) {
        echo "📊 Jour " . ($day + 1) . "/$daysCount - Événements: " . number_format($totalEvents) . "\n";
    }
}

// Sauvegarder
if (!is_dir('data')) {
    mkdir('data', 0755, true);
}

$filename = 'data/monthly_security_logs_' . date('Y_m_d') . '.log';
file_put_contents($filename, implode("\n", $logs));

$fileSize = round(filesize($filename) / (1024*1024), 2);

echo "\n✅ GÉNÉRATION TERMINÉE!\n";
echo "==========================================\n";
echo "📈 Total événements: " . number_format($totalEvents) . "\n";
echo "📅 Période: $daysCount jours\n";
echo "⚡ Moyenne: " . round($totalEvents / $daysCount) . " événements/jour\n";
echo "💾 Fichier: $filename\n";
echo "📦 Taille: {$fileSize} MB\n\n";

echo "🚀 PRÊT POUR L'UPLOAD!\n";
echo "=====================\n";
echo "1. 📤 Allez sur http://localhost:3000/upload\n";
echo "2. 📁 Uploadez le fichier: $filename\n";
echo "3. ⏳ Attendez l'analyse (peut prendre 1-2 minutes)\n";
echo "4. 🎯 Consultez le dashboard live avec " . number_format($totalEvents) . " événements!\n";
echo "5. 📊 Explorez les visualisations enrichies\n\n";

// Mini-analyse
$criticalCount = 0;
$highCount = 0;
foreach ($logs as $log) {
    $data = json_decode($log, true);
    if ($data['alert']['severity'] == 1) $criticalCount++;
    elseif ($data['alert']['severity'] == 2) $highCount++;
}

echo "🚨 Aperçu Sécurité:\n";
echo "   🔴 Critiques: " . number_format($criticalCount) . " (" . round($criticalCount/$totalEvents*100, 1) . "%)\n";
echo "   🟠 Élevées: " . number_format($highCount) . " (" . round($highCount/$totalEvents*100, 1) . "%)\n";
echo "   🌍 Pays sources: " . count($countries) . "\n\n";

echo "🎉 Votre dashboard temps réel va être spectaculaire avec ces données!\n";
