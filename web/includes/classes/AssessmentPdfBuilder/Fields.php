<?php
// AssessmentPdfBuilder: Field names, page breaks, text and checkbox fields, and text wrapping. A trait of
// AssessmentPdfBuilder: methods only; its constants and properties stay on the class.

trait AssessmentPdfBuilderFields
{
    private function widgetName($base) {
        $this->nameCounter++;
        return $base . '_' . $this->nameCounter;
    }

    private function ensureSpace($needed) {
        $available = ($this->pageH - $this->marginBottom) - $this->currentY;
        if ($needed > $available) {
            $this->newPage();
        }
    }

    private function newPage() {
        $this->canvas->new_page();
        $this->pageNum++;
        $this->drawHeader();
        $this->drawFooter();
        $this->currentY = $this->marginTop + 50;
    }

    /**
     * Add a text AcroForm field at top-left canvas coordinates. Converts to
     * PDF bottom-left coordinate space and ensures a font is active.
     */
    private function addTextField($name, $x, $y, $w, $h, $multiline) {
        $this->cpdf->selectFont($this->font);
        if (!isset($this->cpdf->acroFormId)) {
            $this->cpdf->addForm(0, true);
        }
        $yTop = $this->pageH - $y;
        $yBot = $this->pageH - ($y + $h);
        $ft = \Dompdf\Cpdf::ACROFORM_FIELD_TEXT;
        $ff = $multiline ? \Dompdf\Cpdf::ACROFORM_FIELD_TEXT_MULTILINE : 0;
        try {
            return $this->cpdf->addFormField($ft, $name, $x, $yBot, $x + $w, $yTop, $ff, 10, [0, 0, 0]);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Emits a real Btn checkbox field. Cpdf's `addFormField` does not know
     * about checkbox state, so we drop down to the underlying objects array
     * to set /V /Off, /DV /Off, and /AS /Off as name objects (not strings).
     * Readers with /NeedAppearances = true generate the check mark appearance
     * on toggle.
     */
    private function addCheckboxField($name, $x, $y, $w, $h, $checked = false) {
        $this->cpdf->selectFont($this->font);
        if (!isset($this->cpdf->acroFormId)) {
            $this->cpdf->addForm(0, true);
        }
        $yTop = $this->pageH - $y;
        $yBot = $this->pageH - ($y + $h);
        try {
            $fieldId = $this->cpdf->addFormField(
                \Dompdf\Cpdf::ACROFORM_FIELD_BUTTON,
                $name,
                $x, $yBot, $x + $w, $yTop,
                0,            // Ff: not pushbutton, not radio => checkbox
                10,
                [0, 0, 0]
            );
            if ($fieldId && isset($this->cpdf->objects[$fieldId])) {
                $info = &$this->cpdf->objects[$fieldId]['info'];
                $state = $checked ? '/Yes' : '/Off';
                $info['V']  = $state;
                $info['DV'] = '/Off';
                $info['AS'] = $state;
                // Explicit 1pt border so the empty square is visible before a
                // reader generates the /Yes appearance. When the widget hides
                // (display.hidden) the border hides with it.
                $info['Border'] = '[0 0 1]';
                $info['MK'] = '<< /BC [0.3 0.36 0.44] /BG [1 1 1] >>';
                // Real /AP appearance streams for BOTH states. Adobe honors
                // /NeedAppearances and synthesizes the checkmark, but PDFium
                // (Chrome, Edge, Firefox built-in viewers) does not -- without a
                // baked appearance the box can't be seen or toggled there. o_field
                // emits unknown info keys verbatim, so this writes the nested
                // state dictionary its 'appearance' handler cannot.
                list($yesId, $offId) = $this->checkboxAppearanceIds($w, $h);
                if ($yesId && $offId) {
                    $info['AP'] = '<< /N << /Yes ' . $yesId . ' 0 R /Off ' . $offId . ' 0 R >> >>';
                }
                unset($info);
            }
            return $fieldId;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Wrap text to a maximum pixel width given a font/size.
     */
    private function wrapText($text, $maxWidth, $font, $size) {
        $text = trim(preg_replace('/\s+/', ' ', (string)$text));
        if ($text === '') return [];
        $lines = [];
        $words = explode(' ', $text);
        $current = '';
        foreach ($words as $word) {
            $test = $current === '' ? $word : $current . ' ' . $word;
            $width = $this->canvas->get_text_width($test, $font, $size);
            if ($width > $maxWidth && $current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $test;
            }
        }
        if ($current !== '') $lines[] = $current;
        return $lines;
    }
}
