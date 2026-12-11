<?php
declare(strict_types=1);

use app\models\JournalActionModel;
use app\models\FilmModel;
use app\models\PreferenceUtilisateurModel;
use app\models\ReservationModel;
use app\models\SeanceModel;
use app\models\StatistiqueModel;
use app\models\UtilisateurModel;

require __DIR__ . '/../app/models/JournalActionModel.php';
require __DIR__ . '/../app/models/FilmModel.php';
require __DIR__ . '/../app/models/PreferenceUtilisateurModel.php';
require __DIR__ . '/../app/models/ReservationModel.php';
require __DIR__ . '/../app/models/SeanceModel.php';
require __DIR__ . '/../app/models/StatistiqueModel.php';
require __DIR__ . '/../app/models/UtilisateurModel.php';

function verifier(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents(__DIR__ . '/../schema.sql'));
$db->exec("INSERT INTO role (nom_role) VALUES ('CLIENT'), ('ADMIN')");
$db->exec("INSERT INTO statut_seance (nom_statut) VALUES ('PROGRAMMEE'), ('ANNULEE')");
$db->exec("INSERT INTO statut_reservation (nom_statut) VALUES ('EN_ATTENTE'), ('ANNULEE')");
$db->exec("INSERT INTO categorie_age (nom_categorie, age_min) VALUES ('ADULTE', 18)");
$db->exec('INSERT INTO tarif (id_categorie, prix) VALUES (1, 100)');

$roleClient = (int) $db->query("SELECT id_role FROM role WHERE nom_role = 'CLIENT'")->fetchColumn();
$utilisateur = $db->prepare(
    'INSERT INTO utilisateur (username, email, mot_de_passe, id_role) VALUES (?, ?, ?, ?)'
);
$utilisateur->execute(['Test client', 'test@example.test', 'hash', $roleClient]);
$idUtilisateur = (int) $db->lastInsertId();

$preferences = new PreferenceUtilisateurModel($db);
$preferences->enregistrer($idUtilisateur, 'en', false);
$preferenceRelue = $preferences->trouver($idUtilisateur);
verifier($preferenceRelue['langue'] === 'en', 'La langue doit être persistée.');
verifier($preferenceRelue['notifications'] === false, 'Le choix des notifications doit être persisté.');

$journal = new JournalActionModel($db);
$journal->enregistrer($idUtilisateur, 'test', 'compte', $idUtilisateur);
verifier(count($journal->lister()) === 1, 'Le journal doit retourner les actions enregistrées.');

$db->exec("INSERT INTO salle (nom_salle) VALUES ('Salle test')");
$idSalle = (int) $db->lastInsertId();
$db->prepare('INSERT INTO siege (id_salle, numero_rangee, numero_siege) VALUES (?, ?, ?)')->execute([
    $idSalle,
    'A',
    1,
]);
$idSiege = (int) $db->lastInsertId();
$db->prepare(
    'INSERT INTO film (titre, duree, date_sortie) VALUES (?, ?, date(\'now\'))'
)->execute(['Film test', 90]);
$idFilm = (int) $db->lastInsertId();
$db->prepare(
    'INSERT INTO seance (id_film, id_salle, date_heure_debut) VALUES (?, ?, datetime(\'now\', \'+2 days\'))'
)->execute([$idFilm, $idSalle]);
$idSeance = (int) $db->lastInsertId();
$idStatutSeance = (int) $db->query(
    "SELECT id_statut FROM statut_seance WHERE nom_statut = 'PROGRAMMEE'"
)->fetchColumn();
$db->prepare(
    'INSERT INTO historique_statut_seance (id_seance, id_statut) VALUES (?, ?)'
)->execute([$idSeance, $idStatutSeance]);

$idCategorie = (int) $db->query('SELECT id_categorie FROM categorie_age ORDER BY id_categorie LIMIT 1')
    ->fetchColumn();
