<?php
declare(strict_types=1);

namespace app\models;

use PDO;

final class JournalActionModel
{
    public function __construct(private PDO $db) {}

    public function enregistrer(
        ?int $idUtilisateur,
        string $action,
        string $entite,
        ?int $idEntite = null,
        ?string $details = null
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO journal_action (id_utilisateur, action, entite, id_entite, details)
             VALUES (:id_utilisateur, :action, :entite, :id_entite, :details)'
        );
        $stmt->execute([
            'id_utilisateur' => $idUtilisateur,
            'action' => $action,
            'entite' => $entite,
            'id_entite' => $idEntite,
            'details' => $details,
        ]);
    }

    public function lister(int $limite = 200): array
    {
        $stmt = $this->db->prepare(
            'SELECT j.date_action, j.action, j.entite, j.id_entite, j.details,
                    u.username AS utilisateur
             FROM journal_action j
             LEFT JOIN utilisateur u ON u.id_utilisateur = j.id_utilisateur
             ORDER BY j.id_journal DESC
             LIMIT :limite'
        );
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
