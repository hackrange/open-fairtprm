<?php
// vendor-onboarding: Subprocessors tab: outside services seen in the vendor's public DNS that nobody decided about yet.
// Runs in the page's scope.
require_once __DIR__ . '/../../partials/fourth-party-dns.php';
try {
    $fpOpen = array_values(array_filter((new FourthPartyService($db))->findings((int)$requestId), fn($f) => $f['state'] === 'open' && $f['confidence'] !== 'low'));
} catch (Exception $ex) {
    error_log('Fourth party DNS findings: ' . $ex->getMessage());
    $fpOpen = [];
}
usort($fpOpen, fn($a, $b) => ($b['confidence'] === 'high') <=> ($a['confidence'] === 'high') ?: strcasecmp($a['service'], $b['service']));
echo fpDnsMessage($_GET);
if ($fpOpen): ?>
                    <details id="fpDnsCard" style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px;"<?php if (isset($_GET['fp'])) echo ' open'; ?>>
                        <summary style="cursor: pointer; font-weight: 600; font-size: 14px; color: #1f2937;"><?php echo e(t('fourth-party-risk.fp_vendor_heading', count($fpOpen))); ?></summary>
                        <p style="font-size: 13px; color: #6b7280; margin: 8px 0;"><?php echo e(t('fourth-party-risk.fp_note')); ?></p>
                        <form method="post" action="fourth-party-risk.php">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="fp_dns">
                            <input type="hidden" name="vendor" value="<?php echo (int)$requestId; ?>">
                            <ul style="list-style: none; margin: 0; padding: 0; max-height: 420px; overflow-y: auto;">
                            <?php foreach ($fpOpen as $f): ?>
                                <li style="padding: 8px 0; font-size: 13px; display: flex; gap: 10px; align-items: flex-start;">
                                    <input type="checkbox" name="ids[]" value="<?php echo $f['id']; ?>" aria-label="<?php echo e($f['service']); ?>">
                                    <div style="min-width: 0;"><strong><?php echo e($f['service']); ?></strong> <?php echo fpDnsBadge($f['confidence']); ?>
                                        <?php if ($f['company'] !== '' && $f['company'] !== $f['service']): ?><span style="font-size: 12px; color: #6b7280;"><?php echo e(t('fourth-party-risk.fp_recorded_as', $f['company'])); ?></span><?php endif; ?>
                                        <?php echo fpDnsEvidence($f['evidence']); ?></div>
                                </li>
                            <?php endforeach; ?>
                            </ul>
                            <div style="display: flex; gap: 8px; margin-top: 10px;">
                                <button type="submit" name="do" value="add" style="padding: 8px 14px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer;"><?php echo e(t('fourth-party-risk.fp_add')); ?></button>
                                <button type="submit" name="do" value="dismiss" style="padding: 8px 14px; background: white; color: #374151; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; cursor: pointer;"><?php echo e(t('fourth-party-risk.fp_dismiss')); ?></button>
                            </div>
                        </form>
                    </details>
<?php endif;
