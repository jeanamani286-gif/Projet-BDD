<?php
declare(strict_types=1);

function h(?string $texte): string
{
    return htmlspecialchars((string) $texte);
}

function prix(string|float $montant): string
{
    return number_format((float) $montant, 2, ',', ' ') . ' €';
}

const AFFICHER_ICONES = true;

function icone(string $nom): string
{
    if (!AFFICHER_ICONES) {
        return '';
    }

    $traits = [
        'accueil' => '<path d="M3 11 12 3l9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
        'livre' => '<path d="M12 6c-2-1.5-5-2-9-1v14c4-1 7-.5 9 1 2-1.5 5-2 9-1V5c-4-1-7-.5-9 1z"/><path d="M12 6v14"/>',
        'panier' => '<path d="M3 4h2l2.4 11h11l2-8H6"/><circle cx="9" cy="20" r="1"/><circle cx="17" cy="20" r="1"/>',
        'liste' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1"/>',
        'plus' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'camion' => '<path d="M2 6h11v10H2zM13 10h5l3 3v3h-8"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'personne' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'sortie' => '<path d="M14 4h5v16h-5M10 8l-4 4 4 4M6 12h10"/>',
        'entree' => '<path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H8"/>',
        'loupe' => '<circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4 4"/>',
        'coeur' => '<path d="M12 20S3 14.5 3 8.8A4.8 4.8 0 0 1 12 6a4.8 4.8 0 0 1 9 2.8C21 14.500 12 20 12 20z"/>',
        'fusee' => '<path d="M12 15c6-3 8-8 8-12-4 0-9 2-12 8l-4 1 3 3 2 2 1 4 2-6z"/><circle cx="15" cy="9" r="1.5"/>',
        'etoile' => '<path d="m12 3 2.7 5.8 6.3.7-4.7 4.3 1.3 6.200L12 17l-5.6 3 1.3-6.2L3 9.500l6.300-.7z"/>',
        'loupe_police' => '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6M7 10h6"/>',
        'bulle' => '<path d="M4 5h16v11H11l-5 4v-4H4z"/>',
        'colonne' => '<path d="M3 9 12 4l9 5zM6 10v8M10 10v8M14 10v8M18 10v8M3 20h18"/>',
        'diplome' => '<path d="m2 9 10-5 10 5-10 5z"/><path d="M6 11v5c3 3 9 3 12 0v-5"/>',
    ];

    return '<svg class="icone" viewBox="0 0 24 24" aria-hidden="true">' . ($traits[$nom] ?? $traits['livre']) . '</svg>';
}

function iconeCategorie(string $categorie): string
{
    $icones = [
        'Fantasy' => 'etoile', 'Science-Fiction' => 'fusee', 'Policier' => 'loupe_police', 'Romance' => 'coeur',
        'Bande dessinée' => 'bulle', 'Classiques' => 'colonne', 'Scolaire' => 'diplome',
    ];

    return icone($icones[$categorie] ?? 'livre');
}

const AFFICHER_IMAGES = True;

function couverture(?string $image, string $titre): string
{
    $html = '<div class="couverture"><span>' . h($titre) . '</span>';
    if (AFFICHER_IMAGES && $image !== null && str_starts_with($image, 'https://')) {
        $html .= '<img src="' . h($image) . '" alt="' . h($titre) . '" onerror="this.remove()">';
    }

    return $html . '</div>';
}

function statut(?string $code): string
{
    $libelles = [
        'en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'en_preparation' => 'En préparation',
        'expediee' => 'Expédiée', 'en_transit' => 'En transit', 'livree' => 'Livrée', 'annulee' => 'Annulée',
    ];
    if ($code === null) {
        return '<span class="badge">Pas encore expédiée</span>';
    }

    return '<span class="badge ' . h($code) . '">' . h($libelles[$code] ?? $code) . '</span>';
}

function debutPage(string $titre, string $classe): void
{
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($titre) . ' · eLibrairie</title>';
    echo '<link rel="stylesheet" href="style.css?v=4"></head><body class="' . $classe . '">';
}

