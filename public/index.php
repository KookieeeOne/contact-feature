<?php
/**
 * API Entry Point — Simple router for the Contact Management API.
 * 
 * Run with: php -S localhost:8000 -t public
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\ContactController;
use App\Http\Request;
use App\Repositories\ContactRepository;
use App\Services\ContactService;
use App\Services\PdfExportService;

// ─── SQLite Database ───────────────────────────────────────────────
$dbPath = __DIR__ . '/../database/contacts.sqlite';

if (!file_exists($dbPath)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'error'   => 'DATABASE_NOT_FOUND',
        'message' => 'Database not found. Run: php database/setup.php',
    ]);
    exit;
}

try {
    $pdo = new PDO("sqlite:{$dbPath}", null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec('PRAGMA foreign_keys=ON');
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'error'   => 'DATABASE_CONNECTION_FAILED',
        'message' => 'Could not connect to database.',
    ]);
    exit;
}

// ─── Bootstrap Services ────────────────────────────────────────────
$repository       = new ContactRepository($pdo);
$service          = new ContactService($repository);
$pdfExportService = new PdfExportService();
$controller       = new ContactController($service, $pdfExportService);

// ─── Routing ───────────────────────────────────────────────────────
$request = Request::fromGlobals();
$method  = $request->getMethod();
$uri     = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri     = rtrim($uri, '/');

$response = null;

if ($uri === '/api/contacts' && $method === 'GET') {
    $response = $controller->index($request);
} elseif ($uri === '/api/contacts' && $method === 'POST') {
    $response = $controller->store($request);
} elseif (preg_match('#^/api/contacts/export/pdf$#', $uri) && $method === 'GET') {
    $response = $controller->exportPdf($request);
} elseif (preg_match('#^/api/contacts/(\d+)/transaction-links$#', $uri, $matches) && $method === 'GET') {
    $response = $controller->checkTransactionLinks((int) $matches[1]);
} elseif (preg_match('#^/api/contacts/(\d+)$#', $uri, $matches) && $method === 'GET') {
    $response = $controller->show((int) $matches[1]);
} elseif (preg_match('#^/api/contacts/(\d+)$#', $uri, $matches) && $method === 'PUT') {
    $response = $controller->update($request, (int) $matches[1]);
} elseif (preg_match('#^/api/contacts/(\d+)$#', $uri, $matches) && $method === 'DELETE') {
    $response = $controller->destroy((int) $matches[1]);
} else {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'NOT_FOUND', 'message' => 'Route not found.']);
    exit;
}

$response->send();
