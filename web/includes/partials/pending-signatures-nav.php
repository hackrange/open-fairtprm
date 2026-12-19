<?php
// Sidebar: Pending Signatures for signing authorities (CLM), with a count. Included at the top of the sidebar.
$_saCount = 0;
$_saOn = class_exists('ContractSigningAuthority') && isset($user['id'])
      && (new ContractSigningAuthority())->isAuthority((int)$user['id']);
if ($_saOn) {
    try { $_saCount = (new ContractSigningAuthority())->pendingCount((int)$user['id']); } catch (Throwable $e) { $_saCount = 0; }
}
?>
<?php if ($_saOn): ?>
    <ul class="sidebar-nav">
        <li>
            <a href="signatures-pending.php" id="navPendingSignatures"<?php echo $_isActive('signatures_pending') ? ' class="active"' : ''; ?>>
                <span class="icon"><img src="app/icons/edit-04.svg" alt="" width="18" height="18"></span>
                <span><?php echo e(t('nav.pending_signatures')); ?></span>
                <?php if ($_saCount > 0): ?><span class="badge" id="navPendingSignaturesCount"><?php echo (int)$_saCount; ?></span><?php endif; ?>
            </a>
        </li>
    </ul>
<?php endif; ?>
