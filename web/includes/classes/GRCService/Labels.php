<?php
// GRCService: Display names for stored values: evidence types and status, policy categories, assessment status. A trait
// of GRCService: methods only; its constants and properties stay on the class.

trait GRCServiceLabels
{
    /** The values of grc_policies.category, in the order they are offered. */
    public static function policyCategories(): array {
        return ['security', 'privacy', 'compliance', 'access_control', 'incident_response', 'business_continuity', 'hr', 'it', 'operational', 'other'];
    }

    /** The values of grc_evidence.evidence_type. */
    public static function evidenceTypes(): array {
        return ['document', 'screenshot', 'api_log', 'report', 'configuration', 'certificate', 'policy', 'automated', 'manual_upload', 'control_test'];
    }

    public static function policyCategoryLabel(?string $category): string {
        return self::valueLabel('grc_policies.category_', $category);
    }

    public static function policyStatusLabel(?string $status): string {
        return self::valueLabel('grc_policies.status_', $status);
    }

    public static function evidenceTypeLabel(?string $type): string {
        return self::valueLabel('grc-evidence.type_', $type);
    }

    public static function assessmentStatusLabel(?string $status): string {
        return self::valueLabel('grc-framework-report.astatus_', $status);
    }

    public static function assessmentTypeLabel(?string $type): string {
        return self::valueLabel('grc-framework-report.type_', $type);
    }

    public static function auditStatusLabel(?string $status): string {
        return self::valueLabel('grc-audits.status_', $status);
    }

    public static function auditTypeLabel(?string $type): string {
        return self::valueLabel('grc-audits.type_', $type);
    }

    public static function taskStatusLabel(?string $status): string {
        return self::valueLabel('grc-tasks.', $status);
    }

    public static function taskTypeLabel(?string $type): string {
        return self::valueLabel('grc-assessment.', $type ?: 'evidence_request');
    }

    public static function riskStatusLabel(?string $status): string {
        return $status === 'closed' ? t('grc-risks.status_closed') : self::valueLabel('grc-assessment.', $status);
    }

    public static function riskTreatmentLabel(?string $treatment): string {
        return self::valueLabel('grc-risks.treatment_', $treatment);
    }

    /** Priority of a task or a plan, severity of a finding. */
    public static function priorityLabel(?string $priority): string {
        return self::valueLabel('grc-assessment.', $priority);
    }

    /** What an evidence row's status is today: a passed valid-until date means expired, whatever was stored. */
    public static function evidenceStatus(array $ev): string {
        $until = $ev['valid_until'] ?? null;
        $stored = (string)($ev['status'] ?? '') ?: 'current';
        if (empty($until) || $stored !== 'current') return $stored;
        $ts = strtotime((string)$until);
        if ($ts === false) return $stored;
        return $ts < time() ? 'expired' : ($ts < strtotime('+30 days') ? 'expiring' : $stored);
    }

    public static function evidenceStatusLabel(array $ev): string {
        return self::valueLabel('grc-evidence.status_', self::evidenceStatus($ev));
    }

    /** The translated name of a stored value; an unknown value is shown in plain words. */
    private static function valueLabel(string $prefix, ?string $value): string {
        if ($value === null || $value === '') return '-';
        $label = t($prefix . $value);
        return $label !== $prefix . $value ? $label : ucfirst(str_replace('_', ' ', $value));
    }
}
