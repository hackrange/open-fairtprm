<?php
/**
 * Vendor Annual Review Form - The Yearly Interrogation
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The actual review form where stakeholders answer the important questions
 * about their vendors once a year. It's basically a wellness check for vendor
 * relationships -- "Are you still the person responsible for this vendor?
 * Did anything change? Is the contact info still good?" Three questions,
 * once a year, and somehow people still forget to do it. If you're not
 * the stakeholder for this vendor, you get bounced faster than a bad check.
 * Features a slick autocomplete for reassigning stakeholders so you can
 * pass the buck with style.
 */

// Standard init -- you know the drill by now
require_once 'includes/init.php';
requireAuth(); // No anonymous vendor reviews, thank you very much

// Grab our trusty singletons -- the usual suspects
$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

// ============================================================================
// PERMISSION CHECK
// You need the annual_review.create permission to be here.
// If you don't have it, you get a 403 and a stern message.
// ============================================================================
$canCreate = $acl->hasPermission('annual_review.create');
$canReadAll = $acl->hasPermission('annual_review.read');
$canReadAssigned = $acl->hasPermission('annual_review.read_assigned');

if (!$canCreate) {
    http_response_code(403);
    die(e(t('vendor-annual-review.access_denied')));
}

require __DIR__ . '/includes/pages/vendor-annual-review/data.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Annual Review: <?= htmlspecialchars($request['vendor_name']) ?> - TPRM</title>
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/vendor-annual-review/view/styles.php'; ?>
</head>
<body>
    <div class="container">
        <!-- The escape hatch back to the list -->
        <a href="vendor-annual-reviews-list.php" class="back-link">&larr; <?php echo e(t('vendor-annual-review.back_to_reviews')); ?></a>

        <?php // Overdue/due soon alerts -- the guilt trip section ?>
        <?php if ($isOverdue): ?>
            <div class="alert alert-danger">
                <strong>Overdue:</strong> This review was due <?= abs($daysUntilDue) ?> days ago on <?= date('F j, Y', strtotime($dueDate)) ?>.
            </div>
        <?php elseif ($daysUntilDue <= 7): ?>
            <div class="alert alert-warning">
                <strong>Due Soon:</strong> This review is due in <?= $daysUntilDue ?> days on <?= date('F j, Y', strtotime($dueDate)) ?>.
            </div>
        <?php endif; ?>

        <!-- Page header with the vendor name front and center -->
        <div class="page-header">
            <h1 class="page-title"><?php echo e(t('vendor-annual-review.page_title')); ?></h1>
            <p class="page-subtitle"><?= htmlspecialchars($request['vendor_name']) ?></p>
        </div>

        <!-- Vendor context card -- at-a-glance info so you know what you're reviewing -->
        <div class="vendor-context">
            <h3><?php echo e(t('vendor-annual-review.vendor_information')); ?></h3>
            <div class="context-grid">
                <div class="context-item">
                    <div class="context-label"><?php echo e(t('vendor-annual-review.vendor_name')); ?></div>
                    <div class="context-value"><?= htmlspecialchars($request['vendor_name']) ?></div>
                </div>
                <div class="context-item">
                    <div class="context-label"><?php echo e(t('vendor-annual-review.vendor_type')); ?></div>
                    <div class="context-value"><?= htmlspecialchars($request['vendor_type'] ?? 'N/A') ?></div>
                </div>
                <div class="context-item">
                    <div class="context-label"><?php echo e(t('vendor-annual-review.approval_date')); ?></div>
                    <div class="context-value">
                        <?= !empty($request['submitted_at']) ? date('M j, Y', strtotime($request['submitted_at'])) : 'N/A' ?>
                    </div>
                </div>
                <div class="context-item">
                    <div class="context-label"><?php echo e(t('vendor-annual-review.last_review')); ?></div>
                    <div class="context-value">
                        <?php if ($lastReview): ?>
                            <?= date('M j, Y', strtotime($lastReview['review_date'])) ?>
                            <br><small>by <?= htmlspecialchars($lastReview['reviewer_name']) ?></small>
                        <?php else: ?>
                            <?php echo e(t('vendor-annual-review.never_reviewed')); ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="context-item">
                    <div class="context-label"><?php echo e(t('vendor-annual-review.current_stakeholders')); ?></div>
                    <div class="context-value">
                        <?php if (!empty($stakeholders)): ?>
                            <?php foreach ($stakeholders as $idx => $sh): ?>
                                <?= htmlspecialchars($sh['full_name']) ?><?= $idx < count($stakeholders) - 1 ? ', ' : '' ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php echo e(t('vendor-annual-review.none_assigned')); ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="context-item">
                    <div class="context-label"><?php echo e(t('vendor-annual-review.review_due_date')); ?></div>
                    <div class="context-value">
                        <?= $dueDate ? date('M j, Y', strtotime($dueDate)) : 'N/A' ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- =================================================================
             THE REVIEW FORM
             Three main questions plus optional notes:
             1. Are you still the stakeholder? (with reassignment option)
             2. Has the scope of services changed?
             3. Is the contact info still correct?
             Submitted via fetch() to the API endpoint. No page reloads here.
             ================================================================= -->
        <form id="reviewForm" class="review-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="request_id" value="<?= $requestId ?>">
            <input type="hidden" id="new_stakeholder_id" name="new_stakeholder_id" value="">

            <!-- Question 1: Still the stakeholder? Or passing the torch? -->
            <div class="form-section">
                <h3><?php echo e(t('vendor-annual-review.section1_title')); ?></h3>
                <?php if ($viewerIsAlternate): ?>
                <p id="alternateReviewNote"><?php echo e(t('vendor-annual-review.alternate_review_note')); ?></p>
                <div style="display: none;">
                <?php endif; ?>
                <p><?php echo e(t('vendor-annual-review.section1_question')); ?></p>

                <div class="form-group">
                    <div class="radio-group">
                        <div class="radio-option">
                            <input type="radio" id="stakeholder_yes" name="is_still_stakeholder" value="yes" required<?php echo $viewerIsAlternate ? ' checked' : ''; ?>>
                            <label for="stakeholder_yes"><?php echo e(t('vendor-annual-review.still_stakeholder_yes')); ?></label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" id="stakeholder_no" name="is_still_stakeholder" value="no">
                            <label for="stakeholder_no"><?php echo e(t('vendor-annual-review.still_stakeholder_no')); ?></label>
                        </div>
                    </div>
                </div>

                <!-- Reassignment section -- only shows up when you click "No" above -->
                <div id="stakeholderReassign" class="stakeholder-reassign">
                    <div class="form-group">
                        <label class="form-label" for="new_stakeholder_search">
                            <?php echo e(t('vendor-annual-review.search_new_stakeholder')); ?> <span class="required">*</span>
                        </label>
                        <div class="autocomplete-wrapper">
                            <input type="text" id="new_stakeholder_search" class="form-control"
                                   placeholder="<?php echo e(t('vendor-annual-review.search_placeholder')); ?>" autocomplete="off">
                            <div id="stakeholderSuggestions" class="autocomplete-suggestions"></div>
                        </div>
                        <div id="selectedStakeholder" class="selected-stakeholder"></div>
                        <div class="help-text"><?php echo e(t('vendor-annual-review.search_help_n', $userSearchMin)); ?></div>
                    </div>
                </div>
                <?php if ($viewerIsAlternate): ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Question 2: Scope of services -- has anything changed? -->
            <div class="form-section">
                <h3><?php echo e(t('vendor-annual-review.section2_title')); ?></h3>
                <p><?php echo e(t('vendor-annual-review.section2_question')); ?></p>

                <!-- Show the current scope so reviewers can compare without guessing -->
                <div class="current-scope-box">
                    <div class="current-scope-header">
                        <span class="current-scope-icon">&#128196;</span>
                        <?php echo e(t('vendor-annual-review.current_scope_header')); ?>
                    </div>
                    <div class="current-scope-content">
                        <?php if (!empty($request['product_service_description'])): ?>
                            <?= nl2br(htmlspecialchars($request['product_service_description'])) ?>
                        <?php else: ?>
                            <em class="no-scope"><?php echo e(t('vendor-annual-review.no_scope_documented')); ?></em>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="scope_changes">
                        <?php echo e(t('vendor-annual-review.scope_changes_label')); ?> <span class="required">*</span>
                    </label>
                    <textarea id="scope_changes" name="scope_changes" class="form-control" required
                              placeholder="<?php echo e(t('vendor-annual-review.scope_changes_placeholder')); ?>"></textarea>
                    <div class="help-text">
                        <?php echo e(t('vendor-annual-review.scope_changes_help')); ?>
                    </div>
                    <?php if ($lastReview && !empty($lastReview['scope_changes'])): ?>
                    <div class="help-text" id="lastScopeChanges"><strong><?php echo e(t('vendor-annual-review.scope_changes_last')); ?></strong> <?php echo nl2br(e($lastReview['scope_changes'])); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Question 3: Contact info -- is it still current? -->
            <div class="form-section">
                <h3><?php echo e(t('vendor-annual-review.section3_title')); ?></h3>
                <p><?php echo e(t('vendor-annual-review.section3_desc')); ?></p>

                <?php
                $contactEmail = $request['primary_contact_email'] ?? '';
                $contactName = $request['primary_contact_details'] ?? '';
                $contactTitle = $request['primary_contact_title'] ?? '';
                $contactPhone = $request['primary_contact_phone'] ?? '';
                ?>

                <div class="contact-field">
                    <label class="form-label" for="contact_name"><?php echo e(t('vendor-annual-review.contact_name')); ?></label>
                    <input type="text" id="contact_name" name="contact_name" class="form-control"
                           value="<?= htmlspecialchars($contactName) ?>"
                           placeholder="<?php echo e(t('vendor-annual-review.contact_name_placeholder')); ?>">
                </div>

                <div class="contact-field">
                    <label class="form-label" for="contact_title"><?php echo e(t('vendor-annual-review.contact_title')); ?></label>
                    <input type="text" id="contact_title" name="contact_title" class="form-control"
                           value="<?= htmlspecialchars($contactTitle) ?>"
                           placeholder="Account Manager">
                </div>

                <div class="contact-field">
                    <label class="form-label" for="contact_email"><?php echo e(t('vendor-annual-review.contact_email')); ?></label>
                    <input type="email" id="contact_email" name="contact_email" class="form-control"
                           value="<?= htmlspecialchars($contactEmail) ?>"
                           placeholder="email@vendor.com">
                </div>

                <div class="contact-field">
                    <label class="form-label" for="contact_phone"><?php echo e(t('vendor-annual-review.contact_phone')); ?></label>
                    <input type="text" id="contact_phone" name="contact_phone" class="form-control"
                           value="<?= htmlspecialchars($contactPhone) ?>"
                           placeholder="(555) 123-4567">
                </div>
            </div>

            <!-- Additional notes -- for anything that doesn't fit the above questions -->
            <div class="form-section">
                <h3><?php echo e(t('vendor-annual-review.additional_notes_title')); ?></h3>
                <div class="form-group">
                    <label class="form-label" for="review_notes">
                        <?php echo e(t('vendor-annual-review.additional_notes_label')); ?>
                    </label>
                    <textarea id="review_notes" name="review_notes" class="form-control"
                              placeholder="<?php echo e(t('vendor-annual-review.additional_notes_placeholder')); ?>"></textarea>
                </div>
            </div>

            <div id="errorMessage" class="error-message"></div>

            <div class="form-actions">
                <button type="submit" id="submitBtn" class="btn btn-primary"><?php echo e(t('vendor-annual-review.submit_review')); ?></button>
                <a href="vendor-annual-reviews-list.php" class="btn btn-secondary"><?php echo e(t('vendor-annual-review.cancel')); ?></a>
            </div>
        </form>
    </div>

<?php require __DIR__ . '/includes/pages/vendor-annual-review/view/script.php'; ?>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
<?php $cmdpRemote = true; include __DIR__ . '/includes/partials/command-palette.php'; ?>
</body>
</html>
