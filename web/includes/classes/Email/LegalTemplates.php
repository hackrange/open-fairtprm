<?php
// EmailService default templates for the 'legal' category (contracts, CCPA). Returned to getDefaultTemplateContent().
return [
                'ccpa_vendor_in_scope' => [
                    'subject' => 'CCPA review needed: {{vendor_name}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">A vendor is in scope for CCPA</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">The onboarding request for <strong>{{vendor_name}}</strong> shows that the vendor will handle personal information of California residents, so it is in scope for the California Consumer Privacy Act.</p>
                    <table width="100%" style="margin-bottom: 20px; font-size: 14px;">
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Vendor:</strong></td><td style="padding: 6px 0; color: #333;">{{vendor_name}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>CCPA risk:</strong></td><td style="padding: 6px 0; color: #333;">{{risk}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Likely role:</strong></td><td style="padding: 6px 0; color: #333;">{{roles}}</td></tr>
                    </table>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Next step: send the vendor the CCPA questionnaire from the vendor&#39;s Assessments tab, and confirm the contract has the required CCPA terms.</p>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{vendor_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Open Vendor</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'A vendor is in scope for CCPA

The onboarding request for {{vendor_name}} shows that the vendor will handle personal information of California residents, so it is in scope for the California Consumer Privacy Act.

Vendor: {{vendor_name}}
CCPA risk: {{risk}}
Likely role: {{roles}}

Next step: send the vendor the CCPA questionnaire from the vendor\'s Assessments tab, and confirm the contract has the required CCPA terms.

Open the vendor: {{vendor_url}}

==========================================
This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
                'contract_portal_link' => [
                    'subject' => 'Contract for your review: {{contract_title}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">A contract is ready for your review</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Hello {{recipient_name}},</p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">{{sender_name}}{{#company_name}} at {{company_name}}{{/company_name}} shared version {{version_no}} of <strong>{{contract_title}}</strong> with you. Use the secure link below to download it, upload your reply (Word or PDF), send a message, or confirm that you agree.</p>
{{#message}}                    <div style="margin: 0 0 16px 0; padding: 12px 16px; background: #f9fafb; border-left: 3px solid #d1d5db; color: #374151; font-size: 14px; line-height: 1.6;">{{message}}</div>
{{/message}}                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{portal_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Open the contract</a></td></tr></table>
                    <p style="margin: 0 0 16px 0; color: #666666; font-size: 13px; line-height: 1.6;">Each time you open the link we email you a one-time code, so the link works only for you. Please do not forward it. The link expires on {{expires_at}}.</p>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Hello {{recipient_name}},

{{sender_name}}{{#company_name}} at {{company_name}}{{/company_name}} shared version {{version_no}} of "{{contract_title}}" with you. Use the secure link below to download it, upload your reply (Word or PDF), send a message, or confirm that you agree.
{{#message}}
Message:
{{message}}
{{/message}}
Open the contract: {{portal_url}}

Each time you open the link we email you a one-time code, so the link works only for you. Please do not forward it. The link expires on {{expires_at}}.

==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
                'contract_portal_code' => [
                    'subject' => 'Your one-time code for {{contract_title}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">Your one-time code</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Hello {{recipient_name}},</p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Use this code to open <strong>{{contract_title}}</strong>{{#company_name}} from {{company_name}}{{/company_name}}:</p>
                    <p style="margin: 0 0 16px 0; text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 6px; color: #111827;">{{code}}</p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">The code expires in {{minutes}} minutes. If you did not ask for it, you can ignore this email.</p>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Hello {{recipient_name}},

Use this code to open "{{contract_title}}"{{#company_name}} from {{company_name}}{{/company_name}}:

{{code}}

The code expires in {{minutes}} minutes. If you did not ask for it, you can ignore this email.

==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
                'employee_nda_notice' => [
                    'subject' => 'Employee NDAs: {{activity}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">Employee NDAs</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Hello {{recipient_name}},</p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;"><strong>{{activity}}</strong></p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">{{text}}</p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;"><a href="{{contract_url}}" style="color: #2563EB;">Open employee NDAs</a></p>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Hello {{recipient_name}},

{{activity}}

{{text}}

{{contract_url}}

==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
                'employee_nda_person' => [
                    'subject' => '{{activity}}: {{employer}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">{{activity}}</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Hello {{recipient_name}},</p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;"><strong>{{employer}}</strong></p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">{{text}}</p>
{{#portal_url}}                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;"><a href="{{portal_url}}" style="color: #2563EB;">Open the agreement</a></p>{{/portal_url}}{{#expires_at}} <p style="margin: 0 0 16px 0; color: #6b7280; font-size: 13px;">This link is only for you and works until {{expires_at}}. A one-time code is sent to this address when you open it.</p>{{/expires_at}}
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Hello {{recipient_name}},

{{activity}}

{{text}}

{{portal_url}}

==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
                'contract_portal_activity' => [
                    'subject' => 'Contract portal: {{activity}} ({{contract_title}})',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">Contract portal activity: {{contract_title}}</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;"><strong>{{who}}</strong> used the secure contract portal.</p>
                    <table width="100%" style="margin-bottom: 20px; font-size: 14px;">
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Contract:</strong></td><td style="padding: 6px 0; color: #333;">{{contract_title}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Other party:</strong></td><td style="padding: 6px 0; color: #333;">{{party}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>What happened:</strong></td><td style="padding: 6px 0; color: #333;">{{activity}}</td></tr>
                    </table>
{{#text}}                    <div style="margin: 0 0 16px 0; padding: 12px 16px; background: #f9fafb; border-left: 3px solid #d1d5db; color: #374151; font-size: 14px; line-height: 1.6;">{{text}}</div>
{{/text}}                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{contract_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Open the contract</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => '{{who}} used the secure contract portal.

Contract: {{contract_title}}
Other party: {{party}}
What happened: {{activity}}
{{#text}}
{{text}}
{{/text}}
Open the contract: {{contract_url}}

==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
                'contract_sign_request' => [
                    'subject' => 'Please sign: {{contract_title}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">A contract is ready for your signature</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Hello {{recipient_name}},</p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">{{sender_name}}{{#company_name}} at {{company_name}}{{/company_name}} asks you to sign <strong>{{contract_title}}</strong> electronically.</p>
{{#message}}                    <div style="margin: 0 0 16px 0; padding: 12px 16px; background: #f9fafb; border-left: 3px solid #d1d5db; color: #374151; font-size: 14px; line-height: 1.6;">{{message}}</div>
{{/message}}                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{sign_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Review and sign</a></td></tr></table>
                    <p style="margin: 0 0 16px 0; color: #666666; font-size: 13px; line-height: 1.6;">{{#by_code}}When you open the link we email you a one-time code, so the link works only for you. Please do not forward it.{{/by_code}}{{#in_app}}Sign in to {{system_title}} with your own account and confirm with your password to sign.{{/in_app}} The request expires on {{expires_at}}.</p>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Hello {{recipient_name}},

{{sender_name}}{{#company_name}} at {{company_name}}{{/company_name}} asks you to sign "{{contract_title}}" electronically.
{{#message}}
Message:
{{message}}
{{/message}}
Review and sign: {{sign_url}}

{{#by_code}}When you open the link we email you a one-time code, so the link works only for you. Please do not forward it.{{/by_code}}{{#in_app}}Sign in to {{system_title}} with your own account and confirm with your password to sign.{{/in_app}} The request expires on {{expires_at}}.

==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
                'contract_sign_code' => [
                    'subject' => 'Your signing code for {{contract_title}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">Your one-time code</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Hello {{recipient_name}},</p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Use this code to continue signing <strong>{{contract_title}}</strong>{{#company_name}} from {{company_name}}{{/company_name}}:</p>
                    <p style="margin: 0 0 16px 0; text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 6px; color: #111827;">{{code}}</p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">The code expires in {{minutes}} minutes. If you did not ask for it, you can ignore this email.</p>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Hello {{recipient_name}},

Use this code to continue signing "{{contract_title}}"{{#company_name}} from {{company_name}}{{/company_name}}:

{{code}}

The code expires in {{minutes}} minutes. If you did not ask for it, you can ignore this email.

==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
                'contract_sign_completed' => [
                    'subject' => 'Signed by everyone: {{contract_title}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">The contract has been signed by everyone</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Hello {{recipient_name}},</p>
                    <p style="margin: 0 0 16px 0; color: #333333; font-size: 15px; line-height: 1.6;">Everyone has signed <strong>{{contract_title}}</strong>. The executed copy includes a certificate of completion and a digital seal that shows if the file is ever changed.</p>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{download_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Download the executed copy</a></td></tr></table>
                    <p style="margin: 0 0 16px 0; color: #666666; font-size: 13px; line-height: 1.6;">SHA-256 of the executed copy: {{executed_sha256}}</p>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Hello {{recipient_name}},

Everyone has signed "{{contract_title}}". The executed copy includes a certificate of completion and a digital seal that shows if the file is ever changed.

Download the executed copy: {{download_url}}

SHA-256 of the executed copy: {{executed_sha256}}

==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
                'contract_renewal_alert' => [
                    'subject' => '{{headline}}: {{contract_title}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #FFFBEB; border-left: 4px solid #D97706; padding: 15px 30px;"><p style="margin: 0; color: #78350F; font-size: 16px; font-weight: bold;">{{headline}}: {{contract_title}}</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #374151; font-size: 14px; line-height: 1.6;">{{what}}</p>
                    <table width="100%" style="margin-bottom: 20px; font-size: 14px;">
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Contract:</strong></td><td style="padding: 6px 0; color: #333;">{{contract_title}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Supplier:</strong></td><td style="padding: 6px 0; color: #333;">{{party}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Renewal:</strong></td><td style="padding: 6px 0; color: #333;">{{renewal}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Notice deadline:</strong></td><td style="padding: 6px 0; color: #333;">{{notice_deadline}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Expiration:</strong></td><td style="padding: 6px 0; color: #333;">{{expiration}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Decision:</strong></td><td style="padding: 6px 0; color: #333;">{{decision}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Value:</strong></td><td style="padding: 6px 0; color: #333;">{{value}}</td></tr>
                    </table>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{contract_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Open the contract</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => '{{headline}}: {{contract_title}}

{{what}}

Contract: {{contract_title}}
Supplier: {{party}}
Renewal: {{renewal}}
Notice deadline: {{notice_deadline}}
Expiration: {{expiration}}
Decision: {{decision}}
Value: {{value}}

Open the contract: {{contract_url}}

==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
                'contract_sign_activity' => [
                    'subject' => 'Signature: {{activity}} ({{contract_title}})',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #EFF6FF; border-left: 4px solid #2563EB; padding: 15px 30px;"><p style="margin: 0; color: #1E3A8A; font-size: 16px; font-weight: bold;">Signature activity: {{contract_title}}</p></td></tr>
                <tr><td style="padding: 30px;">
                    <table width="100%" style="margin-bottom: 20px; font-size: 14px;">
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Contract:</strong></td><td style="padding: 6px 0; color: #333;">{{contract_title}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Signer:</strong></td><td style="padding: 6px 0; color: #333;">{{who}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>What happened:</strong></td><td style="padding: 6px 0; color: #333;">{{activity}}</td></tr>
                    </table>
{{#text}}                    <div style="margin: 0 0 16px 0; padding: 12px 16px; background: #f9fafb; border-left: 3px solid #d1d5db; color: #374151; font-size: 14px; line-height: 1.6;">{{text}}</div>
{{/text}}                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{contract_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Open the contract</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Contract: {{contract_title}}
Signer: {{who}}
What happened: {{activity}}
{{#text}}
{{text}}
{{/text}}
Open the contract: {{contract_url}}

==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
                'contract_coi_alert' => [
                    'subject' => '{{headline}}: {{party}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #FFFBEB; border-left: 4px solid #D97706; padding: 15px 30px;"><p style="margin: 0; color: #78350F; font-size: 16px; font-weight: bold;">{{headline}}: {{party}}</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 16px 0; color: #374151; font-size: 14px; line-height: 1.6;">{{what}}</p>
                    <table width="100%" style="margin-bottom: 20px; font-size: 14px;">
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Supplier:</strong></td><td style="padding: 6px 0; color: #333;">{{party}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Insurer:</strong></td><td style="padding: 6px 0; color: #333;">{{insurer}}</td></tr>
                        <tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Certificate expires:</strong></td><td style="padding: 6px 0; color: #333;">{{expiration}}</td></tr>
                        {{#contracts}}<tr><td style="padding: 6px 0; color: #666; width: 150px; vertical-align: top;"><strong>Contracts:</strong></td><td style="padding: 6px 0; color: #333;">{{contracts}}</td></tr>{{/contracts}}
                    </table>
                    {{#contract_url}}<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0;"><tr><td align="center"><a href="{{contract_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Open the contract</a></td></tr></table>{{/contract_url}}
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated message from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => '{{headline}}: {{party}}

{{what}}

Supplier: {{party}}
Insurer: {{insurer}}
Certificate expires: {{expiration}}
{{#contracts}}Contracts:
{{contracts}}
{{/contracts}}{{#contract_url}}
Open the contract: {{contract_url}}
{{/contract_url}}
==========================================
This is an automated message from {{system_title}}. Please do not reply to this email.',
                ],
];
