<?php
require_once __DIR__ . '/FairCalculator/ControlNotes.php';
require_once __DIR__ . '/FairCalculator/Intelligence.php';
require_once __DIR__ . '/FairCalculator/Model.php';
require_once __DIR__ . '/FairCalculator/Results.php';

/**
 * FAIR (Factor Analysis of Information Risk) Calculator - Putting Dollar Signs on Fear
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Ever wondered "yeah but how much would it actually COST if this vendor gets hacked?"
 * This calculator answers that question using the FAIR methodology. Takes vendor security
 * data, feeds it through a series of risk calculations, and spits out an Annualized Loss
 * Expectancy (ALE) -- basically the dollar amount you should expect to lose per year from
 * this vendor relationship. The math boils down to:
 * Risk = How Often Bad Stuff Happens x How Much It Costs When It Does.
 * Or in FAIR-speak: ALE = Loss Event Frequency x Loss Magnitude, where
 * LEF = Threat Event Frequency x Vulnerability.
 *
 * v2: Now pulls real security intelligence from Shodan (CVEs, signals) and UpGuard
 * (risks, scores) directly from the database. Also enforces a revenue-based cap so
 * a $5M company doesn't get a $10M ALE.
 *
 * More info: https://www.fairinstitute.org/
 */

class FairCalculator
{
    use FairCalculatorControlNotes,
        FairCalculatorIntelligence,
        FairCalculatorModel,
        FairCalculatorResults;

    // ---------------------------------------------------------------
    // THREAT EVENT FREQUENCY MULTIPLIERS
    // How attractive is this vendor to attackers? Baseline is 1 event/year
    // and we multiply up based on data classification and threat landscape.
    // ---------------------------------------------------------------
    // TEF here means the frequency of MATERIAL threat events (serious attempts capable
    // of causing a loss), NOT raw scan/contact volume. Calibrated so an unremarkable
    // vendor sits below 1/yr and only prime, exposed targets approach the ceiling.
    const TEF_BASELINE             = 0.5;   // Baseline material threat events/year for an average vendor
    const TEF_CRITICAL_DATA        = 2.5;   // Crown-jewel data draws more serious, targeted attempts
    const TEF_SENSITIVE_DATA       = 1.8;   // Sensitive but not crown-jewels level
    const TEF_PUBLIC_DATA          = 0.4;   // Public/no sensitive data = a less interesting target
    const TEF_DATA_SHARING_BOOST   = 1.25;  // Sharing data = a somewhat larger attack surface
    const TEF_THREAT_INTEL_HIGH    = 1.5;   // Active threats in the sector raise attempt frequency
    const TEF_THREAT_INTEL_MEDIUM  = 1.2;   // Some chatter, stay alert

    // Shodan-driven TEF boosts (additive, not multiplicative)
    const TEF_PER_CRITICAL_CVE     = 0.15;  // Each critical CVE attracts some targeted exploitation
    const TEF_PER_HIGH_CVE         = 0.05;  // Each high CVE, a smaller pull
    const TEF_CRITICAL_CVE_CAP     = 3;     // Max CVEs counted for TEF boost
    const TEF_HIGH_CVE_CAP         = 3;
    const TEF_EXPOSED_DB           = 0.5;   // Exposed database port = scanner magnet
    const TEF_EXPOSED_ADMIN        = 0.25;  // Exposed admin panel = unwanted attention
    const TEF_MANY_OPEN_PORTS      = 0.25;  // >10 open ports = larger attack surface
    const TEF_CEILING              = 6.0;   // Even prime targets see a bounded rate of material attempts

