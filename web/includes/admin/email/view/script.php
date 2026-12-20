<?php /*
   includes/admin/email.php: The template editor script: branding preview, TinyMCE, tabs and provider presets.
   Included in place; runs in the page's scope.
*/ ?>
<?php
// Get branding colors for TinyMCE visual preview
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

// Initialize TinyMCE on email template textareas when their parent becomes visible
var tinymceInitialized = {};

// Replace branding placeholders with actual values for visual display
function resolveBrandingPlaceholders(html) {
    // Clean up any mce:protected corruption from previous TinyMCE protect option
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

function initTinyMCE(textareaId) {
    if (tinymceInitialized[textareaId]) return;
    var el = document.getElementById(textareaId);
    if (!el) return;

    // Pre-resolve branding placeholders so colors render visually in the editor
    var resolvedHtml = resolveBrandingPlaceholders(el.value);
    el.value = resolvedHtml;

    tinymceInitialized[textareaId] = true;
    tinymce.init({
        selector: '#' + textareaId,
        height: 450,
        menubar: 'edit view insert format table',
        plugins: 'code table link lists fullscreen preview searchreplace',
        toolbar: 'undo redo | styles | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link table | removeformat | code fullscreen',
        content_css: false,
        content_style: 'body { font-family: Arial, sans-serif; font-size: 14px; line-height: 1.6; max-width: 600px; margin: 10px auto; background-color: #f4f4f4; }',
        valid_elements: '*[*]',
        valid_children: '+body[style|table|div|p|a|img|h1|h2|h3|h4|h5|h6|ul|ol|li|br|hr|strong|em|span]',
        extended_valid_elements: 'table[*],tr[*],td[*],th[*],a[*],img[*],div[*],p[*],span[*],h1[*],h2[*],h3[*],ul[*],ol[*],li[*],strong[*],em[*],br,hr',
        entity_encoding: 'raw',
        verify_html: false,
        convert_urls: false,
        relative_urls: false,
        remove_script_host: false,
        forced_root_block: '',
        setup: function(editor) {
            editor.on('change', function() {
                editor.save();
            });
            editor.on('init', function() {
                // Force resolved HTML into editor after init to ensure colors render
                editor.setContent(resolvedHtml);
            });
        }
    });
}

// Initialize TinyMCE when a template accordion is opened
var origToggle = typeof toggleEmailTemplate === 'function' ? toggleEmailTemplate : null;

// Toggle between WYSIWYG and source code view
document.addEventListener('click', function(e) {
    var toggleBtn = e.target.closest('.email-editor-toggle');
    if (toggleBtn) {
        var sourceId = toggleBtn.getAttribute('data-source');
        var editor = tinymce.get(sourceId);
        if (editor) {
            // Switch to source code - remove TinyMCE
            editor.save();
            editor.remove();
            delete tinymceInitialized[sourceId];
            var ta = document.getElementById(sourceId);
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
            initTinyMCE(sourceId);
            toggleBtn.textContent = <?php echo json_encode(t('admin_email.btn_switch_source')); ?>;
        }
    }

    // Preview button
    var previewBtn = e.target.closest('.email-preview-btn');
    if (previewBtn) {
        var sourceId = previewBtn.getAttribute('data-source');
        var editor = tinymce.get(sourceId);
        var html = editor ? editor.getContent() : document.getElementById(sourceId).value;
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

// Sync TinyMCE content before form submit and restore placeholders
document.addEventListener('submit', function(e) {
    if (typeof tinymce !== 'undefined') {
        tinymce.triggerSave();
    }
    // Restore branding placeholders in all email template textareas before POST
    document.querySelectorAll('.tinymce-email').forEach(function(ta) {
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
        // Auto-init TinyMCE on the textarea inside this panel
        var ta = el.querySelector('.tinymce-email');
        if (ta && ta.id && typeof tinymce !== 'undefined') {
            setTimeout(function() { initTinyMCE(ta.id); }, 100);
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
