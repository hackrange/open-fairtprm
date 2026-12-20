<?php
// GRCService: Assessment scopes. A trait of GRCService: methods only; its constants and properties stay on the class.

trait GRCServiceScopes
{

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function getScopes(bool $activeOnly = true): array {
        $sql = 'SELECT * FROM grc_scopes';
        if ($activeOnly) $sql .= ' WHERE is_active = 1';
        $sql .= ' ORDER BY sort_order, name';
        return $this->db->fetchAll($sql);
    }

    public function createScope(string $name, ?string $description, ?string $color, int $sortOrder, ?int $userId): int {
        $this->db->insert('grc_scopes', [
            'name' => $name,
            'description' => $description,
            'color' => $color ?: '#6B7280',
            'sort_order' => $sortOrder,
            'created_by' => $userId,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateScope(int $id, string $name, ?string $description, ?string $color, int $sortOrder): bool {
        return $this->db->update('grc_scopes', [
            'name' => $name,
            'description' => $description,
            'color' => $color ?: '#6B7280',
            'sort_order' => $sortOrder,
        ], 'id = :id', [':id' => $id]) !== false;
    }

    public function deleteScope(int $id): array {
        // Check if any frameworks use this scope
        $count = $this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_frameworks WHERE scope_id = :id',
            [':id' => $id]
        );
        if ((int)($count['c'] ?? 0) > 0) {
            return ['success' => false, 'error' => 'Cannot delete scope: ' . (int)$count['c'] . ' framework(s) are assigned to it.'];
        }
        $this->db->query('DELETE FROM grc_scopes WHERE id = :id', [':id' => $id]);
        return ['success' => true];
    }

    public function getScope(int $id): ?array {
        return $this->db->fetchOne('SELECT * FROM grc_scopes WHERE id = :id', [':id' => $id]) ?: null;
    }
}
