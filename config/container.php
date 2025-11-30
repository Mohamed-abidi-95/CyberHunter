<?php

use DI\ContainerBuilder;
use DataOPS\Core\Database;
use DataOPS\Services\LogParserService;
use DataOPS\Services\EnrichmentService;
use DataOPS\Services\VisualizationService;
use DataOPS\Services\LogAnalysisService;
use DataOPS\Services\LiveMetricsService;
use DataOPS\Controllers\HomeController;
use DataOPS\Controllers\UploadController;
use DataOPS\Controllers\AnalysisController;
use DataOPS\Controllers\DetailedAnalysisController;
use DataOPS\Controllers\LiveDashboardController;
use DataOPS\Controllers\VisualizationController;
use DataOPS\Controllers\ApiController;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Predis\Client as RedisClient;
use Slim\Views\Twig;
use Twig\Loader\FilesystemLoader;

$containerBuilder = new ContainerBuilder();

$containerBuilder->addDefinitions([
    // Twig
    Twig::class => function () {
        $loader = new FilesystemLoader(__DIR__ . '/../templates');
        return new Twig($loader, [
            'cache' => false, // Désactivé pour le développement
            'debug' => $_ENV['APP_DEBUG'] === 'true',
        ]);
    },
    // Logger
    Logger::class => function () {
        $logger = new Logger('dataops');
        $logger->pushHandler(new StreamHandler($_ENV['LOG_PATH'] . '/app.log', $_ENV['LOG_LEVEL']));
        return $logger;
    },

    // Database
    Database::class => function () {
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

        return new Database($config);
    },

    // Redis
    RedisClient::class => function () {
        return new RedisClient([
            'scheme' => 'tcp',
            'host' => $_ENV['REDIS_HOST'],
            'port' => $_ENV['REDIS_PORT'],
            'password' => $_ENV['REDIS_PASSWORD'] ?: null,
        ]);
    },

    // Services
    LogParserService::class => function ($container) {
        return new LogParserService(
            $container->get(Database::class),
            $container->get(Logger::class)
        );
    },

    EnrichmentService::class => function ($container) {
        return new EnrichmentService(
            $container->get(RedisClient::class),
            $container->get(Logger::class)
        );
    },

    VisualizationService::class => function ($container) {
        return new VisualizationService(
            $container->get(Database::class),
            $container->get(Logger::class)
        );
    },

    LogAnalysisService::class => function ($container) {
        return new LogAnalysisService(
            $container->get(Database::class),
            $container->get(Logger::class)
        );
    },

    LiveMetricsService::class => function ($container) {
        return new LiveMetricsService(
            $container->get(Database::class)
        );
    },

    // Controllers
    HomeController::class => function ($container) {
        return new HomeController($container->get(Twig::class));
    },

    UploadController::class => function ($container) {
        return new UploadController(
            $container->get(Twig::class),
            $container->get(LogParserService::class)
        );
    },

    AnalysisController::class => function ($container) {
        return new AnalysisController(
            $container->get(Twig::class),
            $container->get(Database::class),
            $container->get(EnrichmentService::class)
        );
    },

    DetailedAnalysisController::class => function ($container) {
        return new DetailedAnalysisController(
            $container->get(Twig::class),
            $container->get(Database::class),
            $container->get(LogAnalysisService::class)
        );
    },

    LiveDashboardController::class => function ($container) {
        return new LiveDashboardController(
            $container->get(Database::class),
            $container->get(LiveMetricsService::class),
            $container->get(Twig::class)
        );
    },

    VisualizationController::class => function ($container) {
        return new VisualizationController(
            $container->get(Twig::class),
            $container->get(Database::class)
        );
    },

    ApiController::class => function ($container) {
        return new ApiController(
            $container->get(VisualizationService::class)
        );
    },
]);

return $containerBuilder->build();
