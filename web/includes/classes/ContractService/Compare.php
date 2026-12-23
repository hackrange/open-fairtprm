<?php
// ContractService: Comparing versions, redlines, version PDFs, finality checks and delegations. A trait of
// ContractService: methods only; its constants and properties stay on the class.

trait ContractServiceCompare
{
    /** Split Word text into body and the header/footer/note parts after it. */
    private static function splitParts(array $t): array
    {
        $cut = false;
        foreach (self::PART_MARKERS as $m) {
            $k = array_search($m, $t, true);
            if ($k !== false && ($cut === false || $k < $cut)) $cut = $k;
        }
        if ($cut === false) return [$t, []];
        return [array_slice($t, 0, $cut), array_values(array_diff(array_slice($t, $cut), self::PART_MARKERS))];
    }

    /**
     * A text without the part markers. The markers are headings this application adds, not words of the
     * document, so a text stored with one and a text read without it must not differ by that line.
     */
    public static function withoutMarkers(array $t): array
    {
        return array_values(array_filter($t, fn($p) => !in_array($p, self::PART_MARKERS, true)));
    }

    /**
     * Make two texts comparable. A PDF has no parts: its printed headers and
     * footers are lines in the text, so a Word side keeps only its body and
     * the PDF side drops lines equal to the Word side's headers and footers.
     */
    public static function comparable(array $a, bool $aPdf, array $b, bool $bPdf): array
    {
        if ($aPdf === $bPdf) return [$a, $b];
        [$wordBody, $extras] = $aPdf ? self::splitParts($b) : self::splitParts($a);
        $drop = array_flip(array_map([TextDiff::class, 'normalize'], $extras));
        $pdf = array_values(array_filter($aPdf ? $a : $b, fn($p) => !isset($drop[TextDiff::normalize((string)$p)])));
        return $aPdf ? [$pdf, $wordBody] : [$wordBody, $pdf];
    }

    /** Redline between two versions of one contract (accepted views). */
    public function compare(int $contractId, int $fromId, int $toId): array
    {
        $a = $this->version($contractId, $fromId);
        $b = $this->version($contractId, $toId);
        if (!$a || !$b) throw new InvalidArgumentException('contracts.err_version');
        $aPdf = $a['mime_type'] === self::PDF; $bPdf = $b['mime_type'] === self::PDF;
        [$ta, $tb] = self::comparable($this->versionText($a, 'accepted'), $aPdf, $this->versionText($b, 'accepted'), $bPdf);
        $red = TextDiff::redline($ta, $tb);
        $pdf = $aPdf || $bPdf;
        return ['from' => $a, 'to' => $b, 'redline' => $red, 'pdf' => $pdf];
    }

    /**
     * Word redline between two compared versions. With LibreOffice and two
     * Word versions it is the formatting-preserving compare of the documents
     * themselves; otherwise (a PDF on either side, or no LibreOffice in this
     * container) the text redline. Returns [bytes, 'formatted'|'text'].
     */
    public function redline(array $contract, array $cmp, string $author): array
    {
        if (!$cmp['pdf'] && ContractOffice::available()) {
            try {
                $label = sprintf('Compare v%d to v%d', $cmp['from']['version_no'], $cmp['to']['version_no']);
                return [ContractOffice::compare($this->versionBytes($cmp['from']), $this->versionBytes($cmp['to']),
                                                $label, gmdate('Y-m-d\TH:i:s\Z')), 'formatted'];
            } catch (ContractOfficeException $e) {
                error_log('contracts: formatted redline unavailable, using text redline: ' . $e->getMessage());
            }
        }
        return [$this->redlineDocx($contract, $cmp, $author), 'text'];
    }

    /** A PDF of a version: PDFs as stored, Word versions printed with every tracked change accepted. */
    public function versionPdf(array $v): string
    {
        $bytes = $this->versionBytes($v);
        return $v['mime_type'] === self::PDF ? $bytes : ContractOffice::pdf($bytes);
    }

