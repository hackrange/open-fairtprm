<?php
/**
 * ContractImportService: the template to download. A ZIP with contracts.csv (four example rows: a master agreement,
 * an order form under it, an NDA with no file, and a restricted DPA), the two example PDFs the rows name, and a README
 * that explains every column. Imported as it is, the four rows pass the preview (their vendor is left unlinked unless
 * a vendor with the example domain exists), so a person can try the whole flow before preparing real data.
 */
trait ContractImportTemplate
{
    /** The example rows, column => value. */
    public static function templateRows(): array
    {
        $blank = array_fill_keys(self::COLUMNS, '');
        return [
            array_merge($blank, ['external_ref' => 'LEG-1001', 'title' => 'Master Services Agreement', 'contract_type' => 'msa',
                'vendor_domain' => 'example.com', 'counterparty_name' => 'Example Supplier Inc.', 'effective_date' => '2024-01-15',
                'expiration_date' => '2027-01-14', 'contract_value' => '120000', 'currency' => 'USD', 'renewal_type' => 'auto',
                'renewal_term_months' => '12', 'notice_period_days' => '60', 'restricted' => 'no', 'status' => 'executed',
                'description' => 'Master agreement for managed services, imported from the legacy contract system.',
                'file' => 'files/Example-MSA.pdf', 'signed_date' => '2024-01-10',
                'signed_by' => 'Jane Doe (Example Supplier Inc.); John Roe (Your Company)', 'signing_service' => 'wet_ink']),
            array_merge($blank, ['external_ref' => 'LEG-1002', 'title' => 'Order Form 2024', 'contract_type' => 'order_form',
                'vendor_domain' => 'example.com', 'counterparty_name' => 'Example Supplier Inc.', 'effective_date' => '2024-02-01',
                'expiration_date' => '2025-01-31', 'contract_value' => '45000.00', 'currency' => 'USD', 'renewal_type' => 'fixed',
                'status' => 'expired', 'restricted' => 'no', 'parent_external_ref' => 'LEG-1001', 'file' => 'files/Example-Order-Form-2024.pdf', 'signed_date' => '2024-01-29',
                'signed_by' => 'Jane Doe (Example Supplier Inc.)', 'signing_service' => 'other']),
            array_merge($blank, ['external_ref' => 'LEG-1003', 'title' => 'Mutual Non-Disclosure Agreement', 'contract_type' => 'nda',
                'vendor_name' => 'Example Supplier Inc.', 'counterparty_name' => 'Example Supplier Inc.', 'effective_date' => '2023-11-01',
                'expiration_date' => '2028-10-31', 'status' => 'executed', 'renewal_type' => 'fixed', 'restricted' => 'no',
                'description' => 'No signed copy in the legacy system: imported without a file; one can be added later.']),
            array_merge($blank, ['external_ref' => 'LEG-1004', 'title' => 'Data Processing Agreement', 'contract_type' => 'dpa',
                'vendor_domain' => 'www.example.com', 'counterparty_name' => 'Example Supplier Inc.', 'effective_date' => '2024-01-15',
                'renewal_type' => 'evergreen', 'notice_period_days' => '90', 'parent_external_ref' => 'LEG-1001', 'restricted' => 'yes', 'status' => 'executed',
                'file' => 'files/Example-MSA.pdf', 'signed_date' => '2024-01-10', 'signed_by' => 'Jane Doe; John Roe']),
        ];
    }

    /** contracts.csv of the template (UTF-8, comma separated, header row first). */
    public static function templateCsv(): string
    {
        $fh = fopen('php://temp', 'r+');
        csvPutRow($fh, self::COLUMNS);
        foreach (self::templateRows() as $r) csvPutRow($fh, array_values(array_merge(array_fill_keys(self::COLUMNS, ''), $r)));
        rewind($fh);
        $csv = (string)stream_get_contents($fh);
        fclose($fh);
        return $csv;
    }

    /** Path of a new template ZIP in the temp directory; the caller sends and removes it. */
    public static function templateZip(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cimpt');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('contracts.err_generic');
        $zip->addFromString(self::CSV_NAME, self::templateCsv());
        $zip->addFromString('README.txt', self::templateReadme());
        $zip->addFromString('files/Example-MSA.pdf', self::samplePdf('Example Master Services Agreement',
            ['Sample file of the FairTPRM contract import template.', 'Between Example Supplier Inc. and Your Company.', 'Effective 2024-01-15.']));
        $zip->addFromString('files/Example-Order-Form-2024.pdf', self::samplePdf('Example Order Form 2024',
            ['Sample file of the FairTPRM contract import template.', 'Order under the Master Services Agreement LEG-1001.']));
        $zip->close();
        return $path;
    }

