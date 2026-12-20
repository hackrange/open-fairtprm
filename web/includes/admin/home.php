<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
// Admin section: the settings home. Every settings page, grouped by area, drawn from navSettingsAreas().
// Included in place by admin.php; runs in the page's scope. Links only: each page checks its own access.
?>
<div class="page-header-bar">
    <div>
        <h1 class="page-title"><?php echo e(t('nav.settings.home')); ?></h1>
        <p><?php echo e(t('nav.settings.home_intro')); ?></p>
    </div>
</div>
<?php foreach (navSettingsAreas() as $shArea => $shItems): ?>
<div class="card settings-area" id="area-<?php echo e($shArea); ?>">
    <h3><?php echo e(t('nav.settings.area_' . $shArea)); ?></h3>
    <p class="settings-area-blurb"><?php echo e(t('nav.settings.blurb_' . $shArea)); ?></p>
    <div class="settings-links">
        <?php foreach ($shItems as [$shKey, $shUrl, $shIcon]): ?>
        <a class="settings-link" href="<?php echo e($shUrl); ?>">
            <span class="icon"><img src="app/icons/<?php echo e($shIcon); ?>.svg" alt="" width="18" height="18"></span>
            <span><?php echo e(t($shKey)); ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>
