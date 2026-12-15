<?php

final class AuditLog
{
    public function __construct(private PDO $db)
    {
    }

    public function record(?int $userId, string $action, string $entity, ?int $entityId = null, array $details = []): void
    {
        // Allow only structured, non-secret metadata in the audit trail.
        $details = self::removeSecrets($details);
        $stmt = $this->db->prepare(
            'INSERT INTO AuditLog (id_utilisateur, action, entite, id_entite, details) '
            . 'VALUES (:user_id, :action, :entity, :entity_id, :details)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'details' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    private static function removeSecrets(array $details): array
    {
        foreach ($details as $key => $value) {
            if (preg_match('/password|mot.?de.?passe|token|jeton|secret|csrf/i', (string) $key)) {
                unset($details[$key]);
            } elseif (is_array($value)) {
                $details[$key] = self::removeSecrets($value);
            }
        }
        return $details;
    }

    public function count(array $filters): int
    {
        [$where, $params] = $this->conditions($filters);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM AuditLog a LEFT JOIN utilisateurs u ON u.id = a.id_utilisateur' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function page(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->conditions($filters);
        $stmt = $this->db->prepare(
            'SELECT a.id, a.id_utilisateur, a.action, a.entite, a.id_entite, a.details, a.cree_le, u.nom AS utilisateur_nom, u.email AS utilisateur_email '
            . 'FROM AuditLog a LEFT JOIN utilisateurs u ON u.id = a.id_utilisateur' . $where
            . ' ORDER BY a.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function users(): array
    {
        return $this->db->query('SELECT id, nom, email FROM utilisateurs ORDER BY nom, id')->fetchAll(PDO::FETCH_ASSOC);
    }

    private function conditions(array $filters): array
    {
        $parts = [];
        $params = [];
        if ($filters['action'] !== '') { $parts[] = 'a.action = :action'; $params[':action'] = $filters['action']; }
        if ($filters['user'] !== '') { $parts[] = 'a.id_utilisateur = :user'; $params[':user'] = (int) $filters['user']; }
        if ($filters['from'] !== '') { $parts[] = 'date(a.cree_le) >= :from_date'; $params[':from_date'] = $filters['from']; }
        if ($filters['to'] !== '') { $parts[] = 'date(a.cree_le) <= :to_date'; $params[':to_date'] = $filters['to']; }
        return [$parts === [] ? '' : ' WHERE ' . implode(' AND ', $parts), $params];
    }
}
