<?php
/**
 * Contract file download (Legal > Contracts).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 *   ?contract_id=&version_id=          the version exactly as uploaded
 *                                      (byte-for-byte, SHA-256 checked)
 *   ?contract_id=&version_id=&external=1  a Word version for the other party:
 *                                     comments marked internal are removed
 *   ?contract_id=&version_id=&pdf=1    a PDF of the version (Word versions
 *                                      printed with all tracked changes
 *                                      accepted; needs LibreOffice)
 *   ?contract_id=&sign_request=&which=document|executed|certificate
 *                                      e-signature: the PDF sent for signature,
 *                                      or the executed copy (certificate
 *                                      appended, sealed)
 *   ?contract_id=&notice=N              proof that a notice was sent, as stored
 *   ?contract_id=&letter=N              a notice letter as a PDF (drafts: legal
 *                                      side only)
 *   ?contract_id=&sign_page=N          one page (1-based) of the version locked
 *                                      for signature, as a PNG, for the
 *                                      signature field designer (legal side
 *                                      only; a preview, not logged)
 *   ?contract_id=&redline=1&from=&to=  a Word redline between two versions,
 *                                      differences as native tracked changes
 *                                      (formatting kept when LibreOffice is
 *                                      available and both are Word files)
 *
 * Access: ContractService::canView (admin, cyber_tprm, legal, procurement)
 * while the CLM module is on; the version must belong to the contract. Every
 * download is recorded in the contract's hash-chained activity log.
 */

require_once __DIR__ . '/../includes/init.php';
requireAuth();

$ctx = ContractService::ctx();
if (!ContractService::enabled() || !ContractService::canView($ctx)) {
    http_response_code(403);
    exit;
}
$svc = new ContractService();
$cid = (int)($_GET['contract_id'] ?? 0);
$contract = $cid ? $svc->get($cid) : null;
if (!$contract) {
    http_response_code(404);
    exit;
}

/** Content-Disposition with an ASCII fallback and the UTF-8 name. */
$disposition = function (string $name): string {
    $ascii = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?: 'document';
    return 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name);
};

