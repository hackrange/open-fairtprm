<?php /*
   grc-audits.php: Notes, create finding, requirement detail and create control modals. Included in place; runs in
   the page's scope.
*/ ?>
<!-- Notes Modal -->
<div class="grc-modal-overlay" id="notesModal">
    <div class="grc-modal">
        <div class="grc-modal-header">
            <h4 id="notesModalTitle"><?php echo e(t('grc-audits.requirement_notes')); ?></h4>
            <button type="button" class="grc-modal-close" data-action="close-notes">&times;</button>
        </div>
        <div class="grc-modal-body">
            <div style="font-size:12px;color:#6b7280;margin-bottom:10px;" id="notesModalRef"></div>
            <textarea class="notes-textarea" id="notesTextarea" placeholder="<?php echo e(t('grc-audits.notes_ph')); ?>"></textarea>
            <div class="refine-preview" id="refinePreview">
                <div class="refine-preview-label"><?php echo e(t('grc-audits.ai_refined_preview')); ?></div>
                <div id="refinePreviewText"></div>
                <div style="margin-top:10px;display:flex;gap:8px;">
                    <button type="button" class="btn btn-sm btn-primary" data-action="accept-refine"><?php echo e(t('grc-audits.accept')); ?></button>
                    <button type="button" class="btn btn-sm btn-outline" data-action="reject-refine"><?php echo e(t('grc-audits.reject')); ?></button>
                </div>
            </div>
            <!-- Linked Controls section -->
            <div class="evidence-section">
                <div class="evidence-section-label"><?php echo e(t('grc-audits.linked_controls')); ?></div>
                <ul class="evidence-list" id="controlList">
                    <li style="color:#9ca3af;border:none;background:none;padding:4px 0;font-style:italic;"><?php echo e(t('grc-audits.no_controls_linked')); ?></li>
                </ul>
                <div class="evidence-upload-row" id="controlActionRow">
                    <select id="linkControlSelect" style="flex:1;padding:5px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:12px;">
                        <option value=""><?php echo e(t('grc-audits.link_existing_control')); ?></option>
                    </select>
                    <button type="button" class="btn-upload" data-action="link-control"><?php echo e(t('grc-audits.link')); ?></button>
                    <button type="button" class="btn-upload" data-action="open-create-control" style="background:#f0fdf4;border-color:#22c55e;color:#15803d;">+ <?php echo e(t('grc-audits.create')); ?></button>
                </div>
            </div>
            <!-- Evidence section -->
            <div class="evidence-section">
                <div class="evidence-section-label"><?php echo e(t('grc-audits.evidence_attachments')); ?></div>
                <ul class="evidence-list" id="evidenceList">
                    <li style="color:#9ca3af;border:none;background:none;padding:4px 0;font-style:italic;"><?php echo e(t('grc-audits.no_evidence_attached')); ?></li>
                </ul>
                <div class="evidence-upload-row" id="evidenceUploadRow">
                    <input type="file" id="evidenceFileInput" accept=".pdf,.png,.jpg,.jpeg,.gif,.doc,.docx,.xls,.xlsx,.csv,.json,.xml,.txt">
                    <button type="button" class="btn-upload" data-action="upload-evidence"><?php echo e(t('grc-audits.upload_file')); ?></button>
                </div>
                <div class="evidence-upload-row" id="evidenceLinkRow" style="margin-top:6px;">
                    <input type="text" id="evidenceLinkUrl" placeholder="https://..." style="flex:1;padding:5px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:12px;">
                    <input type="text" id="evidenceLinkTitle" placeholder="<?php echo e(t('grc-audits.title_optional_ph')); ?>" style="width:140px;padding:5px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:12px;">
                    <button type="button" class="btn-upload" data-action="link-evidence-url"><?php echo e(t('grc-audits.add_link')); ?></button>
                </div>
            </div>
        </div>
        <div class="grc-modal-footer">
            <?php if ($aiEnabled): ?>
            <button type="button" class="btn-ai" id="refineBtn" data-action="refine-notes" title="<?php echo e(t('grc-audits.refine_ai_title')); ?>"><?php echo e(t('grc-audits.refine_with_ai')); ?></button>
            <?php endif; ?>
            <button type="button" class="btn btn-outline" data-action="open-create-finding" style="background:#fef3c7;border-color:#f59e0b;color:#92400e;" id="createFindingBtn"><?php echo e(t('grc-audits.create_finding')); ?></button>
            <button type="button" class="btn btn-primary" data-action="save-notes"><?php echo e(t('grc-audits.save')); ?></button>
            <button type="button" class="btn btn-outline" data-action="close-notes"><?php echo e(t('grc-audits.cancel')); ?></button>
        </div>
    </div>
