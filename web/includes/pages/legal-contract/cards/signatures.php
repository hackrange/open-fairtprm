<?php // Legal contract page, card #signatures. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="signatures">
                    <h2><?php echo e(t('contracts.sign_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.sign_help')); ?></p>
                    <?php $clmCertDefault = ContractSignatureService::certificateMode(['certificate_mode' => null]); $clmCertOwn = (string)($clm['certificate_mode'] ?? ''); ?>
                    <?php if ($clmSigCan && !in_array($clm['status'], ContractService::CLOSED, true)): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="certModeForm" class="clm-small" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin:0 0 10px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="cert_mode">
                        <label for="certificate_mode" style="margin:0;"><?php echo e(t('contracts.cert_mode_label')); ?></label>
                        <select name="certificate_mode" id="certificate_mode">
                            <option value=""<?php echo $clmCertOwn === '' ? ' selected' : ''; ?>><?php echo e(t('contracts.cert_mode_default', t('contracts.cert_mode_' . $clmCertDefault))); ?></option>
                            <option value="attached"<?php echo $clmCertOwn === 'attached' ? ' selected' : ''; ?>><?php echo e(t('contracts.cert_mode_attached')); ?></option>
                            <option value="separate"<?php echo $clmCertOwn === 'separate' ? ' selected' : ''; ?>><?php echo e(t('contracts.cert_mode_separate')); ?></option>
                        </select>
                        <button type="submit" class="clm-btn clm-btn-outline" id="certModeSave"><?php echo e(t('contracts.cert_mode_save')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if ($clmSigNew): ?>
                    <div class="clm-banner" id="signNewLinks" style="background:#ecfdf5; border-color:#10b981; color:#065f46;">
                        <div><?php echo e(t('contracts.sign_new_links')); ?></div>
                        <?php foreach ($clmSigNew as $i => $sn): ?>
                        <label style="display:block; font-size:12px; margin-top:6px;" for="signNewUrl<?php echo (int)$i; ?>"><?php echo e($sn['name'] . ' <' . $sn['email'] . '>'); ?><?php if (!$sn['emailed']): ?> <strong><?php echo e(t('contracts.sign_not_emailed')); ?></strong><?php endif; ?></label>
                        <input type="text" readonly class="clm-sign-new-url" id="signNewUrl<?php echo (int)$i; ?>" data-email="<?php echo e($sn['email']); ?>" value="<?php echo e($sn['url']); ?>" style="width:100%; font-family:monospace; font-size:12px;">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php $clmConnReq = $clmSigRequests ? (new ContractSignatureService($db, $clmSvc))->connectorRequests($clmId) : [];
                          foreach ($clmSigRequests as $sr): ?>
                    <div class="clm-sign-request" data-sign-request="<?php echo (int)$sr['id']; ?>" data-state="<?php echo e($sr['state']); ?>" style="border-top:1px solid #eee; padding:10px 0;">
                        <?php if ($sr['method'] === 'external'): $extSvc = ContractSignatureService::EXTERNAL_SERVICES[$sr['external_service']] ?? 'other';
                            $extName = in_array($extSvc, ['wet_ink', 'other'], true) ? t('contracts.ext_service_' . $extSvc) : $extSvc; ?>
                        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;" class="clm-sign-external" data-service="<?php echo e($sr['external_service']); ?>">
                            <span class="clm-pill clm-sign-state"><?php echo e(t('contracts.ext_state', $extName)); ?></span>
                            <span class="clm-small"><?php echo e(t('contracts.ext_line', (string)($sr['external_signed_on'] ?? t('contracts.signed_unknown')), (string)$sr['external_signers'], isset($clmConnReq[(int)$sr['id']]) ? t('contracts.ext_by_connector', $extName) : (string)($sr['created_by_name'] ?? '-'), ContractService::localTime($sr['created_at']))); ?></span>
                        </div>
                        <?php if ($sr['external_ref'] !== ''): ?><div class="clm-small"><?php echo e(t('contracts.ext_ref', (string)$sr['external_ref'])); ?></div><?php endif; ?>
                        <?php $extChk = json_decode((string)$sr['external_check'], true) ?: []; ?>
                        <div class="clm-banner clm-ext-verdict <?php echo in_array($sr['external_verdict'], ['valid'], true) ? 'clm-banner-ok' : ($sr['external_verdict'] === 'valid_untrusted' ? 'clm-banner-sign' : 'clm-banner-err'); ?>" data-verdict="<?php echo e($sr['external_verdict']); ?>" style="margin:6px 0;">
                            <strong><?php echo e(t('contracts.ext_verdict_' . ($sr['external_verdict'] !== '' ? $sr['external_verdict'] : 'none'))); ?></strong>
                            <?php foreach (($extChk['signatures'] ?? []) as $g): ?><div class="clm-small clm-ext-sig"><?php echo e(clmSigLine($g)); ?></div><?php endforeach; ?>
                            <?php if (!empty($extChk['envelope_id'])): ?><div class="clm-small"><?php echo e(t('contracts.ext_envelope', (string)$extChk['envelope_id'])); ?></div><?php endif; ?>
                            <?php if ($sr['external_override'] !== ''): ?><div class="clm-small clm-ext-override"><?php echo e(t('contracts.ext_override_shown', (string)$sr['external_override'])); ?></div><?php endif; ?>
                            <?php if ($sr['external_verdict'] === 'valid_untrusted' && $clmLegalSide): ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-ext-recheck" style="margin-top:6px;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="sign_recheck">
                                <input type="hidden" name="request_id" value="<?php echo (int)$sr['id']; ?>">
                                <button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.ext_recheck_btn')); ?></button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <?php else: ?>
                        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                            <span class="clm-pill clm-sign-state"><?php echo e(t('contracts.sign_state_' . $sr['state'])); ?></span>
                            <span class="clm-small"><?php echo e(t('contracts.sign_request_line', (int)$sr['version_no'], (int)$sr['document_pages'], (string)($sr['created_by_name'] ?? '-'), ContractService::localTime($sr['created_at']))); ?></span>
                            <span class="clm-small"><?php echo e(t($sr['signing_order'] === 'sequential' ? 'contracts.sign_order_sequential' : 'contracts.sign_order_parallel')); ?></span>
                        </div>
                        <div class="clm-small" style="font-family:monospace;">SHA-256 <?php echo e($sr['document_sha256']); ?></div>
                        <?php endif; ?>
                        <?php if ($sr['method'] !== 'external'): ?>
                        <?php if ($sr['state'] === 'out'): ?><div class="clm-small"><?php echo e(t('contracts.sign_expires', ContractService::localTime($sr['expires_at']))); ?></div><?php endif; ?>
                        <?php if ($sr['state'] === 'voided'): ?><div class="clm-small"><?php echo e(t('contracts.sign_void_reason', (string)$sr['void_reason'])); ?></div><?php endif; ?>
                        <?php if ($sr['seal_error'] && $sr['state'] === 'out'): ?><div class="clm-banner" style="margin:8px 0;"><?php echo e(t('contracts.sign_seal_failed_help')); ?></div><?php endif; ?>
                        <table class="vendor-table" style="box-shadow:none; margin:8px 0;">
                            <thead><tr><th>#</th><th><?php echo e(t('contracts.sign_col_signer')); ?></th><th><?php echo e(t('contracts.sign_col_step')); ?></th><th><?php echo e(t('contracts.sign_col_when')); ?></th><th></th></tr></thead>
                            <tbody>
                            <?php $srPlace = $sr['method'] === 'fairtprm' ? $clmSigSvc->placementsSummary($sr) : []; ?>
                            <?php foreach ($sr['signers'] as $sg): ?>
                            <tr data-signer="<?php echo (int)$sg['id']; ?>" data-step="<?php echo e($sg['step']); ?>">
                                <td><?php echo (int)$sg['sign_order']; ?></td>
                                <td><?php echo e($sg['name']); ?> &lt;<?php echo e($sg['email']); ?>&gt;
                                    <div class="clm-small clm-sign-place"><?php echo e(!empty($srPlace[(int)$sg['id']]) ? t('contracts.sign_places_pages', implode(', ', $srPlace[(int)$sg['id']])) : t('contracts.sign_places_page')); ?></div>
                                    <div class="clm-small"><?php echo e(trim(($sg['title'] !== '' ? $sg['title'] . ', ' : '') . $sg['company'], ', ')); ?> <?php echo e(t($sg['party'] === 'ours' ? 'contracts.sign_party_ours' : 'contracts.sign_party_theirs')); ?></div></td>
                                <td><span class="clm-pill"><?php echo e(t('contracts.sign_step_' . $sg['step'])); ?></span>
                                    <?php if ($sg['step'] === 'signed'): ?><div class="clm-small"><?php echo e(t('contracts.sign_as', (string)$sg['signed_name'])); ?></div><?php endif; ?>
                                    <?php if ($sg['step'] === 'declined' && isset($clmSigReasons[(int)$sg['id']])): ?><div class="clm-small clm-sign-reason" style="white-space:pre-wrap;"><?php echo e($clmSigReasons[(int)$sg['id']]); ?></div><?php endif; ?></td>
                                <td class="clm-small"><?php echo e(ContractService::localTime($sg['signed_at'] ?? $sg['declined_at'] ?? $sg['viewed_at'] ?? $sg['consent_at'] ?? $sg['verified_at'] ?? $sg['invited_at'] ?? null)); ?></td>
                                <td><?php if ($clmSigCan && $sr['state'] === 'out' && in_array($sg['step'], ['invited', 'opened', 'verified', 'consented', 'viewed', 'locked'], true)): ?>
                                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="op" value="sign_resend">
                                        <input type="hidden" name="signer_id" value="<?php echo (int)$sg['id']; ?>">
                                        <button type="submit" class="clm-btn clm-btn-outline clm-sign-resend" style="padding:3px 10px;"><?php echo e(t('contracts.sign_resend')); ?></button>
                                    </form><?php endif; ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                            <?php if ($sr['method'] !== 'external'): ?>
                            <a class="clm-btn clm-btn-outline clm-sign-doc" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;sign_request=<?php echo (int)$sr['id']; ?>&amp;which=document"><?php echo e(t('contracts.sign_download_document')); ?></a>
                            <?php endif; ?>
                            <?php if ((int)$sr['has_executed']): ?>
                            <a class="clm-btn clm-sign-executed" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;sign_request=<?php echo (int)$sr['id']; ?>&amp;which=executed"><?php echo e(t('contracts.sign_download_executed')); ?></a>
                            <span class="clm-small" style="font-family:monospace;">SHA-256 <?php echo e((string)$sr['executed_sha256']); ?></span>
                            <?php if ((int)($sr['has_certificate'] ?? 0)): ?>
                            <a class="clm-btn clm-btn-outline clm-sign-certificate" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;sign_request=<?php echo (int)$sr['id']; ?>&amp;which=certificate"><?php echo e(t('contracts.sign_download_certificate')); ?></a>
                            <?php endif; ?>
                            <?php if ($sr['vendor_document_id'] !== null && !empty($clm['vendor_request_id'])): ?>
                            <a class="clm-btn clm-btn-outline clm-sign-filed" href="vendor-onboarding.php?id=<?php echo (int)$clm['vendor_request_id']; ?>&amp;tab=documents"><?php echo e(t('contracts.sign_filed_link')); ?></a>
                            <?php elseif ($clmSigCan && $sr['state'] === 'completed' && !empty($clm['vendor_request_id']) && !empty($clm['restricted'])): ?>
                            <span class="clm-small" id="signFileRestricted"><?php echo e(t('contracts.err_file_restricted')); ?></span>
                            <?php elseif ($clmSigCan && $sr['state'] === 'completed' && !empty($clm['vendor_request_id'])): ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="sign_file_vendor">
                                <input type="hidden" name="request_id" value="<?php echo (int)$sr['id']; ?>">
                                <button type="submit" class="clm-btn clm-btn-outline" id="signFileVendor"><?php echo e(t('contracts.sign_file_btn')); ?></button>
                            </form>
                            <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($clmSigCan && $sr['state'] === 'out' && $sr['all_signed']): ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="sign_finalize">
                                <input type="hidden" name="request_id" value="<?php echo (int)$sr['id']; ?>">
                                <button type="submit" class="clm-btn" id="signFinalize"><?php echo e(t('contracts.sign_finalize')); ?></button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <?php if ($clmSigCan && $sr['state'] === 'out'): ?>
                        <details style="margin-top:8px;" class="clm-sign-void">
                            <summary style="cursor:pointer; font-size:13px;"><?php echo e(t('contracts.sign_void')); ?></summary>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-sign-void-form">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="sign_void">
                                <input type="hidden" name="request_id" value="<?php echo (int)$sr['id']; ?>">
                                <label for="void_reason_<?php echo (int)$sr['id']; ?>"><?php echo e(t('contracts.sign_void_label')); ?></label>
                                <input id="void_reason_<?php echo (int)$sr['id']; ?>" name="reason" maxlength="1000" required style="width:100%;">
                                <button type="submit" class="clm-btn clm-btn-outline" style="margin-top:6px;"><?php echo e(t('contracts.sign_void_btn')); ?></button>
                            </form>
                        </details>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
<?php require __DIR__ . '/docusign.php'; ?>
<?php require __DIR__ . '/adobesign.php'; ?>
                    <?php if ($clmSigCan && $clmSigBlock === ''): ?>
                    <?php $clmDesign = $clmSigSvc->designer($clm); ?>
                    <?php if ($clmDesign): ?>
                    <details id="signDesign" class="clm-sd"<?php echo $clmDesign['fields'] ? '' : ' open'; ?> style="margin-top:10px;">
                        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.sd_heading')); ?>
                            <span class="clm-small" id="sdCount"><?php echo e(t('contracts.sd_count', count($clmDesign['fields']))); ?></span></summary>
                        <p class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.sd_help')); ?></p>
                        <p class="clm-small" style="margin:6px 0;" id="sdRowsHelp"><?php echo e(t('contracts.sd_rows_help')); ?></p>
                        <div class="clm-sd-bar" id="sdBar">
                            <label for="sdSigner"><?php echo e(t('contracts.sd_for')); ?></label>
                            <select id="sdSigner">
                                <?php for ($n = 1; $n <= 6; $n++): ?><option value="<?php echo $n; ?>"><?php echo e(t('contracts.sd_signer', $n)); ?></option><?php endfor; ?>
                            </select>
                            <span class="clm-sd-palette" id="sdPalette" role="group" aria-label="<?php echo e(t('contracts.sd_palette')); ?>">
                                <?php foreach (ContractSignSpots::KINDS as $k): ?>
                                <button type="button" class="clm-sd-tool" data-kind="<?php echo e($k); ?>" title="<?php echo e(t('contracts.sd_tool_help')); ?>"><?php echo e(t('contracts.sd_kind_' . $k)); ?></button>
                                <?php endforeach; ?>
                            </span>
                        </div>
                        <div class="clm-sd-legend clm-small"><span class="clm-sd-swatch clm-sd-tagsw"></span> <?php echo e(t('contracts.sd_tags_legend')); ?></div>
                        <div class="clm-sd-pages" id="sdPages"
                             data-src="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;sign_page="
                             data-design="<?php echo e(json_encode($clmDesign)); ?>"
                             data-labels="<?php echo e(json_encode([
                                 'signers' => array_map(fn($n) => t('contracts.sd_signer', $n), range(1, 6)),
                                 'side' => t('contracts.sd_signer_side', '{signer}', '{side}'), 'named' => t('contracts.sd_signer_named', '{signer}', '{name}'),
                                 'kinds' => array_combine(ContractSignSpots::KINDS, array_map(fn($k) => t('contracts.sd_kind_' . $k), ContractSignSpots::KINDS)),
                                 'remove' => t('contracts.sd_remove'), 'page' => t('contracts.sd_page', '{n}'), 'count' => t('contracts.sd_count', '{n}'),
                                 'unsaved' => t('contracts.sd_unsaved'), 'overlap' => t('contracts.sd_overlap'), 'overlap_save' => t('contracts.sd_overlap_save'), 'tag' => t('contracts.sd_tag'), 'field' => t('contracts.sd_field_label', '{kind}', '{signer}'),
                             ], JSON_UNESCAPED_UNICODE)); ?>"></div>
                        <noscript><p class="clm-small"><?php echo e(t('contracts.sd_noscript')); ?></p></noscript>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="sdForm" class="clm-sd-save">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="sign_layout_save">
                            <input type="hidden" name="layout" id="sdLayout" value="<?php echo e(json_encode($clmDesign['fields'])); ?>">
                            <button type="submit" class="clm-btn" id="sdSave"><?php echo e(t('contracts.sd_save')); ?></button>
                            <button type="button" class="clm-btn clm-btn-outline" id="sdClear"><?php echo e(t('contracts.sd_clear')); ?></button>
                            <span class="clm-small" id="sdState" aria-live="polite"></span>
                        </form>
                    </details>
                    <?php endif; ?>
                    <details id="signSend" open style="margin-top:10px;">
                        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.sign_send_heading', $clmSigVersion ? (int)$clmSigVersion['version_no'] : 0)); ?></summary>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="signForm" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="sign_create">
                            <?php $clmViaDs = ContractDocuSignService::ready(); $clmViaAs = ContractAdobeSignService::ready(); if ($clmViaDs || $clmViaAs): ?>
                            <fieldset id="signVia" style="border:0; padding:0; margin:6px 0;"><legend style="font-size:13px; font-weight:500;"><?php echo e(t('contracts.ds_via_label')); ?></legend>
                                <label style="font-weight:normal; margin-right:14px;"><input type="radio" name="via" value="builtin" id="signViaBuiltin" checked> <?php echo e(t('contracts.ds_via_builtin')); ?></label>
                                <?php if ($clmViaDs): ?><label style="font-weight:normal; margin-right:14px;"><input type="radio" name="via" value="docusign" id="signViaDocusign"> <?php echo e(t('contracts.ds_via_docusign')); ?></label><?php endif; ?>
                                <?php if ($clmViaAs): ?><label style="font-weight:normal;"><input type="radio" name="via" value="adobesign" id="signViaAdobesign"> <?php echo e(t('contracts.ds_via_adobesign')); ?></label><?php endif; ?>
                                <div class="clm-small"><?php echo e(t('contracts.ds_via_help')); ?></div>
                            </fieldset>
                            <?php endif; ?>
                            <p class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.sign_signers_help')); ?></p>
                            <p class="clm-small" style="margin:6px 0;" id="signRowsHelp"><?php echo e(t('contracts.sign_rows_help')); ?></p>
                            <?php $clmAuthorities = (new ContractSigningAuthority($db))->authorities(); ?>
                            <?php if ($clmAuthorities): ?><p class="clm-small" style="margin:6px 0;" id="signAuthorityHelp"><?php echo e(t('contracts.sign_authority_help')); ?></p><?php endif; ?>
                            <table class="vendor-table clm-sign-rows" style="box-shadow:none;">
                                <thead><tr><th>#</th><th><?php echo e(t('contracts.sign_f_name')); ?></th><th><?php echo e(t('contracts.sign_f_email')); ?></th><th><?php echo e(t('contracts.sign_f_title')); ?></th><th><?php echo e(t('contracts.sign_f_company')); ?></th><th><?php echo e(t('contracts.sign_f_party')); ?></th><?php if ($clmAuthorities): ?><th><?php echo e(t('contracts.sign_f_authority')); ?></th><?php endif; ?></tr></thead>
                                <tbody>
                                <?php for ($i = 0; $i < 6; $i++): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td><input name="signers[<?php echo $i; ?>][name]" id="s_name_<?php echo $i; ?>" maxlength="200" aria-label="<?php echo e(t('contracts.sign_f_name')); ?> <?php echo $i + 1; ?>"<?php echo $i === 0 ? ' required' : ''; ?>></td>
                                    <td><input name="signers[<?php echo $i; ?>][email]" id="s_email_<?php echo $i; ?>" type="email" maxlength="254" aria-label="<?php echo e(t('contracts.sign_f_email')); ?> <?php echo $i + 1; ?>"<?php echo $i === 0 ? ' required' : ''; ?>></td>
                                    <td><input name="signers[<?php echo $i; ?>][title]" id="s_title_<?php echo $i; ?>" maxlength="200" aria-label="<?php echo e(t('contracts.sign_f_title')); ?> <?php echo $i + 1; ?>"></td>
                                    <td><input name="signers[<?php echo $i; ?>][company]" id="s_company_<?php echo $i; ?>" maxlength="200" aria-label="<?php echo e(t('contracts.sign_f_company')); ?> <?php echo $i + 1; ?>"></td>
                                    <td><select name="signers[<?php echo $i; ?>][party]" id="s_party_<?php echo $i; ?>" aria-label="<?php echo e(t('contracts.sign_f_party')); ?> <?php echo $i + 1; ?>">
                                        <option value="theirs"><?php echo e(t('contracts.sign_party_theirs')); ?></option>
                                        <option value="ours"><?php echo e(t('contracts.sign_party_ours')); ?></option>
                                    </select></td>
                                    <?php if ($clmAuthorities): ?>
                                    <td><select name="signers[<?php echo $i; ?>][authority]" id="s_authority_<?php echo $i; ?>" class="clm-sign-authority" aria-label="<?php echo e(t('contracts.sign_f_authority')); ?> <?php echo $i + 1; ?>">
                                        <option value=""><?php echo e(t('contracts.sign_authority_none')); ?></option>
                                        <?php foreach ($clmAuthorities as $au): ?>
                                        <option value="<?php echo (int)$au['id']; ?>" data-name="<?php echo e($au['full_name']); ?>" data-email="<?php echo e($au['email']); ?>" data-title="<?php echo e($au['job_title']); ?>"><?php echo e($au['full_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select></td>
                                    <?php endif; ?>
                                </tr>
                                <?php endfor; ?>
                                </tbody>
                            </table>
                            <div class="clm-grid">
                                <div><label for="sign_days"><?php echo e(t('contracts.sign_f_days')); ?></label><input id="sign_days" name="days" type="number" min="<?php echo ContractSignatureService::MIN_DAYS; ?>" max="<?php echo ContractSignatureService::MAX_DAYS; ?>" value="<?php echo ContractSignatureService::DEFAULT_DAYS; ?>" required></div>
                                <div><label style="font-weight:normal; margin-top:24px;"><input type="checkbox" name="sequential" value="1" id="sign_sequential"> <?php echo e(t('contracts.sign_f_sequential')); ?></label></div>
                                <div class="wide"><label for="sign_msg"><?php echo e(t('contracts.sign_f_message')); ?></label><textarea id="sign_msg" name="message" rows="3" maxlength="<?php echo ContractSignatureService::MESSAGE_MAX; ?>"></textarea></div>
                            </div>
                            <?php $clmSpots = $clmSigSvc->previewSpots($clm); ?>
                            <div id="signSpots" class="clm-sign-spots" data-groups="<?php echo count($clmSpots); ?>" style="margin-top:10px;">
                                <strong style="font-size:13px;"><?php echo e(t('contracts.spots_heading')); ?></strong>
                                <?php if (!$clmSpots): ?>
                                <p class="clm-small" id="signSpotsNone"><?php echo e(t('contracts.spots_none')); ?></p>
                                <?php else: ?>
                                <p class="clm-small"><?php echo e(t('contracts.spots_help')); ?></p>
                                <table class="vendor-table" style="box-shadow:none;">
                                    <thead><tr><th><?php echo e(t('contracts.spots_col_group')); ?></th><th><?php echo e(t('contracts.spots_col_where')); ?></th><th><?php echo e(t('contracts.spots_col_signer')); ?></th></tr></thead>
                                    <tbody>
                                    <?php foreach ($clmSpots as $gk => $g): ?>
                                    <tr data-spot-group="<?php echo e($gk); ?>">
                                        <td><?php echo e($g['party'] === 'ours' ? t('contracts.spots_ours') : ($g['party'] === 'theirs' ? t('contracts.spots_theirs') : ($g['index'] !== null ? t('contracts.spots_numbered', (int)$g['index']) : $gk))); ?>
                                            <div class="clm-small"><?php echo e(implode(', ', array_map(fn($k) => t('contracts.spot_kind_' . $k), $g['kinds']))); ?></div></td>
                                        <td class="clm-small"><?php echo e(t('contracts.spots_where', (int)$g['spots'], implode(', ', $g['pages']))); ?></td>
                                        <td><select name="spot_map[<?php echo e($gk); ?>]" aria-label="<?php echo e(t('contracts.spots_col_signer')); ?>">
                                            <option value="auto"><?php echo e(t('contracts.spots_auto')); ?></option>
                                            <?php for ($n = 1; $n <= ContractSignatureService::MAX_SIGNERS; $n++): ?><option value="<?php echo $n; ?>"><?php echo e(t('contracts.spots_signer_n', $n)); ?></option><?php endfor; ?>
                                            <option value="none"><?php echo e(t('contracts.spots_leave')); ?></option>
                                        </select></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <p class="clm-small"><?php echo e(t('contracts.spots_fallback')); ?></p>
                                <?php endif; ?>
                            </div>
                            <p class="clm-small" style="margin:8px 0;"><?php echo e(t('contracts.sign_send_help')); ?></p>
                            <button type="submit" class="clm-btn" id="signSubmit"><?php echo e(t('contracts.sign_send_btn')); ?></button>
                        </form>
                    </details>
                    <?php elseif (!$clmSigRequests || $clm['status'] === 'ready_for_signature'): ?>
                    <p class="clm-small" id="signBlocked" data-key="<?php echo e($clmSigBlock); ?>"><?php echo e(t($clmSigBlock === 'contracts.err_sign_open' ? 'contracts.sign_one_open' : ($clmSigBlock === 'contracts.err_denied' ? 'contracts.sign_legal_only' : $clmSigBlock))); ?></p>
                    <?php endif; ?>
                    <?php if ($clmExtCan): ?>
                    <details id="signExternal" style="margin-top:12px;"<?php echo $clmExtCheck ? ' open' : ''; ?>>
                        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.ext_heading')); ?></summary>
                        <p class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.ext_help')); ?></p>
                        <?php if ($clmExtCheck): $xc = $clmExtCheck['check']; ?>
                        <div class="clm-banner clm-banner-err" id="extCheck" data-verdict="<?php echo e($xc['verdict']); ?>">
                            <strong><?php echo e(t('contracts.ext_check_failed', (string)$clmExtCheck['file'], t('contracts.ext_verdict_' . $xc['verdict']))); ?></strong>
                            <?php foreach ($xc['signatures'] as $g): ?><div class="clm-small clm-ext-sig"><?php echo e(clmSigLine($g)); ?></div><?php endforeach; ?>
                            <?php if (in_array('envelope', $clmExtCheck['issues'], true)): ?><div class="clm-small" id="extEnvelopeMismatch"><?php echo e(t('contracts.ext_envelope_mismatch', (string)$xc['envelope_id'], (string)($clmExtForm['reference'] ?? ''))); ?></div><?php endif; ?>
                            <div style="margin-top:6px;"><?php echo e(t('contracts.ext_check_next')); ?></div>
                        </div>
                        <?php endif; ?>
                        <form method="post" enctype="multipart/form-data" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="extForm" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="sign_external">
                            <div class="clm-grid">
                                <div><label for="ext_service"><?php echo e(t('contracts.ext_service')); ?></label>
                                    <select id="ext_service" name="ext_service" required>
                                        <?php foreach (ContractSignatureService::EXTERNAL_SERVICES as $k => $nm): ?>
                                        <option value="<?php echo e($k); ?>"<?php echo ($clmExtForm['service'] ?? '') === $k ? ' selected' : ''; ?>><?php echo e(in_array($nm, ['wet_ink', 'other'], true) ? t('contracts.ext_service_' . $nm) : $nm); ?></option>
                                        <?php endforeach; ?>
                                    </select></div>
                                <div><label for="ext_reference"><?php echo e(t('contracts.ext_reference')); ?></label><input id="ext_reference" name="ext_reference" maxlength="200" value="<?php echo e((string)($clmExtForm['reference'] ?? '')); ?>"><div class="clm-small"><?php echo e(t('contracts.ext_reference_ph')); ?></div></div>
                                <div><label for="ext_signed_on"><?php echo e(t('contracts.ext_signed_on')); ?></label><input type="date" id="ext_signed_on" name="ext_signed_on" required max="<?php echo e(date('Y-m-d')); ?>" value="<?php echo e((string)($clmExtForm['signed_on'] ?? date('Y-m-d'))); ?>"></div>
                                <div class="wide"><label for="ext_signers"><?php echo e(t('contracts.ext_signers')); ?></label>
                                    <input id="ext_signers" name="ext_signers" maxlength="1000" required placeholder="<?php echo e(t('contracts.ext_signers_ph')); ?>" value="<?php echo e((string)($clmExtForm['signers'] ?? '')); ?>"></div>
                                <div class="wide"><label for="ext_file"><?php echo e(t('contracts.ext_file')); ?></label>
                                    <input type="file" id="ext_file" name="executed_file" accept="application/pdf,.pdf" required></div>
                                <div class="wide"><label for="ext_note"><?php echo e(t('contracts.note')); ?></label>
                                    <input id="ext_note" name="ext_note" maxlength="2000" value="<?php echo e((string)($clmExtForm['note'] ?? '')); ?>"></div>
                            <?php if ($clmExtCheck): ?>
                                <div class="wide"><label for="ext_override"><?php echo e(t('contracts.ext_override')); ?></label>
                                    <textarea id="ext_override" name="ext_override" maxlength="1000" rows="2"></textarea></div>
                            <?php endif; ?>
                            </div>
                            <button type="submit" class="clm-btn" id="extSubmit" style="margin-top:8px;"><?php echo e(t('contracts.ext_submit')); ?></button>
                        </form>
                    </details>
                    <?php endif; ?>
                </div>
