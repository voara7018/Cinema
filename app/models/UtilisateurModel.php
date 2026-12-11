<?php
namespace app\models;

use PDO;
use DomainException;

class UtilisateurModel
{
    public function __construct(private PDO $db) {}

    public function trouverParEmail(string $email): array|false {
        $sql = 'SELECT id_utilisateur, username, email, mot_de_passe, id_role, actif, email_verified_at
                FROM utilisateur WHERE email = :email AND deleted_at IS NULL LIMIT 1';
        $req = $this->db->prepare($sql);
        $req->execute(['email' => $email]);
        return $req->fetch(PDO::FETCH_ASSOC);
    }

    public function trouverParId(int $id): array|false {
        $req = $this->db->prepare('SELECT id_utilisateur, username, email, telephone, id_role, date_creation, actif,
                                          email_verified_at, pending_email
                                  FROM utilisateur WHERE id_utilisateur = :id AND deleted_at IS NULL');
        $req->execute(['id' => $id]);
        return $req->fetch(PDO::FETCH_ASSOC);
    }

    public function trouverMotDePasseClient(int $id): string|false {
        $req = $this->db->prepare("SELECT mot_de_passe FROM utilisateur
                                  WHERE id_utilisateur = :id
                                  AND id_role = (SELECT id_role FROM role WHERE nom_role = 'CLIENT')");
        $req->execute(['id' => $id]);
        $motDePasse = $req->fetchColumn();
        return is_string($motDePasse) ? $motDePasse : false;
    }

    public function creerClient(
        string $username,
        string $email,
        string $hash,
        ?string $telephone,
        bool $emailVerifie = false
    ): bool {
        $req = $this->db->prepare("INSERT INTO utilisateur
                                      (username, email, mot_de_passe, telephone, id_role, email_verified_at)
                                  VALUES (:username, :email, :hash, :telephone,
                                          (SELECT id_role FROM role WHERE nom_role = 'CLIENT'),
                                          CASE WHEN :email_verifie = 1 THEN CURRENT_TIMESTAMP ELSE NULL END)");
        return $req->execute([
            'username' => $username,
            'email' => $email,
            'hash' => $hash,
            'telephone' => $telephone,
            'email_verifie' => $emailVerifie ? 1 : 0,
        ]);
    }

    public function listerClients(string $recherche, int $limite, int $debut): array {
        $sql = "SELECT id_utilisateur, username, email, telephone, date_creation, actif
                FROM utilisateur u JOIN role r ON r.id_role = u.id_role
                WHERE r.nom_role = 'CLIENT'
                AND u.deleted_at IS NULL
                AND (username LIKE :recherche OR email LIKE :recherche)
                ORDER BY id_utilisateur DESC LIMIT :limite OFFSET :debut";
        $req = $this->db->prepare($sql);
        $req->bindValue(':recherche', '%' . $recherche . '%');
        $req->bindValue(':limite', $limite, PDO::PARAM_INT);
        $req->bindValue(':debut', $debut, PDO::PARAM_INT);
        $req->execute();
        return $req->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compterClients(string $recherche): int {
        $req = $this->db->prepare("SELECT COUNT(*) FROM utilisateur u JOIN role r ON r.id_role = u.id_role
                                  WHERE r.nom_role = 'CLIENT'
                                  AND u.deleted_at IS NULL
                                  AND (username LIKE :recherche OR email LIKE :recherche)");
        $req->execute(['recherche' => '%' . $recherche . '%']);
        return (int) $req->fetchColumn();
    }

    public function modifierClient(int $id, string $username, string $email, ?string $telephone): bool {
        $req = $this->db->prepare("UPDATE utilisateur SET username = :username, email = :email,
                                  telephone = :telephone, email_verified_at = CURRENT_TIMESTAMP,
                                  pending_email = NULL
                                  WHERE id_utilisateur = :id
                                  AND deleted_at IS NULL
                                  AND id_role = (SELECT id_role FROM role WHERE nom_role = 'CLIENT')");
        return $req->execute([
            'username' => $username,
            'email' => $email,
            'telephone' => $telephone,
            'id' => $id
        ]);
    }

    public function modifierNomClient(int $id, string $username): bool {
        $req = $this->db->prepare("UPDATE utilisateur SET username = :username
                                  WHERE id_utilisateur = :id
                                  AND id_role = (SELECT id_role FROM role WHERE nom_role = 'CLIENT')");
        return $req->execute([
            'username' => $username,
            'id' => $id
        ]);
    }

    public function demanderChangementEmailClient(
        int $id,
        string $username,
        string $email,
        string $tokenHash,
        string $dateExpiration
    ): bool {
        $this->db->beginTransaction();
        try {
            $req = $this->db->prepare(
                "UPDATE utilisateur
                 SET username = :username, pending_email = :email
                 WHERE id_utilisateur = :id AND email_verified_at IS NOT NULL
                   AND actif = 1 AND deleted_at IS NULL
                   AND id_role = (SELECT id_role FROM role WHERE nom_role = 'CLIENT')"
            );
            $req->execute(['username' => $username, 'email' => $email, 'id' => $id]);
            if ($req->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $req = $this->db->prepare(
                "UPDATE verification_email_token
                 SET date_utilisation = CURRENT_TIMESTAMP
                 WHERE id_utilisateur = :id AND date_utilisation IS NULL"
            );
            $req->execute(['id' => $id]);

            $req = $this->db->prepare(
                'INSERT INTO verification_email_token
                    (id_utilisateur, email_cible, token_hash, date_expiration)
                 VALUES (:id, :email, :token_hash, :date_expiration)'
            );
            $req->execute([
                'id' => $id,
                'email' => $email,
                'token_hash' => $tokenHash,
                'date_expiration' => $dateExpiration,
            ]);
            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function modifierMotDePasseClient(int $id, string $hash): bool {
        $req = $this->db->prepare("UPDATE utilisateur SET mot_de_passe = :hash
                                  WHERE id_utilisateur = :id
                                  AND id_role = (SELECT id_role FROM role WHERE nom_role = 'CLIENT')");
        return $req->execute(['hash' => $hash, 'id' => $id]);
    }

    public function changerActif(int $id, int $actif): bool {
        $req = $this->db->prepare("UPDATE utilisateur SET actif = :actif
                                  WHERE id_utilisateur = :id
                                  AND deleted_at IS NULL
                                  AND id_role = (SELECT id_role FROM role WHERE nom_role = 'CLIENT')");
        return $req->execute(['actif' => $actif, 'id' => $id]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listerClientsSupprimes(): array
    {
        return $this->db->query(
            "SELECT u.id_utilisateur, u.username, u.email, u.deleted_at,
                    (SELECT COUNT(*) FROM reservation WHERE id_utilisateur = u.id_utilisateur)
                  + (SELECT COUNT(*) FROM historique_statut_seance WHERE modifie_par = u.id_utilisateur)
                  + (SELECT COUNT(*) FROM historique_statut_reservation WHERE modifie_par = u.id_utilisateur)
                  + (SELECT COUNT(*) FROM historique_statut_paiement WHERE modifie_par = u.id_utilisateur)
                  + (SELECT COUNT(*) FROM annulation_seance WHERE id_utilisateur = u.id_utilisateur)
                    AS nb_references
             FROM utilisateur u
             JOIN role r ON r.id_role = u.id_role
             WHERE r.nom_role = 'CLIENT' AND u.deleted_at IS NOT NULL
             ORDER BY u.deleted_at DESC, u.id_utilisateur DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function supprimerLogiquementClient(int $id): bool
    {
        $req = $this->db->prepare(
            "UPDATE utilisateur
             SET deleted_at = CURRENT_TIMESTAMP, actif = 0
             WHERE id_utilisateur = :id AND deleted_at IS NULL
               AND id_role = (SELECT id_role FROM role WHERE nom_role = 'CLIENT')"
        );
        $req->execute(['id' => $id]);
        return $req->rowCount() === 1;
    }

    public function restaurerClient(int $id): bool
    {
        $req = $this->db->prepare(
            "UPDATE utilisateur SET deleted_at = NULL
             WHERE id_utilisateur = :id AND deleted_at IS NOT NULL
               AND id_role = (SELECT id_role FROM role WHERE nom_role = 'CLIENT')"
        );
        $req->execute(['id' => $id]);
        return $req->rowCount() === 1;
    }

    public function supprimerDefinitivementClient(int $id): bool
    {
        $req = $this->db->prepare(<<<'SQL'
SELECT
    (SELECT COUNT(*) FROM reservation WHERE id_utilisateur = :reservation_id)
  + (SELECT COUNT(*) FROM historique_statut_seance WHERE modifie_par = :seance_id)
  + (SELECT COUNT(*) FROM historique_statut_reservation WHERE modifie_par = :reservation_history_id)
  + (SELECT COUNT(*) FROM historique_statut_paiement WHERE modifie_par = :paiement_id)
  + (SELECT COUNT(*) FROM annulation_seance WHERE id_utilisateur = :annulation_id)
SQL);
        $req->execute([
            'reservation_id' => $id,
            'seance_id' => $id,
            'reservation_history_id' => $id,
            'paiement_id' => $id,
            'annulation_id' => $id,
        ]);
        if ((int) $req->fetchColumn() > 0) {
            throw new DomainException('Ce client possède des réservations ou des traces liées. Sa suppression définitive est bloquée.');
        }

        $req = $this->db->prepare(
            "DELETE FROM utilisateur
             WHERE id_utilisateur = :id AND deleted_at IS NOT NULL
               AND id_role = (SELECT id_role FROM role WHERE nom_role = 'CLIENT')"
        );
        $req->execute(['id' => $id]);
        if ($req->rowCount() !== 1) {
            throw new DomainException('Ce client n’est pas dans la corbeille.');
        }

        return true;
    }

    public function emailExiste(string $email, ?int $saufId = null): bool {
        $sql = 'SELECT COUNT(*) FROM utilisateur WHERE (email = :email OR pending_email = :email)';
        $params = ['email' => $email];
        if ($saufId !== null) {
            $sql .= ' AND id_utilisateur != :id';
            $params['id'] = $saufId;
        }
        $req = $this->db->prepare($sql);
        $req->execute($params);
        if ((int) $req->fetchColumn() > 0) {
            return true;
        }

        $req = $this->db->prepare(
            'SELECT COUNT(*) FROM inscription_en_attente
             WHERE email = :email AND date_expiration > CURRENT_TIMESTAMP'
        );
        $req->execute(['email' => $email]);
        return (int) $req->fetchColumn() > 0;
    }

    public function usernameExiste(string $username, ?int $saufId = null): bool {
        $sql = 'SELECT COUNT(*) FROM utilisateur WHERE username = :username';
        $params = ['username' => $username];
        if ($saufId !== null) {
            $sql .= ' AND id_utilisateur != :id';
            $params['id'] = $saufId;
        }
        $req = $this->db->prepare($sql);
        $req->execute($params);
        if ((int) $req->fetchColumn() > 0) {
            return true;
        }

        $req = $this->db->prepare(
            'SELECT COUNT(*) FROM inscription_en_attente
             WHERE username = :username AND date_expiration > CURRENT_TIMESTAMP'
        );
        $req->execute(['username' => $username]);
        return (int) $req->fetchColumn() > 0;
    }
}
