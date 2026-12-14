<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();
exigerClient();

$pdo = connexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    if (isset($_POST['annuler'])) {
        $idCommande = filter_var($_POST['annuler'], FILTER_VALIDATE_INT);
        try {
            appeler($pdo, 'CALL annulerMaCommande(?, ?)', [$idCommande, $_SESSION['id_utilisateur']]);
            flash('message', "Commande n° $idCommande annulée. Le stock a été remis à jour.");
        } catch (PDOException $e) {
            flash('erreur', messageErreur($e, 'La commande n\'a pas pu être annulée.'));
        }
    }
    rediriger('mes_commandes.php');
}

$commandes = appeler($pdo, 'CALL mesCommandes(?)', [$_SESSION['id_utilisateur']]);

entete('Mes commandes', 'mes_commandes');
?>
<h1>Mes commandes</h1>

<?php if (filter_input(INPUT_GET, 'payee', FILTER_VALIDATE_INT)): ?>
    <p class="message">Paiement accepté, commande n° <?= (int) $_GET['payee'] ?> enregistrée.</p>
<?php endif; ?>
<?php if ($message = flash('message')): ?>
    <p class="message"><?= h($message) ?></p>
<?php endif; ?>
<?php if ($erreur = flash('erreur')): ?>
    <p class="erreur"><?= h($erreur) ?></p>
<?php endif; ?>

<?php if (count($commandes) === 0): ?>
    <p>Vous n'avez pas encore passé de commande.</p>
<?php else: ?>
    <table>
        <tr>
            <th>N°</th><th>Date</th><th>Montant</th><th>Commande</th>
            <th>Livraison</th><th>Transporteur</th><th>Numéro de suivi</th><th></th>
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
                <td>
                    <?php if (in_array($c['statut'], ['en_attente', 'confirmee'], true)): ?>
                        <form method="post" action="mes_commandes.php" style="display:inline">
                            <?= champCsrf() ?>
                            <button type="submit" name="annuler" value="<?= (int) $c['id_commande'] ?>" class="bouton clair"
                                    onclick="return confirm('Annuler cette commande ?');">Annuler</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<a href="panier.php" class="bouton">Voir mon panier</a>
<?php pied(); ?>
