<?php
/**
 * Helper Manajemen Pengguna & Hak Akses Admin PPID Kanwil Kemenag Kalimantan Utara
 * Mengelola akun Administrator Utama dan Sub-Admin dengan kontrol izin berbasis menu.
 */

require_once __DIR__ . '/db.php';

// Inisialisasi dan migrasi struktur kolom tabel Admin jika belum lengkap
function ensure_admin_user_table($pdo) {
    static $initialized = false;
    if ($initialized || !$pdo) {
        return;
    }
    $initialized = true;

    try {
        // Buat tabel Admin jika belum ada
        $pdo->exec("CREATE TABLE IF NOT EXISTS `Admin` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(191) NOT NULL UNIQUE,
            `password` VARCHAR(191) NOT NULL,
            `name` VARCHAR(191) NOT NULL DEFAULT 'Administrator',
            `role` VARCHAR(32) NOT NULL DEFAULT 'SUB_ADMIN',
            `permissions` TEXT NULL,
            `status` VARCHAR(16) NOT NULL DEFAULT 'AKTIF',
            `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        // Cek dan tambahkan kolom jika tabel lama belum memiliki kolom-kolom baru
        $stmtCols = $pdo->query("SHOW COLUMNS FROM `Admin`");
        $existingCols = $stmtCols->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array('name', $existingCols)) {
            $pdo->exec("ALTER TABLE `Admin` ADD COLUMN `name` VARCHAR(191) NOT NULL DEFAULT 'Administrator' AFTER `password`");
        }
        if (!in_array('role', $existingCols)) {
            $pdo->exec("ALTER TABLE `Admin` ADD COLUMN `role` VARCHAR(32) NOT NULL DEFAULT 'SUB_ADMIN' AFTER `name`");
        }
        if (!in_array('permissions', $existingCols)) {
            $pdo->exec("ALTER TABLE `Admin` ADD COLUMN `permissions` TEXT NULL AFTER `role`");
        }
        if (!in_array('status', $existingCols)) {
            $pdo->exec("ALTER TABLE `Admin` ADD COLUMN `status` VARCHAR(16) NOT NULL DEFAULT 'AKTIF' AFTER `permissions`");
        }
        if (!in_array('updatedAt', $existingCols)) {
            $pdo->exec("ALTER TABLE `Admin` ADD COLUMN `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `createdAt`");
        }

        // Pastikan akun utama (admin) berstatus SUPER_ADMIN dengan hak akses penuh
        $env = load_ppid_env();
        $defaultUser = !empty($env['DEFAULT_ADMIN_USER']) ? $env['DEFAULT_ADMIN_USER'] : 'admin';
        
        $stmtCheck = $pdo->prepare("SELECT `id`, `role` FROM `Admin` WHERE `username` = ? LIMIT 1");
        $stmtCheck->execute([$defaultUser]);
        $superRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if ($superRow) {
            // Update peran menjadi SUPER_ADMIN jika belum
            if ($superRow['role'] !== 'SUPER_ADMIN') {
                $pdo->prepare("UPDATE `Admin` SET `name` = 'Administrator Utama', `role` = 'SUPER_ADMIN', `permissions` = '[\"*\"]', `status` = 'AKTIF' WHERE `id` = ?")
                    ->execute([$superRow['id']]);
            }
        } else {
            // Masukkan akun admin utama jika belum ada di database
            $defaultPass = !empty($env['DEFAULT_ADMIN_PASS']) ? $env['DEFAULT_ADMIN_PASS'] : 'admin123';
            $hash = password_hash($defaultPass, PASSWORD_BCRYPT);
            $stmtIns = $pdo->prepare("INSERT INTO `Admin` (`username`, `password`, `name`, `role`, `permissions`, `status`, `createdAt`, `updatedAt`) 
                                      VALUES (?, ?, 'Administrator Utama', 'SUPER_ADMIN', '[\"*\"]', 'AKTIF', NOW(), NOW())");
            $stmtIns->execute([$defaultUser, $hash]);
        }
    } catch (Throwable $e) {
        // Abaikan jika ada kegagalan minor pada alter
    }
}

// Master daftar modul menu yang dapat didelegasikan ke sub-admin
function ppid_get_available_modules() {
    return [
        'permohonan' => [
            'name' => 'Permohonan Informasi',
            'icon' => 'fa-inbox',
            'desc' => 'Melihat data permohonan masuk, verifikasi berkas, ubah status, dan cetak rekap.'
        ],
        'berita' => [
            'name' => 'Kelola Berita',
            'icon' => 'fa-newspaper-o',
            'desc' => 'Menambah berita dari portal resmi Kemenag / artikel custom, edit, dan hapus.'
        ],
        'menu' => [
            'name' => 'Kelola Menu & Konten',
            'icon' => 'fa-sitemap',
            'desc' => 'Mengatur struktur hierarki navigasi dan konten artikel halaman PPID.'
        ],
        'infografis' => [
            'name' => 'Kelola Infografis',
            'icon' => 'fa-picture-o',
            'desc' => 'Mengunggah poster / infografis publikasi PPID dan mengatur urutan tampil.'
        ],
        'agenda' => [
            'name' => 'Kelola Agenda Pimpinan',
            'icon' => 'fa-calendar',
            'desc' => 'Menjadwalkan kegiatan pimpinan, mengatur lokasi, waktu, dan status kegiatan.'
        ],
        'pejabat' => [
            'name' => 'Status Kehadiran Pejabat',
            'icon' => 'fa-id-badge',
            'desc' => 'Memperbarui status harian pimpinan & pejabat (Di Kantor / Dinas Luar / Cuti).'
        ]
    ];
}

// Ambil semua daftar admin
function get_all_admin_users() {
    $pdo = get_db_connection();
    if (!$pdo) {
        return [];
    }
    ensure_admin_user_table($pdo);

    try {
        $stmt = $pdo->query("SELECT `id`, `username`, `name`, `role`, `permissions`, `status`, `createdAt`, `updatedAt` FROM `Admin` ORDER BY CASE WHEN `role` = 'SUPER_ADMIN' THEN 1 ELSE 2 END, `id` ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}

// Ambil data 1 admin berdasarkan ID
function get_admin_user_by_id($id) {
    $pdo = get_db_connection();
    if (!$pdo) {
        return null;
    }
    ensure_admin_user_table($pdo);

    try {
        $stmt = $pdo->prepare("SELECT `id`, `username`, `name`, `role`, `permissions`, `status`, `createdAt`, `updatedAt` FROM `Admin` WHERE `id` = ? LIMIT 1");
        $stmt->execute([(int)$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

// Ambil data admin berdasarkan Username
function get_admin_user_by_username($username) {
    $pdo = get_db_connection();
    if (!$pdo) {
        return null;
    }
    ensure_admin_user_table($pdo);

    try {
        $stmt = $pdo->prepare("SELECT * FROM `Admin` WHERE `username` = ? LIMIT 1");
        $stmt->execute([trim($username)]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

// Tambah admin baru
function add_admin_user($username, $name, $password, $role = 'SUB_ADMIN', $permissions = [], $status = 'AKTIF') {
    $pdo = get_db_connection();
    if (!$pdo) {
        return ['success' => false, 'message' => 'Koneksi database tidak tersedia.'];
    }
    ensure_admin_user_table($pdo);

    $username = strtolower(trim($username));
    $name = trim($name);
    $password = trim($password);
    $status = strtoupper(trim($status)) === 'NONAKTIF' ? 'NONAKTIF' : 'AKTIF';
    $role = strtoupper(trim($role)) === 'SUPER_ADMIN' ? 'SUPER_ADMIN' : 'SUB_ADMIN';

    if (empty($username) || empty($password)) {
        return ['success' => false, 'message' => 'Username dan kata sandi wajib diisi.'];
    }

    if (!preg_match('/^[a-zA-Z0-9_\.\-]+$/', $username)) {
        return ['success' => false, 'message' => 'Username hanya boleh berisi huruf, angka, titik, strip, atau garis bawah.'];
    }

    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Kata sandi minimal 6 karakter.'];
    }

    if (empty($name)) {
        $name = ucfirst($username);
    }

    // Cek duplikasi username
    $existing = get_admin_user_by_username($username);
    if ($existing) {
        return ['success' => false, 'message' => 'Username "' . htmlspecialchars($username) . '" sudah digunakan. Silakan pilih username lain.'];
    }

    // Filter permissions agar hanya modul yang valid
    $validModules = array_keys(ppid_get_available_modules());
    $filteredPerms = [];
    if ($role === 'SUPER_ADMIN') {
        $filteredPerms = ['*'];
    } else {
        foreach ($permissions as $p) {
            if (in_array($p, $validModules)) {
                $filteredPerms[] = $p;
            }
        }
        if (empty($filteredPerms)) {
            return ['success' => false, 'message' => 'Pilih minimal 1 menu tugas yang boleh diakses oleh admin ini.'];
        }
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $jsonPerms = json_encode($filteredPerms);

    try {
        $stmt = $pdo->prepare("INSERT INTO `Admin` (`username`, `password`, `name`, `role`, `permissions`, `status`, `createdAt`, `updatedAt`) 
                               VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$username, $hash, $name, $role, $jsonPerms, $status]);
        return ['success' => true, 'message' => 'Admin baru <strong>' . htmlspecialchars($name) . '</strong> berhasil ditambahkan!'];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => 'Gagal menyimpan admin ke database: ' . $e->getMessage()];
    }
}

// Update data admin
function update_admin_user($id, $name, $permissions = [], $status = 'AKTIF', $newPassword = '') {
    $pdo = get_db_connection();
    if (!$pdo) {
        return ['success' => false, 'message' => 'Koneksi database tidak tersedia.'];
    }
    ensure_admin_user_table($pdo);

    $id = (int)$id;
    $existing = get_admin_user_by_id($id);
    if (!$existing) {
        return ['success' => false, 'message' => 'Pengguna tidak ditemukan.'];
    }

    $name = trim($name);
    if (empty($name)) {
        $name = $existing['username'];
    }

    $isSuper = ($existing['role'] === 'SUPER_ADMIN');
    $status = strtoupper(trim($status)) === 'NONAKTIF' ? 'NONAKTIF' : 'AKTIF';
    if ($isSuper) {
        $status = 'AKTIF'; // Super Admin tidak boleh dinonaktifkan
    }

    // Filter permissions
    $validModules = array_keys(ppid_get_available_modules());
    $filteredPerms = [];
    if ($isSuper) {
        $filteredPerms = ['*'];
    } else {
        foreach ($permissions as $p) {
            if (in_array($p, $validModules)) {
                $filteredPerms[] = $p;
            }
        }
        if (empty($filteredPerms)) {
            return ['success' => false, 'message' => 'Pilih minimal 1 menu tugas yang boleh diakses oleh sub-admin ini.'];
        }
    }

    $jsonPerms = json_encode($filteredPerms);

    try {
        if (!empty($newPassword)) {
            if (strlen(trim($newPassword)) < 6) {
                return ['success' => false, 'message' => 'Kata sandi baru minimal 6 karakter.'];
            }
            $hash = password_hash(trim($newPassword), PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE `Admin` SET `name` = ?, `permissions` = ?, `status` = ?, `password` = ?, `updatedAt` = NOW() WHERE `id` = ?");
            $stmt->execute([$name, $jsonPerms, $status, $hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE `Admin` SET `name` = ?, `permissions` = ?, `status` = ?, `updatedAt` = NOW() WHERE `id` = ?");
            $stmt->execute([$name, $jsonPerms, $status, $id]);
        }
        return ['success' => true, 'message' => 'Data admin <strong>' . htmlspecialchars($name) . '</strong> berhasil diperbarui!'];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => 'Gagal memperbarui admin: ' . $e->getMessage()];
    }
}

// Toggle status aktif / nonaktif
function toggle_admin_user_status($id) {
    $pdo = get_db_connection();
    if (!$pdo) {
        return ['success' => false, 'message' => 'Koneksi database tidak tersedia.'];
    }
    ensure_admin_user_table($pdo);

    $id = (int)$id;
    $existing = get_admin_user_by_id($id);
    if (!$existing) {
        return ['success' => false, 'message' => 'Pengguna tidak ditemukan.'];
    }

    if ($existing['role'] === 'SUPER_ADMIN') {
        return ['success' => false, 'message' => 'Administrator Utama tidak dapat dinonaktifkan.'];
    }

    $newStatus = ($existing['status'] === 'AKTIF') ? 'NONAKTIF' : 'AKTIF';
    try {
        $stmt = $pdo->prepare("UPDATE `Admin` SET `status` = ?, `updatedAt` = NOW() WHERE `id` = ?");
        $stmt->execute([$newStatus, $id]);
        $label = ($newStatus === 'AKTIF') ? 'diaktifkan kembali' : 'dinonaktifkan';
        return ['success' => true, 'message' => 'Akun <strong>' . htmlspecialchars($existing['username']) . '</strong> berhasil ' . $label . '.'];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => 'Gagal mengubah status: ' . $e->getMessage()];
    }
}

// Hapus sub-admin
function delete_admin_user($id) {
    $pdo = get_db_connection();
    if (!$pdo) {
        return ['success' => false, 'message' => 'Koneksi database tidak tersedia.'];
    }
    ensure_admin_user_table($pdo);

    $id = (int)$id;
    $existing = get_admin_user_by_id($id);
    if (!$existing) {
        return ['success' => false, 'message' => 'Pengguna tidak ditemukan.'];
    }

    if ($existing['role'] === 'SUPER_ADMIN') {
        return ['success' => false, 'message' => 'Administrator Utama tidak dapat dihapus demi keamanan sistem.'];
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM `Admin` WHERE `id` = ?");
        $stmt->execute([$id]);
        return ['success' => true, 'message' => 'Akun admin <strong>' . htmlspecialchars($existing['username']) . '</strong> berhasil dihapus.'];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => 'Gagal menghapus admin: ' . $e->getMessage()];
    }
}
