<?php // Legal > NDAs: the page. Page scope variables; see legal-nda.php.
$ndHidden = fn(string $op, int $id = 0): string => '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="op" value="' . e($op) . '">'
    . ($id ? '<input type="hidden" name="id" value="' . $id . '">' : '');
$ndAuth = $ndLegal ? (new ContractSigningAuthority($db))->authorities() : [];
$ndSigner = function (string $id) use ($ndAuth) { ?>
                        <label for="<?php echo e($id); ?>"><?php echo e(t('nda.our_signer')); ?></label>
                        <select id="<?php echo e($id); ?>" name="signer" required><option value=""><?php echo e(t('nda.choose')); ?></option>
                            <?php foreach ($ndAuth as $a): ?><option value="<?php echo (int)$a['id']; ?>"><?php echo e($a['full_name']); ?></option><?php endforeach; ?></select>
<?php }; ?>
                <h1 class="page-title"><?php echo e(t('nda.list_title')); ?></h1>
                <p class="sa-intro"><?php echo e(t('nda.list_intro')); ?></p>
                <?php if ($ndFlash): ?>
                <div class="clm-banner <?php echo $ndFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" id="ndFlash" role="<?php echo $ndFlash[0] === 'ok' ? 'status' : 'alert'; ?>" data-key="<?php echo e($ndFlash[1]); ?>"><?php echo e(t($ndFlash[1])); ?>
                    <?php if ($ndFlash[2] !== ''): ?><div class="sa-form"><label for="ndUrl"><?php echo e(t('nda.link_once')); ?></label><input type="text" id="ndUrl" readonly value="<?php echo e($ndFlash[2]); ?>"></div><?php endif; ?></div>
                <?php endif; ?>
                <div class="sa-card" id="invite">
                    <h2><?php echo e(t('nda.invite_h')); ?></h2>
                    <?php if (!$ndPublished): ?><p id="ndNone"><?php echo e(t($ndLegal ? 'nda.none_legal' : 'nda.none')); ?></p><?php endif; ?>
                    <?php foreach ($ndPublished as $tp): ?>
                    <form method="post" action="legal-nda.php" class="sa-form nd-invite" data-template="<?php echo (int)$tp['id']; ?>"><?php echo $ndHidden('invite'); ?><input type="hidden" name="template_id" value="<?php echo (int)$tp['id']; ?>">
                        <p><strong><?php echo e($tp['name']); ?></strong> <span class="sa-muted"><?php echo e(t('nda.revision', (int)$tp['revision'])); ?></span></p>
                        <label for="ndName<?php echo (int)$tp['id']; ?>"><?php echo e(t('nda.contact_name')); ?></label><input type="text" id="ndName<?php echo (int)$tp['id']; ?>" name="name" maxlength="200" required>
                        <label for="ndEmail<?php echo (int)$tp['id']; ?>"><?php echo e(t('nda.contact_email')); ?></label><input type="text" inputmode="email" id="ndEmail<?php echo (int)$tp['id']; ?>" name="email" maxlength="254" required>
                        <label for="ndPurpose<?php echo (int)$tp['id']; ?>"><?php echo e(t('nda.purpose')); ?></label>
                        <select id="ndPurpose<?php echo (int)$tp['id']; ?>" name="purpose" required><?php foreach ($tp['purposes'] as $pu): ?><option value="<?php echo e($pu); ?>"><?php echo e($pu); ?></option><?php endforeach; ?></select>
                        <label class="sa-check" for="ndSend<?php echo (int)$tp['id']; ?>"><input type="checkbox" id="ndSend<?php echo (int)$tp['id']; ?>" name="send" value="1" checked> <span><?php echo e(t('nda.send_mail')); ?></span></label>
                        <p><button type="submit" class="clm-btn"><?php echo e(t('nda.invite_btn')); ?></button></p></form>
                    <?php endforeach; ?>
                </div>
