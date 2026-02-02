<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\ManticoreClient;
use App\OrderRepository;
use App\Soap\OrderSoapService;
use Dotenv\Dotenv;

Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

$repository = new OrderRepository(Database::pdo());
$manticore = new ManticoreClient(
    getenv('MANTICORE_HOST') ?: 'manticore',
    (int) (getenv('MANTICORE_PORT') ?: 9306)
);

$server = new SoapServer(null, [
    'uri' => 'urn:VacancyApp',
]);

$server->setObject(new OrderSoapService($repository, $manticore));
$server->handle();
