<?php
// CyberTodoService: Activities on to-do items: enrich, filter and sort, counts, completed actions, imports, add and
// update status. A trait of CyberTodoService: methods only; its constants and properties stay on the class.

trait CyberTodoServiceActivities
{
    /**
     * For each todo item, pull its activity history and determine open/closed status.
     * Uses a batched query (one query for all items) instead of N+1. An activity belongs to the item of its own type:
     * a vendor can have several items (a review, a contract, custom to-dos) and each keeps its own notes and assignee.
     */
    public function enrichWithActivities(array &$todoItems): void
    {
        if (empty($todoItems)) return;

        // Collect unique (reference_type, reference_id) pairs
        $lookupKeys = [];
        foreach ($todoItems as $item) {
            $key = $item['reference_type'] . ':' . $item['reference_id'];
            $lookupKeys[$key] = [
                'type' => $item['reference_type'],
                'id' => $item['reference_id']
            ];
        }

        // Batch-fetch all activities for all todo items in one query
        $allActivities = [];
        try {
            // Group by reference_type to build efficient queries
            $byType = [];
            foreach ($lookupKeys as $info) {
                $byType[$info['type']][] = (int)$info['id'];
            }

            foreach ($byType as $refType => $refIds) {
                if (empty($refIds)) continue;
                $placeholders = implode(',', $refIds);
                $rows = $this->db->fetchAll(
                    "SELECT a.*, u.full_name as created_by_name, cu.full_name as closed_by_name, au.full_name as assigned_to_name
                     FROM cyber_todo_activities a
                     LEFT JOIN users u ON a.created_by = u.id
                     LEFT JOIN users cu ON a.closed_by = cu.id
                     LEFT JOIN users au ON a.assigned_to = au.id
                     WHERE a.reference_type = :ref_type AND a.reference_id IN ({$placeholders})
                     ORDER BY a.created_at DESC",
                    [':ref_type' => $refType]
                );
                foreach ($rows as $row) {
                    $key = $row['todo_type'] . ':' . $row['reference_type'] . ':' . $row['reference_id'];
                    $allActivities[$key][] = $row;
                }
            }
        } catch (\Exception $e) {
            // Fall through -- items will get empty activities below
        }

        // Map activities back to each todo item
        foreach ($todoItems as &$item) {
            $activities = $allActivities[self::itemKey($item)] ?? [];
            if (!empty($item['contract_document_id'])) {
                // The reminder job writes one row per contract; another contract's row is not this item's
                $activities = array_values(array_filter($activities, function ($a) use ($item) {
                    $doc = json_decode((string)($a['metadata'] ?? ''), true)['document_id'] ?? null;
                    return $doc === null || (int)$doc === (int)$item['contract_document_id'];
                }));
            }
            $item['activities'] = $activities;
            $openActivities = array_filter($activities, function ($a) { return $a['status'] !== 'closed'; });
            $item['has_open_activities'] = !empty($openActivities);
            $item['activity_count'] = count($activities);
            $item['open_activity_count'] = count($openActivities);

            // Bubble up assignment from the most recent activity that has one
            if (!isset($item['assigned_to'])) {
                $item['assigned_to'] = null;
                $item['assigned_to_name'] = null;
                foreach ($activities as $act) {
                    if (!empty($act['assigned_to'])) {
                        $item['assigned_to'] = $act['assigned_to'];
                        $item['assigned_to_name'] = $act['assigned_to_name'];
                        break;
                    }
                }
            }
        }
        unset($item);
    }

    // ========================================================================
    // The open list: the one source for the page, its cards, the sidebar and the dashboard
    // ========================================================================

    /** Every item with its activities, gathered once per request. */
    public function allItems(): array
    {
        if (self::$allItems === null) {
            $items = $this->gatherAllTodoItems();
            $this->enrichWithActivities($items);
            self::$allItems = $items;
        }
        return self::$allItems;
    }

    /** Identifies an item across notes, assignments and snoozes: type, record type, record id. */
    public static function itemKey(array $item): string
    {
        return ($item['type'] ?? '') . ':' . ($item['reference_type'] ?? '') . ':' . ($item['reference_id'] ?? '');
    }

    /** Items snoozed right now: item key => until when. */
    public function snoozed(): array
    {
        $out = [];
        try {
            $rows = $this->db->fetchAll('SELECT todo_type, reference_type, reference_id, snoozed_until FROM cyber_todo_snoozes WHERE snoozed_until > NOW()');
            foreach ($rows as $r) $out[$r['todo_type'] . ':' . $r['reference_type'] . ':' . $r['reference_id']] = $r['snoozed_until'];
        } catch (\Exception $e) {
            // Table may not exist yet
        }
        return $out;
    }

    /** What still needs doing: open and not snoozed, most urgent first. */
    public function openItems(): array
    {
        $snoozed = $this->snoozed();
        $open = $this->filterAndSort($this->allItems(), '', 'open', '', '');
        return array_values(array_filter($open, fn($i) => !isset($snoozed[self::itemKey($i)])));
    }

