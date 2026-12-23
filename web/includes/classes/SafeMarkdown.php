<?php
/**
 * Small Markdown renderer for policy text: headings, lists, tables, quotes, code, bold, italic and links.
 * The whole text is HTML-encoded first and only tags written here are added, so raw HTML in a policy stays text.
 */
class SafeMarkdown
{
    public static function render(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\x00"], ["\n", "\n", ''], $text);
        $lines = explode("\n", htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        $out = [];
        $para = [];
        $flush = function () use (&$out, &$para) {
            if ($para) $out[] = '<p>' . implode("<br>\n", array_map([self::class, 'inline'], $para)) . '</p>';
            $para = [];
        };
        for ($i = 0, $n = count($lines); $i < $n; $i++) {
            $line = $lines[$i];
            $trim = trim($line);
            if ($trim === '') { $flush(); continue; }
            if (str_starts_with($trim, '```')) {
                $flush();
                $code = [];
                for ($i++; $i < $n && !str_starts_with(trim($lines[$i]), '```'); $i++) $code[] = $lines[$i];
                $out[] = '<pre><code>' . implode("\n", $code) . '</code></pre>';
                continue;
            }
            if (preg_match('/^(#{1,6})\s+(.+?)\s*#*$/', $trim, $m)) {
                $flush();
                $h = min(6, strlen($m[1]) + 1);   // the page title is the h1
                $out[] = "<h$h>" . self::inline($m[2]) . "</h$h>";
                continue;
            }
            if (preg_match('/^(\*\s*){3,}$|^(-\s*){3,}$|^(_\s*){3,}$/', $trim)) { $flush(); $out[] = '<hr>'; continue; }
            if (str_starts_with($trim, '&gt;')) {
                $flush();
                $quote = [];
                for (; $i < $n && str_starts_with(trim($lines[$i]), '&gt;'); $i++) $quote[] = self::inline(trim(substr(trim($lines[$i]), 4)));
                $i--;
                $out[] = '<blockquote>' . implode("<br>\n", $quote) . '</blockquote>';
                continue;
            }
            if (str_contains($trim, '|') && $i + 1 < $n && preg_match('/^\|?\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)*\|?$/', trim($lines[$i + 1]))) {
                $flush();
                $rows = '<thead>' . self::row($trim, 'th') . '</thead><tbody>';
                for ($i += 2; $i < $n && trim($lines[$i]) !== '' && str_contains($lines[$i], '|'); $i++) $rows .= self::row(trim($lines[$i]), 'td');
                $i--;
                $out[] = '<table>' . $rows . '</tbody></table>';
                continue;
            }
            if (self::item($line)) {
                $flush();
                $items = [];
                for (; $i < $n && trim($lines[$i]) !== ''; $i++) {
                    if ($it = self::item($lines[$i])) $items[] = $it;
                    elseif (preg_match('/^\s+\S/', $lines[$i])) $items[count($items) - 1][2] .= ' ' . trim($lines[$i]);
                    else break;
                }
                $i--;
                $out[] = self::lists($items);
                continue;
            }
            $para[] = $trim;
        }
        $flush();
        return implode("\n", $out);
    }

    /** One list line as [indent, ul|ol, text, first number], or null. */
    private static function item(string $line): ?array
    {
        if (!preg_match('/^(\s*)([-*+]|\d{1,4}[.)])\s+(.+)$/', $line, $m)) return null;
        $num = ctype_digit($m[2][0]);
        return [strlen(str_replace("\t", '    ', $m[1])), $num ? 'ol' : 'ul', $m[3], $num ? (int)$m[2] : 1];
    }

    private static function lists(array $items): string
    {
        $html = '';
        $open = [];
        foreach ($items as [$indent, $tag, $text, $num]) {
            while (count($open) > 1 && $indent < end($open)[0]) $html .= '</li></' . array_pop($open)[1] . '>';
            $top = $open ? end($open) : null;
            if ($top === null || $indent > $top[0] + 1) {
                $html .= "<$tag" . ($tag === 'ol' && $num !== 1 ? ' start="' . $num . '"' : '') . '>';
                $open[] = [$indent, $tag];
            } elseif ($top[1] !== $tag) {
                $html .= '</li></' . array_pop($open)[1] . "><$tag>";
                $open[] = [$indent, $tag];
            } else {
                $html .= '</li>';
            }
            $html .= '<li>' . self::inline($text);
        }
        while ($open) $html .= '</li></' . array_pop($open)[1] . '>';
        return $html;
    }

    private static function row(string $line, string $cell): string
    {
        $html = '';
        foreach (explode('|', trim($line, '| ')) as $c) $html .= "<$cell>" . self::inline(trim($c)) . "</$cell>";
        return "<tr>$html</tr>";
    }

    /** Inline marks on text that is already encoded. Links: http, https and mailto only. */
    private static function inline(string $s): string
    {
        $keep = [];
        $stash = function (string $html) use (&$keep): string { $keep[] = $html; return "\x00" . (count($keep) - 1) . "\x00"; };
        $s = preg_replace_callback('/`([^`]+)`/', fn($m) => $stash('<code>' . $m[1] . '</code>'), $s) ?? $s;
        $s = preg_replace_callback('/\[([^\[\]]+)\]\(((?:https?:\/\/|mailto:)[^\s()<>"\']+)\)/i',
            fn($m) => $stash('<a href="' . $m[2] . '" target="_blank" rel="noopener noreferrer">') . $m[1] . $stash('</a>'), $s) ?? $s;
        $s = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*|(?<!\w)__(?=\S)(.+?)(?<=\S)__(?!\w)/', '<strong>$1$2</strong>', $s) ?? $s;
        $s = preg_replace('/(?<![\w*])\*(?=[^\s*])(.+?)(?<=[^\s*])\*(?![\w*])|(?<!\w)_(?=[^\s_])(.+?)(?<=[^\s_])_(?!\w)/', '<em>$1$2</em>', $s) ?? $s;
        return preg_replace_callback('/\x00(\d+)\x00/', fn($m) => $keep[(int)$m[1]] ?? '', $s) ?? $s;
    }
}
