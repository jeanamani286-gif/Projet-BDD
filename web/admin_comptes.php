<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();
exigerAdmin();

$message = null;
$erreur = null;

$pdo = connexion('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();

    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $role = $_POST['role'] ?? '';

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $erreur = 'Adresse email invalide.';
    } elseif (mb_strlen($motDePasse) < 8) {
        $erreur = 'Le mot de passe doit faire au moins 8 caractères.';
    } elseif (!in_array($role, ['client', 'admin'], true)) {
        $erreur = 'Rôle inconnu.';
    } else {
        try {
            appeler($pdo, 'CALL creerCompteAdmin(?, ?, ?, ?, NULL, NULL, ?, @id_utilisateur)', [
                $nom,
                $prenom,
                $email,
                password_hash($motDePasse, PASSWORD_DEFAULT),
                $role,
            ]);
            $idCree = (int) $pdo->query('SELECT @id_utilisateur')->fetchColumn();
            $message = "Compte n° $idCree créé avec le rôle $role.";
        } catch (PDOException $e) {
            $erreur = messageErreur($e, 'Le compte n\'a pas pu être créé.');
        }
    }
}

$utilisateurs = $pdo->query(
    'SELECT id_utilisateur, nom, prenom, email, role, actif FROM utilisateurs ORDER BY id_utilisateur'
)->fetchAll();

entete('Gérer les comptes', 'admin_comptes');
?>
<h1>Gérer les comptes</h1>

<?php if ($message): ?>
    <p class="message"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<?php if ($erreur): ?>
    <p class="erreur"><?= htmlspecialchars($erreur) ?></p>
<?php endif; ?>

<h2>Créer un compte</h2>
<form method="post" action="admin_comptes.php" class="carte">
    <?= champCsrf() ?>
    <label>Nom <input type="text" name="nom" maxlength="100" required></label>
    <label>Prénom <input type="text" name="prenom" maxlength="100" required></label>
    <label>Email <input type="email" name="email" maxlength="255" required></label>
    <label>Mot de passe (8 caractères minimum) <input type="password" name="mot_de_passe" required></label>
    <label>
        Rôle
        <select name="role" required>
            <option value="client">client</option>
            <option value="admin">admin</option>
        </select>
    </label>
    <button type="submit" class="bouton">Créer le compte</button>
</form>

<h2>Comptes existants</h2>
<table>
    <tr><th>N°</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Rôle</th><th>Actif</th></tr>
    <?php foreach ($utilisateurs as $u): ?>
        <tr>
            <td><?= (int) $u['id_utilisateur'] ?></td>
            <td><?= htmlspecialchars($u['nom']) ?></td>
            <td><?= htmlspecialchars($u['prenom']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['role']) ?></td>
            <td><?= $u['actif'] ? 'oui' : 'non' ?></td>
        </tr>
    <?php endforeach; ?>
</table>
<?php pied(); ?>
