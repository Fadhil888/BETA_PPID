<?php
/**
 * Helper Manajemen Status Kehadiran Pejabat di Kantor
 * PPID Kanwil Kementerian Agama Provinsi Kalimantan Utara
 * Database-First (MySQL) dengan fallback ke file JSON
 */

require_once __DIR__ . '/db.php';

function get_pejabat_storage_path() {
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir . '/status_pejabat.json';
}

/**
 * Inisialisasi tabel Pejabat di MySQL jika belum ada, dan auto-seed dari data/status_pejabat.json
 */
function ensure_pejabat_table($pdo) {
    static $checked = false;
    if ($checked || !$pdo) return;
    $checked = true;

    try {
        $sql = "CREATE TABLE IF NOT EXISTS `Pejabat` (
            `id` VARCHAR(100) NOT NULL PRIMARY KEY,
            `nama` VARCHAR(255) NOT NULL,
            `jabatan` VARCHAR(255) NOT NULL,
            `status` VARCHAR(50) NOT NULL DEFAULT 'Di Kantor',
            `keterangan` TEXT NULL,
            `foto` VARCHAR(255) NULL,
            `inisial` VARCHAR(20) NULL,
            `warna_avatar` VARCHAR(20) NULL,
            `nomor_hp` VARCHAR(50) NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        $pdo->exec($sql);

        // Jika tabel kosong, inisialisasi dari data/status_pejabat.json atau contoh bawaan
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `Pejabat`")->fetchColumn();
        if ($count === 0) {
            $jsonFile = get_pejabat_storage_path();
            $items = [];
            if (file_exists($jsonFile)) {
                $raw = json_decode(file_get_contents($jsonFile), true);
                if (isset($raw['pejabat']) && is_array($raw['pejabat'])) {
                    $items = $raw['pejabat'];
                }
            }

            if (empty($items)) {
                $items = [
                    ['id' => 'pjb-1', 'nama' => 'H. Muh. Saleh, S.Ag., M.Pd.I.', 'jabatan' => 'Kepala Kantor Wilayah', 'status' => 'Di Kantor', 'keterangan' => 'Ruang Kerja Kakanwil (Lt. 2)', 'foto' => 'images/pejabat/kakanwil.jpg', 'inisial' => 'MS', 'warna_avatar' => '#006316', 'nomor_hp' => ''],
                    ['id' => 'pjb-2', 'nama' => 'H. Muhammad Ramli, S.Ag., M.Pd.I.', 'jabatan' => 'Kepala Bagian Tata Usaha', 'status' => 'Di Kantor', 'keterangan' => 'Ruang Kerja Kabag TU (Lt. 1)', 'foto' => '', 'inisial' => 'MR', 'warna_avatar' => '#047857', 'nomor_hp' => ''],
                    ['id' => 'pjb-3', 'nama' => 'H. Saimin, S.Ag., M.M.', 'jabatan' => 'Kepala Bidang Bimas Islam', 'status' => 'Dinas Luar', 'keterangan' => 'Monitoring Layanan KUA di Tanjung Palas', 'foto' => '', 'inisial' => 'SM', 'warna_avatar' => '#b45309', 'nomor_hp' => ''],
                    ['id' => 'pjb-4', 'nama' => 'H. Said Agil, S.Ag., M.Pd.I.', 'jabatan' => 'Kepala Bidang Pendidikan Islam', 'status' => 'Di Kantor', 'keterangan' => 'Ruang Kerja Bidang Pendis', 'foto' => '', 'inisial' => 'SA', 'warna_avatar' => '#059669', 'nomor_hp' => ''],
                    ['id' => 'pjb-5', 'nama' => 'H. Muhammad Ridwan, S.Ag.', 'jabatan' => 'Kepala Bidang Penyelenggaraan Haji & Umrah', 'status' => 'Di Kantor', 'keterangan' => 'Pusat Layanan Haji Terpadu (PLHUT)', 'foto' => '', 'inisial' => 'RH', 'warna_avatar' => '#0f766e', 'nomor_hp' => ''],
                    ['id' => 'pjb-6', 'nama' => 'Piter Sampe Rundupadang, S.PAK., M.Pd.K.', 'jabatan' => 'Pembimbing Masyarakat Kristen', 'status' => 'Di Kantor', 'keterangan' => 'Ruang Kerja Bimas Kristen', 'foto' => '', 'inisial' => 'PR', 'warna_avatar' => '#15803d', 'nomor_hp' => ''],
                    ['id' => 'pjb-7', 'nama' => 'Yosep Maryanto, S.Ag.', 'jabatan' => 'Pembimbing Masyarakat Katolik', 'status' => 'Dinas Luar', 'keterangan' => 'Kunjungan Kerja Pembinaan di Kab. Nunukan', 'foto' => '', 'inisial' => 'YM', 'warna_avatar' => '#d97706', 'nomor_hp' => ''],
                    ['id' => 'pjb-8', 'nama' => 'I Made Kertiana, S.Ag.', 'jabatan' => 'Pembimbing Masyarakat Hindu', 'status' => 'Di Kantor', 'keterangan' => 'Ruang Kerja Bimas Hindu', 'foto' => '', 'inisial' => 'IK', 'warna_avatar' => '#047857', 'nomor_hp' => '']
                ];
            }

            $ins = $pdo->prepare("INSERT INTO `Pejabat` (`id`, `nama`, `jabatan`, `status`, `keterangan`, `foto`, `inisial`, `warna_avatar`, `nomor_hp`, `sort_order`, `updated_at`)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            foreach ($items as $idx => $item) {
                $ins->execute([
                    $item['id'] ?? ('pjb-' . ($idx + 1)),
                    $item['nama'] ?? 'Pejabat',
                    $item['jabatan'] ?? '',
                    $item['status'] ?? 'Di Kantor',
                    $item['keterangan'] ?? '',
                    $item['foto'] ?? '',
                    $item['inisial'] ?? generate_inisial_pejabat($item['nama'] ?? ''),
                    $item['warna_avatar'] ?? '#006316',
                    $item['nomor_hp'] ?? '',
                    (int)($item['sort_order'] ?? ($idx + 1))
                ]);
            }
        }
    } catch (Throwable $e) {}
}

