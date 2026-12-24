<?php
/** AIPlatformService: read a public web page with the AI provider's own page reader. */
trait AIPlatformPageReader
{
    /**
     * The text of a public web page, read by the provider (the Anthropic platform only), or null when it cannot.
     * Some websites refuse this server but admit the provider's reader by name in their robots.txt, which the
     * provider honors. The caller must have checked that the address is a public one.
     */
    public function readWebPage(string $url, array $options = []): ?string {
        if (!$this->isEnabled() || $this->getActivePlatform() !== 'anthropic' || strlen($url) > 250) return null;
        $messages = [['role' => 'user', 'content' => "Fetch {$url} and then reply with the single word DONE."]];
        $feature = 'web-page-read';
        $blocked = $this->budgetBlocks(false);
        if ($blocked !== null) {
            $this->logUsage($feature, $options, $messages, ['success' => false, 'error' => $blocked], 0, true);
            return null;
        }
        $t0 = microtime(true);
        $ch = curl_init($this->getApiUrl());
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER     => ['x-api-key: ' . $this->getAuthToken(), 'anthropic-version: 2023-06-01', 'content-type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode([
                'model'      => $this->getModel(),
                'max_tokens' => 1024,
                'messages'   => $messages,
                'tools'      => [['type' => 'web_fetch_20250910', 'name' => 'web_fetch', 'max_uses' => 1, 'max_content_tokens' => 40000]],
            ]),
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $data = json_decode((string)$raw, true);
        $data = is_array($data) ? $data : [];
        $text = $code === 200 ? self::pageFromReply($data) : null;
        if ($text === null) error_log("AIPlatformService: the provider did not return the page (HTTP {$code})");
        $this->logUsage($feature, $options, $messages, ['success' => $text !== null, 'usage' => $data['usage'] ?? null],
            (int)round((microtime(true) - $t0) * 1000), false);
        return $text;
    }

    /** The page in a reply that used the reader: its text, or the bytes of a PDF. Null when the reader failed. */
    public static function pageFromReply(array $reply): ?string {
        foreach ((array)($reply['content'] ?? []) as $block) {
            if (!is_array($block) || ($block['type'] ?? '') !== 'web_fetch_tool_result') continue;
            $source = $block['content']['content']['source'] ?? null;
            if (!is_array($source) || !is_string($source['data'] ?? null)) continue;
            if (($source['type'] ?? '') === 'base64') return base64_decode($source['data'], true) ?: null;
            return $source['data'] !== '' ? $source['data'] : null;
        }
        return null;
    }
}