</div>

<!-- Create Finding Modal (overlays on top of Notes modal) -->
<div class="grc-modal-overlay" id="createFindingModal" style="z-index:10001;">
    <div class="grc-modal" style="width:700px;">
        <div class="grc-modal-header">
            <h4 id="createFindingTitle"><?php echo e(t('grc-audits.create_finding')); ?></h4>
            <button type="button" class="grc-modal-close" data-action="close-create-finding">&times;</button>
        </div>
        <div class="grc-modal-body">
            <div style="font-size:12px;color:#6b7280;margin-bottom:10px;" id="createFindingContext"></div>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.finding_title')); ?> <span style="color:#dc3545;">*</span></label>
                <input type="text" id="cfTitle" style="width:100%;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;" placeholder="<?php echo e(t('grc-audits.finding_title_eg_ph')); ?>">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                <div>
                    <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.severity')); ?></label>
                    <select id="cfSeverity" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                        <option value="critical"><?php echo e(t('grc-audits.critical')); ?></option>
                        <option value="high"><?php echo e(t('grc-audits.high')); ?></option>
                        <option value="medium" selected><?php echo e(t('grc-audits.medium')); ?></option>
                        <option value="low"><?php echo e(t('grc-audits.low')); ?></option>
                        <option value="informational"><?php echo e(t('grc-audits.informational')); ?></option>
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.finding_type')); ?></label>
                    <select id="cfType" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                        <option value="nonconformity" selected><?php echo e(t('grc-audits.nonconformity')); ?></option>
                        <option value="observation"><?php echo e(t('grc-audits.observation')); ?></option>
                        <option value="opportunity"><?php echo e(t('grc-audits.opportunity')); ?></option>
                        <option value="strength"><?php echo e(t('grc-audits.strength')); ?></option>
                    </select>
                </div>
            </div>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.description')); ?></label>
                <textarea id="cfDescription" style="width:100%;min-height:150px;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;font-family:inherit;resize:vertical;" placeholder="<?php echo e(t('grc-audits.cf_desc_ph')); ?>"></textarea>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                <div>
                    <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.related_control')); ?></label>
                    <select id="cfControlId" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                        <option value=""><?php echo e(t('grc-audits.none')); ?></option>
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.due_date')); ?></label>
                    <input type="date" id="cfDueDate" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                </div>
            </div>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.recommendation')); ?></label>
                <textarea id="cfRecommendation" style="width:100%;min-height:150px;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;font-family:inherit;resize:vertical;" placeholder="<?php echo e(t('grc-audits.cf_recommendation_ph')); ?>"></textarea>
            </div>
        </div>
        <div class="grc-modal-footer">
            <button type="button" class="btn btn-primary" data-action="save-create-finding" id="cfSaveBtn"><?php echo e(t('grc-audits.create_finding')); ?></button>
            <button type="button" class="btn btn-outline" data-action="close-create-finding"><?php echo e(t('grc-audits.cancel')); ?></button>
        </div>
    </div>
</div>

<!-- Requirement Detail Modal -->
<div class="grc-modal-overlay" id="reqDetailModal">
    <div class="grc-modal">
        <div class="grc-modal-header">
            <h4 id="reqDetailTitle"><?php echo e(t('grc-audits.requirement_detail')); ?></h4>
            <button type="button" class="grc-modal-close" data-action="close-req-detail">&times;</button>
        </div>
        <div class="grc-modal-body">
            <div style="margin-bottom:12px;">
                <span style="font-weight:600;color:#1e40af;font-size:13px;" id="reqDetailRef"></span>
                <span style="color:#374151;font-size:13px;" id="reqDetailName"></span>
            </div>
            <div style="font-size:13px;color:#6b7280;margin-bottom:14px;padding:10px;background:#f9fafb;border-radius:6px;" id="reqDetailDesc"></div>
            <div class="req-detail-content" id="reqDetailContent">
                <div style="text-align:center;padding:30px;color:#6b7280;">
                    <span class="spinner-sm" style="border-color:#6b7280;border-top-color:transparent;"></span> <?php echo e(t('grc-audits.loading_req_details')); ?>
                </div>
            </div>
        </div>
        <div class="grc-modal-footer">
            <button type="button" class="btn btn-outline" data-action="close-req-detail"><?php echo e(t('grc-audits.close')); ?></button>
        </div>
    </div>
