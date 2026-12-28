<?php // Legal contract page, card #versions. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="versions">
                    <h2><?php echo e(t('contracts.versions')); ?></h2>
                    <?php if ($clmCanUpload && !$clmInactive && empty($clmCtx['read_only']) && empty($clmCtx['impersonated']) && ($clmVersions ? $clmVersions[0]['mime_type'] !== ContractService::PDF : in_array($clm['status'], ContractTemplates::START, true))): ?>
                    <p><a class="clm-btn clm-btn-outline" id="clmLibrary" href="contract-library.php?id=<?php echo (int)$clmId; ?>"><?php echo e(t($clmVersions ? 'contracts.lib_clause_h' : 'contracts.lib_start_h')); ?></a></p><?php endif; ?>
                    <?php if (!$clmVersions): ?>
                    <p class="clm-small"><?php echo e(t('contracts.no_versions_yet')); ?></p>
                    <?php else: ?>
                    <table class="vendor-table" style="box-shadow:none; margin-bottom:10px;">
                        <thead><tr>
                            <th><?php echo e(t('contracts.col_version')); ?></th><th><?php echo e(t('contracts.col_file')); ?></th>
                            <th><?php echo e(t('contracts.col_source')); ?></th><th><?php echo e(t('contracts.col_uploaded')); ?></th>
                            <th><?php echo e(t('contracts.col_review')); ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($clmVersions as $v): $vid = (int)$v['id']; ?>
                        <tr data-version="<?php echo (int)$v['version_no']; ?>">
                            <td><strong>v<?php echo (int)$v['version_no']; ?></strong><?php if ((int)$clm['signature_version_id'] === $vid): ?> <span class="clm-pill clm-st-ready_for_signature"><?php echo e(t('contracts.for_signature')); ?></span><?php endif; ?></td>
                            <td><a class="clm-dl" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;version_id=<?php echo $vid; ?>"><?php echo e($v['original_filename']); ?></a>
                                <?php if ($clmOffice && $v['mime_type'] !== ContractService::PDF): ?> <a class="clm-pdf clm-small" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;version_id=<?php echo $vid; ?>&amp;pdf=1" title="<?php echo e(t('contracts.pdf_title')); ?>"><?php echo e(t('contracts.pdf_link')); ?></a><?php endif; ?>
                                <div class="clm-small"><?php echo e($fmtBytes((int)$v['file_size'])); ?> &middot; <span class="clm-mono" title="SHA-256 <?php echo e($v['sha256']); ?>">SHA-256 <?php echo e(substr($v['sha256'], 0, 12)); ?></span></div>
                                <?php if ($v['note'] !== ''): ?><div class="clm-small"><?php echo e($v['note']); ?></div><?php endif; ?></td>
                            <td><?php echo e(t('contracts.source_' . $v['source'])); ?><?php if ($v['based_on_version_id'] && isset($clmById[(int)$v['based_on_version_id']])): ?><div class="clm-small"><?php echo e(t('contracts.based_on', (int)$clmById[(int)$v['based_on_version_id']]['version_no'])); ?></div><?php endif; ?></td>
                            <td><?php echo e($v['uploaded_by_name'] ?: (!empty($v['portal_link_id']) ? t('contracts.portal_uploader', (string)($v['portal_name'] ?: $v['portal_email'])) : '-')); ?><div class="clm-small"><?php echo e(ContractService::localTime($v['uploaded_at'])); ?></div></td>
                            <td>
                                <?php if ($v['silent_count'] === null): ?>
                                <?php elseif ((int)$v['silent_count'] > 0): ?><span class="clm-pill clm-warn"><?php echo e(t('contracts.badge_silent', (int)$v['silent_count'])); ?></span>
                                <?php else: ?><span class="clm-pill clm-good"><?php echo e(t('contracts.badge_no_silent')); ?></span><?php endif; ?>
                                <?php if ($clmAgreed && (int)$clmAgreed['version_id'] === (int)$v['id']): ?><span class="clm-pill clm-st-approval clm-agreed-pill"><?php echo e(t('contracts.agreed_pill')); ?></span><?php endif; ?>
                                <?php $clmHidReal = isset($clmAnalysis[(int)$v['id']]['hidden']) ? count(ContractDocx::realHidden($clmAnalysis[(int)$v['id']]['hidden'])) : (int)$v['hidden_count']; ?>
                                <?php if ($clmHidReal > 0): ?><span class="clm-pill clm-warn"><?php echo e(t('contracts.badge_hidden', $clmHidReal)); ?></span><?php endif; ?>
                                <?php if ((int)$v['risk_count'] > 0): ?><span class="clm-pill clm-warn"><?php echo e(t('contracts.badge_risks', (int)$v['risk_count'])); ?></span><?php endif; ?>
                                <?php $tc = (int)$v['tracked_insertions'] + (int)$v['tracked_deletions'] + (int)$v['tracked_formatting']; if ($tc > 0): ?><span class="clm-pill"><?php echo e(t('contracts.badge_tracked', $tc)); ?></span><?php endif; ?>
                                <?php if ((int)$v['comment_count'] > 0): ?><span class="clm-pill"><?php echo e(t('contracts.badge_comments', (int)$v['comment_count'])); ?></span><?php endif; ?>
                                <?php if ($clmCanUpload && $v !== $clmVersions[0]): ?>
                                <details class="clm-restore"><summary class="clm-small"><?php echo e(t('contracts.restore_link')); ?></summary>
                                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-restore-form" data-disable-on-submit>
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="op" value="restore">
                                        <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                                        <label class="clm-small"><input type="checkbox" name="confirm_restore" value="1" required> <?php echo e(t('contracts.restore_confirm', (int)$v['version_no'], (int)$clmVersions[0]['version_no'] + 1)); ?></label>
                                        <button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.restore_button', (int)$v['version_no'])); ?></button>
                                    </form>
                                </details>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php foreach ($clmVersions as $v): $an = $clmAnalysis[(int)$v['id']] ?? []; $sil = $an['silent'] ?? null;
                        $clmHid = ContractDocx::realHidden($an['hidden'] ?? []);
                        $clmPlace = array_values(array_filter($an['hidden'] ?? [], fn($h) => ContractDocx::isSignaturePlaceholder((string)($h['text'] ?? ''))));
                        // Our own versions made from a returned file carry its stamp: they were not sent back.
                        if ($v['source'] === 'internal' && !empty($an['returned']['override'])) unset($an['returned']);
                        $hasReview = $sil || !empty($an['returned']) || !empty($an['hidden']) || !empty($an['risks']) || !empty($an['comments']) || !empty($an['authors']) || !empty($an['meta']);
                        if (!$hasReview) continue; ?>
                    <details class="clm-review" id="review-v<?php echo (int)$v['version_no']; ?>"<?php echo ((int)$v['silent_count'] > 0 || $clmHid || !empty($an['returned'])) && $v === $clmVersions[0] ? ' open' : ''; ?>>
                        <summary><?php echo e(t('contracts.review_of', (int)$v['version_no'])); ?></summary>
                        <?php $ret = $an['returned'] ?? null; if ($ret): ?>
                        <div class="clm-banner <?php echo $ret['status'] === 'matched' ? 'clm-banner-ok' : 'clm-banner-err'; ?> clm-returned" data-returned="<?php echo e($ret['status']); ?>">
                            <?php echo e($ret['status'] === 'matched' ? t(!empty($ret['override']) ? 'contracts.returned_override' : 'contracts.returned_matched', (int)$ret['version_no'])
                                       : t('contracts.returned_' . $ret['status'])); ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($sil): ?>
                        <h3><?php echo e(t('contracts.silent_heading', (int)$sil['base_version_no'])); ?></h3>
                        <p class="clm-small"><?php echo e($sil['method'] === 'pdf_text' ? t('contracts.silent_help_pdf') : t('contracts.silent_help')); ?></p>
                        <?php if (!$sil['changes']): ?>
                        <p class="clm-small clm-chain-ok"><?php echo e(t('contracts.silent_none')); ?></p>
                        <?php endif; ?>
                        <?php foreach ($sil['changes'] as $ch): ?>
                        <div class="clm-change">
                            <?php if ($ch['context'] !== ''): ?><div class="ctx"><?php echo e(t('contracts.after_paragraph')); ?> &ldquo;<?php echo e(mb_strimwidth($ch['context'], 0, 120, '...')); ?>&rdquo;</div><?php endif; ?>
                            <strong><?php echo e(t('contracts.change_' . $ch['kind'])); ?>:</strong> <?php echo clmSegs($ch['segs']); ?>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($clmHid): ?>
                        <h3><?php echo e(t('contracts.hidden_heading')); ?></h3>
                        <p class="clm-small"><?php echo e(t('contracts.hidden_help')); ?></p>
                        <?php foreach ($clmHid as $hf): ?>
                        <div class="clm-hidden"><strong><?php echo e(t('contracts.hidden_' . $hf['reason'])); ?></strong> (<?php echo e(t('contracts.paragraph_n', (int)$hf['paragraph'])); ?>): &ldquo;<?php echo e($hf['text']); ?>&rdquo;</div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($clmPlace): ?>
                        <details class="clm-placeholders" id="placeholders-v<?php echo (int)$v['version_no']; ?>">
                            <summary><strong><?php echo e(t('contracts.placeholder_heading', count($clmPlace))); ?></strong></summary>
                            <p class="clm-small"><?php echo e(t('contracts.placeholder_help')); ?></p>
                            <ul class="clm-small clm-mono"><?php foreach ($clmPlace as $hf): ?><li><?php echo e(t('contracts.paragraph_n', (int)$hf['paragraph'])); ?>: <?php echo e($hf['text']); ?></li><?php endforeach; ?></ul>
                        </details>
                        <?php endif; ?>
                        <?php if (!empty($an['risks'])): ?>
                        <h3><?php echo e(t('contracts.risks_heading')); ?></h3>
                        <ul class="clm-small"><?php foreach ($an['risks'] as $rk): ?><li><?php echo e(clmRiskText((string)$rk['code'])); ?><?php if ($rk['detail'] !== ''): ?>: <span class="clm-mono"><?php echo e($rk['detail']); ?></span><?php endif; ?></li><?php endforeach; ?></ul>
                        <?php endif; ?>
                        <?php if (!empty($an['comments'])): ?>
                        <h3><?php echo e(t('contracts.comments_heading')); ?></h3>
                        <p class="clm-small"><?php echo e(t('contracts.comments_help')); ?></p>
                        <ul class="clm-small"><?php foreach ($an['comments'] as $cm): ?><li><strong><?php echo e($cm['author'] ?: '?'); ?></strong>: <?php echo e($cm['text']); ?></li><?php endforeach; ?></ul>
                        <?php endif; ?>
                        <?php if (!empty($an['authors']) || !empty($an['meta'])): ?>
                        <h3><?php echo e(t('contracts.metadata_heading')); ?></h3>
                        <p class="clm-small">
                            <?php if (!empty($an['authors'])): ?><?php echo e(t('contracts.change_authors')); ?>: <?php echo e(implode(', ', $an['authors'])); ?><br><?php endif; ?>
                            <?php foreach (($an['meta'] ?? []) as $mk => $mv): if (preg_match('/^\d{4}-\d\d-\d\dT[\d:.]+Z$/', (string)$mv)) $mv = ContractService::localTime((string)$mv); ?><?php echo e($mk); ?>: <?php echo e($mv); ?><br><?php endforeach; ?>
                        </p>
                        <?php endif; ?>
                    </details>
                    <?php endforeach; ?>
                    <?php endif; ?>

                    <?php $clmMayBrowse = $clmSvc->canEditInBrowser($clmCtx, $clm); if (($clmCanUpload || $clmMayBrowse) && $clmVersions && $clmVersions[0]['mime_type'] === ContractDocx::MIME): ?>
                    <div id="browserEdit" style="margin:12px 0;">
                        <?php if ($clmMayBrowse): ?>
                        <a class="clm-btn" id="edOpen" href="legal-contract-edit.php?id=<?php echo (int)$clmId; ?>"><?php echo e(t('contracts.ed_open', (int)$clmVersions[0]['version_no'])); ?></a>
                        <span class="clm-small"><?php echo e(t('contracts.ed_open_help')); ?></span>
                        <?php else: ?><p class="clm-small" id="edNotAssigned"><?php echo e(t('contracts.ed_not_assigned')); ?></p><?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($clmLegalSide && ($clmM365Ready || $clmM365Open || $isAdmin || ($clmCanUpload && $clmM365Docx))): ?>
                    <div id="m365" class="clm-m365">
                        <h2 style="font-size:14px;"><?php echo e(t('contracts.m365_heading')); ?></h2>
                        <?php if ($clmM365Open): $mo = $clmM365Open; $moId = (int)$mo['id']; ?>
                        <div class="clm-m365-out" data-status="<?php echo e($mo['status']); ?>" data-changed="<?php echo ContractSharePoint::changed($mo) ? '1' : '0'; ?>">
                            <p style="margin:0 0 6px;"><strong><?php echo e(t('contracts.m365_out', (int)$mo['version_no'], (string)($mo['sent_by_name'] ?: $mo['sent_by_username'] ?: '-'), ContractService::localTime($mo['sent_at']))); ?></strong></p>
                            <?php if ($mo['status'] === 'missing'): ?>
                            <p class="clm-small" id="m365Missing"><?php echo e(t('contracts.m365_missing')); ?></p>
                            <?php else: ?>
                            <p style="margin:0 0 8px;"><a class="clm-btn" id="m365Open" href="<?php echo e($mo['web_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e(t('contracts.m365_open')); ?></a>
                                <span class="clm-small" style="margin-left:8px;"><?php echo e($mo['file_name']); ?></span></p>
                            <p class="clm-small" id="m365State"><?php echo e(ContractSharePoint::changed($mo)
                                ? t('contracts.m365_changed', ContractService::localTime($mo['remote_modified_at']), (string)($mo['remote_modified_by'] ?: '-'))
                                : t('contracts.m365_unchanged')); ?><?php if (!empty($mo['check_error'])): ?> <span class="clm-warn"><?php echo e(t((string)$mo['check_error'])); ?></span><?php endif; ?>
                                <?php if ($mo['last_checked_at']): ?> <?php echo e(t('contracts.m365_checked_at', ContractService::localTime($mo['last_checked_at']))); ?><?php endif; ?></p>
                            <?php endif; ?>
                            <?php if ($clmCanUpload): ?>
                            <div class="clm-row" style="gap:8px; align-items:center;">
                                <?php if ($mo['status'] === 'open' && $clmM365Ready): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="m365Return" data-disable-on-submit>
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="m365_return"><input type="hidden" name="link_id" value="<?php echo $moId; ?>">
                                    <button type="submit" class="clm-btn"><?php echo e(t('contracts.m365_return_btn')); ?></button>
                                </form>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="m365Refresh">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="m365_refresh"><input type="hidden" name="link_id" value="<?php echo $moId; ?>">
                                    <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.m365_refresh_btn')); ?></button>
                                </form>
                                <?php endif; ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="m365Close" class="clm-small" style="display:flex; gap:6px; align-items:center;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="m365_close"><input type="hidden" name="link_id" value="<?php echo $moId; ?>">
                                    <label><input type="checkbox" name="confirm_close" value="1" required> <?php echo e(t('contracts.m365_confirm_close')); ?></label>
                                    <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.m365_close_btn')); ?></button>
                                </form>
                            </div>
                            <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.m365_return_help')); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php elseif (!$clmM365Ready): ?>
                        <p class="clm-small" id="m365Setup"><?php echo e(t('contracts.m365_not_set_up')); ?><?php if ($isAdmin): ?> <a href="legal-clm-settings.php"><?php echo e(t('contracts.cs_link')); ?></a><?php endif; ?></p>
                        <?php if ($clmCanUpload && $clmM365Docx) echo $clmReviewByHand(false); ?>
                        <?php elseif ($clmCanUpload && $clmM365Docx): ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="m365Send" class="clm-row" data-disable-on-submit style="align-items:flex-end;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="m365_send">
                            <div><label for="m365Ver"><?php echo e(t('contracts.m365_version')); ?></label><select id="m365Ver" name="version_id">
                                <?php foreach ($clmM365Docx as $v): ?><option value="<?php echo (int)$v['id']; ?>">v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?></option><?php endforeach; ?>
                            </select></div>
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.m365_send_btn')); ?></button>
                        </form>
                        <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.m365_send_help')); ?></p>
                        <?php echo $clmReviewByHand(true); ?>
                        <?php elseif ($clmCanUpload): ?>
                        <p class="clm-small"><?php echo e(t('contracts.m365_need_word')); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($clmCanUpload): ?>
                    <?php if ($clmM365Open && $clmM365Open['status'] === 'open'): ?><p class="clm-banner" id="m365UploadWarn" style="margin-top:14px; background:#fffbeb; border-color:#fcd34d; color:#92400e;"><?php echo e(t('contracts.m365_upload_warn', (int)$clmM365Open['version_no'])); ?></p><?php endif; ?>
                    <form method="post" enctype="multipart/form-data" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="margin-top:14px;" id="uploadForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="upload">
                        <h2 style="font-size:14px;"><?php echo e(t('contracts.upload_heading')); ?></h2>
                        <div class="clm-row">
                            <div><label for="u_file"><?php echo e(t('contracts.f_file')); ?></label><input id="u_file" type="file" name="contract_file" accept=".docx,.pdf,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required></div>
                            <div><label for="u_src"><?php echo e(t('contracts.f_source')); ?></label><select id="u_src" name="source">
                                <option value="internal"><?php echo e(t('contracts.source_internal')); ?></option>
                                <option value="counterparty"><?php echo e(t('contracts.source_counterparty')); ?></option>
                            </select></div>
                            <?php if ($clmVersions): ?>
                            <div><label for="u_base"><?php echo e(t('contracts.f_based_on')); ?></label><select id="u_base" name="based_on_version_id">
                                <option value=""><?php echo e(t('contracts.f_based_on_auto')); ?></option>
                                <?php foreach ($clmVersions as $v): ?><option value="<?php echo (int)$v['id']; ?>">v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?></option><?php endforeach; ?>
                            </select></div>
                            <?php endif; ?>
                            <div style="flex:1; min-width:180px;"><label for="u_note"><?php echo e(t('contracts.note')); ?></label><input id="u_note" name="version_note" maxlength="1000" style="width:100%;"></div>
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.upload_btn')); ?></button>
                        </div>
                        <p class="clm-small" style="margin:8px 0 0;"><?php echo e(t('contracts.upload_help')); ?></p>
                    </form>
                    <?php endif; ?>
                </div>
