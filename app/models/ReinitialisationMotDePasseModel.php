<?php
declare(strict_types=1);

namespace app\models;

use PDO;
use Throwable;

final class ReinitialisationMotDePasseModel
{
    public function __construct(private PDO $db)
    {
    }

    public function enregistrerDemande(string $adresseIp): bool
    {
        $this->db->exec(
            "DELETE FROM demande_reinitialisation_mot_de_passe
             WHERE date_creation < datetime('now', '-1 day')"
        );

        $req = $this->db->prepare(
            "SELECT COUNT(*) FROM demande_reinitialisation_mot_de_passe
             WHERE adresse_ip = :adresse_ip
               AND date_creation >= datetime('now', '-15 minutes')"
        );
        $req->execute(['adresse_ip' => $adresseIp]);
        if ((int) $req->fetchColumn() >= 5) {
            return false;
        }

        $req = $this->db->prepare(
            'INSERT INTO demande_reinitialisation_mot_de_passe (adresse_ip) VALUES (:adresse_ip)'
        );
        $req->execute(['adresse_ip' => $adresseIp]);
        return true;
    }

    public function trouverClientActifParEmail(string $email): int|false
    {
        $req = $this->db->prepare(
            "SELECT u.id_utilisateur
             FROM utilisateur u
             JOIN role r ON r.id_role = u.id_role
             WHERE u.email = :email
               AND r.nom_role = 'CLIENT'
               AND u.actif = 1
               AND u.deleted_at IS NULL
             LIMIT 1"
        );
        $req->execute(['email' => $email]);
        $id = $req->fetchColumn();
        return $id === false ? false : (int) $id;
    }

    public function creerJeton(int $idUtilisateur, string $tokenHash, string $dateExpiration): void
    {
        $this->db->beginTransaction();
        try {
            $req = $this->db->prepare(
                'UPDATE reinitialisation_mot_de_passe
                 SET date_utilisation = CURRENT_TIMESTAMP
                 WHERE id_utilisateur = :id_utilisateur AND date_utilisation IS NULL'
            );
            $req->execute(['id_utilisateur' => $idUtilisateur]);

            $req = $this->db->prepare(
                'INSERT INTO reinitialisation_mot_de_passe
                    (id_utilisateur, token_hash, date_expiration)
                 VALUES (:id_utilisateur, :token_hash, :date_expiration)'
            );
            $req->execute([
                'id_utilisateur' => $idUtilisateur,
                'token_hash' => $tokenHash,
                'date_expiration' => $dateExpiration,
            ]);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function trouverUtilisateurParJetonValide(string $tokenHash): int|false
    {
        $req = $this->db->prepare(
            "SELECT u.id_utilisateur
             FROM reinitialisation_mot_de_passe t
             JOIN utilisateur u ON u.id_utilisateur = t.id_utilisateur
             JOIN role r ON r.id_role = u.id_role
             WHERE t.token_hash = :token_hash
               AND t.date_utilisation IS NULL
               AND t.date_expiration > CURRENT_TIMESTAMP
               AND r.nom_role = 'CLIENT'
               AND u.actif = 1
               AND u.deleted_at IS NULL
             LIMIT 1"
        );
        $req->execute(['token_hash' => $tokenHash]);
        $id = $req->fetchColumn();
        return $id === false ? false : (int) $id;
    }

    public function reinitialiserMotDePasse(string $tokenHash, string $nouveauHash): bool
    {
        $this->db->beginTransaction();
        try {
            $req = $this->db->prepare(
                "SELECT t.id, u.id_utilisateur
                 FROM reinitialisation_mot_de_passe t
                 JOIN utilisateur u ON u.id_utilisateur = t.id_utilisateur
                 JOIN role r ON r.id_role = u.id_role
                 WHERE t.token_hash = :token_hash
                   AND t.date_utilisation IS NULL
                   AND t.date_expiration > CURRENT_TIMESTAMP
                   AND r.nom_role = 'CLIENT'
                   AND u.actif = 1
                   AND u.deleted_at IS NULL
                 LIMIT 1"
            );
            $req->execute(['token_hash' => $tokenHash]);
            $jeton = $req->fetch(PDO::FETCH_ASSOC);
            if (!$jeton) {
                $this->db->rollBack();
                return false;
            }

            $req = $this->db->prepare(
                'UPDATE reinitialisation_mot_de_passe
                 SET date_utilisation = CURRENT_TIMESTAMP
                 WHERE id = :id
                   AND date_utilisation IS NULL
                   AND date_expiration > CURRENT_TIMESTAMP'
            );
            $req->execute(['id' => $jeton['id']]);
            if ($req->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $req = $this->db->prepare(
                "UPDATE utilisateur
                 SET mot_de_passe = :mot_de_passe
                 WHERE id_utilisateur = :id_utilisateur
                   AND id_role = (SELECT id_role FROM role WHERE nom_role = 'CLIENT')
                   AND actif = 1
                   AND deleted_at IS NULL"
            );
            $req->execute([
                'mot_de_passe' => $nouveauHash,
                'id_utilisateur' => $jeton['id_utilisateur'],
            ]);
            if ($req->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $req = $this->db->prepare(
                'UPDATE reinitialisation_mot_de_passe
                 SET date_utilisation = CURRENT_TIMESTAMP
                 WHERE id_utilisateur = :id_utilisateur AND date_utilisation IS NULL'
            );
            $req->execute(['id_utilisateur' => $jeton['id_utilisateur']]);
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function invaliderJeton(string $tokenHash): void
    {
        $req = $this->db->prepare(
            'UPDATE reinitialisation_mot_de_passe
             SET date_utilisation = CURRENT_TIMESTAMP
             WHERE token_hash = :token_hash AND date_utilisation IS NULL'
        );
        $req->execute(['token_hash' => $tokenHash]);
    }
}