$reservationModel = new ReservationModel($db);
$cle = str_repeat('a', 32);
$idReservation = $reservationModel->creerReservation(
    $idUtilisateur,
    $idSeance,
    [$idCategorie => 1],
    [$idSiege],
    $cle
);
$idReservationRejouee = $reservationModel->creerReservation(
    $idUtilisateur,
    $idSeance,
    [],
    [],
    $cle
);
verifier($idReservation === $idReservationRejouee, 'Un nouvel essai doit retrouver la réservation existante.');
$nombreReservations = (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
verifier($nombreReservations === 1, 'Un nouvel essai ne doit pas créer de doublon.');
$detail = $reservationModel->trouverDetailAdmin($idReservation);
verifier(is_array($detail) && count($detail['historique']) === 1, 'Le détail doit retourner l’historique des statuts.');

$seances = new SeanceModel($db);
verifier(count($seances->listerPlacesBassesPourAdministration()) === 1, 'Le filtre admin doit retourner les séances avec peu de places.');

$filmModel = new FilmModel($db);
$filmModel->creer(['titre' => 'Film corbeille', 'duree' => 80]);
$filmCorbeilleId = (int) $db->lastInsertId();
$filmModel->supprimer($filmCorbeilleId);
verifier(count($filmModel->listerSupprimes()) === 1, 'Un film supprimé doit apparaître dans la corbeille.');
verifier($filmModel->restaurer($filmCorbeilleId), 'Un film supprimé doit pouvoir être restauré.');
$filmModel->supprimer($filmCorbeilleId);
$filmModel->supprimerDefinitivement($filmCorbeilleId);

$filmPourSeance = $db->prepare('INSERT INTO film (titre, duree) VALUES (?, ?)');
$filmPourSeance->execute(['Film séance corbeille', 80]);
$idFilmPourSeance = (int) $db->lastInsertId();
$db->prepare(
    'INSERT INTO seance (id_film, id_salle, date_heure_debut) VALUES (?, ?, datetime(\'now\', \'+3 days\'))'
)->execute([$idFilmPourSeance, $idSalle]);
$idSeanceCorbeille = (int) $db->lastInsertId();
$db->prepare(
    'INSERT INTO historique_statut_seance (id_seance, id_statut) VALUES (?, ?)'
)->execute([$idSeanceCorbeille, $idStatutSeance]);
$seances->supprimer($idSeanceCorbeille);
verifier(count($seances->listerSupprimees()) === 1, 'Une séance supprimée doit apparaître dans la corbeille.');
$seances->restaurer($idSeanceCorbeille);
$seances->supprimer($idSeanceCorbeille);
$seances->supprimerDefinitivement($idSeanceCorbeille);

$autreUtilisateur = $db->prepare(
    'INSERT INTO utilisateur (username, email, mot_de_passe, id_role) VALUES (?, ?, ?, ?)'
);
$autreUtilisateur->execute(['Client corbeille', 'corbeille@example.test', 'hash', $roleClient]);
$idClientCorbeille = (int) $db->lastInsertId();
$utilisateurs = new UtilisateurModel($db);
verifier($utilisateurs->supprimerLogiquementClient($idClientCorbeille), 'Un client doit pouvoir être déplacé dans la corbeille.');
verifier($utilisateurs->restaurerClient($idClientCorbeille), 'Un client doit pouvoir être restauré.');
$utilisateurs->supprimerLogiquementClient($idClientCorbeille);
$utilisateurs->supprimerDefinitivementClient($idClientCorbeille);

$db->prepare(
    'INSERT INTO reservation (reference, id_utilisateur, date_reservation) VALUES (?, ?, ?)'
)->execute(['RES-RETARD', $idUtilisateur, date('Y-m-d H:i:s', time() - 90000)]);
$idReservationRetard = (int) $db->lastInsertId();
$idStatutAttente = (int) $db->query(
    "SELECT id_statut FROM statut_reservation WHERE nom_statut = 'EN_ATTENTE'"
)->fetchColumn();
$db->prepare(
    'INSERT INTO historique_statut_reservation (id_reservation, id_statut) VALUES (?, ?)'
)->execute([$idReservationRetard, $idStatutAttente]);

$statistiques = new StatistiqueModel($db);
verifier($statistiques->commandesEnRetard() === 1, 'Une commande en attente de plus de 24 h doit déclencher une alerte.');
verifier(count($statistiques->seancesAvecPeuDePlaces()) === 1, 'Une séance avec cinq places restantes ou moins doit déclencher une alerte.');

echo "Tests niveau 3 réussis.\n";
