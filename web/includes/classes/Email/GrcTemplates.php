<?php
// EmailService default templates for the 'grc' category: GRC (task digests).
// Returned to getDefaultTemplateContent().
return [
                'task_digest' => [
                    'subject' => 'GRC Task Summary: {{task_count}} task(s) assigned to you',
                    'html' => '<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 0;">
<tr><td align="center">
<table width="640" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.1);">
  <tr><td style="background:{{header_color}};padding:24px 32px;">
    <h1 style="margin:0;color:#ffffff;font-size:20px;font-weight:600;">GRC Task Assignment Summary</h1>
  </td></tr>
  <tr><td style="padding:24px 32px;">
    <p style="margin:0 0 16px;color:#374151;font-size:14px;">Hello {{recipient_name}},</p>
    <p style="margin:0 0 16px;color:#374151;font-size:14px;">You have <strong>{{task_count}} task(s)</strong> assigned to you in the GRC Assessment module.</p>
    <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e7eb;border-radius:6px;overflow:hidden;margin-bottom:20px;">
      <tr style="background:#f9fafb;">
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Ref</th>
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Task</th>
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Assessment</th>
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Priority</th>
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Due</th>
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Status</th>
      </tr>
      {{task_rows_html}}
    </table>
    <p style="text-align:center;margin:20px 0;">
      <a href="{{assessment_url}}" style="display:inline-block;background:{{button_color}};color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:6px;font-size:14px;font-weight:600;">View My Tasks</a>
    </p>
  </td></tr>
  <tr><td style="background:{{footer_color}};padding:16px 32px;text-align:center;">
    <p style="margin:0;color:#ffffff;font-size:12px;opacity:0.8;">{{system_title}}</p>
  </td></tr>
</table>
</td></tr></table>
</body></html>',
                    'text' => 'GRC Task Assignment Summary

Hello {{recipient_name}},

You have {{task_count}} task(s) assigned to you in the GRC Assessment module.

Your Tasks:
{{task_rows_text}}

View your tasks: {{assessment_url}}',
                ],
];
