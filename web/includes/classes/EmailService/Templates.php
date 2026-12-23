<?php
// EmailService: Reading templates from the database and rendering them with branding. A trait of EmailService: methods
// only; its constants and properties stay on the class.

use PHPMailer\PHPMailer\PHPMailer;

trait EmailServiceTemplates
{
    /**
     * Fetch an email template from the database.
     * Tries specific assessment_template_id first (for per-type vendor templates),
     * then falls back to the generic template (assessment_template_id IS NULL).
     * Returns null if nothing found -- caller should use hardcoded default.
     */
    private function getTemplateFromDb(string $category, string $key, ?int $assessmentTemplateId = null): ?array
    {
        try {
            // Try specific template first (e.g., ISO 27001 assessment request)
            if ($assessmentTemplateId !== null) {
                $template = $this->db->fetchOne(
                    "SELECT * FROM email_templates WHERE template_category = ? AND template_key = ? AND assessment_template_id = ? AND is_active = 1",
                    [$category, $key, $assessmentTemplateId]
                );
                if ($template) return $template;
            }

            // Fall back to generic template (assessment_template_id IS NULL)
            $template = $this->db->fetchOne(
                "SELECT * FROM email_templates WHERE template_category = ? AND template_key = ? AND assessment_template_id IS NULL AND is_active = 1",
                [$category, $key]
            );

            return $template ?: null;
        } catch (Exception $e) {
            // Table might not exist yet (migration not run) -- silently fall back
            return null;
        }
    }

    /**
     * Replace {{placeholder}} tokens in a template string with actual values.
     * Simple str_replace -- no eval, no regex, no funny business.
     */
    private function renderTemplate(string $template, array $variables): string
    {
        // Handle conditional blocks: {{#key}}...{{/key}} — show block if value is truthy
        $template = preg_replace_callback('/\{\{#(\w+)\}\}(.*?)\{\{\/\1\}\}/s', function ($m) use ($variables) {
            $key = $m[1];
            $block = $m[2];
            return !empty($variables[$key]) ? $block : '';
        }, $template);

        foreach ($variables as $key => $value) {
            $template = str_replace('{{' . $key . '}}', (string)$value, $template);
        }
        return $template;
    }

    /**
     * Renders a template with branding variables automatically injected.
     * Merges app-level branding (colors, logo, company name) with the provided variables.
     * Explicit variables take precedence over branding defaults.
     */
    private function renderWithBranding(string $template, array $variables): string
    {
        $branding = self::getEmailBrandingVars();
        $allVars = array_merge($branding, $variables);
        return $this->renderTemplate($template, $allVars);
    }

    /**
     * Returns branding variables for email templates from app_config.
     * Provides header_color, button_color, footer_color, system_title, logo_img, company_name.
     */
    public static function getEmailBrandingVars(): array
    {
        $companyName = '';
        $headerColor = '#35a0a3';
        $buttonColor = '#35a0a3';
        $footerColor = '#1a365d';
        $logoUrl = '';

        try {
            $companyName = getAppConfig('company_name', '') ?: '';
            $headerColor = getAppConfig('header_color', '#35a0a3') ?: '#35a0a3';
            $buttonColor = getAppConfig('button_color', '#35a0a3') ?: '#35a0a3';
            $footerColor = getAppConfig('footer_color', '#1a365d') ?: '#1a365d';
            $rawLogo = getAppConfig('logo_url', '') ?: '';
            if ($rawLogo) {
                $logoUrl = (parse_url($rawLogo, PHP_URL_SCHEME) !== null) ? $rawLogo : baseUrl($rawLogo);
            }
        } catch (Exception $e) {
            error_log('EmailService: Failed to load branding vars - ' . $e->getMessage());
        }

        // Validate hex colors
        $hexRx = '/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/';
        if (!preg_match($hexRx, $headerColor)) $headerColor = '#35a0a3';
        if (!preg_match($hexRx, $buttonColor)) $buttonColor = '#35a0a3';
        if (!preg_match($hexRx, $footerColor)) $footerColor = '#1a365d';

        $systemTitle = $companyName
            ? htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') . ' - Third Party Risk Management'
            : 'Third Party Risk Management';

        // The logo is made for a light page: on the colored header it gets a white panel of its own
        $logoImg = $logoUrl
            ? '<span style="display: inline-block; background-color: #ffffff; padding: 8px 14px; border-radius: 6px; line-height: 0;"><img src="' . htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($companyName ?: 'Logo', ENT_QUOTES, 'UTF-8') . '" style="max-width: 200px; max-height: 60px;"></span>'
            : '';

        return [
            'header_color' => $headerColor,
            'button_color' => $buttonColor,
            'footer_color' => $footerColor,
            'system_title' => $systemTitle,
            'logo_img' => $logoImg,
            'company_name' => htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8'),
        ];
    }

    /**
     * Assessment templates written before the assessment had a name merge tag: put the name in, but only where the
     * wording is still the one we shipped. Text an administrator wrote is used as it is.
     */
    private function nameTheAssessment(array $tpl): array
    {
        $tag = '{{#assessment_name}} ({{assessment_name}}){{/assessment_name}}';
        $shipped = ['Security Assessment Request', 'Reminder: Assessment Due in 7 Days', 'Urgent: Assessment Due in 3 Days',
                    'FINAL NOTICE: Assessment Expires Today'];
        foreach ($shipped as $s) {
            if (trim((string)$tpl['email_subject']) === $s . ' - {{vendor_name}}') $tpl['email_subject'] = $s . $tag . ' - {{vendor_name}}';
        }
        foreach (['email_body_html', 'email_body_text'] as $k) {
            $body = (string)($tpl[$k] ?? '');
            if (str_contains($body, '{{assessment_name}}')) continue;
            $body = str_replace('to complete a security assessment.', 'to complete a security assessment' . $tag . '.', $body);
            $tpl[$k] = preg_replace('/\b(the security assessment)( for (?:<strong>)?\{\{vendor_name\}\})/i', '$1' . $tag . '$2', $body);
        }
        return $tpl;
    }
}
