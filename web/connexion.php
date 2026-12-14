<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();

if (isset($_SESSION['id_utilisateur'])) {
    rediriger(pageAccueil());
}

$erreur = null;
$email = trim($_POST['email'] ?? '');
$type = ($_POST['type'] ?? '') === 'admin' ? 'admin' : 'client';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $compte = null;

    if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false && $motDePasse !== '') {
        $lignes = appeler(connexion(), 'CALL verifierConnexion(?)', [$email]);
        $compte = $lignes[0] ?? null;
    }

    if ($compte && (int) $compte['actif'] === 1 && $compte['role'] === $type
        && password_verify($motDePasse, $compte['mot_de_passe'])) {
        session_regenerate_id(true);
        $_SESSION['id_utilisateur'] = (int) $compte['id_utilisateur'];
        $_SESSION['role'] = $compte['role'];
        $_SESSION['nom'] = $compte['nom'];
        $_SESSION['prenom'] = $compte['prenom'];
        rediriger(pageAccueil());
    }

    $erreur = 'Email, mot de passe ou type de compte incorrect.';
}

enteteAuth('Connexion');
?>
<h1>Connexion</h1>

<?php if (isset($_GET['reinitialise'])): ?>
    <p class="message">Mot de passe modifié. Vous pouvez vous connecter.</p>
<?php endif; ?>
<?php if ($erreur): ?>
    <p class="erreur"><?= h($erreur) ?></p>
<?php endif; ?>

<form method="post" action="connexion.php">
    <?= champCsrf() ?>
    <label>Je suis
        <select name="type">
            <option value="client" <?= $type === 'client' ? 'selected' : '' ?>>Client</option>
            <option value="admin" <?= $type === 'admin' ? 'selected' : '' ?>>Administrateur</option>
        </select>
    </label>
    <label>Adresse email <input type="email" name="email" value="<?= h($email) ?>" required></label>
    <label>Mot de passe <input type="password" name="mot_de_passe" required></label>
    <p class="aligne-droite"><a href="mot_de_passe_oublie.php">Mot de passe oublié ?</a></p>
    <button type="submit" class="bouton">Se connecter</button>
</form>

<p>Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
<?php piedAuth(); ?>
