<?php
// legal-contract, inside the execution evidence card: what the legal side can do about the record. Record the
// signed copy later, correct the typed-in details, ask to rescind, and confirm or drop a rescission.
// Page scope ($clm, $clmId, $clmExec, $clmCtx, $clmLegalSide, $csrfToken, $ceA, $ceWho).
if ($clmLegalSide):
    $ceGone = $ceA === 'rescinded';
    $ceLate = in_array($ceA, ['unknown', 'exception_pending', 'exception_reviewed', 'rescinded'], true) && in_array($clm['status'], ['executed', 'expired'], true);
    $ceAsked = !$ceGone && $clmExec['rescind_requested_by'] !== null;
    $ceAct = 'legal-contract.php?id=' . (int)$clmId;
?>
    <?php if ($ceAsked): ?>
    <div class="clm-banner clm-banner-sign" id="execRescindPending"><?php echo e(t('contracts.exec_rescind_pending', $ceWho($clmExec['rescind_requested_name']),
            ContractService::localTime($clmExec['rescind_requested_at']), (string)$clmExec['rescind_reason'])); ?>
        <div style="margin-top:8px;">
            <?php if ((int)$clmExec['rescind_requested_by'] !== (int)$clmCtx['uid']): ?>
            <form method="post" action="<?php echo e($ceAct); ?>" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="exec_rescind_confirm">
                <input type="hidden" name="evidence_id" value="<?php echo (int)$clmExec['id']; ?>">
                <button type="submit" class="clm-btn clm-btn-danger" id="execRescindConfirm"><?php echo e(t('contracts.exec_rescind_confirm')); ?></button>
            </form>
            <?php else: ?><span class="clm-small" id="execRescindWait"><?php echo e(t('contracts.exec_rescind_wait')); ?></span>
            <?php endif; ?>
            <form method="post" action="<?php echo e($ceAct); ?>" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="exec_rescind_drop">
                <input type="hidden" name="evidence_id" value="<?php echo (int)$clmExec['id']; ?>">
                <button type="submit" class="clm-btn clm-btn-outline" id="execRescindDrop"><?php echo e(t('contracts.exec_rescind_drop')); ?></button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($ceLate): ?>
    <details id="execLate" style="margin-top:10px;">
        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.exec_late_heading')); ?></summary>
        <p class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.exec_late_help')); ?></p>
        <form method="post" enctype="multipart/form-data" action="<?php echo e($ceAct); ?>" id="execLateForm" data-disable-on-submit>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="op" value="exec_late">
            <div class="clm-grid">
                <div><label for="el_service"><?php echo e(t('contracts.ext_service')); ?></label>
                    <select id="el_service" name="ext_service" required>
                        <?php foreach (ContractSignatureService::EXTERNAL_SERVICES as $k => $nm): ?>
                        <option value="<?php echo e($k); ?>"><?php echo e(in_array($nm, ['wet_ink', 'other'], true) ? t('contracts.ext_service_' . $nm) : $nm); ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div><label for="el_reference"><?php echo e(t('contracts.ext_reference')); ?></label><input id="el_reference" name="ext_reference" maxlength="200"></div>
                <div><label for="el_signed_on"><?php echo e(t('contracts.ext_signed_on')); ?></label><input type="date" id="el_signed_on" name="ext_signed_on" required max="<?php echo e(date('Y-m-d')); ?>"></div>
                <div class="wide"><label for="el_signers"><?php echo e(t('contracts.ext_signers')); ?></label>
                    <input id="el_signers" name="ext_signers" maxlength="1000" required placeholder="<?php echo e(t('contracts.ext_signers_ph')); ?>"></div>
                <div class="wide"><label for="el_file"><?php echo e(t('contracts.ext_file')); ?></label>
                    <input type="file" id="el_file" name="executed_file" accept="application/pdf,.pdf" required></div>
                <div class="wide"><label for="el_override"><?php echo e(t('contracts.exec_late_override')); ?></label>
                    <textarea id="el_override" name="ext_override" maxlength="1000" rows="2"></textarea></div>
            </div>
            <button type="submit" class="clm-btn" id="execLateBtn" style="margin-top:8px;"><?php echo e(t('contracts.exec_late_btn')); ?></button>
        </form>
    </details>
    <?php endif; ?>
    <?php if (!$ceGone && ($clmExec['request_method'] ?? '') === 'external'): ?>
    <details id="execCorrect" style="margin-top:10px;">
        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.exec_correct_heading')); ?></summary>
        <p class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.exec_correct_help')); ?></p>
        <form method="post" action="<?php echo e($ceAct); ?>" id="execCorrectForm">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="op" value="exec_correct">
            <input type="hidden" name="evidence_id" value="<?php echo (int)$clmExec['id']; ?>">
            <div class="clm-grid">
                <div><label for="ec_signed_on"><?php echo e(t('contracts.ext_signed_on')); ?></label><input type="date" id="ec_signed_on" name="signed_on"<?php echo $clmExec['external_signed_on'] !== null ? ' required' : ''; ?> max="<?php echo e(date('Y-m-d')); ?>" value="<?php echo e((string)$clmExec['external_signed_on']); ?>"></div>
                <div><label for="ec_reference"><?php echo e(t('contracts.ext_reference')); ?></label><input id="ec_reference" name="reference" maxlength="200" value="<?php echo e((string)$clmExec['external_ref']); ?>"></div>
                <div class="wide"><label for="ec_signers"><?php echo e(t('contracts.ext_signers')); ?></label>
                    <input id="ec_signers" name="signers" maxlength="1000" required value="<?php echo e((string)$clmExec['external_signers']); ?>"></div>
                <div class="wide"><label for="ec_reason"><?php echo e(t('contracts.exec_correct_reason')); ?></label>
                    <textarea id="ec_reason" name="reason" minlength="20" maxlength="1000" rows="2" required></textarea></div>
            </div>
            <button type="submit" class="clm-btn" id="execCorrectBtn" style="margin-top:8px;"><?php echo e(t('contracts.exec_correct_btn')); ?></button>
        </form>
    </details>
    <?php endif; ?>
    <?php if (!$ceAsked && !$ceGone): ?>
    <details id="execRescind" style="margin-top:10px;">
        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.exec_rescind_heading')); ?></summary>
        <p class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.exec_rescind_help')); ?></p>
        <form method="post" action="<?php echo e($ceAct); ?>" id="execRescindForm">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="op" value="exec_rescind">
            <input type="hidden" name="evidence_id" value="<?php echo (int)$clmExec['id']; ?>">
            <label for="er_reason"><?php echo e(t('contracts.exec_rescind_reason')); ?></label>
            <textarea id="er_reason" name="reason" minlength="20" maxlength="1000" rows="2" required style="width:100%;"></textarea>
            <button type="submit" class="clm-btn clm-btn-danger" id="execRescindBtn" style="margin-top:8px;"><?php echo e(t('contracts.exec_rescind_btn')); ?></button>
        </form>
    </details>
    <?php endif; ?>
<?php endif; ?>
