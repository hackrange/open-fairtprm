<?php
/**
 * ContractPortalReply - messages and "we agree" from the other party. A trait of ContractPortalService.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractPortalReply
{
    /** A message, or "we agree to this version" ($kind 'agreed'). */
    public function post(array $l, string $kind, string $body): void
    {
        $this->requireOpen($l);
        if (!$this->isVerified($l)) throw new RuntimeException('contract-portal.err_verify');
        if (!in_array($kind, ['message', 'agreed'], true)) throw new InvalidArgumentException('contract-portal.err_generic');
        $body = self::clean($body, self::MESSAGE_MAX);
        if ($kind === 'message' && $body === '') throw new InvalidArgumentException('contract-portal.err_message_empty');
        $n = (int)($this->db->fetchOne("SELECT COUNT(*) AS n FROM contract_portal_messages WHERE link_id = :l", [':l' => (int)$l['id']])['n'] ?? 0);
        if ($n >= self::MAX_MESSAGES) throw new RuntimeException('contract-portal.err_message_limit');
        $ctx = self::portalCtx($l);
        $v = $this->svc->version((int)$l['contract_id'], (int)$l['version_id']);
        $this->db->beginFresh('contracts', (int)$l['contract_id']);
        try {
            // Behind the lock: a link withdrawn, or a contract locked, a moment ago takes nothing any more.
            $this->requireOpen($this->db->fetchOne("SELECT * FROM contract_portal_links WHERE id = :l", [':l' => (int)$l['id']]) ?: ['revoked_at' => 'gone', 'revoke_reason' => ''] + $l);
            if ($kind === 'agreed' && $this->stillAgrees($l)) {
                if ($body === '') { $this->db->rollback(); return; }
                $kind = 'message'; // said once already; what they add to it is kept
            }
            $mid = (int)$this->db->insert('contract_portal_messages', [
                'link_id' => (int)$l['id'], 'contract_id' => (int)$l['contract_id'], 'version_id' => (int)$l['version_id'],
                'kind' => $kind, 'body' => $this->enc()->encrypt($body), 'ip_address' => mb_substr($ctx['ip'], 0, 45), 'created_at' => self::now(),
            ]);
            $detail = ['link' => (int)$l['id'], 'message' => $mid, 'version' => (int)$v['version_no'], 'message_sha256' => hash('sha256', $body)];
            // The file they agreed to: ours as stored, and the copy they last downloaded (null: they never did).
            if ($kind === 'agreed') $detail += ['file_sha256' => (string)$v['sha256'], 'download_sha256' => $this->lastDownload($l)];
            $this->svc->logEvent((int)$l['contract_id'], $ctx, $kind === 'agreed' ? 'portal_agreed' : 'portal_message', $detail);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->notifyLegal($l, $kind, $body, (int)$v['version_no']);
    }

    /** Have they agreed through this link, and sent no version of their own since? */
    private function stillAgrees(array $l): bool
    {
        return (bool)$this->db->fetchOne(
            "SELECT 1 FROM contract_portal_messages m WHERE m.link_id = :l AND m.kind = 'agreed'
                AND NOT EXISTS (SELECT 1 FROM contract_versions v WHERE v.portal_link_id = m.link_id AND v.uploaded_at >= m.created_at) LIMIT 1", [':l' => (int)$l['id']]);
    }

    private function lastDownload(array $l): ?string
    {
        foreach ($this->db->fetchAll("SELECT detail FROM contract_events WHERE contract_id = :c AND event = 'portal_download' ORDER BY id DESC", [':c' => (int)$l['contract_id']]) as $r) {
            $d = json_decode((string)$r['detail'], true);
            if ((int)($d['link'] ?? 0) === (int)$l['id']) return (string)($d['sha256'] ?? '') ?: null;
        }
        return null;
    }
}
