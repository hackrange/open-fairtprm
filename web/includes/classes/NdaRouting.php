<?php
/**
 * NdaRouting - what happens next with an NDA someone filled in: hold, Legal review, a check of the signer, or on to signing.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Every fact is worked out on the server. One that is missing, or anything but true, counts as not true. The answer
 * allows nothing by itself: whoever acts on it checks access and state again.
 */
class NdaRouting
{
    const HOLD = 'hold';
    const REVIEW = 'legal_review';
    const AUTHORITY = 'authority_check';
    const CLEAR = 'standard_clearance';

    const MUST_HOLD = ['verified_identity', 'valid_session', 'correct_subject', 'current_revision', 'active_relationship', 'safe_artifact', 'eligible_template'];
    const MUST_REVIEW = ['standard_text', 'approved_fields_only', 'complete_comparison', 'no_returned_file', 'never_negotiated', 'no_unresolved_questions',
                         'no_unresolved_comments', 'no_special_conditions', 'known_jurisdiction', 'policy_allows_standard', 'identified_parties'];

    /** ['route' => one of the above, 'reasons' => the facts that are missing] */
    public static function evaluate(array $facts): array
    {
        if (!in_array($facts['track'] ?? null, ['vendor_mnda', 'employee_nda'], true)) return ['route' => self::HOLD, 'reasons' => ['unknown_track']];
        $missing = fn(array $keys) => array_values(array_filter($keys, fn($k) => ($facts[$k] ?? null) !== true));
        if ($no = $missing(self::MUST_HOLD)) return ['route' => self::HOLD, 'reasons' => $no];
        if ($no = $missing(self::MUST_REVIEW)) return ['route' => self::REVIEW, 'reasons' => $no];
        if ($no = $missing(['signer_authority_verified'])) return ['route' => self::AUTHORITY, 'reasons' => $no];
        return ['route' => self::CLEAR, 'reasons' => []];
    }
}
