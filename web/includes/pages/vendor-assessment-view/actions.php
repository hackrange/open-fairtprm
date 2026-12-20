<?php
// vendor-assessment-view.php: POST: gap review actions (CSRF, reviewer roles only), then reload the gaps. Included in
// place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gap_op']) && $canReviewGaps) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $gapError = t('assessment-gaps.err_csrf');
    } else {
        $gapQid = (int)($_POST['question_id'] ?? 0);
        $gapRow = null;
        foreach ($assessmentService->evaluateGaps((int)$assessment['id']) as $g) {
            if ($g['question_id'] === $gapQid) { $gapRow = $g; break; }
        }
        if (!$gapRow) {
            $gapError = t('assessment-gaps.err_not_a_gap');
        } elseif ($_POST['gap_op'] === 'review') {
            $gapStatus = (string)($_POST['gap_status'] ?? '');
            $gapNote = (string)($_POST['gap_note'] ?? '');
            try {
                $assessmentService->saveGapReview((int)$assessment['id'], $gapQid, $gapStatus, $gapNote, null, $user);
                $auth->audit($user['id'], 'assessment_gap_review', 'vendor_assessments', (int)$assessment['id'], [
                    'old' => ['question_id' => $gapQid, 'status' => $gapRow['status'], 'note' => $gapRow['note']],
                    'new' => ['question_id' => $gapQid, 'status' => $gapStatus, 'note' => mb_substr(trim($gapNote), 0, 4000)],
                ]);
                $gapFlash = t('assessment-gaps.ok_saved');
            } catch (InvalidArgumentException $e) {
                $gapError = t('assessment-gaps.err_invalid_status');
            } catch (Exception $e) {
                error_log('Gap review save failed: ' . $e->getMessage());
                $gapError = t('assessment-gaps.err_save_failed');
            }
        } elseif ($_POST['gap_op'] === 'action' && $canGapAction) {
            if (!empty($gapRow['action_id'])) {
                $gapError = t('assessment-gaps.err_action_exists');
            } else {
                try {
                    $days = ['high' => 14, 'medium' => 30, 'low' => 60][$gapRow['severity']] ?? 30;
                    $desc = t('assessment-gaps.action_description', $assessment['template_name'], $gapRow['question'],
                        $gapRow['answer'] === '' ? t('assessment-report.no_answer') : implode(', ', (array)(json_decode($gapRow['answer'], true) ?: [$gapRow['answer']])),
                        $gapRow['guidance']);
                    $actionId = (int)$db->insert('vendor_scheduled_actions', [
                        'request_id' => (int)$assessment['vendor_request_id'],
                        'action' => 'contact_vendor',
                        'scheduled_date' => date('Y-m-d', strtotime('+' . $days . ' days')),
                        'description' => mb_substr($desc, 0, 60000),
                        'status' => 'pending',
                        'created_by' => (int)$user['id'],
                    ]);
                    $assessmentService->saveGapReview((int)$assessment['id'], $gapQid,
                        $gapRow['status'] === 'open' ? 'remediating' : $gapRow['status'], (string)$gapRow['note'], $actionId ?: null, $user);
                    $auth->audit($user['id'], 'scheduled_action_create', 'vendor_scheduled_actions', (int)$assessment['vendor_request_id'], [
                        'new' => ['action' => 'contact_vendor', 'source' => 'assessment_gap', 'assessment_id' => (int)$assessment['id'], 'question_id' => $gapQid, 'action_id' => $actionId],
                    ]);
                    $gapFlash = t('assessment-gaps.ok_action_created');
                } catch (Exception $e) {
                    error_log('Gap action create failed: ' . $e->getMessage());
                    $gapError = t('assessment-gaps.err_save_failed');
                }
            }
        }
    }
}
