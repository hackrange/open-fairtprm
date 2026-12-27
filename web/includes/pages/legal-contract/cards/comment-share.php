<?php // Legal contract page, card #comments: what goes out and to whom, shown before a comment is shared. Set before including:
// $csWhat (the comments), $csAuthor (an outside author, or null for one comment), $csLabel. Page scope variables.
$csAll = ContractService::withReplies($clmComments, $csWhat);
$csTo = array_map(fn($l) => $l['recipient_name'] !== '' ? $l['recipient_name'] . ' <' . $l['recipient_email'] . '>' : $l['recipient_email'],
    array_filter($clmPortalLinks ?? [], fn($l) => $l['state'] === 'open' && (int)$l['version_id'] === (int)$clmCv)); ?>
                        <details class="clm-share" style="margin-top:6px;"><summary class="clm-btn clm-btn-sm clm-btn-outline" style="display:inline-block; cursor:pointer;"><?php echo e($csLabel); ?></summary>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="margin-top:8px;" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="comment_visibility">
                                <input type="hidden" name="version_id" value="<?php echo (int)$clmCv; ?>">
                                <?php if ($csAuthor !== null): ?><input type="hidden" name="author" value="<?php echo e($csAuthor); ?>">
                                <?php else: ?><input type="hidden" name="comment_id" value="<?php echo e($csWhat[0]['id']); ?>"><input type="hidden" name="visibility" value="shared"><?php endif; ?>
                                <input type="hidden" name="seen" value="<?php echo e(ContractService::shareKey((int)$clmCv, $csAll)); ?>">
                                <div class="clm-small"><?php echo e(t('contracts.share_text')); ?></div>
                                <?php foreach ($csAll as $csOne): ?><div class="clm-quote"><strong><?php echo e($csOne['author'] ?: '?'); ?>:</strong> <?php echo nl2br(e($csOne['full'] ?? $csOne['text'])); ?></div><?php endforeach; ?>
                                <div class="clm-small" data-share-to><?php echo e($csTo ? t('contracts.share_to', implode(', ', $csTo)) : t('contracts.share_to_next')); ?></div>
                                <button type="submit" class="clm-btn clm-btn-sm" style="margin-top:6px;"><?php echo e(t('contracts.share_confirm')); ?></button>
                            </form>
                        </details>
