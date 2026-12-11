# Cinéplex

## Présentation

Cinéplex est une application web de gestion de cinéma en ligne. Les clients peuvent rechercher des films, consulter les séances, réserver des places et retrouver leurs tickets et leur historique. Les administrateurs gèrent les clients, les films et la programmation des séances.

Le projet est réalisé en binôme par `voara7018` et `ManevaEli`.

**Technologies :** PHP 8+, FlightPHP, SQLite avec PDO, Composer, HTML, CSS et JavaScript.

## Accès aux espaces

- **Espace visiteurs et clients :** <http://localhost:8000/>
  > Créer un compte pour se connecter ou sinon
  - mail: `client@gmail.com`
  - mdp: `Client123`
- **Espace d’administration :** <http://localhost:8000/admin/>
  > Ouvrir `admin.md` pour se connecter ou sinon
  - mail: `admin@cinema.com`
  - mdp: `Admin12`
  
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

3. Pour créer et initialiser une nouvelle base, exécuter les commandes suivantes sur un fichier qui n’existe pas encore :

```sh
   sqlite3 cinema.sqlite < schema.sql
sqlite3 cinema.sqlite < seed.sql
```

`schema.sql` crée les tables ; `seed.sql` insère les rôles, salles, tarifs, genres et films d’exemple, mais ne crée aucun compte de démonstration. Ne relancez pas ces commandes sur une base déjà initialisée.

Ne l’exécutez pas si ces trois colonnes sont déjà présentes.

Pour une base existante, appliquer aussi la migration de vérification des adresses e-mail :

```sh
sqlite3 cinema.sqlite < migrations/2026-12-11-verification-email.sql
```

Cette migration marque les comptes déjà présents comme vérifiés, afin qu’ils gardent leur accès.
Elle ajoute aussi les structures nécessaires aux vérifications.

Appliquer ensuite la migration des inscriptions en attente :

```sh
sqlite3 cinema.sqlite < migrations/2026-12-11-inscription-en-attente.sql
```

Les informations d’inscription restent temporaires et le compte client n’est créé qu’après confirmation de l’adresse.

Après cette migration si nécessaire, appliquer les nouvelles préférences, le journal d’actions et la protection contre les doublons :

```sh
sqlite3 cinema.sqlite < migrations/preferences-journal.sql
```

Cette migration s’exécute une seule fois sur une base existante. Les nouvelles bases créées depuis `schema.sql` n’en ont pas besoin.

4. Lancer le serveur PHP intégré avec le script Composer défini dans `composer.json` :


```sh
   composer start
```
5. Lancer le projet
```sh
   php -S localhost:8000 -t public
```

## Structure du projet

- `app/config/` — configuration, initialisation de Flight et routes.
- `app/controllers/` — contrôleurs des parcours visiteurs et de l’authentification client.
- `app/controllers/admin/` — contrôleurs dédiés au tableau de bord, aux films, aux séances, aux réservations, aux clients et à la connexion admin.
- `app/models/` — accès aux données des films, réservations et utilisateurs avec PDO.
- `app/middlewares/` — middlewares de sécurité et de contrôle d’accès.
- `app/utils/` — fonctions utilitaires partagées.
- `app/views/` — vues des pages visiteurs et éléments de mise en page client.
- `app/views/admin/` — vues du tableau de bord et de gestion, séparées des pages visiteurs.
- `app/views/layouts/` — mises en page distinctes pour le site visiteur et l’administration.
- `migrations/` — évolutions SQL à appliquer une fois aux bases déjà existantes.
- `public/` — point d’entrée web et ressources statiques CSS, JavaScript et Bootstrap.
- `vendor/` — dépendances PHP installées par Composer.
- `schema.sql` — création des tables SQLite.


## mot de passe oublie comment ça marche 

1. dans la racine du projet `CINEMA_RESET_MAIL_MODE=simulated composer start`
2. Ouvre http://localhost:8000/connexion, clique sur Mot de passe oublié ?
3. `ls -lt /tmp/cineplex-reset-email-*` dans un terminale clique sur le lien exemple `/tmp/cineplex-reset-email-Rmr3R2`

## Vérification de l’adresse e-mail

Pour tester l’envoi simulé, lance le serveur comme pour la réinitialisation du mot de passe :

```sh
CINEMA_RESET_MAIL_MODE=simulated composer start
```

Après l’inscription, récupère le lien de confirmation avec :

```sh
ls -lt /tmp/cineplex-verification-email-*
```

Le lien expire après 30 minutes et ne peut être utilisé qu’une fois. Le compte client n’est créé qu’après confirmation ; pour un changement d’adresse, l’ancienne adresse reste active jusque-là.

## État des fonctions à vérifier avant le rendu

- Les tests de sécurité du niveau 3, partie 1 ne sont pas fournis dans le dépôt et restent à exécuter.
- Le test de perte de connexion doit encore être rejoué dans un navigateur avec le mode hors ligne.
- L’affichage sur téléphone et la démonstration complète doivent être validés manuellement.
- Le journal conserve les actions réalisées après l’installation de sa migration ; il ne reconstitue pas les actions antérieures.
- Le choix des notifications est enregistré dans les préférences ; aucun système d’envoi de notifications n’est actuellement connecté à ce réglage.
   