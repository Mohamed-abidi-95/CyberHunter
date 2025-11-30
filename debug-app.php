<?php

// Debug du serveur
require __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;
use Slim\Factory\AppFactory;

// Charger les variables d'environnement
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}

// Activer l'affichage des erreurs
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    echo "Test de chargement de l'application...\n";

    // Créer l'application Slim
    AppFactory::setContainer(require __DIR__ . '/config/container.php');
    $app = AppFactory::create();
    echo "✅ Application créée\n";

    // Ajouter middleware
    $app->addBodyParsingMiddleware();
    $app->addRoutingMiddleware();
    $app->addErrorMiddleware(true, true, true);
    echo "✅ Middleware ajoutés\n";

    // Charger les routes
    $routes = require __DIR__ . '/config/routes.php';
    $routes($app);
    echo "✅ Routes chargées\n";

    // Simuler une requête GET vers /analysis/detailed
    $request = \Slim\Psr7\Factory\ServerRequestFactory::createFromGlobals();
    $request = $request->withUri(\Slim\Psr7\Factory\UriFactory::createFromString('/analysis/detailed'));
    $request = $request->withMethod('GET');

    echo "Test de la route /analysis/detailed...\n";
    $response = $app->handle($request);

    echo "✅ Réponse générée avec succès!\n";
    echo "Status: " . $response->getStatusCode() . "\n";
    echo "Headers: " . json_encode($response->getHeaders()) . "\n";

} catch (Exception $e) {
    echo "❌ Erreur détectée:\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "Fichier: " . $e->getFile() . "\n";
    echo "Ligne: " . $e->getLine() . "\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString() . "\n";
}
