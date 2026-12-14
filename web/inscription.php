<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();

if (isset($_SESSION['id_utilisateur'])) {
    rediriger(pageAccueil());
}

$message = null;
$erreur = null;
$dejaUtilise = false;

$nom = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$email = trim($_POST['email'] ?? '');
$telephone = trim($_POST['telephone'] ?? '');
$adresse = trim($_POST['adresse'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $erreur = 'Adresse email invalide.';
    } elseif (mb_strlen($motDePasse) < 8) {
        $erreur = 'Le mot de passe doit faire au moins 8 caractères.';
    } elseif (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100 || mb_strlen($adresse) > 255 || mb_strlen($telephone) > 20) {
        $erreur = 'Un des champs est trop long.';
    } else {
        try {
            appeler(connexion(), 'CALL creerCompte(?, ?, ?, ?, ?, ?, @id_utilisateur)', [
                $nom,
                $prenom,
                $email,
                password_hash($motDePasse, PASSWORD_DEFAULT),
                $telephone !== '' ? $telephone : null,
                $adresse !== '' ? $adresse : null,
            ]);
            $message = 'Compte créé. Vous pouvez maintenant vous connecter.';
        } catch (PDOException $e) {
            $erreur = messageErreur($e, 'Le compte n\'a pas pu être créé.');
            if ($e->errorInfo[1] === 1062 || str_contains($erreur, 'déjà utilisé')) {
                $erreur = 'Cette adresse email est déjà utilisée.';
                $dejaUtilise = true;
            }
        }
    }
}

enteteAuth('Inscription');
?>
<h1>Créer un compte</h1>

<?php if ($message): ?>
    <p class="message"><?= h($message) ?> <a href="connexion.php">Se connecter</a></p>
<?php endif; ?>
<?php if ($erreur): ?>
    <p class="erreur">
        <?= h($erreur) ?>
        <?php if ($dejaUtilise): ?>
            <a href="mot_de_passe_oublie.php">Mot de passe oublié ?</a>
        <?php endif; ?>
    </p>
<?php endif; ?>

<form method="post" action="inscription.php">
    <?= champCsrf() ?>
    <label>Nom <input type="text" name="nom" maxlength="100" value="<?= h($nom) ?>" required></label>
    <label>Prénom <input type="text" name="prenom" maxlength="100" value="<?= h($prenom) ?>" required></label>
    <label>Adresse email <input type="email" name="email" maxlength="255" value="<?= h($email) ?>" required></label>
    <label>Mot de passe (8 caractères minimum) <input type="password" name="mot_de_passe" minlength="8" required></label>
    <label>Téléphone <input type="text" name="telephone" maxlength="20" value="<?= h($telephone) ?>"></label>
    <label>Adresse postale <input type="text" name="adresse" maxlength="255" value="<?= h($adresse) ?>"></label>
    <button type="submit" class="bouton">Créer le compte</button>
</form>

<p>Déjà un compte ? <a href="connexion.php">Se connecter</a></p>
<?php piedAuth(); ?>
