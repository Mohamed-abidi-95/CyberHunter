<?php

require __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;
use Dotenv\Dotenv;

// Charger les variables d'environnement
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}

echo "Initialisation de la base de données...\n";

try {
    // Créer la connexion à la base de données
    $config = [
        'driver' => $_ENV['DB_CONNECTION'],
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ];

    if ($_ENV['DB_CONNECTION'] === 'sqlite') {
        $config['database'] = $_ENV['DB_DATABASE'];
    } else {
        $config = array_merge($config, [
            'host' => $_ENV['DB_HOST'],
            'port' => $_ENV['DB_PORT'],
            'database' => $_ENV['DB_DATABASE'],
            'username' => $_ENV['DB_USERNAME'],
            'password' => $_ENV['DB_PASSWORD'],
        ]);
    }

    $database = new Database($config);

    // Créer les tables
    echo "Création des tables...\n";
    $database->createSchema();
    echo "✅ Tables créées avec succès!\n";

    // Insérer quelques données d'exemple pour MITRE
    echo "Insertion des données MITRE ATT&CK...\n";
    $connection = $database->getConnection();

    $mitreData = [
        [
            'signature' => 'Port scan detected',
            'mitre_technique' => 'T1046',
            'mitre_tactic' => 'reconnaissance',
            'technique_name' => 'Network Service Scanning',
            'tactic_name' => 'Reconnaissance',
            'description' => 'Adversaries may attempt to get a listing of services running on remote hosts and local network infrastructure devices'
        ],
        [
            'signature' => 'Brute force login attempt',
            'mitre_technique' => 'T1110',
            'mitre_tactic' => 'initial-access',
            'technique_name' => 'Brute Force',
            'tactic_name' => 'Initial Access',
            'description' => 'Adversaries may use brute force techniques to gain access to accounts when passwords are unknown'
        ],
        [
            'signature' => 'SQL injection attempt',
            'mitre_technique' => 'T1190',
            'mitre_tactic' => 'initial-access',
            'technique_name' => 'Exploit Public-Facing Application',
            'tactic_name' => 'Initial Access',
            'description' => 'Adversaries may attempt to take advantage of a weakness in an Internet-facing computer or program'
        ],
        [
            'signature' => 'Command injection detected',
            'mitre_technique' => 'T1059',
            'mitre_tactic' => 'execution',
            'technique_name' => 'Command and Scripting Interpreter',
            'tactic_name' => 'Execution',
            'description' => 'Adversaries may abuse command and script interpreters to execute commands, scripts, or binaries'
        ],
        [
            'signature' => 'Backdoor communication',
            'mitre_technique' => 'T1071',
            'mitre_tactic' => 'command-and-control',
            'technique_name' => 'Application Layer Protocol',
            'tactic_name' => 'Command and Control',
            'description' => 'Adversaries may communicate using application layer protocols to blend in with existing traffic'
        ]
    ];

    foreach ($mitreData as $data) {
        $connection->table('mitre_mapping')->insert(array_merge($data, [
            'created_at' => now(),
            'updated_at' => now()
        ]));
    }

    echo "✅ Données MITRE ATT&CK insérées!\n";
    echo "🎉 Base de données initialisée avec succès!\n\n";

    echo "Étapes suivantes:\n";
    echo "1. Configurez vos APIs dans le fichier .env (optionnel)\n";
    echo "2. Téléchargez la base GeoIP dans ./data/ (optionnel)\n";
    echo "3. Démarrez le serveur: php -S localhost:8080 -t public/\n";
    echo "4. Ouvrez http://localhost:8080 dans votre navigateur\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
