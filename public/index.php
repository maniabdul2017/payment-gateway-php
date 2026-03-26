<?php

declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../vendor/autoload.php';

use EveryPay\Http\Request;
use EveryPay\Http\Response;
use EveryPay\Http\Router;
use EveryPay\Http\Middleware\JsonMiddleware;
use EveryPay\Http\Middleware\AuthMiddleware;
use EveryPay\Http\Controllers\ChargeController;
use EveryPay\Repository\SQLiteMerchantRepository;
use EveryPay\Repository\SQLiteChargeRepository;
use EveryPay\Services\ChargeService;

// ─── 1. Bootstrap Database ───────────────────────────────────────────────────
$dbPath = __DIR__ . '/../database/everypay.db';

if (!file_exists($dbPath)) {
    Response::serverError('Database not found. Run migrations first.')->send();
    exit;
}

$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec('PRAGMA foreign_keys = ON;');

// ─── 2. Wire Repositories ────────────────────────────────────────────────────
$merchantRepository = new SQLiteMerchantRepository($db);
$chargeRepository   = new SQLiteChargeRepository($db);

// ─── 3. Wire Services ────────────────────────────────────────────────────────
$chargeService = new ChargeService(
    chargeRepository:   $chargeRepository,
    merchantRepository: $merchantRepository,
    db:                 $db,
);

// ─── 4. Wire Middleware ──────────────────────────────────────────────────────
$jsonMiddleware = new JsonMiddleware();
$authMiddleware = new AuthMiddleware($merchantRepository);

// ─── 5. Wire Controllers ─────────────────────────────────────────────────────
$chargeController = new ChargeController($chargeService);

// ─── 6. Wire Router ──────────────────────────────────────────────────────────
$router = new Router();

$router->addMiddleware($jsonMiddleware);
$router->addMiddleware($authMiddleware);

$router->post('/api/charges', fn(Request $req) => $chargeController->store($req));


try {
    $request = new Request();
    $router->dispatch($request);
} catch (\Throwable $e) {
    error_log('EveryPay Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    Response::serverError('An unexpected error occurred')->send();
}