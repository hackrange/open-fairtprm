<?php
// EmailService default templates for the 'vendor' category: vendors (assessment requests, reminders, notices).
// Returned to getDefaultTemplateContent().
return [
                'assessment_request' => [
                    'subject' => 'Security Assessment Request{{#assessment_name}} ({{assessment_name}}){{/assessment_name}} - {{vendor_name}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <tr>
                        <td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}
                            <h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #D1ECF1; border-left: 4px solid #17A2B8; padding: 15px 30px;">
                            <p style="margin: 0; color: #0C5460; font-size: 16px; font-weight: bold;">Security Assessment Request</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 30px;">
                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">{{greeting}}</p>
                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">As part of our vendor risk management process, we require <strong>{{vendor_name}}</strong> to complete a security assessment{{#assessment_name}} ({{assessment_name}}){{/assessment_name}}.</p>
                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">Please click the button below to access and complete the assessment:</p>
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{assessment_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Complete Assessment</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 20px 0 0 0; color: #666666; font-size: 14px; line-height: 1.6;">This link will expire on {{expires_at}}. If you have any questions, please contact us.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: {{footer_color}}; padding: 20px 30px;">
                            <p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>',
                    'text' => '{{greeting}}

As part of our vendor risk management process, we require {{vendor_name}} to complete a security assessment{{#assessment_name}} ({{assessment_name}}){{/assessment_name}}.

Please click the link below to access and complete the assessment:

{{assessment_url}}

This link will expire on {{expires_at}}. If you have any questions, please contact us.

Thank you,
Third Party Risk Management Team',
                ],
                'assessment_7_days_before' => [
                    'subject' => 'Reminder: Assessment Due in 7 Days{{#assessment_name}} ({{assessment_name}}){{/assessment_name}} - {{vendor_name}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #FFF3CD; border-left: 4px solid #FFC107; padding: 15px 30px;"><p style="margin: 0; color: #856404; font-size: 16px; font-weight: bold;">Assessment Due in 7 Days</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">{{greeting}}</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">This is a reminder that the security assessment{{#assessment_name}} ({{assessment_name}}){{/assessment_name}} for <strong>{{vendor_name}}</strong> is due in <strong>{{days_left}} days</strong> on <strong>{{expires_at}}</strong>.</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">Please click the button below to complete the assessment before it expires:</p>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;"><tr><td align="center"><a href="{{assessment_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Complete Assessment</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated reminder from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Assessment Due in 7 Days
==========================================

{{greeting}}

This is a reminder that the security assessment{{#assessment_name}} ({{assessment_name}}){{/assessment_name}} for {{vendor_name}} is due in {{days_left}} days on {{expires_at}}.

Please click the link below to complete the assessment before it expires:

{{assessment_url}}

==========================================
This is an automated reminder from {{system_title}}. Please do not reply to this email.',
                ],
                'assessment_3_days_before' => [
                    'subject' => 'Urgent: Assessment Due in 3 Days{{#assessment_name}} ({{assessment_name}}){{/assessment_name}} - {{vendor_name}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #FFF3CD; border-left: 4px solid #FF9800; padding: 15px 30px;"><p style="margin: 0; color: #856404; font-size: 16px; font-weight: bold;">Assessment Due in 3 Days</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">{{greeting}}</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">This is an urgent reminder that the security assessment{{#assessment_name}} ({{assessment_name}}){{/assessment_name}} for <strong>{{vendor_name}}</strong> is due in <strong>{{days_left}} days</strong> on <strong>{{expires_at}}</strong>.</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">Please complete it as soon as possible to avoid expiration:</p>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;"><tr><td align="center"><a href="{{assessment_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Complete Assessment</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated reminder from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Assessment Due in 3 Days
==========================================

{{greeting}}

This is an urgent reminder that the security assessment{{#assessment_name}} ({{assessment_name}}){{/assessment_name}} for {{vendor_name}} is due in {{days_left}} days on {{expires_at}}.

Please complete it as soon as possible to avoid expiration:

{{assessment_url}}

==========================================
This is an automated reminder from {{system_title}}. Please do not reply to this email.',
                ],
                'assessment_expiry_day' => [
                    'subject' => 'FINAL NOTICE: Assessment Expires Today{{#assessment_name}} ({{assessment_name}}){{/assessment_name}} - {{vendor_name}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #F8D7DA; border-left: 4px solid #DC3545; padding: 15px 30px;"><p style="margin: 0; color: #721C24; font-size: 16px; font-weight: bold;">Assessment Expires Today</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">{{greeting}}</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">The security assessment{{#assessment_name}} ({{assessment_name}}){{/assessment_name}} for <strong>{{vendor_name}}</strong> expires <strong>today, {{expires_at}}</strong>. After this date, the assessment link will no longer be accessible.</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">Please complete it immediately:</p>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;"><tr><td align="center"><a href="{{assessment_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Complete Assessment Now</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated reminder from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Assessment Expires Today
==========================================

{{greeting}}

The security assessment{{#assessment_name}} ({{assessment_name}}){{/assessment_name}} for {{vendor_name}} expires today, {{expires_at}}. After this date, the assessment link will no longer be accessible.

Please complete it immediately:

{{assessment_url}}

==========================================
This is an automated reminder from {{system_title}}. Please do not reply to this email.',
                ],
];
