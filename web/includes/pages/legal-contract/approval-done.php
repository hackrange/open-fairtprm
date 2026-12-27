<?php
/**
 * The decision of someone whose access to the contract was for that approval only: it is recorded, and there is
 * nothing more for them to open. Names no contract. Page scope variables; see legal-contract.php.
 */
$apDone = $session->get('contracts_flash');
$session->set('contracts_flash', null);
$pageTitle = t('contracts.ap_done_heading');
?>
<!DOCTYPE html>
<html lang="<?php echo e(currentLanguage()); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?></title>
</head>
<body style="margin:0; font-family:Arial, sans-serif; background:#f3f4f6; color:#111827;">
    <main id="apDone" style="max-width:520px; margin:80px auto; padding:32px; background:#ffffff; border-radius:8px;">
        <h1 style="margin:0 0 12px; font-size:22px;"><?php echo e($pageTitle); ?></h1>
        <p><?php echo e(t($apDone[1])); ?></p>
        <p><?php echo e(t('contracts.ap_done_access')); ?></p>
        <p><a href="index.php" style="color:#0f766e; font-weight:600;"><?php echo e(t('contracts.ap_done_home')); ?></a></p>
    </main>
</body>
</html>
<?php exit;
