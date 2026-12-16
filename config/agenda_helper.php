<?php
/**
 * Helper Manajemen Agenda Pimpinan
 * PPID Kanwil Kementerian Agama Provinsi Kalimantan Utara
 * Database-First (MySQL) dengan fallback ke file JSON
 */

require_once __DIR__ . '/db.php';

// Pastikan zona waktu WITA (Asia/Makassar, UTC+8) untuk wilayah Kalimantan Utara
if (date_default_timezone_get() !== 'Asia/Makassar') {
    @date_default_timezone_set('Asia/Makassar');
}

function get_agenda_storage_path() {
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir . '/agenda.json';
}

/**
 * Inisialisasi tabel Agenda di MySQL jika belum ada, dan auto-seed dari data/agenda.json
 */
function ensure_agenda_table($pdo) {
    static $checked = false;
    if ($checked || !$pdo) return;
    $checked = true;

    try {
        $sql = "CREATE TABLE IF NOT EXISTS `Agenda` (
            `id` VARCHAR(100) NOT NULL PRIMARY KEY,
            `judul` VARCHAR(255) NOT NULL,
            `tanggal` VARCHAR(20) NOT NULL,
            `jam_mulai` VARCHAR(10) NOT NULL,
            `jam_selesai` VARCHAR(10) NOT NULL,
            `pimpinan` VARCHAR(255) NOT NULL,
            `lokasi` TEXT NOT NULL,
            `keterangan` TEXT NULL,
            `status` VARCHAR(50) NOT NULL DEFAULT 'Terjadwal',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        $pdo->exec($sql);

        // Jika tabel kosong, inisialisasi dari data/agenda.json atau contoh data bawaan
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `Agenda`")->fetchColumn();
        if ($count === 0) {
            $jsonFile = get_agenda_storage_path();
            $items = [];
            if (file_exists($jsonFile)) {
                $items = json_decode(file_get_contents($jsonFile), true) ?: [];
            }
            if (empty($items)) {
                $tahun = date('Y');
                $bulan = date('m');
                $items = [
                    [
                        'id' => 'agd-' . time() . '-1',
                        'judul' => 'Rapat Koordinasi Pimpinan Terkait Pelayanan Informasi Publik',
                        'tanggal' => $tahun . '-' . $bulan . '-10',
                        'jam_mulai' => '09:00',
                        'jam_selesai' => '11:30',
                        'pimpinan' => 'Kepala Kantor Wilayah Kemenag Kaltara',
                        'lokasi' => 'Aula Utama Kanwil Kemenag Kaltara, Tanjung Selor',
                        'keterangan' => 'Dihadiri seluruh Kepala Bidang, Pembimas, dan Tim PPID Kanwil Kemenag Provinsi Kalimantan Utara.',
                        'status' => 'Terjadwal',
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ],
                    [
                        'id' => 'agd-' . (time() + 10) . '-2',
                        'judul' => 'Audiensi dan Evaluasi Keterbukaan Informasi Bersama Komisi Informasi',
                        'tanggal' => $tahun . '-' . $bulan . '-15',
                        'jam_mulai' => '13:30',
                        'jam_selesai' => '15:30',
                        'pimpinan' => 'Kepala Bagian Tata Usaha',
                        'lokasi' => 'Ruang Rapat VIP Kanwil Kemenag Kaltara',
                        'keterangan' => 'Pembahasan pemutakhiran standar dokumen informasi berkala dan uji konsekuensi informasi publik.',
                        'status' => 'Terjadwal',
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ],
                    [
                        'id' => 'agd-' . (time() + 20) . '-3',
                        'judul' => 'Kunjungan Kerja dan Pembinaan ASN di Kankemenag Kab. Bulungan',
                        'tanggal' => $tahun . '-' . $bulan . '-18',
                        'jam_mulai' => '08:30',
                        'jam_selesai' => '12:00',
                        'pimpinan' => 'Kepala Kantor Wilayah Kemenag Kaltara',
                        'lokasi' => 'Aula PLHUT Kemenag Kab. Bulungan',
                        'keterangan' => 'Pembinaan tata kelola birokrasi berintegritas dan akselerasi transformasi digital layanan keagamaan.',
                        'status' => 'Terjadwal',
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ],
                    [
                        'id' => 'agd-' . (time() + 30) . '-4',
                        'judul' => 'Monitoring dan Evaluasi Program Prioritas Bimas Islam & Haji',
                        'tanggal' => $tahun . '-' . $bulan . '-22',
                        'jam_mulai' => '10:00',
                        'jam_selesai' => '14:00',
                        'pimpinan' => 'Kepala Bidang Bimas Islam',
                        'lokasi' => 'Pusat Layanan Haji dan Umrah Terpadu (PLHUT)',
                        'keterangan' => 'Rapat koordinasi persiapan operasional dan layanan masyarakat lintas seksi.',
                        'status' => 'Terjadwal',
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ]
                ];
            }

            $ins = $pdo->prepare("INSERT INTO `Agenda` (`id`, `judul`, `tanggal`, `jam_mulai`, `jam_selesai`, `pimpinan`, `lokasi`, `keterangan`, `status`, `created_at`, `updated_at`) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($items as $item) {
                $ins->execute([
                    $item['id'] ?? ('agd-' . uniqid()),
                    $item['judul'] ?? 'Agenda Kegiatan',
                    $item['tanggal'] ?? date('Y-m-d'),
                    $item['jam_mulai'] ?? '08:00',
                    $item['jam_selesai'] ?? '12:00',
                    $item['pimpinan'] ?? 'Kepala Kantor Wilayah Kemenag Kaltara',
                    $item['lokasi'] ?? 'Kanwil Kemenag Kaltara',
                    $item['keterangan'] ?? '',
                    $item['status'] ?? 'Terjadwal',
                    $item['created_at'] ?? date('Y-m-d H:i:s'),
                    $item['updated_at'] ?? date('Y-m-d H:i:s')
                ]);
            }
        }
    } catch (Throwable $e) {}
}

