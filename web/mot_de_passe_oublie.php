<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();

$message = null;
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $email = trim($_POST['email'] ?? '');

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $erreur = 'Adresse email invalide.';
    } else {
        $jeton = bin2hex(random_bytes(32));
        $pdo = connexion();
        appeler($pdo, 'CALL demanderReinitialisation(?, ?, @trouve)', [$email, hash('sha256', $jeton)]);

        if ((int) $pdo->query('SELECT @trouve')->fetchColumn() === 1) {
            $config = require __DIR__ . '/config.local.php';
            $lien = ($config['url_site'] ?? 'http://localhost/gestion_commandes') . '/reinitialiser.php?jeton=' . $jeton;
            $mail = date('d/m/Y H:i') . "\nÀ : $email\nObjet : réinitialisation de votre mot de passe\n$lien\n(valable 30 minutes)\n\n";
            file_put_contents(sys_get_temp_dir() . '/elibrairie_mails.txt', $mail, FILE_APPEND);
        }

        $message = 'Si un compte existe avec cette adresse, un lien de réinitialisation vient d\'être envoyé. Il est valable 30 minutes.';
    }
}

enteteAuth('Mot de passe oublié');
?>
<h1>Mot de passe oublié</h1>

<?php if ($message): ?>
    <p class="message"><?= h($message) ?></p>
<?php endif; ?>
<?php if ($erreur): ?>
    <p class="erreur"><?= h($erreur) ?></p>
<?php endif; ?>

<p>Indiquez l'adresse email de votre compte pour recevoir un lien.</p>
<form method="post" action="mot_de_passe_oublie.php">
    <?= champCsrf() ?>
    <label>Adresse email <input type="email" name="email" required></label>
    <button type="submit" class="bouton">Envoyer le lien</button>
</form>

<p><a href="connexion.php">← Retour à la connexion</a></p>
<?php piedAuth(); ?>
