<?php
/**
 * Helper Manajemen Navigasi & Konten Halaman PPID Kanwil Kemenag Kaltara
 */

require_once __DIR__ . '/db.php';

// Direktori penyimpanan file data
function get_ppid_storage_dir() {
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function get_ppid_pages_dir() {
    $dir = get_ppid_storage_dir() . '/pages';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

// Inisialisasi struktur menu bawaan (selain Beranda)
function get_default_ppid_navigation() {
    return [
        [
            'id' => 'menu-profil',
            'title' => 'Profil',
            'type' => 'dropdown',
            'order' => 1,
            'status' => 1,
            'submenus' => [
                ['id' => 'sub-profil-ppid', 'title' => 'Profil PPID', 'type' => 'page', 'slug' => 'profil', 'url' => 'page.php?slug=profil', 'target' => '_self', 'order' => 1, 'status' => 1],
                ['id' => 'sub-profil-pejabat', 'title' => 'Profil Pejabat', 'type' => 'page', 'slug' => 'profil-pejabat', 'url' => 'page.php?slug=profil-pejabat', 'target' => '_self', 'order' => 2, 'status' => 1],
                ['id' => 'sub-profil-visimisi', 'title' => 'Visi, Misi, dan Moto PPID', 'type' => 'page', 'slug' => 'profil-visimisi', 'url' => 'page.php?slug=profil-visimisi', 'target' => '_self', 'order' => 3, 'status' => 1],
                ['id' => 'sub-profil-tugas', 'title' => 'Tugas, Fungsi, dan Wewenang PPID', 'type' => 'page', 'slug' => 'profil-tugas', 'url' => 'page.php?slug=profil-tugas', 'target' => '_self', 'order' => 4, 'status' => 1],
                ['id' => 'sub-profil-struktur', 'title' => 'Struktur Organisasi PPID', 'type' => 'page', 'slug' => 'profil-struktur', 'url' => 'page.php?slug=profil-struktur', 'target' => '_self', 'order' => 5, 'status' => 1],
            ]
        ],
        [
            'id' => 'menu-regulasi',
            'title' => 'Regulasi',
            'type' => 'page',
            'slug' => 'regulasi',
            'url' => 'page.php?slug=regulasi',
            'target' => '_self',
            'order' => 2,
            'status' => 1,
            'submenus' => []
        ],
        [
            'id' => 'menu-agenda-pimpinan',
            'title' => 'Agenda Pimpinan',
            'type' => 'link',
            'slug' => '',
            'url' => 'agenda.php',
            'target' => '_self',
            'order' => 3,
            'status' => 1,
            'submenus' => []
        ],
        [
            'id' => 'menu-layanan-informasi',
            'title' => 'Layanan Informasi',
            'type' => 'dropdown',
            'order' => 3,
            'status' => 1,
            'submenus' => [
                ['id' => 'sub-li-ajukan', 'title' => 'Formulir Permohonan Online', 'type' => 'link', 'slug' => '', 'url' => 'ajukan.php', 'target' => '_self', 'order' => 1, 'status' => 1],
                ['id' => 'sub-li-lacak', 'title' => 'Lacak Status Permohonan', 'type' => 'link', 'slug' => '', 'url' => 'lacak.php', 'target' => '_self', 'order' => 2, 'status' => 1],
                ['id' => 'sub-li-manual', 'title' => 'Permohonan Informasi Manual (Unduh PDF)', 'type' => 'link', 'slug' => '', 'url' => 'manual.php', 'target' => '_self', 'order' => 3, 'status' => 1],
                ['id' => 'sub-li-tc-permohonan', 'title' => 'Tata Cara Permohonan Informasi', 'type' => 'page', 'slug' => 'li-tc-permohonan-informasi', 'url' => 'page.php?slug=li-tc-permohonan-informasi', 'target' => '_self', 'order' => 4, 'status' => 1],
                ['id' => 'sub-li-tc-keberatan', 'title' => 'Tata Cara Pengajuan Keberatan', 'type' => 'page', 'slug' => 'li-tc-pengajuan-keberatan', 'url' => 'page.php?slug=li-tc-pengajuan-keberatan', 'target' => '_self', 'order' => 5, 'status' => 1],
                ['id' => 'sub-li-tc-sengketa', 'title' => 'Tata Cara Sengketa Informasi', 'type' => 'page', 'slug' => 'li-tc-sengketa-informasi', 'url' => 'page.php?slug=li-tc-sengketa-informasi', 'target' => '_self', 'order' => 6, 'status' => 1],
                ['id' => 'sub-li-sop', 'title' => 'SOP Layanan Informasi Publik', 'type' => 'page', 'slug' => 'li-sop', 'url' => 'page.php?slug=li-sop', 'target' => '_self', 'order' => 7, 'status' => 1],
                ['id' => 'sub-li-standar', 'title' => 'Standar Pengumuman Informasi', 'type' => 'page', 'slug' => 'li-standar', 'url' => 'page.php?slug=li-standar', 'target' => '_self', 'order' => 8, 'status' => 1],
                ['id' => 'sub-li-tc-pengaduan', 'title' => 'Tata Cara Pengaduan Masyarakat', 'type' => 'page', 'slug' => 'li-tc-pengaduan-masyarakat', 'url' => 'page.php?slug=li-tc-pengaduan-masyarakat', 'target' => '_self', 'order' => 9, 'status' => 1],
                ['id' => 'sub-li-eppid', 'title' => 'e-PPID Mobile', 'type' => 'page', 'slug' => 'li-eppid', 'url' => 'page.php?slug=li-eppid', 'target' => '_self', 'order' => 10, 'status' => 1],
            ]
        ],
        [
            'id' => 'menu-standar-layanan',
            'title' => 'Standar Layanan',
            'type' => 'dropdown',
            'order' => 4,
            'status' => 1,
            'submenus' => [
                ['id' => 'sub-sl-maklumat', 'title' => 'Maklumat Pelayanan', 'type' => 'page', 'slug' => 'sl-maklumat', 'url' => 'page.php?slug=sl-maklumat', 'target' => '_self', 'order' => 1, 'status' => 1],
                ['id' => 'sub-sl-jadwal', 'title' => 'Jadwal Pelayanan (WITA)', 'type' => 'page', 'slug' => 'sl-jadwal', 'url' => 'page.php?slug=sl-jadwal', 'target' => '_self', 'order' => 2, 'status' => 1],
                ['id' => 'sub-sl-biaya', 'title' => 'Biaya/Tarif Layanan (Rp 0)', 'type' => 'page', 'slug' => 'sl-biaya', 'url' => 'page.php?slug=sl-biaya', 'target' => '_self', 'order' => 3, 'status' => 1],
                ['id' => 'sub-sl-sp-kemenag', 'title' => 'Standar Pelayanan (PDF)', 'type' => 'link', 'slug' => '', 'url' => 'https://ppid.kemenag.go.id/v4/files/Standar Pelayanan Informasi Publik Kemenag.pdf', 'target' => '_blank', 'order' => 4, 'status' => 1],
            ]
        ],
        [
            'id' => 'menu-informasi-publik',
            'title' => 'Informasi Publik',
            'type' => 'dropdown',
            'order' => 5,
            'status' => 1,
            'submenus' => [
                ['id' => 'sub-if-berkala', 'title' => 'Informasi Berkala', 'type' => 'page', 'slug' => 'if-berkala', 'url' => 'page.php?slug=if-berkala', 'target' => '_self', 'order' => 1, 'status' => 1],
                ['id' => 'sub-if-serta-merta', 'title' => 'Informasi Serta Merta', 'type' => 'link', 'slug' => '', 'url' => 'https://kaltara.kemenag.go.id/', 'target' => '_blank', 'order' => 2, 'status' => 1],
                ['id' => 'sub-if-tersedia', 'title' => 'Informasi Tersedia Setiap Saat', 'type' => 'page', 'slug' => 'if-tersedia', 'url' => 'page.php?slug=if-tersedia', 'target' => '_self', 'order' => 3, 'status' => 1],
                ['id' => 'sub-infografis', 'title' => 'Infografis', 'type' => 'link', 'slug' => '', 'url' => 'infografis.php', 'target' => '_self', 'order' => 4, 'status' => 1],
            ]
        ],
        [
            'id' => 'menu-satuan-kerja',
            'title' => 'Satuan Kerja',
            'type' => 'dropdown',
            'order' => 6,
            'status' => 1,
            'submenus' => [
                ['id' => 'sub-satker-main', 'title' => 'Satker Kemenag Kalimantan Utara', 'type' => 'page', 'slug' => 'satker', 'url' => 'page.php?slug=satker', 'target' => '_self', 'order' => 1, 'status' => 1],
                ['id' => 'sub-satker-pusat', 'title' => 'Kemenag Pusat', 'type' => 'link', 'slug' => '', 'url' => 'https://kemenag.go.id/unit/pusat', 'target' => '_blank', 'order' => 2, 'status' => 1],
                ['id' => 'sub-satker-kanwil', 'title' => 'Kanwil Kemenag Kaltara', 'type' => 'link', 'slug' => '', 'url' => 'https://kaltara.kemenag.go.id', 'target' => '_blank', 'order' => 3, 'status' => 1],
                ['id' => 'sub-satker-bulungan', 'title' => 'Kankemenag Kab. Bulungan', 'type' => 'link', 'slug' => '', 'url' => 'satker.php#kab-bulungan', 'target' => '_self', 'order' => 4, 'status' => 1],
                ['id' => 'sub-satker-tarakan', 'title' => 'Kankemenag Kota Tarakan', 'type' => 'link', 'slug' => '', 'url' => 'satker.php#kota-tarakan', 'target' => '_self', 'order' => 5, 'status' => 1],
                ['id' => 'sub-satker-nunukan', 'title' => 'Kankemenag Kab. Nunukan', 'type' => 'link', 'slug' => '', 'url' => 'satker.php#kab-nunukan', 'target' => '_self', 'order' => 6, 'status' => 1],
                ['id' => 'sub-satker-malinau', 'title' => 'Kankemenag Kab. Malinau', 'type' => 'link', 'slug' => '', 'url' => 'satker.php#kab-malinau', 'target' => '_self', 'order' => 7, 'status' => 1],
                ['id' => 'sub-satker-ktt', 'title' => 'Kankemenag Kab. Tana Tidung', 'type' => 'link', 'slug' => '', 'url' => 'satker.php#kab-tana-tidung', 'target' => '_self', 'order' => 8, 'status' => 1],
            ]
        ],
    ];
}

// Inisialisasi tabel Navigation di MySQL jika belum ada
function ensure_navigation_table($pdo) {
    static $checked = false;
    if ($checked || !$pdo) return;
    $checked = true;

    try {
        $sql = "CREATE TABLE IF NOT EXISTS `Navigation` (
            `id` VARCHAR(50) NOT NULL PRIMARY KEY,
            `data` LONGTEXT NOT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        $pdo->exec($sql);

        // Jika belum ada baris main_nav, auto-seed dari data/navigation.json atau bawaan
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `Navigation` WHERE `id` = 'main_nav'");
        $stmt->execute();
        $count = (int)$stmt->fetchColumn();

        if ($count === 0) {
            $file = get_ppid_storage_dir() . '/navigation.json';
            $nav = null;
            if (file_exists($file)) {
                $nav = json_decode(file_get_contents($file), true);
            }
            if (!is_array($nav) || empty($nav)) {
                $nav = get_default_ppid_navigation();
            }
            $ins = $pdo->prepare("INSERT INTO `Navigation` (`id`, `data`, `updated_at`) VALUES ('main_nav', ?, NOW())");
            $ins->execute([json_encode($nav, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
        }
    } catch (Throwable $e) {}
}

// Mengambil seluruh pohon navigasi aktif (Prioritas MySQL)
function get_ppid_navigation() {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_navigation_table($pdo);
            $stmt = $pdo->prepare("SELECT `data` FROM `Navigation` WHERE `id` = 'main_nav' LIMIT 1");
            $stmt->execute();
            $raw = $stmt->fetchColumn();
            if ($raw) {
                $data = json_decode($raw, true);
                if (is_array($data) && !empty($data)) {
                    usort($data, function ($a, $b) {
                        return ($a['order'] ?? 0) <=> ($b['order'] ?? 0);
                    });

                    foreach ($data as &$menu) {
                        if (!empty($menu['submenus']) && is_array($menu['submenus'])) {
                            usort($menu['submenus'], function ($sa, $sb) {
                                return ($sa['order'] ?? 0) <=> ($sb['order'] ?? 0);
                            });
                        }
                    }
                    unset($menu);

                    return $data;
                }
            }
        } catch (Throwable $e) {}
    }

    // Fallback file JSON jika MySQL offline
    $file = get_ppid_storage_dir() . '/navigation.json';
    if (!file_exists($file)) {
        return get_default_ppid_navigation();
    }
    $content = file_get_contents($file);
    $data = json_decode($content, true);
    if (!is_array($data) || empty($data)) {
        return get_default_ppid_navigation();
    }
    
    // Urutkan berdasarkan urutan 'order'
    usort($data, function ($a, $b) {
        return ($a['order'] ?? 0) <=> ($b['order'] ?? 0);
    });

    foreach ($data as &$menu) {
        if (!empty($menu['submenus']) && is_array($menu['submenus'])) {
            usort($menu['submenus'], function ($sa, $sb) {
                return ($sa['order'] ?? 0) <=> ($sb['order'] ?? 0);
            });
        }
    }
    unset($menu);

    return $data;
}

// Menyimpan seluruh pohon navigasi (Database-first)
function save_ppid_navigation($navData) {
    if (!is_array($navData)) {
        return false;
    }

    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_navigation_table($pdo);
            $jsonStr = json_encode($navData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $stmt = $pdo->prepare("INSERT INTO `Navigation` (`id`, `data`, `updated_at`) 
                                   VALUES ('main_nav', :data, NOW()) 
                                   ON DUPLICATE KEY UPDATE `data` = :data, `updated_at` = NOW()");
            $stmt->execute([':data' => $jsonStr]);
            return true;
        } catch (Throwable $e) {}
    }

    // Fallback ke file JSON hanya jika MySQL offline
    $file = get_ppid_storage_dir() . '/navigation.json';
    return file_put_contents($file, json_encode($navData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) !== false;
}

// Membuat slug URL yang rapi dari teks judul
function ppid_slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? ('page-' . time()) : $text;
}

// Mengambil data konten halaman berdasarkan slug
function get_page_content($slug) {
    $slug = trim($slug);
    if (empty($slug)) {
        return null;
    }

    $jsonFile = get_ppid_pages_dir() . '/' . $slug . '.json';
    if (file_exists($jsonFile)) {
        $content = json_decode(file_get_contents($jsonFile), true);
        if (is_array($content)) {
            return $content;
        }
    }

    // Jika belum ada di data/pages/, coba muat konten bawaan dari file template yang ada
    $defaultContent = load_default_page_content($slug);
    if ($defaultContent !== null) {
        // Simpan sebagai inisialisasi awal
        save_page_content($slug, $defaultContent['title'], $defaultContent['content']);
        return $defaultContent;
    }

    return null;
}

// Helper untuk menyeimbangkan dan membersihkan tag HTML div agar tidak merusak grid layout Bootstrap
function ppid_clean_and_balance_html($html) {
    if (empty(trim($html))) return $html;

    $cleaned = $html;

    // Bersihkan duplikasi wrapper terluar jika ada
    $cleaned = preg_replace('/^\s*<div class=["\']single_page_content["\']>\s*/is', '', $cleaned);

    // Hitung pembuka <div...> dan penutup </div>
    preg_match_all('/<div(\s+[^>]*)?>/i', $cleaned, $mOpen);
    preg_match_all('/<\/div>/i', $cleaned, $mClose);
    $openCount = count($mOpen[0]);
    $closeCount = count($mClose[0]);

    if ($openCount > $closeCount) {
        $cleaned .= str_repeat("\n</div>", $openCount - $closeCount);
    } elseif ($closeCount > $openCount) {
        $diff = $closeCount - $openCount;
        for ($i = 0; $i < $diff; $i++) {
            $cleaned = preg_replace('/\s*<\/div>\s*$/is', '', $cleaned);
        }
    }
    return $cleaned;
}

// Menyimpan konten halaman
function save_page_content($slug, $title, $contentHtml) {
    $slug = trim($slug);
    if (empty($slug)) {
        return false;
    }

    $contentClean = ppid_clean_and_balance_html($contentHtml);

    $data = [
        'slug' => $slug,
        'title' => trim($title),
        'content' => trim($contentClean),
        'updated_at' => date('Y-m-d H:i:s')
    ];

    $pagesDir = get_ppid_pages_dir();
    $jsonFile = $pagesDir . '/' . $slug . '.json';

    // Coba sesuaikan izin akses jika belum writable
    if (is_dir($pagesDir) && !is_writable($pagesDir)) {
        @chmod($pagesDir, 0775);
    }
    if (file_exists($jsonFile) && !is_writable($jsonFile)) {
        @chmod($jsonFile, 0664);
    }

    $jsonStr = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $res = @file_put_contents($jsonFile, $jsonStr);
    return $res !== false;
}

// Helper untuk membaca isi bawaan dari file template statis
function load_default_page_content($slug) {
    $baseDir = __DIR__ . '/..';
    $map = [
        'profil' => ['file' => $baseDir . '/profil_content.php', 'title' => 'Profil PPID Kantor Wilayah Kementerian Agama'],
        'profil-pejabat' => ['file' => $baseDir . '/profil_pejabat_content.php', 'title' => 'Profil Pejabat Pengelola Informasi dan Dokumentasi'],
        'profil-visimisi' => ['file' => $baseDir . '/profil_visimisi.php', 'title' => 'Visi, Misi, dan Moto PPID'],
        'profil-tugas' => ['file' => $baseDir . '/profil_tugas_content.php', 'title' => 'Tugas, Fungsi, dan Wewenang PPID'],
        'profil-struktur' => ['file' => $baseDir . '/profil_struktur.php', 'title' => 'Struktur Organisasi PPID'],
        'regulasi' => ['file' => $baseDir . '/regulasi_content.php', 'title' => 'Regulasi Keterbukaan Informasi Publik'],
        'sl-maklumat' => ['file' => $baseDir . '/sl_maklumat.php', 'title' => 'Maklumat Pelayanan Informasi Publik'],
        'sl-jadwal' => ['file' => $baseDir . '/sl_jadwal.php', 'title' => 'Jadwal Pelayanan Informasi Publik (WITA)'],
        'sl-biaya' => ['file' => $baseDir . '/sl_biaya.php', 'title' => 'Biaya dan Tarif Layanan Informasi Publik'],
        'li-sop' => ['file' => $baseDir . '/li_sop.php', 'title' => 'Standar Operasional Prosedur (SOP) Layanan Informasi'],
        'li-standar' => ['file' => $baseDir . '/li_standar.php', 'title' => 'Standar Pengumuman Informasi Publik'],
        'li-tc-permohonan-informasi' => ['file' => $baseDir . '/li_tc_permohonan-informasi.php', 'title' => 'Tata Cara Permohonan Informasi'],
        'li-tc-pengajuan-keberatan' => ['file' => $baseDir . '/li_tc_pengajuan-keberatan.php', 'title' => 'Tata Cara Pengajuan Keberatan'],
        'li-tc-sengketa-informasi' => ['file' => $baseDir . '/li_tc_sengketa-informasi.php', 'title' => 'Tata Cara Penyelesaian Sengketa Informasi'],
        'li-tc-pengaduan-masyarakat' => ['file' => $baseDir . '/li_tc_pengaduan-masyarakat.php', 'title' => 'Tata Cara Pengaduan Masyarakat'],
        'li-eppid' => ['file' => $baseDir . '/li_eppid.php', 'title' => 'Layanan e-PPID Mobile Kementerian Agama'],
        'if-berkala' => ['file' => $baseDir . '/if_berkala.php', 'title' => 'Daftar Informasi Publik Berkala'],
        'if-tersedia' => ['file' => $baseDir . '/if_tersedia.php', 'title' => 'Daftar Informasi Tersedia Setiap Saat'],
        'satker' => ['file' => $baseDir . '/satker.php', 'title' => 'Daftar Satuan Kerja Kementerian Agama Kalimantan Utara'],
    ];

    if (!isset($map[$slug])) {
        return [
            'title' => ucwords(str_replace('-', ' ', $slug)),
            'content' => '<p>Konten halaman sedang disiapkan oleh administrator.</p>'
        ];
    }

    $target = $map[$slug];
    $filePath = $target['file'];
    $title = $target['title'];

    if (!file_exists($filePath)) {
        return [
            'title' => $title,
            'content' => '<p>Halaman ini belum memiliki isi konten.</p>'
        ];
    }

    $raw = file_get_contents($filePath);

    // Ambil judul h2 post_titile jika ada
    if (preg_match('/<h2[^>]*class=["\']post_titile["\'][^>]*>(.*?)<\/h2>/is', $raw, $tm)) {
        $title = trim(strip_tags($tm[1]));
    }

    $body = $raw;
    // Potong awal konten
    if (stripos($body, '<div class="single_page_content">') !== false) {
        $pos = stripos($body, '<div class="single_page_content">');
        $body = substr($body, $pos + strlen('<div class="single_page_content">'));
    } elseif (stripos($body, '<div class="single_page_area">') !== false) {
        $pos = stripos($body, '<div class="single_page_area">');
        $body = substr($body, $pos + strlen('<div class="single_page_area">'));
        $body = preg_replace('/^.*?<\/h2>/is', '', $body);
    }

    // Potong akhir konten jika ada kolom kanan sesudahnya
    if (preg_match('/(<!--\s*Kolom Kanan|\<\?php\s+include\([\'"]side-right|<div\s+class=[\'"]col-lg-3)/i', $body, $endM, PREG_OFFSET_CAPTURE)) {
        $body = substr($body, 0, $endM[0][1]);
        $body = preg_replace('/(<\/div>\s*){1,4}$/is', '', trim($body));
    } else {
        $body = preg_replace('/\s*<\/div>\s*$/is', '', trim($body));
    }

    // Bersihkan tag PHP
    $body = preg_replace('/<\?php.*?\?>/is', '', $body);
    $body = trim($body);

    // Bersihkan wrapper berlebih
    $body = preg_replace('/^<div class="single_page_content">\s*/is', '', $body);

    // Seimbangkan seluruh tag div
    $body = ppid_clean_and_balance_html($body);

    return [
        'title' => $title,
        'content' => $body ?: '<p>Konten siap dikelola oleh administrator.</p>'
    ];
}
