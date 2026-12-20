<?php
// AssessmentPdfBuilder: Form fields by question type: text, text areas, drop-downs, checkboxes, read-only text,
// signatures and dates. A trait of AssessmentPdfBuilder: methods only; its constants and properties stay on the class.

trait AssessmentPdfBuilderInputs
{
    private function fieldHeightForType($type, $q) {
        switch ($type) {
            case 'textarea':     return 72;
            case 'checkbox':
            case 'button_group_multi':
            case 'radio':
            case 'button_group':
            case 'select':
                $count = is_array($q['options'] ?? null) ? count($q['options']) : 0;
                if ($type === 'select' || $type === 'radio' || $type === 'button_group') {
                    // Rendered as a single combo box
                    return 22;
                }
                if ($count <= 0) return 22;
                return ceil($count / 2) * 22 + 6;
            default: return 22;
        }
    }

    private function drawInputForType($type, $q, $isConditional = false, array $existingNames = []) {
        $x = $this->marginLeft;
        $w = $this->contentW;
        $qid = (int)$q['id'];
        $names = $existingNames;
        $saved = $this->getResponseFor($qid);
        // Coerce simple saved values to a string for single-value fields.
        $savedStr = is_string($saved) ? $saved : '';

        switch ($type) {
            case 'textarea':
                $name = $this->widgetName('q_' . $qid . '_text');
                $fieldId = $this->drawTextArea($x, $this->currentY, $w, 72, $name, $isConditional);
                $this->setFieldValueSafe($fieldId, $savedStr);
                $names[] = $name;
                $this->registerWidgets($qid, 'text', $names);
                $this->currentY += 72;
                break;

            case 'select':
            case 'radio':
            case 'button_group':
                $opts = is_array($q['options'] ?? null) ? array_values($q['options']) : [];
                if (empty($opts)) {
                    $name = $this->widgetName('q_' . $qid . '_text');
                    $fieldId = $this->drawSingleLineInput($x, $this->currentY, $w, 22, $name, '', $savedStr, $isConditional);
                    $names[] = $name;
                    $this->registerWidgets($qid, 'text', $names);
                    $this->currentY += 22;
                } else {
                    $name = 'q_' . $qid . '_choice';
                    $fieldId = $this->drawComboBox($x, $this->currentY, min($w, 360), 22, $name, $opts, $isConditional);
                    $this->setFieldValueSafe($fieldId, $savedStr);
                    $names[] = $name;
                    $this->registerWidgets($qid, 'combo', $names);
                    $this->controllerFields[$qid] = ['name' => $name, 'fieldId' => $fieldId];
                    $this->currentY += 22;
                }
                break;

            case 'checkbox':
            case 'button_group_multi':
                $opts = is_array($q['options'] ?? null) ? array_values($q['options']) : [];
                if (empty($opts)) {
                    $name = $this->widgetName('q_' . $qid . '_text');
                    $fieldId = $this->drawSingleLineInput($x, $this->currentY, $w, 22, $name, '', $savedStr, $isConditional);
                    $names[] = $name;
                    $this->registerWidgets($qid, 'text', $names);
                    $this->currentY += 22;
                } else {
                    $selected = is_array($saved) ? $saved : [];
                    $fieldNames = $this->drawCheckboxGroup($x, $this->currentY, $w, $qid, $opts, $isConditional, $selected);
                    foreach ($fieldNames as $fn) $names[] = $fn;
                    $this->registerWidgets($qid, 'checkbox', $names);
                    $this->currentY += $this->fieldHeightForType($type, $q);
                }
                break;

            case 'file':
                $name = $this->widgetName('q_' . $qid . '_file');
                $fieldId = $this->drawSingleLineInput($x, $this->currentY, $w, 22, $name, 'Reference / filename (attach supporting file separately)', $savedStr, $isConditional);
                $names[] = $name;
                $this->registerWidgets($qid, 'text', $names);
                $this->currentY += 22;
                break;

            case 'date':
                $name = $this->widgetName('q_' . $qid . '_date');
                $fieldId = $this->drawDateInput($x, $this->currentY, 200, 22, $name, $isConditional);
                $this->setFieldValueSafe($fieldId, $savedStr);
                $names[] = $name;
                $this->registerWidgets($qid, 'text', $names);
                $this->currentY += 22;
                break;

            case 'email':
                $name = $this->widgetName('q_' . $qid . '_email');
                $fieldId = $this->drawSingleLineInput($x, $this->currentY, $w, 22, $name, 'name@example.com', $savedStr, $isConditional);
                $names[] = $name;
                $this->registerWidgets($qid, 'text', $names);
                $this->currentY += 22;
                break;

            case 'number':
                $name = $this->widgetName('q_' . $qid . '_number');
                $fieldId = $this->drawSingleLineInput($x, $this->currentY, 220, 22, $name, '', $savedStr, $isConditional);
                $names[] = $name;
                $this->registerWidgets($qid, 'text', $names);
                $this->currentY += 22;
                break;

            case 'text':
            default:
                $name = $this->widgetName('q_' . $qid . '_text');
                $fieldId = $this->drawSingleLineInput($x, $this->currentY, $w, 22, $name, '', $savedStr, $isConditional);
                $names[] = $name;
                $this->registerWidgets($qid, 'text', $names);
                $this->currentY += 22;
                break;
        }
    }

