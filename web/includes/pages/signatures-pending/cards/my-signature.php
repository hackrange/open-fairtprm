<?php // Pending Signatures: the user's stored signature (typed, drawn or uploaded). Page scope variables. ?>
                <section class="sa-card" id="saMySig">
                    <h2><?php echo e(t('contracts.sa_my_sig')); ?></h2>
                    <p class="sa-muted"><?php echo e(t('contracts.sa_my_sig_help')); ?></p>
                    <?php if ($saSig): ?>
                    <div class="sa-sigbox"><img src="api/my-signature.php" alt="<?php echo e(t('contracts.sa_sig_alt')); ?>" id="saSigCurrent"></div>
                    <p class="sa-muted" id="saSigInfo"><?php echo e(t('contracts.sa_sig_info', (string)$saSig['typed_name'], (string)($saSig['title'] ?? ''), ContractService::localTime((string)$saSig['updated_at']))); ?></p>
                    <?php endif; ?>
                    <details<?php echo $saSig ? '' : ' open'; ?> id="saSigEdit">
                        <summary class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t($saSig ? 'contracts.sa_sig_change' : 'contracts.sa_sig_setup')); ?></summary>
                        <form method="post" action="signatures-pending.php" id="signForm" enctype="multipart/form-data" class="sa-form">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="sig_save">
                            <input type="hidden" name="sig_drawn" id="sig_drawn" value="">
                            <label for="typed_name"><?php echo e(t('contract-sign.typed_name')); ?></label>
                            <input type="text" class="cp-sig" id="typed_name" name="typed_name" maxlength="200" autocomplete="name" required value="<?php echo e((string)($saSig['typed_name'] ?? $user['full_name'])); ?>">
                            <fieldset class="cp-sigkind" id="sigKind">
                                <legend><?php echo e(t('contract-sign.sig_how')); ?></legend>
                                <label><input type="radio" name="sig_kind" value="typed" id="k_typed" checked> <?php echo e(t('contract-sign.sig_typed')); ?></label>
                                <label><input type="radio" name="sig_kind" value="drawn" id="k_drawn"> <?php echo e(t('contract-sign.sig_drawn')); ?></label>
                                <label><input type="radio" name="sig_kind" value="uploaded" id="k_uploaded"> <?php echo e(t('contract-sign.sig_uploaded')); ?></label>
                            </fieldset>
                            <div class="cp-k cp-k-typed"><div class="cp-sig-preview" id="sigPreview" aria-live="polite"><?php echo e((string)($saSig['typed_name'] ?? $user['full_name'])); ?></div></div>
                            <div class="cp-k cp-k-drawn">
                                <canvas id="sigPad" class="cp-pad" width="600" height="180" aria-label="<?php echo e(t('contract-sign.sig_pad_label')); ?>"></canvas>
                                <div class="cp-row" style="margin-top:6px;"><button type="button" class="cp-btn cp-btn-outline" id="sigClear"><?php echo e(t('contract-sign.sig_clear')); ?></button>
                                    <span class="cp-small" id="sigPadHelp"><?php echo e(t('contract-sign.sig_pad_help')); ?></span></div>
                                <p class="cp-small cp-err" id="sigPadEmpty" hidden><?php echo e(t('contract-sign.err_sig_empty')); ?></p>
                            </div>
                            <div class="cp-k cp-k-uploaded">
                                <label for="sig_upload"><?php echo e(t('contract-sign.sig_upload_label')); ?></label>
                                <input type="file" id="sig_upload" name="sig_upload" accept="image/png,image/jpeg">
                                <p class="cp-small"><?php echo e(t('contract-sign.sig_upload_help')); ?></p>
                            </div>
                            <label for="signed_title"><?php echo e(t('contract-sign.signed_title_label')); ?></label>
                            <input type="text" id="signed_title" name="signed_title" maxlength="200" value="<?php echo e((string)($saSig['title'] ?? $saJobTitle)); ?>">
                            <div style="margin-top:10px;"><button type="submit" class="clm-btn" id="saSigSave"><?php echo e(t('contracts.sa_sig_save')); ?></button></div>
                        </form>
                    </details>
                    <?php if ($saSig): ?>
                    <form method="post" action="signatures-pending.php" style="margin-top:8px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="sig_delete">
                        <button type="submit" class="clm-btn clm-btn-outline clm-btn-sm" id="saSigDelete"><?php echo e(t('contracts.sa_sig_delete')); ?></button>
                    </form>
                    <?php endif; ?>
                </section>
