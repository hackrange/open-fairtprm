<?php
// includes/contact-fields.php: VAT number helpers: EU prefixes, format check, VIES lookup and the input widget.
// Included in place; runs in the page's scope.
/* ===================================================================
 * VAT
 * =================================================================== */

/**
 * EU (and VIES-recognised) VAT prefixes -> country name. Note the two prefixes
 * that differ from the ISO code: Greece uses "EL" and Northern Ireland "XI".
 */
function vat_eu_prefixes() {
    return [
        'AT' => 'Austria',          'BE' => 'Belgium',         'BG' => 'Bulgaria',
        'HR' => 'Croatia',          'CY' => 'Cyprus',          'CZ' => 'Czech Republic',
        'DK' => 'Denmark',          'EE' => 'Estonia',         'FI' => 'Finland',
        'FR' => 'France',           'DE' => 'Germany',         'EL' => 'Greece',
        'HU' => 'Hungary',          'IE' => 'Ireland',         'IT' => 'Italy',
        'LV' => 'Latvia',           'LT' => 'Lithuania',       'LU' => 'Luxembourg',
        'MT' => 'Malta',            'NL' => 'Netherlands',     'PL' => 'Poland',
        'PT' => 'Portugal',         'RO' => 'Romania',         'SK' => 'Slovakia',
        'SI' => 'Slovenia',         'ES' => 'Spain',           'SE' => 'Sweden',
        'XI' => 'Northern Ireland',
    ];
}

/**
 * Canonicalise a VAT number: uppercase, drop everything that is not A-Z/0-9.
 */
function vat_normalize($raw) {
    return strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', (string)$raw));
}

/**
 * Lightweight EU VAT format check. Authoritative validity is left to VIES; this
 * only rejects the obviously-malformed (unknown prefix, wrong length/charset).
 * Returns ['ok'=>bool, 'country'=>2-letter prefix, 'number'=>rest, 'message'=>string].
 */
function vat_validate_format($raw) {
    $vat = vat_normalize($raw);
    if ($vat === '') {
        return ['ok' => false, 'country' => '', 'number' => '', 'message' => 'VAT number is empty'];
    }
    $prefix = substr($vat, 0, 2);
    $rest   = substr($vat, 2);
    if (!isset(vat_eu_prefixes()[$prefix])) {
        return ['ok' => false, 'country' => $prefix, 'number' => $rest,
                'message' => 'VAT number must start with a valid EU country code (e.g. DE, FR, IT)'];
    }
    if (!preg_match('/^[0-9A-Z]{2,13}$/', $rest)) {
        return ['ok' => false, 'country' => $prefix, 'number' => $rest,
                'message' => 'VAT number format looks invalid for ' . vat_eu_prefixes()[$prefix]];
    }
    return ['ok' => true, 'country' => $prefix, 'number' => $rest, 'message' => ''];
}

/**
 * Validate a VAT number against the official EU VIES REST service.
 *
 * VIES queries each member state's live registry (updated continuously by the
 * national tax authorities), is free and needs no API key. The host is a fixed
 * constant — no user-controlled URL — so there is no SSRF surface here.
 *
 * Returns:
 *   ['reachable'=>false]                              when VIES could not be contacted
 *   ['reachable'=>true,'valid'=>bool,'name'=>,'address'=>]  on a definitive answer
 *
 * This is ADVISORY: callers surface the result but never hard-block on it, since
 * VIES has outages and occasional false negatives.
 */
