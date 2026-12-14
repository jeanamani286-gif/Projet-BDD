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

    try {
        if (isset($_POST['prix'])) {
            $idProduit = filter_var($_POST['id_produit'] ?? null, FILTER_VALIDATE_INT);
            $prix = str_replace(',', '.', trim($_POST['prix']));
            if (!is_numeric($prix)) {
                throw new InvalidArgumentException('Le prix doit être un nombre.');
            }
            appeler($pdo, 'CALL changerPrix(?, ?)', [$idProduit, (float) $prix]);
            $message = "Prix du livre n° $idProduit modifié : le déclencheur a gardé l'ancien prix.";
        } elseif (isset($_POST['annuler'])) {
            $idCommande = filter_var($_POST['id_commande'] ?? null, FILTER_VALIDATE_INT);
            appeler($pdo, 'CALL annulerCommande(?)', [$idCommande]);
            $message = "Commande n° $idCommande annulée : le déclencheur a remis le stock.";
        }
    } catch (PDOException $e) {
        $erreur = messageErreur($e, 'L\'action n\'a pas pu être effectuée.');
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    }
}

$livres = $pdo->query('SELECT id_produit, titre, prix, stock FROM produits ORDER BY titre')->fetchAll();
$mouvements = $pdo->query(
    'SELECT m.date_mouvement, p.titre, m.ancien_stock, m.nouveau_stock, m.motif
       FROM mouvements_stock m JOIN produits p ON p.id_produit = m.id_produit
      ORDER BY m.id_mouvement DESC LIMIT 25'
)->fetchAll();
$prixModifies = $pdo->query(
    'SELECT h.date_changement, p.titre, h.ancien_prix, h.nouveau_prix
       FROM historique_prix h JOIN produits p ON p.id_produit = h.id_produit
      ORDER BY h.id_historique DESC LIMIT 25'
)->fetchAll();
$statuts = $pdo->query(
    'SELECT h.date_changement, h.id_commande, h.ancien_statut, h.nouveau_statut
       FROM historique_statuts h
      ORDER BY h.id_historique DESC LIMIT 25'
)->fetchAll();
$commandes = $pdo->query(
    "SELECT id_commande, date_commande, statut, montant_total FROM commandes
      WHERE statut NOT IN ('livree', 'annulee') ORDER BY id_commande DESC LIMIT 25"
)->fetchAll();

entete('Journal', 'admin_journal');
?>
<h1>Journal et déclencheurs</h1>
<p>Cette page montre les effets automatiques de la base : chaque action ci-dessous est enregistrée par un déclencheur.</p>

<?php if ($message): ?>
    <p class="message"><?= h($message) ?></p>
<?php endif; ?>
<?php if ($erreur): ?>
    <p class="erreur"><?= h($erreur) ?></p>
<?php endif; ?>

<h2>Changer le prix d'un livre</h2>
<form method="post" action="admin_journal.php" class="carte">
    <?= champCsrf() ?>
    <label>Livre
        <select name="id_produit" required>
            <?php foreach ($livres as $l): ?>
                <option value="<?= (int) $l['id_produit'] ?>"><?= h($l['titre']) ?> (<?= prix($l['prix']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Nouveau prix (€) <input type="text" name="prix" required></label>
    <button type="submit" class="bouton">Modifier le prix</button>
</form>

<h2>Annuler une commande</h2>
<?php if (count($commandes) === 0): ?>
    <p>Aucune commande en cours.</p>
<?php else: ?>
    <form method="post" action="admin_journal.php" class="carte">
        <?= champCsrf() ?>
        <label>Commande
            <select name="id_commande" required>
                <?php foreach ($commandes as $c): ?>
                    <option value="<?= (int) $c['id_commande'] ?>">n° <?= (int) $c['id_commande'] ?> — <?= prix($c['montant_total']) ?> (<?= h($c['statut']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" name="annuler" value="1" class="bouton">Annuler la commande</button>
    </form>
<?php endif; ?>

<h2>Mouvements de stock (déclencheurs de stock)</h2>
<table>
    <tr><th>Date</th><th>Livre</th><th>Ancien stock</th><th>Nouveau stock</th><th>Motif</th></tr>
    <?php foreach ($mouvements as $m): ?>
        <tr>
            <td><?= h($m['date_mouvement']) ?></td>
            <td><?= h($m['titre']) ?></td>
            <td><?= (int) $m['ancien_stock'] ?></td>
            <td><?= (int) $m['nouveau_stock'] ?></td>
            <td><?= h($m['motif']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2>Historique des statuts des commandes (déclencheur de statut)</h2>
<table>
    <tr><th>Date</th><th>Commande</th><th>Ancien statut</th><th>Nouveau statut</th></tr>
    <?php foreach ($statuts as $st): ?>
        <tr>
            <td><?= h($st['date_changement']) ?></td>
            <td>n° <?= (int) $st['id_commande'] ?></td>
            <td><?= h($st['ancien_statut'] ?? '(création)') ?></td>
            <td><?= h($st['nouveau_statut']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2>Historique des prix (déclencheur de prix)</h2>
<table>
    <tr><th>Date</th><th>Livre</th><th>Ancien prix</th><th>Nouveau prix</th></tr>
    <?php foreach ($prixModifies as $p): ?>
        <tr>
            <td><?= h($p['date_changement']) ?></td>
            <td><?= h($p['titre']) ?></td>
            <td><?= prix($p['ancien_prix']) ?></td>
            <td><?= prix($p['nouveau_prix']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
<?php pied(); ?>
