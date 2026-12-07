Todo Application web pour gerer ses clients, ses produits et ses commandes.

Contexte  : Salle de cinema ( 4 salles ) -gerer les achats tickets et cadence des films, plus chiffre affaire

Rôles 
_ Visiteur : peut acheter directement des tickets en lignes.
_ Gestionnaire : responsable cadence film et salle, gerer les abonnement.

4 . Fonctionnalités attendues

Authentification : 
-> stocker un mot de passe en sécurité: hashpassword
-> difference session et jeton : les deux

Autorisation : 
-> Authentification : inserer des informations d'utilisateur / verifier les informations utilisateur dans la base si ils sont correctes et existantes. Autorisation : donné un rôle à un utilisateur déjà existant.
-> verifier les droit : dans un tableau dans la base

Navigation : 
-> adresse inexistante : erreur 404
-> route : lien vers la page

Liste :
-> Pagination les deux , serveur requete limit , client : affichage
-> AJAX

Detail : 



7 . Niveaux de réalisation
Niv 1 : 
visiteurs:
    inscription
        - champ typé : email, mdp (hashé), username
        - bouton validé 
        - traitement donnée correct ? (validation donnée) , email déjà utilisé ? 
        - insertion dans la base 
            - base : user default rôle visiteur
        - afficher les erreurs
    Connexion 
        - champ typé : email et mdp
        - bouton validé
        - traitement donné correcte ?, donnée existant ? 
        - mot de passe oublié ? 
        - verification est ce votre email ?
        - formulaire : reinistialisé mdp , jeton
        - update dans la base 
        - afficher les erreurs
gestionnaire:
    Connexion 
        - route gestionnaire
        - champ typé : email et mdp
        - bouton validé
        - traitement donné correcte ?, donnée existant ? 
        - afficher les erreurs
    Gestion client
        - liste client (visteur ou abonné )
        - detail client 
        - formulaire ajout client 
        - supprimer

Niv 2 : 
visiteurs: 
    catalogue film à l'affiche (heure / date , titre)
        -detail film (resume, salle, distribution, statut)
        - bouton reserver 
          - 
          - choisir une place
            - traitement update disponibilité place; table scéance ( id, date, heure ,id_film , salle)
            sceance_details (id, id_sceance, id_facture)
