<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

session_start();

$erreur = null;

// Déjà connecté : on renvoie vers le catalogue
if (isset($_SESSION['id_utilisateur'])) {
    header('Location: catalogue.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $motDePasse === '') {
        $erreur = 'Email ou mot de passe incorrect.';
    } else {
        $pdo = connexion();

        $stmt = $pdo->prepare('CALL verifierConnexion(?)');
        $stmt->execute([$email]);
        $compte = $stmt->fetch();
        $stmt->closeCursor();

        // Même message dans tous les cas d'échec, pour ne pas dire si l'email existe
        if (
            $compte
            && (int) $compte['actif'] === 1
            && password_verify($motDePasse, $compte['mot_de_passe'])
        ) {
            session_regenerate_id(true);
            $_SESSION['id_utilisateur'] = (int) $compte['id_utilisateur'];
            $_SESSION['role'] = $compte['role'];
            header('Location: catalogue.php');
            exit;
        }

        $erreur = 'Email ou mot de passe incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Connexion</title>
</head>
<body>
    <h1>Connexion</h1>

    <?php if ($erreur): ?>
        <p><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form method="post" action="connexion.php">
        <label>
            Email :
            <input type="email" name="email" required>
        </label>
        <label>
            Mot de passe :
            <input type="password" name="mot_de_passe" required>
        </label>
        <button type="submit">Se connecter</button>
    </form>
</body>
</html>
