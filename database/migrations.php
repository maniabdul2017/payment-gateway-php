<?php

declare(strict_types=1);

$db = new PDO('sqlite:' . __DIR__ . '/everypay.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$db->exec("
    CREATE TABLE IF NOT EXISTS merchants (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL,
        api_key TEXT NOT NULL UNIQUE,
        psp TEXT NOT NULL CHECK(psp IN ('fakeStripe', 'fakePaypal')),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS charges (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        merchant_id INTEGER NOT NULL,
        idempotency_key TEXT NOT NULL UNIQUE,
        amount INTEGER NOT NULL,
        currency TEXT NOT NULL DEFAULT 'EUR',
        status TEXT NOT NULL CHECK(status IN ('pending', 'success', 'failed')),
        psp TEXT NOT NULL,
        psp_response TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (merchant_id) REFERENCES merchants(id)
    );

    INSERT OR IGNORE INTO merchants (name, email, api_key, psp) VALUES
    ('Merchant One', 'merchant1@example.com', 'test_key_merchant1', 'fakeStripe'),
    ('Merchant Two', 'merchant2@example.com', 'test_key_merchant2', 'fakePaypal');
");

echo "Database migrated successfully!" . PHP_EOL;