<?php require __DIR__ . '/start.php'; ?>
                <div class="sa-card" id="requests">
                    <h2><?php echo e(t($ndLegal ? 'nda.all_h' : 'nda.mine_h')); ?> <span class="sa-count"><?php echo count($ndList); ?></span></h2>
                    <?php if (!$ndList): ?><p><?php echo e(t('nda.list_none')); ?></p><?php else: ?>
                    <div style="overflow-x:auto;"><table class="sa-table"><thead><tr><th><?php echo e(t('nda.col_who')); ?></th><th><?php echo e(t('nda.col_state')); ?></th><th><?php echo e(t('nda.col_sent')); ?></th><th></th></tr></thead><tbody>
                    <?php foreach ($ndList as $r): $ndOpen = in_array($r['state'], NdaRequests::OPEN, true); $ndLate = $ndOpen && strtotime($r['expires_at'] . ' UTC') <= time(); ?>
                        <tr data-request="<?php echo (int)$r['id']; ?>" data-state="<?php echo e($ndLate ? 'expired' : $r['state']); ?>">
                            <td><?php echo e($r['contact_name']); ?><br><span class="sa-muted"><?php echo e($r['contact_email']); ?></span></td>
                            <td><?php echo e($r['contract_status'] !== null ? t('contracts.status_' . $r['contract_status']) : t('nda.ls_' . ($ndLate ? 'expired' : $r['state']))); ?><?php if ($r['closed_reason'] !== ''): ?><br><span class="sa-muted"><?php echo e($r['closed_reason']); ?></span><?php endif; ?></td>
                            <td><?php echo e(ContractService::localTime($r['created_at'])); ?><br><span class="sa-muted"><?php echo e((string)$r['sponsor']); ?></span></td>
                            <td><?php if ($r['contract_id'] && ContractService::canView($ndCtx)): ?><a href="legal-contract.php?id=<?php echo (int)$r['contract_id']; ?>"><?php echo e(t('nda.open_contract')); ?></a><?php endif; ?>
                                <?php if ($ndOpen): ?><form method="post" action="legal-nda.php" style="display:inline;"><?php echo $ndHidden('resend', (int)$r['id']); ?><input type="hidden" name="send" value="1"><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm nd-resend"><?php echo e(t('nda.resend')); ?></button></form>
                                <form method="post" action="legal-nda.php" style="display:inline;"><?php echo $ndHidden('cancel', (int)$r['id']); ?><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm nd-cancel"><?php echo e(t('nda.cancel')); ?></button></form><?php endif; ?></td></tr>
                    <?php endforeach; ?></tbody></table></div><?php endif; ?>
                </div>
                <?php if ($ndLegal): $ndAll = $ndTpl->all(); $ndNames = array_column($ndAuth, 'full_name', 'id'); ?>
                <div class="sa-card" id="templates">
                    <h2><?php echo e(t('nda.tpl_h')); ?></h2><p class="sa-muted"><?php echo e(t('nda.tpl_p')); ?></p>
                    <?php foreach ($ndAll as $tp): $ndMine = (int)$tp['created_by'] === (int)$ndCtx['uid']; ?>
                    <div class="sa-msg" data-template="<?php echo (int)$tp['id']; ?>" data-status="<?php echo e($tp['status']); ?>"><strong><?php echo e($tp['name']); ?></strong> <?php echo e(t('nda.revision', (int)$tp['revision'])); ?> &middot; <?php echo e(t('nda.ts_' . $tp['status'])); ?>
                        &middot; <a href="legal-nda.php?template=<?php echo (int)$tp['id']; ?>"><?php echo e(t('nda.tpl_open')); ?></a>
                        <?php if ($tp['close_reason'] !== ''): ?><br><span class="sa-muted"><?php echo e($tp['close_reason']); ?></span><?php endif; ?>
                        <br><span class="sa-muted"><?php echo e(t('nda.our_signer')); ?>: <?php echo e((string)($ndNames[(int)$tp['company_signer_id']] ?? '-')); ?><br><?php echo e(t('nda.purpose')); ?>: <?php echo e(implode(' | ', $tp['purposes'])); ?></span>
                        <?php if ($tp['status'] === 'draft' && $ndMine): ?><br><span class="sa-muted"><?php echo e(t('nda.tpl_second')); ?></span>
                        <?php elseif ($tp['status'] === 'draft'): ?>
                        <form method="post" action="legal-nda.php" class="sa-form nd-publish"><?php echo $ndHidden('template_publish', (int)$tp['id']); ?><input type="hidden" name="sha" value="<?php echo e(NdaTemplates::fingerprint($tp)); ?>">
                            <label class="sa-check" for="ndOk<?php echo (int)$tp['id']; ?>"><input type="checkbox" id="ndOk<?php echo (int)$tp['id']; ?>" name="confirm" value="1" required> <span><?php echo e(t('nda.tpl_confirm')); ?></span></label>
                            <button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('nda.tpl_publish')); ?></button></form><?php endif; ?>
                        <?php if (in_array($tp['status'], ['published', 'retired'], true)): ?>
                        <details><summary><?php echo e(t('nda.tpl_stop')); ?></summary><form method="post" action="legal-nda.php" class="sa-form nd-close"><?php echo $ndHidden('template_close', (int)$tp['id']); ?>
                            <?php if ($tp['status'] === 'published'): ?><label class="sa-check" for="ndR<?php echo (int)$tp['id']; ?>"><input type="radio" id="ndR<?php echo (int)$tp['id']; ?>" name="how" value="retired" checked> <span><?php echo e(t('nda.tpl_retire')); ?></span></label><?php endif; ?>
                            <label class="sa-check" for="ndW<?php echo (int)$tp['id']; ?>"><input type="radio" id="ndW<?php echo (int)$tp['id']; ?>" name="how" value="withdrawn"<?php echo $tp['status'] === 'retired' ? ' checked' : ''; ?>> <span><?php echo e(t('nda.tpl_withdraw')); ?></span></label>
                            <label for="ndWhy<?php echo (int)$tp['id']; ?>"><?php echo e(t('nda.tpl_reason')); ?></label><input type="text" id="ndWhy<?php echo (int)$tp['id']; ?>" name="reason" maxlength="500">
                            <p><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('nda.tpl_stop')); ?></button></p></form></details><?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if (!$ndAuth): ?><p id="ndNoSigner"><?php echo e(t('nda.no_signer')); ?></p><?php else: ?>
                    <?php if (!array_filter($ndAll, fn($x) => $x['name'] === NdaDefaultText::NAME)): ?>
                    <form method="post" action="legal-nda.php" class="sa-form" id="ndDefault"><?php echo $ndHidden('template_default'); ?><p><strong><?php echo e(t('nda.default_h')); ?></strong><br><span class="sa-muted"><?php echo e(t('nda.default_p')); ?></span></p>
                        <?php $ndSigner('ndSignerD'); ?><p><button type="submit" class="clm-btn"><?php echo e(t('nda.default_btn')); ?></button></p></form><?php endif; ?>
                    <details id="ndAddBox"><summary><?php echo e(t('nda.add_h')); ?></summary>
                    <form method="post" action="legal-nda.php" enctype="multipart/form-data" class="sa-form" id="ndAdd"><?php echo $ndHidden('template_add'); ?>
                        <p class="sa-muted"><?php echo e(t('nda.add_p')); ?> <code>{{<?php echo implode('}}</code> <code>{{', array_keys(NdaTemplates::FIELDS)); ?>}}</code></p>
                        <label for="ndBased"><?php echo e(t('nda.based_on')); ?></label><select id="ndBased" name="based_on"><option value="0"><?php echo e(t('nda.based_new')); ?></option><?php foreach ($ndAll as $tp): ?><option value="<?php echo (int)$tp['id']; ?>"><?php echo e($tp['name'] . ' ' . t('nda.revision', (int)$tp['revision'])); ?></option><?php endforeach; ?></select>
                        <label for="ndTName"><?php echo e(t('nda.tpl_name')); ?></label><input type="text" id="ndTName" name="name" maxlength="150">
                        <label for="ndFile"><?php echo e(t('nda.tpl_file')); ?></label><input type="file" id="ndFile" name="document" accept=".docx" required>
                        <label for="ndPurposes"><?php echo e(t('nda.purposes')); ?></label><textarea id="ndPurposes" name="purposes" rows="4" required><?php echo e(implode("\n", NdaDefaultText::PURPOSES)); ?></textarea>
                        <?php $ndSigner('ndSignerA'); ?>
                        <p><button type="submit" class="clm-btn"><?php echo e(t('nda.add_btn')); ?></button></p></form></details><?php endif; ?>
                </div>
                <?php endif; ?>
