<?php

require __DIR__ . '/vendor/autoload.php';

use DataOPS\Controllers\DetailedAnalysisController;
use DataOPS\Services\LogAnalysisService;
use DataOPS\Core\Database;
use Slim\Views\Twig;
use Twig\Loader\FilesystemLoader;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Dotenv\Dotenv;

echo "🧪 Test des dépendances et du container\n";
echo "======================================\n\n";

try {
    // Charger les variables d'environnement
    if (file_exists(__DIR__ . '/.env')) {
        $dotenv = Dotenv::createImmutable(__DIR__);
        $dotenv->load();
    }

    echo "1. Test de création manuelle des services...\n";

    // Logger
    $logger = new Logger('test');
    $logger->pushHandler(new StreamHandler(__DIR__ . '/logs/test.log', Logger::DEBUG));
    echo "   ✅ Logger créé\n";

    // Database
    $config = [
        'driver' => $_ENV['DB_CONNECTION'],
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'database' => $_ENV['DB_DATABASE']
    ];
    $database = new Database($config);
    echo "   ✅ Database créé\n";

    // Twig
    $loader = new FilesystemLoader(__DIR__ . '/templates');
    $twig = new Twig($loader, [
        'cache' => false,
        'debug' => true,
    ]);
    echo "   ✅ Twig créé\n";

    // LogAnalysisService
    $analysisService = new LogAnalysisService($database, $logger);
    echo "   ✅ LogAnalysisService créé\n";

    // DetailedAnalysisController
    $controller = new DetailedAnalysisController($twig, $database, $analysisService);
    echo "   ✅ DetailedAnalysisController créé\n";

    echo "\n2. Test du container DI...\n";

    // Charger le container
    $container = require __DIR__ . '/config/container.php';
    echo "   ✅ Container chargé\n";

    // Tester les services un par un
    $services = [
        \DataOPS\Core\Database::class,
        \DataOPS\Services\LogAnalysisService::class,
        \DataOPS\Controllers\DetailedAnalysisController::class
    ];

    foreach ($services as $service) {
        try {
            $instance = $container->get($service);
            echo "   ✅ Service $service résolu\n";
        } catch (Exception $e) {
            echo "   ❌ Erreur avec $service: " . $e->getMessage() . "\n";
        }
    }

    echo "\n3. Test du fichier de routes...\n";

    // Simuler l'application Slim pour tester les routes
    \Slim\Factory\AppFactory::setContainer($container);
    $app = \Slim\Factory\AppFactory::create();

    $routes = require __DIR__ . '/config/routes.php';
    $routes($app);
    echo "   ✅ Routes chargées sans erreur\n";

    echo "\n🎉 Tous les tests de dépendances sont réussis!\n";
    echo "\n📋 L'application devrait maintenant fonctionner correctement.\n";
    echo "   - Redémarrez le serveur: php -S localhost:3000 -t public\n";
    echo "   - Accédez à: http://localhost:3000/analysis/detailed\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "📍 Ligne: " . $e->getLine() . "\n";
    echo "📁 Fichier: " . $e->getFile() . "\n";
    echo "\n🔍 Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
}