    // ---------------------------------------------------------------
    // VULNERABILITY BASELINES & GRADE MULTIPLIERS
    // Maps security grades to "probability an attack succeeds."
    // Start at 50% (coin flip) and adjust based on actual security posture.
    // ---------------------------------------------------------------
    // Vulnerability = P(a material threat event becomes an actual loss event). This is a
    // CONDITIONAL probability, not "how bad is the vendor" -- most serious attempts still
    // do NOT end in a material breach, so it stays well below 1.0. The grade constants are
    // RELATIVE multipliers on the baseline (C = average = 1.0x). There is deliberately no
    // separate D/F penalty: the grade multiplier already encodes posture (double-counting
    // it previously slammed every D/F vendor into the ceiling, erasing all other signal).
    const VULN_BASELINE            = 0.20;  // Average vendor: ~1 in 5 material attempts lands
    const VULN_GRADE_A             = 0.40;  // Excellent posture -> 0.20 x 0.40 = 0.08
    const VULN_GRADE_B             = 0.60;  // Good            -> 0.12
    const VULN_GRADE_C             = 1.00;  // Average         -> 0.20
    const VULN_GRADE_D             = 1.60;  // Below average   -> 0.32
    const VULN_GRADE_F             = 2.20;  // Failing         -> 0.44
    const VULN_ISO_27001_DISCOUNT  = 0.55;  // ISO cert = 45% reduction (the organization's rule)
    const VULN_NO_VULN_MGMT        = 1.5;   // No vuln management? 50% penalty
    const VULN_EXCELLENT_VULN_MGMT = 0.7;   // Automated scanning? Gold star. 30% off.
    const VULN_NO_PATCHING         = 1.4;   // Unpatched = 40% more vulnerable
    const VULN_AUTO_PATCHING       = 0.8;   // Auto-patch within 24hrs? 20% off
    const VULN_MFA_DISCOUNT        = 0.7;   // MFA alone prevents a massive chunk of attacks
    const VULN_LEAST_PRIVILEGE     = 0.85;  // Least privilege = 15% reduction on top
    const VULN_FLOOR               = 0.01;  // Nothing is perfectly secure (1% minimum)
    const VULN_CEILING             = 0.55;  // A single threat event rarely exceeds ~55% chance of material loss

    // Shodan signal-based vulnerability adjustments (additive to the 0-1 score)
    const VULN_PER_CRITICAL_CVE    = 0.04;  // Each critical CVE adds 4% conditional loss probability
    const VULN_PER_HIGH_CVE        = 0.02;  // Each high CVE adds 2%
    const VULN_NO_DMARC            = 0.03;  // No DMARC = phishing door wide open
    const VULN_NO_SPF              = 0.03;  // No SPF = spoofable
    const VULN_TLS10_ENABLED       = 0.05;  // TLS 1.0 = downgrade attacks possible
    const VULN_SELF_SIGNED         = 0.05;  // Self-signed cert = trust issues
    const VULN_EXPOSED_DB          = 0.06;  // Exposed database = direct data access risk
    const VULN_EXPOSED_ADMIN       = 0.06;  // Exposed admin = brute-force target
    const VULN_SHARED_HOSTING      = 0.05;  // Shared/residential = noisy neighbors
    const VULN_WAF_DISCOUNT        = -0.06; // WAF/CDN = attacks get filtered
    const VULN_TLS13_DISCOUNT      = -0.03; // TLS 1.3 = modern crypto
    const VULN_HSTS_DISCOUNT       = -0.03; // HSTS = no SSL stripping
    const VULN_ENTERPRISE_CLOUD    = -0.03; // Enterprise cloud = baseline security
    const VULN_NO_CVES_DISCOUNT    = -0.05; // Clean CVE slate = well maintained
    const VULN_DMARC_REJECT        = -0.03; // DMARC reject = phishing protection
    const VULN_SPF_HARD_FAIL       = -0.02; // SPF hard fail = spoofing protection
    const VULN_STD_PORTS_ONLY      = -0.02; // Only standard ports = minimal exposure

