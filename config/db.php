<?php
/**
 * Konfigurasi Database & Helper Statistik PPID Kanwil Kemenag Kalimantan Utara
 * Terintegrasi dengan database MySQL yang selaras dengan skema Prisma.
 */

// Muat variabel lingkungan dari .env jika ada
if (!function_exists('load_ppid_env')) {
    function load_ppid_env($filePath = __DIR__ . '/../.env') {
        $env = [];
        if (file_exists($filePath)) {
            $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (str_contains($line, '=')) {
                    list($key, $value) = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    $value = trim($value, '"\'');
                    $env[$key] = $value;
                }
            }
        }
        return $env;
    }
}

// ── Penanganan Error Lingkungan Produksi (Mencegah Kebocoran Stack Trace) ──
$ppidEnv = load_ppid_env();
$isProductionEnv = (!empty($ppidEnv['APP_ENV']) && strtolower($ppidEnv['APP_ENV']) === 'production') 
                || (!empty($ppidEnv['NODE_ENV']) && strtolower($ppidEnv['NODE_ENV']) === 'production')
                || (isset($ppidEnv['APP_DEBUG']) && strtolower($ppidEnv['APP_DEBUG']) === 'false');

if ($isProductionEnv) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(0);
}

// ── Proteksi CSV/Excel Formula Injection ──
if (!function_exists('sanitize_for_spreadsheet')) {
    function sanitize_for_spreadsheet($value) {
        if (!is_string($value)) {
            return $value;
        }
        $trimmed = ltrim($value);
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"])) {
            return "'" . $value; // Prefix kutip tunggal agar Excel/Calc memperlakukannya sebagai teks statis
        }
        return $value;
    }
}

// Dapatkan koneksi PDO ke MySQL
if (!function_exists('get_db_connection')) {
    function get_db_connection() {
        static $pdo = null;
        static $attempted = false;

        if ($attempted) {
            return $pdo;
        }
        $attempted = true;

    $env = load_ppid_env();
    $dbHost = '127.0.0.1';
    $dbPort = 3306;
    $dbUser = 'root';
    $dbPass = '';
    $dbName = 'web_ppid';

    if (!empty($env['DATABASE_URL'])) {
        $dbParts = parse_url($env['DATABASE_URL']);
        if ($dbParts) {
            $dbHost = $dbParts['host'] ?? $dbHost;
            if ($dbHost === 'localhost') {
                $dbHost = '127.0.0.1';
            }
            $dbPort = $dbParts['port'] ?? $dbPort;
            $dbUser = $dbParts['user'] ?? $dbUser;
            $dbPass = $dbParts['pass'] ?? $dbPass;
            $dbName = isset($dbParts['path']) ? ltrim($dbParts['path'], '/') : $dbName;
        }
    }

    try {
        $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 2,
        ]);
        return $pdo;
    } catch (Throwable $e) {
        // Fallback aman jika MySQL server belum menyala
        $pdo = null;
        return null;
    }
}
}

// Dapatkan statistik permohonan PPID Kanwil Kemenag Kaltara murni dari database
function get_ppid_stats() {
    $defaultStats = [
        'total' => 0,
        'keberatan' => 0,
        'selesai' => 0,
        'proses' => 0,
        'is_live' => false
    ];

    $pdo = get_db_connection();
    if (!$pdo) {
        return $defaultStats;
    }

    try {
        // Cek tabel Permohonan / permohonan
        $tableName = 'Permohonan';
        $check = $pdo->query("SHOW TABLES LIKE 'Permohonan'")->fetchColumn();
        if (!$check) {
            $checkLower = $pdo->query("SHOW TABLES LIKE 'permohonan'")->fetchColumn();
            if ($checkLower) {
                $tableName = 'permohonan';
            } else {
                return $defaultStats;
            }
        }

        // Hitung total murni dari database
        $stmtTotal = $pdo->query("SELECT COUNT(*) AS jml FROM `{$tableName}`");
        $total = (int)$stmtTotal->fetchColumn();

        // Hitung selesai murni dari database
        $stmtSelesai = $pdo->query("SELECT COUNT(*) AS jml FROM `{$tableName}` WHERE `status` IN ('SELESAI', 'Sudah_Respon')");
        $selesai = (int)$stmtSelesai->fetchColumn();

        // Hitung keberatan murni dari database
        $stmtKeberatan = $pdo->query("SELECT COUNT(*) AS jml FROM `{$tableName}` WHERE `status` IN ('KEBERATAN', 'DITOLAK')");
        $keberatan = (int)$stmtKeberatan->fetchColumn();

        // Hitung proses murni dari database
        $stmtProses = $pdo->query("SELECT COUNT(*) AS jml FROM `{$tableName}` WHERE `status` IN ('PROSES', 'PENDING')");
        $proses = (int)$stmtProses->fetchColumn();

        return [
            'total' => $total,
            'keberatan' => $keberatan,
            'selesai' => $selesai,
            'proses' => $proses,
            'is_live' => true
        ];
    } catch (Throwable $e) {
        return $defaultStats;
    }
}

