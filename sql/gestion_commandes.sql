-- Base de données du projet gestion_commandes (MySQL 8+)
--
-- Attention : ce script supprime la base gestion_commandes et les comptes
-- MySQL qu'il crée, puis les recrée. Ne pas le lancer sur une base
-- qui contient des données à garder.
-- Les mots de passe des comptes (CHANGE_MOI_...) sont provisoires :
-- il faut les changer avant d'utiliser l'application.

DROP DATABASE IF EXISTS gestion_commandes;
CREATE DATABASE gestion_commandes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_commandes;

-- 1. Tables

CREATE TABLE categories (
    id_categorie INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom          VARCHAR(100) NOT NULL,
    description  TEXT,
    PRIMARY KEY (id_categorie),
    UNIQUE KEY uq_categories_nom (nom)
) ENGINE = InnoDB;

CREATE TABLE utilisateurs (
    id_utilisateur   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom              VARCHAR(100) NOT NULL,
    prenom           VARCHAR(100) NOT NULL,
    email            VARCHAR(255) NOT NULL,
    mot_de_passe     VARCHAR(255) NOT NULL,
    telephone        VARCHAR(20),
    adresse          VARCHAR(255),
    role             ENUM('client', 'admin') NOT NULL DEFAULT 'client',
    actif            TINYINT(1) NOT NULL DEFAULT 1,
    date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_utilisateur),
    UNIQUE KEY uq_utilisateurs_email (email)
) ENGINE = InnoDB;

CREATE TABLE produits (
    id_produit   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_categorie INT UNSIGNED NOT NULL,
    isbn         VARCHAR(13)   NOT NULL,
    titre        VARCHAR(255)  NOT NULL,
    auteur       VARCHAR(150)  NOT NULL,
    editeur      VARCHAR(150),
    description  TEXT,
    prix         DECIMAL(10,2) NOT NULL,
    stock        INT NOT NULL CHECK (stock >= 0),
    image        VARCHAR(255),
    actif        TINYINT(1) NOT NULL DEFAULT 1,
    date_ajout   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_produit),
    UNIQUE KEY uq_produits_isbn (isbn),
    CONSTRAINT fk_produits_categorie
        FOREIGN KEY (id_categorie) REFERENCES categories (id_categorie)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB;

