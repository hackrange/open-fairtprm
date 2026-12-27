<?php // Legal contract page, card #comments. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="comments">
                    <h2><?php echo e(t('contracts.cmt_card_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.cmt_card_help')); ?></p>
                    <form method="get" action="legal-contract.php#comments" class="clm-row" style="align-items:flex-end;">
                        <input type="hidden" name="id" value="<?php echo (int)$clmId; ?>">
                        <div><label for="cv"><?php echo e(t('contracts.col_version')); ?></label><select id="cv" name="cv">
                            <?php foreach ($clmVersions as $v): ?><option value="<?php echo (int)$v['id']; ?>"<?php echo $clmCv === (int)$v['id'] ? ' selected' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?></option><?php endforeach; ?>
                        </select></div>
                        <div><button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.ai_show')); ?></button></div>
                    </form>
                    <?php if ($cvWord): ?>
                    <p style="margin:10px 0;"><a class="clm-btn clm-btn-sm" id="externalCopy" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;version_id=<?php echo (int)$clmCv; ?>&amp;external=1"><?php echo e(t('contracts.external_copy', (int)$cvRow['version_no'])); ?></a>
                        <span class="clm-small"><?php echo e(t('contracts.external_copy_help', $cvInternal, count($clmComments) - $cvInternal)); ?></span></p>
                    <?php $cvOutside = $clmCanComment ? ContractService::outsideAuthors($clmComments) : []; if ($cvOutside): ?>
                    <div class="clm-banner clm-banner-sign" id="cmtOutside"><?php echo e(t('contracts.cmt_outside_authors')); ?>
                        <?php foreach ($cvOutside as $coName => $coN): ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="margin-top:6px;" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="comment_visibility">
                            <input type="hidden" name="version_id" value="<?php echo (int)$clmCv; ?>">
                            <input type="hidden" name="author" value="<?php echo e((string)$coName); ?>">
                            <button type="submit" class="clm-btn clm-btn-sm clm-btn-outline"><?php echo e(t('contracts.cmt_share_author', $coN, (string)$coName)); ?></button>
                        </form>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($clmCommentsErr): ?><div class="clm-banner clm-banner-err"><?php echo e(t('contracts.err_corrupt')); ?></div><?php endif; ?>
                    <h3 style="margin:14px 0 6px; font-size:14px;"><?php echo e(t('contracts.word_comments_heading', count($clmComments))); ?></h3>
                    <?php if (!$clmComments): ?><p class="clm-small" id="noWordComments"><?php echo e(t('contracts.no_word_comments')); ?></p><?php endif; ?>
                    <?php foreach ($clmComments as $cm): ?>
                    <div class="clm-cmt clm-cmt-<?php echo e($cm['visibility']); ?>" data-comment="<?php echo e($cm['id']); ?>" data-visibility="<?php echo e($cm['visibility']); ?>">
                        <span class="clm-pill <?php echo $cm['visibility'] === 'internal' ? 'clm-warn' : 'clm-good'; ?>"><?php echo e(t('contracts.vis_' . $cm['visibility'])); ?></span>
                        <?php if ($cm['parent'] !== ''): ?><span class="clm-small"><?php echo e(t('contracts.comment_reply')); ?></span><?php endif; ?>
                        <strong><?php echo e($cm['author'] ?: '?'); ?></strong> <span class="clm-small"><?php echo e(ContractService::localTime($cm['date'])); ?></span>
                        <div><?php echo nl2br(e($cm['text'])); ?></div>
                        <?php if ($clmCanComment): ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-vis-form" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="comment_visibility">
                            <input type="hidden" name="version_id" value="<?php echo (int)$clmCv; ?>">
                            <input type="hidden" name="comment_id" value="<?php echo e($cm['id']); ?>">
                            <input type="hidden" name="visibility" value="<?php echo $cm['visibility'] === 'internal' ? 'shared' : 'internal'; ?>">
                            <button type="submit" class="clm-btn clm-btn-sm clm-btn-outline"><?php echo e($cm['visibility'] === 'internal' ? t('contracts.make_shared') : t('contracts.make_internal')); ?></button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <h3 style="margin:14px 0 6px; font-size:14px;"><?php echo e(t('contracts.notes_heading', count($clmNotes))); ?></h3>
                    <?php foreach ($clmNotes as $n): ?>
                    <div class="clm-cmt clm-cmt-internal clm-note" data-note="<?php echo (int)$n['id']; ?>">
                        <span class="clm-pill clm-warn"><?php echo e(t('contracts.vis_internal')); ?></span> <strong><?php echo e($n['author'] ?: '-'); ?></strong> <span class="clm-small"><?php echo e(ContractService::localTime($n['created_at'])); ?></span>
                        <?php if ($n['quote'] !== ''): ?><div class="clm-quote">&ldquo;<?php echo e($n['quote']); ?>&rdquo;</div><?php endif; ?>
                        <div><?php echo nl2br(e($n['body'])); ?></div>
                    </div>
                    <?php endforeach; ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="commentForm" data-disable-on-submit style="margin-top:12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="comment_add">
                        <input type="hidden" name="version_id" value="<?php echo (int)$clmCv; ?>">
                        <label for="commentBody"><?php echo e(t('contracts.comment_label', (int)$cvRow['version_no'])); ?></label>
                        <textarea id="commentBody" name="body" rows="3" maxlength="4000" style="width:100%;"></textarea>
                        <label for="commentQuote"><?php echo e(t('contracts.comment_quote_label')); ?></label>
                        <input type="text" id="commentQuote" name="quote" maxlength="600" style="width:100%;">
                        <div class="clm-small" style="margin:6px 0;">
                            <label><input type="radio" name="visibility" value="internal" checked> <?php echo e(t('contracts.comment_as_internal')); ?></label><br>
                            <?php $cvCanShare = $clmCanComment && $cvWord && $clmCanUpload && $clmCv === (int)$clmVersions[0]['id']; ?>
                            <label><input type="radio" name="visibility" value="shared"<?php echo $cvCanShare ? '' : ' disabled'; ?>> <?php echo e(t('contracts.comment_as_shared', (int)$clmVersions[0]['version_no'] + 1)); ?></label>
                            <?php if (!$cvCanShare): ?><div><?php echo e(t('contracts.comment_share_unavailable')); ?></div><?php endif; ?>
                        </div>
                        <button type="submit" class="clm-btn" id="commentSubmit"><?php echo e(t('contracts.comment_submit')); ?></button>
                    </form>
                </div>
