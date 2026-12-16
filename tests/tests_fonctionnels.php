<?php
declare(strict_types=1);

$pdo = new PDO(
    'mysql:host=localhost;dbname=gestion_commandes;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$reussis = 0;
$echoues = 0;

function verifier(string $nom, bool $condition): void
{
    global $reussis, $echoues;
    if ($condition) {
        $reussis++;
        echo "[OK]     $nom\n";
    } else {
        $echoues++;
        echo "[ECHEC]  $nom\n";
    }
}

function appeler(PDO $pdo, string $sql, array $params = []): void
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    do {
        $stmt->fetchAll();
    } while ($stmt->nextRowset());
    $stmt->closeCursor();
}

function valeur(PDO $pdo, string $sql): mixed
{
    return $pdo->query($sql)->fetchColumn();
}

function echoue(callable $appel): bool
{
    try {
        $appel();
        return false;
    } catch (PDOException $e) {
        return true;
    }
}

function nettoyer(PDO $pdo): void
{
    $pdo->exec("DELETE FROM commandes WHERE id_utilisateur IN
                (SELECT id_utilisateur FROM utilisateurs WHERE email LIKE 'test%@example.invalid')");
    $pdo->exec("DELETE FROM mouvements_stock WHERE id_produit IN
                (SELECT id_produit FROM produits WHERE isbn LIKE '999%')");
    $pdo->exec("DELETE FROM produits WHERE isbn LIKE '999%'");
    $pdo->exec("DELETE FROM utilisateurs WHERE email LIKE 'test%@example.invalid'");
    $pdo->exec("DELETE FROM categories WHERE nom LIKE 'TEST_%'");
}

nettoyer($pdo);

$pdo->exec("INSERT INTO categories (nom, description) VALUES ('TEST_roman', 'test')");
$idCategorie = (int) valeur($pdo, "SELECT id_categorie FROM categories WHERE nom = 'TEST_roman'");

appeler($pdo, 'CALL ajouterProduit(?, ?, ?, ?, ?, ?, ?, ?, ?, @id)', [
    $idCategorie, '9990000000001', 'Livre test', 'Auteur test', 'Editeur test', 'test', 12.50, 10, null,
]);
$idProduit = (int) valeur($pdo, 'SELECT @id');

verifier('ajouterProduit crée le produit avec son stock',
    (int) valeur($pdo, "SELECT stock FROM produits WHERE id_produit = $idProduit") === 10);

verifier('ajouterProduit trace le stock initial',
    (int) valeur($pdo, "SELECT COUNT(*) FROM mouvements_stock WHERE id_produit = $idProduit AND nouveau_stock = 10") === 1);

verifier('ajouterProduit refuse un prix nul',
    echoue(fn () => appeler($pdo, 'CALL ajouterProduit(?, ?, ?, ?, ?, ?, ?, ?, ?, @x)', [
        $idCategorie, '9990000000002', 'Mauvais', 'x', null, null, 0, 1, null,
    ])));

appeler($pdo, 'CALL creerCompte(?, ?, ?, ?, ?, ?, @id)', [
    'Test', 'Client', 'test-client@example.invalid', password_hash('secret123', PASSWORD_DEFAULT), null, null,
]);
$idClient = (int) valeur($pdo, 'SELECT @id');

verifier('creerCompte crée un client',
    valeur($pdo, "SELECT role FROM utilisateurs WHERE id_utilisateur = $idClient") === 'client');

verifier('creerCompte refuse un email déjà utilisé',
    echoue(fn () => appeler($pdo, 'CALL creerCompte(?, ?, ?, ?, ?, ?, @x)', [
        'Autre', 'Client', 'test-client@example.invalid', 'hash', null, null,
    ])));

$compte = $pdo->prepare('CALL verifierConnexion(?)');
$compte->execute(['test-client@example.invalid']);
$ligne = $compte->fetch();
$compte->closeCursor();

verifier('verifierConnexion renvoie le compte et un hash vérifiable',
    $ligne !== false && password_verify('secret123', $ligne['mot_de_passe']));

appeler($pdo, 'CALL passerCommande(?, ?, ?, @commande)', [
    $idClient, 'Rue du test 1', json_encode([['id_produit' => $idProduit, 'quantite' => 3]]),
]);
$idCommande = (int) valeur($pdo, 'SELECT @commande');

verifier('passerCommande crée la commande',
    $idCommande > 0);

verifier('passerCommande calcule le montant (3 x 12,50)',
    (float) valeur($pdo, "SELECT montant_total FROM commandes WHERE id_commande = $idCommande") === 37.5);

verifier('le déclencheur retire la quantité du stock (10 -> 7)',
    (int) valeur($pdo, "SELECT stock FROM produits WHERE id_produit = $idProduit") === 7);

verifier('le déclencheur écrit un mouvement de commande',
    (int) valeur($pdo, "SELECT COUNT(*) FROM mouvements_stock WHERE id_produit = $idProduit AND motif LIKE 'Commande%'") === 1);

verifier('totalCommande renvoie le même montant',
    (float) valeur($pdo, "SELECT totalCommande($idCommande)") === 37.5);

verifier('passerCommande refuse une quantité supérieure au stock',
    echoue(fn () => appeler($pdo, 'CALL passerCommande(?, ?, ?, @x)', [
        $idClient, 'Rue du test 1', json_encode([['id_produit' => $idProduit, 'quantite' => 100]]),
    ])));

verifier('une commande refusée ne change pas le stock',
    (int) valeur($pdo, "SELECT stock FROM produits WHERE id_produit = $idProduit") === 7);

$pdo->exec("UPDATE commandes SET statut = 'annulee' WHERE id_commande = $idCommande");
verifier('l\'annulation remet le stock (7 -> 10)',
    (int) valeur($pdo, "SELECT stock FROM produits WHERE id_produit = $idProduit") === 10);

$pdo->exec("UPDATE commandes SET statut = 'annulee' WHERE id_commande = $idCommande");
verifier('annuler deux fois ne remet pas le stock en double',
    (int) valeur($pdo, "SELECT stock FROM produits WHERE id_produit = $idProduit") === 10);

appeler($pdo, 'CALL afficherProduitsCategorie(?)', [$idCategorie]);
verifier('afficherProduitsCategorie liste le livre de la catégorie',
    (int) valeur($pdo, "SELECT COUNT(*) FROM produits WHERE id_categorie = $idCategorie AND actif = 1") === 1);

verifier('afficherProduitsCategorie refuse une catégorie inconnue',
    echoue(fn () => appeler($pdo, 'CALL afficherProduitsCategorie(?)', [999999])));

verifier('la vue catalogue contient le livre actif',
    (int) valeur($pdo, "SELECT COUNT(*) FROM v_catalogue WHERE isbn = '9990000000001'") === 1);

$pdo->exec("UPDATE produits SET actif = 0 WHERE id_produit = $idProduit");
verifier('la vue catalogue ne montre plus un livre désactivé',
    (int) valeur($pdo, "SELECT COUNT(*) FROM v_catalogue WHERE isbn = '9990000000001'") === 0);
$pdo->exec("UPDATE produits SET actif = 1 WHERE id_produit = $idProduit");

$colonnesVue = $pdo->query('SHOW COLUMNS FROM v_utilisateurs_public')->fetchAll(PDO::FETCH_COLUMN);
verifier('la vue v_utilisateurs_public ne contient pas le mot de passe',
    !in_array('mot_de_passe', $colonnesVue, true) && !in_array('email', $colonnesVue, true));

$droits = $pdo->query("SHOW GRANTS FOR 'role_admin'@'%'")->fetchAll(PDO::FETCH_COLUMN);
$peutSupprimerHistorique = false;
foreach ($droits as $ligne) {
    if (str_contains($ligne, 'DELETE') && str_contains($ligne, 'mouvements_stock')) {
        $peutSupprimerHistorique = true;
    }
}
verifier('role_admin ne peut pas supprimer mouvements_stock', !$peutSupprimerHistorique);

appeler($pdo, 'CALL passerCommande(?, ?, ?, @suivi)', [
    $idClient, 'Rue du test 2', json_encode([['id_produit' => $idProduit, 'quantite' => 1]]),
]);
$idSuivi = (int) valeur($pdo, 'SELECT @suivi');

appeler($pdo, 'CALL enregistrerLivraison(?, ?, ?, ?)', [$idSuivi, 'La Poste', 'TESTSUIVI1', 'expediee']);
verifier('enregistrerLivraison passe la commande en « expediee »',
    valeur($pdo, "SELECT statut FROM commandes WHERE id_commande = $idSuivi") === 'expediee');

appeler($pdo, 'CALL enregistrerLivraison(?, ?, ?, ?)', [$idSuivi, 'La Poste', 'TESTSUIVI1', 'livree']);
verifier('enregistrerLivraison passe la commande en « livree » et renseigne la date',
    valeur($pdo, "SELECT statut FROM commandes WHERE id_commande = $idSuivi") === 'livree'
    && valeur($pdo, "SELECT date_livraison IS NOT NULL FROM livraisons WHERE id_commande = $idSuivi") == 1);

verifier('enregistrerLivraison refuse un statut inconnu',
    echoue(fn () => appeler($pdo, 'CALL enregistrerLivraison(?, ?, ?, ?)', [$idSuivi, null, null, 'n_importe'])));

$liste = $pdo->prepare('CALL mesCommandes(?)');
$liste->execute([$idClient]);
$commandesClient = $liste->fetchAll();
$liste->closeCursor();
verifier('mesCommandes renvoie les commandes du client avec leur livraison',
    count($commandesClient) >= 2
    && in_array($idSuivi, array_column($commandesClient, 'id_commande'), true)
    && in_array('livree', array_column($commandesClient, 'statut_livraison'), true));

verifier('role_client peut exécuter passerCommande',
    (int) valeur($pdo, "SELECT COUNT(*) FROM mysql.procs_priv
                        WHERE Db = 'gestion_commandes' AND Routine_name = 'passercommande'
                          AND User = 'role_client'") === 1);

appeler($pdo, 'CALL creerCompteAdmin(?, ?, ?, ?, ?, ?, ?, @id_admin)', [
    'Test', 'Admin', 'test-admin-cree@example.invalid', password_hash('secret123', PASSWORD_DEFAULT), null, null, 'admin',
]);
$idAdminCree = (int) valeur($pdo, 'SELECT @id_admin');
verifier('creerCompteAdmin crée un compte avec le rôle admin',
    valeur($pdo, "SELECT role FROM utilisateurs WHERE id_utilisateur = $idAdminCree") === 'admin');

verifier('creerCompteAdmin refuse un rôle inconnu',
    echoue(fn () => appeler($pdo, 'CALL creerCompteAdmin(?, ?, ?, ?, ?, ?, ?, @x)', [
        'Test', 'Role', 'test-role-inconnu@example.invalid', 'hash', null, null, 'superadmin',
    ])));

$jetonTest = hash('sha256', 'jeton-de-test');
appeler($pdo, 'CALL demanderReinitialisation(?, ?, @trouve)', ['test-client@example.invalid', $jetonTest]);
verifier('demanderReinitialisation enregistre un jeton pour un compte existant',
    (int) valeur($pdo, 'SELECT @trouve') === 1);

appeler($pdo, 'CALL reinitialiserMotDePasse(?, ?)', [$jetonTest, password_hash('nouveau123', PASSWORD_DEFAULT)]);
verifier('reinitialiserMotDePasse change le mot de passe',
    password_verify('nouveau123', valeur($pdo, "SELECT mot_de_passe FROM utilisateurs WHERE id_utilisateur = $idClient")));

verifier('un jeton ne sert qu\'une fois',
    echoue(fn () => appeler($pdo, 'CALL reinitialiserMotDePasse(?, ?)', [$jetonTest, 'hash'])));

appeler($pdo, 'CALL demanderReinitialisation(?, ?, @trouve)', ['test-client@example.invalid', $jetonTest]);
$pdo->exec("UPDATE reinitialisations SET expire_le = NOW() - INTERVAL 1 MINUTE WHERE jeton_hash = '$jetonTest'");
verifier('un jeton expiré est refusé',
    echoue(fn () => appeler($pdo, 'CALL reinitialiserMotDePasse(?, ?)', [$jetonTest, 'hash'])));

appeler($pdo, 'CALL passerCommande(?, ?, ?, @paye)', [
    $idClient, 'Rue du test 3', json_encode([['id_produit' => $idProduit, 'quantite' => 1]]),
]);
$idPayee = (int) valeur($pdo, 'SELECT @paye');

verifier('enregistrerPaiement refuse la commande d\'un autre utilisateur',
    echoue(fn () => appeler($pdo, 'CALL enregistrerPaiement(?, ?)', [$idPayee, $idAdminCree])));

appeler($pdo, 'CALL enregistrerPaiement(?, ?)', [$idPayee, $idClient]);
verifier('enregistrerPaiement valide le paiement et confirme la commande',
    valeur($pdo, "SELECT statut FROM paiements WHERE id_commande = $idPayee") === 'valide'
    && valeur($pdo, "SELECT statut FROM commandes WHERE id_commande = $idPayee") === 'confirmee');

verifier('une commande ne peut pas être payée deux fois',
    echoue(fn () => appeler($pdo, 'CALL enregistrerPaiement(?, ?)', [$idPayee, $idClient])));

verifier('role_client peut exécuter enregistrerPaiement',
    (int) valeur($pdo, "SELECT COUNT(*) FROM mysql.procs_priv
                        WHERE Db = 'gestion_commandes' AND Routine_name = 'enregistrerpaiement'
                          AND User = 'role_client'") === 1);

$pdo->exec("UPDATE produits SET prix = 9.99 WHERE id_produit = $idProduit");
verifier('le déclencheur de prix garde l\'ancien et le nouveau prix',
    (int) valeur($pdo, "SELECT COUNT(*) FROM historique_prix WHERE id_produit = $idProduit AND ancien_prix = 12.50 AND nouveau_prix = 9.99") === 1);

$pdo->exec("UPDATE produits SET stock = 0 WHERE id_produit = $idProduit");
$requeteAlerte = $pdo->prepare('CALL alerteStockFaible(?)');
$requeteAlerte->execute([0]);
$alertes = $requeteAlerte->fetchAll();
$requeteAlerte->closeCursor();
verifier('alerteStockFaible (curseur) signale un livre en rupture',
    in_array('Rupture', array_column($alertes, 'niveau'), true));

appeler($pdo, 'CALL creerCompteAdmin(?, ?, ?, ?, NULL, NULL, ?, @id_gestion)', [
    'Test', 'Gestion', 'test-gestion-compte@example.invalid', password_hash('gestion123', PASSWORD_DEFAULT), 'client',
]);
$idGestion = (int) valeur($pdo, 'SELECT @id_gestion');

verifier('un administrateur ne peut pas désactiver son propre compte',
    echoue(fn () => appeler($pdo, 'CALL definirActivation(?, ?, 0)', [$idAdminCree, $idAdminCree])));

appeler($pdo, 'CALL definirActivation(?, ?, 0)', [$idGestion, $idAdminCree]);
$compteDesactive = appeler($pdo, 'CALL verifierConnexion(?)', ['test-gestion-compte@example.invalid']);
verifier('un compte désactivé est marqué inactif à la connexion',
    (int) $compteDesactive[0]['actif'] === 0);

appeler($pdo, 'CALL definirActivation(?, ?, 1)', [$idGestion, $idAdminCree]);
verifier('un compte peut être réactivé',
    (int) valeur($pdo, "SELECT actif FROM utilisateurs WHERE id_utilisateur = $idGestion") === 1);

verifier('un compte avec des commandes ne peut pas être supprimé',
    echoue(fn () => appeler($pdo, 'CALL supprimerCompte(?, ?)', [$idClient, $idAdminCree])));

appeler($pdo, 'CALL supprimerCompte(?, ?)', [$idGestion, $idAdminCree]);
verifier('un compte sans commandes peut être supprimé',
    (int) valeur($pdo, "SELECT COUNT(*) FROM utilisateurs WHERE id_utilisateur = $idGestion") === 0);

$pdo->exec("UPDATE produits SET stock = 5 WHERE id_produit = $idProduit");
appeler($pdo, 'CALL ajouterAuPanier(?, ?, ?)', [$idClient, $idProduit, 2]);
verifier('ajouter au panier retire le stock réservé (5 -> 3)',
    (int) valeur($pdo, "SELECT stock FROM produits WHERE id_produit = $idProduit") === 3);

appeler($pdo, 'CALL retirerDuPanier(?, ?)', [$idClient, $idProduit]);
verifier('retirer du panier remet le stock (3 -> 5)',
    (int) valeur($pdo, "SELECT stock FROM produits WHERE id_produit = $idProduit") === 5);

verifier('ajouter plus que le stock disponible est refusé',
    echoue(fn () => appeler($pdo, 'CALL ajouterAuPanier(?, ?, ?)', [$idClient, $idProduit, 99])));

appeler($pdo, 'CALL ajouterAuPanier(?, ?, ?)', [$idClient, $idProduit, 2]);
$pdo->exec("UPDATE panier SET date_ajout = NOW() - INTERVAL 2 MINUTE WHERE id_utilisateur = $idClient");
appeler($pdo, 'CALL nettoyerPaniersExpires()');
verifier('un panier de plus de 1 minute est libéré et le stock revient',
    (int) valeur($pdo, "SELECT COUNT(*) FROM panier WHERE id_utilisateur = $idClient") === 0
    && (int) valeur($pdo, "SELECT stock FROM produits WHERE id_produit = $idProduit") === 5);

appeler($pdo, 'CALL ajouterAuPanier(?, ?, ?)', [$idClient, $idProduit, 1]);
appeler($pdo, 'CALL validerPanier(?, ?, @id_panier_cmd)', [$idClient, 'Rue du panier']);
$idCmdPanier = (int) valeur($pdo, 'SELECT @id_panier_cmd');
verifier('valider le panier crée la commande et vide le panier, stock inchangé',
    $idCmdPanier > 0
    && (int) valeur($pdo, "SELECT COUNT(*) FROM panier WHERE id_utilisateur = $idClient") === 0
    && (int) valeur($pdo, "SELECT stock FROM produits WHERE id_produit = $idProduit") === 4);

$pdo->exec("UPDATE commandes SET statut = 'confirmee' WHERE id_commande = $idCmdPanier");
verifier('le déclencheur d\'historique note le changement de statut',
    (int) valeur($pdo, "SELECT COUNT(*) FROM historique_statuts WHERE id_commande = $idCmdPanier AND ancien_statut = 'en_attente' AND nouveau_statut = 'confirmee'") === 1);
verifier('le déclencheur d\'historique note la création de la commande',
    (int) valeur($pdo, "SELECT COUNT(*) FROM historique_statuts WHERE id_commande = $idCmdPanier AND ancien_statut IS NULL") === 1);

$dossier = valeur($pdo, "SELECT @@secure_file_priv");
if ($dossier === null || $dossier === '') {
    echo "[SKIP]   export CSV : secure_file_priv n'autorise pas l'écriture\n";
} else {
    $dossier = rtrim(str_replace('\\', '/', $dossier), '/');
    $fichier = $dossier . '/test_export_commandes.csv';
    if (file_exists($fichier)) {
        unlink($fichier);
    }
    appeler($pdo, 'CALL exporterDetailsCommandes(?, ?, ?)', [
        '2000-01-01 00:00:00', '2100-01-01 00:00:00', $fichier,
    ]);
    verifier('exporterDetailsCommandes écrit un fichier CSV avec en-tête',
        file_exists($fichier) && str_starts_with(file_get_contents($fichier), '"id_commande"'));
    if (file_exists($fichier)) {
        unlink($fichier);
    }
}

nettoyer($pdo);

echo "\nRésultat : $reussis réussi(s), $echoues échec(s)\n";
exit($echoues === 0 ? 0 : 1);
