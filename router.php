<?php
/**
 * Router untuk PHP Built-in Web Server (Alternatif Herd/Valet)
 * Meniru perilaku LocalValetDriver.php untuk routing URL bersih dan file statis.
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$filePath = __DIR__ . $uri;

// 0. Keamanan: Blokir akses langsung ke file/folder sensitif (.env, .git, data/*.json, dll)
if (preg_match('#(^\/\.|\/\.env|\/data\/|package\.json|router\.php|composer\.)#i', $uri)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Forbidden: Akses ke berkas sensitif diblokir oleh sistem keamanan PPID.";
    return true;
}

// 1. Jika file fisik ada dan bukan direktori (CSS, JS, gambar, atau file .php eksplisit)
if ($uri !== '/' && file_exists($filePath) && !is_dir($filePath)) {
    return false; // PHP server bawaan akan menyajikannya langsung
}

// 2. Jika direktori dan memiliki index.php
if ($uri !== '/' && is_dir($filePath) && file_exists($filePath . '/index.php')) {
    $_SERVER['SCRIPT_NAME'] = rtrim($uri, '/') . '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $filePath . '/index.php';
    require $filePath . '/index.php';
    return true;
}

// 3. Jika URL tanpa ekstensi (contoh: /agenda -> agenda.php)
if ($uri !== '/' && file_exists($filePath . '.php')) {
    $_SERVER['SCRIPT_NAME'] = $uri . '.php';
    $_SERVER['SCRIPT_FILENAME'] = $filePath . '.php';
    require $filePath . '.php';
    return true;
}

// 4. Default fallback: index.php
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/index.php';
require __DIR__ . '/index.php';