// Simpan permohonan informasi publik baru langsung ke Database MySQL
function simpan_permohonan_ppid($data) {
    $regNo = 'PPID-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    
    $name = trim($data['name'] ?? '');
    $nik = trim($data['nik'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $email = trim($data['email'] ?? '');
    $info = trim($data['info'] ?? '');
    $purpose = trim($data['purpose'] ?? '');
    $status = 'PENDING';

    $pdo = get_db_connection();
    if (!$pdo) {
        return [
            'success' => false,
            'message' => 'Gagal terhubung ke database. Mohon pastikan konfigurasi database aktif.'
        ];
    }

    try {
        // Pastikan tabel ada
        $pdo->exec("CREATE TABLE IF NOT EXISTS `Permohonan` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `regNo` VARCHAR(64) NOT NULL UNIQUE,
            `name` VARCHAR(191) NOT NULL,
            `nik` VARCHAR(16) NOT NULL,
            `phone` VARCHAR(32) NOT NULL,
            `email` VARCHAR(191) NULL,
            `info` TEXT NOT NULL,
            `purpose` TEXT NOT NULL,
            `status` VARCHAR(32) NOT NULL DEFAULT 'PENDING',
            `statusNotes` TEXT NULL,
            `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        // Pastikan kolom updatedAt memiliki default jika tabel sebelumnya dibuat oleh Prisma
        try {
            $pdo->exec("ALTER TABLE `Permohonan` MODIFY COLUMN `updatedAt` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)");
        } catch (Throwable $alterEx) {}

        $stmt = $pdo->prepare("INSERT INTO `Permohonan` (`regNo`, `name`, `nik`, `phone`, `email`, `info`, `purpose`, `status`, `createdAt`, `updatedAt`) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$regNo, $name, $nik, $phone, $email, $info, $purpose, $status]);

        return [
            'success' => true,
            'regNo' => $regNo,
            'name' => $name,
            'info' => $info,
            'date' => date('d-m-Y H:i:s')
        ];
    } catch (Throwable $e) {
        return [
            'success' => false,
            'message' => 'Terjadi kesalahan sistem saat menyimpan permohonan ke database: ' . $e->getMessage()
        ];
    }
}

// Lacak status permohonan berdasarkan No. Registrasi saja dari Database (tanpa fallback file JSON)
function cari_permohonan_ppid($keyword) {
    $keyword = trim($keyword);
    if ($keyword === '') {
        return null;
    }

    $pdo = get_db_connection();
    if ($pdo) {
        try {
            // Hanya cari berdasarkan regNo — tidak menggunakan NIK untuk pencegahan kebocoran data
            $stmt = $pdo->prepare("SELECT `regNo`, `name`, `info`, `purpose`, `status`, `statusNotes`, `createdAt`, `updatedAt` FROM `Permohonan` WHERE `regNo` = ? LIMIT 1");
            $stmt->execute([$keyword]);
            $row = $stmt->fetch();
            if ($row) {
                return $row;
            }
        } catch (Throwable $e) {
            return null;
        }
    }

    return null;
}

// Dapatkan berita resmi terkini dari Database (tanpa data dummy)
function get_kemenag_news($limit = 6) {
    $news = get_semua_berita_ppid();
    if ($limit && $limit > 0) {
        return array_slice($news, 0, $limit);
    }
    return $news;
}

// Inisialisasi tabel Berita di MySQL jika belum ada
function ensure_berita_table($pdo) {
    static $checked = false;
    if ($checked || !$pdo) return;
    $checked = true;

    try {
        $sql = "CREATE TABLE IF NOT EXISTS `Berita` (
            `id` VARCHAR(100) NOT NULL PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `img` TEXT NOT NULL,
            `full_img` TEXT NOT NULL,
            `preview` TEXT NOT NULL,
            `link` TEXT NOT NULL,
            `published_at` VARCHAR(100) NULL,
            `img_position` VARCHAR(50) DEFAULT 'center 50%',
            `img_fit` VARCHAR(50) DEFAULT 'cover',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        $pdo->exec($sql);

        // Jika tabel kosong dan file JSON ada, inisialisasi dari data/berita.json
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `Berita`")->fetchColumn();
        if ($count === 0) {
            $jsonFile = __DIR__ . '/../data/berita.json';
            if (file_exists($jsonFile)) {
                $items = json_decode(file_get_contents($jsonFile), true) ?: [];
                $ins = $pdo->prepare("INSERT INTO `Berita` (`id`, `title`, `img`, `full_img`, `preview`, `link`, `published_at`, `img_position`, `img_fit`, `created_at`) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                foreach ($items as $item) {
                    $ins->execute([
                        $item['id'] ?? ('news-' . uniqid()),
                        $item['title'] ?? 'Berita Kemenag Kaltara',
                        $item['img'] ?? 'images/banner1.png',
                        $item['full_img'] ?? ($item['img'] ?? 'images/banner1.png'),
                        $item['preview'] ?? '',
                        $item['link'] ?? '#',
                        $item['published_at'] ?? date('d F Y'),
                        $item['img_position'] ?? 'center 50%',
                        $item['img_fit'] ?? 'cover',
                        $item['created_at'] ?? date('Y-m-d H:i:s')
                    ]);
                }
            }
        }
    } catch (Throwable $e) {}
}

// Ambil seluruh daftar berita resmi dari Database MySQL (dengan fallback ke data/berita.json)
function get_semua_berita_ppid() {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_berita_table($pdo);
            $stmt = $pdo->query("SELECT * FROM `Berita` ORDER BY `created_at` DESC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows !== false && !empty($rows)) {
                return $rows;
            }
        } catch (Throwable $e) {
            // Jika tabel belum siap, lanjutkan ke fallback file
        }
    }

    $file = __DIR__ . '/../data/berita.json';
    if (!file_exists($file)) {
        return [];
    }
    $content = file_get_contents($file);
    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

// Simpan berita resmi ke Database MySQL (prioritas utama) dan berkas data/berita.json sebagai fallback
function simpan_berita_ppid($newsData) {
    $id = $newsData['id'] ?? ('news-' . time() . '-' . rand(100, 999));
    $newsData['id'] = $id;
    $newsData['created_at'] = $newsData['created_at'] ?? date('Y-m-d H:i:s');

    // 1. Simpan ke Database MySQL jika terhubung
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_berita_table($pdo);
            $stmt = $pdo->prepare("INSERT INTO `Berita` (`id`, `title`, `img`, `full_img`, `preview`, `link`, `published_at`, `img_position`, `img_fit`, `created_at`) 
                VALUES (:id, :title, :img, :full_img, :preview, :link, :published_at, :img_position, :img_fit, :created_at) 
                ON DUPLICATE KEY UPDATE `title`=:title, `img`=:img, `full_img`=:full_img, `preview`=:preview, `link`=:link, `published_at`=:published_at, `img_position`=:img_position, `img_fit`=:img_fit");
            $stmt->execute([
                ':id' => $newsData['id'],
                ':title' => $newsData['title'],
                ':img' => $newsData['img'],
                ':full_img' => $newsData['full_img'] ?? $newsData['img'],
                ':preview' => $newsData['preview'] ?? '',
                ':link' => $newsData['link'],
                ':published_at' => $newsData['published_at'] ?? date('d F Y'),
                ':img_position' => $newsData['img_position'] ?? 'center 50%',
                ':img_fit' => $newsData['img_fit'] ?? 'cover',
                ':created_at' => $newsData['created_at']
            ]);
            return true;
        } catch (Throwable $e) {
            // Lanjut ke file jika terjadi error
        }
    }

    // 2. Simpan ke file data/berita.json hanya jika MySQL offline
    $storageDir = __DIR__ . '/../data';
    if (!is_dir($storageDir)) {
        @mkdir($storageDir, 0755, true);
    }
    $file = $storageDir . '/berita.json';
    $existing = [];
    if (file_exists($file)) {
        $existing = json_decode(file_get_contents($file), true) ?: [];
    }
    
    $found = false;
    foreach ($existing as $idx => $item) {
        if ((!empty($item['id']) && $item['id'] === $id) || (!empty($item['link']) && $item['link'] === $newsData['link'])) {
            $existing[$idx] = array_merge($item, $newsData);
            $found = true;
            break;
        }
    }

    if (!$found) {
        array_unshift($existing, $newsData);
    }

    file_put_contents($file, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return true;
}

// Hapus berita dari Database MySQL dan berkas data/berita.json
function hapus_berita_ppid($id) {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_berita_table($pdo);
            $stmt = $pdo->prepare("DELETE FROM `Berita` WHERE `id` = :id");
            $stmt->execute([':id' => $id]);
            return true;
        } catch (Throwable $e) {
            // Lanjut ke file jika terjadi error
        }
    }

    $file = __DIR__ . '/../data/berita.json';
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $existing = json_decode($content, true) ?: [];
        $updated = [];
        foreach ($existing as $item) {
            if (!empty($item['id']) && $item['id'] === $id) {
                continue;
            }
            $updated[] = $item;
        }
        file_put_contents($file, json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
    return true;
}

// Tarik data metadata (Judul, Gambar, Ringkasan) otomatis dari tautan website Kemenag Kaltara
function scrape_kemenag_news_metadata($url) {
    $url = trim($url);
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return ['success' => false, 'message' => 'Format URL tidak valid. Pastikan diawali https://'];
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    $html = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!$html || $httpCode >= 400) {
        return ['success' => false, 'message' => "Gagal menghubungi tautan website ($httpCode). Pastikan URL dapat diakses."];
    }

    // 1. Ekstrak Judul
    $title = '';
    if (preg_match('~<meta\s+property=[\x27"]og:title[\x27"]\s+content=[\x27"](.*?)[\x27"]~is', $html, $m)) {
        $title = $m[1];
    } elseif (preg_match('~<title>(.*?)</title>~is', $html, $m)) {
        $title = $m[1];
    }
    $title = html_entity_decode(trim($title));
    // Bersihkan akhiran branding
    $title = preg_replace('/\s*\|\s*Kanwil Kemenag Kaltara.*$/i', '', $title);
    $title = preg_replace('/\s*-\s*Kementerian Agama.*$/i', '', $title);
    $title = trim($title);

    // 2. Ekstrak Gambar
    $img = '';
    if (preg_match('~<meta\s+property=[\x27"]og:image[\x27"]\s+content=[\x27"](.*?)[\x27"]~is', $html, $m)) {
        $img = trim($m[1]);
    } elseif (preg_match('~<img[^>]+src=[\x27"]([^"\x27]+\.(?:jpe?g|png|webp))[\x27"]~is', $html, $m)) {
        $img = trim($m[1]);
    }
    if ($img && !str_starts_with($img, 'http')) {
        $parsed = parse_url($url);
        $base = ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? 'kaltara.kemenag.go.id');
        $img = $base . '/' . ltrim($img, '/');
    }

    // 3. Ekstrak Deskripsi Teks
    $desc = '';
    if (preg_match('~<meta\s+property=[\x27"]og:description[\x27"]\s+content=[\x27"](.*?)[\x27"]~is', $html, $m)) {
        $desc = $m[1];
    } elseif (preg_match('~<meta\s+name=[\x27"]description[\x27"]\s+content=[\x27"](.*?)[\x27"]~is', $html, $m)) {
        $desc = $m[1];
    }
    $desc = html_entity_decode(strip_tags(trim($desc)));
    $desc = str_replace('&mdash;', '—', $desc);
    $desc = preg_replace('/\s+/', ' ', $desc);

    // 4. Ekstrak Tanggal Berita
    $dateStr = date('d M Y');
    if (preg_match('~([0-9]{1,2}\s+[A-Za-z]+\s+20[2-9][0-9])~u', $html, $mDate)) {
        $dateStr = $mDate[1];
    }

    return [
        'success' => true,
        'title' => $title ?: 'Berita Kemenag Kalimantan Utara',
        'img' => $img ?: 'images/banner1.png',
        'full_img' => $img ?: 'images/banner1.png',
        'preview' => $desc ?: 'Simak informasi dan rilis berita terbaru dari Kantor Wilayah Kementerian Agama Provinsi Kalimantan Utara.',
        'published_at' => $dateStr,
        'link' => $url
    ];
}

// Ambil semua daftar permohonan untuk Dashboard Admin langsung dari Database MySQL
function get_all_permohonan_admin($statusFilter = '', $search = '') {
    $list = [];
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            $sql = "SELECT * FROM `Permohonan` WHERE 1=1";
            $params = [];
            if ($statusFilter !== '') {
                $sql .= " AND `status` = ?";
                $params[] = $statusFilter;
            }
            if ($search !== '') {
                $sql .= " AND (`regNo` LIKE ? OR `name` LIKE ? OR `nik` LIKE ? OR `info` LIKE ?)";
                $like = "%{$search}%";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
            $sql .= " ORDER BY `id` DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $list = $stmt->fetchAll();
        } catch (Throwable $e) {}
    }

    return $list;
}

// Update status dan catatan tindak lanjut permohonan dari Dashboard Admin langsung ke Database MySQL
function update_status_permohonan($regNo, $newStatus, $statusNotes = '') {
    $regNo = trim($regNo);
    $newStatus = strtoupper(trim($newStatus));
    $statusNotes = trim($statusNotes);

    $pdo = get_db_connection();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("UPDATE `Permohonan` SET `status` = ?, `statusNotes` = ?, `updatedAt` = NOW() WHERE `regNo` = ?");
            $stmt->execute([$newStatus, $statusNotes, $regNo]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    return false;
}

// ==========================================
// HELPER MANAJEMEN INFOGRAFIS PPID
// ==========================================

// Inisialisasi tabel Infografis di MySQL jika belum ada
function ensure_infografis_table($pdo) {
    static $checked = false;
    if ($checked || !$pdo) return;
    $checked = true;

    try {
        $sql = "CREATE TABLE IF NOT EXISTS `Infografis` (
            `id` VARCHAR(100) NOT NULL PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `img` TEXT NOT NULL,
            `link` TEXT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $pdo->exec($sql);

        // Jika tabel kosong, inisialisasi dari data/infografis.json
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `Infografis`")->fetchColumn();
        if ($count === 0) {
            $jsonFile = __DIR__ . '/../data/infografis.json';
            if (file_exists($jsonFile)) {
                $items = json_decode(file_get_contents($jsonFile), true) ?: [];
                $ins = $pdo->prepare("INSERT INTO `Infografis` (`id`, `title`, `img`, `link`, `sort_order`, `is_active`, `created_at`) VALUES (?, ?, ?, ?, ?, ?, ?)");
                foreach ($items as $item) {
                    $ins->execute([
                        $item['id'] ?? ('info-' . uniqid()),
                        $item['title'] ?? 'Infografis PPID',
                        $item['img'] ?? '',
                        $item['link'] ?? '',
                        (int)($item['sort_order'] ?? 0),
                        isset($item['is_active']) ? (int)$item['is_active'] : 1,
                        $item['created_at'] ?? date('Y-m-d H:i:s')
                    ]);
                }
            }
        }
    } catch (Throwable $e) {}
}

// Ambil seluruh daftar infografis resmi dari MySQL (dengan fallback data/infografis.json)
function get_semua_infografis_ppid($onlyActive = false) {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_infografis_table($pdo);
            $query = "SELECT * FROM `Infografis`";
            if ($onlyActive) {
                $query .= " WHERE `is_active` = 1";
            }
            $query .= " ORDER BY `sort_order` ASC, `created_at` DESC";
            $rows = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
            if ($rows !== false) {
                return $rows;
            }
        } catch (Throwable $e) {}
    }

    // Fallback file JSON
    $jsonFile = __DIR__ . '/../data/infografis.json';
    if (!file_exists($jsonFile)) {
        return [];
    }
    $raw = json_decode(file_get_contents($jsonFile), true) ?: [];
    if (!is_array($raw)) return [];

    if ($onlyActive) {
        $raw = array_filter($raw, function($item) {
            return !isset($item['is_active']) || $item['is_active'] == 1;
        });
    }

    usort($raw, function($a, $b) {
        $soA = (int)($a['sort_order'] ?? 0);
        $soB = (int)($b['sort_order'] ?? 0);
        if ($soA === $soB) {
            return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
        }
        return $soA - $soB;
    });

    return array_values($raw);
}

// Simpan atau perbarui data Infografis (ke MySQL dan data/infografis.json)
function simpan_infografis_ppid($data) {
    $id = !empty($data['id']) ? trim($data['id']) : ('info-' . time() . '-' . rand(100, 999));
    $title = trim($data['title'] ?? 'Infografis PPID');
    $img = trim($data['img'] ?? '');
    $link = trim($data['link'] ?? '');
    $sortOrder = isset($data['sort_order']) ? (int)$data['sort_order'] : 0;
    $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;
    $createdAt = $data['created_at'] ?? date('Y-m-d H:i:s');

    $itemData = [
        'id' => $id,
        'title' => $title,
        'img' => $img,
        'link' => $link,
        'sort_order' => $sortOrder,
        'is_active' => $isActive,
        'created_at' => $createdAt
    ];

    // 1. Simpan ke MySQL jika tersedia
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_infografis_table($pdo);
            $stmt = $pdo->prepare("INSERT INTO `Infografis` (`id`, `title`, `img`, `link`, `sort_order`, `is_active`, `created_at`)
                VALUES (:id, :title, :img, :link, :sort_order, :is_active, :created_at)
                ON DUPLICATE KEY UPDATE `title`=:title, `img`=:img, `link`=:link, `sort_order`=:sort_order, `is_active`=:is_active");
            $stmt->execute([
                ':id' => $id,
                ':title' => $title,
                ':img' => $img,
                ':link' => $link,
                ':sort_order' => $sortOrder,
                ':is_active' => $isActive,
                ':created_at' => $createdAt
            ]);
            return true;
        } catch (Throwable $e) {}
    }

    // 2. Fallback ke berkas data/infografis.json hanya jika MySQL offline
    $jsonFile = __DIR__ . '/../data/infografis.json';
    $existing = [];
    if (file_exists($jsonFile)) {
        $existing = json_decode(file_get_contents($jsonFile), true) ?: [];
    }

    $found = false;
    foreach ($existing as $idx => $item) {
        if (($item['id'] ?? '') === $id) {
            $existing[$idx] = array_merge($existing[$idx], $itemData);
            $found = true;
            break;
        }
    }
    if (!$found) {
        $existing[] = $itemData;
    }

    file_put_contents($jsonFile, json_encode(array_values($existing), JSON_PRETTY_PRINT));
    return true;
}

// Hapus data infografis dari MySQL dan file JSON
function hapus_infografis_ppid($id) {
    $id = trim($id);
    if (empty($id)) return false;

    // 1. Hapus dari MySQL
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_infografis_table($pdo);
            $stmt = $pdo->prepare("DELETE FROM `Infografis` WHERE `id` = ?");
            $stmt->execute([$id]);
            return true;
        } catch (Throwable $e) {}
    }

    // 2. Fallback hapus dari berkas data/infografis.json jika ada
    $jsonFile = __DIR__ . '/../data/infografis.json';
    if (file_exists($jsonFile)) {
        $existing = json_decode(file_get_contents($jsonFile), true) ?: [];
        $filtered = array_filter($existing, function($item) use ($id) {
            return ($item['id'] ?? '') !== $id;
        });
        file_put_contents($jsonFile, json_encode(array_values($filtered), JSON_PRETTY_PRINT));
    }

    return true;
}

// Ubah status aktif/nonaktif infografis
function toggle_status_infografis_ppid($id, $newStatus = null) {
    $id = trim($id);
    if (empty($id)) return false;

    $items = get_semua_infografis_ppid(false);
    foreach ($items as $item) {
        if (($item['id'] ?? '') === $id) {
            $status = ($newStatus !== null) ? (int)$newStatus : ((int)($item['is_active'] ?? 1) ? 0 : 1);
            $item['is_active'] = $status;
            return simpan_infografis_ppid($item);
        }
    }
    return false;
}


