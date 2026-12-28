<?php
// Sidebar: Pending Signatures for signing authorities (CLM), with a count. Included at the top of the sidebar.
$_saCount = 0;
$_saOn = class_exists('ContractSigningAuthority') && isset($user['id'])
      && (new ContractSigningAuthority())->isAuthority((int)$user['id']);
if ($_saOn) {
    try { $_saCount = (new ContractSigningAuthority())->pendingCount((int)$user['id']); } catch (Throwable $e) { $_saCount = 0; }
}
?>
<?php
// My CLM tasks: for everyone who works in contracts, and for anyone else while something waits for them.
[$_ctCount, $_ctOn, $_ctReview] = isset($user['id']) && class_exists('ContractTasks') ? ContractTasks::forMenu(Database::getInstance()) : [0, false, 0];
$_ctOn = $_ctOn || $_ctCount > 0;
// Employee NDAs: only for the roles HR and Employment Legal.
try { $_enOn = class_exists('EmployeeNdaAccess') && EmployeeNdaAccess::ctx() !== null; } catch (Throwable $e) { $_enOn = false; }
?>
<?php if ($_saOn || $_ctOn || $_enOn): ?>
    <ul class="sidebar-nav">
        <?php if ($_ctOn): ?>
        <li>
            <a href="my-clm-tasks.php" id="navClmTasks"<?php echo $_isActive('my_clm_tasks') ? ' class="active"' : ''; ?>>
                <span class="icon"><img src="app/icons/file-07.svg" alt="" width="18" height="18"></span>
                <span><?php echo e(t('nav.my_clm_tasks')); ?></span>
                <?php if ($_ctCount > 0): ?><span class="badge" id="navClmTasksCount"><?php echo (int)$_ctCount; ?></span><?php endif; ?>
            </a>
        </li>
        <?php endif; ?>
        <?php if ($_saOn): ?>
        <li>
            <a href="signatures-pending.php" id="navPendingSignatures"<?php echo $_isActive('signatures_pending') ? ' class="active"' : ''; ?>>
                <span class="icon"><img src="app/icons/edit-04.svg" alt="" width="18" height="18"></span>
                <span><?php echo e(t('nav.pending_signatures')); ?></span>
                <?php if ($_saCount > 0): ?><span class="badge" id="navPendingSignaturesCount"><?php echo (int)$_saCount; ?></span><?php endif; ?>
            </a>
        </li>
        <?php endif; ?>
        <?php if ($_enOn): ?>
        <li>
            <a href="employee-ndas.php" id="navEmployeeNdas"<?php echo $_isActive('employee_ndas') ? ' class="active"' : ''; ?>>
                <span class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="18" height="18"></span>
                <span><?php echo e(t('employee-nda.feature_title')); ?></span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
<?php endif; ?>
