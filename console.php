<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use EveryPay\Repository\SQLiteMerchantRepository;
use EveryPay\Repository\SQLiteChargeRepository;
use EveryPay\Services\ChargeService;
use EveryPay\Services\ReportService;
use EveryPay\Mail\LogMailer;

// ─── Bootstrap ───────────────────────────────────────────────────────────────
$dbPath = __DIR__ . '/database/everypay.db';

if (!file_exists($dbPath)) {
    echo "Error: Database not found. Run migrations first.\n";
    exit(1);
}

$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec('PRAGMA foreign_keys = ON;');

// ─── Wire dependencies ────────────────────────────────────────────────────────
$merchantRepository = new SQLiteMerchantRepository($db);
$chargeRepository   = new SQLiteChargeRepository($db);

$chargeService = new ChargeService(
    chargeRepository:   $chargeRepository,
    merchantRepository: $merchantRepository,
    db:                 $db,
);

$mailer = new LogMailer();

$reportService = new ReportService(
    chargeService:      $chargeService,
    merchantRepository: $merchantRepository,
    mailer:             $mailer,
);

// ─── Parse command ────────────────────────────────────────────────────────────
$command = $argv[1] ?? null;

if ($command !== 'report') {
    echo "EveryPay CLI\n";
    echo str_repeat('-', 40) . "\n";
    echo "Usage:\n";
    echo "  php console.php report --merchant=<id> --days=<days>\n";
    echo "  php console.php report --merchant=<id> --from=<date> --to=<date>\n";
    echo "\nExamples:\n";
    echo "  php console.php report --merchant=1 --days=7\n";
    echo "  php console.php report --merchant=2 --days=30\n";
    echo "  php console.php report --merchant=1 --from=2026-01-01 --to=2026-03-22\n";
    exit(1);
}

// ─── Parse arguments ─────────────────────────────────────────────────────────
// Manually parse argv to avoid getopt issues on Windows
$options = [];
foreach (array_slice($argv, 2) as $arg) {
    if (preg_match('/^--(\w+)=(.+)$/', $arg, $matches)) {
        $options[$matches[1]] = $matches[2];
    }
}

$merchantId = isset($options['merchant']) ? (int) $options['merchant'] : null;
$days       = isset($options['days'])     ? (int) $options['days']     : null;
$fromDate   = $options['from'] ?? null;
$toDate     = $options['to']   ?? null;

if ($merchantId === null) {
    echo "Error: --merchant=<id> is required\n";
    exit(1);
}

// ─── Calculate date range ─────────────────────────────────────────────────────
if ($fromDate && $toDate) {
    $from = $fromDate . ' 00:00:00';
    $to   = $toDate   . ' 23:59:59';
} elseif ($days) {
    $from = date('Y-m-d 00:00:00', strtotime("-{$days} days"));
    $to   = date('Y-m-d 23:59:59');
} else {
    // Default: last 30 days
    $from = date('Y-m-d 00:00:00', strtotime('-30 days'));
    $to   = date('Y-m-d 23:59:59');
}

// ─── Run report ───────────────────────────────────────────────────────────────
try {
    echo "Generating report for merchant #{$merchantId}...\n";
    echo "Period: {$from} to {$to}\n";
    echo str_repeat('-', 60) . "\n";

    $reportService->sendReport($merchantId, $from, $to);

    exit(0);
} catch (\InvalidArgumentException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
} catch (\Exception $e) {
    echo "Failed: " . $e->getMessage() . "\n";
    exit(1);
}