<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();
exigerClient();

$message = null;
$erreur = null;
$pdo = connexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $adresse = trim($_POST['adresse_livraison'] ?? '');

    $lignes = [];
    foreach ($_POST['quantite'] ?? [] as $idProduit => $quantite) {
        $idProduit = filter_var($idProduit, FILTER_VALIDATE_INT);
        $quantite = filter_var($quantite, FILTER_VALIDATE_INT);
        if ($idProduit && $quantite > 0) {
            $lignes[] = ['id_produit' => $idProduit, 'quantite' => $quantite];
        }
    }

    if ($adresse === '' || mb_strlen($adresse) > 255) {
        $erreur = 'Indiquez une adresse de livraison (255 caractères maximum).';
    } elseif (count($lignes) === 0) {
        $erreur = 'Choisissez au moins un livre.';
    } else {
        try {
            appeler($pdo, 'CALL passerCommande(?, ?, ?, @id_commande)', [
                $_SESSION['id_utilisateur'],
                $adresse,
                json_encode($lignes),
            ]);
            $idCommande = (int) $pdo->query('SELECT @id_commande')->fetchColumn();
            $message = "Commande n° $idCommande enregistrée.";
        } catch (PDOException $e) {
            $erreur = messageErreur($e, 'La commande n\'a pas pu être enregistrée.');
        }
    }
}

$choisi = filter_input(INPUT_GET, 'livre', FILTER_VALIDATE_INT) ?: 0;
$stmt = $pdo->prepare('SELECT id_produit, titre, auteur, prix, stock, image FROM v_catalogue WHERE stock > 0 ORDER BY id_produit <> ?, titre');
$stmt->execute([$choisi]);
$livres = $stmt->fetchAll();

entete('Passer une commande', 'commande');
?>
<h1>Passer une commande</h1>

<?php if ($message): ?>
    <p class="message"><?= h($message) ?> <a href="mes_commandes.php">Voir mes commandes</a></p>
<?php endif; ?>
<?php if ($erreur): ?>
    <p class="erreur"><?= h($erreur) ?></p>
<?php endif; ?>

<form method="post" action="commande.php" class="carte large">
    <?= champCsrf() ?>
    <label>Adresse de livraison <input type="text" name="adresse_livraison" maxlength="255" required></label>

    <table>
        <tr><th></th><th>Livre</th><th>Auteur</th><th>Prix</th><th>Stock</th><th>Quantité</th></tr>
        <?php foreach ($livres as $l): ?>
            <tr class="<?= (int) $l['id_produit'] === $choisi ? 'choisi' : '' ?>">
                <td class="vignette"><?= couverture($l['image'], $l['titre']) ?></td>
                <td><?= h($l['titre']) ?></td>
                <td><?= h($l['auteur']) ?></td>
                <td><?= prix($l['prix']) ?></td>
                <td><?= (int) $l['stock'] ?></td>
                <td>
                    <input type="number" min="0" max="<?= (int) $l['stock'] ?>"
                           value="<?= (int) $l['id_produit'] === $choisi ? 1 : 0 ?>"
                           name="quantite[<?= (int) $l['id_produit'] ?>]">
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <button type="submit" class="bouton">Valider la commande</button>
</form>
<?php pied(); ?>