    // UpGuard-based vulnerability adjustments
    const VULN_PER_UG_CRITICAL     = 0.02;  // Each UpGuard critical risk
    const VULN_PER_UG_HIGH         = 0.01;  // Each UpGuard high risk
    const VULN_UG_CRITICAL_CAP     = 5;     // Max UpGuard risks counted
    const VULN_UG_HIGH_CAP         = 5;
    const VULN_UG_GRADE_A_BONUS    = -0.05; // UpGuard A-grade bonus
    const VULN_UG_GRADE_F_PENALTY  = 0.10;  // UpGuard F-grade penalty

    // UpGuard high-risk reputational damage escalation threshold
    const UG_HIGH_RISK_THRESHOLD   = 10;    // >10 high+critical risks = increased rep damage
    const REP_DAMAGE_ESCALATED     = 0.30;  // Escalated reputational damage rate

    // ---------------------------------------------------------------
    // SECONDARY LOSS MULTIPLIERS
    // The aftermath costs that keep CFOs up at night.
    // ---------------------------------------------------------------
    const REPUTATIONAL_DAMAGE_PERCENT  = 0.20; // Conservative: 20% of total breach cost
    const LOW_RISK_ALE_CAP             = 1000; // Cap for vendors with no data sharing + low impact

    // ---------------------------------------------------------------
    // RISK LEVEL THRESHOLDS
    // Translates dollar amounts into "how worried should I be?" labels.
    // ---------------------------------------------------------------
    const RISK_VERY_LOW_MAX  = 1000;     // Sleep well (1,000 itself included: the low exposure cap)
    const RISK_LOW_MAX       = 10000;    // Keep an eye on it
    const RISK_MEDIUM_MAX    = 50000;    // Budget for it
    const RISK_HIGH_MAX      = 250000;   // Management should know
    const RISK_VERY_HIGH_MAX = 1000000;  // Board should know
    // Above RISK_VERY_HIGH_MAX = Critical (everyone should know, and possibly panic)

    // ---------------------------------------------------------------
    // LIABILITY / INSURANCE
    // ---------------------------------------------------------------
    // An organizational rule of thumb. A yearly average cannot say what one severe event would cost.
    const LIABILITY_MULTIPLIER = 3.0;

    // ---------------------------------------------------------------
    // LOSS EVENT FREQUENCY CEILING
    // Hard real-world backstop. Published breach base rates (Verizon DBIR, Cyentia
    // IRIS, insurer actuarial data) put a single organization's annual probability of
    // a MATERIAL breach in the ~5-15% range, with even poor-posture firms rarely above
    // ~50%. An LEF above 1.0 implies more than one material breach per year, every
    // year -- which is not realistic for one vendor. No input path may exceed this.
    // ---------------------------------------------------------------
    const LEF_CEILING = 1.0;

    /** Counts up when a rule of the calculation changes; stored with each result (see recheckReasons). */
    const MODEL_VERSION = 3;

    // ---------------------------------------------------------------
    // DEFAULT BREACH COSTS (fallbacks if app_config is empty)
    // ---------------------------------------------------------------
    const DEFAULT_PII_COST  = 160;      // $160/record (IBM Cost of a Data Breach 2025, customer PII)
    const DEFAULT_SPII_COST = 200;      // $200/record for SSNs, health data
    const DEFAULT_SOX_PENALTY = 5000000; // $5M flat -- Sarbanes-Oxley doesn't mess around

    // ---------------------------------------------------------------
    // RECORD-COUNT SCALING
    // Per-record averages (IBM/Ponemon) come from breaches of a few thousand to
    // ~100k records and fold fixed response costs into each record, so cost does
    // NOT grow linearly with record count. Published fits are sublinear: total
    // cost ~ records^0.76 (Jacobs 2014, Ponemon data) down to ~records^0.3
    // (Romanosky 2016, Advisen data incl. large breaches). Up to the threshold the
    // full per-record rate applies; beyond it, cost grows by the exponent.
    // Exponent 1.0 restores the old linear model.
    // ---------------------------------------------------------------
    const DEFAULT_RECORD_SCALE_THRESHOLD = 10000;
    const DEFAULT_RECORD_SCALE_EXPONENT  = 0.76;

}
