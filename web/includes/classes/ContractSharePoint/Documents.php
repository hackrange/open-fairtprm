<?php
// ContractSharePoint: Sending a contract to SharePoint, refreshing, bringing it back and closing the review. A trait of
// ContractSharePoint: methods only; its constants and properties stay on the class.

trait ContractSharePointDocuments
{

    // ------------------------------------------------------- contract side

    public function links(int $contractId): array
    {
        return $this->db->fetchAll("SELECT l.*, cv.version_no, rv.version_no AS returned_version_no, u.full_name AS sent_by_name, u.username AS sent_by_username
                                      FROM contract_m365_links l
                                      JOIN contract_versions cv ON cv.id = l.version_id
                                 LEFT JOIN contract_versions rv ON rv.id = l.returned_version_id
                                 LEFT JOIN users u ON u.id = l.sent_by
                                     WHERE l.contract_id = :c ORDER BY l.id DESC", [':c' => $contractId]);
    }

    public function openLink(int $contractId): ?array
    {
        foreach ($this->links($contractId) as $l) if ($l['status'] === 'open') return $l;
        return null;
    }

    private function link(int $contractId, int $linkId): array
    {
        foreach ($this->links($contractId) as $l) if ((int)$l['id'] === $linkId) return $l;
        throw new InvalidArgumentException('contracts.err_not_found');
    }

    private function mayEdit(ContractService $svc, array $c, array $contract): void
    {
        if (!ContractService::isLegalSide($c) || !$svc->canUpload($c, $contract)) throw new RuntimeException('contracts.err_locked');
        if (!self::ready($this->cfg)) throw new RuntimeException('contracts.m365_err_not_ready');
    }

    /** Send a Word version to SharePoint for internal editing. Returns the link row id. */
    public function send(ContractService $svc, array $c, int $contractId, int $versionId): int
    {
        $contract = $svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $this->mayEdit($svc, $c, $contract);
        if ($this->openLink($contractId)) throw new RuntimeException('contracts.m365_err_already_out');
        $v = $svc->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_not_found');
        if ($v['mime_type'] !== ContractDocx::MIME) throw new InvalidArgumentException('contracts.m365_err_pdf');

        $bytes = ContractDocx::trackingOn($svc->versionBytes($v));
        $folder = $this->cfg['folder'] . '/' . self::cleanName($contractId . ' - ' . (string)$contract['title'], 120);
        $base = preg_replace('/\.docx$/i', '', (string)$v['original_filename']);
        $name = self::cleanName('v' . (int)$v['version_no'] . ' - ' . $base, 150) . '.docx';
        $this->ensureFolder($folder);
        $item = $this->upload($folder, $name, $bytes);
        $url = (string)($item['webUrl'] ?? '');
        if ($this->cfg['link_scope'] === 'organization') $url = $this->orgLink((string)$item['id']) ?: $url;
        if (!self::allowedHost($url)) throw new ContractSharePointException('contracts.m365_err_graph', 'webUrl');
        $this->db->query("INSERT INTO contract_m365_links (contract_id, version_id, drive_id, item_id, file_name, web_url, sent_ctag, remote_ctag,
                                 remote_modified_at, last_checked_at, status, sent_by, sent_at)
                          VALUES (:c, :v, :d, :i, :n, :u, :t, :t2, :m, UTC_TIMESTAMP(), 'open', :by, UTC_TIMESTAMP())",
                         [':c' => $contractId, ':v' => $versionId, ':d' => $this->cfg['drive_id'], ':i' => (string)$item['id'],
                          ':n' => mb_substr((string)($item['name'] ?? $name), 0, 255), ':u' => mb_substr($url, 0, 2000),
                          ':t' => (string)($item['cTag'] ?? ''), ':t2' => (string)($item['cTag'] ?? ''), ':m' => self::utc($item['lastModifiedDateTime'] ?? null),
                          ':by' => $c['uid'] ?: null]);
        $id = (int)$this->db->lastInsertId();
        $svc->logEvent($contractId, $c, 'm365_sent', ['version' => (int)$v['version_no'], 'file' => mb_substr((string)($item['name'] ?? $name), 0, 255)]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_m365_sent', 'contracts', $contractId, ['version' => (int)$v['version_no']]);
        return $id;
    }

    /** Ask SharePoint whether the copy has changed. Quiet: returns the row (with 'check_error' on failure). */
    public function refresh(int $contractId, int $linkId, bool $force = false): array
    {
        $l = $this->link($contractId, $linkId);
        if ($l['status'] !== 'open') return $l;
        $last = $l['last_checked_at'] ? strtotime($l['last_checked_at'] . ' UTC') : 0;
        if (!$force && $last && time() - $last < self::CHECK_EVERY) return $l;
        $this->timeout = $force ? self::TIMEOUT : 6;   // a check on page load must not hold the page up
        try {
            $it = $this->item((string)$l['drive_id'], (string)$l['item_id']);
            $by = (string)($it['lastModifiedBy']['user']['displayName'] ?? $it['lastModifiedBy']['application']['displayName'] ?? '');
            $this->db->query("UPDATE contract_m365_links SET remote_ctag = :t, remote_modified_at = :m, remote_modified_by = :b, last_checked_at = UTC_TIMESTAMP()
                               WHERE id = :id", [':t' => (string)($it['cTag'] ?? ''), ':m' => self::utc($it['lastModifiedDateTime'] ?? null),
                                                  ':b' => mb_substr($by, 0, 190), ':id' => $linkId]);
        } catch (Throwable $e) {
            if ($e instanceof ContractSharePointException && $e->status === 404) {
                $this->db->query("UPDATE contract_m365_links SET status = 'missing', last_checked_at = UTC_TIMESTAMP() WHERE id = :id", [':id' => $linkId]);
            } else {
                $this->db->query("UPDATE contract_m365_links SET last_checked_at = UTC_TIMESTAMP() WHERE id = :id", [':id' => $linkId]);
            }
            return $this->link($contractId, $linkId) + ['check_error' => $e instanceof ContractSharePointException ? $e->getMessage() : 'contracts.m365_err_network'];
        } finally {
            $this->timeout = self::TIMEOUT;
        }
        return $this->link($contractId, $linkId);
    }

