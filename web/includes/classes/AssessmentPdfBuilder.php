<?php
require_once __DIR__ . '/AssessmentPdfBuilder/Layout.php';
require_once __DIR__ . '/AssessmentPdfBuilder/Inputs.php';
require_once __DIR__ . '/AssessmentPdfBuilder/Finalize.php';
require_once __DIR__ . '/AssessmentPdfBuilder/Fields.php';

/**
 * Layout engine for the fillable PDF. Uses dompdf's low-level canvas + the
 * underlying Cpdf so each input, textarea, dropdown, and checkbox is a real
 * AcroForm field. Also wires up PDF JavaScript to hide conditional questions
 * until their controlling question is answered appropriately.
 */
class AssessmentPdfBuilder {
    use AssessmentPdfBuilderLayout,
        AssessmentPdfBuilderInputs,
        AssessmentPdfBuilderFinalize,
        AssessmentPdfBuilderFields;

    private $canvas;
    private $cpdf;
    private $primaryColor;
    private $logoPath;
    private $companyName;
    private $templateName;

    private $pageW;
    private $pageH;
    private $marginLeft = 50;
    private $marginRight = 50;
    private $marginTop = 50;
    private $marginBottom = 70;
    private $contentW;
    private $currentY;
    private $pageNum = 1;

    private $font = 'helvetica';
    private $fontBold = 'helvetica-bold';
    private $fontItalic = 'helvetica-oblique';

    private $textColor = [0.13, 0.13, 0.13];
    private $mutedColor = [0.40, 0.40, 0.40];
    private $borderColor = [0.70, 0.70, 0.70];
    private $accentBg = [0.96, 0.97, 0.98];
    private $headerInk = [1.0, 1.0, 1.0];

    // Dependency tracking ----------------------------------------------------
    // $dependencies[$parentQid] = [ ['qid' => depQid, 'value' => expected], ... ]
    // An empty expected value means "any non-empty answer on the parent shows
    // the dependent question" (matches the web form semantics).
    private $dependencies = [];
    private $parentOf = [];      // child qid => parent qid (chains collapse with their parent)
    // Map of controlling question IDs => controller combo-box field name
    private $controllerFields = [];
    // Map of controlling multi-select (checkbox) question IDs => list of
    // ['value' => optionText, 'name' => checkboxFieldName, 'fieldId' => id].
    // Lets a question depend on a specific option of a multi-select parent
    // (e.g. show "Other AI Providers" only when "Others" is checked).
    private $checkboxControllers = [];
    // Map of question id => ['type' => 'text|combo|checkbox', 'fields' => [fieldName,...]]
    private $questionWidgets = [];
    // Questions with at least one dependent (so we know which controllers need JS)
    private $hasDependents = [];
    // Map of question id => short question text (used in conditional hints)
    private $questionSummaries = [];
    // Saved responses keyed by question id, exactly as returned by
    // VendorAssessmentService::getResponses(). Used to prefill fields.
    private $existingResponses = [];
    // Section widgets that should hide when every question inside them is
    // hidden by its own dependency. Populated in drawSectionHeader.
    // $sectionWidgets[$sectionIdx] = [fieldName, ...]
    private $sectionWidgets = [];
    // $sectionQuestionIds[$sectionIdx] = [qid1, qid2, ...]
    private $sectionQuestionIds = [];
    private $currentSectionIdx = -1;

    // Cached checkbox appearance-stream XObject ids. Every checkbox is the same
    // size, so a single /Yes + /Off pair is shared across all of them. Populated
    // lazily by checkboxAppearanceIds().
    private $cbAppYes = null;
    private $cbAppOff = null;

    // Field names that ship Hidden and are revealed by document-level JS (which
    // only Adobe runs) -- the digital signature + date-signed widgets. Browser
    // PDF viewers can't sign or show a date picker, so they never see these.
    private $adobeOnlyFields = [];
    // Set by field-drawing helpers so callers can grab the just-created object id.
    private $lastFieldId = null;

    public function __construct($canvas, $cpdf, $primaryColor, $logoPath, $companyName, $templateName) {
        $this->canvas = $canvas;
        $this->cpdf = $cpdf;
        $this->primaryColor = $primaryColor;
        $this->logoPath = $logoPath;
        $this->companyName = $companyName ?: 'Third-Party Risk Management';
        $this->templateName = $templateName;
        $this->pageW = $canvas->get_width();
        $this->pageH = $canvas->get_height();
        $this->contentW = $this->pageW - $this->marginLeft - $this->marginRight;
    }

    private $nameCounter = 0;
}
