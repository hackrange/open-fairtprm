<?php
/**
 * CLM: the one thing to do next on a contract, for the person looking at it.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Plain rules over facts the contract page has already worked out; nothing is read or changed here. It only points
 * the way: every step it names is checked again by the action itself, and any other order stays possible.
 */
class ContractNextStep
{
    /**
     * $f: uid, status, legal (manages contracts), upload (may add a version), portal (may send to the other party),
     * to_legal (may hand over to Legal), newest (version number, 0 = none), waits (ContractTimeline::waits), theirs
     * (tracked changes of the other party still open), drafts, ai (null = not offered, else whether the newest version
     * was reviewed), final (null = not required, else whether it passed), rules (approval rules apply), approved (the
     * newest version is approved and that still stands), sent (a version went to the other party), block (why it cannot
     * be sent for signature, '' = it can), notice (days left to give notice with nothing decided, null = none).
     * Returns [step, where to go (an element of the page, or another page), number for the text or null, mine], or null when there is nothing to say.
     */
    public static function find(array $f): ?array
    {
        $kinds = array_column($f['waits'], 'kind');
        foreach ($f['waits'] as $w) {
            if ($w['user_id'] !== (int)$f['uid'] || !$f['uid']) continue;
            if ($w['kind'] === 'approve') return ['approve', 'approvals', $f['newest'], true];
            if ($w['kind'] === 'sign') return ['sign', 'signatures-pending.php?s=' . (int)$w['ref'] . '#saSign', null, true];
        }
        if (in_array($f['status'], ContractService::CLOSED, true)) {
            return $f['status'] === 'executed' && $f['legal'] && $f['notice'] !== null ? ['renew', 'renewal', $f['notice'], true] : null;
        }
        $wait = $f['waits'] ? ['wait', 'timeline', null, false] : null;
        if (!$f['newest']) return $f['upload'] ? ['upload', 'uploadForm', null, true] : $wait;
        if (!$f['legal']) return $f['to_legal'] ? ['to_legal', 'statusCard', $f['newest'], true] : $wait;

        if (in_array('replace', $kinds, true)) return ['replace', 'duties', null, true];
        if (in_array('agreed', $kinds, true)) return ['agreed', 'clmAgreed', null, true];
        if ($f['status'] === 'ready_for_signature') {
            if (array_intersect(['sign', 'sign_service'], $kinds)) return $wait;
            return $f['block'] === '' ? ['send', 'signSend', $f['newest'], true] : ['blocked', 'signatures', null, true];
        }
        if (in_array('rejected', $kinds, true)) return ['rejected', 'approvals', $f['newest'], true];
        if ($f['theirs'] > 0) return ['theirs', 'theirChanges', $f['theirs'], true];
        // Asked for approval, or approved: leftover drafts no longer are the next thing to do.
        if ($f['drafts'] > 0 && !$f['approved'] && !in_array('approve', $kinds, true)) return ['drafts', 'aiDrafts', $f['drafts'], true];
        $reply = in_array('reply', $kinds, true);
        // Someone else has to act first, unless the other party has already answered.
        if (!$reply && array_intersect($kinds, ['approve', 'portal', 'sign', 'sign_service'])) return $wait;
        if ($f['ai'] === false && !$f['approved']) return ['review', 'aiReview', $f['newest'], true];
        // Not seen by the other party yet: that comes before approval and signature.
        if (!$reply && !$f['sent'] && !$f['approved'] && $f['status'] !== 'approval' && $f['portal']) return ['share', 'portalShare', $f['newest'], true];
        if ($f['final'] === false) return ['final', 'finalReview', $f['newest'], true];
        if (!$f['approved'] && ($f['rules'] || $f['status'] === 'approval')) return ['ask', 'apRequestForm', $f['newest'], true];
        return ['lock', 'statusCard', $f['newest'], true];
    }
}
