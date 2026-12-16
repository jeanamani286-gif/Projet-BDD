# eLibrairie

Site de vente de livres en ligne, fait avec MySQL et PHP (projet transversal).

## Lancer le projet

1. Démarrer WAMP.
2. Exécuter `sql/gestion_commandes.sql` dans phpMyAdmin.
3. Créer `web/config.local.php` à partir de `web/config.example.php`.
4. Copier le dossier `web` dans `C:\wamp64\www\gestion_commandes`.
5. Ouvrir `http://localhost/gestion_commandes/`.

## Tests

```
php tests/tests_fonctionnels.php
```

## Contenu

- `sql/` : la base de données (tables, procédures, déclencheurs, vues)
- `web/` : le site
- `tests/` : les tests automatiques
- `scripts/` : la sauvegarde quotidienne
- `docs/` : la documentation
