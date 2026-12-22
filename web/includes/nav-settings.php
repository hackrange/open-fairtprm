<?php
// Settings by area: one map for the sidebar gear and the command palette. Admin-only.
// Each page still checks admin rights itself; this only decides which links to show.

if (!function_exists('navSettingsAreas')) {
    /** admin.php sections that cyber_tprm members may open without being admins (admin.php enforces this). */
    define('NAV_SETTINGS_OPEN_SECTIONS', ['assessment-templates', 'field-reference', 'workflows']);
    /** admin.php sections only a super admin may open (admin.php enforces this); other admins are not shown them. */
    define('NAV_SETTINGS_SUPER_SECTIONS', ['backup', 'saml']);

    /** Area => [[label key, url, icon], ...]; the first entry is where the gear goes. The one list of settings pages. */
    function navSettingsAreas(): array
    {
        $areas = [
            'platform' => [['admin.nav_general', 'admin.php?section=general', 'settings-02'], ['admin.nav_features', 'admin.php?section=features', 'lightning-02'],
                           ['admin.nav_email_settings', 'admin.php?section=email', 'mail-04'], ['admin.nav_scheduler', 'admin.php?section=scheduler', 'clock'],
                           ['admin.nav_lockdown', 'admin.php?section=lockdown', 'file-shield-02'], ['admin.nav_database_backup', 'admin.php?section=backup', 'database-01'],
                           ['admin.nav_sql_updates', 'admin.php?section=updates', 'lightning-02'], ['admin.nav_activity_log', 'admin.php?section=activity', 'file-03'],
                           ['admin.nav_version', 'admin.php?section=version', 'git-branch-01']],
            'access' => [['admin.nav_users', 'admin.php?section=users', 'user-03'], ['admin.nav_acl_groups', 'admin.php?section=groups', 'users-01'],
                         ['admin_handover.nav', 'admin.php?section=handover', 'user-03'],
                         ['admin.nav_saml_sso', 'admin.php?section=saml', 'users-01'], ['admin.nav_restful_api', 'admin.php?section=api-management', 'key-01'],
                         ['nav.settings.embed_tokens', 'admin.php?section=embed-tokens', 'globe-01']],
            'tprm' => [['admin.nav_workflow_rules', 'admin.php?section=workflows', 'dataflow-02'],
                       ['admin.nav_template_builder', 'admin.php?section=assessment-templates', 'layout-alt-02'],
                       ['admin.nav_field_reference', 'admin.php?section=field-reference', 'file-03'],
                       ['nav.settings.risk_scoring', 'admin.php?section=risk-scoring', 'bar-chart-11'], ['admin.nav_fair_defaults', 'admin.php?section=fair', 'bar-chart-11']],
            'monitoring' => [['admin.nav_srs', 'admin.php?section=srs', 'cube-outline'], ['admin.nav_shadow_saas', 'admin.php?section=shadow-saas', 'cube-outline'],
                             ['admin.nav_ai_integration', 'admin.php?section=ai-integration', 'message-text-square-02'],
                             ['nav.settings.open_ctem', 'admin.php?section=open-ctem', 'dataflow-02']],
            'legal' => [['nav.settings.clm', 'legal-clm-settings.php', 'file-shield-02']],
        ];
        if (Session::getInstance()->get('is_super_admin')) return $areas;
        $open = fn(array $i) => !in_array(navSettingsSection($i[1]), NAV_SETTINGS_SUPER_SECTIONS, true);
        return array_map(fn(array $items) => array_values(array_filter($items, $open)), $areas);
    }

    /** The admin.php section a settings URL opens, or '' for a page of its own. */
    function navSettingsSection(string $url): string
    {
        return str_starts_with($url, 'admin.php?section=') ? substr($url, 18) : '';
    }

    /** Where an admin.php section sits: ['area' => ..., 'key' => label key], or null (the settings home, unknown). */
    function navSettingsWhere(string $section): ?array
    {
        // Older section names that open another section's page.
        static $alias = ['openwebui' => 'ai-integration', 'api' => 'ai-integration', 'ai-platform' => 'ai-integration', 'api-tokens' => 'api-management'];
        $section = $alias[$section] ?? $section;
        foreach (navSettingsAreas() as $area => $items) {
            foreach ($items as [$key, $url]) if (navSettingsSection($url) === $section) return ['area' => $area, 'key' => $key, 'section' => $section];
        }
        return null;
    }

    /** "Settings > Area > Page" for an admin.php section. Empty on the settings home. */
    function navSettingsCrumb(string $section): string
    {
        $w = navSettingsWhere($section);
        if ($w === null) return '';
        // The settings home is for admins; other users who may open a section get the trail as plain text.
        $admin = navIsAdmin();
        $link = fn(string $url, string $text) => $admin ? '<a href="' . e($url) . '">' . e($text) . '</a>' : '<span>' . e($text) . '</span>';
        return '<nav class="settings-crumb" aria-label="' . e(t('nav.settings.crumb_label')) . '">'
             . $link('admin.php', t('nav.settings.home')) . '<span aria-hidden="true">&rsaquo;</span>'
             . $link('admin.php#area-' . $w['area'], t('nav.settings.area_' . $w['area'])) . '<span aria-hidden="true">&rsaquo;</span>'
             . '<span aria-current="page">' . e(t($w['key'])) . '</span></nav>';
    }

    /** The admin page's own menu, drawn from the same list: one group per area, the current one open. */
    function navSettingsMenu(string $section): string
    {
        $here = navSettingsWhere($section);
        $admin = navIsAdmin();
        $icon = fn(string $name) => '<span class="icon"><img src="app/icons/' . e($name) . '.svg" alt="" width="18" height="18"></span>';
        $out = !$admin ? '' : '<ul class="sidebar-nav settings-home-link"><li><a href="admin.php"' . ($here === null ? ' class="active"' : '') . '>' . $icon('settings-02')
             . '<span>' . e(t('nav.settings.all')) . '</span></a></li></ul>';
        foreach (navSettingsAreas() as $area => $items) {
            // Users who are not admins see only the sections admin.php lets them open.
            if (!$admin) $items = array_filter($items, fn($i) => in_array(navSettingsSection($i[1]), NAV_SETTINGS_OPEN_SECTIONS, true));
            if (!$items) continue;
            $group = '';
            foreach ($items as [$key, $url, $ico]) {
                $active = $here !== null && navSettingsSection($url) === $here['section'];
                $group .= '<li><a href="' . e($url) . '"' . ($active ? ' class="active"' : '') . '>' . $icon($ico) . '<span>' . e(t($key)) . '</span></a></li>';
            }
            $out .= '<details class="sidebar-section" data-settings-area="' . e($area) . '"' . ($here !== null && $here['area'] === $area ? ' open' : '') . '>'
                  . '<summary class="sidebar-section-title">' . e(t('nav.settings.area_' . $area)) . '</summary><ul class="sidebar-nav">' . $group . '</ul></details>';
        }
        return $out;
    }

    /** Same test admin.php uses. Not the page's own $isAdmin, which some pages compute differently. */
    function navIsAdmin(): bool
    {
        return (bool)(Session::getInstance()->get('is_super_admin') || Auth::getInstance()->isAdmin() || hasGroup('administrator'));
    }

    /** Sidebar section title key => settings area. */
    function navSettingsSectionArea(string $sectionKey): ?string
    {
        static $map = ['nav.section.vendor_onboarding' => 'tprm', 'nav.section.vendor_assessments' => 'tprm', 'nav.section.modules' => 'monitoring',
                       'nav.section.legal' => 'legal', 'nav.section.account' => 'platform'];
        return $map[$sectionKey] ?? null;
    }

    /** Gear link for a sidebar section header, or '' (not an admin, or no settings for that area). */
    function navSettingsGear(string $sectionKey): string
    {
        $area = navIsAdmin() ? navSettingsSectionArea($sectionKey) : null;
        if ($area === null) return '';
        [$key, $url] = navSettingsAreas()[$area][0];
        $label = t('nav.settings.gear', t('nav.settings.area_' . $area));
        return '<a class="sidebar-gear" href="' . e($url) . '" title="' . e($label) . '" aria-label="' . e($label) . '" data-settings-area="' . e($area) . '">'
             . '<span class="icon"><img src="app/icons/settings-02.svg" alt="" width="14" height="14"></span></a>';
    }

    /** Palette entries for admins: every settings page, labeled with its area. */
    function navSettingsPalette(): array
    {
        if (!navIsAdmin()) return [];
        $out = [['label' => t('nav.settings.all'), 'group' => t('nav.settings.home'), 'url' => 'admin.php', 'kind' => 'settings']];
        foreach (navSettingsAreas() as $area => $items) {
            foreach ($items as [$key, $url]) {
                $out[] = ['label' => t($key), 'group' => t('nav.settings.area_' . $area), 'url' => $url, 'kind' => 'settings'];
            }
        }
        return $out;
    }
}
