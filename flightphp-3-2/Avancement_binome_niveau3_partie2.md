# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Voaraf |
| ETU 1 (numéro étudiant du membre 1) | 4244 |
| Membre 2 (nom, prénom) | ManevaELi |
| ETU 2 (numéro étudiant du membre 2) | 4106 |
| Contexte choisi (gargote, papeterie, autre) | Cinéma |
| Nom du projet | CINEPLEX |
| Adresse du dépôt Git | https://github.com/voara7018/Cinema.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** La suite de tests de sécurité de la partie 1 n'est pas présente dans le dépôt et doit encore être exécutée.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 11déc |
| 2 | Alertes du tableau de bord | Terminé | 11déc |
| 3 | Préférences de l'utilisateur | Terminé | 11déc |
| 4 | Gestion de la perte de connexion | En cours |  |
| 5 | Contrôle qualité final | En cours |  |
| 6 | Jalon final du niveau 3 et démonstration | En cours |  |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11déc | 4244 |
| Restauration d'un élément | [x] | 11déc | 4244 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11déc | 4244 |
| Restauration et suppression définitive écrites dans le journal | [x] | 11déc | 4244 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11déc | 4244 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Une séance n'est restaurée que si elle est encore future, programmée et sans conflit. Restaurer un client ne restaure pas ses réservations et ne réactive pas son compte. Les éléments liés empêchent une purge définitive afin de préserver l'historique.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. La corbeille n'est pas purgée automatiquement : l'administrateur garde le temps de restaurer un élément et décide explicitement de sa suppression définitive.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11déc | 4244 |
| Alerte de commandes en retard | [x] | 11déc | 4244 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11déc | 4244 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11déc | 4244 |
| Calcul des alertes réalisé côté base de données | [x] | 11déc | 4244 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : cinq places disponibles ou moins par séance à venir.
- Critère d'une commande en retard : statut « EN_ATTENTE » depuis plus de 24 heures.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
WITH dernier_statut AS (
    SELECT id_reservation, nom_statut
    FROM (
        SELECT h.id_reservation, s.nom_statut,
               ROW_NUMBER() OVER (
                   PARTITION BY h.id_reservation
                   ORDER BY h.date_modification DESC, h.id_historique DESC
               ) AS rang
        FROM historique_statut_reservation h
        JOIN statut_reservation s ON s.id_statut = h.id_statut
    )
    WHERE rang = 1
),
dernier_statut_seance AS (
    SELECT id_seance, nom_statut
    FROM (
        SELECT h.id_seance, s.nom_statut,
               ROW_NUMBER() OVER (
                   PARTITION BY h.id_seance
                   ORDER BY h.date_modification DESC, h.id_historique DESC
               ) AS rang
        FROM historique_statut_seance h
        JOIN statut_seance s ON s.id_statut = h.id_statut
    )
    WHERE rang = 1
)
SELECT s.id_seance, f.titre,
       COUNT(DISTINCT sie.id_siege)
       - COUNT(DISTINCT CASE
           WHEN COALESCE(ds.nom_statut, 'EN_ATTENTE') <> 'ANNULEE' THEN b.id_billet
         END) AS places_disponibles
FROM seance s
JOIN film f ON f.id_film = s.id_film AND f.deleted_at IS NULL
JOIN siege sie ON sie.id_salle = s.id_salle
JOIN dernier_statut_seance ss ON ss.id_seance = s.id_seance AND ss.nom_statut = 'PROGRAMMEE'
LEFT JOIN billet b ON b.id_seance = s.id_seance
LEFT JOIN reservation r ON r.id_reservation = b.id_reservation
LEFT JOIN dernier_statut ds ON ds.id_reservation = r.id_reservation
WHERE s.deleted_at IS NULL
  AND s.date_heure_debut > datetime('now', 'localtime')
GROUP BY s.id_seance, f.titre
HAVING places_disponibles <= 5;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 11déc | 4244 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 11déc | 4244 |
| Activation et désactivation des notifications | [x] | 11déc | 4244 |
| Préférences enregistrées côté serveur | [x] | 11déc | 4244 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 11déc | 4244 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Un tableau de traductions français/anglais est conservé dans `app/utils/helpers.php`. Cette solution simple permet de traduire les libellés principaux sans ajouter de dépendance.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 11déc | 4244 |
| Saisie du formulaire conservée après l'échec | [x] | 11déc | 4244 |
| Bouton pour réessayer | [x] | 11déc | 4244 |
| Détection de l'état en ligne ou hors ligne | [x] | 11déc | 4244 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11déc | 4244 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Le test automatisé `php tests/niveau3.php` vérifie la reprise idempotente et l'absence de doublon. Le test manuel avec les outils réseau du navigateur reste à faire.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Une requête peut être enregistrée par le serveur même si sa réponse est perdue ; un nouvel envoi naïf peut alors créer une deuxième réservation. Le formulaire transmet une clé d'idempotence unique, enregistrée avec la réservation. Le serveur renvoie la réservation existante quand il reçoit de nouveau cette même clé.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** les tests de sécurité de la partie 1 et les tests manuels navigateur/téléphone restent à effectuer. Le choix « notifications activées » est persisté, mais aucun système d'envoi de notifications n'est branché. Le journal ne contient que les actions réalisées après l'installation de la migration.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étapes 1 à 4 | Copilot SDK | Mise en place de la corbeille/journal, alertes, préférences et reprise réseau | `php -l`, `php tests/niveau3.php`, `node --check`, test SQLite `schema.sql` + `seed.sql` et migration | Ajout des modèles, routes, vues, migration et protection idempotente ; vérification navigateur encore à faire |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors d'une première validation, le script de seed et le schéma ne correspondaient pas (la colonne `film.genre` n'existe pas). L'erreur SQL a permis de repérer le décalage ; la version actuelle des scripts passe maintenant sur une base SQLite vierge.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Notion du composer mailer pour simuler envoyer de couriel par email

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11déc | Non renseignée | Implémentation des étapes 1 à 4, tests automatisés et vérification des scripts SQLite | Tests sécurité partie 1, test hors ligne navigateur, revue mobile et démonstration | Validation manuelle et revue finale |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (4244) | avancement binome niveau 3 partie 2 |
| Membre 2 (4106) | avancement binome niveau 3 partie 1 |

---

## Bilan final du projet

**Points réussis :** 
- Gestion des films et des séances
- Réservation de places et suivi des commandes
- Corbeille
- Alertes
- Le journal administrateur
- L'historique des statuts et  préférences clients

**Difficultés principales du projet :** 
- Faire évoluer le schéma SQLite sans perdre les données,
- Tenir compte des liens entre les enregistrements

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** 
- Une route associe une URL et une méthode HTTP à un contrôleur. 
- Les formulaires POST envoient les données au serveur, où elles doivent être validées avant traitement. 
- Les modèles utilisent PDO et des requêtes préparées pour lire et modifier SQLite 

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** 
L'IA ne donne pas forcément les bonnes réponses mais c'est une aide pour les fonctionnalité difficile et les animations

**Points à reprendre avec l'enseignant :** 
- Validation mot de passe oublié par email(envoie du code de réinitiallisation)
- Fil Ariane généraliser
- Test de sécurité