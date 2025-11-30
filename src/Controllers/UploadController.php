<?php

namespace DataOPS\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use DataOPS\Services\LogParserService;
use Slim\Views\Twig;
use Ramsey\Uuid\Uuid;

class UploadController
{
    private Twig $twig;
    private LogParserService $parserService;

    public function __construct(Twig $twig, LogParserService $parserService)
    {
        $this->twig = $twig;
        $this->parserService = $parserService;
    }

    public function showForm(Request $request, Response $response): Response
    {
        return $this->twig->render($response, 'upload/form.twig', [
            'title' => 'Upload de fichier log',
            'maxFileSize' => $_ENV['MAX_FILE_SIZE'] ?? '100M',
            'allowedExtensions' => explode(',', $_ENV['ALLOWED_EXTENSIONS'] ?? 'log,txt,json,csv')
        ]);
    }

    public function handleUpload(Request $request, Response $response): Response
    {
        $uploadedFiles = $request->getUploadedFiles();

        if (!isset($uploadedFiles['logfile'])) {
            $response->getBody()->write(json_encode(['error' => 'Aucun fichier uploadé']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        /** @var UploadedFileInterface $uploadedFile */
        $uploadedFile = $uploadedFiles['logfile'];

        if ($uploadedFile->getError() !== UPLOAD_ERR_OK) {
            $response->getBody()->write(json_encode(['error' => 'Erreur lors de l\'upload']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        // Validation du type de fichier
        $allowedExtensions = explode(',', $_ENV['ALLOWED_EXTENSIONS'] ?? 'log,txt,json,csv');
        $fileExtension = pathinfo($uploadedFile->getClientFilename(), PATHINFO_EXTENSION);

        if (!in_array(strtolower($fileExtension), $allowedExtensions)) {
            $response->getBody()->write(json_encode(['error' => 'Type de fichier non autorisé']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        // Générer un nom unique pour le fichier
        $filename = Uuid::uuid4()->toString() . '.' . $fileExtension;
        $uploadPath = $_ENV['UPLOAD_PATH'] ?? './uploads/';

        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $filePath = $uploadPath . $filename;

        try {
            // Déplacer le fichier uploadé
            $uploadedFile->moveTo($filePath);

            // Créer l'enregistrement en base
            $fileRecord = $this->parserService->createFileRecord([
                'filename' => $filename,
                'original_name' => $uploadedFile->getClientFilename(),
                'file_path' => $filePath,
                'file_size' => $uploadedFile->getSize(),
                'mime_type' => $uploadedFile->getClientMediaType(),
                'file_hash' => hash_file('md5', $filePath),
            ]);

            // Démarrer le parsing en arrière-plan
            $this->parserService->parseFileAsync($fileRecord['id']);

            $response->getBody()->write(json_encode([
                'success' => true,
                'fileId' => $fileRecord['id'],
                'filename' => $uploadedFile->getClientFilename(),
                'message' => 'Fichier uploadé avec succès. Parsing en cours...'
            ]));

            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['error' => 'Erreur lors du traitement: ' . $e->getMessage()]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    public function getProgress(Request $request, Response $response, array $args): Response
    {
        $fileId = $args['id'];
        $progress = $this->parserService->getParsingProgress($fileId);

        $response->getBody()->write(json_encode($progress));
        return $response->withHeader('Content-Type', 'application/json');
    }
}
