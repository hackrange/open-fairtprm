<?php
/**
 * The published policy page a vendor names in a questionnaire (the CCPA questionnaire's "CCPA policy URL"), read as a
 * source for Auto-Fill next to the vendor's documents.
 *
 * The address can come from a vendor, so it is only ever fetched through the outbound guard: public addresses only,
 * the checked address pinned, every redirect checked again.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
require_once __DIR__ . '/BreachEvidenceValidator.php';
require_once __DIR__ . '/DocumentTextExtractor.php';
require_once __DIR__ . '/OutboundGuard.php';
require_once __DIR__ . '/AIPlatformService.php';
require_once __DIR__ . '/VendorAssessmentService.php';

final class AssessmentPolicyPage
{
    /** assessment_questions.field_name of the question that holds the address. */
    public const FIELD = 'ccpa_policy_url';
    public const FILE_TYPE = 'autofill_source'; // assessment_files.file_type of an attached source
    public const MAX_FILES = 5;
    private const MIN_CHARS = 400; // less is a bot check or a page that only scripts can fill

    /** The question of this template that holds the address, or null. */
    public static function question(Database $db, int $templateId): ?array
    {
        return $db->fetchOne(
            'SELECT q.id, q.question_text FROM assessment_questions q JOIN assessment_sections s ON s.id = q.section_id
             WHERE s.template_id = :t AND q.field_name = :f ORDER BY q.id LIMIT 1',
            [':t' => $templateId, ':f' => self::FIELD]
        ) ?: null;
    }

    /** The address as it can be fetched ("example.com/privacy" gets https), or null when it is no web address. */
    public static function cleanUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2000 || preg_match('/[\s<>"\x00-\x1f]/', $url)) return null;
        if (!preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)) $url = 'https://' . $url;
        $p = parse_url($url);
        if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || isset($p['user']) || isset($p['pass'])) return null;
        return str_contains($p['host'] ?? '', '.') ? $url : null;
    }

    /**
     * Text of the page (a web page or a PDF), or null when it could not be read. When the website refuses this server,
     * the AI provider's own page reader is asked, for public addresses only. $via says which one read it.
     */
    public static function read(Database $db, string $url, int $maxChars, ?string &$via = null): ?string
    {
        $fetch = new BreachEvidenceValidator($db);
        $fetch->maxBytes = 5 * 1048576;
        $via = 'direct';
        $text = self::textOf($fetch->fetchPageBody($url), $maxChars);
        if ($text === null && OutboundGuard::publicTarget($url) !== null) {
            $via = 'ai_provider';
            $page = AIPlatformService::getInstance()->readWebPage($url, ['subject' => (string)parse_url($url, PHP_URL_HOST)]);
            $text = self::textOf($page, $maxChars);
        }
        if ($text === null) $via = null;
        return $text;
    }

    private static function textOf(?string $body, int $maxChars): ?string
    {
        if ($body === null || $body === '') return null;
        if (str_starts_with($body, '%PDF-')) return DocumentTextExtractor::extract($body, 'application/pdf', $maxChars, 150);
        $text = DocumentTextExtractor::htmlText($body);
        return mb_strlen($text) < self::MIN_CHARS ? null : mb_substr($text, 0, $maxChars);
    }

    /**
     * What the signed-in user may use Auto-Fill with on this assessment: 'all' (administrators and Cyber TPRM),
     * 'policy' (Legal, on a questionnaire that asks for the policy page: that page and the files attached to the
     * assessment, not the vendor's certificates, which Legal does not see), or null.
     */
    public static function access(Database $db, array $assessment): ?string
    {
        if (VendorAssessmentService::privilegedViewer()) return 'all';
        if (!hasGroup('legal') || hasGroup('auditor')) return null;
        return self::question($db, (int)$assessment['template_id']) ? 'policy' : null;
    }

    /** Files attached to the assessment as sources, oldest first; with their content when asked for. */
    public static function files(Database $db, int $assessmentId, bool $withData = false): array
    {
        return $db->fetchAll(
            'SELECT id, file_uuid, original_filename, mime_type, file_size, created_at' . ($withData ? ', encrypted_data' : '') . '
             FROM assessment_files WHERE assessment_id = :a AND file_type = :t ORDER BY id LIMIT ' . self::MAX_FILES,
            [':a' => $assessmentId, ':t' => self::FILE_TYPE]
        );
    }
}
