# Todo Application web pour gerer ses clients, ses produits et ses commandes.

**Contexte :** Salle de cinema ( 4 salles ) -gerer les achats tickets et cadence des films, plus chiffre affaire

## Rôles 
- Visiteur : peut acheter directement des tickets en lignes.
- Gestionnaire : responsable cadence film et salle, gerer les abonnement.

## Niveaux de réalisation

### Niveau 1

#### Visiteur

**Inscription**
- [ ] Champs typés : email, mot de passe et username
- [ ] Bouton de validation
- [ ] Vérifier que les données sont correctes
- [ ] Vérifier si l'email est déjà utilisé
- [ ] Insérer les informations dans la base de données
- [ ] Attribuer le rôle visiteur par défaut
- [ ] Afficher les erreurs

**Connexion**
- [ ] Champs typés : email et mot de passe
- [ ] Bouton de validation
- [ ] Vérifier que les données sont correctes
- [ ] Vérifier que l'utilisateur existe dans la base
- [ ] Vérifier le mot de passe
- [ ] Gérer la connexion avec une session et un jeton
- [ ] Afficher les erreurs

**Mot de passe oublié**
- [ ] Bouton « Mot de passe oublié »
- [ ] Demander l'adresse e-mail
- [ ] Vérifier si l'adresse existe
- [ ] Vérifier l'adresse e-mail de l'utilisateur
- [ ] Générer un jeton de réinitialisation
- [ ] Envoyer un lien de réinitialisation
- [ ] Afficher le formulaire de nouveau mot de passe
- [ ] Vérifier le jeton et sa date d'expiration
- [ ] Mettre à jour le mot de passe dans la base

#### Gestionnaire

**Connexion**
- [ ] Créer une route de connexion gestionnaire
- [ ] Champs typés : email et mot de passe
- [ ] Bouton de validation
- [ ] Vérifier que les données sont correctes
- [ ] Vérifier que l'utilisateur existe
- [ ] Vérifier que l'utilisateur possède le rôle gestionnaire
- [ ] Afficher les erreurs

**Gestion client**
- [ ] Liste des clients (visiteurs ou abonnés)
- [ ] Détail d'un client
- [ ] Formulaire d'ajout d'un client
- [ ] Modifier un client
- [ ] Supprimer un client
- [ ] Demander une confirmation avant suppression

### Niveau 2

#### Visiteur

**Catalogue des films à l'affiche**
- [ ] Afficher la liste des films
- [ ] Afficher le titre du film.
- [ ] Afficher les dates et les heures des séances.
- [ ] Rechercher un film.
- [ ] Filtrer les films.
- [ ] Afficher les détails d'un film :
  - Résumé.
  - Salle et séances disponibles.
  - Distribution.
  - Durée.
  - Statut du film.
- [ ] Bouton pour réserver.

**Réservation**
- [ ] Choisir une séance.
- [ ] Afficher les places de la salle.
- [ ] Afficher les places disponibles et occupées.
- [ ] Choisir une ou plusieurs places.
- [ ] Vérifier que les places sont toujours disponibles.
- [ ] Mettre à jour la disponibilité des places.
- [ ] Calculer le montant total.
- [ ] Confirmer la réservation.
- [ ] Enregistrer la réservation dans la base.

**Achat des tickets**
- [ ] Afficher le récapitulatif de la réservation.
- [ ] Effectuer le paiement.
- [ ] Vérifier le résultat du paiement.
- [ ] Enregistrer le paiement.
- [ ] Générer les tickets.
- [ ] Afficher ou télécharger les tickets.
- [ ] Enregistrer la facture.

#### Gestionnaire

**Gestion des films**
- [ ] Liste des films.
- [ ] Détail d'un film.
- [ ] Ajouter un film.
- [ ] Modifier un film.
- [ ] Supprimer un film.
- [ ] Gérer le statut du film.

**Gestion des salles**
- [ ] Liste des 4 salles.
- [ ] Détail d'une salle.
- [ ] Définir la capacité de chaque salle.
- [ ] Gérer les places de chaque salle.
- [ ] Modifier les informations d'une salle.

**Gestion de la cadence des films et des séances**
- [ ] Liste des séances.
- [ ] Ajouter une séance.
- [ ] Choisir un film.
- [ ] Choisir une salle.
- [ ] Définir la date et l'heure.
- [ ] Définir le prix du ticket.
- [ ] Modifier une séance.
- [ ] Supprimer une séance.
- [ ] Vérifier que deux séances ne se chevauchent pas dans une même salle.
- [ ] Vérifier la disponibilité de la salle.

**Gestion des abonnements**
- [ ] Liste des abonnements.
- [ ] Liste des clients abonnés.
- [ ] Ajouter un abonnement.
- [ ] Définir le type, le prix et la durée.
- [ ] Modifier un abonnement.
- [ ] Suspendre ou désactiver un abonnement.
- [ ] Vérifier la date d'expiration.
- [ ] Consulter l'historique des abonnements.

**Gestion des réservations et des tickets**
- [ ] Liste des réservations.
- [ ] Détail d'une réservation.
- [ ] Consulter les tickets vendus.
- [ ] Vérifier le statut d'une réservation.
- [ ] Annuler une réservation selon les règles définies.

**Chiffre d'affaires**
- [ ] Afficher le chiffre d'affaires journalier.
- [ ] Afficher le chiffre d'affaires hebdomadaire.
- [ ] Afficher le chiffre d'affaires mensuel.
- [ ] Afficher le chiffre d'affaires annuel.
- [ ] Calculer les recettes des tickets.
- [ ] Calculer les recettes des abonnements.
- [ ] Afficher le nombre de tickets vendus.
- [ ] Filtrer les résultats par période.
- [ ] Afficher les statistiques sous forme de graphiques.

### Niveau 3

#### Visiteur

**Compte et réservations**
- [ ] Consulter son profil.
- [ ] Modifier son username.
- [ ] Modifier son adresse e-mail avec confirmation.
- [ ] Modifier son mot de passe.
- [ ] Consulter ses réservations.
- [ ] Consulter et télécharger ses tickets.
- [ ] Consulter son abonnement.

#### Gestionnaire

**Historique**
- [ ] Consulter l'historique des réservations.
- [ ] Consulter l'historique des ventes.
- [ ] Consulter l'historique des abonnements.
- [ ] Consulter l'historique des modifications des séances.

**Statistiques**
- [ ] Comparer le chiffre d'affaires de plusieurs périodes.
- [ ] Comparer les recettes des films.
- [ ] Afficher le taux de remplissage des salles.
- [ ] Afficher les films les plus regardés.

## Structure de la base de données

- [ ] `user` : comptes et informations de connexion.
- [ ] `role` : rôles des utilisateurs.
- [ ] `permission` : droits disponibles.
- [ ] `role_permission` : association entre rôles et permissions.
- [ ] `client` : informations des clients.
- [ ] `film` : informations des films.
- [ ] `salle` : les 4 salles du cinéma.
- [ ] `place` : places de chaque salle.
- [ ] `seance` : date, heure, film et salle.
- [ ] `reservation` : réservations des clients.
- [ ] `reservation_detail` : places choisies pour chaque réservation.
- [ ] `ticket` : tickets générés.
- [ ] `paiement` : paiements des réservations.
- [ ] `facture` : factures des achats.
- [ ] `abonnement` : types d'abonnements.
- [ ] `client_abonnement` : abonnements souscrits par les clients.
- [ ] `password_reset` : jetons de réinitialisation du mot de passe.
- [ ] Définir les clés primaires et étrangères.
- [ ] Définir les relations entre les tables.
- [ ] Créer le script SQL.
