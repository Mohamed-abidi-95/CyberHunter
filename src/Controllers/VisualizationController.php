<?php

namespace DataOPS\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use DataOPS\Core\Database;
use Slim\Views\Twig;

class VisualizationController
{
    private Twig $twig;
    private Database $database;

    public function __construct(Twig $twig, Database $database)
    {
        $this->twig = $twig;
        $this->database = $database;
    }

    public function index(Request $request, Response $response): Response
    {
        $connection = $this->database->getConnection();

        $files = $connection->table('uploaded_files')
            ->where('status', 'enriched')
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->twig->render($response, 'visualization/index.twig', [
            'title' => 'Visualisations',
            'files' => $files
        ]);
    }

    public function dashboard(Request $request, Response $response, array $args): Response
    {
        $fileId = (int)$args['id'];
        $connection = $this->database->getConnection();

        $file = $connection->table('uploaded_files')->find($fileId);
        if (!$file) {
            throw new \Slim\Exception\HttpNotFoundException($request);
        }

        return $this->twig->render($response, 'visualization/dashboard.twig', [
            'title' => "Dashboard: {$file->original_name}",
            'file' => $file,
            'fileId' => $fileId
        ]);
    }
}