CREATE TABLE commandes (
    id_commande       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_utilisateur    INT UNSIGNED NOT NULL,
    date_commande     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut            ENUM('en_attente', 'confirmee', 'expediee', 'livree', 'annulee')
                      NOT NULL DEFAULT 'en_attente',
    montant_total     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    adresse_livraison VARCHAR(255) NOT NULL,
    PRIMARY KEY (id_commande),
    CONSTRAINT fk_commandes_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs (id_utilisateur)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB;

-- Lignes d'une commande (lien entre commandes et produits)
CREATE TABLE details_commandes (
    id_detail     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_commande   INT UNSIGNED NOT NULL,
    id_produit    INT UNSIGNED NOT NULL,
    quantite      INT NOT NULL CHECK (quantite > 0),
    prix_unitaire DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id_detail),
    UNIQUE KEY uq_details_commande_produit (id_commande, id_produit),
    CONSTRAINT fk_details_commande
        FOREIGN KEY (id_commande) REFERENCES commandes (id_commande)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_details_produit
        FOREIGN KEY (id_produit) REFERENCES produits (id_produit)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB;

CREATE TABLE mouvements_stock (
    id_mouvement   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_produit     INT UNSIGNED NOT NULL,
    ancien_stock   INT NOT NULL,
    nouveau_stock  INT NOT NULL,
    motif          VARCHAR(100),
    date_mouvement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_mouvement),
    CONSTRAINT fk_mouvements_produit
        FOREIGN KEY (id_produit) REFERENCES produits (id_produit)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB;

CREATE TABLE paiements (
    id_paiement   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_commande   INT UNSIGNED NOT NULL,
    montant       DECIMAL(10,2) NOT NULL,
    methode       ENUM('carte', 'paypal', 'virement') NOT NULL,
    statut        ENUM('en_attente', 'valide', 'refuse', 'rembourse')
                  NOT NULL DEFAULT 'en_attente',
    date_paiement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_paiement),
    UNIQUE KEY uq_paiements_commande (id_commande),
    CONSTRAINT fk_paiements_commande
        FOREIGN KEY (id_commande) REFERENCES commandes (id_commande)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB;

CREATE TABLE livraisons (
    id_livraison    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_commande     INT UNSIGNED NOT NULL,
    transporteur    VARCHAR(100),
    numero_suivi    VARCHAR(100),
    statut          ENUM('en_preparation', 'expediee', 'en_transit', 'livree')
                    NOT NULL DEFAULT 'en_preparation',
    date_expedition DATETIME,
    date_livraison  DATETIME,
    PRIMARY KEY (id_livraison),
    UNIQUE KEY uq_livraisons_commande (id_commande),
    CONSTRAINT fk_livraisons_commande
        FOREIGN KEY (id_commande) REFERENCES commandes (id_commande)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB;

-- Demandes de mot de passe oublié (on ne garde que l'empreinte du jeton)
CREATE TABLE reinitialisations (
    jeton_hash     CHAR(64) NOT NULL,
    id_utilisateur INT UNSIGNED NOT NULL,
    expire_le      DATETIME NOT NULL,
    PRIMARY KEY (jeton_hash),
    CONSTRAINT fk_reinit_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs (id_utilisateur)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB;

-- Historique des changements de prix (rempli par un déclencheur)
CREATE TABLE historique_prix (
    id_historique   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_produit      INT UNSIGNED NOT NULL,
    ancien_prix     DECIMAL(10,2) NOT NULL,
    nouveau_prix    DECIMAL(10,2) NOT NULL,
    date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_historique),
    CONSTRAINT fk_historique_produit
        FOREIGN KEY (id_produit) REFERENCES produits (id_produit)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB;

-- Panier : les livres réservés par un client (le stock est retiré à l'ajout)
CREATE TABLE panier (
    id_panier      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_utilisateur INT UNSIGNED NOT NULL,
    id_produit     INT UNSIGNED NOT NULL,
    quantite       INT NOT NULL CHECK (quantite > 0),
    date_ajout     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_panier),
    UNIQUE KEY uq_panier_utilisateur_produit (id_utilisateur, id_produit),
    CONSTRAINT fk_panier_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs (id_utilisateur)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_panier_produit
        FOREIGN KEY (id_produit) REFERENCES produits (id_produit)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB;

-- Historique des statuts d'une commande (rempli par des déclencheurs)
CREATE TABLE historique_statuts (
    id_historique   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_commande     INT UNSIGNED NOT NULL,
    ancien_statut   VARCHAR(20) NULL,
    nouveau_statut  VARCHAR(20) NOT NULL,
    date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_historique),
    CONSTRAINT fk_historique_statuts_commande
        FOREIGN KEY (id_commande) REFERENCES commandes (id_commande)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB;

-- Catégories de départ
INSERT INTO categories (nom, description) VALUES
    ('Roman', 'Romans de tous genres'),
    ('Manga', 'Mangas et séries japonaises'),
    ('Fantasy', 'Univers imaginaires, magie et héros'),
    ('Science-Fiction', 'Futurs, technologies et voyages dans l''espace'),
    ('Policier', 'Enquêtes, suspense et thrillers'),
    ('Romance', 'Histoires d''amour'),
    ('Jeunesse', 'Livres pour enfants et adolescents'),
    ('Bande dessinée', 'Albums et BD'),
    ('Classiques', 'Grands textes de la littérature'),
    ('Scolaire', 'Manuels et ouvrages pour l''école et les études')
ON DUPLICATE KEY UPDATE nom = nom;

-- 2. Fonctions et procédures

DELIMITER $$

-- Montant total d'une commande
CREATE FUNCTION totalCommande(p_id_commande INT UNSIGNED)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(10,2);

    SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
      INTO v_total
      FROM details_commandes
     WHERE id_commande = p_id_commande;

    RETURN v_total;
END$$

-- Ajoute un livre au catalogue
CREATE PROCEDURE ajouterProduit(
    IN  p_id_categorie INT UNSIGNED,
    IN  p_isbn         VARCHAR(13),
    IN  p_titre        VARCHAR(255),
    IN  p_auteur       VARCHAR(150),
    IN  p_editeur      VARCHAR(150),
    IN  p_description  TEXT,
    IN  p_prix         DECIMAL(10,2),
    IN  p_stock        INT,
    IN  p_image        VARCHAR(255),
    OUT p_id_produit   INT UNSIGNED
)
BEGIN
    DECLARE v_nb_categories INT DEFAULT 0;

    IF p_prix IS NULL OR p_prix <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Le prix doit être strictement positif';
    END IF;

    IF p_stock IS NULL OR p_stock < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Le stock ne peut pas être négatif';
    END IF;

    SELECT COUNT(*) INTO v_nb_categories
      FROM categories
     WHERE id_categorie = p_id_categorie;

    IF v_nb_categories = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Catégorie inconnue';
    END IF;

    START TRANSACTION;

    INSERT INTO produits
        (id_categorie, isbn, titre, auteur, editeur, description, prix, stock, image)
    VALUES
        (p_id_categorie, p_isbn, p_titre, p_auteur, p_editeur, p_description, p_prix, p_stock, p_image);

    SET p_id_produit = LAST_INSERT_ID();

    -- On garde une trace du stock initial
    IF p_stock > 0 THEN
        INSERT INTO mouvements_stock (id_produit, ancien_stock, nouveau_stock, motif)
        VALUES (p_id_produit, 0, p_stock, 'Ajout initial du produit');
    END IF;

    COMMIT;
END$$

-- Crée une commande avec ses lignes.
-- p_lignes est un JSON du type : '[{"id_produit": 1, "quantite": 2}]'
CREATE PROCEDURE passerCommande(
    IN  p_id_utilisateur    INT UNSIGNED,
    IN  p_adresse_livraison VARCHAR(255),
    IN  p_lignes            JSON,
    OUT p_id_commande       INT UNSIGNED
)
BEGIN
    DECLARE v_actif      TINYINT DEFAULT NULL;
    DECLARE v_nb_erreurs INT DEFAULT 0;

    -- En cas d'erreur, on annule tout
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        DROP TEMPORARY TABLE IF EXISTS tmp_lignes;
        RESIGNAL;
    END;

    SELECT actif INTO v_actif
      FROM utilisateurs
     WHERE id_utilisateur = p_id_utilisateur;

    IF v_actif IS NULL OR v_actif = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Utilisateur inconnu ou inactif';
    END IF;

    -- On lit le JSON dans une table temporaire.
    -- Si un produit revient deux fois, on additionne les quantités.
    DROP TEMPORARY TABLE IF EXISTS tmp_lignes;
    CREATE TEMPORARY TABLE tmp_lignes (
        id_produit INT UNSIGNED NOT NULL,
        quantite   INT NOT NULL,
        prix       DECIMAL(10,2)
    );

    INSERT INTO tmp_lignes (id_produit, quantite)
    SELECT jt.id_produit, SUM(jt.quantite)
      FROM JSON_TABLE(
               p_lignes,
               '$[*]' COLUMNS (
                   id_produit INT UNSIGNED PATH '$.id_produit',
                   quantite   INT          PATH '$.quantite'
               )
           ) AS jt
     WHERE jt.id_produit IS NOT NULL
     GROUP BY jt.id_produit;

    START TRANSACTION;

    -- On verrouille les produits pour que deux commandes en même temps
    -- ne prennent pas le même stock
    SELECT p.id_produit
      FROM produits p
      JOIN tmp_lignes t ON t.id_produit = p.id_produit
       FOR UPDATE;

    -- Produit inexistant, inactif, quantité nulle ou stock insuffisant
    SELECT COUNT(*) INTO v_nb_erreurs
      FROM tmp_lignes t
      LEFT JOIN produits p ON p.id_produit = t.id_produit
     WHERE p.id_produit IS NULL
        OR p.actif = 0
        OR t.quantite <= 0
        OR p.stock < t.quantite;

    IF v_nb_erreurs > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Commande invalide : produit, quantité ou stock incorrect';
    END IF;

    INSERT INTO commandes (id_utilisateur, adresse_livraison, montant_total)
    VALUES (p_id_utilisateur, p_adresse_livraison, 0);

    SET p_id_commande = LAST_INSERT_ID();

    -- On recopie le prix dans la table temporaire.
    -- L'insertion suivante ne doit pas lire produits : le déclencheur
    -- modifie produits pendant l'insertion (erreur 1442 sinon).
    UPDATE tmp_lignes t
      JOIN produits p ON p.id_produit = t.id_produit
       SET t.prix = p.prix;

    INSERT INTO details_commandes (id_commande, id_produit, quantite, prix_unitaire)
    SELECT p_id_commande, t.id_produit, t.quantite, t.prix
      FROM tmp_lignes t;

    UPDATE commandes
       SET montant_total = totalCommande(p_id_commande)
     WHERE id_commande = p_id_commande;

    COMMIT;

    DROP TEMPORARY TABLE IF EXISTS tmp_lignes;
END$$

-- Liste les produits actifs d'une catégorie avec un curseur
CREATE PROCEDURE afficherProduitsCategorie(IN p_id_categorie INT UNSIGNED)
BEGIN
    DECLARE v_fin        INT DEFAULT 0;
    DECLARE v_rang       INT DEFAULT 0;
    DECLARE v_id_produit INT UNSIGNED;
    DECLARE v_titre      VARCHAR(255);
    DECLARE v_auteur     VARCHAR(150);
    DECLARE v_prix       DECIMAL(10,2);
    DECLARE v_stock      INT;

    DECLARE cur_produits CURSOR FOR
        SELECT id_produit, titre, auteur, prix, stock
          FROM produits
         WHERE id_categorie = p_id_categorie
           AND actif = 1
         ORDER BY titre;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_fin = 1;

    IF NOT EXISTS (SELECT 1 FROM categories WHERE id_categorie = p_id_categorie) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Catégorie inconnue';
    END IF;

    DROP TEMPORARY TABLE IF EXISTS tmp_affichage;
    CREATE TEMPORARY TABLE tmp_affichage (
        rang       INT,
        id_produit INT UNSIGNED,
        libelle    VARCHAR(500),
        stock      INT
    );

    OPEN cur_produits;

    boucle: LOOP
        FETCH cur_produits INTO v_id_produit, v_titre, v_auteur, v_prix, v_stock;

        IF v_fin = 1 THEN
            LEAVE boucle;
        END IF;

        SET v_rang = v_rang + 1;

        INSERT INTO tmp_affichage (rang, id_produit, libelle, stock)
        VALUES (v_rang, v_id_produit,
                CONCAT(v_titre, ' - ', v_auteur, ' (', FORMAT(v_prix, 2), ' €)'),
                v_stock);
    END LOOP boucle;

    CLOSE cur_produits;

    SELECT rang, id_produit, libelle, stock
      FROM tmp_affichage
     ORDER BY rang;

    DROP TEMPORARY TABLE IF EXISTS tmp_affichage;
END$$

-- Inscription : le rôle est toujours "client", on ne peut pas créer un admin depuis le site
CREATE PROCEDURE creerCompte(
    IN  p_nom          VARCHAR(100),
    IN  p_prenom       VARCHAR(100),
    IN  p_email        VARCHAR(255),
    IN  p_mot_de_passe VARCHAR(255),
    IN  p_telephone    VARCHAR(20),
    IN  p_adresse      VARCHAR(255),
    OUT p_id_utilisateur INT UNSIGNED
)
BEGIN
    IF p_nom IS NULL OR p_nom = '' OR p_prenom IS NULL OR p_prenom = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Le nom et le prénom sont obligatoires';
    END IF;

    IF EXISTS (SELECT 1 FROM utilisateurs WHERE email = p_email) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cet email est déjà utilisé';
    END IF;

    INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone, adresse)
    VALUES (p_nom, p_prenom, p_email, p_mot_de_passe, p_telephone, p_adresse);

    SET p_id_utilisateur = LAST_INSERT_ID();
END$$

-- Création d'un compte avec le rôle choisi. Réservée aux administrateurs :
-- le client n'a pas le droit d'exécuter cette procédure.
CREATE PROCEDURE creerCompteAdmin(
    IN  p_nom          VARCHAR(100),
    IN  p_prenom       VARCHAR(100),
    IN  p_email        VARCHAR(255),
    IN  p_mot_de_passe VARCHAR(255),
    IN  p_telephone    VARCHAR(20),
    IN  p_adresse      VARCHAR(255),
    IN  p_role         VARCHAR(10),
    OUT p_id_utilisateur INT UNSIGNED
)
BEGIN
    IF p_role NOT IN ('client', 'admin') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rôle inconnu';
    END IF;

    IF p_nom IS NULL OR p_nom = '' OR p_prenom IS NULL OR p_prenom = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Le nom et le prénom sont obligatoires';
    END IF;

    IF EXISTS (SELECT 1 FROM utilisateurs WHERE email = p_email) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cet email est déjà utilisé';
    END IF;

    INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone, adresse, role)
    VALUES (p_nom, p_prenom, p_email, p_mot_de_passe, p_telephone, p_adresse, p_role);

    SET p_id_utilisateur = LAST_INSERT_ID();
END$$

-- Connexion : renvoie le compte correspondant à un email
-- (le client n'a pas accès à la table utilisateurs, il passe par ici)
CREATE PROCEDURE verifierConnexion(IN p_email VARCHAR(255))
BEGIN
    SELECT id_utilisateur, nom, prenom, mot_de_passe, role, actif
      FROM utilisateurs
     WHERE email = p_email;
END$$

-- Mot de passe oublié : enregistre un jeton valable 30 minutes
CREATE PROCEDURE demanderReinitialisation(
    IN  p_email      VARCHAR(255),
    IN  p_jeton_hash CHAR(64),
    OUT p_trouve     TINYINT
)
BEGIN
    DECLARE v_id INT UNSIGNED DEFAULT NULL;

    SELECT id_utilisateur INTO v_id
      FROM utilisateurs
     WHERE email = p_email AND actif = 1;

    SET p_trouve = 0;

    IF v_id IS NOT NULL THEN
        DELETE FROM reinitialisations WHERE id_utilisateur = v_id;

        INSERT INTO reinitialisations (jeton_hash, id_utilisateur, expire_le)
        VALUES (p_jeton_hash, v_id, NOW() + INTERVAL 30 MINUTE);

        SET p_trouve = 1;
    END IF;
END$$

-- Change le mot de passe si le jeton est encore valable (il ne sert qu'une fois)
CREATE PROCEDURE reinitialiserMotDePasse(
    IN p_jeton_hash   CHAR(64),
    IN p_mot_de_passe VARCHAR(255)
)
BEGIN
    DECLARE v_id INT UNSIGNED DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT id_utilisateur INTO v_id
      FROM reinitialisations
     WHERE jeton_hash = p_jeton_hash AND expire_le > NOW()
       FOR UPDATE;

    IF v_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lien invalide ou expiré';
    END IF;

    UPDATE utilisateurs SET mot_de_passe = p_mot_de_passe WHERE id_utilisateur = v_id;
    DELETE FROM reinitialisations WHERE id_utilisateur = v_id;

    COMMIT;
END$$

-- Paiement simulé : aucune donnée de carte n'est enregistrée dans la base
CREATE PROCEDURE enregistrerPaiement(
    IN p_id_commande    INT UNSIGNED,
    IN p_id_utilisateur INT UNSIGNED
)
BEGIN
    DECLARE v_montant DECIMAL(10,2) DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT montant_total INTO v_montant
      FROM commandes
     WHERE id_commande = p_id_commande
       AND id_utilisateur = p_id_utilisateur
       AND statut = 'en_attente'
       FOR UPDATE;

    IF v_montant IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Commande introuvable ou déjà payée';
    END IF;

    INSERT INTO paiements (id_commande, montant, methode, statut)
    VALUES (p_id_commande, v_montant, 'carte', 'valide');

    UPDATE commandes SET statut = 'confirmee' WHERE id_commande = p_id_commande;

    COMMIT;
END$$

-- Désactive ou réactive un compte. Un administrateur ne peut pas changer son propre compte.
CREATE PROCEDURE definirActivation(
    IN p_id_cible    INT UNSIGNED,
    IN p_id_admin    INT UNSIGNED,
    IN p_actif       TINYINT
)
BEGIN
    IF p_id_cible = p_id_admin THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Vous ne pouvez pas modifier votre propre compte';
    END IF;

    UPDATE utilisateurs SET actif = p_actif WHERE id_utilisateur = p_id_cible;

    IF ROW_COUNT() = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Compte introuvable';
    END IF;

    IF p_actif = 0 THEN
        DELETE FROM reinitialisations WHERE id_utilisateur = p_id_cible;
    END IF;
END$$

-- Supprime un compte sans commandes. Un compte avec des commandes doit être désactivé.
CREATE PROCEDURE supprimerCompte(
    IN p_id_cible INT UNSIGNED,
    IN p_id_admin INT UNSIGNED
)
BEGIN
    DECLARE v_nb_commandes INT DEFAULT 0;

    IF p_id_cible = p_id_admin THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Vous ne pouvez pas supprimer votre propre compte';
    END IF;

    SELECT COUNT(*) INTO v_nb_commandes
      FROM commandes
     WHERE id_utilisateur = p_id_cible;

    IF v_nb_commandes > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ce compte a des commandes : désactivez-le plutôt';
    END IF;

    DELETE FROM panier WHERE id_utilisateur = p_id_cible;
    DELETE FROM utilisateurs WHERE id_utilisateur = p_id_cible;

    IF ROW_COUNT() = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Compte introuvable';
    END IF;
END$$

-- Change le prix d'un livre (le déclencheur garde l'ancien prix dans l'historique)
CREATE PROCEDURE changerPrix(IN p_id_produit INT UNSIGNED, IN p_prix DECIMAL(10,2))
BEGIN
    IF p_prix IS NULL OR p_prix <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Le prix doit être strictement positif';
    END IF;

    UPDATE produits SET prix = p_prix WHERE id_produit = p_id_produit;

    IF ROW_COUNT() = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Livre introuvable ou prix inchangé';
    END IF;
END$$

-- Annule une commande : le déclencheur remet les quantités en stock
CREATE PROCEDURE annulerCommande(IN p_id_commande INT UNSIGNED)
BEGIN
    DECLARE v_statut VARCHAR(20) DEFAULT NULL;

    SELECT statut INTO v_statut FROM commandes WHERE id_commande = p_id_commande;

    IF v_statut IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Commande introuvable';
    END IF;

    IF v_statut IN ('livree', 'annulee') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cette commande ne peut plus être annulée';
    END IF;

    UPDATE commandes SET statut = 'annulee' WHERE id_commande = p_id_commande;
END$$

-- Le client annule sa propre commande, tant qu'elle n'est pas expédiée.
-- Le stock est remis par le déclencheur ; un paiement déjà fait passe à « rembourse ».
CREATE PROCEDURE annulerMaCommande(IN p_id_commande INT UNSIGNED, IN p_id_utilisateur INT UNSIGNED)
BEGIN
    DECLARE v_statut VARCHAR(20) DEFAULT NULL;

    SELECT statut INTO v_statut
      FROM commandes
     WHERE id_commande = p_id_commande AND id_utilisateur = p_id_utilisateur
       FOR UPDATE;

    IF v_statut IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Commande introuvable';
    END IF;

    IF v_statut NOT IN ('en_attente', 'confirmee') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cette commande ne peut plus être annulée';
    END IF;

    UPDATE commandes SET statut = 'annulee' WHERE id_commande = p_id_commande;

    UPDATE paiements SET statut = 'rembourse'
     WHERE id_commande = p_id_commande AND statut = 'valide';
END$$

-- Ajoute un livre au panier et retire le stock correspondant
CREATE PROCEDURE ajouterAuPanier(IN p_id_utilisateur INT UNSIGNED, IN p_id_produit INT UNSIGNED, IN p_quantite INT)
BEGIN
    DECLARE v_stock INT DEFAULT NULL;
    DECLARE v_actif TINYINT DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_quantite IS NULL OR p_quantite <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Quantité invalide';
    END IF;

    START TRANSACTION;

    SELECT stock, actif INTO v_stock, v_actif
      FROM produits
     WHERE id_produit = p_id_produit
       FOR UPDATE;

    IF v_stock IS NULL OR v_actif = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Livre introuvable ou indisponible';
    END IF;

    IF v_stock < p_quantite THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stock insuffisant';
    END IF;

    UPDATE produits SET stock = stock - p_quantite WHERE id_produit = p_id_produit;

    INSERT INTO panier (id_utilisateur, id_produit, quantite)
    VALUES (p_id_utilisateur, p_id_produit, p_quantite) AS nouveau
    ON DUPLICATE KEY UPDATE quantite = panier.quantite + nouveau.quantite;

    COMMIT;
END$$

-- Change la quantité d'un livre du panier ; 0 retire le livre (le stock revient)
CREATE PROCEDURE modifierPanier(IN p_id_utilisateur INT UNSIGNED, IN p_id_produit INT UNSIGNED, IN p_quantite INT)
BEGIN
    DECLARE v_actuelle INT DEFAULT NULL;
    DECLARE v_stock INT DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT quantite INTO v_actuelle
      FROM panier
     WHERE id_utilisateur = p_id_utilisateur AND id_produit = p_id_produit
       FOR UPDATE;

    IF v_actuelle IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ce livre n\'est pas dans votre panier';
    END IF;

    IF p_quantite = 0 THEN
        DELETE FROM panier
         WHERE id_utilisateur = p_id_utilisateur AND id_produit = p_id_produit;
    ELSE
        SELECT stock INTO v_stock FROM produits WHERE id_produit = p_id_produit FOR UPDATE;

        IF p_quantite - v_actuelle > v_stock THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Stock insuffisant';
        END IF;

        UPDATE produits SET stock = stock - (p_quantite - v_actuelle) WHERE id_produit = p_id_produit;

        UPDATE panier SET quantite = p_quantite
         WHERE id_utilisateur = p_id_utilisateur AND id_produit = p_id_produit;
    END IF;

    COMMIT;
END$$

-- Retire un livre du panier : le déclencheur remet le stock
CREATE PROCEDURE retirerDuPanier(IN p_id_utilisateur INT UNSIGNED, IN p_id_produit INT UNSIGNED)
BEGIN
    DELETE FROM panier
     WHERE id_utilisateur = p_id_utilisateur AND id_produit = p_id_produit;
END$$

-- Contenu du panier d'un client
CREATE PROCEDURE lirePanier(IN p_id_utilisateur INT UNSIGNED)
BEGIN
    SELECT p.id_produit, p.titre, p.auteur, p.prix, p.stock, p.image,
           c.quantite, c.quantite * p.prix AS sous_total
      FROM panier c
      JOIN produits p ON p.id_produit = c.id_produit
     WHERE c.id_utilisateur = p_id_utilisateur
     ORDER BY p.titre;
END$$

-- Transforme le panier en commande. Le stock est rendu par la suppression du panier,
-- puis retiré de nouveau par le déclencheur des lignes de commande : le stock reste identique.
CREATE PROCEDURE validerPanier(IN p_id_utilisateur INT UNSIGNED, IN p_adresse VARCHAR(255), OUT p_id_commande INT UNSIGNED)
BEGIN
    DECLARE v_nb INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        DROP TEMPORARY TABLE IF EXISTS tmp_panier_valide;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT COUNT(*) INTO v_nb FROM panier WHERE id_utilisateur = p_id_utilisateur;

    IF v_nb = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Votre panier est vide';
    END IF;

    DROP TEMPORARY TABLE IF EXISTS tmp_panier_valide;
    CREATE TEMPORARY TABLE tmp_panier_valide AS
        SELECT c.id_produit, c.quantite, p.prix
          FROM panier c
          JOIN produits p ON p.id_produit = c.id_produit
         WHERE c.id_utilisateur = p_id_utilisateur;

    DELETE FROM panier WHERE id_utilisateur = p_id_utilisateur;

    INSERT INTO commandes (id_utilisateur, adresse_livraison, montant_total)
    VALUES (p_id_utilisateur, p_adresse, 0);
    SET p_id_commande = LAST_INSERT_ID();

    INSERT INTO details_commandes (id_commande, id_produit, quantite, prix_unitaire)
    SELECT p_id_commande, id_produit, quantite, prix FROM tmp_panier_valide;

    UPDATE commandes SET montant_total = totalCommande(p_id_commande) WHERE id_commande = p_id_commande;

    DROP TEMPORARY TABLE IF EXISTS tmp_panier_valide;

    COMMIT;
END$$

-- Libère les paniers plus vieux que 1 minute sans paiement (le déclencheur remet le stock)
CREATE PROCEDURE nettoyerPaniersExpires()
BEGIN
    DELETE FROM panier WHERE date_ajout < NOW() - INTERVAL 1 MINUTE;
END$$

-- Exécute le nettoyage chaque minute
CREATE EVENT evt_nettoyer_paniers
ON SCHEDULE EVERY 1 MINUTE
DO CALL nettoyerPaniersExpires()$$

-- Démonstration uniquement : fait vieillir le panier d'un livre de 3 heures
-- pour pouvoir montrer l'expiration sans attendre.
CREATE PROCEDURE vieillirPanierDemo(IN p_id_utilisateur INT UNSIGNED, IN p_id_produit INT UNSIGNED)
BEGIN
    UPDATE panier SET date_ajout = NOW() - INTERVAL 3 HOUR
     WHERE id_utilisateur = p_id_utilisateur AND id_produit = p_id_produit;
END$$

-- Liste les commandes d'un client, avec sa livraison si elle existe
CREATE PROCEDURE mesCommandes(IN p_id_utilisateur INT UNSIGNED)
BEGIN
    SELECT c.id_commande, c.date_commande, c.statut, c.montant_total,
           l.statut AS statut_livraison, l.transporteur, l.numero_suivi
      FROM commandes c
      LEFT JOIN livraisons l ON l.id_commande = c.id_commande
     WHERE c.id_utilisateur = p_id_utilisateur
     ORDER BY c.date_commande DESC;
END$$

-- Crée ou met à jour la livraison d'une commande (un seul suivi par commande).
-- Le statut de la commande suit celui de la livraison.
CREATE PROCEDURE enregistrerLivraison(
    IN p_id_commande  INT UNSIGNED,
    IN p_transporteur VARCHAR(100),
    IN p_numero_suivi VARCHAR(100),
    IN p_statut       VARCHAR(20)
)
BEGIN
    DECLARE v_nb_commandes INT DEFAULT 0;

    IF p_statut NOT IN ('en_preparation', 'expediee', 'en_transit', 'livree') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Statut de livraison inconnu';
    END IF;

    SELECT COUNT(*) INTO v_nb_commandes
      FROM commandes
     WHERE id_commande = p_id_commande
       AND statut <> 'annulee';

    IF v_nb_commandes = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Commande introuvable ou annulée';
    END IF;

    START TRANSACTION;

    INSERT INTO livraisons (id_commande, transporteur, numero_suivi, statut, date_expedition, date_livraison)
    VALUES (p_id_commande, p_transporteur, p_numero_suivi, p_statut,
            IF(p_statut IN ('expediee', 'en_transit', 'livree'), NOW(), NULL),
            IF(p_statut = 'livree', NOW(), NULL)) AS nouveau
    ON DUPLICATE KEY UPDATE
        transporteur    = nouveau.transporteur,
        numero_suivi    = nouveau.numero_suivi,
        statut          = nouveau.statut,
        date_expedition = COALESCE(livraisons.date_expedition, nouveau.date_expedition),
        date_livraison  = COALESCE(livraisons.date_livraison, nouveau.date_livraison);

    IF p_statut = 'livree' THEN
        UPDATE commandes SET statut = 'livree' WHERE id_commande = p_id_commande;
    ELSEIF p_statut IN ('expediee', 'en_transit') THEN
        UPDATE commandes SET statut = 'expediee' WHERE id_commande = p_id_commande;
    END IF;

    COMMIT;
END$$

-- Curseur : liste les livres actifs dont le stock est au seuil ou en dessous
CREATE PROCEDURE alerteStockFaible(IN p_seuil INT)
BEGIN
    DECLARE v_fin INT DEFAULT 0;
    DECLARE v_titre VARCHAR(255);
    DECLARE v_stock INT;

    DECLARE cur_alertes CURSOR FOR
        SELECT titre, stock
          FROM produits
         WHERE actif = 1 AND stock <= p_seuil
         ORDER BY stock, titre;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_fin = 1;

    DROP TEMPORARY TABLE IF EXISTS tmp_alerte;
    CREATE TEMPORARY TABLE tmp_alerte (
        titre  VARCHAR(255),
        stock  INT,
        niveau VARCHAR(20)
    );

    OPEN cur_alertes;

    boucle: LOOP
        FETCH cur_alertes INTO v_titre, v_stock;

        IF v_fin = 1 THEN
            LEAVE boucle;
        END IF;

        INSERT INTO tmp_alerte (titre, stock, niveau)
        VALUES (v_titre, v_stock, IF(v_stock = 0, 'Rupture', 'Stock faible'));
    END LOOP boucle;

    CLOSE cur_alertes;

    SELECT titre, stock, niveau FROM tmp_alerte;

    DROP TEMPORARY TABLE IF EXISTS tmp_alerte;
END$$

-- Export CSV des lignes de commandes sur une période.
-- Le fichier est écrit sur le serveur MySQL, dans un dossier autorisé
-- par secure_file_priv.
CREATE PROCEDURE exporterDetailsCommandes(
    IN p_date_debut DATETIME,
    IN p_date_fin   DATETIME,
    IN p_chemin     VARCHAR(255)
)
BEGIN
    IF p_date_debut > p_date_fin THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La date de début est après la date de fin';
    END IF;

    DROP TEMPORARY TABLE IF EXISTS tmp_export_csv;
    CREATE TEMPORARY TABLE tmp_export_csv (
        id_ligne      INT AUTO_INCREMENT PRIMARY KEY,
        id_commande   VARCHAR(20),
        id_produit    VARCHAR(20),
        titre         VARCHAR(255),
        quantite      VARCHAR(20),
        prix_unitaire VARCHAR(20),
        sous_total    VARCHAR(20)
    );

    -- Ligne d'en-tête du CSV
    INSERT INTO tmp_export_csv (id_commande, id_produit, titre, quantite, prix_unitaire, sous_total)
    VALUES ('id_commande', 'id_produit', 'titre', 'quantite', 'prix_unitaire', 'sous_total');

    INSERT INTO tmp_export_csv (id_commande, id_produit, titre, quantite, prix_unitaire, sous_total)
    SELECT CAST(d.id_commande AS CHAR),
           CAST(d.id_produit AS CHAR),
           p.titre,
           CAST(d.quantite AS CHAR),
           CAST(d.prix_unitaire AS CHAR),
           CAST(d.quantite * d.prix_unitaire AS CHAR)
      FROM details_commandes d
      JOIN commandes c ON c.id_commande = d.id_commande
      JOIN produits p ON p.id_produit = d.id_produit
     WHERE c.date_commande BETWEEN p_date_debut AND p_date_fin
     ORDER BY d.id_commande, d.id_produit;

    -- INTO OUTFILE n'accepte pas une variable : on construit la requête
    -- et on met le chemin entre guillemets avec QUOTE()
    SET @sql_export = CONCAT(
        'SELECT id_commande, id_produit, titre, quantite, prix_unitaire, sous_total ',
        'FROM tmp_export_csv ORDER BY id_ligne ',
        'INTO OUTFILE ', QUOTE(p_chemin),
        ' FIELDS TERMINATED BY '','' ENCLOSED BY ''"'' LINES TERMINATED BY ''\\n'''
    );

    PREPARE stmt_export FROM @sql_export;
    EXECUTE stmt_export;
    DEALLOCATE PREPARE stmt_export;

    DROP TEMPORARY TABLE IF EXISTS tmp_export_csv;
END$$

-- 3. Déclencheurs

-- Quand une ligne de commande est ajoutée : on retire la quantité du stock
-- et on garde une trace dans mouvements_stock
CREATE TRIGGER trg_details_stock_apres_insert
AFTER INSERT ON details_commandes
FOR EACH ROW
BEGIN
    DECLARE v_ancien_stock INT;

    SELECT stock INTO v_ancien_stock
      FROM produits
     WHERE id_produit = NEW.id_produit;

    UPDATE produits
       SET stock = stock - NEW.quantite
     WHERE id_produit = NEW.id_produit;

    INSERT INTO mouvements_stock (id_produit, ancien_stock, nouveau_stock, motif)
    VALUES (NEW.id_produit, v_ancien_stock, v_ancien_stock - NEW.quantite,
            CONCAT('Commande n°', NEW.id_commande));
END$$

-- Quand une commande passe en "annulee" : on remet les quantités en stock
-- et on garde une trace de chaque produit concerné
CREATE TRIGGER trg_commandes_stock_apres_annulation
AFTER UPDATE ON commandes
FOR EACH ROW
BEGIN
    IF NEW.statut = 'annulee' AND OLD.statut <> 'annulee' THEN
        INSERT INTO mouvements_stock (id_produit, ancien_stock, nouveau_stock, motif)
        SELECT p.id_produit, p.stock, p.stock + d.quantite,
               CONCAT('Annulation commande n°', NEW.id_commande)
          FROM details_commandes d
          JOIN produits p ON p.id_produit = d.id_produit
         WHERE d.id_commande = NEW.id_commande;

        UPDATE produits p
          JOIN details_commandes d ON d.id_produit = p.id_produit
           SET p.stock = p.stock + d.quantite
         WHERE d.id_commande = NEW.id_commande;
    END IF;
END$$

-- Quand le prix d'un livre change, on garde l'ancien et le nouveau prix
CREATE TRIGGER trg_produits_historique_prix
AFTER UPDATE ON produits
FOR EACH ROW
BEGIN
    IF NEW.prix <> OLD.prix THEN
        INSERT INTO historique_prix (id_produit, ancien_prix, nouveau_prix)
        VALUES (NEW.id_produit, OLD.prix, NEW.prix);
    END IF;
END$$

-- Quand une ligne du panier est retirée (retrait, modification, expiration ou validation),
-- le stock réservé revient
CREATE TRIGGER trg_panier_liberation_stock
AFTER DELETE ON panier
FOR EACH ROW
BEGIN
    UPDATE produits SET stock = stock + OLD.quantite WHERE id_produit = OLD.id_produit;
END$$

-- Une commande créée : on note son premier statut
CREATE TRIGGER trg_commandes_historique_creation
AFTER INSERT ON commandes
FOR EACH ROW
BEGIN
    INSERT INTO historique_statuts (id_commande, ancien_statut, nouveau_statut)
    VALUES (NEW.id_commande, NULL, NEW.statut);
END$$

-- Chaque changement de statut est gardé, quel que soit le code qui le fait
CREATE TRIGGER trg_commandes_historique_statut
AFTER UPDATE ON commandes
FOR EACH ROW
BEGIN
    IF NEW.statut <> OLD.statut THEN
        INSERT INTO historique_statuts (id_commande, ancien_statut, nouveau_statut)
        VALUES (NEW.id_commande, OLD.statut, NEW.statut);
    END IF;
END$$

DELIMITER ;

-- 4. Vues

-- Catalogue visible par les clients : seulement les livres actifs
CREATE OR REPLACE VIEW v_catalogue AS
SELECT p.id_produit, p.isbn, p.titre, p.auteur, p.editeur,
       p.prix, p.stock, p.image, c.nom AS categorie
  FROM produits p
  JOIN categories c ON c.id_categorie = p.id_categorie
 WHERE p.actif = 1;

-- Utilisateurs sans mot de passe, email, téléphone ni adresse
CREATE OR REPLACE VIEW v_utilisateurs_public AS
SELECT id_utilisateur, nom, prenom, role, actif, date_inscription
  FROM utilisateurs;

-- 5. Comptes, rôles et droits

DROP USER IF EXISTS 'admin_shop'@'localhost';
DROP USER IF EXISTS 'client_shop'@'localhost';
DROP USER IF EXISTS 'backup_shop'@'localhost';
DROP ROLE IF EXISTS role_admin, role_client;

CREATE ROLE role_admin, role_client;

-- Admin : gère le catalogue, les commandes et les livraisons
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.categories TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.utilisateurs TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.produits TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.commandes TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.details_commandes TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.paiements TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.livraisons TO role_admin;

-- L'admin ne doit pas effacer l'historique du stock : pas de DELETE
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.mouvements_stock TO role_admin;
-- Puis on lui retire DELETE : l'historique du stock ne peut pas être effacé
REVOKE DELETE ON gestion_commandes.mouvements_stock FROM role_admin;
GRANT SELECT ON gestion_commandes.historique_prix TO role_admin;
GRANT SELECT ON gestion_commandes.panier TO role_admin;
GRANT SELECT ON gestion_commandes.historique_statuts TO role_admin;

-- Toutes les procédures et la fonction
GRANT EXECUTE ON gestion_commandes.* TO role_admin;

-- Client : lit le catalogue (par la vue) et utilise les procédures de commande
GRANT SELECT ON gestion_commandes.categories TO role_client;
GRANT SELECT ON gestion_commandes.v_catalogue TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.passerCommande TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.afficherProduitsCategorie TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.verifierConnexion TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.creerCompte TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.mesCommandes TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.annulerMaCommande TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.ajouterAuPanier TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.modifierPanier TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.retirerDuPanier TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.lirePanier TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.validerPanier TO role_client;
GRANT EXECUTE ON FUNCTION gestion_commandes.totalCommande TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.enregistrerPaiement TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.demanderReinitialisation TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.reinitialiserMotDePasse TO role_client;

-- Comptes de connexion (changer les mots de passe avant utilisation)
CREATE USER 'admin_shop'@'localhost' IDENTIFIED BY 'CHANGE_MOI_ADMIN';
CREATE USER 'client_shop'@'localhost' IDENTIFIED BY 'CHANGE_MOI_CLIENT';
CREATE USER 'backup_shop'@'localhost' IDENTIFIED BY 'CHANGE_MOI_BACKUP';

GRANT role_admin TO 'admin_shop'@'localhost';
GRANT role_client TO 'client_shop'@'localhost';
SET DEFAULT ROLE ALL TO 'admin_shop'@'localhost', 'client_shop'@'localhost';

-- Compte de sauvegarde : lecture seule, utilisé par scripts/sauvegarde.ps1
GRANT SELECT, SHOW VIEW, TRIGGER, EVENT, LOCK TABLES ON gestion_commandes.* TO 'backup_shop'@'localhost';

-- Livres de démonstration (ISBN fictifs) : trois par catégorie
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Roman'), '9782000000001', 'Le Rouge et le Noir', 'Stendhal', NULL, NULL, 8.50, 12, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Roman'), '9782000000002', 'Madame Bovary', 'Gustave Flaubert', NULL, NULL, 7.90, 9, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Roman'), '9782000000003', 'Les Misérables', 'Victor Hugo', NULL, NULL, 14.00, 5, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Manga'), '9782000000004', 'One Piece, tome 1', 'Eiichiro Oda', NULL, NULL, 7.20, 15, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Manga'), '9782000000005', 'Naruto, tome 1', 'Masashi Kishimoto', NULL, NULL, 7.20, 10, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Manga'), '9782000000006', 'Death Note, tome 1', 'Tsugumi Ohba', NULL, NULL, 7.50, 8, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Fantasy'), '9782000000007', 'Le Seigneur des anneaux', 'J.R.R. Tolkien', NULL, NULL, 22.00, 6, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Fantasy'), '9782000000008', 'Le Hobbit', 'J.R.R. Tolkien', NULL, NULL, 9.90, 11, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Fantasy'), '9782000000009', 'Le Trône de fer, tome 1', 'George R.R. Martin', NULL, NULL, 10.50, 4, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Science-Fiction'), '9782000000010', 'Fondation', 'Isaac Asimov', NULL, NULL, 9.00, 7, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Science-Fiction'), '9782000000011', 'Le Meilleur des mondes', 'Aldous Huxley', NULL, NULL, 8.00, 10, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Science-Fiction'), '9782000000012', 'Ubik', 'Philip K. Dick', NULL, NULL, 8.90, 3, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Policier'), '9782000000013', 'Ils étaient dix', 'Agatha Christie', NULL, NULL, 7.80, 9, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Policier'), '9782000000014', 'Le Chien des Baskerville', 'Arthur Conan Doyle', NULL, NULL, 6.50, 12, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Policier'), '9782000000015', 'Millénium, tome 1', 'Stieg Larsson', NULL, NULL, 9.90, 5, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Romance'), '9782000000016', 'Orgueil et Préjugés', 'Jane Austen', NULL, NULL, 6.90, 10, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Romance'), '9782000000017', 'Les Hauts de Hurlevent', 'Emily Brontë', NULL, NULL, 7.40, 6, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Romance'), '9782000000018', 'Autant en emporte le vent', 'Margaret Mitchell', NULL, NULL, 12.00, 4, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Jeunesse'), '9782000000019', 'Matilda', 'Roald Dahl', NULL, NULL, 7.50, 8, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Jeunesse'), '9782000000020', 'Charlie et la chocolaterie', 'Roald Dahl', NULL, NULL, 7.50, 6, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Jeunesse'), '9782000000021', 'Le Club des cinq, tome 1', 'Enid Blyton', NULL, NULL, 6.00, 9, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Bande dessinée'), '9782000000022', 'Astérix le Gaulois', 'René Goscinny et Albert Uderzo', NULL, NULL, 9.50, 14, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Bande dessinée'), '9782000000023', 'Tintin, Le Lotus bleu', 'Hergé', NULL, NULL, 11.00, 6, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Bande dessinée'), '9782000000024', 'Blake et Mortimer, Le Secret de l''Espadon', 'Edgar P. Jacobs', NULL, NULL, 12.50, 4, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Classiques'), '9782000000025', 'Candide', 'Voltaire', NULL, NULL, 4.50, 12, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Classiques'), '9782000000026', 'Germinal', 'Émile Zola', NULL, NULL, 8.90, 5, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Classiques'), '9782000000027', 'Le Comte de Monte-Cristo', 'Alexandre Dumas', NULL, NULL, 16.00, 3, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Scolaire'), '9782000000028', 'Les Fleurs du mal', 'Charles Baudelaire', NULL, NULL, 5.90, 20, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Scolaire'), '9782000000029', 'La conjugaison pour tous', 'Bescherelle', NULL, NULL, 14.50, 10, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Scolaire'), '9782000000030', 'Antigone', 'Jean Anouilh', NULL, NULL, 19.90, 7, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Science-Fiction'), '9780000000001', 'Dune', 'Frank Herbert', NULL, NULL, 12.90, 8, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Fantasy'), '9780000000002', 'Harry Potter', 'J.K. Rowling', NULL, NULL, 9.50, 5, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Jeunesse'), '9780000000003', 'Le Petit Prince', 'Antoine de Saint-Exupéry', NULL, NULL, 7.00, 6, NULL, @p);
CALL ajouterProduit((SELECT id_categorie FROM categories WHERE nom = 'Science-Fiction'), '9780000000004', '1984', 'George Orwell', NULL, NULL, 8.40, 3, NULL, @p);

