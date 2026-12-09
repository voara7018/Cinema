# INSERER ADMIN
## générer mdp sécurisé
**votre_mot_de_passe_admin:** à remplacer
> php -r "echo password_hash('votre_mot_de_passe_admin', PASSWORD_DEFAULT);"

## insérer dans base le nouveau admin
### Nb: 
**HASH_ICI:** à remplacer par le mdp sécurisé générer 
``` sql
INSERT INTO utilisateur (
    username,
    email,
    mot_de_passe,
    id_role
)
VALUES (
    'nom_admin',
    'email_admin',
    'HASH_ICI',
    (SELECT id_role FROM role WHERE nom_role = 'EMPLOYE')
);
```