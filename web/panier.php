<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();
exigerClient();

$pdo = connexion();
$idUtilisateur = (int) $_SESSION['id_utilisateur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();

    try {
        if (isset($_POST['ajouter'])) {
            $id = filter_var($_POST['id_produit'] ?? null, FILTER_VALIDATE_INT);
            appeler($pdo, 'CALL ajouterAuPanier(?, ?, 1)', [$idUtilisateur, $id]);
            flash('message', 'Livre ajouté au panier. Il sera retiré dans 1 minute si le paiement n\'est pas validé.');
        } elseif (isset($_POST['retirer'])) {
            appeler($pdo, 'CALL retirerDuPanier(?, ?)', [$idUtilisateur, (int) $_POST['retirer']]);
            flash('message', 'Livre retiré du panier. Le stock a été remis à jour.');
        } elseif (isset($_POST['mettre_a_jour'])) {
            $erreurs = [];
            foreach ($_POST['quantite'] ?? [] as $id => $quantite) {
                $quantite = filter_var($quantite, FILTER_VALIDATE_INT);
                if ($quantite === false || $quantite < 0) {
                    continue;
                }
                try {
                    appeler($pdo, 'CALL modifierPanier(?, ?, ?)', [$idUtilisateur, (int) $id, $quantite]);
                } catch (PDOException $e) {
                    $erreurs[] = messageErreur($e, 'Modification impossible.');
                }
            }
            if ($erreurs) {
                flash('erreur', implode(' ', array_unique($erreurs)));
            } else {
                flash('message', 'Panier mis à jour.');
            }
        }
    } catch (PDOException $e) {
        flash('erreur', messageErreur($e, 'L\'action n\'a pas pu être effectuée.'));
    }

    rediriger('panier.php');
}

$lignes = panierDetails($pdo);
$total = array_sum(array_column($lignes, 'sous_total'));

entete('Mon panier', 'panier');
?>
<h1>Mon panier</h1>

<?php if ($message = flash('message')): ?>
    <p class="message"><?= h($message) ?></p>
<?php endif; ?>
<?php if ($erreur = flash('erreur')): ?>
    <p class="erreur"><?= h($erreur) ?></p>
<?php endif; ?>

<?php if (count($lignes) === 0): ?>
    <p>Votre panier est vide.</p>
    <a class="bouton" href="catalogue.php?vue=tout">Parcourir le catalogue</a>
<?php else: ?>
    <form method="post" action="panier.php" class="carte large">
        <?= champCsrf() ?>
        <table>
            <tr><th></th><th>Livre</th><th>Prix</th><th>Quantité</th><th>Sous-total</th><th></th></tr>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td class="vignette"><?= couverture($l['image'], $l['titre']) ?></td>
                    <td><strong><?= h($l['titre']) ?></strong><br><small><?= h($l['auteur']) ?></small></td>
                    <td><?= prix($l['prix']) ?></td>
                    <td>
                        <input type="number" min="0" max="<?= (int) $l['stock'] + (int) $l['quantite'] ?>"
                               value="<?= (int) $l['quantite'] ?>" name="quantite[<?= (int) $l['id_produit'] ?>]" aria-label="Quantité">
                    </td>
                    <td><?= prix($l['sous_total']) ?></td>
                    <td><button type="submit" name="retirer" value="<?= (int) $l['id_produit'] ?>" class="bouton clair">Retirer</button></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <p class="total">Total <strong><?= prix($total) ?></strong></p>
        <button type="submit" name="mettre_a_jour" value="1" class="bouton clair">Mettre à jour le panier</button>
    </form>

    <a class="bouton" href="paiement.php">Passer au paiement →</a>
<?php endif; ?>
<?php pied(); ?>
