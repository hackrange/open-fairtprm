<?php
/**
 * What an outside e-signature connector (DocuSign, Acrobat Sign) needs from the signature service.
 * Part of ContractSignatureService (a trait so the class stays readable); uses its helpers and constants.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The connector sends exactly what the built-in e-signature would send: the same checks, the same locked version,
 * the same PDF bytes and the same signature spots. When the outside service reports the envelope complete, the
 * signed copy it returns is recorded through the "signed elsewhere" path, byte for byte.
 */
trait ContractSignConnector
{
    /** Set only while recordFromConnector() runs. */
    private bool $connectorCall = false;

    /** True while an envelope sent through a connector is still out for this contract. */
    public function connectorOpen(int $contractId): bool
    {
        return (bool)$this->db->fetchOne("SELECT 1 FROM contract_docusign_envelopes WHERE contract_id = :c AND status IN ('creating', 'sent', 'delivered') LIMIT 1", [':c' => $contractId])
            || (bool)$this->db->fetchOne("SELECT 1 FROM contract_adobesign_agreements WHERE contract_id = :c AND status IN ('creating', 'sent') LIMIT 1", [':c' => $contractId]);
    }

    /** Signature requests of this contract that a connector recorded: [request id => true]. */
    public function connectorRequests(int $contractId): array
    {
        $rows = $this->db->fetchAll("SELECT request_id FROM contract_docusign_envelopes WHERE contract_id = :c AND request_id IS NOT NULL
                                     UNION SELECT request_id FROM contract_adobesign_agreements WHERE contract_id = :d AND request_id IS NOT NULL",
                                    [':c' => $contractId, ':d' => $contractId]);
        return array_fill_keys(array_map('intval', array_column($rows, 'request_id')), true);
    }

    /**
     * Everything checked and prepared for sending the locked version: the same gates as create().
     * Returns ['contract', 'version', 'pdf', 'sha256', 'pages', 'signers' => [...], 'fields' => [signer position => [spot, ...]]].
     */
    public function signingPackage(array $c, int $contractId, array $signers, array $spotChoice = [], bool $confirmed = false): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $block = $this->blocker($contract);
        if ($block !== '') throw new RuntimeException($block);
        $list = $this->validSigners($signers);
        $v = $this->svc->version($contractId, (int)$contract['signature_version_id']);
        if ($this->svc->finalityIssues($v)) throw new ContractNotFinalError($this->svc->finalityDetail($v));
        $seal = new ContractSeal($this->db);
        $cache = $this->signCache($v);
        $this->heldBack($cache, $contractId, [['party' => 'ours']], $confirmed);
        $pdf = $cache['pdf'];
        $pages = $seal->pageCount($pdf);
        if ($pages < 1) throw new RuntimeException('contracts.err_sign_pdf');
        require_once dirname(__DIR__) . '/ContractSignSpots.php';
        $spots = array_merge($cache['spots'], ContractSignSpots::placedSpots($this->layoutFields($v, $cache['sizes']), $cache['sizes']));
        $groups = ContractSignSpots::assign($spots, $list, $spotChoice);
        $fields = [];
        foreach ($spots as $s) {
            $pos = $groups[$s['group']]['signer'] ?? null;
            if ($pos !== null && $s['kind'] !== 'other') $fields[(int)$pos][] = $s;
        }
        return ['contract' => $contract, 'version' => $v, 'pdf' => $pdf, 'sha256' => hash('sha256', $pdf), 'pages' => $pages,
                'sizes' => $cache['sizes'], 'signers' => $list, 'fields' => $fields];
    }

    /**
     * Record the signed copy a connector downloaded from the outside service. The file is kept byte for byte and
     * checked like an uploaded one. When the file's own signature check does not pass, it is still recorded (the
     * copy came from the service over an authenticated connection) and the record says so in plain words.
     * $actor is the system. Returns the signature request id.
     */
    public function recordFromConnector(array $actor, int $contractId, string $path, string $name, array $f, string $provenance): int
    {
        $this->connectorCall = true;
        try {
            try {
                return $this->recordExternal($actor, $contractId, $path, $name, $f);
            } catch (ContractExternalCheck $x) {
                $found = implode(', ', $x->issues) . ' (' . (string)($x->check['verdict'] ?? 'unknown') . ')';
                return $this->recordExternal($actor, $contractId, $path, $name, ['override' => mb_substr($provenance . ' The check of the file itself reported: ' . $found . '.', 0, 1000)] + $f);
            }
        } finally {
            $this->connectorCall = false;
        }
    }
}