try {
    if (isset($_GET['notice'])) {
        // Proof a notice was sent: as stored (SHA-256 checked), always as an attachment.
        $pf = (new ContractNoticeService(null, $svc))->proofFile($ctx, $cid, (int)$_GET['notice']);
        header('Content-Type: ' . $pf['mime']);
        header('Content-Disposition: ' . $disposition($pf['name']));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Length: ' . strlen($pf['bytes']));
        echo $pf['bytes'];
        exit;
    }
    if (isset($_GET['letter'])) {
        $pf = (new ContractNoticeLetter(null, $svc))->pdf($ctx, $cid, (int)$_GET['letter']);
        header('Content-Type: ' . $pf['mime']);
        header('Content-Disposition: ' . $disposition($pf['name']));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Length: ' . strlen($pf['bytes']));
        echo $pf['bytes'];
        exit;
    }
    if (isset($_GET['sign_page'])) {
        $pg = (int)$_GET['sign_page'];
        try {
            $png = (new ContractSignatureService(null, $svc))->designerPage($ctx, $cid, $pg - 1);
        } catch (InvalidArgumentException $e) {
            http_response_code(404);
            exit;
        } catch (RuntimeException $e) {
            http_response_code($e->getMessage() === 'contracts.err_denied' ? 403 : 409);
            exit;
        }
        header('Content-Type: image/png');
        header('Content-Disposition: inline; filename="page-' . $pg . '.png"');
        header('Content-Length: ' . strlen($png));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $png;
        exit;
    }
    if (!empty($_GET['sign_request'])) {
        $sigSvc = new ContractSignatureService(null, $svc);
        $req = $sigSvc->request((int)$_GET['sign_request']);
        if (!$req || (int)$req['contract_id'] !== $cid) throw new InvalidArgumentException('contracts.err_sign_request');
        $which = in_array($_GET['which'] ?? '', ['executed', 'certificate'], true) ? (string)$_GET['which'] : 'document';
        $bytes = $sigSvc->pdfFor($req, $which);
        $svc->logEvent($cid, $ctx, 'sign_pdf_downloaded', ['request' => (int)$req['id'], 'which' => $which, 'sha256' => hash('sha256', $bytes)]);
        $name = $sigSvc->fileName($req, ['executed' => 'executed', 'certificate' => 'certificate of completion'][$which] ?? 'to-sign');
        $mime = ContractService::PDF;
    } elseif (!empty($_GET['redline'])) {
        $from = (int)($_GET['from'] ?? 0);
        $to = (int)($_GET['to'] ?? 0);
        $cmp = $svc->compare($cid, $from, $to);
        [$bytes, $mode] = $svc->redline($contract, $cmp, (string)$ctx['name']);
        $svc->logEvent($cid, $ctx, 'redline_downloaded', ['from' => (int)$cmp['from']['version_no'], 'to' => (int)$cmp['to']['version_no'], 'mode' => $mode]);
        $base = preg_replace('/[\\\\\/:*?"<>|\x00-\x1f]/', '_', mb_substr((string)$contract['title'], 0, 80));
        $name = sprintf('%s - redline v%d to v%d.docx', $base, $cmp['from']['version_no'], $cmp['to']['version_no']);
        $mime = ContractDocx::MIME;
    } else {
        $v = $svc->version($cid, (int)($_GET['version_id'] ?? 0));
        if (!$v) {
            http_response_code(404);
            exit;
        }
        if (!empty($_GET['review_copy'])) {
            // For internal review in SharePoint by hand: Track Changes on (legal only; logged in reviewCopy).
            [$bytes, $name] = $svc->reviewCopy($ctx, $cid, (int)$v['id']);
            $mime = ContractDocx::MIME;
        } elseif (!empty($_GET['external'])) {
            // Copy for the other party: internal comments removed (logged in externalCopy).
            [$bytes] = $svc->externalCopy($ctx, $cid, (int)$v['id']);
            $name = preg_replace('/\.docx$/i', '', (string)$v['original_filename']) . ' (for other party).docx';
            $mime = ContractDocx::MIME;
        } elseif (!empty($_GET['pdf'])) {
            $bytes = $svc->versionPdf($v);
            $svc->logEvent($cid, $ctx, 'pdf_downloaded', ['version' => (int)$v['version_no'], 'sha256' => $v['sha256']]);
            $name = preg_replace('/\.(docx|pdf)$/i', '', (string)$v['original_filename']) . '.pdf';
            $mime = ContractService::PDF;
        } else {
            $bytes = $svc->versionBytes($v);
            // view=1: opened on the page (legal-contract-view.php), the same file under the same rules.
            $svc->logEvent($cid, $ctx, !empty($_GET['view']) ? 'browser_viewed' : 'downloaded', ['version' => (int)$v['version_no'], 'sha256' => $v['sha256']]);
            $name = (string)$v['original_filename'];
            $mime = $v['mime_type'] === ContractService::PDF ? ContractService::PDF : ContractDocx::MIME;
        }
    }
} catch (ContractOfficeException $e) {
    // LibreOffice missing, busy or unable to open the file: say so, in plain text.
    http_response_code($e->getMessage() === 'contracts.err_office_busy' ? 503 : 422);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    echo t($e->getMessage());
    exit;
} catch (InvalidArgumentException $e) {
    http_response_code(404);
    exit;
} catch (RuntimeException $e) {
    $gone = $e->getMessage() === 'contracts.err_sign_not_done';
    $denied = $e->getMessage() === 'contracts.err_denied';
    if (!$gone && !$denied) error_log('contract-file: ' . $e->getMessage());
    http_response_code($gone ? 404 : ($denied ? 403 : 500));
    exit;
} catch (Throwable $e) {
    error_log('contract-file: ' . $e->getMessage());
    http_response_code(500);
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition($name));
header('Content-Length: ' . strlen($bytes));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $bytes;
