<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/layout.php';

function carteValide(string $numero): bool
{
    if (!preg_match('/^\d{13,19}$/', $numero)) {
        return false;
    }
    $somme = 0;
    foreach (str_split(strrev($numero)) as $rang => $chiffre) {
        $valeur = (int) $chiffre * ($rang % 2 === 1 ? 2 : 1);
        $somme += $valeur > 9 ? $valeur - 9 : $valeur;
    }

    return $somme % 10 === 0;
}

session_start();
exigerClient();

$pdo = connexion();
$erreur = null;
$catalogue = array_column($pdo->query('SELECT id_produit, titre, auteur, prix, stock, image FROM v_catalogue')->fetchAll(), null, 'id_produit');

$quantites = $_POST['quantite'] ?? [(int) filter_input(INPUT_GET, 'livre', FILTER_VALIDATE_INT) => 1];
$lignes = [];
foreach (is_array($quantites) ? $quantites : [] as $id => $quantite) {
    $quantite = filter_var($quantite, FILTER_VALIDATE_INT);
    if (isset($catalogue[$id]) && $quantite > 0) {
        $lignes[] = ['id_produit' => (int) $id, 'quantite' => $quantite];
    }
}
if (count($lignes) === 0) {
    rediriger('commande.php');
}

$adresse = trim($_POST['adresse_livraison'] ?? '');
$titulaire = trim($_POST['titulaire'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
}

if (isset($_POST['payer'])) {
    $numero = str_replace(' ', '', $_POST['numero'] ?? '');
    $expiration = trim($_POST['expiration'] ?? '');

    if ($adresse === '' || mb_strlen($adresse) > 255) {
        $erreur = 'Indiquez une adresse de livraison (255 caractères maximum).';
    } elseif ($titulaire === '') {
        $erreur = 'Indiquez le nom du titulaire de la carte.';
    } elseif (!carteValide($numero)) {
        $erreur = 'Numéro de carte invalide.';
    } elseif (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiration, $date) || '20' . $date[2] . $date[1] < date('Ym')) {
        $erreur = 'Date d\'expiration invalide ou dépassée (format MM/AA).';
    } elseif (!preg_match('/^\d{3}$/', $_POST['cvc'] ?? '')) {
        $erreur = 'Le code de sécurité doit contenir 3 chiffres.';
    } else {
        try {
            appeler($pdo, 'CALL passerCommande(?, ?, ?, @id_commande)', [
                $_SESSION['id_utilisateur'],
                $adresse,
                json_encode($lignes),
            ]);
            $idCommande = (int) $pdo->query('SELECT @id_commande')->fetchColumn();
            appeler($pdo, 'CALL enregistrerPaiement(?, ?)', [$idCommande, $_SESSION['id_utilisateur']]);
            rediriger('mes_commandes.php?payee=' . $idCommande);
        } catch (PDOException $e) {
            $erreur = messageErreur($e, 'Le paiement n\'a pas pu être effectué.');
        }
    }
}

entete('Paiement', 'commande');
?>
<h1>Paiement</h1>

<?php if ($erreur): ?>
    <p class="erreur"><?= h($erreur) ?></p>
<?php endif; ?>

<form method="post" action="paiement.php" class="paiement">
    <?= champCsrf() ?>
    <section class="carte-bloc">
        <h2>Votre commande</h2>
        <?php foreach ($lignes as $ligne): ?>
            <?php $l = $catalogue[$ligne['id_produit']]; ?>
            <div class="article">
                <?= couverture($l['image'], $l['titre']) ?>
                <div>
                    <strong><?= h($l['titre']) ?></strong>
                    <small><?= h($l['auteur']) ?></small>
                    <span><?= prix($l['prix']) ?></span>
                </div>
                <input type="number" name="quantite[<?= $ligne['id_produit'] ?>]" min="1" max="<?= (int) $l['stock'] ?>"
                       value="<?= $ligne['quantite'] ?>" data-prix="<?= h($l['prix']) ?>" aria-label="Quantité">
            </div>
        <?php endforeach; ?>
        <p class="total">Total <strong id="total"></strong></p>
    </section>

    <section class="carte-bloc">
        <h2>Livraison et carte bancaire</h2>
        <label>Adresse de livraison <input type="text" name="adresse_livraison" maxlength="255" value="<?= h($adresse) ?>" required></label>
        <label>Nom sur la carte <input type="text" name="titulaire" maxlength="100" value="<?= h($titulaire) ?>" autocomplete="off" required></label>
        <label>Numéro de carte <input type="text" name="numero" inputmode="numeric" maxlength="23" placeholder="0000 0000 0000 0000" autocomplete="off" required></label>
        <div class="deux">
            <label>Expiration <input type="text" name="expiration" maxlength="5" placeholder="MM/AA" autocomplete="off" required></label>
            <label>CVC <input type="password" name="cvc" inputmode="numeric" maxlength="3" autocomplete="off" required></label>
        </div>
        <button type="submit" name="payer" value="1" class="bouton">Payer</button>
    </section>
</form>

<script>
const champs = document.querySelectorAll('[data-prix]');
function calculer() {
    let total = 0;
    champs.forEach(c => total += c.dataset.prix * c.value);
    document.getElementById('total').textContent = total.toFixed(2).replace('.', ',') + ' €';
}
champs.forEach(c => c.addEventListener('input', calculer));
calculer();
</script>
<?php pied(); ?>
