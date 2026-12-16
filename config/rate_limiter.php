<?php
/**
 * Modul Proteksi Rate Limiter PPID Kanwil Kemenag Kalimantan Utara
 * Mencegah serangan DoS, bot flood, dan scraping agresif pada portal publik.
 */

function ppid_get_client_ip() {
    $ipKeys = [
        'HTTP_CF_CONNECTING_IP',     // Cloudflare
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    ];

    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            foreach ($ips as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
            // Jika IP privat/lokal (misal localhost)
            $firstIp = trim($ips[0]);
            if (filter_var($firstIp, FILTER_VALIDATE_IP)) {
                return $firstIp;
            }
        }
    }

    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

require_once __DIR__ . '/html_minifier.php';

function check_rate_limit($maxRequests = 60, $windowSeconds = 60) {
    // Jalankan minifikasi HTML, inline CSS, dan inline JS otomatis
    ppid_start_html_minifier();

    // Lewati jika dijalankan via command line (CLI)
    if (php_sapi_name() === 'cli') {
        return true;
    }

    $clientIp = ppid_get_client_ip();
    $storageDir = sys_get_temp_dir() . '/ppid_rate_limit';

    if (!is_dir($storageDir)) {
        @mkdir($storageDir, 0700, true);
    }

    $ipHash = md5($clientIp);
    $cacheFile = $storageDir . '/rl_' . $ipHash . '.json';
    $now = time();

    $requests = [];
    $fp = @fopen($cacheFile, 'c+');

    if ($fp) {
        if (flock($fp, LOCK_EX)) {
            $content = stream_get_contents($fp);
            if (!empty($content)) {
                $decoded = json_decode($content, true);
                if (is_array($decoded)) {
                    $requests = $decoded;
                }
            }

            // Bersihkan request yang di luar rentang waktu (sliding window)
            $threshold = $now - $windowSeconds;
            $requests = array_values(array_filter($requests, function($timestamp) use ($threshold) {
                return $timestamp > $threshold;
            }));

            // Cek apakah melebihi batas request
            if (count($requests) >= $maxRequests) {
                flock($fp, LOCK_UN);
                fclose($fp);

                http_response_code(429);
                header('Retry-After: ' . $windowSeconds);
                header('Content-Type: text/html; charset=utf-8');
                ?>
                <!DOCTYPE html>
                <html lang="id">
                <head>
                    <meta charset="utf-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1">
                    <title>Akses Dibatasi - PPID Kemenag Kaltara</title>
                    <style>
                        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; color: #1e293b; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
                        .card { background: #ffffff; max-width: 480px; width: 100%; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); padding: 32px; text-align: center; border: 1px solid #e2e8f0; }
                        .icon { font-size: 48px; color: #d97706; margin-bottom: 16px; }
                        h1 { font-size: 20px; margin: 0 0 12px 0; color: #0f172a; }
                        p { font-size: 14px; line-height: 1.6; color: #64748b; margin: 0 0 20px 0; }
                        .badge { display: inline-block; background: #fef3c7; color: #92400e; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 20px; margin-bottom: 16px; }
                        .btn { display: inline-block; background: #006316; color: #ffffff; text-decoration: none; font-weight: 600; font-size: 14px; padding: 10px 20px; border-radius: 6px; transition: background 0.2s; }
                        .btn:hover { background: #004d11; }
                    </style>
                </head>
                <body>
                    <div class="card">
                        <div class="icon">&#9888;</div>
                        <span class="badge">Keamanan Sistem PPID</span>
                        <h1>Akses Dibatasi Sementara</h1>
                        <p>Terdeteksi lonjakan permintaan yang terlalu tinggi dari jaringan Anda dalam waktu singkat. Untuk menjaga kestabilan dan keamanan layanan, akses dibatasi sementara selama 1 menit.</p>
                        <a href="" onclick="window.location.reload(); return false;" class="btn">Muat Ulang Halaman</a>
                    </div>
                </body>
                </html>
                <?php
                exit;
            }

            // Catat request baru
            $requests[] = $now;
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($requests));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }

    return true;
}
