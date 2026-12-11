# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) |Voaraf |
| ETU 1 (numéro étudiant du membre 1) | 4244 |
| Membre 2 (user git) | ManevaEli |
| ETU 2 (numéro étudiant du membre 2) | 4106 |
| Contexte choisi (gargote, papeterie, autre) |Salle de cinema|
| Nom du projet | Cineplex |
| Adresse du dépôt Git | https://github.com/voara7018/Cinema.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

. mot_de_passe oublie ne marche pas encore

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | À faire | … |
| 2 | Vérification de l'adresse e-mail | À faire | … |
| 3 | Journal des actions sensibles | À faire | … |
| 4 | Historique des changements de statut des commandes | Terminé | 8 dec 11h |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | termine | 9dec 14h - 15h | … |
| Jeton aléatoire stocké avec une date d'expiration |  9dec 14h - 15h  | … | … |
| Lien de réinitialisation envoyé (simulé) *lire le readme | termine | 9dec 14h - 15h   | … |
| Page de saisie du nouveau mot de passe | termine |9dec 14h - 15h  | … |
| Jeton à usage unique, invalidé après emploi | termine |9dec 14h - 15h  | … |
| Message identique que le compte existe ou non | [ ] | … | … |
| Limite du nombre de demandes par adresse ou par période | [ ] | … | … |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 min
- Jeton stocké en clair ou haché, avec la raison :haché pour des raison de securité
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simuler 
- 
1. dans la racine du projet `CINEMA_RESET_MAIL_MODE=simulated composer start`
2. Ouvrez http://localhost:8000/connexion, clique sur Mot de passe oublié ?
3. `ls -lt /tmp/cineplex-reset-email-*` dans un terminale clique sur le lien exemple `/tmp/cineplex-reset-email-Rmr3R2`
   


**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

…

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11dec | 4106 |
| Lien de vérification envoyé à l'inscription | [x] | 11dec |  4106 |
| Renvoi possible du lien | [x] | 11dec | 4106 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11dec | 4106 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11 dec | 4106 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11 dec | 4106 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**
avant la verification aucun compte n'est crée, tout les inscription en attente de confirmation email sont dans inscription_en_attente, du coup tout les pages qui on besoin d'un compte ne marche pas comme la reservation par exemple.
mais il a accés au page publique
…

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [ ] | … | … |
| Connexions échouées enregistrées | [ ] | … | … |
| Suppressions (logiques et définitives) enregistrées | [ ] | … | … |
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | … |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | … |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ] | … | … |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| … | … |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 9dec | 4244|
| Enregistrement automatique à chaque changement de statut |  [x] | 9dec|  4244|
| Affichage chronologique dans le détail d'une commande | [x] | 11dec| 4106 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] |11dec | 4106 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| En attente | annulee | utilisateur, admin |
| En attente | Payee |  admin |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | … |
| Jeton de réinitialisation déjà utilisé | Refusé | … |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | … |
| Plusieurs demandes rapprochées | Limite appliquée | … |
| Accès au journal avec un compte non administrateur | Refus (403) | … |
| Changement de statut non autorisé par un utilisateur | Refus | … |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
