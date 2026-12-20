<?php
// EmailService default templates for the 'procurement' category: procurement (requests, digests).
// Returned to getDefaultTemplateContent().
return [
                'contract_expiring' => [
                    'subject' => 'Contract Expiring Soon: {{contract_name}} - {{vendor_name}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #FFF3CD; border-left: 4px solid #FFC107; padding: 15px 30px;"><p style="margin: 0; color: #856404; font-size: 16px; font-weight: bold;">Contract Expiring Soon</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">The contract <strong>{{contract_name}}</strong> for vendor <strong>{{vendor_name}}</strong> is expiring in <strong>{{days_until_expiry}} days</strong> on <strong>{{expiration_date}}</strong>.</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">Contract type: <strong>{{contract_type}}</strong></p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">Please review this contract and take appropriate action before the expiration date.</p>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;"><tr><td align="center"><a href="{{contract_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">View Contract</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Contract Expiring Soon
==========================================

The contract {{contract_name}} for vendor {{vendor_name}} is expiring in {{days_until_expiry}} days on {{expiration_date}}.

Contract type: {{contract_type}}

Please review this contract and take appropriate action before the expiration date.

View contract: {{contract_url}}

==========================================
This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
                'contract_expired' => [
                    'subject' => 'Contract Expired: {{contract_name}} - {{vendor_name}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #F8D7DA; border-left: 4px solid #DC3545; padding: 15px 30px;"><p style="margin: 0; color: #721C24; font-size: 16px; font-weight: bold;">Contract Expired</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">The contract <strong>{{contract_name}}</strong> for vendor <strong>{{vendor_name}}</strong> expired on <strong>{{expiration_date}}</strong> and is now <strong>{{days_overdue}} days overdue</strong>.</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">Contract type: <strong>{{contract_type}}</strong></p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">Immediate action is required to renew or address this expired contract.</p>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;"><tr><td align="center"><a href="{{contract_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">View Contract</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Contract Expired
==========================================

The contract {{contract_name}} for vendor {{vendor_name}} expired on {{expiration_date}} and is now {{days_overdue}} days overdue.

Contract type: {{contract_type}}

Immediate action is required to renew or address this expired contract.

View contract: {{contract_url}}

==========================================
This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
                'case_assigned' => [
                    'subject' => 'Contract Case Assigned: {{case_title}}',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr><td align="center">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <tr><td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}<h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1></td></tr>
                <tr><td style="background-color: #D1ECF1; border-left: 4px solid #17A2B8; padding: 15px 30px;"><p style="margin: 0; color: #0C5460; font-size: 16px; font-weight: bold;">Contract Case Assigned to You</p></td></tr>
                <tr><td style="padding: 30px;">
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">A contract expiration case has been assigned to you by <strong>{{assigned_by}}</strong>.</p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">Case: <strong>{{case_title}}</strong></p>
                    <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">Vendor: <strong>{{vendor_name}}</strong></p>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;"><tr><td align="center"><a href="{{case_url}}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">View Case</a></td></tr></table>
                </td></tr>
                <tr><td style="background-color: {{footer_color}}; padding: 20px 30px;"><p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p></td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>',
                    'text' => 'Contract Case Assigned to You
==========================================

A contract expiration case has been assigned to you by {{assigned_by}}.

Case: {{case_title}}
Vendor: {{vendor_name}}

View case: {{case_url}}

==========================================
This is an automated notification from {{system_title}}. Please do not reply to this email.',
                ],
];
