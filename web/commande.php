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
}

if ($erreur === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $adresse = trim($_POST['adresse_livraison'] ?? '');

    // On garde les lignes où la quantité est un entier strictement positif
    $lignes = [];
    foreach ($_POST['quantite'] ?? [] as $idProduit => $quantite) {
        $idProduit = filter_var($idProduit, FILTER_VALIDATE_INT);
        $quantite = filter_var($quantite, FILTER_VALIDATE_INT);
        if ($idProduit && $quantite && $quantite > 0) {
            $lignes[] = ['id_produit' => $idProduit, 'quantite' => $quantite];
        }
    }

    if ($adresse === '' || mb_strlen($adresse) > 255) {
        $erreur = 'Indiquez une adresse de livraison (255 caractères maximum).';
    } elseif (count($lignes) === 0) {
        $erreur = 'Choisissez au moins un livre.';
    } else {
        try {
            $stmt = $pdo->prepare('CALL passerCommande(?, ?, ?, @id_commande)');
            $stmt->execute([$idUtilisateur, $adresse, json_encode($lignes)]);

            // Un CALL peut renvoyer plusieurs résultats : il faut les parcourir
            // pour que les erreurs de la procédure remontent jusqu'ici
            do {
                $stmt->fetchAll();
            } while ($stmt->nextRowset());
            $stmt->closeCursor();

            $idCommande = $pdo->query('SELECT @id_commande AS id')->fetchColumn();
            $message = 'Commande n° ' . (int) $idCommande . ' enregistrée.';
        } catch (PDOException $e) {
            // Le message vient du SIGNAL de la procédure (stock, produit, etc.)
            $erreur = $e->errorInfo[2] ?? 'La commande n\'a pas pu être enregistrée.';
        }
    }
}

// Liste des livres disponibles (la vue ne montre que les livres actifs)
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