    /**
     * Why a version cannot be the one signed (i18n keys; empty = it can).
     * A signature copy must read the same to everyone who opens it: no open
     * tracked changes or comments, no text a reader cannot see, and nothing
     * that can change the text after signing (fields or links that pull
     * outside content, embedded or external objects). Edit protection alone
     * is not a reason.
     */
    public function finalityIssues(array $v): array
    {
        $issues = [];
        if ((int)$v['tracked_insertions'] + (int)$v['tracked_deletions'] + (int)$v['tracked_formatting'] > 0) $issues[] = 'contracts.final_tracked';
        if ((int)$v['comment_count'] > 0) $issues[] = 'contracts.final_comments';
        if ((int)$v['hidden_count'] > 0) {
            // Counted again from the analysis: versions stored before placeholders were told apart.
            $full = isset($v['analysis']) ? $v : $this->version((int)$v['contract_id'], (int)$v['id']);
            $an = $full ? $this->versionAnalysis($full) : [];
            if (!$full || !isset($an['hidden']) || ContractDocx::realHidden($an['hidden'])) $issues[] = 'contracts.final_hidden';
        }
        if ((int)$v['risk_count'] > 0) {
            $full = isset($v['analysis']) ? $v : $this->version((int)$v['contract_id'], (int)$v['id']);
            $risks = $full ? ($this->versionAnalysis($full)['risks'] ?? []) : [];
            if (array_filter($risks, fn($r) => ($r['code'] ?? '') !== 'protected')) $issues[] = 'contracts.final_risks';
        }
        return $issues;
    }

    /** Why a version is not final, for the refusal message. Hidden text is quoted, so it can be found and removed. */
    public function finalityDetail(array $v): string
    {
        $out = [];
        foreach ($this->finalityIssues($v) as $k) {
            $s = t($k);
            if ($k === 'contracts.final_hidden') {
                $full = isset($v['analysis']) ? $v : $this->version((int)$v['contract_id'], (int)$v['id']);
                $first = ContractDocx::realHidden($full ? ($this->versionAnalysis($full)['hidden'] ?? []) : [])[0] ?? null;
                if ($first) $s .= ': "' . mb_strimwidth(trim((string)$first['text']), 0, 120, '...') . '"';
            }
            $out[] = $s;
        }
        return implode('; ', $out);
    }

    public function redlineDocx(array $contract, array $cmp, string $author): string
    {
        $head = [
            (string)$contract['title'],
            sprintf('v%d (%s) -> v%d (%s)', $cmp['from']['version_no'], $cmp['from']['original_filename'],
                    $cmp['to']['version_no'], $cmp['to']['original_filename']),
        ];
        return ContractDocx::buildRedline($cmp['redline'], $head, $author !== '' ? $author : 'FairTPRM',
                                         gmdate('Y-m-d\TH:i:s\Z'), (string)$contract['title']);
    }

    public function delegations(int $contractId): array
    {
        return $this->db->fetchAll(
            "SELECT d.id, d.user_id, d.granted_at, u.full_name, u.username, g.full_name AS granted_by_name
               FROM contract_delegations d JOIN users u ON u.id = d.user_id LEFT JOIN users g ON g.id = d.granted_by
              WHERE d.contract_id = :c AND d.revoked_at IS NULL ORDER BY d.granted_at", [':c' => $contractId]);
    }

    public function groupMembers(string $group): array
    {
        return $this->db->fetchAll(
            "SELECT DISTINCT u.id, u.full_name, u.username FROM users u
               JOIN user_acl_groups ug ON ug.user_id = u.id JOIN acl_groups g ON g.id = ug.group_id
              WHERE g.group_name = :g AND g.is_active = 1 AND u.is_active = 1 ORDER BY u.full_name", [':g' => $group]);
    }
}
