<?php
// The page footer: logo, version and the company's copyright line. Included inside .page, after .main-layout.
$pfCompany = trim((string)getAppConfig('company_name', ''));
?>
        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php"><img src="<?php echo e($theme['footer_logo_url']); ?>" alt="" style="max-height: 45px;"></a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;"><?php echo e($pfCompany !== '' ? $pfCompany . ' ' : ''); ?>&copy; <?php echo date('Y'); ?>. All Rights Reserved</p>
                </div>
            </div>
        </footer>
