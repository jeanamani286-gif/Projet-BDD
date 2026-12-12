<?php
declare(strict_types=1);

// Ouvre la connexion à la base avec le compte client_shop
function connexion(): PDO
{
    $config = require __DIR__ . '/config.local.php';

    $dsn = 'mysql:host=' . $config['host'] . ';dbname=' . $config['base'] . ';charset=utf8mb4';

    return new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
