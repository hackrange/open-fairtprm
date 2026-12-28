<?php
// Legal contract page: helper functions used by the cards. Loaded once, before the page renders.
/** One checked signature, as a line for people. */
function clmSigLine(array $g): string
{
    $who = trim($g['subject'] . ($g['organization'] !== '' && $g['organization'] !== $g['subject'] ? ', ' . $g['organization'] : ''), ', ');
    if ($g['timestamp']) $who = t('contracts.ext_sig_timestamp', $who !== '' ? $who : '-');
    $bits = [$who !== '' ? $who : t('contracts.ext_sig_unknown')];
    if ($g['issuer'] !== '') $bits[] = t('contracts.ext_sig_issuer', $g['issuer']);
    if ($g['signed_at'] !== '') $bits[] = t('contracts.ext_sig_at', $g['signed_at']);
    $bits[] = t($g['integrity'] === 'ok' ? 'contracts.ext_sig_intact' : ($g['integrity'] === 'unsupported' ? 'contracts.ext_sig_unsupported' : 'contracts.ext_sig_broken'));
    $bits[] = t($g['trusted'] ? 'contracts.ext_sig_trusted' : 'contracts.ext_sig_untrusted');
    if ($g['cert_expired']) $bits[] = t('contracts.ext_sig_expired', $g['valid_to']);
    return implode(' · ', $bits);
}

function clmSegs(array $segs): string
{
    $h = '';
    foreach ($segs as [$op, $text]) {
        if ($op === '+') $h .= '<ins>' . e($text) . '</ins>';
        elseif ($op === '-') $h .= '<del>' . e($text) . '</del>';
        else $h .= e($text);
    }
    return $h;
}

function clmRiskText(string $code): string
{
    if (str_starts_with($code, 'field_')) return t('contracts.risk_field', strtoupper(substr($code, 6)));
    if (str_starts_with($code, 'external_')) return t('contracts.risk_external', substr($code, 9));
    if (in_array($code, ['embedded_objects', 'alt_chunk', 'protected'], true)) return t('contracts.risk_' . $code);
    return $code;
}

/** One insurance gap in words. */
function clmCoiGap(array $g): string
{
    $money = fn($v) => '$' . number_format((float)$v, 0);
    return isset($g['coverage'])
        ? t('contracts.coi_gap_' . $g['code'], t('contracts.coi_cov_' . $g['coverage']), $money($g['need']), $money($g['have'] ?? 0))
        : t('contracts.coi_gap_' . $g['code'], (string)($g['date'] ?? ''));
}

/** Stored duty and cause codes, limited to the ones that have a label. */
function clmDutyKey($v): string
{
    return in_array($v, ContractIdentityService::KINDS, true) ? (string)$v : 'approval';
}

function clmCauseKey($v): string
{
    return in_array($v, ['deactivated', 'deleted', 'entitlement'], true) ? (string)$v : 'deactivated';
}

