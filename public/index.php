<?php

use Slim\Factory\AppFactory;
use Dotenv\Dotenv;

require __DIR__ . '/../vendor/autoload.php';

// Charger les variables d'environnement
if (file_exists(__DIR__ . '/../.env')) {
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->load();
}

// Créer l'application Slim
AppFactory::setContainer(require __DIR__ . '/../config/container.php');
$app = AppFactory::create();

// Middleware global
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(
    $_ENV['APP_DEBUG'] === 'true',
    true,
    true
);

// Routes
$routes = require __DIR__ . '/../config/routes.php';
$routes($app);

$app->run();


