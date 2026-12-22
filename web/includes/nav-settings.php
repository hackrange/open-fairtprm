<?php
// Settings by area: one map for the sidebar gear and the command palette. Admin-only.
// Each page still checks admin rights itself; this only decides which links to show.

if (!function_exists('navSettingsAreas')) {
    /** admin.php sections only a super admin may open (admin.php enforces this); other admins are not shown them. */
    define('NAV_SETTINGS_SUPER_SECTIONS', ['backup', 'saml']);

    /** Area => [[label key, url], ...]; the first entry is where the gear goes. */
    function navSettingsAreas(): array
    {
        $areas = [
            'platform' => [['admin.nav_general', 'admin.php?section=general'], ['admin.nav_features', 'admin.php?section=features'],
                           ['admin.nav_email_settings', 'admin.php?section=email'], ['admin.nav_scheduler', 'admin.php?section=scheduler'],
                           ['admin.nav_lockdown', 'admin.php?section=lockdown'], ['admin.nav_database_backup', 'admin.php?section=backup'],
                           ['admin.nav_sql_updates', 'admin.php?section=updates'], ['admin.nav_activity_log', 'admin.php?section=activity'],
                           ['admin.nav_version', 'admin.php?section=version']],
            'access' => [['admin.nav_users', 'admin.php?section=users'], ['admin.nav_acl_groups', 'admin.php?section=groups'],
                         ['admin.nav_saml_sso', 'admin.php?section=saml'], ['admin.nav_restful_api', 'admin.php?section=api-management'],
                         ['nav.settings.embed_tokens', 'admin.php?section=embed-tokens']],
            'tprm' => [['admin.nav_workflow_rules', 'admin.php?section=workflows'], ['admin.nav_template_builder', 'admin.php?section=assessment-templates'],
                       ['admin.nav_field_reference', 'admin.php?section=field-reference'], ['nav.settings.risk_scoring', 'admin.php?section=risk-scoring'],
                       ['admin.nav_fair_defaults', 'admin.php?section=fair']],
            'monitoring' => [['admin.nav_srs', 'admin.php?section=srs'], ['admin.nav_shadow_saas', 'admin.php?section=shadow-saas'],
                             ['admin.nav_ai_integration', 'admin.php?section=ai-integration'], ['nav.settings.open_ctem', 'admin.php?section=open-ctem']],
            'legal' => [['nav.settings.clm', 'legal-clm-settings.php']],
        ];
        if (Session::getInstance()->get('is_super_admin')) return $areas;
        $open = fn(array $i) => !in_array(str_starts_with($i[1], 'admin.php?section=') ? substr($i[1], 18) : '', NAV_SETTINGS_SUPER_SECTIONS, true);
        return array_map(fn(array $items) => array_values(array_filter($items, $open)), $areas);
    }

    /**
     * The refusal text when the session may not open this admin.php section, or null. Backups, single sign-on and the
     * SCIM token can each make or take over a super admin account, so they follow the rule the user pages have.
     */
    function navSuperOnlyRefused(string $section, ?int $userId): ?string
    {
        if (!in_array($section, NAV_SETTINGS_SUPER_SECTIONS, true) || Session::getInstance()->get('is_super_admin')) return null;
        Auth::getInstance()->audit($userId, 'admin_section_refused', 'app_config', null, ['new' => ['section' => $section]]);
        http_response_code(403);
        return t('admin.super_admin_only');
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
        $out = [];
        foreach (navSettingsAreas() as $area => $items) {
            foreach ($items as [$key, $url]) {
                $out[] = ['label' => t($key), 'group' => t('nav.settings.area_' . $area), 'url' => $url, 'kind' => 'settings'];
            }
        }
        return $out;
    }
}
