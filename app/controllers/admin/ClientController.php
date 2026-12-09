<?php
namespace app\controllers\admin;

use app\models\UtilisateurModel;
use DomainException;
use Flight;
use PDOException;

class ClientController
{
    private static function modele(): UtilisateurModel {
        return new UtilisateurModel(Flight::db());
    }

    public static function index(): void {
        $recherche = trim($_GET['q'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $parPage = 10;
        $total = self::modele()->compterClients($recherche);
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min($page, $pages);
        Flight::render('admin/clients/index', [
            'titre' => 'Gestion des clients',
            'clients' => self::modele()->listerClients($recherche, $parPage, ($page - 1) * $parPage),
            'recherche' => $recherche,
            'page' => $page,
            'pages' => $pages,
            'total' => $total
        ]);
    }

    public static function ajouterForm(): void {
        Flight::render('admin/clients/ajouter', ['titre' => 'Ajouter un client']);
    }

    public static function ajouter(): void {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/admin/clients/ajouter');
            return;
        }
        $username = trim(self::postString('username'));
        $email = strtolower(trim(self::postString('email')));
        $telephone = trim(self::postString('telephone'));
        $password = self::postString('mot_de_passe');
        $erreurs = [];
        if (strlen($username) < 3 || strlen($username) > 100) $erreurs[] = 'Le nom doit contenir entre 3 et 100 caractères.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $erreurs[] = 'Adresse e-mail invalide.';
        if (strlen($password) < 8 || strlen($password) > 72) $erreurs[] = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
        if ($telephone !== '' && !preg_match('/^[0-9+(). -]{6,20}$/', $telephone)) $erreurs[] = 'Numéro de téléphone invalide.';
        if (self::modele()->emailExiste($email)) $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
        if (self::modele()->usernameExiste($username)) $erreurs[] = 'Ce nom est déjà utilisé.';

        if ($erreurs) {
            Flight::render('admin/clients/ajouter', [
                'titre' => 'Ajouter un client',
                'erreurs' => $erreurs,
                'saisie' => [
                    'username' => $username,
                    'email' => $email,
                    'telephone' => $telephone,
                ],
            ]);
            return;
        }
        self::modele()->creerClient($username, $email, password_hash($password, PASSWORD_DEFAULT), $telephone ?: null);
        flash('success', 'Le client a été ajouté.');
        Flight::redirect('/admin/clients');
    }

    public static function detail(int $id): void {
        $client = self::modele()->trouverParId($id);
        if (!$client || (int) $client['id_role'] !== 1) {
            Flight::halt(404, 'Client introuvable.');
            return;
        }
        Flight::render('admin/clients/detail', ['titre' => 'Détail du client', 'client' => $client]);
    }

    public static function modifierForm(int $id): void {
        $client = self::modele()->trouverParId($id);
        if (!$client || (int) $client['id_role'] !== 1) {
            Flight::halt(404, 'Client introuvable.');
            return;
        }
        Flight::render('admin/clients/formulaire', ['titre' => 'Modifier un client', 'client' => $client]);
    }

    public static function modifier(int $id): void {
        if (!csrf_verifier()) {
            flash('danger', 'Formulaire expiré. Réessaie.');
            Flight::redirect('/admin/clients');
            return;
        }
        $client = self::modele()->trouverParId($id);
        if (!$client || (int) $client['id_role'] !== 1) {
            Flight::halt(404, 'Client introuvable.');
            return;
        }

        $username = trim(self::postString('username'));
        $email = strtolower(trim(self::postString('email')));
        $telephone = trim(self::postString('telephone'));
        $erreurs = [];
        if (strlen($username) < 3 || strlen($username) > 100) $erreurs[] = 'Le nom doit contenir entre 3 et 100 caractères.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $erreurs[] = 'Adresse e-mail invalide.';
        if ($telephone !== '' && !preg_match('/^[0-9+(). -]{6,20}$/', $telephone)) $erreurs[] = 'Numéro de téléphone invalide.';
        if (self::modele()->emailExiste($email, $id)) $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
        if (self::modele()->usernameExiste($username, $id)) $erreurs[] = 'Ce nom est déjà utilisé.';

        if ($erreurs) {
            Flight::render('admin/clients/formulaire', [
                'titre' => 'Modifier un client',
                'client' => array_merge($client, [
                    'username' => $username,
                    'email' => $email,
                    'telephone' => $telephone,
                ]),
                'erreurs' => $erreurs,
            ]);
            return;
        }

        self::modele()->modifierClient($id, $username, $email, $telephone ?: null);
        flash('success', 'Les informations du client ont été modifiées.');
        Flight::redirect('/admin/clients/' . $id);
    }

    private static function postString(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    }

    public static function statut(int $id): void {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/clients');
            return;
        }
        $client = self::modele()->trouverParId($id);
        if (!$client || (int) $client['id_role'] !== 1) {
            Flight::halt(404, 'Client introuvable.');
            return;
        }
        $nouvelEtat = (int) $client['actif'] === 1 ? 0 : 1;
        self::modele()->changerActif($id, $nouvelEtat);
        flash('success', $nouvelEtat ? 'Compte client réactivé.' : 'Compte client désactivé.');
        Flight::redirect('/admin/clients/' . $id);
    }

    public static function supprimer(int $id): void {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/clients');
            return;
        }

        if (!self::modele()->supprimerLogiquementClient($id)) {
            flash('danger', 'Client introuvable ou déjà dans la corbeille.');
            Flight::redirect('/admin/clients');
            return;
        }
        flash('success', 'Le client a été déplacé dans la corbeille et désactivé.');
        Flight::redirect('/admin/clients');
    }

    public static function restaurer(int $id): void {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/corbeille');
            return;
        }
        if (!self::modele()->restaurerClient($id)) {
            flash('danger', 'Client introuvable dans la corbeille.');
            Flight::redirect('/admin/corbeille');
            return;
        }
        flash('success', 'Le client a été restauré. Son compte reste désactivé.');
        Flight::redirect('/admin/corbeille');
    }

    public static function supprimerDefinitivement(int $id): void {
        if (!csrf_verifier()) {
            flash('danger', 'Action non autorisée.');
            Flight::redirect('/admin/corbeille');
            return;
        }
        try {
            self::modele()->supprimerDefinitivementClient($id);
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
            Flight::redirect('/admin/corbeille');
            return;
        } catch (PDOException $exception) {
            error_log('Échec de purge du client : ' . $exception->getMessage());
            flash('danger', 'Le client n’a pas pu être supprimé définitivement.');
            Flight::redirect('/admin/corbeille');
            return;
        }
        flash('success', 'Le client a été supprimé définitivement.');
        Flight::redirect('/admin/corbeille');
    }
}
