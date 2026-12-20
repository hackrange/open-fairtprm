<?php
// Headers, footers and page numbers of the GRC PDF reports (api/grc-assessment-report.php and
// api/grc-report-save.php). Declarations only.
//
// These are drawn on the finished document from here, after Dompdf has rendered it. They used to be PHP source
// placed inside the HTML in a script element that Dompdf runs, which needs its isPhpEnabled option: with it on,
// any such element that reaches the HTML runs as code on the server. Both reports now render with the option
// off, and the text below reaches the canvas as plain data.
//
// Each function draws exactly what its script drew, at the same point in the work: once, when the last page is
// the current one. page_text() writes on every page; filled_rectangle() and line() draw on the current page.

/**
 * Cyber Report (landscape letter, 792 x 612 pt): cover decorations when the report is a single page, otherwise
 * the header bar, the footer rule and the header and footer text with page numbers.
 *
 * @param string $headerText  left header text (organization and report name)
 * @param string $reportDate  right footer text
 * @param array  $brand       header bar color, RGB floats 0 to 1
 * @param array  $brandDk     cover color, RGB floats 0 to 1
 */
function grcCyberReportPageFurniture(\Dompdf\Dompdf $dompdf, string $headerText, string $reportDate, array $brand, array $brandDk): void
{
    $pdf = $dompdf->getCanvas();
    $fontMetrics = $dompdf->getFontMetrics();
    $fontNormal = $fontMetrics->getFont('Helvetica', 'normal');
    $fontBold = $fontMetrics->getFont('Helvetica', 'bold');
    $white = [1, 1, 1];
    $grey = [0.6, 0.65, 0.7];
    $lightGrey = [0.9, 0.91, 0.92];
    $brand = array_map('floatval', array_slice(array_values($brand), 0, 3));
    $brandDk = array_map('floatval', array_slice(array_values($brandDk), 0, 3));

    if ($pdf->get_page_number() == 1) {
        // Cover decorations: left brand stripe + bottom brand bar
        $pdf->filled_rectangle(0, 0, 6, 612, $brandDk);
        $pdf->filled_rectangle(0, 572, 792, 40, $brandDk);
        $pdf->page_text(36, 582, 'Prepared by FairTPRM Cyber Report Engine', $fontNormal, 7, $white);
        $confText = 'Proprietary & Confidential';
        $confW = $fontMetrics->getTextWidth($confText, $fontNormal, 7);
        $pdf->page_text(756 - $confW, 582, $confText, $fontNormal, 7, $white);
        return;
    }

    // Header bar (brand color, 28pt tall, full width)
    $pdf->filled_rectangle(0, 0, 792, 28, $brand);
    $pdf->page_text(36, 9, $headerText, $fontBold, 7, $white);
    $fairText = 'FairTPRM';
    $fairW = $fontMetrics->getTextWidth($fairText, $fontBold, 8);
    $pdf->page_text(756 - $fairW, 8, $fairText, $fontBold, 8, $white);

    // Footer
    $pdf->line(36, 578, 756, 578, $lightGrey, 0.5);
    $pdf->page_text(36, 586, 'Proprietary & Confidential', $fontNormal, 6.5, $grey);
    $pdf->page_text(370, 586, 'Page {PAGE_NUM} of {PAGE_COUNT}', $fontNormal, 6.5, $grey);
    $genW = $fontMetrics->getTextWidth($reportDate, $fontNormal, 6.5);
    $pdf->page_text(756 - $genW, 586, $reportDate, $fontNormal, 6.5, $grey);
}

/**
 * Audit report (portrait letter, 612 x 792 pt; page margins 72 top and bottom, 36 left and right): header text,
 * footer rule, footer text and a centered page number.
 */
function grcAuditReportPageFurniture(\Dompdf\Dompdf $dompdf, string $headerLeft, string $headerRight, string $footerLeft, string $footerRight): void
{
    $pdf = $dompdf->getCanvas();
    $fontMetrics = $dompdf->getFontMetrics();
    $fontNormal = $fontMetrics->getFont('Helvetica', 'normal');
    $fontBold = $fontMetrics->getFont('Helvetica', 'bold');
    $grey = [0.61, 0.64, 0.69];
    $dark = [0.10, 0.10, 0.18];
    $lightGrey = [0.90, 0.91, 0.92];
    $leftX = 36;
    $rightX = 576; // 612 - 36

    // Header: 50pt from the top, the right text right-aligned
    $headerY = 50;
    $pdf->page_text($leftX, $headerY, $headerLeft, $fontNormal, 7, $grey);
    $confWidth = $fontMetrics->getTextWidth($headerRight, $fontBold, 6.5);
    $pdf->page_text($rightX - $confWidth, $headerY, $headerRight, $fontBold, 6.5, $dark);

    // Footer rule: 738pt from the top
    $pdf->line($leftX, 738, $rightX, 738, $lightGrey, 0.5);

    // Footer text: 746pt from the top
    $footerY = 746;
    $pdf->page_text($leftX, $footerY, $footerLeft, $fontNormal, 7, $grey);
    $genWidth = $fontMetrics->getTextWidth($footerRight, $fontNormal, 7);
    $pdf->page_text($rightX - $genWidth, $footerY, $footerRight, $fontNormal, 7, $grey);

    // Page number: centered at 758pt
    $pdf->page_text(($leftX + $rightX) / 2 - 30, 758, 'Page {PAGE_NUM} of {PAGE_COUNT}', $fontNormal, 7, $grey);
}
