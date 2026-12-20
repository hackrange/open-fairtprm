<?php /*
   includes/sidebar_nav.php: Utility links at the bottom of the full menu. Included in place; runs in the page's
   scope.
*/ ?>
    <!-- ═══════════ Utility Links ═══════════ -->
    <ul class="sidebar-nav" style="margin-top: 8px;">
        <li>
            <a href="index.php"<?php echo $_isActive('dashboard') ? ' class="active"' : ''; ?>>
                <span class="icon"><img src="app/icons/home-03.svg" alt="" width="18" height="18"></span>
                <span><?php echo e(t('nav.dashboard')); ?></span>
            </a>
        </li>
        <li>
            <a href="profile.php"<?php echo $_isActive('profile') ? ' class="active"' : ''; ?>>
                <span class="icon"><img src="app/icons/image-user.svg" alt="" width="18" height="18"></span>
                <span><?php echo e(t('nav.profile')); ?></span>
            </a>
        </li>
        <?php if ($isAdmin): ?>
        <li>
            <a href="documentation.php"<?php echo $_isActive('documentation') ? ' class="active"' : ''; ?>>
                <span class="icon"><img src="app/icons/book-open-01.svg" alt="" width="18" height="18"></span>
                <span><?php echo e(t('nav.documentation')); ?></span>
            </a>
        </li>
        <li>
            <a href="admin.php"<?php echo $_isActive('admin') ? ' class="active"' : ''; ?>>
                <span class="icon"><img src="app/icons/key-01.svg" alt="" width="18" height="18"></span>
                <span><?php echo e(t('nav.administration')); ?></span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
