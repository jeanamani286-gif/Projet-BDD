<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();
exigerClient();

$commandes = appeler(connexion(), 'CALL mesCommandes(?)', [$_SESSION['id_utilisateur']]);

entete('Mes commandes', 'mes_commandes');
?>
<h1>Mes commandes</h1>

<?php if (filter_input(INPUT_GET, 'payee', FILTER_VALIDATE_INT)): ?>
    <p class="message">Paiement accepté, commande n° <?= (int) $_GET['payee'] ?> enregistrée.</p>
<?php endif; ?>

<?php if (count($commandes) === 0): ?>
    <p>Vous n'avez pas encore passé de commande.</p>
<?php else: ?>
    <table>
        <tr>
            <th>N°</th><th>Date</th><th>Montant</th><th>Commande</th>
            <th>Livraison</th><th>Transporteur</th><th>Numéro de suivi</th>
        </tr>
        <?php foreach ($commandes as $c): ?>
            <tr>
                <td><?= (int) $c['id_commande'] ?></td>
                <td><?= date('d/m/Y H:i', strtotime($c['date_commande'])) ?></td>
                <td><?= prix($c['montant_total']) ?></td>
                <td><?= statut($c['statut']) ?></td>
                <td><?= statut($c['statut_livraison']) ?></td>
                <td><?= h($c['transporteur']) ?></td>
                <td><?= h($c['numero_suivi']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<a href="commande.php" class="bouton">Passer une nouvelle commande</a>
<?php pied(); ?>
