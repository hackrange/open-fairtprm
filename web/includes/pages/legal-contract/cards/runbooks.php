<?php // Legal contract page, card #runbooks. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="runbooks">
                    <h2><?php echo e(t('contracts.rb_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.rb_help')); ?></p>
                    <?php foreach ($clmRunbooks as $rb): $rbOpen = count(array_filter($rb['steps'], fn($x) => !in_array($x['state'], ['done', 'na'], true))); ?>
                    <section class="clm-rb" data-runbook="<?php echo e($rb['key']); ?>" data-ready="<?php echo $rb['ready'] ? '1' : '0'; ?>">
                        <h3><?php echo e(t('contracts.rb_' . $rb['key'] . '_title')); ?>
                            <?php if ($rb['ready']): ?><span class="clm-pill clm-rb-ok"><?php echo e(t('contracts.rb_ready')); ?></span>
                            <?php else: ?><span class="clm-pill clm-rb-todo"><?php echo e(t('contracts.rb_open', $rbOpen)); ?></span><?php endif; ?></h3>
                        <p class="clm-small" style="margin:0 0 6px;"><?php echo e(t('contracts.rb_' . $rb['key'] . '_intro')); ?></p>
                        <ol class="clm-rb-steps">
                        <?php foreach ($rb['steps'] as $st): ?>
                            <li data-step="<?php echo e($st['key']); ?>" data-state="<?php echo e($st['state']); ?>">
                                <span class="clm-rb-mark" aria-hidden="true"><?php echo ['done' => '&#10003;', 'wait' => '&#8230;', 'na' => '&#8211;'][$st['state']] ?? '&#9675;'; ?></span>
                                <span class="clm-sr"><?php echo e(t('contracts.rb_state_' . $st['state'])); ?>:</span>
                                <?php if ($st['key'] === 'role'): ?>
                                <strong><?php echo e(t('contracts.rb_step_role')); ?></strong>
                                <div class="clm-small"><?php echo e(implode('; ', array_map(fn($r) => t('contracts.rb_role_' . $r), $st['roles']))); ?></div>
                                <div class="clm-small"><?php echo e(t('contracts.rb_role_help')); ?></div>
                                <?php elseif ($st['key'] === 'clauses'): ?>
                                <strong><?php echo e(t('contracts.rb_step_clauses')); ?></strong>
                                <?php if (!$rb['clauses']): ?><div class="clm-small"><?php echo e(t('contracts.rb_no_clauses')); ?></div><?php endif; ?>
                                <ul class="clm-rb-clauses">
                                    <?php foreach ($rb['clauses'] as $pr): ?>
                                    <li data-clause="<?php echo e($pr['key']); ?>" data-status="<?php echo e($pr['status']); ?>"><?php echo e($pr['title']); ?>:
                                        <span class="clm-small"><?php echo e($pr['status'] === 'not_checked' ? t('contracts.vr_status_not_checked') : ($pr['status'] === 'added' ? t('contracts.vr_status_added', $pr['added_in']) : t('contracts.ai_status_' . $pr['status']))); ?></span></li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if ($rb['addable'] && $clmRiskCanAdd): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row clm-rb-add" data-disable-on-submit style="align-items:flex-end; margin-top:4px;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="protections_add">
                                    <input type="hidden" name="mode" value="runbook">
                                    <input type="hidden" name="runbook" value="<?php echo e($rb['key']); ?>">
                                    <input type="hidden" name="version_id" value="<?php echo (int)$clmRiskNewest['id']; ?>">
                                    <div><?php echo $clmRiskAfterOpts('rbAfter_' . $rb['key']); ?></div>
                                    <button type="submit" class="clm-btn"><?php echo e(t('contracts.rb_add', count($rb['addable']))); ?></button>
                                </form>
                                <?php elseif ($rb['addable'] && $clmLegalSide && $clmRiskNewest && $clmRiskNewest['mime_type'] === ContractService::PDF): ?>
                                <div class="clm-small"><?php echo e(t('contracts.vr_pdf')); ?></div>
                                <?php endif; ?>
                                <?php elseif ($st['key'] === 'questionnaire'): ?>
                                <strong><?php echo e(t('contracts.rb_step_questionnaire')); ?></strong>
                                <div class="clm-small">
                                <?php if (!$st['assessment_id']): ?><?php echo e(t('contracts.rb_q_none')); ?> <a href="legal-ccpa-vendors.php"><?php echo e(t('contracts.rb_q_send')); ?></a>
                                <?php elseif ($st['status'] !== 'completed'): ?><?php echo e(t('contracts.rb_q_pending')); ?> <a href="vendor-assessment-view.php?id=<?php echo (int)$st['assessment_id']; ?>"><?php echo e(t('contracts.rb_q_view')); ?></a>
                                <?php elseif ($st['open'] > 0): ?><?php echo e(t('contracts.rb_q_gaps', $st['open'], $st['high_open'])); ?> <a href="vendor-assessment-view.php?id=<?php echo (int)$st['assessment_id']; ?>#gaps"><?php echo e(t('contracts.rb_q_view_gaps')); ?></a>
                                <?php else: ?><?php echo e(t('contracts.rb_q_done')); ?> <a href="vendor-assessment-view.php?id=<?php echo (int)$st['assessment_id']; ?>"><?php echo e(t('contracts.rb_q_view')); ?></a><?php endif; ?>
                                </div>
                                <?php elseif ($st['key'] === 'tls'): ?>
                                <strong><?php echo e(t('contracts.rb_step_tls')); ?></strong>
                                <div class="clm-small" id="rbTlsResult" data-result="<?php echo e($st['result']); ?>"><?php
                                    if ($st['result'] === '') echo e(t('contracts.rb_tls_never'));
                                    else echo e(t('contracts.rb_tls_last', $st['host'], t('contracts.rb_res_' . $st['result']), $st['group'] !== '' ? $st['group'] : '-', ContractService::localTime($st['at']))); ?></div>
                                <?php if ($st['result'] !== '' && $st['result'] !== 'pqc'): ?><div class="clm-small"><?php echo e(t('contracts.rb_tls_next')); ?></div><?php endif; ?>
                                <?php if ($clmLegalSide && $clmRbDomain !== ''): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row" id="rbTlsForm" data-disable-on-submit style="align-items:flex-end; margin-top:4px;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="pqc_check">
                                    <div><label class="clm-small" for="rbTlsHost" style="display:block;"><?php echo e(t('contracts.rb_tls_host')); ?></label>
                                        <input type="text" id="rbTlsHost" name="host" maxlength="253" placeholder="<?php echo e($clmRbDomain); ?>" value="<?php echo e($st['host'] !== '' ? $st['host'] : $clmRbDomain); ?>"></div>
                                    <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.rb_tls_check')); ?></button>
                                </form>
                                <div class="clm-small"><?php echo e(t('contracts.rb_tls_help', $clmRbDomain)); ?></div>
                                <?php elseif ($clmRbDomain === ''): ?><div class="clm-small"><?php echo e(t('contracts.rb_err_no_domain')); ?></div><?php endif; ?>
                                <?php elseif ($st['key'] === 'notice'): ?>
                                <strong><?php echo e(t('contracts.rb_step_notice')); ?></strong>
                                <div class="clm-small"><?php echo $st['days'] !== null
                                    ? e(t('contracts.rb_notice_set', $st['days'], $st['deadline'] ? substr((string)$st['deadline'], 0, 10) : '-'))
                                    : e(t('contracts.rb_notice_none')) . ' <a href="#renewal">' . e(t('contracts.rb_notice_link')) . '</a>'; ?></div>
                                <?php elseif ($st['key'] === 'review'): ?>
                                <strong><?php echo e(t('contracts.rb_step_review')); ?></strong>
                                <div class="clm-small"><?php
                                    if ($st['state'] === 'na') echo e(t('contracts.rb_review_off'));
                                    elseif ($st['state'] === 'done') echo e(t('contracts.rb_review_done', $st['newest']));
                                    else echo e(t('contracts.rb_review_todo', $st['newest'])) . ' <a href="#aiReview">' . e(t('contracts.rb_review_link')) . '</a>'; ?></div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                        </ol>
                    </section>
                    <?php endforeach; ?>
                </div>
