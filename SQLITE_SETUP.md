# Configuration SQLite - CodeIgniter 4

## Configuration effectuée ✅

1. **Database.php** - Configuration changée vers SQLite3
   - Path: `WRITEPATH . 'base.sqlite'`
   - Fichier situé dans: `writable/base.sqlite`

2. **Base de données créée** - `writable/base.sqlite`
   - Table: `test` (id, nom, email, created_at)
   - 3 enregistrements d'exemple

3. **Contrôleur** - `app/Controllers/Test.php`
   - Récupère les données de la table test
   - Affiche les données via une vue

4. **Vue** - `app/Views/test_view.php`
   - Affiche les données dans un tableau HTML

5. **Route** - `/test`
   - Accédez à: `http://localhost:8080/test`

## Commandes SQLite3 utiles

### Ajouter une nouvelle donnée
```bash
sqlite3 writable/base.sqlite "INSERT INTO test (nom, email) VALUES ('Nom', 'email@example.com');"
```

### Voir toutes les données
```bash
sqlite3 writable/base.sqlite "SELECT * FROM test;"
```

### Modifier une donnée
```bash
sqlite3 writable/base.sqlite "UPDATE test SET nom='Nouveau Nom' WHERE id=1;"
```

### Supprimer une donnée
```bash
sqlite3 writable/base.sqlite "DELETE FROM test WHERE id=1;"
```

### Exporter la base en SQL
```bash
sqlite3 writable/base.sqlite ".dump" > base.sql
```

### Entrer en mode interactif
```bash
sqlite3 writable/base.sqlite
```

## Fichier base.sql

Le fichier `base.sql` contient:
- Structure de la table `test`
- Tous les INSERT des 3 enregistrements
- Peut être réimporté si nécessaire

## Test rapide

1. Démarrer le serveur CodeIgniter:
   ```bash
   php spark serve
   ```

2. Accéder à: `http://localhost:8080/test`

3. Les données de la table SQLite s'afficheront dans un tableau
