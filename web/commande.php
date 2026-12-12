<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

session_start();

// L'identifiant vient de la session, jamais du formulaire
$idUtilisateur = $_SESSION['id_utilisateur'] ?? null;
$message = null;
$erreur = null;

$pdo = connexion();

if ($idUtilisateur === null) {
    $erreur = 'Vous devez être connecté pour passer une commande.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adresse = trim($_POST['adresse_livraison'] ?? '');

    // On garde seulement les lignes avec une quantité positive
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
                $idUtilisateur,
                $adresse,
                json_encode($lignes),
            ]);
            $idCommande = (int) $pdo->query('SELECT @id_commande')->fetchColumn();
            $message = "Commande n° $idCommande enregistrée.";
        } catch (PDOException $e) {
            // Le message vient de la procédure (stock insuffisant, livre inactif...)
            $erreur = messageErreur($e, 'La commande n\'a pas pu être enregistrée.');
        }
    }
}

// Les livres disponibles (la vue ne montre que les livres actifs)
$produits = [];
if ($idUtilisateur !== null) {
    $produits = $pdo->query('SELECT id_produit, titre, auteur, prix, stock FROM v_catalogue ORDER BY titre')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Passer une commande</title>
</head>
<body>
    <h1>Passer une commande</h1>

    <?php if ($message): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($erreur): ?>
        <p><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <?php if ($idUtilisateur !== null): ?>
        <form method="post" action="commande.php">
            <label>
                Adresse de livraison :
                <input type="text" name="adresse_livraison" maxlength="255" required>
            </label>

            <table>
                <tr><th>Livre</th><th>Auteur</th><th>Prix</th><th>Stock</th><th>Quantité</th></tr>
                <?php foreach ($produits as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['titre']) ?></td>
                        <td><?= htmlspecialchars($p['auteur']) ?></td>
                        <td><?= number_format((float) $p['prix'], 2, ',', ' ') ?> €</td>
                        <td><?= (int) $p['stock'] ?></td>
                        <td>
                            <input type="number" min="0" max="<?= (int) $p['stock'] ?>" value="0"
                                   name="quantite[<?= (int) $p['id_produit'] ?>]">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <button type="submit">Valider la commande</button>
        </form>
    <?php endif; ?>
</body>
</html>
