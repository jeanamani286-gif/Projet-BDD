<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();
exigerClient();

$livres = connexion()->query('SELECT id_produit, titre, auteur, prix, stock, image FROM v_catalogue WHERE stock > 0 ORDER BY titre')->fetchAll();

entete('Passer une commande', 'commande');
?>
<h1>Passer une commande</h1>
<p>Indiquez les quantités souhaitées, puis passez au paiement.</p>

<form method="post" action="paiement.php" class="carte large">
    <?= champCsrf() ?>
    <table>
        <tr><th></th><th>Livre</th><th>Auteur</th><th>Prix</th><th>Stock</th><th>Quantité</th></tr>
        <?php foreach ($livres as $l): ?>
            <tr>
                <td class="vignette"><?= couverture($l['image'], $l['titre']) ?></td>
                <td><?= h($l['titre']) ?></td>
                <td><?= h($l['auteur']) ?></td>
                <td><?= prix($l['prix']) ?></td>
                <td><?= (int) $l['stock'] ?></td>
                <td><input type="number" min="0" max="<?= (int) $l['stock'] ?>" value="0" name="quantite[<?= (int) $l['id_produit'] ?>]"></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <button type="submit" class="bouton">Continuer vers le paiement</button>
</form>
<?php pied(); ?>
