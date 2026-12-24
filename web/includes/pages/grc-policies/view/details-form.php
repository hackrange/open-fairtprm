<?php
// grc-policies.php: what the policy record says (title, category, owner, review frequency), saved without a new
// version. Included in place; runs in the page's scope.
$val = fn(string $k): string => is_string($_POST[$k] ?? null) && ($_POST['action'] ?? '') === 'update_details' ? $_POST[$k] : (string)($editPolicy[$k] ?? '');
?>
            <div class="grc-form" style="margin-bottom:20px;">
                <h3 style="margin:0 0 16px;font-size:16px;color:#333;"><?php echo e(t('grc_policies.policy_details')); ?></h3>
                <form method="post" id="policyDetailsForm">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="update_details">
                    <input type="hidden" name="policy_id" value="<?php echo (int)$editPolicy['id']; ?>">

                    <label for="detail_title"><?php echo e(t('grc_policies.title')); ?></label>
                    <input type="text" id="detail_title" name="title" value="<?php echo e($val('title')); ?>" maxlength="500" required>

                    <label for="detail_description"><?php echo e(t('grc_policies.description')); ?></label>
                    <input type="text" id="detail_description" name="description" value="<?php echo e($val('description')); ?>">

                    <div class="form-row-3">
                        <div>
                            <label for="detail_category"><?php echo e(t('grc_policies.category')); ?></label>
                            <select id="detail_category" name="category">
                                <?php foreach (array_unique([...GRCService::policyCategories(), (string)$editPolicy['category']]) as $cat): ?>
                                <option value="<?php echo e($cat); ?>" <?php echo $val('category') === $cat ? 'selected' : ''; ?>><?php echo e(GRCService::policyCategoryLabel($cat)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="detail_owner"><?php echo e(t('grc_policies.owner')); ?></label>
                            <select id="detail_owner" name="owner_user_id">
                                <?php if (empty($editPolicy['owner_user_id'])): ?><option value="">-</option><?php endif; ?>
                                <?php foreach ($users as $u): ?>
                                <option value="<?php echo (int)$u['id']; ?>" <?php echo (int)$val('owner_user_id') === (int)$u['id'] ? 'selected' : ''; ?>><?php echo e($u['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="detail_frequency"><?php echo e(t('grc_policies.review_frequency')); ?></label>
                            <input type="number" id="detail_frequency" name="review_frequency_months" value="<?php echo e($val('review_frequency_months')); ?>" min="1" max="60" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><?php echo e(t('grc_policies.save_details')); ?></button>
                </form>
            </div>
