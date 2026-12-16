<?php
/**
 * Modul Minifikasi Output HTML, Inline CSS, dan Inline JS
 * PPID Kanwil Kementerian Agama Provinsi Kalimantan Utara
 */

function ppid_minify_inline_js($js) {
    if (empty(trim($js))) return '';

    // 1. Amankan string literal agar karakter // dan /* di dalam string tidak terhapus
    $tokens = [];
    $protected = preg_replace_callback('/("[^"\\\\]*(?:\\\\.[^"\\\\]*)*"|\'[^\'\\\\]*(?:\\\\.[^\'\\\\]*)*\'|`[^`\\\\]*(?:\\\\.[^`\\\\]*)*`)/s', function($m) use (&$tokens) {
        $key = '___PPID_JS_STR_' . count($tokens) . '___';
        $tokens[$key] = $m[0];
        return $key;
    }, $js);

    // 2. Hapus komentar blok /* ... */
    $protected = preg_replace('!/\*.*?\*/!s', '', $protected);

    // 3. Hapus komentar baris // ...
    $protected = preg_replace('!//.*?$!m', '', $protected);

    // 4. Pisahkan baris non-kosong
    $rawLines = explode("\n", $protected);
    $lines = [];
    foreach ($rawLines as $l) {
        $t = trim($l);
        if ($t !== '') $lines[] = $t;
    }

    $count = count($lines);
    $output = '';

    // 5. Gabungkan baris secara cerdas (tambahkan titik-koma hanya jika diperlukan)
    for ($i = 0; $i < $count; $i++) {
        $cur = $lines[$i];
        $next = ($i + 1 < $count) ? $lines[$i + 1] : '';
        $curLastChar = substr($cur, -1);
        $nextFirstChar = ($next !== '') ? $next[0] : '';

        $needsSemi = false;
        $noSemiLast = in_array($curLastChar, ['{', '(', '[', ',', ':', ';', '?', '+', '-', '*', '/', '%', '&', '|', '^', '!', '=', '<', '>']);
        $noSemiNext = in_array($nextFirstChar, ['}', ')', ']', ',', ';', ':', '.', '+', '-', '*', '/', '%', '&', '|', '^', '!', '=', '<', '>', '?']);

        if (!$noSemiLast && !$noSemiNext && $next !== '') {
            if ($curLastChar === '}') {
                if (!preg_match('/^(else|catch|finally|while)\b/', $next)) {
                    $needsSemi = false;
                }
            } else {
                $needsSemi = true;
            }
        }

        if ($needsSemi) $cur .= ';';
        $output .= $cur . ' ';
    }

    // 6. Rapatkan spasi di sekitar operator/tanda baca
    $output = preg_replace('/\s*([{}();,=+\-*\/?:|&!<>])\s*/', '$1', $output);

    // 7. Jaga spasi setelah reserved keyword
    $keywords = ['var', 'let', 'const', 'return', 'typeof', 'new', 'function', 'else', 'case', 'delete', 'void', 'throw', 'instanceof', 'in', 'do'];
    foreach ($keywords as $kw) {
        $output = preg_replace('/\b' . $kw . '\b(?=[A-Za-z0-9_\$])/', '$kw ', $output);
    }

    // 8. Kembalikan string literal yang diamankan
    if (!empty($tokens)) {
        $output = strtr($output, $tokens);
    }

    return trim($output);
}

function ppid_minify_html_output($buffer) {
    if (empty($buffer) || !is_string($buffer)) {
        return $buffer;
    }

    // Jangan minifikasi jika response bukan HTML (misal API JSON, gambar, atau download)
    $headers = headers_list();
    foreach ($headers as $header) {
        if (stripos($header, 'Content-Type:') !== false) {
            if (stripos($header, 'application/json') !== false || stripos($header, 'image/') !== false || stripos($header, 'application/pdf') !== false) {
                return $buffer;
            }
        }
    }

    // 1. Amankan tag <pre> dan <textarea> agar spasi dan newline di form input tidak rusak
    $placeholders = [];
    $buffer = preg_replace_callback('/<(pre|textarea)\b[^>]*>.*?<\/\1>/is', function($matches) use (&$placeholders) {
        $key = '___PPID_PRESERVE_' . count($placeholders) . '___';
        $placeholders[$key] = $matches[0];
        return $key;
    }, $buffer);

    // 2. Minifikasi blok <script> inline (kompresi kode JS menjadi 1 baris padat)
    $buffer = preg_replace_callback('/<script\b(?![^>]*\bsrc=)([^>]*)>(.*?)<\/script>/is', function($matches) use (&$placeholders) {
        $attrs = trim($matches[1]);
        $js = $matches[2];

        // Jangan minifikasi jika type adalah json / ld+json
        if (stripos($attrs, 'json') !== false) {
            return $matches[0];
        }

        $minifiedJs = ppid_minify_inline_js($js);
        $attrString = $attrs !== '' ? ' ' . $attrs : '';
        $key = '___PPID_PRESERVE_' . count($placeholders) . '___';
        $placeholders[$key] = '<script' . $attrString . '>' . $minifiedJs . '</script>';
        return $key;
    }, $buffer);

    // 3. Minifikasi blok <style>...</style> (hapus komentar /* ... */ dan kompres spasi/newline)
    $buffer = preg_replace_callback('/<style\b[^>]*>(.*?)<\/style>/is', function($matches) {
        $css = $matches[1];
        // Hapus komentar CSS
        $css = preg_replace('!/\*.*?\*/!s', '', $css);
        // Hapus whitespace berlebih
        $css = preg_replace('/\s+/', ' ', $css);
        $css = preg_replace('/\s*([:;{}])\s*/', '$1', $css);
        $css = str_replace(';}', '}', $css);
        return '<style>' . trim($css) . '</style>';
    }, $buffer);

    // 4. Hapus komentar HTML (kecuali conditional comments IE <!--[if )
    $buffer = preg_replace('/<!--(?!\s*\[if).*?-->/s', '', $buffer);

    // 5. Rapatkan spasi di sekitar tag struktural dan hilangkan baris baru HTML
    $blockTags = 'html|head|body|header|footer|nav|section|article|aside|main|div|ul|ol|li|table|thead|tbody|tfoot|tr|td|th|h1|h2|h3|h4|h5|h6|form|select|option|meta|link|title';
    $buffer = preg_replace("/\s*<\s*(\/?(?:$blockTags))\b([^>]*)>\s*/i", '<$1$2>', $buffer);
    $buffer = preg_replace('/>[\r\n\t\s]+</', '><', $buffer);
    $buffer = preg_replace('/[\r\n\t]+/', ' ', $buffer);
    $buffer = preg_replace('/ {2,}/', ' ', $buffer);

    // 6. Kembalikan blok yang diamankan (<pre>, <textarea>, <script>)
    if (!empty($placeholders)) {
        $buffer = strtr($buffer, $placeholders);
    }

    return trim($buffer);
}

function ppid_start_html_minifier() {
    if (php_sapi_name() !== 'cli' && !defined('PPID_MINIFIER_STARTED')) {
        define('PPID_MINIFIER_STARTED', true);
        ob_start('ppid_minify_html_output');
    }
}
