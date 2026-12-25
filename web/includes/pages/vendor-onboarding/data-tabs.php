<?php
require_once __DIR__ . '/../../FairCalculator.php';
// vendor-onboarding: data for the vendor tabs: cases, action plan, risks, FAIR, documents, subprocessors, SaaS data.
    // Case Notes from cyber_todo_activities
    try {
        $allActivities = $db->fetchAll(
            "SELECT a.*, u.full_name as created_by_name, au.full_name as assigned_to_name
             FROM cyber_todo_activities a
             LEFT JOIN users u ON a.created_by = u.id
             LEFT JOIN users au ON a.assigned_to = au.id
             WHERE a.reference_type = 'vendor_onboarding_requests' AND a.reference_id = :request_id
             ORDER BY a.created_at ASC",
            [':request_id' => $requestId]
        );

        // Separate top-level cases from replies
        $noteReplies = [];
        $topLevelNotes = [];
        foreach ($allActivities as $note) {
            if (!empty($note['parent_id'])) {
                $noteReplies[$note['parent_id']][] = $note;
            } else {
                $topLevelNotes[] = $note;
            }
        }

        $vendorNotes = $topLevelNotes;
        $vendorNotesCount = count($vendorNotes);

        // Compute open/closed case counts (top-level only)
        foreach ($vendorNotes as $n) {
            if (in_array($n['status'], ['open', 'in_progress'])) {
                $vendorOpenCases++;
            } elseif ($n['status'] === 'closed') {
                $closedCasesCount++;
            }
        }

        // Filter by case_status if specified (for sidebar links)
        $caseStatusFilter = isset($_GET['case_status']) ? $_GET['case_status'] : '';
        if ($caseStatusFilter === 'open') {
            $vendorNotes = array_filter($vendorNotes, function($n) {
                return in_array($n['status'], ['open', 'in_progress']);
            });
        } elseif ($caseStatusFilter === 'closed') {
            $vendorNotes = array_filter($vendorNotes, function($n) {
                return $n['status'] === 'closed';
            });
        } elseif ($caseStatusFilter === 'assigned_to_me') {
            $currentUserId = $user['id'];
            $vendorNotes = array_filter($vendorNotes, function($n) use ($currentUserId) {
                return !empty($n['assigned_to']) && intval($n['assigned_to']) === intval($currentUserId) && in_array($n['status'], ['open', 'in_progress']);
            });
        }

        // Procurement-only users see only their own closed cases
        if ($isProcurementOnly) {
            $currentUserId = $user['id'];
            $vendorNotes = array_filter($vendorNotes, function($n) use ($currentUserId) {
                return $n['status'] === 'closed'
                    && (intval($n['created_by']) === intval($currentUserId)
                        || (!empty($n['assigned_to']) && intval($n['assigned_to']) === intval($currentUserId)));
            });
            $vendorNotesCount = count($vendorNotes);
            $vendorOpenCases = 0;
        }
    } catch (Exception $e) {
        // Table may not exist yet
    }

    // Action Plan: scheduled actions for this vendor (admin / cyber_tprm only)
    if ($canManageScheduledActions) {
        try {
            $scheduledActions = $db->fetchAll(
                "SELECT sa.*, t.name AS assessment_name, u.full_name AS created_by_name
                 FROM vendor_scheduled_actions sa
                 LEFT JOIN assessment_templates t ON sa.assessment_template_id = t.id
                 LEFT JOIN users u ON sa.created_by = u.id
                 WHERE sa.request_id = :request_id
                 ORDER BY FIELD(sa.status,'pending','in_progress','problem','completed','cancelled'), sa.scheduled_date ASC, sa.id ASC",
                [':request_id' => $requestId]
            );
            $scheduledActionsCount = 0;
            foreach ($scheduledActions as $sa) {
                if (!in_array($sa['status'], ['completed', 'cancelled'], true)) { $scheduledActionsCount++; }
            }
            // Status notes for every action (for the inline expand-on-click view)
            $scheduledActionNotesByAction = [];
            if (!empty($scheduledActions)) {
                $saIds = array_map(function ($x) { return (int)$x['id']; }, $scheduledActions);
                $ph = implode(',', array_fill(0, count($saIds), '?'));
                $allSaNotes = $db->fetchAll(
                    "SELECT a.*, u.full_name AS created_by_name
                     FROM cyber_todo_activities a
                     LEFT JOIN users u ON a.created_by = u.id
                     WHERE a.reference_type = 'vendor_scheduled_actions' AND a.reference_id IN ($ph)
                     ORDER BY a.created_at ASC",
                    $saIds
                );
                foreach ($allSaNotes as $an) { $scheduledActionNotesByAction[(int)$an['reference_id']][] = $an; }
            }
            // Vendor Assessment templates available for the "Send Assessment" action
            $scheduledActionAssessments = $db->fetchAll(
                "SELECT id, name FROM assessment_templates WHERE category = 'vendor_assessment' AND is_active = 1 ORDER BY name ASC"
            );
            // cyber_tprm members who can be assigned a scheduled action
            $scheduledActionAssignees = $db->fetchAll(
                "SELECT u.id, u.full_name, u.username, u.email
                 FROM users u
                 JOIN user_acl_groups ug ON ug.user_id = u.id
                 JOIN acl_groups g ON g.id = ug.group_id
                 WHERE g.group_name = 'cyber_tprm' AND (u.is_active IS NULL OR u.is_active = 1)
                 ORDER BY u.full_name ASC, u.username ASC"
            );
            // Detail view: a single selected action + its status-note thread
            $selectedAction = null;
            $selectedActionNotes = [];
            if (!empty($_GET['action_id'])) {
                $selId = (int)$_GET['action_id'];
                foreach ($scheduledActions as $sa) {
                    if ((int)$sa['id'] === $selId) { $selectedAction = $sa; break; }
                }
                if ($selectedAction) {
                    $selectedActionNotes = $db->fetchAll(
                        "SELECT a.*, u.full_name AS created_by_name
                         FROM cyber_todo_activities a
                         LEFT JOIN users u ON a.created_by = u.id
                         WHERE a.reference_type = 'vendor_scheduled_actions' AND a.reference_id = :sid
                         ORDER BY a.created_at ASC",
                        [':sid' => $selId]
                    );
                }
            }
        } catch (Exception $e) {
            // Table may not exist yet
        }
    }

    // SRS Risks (summary counts)
    try {
        $vendorSrsRisks = $db->fetchAll(
            "SELECT vsr.severity, COUNT(*) as count
             FROM vendor_srs_risks vsr
             JOIN vendor_srs_scores vss ON vsr.srs_score_id = vss.id
             WHERE vss.vendor_onboarding_id = :request_id AND " . SRSService::liveScoreSql('vss.vendor_onboarding_id') . "
             GROUP BY vsr.severity
             ORDER BY FIELD(vsr.severity, 'critical', 'high', 'medium', 'low', 'info')",
            [':request_id' => $requestId]
        );
    } catch (Exception $e) {}

    // SRS Risks (individual details)
    try {
        $vendorSrsRiskDetails = $db->fetchAll(
            "SELECT vsr.risk_name, vsr.risk_category, vsr.severity, vsr.description, vsr.first_seen
             FROM vendor_srs_risks vsr
             JOIN vendor_srs_scores vss ON vsr.srs_score_id = vss.id
             WHERE vss.vendor_onboarding_id = :request_id AND " . SRSService::liveScoreSql('vss.vendor_onboarding_id') . "
             ORDER BY FIELD(vsr.severity, 'critical', 'high', 'medium', 'low', 'info'), vsr.risk_name",
            [':request_id' => $requestId]
        );
    } catch (Exception $e) {}

    // Shodan Findings (summary counts; a line without a severity counts as info, as in the list)
    try {
        $vendorShodanFindings = $db->fetchAll(
            "SELECT COALESCE(NULLIF(vsf.severity, ''), 'info') AS severity, COUNT(*) as count
             FROM vendor_shodan_findings vsf
             JOIN vendor_shodan_scores vss ON vsf.shodan_score_id = vss.id
             WHERE vss.vendor_onboarding_id = :request_id
               AND NOT EXISTS (SELECT 1 FROM vendor_shodan_cve_waivers w WHERE w.vendor_onboarding_id = vss.vendor_onboarding_id
                   AND (w.cve_id = vsf.cve_id OR (vsf.category = 'vuln_exposure' AND w.cve_id = vsf.service_name)))
             GROUP BY COALESCE(NULLIF(vsf.severity, ''), 'info')
             ORDER BY FIELD(COALESCE(NULLIF(vsf.severity, ''), 'info'), 'critical', 'high', 'medium', 'low', 'info', 'positive', 'negative')",
            [':request_id' => $requestId]
        );
    } catch (Exception $e) {}

    // Shodan Findings (individual details)
    try {
        $vendorShodanFindingDetails = $db->fetchAll(
            "SELECT vsf.finding_type, COALESCE(NULLIF(vsf.severity, ''), 'info') as severity,
                    vsf.description, vsf.ip_address, vsf.port,
                    vsf.service_name, vsf.cve_id, vsf.cvss_score, vsf.subdomain, vsf.category
             FROM vendor_shodan_findings vsf
             JOIN vendor_shodan_scores vss ON vsf.shodan_score_id = vss.id
             WHERE vss.vendor_onboarding_id = :request_id
               AND NOT EXISTS (SELECT 1 FROM vendor_shodan_cve_waivers w WHERE w.vendor_onboarding_id = vss.vendor_onboarding_id
                   AND (w.cve_id = vsf.cve_id OR (vsf.category = 'vuln_exposure' AND w.cve_id = vsf.service_name)))
             ORDER BY FIELD(COALESCE(NULLIF(vsf.severity, ''), 'info'), 'critical', 'high', 'medium', 'low', 'info', 'positive', 'negative'), vsf.finding_type",
            [':request_id' => $requestId]
        );
    } catch (Exception $e) {}

    // The number on the Risks tab counts problems only: not the checks that passed, not plain information.
    foreach (array_merge($vendorSrsRisks, $vendorShodanFindings) as $r) {
        if (!in_array(strtolower((string)$r['severity']), ['positive', 'info'], true)) $vendorRisksCount += (int)$r['count'];
    }

    // Fetch latest scores for scorecard display in Risks tab
    $latestScore = null;
    $shodanLatestScore = null;
    $shodanWaivers = [];
    try {
        $latestScore = $srsService->getLatestScore($requestId);
    } catch (Exception $e) {}
    try {
        $shodanLatestScore = $shodanService->getLatestScore($requestId);
    } catch (Exception $e) {}
    try {
        $shodanWaivers = $shodanService->getWaiversForVendor($requestId);
    } catch (Exception $e) {}

    // FAIR Analyses linked by vendor name/domain.
    // SECURITY (OPE-037): the lookup matches on the mutable vendor_name/vendor_domain,
    // so it must not run for stakeholder-only viewers -- a stakeholder could otherwise
    // read another vendor's confidential FAIR financials by naming their own request
    // the same. FAIR is not stakeholder-facing data (the tab is hidden from them), so
    // leave $vendorFairAnalyses empty for stakeholder-only users.
    if (!$isStakeholderOnly) try {
        $fairParams = [];
        $fairConditions = [];
        if (!empty($request['vendor_name'])) {
            $fairConditions[] = "vendor_name = :vname";
            $fairParams[':vname'] = $request['vendor_name'];
        }
        if (!empty($request['vendor_domain'])) {
            $fairConditions[] = "vendor_domain = :vdomain";
            $fairParams[':vdomain'] = $request['vendor_domain'];
        }
        if (!empty($fairConditions)) {
            $vendorFairAnalyses = $db->fetchAll(
                "SELECT id, vendor_name, vendor_domain, status, risk_output,
                        ale, loss_event_frequency, primary_loss_magnitude,
                        secondary_loss_magnitude, loss_magnitude, recommended_liability,
                        vendor_cyber_insurance_coverage, created_at
                 FROM tprm_results
                 WHERE (" . implode(' OR ', $fairConditions) . ")
                 ORDER BY created_at DESC",
                $fairParams
            );
            // Decrypt the encrypted FAIR fields
            $encryption = new Encryption();
            foreach ($vendorFairAnalyses as &$fair) {
                $encryptedFields = ['ale', 'loss_event_frequency', 'primary_loss_magnitude',
                                    'secondary_loss_magnitude', 'loss_magnitude', 'recommended_liability',
                                    'vendor_cyber_insurance_coverage'];
                foreach ($encryptedFields as $field) {
                    if (!empty($fair[$field])) {
                        $fair[$field] = $encryption->decrypt($fair[$field]);
                    }
                }
                $fair = FairCalculator::withInsurance($fair);
            }
            unset($fair);
        }
    } catch (Exception $e) {}

    // Vendor Documents
    try {
        $vendorDocuments = $db->fetchAll(
            "SELECT vd.id, vd.file_uuid, vd.document_type, vd.contract_name, vd.contract_type,
                    vd.contract_creation_date, vd.contract_expiration_date, vd.contract_pricing,
                    vd.certification_type, vd.certification_expiration_date, vd.certification_valid_from,
                    vd.certification_covers_service, vd.is_active,
                    vd.description, vd.original_filename, vd.mime_type, vd.file_size,
                    vd.uploaded_by, vd.created_at, u.full_name as uploaded_by_name
             FROM vendor_documents vd
             LEFT JOIN users u ON vd.uploaded_by = u.id
             WHERE vd.vendor_request_id = :request_id
             ORDER BY vd.created_at DESC",
            [':request_id' => $requestId]
        );
        // Procurement-only users see only contract documents
        if ($isProcurementOnly) {
            $vendorDocuments = array_filter($vendorDocuments, function($d) {
                return $d['document_type'] === 'contract';
            });
            $vendorDocuments = array_values($vendorDocuments);
        }
        $vendorDocumentsCount = count($vendorDocuments);
    } catch (Exception $e) {
        $vendorDocuments = [];
    }

    // Load vendor subprocessors (4th party supply chain)
    $vendorSubprocessors = [];
    $vendorSubprocessorsCount = 0;
    try {
        $vendorSubprocessors = $db->fetchAll(
            "SELECT m.id AS mapping_id, m.service_description, m.data_shared, m.created_at,
                    s.id AS subprocessor_id, s.subprocessor_name, s.subprocessor_domain,
                    s.country, s.linked_vendor_id,
                    lv.vendor_name AS linked_vendor_name,
                    u.full_name AS added_by_name,
                    (SELECT COUNT(*) FROM vendor_subprocessor_mappings m2 WHERE m2.subprocessor_id = s.id) AS vendor_count
             FROM vendor_subprocessor_mappings m
             JOIN vendor_subprocessors s ON m.subprocessor_id = s.id
             LEFT JOIN vendor_onboarding_requests lv ON s.linked_vendor_id = lv.id
             LEFT JOIN users u ON m.added_by = u.id
             WHERE m.vendor_onboarding_id = :request_id
             ORDER BY s.subprocessor_name ASC",
            [':request_id' => $requestId]
        );
        $vendorSubprocessorsCount = count($vendorSubprocessors);
    } catch (Exception $e) {
        $vendorSubprocessors = [];
    }

    // Subprocessors that are also Shadow SaaS apps (e.g. tolerated because only
    // this vendor uses them) carry that app's status, for users who can see
    // Shadow SaaS. Matched by domain, or by exact name when there is no domain.
    if ($vendorSubprocessors && ($isAdmin || $isCyberTPRM || $acl->hasGroup('auditor'))) {
        try {
            require_once APP_ROOT . '/includes/partials/shadow-saas-helpers.php';
            $voSsDomains = $voSsNames = [];
            foreach ($vendorSubprocessors as $sp) {
                if (($d = shadowSaasNormDomain($sp['subprocessor_domain'] ?? '')) !== '') $voSsDomains[$d] = true;
                $voSsNames[strtolower(trim((string)$sp['subprocessor_name']))] = true;
            }
            $voSsParams = array_merge(array_keys($voSsDomains), array_keys($voSsNames));
            $voSsWhere = [];
            if ($voSsDomains) $voSsWhere[] = 'LOWER(vendor_domain) IN (' . implode(',', array_fill(0, count($voSsDomains), '?')) . ')';
            $voSsWhere[] = 'LOWER(vendor_name) IN (' . implode(',', array_fill(0, count($voSsNames), '?')) . ')';
            $voSsByKey = [];
            foreach ($db->fetchAll(
                "SELECT vendor_name, vendor_domain, status FROM shadow_saas
                  WHERE status <> 'onboarded' AND (" . implode(' OR ', $voSsWhere) . ")", $voSsParams) as $r) {
                if (($d = shadowSaasNormDomain($r['vendor_domain'] ?? '')) !== '') $voSsByKey['d:' . $d] = $r;
                $voSsByKey['n:' . strtolower(trim((string)$r['vendor_name']))] = $voSsByKey['n:' . strtolower(trim((string)$r['vendor_name']))] ?? $r;
            }
            $voGripOn = getAppConfig('grip_enabled', '0') === '1';
            foreach ($vendorSubprocessors as &$sp) {
                $d = shadowSaasNormDomain($sp['subprocessor_domain'] ?? '');
                $hit = $d !== '' ? ($voSsByKey['d:' . $d] ?? null) : ($voSsByKey['n:' . strtolower(trim((string)$sp['subprocessor_name']))] ?? null);
                if ($hit) {
                    $sp['shadow_status'] = (string)$hit['status'];
                    $sp['shadow_label'] = shadowSaasStatusLabel((string)$hit['status'], $voGripOn);
                    $sp['shadow_search'] = $d !== '' ? $d : (string)$hit['vendor_name'];
                }
            }
            unset($sp);
        } catch (Exception $e) {
            error_log('Subprocessor Shadow SaaS lookup failed: ' . $e->getMessage());
        }
    }

    // Check if vendor has score data (for SRS details link in header)
    try {
        $vendorLatestSrsScore = $srsService->getLatestScore($requestId);
    } catch (Exception $e) {}
    try {
        if ($shodanService->isAvailable()) {
            $vendorLatestShodanScore = $shodanService->getLatestScore($requestId);
        }
    } catch (Exception $e) {}
    $hasScoreData = ($vendorLatestSrsScore || $vendorLatestShodanScore);

    // Grip "SaaS Data" tab — curated telemetry stamped on the vendor record by
    // GripService during sync (domain match). Only surfaced when Grip is enabled
    // AND this vendor actually has matched app data.
    $gripEnabled = (getAppConfig('grip_enabled', '0') === '1');
    $gripSaasData = null;
    if ($gripEnabled && !empty($request['grip_app_data'])) {
        $decoded = json_decode($request['grip_app_data'], true);
        if (is_array($decoded) && $decoded) {
            $gripSaasData = $decoded;
        }
    }
    // "Review privacy now" on this vendor (administrators and Cyber TPRM only).
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_privacy_now']) && $requestId > 0 && $request) {
        require_once APP_ROOT . '/includes/classes/VendorPrivacyService.php';
        if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
            $error = t('vendor-onboarding.err_csrf');
        } elseif (!($isAdmin || $isCyberTPRM)) {
            $error = t('vendor-privacy.not_allowed');
        } elseif (VendorPrivacyService::normDomain($request['vendor_domain'] ?? '') === '') {
            $error = t('vendor-privacy.queued_no_domain', 1);
        } else {
            [$vpN, $vpWhy] = VendorPrivacyService::requestReview($db, [VendorPrivacyService::normDomain($request['vendor_domain']) => (string)$request['vendor_name']], (int)$user['id']);
            if ($vpN > 0) $auth->audit($user['id'], 'vendor_privacy_review_requested', 'vendor_onboarding_requests', $requestId, ['new' => ['domain' => $request['vendor_domain']]]);
            // Post/Redirect/Get like the other handlers, so the request never falls
            // through to the main form handler below.
            redirect('vendor-onboarding.php?id=' . $requestId . '&tab=saas_data&' . ($vpWhy !== null ? 'vp_error=' . rawurlencode($vpWhy) : 'vp_queued=' . (int)$vpN));
        }
    }
    if (isset($_GET['vp_queued'])) {
        $success = t('vendor-privacy.queued', (int)$_GET['vp_queued']);
    } elseif (isset($_GET['vp_error']) && preg_match('/^(not_ready_(grip_off|ai_off|use_ai_off|budget)|start_(failed|script_missing)|none_selected)$/', (string)$_GET['vp_error'])) {
        // Whitelisted key: the message is ours, never echoed request text.
        $error = t('vendor-privacy.' . $_GET['vp_error']);
    }

    // Vendor privacy and file-sharing review (VendorPrivacyService), matched by domain.
    // With the review switched on, the tab shows for every vendor with a domain so
    // administrators and Cyber TPRM can request a review of one never reviewed.
    $vendorPrivacyReview = null;
    $vendorPrivacyOn = $gripEnabled && getAppConfig('grip_ai_privacy_enabled', '0') === '1';
    $canRequestPrivacyReview = $vendorPrivacyOn && ($isAdmin || $isCyberTPRM) && !empty($request['vendor_domain']);
    $vendorPrivacyQueued = false;
    if ($gripEnabled && !empty($request['vendor_domain'])) {
        require_once APP_ROOT . '/includes/partials/shadow-saas-helpers.php';
        require_once APP_ROOT . '/includes/classes/VendorPrivacyService.php';
        $vendorPrivacyReview = vendorPrivacyReviewFor($request['vendor_domain']);
        $vendorPrivacyQueued = vendorPrivacyQueuedPill($request['vendor_domain']) !== '';
    }
    $showGripSaasTab = ($gripEnabled && (!empty($gripSaasData) || $vendorPrivacyReview || $canRequestPrivacyReview));

    // ============================================================
    // PROCUREMENT DETAILED SUMMARY — Additional Data Collection
    // Fetches data needed for the embedded vendor detailed summary report
    // that procurement-only users see in the Risks tab.
    // ============================================================
