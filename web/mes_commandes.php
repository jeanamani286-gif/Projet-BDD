<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

session_start();
exigerConnexion();

// Seules les commandes de la personne connectée sont renvoyées
$pdo = connexion();
$commandes = appeler($pdo, 'CALL mesCommandes(?)', [$_SESSION['id_utilisateur']]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Mes commandes</title>
</head>
<body>
    <h1>Mes commandes</h1>

    <?php if (count($commandes) === 0): ?>
        <p>Vous n'avez pas encore passé de commande.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>N°</th><th>Date</th><th>Montant</th><th>Statut</th>
                <th>Livraison</th><th>Transporteur</th><th>Numéro de suivi</th>
            </tr>
            <?php foreach ($commandes as $c): ?>
                <tr>
                    <td><?= (int) $c['id_commande'] ?></td>
                    <td><?= htmlspecialchars($c['date_commande']) ?></td>
                    <td><?= number_format((float) $c['montant_total'], 2, ',', ' ') ?> €</td>
                    <td><?= htmlspecialchars($c['statut']) ?></td>
                    <td><?= htmlspecialchars($c['statut_livraison'] ?? 'Pas encore expédiée') ?></td>
                    <td><?= htmlspecialchars($c['transporteur'] ?? '') ?></td>
                    <td><?= htmlspecialchars($c['numero_suivi'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <p><a href="commande.php">Passer une nouvelle commande</a></p>
</body>
</html>
