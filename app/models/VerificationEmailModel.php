<?php
declare(strict_types=1);

namespace app\models;

use PDO;
use Throwable;

final class VerificationEmailModel
{
    public function __construct(private PDO $db)
    {
    }

    public function enregistrerDemande(string $adresseIp): bool
    {
        $this->db->exec(
            "DELETE FROM demande_verification_email
             WHERE date_creation < datetime('now', '-1 day')"
        );

        $req = $this->db->prepare(
            "SELECT COUNT(*) FROM demande_verification_email
             WHERE adresse_ip = :adresse_ip
               AND date_creation >= datetime('now', '-15 minutes')"
        );
        $req->execute(['adresse_ip' => $adresseIp]);
        if ((int) $req->fetchColumn() >= 5) {
            return false;
        }

        $req = $this->db->prepare(
            'INSERT INTO demande_verification_email (adresse_ip) VALUES (:adresse_ip)'
        );
        $req->execute(['adresse_ip' => $adresseIp]);
        return true;
    }

    public function trouverPourRenvoyer(string $email): array|false
    {
        $req = $this->db->prepare(
            "SELECT id_utilisateur, COALESCE(pending_email, email) AS email_cible
             FROM utilisateur
             WHERE (email = :email AND email_verified_at IS NULL)
                OR (pending_email = :email AND email_verified_at IS NOT NULL)
             LIMIT 1"
        );
        $req->execute(['email' => $email]);
        return $req->fetch(PDO::FETCH_ASSOC);
    }

    public function creerJeton(
        int $idUtilisateur,
        string $emailCible,
        string $tokenHash,
        string $dateExpiration
    ): void {
        $this->db->beginTransaction();
        try {
            $req = $this->db->prepare(
                'UPDATE verification_email_token
                 SET date_utilisation = CURRENT_TIMESTAMP
                 WHERE id_utilisateur = :id AND date_utilisation IS NULL'
            );
            $req->execute(['id' => $idUtilisateur]);

            $req = $this->db->prepare(
                'INSERT INTO verification_email_token
                    (id_utilisateur, email_cible, token_hash, date_expiration)
                 VALUES (:id, :email, :token_hash, :date_expiration)'
            );
            $req->execute([
                'id' => $idUtilisateur,
                'email' => $emailCible,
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

    public function confirmer(string $tokenHash): bool
    {
        $this->db->beginTransaction();
        try {
            $req = $this->db->prepare(
                "SELECT t.id, t.id_utilisateur, t.email_cible
                 FROM verification_email_token t
                 JOIN utilisateur u ON u.id_utilisateur = t.id_utilisateur
                 JOIN role r ON r.id_role = u.id_role
                 WHERE t.token_hash = :token_hash
                   AND t.date_utilisation IS NULL
                   AND t.date_expiration > CURRENT_TIMESTAMP
                   AND u.actif = 1 AND u.deleted_at IS NULL
                   AND r.nom_role = 'CLIENT'
                   AND (
                       (u.email = t.email_cible AND u.email_verified_at IS NULL)
                       OR u.pending_email = t.email_cible
                   )
                 LIMIT 1"
            );
            $req->execute(['token_hash' => $tokenHash]);
            $jeton = $req->fetch(PDO::FETCH_ASSOC);
            if (!$jeton) {
                $this->db->rollBack();
                return false;
            }

            $req = $this->db->prepare(
                "UPDATE utilisateur
                 SET email = :email, email_verified_at = CURRENT_TIMESTAMP, pending_email = NULL
                 WHERE id_utilisateur = :id
                   AND (
                       (email = :email AND email_verified_at IS NULL)
                       OR pending_email = :email
                   )"
            );
            $req->execute(['email' => $jeton['email_cible'], 'id' => $jeton['id_utilisateur']]);
            if ($req->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $req = $this->db->prepare(
                'UPDATE verification_email_token
                 SET date_utilisation = CURRENT_TIMESTAMP
                 WHERE id_utilisateur = :id AND date_utilisation IS NULL'
            );
            $req->execute(['id' => $jeton['id_utilisateur']]);
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
