<?php /*
   includes/admin/email.php: The template editor script: branding preview, the visual editor (Jodit), tabs and provider presets.
   Included in place; runs in the page's scope.
*/ ?>
<?php
// Branding colors for the visual preview in the editor
$emailBranding = EmailService::getEmailBrandingVars();
?>
<script nonce="<?php echo cspNonce(); ?>">
// Branding colors for visual preview in editor
var emailBranding = {
    header_color: <?php echo json_encode($emailBranding['header_color']); ?>,
    button_color: <?php echo json_encode($emailBranding['button_color']); ?>,
    footer_color: <?php echo json_encode($emailBranding['footer_color']); ?>,
    system_title: <?php echo json_encode($emailBranding['system_title']); ?>,
    logo_img: <?php echo json_encode($emailBranding['logo_img']); ?>
};

// Visual editors by textarea id, made when a template panel opens.
var emailEditors = {};
// What surrounds the body of a whole-document template, by textarea id (see initEmailEditor).
var emailDocParts = {};

// The full HTML of a template that is open in the visual editor.
function emailEditorHtml(id) {
    var p = emailDocParts[id] || { head: '', tail: '', tbody: true };
    emailEditors[id].synchronizeValues();
    var body = restoreTableTokens(emailEditors[id].value);
    // Browsers add <tbody> to every table they parse. A template written without it is given back without it.
    if (!p.tbody) body = body.replace(/<\/?tbody>/g, '');
    return p.head + body + p.tail;
}