/**
 * Inisialisasi daftar pejabat awal jika file belum ada (fallback JSON)
 */
function inisialisasi_pejabat_bawaan() {
    $file = get_pejabat_storage_path();
    if (!file_exists($file) || filesize($file) < 10) {
        $dataAwal = [
            'tanggal' => date('Y-m-d'),
            'updated_at' => date('Y-m-d H:i:s'),
            'pejabat' => [
                [
                    'id' => 'pjb-1',
                    'nama' => 'H. Muh. Saleh, S.Ag., M.Pd.I.',
                    'jabatan' => 'Kepala Kantor Wilayah',
                    'status' => 'Di Kantor',
                    'keterangan' => 'Ruang Kerja Kakanwil (Lt. 2)',
                    'foto' => 'images/pejabat/kakanwil.jpg',
                    'inisial' => 'MS',
                    'warna_avatar' => '#006316',
                    'nomor_hp' => ''
                ],
                [
                    'id' => 'pjb-2',
                    'nama' => 'H. Muhammad Ramli, S.Ag., M.Pd.I.',
                    'jabatan' => 'Kepala Bagian Tata Usaha',
                    'status' => 'Di Kantor',
                    'keterangan' => 'Ruang Kerja Kabag TU (Lt. 1)',
                    'foto' => '',
                    'inisial' => 'MR',
                    'warna_avatar' => '#047857',
                    'nomor_hp' => ''
                ],
                [
                    'id' => 'pjb-3',
                    'nama' => 'H. Saimin, S.Ag., M.M.',
                    'jabatan' => 'Kepala Bidang Bimas Islam',
                    'status' => 'Dinas Luar',
                    'keterangan' => 'Monitoring Layanan KUA di Tanjung Palas',
                    'foto' => '',
                    'inisial' => 'SM',
                    'warna_avatar' => '#b45309',
                    'nomor_hp' => ''
                ],
                [
                    'id' => 'pjb-4',
                    'nama' => 'H. Said Agil, S.Ag., M.Pd.I.',
                    'jabatan' => 'Kepala Bidang Pendidikan Islam',
                    'status' => 'Di Kantor',
                    'keterangan' => 'Ruang Kerja Bidang Pendis',
                    'foto' => '',
                    'inisial' => 'SA',
                    'warna_avatar' => '#059669',
                    'nomor_hp' => ''
                ],
                [
                    'id' => 'pjb-5',
                    'nama' => 'H. Muhammad Ridwan, S.Ag.',
                    'jabatan' => 'Kepala Bidang Penyelenggaraan Haji & Umrah',
                    'status' => 'Di Kantor',
                    'keterangan' => 'Pusat Layanan Haji Terpadu (PLHUT)',
                    'foto' => '',
                    'inisial' => 'RH',
                    'warna_avatar' => '#0f766e',
                    'nomor_hp' => ''
                ],
                [
                    'id' => 'pjb-6',
                    'nama' => 'Piter Sampe Rundupadang, S.PAK., M.Pd.K.',
                    'jabatan' => 'Pembimbing Masyarakat Kristen',
                    'status' => 'Di Kantor',
                    'keterangan' => 'Ruang Kerja Bimas Kristen',
                    'foto' => '',
                    'inisial' => 'PR',
                    'warna_avatar' => '#15803d',
                    'nomor_hp' => ''
                ],
                [
                    'id' => 'pjb-7',
                    'nama' => 'Yosep Maryanto, S.Ag.',
                    'jabatan' => 'Pembimbing Masyarakat Katolik',
                    'status' => 'Dinas Luar',
                    'keterangan' => 'Kunjungan Kerja Pembinaan di Kab. Nunukan',
                    'foto' => '',
                    'inisial' => 'YM',
                    'warna_avatar' => '#d97706',
                    'nomor_hp' => ''
                ],
                [
                    'id' => 'pjb-8',
                    'nama' => 'I Made Kertiana, S.Ag.',
                    'jabatan' => 'Pembimbing Masyarakat Hindu',
                    'status' => 'Di Kantor',
                    'keterangan' => 'Ruang Kerja Bimas Hindu',
                    'foto' => '',
                    'inisial' => 'IK',
                    'warna_avatar' => '#047857',
                    'nomor_hp' => ''
                ]
            ]
        ];

        @file_put_contents($file, json_encode($dataAwal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

/**
 * Mengambil data status pejabat untuk hari ini (Prioritas MySQL)
 */
function get_status_pejabat_hari_ini() {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_pejabat_table($pdo);
            $stmt = $pdo->query("SELECT * FROM `Pejabat` ORDER BY `sort_order` ASC, `id` ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows !== false && !empty($rows)) {
                return [
                    'tanggal' => date('Y-m-d'),
                    'updated_at' => date('Y-m-d H:i:s'),
                    'pejabat' => $rows
                ];
            }
        } catch (Throwable $e) {}
    }

    // Fallback file JSON jika MySQL offline
    inisialisasi_pejabat_bawaan();
    $file = get_pejabat_storage_path();
    if (!file_exists($file)) return ['pejabat' => []];

    $content = @file_get_contents($file);
    $data = json_decode($content, true);
    if (!is_array($data) || !isset($data['pejabat'])) {
        return ['pejabat' => []];
    }

    return $data;
}

/**
 * Mengambil ringkasan statistik kehadiran pejabat
 */
function get_ringkasan_kehadiran_pejabat($pejabatList) {
    $diKantor = 0;
    $dinasLuar = 0;
    $cuti = 0;

    foreach ($pejabatList as $p) {
        $st = strtolower(trim($p['status'] ?? ''));
        if ($st === 'di kantor' || $st === 'hadir' || $st === 'ada di kantor') {
            $diKantor++;
        } elseif (strpos($st, 'dinas') !== false || strpos($st, 'luar') !== false || strpos($st, 'tugas') !== false) {
            $dinasLuar++;
        } else {
            $cuti++;
        }
    }

    return [
        'total' => count($pejabatList),
        'di_kantor' => $diKantor,
        'dinas_luar' => $dinasLuar,
        'cuti' => $cuti
    ];
}

/**
 * Memperbarui status pejabat tertentu (Database-first)
 */
function update_status_pejabat_single($id, $status, $keterangan = '') {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_pejabat_table($pdo);
            if ($keterangan !== '') {
                $stmt = $pdo->prepare("UPDATE `Pejabat` SET `status` = ?, `keterangan` = ?, `updated_at` = NOW() WHERE `id` = ?");
                $stmt->execute([$status, $keterangan, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE `Pejabat` SET `status` = ?, `updated_at` = NOW() WHERE `id` = ?");
                $stmt->execute([$status, $id]);
            }
            return true;
        } catch (Throwable $e) {}
    }

    // Fallback file JSON
    $file = get_pejabat_storage_path();
    $data = get_status_pejabat_hari_ini();
    if (!isset($data['pejabat'])) return false;

    $updated = false;
    foreach ($data['pejabat'] as &$p) {
        if ($p['id'] === $id) {
            $p['status'] = $status;
            if ($keterangan !== '') {
                $p['keterangan'] = $keterangan;
            }
            $updated = true;
            break;
        }
    }

    if ($updated) {
        $data['tanggal'] = date('Y-m-d');
        $data['updated_at'] = date('Y-m-d H:i:s');
        return @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
    }

    return false;
}

/**
 * Menghasilkan inisial nama 2 huruf secara cerdas
 */
function generate_inisial_pejabat($nama) {
    $cleaned = preg_replace('/^(H\.|Haji|Hajjah|Dr\.|Dra\.|Drs\.|Prof\.|Ir\.)\s+/i', '', trim($nama));
    $parts = preg_split('/\s+/', $cleaned);
    $inisial = '';
    if (count($parts) >= 2) {
        $inisial = strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    } elseif (count($parts) === 1 && strlen($parts[0]) > 0) {
        $inisial = strtoupper(substr($parts[0], 0, min(2, strlen($parts[0]))));
    }
    if (empty($inisial)) {
        $inisial = strtoupper(substr(trim($nama), 0, 2));
    }
    return $inisial;
}

/**
 * Menyimpan data pejabat baru atau memperbarui data pejabat yang sudah ada (Database-first)
 */
function simpan_pejabat_ppid($data) {
    $id = trim($data['id'] ?? '');
    $nama = trim($data['nama'] ?? '');
    $jabatan = trim($data['jabatan'] ?? '');
    $status = trim($data['status'] ?? 'Di Kantor');
    $keterangan = trim($data['keterangan'] ?? '');
    $foto = trim($data['foto'] ?? '');
    $inisial = !empty($data['inisial']) ? trim($data['inisial']) : generate_inisial_pejabat($nama);

    if (empty($nama)) return false;

    $palette = ['#006316', '#047857', '#059669', '#0f766e', '#15803d', '#b45309', '#d97706', '#4338ca'];

    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_pejabat_table($pdo);
            if (!empty($id)) {
                // Update
                if (!empty($foto)) {
                    $stmt = $pdo->prepare("UPDATE `Pejabat` SET `nama` = ?, `jabatan` = ?, `status` = ?, `keterangan` = ?, `foto` = ?, `inisial` = ?, `updated_at` = NOW() WHERE `id` = ?");
                    $stmt->execute([$nama, $jabatan, $status, $keterangan, $foto, $inisial, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE `Pejabat` SET `nama` = ?, `jabatan` = ?, `status` = ?, `keterangan` = ?, `inisial` = ?, `updated_at` = NOW() WHERE `id` = ?");
                    $stmt->execute([$nama, $jabatan, $status, $keterangan, $inisial, $id]);
                }
                return true;
            } else {
                // Insert new
                $newId = 'pjb-' . time() . '-' . rand(10, 99);
                $warnaAvatar = $palette[rand(0, count($palette) - 1)];
                $maxSort = (int)$pdo->query("SELECT MAX(`sort_order`) FROM `Pejabat`")->fetchColumn();
                $sortOrder = $maxSort + 1;

                $stmt = $pdo->prepare("INSERT INTO `Pejabat` (`id`, `nama`, `jabatan`, `status`, `keterangan`, `foto`, `inisial`, `warna_avatar`, `nomor_hp`, `sort_order`, `updated_at`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, '', ?, NOW())");
                $stmt->execute([$newId, $nama, $jabatan, $status, $keterangan, $foto, $inisial, $warnaAvatar, $sortOrder]);
                return true;
            }
        } catch (Throwable $e) {}
    }

    // Fallback file JSON
    $file = get_pejabat_storage_path();
    $storage = get_status_pejabat_hari_ini();
    if (!isset($storage['pejabat']) || !is_array($storage['pejabat'])) {
        $storage['pejabat'] = [];
    }

    if (!empty($id)) {
        $updated = false;
        foreach ($storage['pejabat'] as &$p) {
            if ($p['id'] === $id) {
                $p['nama'] = $nama;
                $p['jabatan'] = $jabatan;
                $p['status'] = $status;
                $p['keterangan'] = $keterangan;
                if (isset($data['foto'])) {
                    $p['foto'] = $foto;
                }
                if (empty($p['inisial'])) {
                    $p['inisial'] = $inisial;
                }
                if (empty($p['warna_avatar'])) {
                    $p['warna_avatar'] = $palette[array_rand($palette)];
                }
                $updated = true;
                break;
            }
        }
        if ($updated) {
            $storage['updated_at'] = date('Y-m-d H:i:s');
            return @file_put_contents($file, json_encode($storage, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
        }
    }

    $newId = 'pjb-' . time() . '-' . rand(10, 99);
    $newPejabat = [
        'id' => $newId,
        'nama' => $nama,
        'jabatan' => $jabatan,
        'status' => $status,
        'keterangan' => $keterangan,
        'foto' => $foto,
        'inisial' => $inisial,
        'warna_avatar' => $palette[count($storage['pejabat']) % count($palette)],
        'nomor_hp' => ''
    ];

    $storage['pejabat'][] = $newPejabat;
    $storage['tanggal'] = date('Y-m-d');
    $storage['updated_at'] = date('Y-m-d H:i:s');
    return @file_put_contents($file, json_encode($storage, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

/**
 * Menghapus data pejabat berdasarkan ID (Database-first)
 */
function hapus_pejabat_ppid($id) {
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            ensure_pejabat_table($pdo);
            $stmtPhoto = $pdo->prepare("SELECT `foto` FROM `Pejabat` WHERE `id` = ?");
            $stmtPhoto->execute([$id]);
            $foto = $stmtPhoto->fetchColumn();
            if (!empty($foto)) {
                $fotoPath = __DIR__ . '/../' . ltrim($foto, '/');
                if (file_exists($fotoPath) && strpos($foto, 'images/pejabat/') !== false) {
                    @unlink($fotoPath);
                }
            }

            $stmt = $pdo->prepare("DELETE FROM `Pejabat` WHERE `id` = ?");
            $stmt->execute([$id]);
            return true;
        } catch (Throwable $e) {}
    }

    // Fallback file JSON
    $file = get_pejabat_storage_path();
    $storage = get_status_pejabat_hari_ini();
    if (!isset($storage['pejabat']) || !is_array($storage['pejabat'])) return false;

    $initialCount = count($storage['pejabat']);
    $storage['pejabat'] = array_values(array_filter($storage['pejabat'], function($p) use ($id) {
        if (($p['id'] ?? '') === $id) {
            if (!empty($p['foto'])) {
                $fotoPath = __DIR__ . '/../' . ltrim($p['foto'], '/');
                if (file_exists($fotoPath) && strpos($p['foto'], 'images/pejabat/') !== false) {
                    @unlink($fotoPath);
                }
            }
            return false;
        }
        return true;
    }));

    if (count($storage['pejabat']) < $initialCount) {
        $storage['updated_at'] = date('Y-m-d H:i:s');
        return @file_put_contents($file, json_encode($storage, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
    }

    return false;
}
