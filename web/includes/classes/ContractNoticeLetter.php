<?php
/**
 * Notice letters: the formal non-renewal or termination letter Legal drafts for the other party.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A letter is plain text Legal can edit, printed as a PDF. It goes out one of three ways:
 *   1. Legal emails it from the app: the notice is recorded at once, with the PDF as proof.
 *   2. Legal downloads the PDF, sends it by hand, then records when and how it went.
 *   3. Legal hands it to a procurement user with a proposed email text; that user sends it from their own
 *      mailbox and records recipient, date, time and method. That creates the notice.
 * Recording the notice and closing the letter is ContractNoticeService's job (completeLetter, completeEmailed).
 *
 * Access: only the legal side drafts, edits, emails, hands off, recalls and cancels. Anyone who can open the
 * contract sees letters once they are handed off or sent, never drafts. Text is stored encrypted.
 */
class ContractNoticeLetter
{
    const BODY_MAX = 20000;
    const EMAIL_TEXT_MAX = 5000;
    const MAX_OPEN = 5;      // letters in progress per contract
    const MAX_TOTAL = 100;   // letters ever, per contract
    const STUCK_MINUTES = 10;

    private Database $db;
    private ContractService $svc;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->svc = $svc ?? new ContractService($this->db);
    }

    private function enc(): Encryption
    {
        return $this->enc ??= new Encryption();
    }

    /** One line of text: control characters and line breaks removed. */
    private static function line(string $s, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', mb_scrub($s, 'UTF-8')) ?? '') ?? ''), 0, $max);
    }

    /** Several lines of text: line breaks kept, other control characters removed. Too long is refused, not cut. */
    private static function text(string $s, int $max): string
    {
        $s = str_replace(["\r\n", "\r"], "\n", mb_scrub($s, 'UTF-8'));
        $s = trim(preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', $s) ?? '');
        if (mb_strlen($s) > $max) throw new InvalidArgumentException('contracts.err_nl_too_long');
        return $s;
    }

    private function guardLegal(array $c, int $contractId): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->svc->get($contractId);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        if (!in_array($k['status'], ContractService::CLOSED, true)) throw new InvalidArgumentException('contracts.err_nt_status');
        return $k;
    }

    private function row(int $contractId, int $letterId, bool $lock = false): array
    {
        $l = $this->db->fetchOne("SELECT * FROM contract_notice_letters WHERE id = :id AND contract_id = :c" . ($lock ? ' FOR UPDATE' : ''),
                                 [':id' => $letterId, ':c' => $contractId]);
        if (!$l) throw new InvalidArgumentException('contracts.err_not_found');
        return $l;
    }

    private function plain(?string $stored): string
    {
        if ($stored === null || $stored === '') return '';
        $v = $this->enc()->decrypt($stored);
        return is_string($v) ? $v : '';
    }

    /** The starting subject, letter and cover email for a kind of notice, in the user's language. */
    public function template(array $k, string $kind, string $recipient, string $signer): array
    {
        $company = trim((string)getAppConfig('company_name', '')) ?: t('contracts.nl_company_fallback');
        $party = $recipient !== '' ? $recipient : (string)($k['counterparty_name'] ?: t('contracts.nl_party_fallback'));
        $title = (string)$k['title'];
        $ends = (string)($k['expiration_date'] ?: t('contracts.nl_date_fallback'));
        return ['subject' => t('contracts.nl_tpl_subject_' . $kind, $title),
                'body' => t('contracts.nl_tpl_body_' . $kind, $party, $title, $ends, $company),
                'email_text' => t('contracts.nl_tpl_email', $party, $title, $company, $signer)];
    }

    /** Create ($letterId 0) or edit a draft. Blank subject or letter text falls back to the template. */
    public function save(array $c, int $contractId, int $letterId, array $in): int
    {
        $k = $this->guardLegal($c, $contractId);
        $kind = (string)($in['kind'] ?? '');
        if (!in_array($kind, ContractNoticeService::KINDS, true)) throw new InvalidArgumentException('contracts.err_generic');
        $name = self::line((string)($in['recipient_name'] ?? ''), 200);
        if ($name === '') throw new InvalidArgumentException('contracts.err_nl_recipient');
        $email = trim((string)($in['recipient_email'] ?? ''));
        if ($email !== '' && (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL))) throw new InvalidArgumentException('contracts.err_nl_email_bad');
        $signer = self::line((string)($in['signer_name'] ?? ''), 200) ?: self::line((string)($c['name'] ?? ''), 200);
        $tpl = $this->template($k, $kind, $name, $signer);
        $body = self::text((string)($in['body'] ?? ''), self::BODY_MAX);
        $date = (string)($in['letter_date'] ?? '');
        $dt = DateTime::createFromFormat('!Y-m-d', $date);
        if ($date !== '' && (!$dt || $dt->format('Y-m-d') !== $date)) throw new InvalidArgumentException('contracts.err_date');
        $row = ['kind' => $kind, 'recipient_name' => $name, 'recipient_email' => $email === '' ? null : $email,
                'recipient_address' => self::text((string)($in['recipient_address'] ?? ''), 500) ?: null,
                'subject' => self::line((string)($in['subject'] ?? ''), 200) ?: self::line($tpl['subject'], 200),
                'body' => $this->enc()->encrypt($body !== '' ? $body : $tpl['body']), 'letter_date' => $date !== '' ? $date : date('Y-m-d'),
                'signer_name' => $signer, 'signer_title' => self::line((string)($in['signer_title'] ?? ''), 200) ?: null,
                'updated_at' => gmdate('Y-m-d H:i:s'), 'updated_by' => ((int)$c['uid']) ?: null];
        $this->db->beginTransaction();
        try {
            if ($letterId === 0) {
                // Lock the contract row so two requests cannot both pass the limits.
                $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
                $n = $this->db->fetchOne("SELECT COUNT(*) AS total, COALESCE(SUM(status IN ('draft', 'handed_off', 'sending')), 0) AS open
                                            FROM contract_notice_letters WHERE contract_id = :c", [':c' => $contractId]);
                if ((int)$n['open'] >= self::MAX_OPEN || (int)$n['total'] >= self::MAX_TOTAL) throw new InvalidArgumentException('contracts.err_nl_too_many');
                $letterId = (int)$this->db->insert('contract_notice_letters', $row + ['contract_id' => $contractId, 'status' => 'draft',
                    'email_text' => $this->enc()->encrypt($tpl['email_text']), 'created_by' => ((int)$c['uid']) ?: null]);
                $this->svc->logEvent($contractId, $c, 'notice_letter_drafted', ['letter' => $letterId, 'kind' => $kind]);
            } else {
                if ($this->row($contractId, $letterId, true)['status'] !== 'draft') throw new InvalidArgumentException('contracts.err_nl_state');
                $this->db->update('contract_notice_letters', $row, 'id = :id', [':id' => $letterId]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        return $letterId;
    }

    /** Letters this user may see, newest first, with the text decrypted. Drafts and cancelled ones are legal only. */
    public function forContract(array $c, int $contractId): array
    {
        if (!ContractService::enabled() || !ContractService::canView($c)) return [];
        $legal = ContractService::isLegalSide($c);
        $rows = $this->db->fetchAll("SELECT l.*, hu.full_name AS handoff_name, bu.full_name AS handoff_by_name, cu.full_name AS created_name
                                       FROM contract_notice_letters l
                                       LEFT JOIN users hu ON hu.id = l.handoff_to LEFT JOIN users bu ON bu.id = l.handoff_by LEFT JOIN users cu ON cu.id = l.created_by
                                      WHERE l.contract_id = :c ORDER BY l.id DESC", [':c' => $contractId]);
        $out = [];
        foreach ($rows as $r) {
            if (!$legal && !in_array($r['status'], ['handed_off', 'sent'], true)) continue;
            $r['body'] = $this->plain($r['body']);
            $r['email_text'] = $this->plain($r['email_text']);
            $r['mine'] = $r['status'] === 'handed_off' && (int)$c['uid'] > 0 && (int)$r['handoff_to'] === (int)$c['uid'];
            $r['stuck'] = $r['status'] === 'sending' && strtotime((string)$r['updated_at'] . ' UTC') < time() - self::STUCK_MINUTES * 60;
            $out[] = $r;
        }
        return $out;
    }

    /** True when the app can send email, so "Email it from here" can be offered. */
    public function mailOn(): bool
    {
        try {
            return (bool)(new EmailService($this->db, $this->enc()))->isEnabled();
        } catch (Throwable $e) {
            return false;
        }
    }

    /** Active procurement users a letter can be handed to. */
    public function handoffCandidates(): array
    {
        return $this->svc->groupMembers('procurement');
    }

    /** Name of the procurement owner when they can take the letter, else ''. */
    public function handoffSuggestion(array $k): string
    {
        foreach ($this->handoffCandidates() as $u) if ((int)$u['id'] === (int)($k['procurement_owner_id'] ?? 0)) return (string)($u['full_name'] ?: $u['username']);
        return '';
    }

    /** The letter as a PDF. Legal side any time; other viewers once it is handed off or sent. Logged, except draft previews. */
    public function pdf(array $c, int $contractId, int $letterId): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::canView($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->svc->get($contractId);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        $l = $this->row($contractId, $letterId);
        if (!ContractService::isLegalSide($c) && !in_array($l['status'], ['handed_off', 'sent'], true)) throw new InvalidArgumentException('contracts.err_not_found');
        $bytes = $this->render($l);
        if ($l['status'] !== 'draft') $this->svc->logEvent($contractId, $c, 'notice_letter_downloaded', ['letter' => $letterId, 'sha256' => hash('sha256', $bytes)]);
        return ['name' => self::fileName($l), 'mime' => 'application/pdf', 'bytes' => $bytes];
    }

    private static function fileName(array $l): string
    {
        return 'notice-' . str_replace('_', '-', (string)$l['kind']) . '-' . (string)$l['letter_date'] . '.pdf';
    }

    /** Plain text only: every value is escaped, and the renderer may not fetch, script or run PHP. */
    private function render(array $l): string
    {
        $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        $company = trim((string)getAppConfig('company_name', ''));
        $when = DateTime::createFromFormat('!Y-m-d', (string)$l['letter_date']);
        $paras = '';
        foreach (preg_split('/\n{2,}/', $this->plain($l['body'])) as $p) $paras .= '<p>' . nl2br($h($p)) . '</p>';
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            @page { margin: 72px 72px; } body { font-family: "DejaVu Serif", serif; font-size: 11pt; color: #111; line-height: 1.45; }
            .co { font-size: 14pt; font-weight: bold; margin: 0 0 28px; } .to { margin: 18px 0 22px; } .re { font-weight: bold; margin: 0 0 16px; }
            p { margin: 0 0 12px; } .sig { margin-top: 44px; page-break-inside: avoid; }
        </style></head><body>'
            . ($company !== '' ? '<div class="co">' . $h($company) . '</div>' : '')
            . '<div>' . $h($when ? $when->format('F j, Y') : $l['letter_date']) . '</div>'
            . '<div class="to">' . $h($l['recipient_name']) . ($l['recipient_address'] ? '<br>' . nl2br($h($l['recipient_address'])) : '')
            . ($l['recipient_email'] ? '<br>' . $h($l['recipient_email']) : '') . '</div>'
            . '<div class="re">' . $h($l['subject']) . '</div>' . $paras
            . '<div class="sig">' . $h($l['signer_name']) . ($l['signer_title'] ? '<br>' . $h($l['signer_title']) : '') . ($company !== '' ? '<br>' . $h($company) : '') . '</div>'
            . '</body></html>';
        if (!class_exists(\Dompdf\Options::class)) require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
        $opt = new \Dompdf\Options();
        $opt->set('isRemoteEnabled', false);
        $opt->set('isPhpEnabled', false);
        $opt->set('isJavascriptEnabled', false);
        $opt->set('defaultFont', 'DejaVu Serif');
        $d = new \Dompdf\Dompdf($opt);
        $d->loadHtml($html, 'UTF-8');
        $d->setPaper('letter', 'portrait');
        $d->render();
        return (string)$d->output();
    }

    /**
     * Email the letter to its recipient and record the notice with the PDF as proof. The draft is claimed first,
     * so two clicks send one email; a failed send puts the draft back.
     */
    public function email(array $c, int $contractId, int $letterId): int
    {
        $k = $this->guardLegal($c, $contractId);
        $l = $this->row($contractId, $letterId);
        if ($l['status'] !== 'draft') throw new InvalidArgumentException('contracts.err_nl_state');
        if (!$l['recipient_email']) throw new InvalidArgumentException('contracts.err_nl_no_email');
        $mail = new EmailService($this->db, $this->enc());
        if (!$mail->isEnabled()) throw new InvalidArgumentException('contracts.err_nl_email_off');
        $st = $this->db->query("UPDATE contract_notice_letters SET status = 'sending', updated_at = UTC_TIMESTAMP(), updated_by = :u
                                 WHERE id = :id AND contract_id = :c AND status = 'draft'", [':u' => ((int)$c['uid']) ?: null, ':id' => $letterId, ':c' => $contractId]);
        if ($st->rowCount() !== 1) throw new InvalidArgumentException('contracts.err_nl_state');
        try {
            // Read again now that the claim stops edits, so what is sent is exactly what stays stored.
            $l = $this->row($contractId, $letterId);
            if (!$l['recipient_email']) throw new RuntimeException('no recipient email');
            $pdf = $this->render($l);
            $me = $this->db->fetchOne("SELECT email, full_name FROM users WHERE id = :id AND is_active = 1", [':id' => (int)$c['uid']]) ?: [];
            $r = $mail->sendContractNoticeLetter((string)$l['recipient_email'], (string)$l['recipient_name'], (string)$l['subject'], $this->plain($l['email_text']),
                                                 $pdf, self::fileName($l), (string)($me['email'] ?? ''), (string)($me['full_name'] ?? ''));
            if (empty($r['success'])) throw new RuntimeException((string)($r['error'] ?? 'send failed'));
        } catch (Throwable $e) {
            error_log('Notice letter ' . $letterId . ' not sent: ' . $e->getMessage());
            $this->db->query("UPDATE contract_notice_letters SET status = 'draft' WHERE id = :id AND status = 'sending'", [':id' => $letterId]);
            throw new RuntimeException('contracts.err_nl_send_failed');
        }
        // The email is out. If recording fails, the letter stays "sending" and Legal records it by hand.
        $this->svc->logEvent($contractId, $c, 'notice_letter_emailed', ['letter' => $letterId, 'to' => (string)$l['recipient_email'], 'sha256' => hash('sha256', $pdf)]);
        try {
            return (new ContractNoticeService($this->db, $this->svc))->completeEmailed($c, $contractId, $letterId,
                ['sent_on' => date('Y-m-d'), 'sent_time' => date('H:i'), 'method' => 'email',
                 'sent_to' => $l['recipient_name'] . ' <' . $l['recipient_email'] . '>'], $pdf, self::fileName($l));
        } catch (Throwable $e) {
            error_log('Notice letter ' . $letterId . ' sent but not recorded: ' . $e->getMessage());
            throw new RuntimeException('contracts.err_nl_record_failed');
        }
    }

    /** Hand a draft to a procurement user, with the email text Legal proposes. Tells them by email when it can. */
    public function handOff(array $c, int $contractId, int $letterId, int $userId, string $emailText): void
    {
        $k = $this->guardLegal($c, $contractId);
        $text = self::text($emailText, self::EMAIL_TEXT_MAX);
        $to = null;
        foreach ($this->handoffCandidates() as $u) if ((int)$u['id'] === $userId) $to = $u;
        if (!$to) throw new InvalidArgumentException('contracts.err_nl_handoff_user');
        $this->db->beginTransaction();
        try {
            $l = $this->row($contractId, $letterId, true);
            if ($l['status'] !== 'draft') throw new InvalidArgumentException('contracts.err_nl_state');
            $set = ['status' => 'handed_off', 'handoff_to' => $userId, 'handoff_by' => ((int)$c['uid']) ?: null, 'handoff_at' => gmdate('Y-m-d H:i:s'),
                    'updated_at' => gmdate('Y-m-d H:i:s'), 'updated_by' => ((int)$c['uid']) ?: null];
            if ($text !== '') $set['email_text'] = $this->enc()->encrypt($text);
            $this->db->update('contract_notice_letters', $set, 'id = :id', [':id' => $letterId]);
            // Whoever sends the letter for a restricted contract must be able to open it.
            if (!empty($k['restricted'])) (new ContractAccessService($this->db, $this->svc))->ensureListed($contractId, $userId, 'Handed a notice letter to send', (int)$c['uid']);
            $this->svc->logEvent($contractId, $c, 'notice_letter_handed', ['letter' => $letterId, 'kind' => $l['kind'], 'user_id' => $userId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_notice_letter_handed', 'contracts', $contractId, ['new' => ['letter' => $letterId, 'user_id' => $userId]]);
        $this->tell($k, $l, $userId, (string)($c['name'] ?? ''));
    }

    /** Best effort: the hand-off stands even when the email cannot be sent. */
    private function tell(array $k, array $l, int $userId, string $from): void
    {
        try {
            $u = $this->db->fetchOne("SELECT email FROM users WHERE id = :id AND is_active = 1", [':id' => $userId]);
            $mail = new EmailService($this->db, $this->enc());
            if (!$u || !$u['email'] || !$mail->isEnabled()) return;
            $mail->sendContractEmail('contract_renewal_alert', [
                'headline' => 'Notice to send', 'contract_title' => (string)$k['title'],
                'what' => ($from !== '' ? $from : 'Legal') . ' handed you a notice letter to send to ' . $l['recipient_name']
                          . '. Open the contract, download the letter, send it from your own mailbox, then record when and how it was sent.',
                'party' => (string)($k['counterparty_name'] ?? ''), 'renewal' => '-', 'notice_deadline' => (string)($k['notice_deadline'] ?: '-'),
                'expiration' => (string)($k['expiration_date'] ?: '-'), 'decision' => $k['renewal_decision'] ? ucfirst((string)$k['renewal_decision']) : 'Not decided',
                'value' => '-', 'contract_url' => baseUrl('legal-contract.php?id=' . (int)$k['id'] . '#letters'),
            ], (string)$u['email']);
        } catch (Throwable $e) {
            error_log('Notice letter hand-off email: ' . $e->getMessage());
        }
    }

    /** Take a handed-off letter back to draft, or free one left "sending" by a request that died. */
    public function recall(array $c, int $contractId, int $letterId): void
    {
        $this->guardLegal($c, $contractId);
        $this->move($c, $contractId, $letterId, 'draft', 'notice_letter_recalled');
    }

    /** Cancel a letter that will not be sent. The row stays. */
    public function cancel(array $c, int $contractId, int $letterId): void
    {
        $this->guardLegal($c, $contractId);
        $this->move($c, $contractId, $letterId, 'cancelled', 'notice_letter_cancelled');
    }

    private function move(array $c, int $contractId, int $letterId, string $to, string $event): void
    {
        $this->db->beginTransaction();
        try {
            $l = $this->row($contractId, $letterId, true);
            $stuck = $l['status'] === 'sending' && strtotime((string)$l['updated_at'] . ' UTC') < time() - self::STUCK_MINUTES * 60;
            $from = $to === 'draft' ? ['handed_off'] : ['draft', 'handed_off'];
            if (!in_array($l['status'], $from, true) && !($to === 'draft' && $stuck)) throw new InvalidArgumentException('contracts.err_nl_state');
            $this->db->update('contract_notice_letters', ['status' => $to, 'handoff_to' => null, 'handoff_by' => null, 'handoff_at' => null,
                              'updated_at' => gmdate('Y-m-d H:i:s'), 'updated_by' => ((int)$c['uid']) ?: null], 'id = :id', [':id' => $letterId]);
            $this->svc->logEvent($contractId, $c, $event, ['letter' => $letterId, 'kind' => $l['kind']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
