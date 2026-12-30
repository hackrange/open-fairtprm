<?php
// CyberTodoService: Gathering to-do items: certificates, rescores, score drops, reviews, approvals, tiers, custom
// items, contracts, fourth parties; reassigning a case. A trait of CyberTodoService: methods only; its constants and properties stay on
// the class.

trait CyberTodoServiceSources
{
    /**
     * Gather ALL todo items from every source. This is the main event.
     * Returns a flat array of todo items, each with a consistent shape.
     */
    public function gatherAllTodoItems(): array
    {
        $items = [];

        $items = array_merge($items, $this->getExpiringCertificates());
        $items = array_merge($items, $this->getVendorsNeedingRescore());
        $items = array_merge($items, $this->getSignificantScoreDrops());
        $items = array_merge($items, $this->getAnnualReviewsDue());
        $items = array_merge($items, $this->getUnapprovedVendors());
        $items = array_merge($items, $this->getUntiredVendors());
        $items = array_merge($items, $this->getCustomTodos());
        $items = array_merge($items, $this->getExpiringContracts());
        $items = array_merge($items, $this->getFourthPartiesToReview());

        return $items;
    }

    /**
     * SOURCE 1: Certificate Expirations
     * Certificates from completed assessments and from vendors' Documents tabs that expire in the next 90 days
     * (or already expired). Nothing ruins your day like a lapsed cert.
     */
    public function getExpiringCertificates(): array
    {
        $items = [];
        $expiringCerts = $this->db->fetchAll("
            SELECT a.id, a.vendor_name, a.vendor_request_id, a.certificate_expiry, t.name as template_name,
                   DATEDIFF(a.certificate_expiry, NOW()) as days_until_expiry
            FROM vendor_assessments a
            JOIN assessment_templates t ON a.template_id = t.id
            WHERE a.certificate_expiry IS NOT NULL
              AND a.certificate_expiry <= DATE_ADD(NOW(), INTERVAL 90 DAY)
              AND a.status = 'completed'
            ORDER BY a.certificate_expiry ASC
            LIMIT 100
        ");

        foreach ($expiringCerts as $cert) {
            $isExpired = $cert['days_until_expiry'] < 0;
            $items[] = [
                'type' => 'cert_expiry',
                'type_label' => 'Certificate Expiry',
                'priority' => $isExpired ? 1 : 2,
                'title' => $cert['vendor_name'],
                'description' => $isExpired
                    ? $cert['template_name'] . ' certificate expired ' . abs($cert['days_until_expiry']) . ' days ago'
                    : $cert['template_name'] . ' certificate expires in ' . $cert['days_until_expiry'] . ' days',
                'link' => 'vendor-assessment-view.php?id=' . $cert['id'],
                'reference_type' => 'vendor_assessments',
                'reference_id' => $cert['id'],
                'badge' => $isExpired ? 'Expired' : 'Expiring Soon',
                'badge_color' => $isExpired ? '#dc2626' : '#f59e0b',
                'date' => $cert['certificate_expiry']
            ];
        }

        // Certificates filed on a vendor's Documents tab (SOC 2 reports, ISO certificates)
        foreach ((new CertificateReminders($this->db))->expiring(90) as $cert) {
            $days = (int)$cert['days_until_expiry'];
            $items[] = [
                'type' => 'cert_expiry',
                'type_label' => 'Certificate Expiry',
                'priority' => $days < 0 ? 1 : 2,
                'title' => $cert['vendor_name'],
                'description' => $cert['label'] . ($days < 0
                    ? ' expired ' . abs($days) . ' days ago'
                    : ' expires in ' . $days . ' days'),
                'link' => 'vendor-onboarding.php?id=' . $cert['vendor_request_id'] . '&tab=documents',
                'reference_type' => 'vendor_documents',
                'reference_id' => $cert['id'],
                'badge' => $days < 0 ? 'Expired' : 'Expiring Soon',
                'badge_color' => $days < 0 ? '#dc2626' : '#f59e0b',
                'date' => $cert['certification_expiration_date']
            ];
        }

        return $items;
    }

    /**
     * SOURCE 2: Outdated SRS Scores
     * Vendors whose security scores are stale based on their tier schedule.
     * Tier 1 = monthly, Tier 2 = quarterly, Tier 3 = annually.
     */
    public function getVendorsNeedingRescore(): array
    {
        $items = [];
        $scoringConfig = $this->srsService->getScoringConfig();
        $needsRescore = $this->srsService->getVendorsNeedingRescore(50);

        foreach ($needsRescore as $vendor) {
            $lastScored = SRSService::lastScoredAt($vendor);
            $daysSinceScore = $lastScored
                ? (int) floor((time() - strtotime($lastScored)) / 86400)
                : null;
            $items[] = [
                'type' => 'srs_rescore',
                'type_label' => 'SRS Rescore',
                'priority' => 3,
                'title' => $vendor['vendor_name'],
                'description' => $daysSinceScore
                    ? 'SRS score is ' . $daysSinceScore . ' days old (Tier ' . ($vendor['vendor_tier'] ?? '?') . ' - every ' . ($scoringConfig['tier' . $vendor['vendor_tier'] . '_days'] ?? '?') . ' days)'
                    : 'No SRS score recorded yet',
                'link' => 'vendor-srs-details.php?id=' . $vendor['id'],
                'reference_type' => 'vendor_onboarding_requests',
                'reference_id' => $vendor['id'],
                'badge' => 'Needs Rescore',
                'badge_color' => '#f59e0b',
                'date' => $lastScored
            ];
        }

        return $items;
    }

    /**
     * SOURCE 3: Significant SRS Score Drops
     * If a vendor's score dropped 10% or more between their last two checks,
     * that's a red flag worth investigating. Maybe they got breached, maybe they
     * just let their SSL cert expire. Either way, someone should look into it.
     */
    public function getSignificantScoreDrops(): array
    {
        $items = [];
        $scoreDrops = $this->db->fetchAll("
            SELECT
                r.id, r.vendor_name,
                curr.score as current_score, curr.scored_at as current_scored_at,
                prev.score as previous_score, prev.scored_at as previous_scored_at,
                ROUND(((prev.score - curr.score) / prev.score * 100), 1) as percent_drop
            FROM vendor_onboarding_requests r
            JOIN vendor_srs_scores curr ON r.id = curr.vendor_onboarding_id
            JOIN vendor_srs_scores prev ON r.id = prev.vendor_onboarding_id
            WHERE curr.scored_at = (
                SELECT MAX(scored_at) FROM vendor_srs_scores WHERE vendor_onboarding_id = r.id
            )
            AND prev.scored_at = (
                SELECT MAX(scored_at) FROM vendor_srs_scores
                WHERE vendor_onboarding_id = r.id AND scored_at < curr.scored_at
            )
            AND prev.score > 0 AND r.current_srs_score IS NOT NULL AND prev.source <=> curr.source
            AND ((prev.score - curr.score) / prev.score * 100) >= 10
            ORDER BY percent_drop DESC
            LIMIT 100
        ");

        foreach ($scoreDrops as $drop) {
            $items[] = [
                'type' => 'score_drop',
                'type_label' => 'Score Drop',
                'priority' => 2,
                'title' => $drop['vendor_name'],
                'description' => 'SRS score dropped ' . $drop['percent_drop'] . '% (from ' . $drop['previous_score'] . ' to ' . $drop['current_score'] . ') on ' . formatLocalTime($drop['current_scored_at'], 'M j, Y'),
                'link' => 'vendor-srs-details.php?id=' . $drop['id'],
                'reference_type' => 'vendor_onboarding_requests',
                'reference_id' => $drop['id'],
                'badge' => '-' . $drop['percent_drop'] . '%',
                'badge_color' => '#dc2626',
                'date' => $drop['current_scored_at']
            ];
        }

        return $items;
    }

    /**
     * SOURCE 4: Annual Reviews Needed
     * Vendors whose annual review date has come: the date on the vendor, or a year after the last review (or after the
     * vendor came in, if there was none). Compliance requires these, and auditors WILL ask about them.
     */
    public function getAnnualReviewsDue(): array
    {
        $items = [];
        $due = 'DATE(COALESCE(r.last_annual_review_due, DATE_ADD(COALESCE(r.last_annual_review, r.submitted_at, r.created_at),'
             . ' INTERVAL 365 DAY)))';
        $today = date('Y-m-d'); // the application's day; the database counts in UTC
        $needsReview = $this->db->fetchAll("
            SELECT r.id, r.vendor_name, r.created_at, r.last_annual_review,
                   MAX(COALESCE(stakeholder_user.full_name, owner_user.full_name, creator.full_name)) as stakeholder_name,
                   MAX(COALESCE(stakeholder_user.email, owner_user.email, creator.email)) as stakeholder_email,
                   {$due} as due_date,
                   DATEDIFF(:today, {$due}) as days_overdue
            FROM vendor_onboarding_requests r
            LEFT JOIN users creator ON r.created_by = creator.id
            LEFT JOIN vendor_onboarding_stakeholders vos_stakeholder
                ON r.id = vos_stakeholder.request_id AND vos_stakeholder.role = 'stakeholder'
            LEFT JOIN users stakeholder_user ON vos_stakeholder.user_id = stakeholder_user.id
            LEFT JOIN vendor_onboarding_stakeholders vos_owner
                ON r.id = vos_owner.request_id AND vos_owner.role = 'owner'
            LEFT JOIN users owner_user ON vos_owner.user_id = owner_user.id
            WHERE r.status IN ('approved', 'submitted', 'in_review')
              AND {$due} <= :today2
            GROUP BY r.id, r.vendor_name, r.created_at, r.submitted_at, r.last_annual_review, r.last_annual_review_due
            ORDER BY days_overdue DESC
            LIMIT 100
        ", [':today' => $today, ':today2' => $today]);

        foreach ($needsReview as $vendor) {
            $late = (int)$vendor['days_overdue'];
            $items[] = [
                'type' => 'annual_review',
                'type_label' => 'Annual Review',
                'priority' => 4,
                'title' => $vendor['vendor_name'],
                'description' => 'Annual review due ' . date('M j, Y', strtotime($vendor['due_date']))
                    . ($late > 0 ? ' (' . $late . ($late === 1 ? ' day' : ' days') . ' overdue)' : '') . '. Stakeholder: ' . ($vendor['stakeholder_name'] ?? 'Unknown') . ($vendor['stakeholder_email'] ? ' (' . $vendor['stakeholder_email'] . ')' : ''),
                'link' => 'vendor-onboarding.php?id=' . $vendor['id'],
                'reference_type' => 'vendor_onboarding_requests',
                'reference_id' => $vendor['id'],
                'badge' => 'Annual Review',
                'badge_color' => '#8b5cf6',
                'date' => $vendor['due_date'],
                'can_mark_reviewed' => true
            ];
        }

        return $items;
    }

    /**
     * SOURCE 5: Vendors Stuck in the Approval Pipeline
     * Vendors that are submitted, in review, or rejected but not yet resolved.
     * The longer these sit, the more someone in procurement is getting antsy.
     */
    public function getUnapprovedVendors(): array
    {
        $items = [];
        $notApproved = $this->db->fetchAll("
            SELECT r.id, r.vendor_name, r.status, r.submitted_at, r.created_at,
                   MAX(COALESCE(stakeholder_user.full_name, owner_user.full_name, creator.full_name)) as stakeholder_name,
                   MAX(DATEDIFF(NOW(), COALESCE(r.submitted_at, r.created_at))) as days_pending
            FROM vendor_onboarding_requests r
            LEFT JOIN users creator ON r.created_by = creator.id
            LEFT JOIN vendor_onboarding_stakeholders vos_stakeholder
                ON r.id = vos_stakeholder.request_id AND vos_stakeholder.role = 'stakeholder'
            LEFT JOIN users stakeholder_user ON vos_stakeholder.user_id = stakeholder_user.id
            LEFT JOIN vendor_onboarding_stakeholders vos_owner
                ON r.id = vos_owner.request_id AND vos_owner.role = 'owner'
            LEFT JOIN users owner_user ON vos_owner.user_id = owner_user.id
            WHERE r.status IN ('submitted', 'in_review', 'rejected')
            GROUP BY r.id, r.vendor_name, r.status, r.submitted_at, r.created_at
            ORDER BY r.submitted_at ASC
            LIMIT 100
        ");

        foreach ($notApproved as $vendor) {
            $statusLabels = [
                'submitted' => ['Pending Review', '#3b82f6'],
                'in_review' => ['In Review', '#f59e0b'],
                'rejected' => ['Rejected', '#dc2626']
            ];
            $label = $statusLabels[$vendor['status']] ?? ['Unknown', '#6b7280'];
            $items[] = [
                'type' => 'not_approved',
                'type_label' => 'Vendor Approval',
                'priority' => $vendor['status'] === 'rejected' ? 2 : 3,
                'title' => $vendor['vendor_name'],
                'description' => ucfirst(str_replace('_', ' ', $vendor['status'])) . ' for ' . $vendor['days_pending'] . ' days. Stakeholder: ' . ($vendor['stakeholder_name'] ?? 'Unknown'),
                'link' => 'vendor-onboarding.php?id=' . $vendor['id'],
                'reference_type' => 'vendor_onboarding_requests',
                'reference_id' => $vendor['id'],
                'badge' => $label[0],
                'badge_color' => $label[1],
                'date' => $vendor['submitted_at'] ?? $vendor['created_at']
            ];
        }

        return $items;
    }

    /**
     * SOURCE 6: Approved Vendors Without a Tier Assignment
     * These vendors slipped through the cracks -- approved but never tiered.
     * Without a tier they won't get auto-rescored, which defeats the whole purpose.
     */
    public function getUntiredVendors(): array
    {
        $items = [];
        $notTiered = $this->db->fetchAll("
            SELECT r.id, r.vendor_name, r.created_at, r.status, r.vendor_tier,
                   MAX(COALESCE(stakeholder_user.full_name, owner_user.full_name, creator.full_name)) as stakeholder_name,
                   MAX(COALESCE(stakeholder_user.email, owner_user.email, creator.email)) as stakeholder_email,
                   DATEDIFF(NOW(), r.created_at) as days_since_created
            FROM vendor_onboarding_requests r
            LEFT JOIN users creator ON r.created_by = creator.id
            LEFT JOIN vendor_onboarding_stakeholders vos_stakeholder
                ON r.id = vos_stakeholder.request_id AND vos_stakeholder.role = 'stakeholder'
            LEFT JOIN users stakeholder_user ON vos_stakeholder.user_id = stakeholder_user.id
            LEFT JOIN vendor_onboarding_stakeholders vos_owner
                ON r.id = vos_owner.request_id AND vos_owner.role = 'owner'
            LEFT JOIN users owner_user ON vos_owner.user_id = owner_user.id
            WHERE r.status = 'approved'
              AND (r.vendor_tier IS NULL OR r.vendor_tier = 0 OR r.vendor_tier = '' OR TRIM(r.vendor_tier) = '')
            GROUP BY r.id, r.vendor_name, r.created_at, r.status, r.vendor_tier
            ORDER BY r.created_at ASC
            LIMIT 100
        ");

        foreach ($notTiered as $vendor) {
            $items[] = [
                'type' => 'not_tiered',
                'type_label' => 'Needs Tier Assignment',
                'priority' => 1,
                'title' => $vendor['vendor_name'],
                'description' => 'Vendor approved ' . $vendor['days_since_created'] . ' days ago but has not been assigned a tier. Stakeholder: ' . ($vendor['stakeholder_name'] ?? 'Unknown') . ($vendor['stakeholder_email'] ? ' (' . $vendor['stakeholder_email'] . ')' : ''),
                'link' => 'vendor-srs-details.php?id=' . $vendor['id'],
                'reference_type' => 'vendor_onboarding_requests',
                'reference_id' => $vendor['id'],
                'badge' => 'No Tier',
                'badge_color' => '#dc2626',
                'date' => $vendor['created_at']
            ];
        }

        return $items;
    }

    /**
     * SOURCE 7: Custom/User-Created Todos
     * Sometimes you just need to add your own tasks. These are free-form items
     * that users created manually, optionally linked to a specific vendor. Replies and notes on such an item
     * belong to it and are not items of their own.
     */
    public function getCustomTodos(): array
    {
        $items = [];
        $customTodos = $this->db->fetchAll("
            SELECT a.*, u.full_name as created_by_name, au.full_name as assigned_to_name, v.vendor_name, v.id as vendor_id
            FROM cyber_todo_activities a
            LEFT JOIN users u ON a.created_by = u.id
            LEFT JOIN users au ON a.assigned_to = au.id
            LEFT JOIN vendor_onboarding_requests v ON a.reference_type = 'vendor_onboarding_requests' AND a.reference_id = v.id
            WHERE a.todo_type = 'custom'
              AND a.status != 'closed'
              AND a.parent_id IS NULL
              AND a.reference_type <> 'cyber_todo_activities'
            ORDER BY a.due_date ASC, a.created_at DESC
            LIMIT 200
        ");

        foreach ($customTodos as $todo) {
            $isOverdue = !empty($todo['due_date']) && strtotime($todo['due_date']) < strtotime('today');
            $displayTitle = !empty($todo['vendor_name']) ? $todo['vendor_name'] : (!empty($todo['title']) ? $todo['title'] : 'Custom Todo');
            $badgeText = !empty($todo['title']) ? $todo['title'] : 'Open';
            if ($isOverdue) {
                $badgeText = 'Overdue - ' . $badgeText;
            }
            $items[] = [
                'type' => 'custom',
                'type_label' => 'Custom Todo',
                'priority' => $isOverdue ? 1 : 3,
                'title' => $displayTitle,
                'description' => $todo['description'] . ' - Created by ' . ($todo['created_by_name'] ?? 'Unknown'),
                'link' => !empty($todo['vendor_name']) && $todo['vendor_id'] ? 'vendor-onboarding.php?id=' . $todo['vendor_id'] : null,
                'reference_type' => 'cyber_todo_activities',
                'reference_id' => $todo['id'],
                'badge' => $badgeText,
                'badge_color' => $isOverdue ? '#dc2626' : '#8b5cf6',
                'date' => $todo['due_date'] ?? $todo['created_at'],
                'due_date' => $todo['due_date'],
                'is_overdue' => $isOverdue,
                'custom_todo_id' => $todo['id'],
                'custom_todo_status' => $todo['status'],
                'vendor_id' => $todo['vendor_id'] ?? null,
                'vendor_name' => $todo['vendor_name'] ?? null,
                'original_reference_type' => $todo['reference_type'],
                'original_reference_id' => $todo['reference_id'],
                'assigned_to' => $todo['assigned_to'] ?? null,
                'assigned_to_name' => $todo['assigned_to_name'] ?? null
            ];
        }

        return $items;
    }

    /**
     * SOURCE 8: Expiring Contracts
     * Contracts from vendor_documents that are expiring within 90 days or already expired.
     * Procurement needs to know about these so they can get renewals rolling.
     */
    public function getExpiringContracts(): array
    {
        $items = [];
        $expiringContracts = $this->db->fetchAll("
            SELECT vd.id, vd.contract_name, vd.contract_type, vd.contract_expiration_date,
                   vd.vendor_request_id,
                   r.vendor_name,
                   DATEDIFF(vd.contract_expiration_date, NOW()) as days_until_expiry
            FROM vendor_documents vd
            JOIN vendor_onboarding_requests r ON vd.vendor_request_id = r.id
            WHERE vd.document_type = 'contract'
              AND vd.is_active = 1
              AND vd.contract_expiration_date IS NOT NULL
              AND vd.contract_expiration_date <= DATE_ADD(NOW(), INTERVAL 90 DAY)
            ORDER BY vd.contract_expiration_date ASC
            LIMIT 100
        ");

        foreach ($expiringContracts as $contract) {
            $isExpired = $contract['days_until_expiry'] < 0;
            $contractName = $contract['contract_name'] ?: 'Unnamed Contract';
            $items[] = [
                'type' => 'contract_expiry',
                'type_label' => 'Contract Expiry',
                'priority' => $isExpired ? 1 : 2,
                'title' => $contract['vendor_name'],
                'description' => $isExpired
                    ? $contractName . ' expired ' . abs($contract['days_until_expiry']) . ' days ago'
                    : $contractName . ' expires in ' . $contract['days_until_expiry'] . ' days',
                'link' => 'procurement-contracts.php',
                'reference_type' => 'vendor_onboarding_requests',
                'reference_id' => $contract['vendor_request_id'],
                'badge' => $isExpired ? 'Expired' : 'Expiring Soon',
                'badge_color' => $isExpired ? '#dc2626' : '#f59e0b',
                'date' => $contract['contract_expiration_date'],
                'contract_document_id' => $contract['id'],
                'contract_name' => $contractName,
                'contract_type' => $contract['contract_type'] ?? 'N/A',
            ];
        }

        return $items;
    }

    /**
     * SOURCE 9: Fourth Parties Seen in DNS
     * Tier 1 vendors only. What the first round found is one item for all of them; later a vendor gets its own item
     * when a new service shows up. An item goes away when every finding was added or dismissed.
     */
    public function getFourthPartiesToReview(): array
    {
        try {
            $waiting = array_filter((new FourthPartyService($this->db))->waiting(), fn($w) => $w['tier'] === '1');
        } catch (Exception $e) {
            error_log('Fourth parties to review: ' . $e->getMessage()); // the tables come with the next update of the database
            return [];
        }
        $base = ['type' => 'fourth_party', 'type_label' => 'Fourth Parties', 'priority' => 3, 'badge_color' => '#0e7490'];
        $items = [];
        $first = array_filter($waiting, fn($w) => $w['old'] > 0);
        if ($first) {
            $n = array_sum(array_column($first, 'old'));
            $items[] = $base + [
                'title' => count($first) . (count($first) === 1 ? ' Tier 1 vendor has' : ' Tier 1 vendors have') . ' fourth parties to review',
                'description' => $n . ($n === 1 ? ' service was' : ' services were') . ' seen in public DNS records and not decided yet. Add each one to the vendor\'s subprocessors or dismiss it.',
                'link' => 'fourth-party-risk.php?mode=subprocessors&view=dns&d_c=high&d_t=1',
                'reference_type' => FourthPartyService::ITEM_FIRST,
                'reference_id' => 1,
                'badge' => 'Review',
                'date' => null
            ];
        }
        foreach ($waiting as $vendorId => $w) {
            $n = count($w['new']);
            if (!$n) continue;
            $items[] = $base + [
                'title' => $w['name'],
                'description' => ($n === 1 ? 'New fourth party' : $n . ' new fourth parties') . ' seen in DNS: ' . implode(', ', array_slice($w['new'], 0, 10)) . ($n > 10 ? ', ...' : '')
                    . '. Add to the vendor\'s subprocessors or dismiss.',
                'link' => 'vendor-onboarding.php?id=' . $vendorId . '&tab=subprocessors',
                'reference_type' => FourthPartyService::ITEM_VENDOR,
                'reference_id' => $vendorId,
                'badge' => 'New',
                'date' => null,
                'vendor_id' => $vendorId,
                'vendor_name' => $w['name']
            ];
        }
        return $items;
    }

    /**
     * Reassign a case (cyber_todo_activity) to a different user.
     * Returns the updated case data for email notification purposes.
     */
    public function reassignCase(int $activityId, int $newAssigneeId, int $userId): ?array
    {
        $this->db->query(
            "UPDATE cyber_todo_activities SET assigned_to = :assigned_to, updated_at = NOW() WHERE id = :id",
            [':assigned_to' => $newAssigneeId, ':id' => $activityId]
        );

        return $this->db->fetchOne(
            "SELECT a.*, u.full_name as assigned_to_name, u.email as assigned_to_email, v.vendor_name
             FROM cyber_todo_activities a
             LEFT JOIN users u ON a.assigned_to = u.id
             LEFT JOIN vendor_onboarding_requests v ON a.reference_type = 'vendor_onboarding_requests' AND a.reference_id = v.id
             WHERE a.id = :id",
            [':id' => $activityId]
        );
    }
}
