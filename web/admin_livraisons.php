<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

session_start();

// Seuls les administrateurs peuvent gérer les livraisons
if (!isset($_SESSION['id_utilisateur']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Accès réservé aux administrateurs. <a href="connexion.php">Se connecter</a>');
}

$message = null;
$erreur = null;

$pdo = connexion('admin');

$statutsLivraison = ['en_preparation', 'expediee', 'en_transit', 'livree'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idCommande = filter_var($_POST['id_commande'] ?? null, FILTER_VALIDATE_INT);
    $transporteur = trim($_POST['transporteur'] ?? '');
    $numeroSuivi = trim($_POST['numero_suivi'] ?? '');
    $statut = $_POST['statut'] ?? '';

    if ($idCommande === false || $idCommande === null) {
        $erreur = 'Choisissez une commande.';
    } elseif (!in_array($statut, $statutsLivraison, true)) {
        $erreur = 'Statut de livraison inconnu.';
    } else {
        try {
            $stmt = $pdo->prepare('CALL enregistrerLivraison(?, ?, ?, ?)');
            $stmt->execute([
                $idCommande,
                $transporteur !== '' ? $transporteur : null,
                $numeroSuivi !== '' ? $numeroSuivi : null,
                $statut,
            ]);
            do {
                $stmt->fetchAll();
            } while ($stmt->nextRowset());
            $stmt->closeCursor();

            $message = 'Livraison de la commande n° ' . $idCommande . ' mise à jour.';
        } catch (PDOException $e) {
            $erreur = $e->errorInfo[2] ?? 'La livraison n\'a pas pu être mise à jour.';
        }
    }
}

// Commandes à traiter : pas annulées, pas encore livrées
$commandes = $pdo->query(
    "SELECT c.id_commande, c.date_commande, c.statut, c.adresse_livraison,
            l.statut AS statut_livraison, l.transporteur, l.numero_suivi
       FROM commandes c
       LEFT JOIN livraisons l ON l.id_commande = c.id_commande
      WHERE c.statut NOT IN ('annulee', 'livree')
      ORDER BY c.date_commande"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Gérer les livraisons</title>
</head>
<body>
    <h1>Gérer les livraisons</h1>

    <?php if ($message): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($erreur): ?>
        <p><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <?php if (count($commandes) === 0): ?>
        <p>Aucune commande à traiter.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>N°</th>
                <th>Date</th>
                <th>Adresse</th>
                <th>Statut commande</th>
                <th>Livraison</th>
                <th>Transporteur</th>
                <th>Numéro de suivi</th>
            </tr>
            <?php foreach ($commandes as $c): ?>
                <tr>
                    <td><?= (int) $c['id_commande'] ?></td>
                    <td><?= htmlspecialchars($c['date_commande']) ?></td>
                    <td><?= htmlspecialchars($c['adresse_livraison']) ?></td>
                    <td><?= htmlspecialchars($c['statut']) ?></td>
                    <td><?= htmlspecialchars($c['statut_livraison'] ?? 'Pas encore préparée') ?></td>
                    <td><?= htmlspecialchars($c['transporteur'] ?? '') ?></td>
                    <td><?= htmlspecialchars($c['numero_suivi'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <h2>Mettre à jour une livraison</h2>
        <form method="post" action="admin_livraisons.php">
            <label>
                Commande :
                <select name="id_commande" required>
                    <?php foreach ($commandes as $c): ?>
                        <option value="<?= (int) $c['id_commande'] ?>">n° <?= (int) $c['id_commande'] ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Transporteur : <input type="text" name="transporteur" maxlength="100"></label>
            <label>Numéro de suivi : <input type="text" name="numero_suivi" maxlength="100"></label>
            <label>
                Statut :
                <select name="statut" required>
                    <?php foreach ($statutsLivraison as $s): ?>
                        <option value="<?= $s ?>"><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit">Enregistrer</button>
        </form>
    <?php endif; ?>
</body>
</html>
