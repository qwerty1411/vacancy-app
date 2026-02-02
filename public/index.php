<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\ManticoreClient;
use App\OrderRepository;
use App\Pagination;
use App\PriceScraper;
use App\StatsHelper;
use Dotenv\Dotenv;

Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$repository = new OrderRepository(Database::pdo());
$manticore = new ManticoreClient(
    getenv('MANTICORE_HOST') ?: 'manticore',
    (int) (getenv('MANTICORE_PORT') ?: 9306)
);

if ($method === 'GET' && $path === '/api/price') {
    $factory = $_GET['factory'] ?? null;
    $collection = $_GET['collection'] ?? null;
    $article = $_GET['article'] ?? null;

    if (!$factory || !$collection || !$article) {
        respond(422, ['error' => 'factory, collection and article are required']);
    }

    $scraper = new PriceScraper();

    try {
        $price = $scraper->getPrice($factory, $collection, $article);
    } catch (RuntimeException $exception) {
        respond(502, ['error' => $exception->getMessage()]);
    }

    respond(200, [
        'price' => $price,
        'factory' => $factory,
        'collection' => $collection,
        'article' => $article,
    ]);
}

if ($method === 'GET' && $path === '/api/orders/stats') {
    $group = $_GET['group'] ?? 'month';
    $pagination = Pagination::fromQuery($_GET['page'] ?? null, $_GET['per_page'] ?? null);

    try {
        $groupMeta = StatsHelper::resolve($group);
    } catch (InvalidArgumentException $exception) {
        respond(422, ['error' => $exception->getMessage()]);
    }

    $result = $repository->getStats($groupMeta, $pagination);

    respond(200, [
        'group' => $groupMeta['group'],
        'page' => $pagination->page,
        'per_page' => $pagination->perPage,
        'total_pages' => $result['total_pages'],
        'total_items' => $result['total_items'],
        'items' => $result['items'],
    ]);
}

if ($method === 'GET' && $path === '/api/orders/search') {
    $query = trim((string) ($_GET['q'] ?? ''));
    if ($query === '') {
        respond(422, ['error' => 'q is required']);
    }

    $pagination = Pagination::fromQuery($_GET['page'] ?? null, $_GET['per_page'] ?? null);
    $result = $manticore->search($query, $pagination);

    respond(200, [
        'query' => $query,
        'page' => $pagination->page,
        'per_page' => $pagination->perPage,
        'total_pages' => $result['total_pages'],
        'total_items' => $result['total_items'],
        'items' => $result['items'],
    ]);
}

if ($method === 'GET' && preg_match('#^/api/orders/(\d+)$#', $path, $matches)) {
    $order = $repository->findById((int) $matches[1]);
    if (!$order) {
        respond(404, ['error' => 'Order not found']);
    }
    respond(200, $order);
}

respond(404, ['error' => 'Not found']);