    /** The items assigned to one person, on the item itself or on one of its activities. */
    public static function assignedTo(array $items, int $userId): array
    {
        return array_values(array_filter($items, function ($item) use ($userId) {
            foreach (array_merge([$item], $item['activities'] ?? []) as $row) {
                if (!empty($row['assigned_to']) && (int)$row['assigned_to'] === $userId) return true;
            }
            return false;
        }));
    }

    /** Past its date; a custom to-do only when it has a due date of its own. */
    public static function isPastDue(array $item): bool
    {
        if ($item['type'] === 'custom') return !empty($item['is_overdue']);
        return !empty($item['date']) && strtotime($item['date']) < strtotime('today');
    }

    // ========================================================================
    // Filtering & Sorting -- the funnel from "all items" to "what you see"
    // ========================================================================

    /**
     * Apply all user filters and sort by priority then date.
     * Like running water through increasingly fine sieves.
     */
    public function filterAndSort(array $todoItems, string $typeFilter, string $statusFilter, string $priorityFilter, string $pastDueFilter, string $assignedFilter = ''): array
    {
        // Assigned-to filter -- show only items assigned to a specific user
        if (!empty($assignedFilter)) {
            $assignedId = (int) $assignedFilter;
            $todoItems = self::assignedTo($todoItems, $assignedId);
        }

        // Type filter
        if (!empty($typeFilter)) {
            $todoItems = array_filter($todoItems, function ($item) use ($typeFilter) {
                return $item['type'] === $typeFilter;
            });
        }

        // Priority filter -- "high" means priority 1 or 2
        if ($priorityFilter === 'high') {
            $todoItems = array_filter($todoItems, function ($item) {
                return $item['priority'] <= 2;
            });
        }

        // Past due filter
        if ($pastDueFilter === '1') {
            $todoItems = array_filter($todoItems, function ($item) {
                return self::isPastDue($item);
            });
        }

        // Status filter (based on activities)
        if ($statusFilter === 'open') {
            $todoItems = array_filter($todoItems, function ($item) {
                return empty($item['activities']) || $item['has_open_activities'];
            });
        } elseif ($statusFilter === 'closed') {
            $todoItems = array_filter($todoItems, function ($item) {
                return !empty($item['activities']) && !$item['has_open_activities'];
            });
        }

        // Re-index and sort: priority first, then date within each priority
        $todoItems = array_values($todoItems);
        usort($todoItems, function ($a, $b) {
            if ($a['priority'] !== $b['priority']) {
                return $a['priority'] - $b['priority'];
            }
            return strtotime($a['date'] ?? '1970-01-01') - strtotime($b['date'] ?? '1970-01-01');
        });

        return $todoItems;
    }

    /**
     * Count items by type for the sidebar filter badges (e.g. "SRS Rescore (12)").
     */
    public function countByType(array $todoItems): array
    {
        $typeCounts = [];
        foreach ($todoItems as $item) {
            $type = $item['type'];
            if (!isset($typeCounts[$type])) {
                $typeCounts[$type] = ['count' => 0, 'label' => $item['type_label']];
            }
            $typeCounts[$type]['count']++;
        }
        return $typeCounts;
    }

    // ========================================================================
    // Completed Actions -- for the "Completed Actions" tab
    // ========================================================================

