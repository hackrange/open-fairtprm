<?php
require_once __DIR__ . '/ContractRenewalService/Settings.php';
require_once __DIR__ . '/ContractRenewalService/Links.php';
require_once __DIR__ . '/ContractRenewalService/Terms.php';
require_once __DIR__ . '/ContractRenewalService/Job.php';

/**
 * CLM renewals: renewal terms, notice deadlines, the renew / renegotiate /
 * terminate decision, related agreements, and the daily renewal job.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A contract in force (status executed) has up to two key dates: the notice
 * deadline (expiration minus the notice period, the last day to give notice
 * of non-renewal or termination) and the expiration. The daily job emails the
 * contract's owners plus the configured groups (legal and procurement by
 * default) as each date comes within the configured alert days, once per
 * milestone. At expiration a fixed-term contract is marked expired; an
 * auto-renewing one rolls to its next term unless the decision is terminate.
 * Every change is written to the contract's tamper-evident activity log.
 */
class ContractRenewalService
{
    use ContractRenewalServiceSettings,
        ContractRenewalServiceLinks,
        ContractRenewalServiceTerms,
        ContractRenewalServiceJob;

    const RENEWAL_TYPES = ['fixed', 'auto', 'evergreen'];
    const DECISIONS = ['renew', 'renegotiate', 'terminate'];
    const DEFAULT_ALERT_DAYS = [120, 90, 60, 30, 14, 7, 1];
    /** Contracts whose next key date falls inside this many days show as renewing. */
    const WINDOW_DAYS = 120;
    /** Types that sit under another agreement. */
    const CHILD_TYPES = ['sow', 'order_form', 'amendment', 'renewal', 'side_letter', 'dpa', 'baa'];

    private $db;
    private $svc;

    public function __construct($db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->svc = $svc ?: new ContractService($this->db);
    }
    /**
     * Once legal holds a contract (legal review on, and after signature), its
     * renewal type, term, notice period and parent, which drive what the daily
     * job does to it (renew, expire), are the legal side's to change.
     * Procurement keeps its own owner field and the ERP reference current.
     */
    const PROCUREMENT_SIGNED_FIELDS = ['procurement_owner_id', 'external_ref'];

}
