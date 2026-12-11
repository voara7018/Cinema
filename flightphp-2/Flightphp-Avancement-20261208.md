# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Voaraf |
| ETU 1 (numéro étudiant du membre 1) | 4244 |
| Membre 2 (user git) | ManevaEli |
| ETU 2 (numéro étudiant du membre 2) | 4106 |
| Contexte choisi (gargote, papeterie, autre) | Cinéma |
| Nom du projet | CINEPLEX |
| Adresse du dépôt Git | https://github.com/voara7018/Cinema.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 8 déc-10h |
| 2 | Commandes et lignes de commande | En cours | 8 déc-10h |
| 3 | Tri, recherche et filtres | Terminé | 8 déc-11h30 |
| 4 | Formulaires complets | À faire | … |
| 5 | Suppression logique et suppression définitive | Terminé | 9 déc |
| 6 | Tableau de bord | À faire | … |
| 7 | Profil et paramètres | À faire | … |
| 8 | Navigation et retours à l'utilisateur | À faire | … |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 8déc | 4106 |
| Liste des produits avec leur catégorie | [x] | 8déc | 4106 |
| Détail d'un produit | [x] | 8déc | 4106 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 8déc | 4106 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 8déc | 4106 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**


`film = produit`
`genre = categorie`

Film et le genre sont rattaché à un tableau associttion `film_genre` ainsi un film peut avoir plusieur genre et sera plus flexible lors du filtre par genre. 
Les tarifs de billet sont defini par les tranche d'âge ex: moins 11 ans = 20 000ar, ...
La disponnibilité est calculer par le nombre de siege dans table `siege` et deduit lors de la reservation, les places redevient disponnible après annulation de la reservation


---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 8déc | 4244 |
| Création d'une commande avec plusieurs lignes | [x] | 8déc | 4244 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 8déc | 4244 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 8déc | 4244 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [ ] | … | … |
| Liste et détail d'une commande avec le client et les lignes | [x] | 8déc | 4244 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 8déc | 4244 |
| Annulation d'une commande par le gestionnaire | [x] | 8déc | 4244 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Une réservation correspond à une commande et chaque billet à une ligne. Le total est recalculé en additionnant les prix unitaires enregistrés sur les billets. Le prix est copié au moment de la réservation afin qu'une modification ultérieure du tarif ne change pas les anciens tickets.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Le code vérifie que le détail et le ticket appartiennent à l'identifiant du client connecté. Aucun test runtime avec deux comptes n’a été exécuté ; la vérification croisée reste à faire.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 8déc | 4106-4244 |
| Recherche textuelle avec délai de déclenchement | [x] | 8déc | 4106-4244 |
| Filtres (statut, date, catégorie) | [x] | 8déc | 4106-4244 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 8déc | 4106-4244 |
| Message clair quand aucun résultat ne correspond | [x] | 8déc | 4106-4244 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire admin envoie recherche, statut, dates et catégorie dans l’URL par GET. Le contrôleur valide les paramètres, puis les passe au modèle. Le modèle construit les conditions SQL préparées et applique le tri côté serveur.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Non exécuté, aucun volume ni temps de réponse mesuré.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur (hors mots de passe et fichier d’affiche, à re-sélectionner)
- [x] Protection contre le double envoi (bouton désactivé pendant l’envoi des formulaires POST)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation des formulaires principaux listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription client | Nom 3–100 caractères ; e-mail valide, max. 150 caractères et unique ; mot de passe 8–72 caractères ; téléphone facultatif | |
| Connexion client / admin | E-mail valide, max. 150 caractères ; compte actif, rôle attendu et mot de passe correct | |
| Ajout / modification client | Nom 3–100 caractères ; e-mail valide, max. 150 caractères et unique ; téléphone facultatif ; mot de passe provisoire 8–72 caractères à la création | |
| Ajout / modification film | Titre obligatoire (max. 200) ; réalisateur max. 150 ; durée entière positive ; dates valides et expiration après sortie ; genres existants ; affiche image autorisée de 5 Mo max. | |
| Ajout / modification séance | Film et salle existants ; date valide dans le futur ; film disponible à cette date ; aucun chevauchement dans la salle ; séances ayant des billets non modifiables | |
| Réservation | Quantités entières positives ou nulles ; au moins un billet ; nombre de sièges égal au nombre de billets ; sièges uniques et encore disponibles ; capacité respectée | |

Les mots de passe ne sont jamais réaffichés après une erreur. Les valeurs d’un fichier envoyé ne peuvent pas être restaurées par le navigateur et doivent être choisies à nouveau.

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 8déc | 4106 |
| Commandes du jour | [x] | 9déc | 4244 |
| Chiffre d'affaires | [x] | 9déc | 4244 |
| Commandes en attente | [x] | 9déc | 4244 |
| Choix de la période | [x] | 9déc | 4244 |
| Graphique d'évolution adapté à la donnée | [x] | 9déc | 4244 |
| Totaux identiques à ceux des listes | [x] | 9déc | 4244 |

**Type de graphique choisi et justification :** …
Diagramme en barres: parce que une courbe pourrait montrer la continuité entre deux jours qui n'existe pas, et ferait disparaître les jours sans vente

**Requête SQL principale du tableau de bord (à coller) :**

```sql
WITH derniers_statuts AS (
    SELECT id_reservation, nom_statut
    FROM (
        SELECT h.id_reservation,
               sr.nom_statut,
               ROW_NUMBER() OVER (
                   PARTITION BY h.id_reservation
                   ORDER BY h.date_modification DESC, h.id_historique DESC
               ) AS rang
        FROM historique_statut_reservation h
        INNER JOIN statut_reservation sr ON sr.id_statut = h.id_statut
    )
    WHERE rang = 1
)
SELECT date(r.date_reservation) AS jour,
       COUNT(DISTINCT r.id_reservation) AS commandes,
       COALESCE(SUM(t.prix), 0) AS chiffre_affaires
FROM reservation r
LEFT JOIN derniers_statuts ds ON ds.id_reservation = r.id_reservation
LEFT JOIN billet b ON b.id_reservation = r.id_reservation
LEFT JOIN tarif t ON t.id_tarif = b.id_tarif
WHERE date(r.date_reservation) BETWEEN :debut AND :fin
  AND COALESCE(ds.nom_statut, 'EN_ATTENTE') <> 'ANNULEE'
GROUP BY jour
ORDER BY jour;
```

---

## Étape 7 : Profil et paramètres

- [X] Modification du nom et de l'e-mail
- [X] Changement de mot de passe avec saisie de l'ancien
- [X] Aucun champ « rôle » accepté dans une requête de profil
- [X] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** …

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Inscription : après une erreur de téléphone, les valeurs et le message près du champ restent affichés après actualisation et après le bouton « retour ». Le mot de passe n'est pas conservé.

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [X] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | connexion et inscription, gestion clients, CRUD films, tableau de bord, css, factures, filtre film  |
| Membre 2 (ETU 2) | CRUD réservation, filtre côté admin, mot de passe oublié, fil ariane, css, paramétres comptes, pagination  |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** 