function clmEventText(array $ev, array $userNames): string
{
    $d = json_decode((string)$ev['detail'], true) ?: [];
    switch ($ev['event']) {
        case 'created': return t('contracts.ev_created', (string)($d['title'] ?? ''));
        case 'status_changed':
            $s = t('contracts.ev_status', t('contracts.status_' . ($d['from'] ?? '')), t('contracts.status_' . ($d['to'] ?? '')));
            if (isset($d['signature_version'])) $s .= ' ' . t('contracts.ev_signature_version', (int)$d['signature_version']);
            if (!empty($d['unlocked_version_id'])) $s .= ' ' . t('contracts.ev_unlocked');
            if (($d['final_review'] ?? '') === 'passed') $s .= ' ' . t('contracts.ev_final_passed');
            if (!empty($d['approval_package'])) $s .= ' ' . t('contracts.ev_ap_passed');
            if (!empty($d['note'])) $s .= ': ' . $d['note'];
            if (($d['final_review'] ?? '') === 'overridden') $s .= ' ' . t('contracts.ev_final_overridden', (string)($d['final_override'] ?? ''));
            if (($d['execution'] ?? '') === 'exception') $s .= ' ' . t('contracts.ev_exec_exception', (string)($d['execution_reason'] ?? ''));
            return $s;
        case 'approval_requested':
            return t('contracts.ev_ap_requested', (int)($d['version'] ?? 0), implode(', ', array_map(fn($u) => (string)($userNames[(int)$u] ?? ('#' . (int)$u)), (array)($d['approvers'] ?? []))));
        case 'approval_approved': return t('contracts.ev_ap_approved', (int)($d['version'] ?? 0)) . (!empty($d['comment']) ? ': ' . $d['comment'] : '');
        case 'approval_rejected': return t('contracts.ev_ap_rejected', (int)($d['version'] ?? 0), (string)($d['comment'] ?? ''));
        case 'approval_withdrawn': return t('contracts.ev_ap_withdrawn', (string)($d['reason'] ?? ''));
        case 'docusign_requested': return t('contracts.ev_ds_requested', (int)($d['version'] ?? 0), (int)($d['signers'] ?? 0));
        case 'docusign_sent': case 'docusign_delivered': case 'docusign_completed':
            return t('contracts.ev_ds_' . substr($ev['event'], 9), (string)($d['envelope'] ?? ''));
        case 'docusign_declined': case 'docusign_voided':
            return t('contracts.ev_ds_' . substr($ev['event'], 9), (string)($d['envelope'] ?? ''), ($d['reason'] ?? '') !== '' ? t('contracts.ds_reason', (string)$d['reason']) : '');
        case 'docusign_unrecorded': return t('contracts.ev_ds_unrecorded', (string)($d['envelope'] ?? ''));
        case 'docusign_failed': return t('contracts.ev_ds_failed', preg_replace('/[^A-Za-z0-9_. ]/', '', (string)($d['error'] ?? '')));
        case 'adobesign_requested': return t('contracts.ev_as_requested', (int)($d['version'] ?? 0), (int)($d['signers'] ?? 0));
        case 'adobesign_sent': case 'adobesign_completed': case 'adobesign_expired': case 'adobesign_unrecorded':
            return t('contracts.ev_as_' . substr($ev['event'], 10), (string)($d['agreement'] ?? ''));
        case 'adobesign_cancelled':
            $asWhy = (string)($d['reason'] ?? '');
            $asWhy = in_array($asWhy, ['declined', 'cancelled'], true) ? t('contracts.as_reason_' . $asWhy) : $asWhy;
            return t('contracts.ev_as_cancelled', (string)($d['agreement'] ?? ''), $asWhy !== '' ? t('contracts.ds_reason', $asWhy) : '');
        case 'adobesign_failed': return t('contracts.ev_as_failed', preg_replace('/[^A-Za-z0-9_. ]/', '', (string)($d['error'] ?? '')));
        case 'approval_step': return t('contracts.ev_ap_step', (int)($d['step'] ?? 0));
        case 'execution_corrected': return t('contracts.ev_exec_corrected', (string)($d['reason'] ?? ''));
        case 'execution_rescind_requested': return t('contracts.ev_exec_rescind_requested', (string)($d['reason'] ?? ''));
        case 'execution_rescind_dropped': return t('contracts.ev_exec_rescind_dropped');
        case 'execution_rescinded': return t('contracts.ev_exec_rescinded', (string)($d['reason'] ?? ''));
        case 'duty_unassigned':
            return t('contracts.ev_duty_unassigned', (string)($d['name'] ?? ''), t('contracts.duty_kind_' . clmDutyKey($d['duty'] ?? '')), t('contracts.duty_cause_' . clmCauseKey($d['cause'] ?? '')));
        case 'duty_reassigned':
            $dutyTo = (int)($d['user_id'] ?? 0);
            return $dutyTo
                ? t('contracts.ev_duty_reassigned', t('contracts.duty_kind_' . clmDutyKey($d['duty'] ?? '')), (string)($d['name'] ?? ''), (string)($userNames[$dutyTo] ?? ('#' . $dutyTo)))
                : t('contracts.ev_duty_closed', t('contracts.duty_kind_' . clmDutyKey($d['duty'] ?? '')), (string)($d['name'] ?? ''), (string)($d['note'] ?? ''));
        case 'approval_released':
            return t('contracts.ev_ap_released', (string)($userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0))), t('contracts.duty_cause_' . clmCauseKey($d['cause'] ?? '')));
        case 'approval_reassigned':
            return t('contracts.ev_ap_reassigned', (string)(($d['name'] ?? '') !== '' ? $d['name'] : ($userNames[(int)($d['from'] ?? 0)] ?? ('#' . (int)($d['from'] ?? 0)))),
                     (string)($userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0))));
        case 'access_restricted': return t('contracts.ev_acc_restricted', (string)($d['reason'] ?? ''));
        case 'access_unrestricted': return t('contracts.ev_acc_unrestricted', (string)($d['reason'] ?? ''));
        case 'activated': return t('contracts.ev_activated');
        case 'vendor_attributed': return t('contracts.ev_vendor_attributed', (string)($d['reason'] ?? '') !== '' ? (string)$d['reason'] : '-');
        case 'hold_placed': return t('contracts.ev_hold_placed');
        case 'hold_released': return t('contracts.ev_hold_released');
        case 'delete_requested': return t('contracts.ev_delete_requested', (string)($d['reason'] ?? ''));
        case 'delete_rejected': return t('contracts.ev_delete_rejected', (string)($d['note'] ?? ''));
        case 'delete_cancelled': return t('contracts.ev_delete_cancelled');
        case 'delete_expired': return t('contracts.ev_delete_expired');
        case 'imported': return t('contracts.ev_imported', (int)($d['batch'] ?? 0), (int)($d['row'] ?? 0), ((string)($d['external_ref'] ?? '')) ?: '-');
        case 'import_failed': return t('contracts.ev_import_failed', (int)($d['batch'] ?? 0), (int)($d['row'] ?? 0), t((string)($d['error'] ?? 'contracts.err_generic')));
        case 'access_read_given': return t('contracts.ev_access_read_given', (string)($userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0))),
            ContractService::localTime((string)($d['until'] ?? '')), (string)($d['reason'] ?? ''));
        case 'access_read_asked': return t('contracts.ev_access_read_asked', (string)($userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0))), (string)($d['reason'] ?? ''));
        case 'access_read_declined': return t('contracts.ev_access_read_declined', (string)($userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0))), (string)($d['note'] ?? ''));
        case 'access_read_ended': return t('contracts.ev_access_read_ended', (string)($userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0))));
        case 'access_granted': return t('contracts.ev_acc_granted', (string)($userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0))), (string)($d['reason'] ?? ''));
        case 'access_kept': return t('contracts.ev_acc_kept', (string)($userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0))));
        case 'legal_review_notified': return t('contracts.ev_portal_notified', (int)($d['sent'] ?? 0));
        case 'access_revoked': return t(($d['cause'] ?? '') === 'task_closed' ? 'contracts.ev_acc_task_ended' : 'contracts.ev_acc_revoked', (string)($userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0))));
        case 'access_exceptional': return t('contracts.ev_acc_exceptional', ContractService::localTime($d['until'] ?? null), (string)($d['reason'] ?? ''));
        case 'access_exceptional_reviewed':
            return t('contracts.ev_acc_exceptional_reviewed', (string)($userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0))), (string)($d['note'] ?? ''));
        case 'execution_reviewed':
            return t('contracts.ev_exec_reviewed') . (!empty($d['note']) ? ': ' . $d['note'] : '');
        case 'm365_sent': return t('contracts.ev_m365_sent', (int)($d['version'] ?? 0));
        case 'm365_returned': return t('contracts.ev_m365_returned', (int)($d['version'] ?? 0), (int)($d['from'] ?? 0));
        case 'm365_closed': return t('contracts.ev_m365_closed', (int)($d['version'] ?? 0));
        case 'clause_replaced': return t(!empty($d['edited']) ? 'contracts.ev_clause_replaced_edited' : 'contracts.ev_clause_replaced', (int)($d['version'] ?? 0), (string)($GLOBALS['clmPlaybook'][(string)($d['key'] ?? '')]['title'] ?? ($d['key'] ?? '')), (int)($d['from'] ?? 0));
        case 'pqc_checked': return t('contracts.ev_pqc_checked', PqcProbe::cleanHost((string)($d['host'] ?? '')), t('contracts.rb_res_' . (in_array($d['result'] ?? '', ['pqc', 'classical', 'refused', 'unreachable'], true) ? $d['result'] : 'unreachable')));
        case 'protections_added': return t('contracts.ev_protections_added', (int)($d['version'] ?? 0), (int)($d['from'] ?? 0), count((array)($d['keys'] ?? [])));
        case 'version_uploaded':
            return t('contracts.ev_version', (int)($d['version'] ?? 0), t('contracts.source_' . ($d['source'] ?? 'internal')), (string)($d['file'] ?? ''), substr((string)($d['sha256'] ?? ''), 0, 12));
        case 'downloaded': return t('contracts.ev_downloaded', (int)($d['version'] ?? 0));
        case 'redline_downloaded': return t('contracts.ev_redline', (int)($d['from'] ?? 0), (int)($d['to'] ?? 0));
        case 'pdf_downloaded': return t('contracts.ev_pdf', (int)($d['version'] ?? 0));
        case 'comment_visibility': return t($d['visibility'] === 'shared' ? 'contracts.ev_comment_shared' : 'contracts.ev_comment_internal', (int)($d['version'] ?? 0));
        case 'comment_added': return t('contracts.ev_comment_added', (int)($d['from'] ?? 0), (int)($d['version'] ?? 0));
        case 'note_added': return t('contracts.ev_note_added', (int)($d['version'] ?? 0));
        case 'external_copy': return t('contracts.ev_external_copy', (int)($d['version'] ?? 0), (int)($d['removed'] ?? 0), (int)($d['kept'] ?? 0));
        case 'changes_resolved': return !empty($d['proposed'])
            ? t('contracts.ev_resolved_proposed', (int)($d['from'] ?? 0), (int)($d['accepted'] ?? 0), (int)($d['rejected'] ?? 0), (int)$d['proposed'], (int)($d['reverted'] ?? 0), (int)($d['version'] ?? 0))
            : t('contracts.ev_resolved', (int)($d['from'] ?? 0), (int)($d['accepted'] ?? 0), (int)($d['rejected'] ?? 0), (int)($d['reverted'] ?? 0), (int)($d['version'] ?? 0));
        case 'portal_link_created': return t('contracts.ev_portal_created', (int)($d['version'] ?? 0), (string)($d['email'] ?? ''), ContractService::localTime($d['expires'] ?? null));
        case 'portal_link_emailed': return t('contracts.ev_portal_emailed', (string)($d['email'] ?? ''));
        case 'portal_link_email_failed': return t('contracts.ev_portal_email_failed', (string)($d['email'] ?? ''));
        case 'portal_link_revealed': return t('contracts.ev_portal_revealed', (string)($d['email'] ?? ''));
        case 'portal_link_revoked': return t('contracts.ev_portal_revoked', (string)($d['email'] ?? ''));
        case 'portal_code_sent': return t('contracts.ev_portal_code_sent');
        case 'portal_code_failed': return t('contracts.ev_portal_code_failed');
        case 'portal_mode': return t('contracts.ev_portal_mode', (string)($d['email'] ?? ''), t('contracts.portal_mode_' . (in_array($d['to'] ?? '', ['comment', 'redline'], true) ? $d['to'] : 'none')));
        case 'portal_edit_opened': return t('contracts.ev_portal_edit_opened', (int)($d['version'] ?? 0));
        case 'portal_edit_refused': return t('contracts.ev_portal_edit_refused');
        case 'portal_edit_submitted': return t('contracts.ev_portal_edit_submitted', (int)($d['version'] ?? 0), (int)($d['changes'] ?? 0), (int)($d['comments'] ?? 0));
        case 'nda_cleared': case 'nda_to_review': return t('contracts.ev_' . $ev['event']);
        case 'portal_verified': return t('contracts.ev_portal_verified');
        case 'portal_code_wrong': return t('contracts.ev_portal_code_wrong', (int)($d['failed'] ?? 0));
        case 'portal_locked': return t('contracts.ev_portal_locked');
        case 'portal_download': return t('contracts.ev_portal_download', (int)($d['version'] ?? 0), (int)($d['removed'] ?? 0));
        case 'portal_message': return t('contracts.ev_portal_message', (int)($d['version'] ?? 0));
        case 'executed_filed': return t('contracts.ev_executed_filed');
        case 'sign_recorded_external': return t('contracts.ev_sign_recorded_external', (string)(ContractSignatureService::EXTERNAL_SERVICES[$d['service'] ?? ''] ?? '-'),
                                                  t('contracts.ext_verdict_' . (string)($d['verdict'] ?? 'none')), substr((string)($d['executed_sha256'] ?? ''), 0, 12))
                                                  . (!empty($d['late']) ? ' ' . t('contracts.ev_exec_late') : '');
        case 'executed_file_failed': return t('contracts.ev_executed_file_failed');
        case 'portal_agreed': return t('contracts.ev_portal_agreed', (int)($d['version'] ?? 0)) . (!empty($d['file_sha256']) ? ' (SHA-256 ' . substr((string)$d['file_sha256'], 0, 12) . ')' : '');
        case 'agreed_prepared': return t('contracts.ev_agreed_prepared', (int)($d['from'] ?? 0), (int)($d['version'] ?? 0));
        case 'portal_legal_notified': return t('contracts.ev_portal_notified', (int)($d['sent'] ?? 0));
        case 'version_restored': return t('contracts.ev_restored', (int)($d['version'] ?? 0), (int)($d['from'] ?? 0));
        case 'review_copy_downloaded': return t('contracts.ev_rc_downloaded', (int)($d['version'] ?? 0));
        case 'browser_viewed': return t('contracts.ev_rv_viewed', (int)($d['version'] ?? 0));
        case 'browser_edit_opened': return t('contracts.ev_ed_opened', (int)($d['version'] ?? 0));
        case 'browser_edit_saved': return t('contracts.ev_ed_saved', (int)($d['version'] ?? 0), (int)($d['from'] ?? 0), (int)($d['changes'] ?? 0), (int)($d['comments'] ?? 0));
        case 'browser_edit_copied': return t('contracts.ev_ed_copied', (int)($d['version'] ?? 0));
        case 'browser_edit_unfit': return t('contracts.ev_ed_unfit', (int)($d['version'] ?? 0));
        case 'browser_edit_refused': return t('contracts.ev_ed_refused', (int)($d['version'] ?? 0));
        case 'sign_rechecked': return t('contracts.ev_sign_rechecked');
        case 'review_copy_returned': return t('contracts.ev_rc_returned', (int)($d['version'] ?? 0), (int)($d['from'] ?? 0));
        case 'ai_edits_drafted': return t('contracts.ev_edits_drafted', (int)($d['applicable'] ?? 0), (string)($GLOBALS['clmPlaybook'][(string)($d['key'] ?? '')]['title'] ?? ($d['title'] ?? ($d['key'] ?? ''))), (int)($d['version'] ?? 0));
        case 'ai_draft_dropped': return t('contracts.ev_draft_dropped', (string)($GLOBALS['clmPlaybook'][(string)($d['key'] ?? '')]['title'] ?? ($d['key'] ?? '')), (int)($d['version'] ?? 0));
        case 'final_review': return ($d['status'] ?? '') === 'failed' ? t('contracts.ev_final_failed', (int)($d['version'] ?? 0))
            : t(($d['verdict'] ?? '') === 'ready' ? 'contracts.ev_final_ready' : 'contracts.ev_final_not_ready', (int)($d['version'] ?? 0), (int)($d['items'] ?? 0), (int)($d['blocking'] ?? 0));
        case 'ai_suggestions_applied': return t('contracts.ev_applied', (int)($d['count'] ?? 0), (int)($d['from'] ?? 0), (int)($d['version'] ?? 0));
        case 'ai_question': return t(($d['status'] ?? '') === 'failed' ? 'contracts.ev_ai_question_failed' : 'contracts.ev_ai_question', (int)($d['version'] ?? 0));
        case 'ai_review': return ($d['status'] ?? '') === 'failed' ? t('contracts.ev_ai_failed', (int)($d['version'] ?? 0))
                                                                     : t('contracts.ev_ai', (int)($d['version'] ?? 0), (int)($d['high'] ?? 0));
        case 'delegated': return t('contracts.ev_delegated', $userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0)));
        case 'delegation_revoked': return t('contracts.ev_revoked', $userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0)));
        case 'details_updated': return t('contracts.ev_details', implode(', ', array_keys((array)($d['new'] ?? []))));
        case 'renewal_updated': return t('contracts.ev_renewal_updated', implode(', ', array_keys((array)($d['new'] ?? []))));
        case 'renewal_decided': return t('contracts.ev_renewal_decided', !empty($d['to']) ? t('contracts.rn_dec_' . $d['to']) : t('contracts.rn_dec_none'))
                                      . (!empty($d['note']) ? ': ' . $d['note'] : '');
        case 'auto_renewed': return t('contracts.ev_auto_renewed', (string)($d['from'] ?? ''), (string)($d['to'] ?? ''));
        case 'term_added': return t('contracts.ev_term_added', t('contracts.tm_k_' . (string)($d['key'] ?? '')), (string)($d['value'] ?? ''), (string)($d['locator'] ?? ''));
        case 'term_confirmed': return t('contracts.ev_term_confirmed', (string)($d['term'] ?? ''));
        case 'term_voided': return t('contracts.ev_term_voided', (string)($d['term'] ?? ''), (string)($d['reason'] ?? ''));
        case 'relation_added': return t('contracts.ev_relation_added', t('contracts.tm_kind_' . (string)($d['kind'] ?? '')), (string)($d['target'] ?? ''));
        case 'relation_voided': return t('contracts.ev_relation_voided', (string)($d['relation'] ?? ''), (string)($d['reason'] ?? ''));
        case 'termination_unconfirmed': return t('contracts.ev_termination_unconfirmed', (string)($d['expiration'] ?? ''), (string)($d['notice_deadline'] ?? ''));
        case 'notice_recorded': return t('contracts.ev_notice_recorded', t('contracts.nt_kind_' . (string)($d['kind'] ?? 'other')), (string)($d['sent_on'] ?? ''), t('contracts.nt_m_' . (string)($d['method'] ?? 'other')));
        case 'notice_voided': return t('contracts.ev_notice_voided', t('contracts.nt_kind_' . (string)($d['kind'] ?? 'other')), (string)($d['sent_on'] ?? ''), (string)($d['reason'] ?? ''));
        case 'notice_proof_downloaded': return t('contracts.ev_notice_proof');
        case 'obligation_replaced': case 'obligation_closed': case 'obligation_refused': case 'obligation_waived':
            return t('contracts.ev_' . $ev['event'], (string)($d['title'] ?? ''), (string)($d['reason'] ?? ''));
        case 'sla_time_added': case 'sla_time_voided': case 'sla_claimed': case 'sla_added': case 'sla_confirmed': case 'sla_dismissed': case 'sla_reassigned': case 'sla_imported': case 'sla_month': case 'sla_reopened':
        case 'sla_replaced': case 'sla_closed': case 'sla_refused': case 'sla_dropped': case 'sla_repeat_seen':
            return t('contracts.ev_' . $ev['event'], (string)($d['title'] ?? ''), trim(($d['month'] ?? '') . (isset($d['state']) ? ', ' . t('contracts.sl_st_' . $d['state']) : '') . ' ' . ($d['ref'] ?? '') . ' ' . ($d['reason'] ?? '')) ?: '-');
        // The log is read by people who can open the contract; they see amounts on the service page as well.
        case 'started_from_template': return t('contracts.ev_lib_template', (string)($d['template'] ?? ''), (int)($d['revision'] ?? 0));
        case 'clause_from_library': return t('contracts.ev_lib_clause', (string)($d['clause'] ?? ''), (int)($d['revision'] ?? 0));
        case 'sla_booked': return t('contracts.ev_sla_booked', (string)($d['title'] ?? ''), ($d['month'] ?? '') . ', ' . t('contracts.sl_e_' . ($d['kind'] ?? 'settlement')) . ' ' . ($d['amount'] ?? '') . ', ' . ($d['ref'] ?? ''));
        case 'obligations_searched': return t('contracts.ev_obligations_searched');
        case 'obligation_reassigned': case 'obligation_added': case 'obligation_confirmed': case 'obligation_dismissed': case 'obligation_event': case 'obligation_start': case 'obligation_sent':
        case 'obligation_accepted': case 'obligation_reopened': case 'obligation_moved': case 'obligation_proof_downloaded':
            return t('contracts.ev_' . $ev['event'], (string)($d['title'] ?? ''), (string)($d['ref'] ?? ''));
        case 'notice_letter_drafted': return t('contracts.ev_nl_drafted', t('contracts.nt_kind_' . (string)($d['kind'] ?? 'other')));
        case 'notice_letter_handed': return t('contracts.ev_nl_handed', $userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0)));
        case 'notice_letter_recalled': return t('contracts.ev_nl_recalled');
        case 'notice_letter_cancelled': return t('contracts.ev_nl_cancelled');
        case 'notice_letter_emailed': return t('contracts.ev_nl_emailed', (string)($d['to'] ?? ''));
        case 'notice_letter_downloaded': return t('contracts.ev_nl_downloaded');
        case 'filed_dates_synced': return t('contracts.ev_filed_synced', count((array)($d['documents'] ?? [])), (string)(((array)($d['documents'] ?? []))[0]['to'] ?? ''));
        case 'sign_request_created': return t('contracts.ev_sign_created', (int)($d['version'] ?? 0), count((array)($d['signers'] ?? [])));
        case 'sign_invited': return t('contracts.ev_sign_invited', (string)($d['email'] ?? ''));
        case 'sign_invite_failed': return t('contracts.ev_sign_invite_failed', (string)($d['email'] ?? ''));
        case 'sign_code_sent': return t('contracts.ev_sign_code_sent');
        case 'sign_code_failed': return t('contracts.ev_sign_code_failed');
        case 'sign_verified': return t('contracts.ev_sign_verified');
        case 'sign_code_wrong': return t('contracts.ev_sign_code_wrong', (int)($d['failed'] ?? 0));
        case 'sign_locked': return t('contracts.ev_sign_locked');
        case 'sign_consent': return t('contracts.ev_sign_consent');
        case 'sign_viewed': return t('contracts.ev_sign_viewed');
        case 'signed_in_app': return t('contracts.ev_signed_in_app');
        case 'sign_auth_failed': return t('contracts.ev_sign_auth_failed', (int)($d['failed'] ?? 0));
        case 'coi_requested': return t(!empty($d['emailed']) ? 'contracts.ev_coi_requested' : 'contracts.ev_coi_requested_noemail');
        case 'coi_reminder':
            $ask = in_array($d['request'] ?? '', ['sent', 'open', 'failed', 'created'], true) ? ' ' . t('contracts.ev_coi_req_' . $d['request']) : '';
            return t('contracts.ev_coi_reminder_' . (($d['stage'] ?? '') === 'expired' ? 'expired' : 'renewal'), (string)($d['expires'] ?? ''), (int)($d['emails'] ?? 0)) . $ask;
        case 'signed': return t('contracts.ev_signed', (string)($d['typed_name'] ?? ''));
        case 'sign_declined': return t('contracts.ev_sign_declined');
        case 'sign_voided': return t('contracts.ev_sign_voided', (string)($d['reason'] ?? ''));
        case 'sign_completed': return t('contracts.ev_sign_completed', substr((string)($d['executed_sha256'] ?? ''), 0, 12));
        case 'sign_seal_failed': return t('contracts.ev_sign_seal_failed');
        case 'sign_layout_saved': return t('contracts.ev_sign_layout_saved', (int)($d['version'] ?? 0), (int)($d['fields'] ?? 0));
        case 'sign_legal_notified': return t('contracts.ev_portal_notified', (int)($d['sent'] ?? 0));
        case 'sign_completed_notified': return t('contracts.ev_sign_completed_notified');
        case 'sign_executed_download': return t('contracts.ev_sign_executed_download');
        case 'sign_pdf_downloaded': return t(($d['which'] ?? '') === 'executed' ? 'contracts.ev_sign_pdf_executed' : (($d['which'] ?? '') === 'certificate' ? 'contracts.ev_sign_pdf_certificate' : 'contracts.ev_sign_pdf_document'));
        case 'sign_certificate_download': return t('contracts.ev_sign_certificate_download');
        case 'cert_mode_changed': return t('contracts.ev_cert_mode_changed', t('contracts.cert_mode_' . (($d['to'] ?? '') === 'default' ? 'default_short' : (string)($d['to'] ?? ''))));
    }
    return (string)$ev['event'];
}
