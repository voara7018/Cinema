# INSERER ADMIN
## générer mdp sécurisé
> php -r "echo password_hash('Admin12', PASSWORD_DEFAULT);"

## insérer dans base le nouveau admin
### Nb: 
- HASH_ICI: à remplacer par le mdp sécurisé générer 
``` sql
INSERT INTO utilisateur (
    username,
    email,
    mot_de_passe,
    id_role
)
VALUES (
    'admin',
    'admin@cinema.com',
    'HASH_ICI',
    (SELECT id_role FROM role WHERE nom_role = 'EMPLOYE')
);
```

## 

