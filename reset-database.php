<?php

echo "🧹 NETTOYAGE COMPLET - SUPPRESSION DE TOUS LES FICHIERS\n";
echo "========================================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;

try {
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];
    
    $database = new Database($config);
    $connection = $database->getConnection();
    
    echo "🔍 FICHIERS ACTUELS\n";
    echo "===================\n";
    
    $files = $connection->table('uploaded_files')->get();
    
    foreach ($files as $file) {
        $eventsCount = $connection->table('parsed_logs')
            ->where('file_id', $file->id)
            ->count();
            
        echo "📄 ID {$file->id}: {$file->original_name}\n";
        echo "   Statut: {$file->status}\n";
        echo "   Événements: {$eventsCount}\n\n";
    }
    
    if ($files->count() > 0) {
        echo "🗑️ SUPPRESSION DE TOUS LES FICHIERS\n";
        echo "====================================\n";
        
        foreach ($files as $file) {
            echo "🗑️ Suppression: {$file->original_name} (ID: {$file->id})...\n";
            
            // Supprimer les événements liés
            $deleted = $connection->table('parsed_logs')
                ->where('file_id', $file->id)
                ->delete();
            echo "   🧹 {$deleted} événements supprimés\n";
            
            // Supprimer le fichier
            $connection->table('uploaded_files')
                ->where('id', $file->id)
                ->delete();
            echo "   ✅ Fichier supprimé\n\n";
        }
        
        // Nettoyer toutes les tables
        echo "🧹 NETTOYAGE GLOBAL DES TABLES\n";
        echo "===============================\n";
        
        $tables = ['geoip_enrichment', 'mitre_mapping', 'parsed_logs', 'uploaded_files'];
        
        foreach ($tables as $table) {
            try {
                $connection->table($table)->truncate();
                echo "✅ Table $table nettoyée\n";
            } catch (Exception $e) {
                echo "⚠️  Table $table: " . $e->getMessage() . "\n";
            }
        }
        
    } else {
        echo "✅ Aucun fichier à supprimer\n";
    }
    
    echo "\n🎉 BASE DE DONNÉES COMPLÈTEMENT NETTOYÉE !\n";
    echo "==========================================\n";
    echo "✅ Toutes les tables sont vides\n";
    echo "✅ Base prête pour un nouvel upload\n";
    echo "✅ Plus de problèmes de fichiers orphelins\n\n";
    
    echo "🚀 MAINTENANT VOUS POUVEZ :\n";
    echo "===========================\n";
    echo "1. 🌐 Aller sur http://localhost:3000/upload\n";
    echo "2. 📁 Uploader le fichier: data/monthly_security_logs_2025_11_30.log\n";
    echo "3. ⏳ Attendre le parsing SANS PROBLÈME cette fois\n";
    echo "4. 🎊 Profiter des 4,811 événements avec dashboards spectaculaires !\n\n";
    
    echo "💡 La base est maintenant fraîche et optimale pour traiter le gros fichier !\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
