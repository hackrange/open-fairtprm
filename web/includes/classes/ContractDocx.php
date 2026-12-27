<?php
/**
 * ContractDocx - reads and writes Word (.docx) contracts for the CLM module.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * analyze(): reads a .docx without changing it (the original bytes are kept
 * elsewhere, byte-for-byte) and returns three text views:
 *   - accepted: every tracked change accepted (the document as proposed),
 *   - rejected: every tracked change rejected (the baseline the other side
 *     claims to have started from),
 *   - visible: the accepted view without hidden, white or tiny text (what a
 *     reader sees; the only text ever given to AI review),
 * plus tracked-change counts and authors, comments, document metadata, text a
 * reader would not see (hidden, white, tiny), and risky content (macros,
 * external templates or objects, field codes that pull in outside content).
 * Comparing the text we sent with the REJECTED view of the returned file shows
 * edits made without track changes ("silent" changes).
 *
 * buildRedline(): writes a new .docx whose differences are native Word
 * tracked changes (w:ins / w:del), so it opens in Word, LibreOffice or Google
 * Docs and each change can be accepted or rejected there.
 *
 * pdfText(): text of a PDF version via pdftotext (no tracked changes exist).
 *
 * Hardening: ZIP entry count and expanded-size limits (zip bombs), no DTDs
 * (OOXML never has one; refuses XXE and entity expansion), LIBXML_NONET, and
 * macro-enabled documents are refused outright.
 */

class ContractDocxException extends RuntimeException {}
require_once __DIR__ . '/ContractDocx/Analyze.php';
require_once __DIR__ . '/ContractDocx/Revisions.php';
require_once __DIR__ . '/ContractDocx/Comments.php';
require_once __DIR__ . '/ContractDocx/Stamps.php';
require_once __DIR__ . '/ContractDocx/Redline.php';
require_once __DIR__ . '/ContractDocx/TrackedOnly.php';
require_once __DIR__ . '/ContractDocx/Shape.php';
require_once __DIR__ . '/ContractDocx/Fields.php';
require_once __DIR__ . '/ContractDocx/Printed.php';


class ContractDocx
{
    use ContractDocxAnalyze,
        ContractDocxTrackedOnly,
        ContractDocxShape,
        ContractDocxFields,
        ContractDocxPrinted,
        ContractDocxRevisions,
        ContractDocxComments,
        ContractDocxStamps,
        ContractDocxRedline;

    const W  = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    const MC = 'http://schemas.openxmlformats.org/markup-compatibility/2006';
    const MAX_ENTRIES = 3000;
    const MAX_PART = 40 * 1024 * 1024;
    const MAX_TOTAL = 150 * 1024 * 1024;
    const MIME = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    const W14 = 'http://schemas.microsoft.com/office/word/2010/wordml';
    const W15 = 'http://schemas.microsoft.com/office/word/2012/wordml';
    const W16CID = 'http://schemas.microsoft.com/office/word/2016/wordml/cid';
    const W16CEX = 'http://schemas.microsoft.com/office/word/2018/wordml/cex';
    const COMMENT_PARTS = ['word/document.xml', 'word/footnotes.xml', 'word/endnotes.xml'];

    const STAMP_PROP = 'FairTPRMRef';
    const CUSTOM_FMTID = '{D5CDD505-2E9C-101B-9397-08002B2CF9AE}';
    const CUSTOM_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/custom-properties';
    const VT_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes';

    const HYPERLINK_REL ='http://schemas.openxmlformats.org/officeDocument/2006/relationships/hyperlink';
    const OUTSIDE_FIELD = '/^\s*(INCLUDETEXT|INCLUDEPICTURE|DDEAUTO|DDE|LINK|IMPORT)\b/i';

}
