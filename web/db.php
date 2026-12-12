<?php
declare(strict_types=1);

// Ouvre la connexion à la base.
// $profil vaut 'client' (par défaut) ou 'admin' : chaque profil a son propre compte MySQL.
function connexion(string $profil = 'client'): PDO
{
    $config = require __DIR__ . '/config.local.php';
    $compte = $config[$profil];

    $dsn = 'mysql:host=' . $config['host'] . ';dbname=' . $config['base'] . ';charset=utf8mb4';

    return new PDO($dsn, $compte['user'], $compte['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

// Appelle une procédure (CALL) et renvoie les lignes de son premier résultat.
// On lit aussi les résultats suivants : c'est là que MySQL signale certaines erreurs.
function appeler(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $lignes = $stmt->fetchAll();
    while ($stmt->nextRowset()) {
        // rien à faire, on parcourt juste les résultats
    }
    $stmt->closeCursor();

    return $lignes;
}

// Renvoie le message d'erreur de MySQL, ou un message par défaut
function messageErreur(PDOException $e, string $parDefaut): string
{
    return $e->errorInfo[2] ?? $parDefaut;
}

// Bloque la page si personne n'est connecté
function exigerConnexion(): void
{
    if (!isset($_SESSION['id_utilisateur'])) {
        header('Location: connexion.php');
        exit;
    }
}

// Bloque la page si la personne connectée n'est pas administrateur
function exigerAdmin(): void
{
    if (!isset($_SESSION['id_utilisateur']) || ($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Accès réservé aux administrateurs. <a href="connexion.php">Se connecter</a>');
    }
}
