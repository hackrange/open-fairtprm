<?php
/**
 * GRC Policy Review Reminder - Cron Job
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Emails the owner of each policy whose review is due within 30 days or overdue,
 * at most once a week per policy.
 *
 * Schedule: Daily at 5 AM
 * Usage: php /var/www/html/cron/grc-policy-reminders.php [--verbose] [--help]
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$verbose = in_array('--verbose', $argv ?? []);
$help = in_array('--help', $argv ?? []);

if ($help) {
    echo "GRC Policy Review Reminder\n";
    echo "Usage: php grc-policy-reminders.php [--verbose] [--help]\n";
    exit(0);
}

define('APP_ROOT', dirname(__DIR__));
define('INCLUDES_PATH', APP_ROOT . '/includes');
define('CLASSES_PATH', APP_ROOT . '/includes/classes');
define('CONFIG_PATH', APP_ROOT . '/config');
require_once INCLUDES_PATH . '/init.php';

try {
    $db = Database::getInstance();

    // Find policies due for review (within 30 days or overdue)
    $duePolices = $db->fetchAll(
        "SELECT p.*, u.full_name as owner_name, u.email as owner_email
         FROM grc_policies p
         LEFT JOIN users u ON u.id = p.owner_user_id AND u.is_active = 1
         WHERE p.is_active = 1 AND p.status <> 'retired'
           AND p.next_review_date IS NOT NULL
           AND p.next_review_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)"
    );

    if ($verbose) echo date('Y-m-d H:i:s') . " - " . count($duePolices) . " policies due for review\n";

    $emailService = new EmailService($db, new Encryption());
    if (!$emailService->isEnabled()) {
        if ($verbose) echo "  Email is turned off. Nothing sent.\n";
        $duePolices = [];
    }

    foreach ($duePolices as $policy) {
        if (empty($policy['owner_email'])) continue;
        // One reminder a week, not one a day
        $recent = $db->fetchOne(
            "SELECT id FROM grc_policy_review_schedule
             WHERE policy_id = :pid AND reminder_sent_at > DATE_SUB(NOW(), INTERVAL 156 HOUR) LIMIT 1",
            [':pid' => $policy['id']]
        );
        if ($recent) continue;

        // Recorded only when it went out, so a failed send is tried again tomorrow
        if ($emailService->sendPolicyReviewReminder($policy, (string)$policy['owner_email'])) {
            $db->insert('grc_policy_review_schedule', [
                'policy_id' => $policy['id'],
                'scheduled_date' => date('Y-m-d'),
                'reviewer_user_id' => $policy['owner_user_id'],
                'status' => 'pending',
                'reminder_sent_at' => date('Y-m-d H:i:s'),
            ]);
            if ($verbose) echo "  Sent reminder for: {$policy['policy_ref']} to {$policy['owner_email']}\n";
        } elseif ($verbose) {
            echo "  Could not send the reminder for: {$policy['policy_ref']}\n";
        }
    }

    if ($verbose) echo date('Y-m-d H:i:s') . " - Complete\n";
} catch (Throwable $e) {
    error_log('GRC policy reminder error: ' . $e->getMessage());
    if ($verbose) echo "ERROR: " . $e->getMessage() . "\n";
}
