#!/usr/bin/env php
<?php
/**
 * AI Job Queue Processor
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Processes AI tasks that were queued by the web UI so that long-running AI
 * API calls don't block Apache worker threads. Runs every minute via cron.
 *
 * Supported job types:
 *   - fair_analysis        (FAIR risk analysis via AI)
 *   - contract_pricing     (contract document pricing extraction via AI)
 *   - assessment_autofill  (assessment questionnaire auto-fill via AI)
 *
 * Flow:
 *   1. User clicks an AI button in the web UI
 *   2. Web endpoint validates input, builds prompt, queues job in ai_job_queue
 *   3. This cron picks up pending jobs, calls the AI API, stores results
 *   4. Frontend polling detects completion and displays results
 *
 * Usage:
 *   php ai-queue.php [--verbose] [--help]
 */

// ---- CLI GUARD ----
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from the command line.');
}

// ---- PATH SETUP ----
define('CRON_ROOT', dirname(__FILE__));
$_appRoot = dirname(CRON_ROOT);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $_appRoot);
    define('INCLUDES_PATH', $_appRoot . '/includes');
    define('CLASSES_PATH', $_appRoot . '/includes/classes');
    define('CONFIG_PATH', $_appRoot . '/config');
}
chdir(APP_ROOT);

// ---- PARSE CLI ARGUMENTS ----
$options = getopt('', ['verbose', 'help']);

if (isset($options['help'])) {
    showHelp();
    exit(0);
}

$verbose = isset($options['verbose']);
// ---- BOOTSTRAP THE APP ----
try {
    require_once APP_ROOT . '/includes/init.php';
    require_once APP_ROOT . '/includes/classes/AIPlatformService.php';
    require_once __DIR__ . '/../includes/partials/ai-queue-postprocess.php';
} catch (Exception $e) {
    CronHelper::error("Failed to initialize application: " . $e->getMessage());
    exit(1);
}

// ---- LOCK FILE ----
$cron = new CronHelper('ai-queue');

if (!$cron->acquireLock()) {
    if ($verbose) {
        CronHelper::warn("Another instance is already running. Exiting.");
    }
    exit(0);
}

$exitCode = 0;

