<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$message = null;
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $telephone = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');

    // Vérifications avant d'envoyer quoi que ce soit à la base
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $erreur = 'Adresse email invalide.';
    } elseif (mb_strlen($motDePasse) < 8) {
        $erreur = 'Le mot de passe doit faire au moins 8 caractères.';
    } elseif (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100 || mb_strlen($adresse) > 255 || mb_strlen($telephone) > 20) {
        $erreur = 'Un des champs est trop long.';
    } else {
        try {
            $pdo = connexion();

            // Le mot de passe n'est jamais stocké en clair
            $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

            appeler($pdo, 'CALL creerCompte(?, ?, ?, ?, ?, ?, @id_utilisateur)', [
                $nom,
                $prenom,
                $email,
                $hash,
                $telephone !== '' ? $telephone : null,
                $adresse !== '' ? $adresse : null,
            ]);
            $message = 'Compte créé. Vous pouvez maintenant vous connecter.';
        } catch (PDOException $e) {
            $erreur = messageErreur($e, 'Le compte n\'a pas pu être créé.');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Inscription</title>
</head>
<body>
    <h1>Créer un compte</h1>

    <?php if ($message): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($erreur): ?>
        <p><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form method="post" action="inscription.php">
        <label>Nom : <input type="text" name="nom" maxlength="100" required></label>
        <label>Prénom : <input type="text" name="prenom" maxlength="100" required></label>
        <label>Email : <input type="email" name="email" maxlength="255" required></label>
        <label>Mot de passe (8 caractères minimum) : <input type="password" name="mot_de_passe" required></label>
        <label>Téléphone : <input type="text" name="telephone" maxlength="20"></label>
        <label>Adresse : <input type="text" name="adresse" maxlength="255"></label>
        <button type="submit">Créer le compte</button>
    </form>

    <p><a href="connexion.php">Déjà un compte ? Se connecter</a></p>
</body>
</html>
