<?php
declare(strict_types=1);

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

function appeler(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $lignes = $stmt->fetchAll();
    while ($stmt->nextRowset()) {
    }
    $stmt->closeCursor();

    return $lignes;
}

function messageErreur(PDOException $e, string $parDefaut): string
{
    return $e->errorInfo[2] ?? $parDefaut;
}

function exigerConnexion(): void
{
    if (!isset($_SESSION['id_utilisateur'])) {
        header('Location: connexion.php');
        exit;
    }
}

function exigerAdmin(): void
{
    if (!isset($_SESSION['id_utilisateur']) || ($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Accès réservé aux administrateurs. <a href="connexion.php">Se connecter</a>');
    }
}

function rediriger(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function pageAccueil(): string
{
    if (!isset($_SESSION['id_utilisateur'])) {
        return 'connexion.php';
    }

    return ($_SESSION['role'] ?? '') === 'admin' ? 'admin_accueil.php' : 'catalogue.php';
}

function exigerClient(): void
{
    if (!isset($_SESSION['id_utilisateur'])) {
        rediriger('connexion.php');
    }
    if (($_SESSION['role'] ?? '') !== 'client') {
        rediriger('admin_accueil.php');
    }
}

function flash(string $cle, ?string $valeur = null): ?string
{
    if ($valeur !== null) {
        $_SESSION['flash'][$cle] = $valeur;

        return null;
    }
    $lu = $_SESSION['flash'][$cle] ?? null;
    unset($_SESSION['flash'][$cle]);

    return $lu;
}

function catalogueActif(PDO $pdo): array
{
    $lignes = $pdo->query('SELECT id_produit, titre, auteur, prix, stock, image FROM v_catalogue')->fetchAll();

    return array_column($lignes, null, 'id_produit');
}

function panierDetails(PDO $pdo): array
{
    return appeler($pdo, 'CALL lirePanier(?)', [$_SESSION['id_utilisateur']]);
}

function jetonCsrf(): string
{
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function champCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(jetonCsrf()) . '">';
}

function verifierCsrf(): void
{
    $recu = $_POST['csrf'] ?? '';

    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $recu)) {
        http_response_code(403);
        exit('Formulaire invalide : rechargez la page et réessayez.');
    }
}
