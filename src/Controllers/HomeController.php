<?php

namespace DataOPS\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

class HomeController
{
    private Twig $twig;

    public function __construct(Twig $twig)
    {
        $this->twig = $twig;
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->twig->render($response, 'home/index.twig', [
            'title' => 'DataOPS Log Analyzer',
            'description' => 'Plateforme d\'analyse avancée de logs de sécurité'
        ]);
    }
}
