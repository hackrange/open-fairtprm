<?php
require_once __DIR__ . '/ContractService/Access.php';
require_once __DIR__ . '/ContractService/Versions.php';
require_once __DIR__ . '/ContractService/Compare.php';
require_once __DIR__ . '/ContractService/Records.php';
require_once __DIR__ . '/ContractService/Comments.php';
require_once __DIR__ . '/ContractService/Copies.php';
require_once __DIR__ . '/ContractService/SignAsIs.php';
require_once __DIR__ . '/ContractService/BrowserEdit.php';
require_once __DIR__ . '/ContractService/Lifecycle.php';
require_once __DIR__ . '/ContractService/Library.php';

/**
 * ContractService - Contract Lifecycle Management (Legal > Contracts).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Contracts move through statuses (Intake, Drafting, Legal Review,
 * Negotiation, Approval, Ready for Signature, Executed, Expired, Terminated)
 * and hold versions: every file is kept byte-for-byte (encrypted, SHA-256 of
 * the original) so what was sent or received can always be produced exactly.
 *
 * Who may do what (enforced here, not in the page):
 *   - view: admin, cyber_tprm, legal, procurement.
 *   - legal side (admin, cyber_tprm, legal): edit, upload, any status change,
 *     delegate. Ready for Signature locks the chosen version: no uploads until
 *     legal moves the contract back.
 *   - procurement: edits and uploads in Intake and Drafting, and may send the
 *     contract to Legal Review. During Legal Review, Negotiation and Approval
 *     procurement is view-only unless a legal-side user delegates edit rights
 *     on that contract (audited, revocable).
 *
 * Counterparty versions are compared with the version they were based on:
 * our text against the returned document with its tracked changes REJECTED.
 * Whatever differs was changed without track changes (a "silent" change).
 *
 * contract_events is a per-contract SHA-256 hash chain: each entry hashes the
 * previous one, so an edited or deleted row breaks verification.
 */

class ContractService
{
    use ContractServiceAccess,
        ContractServiceVersions,
        ContractServiceCompare,
        ContractServiceRecords,
        ContractServiceComments,
        ContractServiceCopies, ContractServiceSignAsIs,
        ContractServiceBrowserEdit,
        ContractServiceLifecycle, ContractServiceLibrary;

    const TYPES = ['msa', 'psa', 'sow', 'order_form', 'dpa', 'nda', 'baa', 'amendment', 'renewal', 'side_letter', 'license', 'other'];
    const STATUSES = ['intake', 'drafting', 'legal_review', 'negotiation', 'approval', 'ready_for_signature', 'executed', 'expired', 'terminated'];
    /** Procurement is view-only here unless delegated. */
    const LEGAL_HOLD = ['legal_review', 'negotiation', 'approval'];
    /** No new versions: the signature version is locked, or the contract is done. */
    const NO_UPLOAD = ['ready_for_signature', 'executed', 'expired', 'terminated'];
    const CLOSED = ['executed', 'expired', 'terminated'];
    const MAX_BYTES = 10 * 1024 * 1024;
    const PDF = 'application/pdf';

    private Database $db;
    private ?Encryption $enc = null;
    /** The contract whose browser edit by an asked approver is being saved right now (BrowserEdit.php), else 0. */
    private int $savingReview = 0;
    /** For one addVersion(): [number the new version must get, error if not], and what is stored with it. See Library.php. */
    private ?array $nextMustBe = null;
    private ?Closure $withVersion = null;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    // ------------------------------------------------------------------
    // Reads
    // ------------------------------------------------------------------

    const PART_MARKERS = ['[Headers]', '[Footers]', '[Footnotes]', '[Endnotes]'];

    // ------------------------------------------------------------------
    // Writes
    // ------------------------------------------------------------------

    /**
     * Store a version. $path is the uploaded temp file; it is kept unchanged.
     * Only .docx (not macro-enabled) and PDF are accepted; files are virus
     * scanned. Returns the new version id.
     */
    // ------------------------------------------------------------------
    // Comments. Word comments live in the file; each one is internal or
    // shared (contract_comment_visibility). Defaults fail safe: every comment
    // in one of our own versions, and any comment written by one of our users,
    // is internal until someone marks it shared. Internal notes
    // (contract_notes) never go into a file.
    // ------------------------------------------------------------------

    /** Suffixes earlier releases added to a version's file name; stripped from names made now. */
    const NAME_SUFFIXES = ['legal-edits', 'reviewed', 'protections', 'clause', 'for-signature'];

}

/** A version that cannot be locked or signed; detail says what is in the way. */
class ContractNotFinalError extends RuntimeException
{
    public function __construct(public string $detail = '')
    {
        parent::__construct('contracts.err_not_final');
    }
}

/** A clean copy that does not read like the version it was made from; detail shows both places. */
class ContractCleanCopyError extends RuntimeException
{
    public function __construct(public string $detail = '')
    {
        parent::__construct('contracts.err_clean_differs');
    }
}
