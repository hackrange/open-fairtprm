<?php
// AssessmentPdfBuilder: Finishing the PDF: the show/hide script, widgets and checkbox appearances. A trait of
// AssessmentPdfBuilder: methods only; its constants and properties stay on the class.

trait AssessmentPdfBuilderFinalize
{
    /**
     * After all widgets have been laid down, emit document-level JavaScript that
     * (a) defines refreshDependencies(), (b) wires each controller combo box to
     * re-run it on value change, and (c) executes it once at open so the
     * initial state matches the data prefilled on the form.
     */
    public function finalize() {
        // Reveal the Adobe-only widgets (digital signature + date signed). They
        // ship Hidden so browser PDF viewers -- which execute no PDF JavaScript
        // -- never show them; Acrobat/Reader run this and make them visible.
        if (!empty($this->adobeOnlyFields)) {
            $reveal  = "var _AO = " . json_encode(array_values($this->adobeOnlyFields)) . ";\n";
            $reveal .= "for (var i=0;i<_AO.length;i++){ try { this.getField(_AO[i]).display = display.visible; } catch(e) {} }\n";
            $this->cpdf->addJavascript($reveal);
        }

        if (empty($this->dependencies) ||
            (empty($this->controllerFields) && empty($this->checkboxControllers))) {
            return;
        }

        // Per-question dependency rules. A dependent whose parent is a single-
        // choice dropdown gets a 'combo' rule (match the controller's value). A
        // dependent whose parent is a MULTI-select gets a 'cb' rule keyed to the
        // specific option's checkbox (e.g. show "Other AI Providers" only when
        // the "Others" box is checked), or 'cbany' when it depends on any answer.
        // An empty expected-value means "show whenever the parent has an answer".
        $questionRules = [];
        foreach ($this->dependencies as $parentQid => $dependents) {
            $isCombo = isset($this->controllerFields[$parentQid]);
            $isCb    = isset($this->checkboxControllers[$parentQid]);
            if (!$isCombo && !$isCb) continue;
            foreach ($dependents as $dep) {
                $depQid = (int)$dep['qid'];
                if (!isset($this->questionWidgets[$depQid])) continue;
                $wanted = array_map('strtolower', $dep['values']);
                if ($isCombo) {
                    $questionRules[$depQid] = [
                        'kind'       => 'combo',
                        'controller' => $this->controllerFields[$parentQid]['name'],
                        'values'     => $wanted,
                        'parent'     => (int)$parentQid,
                    ];
                    continue;
                }
                $optsMap  = $this->checkboxControllers[$parentQid];
                $allNames = array_values(array_map(function ($o) { return $o['name']; }, $optsMap));
                $fields = [];
                foreach ($optsMap as $o) {
                    if (in_array(strtolower(trim((string)$o['value'])), $wanted, true)) $fields[] = $o['name'];
                }
                // No wanted value, or none of them is an option: any checked box.
                $questionRules[$depQid] = [
                    'kind'   => 'cbany',
                    'fields' => ($wanted && $fields) ? $fields : $allNames,
                    'parent' => (int)$parentQid,
                ];
            }
        }

        // qid => widget field names
        $questionWidgets = [];
        foreach ($this->questionWidgets as $qid => $info) {
            if (!empty($info['fields'])) $questionWidgets[(int)$qid] = array_values($info['fields']);
        }

        // sectionIdx => {header_widgets, question_ids}
        $sections = [];
        foreach ($this->sectionWidgets as $idx => $widgets) {
            if (empty($widgets)) continue;
            $qids = $this->sectionQuestionIds[$idx] ?? [];
            $sections[] = [
                'headers' => array_values($widgets),
                'qids'    => array_values($qids),
            ];
        }

        if (empty($questionRules) && empty($sections)) return;

        $payload = [
            'rules'    => $questionRules,
            'widgets'  => $questionWidgets,
            'sections' => $sections,
        ];

        $js = "var _DEP = " . json_encode($payload) . ";\n";
        $js .= "function _dset(names, show) { for (var i=0;i<names.length;i++){ try { this.getField(names[i]).display = show ? display.visible : display.hidden; } catch(e) {} } }\n";
        $js .= "function refreshDependencies() {\n";
        // Compute visibility per question
        $js .= "  var vis = {};\n";
        $js .= "  for (var qid in _DEP.widgets) vis[qid] = true;\n";
        // Own match first, then AND with the parent's visibility, repeated so a
        // chain collapses when an earlier answer changes (as on the web form).
        $js .= "  var own = {};\n";
        $js .= "  for (var qid in _DEP.rules) {\n";
        $js .= "    var r = _DEP.rules[qid]; var show = false; var v;\n";
        $js .= "    if (r.kind === 'combo') { v=''; try { v = this.getField(r.controller).value || ''; } catch(e) {}\n";
        $js .= "      v = String(v); show = (v !== '' && v !== 'Off') && (r.values.length === 0 || r.values.indexOf(v.toLowerCase()) !== -1); }\n";
        $js .= "    else if (r.kind === 'cbany') { for (var k=0;k<r.fields.length;k++){ var vv='Off'; try { vv = this.getField(r.fields[k]).value; } catch(e) {} if (vv !== 'Off' && vv !== '' && vv != null) { show = true; break; } } }\n";
        $js .= "    own[qid] = show; vis[qid] = show;\n";
        $js .= "  }\n";
        $js .= "  for (var pass=0; pass<25; pass++) { var ch=false;\n";
        $js .= "    for (var qid in _DEP.rules) { var p = _DEP.rules[qid].parent; var nv = own[qid] && (vis[p] !== false);\n";
        $js .= "      if (nv !== vis[qid]) { vis[qid] = nv; ch = true; } }\n";
        $js .= "    if (!ch) break; }\n";
        // Apply widget visibility
        $js .= "  for (var qid in _DEP.widgets) _dset(_DEP.widgets[qid], vis[qid]);\n";
        // Section visibility: visible if any contained question is visible OR
        // the section contains a question that has no dependency rule.
        $js .= "  for (var i=0;i<_DEP.sections.length;i++) {\n";
        $js .= "    var s = _DEP.sections[i]; var any = false;\n";
        $js .= "    for (var j=0;j<s.qids.length;j++) { if (vis[s.qids[j]]) { any = true; break; } }\n";
        $js .= "    _dset(s.headers, any || s.qids.length === 0);\n";
        $js .= "  }\n";
        $js .= "}\n";
        $js .= "refreshDependencies();\n";

        $this->cpdf->addJavascript($js);

        // Attach per-controller 'on value change' action so the graph refreshes
        // whenever a dropdown answer is picked.
        foreach ($this->controllerFields as $parentQid => $ctrl) {
            if (empty($this->hasDependents[$parentQid])) continue;
            $fieldId = $ctrl['fieldId'] ?? null;
            if (!$fieldId) continue;
            if (!isset($this->cpdf->objects[$fieldId])) continue;
            // Defer the refresh via app.setTimeOut so Validate / Blur / Keystroke
            // all fire AFTER the new value has been committed -- otherwise
            // getField().value still returns the previous answer on combo boxes.
            $js = 'app.setTimeOut("refreshDependencies();", 10);';
            $action = '<< /K << /Type /Action /S /JavaScript /JS (' . $js . ') >> '
                    . '/V << /Type /Action /S /JavaScript /JS (' . $js . ') >> '
                    . '/F << /Type /Action /S /JavaScript /JS (' . $js . ') >> '
                    . '/Bl << /Type /Action /S /JavaScript /JS (' . $js . ') >> >>';
            $this->cpdf->objects[$fieldId]['info']['AA'] = $action;
        }

        // Same 'on change' refresh for MULTI-select controllers: toggling any of
        // their checkboxes re-evaluates dependents. MouseUp (/U) fires after the
        // toggle is committed.
        foreach ($this->checkboxControllers as $parentQid => $optsMap) {
            if (empty($this->hasDependents[$parentQid])) continue;
            $cbJs = 'app.setTimeOut("refreshDependencies();", 10);';
            $action = '<< /U << /Type /Action /S /JavaScript /JS (' . $cbJs . ') >> '
                    . '/Fo << /Type /Action /S /JavaScript /JS (' . $cbJs . ') >> '
                    . '/Bl << /Type /Action /S /JavaScript /JS (' . $cbJs . ') >> >>';
            foreach ($optsMap as $o) {
                $fid = $o['fieldId'] ?? null;
                if (!$fid || !isset($this->cpdf->objects[$fid])) continue;
                $this->cpdf->objects[$fid]['info']['AA'] = $action;
            }
        }
    }

