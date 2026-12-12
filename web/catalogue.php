<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$pdo = connexion();

// Liste des catégories pour le menu déroulant
$categories = $pdo->query('SELECT id_categorie, nom FROM categories ORDER BY nom')->fetchAll();

// Catégorie choisie, ou null pour tout le catalogue
$idCategorie = filter_input(INPUT_GET, 'categorie', FILTER_VALIDATE_INT);
$erreur = null;

if ($idCategorie) {
    // Le curseur de la base fait la liste pour cette catégorie
    try {
        $stmt = $pdo->prepare('CALL afficherProduitsCategorie(?)');
        $stmt->execute([$idCategorie]);
        $produits = $stmt->fetchAll();
        $stmt->closeCursor();
    } catch (PDOException $e) {
        // La procédure renvoie une erreur si la catégorie n'existe pas
        $produits = [];
        $erreur = 'Cette catégorie n\'existe pas.';
    }
} else {
    // Sans catégorie : on lit la vue catalogue (seulement les livres actifs)
    $produits = $pdo->query('SELECT titre, auteur, prix, stock, categorie FROM v_catalogue ORDER BY titre')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Catalogue</title>
</head>
<body>
    <h1>Catalogue</h1>

    <form method="get" action="catalogue.php">
        <select name="categorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id_categorie'] ?>"
                    <?= $idCategorie === (int) $cat['id_categorie'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Afficher</button>
    </form>

    <?php if ($erreur): ?>
        <p><?= htmlspecialchars($erreur) ?></p>
    <?php elseif ($idCategorie): ?>
        <table>
            <tr><th>Rang</th><th>Livre</th><th>Stock</th></tr>
            <?php foreach ($produits as $p): ?>
                <tr>
                    <td><?= (int) $p['rang'] ?></td>
                    <td><?= htmlspecialchars($p['libelle']) ?></td>
                    <td><?= (int) $p['stock'] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <table>
            <tr><th>Livre</th><th>Auteur</th><th>Prix</th><th>Stock</th><th>Catégorie</th></tr>
            <?php foreach ($produits as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['titre']) ?></td>
                    <td><?= htmlspecialchars($p['auteur']) ?></td>
                    <td><?= number_format((float) $p['prix'], 2, ',', ' ') ?> €</td>
                    <td><?= (int) $p['stock'] ?></td>
                    <td><?= htmlspecialchars($p['categorie']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
