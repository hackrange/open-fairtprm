<?php
/**
 * E-signature layout: signature placements, the field designer, signature page and certificate PDFs.
 * Part of ContractSignatureService (a trait so the class stays readable); uses its helpers and constants.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractSignLayout
{
    /** A signer's signature image (PNG), checked against its hash; '' when there is none. */
    public function signatureImage(array $s): string
    {
        if (empty($s['signature_png'])) return '';
        $b = $this->enc()->decryptRaw($s['signature_png']);
        if (!is_string($b) || !hash_equals((string)$s['signature_sha256'], hash('sha256', $b))) throw new RuntimeException('contracts.err_integrity');
        return $b;
    }

    /** The date a signer signed, as written in the document (app time zone). */
    private static function signedDate(array $s): string
    {
        $d = new DateTime((string)$s['signed_at'], new DateTimeZone('UTC'));
        return $d->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('F j, Y');
    }

    /**
     * Stamps for every signed signer's spots: [[...], ...] with 'stamp'
     * (ContractSeal::stamp item), 'signer' (id) and 'kind'; and the ids with
     * spots. Signers whose signature could not be placed get the signature page.
     */
    private function placements(array $req, array $signers): array
    {
        require_once dirname(__DIR__) . '/ContractSignSpots.php';
        $map = json_decode((string)($req['spots_json'] ?? ''), true) ?: [];
        $groups = $map['groups'] ?? [];
        $out = [];
        $with = [];
        foreach ($signers as $sg) {
            $id = (int)$sg['id'];
            $mine = array_values(array_filter($map['spots'] ?? [], fn($sp) => isset($groups[$sp['group']]) && (int)($groups[$sp['group']]['signer_id'] ?? 0) === $id && $sp['kind'] !== 'other'));
            if (!$mine || $sg['signed_at'] === null) continue;
            $png = $this->signatureImage($sg);
            if ($png === '') continue;
            $with[] = $id;
            $f = ['name' => (string)$sg['signed_name'], 'title' => (string)($sg['signed_title'] !== '' ? $sg['signed_title'] : $sg['title']),
                  'company' => (string)$sg['company'], 'email' => (string)$sg['email'], 'date' => self::signedDate($sg)];
            foreach (ContractSignSpots::stampsFor($mine, $png, $f) as $k => $st) {
                $out[] = ['stamp' => $st, 'signer' => $id, 'kind' => str_starts_with($st['label'], 'Signature:') ? 'signature' : 'other'];
            }
        }
        return [$out, $with];
    }

    /**
     * The version as the PDF sent for signature, with its tag spots and page
     * sizes: ['pdf', 'spots', 'sizes']. Made once per version (Word versions
     * need LibreOffice) and kept encrypted, so the designer's pages and the
     * PDF sent are the same bytes.
     */
    private function signCache(array $v): array
    {
        require_once dirname(__DIR__) . '/ContractSignSpots.php';
        $meta = json_decode((string)($v['sign_spots'] ?? ''), true);
        if (is_array($meta) && ($meta['sha256'] ?? '') === $v['sha256'] && isset($meta['sizes'], $meta['pdf_sha256'], $meta['printed']) && !empty($v['sign_pdf'])) {
            $pdf = $this->enc()->decryptRaw($v['sign_pdf']);
            if (is_string($pdf) && hash_equals((string)$meta['pdf_sha256'], hash('sha256', $pdf))) {
                return ['pdf' => $pdf, 'spots' => (array)($meta['spots'] ?? []), 'sizes' => (array)$meta['sizes'], 'printed' => (array)json_decode((string)$this->enc()->decrypt((string)$meta['printed']), true)];
            }
        }
        $seal = new ContractSeal($this->db);
        $pdf = $seal->unite([$this->svc->versionPdf($v)]);
        if ($seal->pageCount($pdf) < 1) throw new RuntimeException('contracts.err_sign_pdf');
        $words = $seal->words($pdf);
        $spots = ContractSignSpots::detect($words);
        $sizes = $seal->pageSizes($pdf);
        // Words that only the PDF or only the Word file has: the sender confirms them (heldBack).
        $printed = $v['mime_type'] === ContractService::PDF ? [] : array_filter(ContractDocx::printedDiff($this->svc->versionBytes($v), array_column($words, 5)));
        $meta = ['sha256' => $v['sha256'], 'pdf_sha256' => hash('sha256', $pdf), 'spots' => $spots, 'sizes' => $sizes,
                 'printed' => $this->enc()->encrypt((string)json_encode($printed, JSON_UNESCAPED_UNICODE))];
        $this->db->update('contract_versions', ['sign_spots' => json_encode($meta, JSON_UNESCAPED_UNICODE), 'sign_pdf' => $this->enc()->encryptRaw($pdf)],
                          'id = :id', [':id' => (int)$v['id']]);
        return ['pdf' => $pdf, 'spots' => $spots, 'sizes' => $sizes, 'printed' => $printed];
    }

    /**
     * What the sender has to look at first: ['extra' | 'missing' | 'art' => phrases], and 'nda' => details that the other
     * side typed and nobody of us confirmed. [] when there is nothing.
     */
    public function toConfirm(array $contract): array
    {
        $v = $contract['signature_version_id'] ? $this->svc->version((int)$contract['id'], (int)$contract['signature_version_id']) : null;
        if (!$v) return [];
        try { $out = $this->signCache($v)['printed']; } catch (Throwable $e) { return []; }
        return $out + array_filter(['nda' => $this->ndaDetails((int)$contract['id'])]);
    }

    /** Stops a sending until the sender confirmed what toConfirm() lists. A signer of ours in the app confirms NDA details alone. */
    private function heldBack(array $cache, int $contractId, array $signers, bool $confirmed): void
    {
        if ($confirmed) return;
        if ($cache['printed']) throw new RuntimeException('contracts.err_sign_printed');
        $byMail = array_filter($signers, fn($s) => $s['party'] === 'ours' && empty($s['user_id']));
        if ($byMail && $this->ndaDetails($contractId)) throw new RuntimeException('contracts.err_sa_nda');
    }

    /** The exact PDF bytes that are sent for signature for this version (for a connector that retries a send). */
    public function signingPdf(array $v): string
    {
        return $this->signCache($v)['pdf'];
    }

    /** The designer fields saved for this version (checked again against its pages). */
    private function layoutFields(array $v, array $sizes): array
    {
        $l = json_decode((string)($v['sign_layout'] ?? ''), true);
        if (!is_array($l) || ($l['sha256'] ?? '') !== $v['sha256']) return [];
        try {
            return ContractSignSpots::layoutFields($l['fields'] ?? [], $sizes, self::MAX_SIGNERS);
        } catch (InvalidArgumentException $e) {
            return [];
        }
    }

    /** The version locked for signature, if legal may design or send it now. */
    private function designable(array $c, int $contractId): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $block = $this->blocker($contract);
        if ($block !== '') throw new RuntimeException($block);
        $v = $this->svc->version($contractId, (int)$contract['signature_version_id']);
        if (!$v) throw new RuntimeException('contracts.err_signature_version');
        return [$contract, $v];
    }

    /**
     * The signature spots in the version locked for signature, for legal to
     * check before sending: group => ['spots', 'pages', 'kinds', 'party',
     * 'index']. Tags in the document and fields placed in the designer.
     */
    public function previewSpots(array $contract): array
    {
        require_once dirname(__DIR__) . '/ContractSignSpots.php';
        $v = $contract['signature_version_id'] ? $this->svc->version((int)$contract['id'], (int)$contract['signature_version_id']) : null;
        if (!$v) return [];
        try {
            $cache = $this->signCache($v);
        } catch (Throwable $e) {
            return [];
        }
        $out = ContractSignSpots::assign(array_merge($cache['spots'], ContractSignSpots::placedSpots($this->layoutFields($v, $cache['sizes']), $cache['sizes'])), []);
        foreach ($out as &$g) unset($g['signer'], $g['auto']);
        return $out;
    }

    /**
     * What the designer needs: page sizes (points), the saved fields, and the
     * tag spots found in the document (shown, not movable). [] when the PDF
     * cannot be made.
     */
    public function designer(array $contract): array
    {
        require_once dirname(__DIR__) . '/ContractSignSpots.php';
        $v = $contract['signature_version_id'] ? $this->svc->version((int)$contract['id'], (int)$contract['signature_version_id']) : null;
        if (!$v) return [];
        try {
            $cache = $this->signCache($v);
        } catch (Throwable $e) {
            return [];
        }
        $tags = [];
        foreach ($cache['spots'] as $sp) {
            if ($sp['kind'] === 'other') continue;
            $tags[] = ['p' => (int)$sp['page'], 'x' => round($sp['x1'], 2), 'y' => round($sp['y1'], 2), 'w' => round($sp['x2'] - $sp['x1'], 2), 'h' => round($sp['y2'] - $sp['y1'], 2), 'k' => $sp['kind']];
        }
        $lines = ContractSignSpots::lines((new ContractSeal($this->db))->words($cache['pdf']), $cache['sizes'], (string)($contract['vendor_name'] ?? '') . ' ' . (string)$contract['counterparty_name']);
        return ['version' => (int)$v['version_no'], 'lines' => $lines, 'pages' => array_map(fn($z) => [round((float)$z[0], 2), round((float)$z[1], 2)], $cache['sizes']),
                'fields' => $this->layoutFields($v, $cache['sizes']), 'tags' => $tags];
    }

    /** The places on the page as they are when sending: saved when they differ from the saved ones. True when saved. */
    public function saveLayoutIfChanged(array $c, int $contractId, string $json): bool
    {
        require_once dirname(__DIR__) . '/ContractSignSpots.php';
        [, $v] = $this->designable($c, $contractId);
        $raw = strlen($json) <= 100000 ? json_decode($json, true, 8) : null;
        $sizes = $this->signCache($v)['sizes'];
        if (ContractSignSpots::layoutFields($raw, $sizes, self::MAX_SIGNERS) == $this->layoutFields($v, $sizes)) return false;
        $this->saveLayout($c, $contractId, $json);
        return true;
    }

    /** Save the designer's fields ($json: the list) for the version locked for signature. Returns the number saved. */
    public function saveLayout(array $c, int $contractId, string $json): int
    {
        require_once dirname(__DIR__) . '/ContractSignSpots.php';
        [, $v] = $this->designable($c, $contractId);
        if (strlen($json) > 100000) throw new InvalidArgumentException('contracts.err_layout');
        try {
            $raw = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('contracts.err_layout');
        }
        $cache = $this->signCache($v);
        $fields = ContractSignSpots::layoutFields($raw, $cache['sizes'], self::MAX_SIGNERS);
        $this->db->update('contract_versions', ['sign_layout' => $fields ? json_encode(['sha256' => $v['sha256'], 'fields' => $fields]) : null],
                          'id = :id', [':id' => (int)$v['id']]);
        $kinds = [];
        foreach ($fields as $f) $kinds[$f['k']] = ($kinds[$f['k']] ?? 0) + 1;
        $this->svc->logEvent($contractId, $c, 'sign_layout_saved', ['version' => (int)$v['version_no'], 'fields' => count($fields), 'kinds' => $kinds,
                             'signers' => array_values(array_unique(array_map(fn($f) => $f['s'], $fields)))]);
        return count($fields);
    }

    /** A page (0-based) of the PDF to be signed, as a PNG, for the designer. */
    public function designerPage(array $c, int $contractId, int $page): string
    {
        [, $v] = $this->designable($c, $contractId);
        $cache = $this->signCache($v);
        if ($page < 0 || $page >= count($cache['sizes'])) throw new InvalidArgumentException('contracts.err_layout');
        $png = (new ContractSeal($this->db))->pageImage($cache['pdf'], $page);
        if ($png === '') throw new RuntimeException('contracts.err_sign_pdf');
        return $png;
    }

    /** Where each signer's signature goes, for the pages: signer id => [pages] (empty = the signature page). */
    public function placementsSummary(array $req): array
    {
        $map = json_decode((string)($req['spots_json'] ?? ''), true) ?: [];
        $out = [];
        foreach ($map['groups'] ?? [] as $g) {
            if (empty($g['signer_id']) || !in_array('signature', $g['kinds'] ?? [], true)) continue;
            $out[(int)$g['signer_id']] = array_values(array_unique(array_merge($out[(int)$g['signer_id']] ?? [], $g['pages'] ?? [])));
        }
        return $out;
    }

    /** "Signatures" page(s) for signers with no signature spot in the document. */
    public function signaturePagePdf(array $req, array $signers): string
    {
        $contract = $this->svc->get((int)$req['contract_id']);
        $h = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8');
        $blocks = '';
        foreach ($signers as $sg) {
            $png = $this->signatureImage($sg);
            $blocks .= '<div class="b"><div class="sig">' . ($png !== '' ? '<img src="data:image/png;base64,' . base64_encode($png) . '">' : '') . '</div>'
                . '<div class="line"></div><table>'
                . '<tr><th>Name</th><td>' . $h($sg['signed_name']) . '</td></tr>'
                . (($sg['signed_title'] ?: $sg['title']) !== '' ? '<tr><th>Title</th><td>' . $h($sg['signed_title'] ?: $sg['title']) . '</td></tr>' : '')
                . ($sg['company'] !== '' ? '<tr><th>Company</th><td>' . $h($sg['company']) . '</td></tr>' : '')
                . '<tr><th>Email</th><td>' . $h($sg['email']) . '</td></tr>'
                . '<tr><th>Date</th><td>' . $h(self::signedDate($sg)) . '</td></tr></table></div>';
        }
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #111; }
            h1 { font-size: 15pt; margin: 0 0 4px; } .sub { color: #555; margin: 0 0 18px; }
            .b { width: 46%; display: inline-block; vertical-align: top; margin: 0 3% 26px 0; page-break-inside: avoid; }
            .sig { height: 70px; } .sig img { max-height: 66px; max-width: 100%; }
            .line { border-top: 1px solid #333; margin: 2px 0 6px; }
            th { text-align: left; color: #555; font-weight: normal; padding: 1px 10px 1px 0; width: 70px; } td { padding: 1px 0; }
        </style></head><body><h1>Signatures</h1><p class="sub">' . $h($contract['title'] ?? '') . '</p>' . $blocks . '</body></html>';
        self::loadDompdf();
        $opt = new \Dompdf\Options();
        $opt->set('isRemoteEnabled', false);
        $opt->set('isPhpEnabled', false);
        $opt->set('isJavascriptEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $d = new \Dompdf\Dompdf($opt);
        $d->loadHtml($html, 'UTF-8');
        $d->setPaper('letter', 'portrait');
        $d->render();
        return (string)$d->output();
    }

    private function recordName(array $req): string
    {
        return mb_substr(preg_replace('/\.pdf$/', '', $this->fileName($req, 'signer record')), 0, 120) . '.txt';
    }

    /** UTF-8 text: per signer, the consent notice and intent statement exactly as recorded. */
    public function signerRecord(array $req, array $signers): string
    {
        $out = "Electronic signature record, request " . (int)$req['id'] . "\n"
             . "Document signed: SHA-256 " . $req['document_sha256'] . "\n";
        foreach ($signers as $s) {
            $out .= "\n==== " . $s['name'] . ' <' . $s['email'] . ">\n"
                  . "Consent (" . ($s['consent_at'] ?? '-') . " UTC, language " . ($s['consent_lang'] ?: '-') . ', SHA-256 ' . ($s['consent_sha256'] ?? '-') . "):\n"
                  . ($s['consent_text'] ?? '') . "\n"
                  . "--\nIntent statement ticked when signing (" . ($s['signed_at'] ?? '-') . " UTC):\n"
                  . ($s['intent_text'] ?? '') . "\n"
                  . "Typed name: " . $s['signed_name'] . "\n";
        }
        return $out;
    }

    /** Certificate of completion (English: it is a legal record and must read the same to everyone). */
    public function certificatePdf(array $req, array $signers, string $completedAt, string $fingerprint, array $placedBy = [], string $executedSha = ''): string
    {
        $contract = $this->svc->get((int)$req['contract_id']);
        $v = $this->svc->version((int)$req['contract_id'], (int)$req['version_id']);
        $from = $this->db->fetchOne("SELECT full_name, email FROM users WHERE id = :u", [':u' => (int)$req['created_by']]);
        $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        $utc = fn($s) => $s ? $h($s) . ' UTC' : '-';
        $company = (string)getAppConfig('company_name', '');
        $events = $this->db->fetchAll(
            "SELECT event, user_name, ip_address, created_at, detail FROM contract_events WHERE contract_id = :c AND id >= COALESCE((
                SELECT MIN(id) FROM contract_events WHERE contract_id = :c2 AND event = 'sign_request_created'
                   AND JSON_EXTRACT(detail, '$.request') = :r), 0) ORDER BY id ASC LIMIT 400",
            [':c' => (int)$req['contract_id'], ':c2' => (int)$req['contract_id'], ':r' => (int)$req['id']]);
        $labels = [
            'sign_request_created' => 'Sent for signature', 'sign_invited' => 'Invitation emailed', 'sign_invite_failed' => 'Invitation email failed',
            'sign_code_sent' => 'One-time code emailed', 'sign_verified' => 'Email verified with one-time code', 'sign_code_wrong' => 'Wrong code entered',
            'sign_consent' => 'Consented to electronic records and signatures', 'sign_viewed' => 'Opened the document', 'signed' => 'Signed',
            'sign_seal_failed' => 'Sealing failed (retried)',
        ];
        $rows = '';
        foreach ($events as $e) {
            $d = json_decode((string)$e['detail'], true) ?: [];
            if ((int)($d['request'] ?? 0) !== (int)$req['id'] || !isset($labels[$e['event']])) continue;
            $rows .= '<tr><td>' . $utc($e['created_at']) . '</td><td>' . $h($labels[$e['event']]) . '</td><td>' . $h($e['user_name']) . '</td><td>' . $h($e['ip_address']) . '</td></tr>';
        }
        $blocks = '';
        foreach ($signers as $s) {
            $blocks .= '<div class="signer"><table class="kv">'
                . '<tr><th>Signer</th><td><b>' . $h($s['name']) . '</b>' . ($s['title'] !== '' ? ', ' . $h($s['title']) : '') . ($s['company'] !== '' ? ', ' . $h($s['company']) : '') . '</td></tr>'
                . '<tr><th>Email</th><td>' . $h($s['email']) . ' (' . ($s['party'] === 'ours' ? 'our side' : 'other party') . ')</td></tr>'
                . '<tr><th>Signature</th><td>' . (($png = $this->signatureImage($s)) !== '' ? '<img class="sigimg" src="data:image/png;base64,' . base64_encode($png) . '"><br>' : '')
                . '<span class="small">' . $h(['typed' => 'Typed name: ', 'drawn' => 'Drawn by the signer; typed name: ', 'uploaded' => 'Image uploaded by the signer; typed name: '][$s['signature_kind'] ?? 'typed'] ?? 'Typed name: ') . '</span>'
                . '<span class="sig">' . $h($s['signed_name']) . '</span>' . ($s['signed_title'] !== '' ? '<br>' . $h($s['signed_title']) : '')
                . '<br><span class="small">' . (!empty($placedBy[(int)$s['id']]) ? 'Placed in the document on page(s) ' . $h(implode(', ', array_unique($placedBy[(int)$s['id']]))) : 'Placed on the signature page after the document')
                . ($s['signature_sha256'] ? '; image SHA-256 <span class="mono">' . $h($s['signature_sha256']) . '</span>' : '') . '</span></td></tr>'
                . '<tr><th>Invited</th><td>' . $utc($s['invited_at']) . '</td></tr>'
                . '<tr><th>Email verified</th><td>' . $utc($s['verified_at']) . ' (one-time code sent to the address above)</td></tr>'
                . '<tr><th>Consent</th><td>' . $utc($s['consent_at']) . ', language ' . $h($s['consent_lang'] ?: '-') . ' (full text in the attached record)<br><span class="mono">text SHA-256 ' . $h($s['consent_sha256']) . '</span></td></tr>'
                . '<tr><th>Opened document</th><td>' . $utc($s['viewed_at']) . '</td></tr>'
                . '<tr><th>Signed</th><td>' . $utc($s['signed_at']) . ' from IP ' . $h($s['sign_ip']) . '</td></tr>'
                . '<tr><th>Signed document</th><td>fingerprint on the signing page and in the intent statement the signer ticked (full statement in the attached record)<br><span class="mono">SHA-256 ' . $h($s['sign_doc_sha256']) . '</span></td></tr>'
                . '<tr><th>Browser</th><td class="small">' . $h($s['sign_user_agent']) . '</td></tr>'
                . '</table></div>';
        }
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #111; }
            h1 { font-size: 17pt; margin: 0 0 4px; } h2 { font-size: 12pt; margin: 16px 0 6px; border-bottom: 1px solid #999; padding-bottom: 2px; }
            .sub { color: #555; margin: 0 0 12px; } table { border-collapse: collapse; width: 100%; }
            .kv th { text-align: left; width: 28%; vertical-align: top; padding: 2px 6px 2px 0; color: #444; font-weight: bold; }
            .kv td { padding: 2px 0; vertical-align: top; } .mono { font-family: "DejaVu Sans Mono", monospace; font-size: 8pt; word-break: break-all; }
            .small { font-size: 7.5pt; color: #555; } .signer { border: 1px solid #ccc; padding: 8px; margin: 0 0 8px; page-break-inside: avoid; }
            .sig { font-family: "DejaVu Serif", serif; font-style: italic; font-size: 12pt; } .sigimg { max-height: 44px; max-width: 220px; }
            .ev th, .ev td { border-bottom: 1px solid #ddd; padding: 3px 4px; text-align: left; font-size: 8pt; vertical-align: top; }
            .note { font-size: 8pt; color: #444; margin-top: 12px; }
        </style></head><body>
            <h1>Certificate of Completion</h1>
            <p class="sub">' . $h($company !== '' ? $company . ' - ' : '') . 'electronic signature record, generated ' . $utc($completedAt) . '</p>
            <h2>Document</h2><table class="kv">
              <tr><th>Contract</th><td>' . $h($contract['title']) . ' (contract ' . (int)$contract['id'] . ', request ' . (int)$req['id'] . ')</td></tr>
              <tr><th>Other party</th><td>' . $h($contract['vendor_name'] ?? '' ?: $contract['counterparty_name'] ?: '-') . '</td></tr>
              <tr><th>Version</th><td>v' . (int)$v['version_no'] . ' ' . $h($v['original_filename']) . '<br><span class="mono">original file SHA-256 ' . $h($v['sha256']) . '</span></td></tr>
              <tr><th>Document signed</th><td>' . (int)$req['document_pages'] . ' page(s), ' . ($executedSha !== '' ? 'in the separate executed agreement' : 'shown before this certificate') . '. The exact file signed is attached to this PDF as &quot;' . $h($this->fileName($req, 'signed')) . '&quot; (see your PDF reader\'s attachments); its SHA-256 is<br><span class="mono">' . $h($req['document_sha256']) . '</span></td></tr>
              ' . ($executedSha !== '' ? '<tr><th>Executed agreement</th><td>' . $h($this->fileName($req, 'executed')) . ', a separate sealed PDF with the signatures in place. This certificate belongs to the file whose SHA-256 is<br><span class="mono">' . $h($executedSha) . '</span></td></tr>' : '') . '
              <tr><th>Sent by</th><td>' . $h($from['full_name'] ?? '-') . ' ' . $h(isset($from['email']) ? '<' . $from['email'] . '>' : '') . ' on ' . $utc($req['created_at']) . '</td></tr>
              <tr><th>Signing order</th><td>' . ($req['signing_order'] === 'sequential' ? 'One after another, in the order below' : 'All at once') . '</td></tr>
              <tr><th>Completed</th><td>' . $utc($completedAt) . '</td></tr>
            </table>
            <h2>Signers</h2>' . $blocks . '
            <h2>History</h2><table class="ev"><tr><th>Time</th><th>Event</th><th>By</th><th>IP</th></tr>' . $rows . '</table>
            <h2>Seal</h2><table class="kv">
              <tr><th>Digital seal</th><td>Applied by ' . $h($company !== '' ? $company : 'this system') . ' after the last signature. Any change to this PDF invalidates it; check it in a PDF reader\'s signature panel.</td></tr>
              <tr><th>Seal certificate</th><td class="mono">SHA-256 ' . $h($fingerprint) . '</td></tr>
              <tr><th>Activity log</th><td>Every step above is also recorded in the contract\'s hash-chained activity log.</td></tr>
            </table>
            <p class="note">Each signer was identified by a one-time code sent to their email address, consented to use electronic records and signatures, opened the document and adopted the signature shown (typed, drawn or uploaded, with their typed name), confirming the document SHA-256 above. This is an electronic signature under the U.S. ESIGN Act and UETA and a simple electronic signature under eIDAS.</p>
        </body></html>';
        self::loadDompdf();
        $opt = new \Dompdf\Options();
        $opt->set('isRemoteEnabled', false);
        $opt->set('isPhpEnabled', false);
        $opt->set('isJavascriptEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $d = new \Dompdf\Dompdf($opt);
        $d->loadHtml($html, 'UTF-8');
        $d->setPaper('letter', 'portrait');
        $d->render();
        return (string)$d->output();
    }
}
