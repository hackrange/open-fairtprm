<?php
// Findings of the fourth-party DNS check: badge, records and result message, for the list and a vendor's page.

/** How sure a finding is, as a badge. */
function fpDnsBadge(string $confidence): string
{
    $c = ['high' => ['#dcfce7', '#166534'], 'medium' => ['#fef3c7', '#92400e'], 'low' => ['#f3f4f6', '#4b5563']][$confidence] ?? ['#f3f4f6', '#4b5563'];
    return '<span title="' . e(t('fourth-party-risk.fp_conf_' . $confidence . '_title')) . '" style="background: ' . $c[0] . '; color: ' . $c[1]
        . '; font-size: 11px; padding: 2px 8px; border-radius: 10px; font-weight: 600; white-space: nowrap;">' . e(t('fourth-party-risk.fp_conf_' . $confidence)) . '</span>';
}

/** The DNS records behind a finding. */
function fpDnsEvidence(array $evidence): string
{
    $h = '';
    foreach ($evidence as $x) {
        $kind = in_array($x['kind'] ?? '', ['cname', 'mx', 'ns', 'dkim', 'spf', 'txt', 'dmarc'], true) ? $x['kind'] : 'txt';
        $h .= '<div style="font-size: 12px; color: #6b7280; overflow-wrap: anywhere;">' . e(t('fourth-party-risk.fp_ev_' . $kind, (string)($x['host'] ?? ''), (string)($x['value'] ?? ''))) . '</div>';
    }
    return $h;
}

/** What the last action did, from the address the form came back to. */
function fpDnsMessage(array $get): string
{
    $k = is_string($get['fp'] ?? null) ? $get['fp'] : '';
    if (!in_array($k, ['added', 'dismiss', 'restore', 'none', 'expired', 'failed'], true)) return '';
    $good = in_array($k, ['added', 'dismiss', 'restore'], true);
    return '<div role="status" style="background: ' . ($good ? '#f0fdf4' : '#fef2f2') . '; border: 1px solid ' . ($good ? '#86efac' : '#fca5a5') . '; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; font-size: 13px; color: '
        . ($good ? '#166534' : '#991b1b') . ';">' . e(t('fourth-party-risk.fp_msg_' . $k, (int)($get['n'] ?? 0), (int)($get['c'] ?? 0))) . '</div>';
}
