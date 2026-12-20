<?php
// BreachEvidenceValidator: Validator settings from app_config. A trait of BreachEvidenceValidator: methods only; its
// constants and properties stay on the class.

trait BreachEvidenceValidatorSettings
{
    /**
     * Read a breach-verification setting from app_config with a default.
     * Values are cached for the life of the process (one cron run).
     */
    private function setting(string $key, string $default = ''): string {
        if (!array_key_exists($key, $this->settings)) {
            try {
                $row = $this->db->fetchOne(
                    "SELECT config_value FROM app_config WHERE config_key = :k",
                    [':k' => $key]
                );
            } catch (Throwable $e) {
                $row = null;
            }
            $val = $row['config_value'] ?? null;
            $this->settings[$key] = ($val === null || $val === '') ? $default : (string)$val;
        }
        return $this->settings[$key];
    }

    private function boolSetting(string $key, bool $default): bool {
        $raw = $this->setting($key, $default ? '1' : '0');
        return in_array(strtolower(trim($raw)), ['1', 'true', 'yes', 'on'], true);
    }

    public function isEnabled(): bool {
        return $this->boolSetting('breach_verify_enabled', true);
    }

    private function fetchEnabled(): bool {
        return $this->boolSetting('breach_verify_fetch', true);
    }

    /**
     * Minimum number of incident-specific, independently-hosted articles an
     * AI-generated alert must cite. Floor of 2 - a single source is not
     * corroboration, and the whole failure mode is one narrative repeated.
     */
    private function minArticles(): int {
        return max(1, min(4, (int)$this->setting('breach_verify_min_articles', '1')));
    }
}