    public static function changed(array $l): bool
    {
        return (string)$l['remote_ctag'] !== '' && (string)$l['remote_ctag'] !== (string)$l['sent_ctag'];
    }

    /** Download the SharePoint copy and save it as a new internal version. Returns the version id. */
    public function bringBack(ContractService $svc, array $c, int $contractId, int $linkId): int
    {
        $contract = $svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $this->mayEdit($svc, $c, $contract);
        $l = $this->link($contractId, $linkId);
        if ($l['status'] !== 'open') throw new RuntimeException('contracts.m365_err_not_open');
        $it = $this->item((string)$l['drive_id'], (string)$l['item_id']);
        $by = (string)($it['lastModifiedBy']['user']['displayName'] ?? '');
        $bytes = $this->content((string)$l['drive_id'], (string)$l['item_id']);
        $tmp = tempnam(sys_get_temp_dir(), 'm365_');
        try {
            file_put_contents($tmp, $bytes);
            $note = $by !== '' ? t('contracts.m365_note_by', (int)$l['version_no'], $by) : t('contracts.m365_note', (int)$l['version_no']);
            $no = 0;
            $vid = $svc->addAfter($c, $contractId, $tmp, (string)$l['file_name'], ['id' => (int)$l['version_id']], mb_substr($note, 0, 500),
                function (int $vid) use ($svc, $c, $contractId, $linkId, $l, $it, &$no) {
                    // Brought back once: a second click finds the copy already returned.
                    $st = $this->db->query("UPDATE contract_m365_links SET status = 'returned', returned_version_id = :v, remote_ctag = :t, closed_by = :by, closed_at = UTC_TIMESTAMP()
                                             WHERE id = :id AND status = 'open'", [':v' => $vid, ':t' => (string)($it['cTag'] ?? ''), ':by' => $c['uid'] ?: null, ':id' => $linkId]);
                    if ($st->rowCount() !== 1) throw new RuntimeException('contracts.m365_err_not_open');
                    $svc->copyCommentFlags((int)$l['version_id'], $vid);
                    $no = (int)($svc->version($contractId, $vid)['version_no'] ?? 0);
                    $svc->logEvent($contractId, $c, 'm365_returned', ['version' => $no, 'from' => (int)$l['version_no']]);
                });
        } finally {
            @unlink($tmp);
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_m365_returned', 'contracts', $contractId, ['version' => $no]);
        return $vid;
    }

    /** Stop tracking the SharePoint copy (the file itself stays in SharePoint). */
    public function close(ContractService $svc, array $c, int $contractId, int $linkId): void
    {
        $contract = $svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!ContractService::isLegalSide($c) || !$svc->canUpload($c, $contract)) throw new RuntimeException('contracts.err_locked');
        $l = $this->link($contractId, $linkId);
        if (!in_array($l['status'], ['open', 'missing'], true)) throw new RuntimeException('contracts.m365_err_not_open');
        $this->db->query("UPDATE contract_m365_links SET status = 'closed', closed_by = :by, closed_at = UTC_TIMESTAMP() WHERE id = :id",
                         [':by' => $c['uid'] ?: null, ':id' => $linkId]);
        $svc->logEvent($contractId, $c, 'm365_closed', ['version' => (int)$l['version_no']]);
    }
}
