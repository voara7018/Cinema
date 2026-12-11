<?php
declare(strict_types=1);

namespace app\models;

use PDO;
use Throwable;

final class InscriptionEnAttenteModel
{
    public function __construct(private PDO $db)
    {
    }

    public function creer(
        string $username,
        string $email,
        string $motDePasseHash,
        ?string $telephone,
        string $tokenHash,
        string $dateExpiration
    ): void {
        $this->db->beginTransaction();
        try {
            $this->db->exec(
                "DELETE FROM inscription_en_attente
                 WHERE date_expiration <= CURRENT_TIMESTAMP"
            );
            $req = $this->db->prepare(
                'INSERT INTO inscription_en_attente
                    (username, email, mot_de_passe, telephone, token_hash, date_expiration)
                 VALUES (:username, :email, :mot_de_passe, :telephone, :token_hash, :date_expiration)'
            );
            $req->execute([
                'username' => $username,
                'email' => $email,
                'mot_de_passe' => $motDePasseHash,
                'telephone' => $telephone,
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

    public function trouverPourRenvoyer(string $email): array|false
    {
        $req = $this->db->prepare(
            "SELECT id, email
             FROM inscription_en_attente
             WHERE email = :email AND date_expiration > CURRENT_TIMESTAMP
             LIMIT 1"
        );
        $req->execute(['email' => $email]);
        return $req->fetch(PDO::FETCH_ASSOC);
    }

    public function renouvelerJeton(int $id, string $tokenHash, string $dateExpiration): bool
    {
        $req = $this->db->prepare(
            'UPDATE inscription_en_attente
             SET token_hash = :token_hash, date_expiration = :date_expiration
             WHERE id = :id AND date_expiration > CURRENT_TIMESTAMP'
        );
        $req->execute([
            'token_hash' => $tokenHash,
            'date_expiration' => $dateExpiration,
            'id' => $id,
        ]);
        return $req->rowCount() === 1;
    }

    public function confirmer(string $tokenHash): bool
    {
        $this->db->beginTransaction();
        try {
            $req = $this->db->prepare(
                'SELECT id, username, email, mot_de_passe, telephone
                 FROM inscription_en_attente
                 WHERE token_hash = :token_hash
                   AND date_expiration > CURRENT_TIMESTAMP
                 LIMIT 1'
            );
            $req->execute(['token_hash' => $tokenHash]);
            $inscription = $req->fetch(PDO::FETCH_ASSOC);
            if (!$inscription) {
                $this->db->rollBack();
                return false;
            }

            $req = $this->db->prepare(
                "INSERT INTO utilisateur
                    (username, email, mot_de_passe, telephone, id_role, email_verified_at)
                 VALUES (:username, :email, :mot_de_passe, :telephone,
                         (SELECT id_role FROM role WHERE nom_role = 'CLIENT'),
                         CURRENT_TIMESTAMP)"
            );
            $req->execute([
                'username' => $inscription['username'],
                'email' => $inscription['email'],
                'mot_de_passe' => $inscription['mot_de_passe'],
                'telephone' => $inscription['telephone'],
            ]);

            $req = $this->db->prepare(
                'DELETE FROM inscription_en_attente
                 WHERE id = :id AND token_hash = :token_hash
                   AND date_expiration > CURRENT_TIMESTAMP'
            );
            $req->execute(['id' => $inscription['id'], 'token_hash' => $tokenHash]);
            if ($req->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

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
