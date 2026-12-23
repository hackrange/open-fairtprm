<?php
declare(strict_types=1);

/**
 * Dashboard Data Assembler - The stats-gathering engine behind Mission Control
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Consolidates all the dashboard queries that used to live inline in index.php.
 * Each method is a self-contained data source: SRS stats, cyber todo items,
 * annual review countdowns, request counts, etc. Everything returns nice clean
 * arrays ready for the template to chew on. Wrapped in try/catch everywhere
 * because tables might not exist yet during fresh installs, and we'd rather
 * show a dashboard with zeros than a stack trace.
 */
class DashboardData
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * SRS Stats for the dashboard cards.
     * Returns vendor count, average score, and rescore-needed count.
     * Wrapped in a safety blanket because the SRS tables might not exist yet.
     */
    public function getSRSStats(SRSService $srsService): array
    {
        $stats = ['vendors_with_scores' => 0, 'avg_score' => 0, 'needs_rescore' => 0];

        if (!$srsService->isAvailable()) {
            return $stats;
        }

        try {
            $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM vendor_onboarding_requests WHERE current_srs_score IS NOT NULL");
            $stats['vendors_with_scores'] = $result['count'] ?? 0;

            $result = $this->db->fetchOne("SELECT AVG(current_srs_score) as avg FROM vendor_onboarding_requests WHERE current_srs_score IS NOT NULL");
            $stats['avg_score'] = round((float)($result['avg'] ?? 0));

            $needsRescore = $srsService->getVendorsNeedingRescore(100);
            $stats['needs_rescore'] = count($needsRescore);
        } catch (\Exception $e) {
            // SRS tables may not exist yet -- no biggie
        }

        return $stats;
    }

    /**
     * The open Cyber To-Do items for the dashboard widget and the sidebar badge: the same list as the Cyber To-Do page.
     */
    public function getCyberTodoItems(?SRSService $srsService = null): array
    {
        try {
            return (new CyberTodoService($this->db, $srsService ?? new SRSService()))->openItems();
        } catch (\Throwable $e) {
            error_log('Cyber To-Do error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Annual review countdown -- vendors due within 30 days or already overdue.
     * Because nothing says "compliance" like a big scary number on the dashboard.
     */
    public function getAnnualReviewCount(array $user, bool $canReadAll, bool $canReadAssigned): int
    {
        try {
            $today = date('Y-m-d');
            $thirtyDaysFromNow = date('Y-m-d', strtotime('+30 days'));

            $params = [':cutoff_due' => $thirtyDaysFromNow, ':status' => 'approved'];
            $whereConditions = ['r.status = :status'];

            if (!$canReadAll && $canReadAssigned) {
                $whereConditions[] = "EXISTS (
                    SELECT 1 FROM vendor_onboarding_stakeholders s
                    WHERE s.request_id = r.id AND s.user_id = :user_id
                )";
                $params[':user_id'] = $user['id'];
            }

            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

            $countQuery = "
                SELECT COUNT(*) as count
                FROM vendor_onboarding_requests r
                {$whereClause}
                AND (
                    (r.last_annual_review_due IS NOT NULL AND r.last_annual_review_due <= :cutoff_due)
                    OR
                    (r.last_annual_review_due IS NULL AND r.last_annual_review IS NOT NULL
                     AND DATE_ADD(r.last_annual_review, INTERVAL 365 DAY) <= :cutoff_review)
                    OR
                    (r.last_annual_review_due IS NULL AND r.last_annual_review IS NULL
                     AND r.submitted_at IS NOT NULL
                     AND DATE_ADD(r.submitted_at, INTERVAL 365 DAY) <= :cutoff_submit)
                )
            ";
            $params[':cutoff_review'] = $thirtyDaysFromNow;
            $params[':cutoff_submit'] = $thirtyDaysFromNow;

            $result = $this->db->fetchOne($countQuery, $params);
            return $result['count'] ?? 0;
        } catch (\Exception $e) {
            error_log('Annual review count error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Stakeholder-specific annual review count.
     * These folks only see vendors they're assigned to, not the whole enchilada.
     */
    public function getStakeholderAnnualReviewCount(int $userId): int
    {
        try {
            $thirtyDaysFromNow = date('Y-m-d', strtotime('+30 days'));

            $result = $this->db->fetchOne("
                SELECT COUNT(*) as count
                FROM vendor_onboarding_requests r
                WHERE r.status = :status
                AND EXISTS (
                    SELECT 1 FROM vendor_onboarding_stakeholders s
                    WHERE s.request_id = r.id AND s.user_id = :user_id
                )
                AND (
                    (r.last_annual_review_due IS NOT NULL AND r.last_annual_review_due <= :cutoff_due)
                    OR
                    (r.last_annual_review_due IS NULL AND r.last_annual_review IS NOT NULL
                     AND DATE_ADD(r.last_annual_review, INTERVAL 365 DAY) <= :cutoff_review)
                    OR
                    (r.last_annual_review_due IS NULL AND r.last_annual_review IS NULL
                     AND r.submitted_at IS NOT NULL
                     AND DATE_ADD(r.submitted_at, INTERVAL 365 DAY) <= :cutoff_submit)
                )
            ", [
                ':status' => 'approved',
                ':user_id' => $userId,
                ':cutoff_due' => $thirtyDaysFromNow,
                ':cutoff_review' => $thirtyDaysFromNow,
                ':cutoff_submit' => $thirtyDaysFromNow
            ]);
            return $result['count'] ?? 0;
        } catch (\Exception $e) {
            error_log('Stakeholder annual review count error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Expiring contracts count for the Procurement sidebar badge.
     * Returns the number of active contracts expiring within 90 days or already expired.
     */
    public function getExpiringContractsCount(): int
    {
        try {
            $result = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM vendor_documents
                 WHERE document_type = 'contract' AND is_active = 1
                 AND contract_expiration_date IS NOT NULL
                 AND contract_expiration_date <= DATE_ADD(NOW(), INTERVAL 90 DAY)"
            );
            return intval($result['count'] ?? 0);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Request counts for sidebar badges.
     * Everyone loves badge counters. They're like unread emails
     * but for vendor risk management.
     */
    public function getRequestCounts(int $userId): array
    {
        $counts = [
            'pending' => 0,
            'drafts' => 0,
            'approved' => 0,
            'tasks' => 0
        ];

        try {
            $result = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM vendor_onboarding_requests WHERE created_by = :user_id AND status IN ('submitted', 'in_review')",
                [':user_id' => $userId]
            );
            $counts['pending'] = $result['count'] ?? 0;

            $result = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM vendor_onboarding_requests WHERE created_by = :user_id AND status = 'draft'",
                [':user_id' => $userId]
            );
            $counts['drafts'] = $result['count'] ?? 0;

            $result = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM vendor_onboarding_requests WHERE created_by = :user_id AND status = 'approved'",
                [':user_id' => $userId]
            );
            $counts['approved'] = $result['count'] ?? 0;
        } catch (\Exception $e) {
            // Tables may not exist yet
        }

        return $counts;
    }

    /**
     * Vendor assessment task count with permission-based filtering.
     * Determines what assessments the user can see based on ACL.
     */
    public function getVendorTaskCount(int $userId, bool $canReadAll, bool $canReadOwn, bool $canReadAssigned): int
    {
        try {
            $where = [];
            $params = [];

            if ($canReadAll) {
                // Can see everything -- living the dream
            } elseif ($canReadOwn && $canReadAssigned) {
                $where[] = "(va.created_by = :task_user_id OR EXISTS (
                    SELECT 1 FROM vendor_onboarding_stakeholders s
                    WHERE s.request_id = va.vendor_request_id AND s.user_id = :task_user_id2
                ))";
                $params[':task_user_id'] = $userId;
                $params[':task_user_id2'] = $userId;
            } elseif ($canReadOwn) {
                $where[] = "va.created_by = :task_user_id";
                $params[':task_user_id'] = $userId;
            } elseif ($canReadAssigned) {
                $where[] = "EXISTS (
                    SELECT 1 FROM vendor_onboarding_stakeholders s
                    INNER JOIN vendor_onboarding_requests vor ON s.request_id = vor.id
                    WHERE va.vendor_request_id = vor.id AND s.user_id = :task_user_id
                )";
                $params[':task_user_id'] = $userId;
            }

            $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
            $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM vendor_assessments va {$whereClause}", $params);
            return $result['count'] ?? 0;
        } catch (\Exception $e) {
            return 0;
        }
    }
}