/**
 * Inisialisasi data agenda bawaan jika file belum ada atau kosong (fallback JSON)
 */
function inisialisasi_agenda_bawaan() {
    $file = get_agenda_storage_path();
    if (!file_exists($file) || filesize($file) < 10) {
        $tahun = date('Y');
        $bulan = date('m');
        
        $sampleAgenda = [
            [
                'id' => 'agd-' . time() . '-1',
                'judul' => 'Rapat Koordinasi Pimpinan Terkait Pelayanan Informasi Publik',
                'tanggal' => $tahun . '-' . $bulan . '-10',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:30',
                'pimpinan' => 'Kepala Kantor Wilayah Kemenag Kaltara',
                'lokasi' => 'Aula Utama Kanwil Kemenag Kaltara, Tanjung Selor',
                'keterangan' => 'Dihadiri seluruh Kepala Bidang, Pembimas, dan Tim PPID Kanwil Kemenag Provinsi Kalimantan Utara.',
                'status' => 'Terjadwal',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => 'agd-' . (time() + 10) . '-2',
                'judul' => 'Audiensi dan Evaluasi Keterbukaan Informasi Bersama Komisi Informasi',
                'tanggal' => $tahun . '-' . $bulan . '-15',
                'jam_mulai' => '13:30',
                'jam_selesai' => '15:30',
                'pimpinan' => 'Kepala Bagian Tata Usaha',
                'lokasi' => 'Ruang Rapat VIP Kanwil Kemenag Kaltara',
                'keterangan' => 'Pembahasan pemutakhiran standar dokumen informasi berkala dan uji konsekuensi informasi publik.',
                'status' => 'Terjadwal',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => 'agd-' . (time() + 20) . '-3',
                'judul' => 'Kunjungan Kerja dan Pembinaan ASN di Kankemenag Kab. Bulungan',
                'tanggal' => $tahun . '-' . $bulan . '-18',
                'jam_mulai' => '08:30',
                'jam_selesai' => '12:00',
                'pimpinan' => 'Kepala Kantor Wilayah Kemenag Kaltara',
                'lokasi' => 'Aula PLHUT Kemenag Kab. Bulungan',
                'keterangan' => 'Pembinaan tata kelola birokrasi berintegritas dan akselerasi transformasi digital layanan keagamaan.',
                'status' => 'Terjadwal',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => 'agd-' . (time() + 30) . '-4',
                'judul' => 'Monitoring dan Evaluasi Program Prioritas Bimas Islam & Haji',
                'tanggal' => $tahun . '-' . $bulan . '-22',
                'jam_mulai' => '10:00',
                'jam_selesai' => '14:00',
                'pimpinan' => 'Kepala Bidang Bimas Islam',
                'lokasi' => 'Pusat Layanan Haji dan Umrah Terpadu (PLHUT)',
                'keterangan' => 'Rapat koordinasi persiapan operasional dan layanan masyarakat lintas seksi.',
                'status' => 'Terjadwal',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]
        ];

        @file_put_contents($file, json_encode($sampleAgenda, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

/**
 * Sinkronisasi otomatis status agenda:
 * - Jika status 'Dibatalkan' oleh admin, status tetap 'Dibatalkan'.
 * - Jika waktu sekarang (WITA) berada di antara jam mulai dan jam selesai: 'Sedang Berlangsung'.
 * - Jika waktu sekarang telah melewati jam selesai: 'Selesai'.
 * - Jika waktu sekarang belum mencapai jam mulai: 'Terjadwal'.
 * 
 * @param array &$semua Data daftar agenda (reference)
 * @return bool True jika ada data yang diperbarui statusnya, False jika tidak ada perubahan
 */
function sinkronisasi_status_agenda_otomatis(&$semua) {
    if (!is_array($semua) || empty($semua)) {
        return false;
    }

    if (date_default_timezone_get() !== 'Asia/Makassar') {
        @date_default_timezone_set('Asia/Makassar');
    }

    $sekarang = time();
    $adaPerubahan = false;

    foreach ($semua as &$item) {
        $status = trim($item['status'] ?? 'Terjadwal');

        // Status Dibatalkan tidak diubah otomatis oleh sistem
        if ($status === 'Dibatalkan') {
            continue;
        }

        $tanggal = trim($item['tanggal'] ?? '');
        if (empty($tanggal)) {
            continue;
        }

        // Tentukan batas waktu mulai agenda
        $jamMulai = trim($item['jam_mulai'] ?? '');
        if (!empty($jamMulai) && preg_match('/^(\d{1,2}):(\d{2})/', $jamMulai, $mMulai)) {
            $jamMulaiStr = sprintf('%02d:%02d:00', (int)$mMulai[1], (int)$mMulai[2]);
            $waktuMulaiTs = strtotime("$tanggal $jamMulaiStr");
        } else {
            $waktuMulaiTs = strtotime("$tanggal 00:00:00");
        }

        // Tentukan batas waktu selesai agenda
        $jamSelesai = trim($item['jam_selesai'] ?? '');
        if (!empty($jamSelesai) && preg_match('/^(\d{1,2}):(\d{2})/', $jamSelesai, $mSelesai)) {
            $jamSelesaiStr = sprintf('%02d:%02d:00', (int)$mSelesai[1], (int)$mSelesai[2]);
            $waktuSelesaiTs = strtotime("$tanggal $jamSelesaiStr");
        } else {
            // Jika jam selesai tidak spesifik, batas waktu adalah akhir hari (23:59:59)
            $waktuSelesaiTs = strtotime("$tanggal 23:59:59");
        }

        // Penanganan jika waktu selesai melewati tengah malam
        if ($waktuSelesaiTs && $waktuMulaiTs && $waktuSelesaiTs < $waktuMulaiTs) {
            $waktuSelesaiTs += 86400;
        }

        // Tentukan status yang sesuai dengan waktu sekarang (WITA)
        if ($waktuSelesaiTs && $sekarang >= $waktuSelesaiTs) {
            $statusSeharusnya = 'Selesai';
        } elseif ($waktuMulaiTs && $sekarang >= $waktuMulaiTs) {
            $statusSeharusnya = 'Sedang Berlangsung';
        } else {
            $statusSeharusnya = 'Terjadwal';
        }

        if ($status !== $statusSeharusnya) {
            $item['status'] = $statusSeharusnya;
            $item['updated_at'] = date('Y-m-d H:i:s');
            $adaPerubahan = true;
        }
    }
    unset($item);

    return $adaPerubahan;
}

/**
 * Mengambil seluruh agenda dengan opsi filter bulan, tahun, atau tanggal spesifik
 * Prioritas mengambil dari MySQL, fallback ke JSON
 */
function get_semua_agenda_ppid($bulan = null, $tahun = null, $tanggal = null) {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_agenda_table($pdo);
            $stmt = $pdo->query("SELECT * FROM `Agenda` ORDER BY `tanggal` ASC, `jam_mulai` ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (is_array($rows)) {
                // Sinkronisasi status otomatis
                if (sinkronisasi_status_agenda_otomatis($rows)) {
                    $upd = $pdo->prepare("UPDATE `Agenda` SET `status` = ?, `updated_at` = ? WHERE `id` = ?");
                    foreach ($rows as $r) {
                        $upd->execute([$r['status'], $r['updated_at'] ?? date('Y-m-d H:i:s'), $r['id']]);
                    }
                }

                // Filter data jika parameter diberikan
                $filtered = array_filter($rows, function($item) use ($bulan, $tahun, $tanggal) {
                    $itemTgl = $item['tanggal'] ?? '';
                    if (empty($itemTgl)) return false;

                    if (!empty($tanggal) && $itemTgl !== $tanggal) {
                        return false;
                    }

                    if (!empty($tahun)) {
                        $t = date('Y', strtotime($itemTgl));
                        if ($t != $tahun) return false;
                    }

                    if (!empty($bulan)) {
                        $b = date('m', strtotime($itemTgl));
                        $b2 = sprintf('%02d', (int)$bulan);
                        if ($b !== $b2) return false;
                    }

                    return true;
                });

                // Urutkan berdasarkan tanggal & jam mulai
                usort($filtered, function($a, $b) {
                    $timeA = strtotime(($a['tanggal'] ?? '') . ' ' . ($a['jam_mulai'] ?? '00:00'));
                    $timeB = strtotime(($b['tanggal'] ?? '') . ' ' . ($b['jam_mulai'] ?? '00:00'));
                    return $timeA <=> $timeB;
                });

                return array_values($filtered);
            }
        } catch (Throwable $e) {}
    }

    // Fallback file JSON jika MySQL offline
    inisialisasi_agenda_bawaan();
    $file = get_agenda_storage_path();
    if (!file_exists($file)) return [];

    $data = json_decode(@file_get_contents($file), true);
    if (!is_array($data)) return [];

    if (sinkronisasi_status_agenda_otomatis($data)) {
        @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    $filtered = array_filter($data, function($item) use ($bulan, $tahun, $tanggal) {
        $itemTgl = $item['tanggal'] ?? '';
        if (empty($itemTgl)) return false;

        if (!empty($tanggal) && $itemTgl !== $tanggal) return false;
        if (!empty($tahun) && date('Y', strtotime($itemTgl)) != $tahun) return false;
        if (!empty($bulan) && date('m', strtotime($itemTgl)) !== sprintf('%02d', (int)$bulan)) return false;

        return true;
    });

    usort($filtered, function($a, $b) {
        $timeA = strtotime(($a['tanggal'] ?? '') . ' ' . ($a['jam_mulai'] ?? '00:00'));
        $timeB = strtotime(($b['tanggal'] ?? '') . ' ' . ($b['jam_mulai'] ?? '00:00'));
        return $timeA <=> $timeB;
    });

    return array_values($filtered);
}

/**
 * Mengambil agenda berdasarkan ID
 */
function get_agenda_by_id($id) {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_agenda_table($pdo);
            $stmt = $pdo->prepare("SELECT * FROM `Agenda` WHERE `id` = ? LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $single = [$row];
                if (sinkronisasi_status_agenda_otomatis($single)) {
                    $pdo->prepare("UPDATE `Agenda` SET `status` = ?, `updated_at` = ? WHERE `id` = ?")
                        ->execute([$single[0]['status'], $single[0]['updated_at'], $id]);
                    return $single[0];
                }
                return $row;
            }
        } catch (Throwable $e) {}
    }

    $semua = get_semua_agenda_ppid();
    foreach ($semua as $item) {
        if (($item['id'] ?? '') === $id) {
            return $item;
        }
    }
    return null;
}

/**
 * Menyimpan agenda baru (Database-first)
 */
function simpan_agenda_ppid($data) {
    $id = !empty($data['id']) ? trim($data['id']) : ('agd-' . time() . '-' . rand(100, 999));
    $judul = trim($data['judul'] ?? '');
    $tanggal = trim($data['tanggal'] ?? date('Y-m-d'));
    $jamMulai = trim($data['jam_mulai'] ?? '08:00');
    $jamSelesai = trim($data['jam_selesai'] ?? '12:00');
    $pimpinan = trim($data['pimpinan'] ?? 'Kepala Kantor Wilayah Kemenag Kaltara');
    $lokasi = trim($data['lokasi'] ?? 'Kantor Wilayah Kemenag Kaltara');
    $keterangan = trim($data['keterangan'] ?? '');
    $status = trim($data['status'] ?? 'Terjadwal');
    $createdAt = $data['created_at'] ?? date('Y-m-d H:i:s');
    $updatedAt = date('Y-m-d H:i:s');

    $item = [
        'id' => $id,
        'judul' => $judul,
        'tanggal' => $tanggal,
        'jam_mulai' => $jamMulai,
        'jam_selesai' => $jamSelesai,
        'pimpinan' => $pimpinan,
        'lokasi' => $lokasi,
        'keterangan' => $keterangan,
        'status' => $status,
        'created_at' => $createdAt,
        'updated_at' => $updatedAt
    ];

    $items = [$item];
    sinkronisasi_status_agenda_otomatis($items);
    $status = $items[0]['status'];

    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_agenda_table($pdo);
            $stmt = $pdo->prepare("INSERT INTO `Agenda` (`id`, `judul`, `tanggal`, `jam_mulai`, `jam_selesai`, `pimpinan`, `lokasi`, `keterangan`, `status`, `created_at`, `updated_at`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id, $judul, $tanggal, $jamMulai, $jamSelesai, $pimpinan, $lokasi, $keterangan, $status, $createdAt, $updatedAt]);
            return true;
        } catch (Throwable $e) {}
    }

    // Fallback JSON hanya jika database offline
    inisialisasi_agenda_bawaan();
    $file = get_agenda_storage_path();
    $semua = json_decode(@file_get_contents($file), true) ?: [];
    $item['status'] = $status;
    $semua[] = $item;
    sinkronisasi_status_agenda_otomatis($semua);
    return @file_put_contents($file, json_encode($semua, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

/**
 * Memperbarui data agenda yang ada (Database-first)
 */
function update_agenda_ppid($id, $data) {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_agenda_table($pdo);
            $stmtOld = $pdo->prepare("SELECT * FROM `Agenda` WHERE `id` = ? LIMIT 1");
            $stmtOld->execute([$id]);
            $old = $stmtOld->fetch(PDO::FETCH_ASSOC);
            if ($old) {
                $judul = isset($data['judul']) ? trim($data['judul']) : $old['judul'];
                $tanggal = isset($data['tanggal']) ? trim($data['tanggal']) : $old['tanggal'];
                $jamMulai = isset($data['jam_mulai']) ? trim($data['jam_mulai']) : $old['jam_mulai'];
                $jamSelesai = isset($data['jam_selesai']) ? trim($data['jam_selesai']) : $old['jam_selesai'];
                $pimpinan = isset($data['pimpinan']) ? trim($data['pimpinan']) : $old['pimpinan'];
                $lokasi = isset($data['lokasi']) ? trim($data['lokasi']) : $old['lokasi'];
                $keterangan = isset($data['keterangan']) ? trim($data['keterangan']) : $old['keterangan'];
                $status = isset($data['status']) ? trim($data['status']) : $old['status'];
                $updatedAt = date('Y-m-d H:i:s');

                $dummy = [[
                    'tanggal' => $tanggal,
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'status' => $status
                ]];
                sinkronisasi_status_agenda_otomatis($dummy);
                $status = $dummy[0]['status'];

                $stmtUpd = $pdo->prepare("UPDATE `Agenda` SET `judul` = ?, `tanggal` = ?, `jam_mulai` = ?, `jam_selesai` = ?, `pimpinan` = ?, `lokasi` = ?, `keterangan` = ?, `status` = ?, `updated_at` = ? WHERE `id` = ?");
                $stmtUpd->execute([$judul, $tanggal, $jamMulai, $jamSelesai, $pimpinan, $lokasi, $keterangan, $status, $updatedAt, $id]);
                return true;
            }
        } catch (Throwable $e) {}
    }

    // Fallback file JSON
    inisialisasi_agenda_bawaan();
    $file = get_agenda_storage_path();
    $semua = json_decode(@file_get_contents($file), true);
    if (!is_array($semua)) return false;

    $updated = false;
    foreach ($semua as &$item) {
        if (($item['id'] ?? '') === $id) {
            if (isset($data['judul'])) $item['judul'] = trim($data['judul']);
            if (isset($data['tanggal'])) $item['tanggal'] = trim($data['tanggal']);
            if (isset($data['jam_mulai'])) $item['jam_mulai'] = trim($data['jam_mulai']);
            if (isset($data['jam_selesai'])) $item['jam_selesai'] = trim($data['jam_selesai']);
            if (isset($data['pimpinan'])) $item['pimpinan'] = trim($data['pimpinan']);
            if (isset($data['lokasi'])) $item['lokasi'] = trim($data['lokasi']);
            if (isset($data['keterangan'])) $item['keterangan'] = trim($data['keterangan']);
            if (isset($data['status'])) $item['status'] = trim($data['status']);
            $item['updated_at'] = date('Y-m-d H:i:s');
            $updated = true;
            break;
        }
    }
    unset($item);

    if ($updated) {
        sinkronisasi_status_agenda_otomatis($semua);
        return @file_put_contents($file, json_encode($semua, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
    }
    return false;
}

/**
 * Menghapus data agenda berdasarkan ID (Database-first)
 */
function hapus_agenda_ppid($id) {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_agenda_table($pdo);
            $stmt = $pdo->prepare("DELETE FROM `Agenda` WHERE `id` = ?");
            $stmt->execute([$id]);
            return true;
        } catch (Throwable $e) {}
    }

    // Fallback file JSON
    inisialisasi_agenda_bawaan();
    $file = get_agenda_storage_path();
    $semua = json_decode(@file_get_contents($file), true);
    if (!is_array($semua)) return false;

    $filtered = array_filter($semua, function($item) use ($id) {
        return ($item['id'] ?? '') !== $id;
    });

    if (count($filtered) !== count($semua)) {
        return @file_put_contents($file, json_encode(array_values($filtered), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
    }
    return false;
}
