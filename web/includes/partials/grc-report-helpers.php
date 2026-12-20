<?php
// Helpers for api/grc-assessment-report.php: brand colors as PDF and GD RGB, a darker brand shade, and the color
// and tier label for a maturity score (both follow the configured maturity model).

// Convert hex to RGB floats (0-1) for dompdf filled_rectangle
function hexToRgbFloat(string $hex): array {
    $hex = ltrim($hex, '#');
    return [
        hexdec(substr($hex, 0, 2)) / 255,
        hexdec(substr($hex, 2, 2)) / 255,
        hexdec(substr($hex, 4, 2)) / 255,
    ];
}

// Darken a hex color by a factor (0.0 = black, 1.0 = unchanged)
function darkenHex(string $hex, float $factor): string {
    $hex = ltrim($hex, '#');
    $r = max(0, (int)(hexdec(substr($hex, 0, 2)) * $factor));
    $g = max(0, (int)(hexdec(substr($hex, 2, 2)) * $factor));
    $b = max(0, (int)(hexdec(substr($hex, 4, 2)) * $factor));
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

// Score color helper
function scoreColor(float $score): string {
    $mc = getMaturityConfig();
    if (!$mc['enabled']) {
        if ($score >= 3.5) return '#059669';
        if ($score >= 2.5) return '#3b82f6';
        if ($score >= 1.5) return '#f59e0b';
        return '#dc3545';
    }
    $max = $mc['level_count'];
    if ($score >= $max * 0.875) return '#059669';
    if ($score >= $max * 0.625) return '#3b82f6';
    if ($score >= $max * 0.375) return '#f59e0b';
    return '#dc3545';
}

function scoreTier(float $score): string {
    $mc = getMaturityConfig();
    if (!$mc['enabled']) {
        if ($score >= 3.5) return 'Adaptive (Tier 4)';
        if ($score >= 2.5) return 'Repeatable (Tier 3)';
        if ($score >= 1.5) return 'Risk-Informed (Tier 2)';
        if ($score >= 0.5) return 'Partial (Tier 1)';
        return 'Not Assessed';
    }
    $max    = $mc['level_count'];
    $labels = $mc['labels'];
    if ($score >= $max * 0.875) return ($labels[$max]      ?? 'Adaptive')      . ' (Tier ' . $max . ')';
    if ($score >= $max * 0.625) return ($labels[$max - 1]  ?? 'Repeatable')    . ' (Tier ' . ($max - 1) . ')';
    if ($score >= $max * 0.375) return ($labels[2]         ?? 'Risk-Informed') . ' (Tier 2)';
    if ($score >= 0.5)          return ($labels[1]         ?? 'Partial')       . ' (Tier 1)';
    return 'Not Assessed';
}

// Helper: hex to GD int RGB array
function hexToRgbInt(string $hex): array {
    $hex = ltrim($hex, '#');
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}
