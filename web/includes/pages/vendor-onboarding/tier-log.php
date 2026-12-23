<?php
// vendor-onboarding: additional_information holds two things, the requester's own text and the tier change log
// (appended by every tier change). This takes them apart.

const TIER_LOG_MARK = '--- Tier Change Log ---';

/** [the free text, the tier change log or ''] */
function splitTierLog(?string $text): array
{
    // Some imported rows carry the line breaks as a literal \n.
    $text = str_replace('\n', "\n", (string)$text);
    $at = strpos($text, TIER_LOG_MARK);
    return $at === false ? [trim($text), ''] : [trim(substr($text, 0, $at)), trim(substr($text, $at))];
}
