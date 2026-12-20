<?php
// Helpers for api/assessment-download-pdf.php: brand color to PDF RGB, and a safe download file name.

function hexToRgb($hex) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return [0.208, 0.628, 0.639];
    }
    return [
        hexdec(substr($hex, 0, 2)) / 255,
        hexdec(substr($hex, 2, 2)) / 255,
        hexdec(substr($hex, 4, 2)) / 255,
    ];
}

function sanitizeFilename($name) {
    $name = preg_replace('/[^A-Za-z0-9 _.-]/', '', $name);
    $name = preg_replace('/\s+/', '_', trim($name));
    if ($name === '') $name = 'Vendor';
    return substr($name, 0, 80);
}