    /** A small valid one-page PDF with a title and a few lines (Helvetica, no signature). */
    public static function samplePdf(string $title, array $lines): string
    {
        $esc = fn(string $s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7e]/', '', $s));
        $text = "BT /F1 18 Tf 72 720 Td (" . $esc($title) . ") Tj ET\n";
        $y = 690;
        foreach ($lines as $l) { $text .= "BT /F1 11 Tf 72 $y Td (" . $esc($l) . ") Tj ET\n"; $y -= 18; }
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            "<< /Length " . strlen($text) . " >>\nstream\n" . $text . "endstream",
        ];
        $pdf = "%PDF-1.4\n";
        $at = [];
        foreach ($objs as $i => $o) { $at[] = strlen($pdf); $pdf .= ($i + 1) . " 0 obj\n" . $o . "\nendobj\n"; }
        $x = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($at as $o) $pdf .= sprintf("%010d 00000 n \n", $o);
        return $pdf . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$x\n%%EOF\n";
    }

    /** The README of the template: every column, its format and default. */
    public static function templateReadme(): string
    {
        $types = implode(', ', ContractService::TYPES);
        $services = implode(', ', array_keys(ContractSignatureService::EXTERNAL_SERVICES));
        $max = (int)(ContractService::MAX_BYTES / 1048576);
        $rows = self::MAX_ROWS;
        return <<<TXT
FairTPRM contract import template
=================================

Import executed contracts from another system into Contract Lifecycle Management
(Legal > Contracts > Import executed contracts).

What to upload
--------------
Either a ZIP file with contracts.csv at the top level and the contract files in it
(any folders), or contracts.csv alone when every file column holds an https URL
(or is empty). This template is a ZIP you can upload as it is to try the import.

contracts.csv: UTF-8, first row the column names below (in any order; columns you do
not need can be left out, unknown columns are ignored and listed in the preview).
Comma, semicolon or tab separated. At most {$rows} rows per upload; split larger
exports into several uploads.

Dates may be written as 2027-01-31, 1/31/2027, 31.1.2027, Jan 31, 2027 or 31-Jan-2027
(month names in English, years with four digits). A date such as 3/4/2027 can be read
two ways: choose the order (month first or day first) when you upload. Without a
choice, such a row is an error. The preview shows the dates as they were read.

Nothing is created when you upload. The preview shows every row, the vendor it
matched, and anything that must be fixed. Only after you confirm are the ready rows
imported, in the background, as you. Rows with errors are left out: fix them in the
file and upload it again; rows already imported are recognized by external_ref and
not imported twice.

Every contract needs a start date (effective_date) and an end date (expiration_date;
an evergreen contract has none). Some more facts are never guessed when the cell is
empty: currency (of a contract with a
value), renewal_type, status, restricted, and signed_date of a contract with a file.
The preview asks you for them, for one row or (except dates) for all rows with the
same question. A row with an open question is not imported.

Files
-----
Each file is a PDF of at most {$max} MB: the executed (signed) copy. It is checked for
malware and its digital signatures are checked. It becomes version 1 of the
contract, is recorded as signed outside FairTPRM, and is filed in the vendor's
Documents tab when a vendor is linked. A row with no file is imported as executed
with no signed copy on record; a copy can be added on the contract page later.
A URL must start with https:// and point to a public address; the server fetches
it when you upload (redirects to another public https address are followed).

Columns
-------
external_ref         Recommended. The contract's ID in the old system, at most 100
                     characters, unique. Used to link orders to their master
                     agreement and to skip contracts already imported.
title                Required. At most 200 characters.
contract_type        One of: {$types}. Default: other.
vendor_id            FairTPRM vendor ID (as shown on the vendor). Matched exactly.
erp_supplier_id      The vendor's ERP supplier ID in FairTPRM. Matched exactly.
vendor_domain        The vendor's domain or a sister domain (https://, www. and paths
                     are ignored).
vendor_name          The vendor's name, matched exactly (case and spaces ignored).
                     The first of these four columns that is filled in decides. A
                     vendor_id or erp_supplier_id that matches no vendor is an error;
                     a domain or name that matches none leaves the contract unlinked.
                     When two vendors match, or an ID and the domain point to
                     different vendors, the preview asks you to choose.
counterparty_name    The other party as named in the contract. Required when no vendor
                     matches; default: the matched vendor's name.
effective_date       Required: the day the contract starts.
expiration_date      Required unless renewal_type is evergreen: the day the contract
                     ends, not before effective_date.
status               executed, expired or terminated. Asked for when empty.
contract_value       A number (1234.50 or 1,234.50).
currency             Three letters, such as USD. Asked for when empty and the
                     contract has a value.
renewal_type         fixed, auto or evergreen. Asked for when empty.
renewal_term_months  1 to 120; only for auto.
notice_period_days   1 to 730. The notice deadline is worked out from it.
legal_owner_email    A person who manages contracts. Default: you.
procurement_owner_email  A person in Procurement (or who manages contracts).
parent_external_ref  external_ref of the master agreement this one belongs to: in the
                     same file (it is imported first) or already in FairTPRM.
restricted           yes or no. Asked for when empty. Yes: only the legal owner and the people
                     on the contract's access list can open it.
description          At most 5000 characters.
file                 Path of the file inside the ZIP (for example files/MSA.pdf), or an
                     https URL. Empty: no signed copy.
signed_date          A date not in the future, or the word unknown. Asked for
                     when empty and there is a file.
signed_by            Who signed, as free text. Default: "Not recorded in the legacy
                     system".
signing_service      How it was signed: {$services}.
                     Default: other.
signature_reference  The envelope or transaction ID of the signing service, if any.
override_reason      Needed when the file's digital signature check fails, or when
                     signing_service is a digital service (docusign, adobe_sign,
                     dropbox_sign, pandadoc) and the file has no valid signature: why
                     the copy is accepted anyway (at least 10 characters). Recorded on
                     the contract's execution evidence.

TXT;
    }
}
