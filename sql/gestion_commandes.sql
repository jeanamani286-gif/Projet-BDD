DROP DATABASE IF EXISTS gestion_commandes;
CREATE DATABASE gestion_commandes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_commandes;

-- Tables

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

-- Table de liaison entre commandes et produits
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

-- Procédures et fonctions

DELIMITER $$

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

CREATE PROCEDURE passerCommande(
    IN  p_id_utilisateur    INT UNSIGNED,
    IN  p_adresse_livraison VARCHAR(255),
    IN  p_lignes            JSON,
    OUT p_id_commande       INT UNSIGNED
)
BEGIN
    DECLARE v_actif     TINYINT DEFAULT NULL;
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
    -- L'insertion ci-dessous ne doit pas lire produits : le déclencheur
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

DELIMITER ;

-- Déclencheurs

DELIMITER $$

-- Quand une ligne de commande est ajoutée, on retire la quantité du stock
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

DELIMITER ;

DELIMITER $$

-- Quand une commande passe en "annulee", on remet les quantités en stock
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

DELIMITER ;

-- Curseur : liste les produits actifs d'une catégorie, ligne par ligne
DELIMITER $$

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

DELIMITER ;

-- Rôles et droits (MySQL 8+)
-- Les rôles et les comptes sont créés au niveau du serveur,
-- donc on les supprime d'abord pour pouvoir relancer le script.
DROP USER IF EXISTS 'admin_shop'@'localhost';
DROP USER IF EXISTS 'client_shop'@'localhost';
DROP ROLE IF EXISTS role_admin, role_client;

CREATE ROLE role_admin, role_client;

-- Admin : gère le catalogue, les commandes et le stock
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.categories TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.utilisateurs TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.produits TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.commandes TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.details_commandes TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.paiements TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON gestion_commandes.livraisons TO role_admin;

-- L'admin ne doit pas effacer l'historique du stock : pas de DELETE
GRANT SELECT, INSERT, UPDATE ON gestion_commandes.mouvements_stock TO role_admin;

GRANT EXECUTE ON gestion_commandes.* TO role_admin;

-- Client : lit le catalogue et utilise les procédures de commande
GRANT SELECT ON gestion_commandes.categories TO role_client;
GRANT SELECT ON gestion_commandes.produits TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.passerCommande TO role_client;
GRANT EXECUTE ON PROCEDURE gestion_commandes.afficherProduitsCategorie TO role_client;
GRANT EXECUTE ON FUNCTION gestion_commandes.totalCommande TO role_client;

-- Comptes de connexion (changer les mots de passe avant utilisation)
CREATE USER 'admin_shop'@'localhost' IDENTIFIED BY 'CHANGE_MOI_ADMIN';
CREATE USER 'client_shop'@'localhost' IDENTIFIED BY 'CHANGE_MOI_CLIENT';

GRANT role_admin TO 'admin_shop'@'localhost';
GRANT role_client TO 'client_shop'@'localhost';
SET DEFAULT ROLE ALL TO 'admin_shop'@'localhost', 'client_shop'@'localhost';

-- Sécurité : vues pour cacher les informations sensibles

-- Catalogue visible par les clients : seulement les livres actifs
CREATE OR REPLACE VIEW v_catalogue AS
SELECT p.id_produit, p.isbn, p.titre, p.auteur, p.editeur,
       p.prix, p.stock, p.image, c.nom AS categorie
  FROM produits p
  JOIN categories c ON c.id_categorie = p.id_categorie
 WHERE p.actif = 1;

-- Liste des utilisateurs sans le mot de passe, l'email, le téléphone ni l'adresse
CREATE OR REPLACE VIEW v_utilisateurs_public AS
SELECT id_utilisateur, nom, prenom, role, actif, date_inscription
  FROM utilisateurs;

-- Le client passe par la vue catalogue au lieu de la table produits
REVOKE SELECT ON gestion_commandes.produits FROM role_client;
GRANT SELECT ON gestion_commandes.v_catalogue TO role_client;

-- Export CSV des lignes de commandes sur une période
-- Le fichier est écrit sur le serveur MySQL, dans un dossier autorisé
-- par secure_file_priv.
DELIMITER $$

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

DELIMITER ;

-- Compte utilisé par le script de sauvegarde (lecture seule)
DROP USER IF EXISTS 'backup_shop'@'localhost';
CREATE USER 'backup_shop'@'localhost' IDENTIFIED BY 'CHANGE_MOI_BACKUP';
GRANT SELECT, SHOW VIEW, TRIGGER, EVENT, LOCK TABLES ON gestion_commandes.* TO 'backup_shop'@'localhost';

-- Connexion : renvoie le compte correspondant à un email.
-- Le client n'a pas accès à la table utilisateurs, il passe par cette procédure.
DELIMITER $$

CREATE PROCEDURE verifierConnexion(IN p_email VARCHAR(255))
BEGIN
    SELECT id_utilisateur, mot_de_passe, role, actif
      FROM utilisateurs
     WHERE email = p_email;
END$$

DELIMITER ;

GRANT EXECUTE ON PROCEDURE gestion_commandes.verifierConnexion TO role_client;

-- Inscription d'un client. Le rôle est toujours "client" :
-- on ne peut pas créer un administrateur depuis le site.
DELIMITER $$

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

DELIMITER ;

GRANT EXECUTE ON PROCEDURE gestion_commandes.creerCompte TO role_client;

-- Liste les commandes d'un client, avec le suivi de livraison s'il existe
DELIMITER $$

CREATE PROCEDURE mesCommandes(IN p_id_utilisateur INT UNSIGNED)
BEGIN
    SELECT c.id_commande, c.date_commande, c.statut, c.montant_total,
           l.statut AS statut_livraison, l.transporteur, l.numero_suivi
      FROM commandes c
      LEFT JOIN livraisons l ON l.id_commande = c.id_commande
     WHERE c.id_utilisateur = p_id_utilisateur
     ORDER BY c.date_commande DESC;
END$$

DELIMITER ;

GRANT EXECUTE ON PROCEDURE gestion_commandes.mesCommandes TO role_client;

-- Enregistre ou met à jour la livraison d'une commande (un seul suivi par commande).
-- Le statut de la commande suit celui de la livraison.
DELIMITER $$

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

DELIMITER ;

GRANT EXECUTE ON PROCEDURE gestion_commandes.enregistrerLivraison TO role_admin;