    /**
     * Escape + set a text-field /V. Shared helper so combo boxes, date fields,
     * and textareas don't each re-implement the paren/backslash escape.
     */
    private function setFieldValueSafe($fieldId, $value) {
        if (!$fieldId || $value === null || $value === '') return;
        $safe = strtr((string)$value, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
        try { $this->cpdf->setFormFieldValue($fieldId, $safe); } catch (\Exception $e) { /* no-op */ }
    }

    private function drawLabeledInput($x, $y, $w, $label, $value, $readonly = false) {
        $this->canvas->text($x, $y, strtoupper($label), $this->fontBold, 8, [0.30, 0.36, 0.44]);
        $fy = $y + 12;
        $fieldName = $this->widgetName('vendor_' . preg_replace('/[^a-z0-9]+/i', '_', strtolower($label)));
        $fieldId = $this->drawSingleLineInput($x, $fy, $w, 22, $fieldName, '', $value);
        if ($readonly && $fieldId && isset($this->cpdf->objects[$fieldId])) {
            // Set the AcroForm ReadOnly flag (bit 1 of /Ff) so the value stays
            // visible but the reader refuses edits. Preserves other flags that
            // Cpdf may have already set.
            $info = &$this->cpdf->objects[$fieldId]['info'];
            $existing = isset($info['Ff']) ? (int)$info['Ff'] : 0;
            $info['Ff'] = $existing | \Dompdf\Cpdf::ACROFORM_FIELD_READONLY;
            unset($info);
        }
        return $fieldId;
    }

    private function drawSingleLineInput($x, $y, $w, $h, $name, $placeholder = '', $value = '', $isConditional = false) {
        if (!$isConditional) {
            // Canvas background is page content and cannot be hidden via JS,
            // so skip it for conditional fields and paint the box on the
            // widget itself (see below).
            $this->canvas->filled_rectangle($x, $y, $w, $h, [0.98, 0.98, 0.99]);
            $this->canvas->rectangle($x, $y, $w, $h, $this->borderColor, 0.6);
        }
        $fieldId = $this->addTextField($name, $x, $y, $w, $h, false);
        if ($isConditional) $this->applyInputChrome($fieldId);
        if ($value !== '' && $fieldId) {
            $safe = strtr($value, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
            $this->cpdf->setFormFieldValue($fieldId, $safe);
        }
        if (!$isConditional && $placeholder !== '' && $value === '') {
            $this->canvas->text($x + 5, $y + 7, $placeholder, $this->fontItalic, 9, [0.65, 0.65, 0.65]);
        }
        return $fieldId;
    }

    private function drawTextArea($x, $y, $w, $h, $name, $isConditional = false) {
        if (!$isConditional) {
            $this->canvas->filled_rectangle($x, $y, $w, $h, [0.98, 0.98, 0.99]);
            $this->canvas->rectangle($x, $y, $w, $h, $this->borderColor, 0.6);
        }
        $fieldId = $this->addTextField($name, $x, $y, $w, $h, true);
        if ($isConditional) $this->applyInputChrome($fieldId);
        return $fieldId;
    }

    private function drawComboBox($x, $y, $w, $h, $name, array $options, $isConditional = false) {
        if (!$isConditional) {
            $this->canvas->filled_rectangle($x, $y, $w, $h, [0.98, 0.98, 0.99]);
            $this->canvas->rectangle($x, $y, $w, $h, $this->borderColor, 0.6);
            // Dropdown arrow glyph drawn on canvas (readers draw one too,
            // but this guarantees visibility when no appearance stream is set).
            $arrowX = $x + $w - 14;
            $arrowY = $y + $h/2 - 2;
            $this->canvas->polygon(
                [$arrowX, $arrowY, $arrowX + 8, $arrowY, $arrowX + 4, $arrowY + 5],
                [0.35, 0.35, 0.4], null, [], true
            );
        }

        $this->cpdf->selectFont($this->font);
        if (!isset($this->cpdf->acroFormId)) {
            $this->cpdf->addForm(0, true);
        }
        $yTop = $this->pageH - $y;
        $yBot = $this->pageH - ($y + $h);
        $ft = \Dompdf\Cpdf::ACROFORM_FIELD_CHOICE;
        $ff = \Dompdf\Cpdf::ACROFORM_FIELD_CHOICE_COMBO | \Dompdf\Cpdf::ACROFORM_FIELD_CHOICE_EDIT;
        try {
            $id = $this->cpdf->addFormField($ft, $name, $x, $yBot, $x + $w, $yTop, $ff, 10, [0, 0, 0]);
            $choices = array_merge([''], array_map('strval', $options));
            $this->cpdf->setFormFieldOpt($id, $choices);
            if ($isConditional) $this->applyInputChrome($id);
            return $id;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Paints a 0.6pt grey border + light-grey fill on the widget itself. Used
     * for conditional inputs so the chrome hides/shows with the widget.
     */
    private function applyInputChrome($fieldId) {
        if (!$fieldId || !isset($this->cpdf->objects[$fieldId])) return;
        $info = &$this->cpdf->objects[$fieldId]['info'];
        $info['Border'] = '[0 0 0.6]';
        $info['MK'] = '<< /BC [0.7 0.7 0.7] /BG [0.98 0.98 0.99] >>';
        unset($info);
    }

    /**
     * Renders a group of real Btn checkboxes. Each checkbox is a separate
     * AcroForm field with a unique name so the reader toggles it independently.
     * When $isConditional is true, the option labels render as read-only form
     * fields so they hide alongside their checkboxes.
     * Returns an array of generated field names (checkboxes + optionally labels).
     */
    private function drawCheckboxGroup($x, $y, $w, $qid, array $options, $isConditional = false, array $selectedValues = []) {
        $cols = 2;
        $colW = ($w - 10) / $cols;
        $rowH = 22;
        $col = 0; $row = 0;
        $names = [];
        $controllerOpts = [];
        // Normalise selected values for a case-insensitive comparison
        $selectedNorm = array_map(function($v) { return strtolower(trim((string)$v)); }, $selectedValues);
        foreach ($options as $idx => $opt) {
            $cx = $x + $col * ($colW + 10);
            $cy = $y + $row * $rowH;

            $boxSize = 12;
            $boxX = $cx;
            $boxY = $cy + 3;

            // The widget itself paints a 1pt border via /Border + /MK /BC so
            // the empty checkbox visual appears/disappears with the field.
            $fieldName = 'q_' . $qid . '_cb_' . $idx;
            $isChecked = in_array(strtolower(trim((string)$opt)), $selectedNorm, true);
            $cbId = $this->addCheckboxField($fieldName, $boxX, $boxY, $boxSize, $boxSize, $isChecked);
            $names[] = $fieldName;
            // Record each option so a dependent question can key off a specific
            // checked value (conditional show/hide for multi-select parents).
            $controllerOpts[] = ['value' => (string)$opt, 'name' => $fieldName, 'fieldId' => $cbId];

            $label = (string)$opt;
            $labelMaxW = $colW - $boxSize - 10;
            if ($isConditional) {
                $labelName = $this->drawReadOnlyText(
                    $boxX + $boxSize + 6, $cy + 3, $labelMaxW, 14,
                    $label, $this->font, 9, $this->textColor
                );
                if ($labelName) $names[] = $labelName;
            } else {
                $labelLines = $this->wrapText($label, $labelMaxW, $this->font, 9);
                if (!empty($labelLines)) {
                    $this->canvas->text($boxX + $boxSize + 6, $cy + 6, $labelLines[0], $this->font, 9, $this->textColor);
                }
            }

            $col++;
            if ($col >= $cols) { $col = 0; $row++; }
        }
        $this->checkboxControllers[$qid] = $controllerOpts;
        return $names;
    }

    /**
     * Borderless read-only text field used as a "label widget" so conditional
     * questions can hide their labels along with their inputs. When $bgColor is
     * provided, it paints a filled background via /MK /BG (used for section
     * header bars).
     */
    private function drawReadOnlyText($x, $y, $w, $h, $text, $font, $size, $color = null, $align = 'left', $bgColor = null) {
        if ($color === null) $color = $this->textColor;
        $this->cpdf->selectFont($font);
        if (!isset($this->cpdf->acroFormId)) {
            $this->cpdf->addForm(0, true);
        }
        $yTop = $this->pageH - $y;
        $yBot = $this->pageH - ($y + $h);
        $ft = \Dompdf\Cpdf::ACROFORM_FIELD_TEXT;
        $ff = \Dompdf\Cpdf::ACROFORM_FIELD_READONLY | \Dompdf\Cpdf::ACROFORM_FIELD_TEXT_MULTILINE;
        $name = $this->widgetName('lbl');
        try {
            $fieldId = $this->cpdf->addFormField($ft, $name, $x, $yBot, $x + $w, $yTop, $ff, $size, $color);
            $this->lastFieldId = $fieldId;
            if ($fieldId && isset($this->cpdf->objects[$fieldId])) {
                // Cpdf::o_field writes /V ($v) without escaping, so any
                // unbalanced parens in $text would break the PDF literal. Belt
                // and suspenders: escape both parens + backslashes here.
                $safe = strtr($text, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
                $this->cpdf->setFormFieldValue($fieldId, $safe);
                $info = &$this->cpdf->objects[$fieldId]['info'];
                $info['Border'] = '[0 0 0]';
                if ($bgColor !== null) {
                    $info['MK'] = '<< /BG [' . sprintf('%.3F %.3F %.3F', $bgColor[0], $bgColor[1], $bgColor[2]) . '] >>';
                }
                unset($info);
            }
            return $name;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function drawSignatureBlock() {
        $this->ensureSpace(210);
        $this->currentY += 6;
        $this->canvas->filled_rectangle($this->marginLeft, $this->currentY, $this->contentW, 22, [0.20, 0.25, 0.32]);
        $this->canvas->text($this->marginLeft + 10, $this->currentY + 6, 'CERTIFICATION AND SIGNATURE', $this->fontBold, 11, $this->headerInk);
        $this->currentY += 28;

        $cert = 'I certify that the information provided in this assessment is true, complete, and accurate to the best of my knowledge.';
        $certLines = $this->wrapText($cert, $this->contentW, $this->font, 9);
        foreach ($certLines as $line) {
            $this->canvas->text($this->marginLeft, $this->currentY, $line, $this->font, 9, $this->textColor);
            $this->currentY += 12;
        }
        $this->currentY += 10;

        $halfW = ($this->contentW - 14) / 2;
        $this->drawLabeledInput($this->marginLeft, $this->currentY, $halfW, 'Authorized Signer Name', '');
        $this->drawLabeledInput($this->marginLeft + $halfW + 14, $this->currentY, $halfW, 'Title', '');
        $this->currentY += 38;

        // Primary signature: a typed-name TEXT field that every PDF viewer can
        // complete. Browser viewers (Chrome/Edge/Firefox) cannot apply a digital
        // or ink signature, so this typed field -- paired with the certification
        // statement above -- is what makes the form signable anywhere. Always
        // visible.
        $sigLabelY = $this->currentY;
        $this->canvas->text($this->marginLeft, $sigLabelY, 'SIGNATURE (TYPE FULL NAME)', $this->fontBold, 8, [0.30, 0.36, 0.44]);
        $this->drawSingleLineInput($this->marginLeft, $sigLabelY + 12, $halfW, 26, $this->widgetName('typed_signature'), '');

        // DATE SIGNED -- Adobe-only. Rendered as hideable widgets (label + field)
        // that ship Hidden. Acrobat/Reader run the reveal JS in finalize() and
        // expose the field with its calendar date picker; browser viewers, which
        // run no PDF JS and can't offer a picker, simply never show it.
        $dateLabelName = $this->drawReadOnlyText(
            $this->marginLeft + $halfW + 14, $sigLabelY, $halfW, 12,
            'DATE SIGNED (ADOBE ACROBAT / READER)', $this->fontBold, 8, [0.30, 0.36, 0.44]
        );
        $this->markAdobeOnly($dateLabelName, $this->lastFieldId);
        $dateName = $this->widgetName('date_signed');
        $dateId = $this->drawDateInput($this->marginLeft + $halfW + 14, $sigLabelY + 12, $halfW, 26, $dateName, true);
        $this->markAdobeOnly($dateName, $dateId);

        $this->currentY = $sigLabelY + 12 + 26 + 16;

        // DIGITAL SIGNATURE -- Adobe-only, same hide-in-browser treatment: a
        // hideable label + a real /Sig field, both shipped Hidden and revealed
        // only by Acrobat's JS.
        $this->ensureSpace(70);
        $digLabelY = $this->currentY;
        $digLabelName = $this->drawReadOnlyText(
            $this->marginLeft, $digLabelY, $halfW, 12,
            'DIGITAL SIGNATURE (ADOBE ACROBAT / READER ONLY)', $this->fontBold, 8, [0.30, 0.36, 0.44]
        );
        $this->markAdobeOnly($digLabelName, $this->lastFieldId);
        $sigFieldY = $digLabelY + 12;
        $sigH = 44;
        $sigId = $this->drawSignatureField($this->marginLeft, $sigFieldY, $halfW, $sigH, 'authorized_signature');
        $this->markAdobeOnly('authorized_signature', $sigId);

        $this->currentY = $sigFieldY + $sigH + 10;
    }

    /**
     * Real PDF signature field. Readers expose this as a digital-signing target.
     * Chrome is painted on the widget itself (border/fill via /MK) rather than
     * on the page canvas, so the field can be hidden cleanly in browser viewers
     * (see markAdobeOnly) without leaving an orphaned box behind.
     */
    private function drawSignatureField($x, $y, $w, $h, $name) {
        $this->cpdf->selectFont($this->font);
        if (!isset($this->cpdf->acroFormId)) {
            $this->cpdf->addForm(0, true);
        }
        $yTop = $this->pageH - $y;
        $yBot = $this->pageH - ($y + $h);
        try {
            $id = $this->cpdf->addFormField(
                \Dompdf\Cpdf::ACROFORM_FIELD_SIG,
                $name,
                $x, $yBot, $x + $w, $yTop,
                0, 10, [0, 0, 0]
            );
            if ($id && isset($this->cpdf->objects[$id])) {
                $this->cpdf->objects[$id]['info']['Border'] = '[0 0 0.6]';
                $this->cpdf->objects[$id]['info']['MK'] = '<< /BC [0.7 0.7 0.7] /BG [0.98 0.98 0.99] >>';
            }
            return $id;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Text field with Acrobat's AFDate_KeystrokeEx / AFDate_FormatEx attached so
     * the field renders with Acrobat's date picker UI and validates input.
     * Other readers treat it as a free-text field with the MM/DD/YYYY hint.
     */
    private function drawDateInput($x, $y, $w, $h, $name, $isConditional = false) {
        if (!$isConditional) {
            $this->canvas->filled_rectangle($x, $y, $w, $h, [0.98, 0.98, 0.99]);
            $this->canvas->rectangle($x, $y, $w, $h, $this->borderColor, 0.6);
            $this->canvas->text($x + 5, $y + 7, 'MM/DD/YYYY', $this->fontItalic, 9, [0.65, 0.65, 0.65]);
            // Calendar glyph on the right edge (visual hint only)
            $iconX = $x + $w - 18;
            $iconY = $y + 4;
            $this->canvas->rectangle($iconX, $iconY, 14, 14, [0.30, 0.36, 0.44], 0.7);
            $this->canvas->filled_rectangle($iconX, $iconY, 14, 4, [0.30, 0.36, 0.44]);
        }

        $fieldId = $this->addTextField($name, $x, $y, $w, $h, false);
        if ($fieldId && isset($this->cpdf->objects[$fieldId])) {
            $aa = '<< /K << /Type /Action /S /JavaScript /JS (AFDate_KeystrokeEx("mm/dd/yyyy");) >> '
                . '/F << /Type /Action /S /JavaScript /JS (AFDate_FormatEx("mm/dd/yyyy");) >> >>';
            $this->cpdf->objects[$fieldId]['info']['AA'] = $aa;
            if ($isConditional) $this->applyInputChrome($fieldId);
        }
        return $fieldId;
    }
}