</div>

<!-- Create Control Modal (overlays on top of Notes modal) -->
<div class="grc-modal-overlay" id="createControlModal" style="z-index:10001;">
    <div class="grc-modal" style="width:600px;">
        <div class="grc-modal-header">
            <h4 id="createControlTitle"><?php echo e(t('grc-audits.create_control')); ?></h4>
            <button type="button" class="grc-modal-close" data-action="close-create-control">&times;</button>
        </div>
        <div class="grc-modal-body">
            <div style="font-size:12px;color:#6b7280;margin-bottom:6px;" id="createControlContext"></div>
            <div id="ccAiStatus" style="font-size:11px;color:#6366f1;margin-bottom:10px;display:none;"><span class="spinner-sm" style="border-color:#6366f1;border-top-color:transparent;"></span> <?php echo e(t('grc-audits.ai_generating_controls')); ?></div>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.suggested_title')); ?></label>
                <input type="text" id="ccTitle" style="width:100%;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;" placeholder="<?php echo e(t('grc-audits.control_title_ph')); ?>">
            </div>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.suggested_description')); ?></label>
                <textarea id="ccDescription" style="width:100%;min-height:120px;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;font-family:inherit;resize:vertical;" placeholder="<?php echo e(t('grc-audits.describe_control_ph')); ?>"></textarea>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:10px;">
                <div>
                    <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.type')); ?></label>
                    <select id="ccType" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                        <option value="preventive"><?php echo e(t('grc-audits.preventive')); ?></option>
                        <option value="detective"><?php echo e(t('grc-audits.detective')); ?></option>
                        <option value="corrective"><?php echo e(t('grc-audits.corrective')); ?></option>
                        <option value="directive"><?php echo e(t('grc-audits.directive')); ?></option>
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.category')); ?></label>
                    <select id="ccCategory" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                        <option value="technical"><?php echo e(t('grc-audits.technical')); ?></option>
                        <option value="administrative"><?php echo e(t('grc-audits.administrative')); ?></option>
                        <option value="physical"><?php echo e(t('grc-audits.physical')); ?></option>
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.status')); ?></label>
                    <select id="ccStatus" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                        <option value="planned"><?php echo e(t('grc-audits.planned')); ?></option>
                        <option value="in_progress"><?php echo e(t('grc-audits.in_progress')); ?></option>
                        <option value="implemented"><?php echo e(t('grc-audits.implemented')); ?></option>
                        <option value="not_applicable"><?php echo e(t('grc-audits.not_applicable')); ?></option>
                    </select>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                <div>
                    <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.frequency')); ?></label>
                    <select id="ccFrequency" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                        <option value="continuous"><?php echo e(t('grc-audits.continuous')); ?></option>
                        <option value="daily"><?php echo e(t('grc-audits.daily')); ?></option>
                        <option value="weekly"><?php echo e(t('grc-audits.weekly')); ?></option>
                        <option value="monthly"><?php echo e(t('grc-audits.monthly')); ?></option>
                        <option value="quarterly"><?php echo e(t('grc-audits.quarterly')); ?></option>
                        <option value="annually"><?php echo e(t('grc-audits.annually')); ?></option>
                        <option value="ad_hoc" selected><?php echo e(t('grc-audits.ad_hoc')); ?></option>
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.risk_level')); ?></label>
                    <select id="ccRiskLevel" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                        <option value="low"><?php echo e(t('grc-audits.low')); ?></option>
                        <option value="medium" selected><?php echo e(t('grc-audits.medium')); ?></option>
                        <option value="high"><?php echo e(t('grc-audits.high')); ?></option>
                        <option value="critical"><?php echo e(t('grc-audits.critical')); ?></option>
                    </select>
                </div>
            </div>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:12px;font-weight:500;color:#374151;margin-bottom:3px;"><?php echo e(t('grc-audits.notes_optional')); ?></label>
                <textarea id="ccNotes" style="width:100%;min-height:50px;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;font-family:inherit;resize:vertical;" placeholder="<?php echo e(t('grc-audits.additional_notes_ph')); ?>"></textarea>
            </div>
        </div>
        <div class="grc-modal-footer">
            <button type="button" class="btn btn-primary" data-action="save-create-control" id="ccSaveBtn"><?php echo e(t('grc-audits.create_and_link')); ?></button>
            <button type="button" class="btn btn-outline" data-action="close-create-control"><?php echo e(t('grc-audits.cancel')); ?></button>
        </div>
    </div>
</div>
