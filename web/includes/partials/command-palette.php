<?php
// Command palette (/ or Ctrl+K) and the admin settings gear styles. Included at the end of the sidebar.
// The palette lists only links already in this user's sidebar, plus settings pages for admins.
// Pages that draw their own sidebar set $cmdpRemote = true: the index then comes from api/nav-index.php.
if (defined('CMDP_RENDERED') || !Auth::getInstance()->isAuthenticated()) return;
define('CMDP_RENDERED', true);
if (!function_exists('navSettingsPalette')) require_once APP_ROOT . '/includes/nav-settings.php';
$cmdpRemote = !empty($cmdpRemote);
$cmdpData = [
    'strings' => [
        'title' => t('nav.palette.title'), 'placeholder' => t('nav.palette.placeholder'), 'empty' => t('nav.palette.empty'),
        'hint' => t('nav.palette.hint'), 'settings' => t('nav.palette.settings'), 'loading' => t('nav.palette.loading'),
    ],
    'extra' => $cmdpRemote ? [] : navSettingsPalette(),
    'remote' => $cmdpRemote ? 'api/nav-index.php' : '',
];
$cmdpJs = APP_ROOT . '/app/js/command-palette.js';
?>
<style nonce="<?php echo cspNonce(); ?>">
    .sidebar .sidebar-section-title { position: relative; }
    .sidebar .sidebar-gear { display: inline-flex; align-items: center; margin-left: 6px; opacity: 0.55; vertical-align: middle; }
    .sidebar .sidebar-gear:hover, .sidebar .sidebar-gear:focus-visible { opacity: 1; }
    .sidebar .sidebar-gear .icon { width: auto; display: inline-flex; }
    .sidebar .sidebar-gear img, .sidebar .sidebar-gear svg { width: 14px; height: 14px; }
    .sidebar .sidebar-search .icon { width: auto; display: inline-flex; }
    .sidebar .sidebar-search { display: flex; align-items: center; gap: 8px; width: calc(100% - 24px); margin: 8px 12px 4px; padding: 7px 10px;
        border: 1px solid rgba(255,255,255,0.25); border-radius: 6px; background: rgba(255,255,255,0.08); color: var(--nav-font-color);
        font-size: 13px; cursor: pointer; text-align: left; }
    .sidebar .sidebar-search:hover, .sidebar .sidebar-search:focus-visible { background: rgba(255,255,255,0.16); }
    .sidebar .sidebar-search kbd { margin-left: auto; padding: 0 5px; border: 1px solid rgba(255,255,255,0.35); border-radius: 4px; font-size: 11px; font-family: inherit; }
    html.cmdp-open { overflow: hidden; }
    .cmdp-backdrop { position: fixed; inset: 0; z-index: 10000; background: rgba(15,23,42,0.45); display: flex; align-items: flex-start; justify-content: center; padding-top: 12vh; }
    .cmdp-backdrop[hidden] { display: none; }
    .cmdp { width: min(640px, calc(100vw - 32px)); background: #ffffff; color: #111827; border-radius: 10px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); overflow: hidden; }
    .cmdp-input { width: 100%; box-sizing: border-box; border: 0; border-bottom: 1px solid #e5e7eb; padding: 14px 16px; font-size: 16px; outline: none; background: #ffffff; color: #111827; }
    .cmdp-list { list-style: none; margin: 0; padding: 6px 0; max-height: 55vh; overflow-y: auto; }
    .cmdp-list li { display: flex; align-items: baseline; gap: 10px; padding: 8px 16px; cursor: pointer; }
    .cmdp-list li[aria-selected="true"] { background: #eff6ff; }
    .cmdp-label { font-size: 14px; color: #111827; }
    .cmdp-group { margin-left: auto; font-size: 12px; color: #6b7280; white-space: nowrap; }
    .cmdp-list li[data-kind="settings"] .cmdp-group { color: #92400e; }
    .cmdp-empty { margin: 0; padding: 14px 16px; color: #6b7280; font-size: 14px; }
    .cmdp-hint { margin: 0; padding: 8px 16px; border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 12px; background: #f9fafb; }
</style>
<script type="application/json" id="cmdPaletteData"><?php echo json_encode($cmdpData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
<script src="app/js/command-palette.js?v=<?php echo is_file($cmdpJs) ? (int)filemtime($cmdpJs) : 1; ?>" nonce="<?php echo cspNonce(); ?>"></script>
