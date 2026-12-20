<?php
// grip-saas-users.php: Display helpers: dates, text, initials, avatar color and sortable column headers. Included in
// place; runs in the page's scope.
// Helpers ---------------------------------------------------------------------
function gsuDate($v): string {
    if (empty($v)) return '<span style="color:#9ca3af;">—</span>';
    $ts = strtotime($v);
    return $ts ? e(date('M j, Y', $ts)) : '<span style="color:#9ca3af;">—</span>';
}
function gsuText($v): string {
    $v = trim((string)$v);
    return $v === '' ? '<span style="color:#9ca3af;">—</span>' : e($v);
}
function gsuInitials(string $name, string $mail): string {
    $name = trim($name);
    if ($name !== '') {
        $parts = preg_split('/\s+/', $name);
        $i = strtoupper(substr($parts[0], 0, 1));
        if (count($parts) > 1) $i .= strtoupper(substr($parts[count($parts) - 1], 0, 1));
        return $i;
    }
    return strtoupper(substr($mail !== '' ? $mail : '?', 0, 1));
}
// Deterministic avatar colour from a string.
function gsuColor(string $seed): string {
    $palette = ['#2563eb', '#7c3aed', '#db2777', '#ea580c', '#16a34a', '#0891b2', '#9333ea', '#ca8a04'];
    return $palette[abs(crc32($seed)) % count($palette)];
}
// A sortable column header - links to itself with the toggled direction and shows
// the active sort arrow. Resets to page 1; preserves the app id and page size.
function gsuSortHeader(string $label, string $col, string $gripId, string $curCol, string $curDir, int $perPage, string $filter = '', string $search = ''): string {
    $isActive = ($curCol === $col);
    $newDir   = ($isActive && $curDir === 'ASC') ? 'desc' : 'asc';
    $arrow    = $isActive ? ($curDir === 'ASC' ? ' &#9650;' : ' &#9660;') : '';
    $q = ['id' => $gripId, 'per_page' => $perPage, 'sort' => $col, 'order' => $newDir];
    if ($filter !== '') $q['filter'] = $filter;
    if ($search !== '') $q['q'] = $search;
    $qs = http_build_query($q);
    return '<th><a href="?' . e($qs) . '" title="' . e(t('grip-saas-users.sort_by')) . ' ' . e($label) . '"'
         . ' style="color:' . ($isActive ? 'var(--theme-button-color)' : 'inherit') . ';text-decoration:none;white-space:nowrap;">'
         . e($label) . $arrow . '</a></th>';
}
