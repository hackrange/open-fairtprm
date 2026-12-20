<?php
// Legal contract page, renewal card: notice letters (draft, PDF, email it, hand to Procurement, record as sent).
// Page scope variables; $ntDecTerminate comes from notices.php.
if (!$clmLetters && !$clmLegalSide) return;
$nlPost = 'legal-contract.php?id=' . (int)$clmId;
$nlToday = date('Y-m-d');
// Offer to set the decision to Terminate when a letter ends the contract and the decision does not say so yet.
$nlOfferEnd = fn(array $l) => $clmLegalSide && $clm['status'] === 'executed' && !$ntDecTerminate && in_array($l['kind'], ContractNoticeService::ENDING, true);
$nlEndBox = function (array $l) use ($nlOfferEnd) {
    if (!$nlOfferEnd($l)) return;
    echo '<label class="clm-small" style="display:block; margin-top:8px;"><input type="checkbox" name="set_terminate" value="1" checked> '
       . e(t('contracts.nl_set_terminate')) . '</label>';
};
?>
                    <div id="letters" style="margin-top:14px;">
                    <h3 style="margin:0; font-size:14px;"><?php echo e(t('contracts.nl_heading')); ?></h3>
                    <p class="clm-small" style="margin:4px 0 0;"><?php echo e(t($clmLegalSide ? 'contracts.nl_help' : 'contracts.nl_help_proc')); ?></p>
                    <?php foreach ($clmLetters as $l): $lid = (int)$l['id']; $st = (string)$l['status']; ?>
                    <div class="clm-nl" data-letter="<?php echo $lid; ?>" data-status="<?php echo e($st); ?>" data-kind="<?php echo e($l['kind']); ?>" style="border:1px solid #e5e7eb; border-radius:6px; padding:10px 12px; margin-top:8px;">
                        <div><strong><?php echo e(t('contracts.nt_kind_' . $l['kind'])); ?></strong>
                            <span class="clm-rn-pill <?php echo $st === 'handed_off' ? 'lvl-urgent' : 'lvl-none'; ?>"><?php echo e(t('contracts.nl_st_' . $st)); ?></span>
                            <span class="clm-small"><?php echo e(t('contracts.nl_to', $l['recipient_name'])); ?><?php echo $l['recipient_email'] ? ' &lt;' . e($l['recipient_email']) . '&gt;' : ''; ?> · <?php echo e($l['letter_date']); ?></span></div>
                        <div class="clm-small"><?php echo e($l['subject']); ?></div>
                        <?php if ($st === 'handed_off'): ?><div class="clm-small nl-handed"><?php echo e(t('contracts.nl_handed_to', $l['handoff_name'] ?: '-', $l['handoff_by_name'] ?: '-', ContractService::localTime($l['handoff_at']))); ?></div><?php endif; ?>
                        <?php if ($st === 'sent' && $l['notice_id']): ?><div class="clm-small"><?php echo e(t('contracts.nl_sent_as', (int)$l['notice_id'])); ?></div><?php endif; ?>
                        <div style="margin-top:6px;"><a class="clm-btn clm-btn-outline clm-btn-sm nl-pdf" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;letter=<?php echo $lid; ?>"><?php echo e(t('contracts.nl_pdf')); ?></a></div>

                        <?php if ($st === 'handed_off' && ($l['mine'] || $clmLegalSide)): ?>
                        <label for="nl_mail_<?php echo $lid; ?>" class="clm-small" style="display:block; margin-top:8px;"><?php echo e(t('contracts.nl_email_text_ro')); ?></label>
                        <textarea id="nl_mail_<?php echo $lid; ?>" class="nl-mailtext" readonly rows="6" style="width:100%; font-size:13px;"><?php echo e($l['email_text']); ?></textarea>
                        <?php endif; ?>

                        <?php if ($clmLegalSide && $st === 'draft'): ?>
                        <details class="nl-edit" style="margin-top:8px;"><summary class="clm-small"><?php echo e(t('contracts.nl_edit')); ?></summary>
                            <form method="post" action="<?php echo e($nlPost); ?>" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="letter_save"><input type="hidden" name="letter_id" value="<?php echo $lid; ?>">
                                <div class="clm-grid">
                                    <div><label for="nl_kind_<?php echo $lid; ?>"><?php echo e(t('contracts.nt_col_kind')); ?></label><select id="nl_kind_<?php echo $lid; ?>" name="kind">
                                        <?php foreach (ContractNoticeService::KINDS as $nk): ?><option value="<?php echo e($nk); ?>"<?php echo $nk === $l['kind'] ? ' selected' : ''; ?>><?php echo e(t('contracts.nt_kind_' . $nk)); ?></option><?php endforeach; ?></select></div>
                                    <div><label for="nl_date_<?php echo $lid; ?>"><?php echo e(t('contracts.nl_date')); ?></label><input id="nl_date_<?php echo $lid; ?>" type="date" name="letter_date" value="<?php echo e($l['letter_date']); ?>"></div>
                                    <div><label for="nl_rn_<?php echo $lid; ?>"><?php echo e(t('contracts.nl_recipient')); ?></label><input id="nl_rn_<?php echo $lid; ?>" name="recipient_name" required maxlength="200" value="<?php echo e($l['recipient_name']); ?>"></div>
                                    <div><label for="nl_re_<?php echo $lid; ?>"><?php echo e(t('contracts.nl_recipient_email')); ?></label><input id="nl_re_<?php echo $lid; ?>" type="email" name="recipient_email" maxlength="255" value="<?php echo e((string)$l['recipient_email']); ?>"></div>
                                    <div class="wide"><label for="nl_ra_<?php echo $lid; ?>"><?php echo e(t('contracts.nl_recipient_address')); ?></label><textarea id="nl_ra_<?php echo $lid; ?>" name="recipient_address" rows="2" maxlength="500"><?php echo e((string)$l['recipient_address']); ?></textarea></div>
                                    <div class="wide"><label for="nl_su_<?php echo $lid; ?>"><?php echo e(t('contracts.nl_subject')); ?></label><input id="nl_su_<?php echo $lid; ?>" name="subject" maxlength="200" value="<?php echo e($l['subject']); ?>"></div>
                                    <div class="wide"><label for="nl_bo_<?php echo $lid; ?>"><?php echo e(t('contracts.nl_body')); ?></label><textarea id="nl_bo_<?php echo $lid; ?>" name="body" rows="14" maxlength="<?php echo ContractNoticeLetter::BODY_MAX; ?>"><?php echo e($l['body']); ?></textarea></div>
                                    <div><label for="nl_sn_<?php echo $lid; ?>"><?php echo e(t('contracts.nl_signer')); ?></label><input id="nl_sn_<?php echo $lid; ?>" name="signer_name" maxlength="200" value="<?php echo e((string)$l['signer_name']); ?>"></div>
                                    <div><label for="nl_st_<?php echo $lid; ?>"><?php echo e(t('contracts.nl_signer_title')); ?></label><input id="nl_st_<?php echo $lid; ?>" name="signer_title" maxlength="200" value="<?php echo e((string)$l['signer_title']); ?>"></div>
                                </div>
                                <div style="margin-top:8px;"><button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.nl_save')); ?></button></div>
                            </form>
                        </details>
                        <details class="nl-email" style="margin-top:6px;"><summary class="clm-small"><?php echo e(t('contracts.nl_email_now')); ?></summary>
                            <?php if (!$l['recipient_email']): ?><p class="clm-small"><?php echo e(t('contracts.nl_email_need')); ?></p>
                            <?php elseif (!$clmMailOn): ?><p class="clm-small"><?php echo e(t('contracts.err_nl_email_off')); ?></p>
                            <?php else: ?>
                            <form method="post" action="<?php echo e($nlPost); ?>" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="letter_email"><input type="hidden" name="letter_id" value="<?php echo $lid; ?>">
                                <p class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.nl_email_help', $l['recipient_email'])); ?></p>
                                <pre class="clm-small" style="white-space:pre-wrap; margin:0; padding:8px; background:#f9fafb; border-radius:6px;"><?php echo e($l['email_text']); ?></pre>
                                <?php $nlEndBox($l); ?>
                                <div style="margin-top:8px;"><button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.nl_email_send')); ?></button></div>
                            </form>
                            <?php endif; ?>
                        </details>
                        <details class="nl-handoff" style="margin-top:6px;"><summary class="clm-small"><?php echo e(t('contracts.nl_handoff')); ?></summary>
                            <form method="post" action="<?php echo e($nlPost); ?>" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="letter_handoff"><input type="hidden" name="letter_id" value="<?php echo $lid; ?>">
                                <div class="clm-grid">
                                    <div><label for="nl_hu_<?php echo $lid; ?>"><?php echo e(t('contracts.nl_handoff_user')); ?></label><select id="nl_hu_<?php echo $lid; ?>" name="user_id" required>
                                        <option value=""></option>
                                        <?php foreach ($clmLetterUsers as $hu): ?><option value="<?php echo (int)$hu['id']; ?>"<?php echo (int)$hu['id'] === (int)$clm['procurement_owner_id'] ? ' selected' : ''; ?>><?php echo e($hu['full_name'] ?: $hu['username']); ?></option><?php endforeach; ?></select></div>
                                    <div class="wide"><label for="nl_ht_<?php echo $lid; ?>"><?php echo e(t('contracts.nl_email_text')); ?></label><textarea id="nl_ht_<?php echo $lid; ?>" name="email_text" rows="6" maxlength="<?php echo ContractNoticeLetter::EMAIL_TEXT_MAX; ?>"><?php echo e($l['email_text']); ?></textarea></div>
                                </div>
                                <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.nl_handoff_help')); ?></p>
                                <?php $nlEndBox($l); ?>
                                <div style="margin-top:8px;"><button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.nl_handoff_do')); ?></button></div>
                            </form>
                        </details>
                        <?php endif; ?>

                        <?php if (($clmLegalSide && ($st === 'draft' || $st === 'handed_off' || !empty($l['stuck']))) || (!$clmLegalSide && $l['mine'])): ?>
                        <details class="nl-done" style="margin-top:6px;"<?php echo (!$clmLegalSide && $l['mine']) ? ' open' : ''; ?>><summary class="clm-small"><?php echo e(t($clmLegalSide ? 'contracts.nl_done_legal' : 'contracts.nl_done_proc')); ?></summary>
                            <form method="post" enctype="multipart/form-data" action="<?php echo e($nlPost); ?>" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="letter_complete"><input type="hidden" name="letter_id" value="<?php echo $lid; ?>">
                                <div class="clm-grid">
                                    <div><label for="nl_dt_<?php echo $lid; ?>"><?php echo e(t('contracts.nt_col_to')); ?></label><input id="nl_dt_<?php echo $lid; ?>" name="sent_to" required maxlength="255" value="<?php echo e($l['recipient_name'] . ($l['recipient_email'] ? ' <' . $l['recipient_email'] . '>' : '')); ?>"></div>
                                    <div><label for="nl_do_<?php echo $lid; ?>"><?php echo e(t('contracts.nt_sent_on')); ?></label><input id="nl_do_<?php echo $lid; ?>" type="date" name="sent_on" required max="<?php echo e($nlToday); ?>" value="<?php echo e($nlToday); ?>"></div>
                                    <div><label for="nl_dh_<?php echo $lid; ?>"><?php echo e(t('contracts.nt_sent_time')); ?></label><input id="nl_dh_<?php echo $lid; ?>" type="time" name="sent_time" required></div>
                                    <div><label for="nl_dm_<?php echo $lid; ?>"><?php echo e(t('contracts.nt_method')); ?></label><select id="nl_dm_<?php echo $lid; ?>" name="method">
                                        <?php foreach (ContractNoticeService::METHODS as $nm): ?><option value="<?php echo e($nm); ?>"><?php echo e(t('contracts.nt_m_' . $nm)); ?></option><?php endforeach; ?></select></div>
                                    <div class="wide"><label for="nl_dn_<?php echo $lid; ?>"><?php echo e(t('contracts.nt_note')); ?></label><input id="nl_dn_<?php echo $lid; ?>" name="note" maxlength="1000"></div>
                                    <div class="wide"><label for="nl_dp_<?php echo $lid; ?>"><?php echo e(t('contracts.nt_proof')); ?></label><input id="nl_dp_<?php echo $lid; ?>" type="file" name="notice_proof" accept=".pdf,.png,.jpg,.jpeg,.eml,application/pdf,image/png,image/jpeg,message/rfc822">
                                        <div class="clm-small"><?php echo e(t('contracts.nt_proof_help')); ?></div></div>
                                </div>
                                <?php if ($st !== 'handed_off') $nlEndBox($l); ?>
                                <div style="margin-top:8px;"><button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.nl_done_save')); ?></button></div>
                            </form>
                        </details>
                        <?php endif; ?>

                        <?php if ($clmLegalSide && ($st === 'handed_off' || !empty($l['stuck']))): ?>
                        <form method="post" action="<?php echo e($nlPost); ?>" data-disable-on-submit style="display:inline-block; margin-top:6px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="letter_recall"><input type="hidden" name="letter_id" value="<?php echo $lid; ?>">
                            <button type="submit" class="clm-btn clm-btn-outline clm-btn-sm nl-recall"><?php echo e(t('contracts.nl_recall')); ?></button>
                        </form>
                        <?php endif; ?>
                        <?php if ($clmLegalSide && ($st === 'draft' || $st === 'handed_off')): ?>
                        <form method="post" action="<?php echo e($nlPost); ?>" data-disable-on-submit style="display:inline-block; margin-top:6px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="letter_cancel"><input type="hidden" name="letter_id" value="<?php echo $lid; ?>">
                            <button type="submit" class="clm-btn clm-btn-outline clm-btn-sm nl-cancel"><?php echo e(t('contracts.nl_cancel')); ?></button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>

                    <?php if ($clmLegalSide): ?>
                    <details style="margin-top:8px;" id="nlNew">
                        <summary class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.nl_new')); ?></summary>
                        <form method="post" action="<?php echo e($nlPost); ?>" id="nlNewForm" data-disable-on-submit style="margin-top:8px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="letter_save"><input type="hidden" name="letter_id" value="0">
                            <div class="clm-grid">
                                <div><label for="nl_kind_new"><?php echo e(t('contracts.nt_col_kind')); ?></label><select id="nl_kind_new" name="kind">
                                    <?php foreach (ContractNoticeService::KINDS as $nk): ?><option value="<?php echo e($nk); ?>"<?php echo $nk === ($clm['renewal_type'] === 'auto' ? 'non_renewal' : 'termination') ? ' selected' : ''; ?>><?php echo e(t('contracts.nt_kind_' . $nk)); ?></option><?php endforeach; ?></select></div>
                                <div><label for="nl_rn_new"><?php echo e(t('contracts.nl_recipient')); ?></label><input id="nl_rn_new" name="recipient_name" required maxlength="200" value="<?php echo e((string)$clm['counterparty_name']); ?>"></div>
                                <div><label for="nl_re_new"><?php echo e(t('contracts.nl_recipient_email')); ?></label><input id="nl_re_new" type="email" name="recipient_email" maxlength="255"></div>
                            </div>
                            <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.nl_new_help')); ?></p>
                            <div style="margin-top:8px;"><button type="submit" class="clm-btn"><?php echo e(t('contracts.nl_new_do')); ?></button></div>
                        </form>
                    </details>
                    <?php endif; ?>
                    </div>