function marque(): string
{
    return '<a class="marque" href="' . pageAccueil() . '">' . icone('livre')
        . '<strong>eLibrairie</strong><small>Lire · Apprendre · Grandir</small></a>';
}

function entete(string $titre, string $page): void
{
    $role = $_SESSION['role'] ?? null;
    $connecte = isset($_SESSION['id_utilisateur']);

    if ($role === 'admin') {
        $liens = [
            ['admin_accueil.php', 'Tableau de bord', 'admin_accueil', 'accueil'],
            ['catalogue.php?vue=tout', 'Catalogue', 'catalogue', 'livre'],
            ['admin_produit.php', 'Ajouter un produit', 'admin_produit', 'plus'],
            ['admin_livraisons.php', 'Livraisons', 'admin_livraisons', 'camion'],
            ['admin_comptes.php', 'Comptes', 'admin_comptes', 'personne'],
            ['admin_journal.php', 'Journal', 'admin_journal', 'liste'],
        ];
    } else {
        $liens = [
            ['catalogue.php', 'Accueil', 'accueil', 'accueil'],
            ['catalogue.php?vue=tout', 'Catalogue', 'catalogue', 'livre'],
        ];
        if ($connecte) {
            $liens[] = ['panier.php', 'Mon panier', 'panier', 'panier'];
            $liens[] = ['mes_commandes.php', 'Mes commandes', 'mes_commandes', 'liste'];
        }
    }
    $liens[] = $connecte
        ? ['deconnexion.php', 'Déconnexion', '', 'sortie']
        : ['connexion.php', 'Se connecter', '', 'entree'];

    debutPage($titre, 'site');
    echo '<aside class="menu">' . marque() . '<nav>';
    foreach ($liens as [$url, $libelle, $cle, $dessin]) {
        $actif = $cle === $page ? ' class="actif"' : '';
        echo '<a href="' . $url . '"' . $actif . '>' . icone($dessin) . '<span>' . h($libelle) . '</span></a>';
    }
    echo '</nav><p class="citation">« Un bon livre est un voyage sans fin. »</p></aside>';

    echo '<main class="contenu"><header class="barre-haut">';
    echo '<form class="recherche" action="catalogue.php" method="get">' . icone('loupe');
    echo '<input type="search" name="q" maxlength="100" placeholder="Rechercher un livre, un auteur..." value="' . h($_GET['q'] ?? '') . '"></form>';

    if ($connecte) {
        $prenom = $_SESSION['prenom'] ?? 'Mon';
        $nom = $_SESSION['nom'] ?? 'compte';
        $initiales = mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
        echo '<div class="profil"><span class="rond">' . h($initiales) . '</span><span><strong>' . h("$prenom $nom") . '</strong>';
        echo '<small>' . ($role === 'admin' ? 'Administrateur' : 'Client') . '</small></span></div>';
    } else {
        echo '<a class="bouton" href="connexion.php">Se connecter</a>';
    }
    echo '</header>';
}

function pied(): void
{
    echo '</main></body></html>';
}

function enteteAuth(string $titre): void
{
    debutPage($titre, 'auth');
    echo '<section class="auth-visuel">' . marque();
    echo '<h2>Votre librairie <em>en ligne</em></h2>';
    echo '<p>Parcourez le catalogue, commandez et suivez vos livraisons.</p>';
    echo '<div class="pile">';
    foreach ([['15155833', 'Harry Potter'], ['11481354', 'Dune'], ['10708272', 'Le Petit Prince']] as [$id, $livre]) {
        echo couverture("https://covers.openlibrary.org/b/id/$id-L.jpg", $livre);
    }
    echo '</div></section><main class="auth-formulaire"><div class="boite">';
}

function piedAuth(): void
{
    echo '<p class="retour"><a href="catalogue.php">Voir le catalogue sans compte</a></p></div></main></body></html>';
}