    // ------------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------------

    private function registerWidgets($qid, $type, array $fields) {
        $this->questionWidgets[$qid] = ['type' => $type, 'fields' => $fields];
    }

    /**
     * Mark a widget as Adobe-only: set the annotation Hidden flag (/F bit 2) so
     * it does not render in browser PDF viewers, and register its field name so
     * finalize()'s reveal JavaScript (which only Adobe executes) can show it.
     */
    private function markAdobeOnly($name, $fieldId) {
        if ($fieldId && isset($this->cpdf->objects[$fieldId])) {
            $this->cpdf->objects[$fieldId]['info']['F'] = 2; // Hidden
        }
        if ($name) $this->adobeOnlyFields[] = $name;
    }

    /**
     * Return [yesXObjId, offXObjId] for the shared checkbox appearance streams,
     * building them on first use. Returns [null, null] if the Cpdf build can't
     * create the XObjects (defensive -- the caller then falls back to the
     * NeedAppearances behavior).
     */
    private function checkboxAppearanceIds($w, $h) {
        if ($this->cbAppYes === null || $this->cbAppOff === null) {
            $this->cbAppYes = $this->makeCheckAppearance($w, $h, true);
            $this->cbAppOff = $this->makeCheckAppearance($w, $h, false);
        }
        return [$this->cbAppYes, $this->cbAppOff];
    }

    /**
     * Create a Form XObject appearance stream for a checkbox state. Both states
     * paint a white box with a dark border; the checked state adds a green tick.
     * Coordinates are in the appearance's own bottom-left origin bbox.
     */
    private function makeCheckAppearance($w, $h, $checked) {
        try {
            $id = $this->cpdf->addXObject('Form', 0, 0, $w, $h);
        } catch (\Exception $e) {
            return null;
        }
        if (!$id || !isset($this->cpdf->objects[$id])) {
            return null;
        }
        $c  = "q\n";
        $c .= sprintf("1 1 1 rg 0 0 %.2F %.2F re f\n", $w, $h);
        $c .= sprintf("0.30 0.36 0.44 RG 1 w 0.5 0.5 %.2F %.2F re S\n", $w - 1, $h - 1);
        if ($checked) {
            // A tick from lower-left to a peak on the right.
            $c .= sprintf(
                "0 0.45 0 RG 1.6 w %.2F %.2F m %.2F %.2F l %.2F %.2F l S\n",
                $w * 0.22, $h * 0.52,
                $w * 0.42, $h * 0.28,
                $w * 0.80, $h * 0.78
            );
        }
        $c .= "Q";
        $this->cpdf->objects[$id]['c'] = $c;
        return $id;
    }
}
