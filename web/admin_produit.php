<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();
exigerAdmin();

$message = null;
$erreur = null;

$pdo = connexion('admin');
$categories = $pdo->query('SELECT id_categorie, nom FROM categories ORDER BY nom')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $idCategorie = filter_var($_POST['id_categorie'] ?? null, FILTER_VALIDATE_INT);
    $isbn = trim($_POST['isbn'] ?? '');
    $titre = trim($_POST['titre'] ?? '');
    $auteur = trim($_POST['auteur'] ?? '');
    $editeur = trim($_POST['editeur'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $image = trim($_POST['image'] ?? '');
    $prix = str_replace(',', '.', trim($_POST['prix'] ?? ''));
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);

    if (!$idCategorie) {
        $erreur = 'Choisissez une catégorie.';
    } elseif (!preg_match('/^\d{13}$/', $isbn)) {
        $erreur = 'L\'ISBN doit contenir 13 chiffres.';
    } elseif ($titre === '' || $auteur === '') {
        $erreur = 'Le titre et l\'auteur sont obligatoires.';
    } elseif (!is_numeric($prix) || (float) $prix <= 0) {
        $erreur = 'Le prix doit être un nombre positif.';
    } elseif ($stock === false || $stock < 0) {
        $erreur = 'Le stock doit être un entier positif ou nul.';
    } elseif ($image !== '' && (!str_starts_with($image, 'https://') || mb_strlen($image) > 255)) {
        $erreur = 'La couverture doit être une adresse commençant par https://';
    } else {
        try {
            appeler($pdo, 'CALL ajouterProduit(?, ?, ?, ?, ?, ?, ?, ?, ?, @id_produit)', [
                $idCategorie,
                $isbn,
                $titre,
                $auteur,
                $editeur !== '' ? $editeur : null,
                $description !== '' ? $description : null,
                (float) $prix,
                $stock,
                $image !== '' ? $image : null,
            ]);
            $idProduit = (int) $pdo->query('SELECT @id_produit')->fetchColumn();
            $message = "Produit n° $idProduit ajouté.";
        } catch (PDOException $e) {
            $erreur = $e->errorInfo[1] === 1062
                ? 'Un produit avec cet ISBN existe déjà.'
                : messageErreur($e, 'Le produit n\'a pas pu être ajouté.');
        }
    }
}

entete('Ajouter un produit', 'admin_produit');
?>
<h1>Ajouter un produit</h1>

<?php if ($message): ?>
    <p class="message"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<?php if ($erreur): ?>
    <p class="erreur"><?= htmlspecialchars($erreur) ?></p>
<?php endif; ?>

<form method="post" action="admin_produit.php" class="carte">
    <?= champCsrf() ?>
    <label>
        Catégorie
        <select name="id_categorie" required>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id_categorie'] ?>"><?= htmlspecialchars($cat['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>ISBN (13 chiffres) <input type="text" name="isbn" maxlength="13" required></label>
    <label>Titre <input type="text" name="titre" maxlength="255" required></label>
    <label>Auteur <input type="text" name="auteur" maxlength="150" required></label>
    <label>Éditeur <input type="text" name="editeur" maxlength="150"></label>
    <label>Description <textarea name="description" rows="4"></textarea></label>
    <label>Prix (€) <input type="text" name="prix" required></label>
    <label>Stock <input type="number" name="stock" min="0" value="0" required></label>
    <label>Adresse de la couverture (https://...) <input type="url" name="image" maxlength="255" pattern="https://.*"></label>
    <button type="submit" class="bouton">Ajouter le produit</button>
</form>
<?php pied(); ?>
