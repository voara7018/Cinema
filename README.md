# Cinéplex

## Présentation

Cinéplex est une application web de gestion de cinéma en ligne. Les clients peuvent rechercher des films, consulter les séances, réserver des places et retrouver leurs tickets et leur historique. Les administrateurs gèrent les clients et le catalogue des films.
Le projet est réalisé en binôme par `voara7018` et `ManevaEli`.

**Technologies :** PHP 8+, FlightPHP, SQLite avec PDO, Composer, HTML, CSS et JavaScript.

## Accès aux espaces

- **Espace visiteurs et clients :** <http://localhost:8000/>
- **Espace d’administration :** <http://localhost:8000/admin/>
- **Connexion administrateur :** <http://localhost:8000/admin/connexion>

Les contrôleurs et les vues d’administration sont rangés séparément dans `app/controllers/admin/` et `app/views/admin/`, avec leurs propres en-têtes et pieds de page dans `app/views/layouts/`. Les pages visiteurs restent dans leurs dossiers dédiés. Les deux espaces partagent les modèles et les services de données, mais ont des routes, contrôleurs et interfaces séparés. L’accès aux routes `/admin/` nécessite une session administrateur.

## Prérequis

- PHP 8.0 ou +, avec les extensions `PDO`, `pdo_sqlite`, `json` et `mbstring`.
- Composer.
- SQLite 3 (commande `sqlite3` pour initialiser la base depuis le terminal).

## Installation

Depuis la racine du projet :

1. Installer les dépendances PHP :

   ```sh
   composer install
   ```

2. Vérifier la configuration dans `app/config/config.php`. Si ce fichier n’existe pas, le créer depuis l’exemple :

   ```sh
   cp app/config/config_sample.php app/config/config.php
   ```

   La configuration fournie utilise `cinema.sqlite` à la racine du projet. Elle peut être modifiée dans la clé `database.file_path`.

3. La base `cinema.sqlite` est fournie dans le dépôt. Pour créer une nouvelle base vide à partir du schéma, exécuter la commande suivante sur un fichier qui n’existe pas encore :

   ```sh
   sqlite3 cinema.sqlite < schema.sql
   ```

   `schema.sql` crée les tables, mais n’insère ni rôles ni utilisateurs. Aucun fichier `seed.sql` n’est présent. Ne relancez pas cette commande sur une base déjà initialisée : le schéma ne prévoit pas la recréation des tables existantes.

4. Lancer le serveur PHP intégré avec le script Composer défini dans `composer.json` :

   ```sh
   composer start
   ```

   L’application est alors servie sur <http://localhost:8000>.

## Comptes de démonstration

Aucun compte de démonstration ni mot de passe n’est défini dans les scripts du projet. `schema.sql` ne contient que la structure de la base ; il n’y a pas de script de données initiales.

## Configuration

Le projet n’utilise pas de fichier `.env`. La configuration se trouve dans `app/config/config.php`, construit à partir de `app/config/config_sample.php`. Pour SQLite, le paramètre utilisé est `database.file_path`. Ne placez pas de secrets dans le README.

## Structure du projet

- `app/config/` — configuration, initialisation de Flight et routes.
- `app/controllers/` — contrôleurs des parcours visiteurs et de l’authentification client.
- `app/controllers/admin/` — contrôleurs dédiés au tableau de bord, aux films, aux clients et à la connexion admin.
- `app/models/` — accès aux données des films, réservations et utilisateurs avec PDO.
- `app/middlewares/` — middlewares de sécurité et de contrôle d’accès.
- `app/utils/` — fonctions utilitaires partagées.
- `app/views/` — vues des pages visiteurs et éléments de mise en page client.
- `app/views/admin/` — vues du tableau de bord et de gestion, séparées des pages visiteurs.
- `app/views/layouts/` — mises en page distinctes pour le site visiteur et l’administration.
- `public/` — point d’entrée web et ressources statiques CSS, JavaScript et Bootstrap.
- `vendor/` — dépendances PHP installées par Composer.
- `schema.sql` — création des tables SQLite.