-- Couvertures (images affichées depuis Open Library)
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/11481354-L.jpg' WHERE isbn = '9780000000001';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/15155833-L.jpg' WHERE isbn = '9780000000002';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/10708272-L.jpg' WHERE isbn = '9780000000003';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/isbn/9780141036144-L.jpg' WHERE isbn = '9780000000004';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/8231413-L.jpg' WHERE isbn = '9782000000001';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/12993424-L.jpg' WHERE isbn = '9782000000002';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/14832159-L.jpg' WHERE isbn = '9782000000003';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/1020563-L.jpg' WHERE isbn = '9782000000004';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/1020779-L.jpg' WHERE isbn = '9782000000005';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/1041608-L.jpg' WHERE isbn = '9782000000006';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/14637500-L.jpg' WHERE isbn = '9782000000007';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/14627509-L.jpg' WHERE isbn = '9782000000008';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/7397050-L.jpg' WHERE isbn = '9782000000009';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/14612610-L.jpg' WHERE isbn = '9782000000010';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/9382676-L.jpg' WHERE isbn = '9782000000011';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/5018327-L.jpg' WHERE isbn = '9782000000012';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/10581983-L.jpg' WHERE isbn = '9782000000013';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/8063264-L.jpg' WHERE isbn = '9782000000014';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/10779429-L.jpg' WHERE isbn = '9782000000015';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/15092533-L.jpg' WHERE isbn = '9782000000016';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/12818862-L.jpg' WHERE isbn = '9782000000017';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/12504470-L.jpg' WHERE isbn = '9782000000018';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/12889769-L.jpg' WHERE isbn = '9782000000019';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/12459564-L.jpg' WHERE isbn = '9782000000020';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/14570937-L.jpg' WHERE isbn = '9782000000021';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/962725-L.jpg' WHERE isbn = '9782000000022';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/755245-L.jpg' WHERE isbn = '9782000000023';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/2183410-L.jpg' WHERE isbn = '9782000000024';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/15553688-L.jpg' WHERE isbn = '9782000000025';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/2132140-L.jpg' WHERE isbn = '9782000000026';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/15456851-L.jpg' WHERE isbn = '9782000000027';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/15156491-L.jpg' WHERE isbn = '9782000000028';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/15593003-L.jpg' WHERE isbn = '9782000000029';
UPDATE produits SET image = 'https://covers.openlibrary.org/b/id/116843-L.jpg' WHERE isbn = '9782000000030';