// A {{token}} placed between table rows or cells (a block of generated rows, or a {{#section}} around rows) is not
// valid there, and a browser moves such text out of the table when it parses the HTML. While the template is in
// the visual editor these tokens ride inside comments, which may sit anywhere in a table, and come back out after.
var TABLE_TOKEN_BEFORE = '(<(?:table|tbody|thead|tfoot|tr)\\b[^>]*>|<\\/(?:tr|td|th|tbody|thead|tfoot)>|<!--tprm-token:[^>]*-->)';
var TABLE_TOKEN_AFTER = '(?=\\s*(?:<(?:tr|td|th|tbody|thead|tfoot)\\b|<\\/(?:tr|tbody|thead|tfoot|table)>|\\{\\{[#\\/]?\\w+\\}\\}))';
function protectTableTokens(html) {
    var re = new RegExp(TABLE_TOKEN_BEFORE + '(\\s*)(\\{\\{[#\\/]?\\w+\\}\\})' + TABLE_TOKEN_AFTER, 'i');
    for (var i = 0; i < 200 && re.test(html); i++) html = html.replace(re, '$1$2<!--tprm-token:$3-->');
    return html;
}
function restoreTableTokens(html) {
    return html.replace(/<!--tprm-token:(\{\{[#\/]?\w+\}\})-->/g, '$1');
}

// Replace branding placeholders with actual values for visual display
function resolveBrandingPlaceholders(html) {
    // Templates saved with the earlier editor can carry its protect markers: turn them back into tokens.
    html = html.replace(/&lt;!--mce:protected %7[Bb]%7[Bb](\w+)%7[Dd]%7[Dd]--&gt;/g, '{{$1}}');
    html = html.replace(/<!--mce:protected %7[Bb]%7[Bb](\w+)%7[Dd]%7[Dd]-->/g, '{{$1}}');

    return html
        .replace(/\{\{header_color\}\}/g, emailBranding.header_color)
        .replace(/\{\{button_color\}\}/g, emailBranding.button_color)
        .replace(/\{\{footer_color\}\}/g, emailBranding.footer_color)
        .replace(/\{\{system_title\}\}/g, '<span data-tprm-var="system_title">' + emailBranding.system_title + '</span>')
        .replace(/\{\{logo_img\}\}/g, '<span data-tprm-var="logo_img">' + emailBranding.logo_img + '</span>')
        .replace(/\{\{company_name\}\}/g, '<span data-tprm-var="company_name">' + (emailBranding.company_name || '') + '</span>');
}

// Restore branding placeholders from actual values back to {{tokens}}
function restoreBrandingPlaceholders(html) {
    // Restore wrapped spans first (these are unambiguous)
    html = html.replace(/<span data-tprm-var="system_title">[^<]*<\/span>/g, '{{system_title}}');
    html = html.replace(/<span data-tprm-var="logo_img">.*?<\/span>/g, '{{logo_img}}');
    html = html.replace(/<span data-tprm-var="company_name">[^<]*<\/span>/g, '{{company_name}}');

    // For colors, we need context-aware replacement since header/button may share a value.
    // Replace colors only within style attributes to avoid false positives in text.
    // Strategy: find style="...color..." and replace known hex values back to placeholders
    // based on CSS property context (background-color in header td vs button a).
    // Simpler approach: replace all occurrences - the template engine handles duplicates fine.
    if (emailBranding.footer_color !== emailBranding.header_color && emailBranding.footer_color !== emailBranding.button_color) {
        html = html.replace(new RegExp(emailBranding.footer_color.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), '{{footer_color}}');
    }
    if (emailBranding.header_color === emailBranding.button_color) {
        // When they're the same, just use one placeholder - renderWithBranding resolves both
        html = html.replace(new RegExp(emailBranding.header_color.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), '{{button_color}}');
    } else {
        html = html.replace(new RegExp(emailBranding.header_color.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), '{{header_color}}');
        html = html.replace(new RegExp(emailBranding.button_color.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), '{{button_color}}');
    }
    if (emailBranding.footer_color === emailBranding.header_color || emailBranding.footer_color === emailBranding.button_color) {
        // Already handled above
    } else {
        // Already replaced above
    }
    return html;
}

// One Jodit editor per template textarea, made when its panel opens. The editing area is an iframe, so the
// page's own styles do not leak into the email, and nothing is fetched from outside: the source view is the
// plain textarea (Jodit's own would load Ace from a CDN) and HTML beautifying (another CDN script) is off.
function initEmailEditor(textareaId) {
    if (emailEditors[textareaId]) return;
    var el = document.getElementById(textareaId);
    if (!el || typeof Jodit === 'undefined') return;

    // Pre-resolve branding placeholders so colors render visually in the editor
    el.value = resolveBrandingPlaceholders(el.value);

    // A template that is a whole HTML document keeps its doctype, head and body tag: only what is inside the body
    // goes to the editor, and the rest is put back around it, untouched, whenever the HTML is read out again.
    var parts = /^([\s\S]*?<body[^>]*>)([\s\S]*?)(<\/body>[\s\S]*)$/i.exec(el.value);
    emailDocParts[textareaId] = { head: parts ? parts[1] : '', tail: parts ? parts[3] : '', tbody: /<tbody[\s>]/i.test(el.value) };
    el.value = protectTableTokens(parts ? parts[2] : el.value);
    // The body tag's own inline style (background, font) is shown in the editing area too.
    var bodyStyle = parts ? ((/<body[^>]*\sstyle="([^"]*)"/i.exec(parts[1]) || [])[1] || '') : '';
    var editor = Jodit.make(el, {
        height: 450,
        iframe: true,
        iframeStyle: 'html { margin: 0; padding: 0; } body { font-family: Arial, sans-serif; font-size: 14px; line-height: 1.6; max-width: 600px; margin: 10px auto; padding: 0; background-color: #f4f4f4; } table { border-collapse: separate; }' + (bodyStyle ? ' body { ' + bodyStyle.replace(/[{}<>]/g, '') + ' }' : ''),
        iframeCSSLinks: [],
        enter: 'br',
        // The toolbar follows dark mode; the email itself is always shown on its own light background.
        theme: (window.fairThemeIsDark && window.fairThemeIsDark()) ? 'dark' : 'default',
        sourceEditor: 'area',
        beautifyHTML: false,
        toolbarAdaptive: false,
        toolbarSticky: false,
        hidePoweredByJodit: true,
        showCharsCounter: false,
        showWordsCounter: false,
        showXPathInStatusbar: false,
        spellcheck: true,
        // Email HTML is kept as written: no tag rewriting, no dropped empty cells, no entity changes.
        cleanHTML: { fillEmptyParagraph: false, removeEmptyElements: false, replaceNBSP: false, replaceOldTags: false, timeout: 0 },
        disablePlugins: 'speech-recognize,ai-assistant,file,image,image-properties,image-processor,media,video,drag-and-drop,drag-and-drop-element,about,powered-by-jodit,source,print,spellcheck,class-span',
        buttons: 'undo,redo,|,paragraph,|,bold,italic,underline,strikethrough,|,brush,|,left,center,right,|,ul,ol,|,link,table,|,eraser,|,find,fullsize'
    });
    emailEditors[textareaId] = editor;
}

// The editor is made when a template accordion is opened
var origToggle = typeof toggleEmailTemplate === 'function' ? toggleEmailTemplate : null;

// Toggle between WYSIWYG and source code view
document.addEventListener('click', function(e) {
    var toggleBtn = e.target.closest('.email-editor-toggle');
    if (toggleBtn) {
        var sourceId = toggleBtn.getAttribute('data-source');
        var editor = emailEditors[sourceId];
        if (editor) {
            // Switch to source code: write the HTML back to the textarea and take the editor away.
            var edited = emailEditorHtml(sourceId);
            editor.destruct();
            delete emailEditors[sourceId];
            delete emailDocParts[sourceId];
            var ta = document.getElementById(sourceId);
            if (ta) ta.value = edited;
            if (ta) {
                // Restore {{placeholder}} tokens for source editing
                ta.value = restoreBrandingPlaceholders(ta.value);
                ta.style.display = '';
                ta.style.fontFamily = "'Courier New', Courier, monospace";
                ta.style.fontSize = '12px';
                ta.style.lineHeight = '1.4';
                ta.rows = 14;
            }
            toggleBtn.textContent = <?php echo json_encode(t('admin_email.btn_switch_visual')); ?>;
        } else {
            // Switch to WYSIWYG
            var ta = document.getElementById(sourceId);
            if (ta) {
                ta.style.fontFamily = '';
                ta.style.fontSize = '';
                ta.style.lineHeight = '';
            }
            initEmailEditor(sourceId);
            toggleBtn.textContent = <?php echo json_encode(t('admin_email.btn_switch_source')); ?>;
        }
    }

    // Preview button
    var previewBtn = e.target.closest('.email-preview-btn');
    if (previewBtn) {
        var sourceId = previewBtn.getAttribute('data-source');
        var editor = emailEditors[sourceId];
        var html = editor ? emailEditorHtml(sourceId) : document.getElementById(sourceId).value;
        // Wrap in a proper HTML document if not already a full document
        if (html.indexOf('<html') === -1) {
            html = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="margin:0; padding:0; font-family: Arial, sans-serif; background-color: #f4f4f4;">' + html + '</body></html>';
        }
        var modal = document.getElementById('emailPreviewModal');
        var frame = document.getElementById('emailPreviewFrame');
        modal.style.display = 'flex';
        frame.setAttribute('srcdoc', html);
    }
});

// Close preview modal on backdrop click or X button
document.getElementById('emailPreviewModal').addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});
document.getElementById('emailPreviewClose').addEventListener('click', function() {
    document.getElementById('emailPreviewModal').style.display = 'none';
});

// Write each editor's HTML to its textarea before the form posts, then restore the placeholders
document.addEventListener('submit', function(e) {
    Object.keys(emailEditors).forEach(function(id) {
        var ta = document.getElementById(id);
        if (ta) ta.value = emailEditorHtml(id);
    });
    // Restore branding placeholders in all email template textareas before POST
    document.querySelectorAll('.email-html-editor').forEach(function(ta) {
        ta.value = restoreBrandingPlaceholders(ta.value);
    });
});

// Tab switching (same pattern as Shodan SRS)
function showEmailSection(section) {
    var sections = ['settings', 'vendor', 'stakeholder', 'procurement', 'grc', 'breach_alert', 'shadow_saas'];
    sections.forEach(function(s) {
        var el = document.getElementById('emailSection_' + s);
        var tab = document.getElementById('emailTab_' + s);
        if (el) el.style.display = s === section ? '' : 'none';
        if (tab) {
            tab.style.borderBottomColor = s === section ? 'var(--theme-header-color, #2563eb)' : 'transparent';
            tab.style.color = s === section ? 'var(--theme-header-color, #2563eb)' : '#6b7280';
            tab.style.fontWeight = s === section ? '600' : '500';
        }
    });
}

// Toggle procurement user select based on recipient mode dropdown
function toggleProcurementUserSelect(value) {
    var el = document.getElementById('procurementUserSelect');
    if (el) el.style.display = value === 'selected' ? '' : 'none';
}

// Toggle template editor cards
function toggleEmailTemplate(id) {
    var el = document.getElementById(id);
    var arrow = document.getElementById('arrow_' + id);
    if (!el) return;
    if (el.style.display === 'none') {
        el.style.display = 'block';
        if (arrow) arrow.innerHTML = '&#9650;';
        // Make the visual editor for the textarea inside this panel
        var ta = el.querySelector('.email-html-editor');
        if (ta && ta.id && typeof Jodit !== 'undefined') {
            setTimeout(function() { initEmailEditor(ta.id); }, 100);
        }
    } else {
        el.style.display = 'none';
        if (arrow) arrow.innerHTML = '&#9660;';
    }
}

// Toggle SMTP vs Graph settings sections based on radio selection
function toggleEmailMethod() {
    var method = document.querySelector('input[name="email_method"]:checked');
    var val = method ? method.value : 'smtp';
    var smtpSection = document.getElementById('smtp_settings_section');
    var graphSection = document.getElementById('graph_settings_section');
    if (smtpSection) smtpSection.style.display = val === 'smtp' ? '' : 'none';
    if (graphSection) graphSection.style.display = val === 'microsoft_graph' ? '' : 'none';
}

// Email provider presets
function fillProviderSettings(provider) {
    var presets = {
        'mailgun': {
            host: 'smtp.mailgun.org',
            port: '587',
            encryption: 'tls',
            info: <?php echo json_encode(t('admin_email.provider_info_mailgun')); ?>
        },
        'office365': {
            host: 'smtp.office365.com',
            port: '587',
            encryption: 'tls',
            info: <?php echo json_encode(t('admin_email.provider_info_office365')); ?>,
            suggestGraph: true
        },
        'gmail': {
            host: 'smtp.gmail.com',
            port: '587',
            encryption: 'tls',
            info: <?php echo json_encode(t('admin_email.provider_info_gmail')); ?>
        },
        'sendgrid': {
            host: 'smtp.sendgrid.net',
            port: '587',
            encryption: 'tls',
            info: <?php echo json_encode(t('admin_email.provider_info_sendgrid')); ?>
        },
        'amazon_ses': {
            host: 'email-smtp.us-east-1.amazonaws.com',
            port: '587',
            encryption: 'tls',
            info: <?php echo json_encode(t('admin_email.provider_info_amazon_ses')); ?>
        },
        'custom': {
            host: '',
            port: '25',
            encryption: 'none',
            info: <?php echo json_encode(t('admin_email.provider_info_custom')); ?>
        }
    };

    if (provider && presets[provider]) {
        var preset = presets[provider];
        document.getElementById('smtp_host').value = preset.host;
        document.getElementById('smtp_port').value = preset.port;
        document.getElementById('smtp_encryption').value = preset.encryption;

        var helpText = document.getElementById('smtp_host').parentElement.querySelector('.form-help');
        if (helpText) {
            helpText.innerHTML = '<strong style="color: #0369a1;">' + preset.info + '</strong>';
        }

        // If provider suggests Graph API, offer to switch
        if (preset.suggestGraph) {
            var graphRadio = document.querySelector('input[name="email_method"][value="microsoft_graph"]');
            if (graphRadio && !graphRadio.checked) {
                if (confirm(<?php echo json_encode(t('admin_email.confirm_switch_graph')); ?>)) {
                    graphRadio.checked = true;
                    toggleEmailMethod();
                }
            }
        }
    }
}
</script>
