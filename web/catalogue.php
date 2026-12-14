<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

session_start();

$pdo = connexion();
$role = $_SESSION['role'] ?? null;

$categories = $pdo->query('SELECT id_categorie, nom FROM categories ORDER BY id_categorie')->fetchAll();
$idCategorie = filter_input(INPUT_GET, 'categorie', FILTER_VALIDATE_INT);
$recherche = trim($_GET['q'] ?? '');
$accueil = !$idCategorie && $recherche === '' && !isset($_GET['vue']);
$erreur = null;
$titreListe = $accueil ? 'Nos livres recommandés' : 'Tout le catalogue';

$colonnes = 'SELECT id_produit, titre, auteur, prix, stock, image, categorie FROM v_catalogue';

if ($recherche !== '') {
    $motif = '%' . addcslashes($recherche, '%_\\') . '%';
    $stmt = $pdo->prepare("$colonnes WHERE titre LIKE ? OR auteur LIKE ? ORDER BY titre");
    $stmt->execute([$motif, $motif]);
    $livres = $stmt->fetchAll();
    $titreListe = 'Résultats pour « ' . $recherche . ' »';
} elseif ($idCategorie) {
    $livres = [];
    try {
        $liste = appeler($pdo, 'CALL afficherProduitsCategorie(?)', [$idCategorie]);
        $details = array_column($pdo->query($colonnes)->fetchAll(), null, 'id_produit');
        foreach ($liste as $ligne) {
            $livres[] = $details[$ligne['id_produit']];
        }
        $titreListe = array_column($categories, 'nom', 'id_categorie')[$idCategorie];
    } catch (PDOException $e) {
        $erreur = 'Cette catégorie n\'existe pas.';
    }
} else {
    $limite = $accueil ? ' LIMIT 10' : '';
    $livres = $pdo->query("$colonnes ORDER BY " . ($accueil ? 'id_produit' : 'titre') . $limite)->fetchAll();
}

if ($accueil) {
    $total = $pdo->query('SELECT COUNT(*) AS titres, COALESCE(SUM(stock), 0) AS exemplaires FROM v_catalogue')->fetch();
    $nbCommandes = $role === 'client' ? count(appeler($pdo, 'CALL mesCommandes(?)', [$_SESSION['id_utilisateur']])) : 0;
}

entete('Catalogue', $accueil ? 'accueil' : 'catalogue');
?>
<?php if ($accueil): ?>
    <section class="heros">
        <div>
            <h1>Bienvenue sur votre <em>librairie en ligne</em></h1>
            <p>Découvrez nos livres, commandez en quelques clics et suivez votre livraison.</p>
            <a class="bouton" href="catalogue.php?vue=tout">Explorer le catalogue →</a>
        </div>
        <div class="pile">
            <?php foreach (array_slice($livres, 0, 4) as $l): ?>
                <?= couverture($l['image'], $l['titre']) ?>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="chiffres">
        <div><?= icone('livre') ?><span><strong><?= (int) $total['titres'] ?></strong><small>Titres au catalogue</small></span></div>
        <div><?= icone('liste') ?><span><strong><?= count($categories) ?></strong><small>Catégories</small></span></div>
        <div><?= icone('panier') ?><span><strong><?= (int) $total['exemplaires'] ?></strong><small>Exemplaires en stock</small></span></div>
    </div>
<?php endif; ?>

<h2 class="titre-section">Catégories</h2>
<nav class="categories">
    <?php foreach ($categories as $c): ?>
        <a href="catalogue.php?categorie=<?= (int) $c['id_categorie'] ?>"
           class="<?= $idCategorie === (int) $c['id_categorie'] ? 'actif' : '' ?>">
            <?= iconeCategorie($c['nom']) ?><?= h($c['nom']) ?>
        </a>
    <?php endforeach; ?>
</nav>

<div class="colonnes">
    <section>
        <h2 class="titre-section"><?= h($titreListe) ?></h2>

        <?php if ($erreur): ?>
            <p class="erreur"><?= h($erreur) ?></p>
        <?php elseif (count($livres) === 0): ?>
            <p>Aucun livre trouvé.</p>
        <?php else: ?>
            <div class="grille">
                <?php foreach ($livres as $l): ?>
                    <article class="livre">
                        <?php if ($role === 'client' && (int) $l['stock'] > 0): ?>
                            <a href="paiement.php?livre=<?= (int) $l['id_produit'] ?>" title="Acheter ce livre"><?= couverture($l['image'], $l['titre']) ?></a>
                        <?php else: ?>
                            <?= couverture($l['image'], $l['titre']) ?>
                        <?php endif; ?>
                        <h3><?= h($l['titre']) ?></h3>
                        <small><?= h($l['auteur']) ?></small>
                        <div class="bas">
                            <strong><?= prix($l['prix']) ?></strong>
                            <small><?= (int) $l['stock'] > 0 ? 'En stock : ' . (int) $l['stock'] : 'Rupture' ?></small>
                        </div>
                        <?php if ($role === 'client' && (int) $l['stock'] > 0): ?>
                            <a class="bouton" href="paiement.php?livre=<?= (int) $l['id_produit'] ?>">Acheter</a>
                        <?php elseif ($role === 'client'): ?>
                            <span class="bouton inactif">Indisponible</span>
                        <?php elseif ($role === null): ?>
                            <a class="bouton clair" href="connexion.php">Se connecter</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($accueil): ?>
        <aside class="cote">
            <?php if ($role === 'client'): ?>
                <div class="sombre">
                    <h3><?= icone('personne') ?> Mon compte</h3>
                    <p>Bonjour <?= h($_SESSION['prenom'] ?? '') ?>.</p>
                    <a class="bouton" href="commande.php">Passer une commande</a>
                </div>
                <div>
                    <h3><?= icone('camion') ?> Mes commandes</h3>
                    <p><?= $nbCommandes ?> commande(s) enregistrée(s).</p>
                    <a href="mes_commandes.php">Suivre mes commandes →</a>
                </div>
            <?php elseif ($role === 'admin'): ?>
                <div class="sombre">
                    <h3><?= icone('accueil') ?> Administration</h3>
                    <p>Gérez les produits, les livraisons et les comptes.</p>
                    <a class="bouton" href="admin_accueil.php">Tableau de bord</a>
                </div>
            <?php else: ?>
                <div class="sombre">
                    <h3><?= icone('personne') ?> Pas encore de compte ?</h3>
                    <p>Créez-en un pour commander vos livres.</p>
                    <a class="bouton" href="inscription.php">Créer un compte</a>
                </div>
            <?php endif; ?>
        </aside>
    <?php endif; ?>
</div>
<?php pied(); ?>
