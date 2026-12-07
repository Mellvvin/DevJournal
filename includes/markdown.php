<?php
declare(strict_types=1);

/**
 * A small, safe Markdown renderer.
 *
 * Safety model: every piece of text is HTML-escaped BEFORE any markup is added, and only
 * http(s) links are allowed, so authors cannot inject scripts or raw HTML.
 *
 * Supported: # ## ### headings, **bold**, *italic*, `code`, ``` fenced code ```, - / * lists,
 * 1. lists, > quotes, --- rules, [text](https://url), paragraphs.
 *
 * @return array{html: string, toc: list<array{level:int,id:string,text:string}>}
 */
function render_markdown(string $src): array {
    $src = str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $src);
    $lines = explode("\n", $src);
    $html = [];
    $toc = [];
    $usedIds = [];
    $para = [];
    $listType = null;          // 'ul' | 'ol' | null
    $inQuote = false;
    $quote = [];

    $flushPara = function () use (&$para, &$html) {
        if ($para) {
            $html[] = '<p>' . md_inline(implode(' ', $para)) . '</p>';
            $para = [];
        }
    };
    $closeList = function () use (&$listType, &$html) {
        if ($listType) { $html[] = '</' . $listType . '>'; $listType = null; }
    };
    $flushQuote = function () use (&$quote, &$inQuote, &$html) {
        if ($inQuote) {
            $html[] = '<blockquote><p>' . md_inline(implode(' ', $quote)) . '</p></blockquote>';
            $quote = [];
            $inQuote = false;
        }
    };

    for ($i = 0, $n = count($lines); $i < $n; $i++) {
        $line = $lines[$i];

        // Fenced code block
        if (preg_match('/^```\s*([A-Za-z0-9_+#-]*)\s*$/', $line, $m)) {
            $flushPara(); $closeList(); $flushQuote();
            $code = [];
            for ($i++; $i < $n && !preg_match('/^```\s*$/', $lines[$i]); $i++) {
                $code[] = $lines[$i];
            }
            $lang = $m[1] !== '' ? ' data-lang="' . e($m[1]) . '"' : '';
            $html[] = '<pre' . $lang . '><code>' . e(implode("\n", $code)) . '</code></pre>';
            continue;
        }

        // Blank line ends paragraph / quote / list
        if (trim($line) === '') {
            $flushPara(); $closeList(); $flushQuote();
            continue;
        }

        // Heading
        if (preg_match('/^(#{1,3})\s+(.+?)\s*#*\s*$/', $line, $m)) {
            $flushPara(); $closeList(); $flushQuote();
            // Post titles are <h1>, so body headings start at <h2>.
            $level = min(3, strlen($m[1]) + 1);
            $text = $m[2];
            $id = slugify(strip_tags($text));
            $base = $id; $k = 2;
            while (isset($usedIds[$id])) { $id = $base . '-' . $k++; }
            $usedIds[$id] = true;
            if ($level <= 3) { $toc[] = ['level' => $level, 'id' => $id, 'text' => $text]; }
            $html[] = "<h$level id=\"" . e($id) . '">' . md_inline($text) . "</h$level>";
            continue;
        }

        // Horizontal rule
        if (preg_match('/^(-{3,}|\*{3,})\s*$/', $line)) {
            $flushPara(); $closeList(); $flushQuote();
            $html[] = '<hr>';
            continue;
        }

        // Blockquote
        if (preg_match('/^>\s?(.*)$/', $line, $m)) {
            $flushPara(); $closeList();
            $inQuote = true;
            $quote[] = $m[1];
            continue;
        }

        // Lists
        if (preg_match('/^\s*([-*])\s+(.+)$/', $line, $m)) {
            $flushPara(); $flushQuote();
            if ($listType !== 'ul') { $closeList(); $html[] = '<ul>'; $listType = 'ul'; }
            $html[] = '<li>' . md_inline($m[2]) . '</li>';
            continue;
        }
        if (preg_match('/^\s*\d+[.)]\s+(.+)$/', $line, $m)) {
            $flushPara(); $flushQuote();
            if ($listType !== 'ol') { $closeList(); $html[] = '<ol>'; $listType = 'ol'; }
            $html[] = '<li>' . md_inline($m[1]) . '</li>';
            continue;
        }

        // Paragraph text
        $closeList(); $flushQuote();
        $para[] = trim($line);
    }
    $flushPara(); $closeList(); $flushQuote();

    return ['html' => implode("\n", $html), 'toc' => $toc];
}

/** Inline formatting on already-untrusted text: escape first, then add tags. */
function md_inline(string $text): string {
    $t = e($text);

    // Code spans first, parked behind placeholders so their content is not formatted.
    $codes = [];
    $t = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
        $codes[] = '<code>' . $m[1] . '</code>';
        return "\0" . (count($codes) - 1) . "\0";
    }, $t);

    $t = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $t);
    $t = preg_replace('/(?<![\w*])\*(?![\s*])(.+?)(?<![\s*])\*(?![\w*])/s', '<em>$1</em>', $t);

    // Links: http(s) only, so javascript: and data: URLs can never be produced.
    $t = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', function ($m) {
        return '<a href="' . $m[2] . '" target="_blank" rel="noopener noreferrer">' . $m[1] . '</a>';
    }, $t);

    return preg_replace_callback('/\0(\d+)\0/', fn($m) => $codes[(int)$m[1]], $t);
}
