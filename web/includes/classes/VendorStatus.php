<?php
/**
 * One place that changes the status of a vendor request, so every screen that does it (vendor page, vendor list,
 * procurement update) leaves the same dates, audit entry and follow-up behind.
 *
 * The caller checks the user's right first. This class checks that the step is allowed from the current status.
 */
class VendorStatus
{
    /** Status => the statuses it may be set from. */
    public const FROM = [
        'in_review'  => ['submitted', 'approved', 'inactive', 'rejected'],
        'approved'   => ['draft', 'submitted', 'in_review', 'inactive'],
        'evaluation' => ['draft', 'submitted', 'in_review', 'ai_review', 'rejected'],
        'rejected'   => ['submitted', 'in_review', 'ai_review', 'evaluation'],
    ];

    /** Vendor number of an approved or evaluated vendor until procurement gives it one. Many vendors share it. */
    public const PLACEHOLDER_VENDOR_ID = 99999;

    /** Status => audit action. */
    private const AUDIT = [
        'in_review' => 'vendor_set_in_review', 'approved' => 'vendor_approve', 'evaluation' => 'vendor_evaluation',
        'rejected' => 'vendor_reject',
    ];

    public static function canSet(string $from, string $to): bool
    {
        return in_array($from, self::FROM[$to] ?? [], true);
    }

    /**
     * Sets the status. Returns 'ok', 'not_found' or 'status_changed' (the current status does not allow the step, or
     * someone else changed it first). $from widens the allowed statuses, $auditAs replaces the audit action.
     */
    public static function set(Database $db, Auth $auth, int $userId, int $requestId, string $status, ?array $from = null, ?string $auditAs = null): string
    {
        $row = $db->fetchOne('SELECT vendor_name, vendor_id, status FROM vendor_onboarding_requests WHERE id = :id', [':id' => $requestId]);
        if (!$row) return 'not_found';
        if (!in_array($row['status'], $from ?? (self::FROM[$status] ?? []), true)) return 'status_changed';

        $data = ['status' => $status];
        if ($status === 'approved') {
            $data['submitted_at'] = date('Y-m-d H:i:s');
            $data['last_annual_review_due'] = date('Y-m-d', strtotime('+365 days'));
        }
        // An approved or evaluated vendor always has a vendor number; this one is the placeholder.
        if (in_array($status, ['approved', 'evaluation'], true) && empty($row['vendor_id'])) $data['vendor_id'] = self::PLACEHOLDER_VENDOR_ID;
        if ($status === 'inactive') {
            $data['marked_inactive_at'] = date('Y-m-d H:i:s');
            $data['marked_inactive_by'] = $userId;
        }

        $set = $params = [];
        foreach ($data as $col => $val) {
            $set[] = "`$col` = :$col";
            $params[":$col"] = $val;
        }
        // The status is matched again, so two people deciding at the same time cannot both succeed.
        $done = $db->query(
            'UPDATE vendor_onboarding_requests SET ' . implode(', ', $set) . ' WHERE id = :id AND status = :was',
            $params + [':id' => $requestId, ':was' => $row['status']]
        );
        if ($done->rowCount() < 1) return 'status_changed';

        $new = ['status' => $status, 'vendor_name' => $row['vendor_name'] ?? ''];
        if ($status === 'approved') $new['review_due'] = $data['last_annual_review_due'];
        $auth->audit($userId, $auditAs ?? self::AUDIT[$status] ?? 'vendor_status_change', 'vendor_onboarding_requests', $requestId, [
            'old' => ['status' => $row['status']],
            'new' => $new,
        ]);

        if ($status === 'approved') {
            // Workflow rules "When a vendor is approved": create and send their assessments.
            try {
                require_once __DIR__ . '/VendorAssessmentService.php';
                (new VendorAssessmentService())->processVendorApprovedTriggers($requestId, $userId);
            } catch (Throwable $e) {
                error_log('Vendor-approved workflow rules failed for vendor ' . $requestId . ': ' . $e->getMessage());
            }
        }
        return 'ok';
    }
}
