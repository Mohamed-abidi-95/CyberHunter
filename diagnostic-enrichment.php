<?php

echo "🔍 DIAGNOSTIC COMPLET DE L'ENRICHISSEMENT\n";
echo "=========================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;

echo "⏱️ État actuel: " . date('Y-m-d H:i:s') . "\n\n";

try {
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];
    
    $database = new Database($config);
    $connection = $database->getConnection();
    
    echo "1. 📊 ÉTAT DE LA BASE DE DONNÉES\n";
    echo "================================\n";
    
    // Vérifier les tables
    $tables = ['uploaded_files', 'parsed_logs', 'geoip_enrichment', 'mitre_mapping'];
    foreach ($tables as $table) {
        try {
            $count = $connection->table($table)->count();
            echo "   📋 Table $table: " . number_format($count) . " entrées\n";
        } catch (Exception $e) {
            echo "   ❌ Table $table: Erreur - " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n2. 📁 FICHIERS UPLOADÉS\n";
    echo "=======================\n";
    
    $files = $connection->table('uploaded_files')
        ->orderBy('created_at', 'desc')
        ->limit(3)
        ->get();
    
    foreach ($files as $file) {
        echo "   📄 {$file->original_name}\n";
        echo "      ID: {$file->id}\n";
        echo "      Statut: " . strtoupper($file->status) . "\n";
        echo "      Lignes totales: " . number_format($file->total_lines) . "\n";
        echo "      Lignes parsées: " . number_format($file->parsed_lines) . "\n";
        echo "      Créé: {$file->created_at}\n";
        echo "      Modifié: {$file->updated_at}\n\n";
    }
    
    $latestFile = $files->first();
    
    if ($latestFile) {
        echo "3. 🔍 ANALYSE DU DERNIER FICHIER\n";
        echo "================================\n";
        echo "   📄 Fichier: {$latestFile->original_name}\n";
        echo "   🆔 ID: {$latestFile->id}\n";
        echo "   📊 Statut: " . strtoupper($latestFile->status) . "\n\n";
        
        // Vérifier les événements parsés pour ce fichier
        $parsedCount = $connection->table('parsed_logs')
            ->where('file_id', $latestFile->id)
            ->count();
        
        echo "   📈 Événements en base: " . number_format($parsedCount) . "\n";
        
        if ($parsedCount > 0) {
            echo "\n4. 📊 ANALYSE DES DONNÉES PARSÉES\n";
            echo "=================================\n";
            
            // Top IPs
            $topIPs = $connection->table('parsed_logs')
                ->where('file_id', $latestFile->id)
                ->selectRaw('src_ip, COUNT(*) as count')
                ->groupBy('src_ip')
                ->orderBy('count', 'desc')
                ->limit(5)
                ->get();
            
            echo "   🔝 Top 5 IPs sources:\n";
            foreach ($topIPs as $ip) {
                echo "      📍 {$ip->src_ip}: {$ip->count} événements\n";
            }
            
            // Répartition sévérité
            $severities = $connection->table('parsed_logs')
                ->where('file_id', $latestFile->id)
                ->selectRaw('severity, COUNT(*) as count')
                ->groupBy('severity')
                ->get();
            
            echo "\n   🚨 Répartition par sévérité:\n";
            foreach ($severities as $sev) {
                if ($sev->severity) {
                    $percentage = round(($sev->count / $parsedCount) * 100, 1);
                    echo "      " . ucfirst($sev->severity) . ": {$sev->count} ({$percentage}%)\n";
                }
            }
            
        } else {
            echo "\n4. 🔄 DIAGNOSTIC DE L'ENRICHISSEMENT\n";
            echo "====================================\n";
            
            // Le fichier existe mais pas d'événements en base
            if ($latestFile->status === 'parsed') {
                echo "   ⏳ Statut 'PARSED' détecté\n";
                echo "   🔍 Cela signifie que le parsing est fini mais l'enrichissement est en cours\n";
                echo "   📝 Les événements sont en cours d'insertion dans la base\n";
                echo "   ⏰ Cela peut prendre encore 1-3 minutes pour " . number_format($latestFile->total_lines) . " événements\n\n";
                
                echo "   💡 QUE SE PASSE-T-IL MAINTENANT ?\n";
                echo "   =================================\n";
                echo "   1. ✅ Parsing du fichier terminé\n";
                echo "   2. 🔄 Insertion des événements en base (en cours)\n";
                echo "   3. 🌍 Enrichissement géographique (en attente)\n";
                echo "   4. 🎯 Mapping MITRE ATT&CK (en attente)\n";
                echo "   5. ✅ Finalisation (à venir)\n\n";
                
            } elseif ($latestFile->status === 'enriching') {
                echo "   🌍 Statut 'ENRICHING' détecté\n";
                echo "   🔄 Enrichissement des données en cours\n";
                
            } else {
                echo "   📊 Statut: {$latestFile->status}\n";
                echo "   🤔 État inattendu, diagnostic nécessaire\n";
            }
        }
        
        echo "\n5. 🎯 RECOMMANDATIONS\n";
        echo "=====================\n";
        
        if ($parsedCount === 0 && $latestFile->status === 'parsed') {
            echo "   ⏳ SITUATION NORMALE - Enrichissement en cours\n";
            echo "   📝 Le fichier de " . number_format($latestFile->total_lines) . " événements est en cours de traitement\n";
            echo "   ⏰ Temps estimé restant: 2-5 minutes\n";
            echo "   💡 Soyez patient, c'est un gros fichier !\n\n";
            
            echo "   🔄 QUE FAIRE ?\n";
            echo "   =============\n";
            echo "   1. ☕ Prenez un café - c'est normal que ça prenne du temps\n";
            echo "   2. 📱 Revenez dans 3-5 minutes\n";
            echo "   3. 🌐 Ou vérifiez directement sur http://localhost:3000/analysis\n\n";
            
        } elseif ($parsedCount > 0) {
            echo "   🎉 DONNÉES DISPONIBLES !\n";
            echo "   ========================\n";
            echo "   ✅ " . number_format($parsedCount) . " événements prêts\n";
            echo "   🚀 Vous pouvez maintenant accéder aux dashboards !\n\n";
            
            echo "   🌐 ACCÈS DASHBOARDS:\n";
            echo "   ====================\n";
            echo "   📊 Dashboard Live: http://localhost:3000/dashboard/live/{$latestFile->id}\n";
            echo "   🔍 Analyse détaillée: http://localhost:3000/analysis/detailed/{$latestFile->id}\n";
            echo "   📈 Visualisations: http://localhost:3000/visualization/dashboard/{$latestFile->id}\n\n";
        }
        
        // Vérification des logs d'erreur
        if (file_exists('./logs/app.log')) {
            $logContent = tail('./logs/app.log', 10);
            if (!empty($logContent)) {
                echo "\n6. 📋 DERNIERS LOGS\n";
                echo "==================\n";
                echo $logContent . "\n";
            }
        }
        
        echo "\n7. ⏰ STATUT TEMPOREL\n";
        echo "====================\n";
        $uploadTime = new DateTime($latestFile->created_at);
        $now = new DateTime();
        $timeDiff = $now->diff($uploadTime);
        
        echo "   📤 Uploadé il y a: " . $timeDiff->format('%i minutes %s secondes') . "\n";
        
        if ($timeDiff->i > 10) {
            echo "   ⚠️  Plus de 10 minutes écoulées\n";
            echo "   💡 Le processus peut être bloqué\n";
            echo "   🔄 Essayez de re-uploader le fichier si nécessaire\n";
        } else {
            echo "   ✅ Temps d'attente normal\n";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Erreur de diagnostic: " . $e->getMessage() . "\n";
    echo "📍 Chemin base: " . realpath('./database.sqlite') . "\n";
    echo "🔍 Fichier existe: " . (file_exists('./database.sqlite') ? 'OUI' : 'NON') . "\n";
}

function tail($filename, $lines = 10) {
    if (!file_exists($filename)) return '';
    $data = file($filename);
    return implode('', array_slice($data, -$lines));
}

echo "\n🏁 Diagnostic terminé à " . date('H:i:s') . "\n";
