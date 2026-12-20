<?php /*
   vendor-srs-list.php: AI risk register modal script. Included in place; runs in the page's scope.
*/ ?>
    <?php if ($isAdmin || $isCyberTPRM || $acl->hasGroup('cyber_grc')): ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // AI Risk Register modal — stays open on backdrop click, prefills for update
        (function() {
            var modal = document.getElementById('aiRiskModal');
            if (!modal) return;

            var aiRiskMap = <?php
                $jsMap = [];
                foreach ($aiRiskMap as $vid => $r) {
                    $cids = [];
                    if (!empty($r['control_ids'])) {
                        $cids = array_values(array_filter(array_map('intval', explode(',', $r['control_ids']))));
                    }
                    $jsMap[(string)$vid] = [
                        'id' => (int)$r['id'],
                        'title' => $r['title'] ?? '',
                        'description' => $r['description'] ?? '',
                        'risk_category' => $r['risk_category'] ?? 'technology',
                        'likelihood' => $r['likelihood'] ?? 'possible',
                        'impact' => $r['impact'] ?? 'moderate',
                        'residual_risk_score' => $r['residual_risk_score'] ?? '',
                        'risk_treatment' => $r['risk_treatment'] ?? 'mitigate',
                        'treatment_plan' => $r['treatment_plan'] ?? '',
                        'status' => $r['status'] ?? 'identified',
                        'review_date' => $r['review_date'] ?? '',
                        'owner_user_id' => (int)($r['owner_user_id'] ?? 0),
                        'owner_name' => $r['owner_name'] ?? '',
                        'control_ids' => $cids,
                    ];
                }
                echo json_encode($jsMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            ?>;

            var ownersList = <?php
                $jsOwners = [];
                foreach ($aiEligibleOwners as $u) {
                    $jsOwners[] = [
                        'id' => (int)$u['id'],
                        'name' => $u['full_name'] ?? '',
                        'email' => $u['email'] ?? '',
                    ];
                }
                echo json_encode($jsOwners, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            ?>;

            var titleInput = document.getElementById('aiRiskTitle');
            var descInput = document.getElementById('aiRiskDescription');
            var categorySel = document.getElementById('aiRiskCategory');
            var statusSel = document.getElementById('aiRiskStatus');
            var likelihoodSel = document.getElementById('aiRiskLikelihood');
            var impactSel = document.getElementById('aiRiskImpact');
            var residualInput = document.getElementById('aiRiskResidual');
            var treatmentSel = document.getElementById('aiRiskTreatment');
            var treatmentPlanInput = document.getElementById('aiRiskTreatmentPlan');
            var controlsSel = document.getElementById('aiRiskControls');
            var reviewDateInput = document.getElementById('aiRiskReviewDate');
            var ownerInput = document.getElementById('aiRiskOwnerInput');
            var ownerHidden = document.getElementById('aiRiskOwnerId');
            var ownerBox = document.getElementById('aiRiskOwnerSuggestions');
            var vendorIdInput = document.getElementById('aiRiskVendorId');
            var riskIdInput = document.getElementById('aiRiskId');
            var vendorLabel = document.getElementById('aiRiskVendorLabel');
            var modalTitle = document.getElementById('aiRiskModalTitle');
            var submitBtn = document.getElementById('aiRiskSubmitBtn');
            var actionCreate = document.getElementById('aiRiskActionCreate');
            var actionUpdate = document.getElementById('aiRiskActionUpdate');
            var cancelBtn = document.getElementById('aiRiskCancelBtn');
            var closeX = document.getElementById('aiRiskCloseX');
            var form = document.getElementById('aiRiskForm');

            function escapeHtml(s) {
                var d = document.createElement('div');
                d.textContent = s == null ? '' : String(s);
                return d.innerHTML;
            }

            function resetForm() {
                titleInput.value = '';
                descInput.value = '';
                categorySel.value = 'technology';
                statusSel.value = 'identified';
                likelihoodSel.value = 'possible';
                impactSel.value = 'moderate';
                residualInput.value = '';
                treatmentSel.value = 'mitigate';
                treatmentPlanInput.value = '';
                reviewDateInput.value = '';
                ownerInput.value = '';
                ownerHidden.value = '';
                for (var i = 0; i < controlsSel.options.length; i++) {
                    controlsSel.options[i].selected = false;
                }
            }

            function setSelect(sel, val) {
                if (val == null || val === '') return;
                for (var i = 0; i < sel.options.length; i++) {
                    if (sel.options[i].value === String(val)) { sel.selectedIndex = i; return; }
                }
            }

            function openAiRiskModal(vendorId, vendorName, hasExisting) {
                resetForm();
                vendorIdInput.value = vendorId;
                vendorLabel.textContent = <?php echo json_encode(t('vendor-srs-list.js_vendor_label_prefix')); ?> + vendorName;
                var defaultTitle = vendorName + ' - Uses AI in their services';
                titleInput.value = defaultTitle;

                var existing = aiRiskMap[String(vendorId)];
                if (hasExisting && existing) {
                    modalTitle.textContent = <?php echo json_encode(t('vendor-srs-list.js_update_ai_risk_prefix')); ?> + (existing.id ? 'RSK #' + existing.id : '') + ')';
                    submitBtn.textContent = <?php echo json_encode(t('vendor-srs-list.js_update_risk_btn')); ?>;
                    actionCreate.disabled = true;
                    actionCreate.removeAttribute('name');
                    actionUpdate.disabled = false;
                    actionUpdate.name = 'update_ai_risk';
                    actionUpdate.value = '1';
                    riskIdInput.value = existing.id;

                    if (existing.title) titleInput.value = existing.title;
                    descInput.value = existing.description || '';
                    setSelect(categorySel, existing.risk_category);
                    setSelect(statusSel, existing.status);
                    setSelect(likelihoodSel, existing.likelihood);
                    setSelect(impactSel, existing.impact);
                    residualInput.value = existing.residual_risk_score || '';
                    setSelect(treatmentSel, existing.risk_treatment);
                    treatmentPlanInput.value = existing.treatment_plan || '';
                    reviewDateInput.value = existing.review_date || '';

                    if (existing.owner_user_id && existing.owner_name) {
                        ownerHidden.value = existing.owner_user_id;
                        ownerInput.value = existing.owner_name;
                    }

                    if (existing.control_ids && existing.control_ids.length) {
                        var wanted = {};
                        existing.control_ids.forEach(function(id) { wanted[String(id)] = true; });
                        for (var i = 0; i < controlsSel.options.length; i++) {
                            controlsSel.options[i].selected = !!wanted[controlsSel.options[i].value];
                        }
                    }
                } else {
                    modalTitle.textContent = <?php echo json_encode(t('vendor-srs-list.js_add_ai_risk_title')); ?>;
                    submitBtn.textContent = <?php echo json_encode(t('vendor-srs-list.js_create_risk_btn')); ?>;
                    actionCreate.disabled = false;
                    actionCreate.name = 'create_ai_risk';
                    actionCreate.value = '1';
                    actionUpdate.disabled = true;
                    actionUpdate.removeAttribute('name');
                    riskIdInput.value = '';
                }
                modal.style.display = 'flex';
                setTimeout(function() { titleInput.focus(); }, 30);
            }

            function closeAiRiskModal() {
                modal.style.display = 'none';
                ownerBox.style.display = 'none';
            }

            document.querySelectorAll('.ai-risk-link').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    openAiRiskModal(
                        this.dataset.vendorId,
                        this.dataset.vendorName,
                        this.dataset.existing === '1'
                    );
                });
            });

            cancelBtn.addEventListener('click', closeAiRiskModal);
            closeX.addEventListener('click', closeAiRiskModal);

            // Intentionally do NOT close on backdrop click — modal stays open when clicked off of
            // (User explicitly requested this behavior.)

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display === 'flex') closeAiRiskModal();
            });

            // Owner typeahead (client-side filter over preloaded list)
            function renderOwnerSuggestions(query) {
                var q = query.trim().toLowerCase();
                var matches = ownersList.filter(function(u) {
                    if (!q) return true;
                    return u.name.toLowerCase().indexOf(q) !== -1 ||
                           (u.email && u.email.toLowerCase().indexOf(q) !== -1);
                }).slice(0, 20);

                if (matches.length === 0) {
                    ownerBox.innerHTML = '<div style="padding: 10px 12px; font-size: 12px; color: #9ca3af;">' + <?php echo json_encode(e(t('vendor-srs-list.js_no_users_found'))); ?> + '</div>';
                } else {
                    ownerBox.innerHTML = matches.map(function(u) {
                        return '<div class="ai-owner-item" data-user-id="' + u.id +
                            '" data-user-name="' + escapeHtml(u.name) +
                            '" style="padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #f3f4f6; font-size: 13px;">' +
                            '<div style="color: #111;">' + escapeHtml(u.name) + '</div>' +
                            (u.email ? '<div style="color: #6b7280; font-size: 11px;">' + escapeHtml(u.email) + '</div>' : '') +
                            '</div>';
                    }).join('');
                    ownerBox.querySelectorAll('.ai-owner-item').forEach(function(item) {
                        item.addEventListener('mouseenter', function() { this.style.background = '#f3f4f6'; });
                        item.addEventListener('mouseleave', function() { this.style.background = 'white'; });
                        item.addEventListener('click', function() {
                            ownerHidden.value = this.dataset.userId;
                            ownerInput.value = this.dataset.userName;
                            ownerBox.style.display = 'none';
                        });
                    });
                }
                ownerBox.style.display = 'block';
            }

            ownerInput.addEventListener('input', function() {
                ownerHidden.value = '';
                renderOwnerSuggestions(this.value);
            });
            ownerInput.addEventListener('focus', function() {
                renderOwnerSuggestions(this.value);
            });
            document.addEventListener('click', function(e) {
                if (!ownerInput.contains(e.target) && !ownerBox.contains(e.target)) {
                    ownerBox.style.display = 'none';
                }
            });

            // Fallback: if user types a name that exactly matches an owner, set the id on submit
            form.addEventListener('submit', function(e) {
                if (!ownerHidden.value && ownerInput.value.trim() !== '') {
                    var typed = ownerInput.value.trim().toLowerCase();
                    var match = ownersList.find(function(u) { return u.name.toLowerCase() === typed; });
                    if (match) ownerHidden.value = match.id;
                }
            });
        })();
    </script>
    <?php endif; ?>
