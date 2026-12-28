<?php
// One service credit rule in words, for the contract page and the service page. Set before including: $sl (a rule with its amounts).
$slTiers = json_decode((string)$sl['tiers'], true) ?: [];
$slParts = [t('contracts.sl_r_target', ContractSla::pct((int)$sl['target'])), t('contracts.sl_r_months', $sl['first_month'], $sl['last_month'] ?? t('contracts.sl_r_open')), $sl['zone']];
if ((int)$sl['fee_minor'] > 0) $slParts[] = t('contracts.sl_r_fee', ContractSla::money((int)$sl['fee_minor'], $sl['currency']), t('contracts.sl_per_' . (int)$sl['fee_months']));
foreach ($slTiers as $x) $slParts[] = t('contracts.sl_r_tier', ContractSla::pct((int)$x[0]), ContractSla::pct((int)$x[1]));
if ($sl['cap_month'] !== null) $slParts[] = t('contracts.sl_r_cap_month', ContractSla::pct((int)$sl['cap_month']));
if ($sl['cap_year'] !== null) $slParts[] = t('contracts.sl_r_cap_year', ContractSla::money((int)$sl['cap_year'], $sl['currency']));
if ($sl['claim_days'] !== null) $slParts[] = t('contracts.sl_r_claim', (int)$sl['claim_days']);
if ($sl['repeat_n'] !== null) $slParts[] = t('contracts.sl_r_repeat', (int)$sl['repeat_n'], (int)$sl['repeat_m']);
echo e(implode(' · ', $slParts));
