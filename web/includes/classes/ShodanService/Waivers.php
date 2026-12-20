<?php
// ShodanService: Finding waivers per vendor: list, add, remove. A trait of ShodanService: methods only; its constants
// and properties stay on the class.

trait ShodanServiceWaivers
{
    private function hasWaiversTable(): bool
    {
        if ($this->waiversTableCache !== null) {
            return $this->waiversTableCache;
        }

        try {
            $result = $this->db->fetchOne(
                "SELECT 1 AS ok FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendor_shodan_waivers'"
            );
            $this->waiversTableCache = !empty($result);
        } catch (Exception $e) {
            $this->waiversTableCache = false;
        }

        return $this->waiversTableCache;
    }

    /**
     * Get all active waivers for a vendor.
     */
    public function getWaiversForVendor(int $vendorOnboardingId): array
    {
        if (!$this->hasWaiversTable()) {
            return [];
        }

        return $this->db->fetchAll(
            'SELECT * FROM vendor_shodan_waivers
             WHERE vendor_onboarding_id = :vid
             ORDER BY category, subdomain, signal_name',
            [':vid' => $vendorOnboardingId]
        );
    }

    /**
     * Get all waivers across all vendors (for admin management page).
     */
    public function getAllWaivers(): array
    {
        if (!$this->hasWaiversTable()) {
            return [];
        }

        return $this->db->fetchAll(
            'SELECT w.*, v.vendor_name, v.vendor_domain
             FROM vendor_shodan_waivers w
             JOIN vendor_onboarding_requests v ON v.id = w.vendor_onboarding_id
             ORDER BY v.vendor_name, w.category, w.subdomain, w.signal_name'
        );
    }

    /**
     * Add a waiver for a specific signal + subdomain on a vendor.
     * Returns the waiver ID on success, false on failure.
     */
    public function addWaiver(int $vendorOnboardingId, string $signalName, string $category, string $subdomain, string $label, string $reason, string $waivedBy): int|false
    {
        if (!$this->hasWaiversTable()) {
            return false;
        }

        try {
            // Check if waiver already exists (UNIQUE constraint would catch it, but let's be explicit)
            $existing = $this->db->fetchOne(
                'SELECT id FROM vendor_shodan_waivers
                 WHERE vendor_onboarding_id = :vid AND signal_name = :sig AND subdomain = :sub',
                [':vid' => $vendorOnboardingId, ':sig' => $signalName, ':sub' => $subdomain]
            );

            if ($existing) {
                return (int)$existing['id'];
            }

            return $this->db->insert('vendor_shodan_waivers', [
                'vendor_onboarding_id' => $vendorOnboardingId,
                'signal_name' => $signalName,
                'category' => $category,
                'subdomain' => $subdomain,
                'label' => $label,
                'reason' => $reason,
                'waived_by' => $waivedBy,
            ]);
        } catch (Exception $e) {
            error_log('Failed to add Shodan waiver: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove a waiver by its ID.
     */
    public function removeWaiver(int $waiverId): bool
    {
        if (!$this->hasWaiversTable()) {
            return false;
        }

        try {
            $this->db->delete('vendor_shodan_waivers', 'id = :id', [':id' => $waiverId]);
            return true;
        } catch (Exception $e) {
            error_log('Failed to remove Shodan waiver: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove all waivers for a specific vendor.
     * Returns the number of waivers removed, or false on failure.
     */
    public function removeAllWaiversForVendor(int $vendorOnboardingId): int|false
    {
        if (!$this->hasWaiversTable()) {
            return false;
        }

        try {
            $count = $this->db->fetchOne(
                'SELECT COUNT(*) as cnt FROM vendor_shodan_waivers WHERE vendor_onboarding_id = :vid',
                [':vid' => $vendorOnboardingId]
            );
            $this->db->delete('vendor_shodan_waivers', 'vendor_onboarding_id = :vid', [':vid' => $vendorOnboardingId]);
            return (int)($count['cnt'] ?? 0);
        } catch (Exception $e) {
            error_log('Failed to remove all Shodan waivers for vendor: ' . $e->getMessage());
            return false;
        }
    }
}
