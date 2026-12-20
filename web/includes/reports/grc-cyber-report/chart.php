<?php
// api/grc-assessment-report.php: The maturity score page: a radial chart of domain scores drawn with GD and embedded as
// a PNG. Included in place; runs in the page's scope.
// ─── PAGE 3: CSF MATURITY SCORE — GD Radial Chart ───────────────────────────

$pdfHtml .= '<div class="page-break"></div>';

$sc = (float)$overallScore;

// Distinct vibrant colors for each domain (CyQu-style palette)
$domainColors = [
    'GOV' => '#1e3a5f', 'IAM' => '#dc2626', 'DSP' => '#ea580c', 'EPS' => '#d97706',
    'NET' => '#059669', 'APS' => '#db2777', 'OPS' => '#7c3aed', 'INC' => '#2563eb',
    'SCM' => '#0891b2', 'PHY' => '#0d9488', 'HRS' => '#c026d3', 'BCP' => '#e11d48',
    'CRY' => '#4f46e5', 'CMP' => '#0369a1',
];


// ── Generate modern radial chart as PNG via GD ──
$chartBase64 = '';
if (!empty($domainData) && extension_loaded('gd')) {
    $imgW = 1600;
    $imgH = 1000;
    $img = imagecreatetruecolor($imgW, $imgH);
    imagealphablending($img, true);
    imagesavealpha($img, true);
    imageantialias($img, true);

    $fontBold = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
    $fontNorm = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';

    // Soft off-white background
    $bgColor = imagecolorallocate($img, 252, 252, 254);
    imagefill($img, 0, 0, $bgColor);

    // Chart geometry — chart on left side, legend panel on right
    $cx = 520;
    $cy = 470;
    $maxR = 310;
    $innerR = 90;
    $n = count($domainData);
    $sliceAngle = 360.0 / max(1, $n);
    $gap = 2.0; // wider gap for cleaner separation

    $sortedChart = $domainData;
    usort($sortedChart, function($a, $b) { return strcmp($a['code'], $b['code']); });

    // ── Subtle shadow behind chart ──
    for ($sh = 6; $sh >= 1; $sh--) {
        $alpha = 120 - ($sh * 8);
        $shadowColor = imagecolorallocatealpha($img, 80, 80, 100, $alpha);
        imagefilledellipse($img, $cx + 3, $cy + 3, ($maxR + $sh) * 2, ($maxR + $sh) * 2, $shadowColor);
    }

    // White disc behind chart area (covers shadow center)
    $gdWhite = imagecolorallocate($img, 255, 255, 255);
    imagefilledellipse($img, $cx, $cy, $maxR * 2 + 4, $maxR * 2 + 4, $gdWhite);

    // ── Tier reference rings (subtle dashed appearance) ──
    $_mc_rings  = getMaturityConfig();
    $_ringCount = $_mc_rings['level_count'];
    $_ringLabels = array_merge([''], array_values($_mc_rings['labels']));
    for ($tier = 1; $tier <= $_ringCount; $tier++) {
        $sr = (int)(($tier / $_ringCount) * $maxR);
        // Draw dotted ring: small arcs with gaps
        $dotColor = imagecolorallocate($img, 225, 228, 235);
        for ($a = 0; $a < 360; $a += 4) {
            imagefilledarc($img, $cx, $cy, $sr * 2, $sr * 2, $a, $a + 2, $dotColor, IMG_ARC_NOFILL | IMG_ARC_EDGED);
        }
        // Subtle tier label at 80 degrees (upper-right)
        $labelAngle = deg2rad(-80 + ($tier * 2));
        $tlx = $cx + ($sr + 2) * cos($labelAngle);
        $tly = $cy + ($sr + 2) * sin($labelAngle);
        $tierGrey = imagecolorallocate($img, 185, 190, 200);
        imagettftext($img, 8, 0, (int)$tlx + 2, (int)$tly - 1, $tierGrey, $fontNorm, (string)$tier);
    }

    // ── Draw domain wedges ──
    foreach ($sortedChart as $i => $d) {
        $score = (float)$d['score'];
        $dCode = $d['code'];
        $colorHex = $domainColors[$dCode] ?? '#6b7280';
        $rgb = hexToRgbInt($colorHex);
        $gdColor = imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);

        // Radius proportional to score (minimum shows a visible wedge)
        $r = max($innerR + 12, (int)(($score / 4) * $maxR));

        $startDeg = -90 + ($i * $sliceAngle) + $gap;
        $endDeg = -90 + (($i + 1) * $sliceAngle) - $gap;

        // Subtle lighter version behind for depth
        $lightColor = imagecolorallocate($img, min(255, $rgb[0] + 40), min(255, $rgb[1] + 40), min(255, $rgb[2] + 40));
        imagefilledarc($img, $cx, $cy, ($r + 3) * 2, ($r + 3) * 2, (int)$startDeg, (int)$endDeg, $lightColor, IMG_ARC_PIE);

        // Main wedge
        imagefilledarc($img, $cx, $cy, $r * 2, $r * 2, (int)$startDeg, (int)$endDeg, $gdColor, IMG_ARC_PIE);

        // ── Domain label (code + score) positioned outside chart ──
        $midAngleDeg = ($startDeg + $endDeg) / 2;
        $midAngleRad = deg2rad($midAngleDeg);
        $labelR = $maxR + 28;
        $lx = $cx + $labelR * cos($midAngleRad);
        $ly = $cy + $labelR * sin($midAngleRad);

        // Build label: "GOV  4.0"
        $scoreLabel = $dCode . '  ' . number_format($score, 1);
        $bbox = imagettfbbox(11, 0, $fontBold, $scoreLabel);
        $tw = $bbox[2] - $bbox[0];
        $th = $bbox[1] - $bbox[7];

        // Horizontal alignment
        if (cos($midAngleRad) < -0.3) {
            $lx -= $tw + 6;
        } elseif (abs(cos($midAngleRad)) <= 0.3) {
            $lx -= $tw / 2;
        } else {
            $lx += 6;
        }
        // Vertical alignment
        if (sin($midAngleRad) < -0.3) {
            $ly -= 4;
        } elseif (sin($midAngleRad) > 0.3) {
            $ly += $th + 4;
        } else {
            $ly += $th / 2;
        }

        imagettftext($img, 11, 0, (int)$lx, (int)$ly, $gdColor, $fontBold, $scoreLabel);

        // Domain name (smaller, below code)
        $nameGrey = imagecolorallocate($img, 110, 115, 125);
        $nameBox = imagettfbbox(8, 0, $fontNorm, $d['name']);
        $ntw = $nameBox[2] - $nameBox[0];
        $nlx = $lx;
        if (cos($midAngleRad) < -0.3) {
            $nlx = $lx + $tw - $ntw;
        }
        imagettftext($img, 8, 0, (int)$nlx, (int)$ly + 14, $nameGrey, $fontNorm, $d['name']);
    }

    // ── Center circle with modern styling ──
    // Outer glow rings
    for ($g = 8; $g >= 1; $g--) {
        $glowAlpha = 115 - ($g * 6);
        $glowColor = imagecolorallocatealpha($img, 240, 240, 245, $glowAlpha);
        imagefilledellipse($img, $cx, $cy, ($innerR + $g) * 2, ($innerR + $g) * 2, $glowColor);
    }

    // White center disc
    imagefilledellipse($img, $cx, $cy, $innerR * 2, $innerR * 2, $gdWhite);

    // Score-colored accent ring around center
    $scRgb = hexToRgbInt(scoreColor($sc));
    $gdScoreColor = imagecolorallocate($img, $scRgb[0], $scRgb[1], $scRgb[2]);
    imagesetthickness($img, 4);
    imageellipse($img, $cx, $cy, $innerR * 2 + 2, $innerR * 2 + 2, $gdScoreColor);
    imagesetthickness($img, 1);

    // Score value
    $scoreStr = number_format($sc, 1);
    $scoreBbox = imagettfbbox(32, 0, $fontBold, $scoreStr);
    $stw = $scoreBbox[2] - $scoreBbox[0];
    imagettftext($img, 32, 0, $cx - (int)($stw / 2), $cy + 8, $gdScoreColor, $fontBold, $scoreStr);

    // "of 4.0" subtitle
    $subGrey = imagecolorallocate($img, 140, 145, 155);
    $subStr = 'of 4.0';
    $subBbox = imagettfbbox(11, 0, $fontNorm, $subStr);
    $subW = $subBbox[2] - $subBbox[0];
    imagettftext($img, 11, 0, $cx - (int)($subW / 2), $cy + 28, $subGrey, $fontNorm, $subStr);

    // Tier name
    $tierName = scoreTier($sc);
    $tnBbox = imagettfbbox(8, 0, $fontNorm, $tierName);
    $tnW = $tnBbox[2] - $tnBbox[0];
    imagettftext($img, 8, 0, $cx - (int)($tnW / 2), $cy + 44, $subGrey, $fontNorm, $tierName);

    // ── Title at top ──
    $titleColor = imagecolorallocate($img, 30, 30, 50);
    $titleStr = 'CSF Maturity Score';
    $titleBbox = imagettfbbox(24, 0, $fontBold, $titleStr);
    $titleW = $titleBbox[2] - $titleBbox[0];
    imagettftext($img, 24, 0, $cx - (int)($titleW / 2), 42, $titleColor, $fontBold, $titleStr);

    // Subtitle
    $_mc_chart = getMaturityConfig();
    $subTitle = 'Overall cyber security maturity: ' . number_format($sc, 1) . ' / ' . $_mc_chart['level_count'] . '.0';
    $stBbox = imagettfbbox(12, 0, $fontNorm, $subTitle);
    $stW = $stBbox[2] - $stBbox[0];
    imagettftext($img, 12, 0, $cx - (int)($stW / 2), 68, $subGrey, $fontNorm, $subTitle);

    // ── Right-side legend panel ──
    $panelX = 1080;
    $panelY = 100;

    // Panel title
    $panelTitle = 'Domain Scores';
    imagettftext($img, 14, 0, $panelX, $panelY, $titleColor, $fontBold, $panelTitle);

    // Thin separator line
    $sepColor = imagecolorallocate($img, 220, 225, 235);
    imageline($img, $panelX, $panelY + 8, $panelX + 450, $panelY + 8, $sepColor);

    $ly = $panelY + 32;
    foreach ($sortedChart as $d) {
        $dCode = $d['code'];
        $score = (float)$d['score'];
        $colorHex = $domainColors[$dCode] ?? '#6b7280';
        $rgb = hexToRgbInt($colorHex);
        $lColor = imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);

        // Color dot (rounded rectangle simulated with filled circle)
        imagefilledellipse($img, $panelX + 6, $ly - 4, 10, 10, $lColor);

        // Domain code (bold)
        imagettftext($img, 10, 0, $panelX + 16, $ly, $lColor, $fontBold, $dCode);

        // Domain name
        imagettftext($img, 9, 0, $panelX + 58, $ly, $nameGrey, $fontNorm, $d['name']);

        // Score value (right-aligned)
        $scoreStr2 = number_format($score, 1);
        $s2Bbox = imagettfbbox(10, 0, $fontBold, $scoreStr2);
        $s2w = $s2Bbox[2] - $s2Bbox[0];
        imagettftext($img, 10, 0, $panelX + 430 - $s2w, $ly, $lColor, $fontBold, $scoreStr2);

        // Mini bar
        $barX = $panelX + 310;
        $barW = 100;
        $barH = 6;
        $barBg = imagecolorallocate($img, 235, 238, 245);
        imagefilledrectangle($img, $barX, $ly - 8, $barX + $barW, $ly - 8 + $barH, $barBg);
        $fillW = max(1, (int)(($score / 4) * $barW));
        imagefilledrectangle($img, $barX, $ly - 8, $barX + $fillW, $ly - 8 + $barH, $lColor);

        $ly += 24;
    }

    // Tier scale legend at bottom of panel
    $ly += 12;
    imagettftext($img, 9, 0, $panelX, $ly, $subGrey, $fontBold, 'Maturity Tiers');
    $ly += 18;
    $_mc_legend  = getMaturityConfig();
    $_legendClrs = [1 => '#dc3545', 2 => '#f59e0b', 3 => '#3b82f6', 4 => '#059669', 5 => '#7c3aed'];
    for ($_lt = 1; $_lt <= $_mc_legend['level_count']; $_lt++) {
        $_lc      = $_legendClrs[$_lt] ?? '#6b7280';
        $_lRgb    = hexToRgbInt($_lc);
        $_lGdClr  = imagecolorallocate($img, $_lRgb[0], $_lRgb[1], $_lRgb[2]);
        imagefilledrectangle($img, $panelX, $ly - 8, $panelX + 18, $ly - 1, $_lGdClr);
        imagettftext($img, 9, 0, $panelX + 24, $ly, $subGrey, $fontNorm,
            $_lt . ' — ' . ($_mc_legend['labels'][$_lt] ?? 'Level ' . $_lt));
        $ly += 18;
    }

    // Convert to base64 PNG
    ob_start();
    imagepng($img, null, 6);
    $pngData = ob_get_clean();
    @imagedestroy($img);
    $chartBase64 = base64_encode($pngData);
}

// Page 3 HTML — full width chart image
$pdfHtml .= '<div style="text-align:center;">';
if ($chartBase64 !== '') {
    $pdfHtml .= '<img src="data:image/png;base64,' . $chartBase64 . '" style="width:100%;max-height:480pt;" />';
} else {
    $pdfHtml .= '<h2>CSF Maturity Score</h2>';
    $pdfHtml .= '<p style="color:#6b7280;">No domain score data available to generate chart.</p>';
}
$pdfHtml .= '</div>';