    /**
     * Fetch completed/closed actions. By default shows last 30 days;
     * when searching, opens the floodgates and checks all history.
     */
    public function getCompletedActions(string $searchQuery = ''): array
    {
        $searchingAllHistory = !empty($searchQuery);

        $sql = "
            SELECT a.*,
                   u.full_name as created_by_name,
                   cu.full_name as closed_by_name,
                   COALESCE(v.vendor_name, v2.vendor_name) as vendor_name,
                   COALESCE(v.vendor_domain, v2.vendor_domain) as vendor_domain,
                   COALESCE(v.id, v2.id) as vendor_id,
                   COALESCE(stakeholder_user.full_name, owner_user.full_name, creator.full_name) as stakeholder_name,
                   COALESCE(stakeholder_user.email, owner_user.email, creator.email) as stakeholder_email
            FROM cyber_todo_activities a
            LEFT JOIN users u ON a.created_by = u.id
            LEFT JOIN users cu ON a.closed_by = cu.id
            LEFT JOIN vendor_onboarding_requests v
                ON a.reference_type IN ('vendor_onboarding_requests', 'fourth_party_vendor') AND a.reference_id = v.id
            LEFT JOIN vendor_assessments va
                ON a.reference_type = 'vendor_assessments' AND a.reference_id = va.id
            LEFT JOIN vendor_documents vd
                ON a.reference_type = 'vendor_documents' AND a.reference_id = vd.id
            LEFT JOIN vendor_onboarding_requests v2
                ON v2.id = COALESCE(va.vendor_request_id, vd.vendor_request_id)
            LEFT JOIN users creator ON COALESCE(v.created_by, v2.created_by) = creator.id
            LEFT JOIN vendor_onboarding_stakeholders vos_stakeholder
                ON COALESCE(v.id, v2.id) = vos_stakeholder.request_id AND vos_stakeholder.role = 'stakeholder'
            LEFT JOIN users stakeholder_user ON vos_stakeholder.user_id = stakeholder_user.id
            LEFT JOIN vendor_onboarding_stakeholders vos_owner
                ON COALESCE(v.id, v2.id) = vos_owner.request_id AND vos_owner.role = 'owner'
            LEFT JOIN users owner_user ON vos_owner.user_id = owner_user.id
            WHERE a.status = 'closed'";

        $params = [];

        if ($searchingAllHistory) {
            $sql .= " AND (
                LOWER(COALESCE(v.vendor_name, v2.vendor_name, '')) LIKE :search1
                OR LOWER(COALESCE(v.vendor_domain, v2.vendor_domain, '')) LIKE :search2
                OR LOWER(COALESCE(stakeholder_user.full_name, owner_user.full_name, creator.full_name, '')) LIKE :search3
                OR LOWER(COALESCE(stakeholder_user.email, owner_user.email, creator.email, '')) LIKE :search4
            )";
            $searchTerm = '%' . strtolower($searchQuery) . '%';
            $params[':search1'] = $searchTerm;
            $params[':search2'] = $searchTerm;
            $params[':search3'] = $searchTerm;
            $params[':search4'] = $searchTerm;
        } else {
            $sql .= " AND (
                          a.activity_type = 'status_change'
                          OR (a.todo_type = 'custom' AND a.status = 'closed')
                      )
                      AND a.closed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        }

        $sql .= " ORDER BY a.closed_at DESC LIMIT 200";

        $completedActions = $this->db->fetchAll($sql, $params);

        // Enrich each completed action with its related activities
        foreach ($completedActions as &$action) {
            if (!empty($action['reference_type']) && !empty($action['reference_id'])) {
                $action['related_activities'] = $this->db->fetchAll(
                    "SELECT a.*, u.full_name as created_by_name
                     FROM cyber_todo_activities a
                     LEFT JOIN users u ON a.created_by = u.id
                     WHERE a.todo_type = :todo_type
                       AND a.reference_type = :ref_type
                       AND a.reference_id = :ref_id
                       AND a.id != :current_id
                     ORDER BY a.created_at ASC",
                    [
                        ':todo_type' => $action['todo_type'],
                        ':ref_type' => $action['reference_type'],
                        ':ref_id' => $action['reference_id'],
                        ':current_id' => $action['id']
                    ]
                );
            } else {
                $action['related_activities'] = [];
            }
        }
        unset($action);

        return $completedActions;
    }

    /**
     * Get recent import activities for the "Import Audit Log" section.
     */
    public function getImportActivities(int $limit = 50): array
    {
        return $this->db->fetchAll("
            SELECT a.*, u.full_name as created_by_name
            FROM cyber_todo_activities a
            LEFT JOIN users u ON a.created_by = u.id
            WHERE a.activity_type = 'import'
              AND a.todo_type IN ('user_import', 'vendor_import')
            ORDER BY a.created_at DESC
            LIMIT " . $limit);
    }

    // ========================================================================
    // CRUD Operations -- the POST handler brain
    // ========================================================================

    /**
     * Add a new activity/note to a todo item.
     */
    public function addActivity(
        string $todoType,
        string $referenceType,
        int $referenceId,
        string $activityType,
        ?string $title,
        string $description,
        string $status,
        ?string $dueDate,
        int $createdBy,
        ?int $assignedTo = null
    ): void {
        $this->db->query(
            "INSERT INTO cyber_todo_activities (todo_type, reference_type, reference_id, activity_type, title, description, status, due_date, created_by, assigned_to)
             VALUES (:todo_type, :reference_type, :reference_id, :activity_type, :title, :description, :status, :due_date, :created_by, :assigned_to)",
            [
                ':todo_type' => $todoType,
                ':reference_type' => $referenceType,
                ':reference_id' => $referenceId,
                ':activity_type' => $activityType,
                ':title' => !empty($title) ? $title : null,
                ':description' => $description,
                ':status' => $status,
                ':due_date' => $dueDate,
                ':created_by' => $createdBy,
                ':assigned_to' => $assignedTo
            ]
        );
    }

    /**
     * Update the status of an activity.
     */
    public function updateActivityStatus(int $activityId, string $newStatus, int $userId): void
    {
        $closedAt = $newStatus === 'closed' ? gmdate('Y-m-d H:i:s') : null;
        $closedBy = $newStatus === 'closed' ? $userId : null;

        $this->db->query(
            "UPDATE cyber_todo_activities SET status = :status, closed_at = :closed_at, closed_by = :closed_by WHERE id = :id",
            [':status' => $newStatus, ':closed_at' => $closedAt, ':closed_by' => $closedBy, ':id' => $activityId]
        );
    }
}
