<?php // vendor-onboarding: Assessments and FAIR tabs. ?>
                <?php if ($canSeeAssessmentsTab): ?>
                <div id="vendorTabContent_assessments" style="<?php echo $activeTab !== 'assessments' ? 'display: none;' : ''; ?>">
                    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h3 style="margin: 0; font-size: 18px; font-weight: 600; color: #333;"><?php echo e(t('vendor-onboarding.assessments_heading')); ?></h3>
                            <a href="vendor-assessments.php?link_vendor=<?php echo $requestId; ?>" class="btn btn-primary" style="padding: 8px 18px; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_new_assessment')); ?></a>
                        </div>

                        <?php if (!empty($linkedAssessments)): ?>
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                                <?php foreach ($linkedAssessments as $assessment):
                                    $isExpired = $assessment['expires_at'] && strtotime($assessment['expires_at']) < time() && $assessment['status'] !== 'completed';
                                    $displayStatus = $isExpired ? 'expired' : $assessment['status'];
                                    $statusColors = [
                                        'pending' => 'background: #fef3c7; color: #92400e',
                                        'in_progress' => 'background: #dbeafe; color: #1e40af',
                                        'completed' => 'background: #dcfce7; color: #166534',
                                        'expired' => 'background: #fef2f2; color: #991b1b'
                                    ];
                                    $statusStyle = $statusColors[$displayStatus] ?? 'background: #f3f4f6; color: #333';
                                    $assessId = (int)$assessment['id'];
                                ?>
                                <div style="border: 1px solid #e5e7eb; border-radius: 6px; overflow: hidden;">
                                    <div class="assessment-collapse-header" data-target="assessmentBody_<?php echo $assessId; ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: #f8f9fa; cursor: pointer; user-select: none;">
                                        <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px 12px; flex: 1; min-width: 0;">
                                            <span class="assessment-chevron" style="font-size: 11px; color: #999; transition: transform 0.2s;">&#9654;</span>
                                            <span style="font-weight: 500; color: #333; font-size: 13px;">
                                                <?php echo e($assessment['template_name']); ?>
                                                <?php if (!empty($assessment['triggered_by_rule_id']) || !empty($assessment['triggered_by_assessment_id'])): ?>
                                                <span style="font-size:10px; color:#92400e; background:#fef3c7; padding:2px 6px; border-radius:4px; margin-left:5px;"><?php echo e(t('vendor-onboarding.badge_workflow')); ?></span>
                                                <?php endif; ?>
                                            </span>
                                            <span style="padding: 3px 10px; border-radius: 10px; font-size: 11px; font-weight: 500; <?php echo $statusStyle; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $displayStatus)); ?>
                                            </span>
                                            <?php if ($assessment['certificate_uploaded']): ?>
                                            <small style="color: #22c55e; font-size: 11px;"><?php echo e(t('vendor-onboarding.certificate_uploaded')); ?></small>
                                            <?php endif; ?>
                                            <span style="color: #666; font-size: 12px;"><?php echo e(t('vendor-onboarding.created_prefix')); ?> <?php echo date('M j, Y', strtotime($assessment['created_at'])); ?></span>
                                            <?php if ($assessment['expires_at']): ?>
                                            <span style="color: #666; font-size: 12px;"><?php echo e(t('vendor-onboarding.expires_prefix')); ?> <?php echo date('M j, Y', strtotime($assessment['expires_at'])); ?></span>
                                            <?php endif; ?>
                                            <?php
                                            $vaOpen = $assessment['status'] !== 'completed' && !$isExpired && !empty($assessment['has_link'] ?? $assessment['uuid']);
                                            $vaOutcome = $vaSendOutcomes[$assessId] ?? null;
                                            if ($vaOpen):
                                                if ($vaOutcome && $vaOutcome['ok']):
                                                    try {
                                                        $vaAt = (new DateTime($vaOutcome['at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('M j, Y g:i A');
                                                    } catch (Exception $e) { $vaAt = $vaOutcome['at']; } ?>
                                            <span class="va-send-status" style="color: #166534; font-size: 12px;"><?php echo e(t('vendor-onboarding.assessment_emailed', $vaAt, $vaOutcome['to'])); ?></span>
                                                <?php elseif ($vaOutcome): ?>
                                            <span class="va-send-status" style="color: #991b1b; font-size: 12px;"><?php echo e(t('vendor-onboarding.assessment_email_failed', (string)$vaOutcome['error'])); ?></span>
                                                <?php else: ?>
                                            <span class="va-send-status" style="color: #92400e; font-size: 12px;"><?php echo e(t('vendor-onboarding.assessment_not_emailed')); ?></span>
                                                <?php endif;
                                            endif; ?>
                                        </div>
                                        <div style="display: flex; gap: 10px; align-items: center;">
                                            <?php if ($vaOpen && !empty($assessment['uuid']) && !empty($vaSendable[(int)$assessment['id']])):
                                                $vaLink = baseUrl('vendor-assessment.php?token=' . rawurlencode((string)$assessment['uuid'])); ?>
                                            <span class="va-actions" style="display: contents;">
                                            <button type="button" class="va-copy-link" data-clipboard="<?php echo e($vaLink); ?>" style="background: none; border: none; padding: 0; cursor: pointer; color: #2563eb; font-weight: 500; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_copy_link')); ?></button>
                                            <?php if ($vaEmailEnabled): ?>
                                            <button type="button" class="va-email-btn" data-uuid="<?php echo e($assessment['uuid']); ?>" data-recipient="<?php echo e(($assessment['vendor_contact_email'] ?? '') ?: $vaDefaultRecipient); ?>" data-title="<?php echo e($assessment['template_name']); ?>" style="background: none; border: none; padding: 0; cursor: pointer; color: #059669; font-weight: 500; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_email_assessment')); ?></button>
                                            <?php endif; ?>
                                            </span>
                                            <?php endif; ?>
                                            <span style="display: contents;" data-stop-propagation>
                                            <a href="vendor-assessment-view.php?id=<?php echo $assessId; ?>" style="color: var(--theme-header-color); text-decoration: none; font-weight: 500; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_view')); ?></a>
                                            <?php if (!empty($assessment['uuid'])): ?>
                                            <a href="vendor-assessment.php?token=<?php echo urlencode($assessment['uuid']); ?>&edit=1" style="color: #f59e0b; text-decoration: none; font-weight: 500; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_edit')); ?></a>
                                            <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div id="assessmentBody_<?php echo $assessId; ?>" style="display: none;">
                                        <div style="padding: 16px; border-top: 1px solid #e5e7eb;">
                                            <div style="display: flex; gap: 24px; font-size: 13px; color: #555; margin-bottom: 8px;">
                                                <span><strong><?php echo e(t('vendor-onboarding.label_status_colon')); ?></strong> <?php echo ucfirst(str_replace('_', ' ', $displayStatus)); ?></span>
                                                <span><strong><?php echo e(t('vendor-onboarding.label_created_colon')); ?></strong> <?php echo date('M j, Y', strtotime($assessment['created_at'])); ?></span>
                                                <span><strong><?php echo e(t('vendor-onboarding.label_expires_colon')); ?></strong> <?php echo $assessment['expires_at'] ? date('M j, Y', strtotime($assessment['expires_at'])) : '-'; ?></span>
                                            </div>
                                            <?php if (!empty($assessmentExtraData[$assessment['id']])): ?>
                                            <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid #f0f0f0;">
                                                <strong style="font-size: 12px; color: #666;"><?php echo e(t('vendor-onboarding.additional_responses_heading')); ?></strong>
                                                <?php foreach ($assessmentExtraData[$assessment['id']] as $section): ?>
                                                <div style="margin-top: 10px;">
                                                    <div style="font-weight: 600; font-size: 12px; color: #444; margin-bottom: 6px;"><?php echo e($section['section_name']); ?></div>
                                                    <?php foreach ($section['items'] as $item): ?>
                                                    <div style="display: flex; gap: 8px; padding: 4px 0; font-size: 13px;">
                                                        <span style="color: #666; min-width: 200px;"><?php echo e($item['question']); ?>:</span>
                                                        <span style="color: #333; font-weight: 500;"><?php echo nl2br(e($item['value'])); ?></span>
                                                    </div>
                                                    <?php endforeach; ?>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <?php else: ?>
                                            <p style="color: #999; font-size: 13px; margin: 8px 0 0;"><?php echo e(t('vendor-onboarding.no_additional_data')); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                        </div>
                        <?php if ($vaMayUseSend && $vaEmailEnabled): ?>
                        <div id="vaEmailModal" role="dialog" aria-modal="true" aria-labelledby="vaEmailTitle" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
                            <div style="background: white; border-radius: 8px; padding: 24px; width: 100%; max-width: 460px; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                                <h3 id="vaEmailTitle" style="margin: 0 0 4px; font-size: 18px; color: #333;"><?php echo e(t('vendor-onboarding.email_modal_title')); ?></h3>
                                <div id="vaEmailSubtitle" style="font-size: 13px; color: #666; margin-bottom: 16px;"></div>
                                <label for="vaEmailTo" style="display: block; font-size: 13px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.email_modal_to')); ?></label>
                                <input type="text" id="vaEmailTo" autocomplete="off" style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; box-sizing: border-box;">
                                <div style="font-size: 11px; color: #9ca3af; margin-top: 4px;"><?php echo e(t('vendor-onboarding.email_modal_to_hint')); ?></div>
                                <div id="vaEmailStatus" role="status" style="display: none; font-size: 13px; margin-top: 12px;"></div>
                                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                                    <button type="button" id="vaEmailCancel" style="padding: 10px 20px; background: #6b7280; color: white; border: none; border-radius: 6px; font-size: 14px; cursor: pointer;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                                    <button type="button" id="vaEmailSend" style="padding: 10px 20px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"><?php echo e(t('vendor-onboarding.email_modal_send')); ?></button>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php else: ?>
                            <p style="color: #999; text-align: center; padding: 30px 0;"><?php echo e(t('vendor-onboarding.no_assessments_linked')); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Tab: FAIR Assessment -->
                <?php /* SECURITY (OPE-037): never render FAIR content for stakeholder-only viewers. */ ?>
                <?php if ($canSeeFairTab): ?>
                <div id="vendorTabContent_fair" style="<?php echo $activeTab !== 'fair' ? 'display: none;' : ''; ?>">
                    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 25px;">
                        <h3 style="margin: 0 0 20px 0; font-size: 18px; font-weight: 600; color: #333;"><?php echo e(t('vendor-onboarding.fair_analyses_heading')); ?></h3>
                        <?php if (empty($vendorFairAnalyses)): ?>
                            <p style="color: #999; text-align: center; padding: 30px 0;"><?php echo e(t('vendor-onboarding.no_fair_analyses')); ?></p>
                        <?php else: ?>
                            <?php
                            // Compute security score for display
                            $hasUpguardScore = !empty($request['current_srs_score']);
                            $hasShodanScore = !empty($request['current_shodan_score']);
                            $fairSecurityScore = null;
                            $fairSecurityLabel = '';
                            if ($hasUpguardScore && $hasShodanScore) {
                                $ugMax = $upguardConfig['max_score'] ?: 950;
                                $shMax = $shodanConfig['max_score'] ?: 100;
                                $avgPct = (int)floor(((intval($request['current_srs_score']) / $ugMax) * 100 + (intval($request['current_shodan_score']) / $shMax) * 100) / 2);
                                $fairSecurityScore = $avgPct . '%';
                                $fairSecurityLabel = t('vendor-onboarding.label_average_srs');
                            } elseif ($hasUpguardScore) {
                                $fairSecurityScore = intval($request['current_srs_score']);
                                $fairSecurityLabel = $upguardDisplayName;
                            } elseif ($hasShodanScore) {
                                $fairSecurityScore = intval($request['current_shodan_score']);
                                $fairSecurityLabel = $shodanDisplayName;
                            }
                            ?>
                            <?php foreach ($vendorFairAnalyses as $fair):
                                $fairStatusStyle = $fair['status'] === 'completed' ? 'background: #dcfce7; color: #166534' : 'background: #fef3c7; color: #92400e';
                                // Risk level color coding
                                $riskLevel = $fair['risk_output'] ?? '';
                                $riskColors = [
                                    'Very Low'  => ['bg' => '#f0fdf4', 'color' => '#166534'],
                                    'Low'       => ['bg' => '#ecfdf5', 'color' => '#065f46'],
                                    'Medium'    => ['bg' => '#fefce8', 'color' => '#854d0e'],
                                    'High'      => ['bg' => '#fff7ed', 'color' => '#9a3412'],
                                    'Very High' => ['bg' => '#fef2f2', 'color' => '#991b1b'],
                                    'Critical'  => ['bg' => '#450a0a', 'color' => '#fecaca'],
                                ];
                                $rc = $riskColors[$riskLevel] ?? ['bg' => '#f3f4f6', 'color' => '#374151'];
                            ?>
                            <div style="border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 16px; overflow: hidden;">
                                <!-- Header row -->
                                <div style="display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <span style="font-weight: 600; color: #333; font-size: 15px;"><?php echo e($fair['vendor_name'] ?: $fair['vendor_domain']); ?></span>
                                        <span style="padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; <?php echo $fairStatusStyle; ?>"><?php echo ucfirst($fair['status']); ?></span>
                                        <?php if (!empty($riskLevel)): ?>
                                        <span style="padding: 3px 10px; border-radius: 10px; font-size: 11px; font-weight: 600; background: <?php echo $rc['bg']; ?>; color: <?php echo $rc['color']; ?>;">
                                            <?php echo e($riskLevel); ?> <?php echo e(t('vendor-onboarding.risk_suffix')); ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <span style="font-size: 12px; color: #999;"><?php echo e(t('vendor-onboarding.created_prefix')); ?> <?php echo date('M j, Y', strtotime($fair['created_at'])); ?></span>
                                        <?php if (!$isProcurement || $isAdmin || $isCyberTPRM || $canSeeFairTab): ?>
                                        <a href="view-result.php?id=<?php echo $fair['id']; ?>" style="padding: 4px 12px; border: 1px solid var(--theme-header-color); color: var(--theme-header-color); border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: 500; transition: all 0.2s;"><?php echo e(t('vendor-onboarding.btn_view_full_report')); ?></a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($fair['status'] === 'completed'): ?>
                                <!-- Data grid -->
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0; padding: 0;">
                                    <div style="padding: 16px 20px; border-right: 1px solid #f3f4f6; border-bottom: 1px solid #f3f4f6;">
                                        <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: #9ca3af; margin-bottom: 4px;">ALE</div>
                                        <div style="font-size: 16px; font-weight: 600; color: #111;">
                                            <?php echo !empty($fair['ale']) ? '$' . number_format((float)$fair['ale'], 0) : '-'; ?>
                                        </div>
                                    </div>
                                    <div style="padding: 16px 20px; border-right: 1px solid #f3f4f6; border-bottom: 1px solid #f3f4f6;">
                                        <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: #9ca3af; margin-bottom: 4px;">LEF</div>
                                        <div style="font-size: 16px; font-weight: 600; color: #111;">
                                            <?php echo !empty($fair['loss_event_frequency']) ? number_format((float)$fair['loss_event_frequency'], 2) : '-'; ?>
                                        </div>
                                    </div>
                                    <div style="padding: 16px 20px; border-right: 1px solid #f3f4f6; border-bottom: 1px solid #f3f4f6;">
                                        <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: #9ca3af; margin-bottom: 4px;">PLM</div>
                                        <div style="font-size: 16px; font-weight: 600; color: #111;">
                                            <?php echo !empty($fair['primary_loss_magnitude']) ? '$' . number_format((float)$fair['primary_loss_magnitude'], 0) : '-'; ?>
                                        </div>
                                    </div>
                                    <div style="padding: 16px 20px; border-bottom: 1px solid #f3f4f6;">
                                        <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: #9ca3af; margin-bottom: 4px;">SLM</div>
                                        <div style="font-size: 16px; font-weight: 600; color: #111;">
                                            <?php echo !empty($fair['secondary_loss_magnitude']) ? '$' . number_format((float)$fair['secondary_loss_magnitude'], 0) : '-'; ?>
                                        </div>
                                    </div>
                                    <div style="padding: 16px 20px; border-right: 1px solid #f3f4f6;">
                                        <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: #9ca3af; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.label_recommended_insurance')); ?></div>
                                        <div style="font-size: 16px; font-weight: 600; color: #111;">
                                            <?php echo !empty($fair['recommended_liability']) ? '$' . number_format((float)$fair['recommended_liability'], 0) : '-'; ?>
                                        </div>
                                    </div>
                                    <?php if ($fairSecurityScore !== null): ?>
                                    <div style="padding: 16px 20px;">
                                        <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: #9ca3af; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.security_score_prefix')); ?> (<?php echo e($fairSecurityLabel); ?>)</div>
                                        <div style="font-size: 16px; font-weight: 600; color: #111;">
                                            <?php echo $fairSecurityScore; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php else: ?>
                                <div style="padding: 20px; text-align: center; color: #9ca3af; font-size: 13px;">
                                    <?php echo e(t('vendor-onboarding.analysis_draft_note')); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Tab: Risks -->
                <div id="vendorTabContent_risks" style="<?php echo $activeTab !== 'risks' ? 'display: none;' : ''; ?>">
