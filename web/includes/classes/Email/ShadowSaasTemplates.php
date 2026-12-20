<?php
// EmailService default templates for the 'shadow_saas' category: Shadow SaaS (requests, privacy, posture waivers).
// Returned to getDefaultTemplateContent().
return [
                'privacy_risk_increase' => [
                    'subject' => 'Shadow SaaS privacy risk increased: {{change_count}} vendor(s)',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #FEF3C7; border-left: 4px solid #D97706; padding: 15px 30px;"><p style="margin: 0; color: #92400E; font-size: 16px; font-weight: bold;">Shadow SaaS Privacy Risk Increased: {{change_count}} Vendor(s)</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 10px 0; color: #333; font-size: 15px; line-height: 1.6;">The AI privacy review on <strong>{{run_date}}</strong> found a higher privacy or file-sharing risk for <strong>{{change_count}}</strong> vendor(s). Each finding is quoted from the vendor\'s own published policy unless marked otherwise.</p>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 1px solid #e5e7eb; border-radius: 6px; overflow: hidden; margin: 20px 0;">
                        <tr><td style="background:#f9fafb;padding:10px 15px;font-weight:bold;color:#374151;font-size:14px;border-bottom:1px solid #e5e7eb;">Changes</td></tr>
                        {{change_rows_html}}
                    </table>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{shadow_saas_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Open Shadow SaaS</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'SHADOW SAAS PRIVACY RISK INCREASED
==========================================

The AI privacy review on {{run_date}} found a higher privacy or file-sharing risk for {{change_count}} vendor(s).

{{change_rows_text}}
Open Shadow SaaS: {{shadow_saas_url}}

==========================================
This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
                'saas_request' => [
                    'subject' => 'Action needed: how do you use {{app_name}}?',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #D1ECF1; border-left: 4px solid #17A2B8; padding: 15px 30px;"><p style="margin: 0; color: #0C5460; font-size: 16px; font-weight: bold;">Tell us how you use {{app_name}}</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333; font-size: 15px; line-height: 1.6;">Hello {{requester_name}},</p>
                    <p style="margin: 0 0 16px 0; color: #333; font-size: 15px; line-height: 1.6;">Our records show that you use <strong>{{app_name}}</strong>{{#app_domain}} ({{app_domain}}){{/app_domain}}, which has not been reviewed by the security team. Please tell us how you use it so we can decide whether it can stay in use.</p>
                    {{#message}}<div style="background: #f9fafb; border-left: 3px solid #d1d5db; padding: 10px 14px; margin: 0 0 16px 0; color: #374151; font-size: 14px; line-height: 1.5;">{{message}}<div style="color: #6b7280; font-size: 12px; margin-top: 6px;">{{sender_name}}</div></div>{{/message}}
                    <p style="margin: 0 0 10px 0; color: #333; font-size: 15px; line-height: 1.6;">Choose the option that fits best:</p>
                    {{choice_buttons_html}}
                    <p style="margin: 20px 0 0 0; color: #666; font-size: 13px; line-height: 1.6;">Your answers are recorded together with your name, IP address and the time you submit. This link is personal to you and expires on {{expires_at}}.</p>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Hello {{requester_name}},

Our records show that you use {{app_name}}{{#app_domain}} ({{app_domain}}){{/app_domain}}, which has not been reviewed by the security team. Please tell us how you use it so we can decide whether it can stay in use.
{{#message}}
Message from {{sender_name}}:
{{message}}
{{/message}}
Choose the option that fits best:

{{choice_links_text}}
Your answers are recorded together with your name, IP address and the time you submit. This link is personal to you and expires on {{expires_at}}.

==========================================
This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
                'posture_waiver_requested' => [
                    'subject' => 'Posture waiver request: {{check_id}} ({{tenant_name}})',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #FEF3C7; border-left: 4px solid #D97706; padding: 15px 30px;"><p style="margin: 0; color: #92400E; font-size: 16px; font-weight: bold;">Posture waiver request awaiting approval</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">{{requester_name}} asked for {{finding_count}} finding(s) of a posture check to be waived. Nothing is waived until an approver approves the request.</p>
                    <table width="100%" style="margin-bottom: 20px; font-size: 14px;">
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Check:</strong></td><td style="padding: 6px 0; color: #333;">{{check_id}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Tenant:</strong></td><td style="padding: 6px 0; color: #333;">{{tenant_name}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Requested by:</strong></td><td style="padding: 6px 0; color: #333;">{{requester_name}} &lt;{{requester_email}}&gt;</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Findings:</strong></td><td style="padding: 6px 0; color: #333;">{{finding_count}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Expires:</strong></td><td style="padding: 6px 0; color: #333;">{{expires_at}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Justification:</strong></td><td style="padding: 6px 0; color: #333;">{{justification}}</td></tr>
                    </table>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{review_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Review Request</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'POSTURE WAIVER REQUEST AWAITING APPROVAL
==========================================

{{requester_name}} asked for {{finding_count}} finding(s) of a posture check to be waived. Nothing is waived until an approver approves the request.

Check: {{check_id}}
Tenant: {{tenant_name}}
Requested by: {{requester_name}} <{{requester_email}}>
Findings: {{finding_count}}
Expires: {{expires_at}}
Justification: {{justification}}

Review the request: {{review_url}}

==========================================
This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
                'posture_waiver_decided' => [
                    'subject' => 'Posture waiver request {{decision_lower}}: {{check_id}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">Your posture waiver request: {{decision}}</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Hello {{requester_name}}, your request to waive a finding of {{check_id}} was {{decision_lower}} by {{decided_by}}.</p>
                    <table width="100%" style="margin-bottom: 20px; font-size: 14px;">
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Check:</strong></td><td style="padding: 6px 0; color: #333;">{{check_id}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Tenant:</strong></td><td style="padding: 6px 0; color: #333;">{{tenant_name}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Decision:</strong></td><td style="padding: 6px 0; color: #333;">{{decision}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Decided by:</strong></td><td style="padding: 6px 0; color: #333;">{{decided_by}}</td></tr>
{{#decision_note}}                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Note:</strong></td><td style="padding: 6px 0; color: #333;">{{decision_note}}</td></tr>{{/decision_note}}
                    </table>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{check_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Open Check</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'POSTURE WAIVER REQUEST: {{decision}}
==========================================

Hello {{requester_name}}, your request to waive a finding of {{check_id}} was {{decision_lower}} by {{decided_by}}.

Check: {{check_id}}
Tenant: {{tenant_name}}
Decision: {{decision}}
Decided by: {{decided_by}}
{{#decision_note}}Note: {{decision_note}}
{{/decision_note}}
Open the check: {{check_url}}

==========================================
This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
                'saas_request_submitted' => [
                    'subject' => 'Shadow SaaS request submitted: {{app_name}} ({{choice_label}})',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #FEF3C7; border-left: 4px solid #D97706; padding: 15px 30px;"><p style="margin: 0; color: #92400E; font-size: 16px; font-weight: bold;">Shadow SaaS request submitted: {{app_name}}</p></td></tr>
                <tr><td style="padding: 30px;">
                    <table width="100%" style="margin-bottom: 20px; font-size: 14px;">
                        <tr><td style="padding: 6px 0; color: #666; width: 150px;"><strong>Application:</strong></td><td style="padding: 6px 0; color: #333;">{{app_name}}{{#app_domain}} ({{app_domain}}){{/app_domain}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666;"><strong>Use:</strong></td><td style="padding: 6px 0; color: #333;">{{choice_label}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666;"><strong>Requester:</strong></td><td style="padding: 6px 0; color: #333;">{{submitter_name}} &lt;{{requester_email}}&gt;</td></tr>
                        <tr><td style="padding: 6px 0; color: #666;"><strong>Submitted:</strong></td><td style="padding: 6px 0; color: #333;">{{submitted_at}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666;"><strong>IP address:</strong></td><td style="padding: 6px 0; color: #333;">{{submitter_ip}}</td></tr>
                    </table>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 1px solid #e5e7eb; border-radius: 6px; overflow: hidden; margin: 0 0 20px 0;">
                        <tr><td style="background:#f9fafb;padding:10px 15px;font-weight:bold;color:#374151;font-size:14px;border-bottom:1px solid #e5e7eb;">Answers</td></tr>
                        {{answer_rows_html}}
                    </table>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{review_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Review Request</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'SHADOW SAAS REQUEST SUBMITTED
==========================================

Application: {{app_name}}{{#app_domain}} ({{app_domain}}){{/app_domain}}
Use: {{choice_label}}
Requester: {{submitter_name}} <{{requester_email}}>
Submitted: {{submitted_at}}
IP address: {{submitter_ip}}

Answers:
{{answer_rows_text}}
Review the request: {{review_url}}

==========================================
This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
];
