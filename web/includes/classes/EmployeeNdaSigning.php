<?php
/**
 * EmployeeNdaSigning - the PDF an employee reads and signs, and the signed copy. A trait of EmployeeNdas.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The PDF offered for reading is kept and is the one that is signed. Signing puts the typed name into the document,
 * adds a certificate page, seals the file and stores it encrypted, all in one step: there is no half signed state.
 */
trait EmployeeNdaSigning
{
    /** The document as a PDF: made once for each text. */
    public function pdf(array $r): string
    {
        $this->working($r);
        return $this->readingPdf($r);
    }

    private function readingPdf(array $r): string
    {
        if ($r['preview_pdf'] !== null) {
            $b = $this->enc()->decryptRaw($r['preview_pdf']);
            if (is_string($b) && str_starts_with($b, '%PDF-')) return $b;
        }
        $pdf = (new ContractSeal($this->db))->unite([ContractOffice::pdf($this->text($r))]);
        $st = $this->db->query("UPDATE employee_ndas SET preview_pdf = :p WHERE id = :i AND generation = :g AND preview_pdf IS NULL", [':p' => $this->enc()->encryptRaw($pdf), ':i' => (int)$r['id'], ':g' => (int)$r['generation']]);
        if ($st->rowCount() === 1) return $pdf;
        // Made by another tab a moment ago: that one counts.
        $x = $this->db->fetchOne("SELECT preview_pdf FROM employee_ndas WHERE id = :i AND generation = :g", [':i' => (int)$r['id'], ':g' => (int)$r['generation']]);
        $b = $x && $x['preview_pdf'] !== null ? $this->enc()->decryptRaw($x['preview_pdf']) : null;
        if (!is_string($b)) throw new RuntimeException('nda.err_stale');
        return $b;
    }

    /** Spots for the employee's signature, name and date in this PDF. */
    private static function spots(array $words): array
    {
        $spots = ContractSignSpots::detect($words);
        $g = ContractSignSpots::assign($spots, [['party' => 'theirs']]);
        return array_values(array_filter($spots, fn($s) => $s['kind'] !== 'other' && ($g[$s['group']]['signer'] ?? null) === 1));
    }

