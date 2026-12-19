<?php
// VendorAssessmentService: features that act when an assessment is completed. Each runs alone; one failing never
// stops the others or the completion itself.
require_once __DIR__ . '/../ShadowSaasRequestService.php';
require_once __DIR__ . '/../VendorCoiService.php';

trait VendorAssessmentCompletionHooks
{
    private function runCompletionHooks(int $assessmentId): void
    {
        $hooks = [
            // A Shadow SaaS request form: mark the request submitted and tell the reviewers.
            'ShadowSaasRequestService' => fn() => (new ShadowSaasRequestService($this->db))->onAssessmentCompleted($assessmentId),
            // A COI form: file the certificate with the vendor and queue the AI read.
            'VendorCoiService' => fn() => (new VendorCoiService($this->db))->onAssessmentCompleted($assessmentId),
        ];
        foreach ($hooks as $class => $run) {
            try {
                $run();
            } catch (Throwable $e) {
                error_log($class . ' completion hook failed for assessment ' . $assessmentId . ': ' . $e->getMessage());
            }
        }
    }
}