function vat_vies_check($raw) {
    $fmt = vat_validate_format($raw);
    if (!$fmt['ok']) {
        return ['reachable' => true, 'valid' => false, 'name' => '', 'address' => '', 'format_error' => $fmt['message']];
    }
    if (!function_exists('curl_init')) {
        return ['reachable' => false];
    }

    $payload = json_encode(['countryCode' => $fmt['country'], 'vatNumber' => $fmt['number']]);

    // VIES is a federation of national registries; some member states (Italy and
    // Germany especially) are slow and intermittently return transient errors.
    // Use a generous timeout and retry once before giving up, so a momentary
    // slow response does not surface as "could not reach VIES".
    $body = false;
    $code = 0;
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $ch = curl_init('https://ec.europa.eu/taxation_customs/vies/rest-api/check-vat-number');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_USERAGENT      => 'fairtprm-vat-check',
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body !== false && $code >= 200 && $code < 300) {
            break; // got a usable HTTP response
        }
        $body = false;
    }

    if ($body === false) {
        // Network/TLS failure or non-2xx after retry -> genuinely unreachable.
        return ['reachable' => false];
    }

    $data = json_decode($body, true);
    if (!is_array($data)) {
        return ['reachable' => false];
    }

    // VIES returns HTTP 200 even when a member state's registry is temporarily
    // unavailable; in that case there is no boolean "valid" and instead an error
    // marker (e.g. MS_UNAVAILABLE / SERVICE_UNAVAILABLE / TIMEOUT). Treat that as
    // "reachable but could not verify right now" rather than a definitive answer.
    if (!array_key_exists('valid', $data) || $data['valid'] === null) {
        $err = '';
        if (isset($data['userError'])) {
            $err = (string)$data['userError'];
        } elseif (isset($data['errorWrappers'][0]['error'])) {
            $err = (string)$data['errorWrappers'][0]['error'];
        }
        return ['reachable' => true, 'valid' => null, 'unavailable' => true, 'detail' => $err];
    }

    return [
        'reachable'   => true,
        'valid'       => (bool)$data['valid'],
        'name'        => isset($data['name']) ? trim((string)$data['name']) : '',
        'address'     => isset($data['address']) ? trim((string)$data['address']) : '',
        'requestDate' => isset($data['requestDate']) ? trim((string)$data['requestDate']) : '',
    ];
}

/**
 * Render the VAT widget: a primary input, a confirmation input, a hidden canonical
 * value, and a status line. $viesEndpoint, when provided, enables live VIES lookups.
 *
 * @param string $name   submitted field name (applied to the hidden input)
 * @param string $value  current stored VAT value
 * @param array  $opts   id, hidden_class, data_attrs, vies_endpoint, input_style
 */
function vat_render_widget($name, $value, $opts = []) {
    $value = vat_normalize($value);
    $id          = $opts['id'] ?? '';
    $hiddenClass = $opts['hidden_class'] ?? '';
    $dataAttrs   = $opts['data_attrs'] ?? '';
    $endpoint    = $opts['vies_endpoint'] ?? '';
    $inputStyle  = $opts['input_style'] ?? 'padding:6px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;width:100%;max-width:320px;';

    $epAttr = $endpoint ? (' data-vies-endpoint="' . e($endpoint) . '"') : '';
    $html  = '<div class="vat-widget" data-vat-widget' . $epAttr . '>';

    $pid = $id ? (' id="' . e($id) . '_primary"') : '';
    $cid = $id ? (' id="' . e($id) . '_confirm"') : '';
    // Primary input + an info (i) button that opens a modal with the VIES company
    // details (name, address, checked date). Hidden until a lookup has details.
    $html .= '<div class="vat-primary-row" style="display:flex; align-items:center; gap:6px;">';
    $html .= '<input type="text" class="vat-primary"' . $pid . ' autocomplete="off" spellcheck="false"'
          . ' placeholder="e.g. DE123456789" value="' . e($value) . '" style="' . e($inputStyle) . '">';
    $html .= '<button type="button" class="vat-info-btn" title="View VAT registration details" aria-label="View VAT registration details"'
          . ' style="display:none; flex:none; width:24px; height:24px; padding:0; border:none; background:none; cursor:pointer; color:#2563eb;">'
          . '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
          . '<circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>'
          . '</button>';
    $html .= '</div>';
    $html .= '<input type="text" class="vat-confirm"' . $cid . ' autocomplete="off" spellcheck="false"'
          . ' placeholder="Re-enter VAT number" value="' . e($value) . '" style="' . e($inputStyle) . ';margin-top:6px;">';

    $idAttr = $id ? (' id="' . e($id) . '"') : '';
    $html .= '<input type="hidden" name="' . e($name) . '"' . $idAttr
          . ($hiddenClass ? (' class="' . e($hiddenClass) . '"') : '')
          . ($dataAttrs ? (' ' . $dataAttrs) : '')
          . ' value="' . e($value) . '">';

    $html .= '<span class="vat-validation-msg" style="display:none;font-size:12px;margin-top:4px;"></span>';
    $html .= '</div>';
    return $html;
}
