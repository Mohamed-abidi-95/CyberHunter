<?php

echo "🛡️ CyberHunter Database Setup\n";
echo "============================\n\n";

require_once __DIR__ . '/../vendor/autoload.php';

use DataOPS\Core\Database;

try {
    // Configuration
    $config = [
        'driver' => 'sqlite',
        'database' => __DIR__ . '/../database.sqlite'
    ];

    echo "📊 Initializing database...\n";

    $database = new Database($config);
    $connection = $database->getConnection();

    // Create tables
    echo "🔧 Creating tables...\n";

    // Uploaded files table
    $connection->statement("CREATE TABLE IF NOT EXISTS uploaded_files (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        filename VARCHAR(255) NOT NULL,
        original_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        file_size INTEGER NOT NULL,
        mime_type VARCHAR(100),
        file_hash VARCHAR(64),
        status VARCHAR(50) DEFAULT 'uploaded',
        total_lines INTEGER DEFAULT 0,
        parsed_lines INTEGER DEFAULT 0,
        error_lines INTEGER DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Parsed logs table
    $connection->statement("CREATE TABLE IF NOT EXISTS parsed_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        file_id INTEGER NOT NULL,
        timestamp TIMESTAMP,
        src_ip VARCHAR(45),
        dst_ip VARCHAR(45),
        src_port INTEGER,
        dst_port INTEGER,
        protocol VARCHAR(20),
        signature TEXT,
        severity VARCHAR(20),
        action VARCHAR(50),
        bytes INTEGER,
        packets INTEGER,
        http_method VARCHAR(10),
        http_host VARCHAR(255),
        url TEXT,
        user_agent TEXT,
        event_type VARCHAR(50),
        raw_message TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (file_id) REFERENCES uploaded_files(id) ON DELETE CASCADE
    )");

    // GeoIP enrichment table
    $connection->statement("CREATE TABLE IF NOT EXISTS geoip_enrichment (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ip_address VARCHAR(45) UNIQUE NOT NULL,
        country_code VARCHAR(2),
        country_name VARCHAR(100),
        continent_code VARCHAR(2),
        continent_name VARCHAR(50),
        city VARCHAR(100),
        latitude DECIMAL(10,8),
        longitude DECIMAL(11,8),
        asn VARCHAR(20),
        organization VARCHAR(255),
        last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // MITRE ATT&CK mapping table
    $connection->statement("CREATE TABLE IF NOT EXISTS mitre_mapping (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        signature_pattern TEXT NOT NULL,
        mitre_tactic VARCHAR(100),
        mitre_technique VARCHAR(100),
        mitre_subtechnique VARCHAR(100),
        confidence_level INTEGER DEFAULT 50,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create indexes for performance
    echo "📈 Creating indexes...\n";

    $indexes = [
        "CREATE INDEX IF NOT EXISTS idx_parsed_logs_file_id ON parsed_logs(file_id)",
        "CREATE INDEX IF NOT EXISTS idx_parsed_logs_timestamp ON parsed_logs(timestamp)",
        "CREATE INDEX IF NOT EXISTS idx_parsed_logs_src_ip ON parsed_logs(src_ip)",
        "CREATE INDEX IF NOT EXISTS idx_parsed_logs_dst_ip ON parsed_logs(dst_ip)",
        "CREATE INDEX IF NOT EXISTS idx_parsed_logs_severity ON parsed_logs(severity)",
        "CREATE INDEX IF NOT EXISTS idx_geoip_ip ON geoip_enrichment(ip_address)",
        "CREATE INDEX IF NOT EXISTS idx_uploaded_files_status ON uploaded_files(status)"
    ];

    foreach ($indexes as $index) {
        $connection->statement($index);
    }

    // Insert sample MITRE mappings
    echo "🎯 Inserting MITRE ATT&CK mappings...\n";

    $mitreMappings = [
        [
            'signature_pattern' => '%SSH%Scan%',
            'mitre_tactic' => 'Discovery',
            'mitre_technique' => 'T1018',
            'mitre_subtechnique' => 'Remote System Discovery',
            'confidence_level' => 80,
            'description' => 'SSH scanning activities for remote system discovery'
        ],
        [
            'signature_pattern' => '%Brute%Force%',
            'mitre_tactic' => 'Credential Access',
            'mitre_technique' => 'T1110',
            'mitre_subtechnique' => 'Brute Force',
            'confidence_level' => 90,
            'description' => 'Brute force credential access attempts'
        ],
        [
            'signature_pattern' => '%Trojan%',
            'mitre_tactic' => 'Initial Access',
            'mitre_technique' => 'T1566',
            'mitre_subtechnique' => 'Spearphishing Attachment',
            'confidence_level' => 70,
            'description' => 'Trojan activity indicating initial access'
        ],
        [
            'signature_pattern' => '%Port%Scan%',
            'mitre_tactic' => 'Discovery',
            'mitre_technique' => 'T1046',
            'mitre_subtechnique' => 'Network Service Scanning',
            'confidence_level' => 85,
            'description' => 'Port scanning for network service discovery'
        ],
        [
            'signature_pattern' => '%Backdoor%',
            'mitre_tactic' => 'Persistence',
            'mitre_technique' => 'T1543',
            'mitre_subtechnique' => 'Create or Modify System Process',
            'confidence_level' => 95,
            'description' => 'Backdoor installation for persistence'
        ]
    ];

    foreach ($mitreMappings as $mapping) {
        $existing = $connection->table('mitre_mapping')
            ->where('signature_pattern', $mapping['signature_pattern'])
            ->first();

        if (!$existing) {
            $connection->table('mitre_mapping')->insert($mapping);
        }
    }

    echo "✅ Database setup completed successfully!\n\n";

    echo "📊 Database Statistics:\n";
    echo "======================\n";

    $tables = ['uploaded_files', 'parsed_logs', 'geoip_enrichment', 'mitre_mapping'];
    foreach ($tables as $table) {
        $count = $connection->table($table)->count();
        echo "📋 $table: " . number_format($count) . " records\n";
    }

    echo "\n🎉 Setup complete! Your CyberHunter database is ready.\n";

} catch (Exception $e) {
    echo "❌ Error during database setup: " . $e->getMessage() . "\n";
    exit(1);
}