try {
    $db = Database::getInstance();

    // ---- FIND PENDING JOBS ----
    // Process up to 3 jobs per run (AI calls are heavy, don't overload)
    $pending = $db->fetchAll(
        "SELECT id, job_type, user_id, request_payload, created_at
         FROM ai_job_queue
         WHERE status = 'pending'
         ORDER BY created_at ASC
         LIMIT 3"
    );

    // Recover stuck jobs: if a job has been 'processing' for over 5 minutes,
    // the worker likely crashed. Reset it to 'failed' so the user gets feedback.
    $db->query(
        "UPDATE ai_job_queue SET status = 'failed', error_message = 'Processing timed out. Please try again.', completed_at = NOW()
         WHERE status = 'processing' AND started_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)"
    );

    // Clean up old completed/failed jobs (older than 24 hours)
    $db->query(
        "DELETE FROM ai_job_queue WHERE status IN ('completed', 'failed') AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
    );

    if (empty($pending)) {
        if ($verbose) {
            CronHelper::info("No pending AI jobs found.");
        }
        $cron->releaseLock();
        exit(0);
    }

    $cron->logExecutionStart($db);

    CronHelper::info("Found " . count($pending) . " pending AI job(s)");

    $ai = AIPlatformService::getInstance();
    $processed = 0;
    $succeeded = 0;
    $failed = 0;
    $errors = [];

    foreach ($pending as $job) {
        $jobId = (int) $job['id'];
        $jobType = $job['job_type'];

        // Safety: skip jobs older than 10 minutes (user probably gave up)
        $createdAt = strtotime($job['created_at']);
        if ($createdAt && (time() - $createdAt) > 600) {
            CronHelper::warn("Job #{$jobId} ({$jobType}): older than 10 minutes, marking as failed");
            $db->update('ai_job_queue', [
                'status' => 'failed',
                'error_message' => 'Job timed out in queue (exceeded 10 minutes)',
                'completed_at' => date('Y-m-d H:i:s'),
            ], 'id = :id', [':id' => $jobId]);
            continue;
        }

        // Atomic claim: set status to processing
        $db->query(
            "UPDATE ai_job_queue SET status = 'processing', started_at = NOW() WHERE id = ? AND status = 'pending'",
            [$jobId]
        );

        // Verify we claimed it
        $check = $db->fetchOne("SELECT status FROM ai_job_queue WHERE id = ?", [$jobId]);
        if (!$check || $check['status'] !== 'processing') {
            if ($verbose) {
                CronHelper::info("Job #{$jobId}: already claimed by another process, skipping");
            }
            continue;
        }

        $processed++;
        CronHelper::info("Processing job #{$jobId} ({$jobType})");

        $payload = json_decode($job['request_payload'], true);
        if (!$payload || empty($payload['messages'])) {
            $db->update('ai_job_queue', [
                'status' => 'failed',
                'error_message' => 'Invalid request payload',
                'completed_at' => date('Y-m-d H:i:s'),
            ], 'id = :id', [':id' => $jobId]);
            $failed++;
            $errors[] = "Job #{$jobId}: Invalid request payload";
            continue;
        }

        try {
            // Call AI
            $aiOptions = $payload['ai_options'] ?? [];
            // Usage log: name the feature (fair_analysis, ...) rather than the worker script.
            $aiOptions['feature'] = $aiOptions['feature'] ?? $jobType;
            // Audit log: the user who queued the job, plus whatever report the
            // endpoint described. user_id comes from the job row, never the payload.
            $aiOptions['audit'] = (is_array($aiOptions['audit'] ?? null) ? $aiOptions['audit'] : [])
                + ['report' => str_replace('_', ' ', $jobType)];
            $aiOptions['audit']['user_id'] = (int)$job['user_id'];
            $result = $ai->chatCompletion($payload['messages'], $aiOptions);

            if (!$result['success']) {
                throw new Exception('Service error: ' . ($result['error'] ?? 'Unknown error'));
            }

            // Post-process based on job type
            $resultData = postProcessResult($jobType, $result['content'], $payload['context'] ?? []);

            $db->update('ai_job_queue', [
                'status' => 'completed',
                'result_payload' => json_encode($resultData),
                'completed_at' => date('Y-m-d H:i:s'),
            ], 'id = :id', [':id' => $jobId]);

            $succeeded++;
            CronHelper::info("  Job #{$jobId} completed successfully");

        } catch (Exception $e) {
            $errorMsg = $e->getMessage();
            $db->update('ai_job_queue', [
                'status' => 'failed',
                'error_message' => $errorMsg,
                'completed_at' => date('Y-m-d H:i:s'),
            ], 'id = :id', [':id' => $jobId]);
            $failed++;
            $errors[] = "Job #{$jobId}: {$errorMsg}";
            CronHelper::error("  Job #{$jobId} failed: {$errorMsg}");
        }
    }

    if ($processed > 0) {
        CronHelper::info("Queue processing complete: {$processed} processed, {$succeeded} succeeded, {$failed} failed");
    }

    $cron->logExecutionComplete($db, $processed, $succeeded, $failed, $errors);

} catch (Exception $e) {
    CronHelper::error("Fatal error: " . $e->getMessage());
    if (isset($db)) {
        $cron->logExecutionFailed($db, $e->getMessage());
    }
    $exitCode = 1;
}

$cron->releaseLock();
exit($exitCode);

// =============================================================================
// HELP TEXT
// =============================================================================

function showHelp(): void
{
    echo <<<HELP
AI Job Queue Processor

Processes AI tasks queued by the web UI (FAIR analysis, contract pricing
extraction, assessment auto-fill) so that long-running AI API calls
don't block Apache worker threads.

USAGE:
    php ai-queue.php [OPTIONS]

OPTIONS:
    --verbose   Show detailed progress information
    --help      Display this help message

CRON SETUP:
    * * * * * /usr/bin/php /path/to/cron/ai-queue.php >> /var/log/php/cron-ai-queue.log 2>&1

HOW IT WORKS:
    1. User clicks an AI button in the web UI
    2. Web endpoint validates input, builds prompt, queues job
    3. This script picks up pending jobs and calls the AI API
    4. Frontend polling detects completion and displays results

SAFETY:
    - Lock file prevents overlapping executions
    - Atomic DB claims prevent duplicate processing
    - Stale jobs (>10 min) are automatically expired
    - Old completed/failed jobs are cleaned up after 24 hours

HELP;
}
