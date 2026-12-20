<?php
// shadow-saas.php: Helpers: score display, onboarding a row, Grip write-back and sanction sync. Included in place; runs
// in the page's scope.
function displayUpguardScore(int $rawScore, string $mode, int $maxScore): string
{
    if ($mode === 'percentage') {
        $pct = $maxScore > 0 ? (int)floor(($rawScore / $maxScore) * 100) : 0;
        return $pct . '%';
    }
    return (string)$rawScore;
}

function calculateAvgGrade(?int $avgScore, array $shodanConfig): ?string
{
    if ($avgScore === null) return null;
    $aMin = (int)($shodanConfig['grade_a_min'] ?? 90);
    $bMin = (int)($shodanConfig['grade_b_min'] ?? 75);
    $cMin = (int)($shodanConfig['grade_c_min'] ?? 60);
    $dMin = (int)($shodanConfig['grade_d_min'] ?? 40);
    if ($avgScore >= $aMin) return 'A';
    if ($avgScore >= $bMin) return 'B';
    if ($avgScore >= $cMin) return 'C';
    if ($avgScore >= $dMin) return 'D';
    return 'F';
}

function formatBytes($bytes) {
    if ($bytes === 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = floor(log($bytes, 1024));
    $i = min($i, count($units) - 1);
    return round($bytes / pow(1024, $i), 1) . ' ' . $units[$i];
}

function computeAvgScore($entry, $shodanColumnsExist, $upguardMaxScore): ?int
{
    $srs = !empty($entry['current_srs_score']) ? (int)$entry['current_srs_score'] : 0;
    $shodan = ($shodanColumnsExist && !empty($entry['current_shodan_score'])) ? (int)$entry['current_shodan_score'] : 0;
    $srsNorm = $srs > 0 ? (int)floor($srs / max(1, $upguardMaxScore) * 100) : 0;
    if ($srsNorm > 0 && $shodan > 0) return (int)round(($srsNorm + $shodan) / 2);
    if ($srsNorm > 0) return $srsNorm;
    if ($shodan > 0) return $shodan;
    return null;
}

/**
 * SQL for the Avg Score column, the same arithmetic as computeAvgScore(): the
 * UpGuard score normalized to 0-100 and the Shodan score, averaged when both
 * are present, else whichever exists, else NULL. $upguardMaxScore is an int
 * from config, cast here, so nothing user-supplied reaches the SQL.
 */
function shadowSaasAvgScoreSql(bool $shodanColumnsExist, int $upguardMaxScore): string
{
    $max = max(1, (int)$upguardMaxScore);
    $srs = "(CASE WHEN COALESCE(s.current_srs_score, 0) > 0 THEN FLOOR(s.current_srs_score / {$max} * 100) ELSE 0 END)";
    if (!$shodanColumnsExist) return "(CASE WHEN {$srs} > 0 THEN {$srs} ELSE NULL END)";
    $sho = "COALESCE(s.current_shodan_score, 0)";
    return "(CASE WHEN {$srs} > 0 AND {$sho} > 0 THEN ROUND(({$srs} + {$sho}) / 2)"
         . " WHEN {$srs} > 0 THEN {$srs} WHEN {$sho} > 0 THEN {$sho} ELSE NULL END)";
}

/**
 * Onboard a shadow_saas row into vendor_onboarding_requests, deleting the
 * shadow_saas row on success. Mirrors the long-form logic from the
 * onboard_selected POST handler so the Allow button and bulk Onboard share
 * one code path. Caller is expected to have already verified $entry is a
 * non-empty row from shadow_saas. Returns the new vendor_onboarding_requests
 * id, or throws on insert failure.
 */
function onboardShadowSaasRow($db, array $entry, int $userId): int
{
    $onboardData = shadowSaasOnboardDraftData($entry, $userId);

    $vendorId = $db->insert('vendor_onboarding_requests', $onboardData);
    $db->query("DELETE FROM shadow_saas WHERE id = ?", [(int)$entry['id']]);

    // Carry the Grip telemetry onto the vendor ("SaaS Data" tab). Without this
    // the vendor shows only the privacy review until the next sync matches it.
    if (($entry['source'] ?? '') === 'grip' && !empty($entry['grip_id'])) {
        try {
            shadowSaasGrip()->stampVendorFromApp((int)$vendorId, (string)$entry['grip_id']);
        } catch (Throwable $e) {
            error_log('Shadow SaaS onboard Grip data for vendor ' . $vendorId . ' failed: ' . $e->getMessage());
        }
    }

    if (!empty($entry['vendor_domain'])) {
        try {
            require_once __DIR__ . '/../../classes/FaviconService.php';
            $favService = new FaviconService();
            $favicon = $favService->fetchFavicon($entry['vendor_domain']);
            if ($favicon) {
                $db->query(
                    'UPDATE vendor_onboarding_requests SET vendor_favicon = ?, vendor_favicon_mime = ? WHERE id = ?',
                    [$favicon['data'], $favicon['mime'], $vendorId]
                );
            }
        } catch (Exception $e) {
            // Non-critical
        }
    }

    return (int)$vendorId;
}

/**
 * Bulk actions write at most this many sanction changes to Grip inside the
 * request (each is a round trip); the rest are queued on the row and written by
 * the Grip discovery job (every 15 minutes) or the next full sync.
 */
const SHADOW_SAAS_GRIP_INLINE_WRITES = 25;

/** One GripService per request, loaded on first use. */
function shadowSaasGrip(): GripService
{
    static $grip = null;
    if ($grip === null) {
        require_once __DIR__ . '/../../classes/GripService.php';
        $grip = new GripService();
    }
    return $grip;
}

/**
 * Push FairTPRM's labels (and, for an onboarded vendor, the relationship
 * manager as primary contact) for a Grip row right after a local change, so
 * Grip does not wait for the next sync. No-op unless write-back is enabled.
 */
function gripWritebackForRow(array $entry): void
{
    if (($entry['source'] ?? '') !== 'grip' || empty($entry['grip_id'])) return;
    try {
        $grip = shadowSaasGrip();
        if ($grip->writebackEnabled()) $grip->applyWriteback((string)$entry['grip_id']);
    } catch (Throwable $e) {
        error_log('Shadow SaaS Grip write-back for ' . $entry['grip_id'] . ' failed: ' . $e->getMessage());
    }
}

/**
 * After a Grip-sourced row is onboarded, mark the app Sanctioned in Grip so the
 * two systems agree. Best effort: the vendor is already onboarded, so a Grip
 * failure is reported and audited, never rolled back. Returns null when there
 * is nothing to do (not a Grip row, Grip off, already sanctioned), true on
 * success, or the error string.
 */
function sanctionOnboardedInGrip(array $entry, int $vendorId, array $user, $auth)
{
    if (($entry['source'] ?? '') !== 'grip' || empty($entry['grip_id'])) return null;
    if (($entry['grip_sanction_tag'] ?? '') === 'sanctioned') return null;
    $grip = shadowSaasGrip();
    if (!$grip->isEnabled()) return null;

    $who = trim((string)($user['full_name'] ?? '')) ?: (string)($user['username'] ?? ('user #' . (int)$user['id']));
    $res = $grip->setSanctionState(
        (string)$entry['grip_id'],
        'Sanctioned',
        'Onboarded to FairTPRM as vendor #' . $vendorId . ' by ' . $who
    );
    $auth->audit($user['id'], 'shadow_saas_grip_sanction', 'vendor_onboarding_requests', $vendorId, [
        'new' => [
            'grip_id' => (string)$entry['grip_id'],
            'state'   => 'Sanctioned',
            'success' => $res['success'],
            'error'   => $res['error'],
        ],
    ]);
    return $res['success'] ? true : $res['error'];
}

/**
 * Keep Grip's sanction state in step with a local Shadow SaaS decision:
 * Dismiss -> Tolerated, Restore -> UnderReview (lands back in Pending),
 * Deny -> NotSanctioned (Unsanctioned in Grip). Best
 * effort like sanctionOnboardedInGrip(): the local change stands even if Grip
 * refuses. Returns null when there is nothing to do (not a Grip row, Grip off,
 * already in that state), true on success, or the error string.
 */
function setGripSanctionForRow(array $entry, string $state, string $comment, array $user, $auth)
{
    static $tags = ['Tolerated' => 'tolerated', 'UnderReview' => 'under review', 'NotSanctioned' => 'unsanctioned'];
    if (($entry['source'] ?? '') !== 'grip' || empty($entry['grip_id'])) return null;
    if (($entry['grip_sanction_tag'] ?? '') === ($tags[$state] ?? '')) return null;
    $grip = shadowSaasGrip();
    if (!$grip->isEnabled()) return null;

    $who = trim((string)($user['full_name'] ?? '')) ?: (string)($user['username'] ?? ('user #' . (int)$user['id']));
    $res = $grip->setSanctionState((string)$entry['grip_id'], $state, $comment . ' by ' . $who);
    $auth->audit($user['id'], 'shadow_saas_grip_sanction', 'shadow_saas', (int)$entry['id'], [
        'new' => [
            'grip_id' => (string)$entry['grip_id'],
            'state'   => $state,
            'success' => $res['success'],
            'error'   => $res['error'],
        ],
    ]);
    return $res['success'] ? true : $res['error'];
}
