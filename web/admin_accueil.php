<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();
exigerAdmin();

$tuiles = [
    ['livre', 'Catalogue', 'Voir les livres et les catégories', 'catalogue.php?vue=tout', 'Voir le catalogue'],
    ['plus', 'Ajouter un produit', 'Ajouter un livre au catalogue', 'admin_produit.php', 'Ajouter un livre'],
    ['camion', 'Livraisons', 'Suivre et mettre à jour les expéditions', 'admin_livraisons.php', 'Gérer les livraisons'],
    ['personne', 'Comptes', 'Créer et consulter les comptes', 'admin_comptes.php', 'Gérer les comptes'],
];

$alertes = appeler(connexion('admin'), 'CALL alerteStockFaible(?)', [3]);

entete('Tableau de bord', 'admin_accueil');
?>
<section class="heros">
    <div>
        <h1>Tableau de bord <em>administrateur</em></h1>
        <p>Que voulez-vous faire aujourd'hui ?</p>
    </div>
</section>

<h2 class="titre-section">Gestion</h2>
<div class="grille">
    <?php foreach ($tuiles as [$dessin, $titre, $texte, $url, $bouton]): ?>
        <div class="tuile">
            <?= icone($dessin) ?>
            <h3><?= h($titre) ?></h3>
            <small><?= h($texte) ?></small>
            <a class="bouton" href="<?= $url ?>"><?= h($bouton) ?></a>
        </div>
    <?php endforeach; ?>
</div>
<h2 class="titre-section">Alertes de stock</h2>
<?php if (count($alertes) === 0): ?>
    <p>Aucun livre en rupture ou en stock faible.</p>
<?php else: ?>
    <table>
        <tr><th>Livre</th><th>Stock</th><th>Niveau</th></tr>
        <?php foreach ($alertes as $a): ?>
            <tr>
                <td><?= h($a['titre']) ?></td>
                <td><?= (int) $a['stock'] ?></td>
                <td><span class="badge <?= $a['niveau'] === 'Rupture' ? 'annulee' : 'en_attente' ?>"><?= h($a['niveau']) ?></span></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php pied(); ?>
