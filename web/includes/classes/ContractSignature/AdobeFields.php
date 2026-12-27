<?php
// ContractAdobeSignService: the fields placed on the contract, sent to Acrobat Sign. An agreement with fields is made
// as a draft first; putting its fields on it is what sends it out.

trait ContractAdobeSignFields
{
    /** Draft documents are prepared by Acrobat Sign first: how often and how long (seconds) to ask in one request. */
    private const FIELD_TRIES = 8;

    /** Fields for all signers, with 'signer' (position) still in place of the assignee; [] when none were placed. */
    private static function fieldList(array $pk): array
    {
        $type = ['signature' => 'SIGNATURE', 'initials' => 'SIGNER_INITIALS', 'date' => 'SIGNATURE_DATE', 'name' => 'SIGNER_NAME',
                 'title' => 'SIGNER_TITLE', 'company' => 'SIGNER_COMPANY', 'email' => 'SIGNER_EMAIL'];
        $out = []; $signs = [];
        $add = function (int $n, string $kind, int $page, float $x, float $top, float $w, float $h) use (&$out, $type) {
            $out[] = ['signer' => $n, 'name' => $kind . '_' . $n . '_' . (count($out) + 1), 'contentType' => $type[$kind],
                      'inputType' => in_array($kind, ['signature', 'initials'], true) ? 'SIGNATURE' : 'TEXT_FIELD', 'required' => true, 'visible' => true,
                      'locations' => [['pageNumber' => $page, 'left' => round($x, 1), 'top' => round($top, 1), 'width' => round($w, 1), 'height' => round($h, 1)]]];
        };
        foreach ($pk['fields'] as $n => $spots) {
            foreach ($spots as $s) {
                // Acrobat Sign reads its own tags in the document itself.
                $own = str_contains((string)$s['token'], '_es_');
                if ($s['kind'] === 'signature') $signs[$n] = true;
                if ($own || !isset($type[$s['kind']])) continue;
                $w = $s['x2'] - $s['x1']; $h = $s['y2'] - $s['y1']; $y = $s['y1'];
                if (empty($s['placed'])) { // a tag: small text on the line the signature stands on
                    $w = max($w, 120.0);
                    if ($s['kind'] === 'signature') { $y = max(0.0, $s['y2'] - 30.0); $h = 30.0; }
                }
                // Heights are counted from the foot of the page.
                $add((int)$n, $s['kind'], (int)$s['page'] + 1, (float)$s['x1'], (float)$s['ph'] - $y, (float)$w, (float)$h);
            }
        }
        if (!$out) return [];
        // A signer with no signature field: at the foot of the last page, as with DocuSign.
        foreach (array_keys($pk['signers']) as $i) {
            if (!isset($signs[$i + 1])) $add($i + 1, 'signature', (int)$pk['pages'], 72.0 + ($i % 2) * 260, 120.0 + 60 * intdiv($i, 2), 180.0, 36.0);
        }
        return $out;
    }

    /**
     * Put the fields on the draft, which sends it. A draft that is not ready yet is left for the next attempt; one
     * whose fields are refused is withdrawn, so nothing goes out with the signatures in the wrong place.
     */
    private function placeFields(string $agreementId, array $fields, array $signers): void
    {
        $set = [];
        foreach ((array)($this->as()->members($agreementId)['participantSets'] ?? []) as $ps) {
            foreach ((array)($ps['memberInfos'] ?? []) as $mi) $set[strtolower((string)($mi['email'] ?? ''))] = (string)($ps['id'] ?? '');
        }
        foreach ($fields as &$f) {
            $f['assignee'] = $set[strtolower((string)($signers[$f['signer'] - 1]['email'] ?? ''))] ?? '';
            unset($f['signer']);
        }
        unset($f);
        try {
            if (in_array('', array_column($fields, 'assignee'), true)) throw new AdobeSignException('contracts.as_err_request', 'participants', 400);
            for ($i = 1; ; $i++) {
                try {
                    $this->as()->setFields($agreementId, $fields);
                    return;
                } catch (AdobeSignException $e) {
                    if (!str_contains($e->detail, 'DOCUMENT_NOT_AVAILABLE')) throw $e;
                    if ($i >= self::FIELD_TRIES) throw new AdobeSignException('contracts.as_err_server', 'DOCUMENT_NOT_AVAILABLE', 503);
                    if ($this->client === null || get_class($this->client) === AdobeSignClient::class) sleep(2);
                }
            }
        } catch (AdobeSignException $e) {
            if ($e->status >= 400 && $e->status < 500 && $e->status !== 429) {
                try { $this->as()->cancel($agreementId, 'The signature fields could not be placed.'); } catch (AdobeSignException $x) { /* a draft: nobody was asked */ }
            }
            throw $e;
        }
    }

    /** An agreement found at Acrobat Sign for a row still 'creating': finish it when it is a draft without its fields. */
    private function finishDraft(array $r, string $agreementId): void
    {
        $body = json_decode((string)$this->enc()->decrypt((string)$r['request_body']), true);
        if (empty($body['clm_fields']) || !in_array(strtoupper((string)($this->as()->agreement($agreementId)['status'] ?? '')), ['AUTHORING', 'DRAFT'], true)) return;
        $this->placeFields($agreementId, $body['clm_fields'], $this->hydrate($r)['signers']);
    }
}
