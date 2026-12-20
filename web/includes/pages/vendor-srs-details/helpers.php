<?php
// vendor-srs-details.php: View helpers: UpGuard score display and CVE links. Included in place; runs in the page's
// scope.
/**
 * Converts a raw UpGuard score for display based on the configured display mode.
 * Returns the score as-is in 'raw' mode, or as a percentage (0-100) in 'percentage' mode.
 */
function displayUpguardScore(int $rawScore, string $mode, int $maxScore): string
{
    if ($mode === 'percentage') {
        $pct = $maxScore > 0 ? (int)floor(($rawScore / $maxScore) * 100) : 0;
        return $pct . '%';
    }
    return (string)$rawScore;
}

/**
 * Convert CVE IDs in text to clickable NVD links (opens in new tab).
 * Input text is already escaped or will be escaped here.
 */
function linkifyCves(string $text, bool $alreadyEscaped = false): string
{
    $safe = $alreadyEscaped ? $text : e($text);
    return preg_replace(
        '/\b(CVE-\d{4}-\d{4,})\b/',
        '<a href="https://nvd.nist.gov/vuln/detail/$1" target="_blank" rel="noopener" style="color:#991b1b;font-weight:600;text-decoration:none;" title="View $1 on NVD">$1</a>',
        $safe
    );
}
$trendData = $srsService->getScoreTrend($vendorId, $trendingDays);
