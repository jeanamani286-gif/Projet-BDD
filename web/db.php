<?php
declare(strict_types=1);

// Ouvre la connexion à la base.
// $profil = 'client' (par défaut) ou 'admin' : chaque profil a son propre compte MySQL.
function connexion(string $profil = 'client'): PDO
{
    $config = require __DIR__ . '/config.local.php';

    $dsn = 'mysql:host=' . $config['host'] . ';dbname=' . $config['base'] . ';charset=utf8mb4';
    $compte = $config[$profil];

    return new PDO($dsn, $compte['user'], $compte['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
