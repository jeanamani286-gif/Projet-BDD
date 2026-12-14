<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();
header('Referrer-Policy: no-referrer');

$jeton = (string) ($_POST['jeton'] ?? $_GET['jeton'] ?? '');
$erreur = null;

if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) {
    rediriger('mot_de_passe_oublie.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if (mb_strlen($motDePasse) < 8) {
        $erreur = 'Le mot de passe doit faire au moins 8 caractères.';
    } elseif ($motDePasse !== ($_POST['confirmation'] ?? '')) {
        $erreur = 'Les deux mots de passe sont différents.';
    } else {
        try {
            appeler(connexion(), 'CALL reinitialiserMotDePasse(?, ?)', [
                hash('sha256', $jeton),
                password_hash($motDePasse, PASSWORD_DEFAULT),
            ]);
            rediriger('connexion.php?reinitialise=1');
        } catch (PDOException $e) {
            $erreur = messageErreur($e, 'Le mot de passe n\'a pas pu être modifié.');
        }
    }
}

enteteAuth('Nouveau mot de passe');
?>
<h1>Nouveau mot de passe</h1>

<?php if ($erreur): ?>
    <p class="erreur"><?= h($erreur) ?></p>
<?php endif; ?>

<form method="post" action="reinitialiser.php">
    <?= champCsrf() ?>
    <input type="hidden" name="jeton" value="<?= h($jeton) ?>">
    <label>Nouveau mot de passe <input type="password" name="mot_de_passe" minlength="8" required></label>
    <label>Confirmer <input type="password" name="confirmation" minlength="8" required></label>
    <button type="submit" class="bouton">Modifier le mot de passe</button>
</form>

<p><a href="mot_de_passe_oublie.php">Demander un nouveau lien</a></p>
<?php piedAuth(); ?>