    /**
     * They sign the text they read ($generation, $digest). The typed name has to be the name in the agreement: nobody
     * signs for someone else here.
     */
    public function sign(array $r, int $generation, string $digest, string $typed, bool $consent, bool $intent): void
    {
        $this->working($r);
        if ($r['state'] !== 'preview' || $generation !== (int)$r['generation'] || !hash_equals((string)$r['preview_digest'], $digest)) throw new RuntimeException('nda.err_stale');
        $t = $this->tpl->get((int)$r['template_id']);
        if (!EmployeeNdaTemplates::covers($t, $r['work_state'])) throw new RuntimeException('employee-nda.err_state');
        if (!$r['custom'] && ($r['fields']['effective_date'] ?? '') !== date('F j, Y')) {
            // Read yesterday, signed today: the date in the text would be before the agreement.
            $this->makePreview($r, array_diff_key($r['fields'], ['effective_date' => 1]), $r['work_state'], $t, null, 'new_day');
            throw new RuntimeException('employee-nda.err_new_day');
        }
        if (!$consent) throw new InvalidArgumentException('contract-sign.err_consent');
        if (!$intent) throw new InvalidArgumentException('contract-sign.err_intent');
        $name = (string)$r['fields']['employee_name'];
        $same = fn(string $s): string => mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', Normalizer::normalize(mb_scrub($s, 'UTF-8'), Normalizer::FORM_C) ?: '')));
        if ($same($typed) !== $same($name)) throw new InvalidArgumentException('employee-nda.err_typed');
        $at = self::now();
        $rec = ['name' => $name, 'email' => $r['email'], 'verified_at' => $r['verified_at'], 'verified_by' => $r['verified_by'], 'signed_at' => $at, 'ip' => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                'browser' => mb_substr(self::clean((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 255), 0, 255), 'language' => (string)currentLanguage(),
                'consent' => ContractSignatureService::consentText(), 'statement' => t('employee-nda.intent')];
        $pdf = $this->sealed($r, $t, $rec);
        // The text must still be allowed at this very moment: a withdrawal a second ago counts.
        $this->move($r, ['preview'], 'signed', ['signed_at' => $at, 'signed_pdf' => $this->enc()->encryptRaw($pdf), 'signed_sha256' => hash('sha256', $pdf), 'open_key' => null, 'expires_at' => self::now(self::COPY_DAYS * 86400)], null, 'signed',
                    ['digest' => $digest, 'signed_sha256' => hash('sha256', $pdf), 'consent_sha256' => hash('sha256', $rec['consent'])],
                    " AND EXISTS (SELECT 1 FROM employee_nda_templates t WHERE t.id = template_id AND t.status IN ('published', 'retired'))");
        $this->db->query("DELETE FROM employee_nda_drafts WHERE nda_id = :i", [':i' => (int)$r['id']]);
        $this->mail('employee_nda_person', ['recipient_name' => $name, 'activity' => 'You signed the agreement', 'employer' => $t['employer'], 'text' => 'Open the link in your invitation to download your copy.', 'expires_at' => '', 'portal_url' => ''], $r['email']);
        $this->tellHr($r, 'An employee signed the agreement.');
    }

    private function sealed(array $r, array $t, array $rec): string
    {
        $seal = new ContractSeal($this->db);
        $doc = $this->readingPdf($r);
        $spots = self::spots($seal->words($doc));
        $f = ['name' => $rec['name'], 'title' => (string)($r['fields']['job_title'] ?? ''), 'company' => '', 'email' => $rec['email'], 'date' => date('F j, Y', strtotime($rec['signed_at'] . ' UTC'))];
        $stamps = ContractSignSpots::stampsFor($spots, ContractSignSpots::typedPng($rec['name']), $f);
        $pdf = $seal->unite([$doc, $this->certificate($r, $t, $rec, hash('sha256', $doc))]);
        [$pdf, $placed] = $seal->stamp($pdf, $stamps);
        // A signed copy without the signature in it is none.
        if (!array_filter($placed, fn($i) => str_starts_with((string)$stamps[$i]['label'], 'Signature:'))) throw new RuntimeException('contracts.err_sign_pdf');
        $pdf = $seal->attach($pdf, 'agreement-as-read.pdf', $doc, 'The document as read before signing');
        return $seal->seal($pdf, 'Signed: ' . $t['name'], trim((string)getAppConfig('company_name', '')) ?: 'FairTPRM')['pdf'];
    }

    /** English: it is a record and reads the same to everyone. */
    private function certificate(array $r, array $t, array $rec, string $sha): string
    {
        $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        $rows = '';
        foreach (['Agreement' => $t['name'] . ', revision ' . (int)$t['revision'] . ($r['custom'] ? ', with changes approved by Employment Legal' : ''), 'Employer' => $t['employer'], 'Employee' => $rec['name'], 'Email' => $rec['email'],
                  'Identity' => ($rec['verified_by'] === 'sso' ? 'single sign-on of the employer' : 'one-time code sent to the email address') . ', ' . $rec['verified_at'] . ' UTC',
                  'Signed' => $rec['signed_at'] . ' UTC', 'IP address' => $rec['ip'], 'Browser' => $rec['browser'], 'Language' => $rec['language'], 'Document read (SHA-256)' => $sha,
                  'Notice shown before signing' => $rec['consent'], 'Statement confirmed' => $rec['statement'], 'Typed name' => $rec['name']] as $k => $v) $rows .= '<tr><th>' . $h($k) . '</th><td>' . nl2br($h($v)) . '</td></tr>';
        $log = '';
        foreach ($this->events((int)$r['id'])['events'] as $e) $log .= '<tr><td>' . $h($e['created_at']) . ' UTC</td><td>' . $h($e['event']) . '</td><td>' . ($e['user_id'] === null ? 'employee' : $h($e['actor'])) . '</td></tr>';
        if (!class_exists(\Dompdf\Options::class)) require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
        $o = new \Dompdf\Options();
        $o->set('isRemoteEnabled', false);
        $o->set('isPhpEnabled', false);
        $o->set('isJavascriptEnabled', false);
        $o->set('defaultFont', 'DejaVu Sans');
        $d = new \Dompdf\Dompdf($o);
        $d->loadHtml('<!DOCTYPE html><html><head><meta charset="utf-8"><style>body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #111; } h1 { font-size: 16pt; } h2 { font-size: 11pt; }
            table { width: 100%; border-collapse: collapse; } th, td { text-align: left; vertical-align: top; padding: 3px 6px 3px 0; border-bottom: 1px solid #ddd; word-wrap: break-word; } th { width: 28%; color: #444; }</style></head><body>
            <h1>Certificate of Completion</h1><table>' . $rows . '</table><h2>History</h2><table>' . $log . '</table></body></html>', 'UTF-8');
        $d->setPaper('letter', 'portrait');
        $d->render();
        return (string)$d->output();
    }

    /** The signed copy: for the employee in a browser that proved who it is ... */
    public function ownCopy(array $r): string
    {
        if ($this->state($r) !== 'signed') throw new RuntimeException('contract-portal.err_closed');
        if (!$this->isVerified($r)) throw new RuntimeException('contract-portal.err_verify');
        $this->log((int)$r['id'], null, 'copy', []);
        return $this->signedPdf($r);
    }

    /** ... and for HR and Employment Legal. */
    public function copyFor(?array $c, int $id): string
    {
        $r = $this->open($c, $id);
        if ($r['state'] !== 'signed') throw new RuntimeException('contracts.nda_err_state');
        $this->log($id, $c, 'copy', []);
        return $this->signedPdf($r);
    }

    private function signedPdf(array $r): string
    {
        $b = $this->enc()->decryptRaw((string)$r['signed_pdf']);
        if (!is_string($b) || !hash_equals((string)$r['signed_sha256'], hash('sha256', $b))) throw new RuntimeException('contracts.err_integrity');
        return $b;
    }
}
