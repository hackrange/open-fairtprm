<?php
// AssessmentPdfBuilder: Existing responses, conditional question dependencies, and drawing the header, footer, intro,
// sections and questions. A trait of AssessmentPdfBuilder: methods only; its constants and properties stay on the
// class.

trait AssessmentPdfBuilderLayout
{
    public function setExistingResponses(array $responses) {
        $this->existingResponses = $responses;
    }

    /**
     * Extract a saved response value for a given question id. Multi-select
     * answers are stored as a JSON array -- for those, returns an array of
     * string values. Everything else comes back as a trimmed string.
     */
    private function getResponseFor($qid) {
        $r = $this->existingResponses[$qid] ?? null;
        if (!$r) return null;
        $raw = $r['response_value'] ?? '';
        if ($raw === '' || $raw === null) return null;
        // Multi-select responses are JSON arrays of selected option strings.
        if (is_string($raw) && strlen($raw) > 0 && ($raw[0] === '[' || $raw[0] === '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) return $decoded;
        }
        return (string)$raw;
    }

    public function registerDependencies(array $sections) {
        foreach ($sections as $section) {
            foreach (($section['questions'] ?? []) as $q) {
                $qid = (int)$q['id'];
                $summary = trim(strip_tags($q['question_text'] ?? ''));
                // Keep the full question text; drawQuestion will wrap long
                // conditional hints onto as many lines as needed.
                $summary = preg_replace('/\s+/', ' ', $summary);
                $this->questionSummaries[$qid] = $summary;

                $parent = !empty($q['depends_on_question_id']) ? (int)$q['depends_on_question_id'] : 0;
                if ($parent > 0) {
                    $this->dependencies[$parent][] = [
                        'qid'    => $qid,
                        // One value, or several meaning "any of" (JSON array).
                        'values' => VendorAssessmentService::dependsValues($q['depends_on_value'] ?? ''),
                    ];
                    $this->parentOf[$qid] = $parent;
                    $this->hasDependents[$parent] = true;
                }
            }
        }
    }

    public function startDocument() {
        // Request NeedAppearances so modern PDF readers paint the form visuals
        // (important so users can save completed forms with state preserved).
        if (!isset($this->cpdf->acroFormId)) {
            $this->cpdf->addForm(0, true);
        }
        $this->drawHeader();
        $this->drawFooter();
        $this->currentY = $this->marginTop + 110;
    }

    private function drawHeader() {
        $headerHeight = 85;
        $this->canvas->filled_rectangle(0, 0, $this->pageW, $headerHeight, $this->primaryColor);

        $title = 'Vendor Security Assessment';
        $subtitle = $this->templateName;
        $this->canvas->text(
            $this->marginLeft + 180, 30, $title,
            $this->fontBold, 18, $this->headerInk
        );
        $this->canvas->text(
            $this->marginLeft + 180, 55, $subtitle,
            $this->font, 11, [0.92, 0.96, 0.97]
        );

        if ($this->logoPath && is_file($this->logoPath)) {
            $size = @getimagesize($this->logoPath);
            if ($size) {
                list($iw, $ih) = $size;
                $maxH = 50; $maxW = 160;
                $ratio = $iw / $ih;
                $h = $maxH;
                $w = $h * $ratio;
                if ($w > $maxW) { $w = $maxW; $h = $w / $ratio; }
                $x = $this->marginLeft;
                $y = ($headerHeight - $h) / 2;
                try {
                    $this->canvas->image($this->logoPath, $x, $y, $w, $h, 'normal');
                } catch (\Exception $e) { /* ignore logo errors */ }
            }
        }

        $this->canvas->filled_rectangle(0, $headerHeight, $this->pageW, 3, [0.20, 0.25, 0.32]);
    }

    private function drawFooter() {
        $y = $this->pageH - 38;
        $this->canvas->line(
            $this->marginLeft, $y, $this->pageW - $this->marginRight, $y,
            $this->borderColor, 0.5
        );
        $footerText = $this->companyName . '  -  Confidential';
        $this->canvas->text($this->marginLeft, $y + 10, $footerText, $this->font, 8, $this->mutedColor);

        $right = 'Page ' . $this->pageNum;
        $w = $this->canvas->get_text_width($right, $this->font, 8);
        $this->canvas->text($this->pageW - $this->marginRight - $w, $y + 10, $right, $this->font, 8, $this->mutedColor);

        $generated = 'Generated ' . date('M j, Y');
        $gw = $this->canvas->get_text_width($generated, $this->font, 8);
        $this->canvas->text(($this->pageW - $gw) / 2, $y + 10, $generated, $this->font, 8, $this->mutedColor);
    }

    public function drawVendorInfoBlock(array $fields) {
        $x = $this->marginLeft;
        $labelY = $this->currentY;

        $this->canvas->filled_rectangle($x, $labelY, $this->contentW, 22, [0.20, 0.25, 0.32]);
        $this->canvas->text($x + 10, $labelY + 6, 'VENDOR INFORMATION', $this->fontBold, 11, $this->headerInk);
        $this->currentY += 32;

        $colW = ($this->contentW - 14) / 2;
        $rowH = 38;
        $col = 0;
        foreach ($fields as $label => $value) {
            $cx = $x + ($col === 0 ? 0 : $colW + 14);
            $cy = $this->currentY;
            // Reference is the assessment UUID that the importer matches
            // against -- lock it so a signer can't accidentally overwrite it.
            $readonly = (strcasecmp($label, 'Reference') === 0);
            $this->drawLabeledInput($cx, $cy, $colW, $label, $value, $readonly);
            $col++;
            if ($col >= 2) { $col = 0; $this->currentY += $rowH; }
        }
        if ($col !== 0) $this->currentY += $rowH;
        $this->currentY += 8;
    }

    public function drawIntroBlock($description) {
        $this->ensureSpace(60);
        $desc = trim(strip_tags($description));
        if ($desc === '') return;
        $lines = $this->wrapText($desc, $this->contentW - 16, $this->font, 10);
        $padding = 10;
        $height = ($padding * 2) + (count($lines) * 14);
        $this->canvas->filled_rectangle($this->marginLeft, $this->currentY, $this->contentW, $height, $this->accentBg);
        $this->canvas->rectangle($this->marginLeft, $this->currentY, $this->contentW, $height, $this->borderColor, 0.5);
        $ty = $this->currentY + $padding + 4;
        foreach ($lines as $line) {
            $this->canvas->text($this->marginLeft + $padding, $ty, $line, $this->font, 10, $this->textColor);
            $ty += 14;
        }
        $this->currentY += $height + 12;
    }

public function drawSectionHeader($num, $name, $description = '') {
        $this->ensureSpace(60);
        $this->currentSectionIdx++;
        $idx = $this->currentSectionIdx;
        $this->sectionWidgets[$idx] = [];
        $this->sectionQuestionIds[$idx] = [];

        // Header bar: read-only text field with the primary color as BG so we
        // can hide it alongside its questions when the controller disagrees.
        $label = 'PART ' . $num . ' -- ' . strtoupper($name);
        $barName = $this->drawReadOnlyText(
            $this->marginLeft, $this->currentY, $this->contentW, 22,
            $label, $this->fontBold, 11, $this->headerInk,
            'left', $this->primaryColor
        );
        if ($barName) $this->sectionWidgets[$idx][] = $barName;
        $this->currentY += 28;

        $desc = trim(strip_tags($description ?? ''));
        if ($desc !== '') {
            $lines = $this->wrapText($desc, $this->contentW, $this->fontItalic, 9);
            $h = count($lines) * 12;
            $text = implode("\n", $lines);
            $descName = $this->drawReadOnlyText(
                $this->marginLeft, $this->currentY, $this->contentW, $h,
                $text, $this->fontItalic, 9, $this->mutedColor
            );
            if ($descName) $this->sectionWidgets[$idx][] = $descName;
            $this->currentY += $h + 4;
        }
    }

    public function drawQuestion($q) {
        $questionText = trim(strip_tags($q['question_text'] ?? ''));
        $helpText = trim(strip_tags($q['help_text'] ?? ''));
        $type = $q['question_type'] ?? 'text';
        $required = !empty($q['is_required']);
        $qid = (int)$q['id'];
        $isConditional = !empty($q['depends_on_question_id']);

        // Remember this question belongs to the current section so aggregate
        // section hiding can check it later.
        if ($this->currentSectionIdx >= 0) {
            $this->sectionQuestionIds[$this->currentSectionIdx][] = $qid;
        }

        $labelLines = $this->wrapText($questionText . ($required ? ' *' : ''), $this->contentW, $this->fontBold, 10);
        $helpLines = $helpText ? $this->wrapText($helpText, $this->contentW, $this->fontItalic, 9) : [];

        $condHint = '';
        if ($isConditional) {
            $parentQid = (int)$q['depends_on_question_id'];
            $parentSummary = $this->questionSummaries[$parentQid] ?? 'the previous question';
            $condVals = VendorAssessmentService::dependsValues($q['depends_on_value'] ?? '');
            $condHint = $condVals
                ? sprintf('Only applies when "%s" is answered "%s".', $parentSummary, implode('" or "', $condVals))
                : sprintf('Only applies when "%s" is answered.', $parentSummary);
        }
        $condLines = $condHint ? $this->wrapText($condHint, $this->contentW, $this->fontItalic, 8) : [];

        $fieldHeight = $this->fieldHeightForType($type, $q);
        $labelBlockH = count($labelLines) * 13;
        $condBlockH = count($condLines) * 11;
        $helpBlockH = count($helpLines) * 12;
        $blockHeight = $labelBlockH + $condBlockH + $helpBlockH + $fieldHeight + 14;
        $this->ensureSpace($blockHeight);

        // Widgets belonging to this question that should hide/show together.
        $questionFieldNames = [];

        if ($isConditional) {
            if (!empty($labelLines)) {
                $name = $this->drawReadOnlyText(
                    $this->marginLeft, $this->currentY, $this->contentW, $labelBlockH,
                    implode("\n", $labelLines), $this->fontBold, 10, $this->textColor
                );
                if ($name) $questionFieldNames[] = $name;
                $this->currentY += $labelBlockH;
            }
            if (!empty($condLines)) {
                $name = $this->drawReadOnlyText(
                    $this->marginLeft, $this->currentY, $this->contentW, $condBlockH,
                    implode("\n", $condLines), $this->fontItalic, 8, [0.55, 0.35, 0.08]
                );
                if ($name) $questionFieldNames[] = $name;
                $this->currentY += $condBlockH;
            }
            if (!empty($helpLines)) {
                $name = $this->drawReadOnlyText(
                    $this->marginLeft, $this->currentY, $this->contentW, $helpBlockH,
                    implode("\n", $helpLines), $this->fontItalic, 9, $this->mutedColor
                );
                if ($name) $questionFieldNames[] = $name;
                $this->currentY += $helpBlockH;
            }
        } else {
            foreach ($labelLines as $line) {
                $this->canvas->text($this->marginLeft, $this->currentY, $line, $this->fontBold, 10, $this->textColor);
                $this->currentY += 13;
            }
            foreach ($helpLines as $line) {
                $this->canvas->text($this->marginLeft, $this->currentY, $line, $this->fontItalic, 9, $this->mutedColor);
                $this->currentY += 12;
            }
        }

        $this->currentY += 2;
        $this->drawInputForType($type, $q, $isConditional, $questionFieldNames);
        $this->currentY += 10;
    }
}
