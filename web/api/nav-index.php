<?php
/**
 * Command palette index for pages that draw their own sidebar (Admin, Profile...).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Renders the shared sidebar for the signed-in user and returns its links, plus settings
 * pages for admins: exactly what the sidebar shows this user, nothing more. GET only.
 */

require_once __DIR__ . '/../includes/init.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if (!Auth::getInstance()->isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthenticated']);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    exit;
}
session_write_close();

/** Links in the rendered sidebar, as the palette's own DOM indexing reads them. */
function navIndexLinks(string $html): array
{
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    $xp = new DOMXPath($doc);
    $has = fn(string $c) => "contains(concat(' ', normalize-space(@class), ' '), ' $c ')";
    $out = [];
    foreach ($xp->query("//aside[" . $has('sidebar') . "]//a[@href]") as $a) {
        if (str_contains(' ' . $a->getAttribute('class') . ' ', ' sidebar-gear ')) continue;
        $href = $a->getAttribute('href');
        if ($href === '' || preg_match('#^[a-z][a-z0-9+.-]*:|^//#i', $href)) continue; // same-site relative links only
        $c = $a->cloneNode(true);
        foreach (iterator_to_array($xp->query(".//*[contains(@class, 'badge')]", $c)) as $b) $b->parentNode->removeChild($b);
        $label = trim(preg_replace('/\s+/u', ' ', $c->textContent));
        if ($label === '') continue;
        $group = '';
        for ($n = $a->parentNode; $n instanceof DOMElement; $n = $n->parentNode) {
            $cls = ' ' . $n->getAttribute('class') . ' ';
            if (str_contains($cls, ' sidebar-section ') || str_contains($cls, ' sidebar-module ') || str_contains($cls, ' sb-group ')) {
                $t = $xp->query(".//*[" . $has('sidebar-section-title') . " or " . $has('module-label') . " or " . $has('sb-group-head') . "]", $n)->item(0);
                if ($t && !$t->contains($a)) $group = trim(preg_replace('/\s+/u', ' ', $t->textContent));
                break;
            }
        }
        $out[] = ['label' => $label, 'group' => $group, 'url' => $href, 'kind' => 'page'];
    }
    return $out;
}

$currentPage = '';
ob_start();
try {
    include __DIR__ . '/../includes/sidebar_nav.php';
} catch (Throwable $e) {
    ob_end_clean();
    error_log('nav-index: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'unavailable']);
    exit;
}
$html = (string)ob_get_clean();
if (!function_exists('navSettingsPalette')) require_once __DIR__ . '/../includes/nav-settings.php';
echo json_encode(['items' => array_merge(navIndexLinks($html), navSettingsPalette())],
                 JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
