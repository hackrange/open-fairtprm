<?php
// EmailService default templates for the 'stakeholder' category: stakeholders (assessment status, reviews).
// Returned to getDefaultTemplateContent().
return [
                '30_days_before' => [
                    'subject' => 'Upcoming Vendor Review: {{vendor_name}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #FFF3CD; border-left: 4px solid #FFC107; padding: 15px 30px;"><p style="margin: 0; color: #856404; font-size: 16px; font-weight: bold;">Annual Vendor Review Due Soon</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">The annual review for <strong>{{vendor_name}}</strong> is due in 30 days on <strong>{{due_date}}</strong>.</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">As the assigned stakeholder, you are required to complete the annual review, which includes:</p>
                    <ul style="color: #333333; font-size: 16px; line-height: 1.8; margin: 0 0 20px 0;"><li>Confirming your role as the current stakeholder</li><li>Reviewing and updating the scope of services</li><li>Verifying vendor contact information</li></ul>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;"><tr><td align="center"><a href="{{review_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Complete Review Now</a></td></tr></table>
                    <p style="margin: 20px 0 0 0; color: #666666; font-size: 14px; line-height: 1.6;">If you are no longer the stakeholder for this vendor, you can reassign it during the review process.</p>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p><p style="margin: 10px 0 0 0; color: #ffffff; font-size: 12px;"><strong>Vendor:</strong> {{vendor_name}}</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Annual Vendor Review Due Soon
==========================================

The annual review for {{vendor_name}} is due in 30 days on {{due_date}}.

As the assigned stakeholder, you are required to complete the annual review, which includes:
- Confirming your role as the current stakeholder
- Reviewing and updating the scope of services
- Verifying vendor contact information

Complete your review here:
{{review_url}}

If you are no longer the stakeholder for this vendor, you can reassign it during the review process.

==========================================
Vendor: {{vendor_name}}

This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
                'due_date' => [
                    'subject' => 'Action Required: Vendor Review Due Today - {{vendor_name}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #FFF3CD; border-left: 4px solid #FF9800; padding: 15px 30px;"><p style="margin: 0; color: #856404; font-size: 16px; font-weight: bold;">Annual Vendor Review Due Today</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">The annual review for <strong>{{vendor_name}}</strong> is due today, <strong>{{due_date}}</strong>.</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">As the assigned stakeholder, you are required to complete the annual review, which includes:</p>
                    <ul style="color: #333333; font-size: 16px; line-height: 1.8; margin: 0 0 20px 0;"><li>Confirming your role as the current stakeholder</li><li>Reviewing and updating the scope of services</li><li>Verifying vendor contact information</li></ul>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;"><tr><td align="center"><a href="{{review_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Complete Review Now</a></td></tr></table>
                    <p style="margin: 20px 0 0 0; color: #666666; font-size: 14px; line-height: 1.6;">If you are no longer the stakeholder for this vendor, you can reassign it during the review process.</p>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p><p style="margin: 10px 0 0 0; color: #ffffff; font-size: 12px;"><strong>Vendor:</strong> {{vendor_name}}</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Annual Vendor Review Due Today
==========================================

The annual review for {{vendor_name}} is due today, {{due_date}}.

As the assigned stakeholder, you are required to complete the annual review, which includes:
- Confirming your role as the current stakeholder
- Reviewing and updating the scope of services
- Verifying vendor contact information

Complete your review here:
{{review_url}}

If you are no longer the stakeholder for this vendor, you can reassign it during the review process.

==========================================
Vendor: {{vendor_name}}

This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
                'overdue' => [
                    'subject' => 'OVERDUE: Vendor Review Required - {{vendor_name}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #F8D7DA; border-left: 4px solid #DC3545; padding: 15px 30px;"><p style="margin: 0; color: #721C24; font-size: 16px; font-weight: bold;">Annual Vendor Review Overdue</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">The annual review for <strong>{{vendor_name}}</strong> was due on <strong>{{due_date}}</strong> and is now <strong>{{days_overdue}} days overdue</strong>.</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">As the assigned stakeholder, you are required to complete the annual review, which includes:</p>
                    <ul style="color: #333333; font-size: 16px; line-height: 1.8; margin: 0 0 20px 0;"><li>Confirming your role as the current stakeholder</li><li>Reviewing and updating the scope of services</li><li>Verifying vendor contact information</li></ul>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;"><tr><td align="center"><a href="{{review_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Complete Review Now</a></td></tr></table>
                    <p style="margin: 20px 0 0 0; color: #666666; font-size: 14px; line-height: 1.6;">If you are no longer the stakeholder for this vendor, you can reassign it during the review process.</p>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p><p style="margin: 10px 0 0 0; color: #ffffff; font-size: 12px;"><strong>Vendor:</strong> {{vendor_name}}</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Annual Vendor Review Overdue
==========================================

The annual review for {{vendor_name}} was due on {{due_date}} and is now {{days_overdue}} days overdue.

As the assigned stakeholder, you are required to complete the annual review, which includes:
- Confirming your role as the current stakeholder
- Reviewing and updating the scope of services
- Verifying vendor contact information

Complete your review here:
{{review_url}}

If you are no longer the stakeholder for this vendor, you can reassign it during the review process.

==========================================
Vendor: {{vendor_name}}

This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
];
