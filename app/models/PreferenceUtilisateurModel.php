<?php
declare(strict_types=1);

namespace app\models;

use PDO;

final class PreferenceUtilisateurModel
{
    public function __construct(private PDO $db) {}

    /** @return array{langue: string, notifications: bool} */
    public function trouver(int $idUtilisateur): array
    {
        $stmt = $this->db->prepare(
            'SELECT langue, notifications
             FROM preference_utilisateur
             WHERE id_utilisateur = :id_utilisateur'
        );
        $stmt->execute(['id_utilisateur' => $idUtilisateur]);
        $preference = $stmt->fetch(PDO::FETCH_ASSOC);

        return $preference
            ? [
                'langue' => (string) $preference['langue'],
                'notifications' => (bool) $preference['notifications'],
            ]
            : ['langue' => 'fr', 'notifications' => true];
    }

    public function enregistrer(int $idUtilisateur, string $langue, bool $notifications): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO preference_utilisateur (id_utilisateur, langue, notifications)
             VALUES (:id_utilisateur, :langue, :notifications)
             ON CONFLICT(id_utilisateur) DO UPDATE SET
                 langue = excluded.langue,
                 notifications = excluded.notifications'
        );
        $stmt->execute([
            'id_utilisateur' => $idUtilisateur,
            'langue' => $langue,
            'notifications' => $notifications ? 1 : 0,
        ]);
    }
}
