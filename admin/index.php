<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/user_helper.php';

$successMsg = null;
$errorMsg = null;

// Tangani aksi pembaruan status permohonan via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] === 'update_status') {
    if (!ppid_can_access('permohonan')) {
        $errorMsg = "Akses ditolak. Anda tidak memiliki izin untuk mengelola permohonan.";
    } else {
        $regNo = trim($_POST['regNo'] ?? '');
        $newStatus = trim($_POST['status'] ?? '');
        $statusNotes = trim($_POST['statusNotes'] ?? '');

        if (!empty($regNo) && !empty($newStatus)) {
            $updated = update_status_permohonan($regNo, $newStatus, $statusNotes);
            if ($updated) {
                $successMsg = "Status permohonan <strong>" . htmlspecialchars($regNo) . "</strong> berhasil diperbarui menjadi <strong>" . htmlspecialchars($newStatus) . "</strong>.";
            } else {
                $errorMsg = "Gagal memperbarui status permohonan.";
            }
        }
    }
}

// Tangani aksi hapus berita via POST fallback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] === 'delete_news') {
    if (!ppid_can_access('berita')) {
        $errorMsg = "Akses ditolak. Anda tidak memiliki izin untuk mengelola berita.";
    } else {
        $newsId = trim($_POST['news_id'] ?? '');
        if (!empty($newsId)) {
            hapus_berita_ppid($newsId);
            $successMsg = "Berita berhasil dihapus dari daftar tayang PPID.";
        }
    }
}

// Tangani aksi agenda, pejabat, dan manajemen pengguna via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
    if (in_array($_POST['action_type'], ['save_agenda', 'update_agenda', 'delete_agenda']) && !ppid_can_access('agenda')) {
        $errorMsg = "Akses ditolak. Anda tidak memiliki izin untuk mengelola agenda.";
    } elseif (in_array($_POST['action_type'], ['save_pejabat', 'update_pejabat_status', 'delete_pejabat']) && !ppid_can_access('pejabat')) {
        $errorMsg = "Akses ditolak. Anda tidak memiliki izin untuk mengelola status kehadiran pejabat.";
    } elseif ($_POST['action_type'] === 'save_agenda') {
        require_once __DIR__ . '/../config/agenda_helper.php';
        $judul = trim($_POST['judul'] ?? '');
        $tanggal = trim($_POST['tanggal'] ?? '');
        $jam_mulai = trim($_POST['jam_mulai'] ?? '');
        $jam_selesai = trim($_POST['jam_selesai'] ?? '');
        $pimpinan = trim($_POST['pimpinan'] ?? '');
        $lokasi = trim($_POST['lokasi'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        $status = trim($_POST['status'] ?? 'Terjadwal');

        if (!empty($judul) && !empty($tanggal)) {
            $ok = simpan_agenda_ppid([
                'judul' => $judul,
                'tanggal' => $tanggal,
                'jam_mulai' => $jam_mulai,
                'jam_selesai' => $jam_selesai,
                'pimpinan' => $pimpinan,
                'lokasi' => $lokasi,
                'keterangan' => $keterangan,
                'status' => $status
            ]);
            if ($ok) {
                $successMsg = "Agenda pimpinan <strong>" . htmlspecialchars($judul) . "</strong> berhasil ditambahkan!";
            } else {
                $errorMsg = "Gagal menyimpan agenda pimpinan.";
            }
        } else {
            $errorMsg = "Judul agenda dan tanggal wajib diisi.";
        }
    } elseif ($_POST['action_type'] === 'update_agenda') {
        require_once __DIR__ . '/../config/agenda_helper.php';
        $id = trim($_POST['agenda_id'] ?? '');
        $judul = trim($_POST['judul'] ?? '');
        $tanggal = trim($_POST['tanggal'] ?? '');
        $jam_mulai = trim($_POST['jam_mulai'] ?? '');
        $jam_selesai = trim($_POST['jam_selesai'] ?? '');
        $pimpinan = trim($_POST['pimpinan'] ?? '');
        $lokasi = trim($_POST['lokasi'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        $status = trim($_POST['status'] ?? 'Terjadwal');

        if (!empty($id) && !empty($judul) && !empty($tanggal)) {
            $ok = update_agenda_ppid($id, [
                'judul' => $judul,
                'tanggal' => $tanggal,
                'jam_mulai' => $jam_mulai,
                'jam_selesai' => $jam_selesai,
                'pimpinan' => $pimpinan,
                'lokasi' => $lokasi,
                'keterangan' => $keterangan,
                'status' => $status
            ]);
            if ($ok) {
                $successMsg = "Agenda pimpinan berhasil diperbarui!";
            } else {
                $errorMsg = "Gagal memperbarui agenda pimpinan.";
            }
        } else {
            $errorMsg = "Data agenda tidak lengkap.";
        }
    } elseif ($_POST['action_type'] === 'delete_agenda') {
        require_once __DIR__ . '/../config/agenda_helper.php';
        $id = trim($_POST['agenda_id'] ?? '');
        if (!empty($id)) {
            hapus_agenda_ppid($id);
            $successMsg = "Agenda pimpinan berhasil dihapus.";
        }
    } elseif ($_POST['action_type'] === 'save_pejabat' || $_POST['action_type'] === 'update_pejabat_status') {
        require_once __DIR__ . '/../config/pejabat_helper.php';
        $pId = trim($_POST['pejabat_id'] ?? '');
        $pNama = trim($_POST['nama'] ?? '');
        $pJabatan = trim($_POST['jabatan'] ?? '');
        $pStatus = trim($_POST['status'] ?? 'Di Kantor');
        $pKeterangan = trim($_POST['keterangan'] ?? '');
        $pFoto = trim($_POST['existing_foto'] ?? '');

        // Handle file upload foto jika ada
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../images/pejabat/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($ext, $allowedExt)) {
                $filename = 'pejabat_' . time() . '_' . rand(100, 999) . '.' . $ext;
                $dest = $uploadDir . $filename;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $dest)) {
                    // Hapus file foto lama jika ada perubahan dan file tersimpan di images/pejabat/
                    if (!empty($pFoto)) {
                        $oldPath = __DIR__ . '/../' . ltrim($pFoto, '/');
                        if (file_exists($oldPath) && strpos($pFoto, 'images/pejabat/') !== false) {
                            @unlink($oldPath);
                        }
                    }
                    $pFoto = 'images/pejabat/' . $filename;
                }
            }
        }

        if (!empty($pNama) && !empty($pJabatan)) {
            $ok = simpan_pejabat_ppid([
                'id' => $pId,
                'nama' => $pNama,
                'jabatan' => $pJabatan,
                'status' => $pStatus,
                'keterangan' => $pKeterangan,
                'foto' => $pFoto
            ]);
            if ($ok) {
                $successMsg = !empty($pId) ? "Data pejabat berhasil diperbarui!" : "Pejabat baru berhasil ditambahkan!";
            } else {
                $errorMsg = "Gagal menyimpan data pejabat.";
            }
        } elseif (!empty($pId)) {
            $ok = update_status_pejabat_single($pId, $pStatus, $pKeterangan);
            if ($ok) {
                $successMsg = "Status kehadiran pejabat berhasil diperbarui!";
            } else {
                $errorMsg = "Gagal memperbarui status pejabat.";
            }
        }
    } elseif ($_POST['action_type'] === 'delete_pejabat') {
        require_once __DIR__ . '/../config/pejabat_helper.php';
        $pId = trim($_POST['pejabat_id'] ?? '');
        if (!empty($pId)) {
            $ok = hapus_pejabat_ppid($pId);
            if ($ok) {
                $successMsg = "Data pejabat berhasil dihapus.";
            } else {
                $errorMsg = "Gagal menghapus data pejabat.";
            }
        }
    // Tangani aksi manajemen pengguna admin (Khusus Administrator Utama)
    } elseif (in_array($_POST['action_type'], ['add_user', 'update_user', 'toggle_user_status', 'delete_user'])) {
        if (!ppid_is_super_admin()) {
            $errorMsg = "Akses ditolak. Hanya Administrator Utama yang dapat mengelola akun pengguna.";
        } else {
            if ($_POST['action_type'] === 'add_user') {
                $uUsername = trim($_POST['username'] ?? '');
                $uName = trim($_POST['name'] ?? '');
                $uPassword = trim($_POST['password'] ?? '');
                $uRole = trim($_POST['role'] ?? 'SUB_ADMIN');
                $uPerms = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];
                $uStatus = trim($_POST['status'] ?? 'AKTIF');

                $res = add_admin_user($uUsername, $uName, $uPassword, $uRole, $uPerms, $uStatus);
                if ($res['success']) {
                    $successMsg = $res['message'];
                } else {
                    $errorMsg = $res['message'];
                }
            } elseif ($_POST['action_type'] === 'update_user') {
                $uId = (int)($_POST['user_id'] ?? 0);
                $uName = trim($_POST['name'] ?? '');
                $uPerms = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];
                $uStatus = trim($_POST['status'] ?? 'AKTIF');
                $uNewPass = trim($_POST['new_password'] ?? '');

                $res = update_admin_user($uId, $uName, $uPerms, $uStatus, $uNewPass);
                if ($res['success']) {
                    $successMsg = $res['message'];
                } else {
                    $errorMsg = $res['message'];
                }
            } elseif ($_POST['action_type'] === 'toggle_user_status') {
                $uId = (int)($_POST['user_id'] ?? 0);
                $res = toggle_admin_user_status($uId);
                if ($res['success']) {
                    $successMsg = $res['message'];
                } else {
                    $errorMsg = $res['message'];
                }
            } elseif ($_POST['action_type'] === 'delete_user') {
                $uId = (int)($_POST['user_id'] ?? 0);
                $res = delete_admin_user($uId);
                if ($res['success']) {
                    $successMsg = $res['message'];
                } else {
                    $errorMsg = $res['message'];
                }
            }
        }
    }
}

// Master daftar modul dan penugasan hak akses
$availableModules = ppid_get_available_modules();

// Filter dan pencarian data permohonan
$statusFilter = trim($_GET['status'] ?? '');
$searchQuery = trim($_GET['q'] ?? '');
$activeTab = trim($_GET['tab'] ?? 'permohonan');

// Proteksi & Otorisasi Tab Aktif: Cegah URL hacking tab tanpa izin
if ($activeTab === 'pengguna' && !ppid_is_super_admin()) {
    $activeTab = '';
}
if (!ppid_can_access($activeTab)) {
    // Cari tab pertama yang diizinkan untuk akun ini
    $firstAllowed = null;
    foreach (array_keys($availableModules) as $mKey) {
        if (ppid_can_access($mKey)) {
            $firstAllowed = $mKey;
            break;
        }
    }
    if ($firstAllowed) {
        $activeTab = $firstAllowed;
    } elseif (ppid_is_super_admin()) {
        $activeTab = 'pengguna';
    } else {
        $activeTab = 'no_access';
    }
}

// Ambil semua data permohonan
$allPermohonan = get_all_permohonan_admin('', '');
$filteredList = get_all_permohonan_admin($statusFilter, $searchQuery);

// Hitung statistik real-time permohonan
$countTotal = count($allPermohonan);
$countPending = 0;
$countProses = 0;
$countSelesai = 0;
$countDitolak = 0;

foreach ($allPermohonan as $p) {
    $st = strtoupper($p['status'] ?? 'PENDING');
    if ($st === 'PENDING') $countPending++;
    elseif ($st === 'PROSES') $countProses++;
    elseif ($st === 'SELESAI' || $st === 'SUDAH_RESPON') $countSelesai++;
    elseif ($st === 'DITOLAK' || $st === 'KEBERATAN') $countDitolak++;
}

// Ambil daftar berita kustom
$customNewsList = get_semua_berita_ppid();

// Ambil daftar infografis kustom
$infografisListAdmin = get_semua_infografis_ppid(false);

// Ambil data agenda pimpinan
require_once __DIR__ . '/../config/agenda_helper.php';
$agendaMonthFilter = trim($_GET['agenda_bulan'] ?? '');
$agendaYearFilter = trim($_GET['agenda_tahun'] ?? '');
$allAgendaAdmin = get_semua_agenda_ppid($agendaMonthFilter ?: null, $agendaYearFilter ?: null);

// Ambil data keberadaan pejabat hari ini
require_once __DIR__ . '/../config/pejabat_helper.php';
$dataPejabatAdmin = get_status_pejabat_hari_ini();
$listPejabatAdmin = $dataPejabatAdmin['pejabat'] ?? [];
$statsPejabatAdmin = get_ringkasan_kehadiran_pejabat($listPejabatAdmin);

// Ambil data pengguna admin jika Super Admin
$allUsersAdmin = [];
$countSuperAdmin = 0;
$countActiveSubAdmin = 0;
$countInactiveSubAdmin = 0;

if (ppid_is_super_admin()) {
    $allUsersAdmin = get_all_admin_users();
    foreach ($allUsersAdmin as $u) {
        if (($u['role'] ?? '') === 'SUPER_ADMIN') {
            $countSuperAdmin++;
        } elseif (($u['status'] ?? '') === 'AKTIF') {
            $countActiveSubAdmin++;
        } else {
            $countInactiveSubAdmin++;
        }
    }
}

$namaBulanIndo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

// Ambil data menu navigasi
require_once __DIR__ . '/../config/menu_helper.php';
$navMenusAdmin = get_ppid_navigation();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="../images/logo_kemenag.png" type="image/png">
<link rel="icon" href="../images/logo_kemenag.png" type="image/png">
<title>Dashboard Admin PPID - Kanwil Kemenag Kaltara</title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" type="text/css" href="../assets/css/font-awesome.min.css">
<link rel="stylesheet" type="text/css" href="../assets/css/theme.css">
<link rel="stylesheet" type="text/css" href="../assets/css/style.min.css">
<style>
  body {
    background-color: #f8fafc;
    color: #1e293b;
    font-family: 'Open Sans', sans-serif;
  }
  .admin-navbar {
    background: #ffffff;
    color: #1e293b;
    padding: 10px 0;
    border-bottom: 2px solid #006316;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
    position: sticky;
    top: 0;
    z-index: 1000;
  }
  .admin-navbar .brand-area {
    display: flex;
    align-items: center;
  }
  .admin-navbar .brand-area img {
    height: 42px;
    display: block;
  }
  .admin-user-menu {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
  }
  .user-badge {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .user-badge i {
    color: #006316;
    font-size: 14px;
  }
  
  /* Tabs Nav */
  .admin-tabs {
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    padding: 0;
    margin-bottom: 25px;
    overflow-x: auto;
    overflow-y: hidden;
  }
  .admin-tabs .nav-tabs {
    border-bottom: none;
    display: flex;
    flex-wrap: nowrap;
    white-space: nowrap;
  }
  .admin-tabs .nav-tabs > li {
    float: none;
    flex-shrink: 0;
  }
  .admin-tabs .nav-tabs > li > a {
    font-weight: 700 !important;
    font-size: 13px !important;
    color: #475569 !important;
    border: none !important;
    border-bottom: 3px solid transparent !important;
    padding: 13px 18px !important;
    border-radius: 0 !important;
    display: flex !important;
    align-items: center !important;
    gap: 7px !important;
    background: transparent !important;
    transition: all 0.2s ease !important;
    white-space: nowrap !important;
  }
  .admin-tabs .nav-tabs > li > a:hover,
  .admin-tabs .nav-tabs > li > a:focus {
    color: #006316 !important;
    background: #f1f5f9 !important;
    border: none !important;
    border-bottom: 3px solid #cbd5e1 !important;
  }
  .admin-tabs .nav-tabs > li.active > a,
  .admin-tabs .nav-tabs > li.active > a:focus,
  .admin-tabs .nav-tabs > li.active > a:hover {
    color: #006316 !important;
    border: none !important;
    border-bottom: 3px solid #006316 !important;
    background: transparent !important;
  }

  /* Stat Cards */
  .stat-card-row {
    margin-bottom: 25px;
  }
  .stat-box {
    background: #ffffff;
    border-radius: 10px;
    padding: 20px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: transform 0.2s;
  }
  .stat-box:hover {
    transform: translateY(-2px);
  }
  .stat-box .stat-num {
    font-size: 28px;
    font-weight: 800;
    line-height: 1;
    margin-bottom: 4px;
    font-family: 'Oswald', sans-serif;
  }
  .stat-box .stat-label {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.03em;
  }
  .stat-box .stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
  }
  .stat-box.box-total .stat-num { color: #0f172a; }
  .stat-box.box-total .stat-icon { background: #f1f5f9; color: #475569; }
  
  .stat-box.box-pending .stat-num { color: #d97706; }
  .stat-box.box-pending .stat-icon { background: #fef3c7; color: #b45309; }

  .stat-box.box-proses .stat-num { color: #2563eb; }
  .stat-box.box-proses .stat-icon { background: #dbeafe; color: #1d4ed8; }

  .stat-box.box-selesai .stat-num { color: #006316; }
  .stat-box.box-selesai .stat-icon { background: #dcfce7; color: #006316; }

  .stat-box.box-ditolak .stat-num { color: #dc2626; }
  .stat-box.box-ditolak .stat-icon { background: #fee2e2; color: #b91c1c; }

  /* Content Panel */
  .admin-panel {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
    padding: 25px 30px;
    margin-bottom: 35px;
  }
  .panel-header, .admin-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 18px;
    border-bottom: 1px solid #f1f5f9;
    margin-bottom: 20px;
  }
  .panel-header h3, .admin-panel-header h3 {
    font-size: 18px;
    font-weight: 800;
    color: #006316;
    margin: 0;
    font-family: 'Oswald', sans-serif;
    letter-spacing: 0.02em;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  /* Table */
  .table-custom {
    margin-bottom: 0;
    font-size: 13px;
  }
  .table-custom thead th {
    background: #f8fafc;
    color: #475569;
    font-weight: 700;
    border-bottom: 2px solid #e2e8f0;
    padding: 12px 14px;
  }
  .table-custom tbody td {
    padding: 12px 14px;
    vertical-align: middle;
  }

  .badge-status {
    padding: 4px 10px;
    border-radius: 14px;
    font-size: 11px;
    font-weight: 800;
    display: inline-block;
  }
  .badge-pending { background: #fef3c7; color: #b45309; }
  .badge-proses { background: #dbeafe; color: #1d4ed8; }
  .badge-selesai { background: #dcfce7; color: #006316; }
  .badge-ditolak { background: #fee2e2; color: #b91c1c; }

  .filter-btn-group .btn {
    font-size: 12px;
    font-weight: 600;
    border-radius: 20px;
    padding: 5px 14px;
    margin-right: 5px;
  }
  .filter-btn-group .btn.active {
    background: #006316;
    color: #ffffff;
    border-color: #006316;
  }

  /* Auto Scrape News Box */
  .scrape-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 16px 20px;
    margin-bottom: 25px;
  }
  .preview-news-card {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    overflow: hidden;
    padding: 20px;
    margin-top: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
  }
  .news-thumb-admin {
    width: 90px;
    height: 65px;
    object-fit: cover;
    border-radius: 6px;
  }

  /* Menu & Content Management Modern Styles */
  .menu-tree-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    margin-bottom: 16px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    overflow: hidden;
    transition: border-color 0.2s, box-shadow 0.2s;
  }
  .menu-tree-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
  }
  .menu-tree-header {
    background: #ffffff;
    padding: 12px 18px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    width: 100%;
    transition: background-color 0.15s ease, border-color 0.15s ease;
  }
  .menu-tree-header.is-clickable {
    cursor: pointer;
    user-select: none;
  }
  .menu-tree-header.is-clickable:hover {
    background-color: #f8fafc;
  }
  .menu-tree-card.has-accordion:not(.is-expanded) .menu-tree-header {
    border-bottom-color: transparent;
  }
  .menu-tree-card.is-expanded .menu-tree-header {
    background-color: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
  }
  .accordion-chevron {
    display: inline-block;
    font-size: 11px;
    color: #94a3b8;
    transition: transform 0.2s ease, color 0.2s ease;
    margin-right: 2px;
  }
  .menu-tree-card.is-expanded .accordion-chevron {
    transform: rotate(90deg);
    color: #006316;
  }
  .menu-tree-info {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: nowrap;
    min-width: 0;
  }
  .badge-menu-order {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 28px;
    height: 24px;
    padding: 0 6px;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.2px;
    flex-shrink: 0;
  }
  .menu-tree-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    letter-spacing: -0.2px;
    white-space: nowrap;
  }
  .menu-tree-meta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    flex-shrink: 0;
  }
  .badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 9999px;
    line-height: 1.3;
  }
  .badge-pill-dropdown {
    background: #eff6ff;
    color: #1e40af;
    border: 1px solid #bfdbfe;
  }
  .badge-pill-page {
    background: #f0fdf4;
    color: #166534;
    border: 1px solid #bbf7d0;
  }
  .badge-pill-link {
    background: #f8fafc;
    color: #475569;
    border: 1px solid #e2e8f0;
  }
  .badge-pill-active {
    background: #f0fdf4;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }
  .badge-pill-active::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #22c55e;
    display: inline-block;
  }
  .badge-pill-hidden {
    background: #fefce8;
    color: #854d0e;
    border: 1px solid #fef08a;
  }
  .badge-pill-hidden::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #eab308;
    display: inline-block;
  }
  .badge-pill-pending {
    background: #fefce8;
    color: #854d0e;
    border: 1px solid #fef08a;
  }
  .badge-pill-pending::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #eab308;
    display: inline-block;
  }
  .badge-pill-proses {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
  }
  .badge-pill-proses::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #3b82f6;
    display: inline-block;
  }
  .badge-pill-selesai {
    background: #f0fdf4;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }
  .badge-pill-selesai::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #22c55e;
    display: inline-block;
  }
  .badge-pill-ditolak {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
  }
  .badge-pill-ditolak::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #ef4444;
    display: inline-block;
  }

  /* Filter Pills & Modern Inputs */
  .filter-btn-group {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
  }
  .btn-filter-pill {
    height: 32px;
    padding: 0 13px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 20px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none !important;
    background: #ffffff;
    color: #475569;
    border: 1px solid #e2e8f0;
    transition: all 0.15s ease;
  }
  .btn-filter-pill:hover {
    background: #f8fafc;
    color: #0f172a;
    border-color: #cbd5e1;
  }
  .btn-filter-pill.active {
    background: #006316;
    color: #ffffff;
    border-color: #006316;
    box-shadow: 0 1px 3px rgba(0, 99, 22, 0.2);
  }
  .search-input-modern {
    height: 32px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    font-size: 12px;
    padding: 0 12px;
  }
  .search-input-modern:focus {
    border-color: #006316;
    box-shadow: 0 0 0 2px rgba(0, 99, 22, 0.1);
  }

  /* Action Buttons Toolbar */
  .menu-tree-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
    margin-left: auto;
    white-space: nowrap;
  }
  .btn-modern-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 31px;
    padding: 0 12px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 6px;
    border: 1px solid transparent;
    cursor: pointer;
    text-decoration: none !important;
    transition: all 0.15s ease;
    white-space: nowrap;
    outline: none !important;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
  }
  .btn-modern-action:active {
    transform: scale(0.97);
  }
  .btn-modern-accent {
    background: #006316;
    color: #ffffff !important;
    border-color: #006316;
  }
  .btn-modern-accent:hover {
    background: #004d11;
    border-color: #004d11;
    color: #ffffff !important;
  }
  .btn-modern-ghost {
    background: #ffffff;
    color: #334155 !important;
    border-color: #cbd5e1;
  }
  .btn-modern-ghost:hover {
    background: #f8fafc;
    color: #0f172a !important;
    border-color: #94a3b8;
  }
  .btn-modern-danger {
    background: #ffffff;
    color: #dc2626 !important;
    border-color: #fecaca;
  }
  .btn-modern-danger:hover {
    background: #fef2f2;
    color: #b91c1c !important;
    border-color: #f87171;
  }

  /* Submenu Table Styling */
  .menu-table-modern {
    margin-bottom: 0;
    font-size: 12px;
    border: none !important;
  }
  .menu-table-modern thead th {
    background: #f8fafc !important;
    color: #475569 !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 10px 14px !important;
    border-top: none !important;
    border-bottom: 1px solid #e2e8f0 !important;
  }
  .menu-table-modern tbody td {
    padding: 10px 14px !important;
    vertical-align: middle !important;
    border-top: 1px solid #f1f5f9 !important;
    color: #334155;
  }
  .menu-table-modern tbody tr:hover td {
    background-color: #f8fafc !important;
  }
  .btn-modern-sm {
    height: 26px;
    padding: 0 8px;
    font-size: 11px;
    gap: 4px;
    border-radius: 5px;
  }
  .menu-tree-body {
    padding: 0;
  }
  .editor-toolbar {
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-bottom: none;
    border-radius: 6px 6px 0 0;
    padding: 8px 10px;
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
  }
  .editor-toolbar .btn-tool {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 9px;
    border-radius: 4px;
    transition: all 0.15s;
    cursor: pointer;
  }
  .editor-toolbar .btn-tool:hover {
    background: #006316;
    color: #ffffff;
    border-color: #006316;
  }
  .editor-textarea {
    border-radius: 0 0 6px 6px !important;
    border: 1px solid #cbd5e1 !important;
    font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
    font-size: 13px;
    line-height: 1.6;
    padding: 12px;
    height: 380px;
    resize: vertical;
  }
  .editor-preview-box {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #ffffff;
    padding: 15px 20px;
    height: 422px;
    overflow-y: auto;
    font-size: 13px;
    line-height: 1.7;
  }

  @media print {
    .admin-navbar, .admin-tabs, .btn-no-print, .action-col, .search-bar-row, .modal {
      display: none !important;
    }
    .admin-panel {
      box-shadow: none !important;
      border: none !important;
      padding: 0 !important;
    }
  }
</style>
</head>
<body>

<!-- Navbar Admin -->
<header class="admin-navbar">
  <div class="container-fluid" style="padding: 0 30px;">
    <div class="row" style="display: flex; align-items: center;">
      <div class="col-xs-6">
        <div class="brand-area">
          <img src="../images/logo1.png" alt="PPID Kemenag Kaltara">
        </div>
      </div>
      <div class="col-xs-6">
        <div class="admin-user-menu">
          <div class="user-badge" style="display: inline-flex; align-items: center; gap: 8px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 24px; padding: 4px 12px 4px 6px; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
            <span style="width: 28px; height: 28px; border-radius: 50%; background: #ecfdf5; color: #006316; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; border: 1px solid #bbf7d0;">
              <i class="fa fa-user"></i>
            </span>
            <span style="font-weight: 700; color: #0f172a; font-size: 13px; letter-spacing: -0.2px;">
              <?php echo htmlspecialchars($_SESSION['ppid_admin_name'] ?? $_SESSION['ppid_admin']); ?>
            </span>
            <span class="badge-pill" style="font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; padding: 2px 8px; border-radius: 12px; <?php echo ppid_is_super_admin() ? 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;' : 'background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;'; ?>">
              <i class="fa <?php echo ppid_is_super_admin() ? 'fa-shield' : 'fa-user-tag'; ?>" style="font-size: 9px; margin-right: 2px;"></i>
              <?php echo ppid_is_super_admin() ? 'Super Admin' : 'Petugas PPID'; ?>
            </span>
          </div>
          <a href="auth.php?action=logout" class="btn btn-danger btn-sm" style="font-weight: 600; border-radius: 20px; padding: 6px 14px;" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
            <i class="fa fa-sign-out"></i> Keluar
          </a>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- Tabs Navigasi Menu Dashboard -->
<div class="admin-tabs">
  <div class="container-fluid" style="padding: 0 30px;">
    <ul class="nav nav-tabs">
      <?php if (ppid_can_access('permohonan')): ?>
        <li class="<?php echo ($activeTab === 'permohonan' ? 'active' : ''); ?>">
          <a href="index.php?tab=permohonan">
            <i class="fa fa-inbox"></i> Permohonan
            <?php if ($countPending > 0): ?>
              <span class="badge" style="background: #d97706;"><?php echo $countPending; ?></span>
            <?php endif; ?>
          </a>
        </li>
      <?php endif; ?>

      <?php if (ppid_can_access('berita')): ?>
        <li class="<?php echo ($activeTab === 'berita' ? 'active' : ''); ?>">
          <a href="index.php?tab=berita">
            <i class="fa fa-newspaper-o"></i> Berita
          </a>
        </li>
      <?php endif; ?>

      <?php if (ppid_can_access('menu')): ?>
        <li class="<?php echo ($activeTab === 'menu' ? 'active' : ''); ?>">
          <a href="index.php?tab=menu">
            <i class="fa fa-sitemap"></i> Menu & Konten
          </a>
        </li>
      <?php endif; ?>

      <?php if (ppid_can_access('infografis')): ?>
        <li class="<?php echo ($activeTab === 'infografis' ? 'active' : ''); ?>">
          <a href="index.php?tab=infografis">
            <i class="fa fa-picture-o"></i> Infografis
          </a>
        </li>
      <?php endif; ?>

      <?php if (ppid_can_access('agenda')): ?>
        <li class="<?php echo ($activeTab === 'agenda' ? 'active' : ''); ?>">
          <a href="index.php?tab=agenda">
            <i class="fa fa-calendar"></i> Agenda Pimpinan
          </a>
        </li>
      <?php endif; ?>

      <?php if (ppid_can_access('pejabat')): ?>
        <li class="<?php echo ($activeTab === 'pejabat' ? 'active' : ''); ?>">
          <a href="index.php?tab=pejabat">
            <i class="fa fa-id-badge"></i> Status Pejabat
          </a>
        </li>
      <?php endif; ?>

      <?php if (ppid_is_super_admin()): ?>
        <li class="<?php echo ($activeTab === 'pengguna' ? 'active' : ''); ?>">
          <a href="index.php?tab=pengguna">
            <i class="fa fa-users"></i> Pengguna
          </a>
        </li>
      <?php endif; ?>
    </ul>
  </div>
</div>

<main class="container-fluid" style="padding: 0 30px;">

  <?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible" style="border-radius: 8px;">
      <button type="button" class="close" data-dismiss="alert">&times;</button>
      <i class="fa fa-check-circle"></i> <?php echo $successMsg; ?>
    </div>
  <?php endif; ?>

  <?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible" style="border-radius: 8px;">
      <button type="button" class="close" data-dismiss="alert">&times;</button>
      <i class="fa fa-exclamation-circle"></i> <?php echo $errorMsg; ?>
    </div>
  <?php endif; ?>

  <?php if ($activeTab === 'permohonan'): ?>
    <!-- TAB 1: MANAJEMEN PERMOHONAN INFORMASI -->

    <!-- Baris Kartu Statistik -->
    <div class="row stat-card-row">
      <div class="col-md-3 col-sm-6" style="margin-bottom: 15px;">
        <div class="stat-box box-total">
          <div>
            <div class="stat-num"><?php echo $countTotal; ?></div>
            <div class="stat-label">Total Permohonan</div>
          </div>
          <div class="stat-icon"><i class="fa fa-folder-open-o"></i></div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6" style="margin-bottom: 15px;">
        <div class="stat-box box-pending">
          <div>
            <div class="stat-num"><?php echo $countPending; ?></div>
            <div class="stat-label">Menunggu Verifikasi</div>
          </div>
          <div class="stat-icon"><i class="fa fa-clock-o"></i></div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6" style="margin-bottom: 15px;">
        <div class="stat-box box-proses">
          <div>
            <div class="stat-num"><?php echo $countProses; ?></div>
            <div class="stat-label">Proses</div>
          </div>
          <div class="stat-icon"><i class="fa fa-hourglass-half"></i></div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6" style="margin-bottom: 15px;">
        <div class="stat-box box-selesai">
          <div>
            <div class="stat-num"><?php echo $countSelesai; ?></div>
            <div class="stat-label">Selesai</div>
          </div>
          <div class="stat-icon"><i class="fa fa-check-circle-o"></i></div>
        </div>
      </div>
    </div>

    <!-- Panel Tabel Permohonan -->
    <div class="admin-panel">
      <div class="panel-header">
        <div>
          <h3>Daftar Permohonan Informasi</h3>
        </div>

        <div class="btn-no-print" style="display: flex; gap: 8px; flex-wrap: wrap;">
          <button onclick="window.print()" class="btn-modern-action btn-modern-ghost" style="height: 34px; padding: 0 14px; font-size: 13px;">
            <i class="fa fa-print"></i> Cetak Rekap
          </button>
          <a href="../ajukan.php" target="_blank" class="btn-modern-action btn-modern-accent" style="height: 34px; padding: 0 14px; font-size: 13px;">
            <i class="fa fa-plus-circle"></i> Tambah Permohonan
          </a>
        </div>
      </div>

      <!-- Info Alert Banner -->
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 18px; margin-bottom: 20px; font-size: 13px; color: #475569; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 8px;">
          <i class="fa fa-info-circle" style="color: #006316; font-size: 16px;"></i>
          <span>Kelola dan verifikasi status permohonan informasi publik secara cepat, tertib, dan transparan.</span>
        </div>
        <span class="badge-pill" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 12px; font-weight: 700; padding: 4px 12px;">
          <?php echo count($filteredList); ?> Permohonan Ditampilkan
        </span>
      </div>

      <!-- Filter & Search Bar -->
      <div class="search-bar-row btn-no-print" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div class="filter-btn-group">
          <span style="font-size: 12px; font-weight: 700; color: #64748b; margin-right: 4px;">Status:</span>
          <a href="index.php?tab=permohonan" class="btn-filter-pill <?php echo ($statusFilter === '' ? 'active' : ''); ?>">Semua</a>
          <a href="index.php?tab=permohonan&status=PENDING" class="btn-filter-pill <?php echo ($statusFilter === 'PENDING' ? 'active' : ''); ?>">Pending (<?php echo $countPending; ?>)</a>
          <a href="index.php?tab=permohonan&status=PROSES" class="btn-filter-pill <?php echo ($statusFilter === 'PROSES' ? 'active' : ''); ?>">Proses (<?php echo $countProses; ?>)</a>
          <a href="index.php?tab=permohonan&status=SELESAI" class="btn-filter-pill <?php echo ($statusFilter === 'SELESAI' ? 'active' : ''); ?>">Selesai (<?php echo $countSelesai; ?>)</a>
          <a href="index.php?tab=permohonan&status=DITOLAK" class="btn-filter-pill <?php echo ($statusFilter === 'DITOLAK' ? 'active' : ''); ?>">Ditolak (<?php echo $countDitolak; ?>)</a>
        </div>
        <div>
          <form action="index.php" method="GET" style="display: flex; gap: 6px; align-items: center;">
            <input type="hidden" name="tab" value="permohonan">
            <?php if (!empty($statusFilter)): ?>
              <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>">
            <?php endif; ?>
            <input type="text" name="q" class="form-control search-input-modern" placeholder="Cari no. registrasi, nama, NIK..." value="<?php echo htmlspecialchars($searchQuery); ?>" style="width: 250px;">
            <button type="submit" class="btn-modern-action btn-modern-ghost" style="height: 32px; padding: 0 12px;">
              <i class="fa fa-search"></i> Cari
            </button>
            <?php if (!empty($searchQuery)): ?>
              <a href="index.php?tab=permohonan" class="btn-modern-action btn-modern-ghost" style="height: 32px; padding: 0 10px;" title="Reset">&times;</a>
            <?php endif; ?>
          </form>
        </div>
      </div>

      <!-- Tabel Data Permohonan -->
      <?php if (empty($filteredList)): ?>
        <div class="menu-tree-card" style="padding: 24px; text-align: center; color: #64748b; font-size: 13px; margin-bottom: 0;">
          <i class="fa fa-info-circle" style="color: #94a3b8; font-size: 18px; margin-bottom: 6px; display: block;"></i>
          Tidak ada data permohonan yang sesuai dengan filter atau pencarian.
        </div>
      <?php else: ?>
        <div class="menu-tree-card" style="margin-bottom: 0;">
          <div class="table-responsive" style="border: none; margin-bottom: 0;">
            <table class="table table-hover menu-table-modern">
              <thead>
                <tr>
                  <th style="width: 55px; text-align: center;">No</th>
                  <th style="width: 175px;">No. Registrasi & Tanggal</th>
                  <th style="width: 220px;">Identitas Pemohon</th>
                  <th>Rincian Kebutuhan Informasi</th>
                  <th style="width: 120px; text-align: center;">Status</th>
                  <th style="width: 190px;">Catatan Petugas</th>
                  <th style="width: 130px; text-align: center;" class="action-col">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php $no = 1; foreach ($filteredList as $item): ?>
                  <?php
                    $st = strtoupper($item['status'] ?? 'PENDING');
                    $pillClass = 'badge-pill-pending';
                    if ($st === 'PROSES') $pillClass = 'badge-pill-proses';
                    elseif ($st === 'SELESAI' || $st === 'SUDAH_RESPON') $pillClass = 'badge-pill-selesai';
                    elseif ($st === 'DITOLAK' || $st === 'KEBERATAN') $pillClass = 'badge-pill-ditolak';

                    // Format nomor WA untuk link chat
                    $cleanPhone = preg_replace('/[^0-9]/', '', $item['phone'] ?? '');
                    if (str_starts_with($cleanPhone, '0')) {
                        $cleanPhone = '62' . substr($cleanPhone, 1);
                    }
                  ?>
                  <tr>
                    <td style="text-align: center;">
                      <span class="badge-menu-order">#<?php echo $no++; ?></span>
                    </td>
                    <td>
                      <strong style="color: #006316; font-size: 13px; font-family: monospace; letter-spacing: 0.3px;"><?php echo htmlspecialchars($item['regNo']); ?></strong><br/>
                      <small style="color: #64748b; font-size: 11px;"><i class="fa fa-calendar"></i> <?php echo htmlspecialchars($item['createdAt'] ?? date('d-m-Y')); ?></small>
                    </td>
                    <td>
                      <span style="font-weight: 700; color: #0f172a; font-size: 13px;"><?php echo htmlspecialchars($item['name']); ?></span><br/>
                      <small style="color: #64748b; font-size: 11px;">NIK: <?php echo htmlspecialchars($item['nik'] ?? '-'); ?></small><br/>
                      <?php if (!empty($cleanPhone)): ?>
                        <a href="https://wa.me/<?php echo $cleanPhone; ?>?text=Halo%20Bpk/Ibu%20<?php echo urlencode($item['name']); ?>,%20kami%20dari%20PPID%20Kanwil%20Kemenag%20Kaltara%20terkait%20permohonan%20<?php echo urlencode($item['regNo']); ?>" target="_blank" class="btn-modern-action btn-modern-sm btn-modern-accent" style="margin-top: 5px; height: 24px; padding: 0 8px; font-size: 11px;">
                          <i class="fa fa-whatsapp"></i> <?php echo htmlspecialchars($item['phone']); ?>
                        </a>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div style="font-size: 12px; color: #334155; line-height: 1.5; margin-bottom: 3px;">
                        <?php echo htmlspecialchars(substr($item['info'], 0, 110)) . (strlen($item['info']) > 110 ? '...' : ''); ?>
                      </div>
                      <?php if (!empty($item['purpose'])): ?>
                        <small style="color: #64748b; font-size: 11px; display: block;">
                          <strong>Tujuan:</strong> <?php echo htmlspecialchars(substr($item['purpose'], 0, 80)) . (strlen($item['purpose']) > 80 ? '...' : ''); ?>
                        </small>
                      <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                      <span class="badge-pill <?php echo $pillClass; ?>">
                        <?php echo htmlspecialchars($st); ?>
                      </span>
                    </td>
                    <td>
                      <small style="color: #475569; font-size: 11px; line-height: 1.5; display: block;">
                        <?php echo nl2br(htmlspecialchars($item['statusNotes'] ?? '-')); ?>
                      </small>
                    </td>
                    <td style="text-align: center; white-space: nowrap;" class="action-col">
                      <div style="display: inline-flex; gap: 4px;">
                        <button type="button" class="btn-modern-action btn-modern-sm btn-modern-accent" title="Kelola & Tanggapi Permohonan" onclick='openUpdateModal(<?php echo json_encode($item); ?>)'>
                          <i class="fa fa-pencil-square-o"></i> <span>Kelola</span>
                        </button>
                        <a href="../lacak.php?regNo=<?php echo urlencode($item['regNo']); ?>" target="_blank" class="btn-modern-action btn-modern-sm btn-modern-ghost" title="Lihat Status Pelacakan">
                          <i class="fa fa-eye"></i>
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>

  <?php elseif ($activeTab === 'berita'): ?>
    <!-- TAB 2: KELOLA BERITA DARI LINK KEMENAG KALTARA -->
    <div class="admin-panel">
      <div class="panel-header">
        <div>
          <h3>Kelola Berita & Informasi Digital</h3>
        </div>
        <div>
          <a href="../index.php" target="_blank" class="btn-modern-action btn-modern-ghost" style="height: 34px; padding: 0 14px; font-size: 13px;">
            <i class="fa fa-external-link"></i> Pratinjau Website
          </a>
        </div>
      </div>

      <!-- Info Alert Banner -->
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 18px; margin-bottom: 20px; font-size: 13px; color: #475569; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 8px;">
          <i class="fa fa-info-circle" style="color: #006316; font-size: 16px;"></i>
          <span>Tempel tautan artikel dari portal resmi Kemenag Kaltara untuk mengimpor dan mempublikasikannya langsung ke slider beranda PPID.</span>
        </div>
        <span class="badge-pill" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 12px; font-weight: 700; padding: 4px 12px;">
          <?php echo count($customNewsList); ?> Berita Ditayangkan
        </span>
      </div>

      <!-- Kotak Input Link Scraper -->
      <div class="menu-tree-card" style="padding: 18px 20px; margin-bottom: 25px;">
        <label for="kemenag_url" style="font-weight: 700; color: #0f172a; font-size: 13px; margin-bottom: 8px; display: block;">
          Tautkan URL Berita Kemenag:
        </label>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
          <input type="url" id="kemenag_url" class="form-control" style="flex: 1; height: 38px; border-radius: 6px; font-size: 13px; border: 1px solid #cbd5e1;" placeholder="https://kaltara.kemenag.go.id/news-...">
          <button type="button" id="btn-fetch-news" class="btn-modern-action btn-modern-accent" style="height: 38px; padding: 0 20px; font-size: 13px;" onclick="fetchNewsFromUrl()">
            <i class="fa fa-download" id="fetch-icon"></i> <span>Tarik Berita</span>
          </button>
        </div>
      </div>

      <!-- Kotak Live Preview Berita yang Ditarik -->
      <div id="preview-container" style="display: none; margin-bottom: 25px;">
        <div class="menu-tree-card" style="padding: 20px;">
          <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; margin-bottom: 15px;">
            <span style="font-size: 15px; font-weight: 700; color: #0f172a;">Pratinjau & Penyesuaian Berita</span>
            <span class="badge-pill badge-pill-dropdown"><i class="fa fa-eye"></i> Draf Impor</span>
          </div>

          <div class="row">
            <div class="col-md-4">
              <label style="font-size: 12px; font-weight: 700; color: #475569; display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <span>Foto Berita:</span>
                <span id="pos-display-badge" class="badge-pill badge-pill-active" style="font-size: 11px;">Posisi: 50%</span>
              </label>

              <!-- Wadah Frame Gambar Interaktif -->
              <div id="img-frame-box" style="border-radius: 8px; overflow: hidden; border: 1px solid #cbd5e1; height: 210px; background: #0f172a; position: relative; cursor: ns-resize;" title="Geser ke atas/bawah untuk menyesuaikan posisi">
                <img id="preview-img-display" src="" alt="Thumbnail Berita" style="width: 100%; height: 100%; object-fit: cover; object-position: center 50%; display: block; user-select: none; pointer-events: none;">
              </div>

              <!-- Kontrol Slider Geser Vertikal -->
              <div style="margin-top: 10px; background: #f8fafc; padding: 10px 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; font-size: 11px; font-weight: 700; color: #64748b; margin-bottom: 4px;">
                  <span>Atas (0%)</span>
                  <span>Tengah (50%)</span>
                  <span>Bawah (100%)</span>
                </div>
                <input type="range" id="img-pos-slider" min="0" max="100" value="50" style="width: 100%; cursor: pointer;" oninput="applyImagePosition(this.value)">

                <!-- Tombol Preset Cepat -->
                <div style="display: flex; gap: 4px; margin-top: 8px;">
                  <button type="button" class="btn-modern-action btn-modern-sm btn-modern-ghost" style="flex: 1;" onclick="applyImagePosition(0)">
                    Atas
                  </button>
                  <button type="button" class="btn-modern-action btn-modern-sm btn-modern-ghost" style="flex: 1;" onclick="applyImagePosition(50)">
                    Tengah
                  </button>
                  <button type="button" class="btn-modern-action btn-modern-sm btn-modern-ghost" style="flex: 1;" onclick="applyImagePosition(85)">
                    Bawah
                  </button>
                </div>

                <!-- Pilihan Mode Fit -->
                <div style="display: flex; gap: 4px; margin-top: 8px;">
                  <button type="button" id="btn-fit-cover" class="btn-modern-action btn-modern-sm btn-modern-accent" style="flex: 1;" onclick="applyImageFit('cover')">
                    Cover (Penuh)
                  </button>
                  <button type="button" id="btn-fit-contain" class="btn-modern-action btn-modern-sm btn-modern-ghost" style="flex: 1;" onclick="applyImageFit('contain')">
                    Contain (Utuh)
                  </button>
                </div>
              </div>

              <input type="text" id="edit-img-url" class="form-control search-input-modern" style="margin-top: 8px; font-size: 11px;" placeholder="URL Gambar" readonly>
            </div>

            <div class="col-md-8">
              <div class="form-group">
                <label style="font-size: 12px; font-weight: 700; color: #475569;">Judul Berita:</label>
                <input type="text" id="edit-title" class="form-control" style="font-weight: 700; font-size: 14px; color: #006316; border-radius: 6px; border: 1px solid #cbd5e1;">
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label style="font-size: 12px; font-weight: 700; color: #475569;">Tanggal Publikasi:</label>
                    <input type="text" id="edit-date" class="form-control" style="border-radius: 6px; border: 1px solid #cbd5e1;">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label style="font-size: 12px; font-weight: 700; color: #475569;">URL Sumber:</label>
                    <input type="text" id="edit-link" class="form-control" style="border-radius: 6px; border: 1px solid #cbd5e1;" readonly>
                  </div>
                </div>
              </div>

              <div class="form-group">
                <label style="font-size: 12px; font-weight: 700; color: #475569;">Ringkasan:</label>
                <textarea id="edit-preview" class="form-control" rows="3" style="border-radius: 6px; border: 1px solid #cbd5e1;"></textarea>
              </div>

              <div style="text-align: right; margin-top: 15px; display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" class="btn-modern-action btn-modern-ghost" onclick="document.getElementById('preview-container').style.display='none';">Batal</button>
                <button type="button" class="btn-modern-action btn-modern-accent" onclick="saveScrapedNews()">
                  <i class="fa fa-check"></i> <span>Simpan Berita</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Daftar Berita Ditayangkan -->
      <div class="menu-tree-card" style="margin-bottom: 0;">
        <div class="menu-tree-header">
          <div class="menu-tree-info">
            <span class="menu-tree-title">Daftar Berita Ditayangkan</span>
            <span class="badge-pill badge-pill-active">Aktif di Beranda</span>
          </div>
          <div class="menu-tree-actions">
            <span class="badge-pill" style="background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; font-weight: 700;">
              Total <?php echo count($customNewsList); ?> Berita
            </span>
          </div>
        </div>

        <?php if (empty($customNewsList)): ?>
          <div style="padding: 24px; font-size: 13px; color: #64748b; background: #fafbfc; text-align: center;">
            <i class="fa fa-info-circle" style="color: #94a3b8; font-size: 18px; margin-bottom: 6px; display: block;"></i>
            Belum ada berita yang ditambahkan. Gunakan formulir tautan di atas untuk mengimpor berita.
          </div>
        <?php else: ?>
          <div class="table-responsive" style="border: none; margin-bottom: 0;">
            <table class="table table-hover menu-table-modern">
              <thead>
                <tr>
                  <th style="width: 55px; text-align: center;">No</th>
                  <th style="width: 110px;">Foto</th>
                  <th>Judul Berita & Ringkasan</th>
                  <th style="width: 140px;">Tanggal</th>
                  <th style="width: 130px; text-align: center;">Tautan Sumber</th>
                  <th style="width: 100px; text-align: center;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php $nNews = 1; foreach ($customNewsList as $cNews): ?>
                  <tr>
                    <td style="text-align: center;">
                      <span class="badge-menu-order">#<?php echo $nNews++; ?></span>
                    </td>
                    <td>
                      <img src="<?php echo htmlspecialchars($cNews['img']); ?>" alt="Thumb" style="width: 90px; height: 60px; object-fit: <?php echo htmlspecialchars($cNews['img_fit'] ?? 'cover'); ?>; object-position: <?php echo htmlspecialchars($cNews['img_position'] ?? 'center 50%'); ?>; border-radius: 6px; border: 1px solid #e2e8f0; display: block;">
                    </td>
                    <td>
                      <strong style="color: #0f172a; font-size: 13px; display: block; margin-bottom: 3px;"><?php echo htmlspecialchars($cNews['title']); ?></strong>
                      <small style="color: #64748b; font-size: 11px; line-height: 1.4; display: block;"><?php echo htmlspecialchars(substr($cNews['preview'] ?? '', 0, 110)) . '...'; ?></small>
                    </td>
                    <td>
                      <span style="color: #475569; font-size: 11px; display: inline-flex; align-items: center; gap: 4px;">
                        <i class="fa fa-calendar" style="color: #94a3b8;"></i> <?php echo htmlspecialchars($cNews['published_at']); ?>
                      </span>
                    </td>
                    <td style="text-align: center;">
                      <a href="<?php echo htmlspecialchars($cNews['link']); ?>" target="_blank" class="btn-modern-action btn-modern-sm btn-modern-ghost" title="Buka Artikel Sumber">
                        <i class="fa fa-external-link"></i> <span>Sumber</span>
                      </a>
                    </td>
                    <td style="text-align: center;">
                      <form action="index.php?tab=berita" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus berita ini dari tayangan PPID?');" style="margin: 0;">
                        <input type="hidden" name="action_type" value="delete_news">
                        <input type="hidden" name="news_id" value="<?php echo htmlspecialchars($cNews['id'] ?? ''); ?>">
                        <button type="submit" class="btn-modern-action btn-modern-sm btn-modern-danger" title="Hapus Berita">
                          <i class="fa fa-trash-o"></i> <span>Hapus</span>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php elseif ($activeTab === 'menu'): ?>
    <!-- TAB 3: MANAJEMEN MENU & KONTEN HALAMAN -->
    <div class="admin-panel">
      <div class="panel-header">
        <div>
          <h3>Manajemen Menu & Konten Halaman</h3>
        </div>
        <div style="display: flex; gap: 8px;">
          <button type="button" class="btn-modern-action btn-modern-accent" style="height: 34px; padding: 0 14px; font-size: 13px;" onclick="openAddMenuModal()">
            <i class="fa fa-plus-circle"></i> Tambah Menu Utama
          </button>
          <button type="button" class="btn-modern-action btn-modern-ghost" id="btn-toggle-all-menus" style="height: 34px; padding: 0 14px; font-size: 13px;" onclick="toggleAllAccordions()">
            <i class="fa fa-expand" id="icon-toggle-all"></i> <span id="text-toggle-all">Buka Semua</span>
          </button>
          <a href="../index.php" target="_blank" class="btn-modern-action btn-modern-ghost" style="height: 34px; padding: 0 14px; font-size: 13px;">
            <i class="fa fa-external-link"></i> Pratinjau Website
          </a>
        </div>
      </div>

      <!-- Info alert -->
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 18px; margin-bottom: 20px; font-size: 13px; color: #475569; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 8px;">
          <i class="fa fa-info-circle" style="color: #006316; font-size: 16px;"></i>
          <span>Menu <strong>Beranda</strong> berposisi tetap di awal navigasi. Anda dapat mengelola urutan menu, sub-menu dropdown, tautan, dan menyunting isi konten halaman.</span>
        </div>
        <span class="badge-pill" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 12px; font-weight: 700; padding: 4px 12px;">
          <?php echo count($navMenusAdmin); ?> Menu Utama
        </span>
      </div>

      <!-- Daftar Menu Utama & Sub-Menu (Format Accordion) -->
      <div id="menu-tree-container">
        <?php foreach ($navMenusAdmin as $mIdx => $m): ?>
          <?php $isDropdown = (($m['type'] ?? 'dropdown') === 'dropdown'); ?>
          <div class="menu-tree-card <?php echo $isDropdown ? 'has-accordion' : ''; ?>" id="card-<?php echo htmlspecialchars($m['id']); ?>">
            <div class="menu-tree-header <?php echo $isDropdown ? 'is-clickable' : ''; ?>" <?php if ($isDropdown): ?>onclick="toggleMenuAccordion('<?php echo htmlspecialchars($m['id']); ?>')" title="Klik untuk membuka atau menyembunyikan sub-menu"<?php endif; ?>>
              <div class="menu-tree-info">
                <?php if ($isDropdown): ?>
                  <i class="fa fa-chevron-right accordion-chevron" id="chevron-<?php echo htmlspecialchars($m['id']); ?>"></i>
                <?php endif; ?>
                <span class="badge-menu-order">#<?php echo htmlspecialchars($m['order'] ?? ($mIdx + 1)); ?></span>
                <span class="menu-tree-title">
                  <?php echo htmlspecialchars($m['title']); ?>
                </span>
                
                <div class="menu-tree-meta">
                  <?php if ($isDropdown): ?>
                    <span class="badge-pill badge-pill-dropdown">
                      <i class="fa fa-caret-down"></i> Dropdown (<?php echo count($m['submenus'] ?? []); ?> sub-menu)
                    </span>
                  <?php elseif (($m['type'] ?? '') === 'page'): ?>
                    <span class="badge-pill badge-pill-page">
                      <i class="fa fa-file-text-o"></i> Halaman Dinamis
                    </span>
                  <?php else: ?>
                    <span class="badge-pill badge-pill-link">
                      <i class="fa fa-link"></i> Link Eksternal
                    </span>
                  <?php endif; ?>

                  <?php if (isset($m['status']) && $m['status'] == 0): ?>
                    <span class="badge-pill badge-pill-hidden">Disembunyikan</span>
                  <?php else: ?>
                    <span class="badge-pill badge-pill-active">Aktif</span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="menu-tree-actions" onclick="event.stopPropagation();">
                <?php if (($m['type'] ?? '') === 'page'): ?>
                  <a href="editor.php?slug=<?php echo urlencode($m['slug']); ?>" class="btn-modern-action btn-modern-accent">
                    <i class="fa fa-pencil-square-o"></i> <span>Edit Konten</span>
                  </a>
                  <a href="../<?php echo htmlspecialchars($m['url']); ?>" target="_blank" class="btn-modern-action btn-modern-ghost" title="Lihat Halaman">
                    <i class="fa fa-eye"></i>
                  </a>
                <?php elseif ($isDropdown): ?>
                  <button type="button" class="btn-modern-action btn-modern-accent" onclick="openAddSubmenuModal('<?php echo htmlspecialchars($m['id']); ?>', '<?php echo htmlspecialchars(addslashes($m['title'])); ?>')">
                    <i class="fa fa-plus"></i> <span>Tambah Sub-Menu</span>
                  </button>
                <?php endif; ?>

                <button type="button" class="btn-modern-action btn-modern-ghost" onclick='openEditMenuModal(<?php echo json_encode($m); ?>)'>
                  <i class="fa fa-pencil"></i> <span>Edit</span>
                </button>
                <button type="button" class="btn-modern-action btn-modern-danger" onclick="deleteMenu('<?php echo htmlspecialchars($m['id']); ?>', '<?php echo htmlspecialchars(addslashes($m['title'])); ?>')">
                  <i class="fa fa-trash-o"></i> <span>Hapus</span>
                </button>
              </div>
            </div>

            <?php if ($isDropdown): ?>
              <div class="menu-tree-body" id="menu-body-<?php echo htmlspecialchars($m['id']); ?>" style="display: none;">
                <?php if (empty($m['submenus'])): ?>
                  <div style="padding: 16px 20px; font-size: 13px; color: #64748b; background: #fafbfc; border-top: 1px solid #f1f5f9; display: flex; align-items: center; gap: 8px;">
                    <i class="fa fa-info-circle" style="color: #94a3b8; font-size: 15px;"></i>
                    <span>Belum ada sub-menu di dalam menu ini. Klik tombol <strong>Tambah Sub-Menu</strong> di atas untuk menambahkan.</span>
                  </div>
                <?php else: ?>
                  <div class="table-responsive" style="border: none; margin-bottom: 0;">
                    <table class="table table-hover menu-table-modern">
                      <thead>
                        <tr>
                          <th style="width: 65px; text-align: center;">Urut</th>
                          <th>Nama Sub-Menu</th>
                          <th style="width: 320px;">Tipe & Alamat Tujuan</th>
                          <th style="width: 80px; text-align: center;">Target</th>
                          <th style="width: 95px; text-align: center;">Status</th>
                          <th style="width: 170px; text-align: center;">Aksi</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($m['submenus'] as $sIdx => $sub): ?>
                          <tr>
                            <td style="text-align: center;">
                              <span class="badge-menu-order" style="min-width: 24px; height: 22px; font-size: 10px;">#<?php echo htmlspecialchars($sub['order'] ?? ($sIdx + 1)); ?></span>
                            </td>
                            <td style="font-weight: 600; color: #0f172a;">
                              <?php echo htmlspecialchars($sub['title']); ?>
                            </td>
                            <td>
                              <?php if (($sub['type'] ?? '') === 'page'): ?>
                                <span class="badge-pill badge-pill-page" style="font-size: 10px; padding: 2px 7px; margin-right: 4px;">Halaman</span>
                                <code style="background: #f1f5f9; color: #334155; padding: 2px 6px; border-radius: 4px; font-size: 11px; border: 1px solid #e2e8f0;">page.php?slug=<?php echo htmlspecialchars($sub['slug']); ?></code>
                              <?php else: ?>
                                <span class="badge-pill badge-pill-link" style="font-size: 10px; padding: 2px 7px; margin-right: 4px;">Link</span>
                                <span style="font-size: 11px; color: #64748b;"><?php echo htmlspecialchars($sub['url']); ?></span>
                              <?php endif; ?>
                            </td>
                            <td style="text-align: center; color: #64748b; font-size: 11px;">
                              <code><?php echo htmlspecialchars($sub['target'] ?? '_self'); ?></code>
                            </td>
                            <td style="text-align: center;">
                              <?php if (isset($sub['status']) && $sub['status'] == 0): ?>
                                <span class="badge-pill badge-pill-hidden" style="font-size: 10px; padding: 2px 7px;">Sembunyi</span>
                              <?php else: ?>
                                <span class="badge-pill badge-pill-active" style="font-size: 10px; padding: 2px 7px;">Aktif</span>
                              <?php endif; ?>
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                              <div style="display: inline-flex; gap: 4px;">
                                <?php if (($sub['type'] ?? '') === 'page'): ?>
                                  <a href="editor.php?slug=<?php echo urlencode($sub['slug']); ?>" class="btn-modern-action btn-modern-sm btn-modern-accent" title="Edit Konten Halaman">
                                    <i class="fa fa-pencil-square-o"></i> Konten
                                  </a>
                                  <a href="../page.php?slug=<?php echo urlencode($sub['slug']); ?>" target="_blank" class="btn-modern-action btn-modern-sm btn-modern-ghost" title="Lihat Halaman">
                                    <i class="fa fa-eye"></i>
                                  </a>
                                <?php else: ?>
                                  <a href="../<?php echo htmlspecialchars($sub['url']); ?>" target="_blank" class="btn-modern-action btn-modern-sm btn-modern-ghost" title="Buka Link">
                                    <i class="fa fa-external-link"></i>
                                  </a>
                                <?php endif; ?>

                                <button type="button" class="btn-modern-action btn-modern-sm btn-modern-ghost" title="Edit Sub-Menu" onclick='openEditSubmenuModal("<?php echo htmlspecialchars($m["id"]); ?>", <?php echo json_encode($sub); ?>)'>
                                  <i class="fa fa-pencil"></i>
                                </button>
                                <button type="button" class="btn-modern-action btn-modern-sm btn-modern-danger" title="Hapus Sub-Menu" onclick="deleteSubmenu('<?php echo htmlspecialchars($m['id']); ?>', '<?php echo htmlspecialchars($sub['id']); ?>', '<?php echo htmlspecialchars(addslashes($sub['title'])); ?>')">
                                  <i class="fa fa-trash-o"></i>
                                </button>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php elseif ($activeTab === 'infografis'): ?>
    <!-- TAB 4: KELOLA INFOGRAFIS SLIDER & PUBLIKASI -->
    <div class="admin-panel">
      <div class="panel-header">
        <div>
          <h3>Kelola Infografis & Banner Slider</h3>
        </div>
        <div>
          <a href="../infografis.php" target="_blank" class="btn-modern-action btn-modern-ghost" style="height: 34px; padding: 0 14px; font-size: 13px;">
            <i class="fa fa-external-link"></i> Pratinjau Galeri
          </a>
        </div>
      </div>

      <!-- Info Alert Banner -->
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 18px; margin-bottom: 20px; font-size: 13px; color: #475569; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 8px;">
          <i class="fa fa-info-circle" style="color: #006316; font-size: 16px;"></i>
          <span>Tempel tautan postingan Instagram atau tautan web untuk mengimpor infografis secara instan (OG Image), atau unggah berkas secara manual.</span>
        </div>
        <span class="badge-pill" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 12px; font-weight: 700; padding: 4px 12px;">
          <?php echo count($infografisListAdmin); ?> Infografis Ditayangkan
        </span>
      </div>

      <!-- Kotak Input Link Scraper Instagram / Web -->
      <div class="menu-tree-card" style="padding: 18px 20px; margin-bottom: 25px;">
        <label for="panel_instagram_url" style="font-weight: 700; color: #0f172a; font-size: 13px; margin-bottom: 8px; display: block;">
          Tautkan URL Postingan Instagram / Web (Pakai OG Image):
        </label>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
          <input type="url" id="panel_instagram_url" class="form-control" style="flex: 1; height: 38px; border-radius: 6px; font-size: 13px; border: 1px solid #cbd5e1;" placeholder="https://www.instagram.com/p/... (atau tautan artikel web)" onkeydown="if(event.key==='Enter'){event.preventDefault();fetchFromPanelInstagramUrl();}">
          <button type="button" id="btn-fetch-ig-panel" class="btn-modern-action btn-modern-accent" style="height: 38px; padding: 0 20px; font-size: 13px;" onclick="fetchFromPanelInstagramUrl()">
            <i class="fa fa-download" id="fetch-ig-panel-icon"></i> <span>Tarik Infografis</span>
          </button>
          <button type="button" class="btn-modern-action btn-modern-ghost" style="height: 38px; padding: 0 16px; font-size: 13px;" onclick="openAddInfografisModal()">
            <i class="fa fa-upload"></i> <span>Unggah Manual</span>
          </button>
        </div>
      </div>

      <!-- Kotak Live Preview Infografis yang Ditarik -->
      <div id="panel-preview-container" style="display: none; margin-bottom: 25px;">
        <div class="menu-tree-card" style="padding: 20px;">
          <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; margin-bottom: 15px;">
            <span style="font-size: 15px; font-weight: 700; color: #0f172a;">Pratinjau & Penyesuaian Infografis</span>
            <span class="badge-pill badge-pill-dropdown"><i class="fa fa-eye"></i> Draf Siap Simpan</span>
          </div>

          <div class="row">
            <div class="col-md-4">
              <label style="font-size: 12px; font-weight: 700; color: #475569; display: block; margin-bottom: 6px;">
                Poster / Gambar:
              </label>
              <div style="border-radius: 8px; overflow: hidden; border: 1px solid #cbd5e1; height: 260px; background: #f8fafc; display: flex; align-items: center; justify-content: center; padding: 6px;">
                <img id="panel-preview-img-display" src="" alt="Pratinjau" style="max-width: 100%; max-height: 100%; object-fit: contain; display: block; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.08);">
              </div>
              <input type="hidden" id="panel-edit-img">
            </div>

            <div class="col-md-8">
              <div class="form-group">
                <label style="font-size: 12px; font-weight: 700; color: #475569;">Judul Infografis <span style="color: #dc2626;">*</span></label>
                <input type="text" id="panel-edit-title" class="form-control" style="font-weight: 700; font-size: 14px; color: #006316; border-radius: 6px; border: 1px solid #cbd5e1;">
              </div>

              <div class="row">
                <div class="col-md-8">
                  <div class="form-group">
                    <label style="font-size: 12px; font-weight: 700; color: #475569;">URL Sumber / Target Tautan:</label>
                    <input type="text" id="panel-edit-link" class="form-control" style="border-radius: 6px; border: 1px solid #cbd5e1;">
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label style="font-size: 12px; font-weight: 700; color: #475569;">Urutan Tampilan:</label>
                    <input type="number" id="panel-edit-order" class="form-control" value="<?php echo count($infografisListAdmin) + 1; ?>" min="1" style="border-radius: 6px; border: 1px solid #cbd5e1;">
                  </div>
                </div>
              </div>

              <div style="text-align: right; margin-top: 15px; display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" class="btn-modern-action btn-modern-ghost" onclick="document.getElementById('panel-preview-container').style.display='none';">Batal</button>
                <button type="button" id="btn-save-panel-info" class="btn-modern-action btn-modern-accent" onclick="savePanelScrapedInfografis()">
                  <i class="fa fa-check"></i> <span>Simpan Infografis</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Daftar Infografis Ditayangkan -->
      <div class="menu-tree-card" style="margin-bottom: 0;">
        <div class="menu-tree-header">
          <div class="menu-tree-info">
            <span class="menu-tree-title">Daftar Infografis Ditayangkan</span>
            <span class="badge-pill badge-pill-active">Aktif di Beranda</span>
          </div>
          <div class="menu-tree-actions">
            <span class="badge-pill" style="background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; font-weight: 700;">
              Total <?php echo count($infografisListAdmin); ?> Infografis
            </span>
          </div>
        </div>

        <?php if (empty($infografisListAdmin)): ?>
          <div style="padding: 24px; font-size: 13px; color: #64748b; background: #fafbfc; text-align: center;">
            <i class="fa fa-info-circle" style="color: #94a3b8; font-size: 18px; margin-bottom: 6px; display: block;"></i>
            Belum ada infografis yang ditambahkan. Gunakan formulir tautan di atas untuk mengimpor dari Instagram/web, atau klik Unggah Manual.
          </div>
        <?php else: ?>
          <div class="table-responsive" style="border: none; margin-bottom: 0;">
            <table class="table table-hover menu-table-modern">
              <thead>
                <tr>
                  <th style="width: 55px; text-align: center;">No</th>
                  <th style="width: 110px;">Foto</th>
                  <th>Judul Infografis</th>
                  <th style="width: 130px;">Tanggal</th>
                  <th style="width: 130px; text-align: center;">Tautan Sumber</th>
                  <th style="width: 110px; text-align: center;">Status</th>
                  <th style="width: 110px; text-align: center;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php $nInfo = 1; foreach ($infografisListAdmin as $info): ?>
                  <?php 
                    $isAct = !isset($info['is_active']) || $info['is_active'] == 1;
                    $imgSrc = (strpos($info['img'], 'http') === 0) ? $info['img'] : ('../' . ltrim($info['img'], '/'));
                    $isInstagram = (!empty($info['link']) && strpos($info['link'], 'instagram.com') !== false);
                  ?>
                  <tr>
                    <td style="text-align: center;">
                      <span class="badge-menu-order">#<?php echo $nInfo; ?></span>
                    </td>
                    <td>
                      <a href="<?php echo htmlspecialchars($imgSrc); ?>" target="_blank" title="Klik untuk memperbesar">
                        <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="Thumb" style="width: 90px; height: 60px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0; display: block;">
                      </a>
                    </td>
                    <td>
                      <strong style="color: #0f172a; font-size: 13px; display: block; margin-bottom: 3px;">
                        <?php echo htmlspecialchars($info['title']); ?>
                      </strong>
                      <small style="color: #64748b; font-size: 11px; line-height: 1.4; display: block;">
                        Urutan slider: ke-<?php echo htmlspecialchars((string)($info['sort_order'] ?? $nInfo)); ?>
                      </small>
                    </td>
                    <td>
                      <span style="color: #475569; font-size: 11px; display: inline-flex; align-items: center; gap: 4px;">
                        <i class="fa fa-calendar" style="color: #94a3b8;"></i> <?php echo htmlspecialchars(substr($info['created_at'] ?? '-', 0, 10)); ?>
                      </span>
                    </td>
                    <td style="text-align: center;">
                      <?php if (!empty($info['link'])): ?>
                        <a href="<?php echo (strpos($info['link'], 'http') === 0 ? htmlspecialchars($info['link']) : ('../' . htmlspecialchars($info['link']))); ?>" target="_blank" class="btn-modern-action btn-modern-sm btn-modern-ghost" title="Buka Tautan Sumber">
                          <?php if ($isInstagram): ?>
                            <i class="fa fa-instagram" style="color: #e1306c;"></i> <span>Instagram</span>
                          <?php else: ?>
                            <i class="fa fa-external-link"></i> <span>Sumber</span>
                          <?php endif; ?>
                        </a>
                      <?php else: ?>
                        <span style="color: #94a3b8; font-size: 11px;">-</span>
                      <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                      <?php if ($isAct): ?>
                        <button type="button" class="btn-modern-action btn-modern-sm" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 4px 10px;" onclick="toggleInfografisStatus('<?php echo htmlspecialchars($info['id']); ?>', 0)" title="Klik untuk nonaktifkan">
                          <i class="fa fa-check-circle"></i> Tayang
                        </button>
                      <?php else: ?>
                        <button type="button" class="btn-modern-action btn-modern-sm btn-modern-ghost" style="padding: 4px 10px;" onclick="toggleInfografisStatus('<?php echo htmlspecialchars($info['id']); ?>', 1)" title="Klik untuk aktifkan">
                          <i class="fa fa-eye-slash"></i> Draf
                        </button>
                      <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                      <div style="display: flex; justify-content: center; gap: 6px;">
                        <button type="button" class="btn-modern-action btn-modern-sm btn-modern-ghost" title="Edit Infografis" onclick='openEditInfografisModal(<?php echo json_encode($info); ?>)'>
                          <i class="fa fa-pencil"></i>
                        </button>
                        <button type="button" class="btn-modern-action btn-modern-sm btn-modern-danger" title="Hapus Infografis" onclick="deleteInfografis('<?php echo htmlspecialchars($info['id']); ?>', '<?php echo htmlspecialchars(addslashes($info['title'])); ?>')">
                          <i class="fa fa-trash-o"></i> <span>Hapus</span>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php $nInfo++; endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php elseif ($activeTab === 'agenda'): ?>
    <!-- TAB 5: KELOLA AGENDA PIMPINAN -->
    <div class="admin-panel">
      <div class="panel-header">
        <div>
          <h3>Kelola Agenda Pimpinan</h3>
        </div>
        <div style="display: flex; gap: 8px;">
          <button type="button" class="btn-modern-action btn-modern-accent" style="height: 34px; padding: 0 14px; font-size: 13px;" onclick="openAddAgendaModal()">
            <i class="fa fa-plus-circle"></i> Tambah Agenda Baru
          </button>
          <a href="../agenda.php" target="_blank" class="btn-modern-action btn-modern-ghost" style="height: 34px; padding: 0 14px; font-size: 13px;">
            <i class="fa fa-external-link"></i> Pratinjau Agenda Publik
          </a>
        </div>
      </div>

      <!-- Info Alert Banner -->
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 18px; margin-bottom: 20px; font-size: 13px; color: #475569; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 8px;">
          <i class="fa fa-info-circle" style="color: #006316; font-size: 16px;"></i>
          <span>Kelola jadwal agenda resmi pimpinan. Sistem otomatis memperbarui status menjadi <strong>"Sedang Berlangsung"</strong> saat memasuki waktu kegiatan, dan <strong>"Selesai"</strong> setelah waktu kegiatan terlewati (WITA). Admin cukup menentukan apakah agenda <strong>Terjadwal</strong> atau <strong>Dibatalkan</strong>.</span>
        </div>
        <span class="badge-pill" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 12px; font-weight: 700; padding: 4px 12px;">
          <?php echo count($allAgendaAdmin); ?> Agenda Terdaftar
        </span>
      </div>

      <!-- Daftar Agenda Pimpinan (Card Modern) -->
      <div class="menu-tree-card" style="margin-bottom: 0;">
        <div class="menu-tree-header">
          <div class="menu-tree-info">
            <span class="menu-tree-title">Daftar Agenda Pimpinan</span>
            <span class="badge-pill badge-pill-active">Aktif di Publik</span>
          </div>
          <div class="menu-tree-actions" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <!-- Filter Cepat Bulan & Tahun -->
            <form action="index.php" method="GET" style="display: inline-flex; align-items: center; gap: 6px; margin: 0;">
              <input type="hidden" name="tab" value="agenda">
              <select name="agenda_bulan" class="form-control" style="font-size: 12px; height: 32px; border-radius: 6px; border: 1px solid #cbd5e1; padding: 4px 8px; width: auto;">
                <option value="">Semua Bulan</option>
                <?php
                $listBulan = [
                  '01'=>'Januari', '02'=>'Februari', '03'=>'Maret', '04'=>'April',
                  '05'=>'Mei', '06'=>'Juni', '07'=>'Juli', '08'=>'Agustus',
                  '09'=>'September', '10'=>'Oktober', '11'=>'November', '12'=>'Desember'
                ];
                foreach ($listBulan as $k => $v) {
                  $sel = ($agendaMonthFilter === $k) ? 'selected' : '';
                  echo "<option value=\"$k\" $sel>$v</option>";
                }
                ?>
              </select>
              <input type="number" name="agenda_tahun" class="form-control" style="width: 76px; font-size: 12px; height: 32px; border-radius: 6px; border: 1px solid #cbd5e1; padding: 4px 8px;" value="<?php echo htmlspecialchars($agendaYearFilter ?: date('Y')); ?>" min="2020" max="2035">
              <button type="submit" class="btn-modern-action btn-modern-sm btn-modern-ghost" style="height: 32px; padding: 0 10px;">
                <i class="fa fa-filter"></i> <span>Filter</span>
              </button>
              <?php if (!empty($agendaMonthFilter) || !empty($agendaYearFilter)): ?>
                <a href="index.php?tab=agenda" class="btn-modern-action btn-modern-sm btn-modern-ghost" style="height: 32px; padding: 0 8px;" title="Reset filter">
                  <i class="fa fa-refresh"></i>
                </a>
              <?php endif; ?>
            </form>
            <span class="badge-pill" style="background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; font-weight: 700;">
              Total <?php echo count($allAgendaAdmin); ?> Agenda
            </span>
          </div>
        </div>

        <?php if (empty($allAgendaAdmin)): ?>
          <div style="padding: 24px; font-size: 13px; color: #64748b; background: #fafbfc; text-align: center;">
            <i class="fa fa-info-circle" style="color: #94a3b8; font-size: 18px; margin-bottom: 6px; display: block;"></i>
            Belum ada agenda yang terdaftar pada periode ini. Klik tombol Tambah Agenda Baru untuk menambahkan jadwal.
          </div>
        <?php else: ?>
          <div class="table-responsive" style="border: none; margin-bottom: 0;">
            <table class="table table-hover menu-table-modern">
              <thead>
                <tr>
                  <th style="width: 55px; text-align: center;">No</th>
                  <th style="width: 170px;">Tanggal & Waktu</th>
                  <th>Judul Kegiatan & Catatan</th>
                  <th style="width: 220px;">Pimpinan yang Menghadiri</th>
                  <th style="width: 180px;">Lokasi / Tempat</th>
                  <th style="width: 120px; text-align: center;">Status</th>
                  <th style="width: 100px; text-align: center;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php $nAgd = 1; foreach ($allAgendaAdmin as $agd): ?>
                  <?php
                    $timeTs = strtotime($agd['tanggal']);
                    $tglFormat = date('d', $timeTs) . ' ' . ($listBulan[date('m', $timeTs)] ?? date('M', $timeTs)) . ' ' . date('Y', $timeTs);
                    $status = $agd['status'] ?? 'Terjadwal';
                    $badgeClass = 'badge-pill-proses';
                    if ($status === 'Sedang Berlangsung') $badgeClass = 'badge-pill-pending';
                    elseif ($status === 'Selesai') $badgeClass = 'badge-pill-selesai';
                    elseif ($status === 'Dibatalkan') $badgeClass = 'badge-pill-ditolak';
                  ?>
                  <tr>
                    <td style="text-align: center;">
                      <span class="badge-menu-order">#<?php echo $nAgd; ?></span>
                    </td>
                    <td>
                      <div style="font-weight: 700; color: #006316; font-size: 13px;"><?php echo $tglFormat; ?></div>
                      <small style="color: #64748b; font-size: 11px; display: inline-flex; align-items: center; gap: 4px; margin-top: 2px;">
                        <i class="fa fa-clock-o" style="color: #94a3b8;"></i> <?php echo htmlspecialchars($agd['jam_mulai'] ?? '08:00'); ?> - <?php echo htmlspecialchars($agd['jam_selesai'] ?? 'Selesai'); ?> WITA
                      </small>
                    </td>
                    <td>
                      <strong style="color: #0f172a; font-size: 13px; display: block; margin-bottom: 2px;"><?php echo htmlspecialchars($agd['judul']); ?></strong>
                      <?php if (!empty($agd['keterangan'])): ?>
                        <small style="color: #64748b; font-size: 11px; line-height: 1.4; display: block;"><?php echo htmlspecialchars($agd['keterangan']); ?></small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span style="color: #334155; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa fa-user-circle" style="color: #006316; font-size: 13px;"></i>
                        <?php echo htmlspecialchars($agd['pimpinan'] ?? 'Kakanwil'); ?>
                      </span>
                    </td>
                    <td>
                      <span style="color: #475569; font-size: 12px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa fa-map-marker" style="color: #d97706; font-size: 13px;"></i>
                        <?php echo htmlspecialchars($agd['lokasi'] ?? '-'); ?>
                      </span>
                    </td>
                    <td style="text-align: center;">
                      <span class="badge-pill <?php echo $badgeClass; ?>">
                        <?php echo htmlspecialchars($status); ?>
                      </span>
                    </td>
                    <td style="text-align: center;">
                      <div style="display: flex; justify-content: center; gap: 6px;">
                        <button type="button" class="btn-modern-action btn-modern-sm btn-modern-ghost" title="Edit Agenda" data-agenda="<?php echo htmlspecialchars(json_encode($agd), ENT_QUOTES, 'UTF-8'); ?>" onclick="handleEditAgenda(this)">
                          <i class="fa fa-pencil"></i>
                        </button>
                        <form action="index.php?tab=agenda" method="POST" style="display: inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus agenda ini?');">
                          <input type="hidden" name="action_type" value="delete_agenda">
                          <input type="hidden" name="agenda_id" value="<?php echo htmlspecialchars($agd['id']); ?>">
                          <button type="submit" class="btn-modern-action btn-modern-sm btn-modern-danger" title="Hapus Agenda">
                            <i class="fa fa-trash-o"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php $nAgd++; endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php elseif ($activeTab === 'pejabat'): ?>
    <!-- TAB 6: STATUS KEHADIRAN PEJABAT -->
    <div class="admin-panel">
      <!-- Panel Header -->
      <div class="panel-header">
        <div>
          <h3>Status Kehadiran Pejabat Hari Ini</h3>
        </div>
        <div style="display: flex; gap: 8px;">
          <button type="button" class="btn-modern-action btn-modern-accent" style="height: 34px; padding: 0 14px; font-size: 13px;" onclick="openAddPejabatModal()">
            <i class="fa fa-plus-circle"></i> Tambah Pejabat Baru
          </button>
          <a href="../agenda.php" target="_blank" class="btn-modern-action btn-modern-ghost" style="height: 34px; padding: 0 14px; font-size: 13px;">
            <i class="fa fa-external-link"></i> Pratinjau Tampilan Publik
          </a>
        </div>
      </div>

      <!-- Info Alert Banner -->
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 18px; margin-bottom: 20px; font-size: 13px; color: #475569; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 8px;">
          <i class="fa fa-info-circle" style="color: #006316; font-size: 16px;"></i>
          <span>Kelola status kehadiran pejabat Kanwil Kementerian Agama Kalimantan Utara hari ini. Data otomatis ditampilkan secara real-time pada baris atas halaman publik <strong>agenda.php</strong>.</span>
        </div>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
          <span class="badge-pill" style="background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-weight: 700; font-size: 12px; padding: 4px 12px;">
            Di Kantor: <?php echo $statsPejabatAdmin['di_kantor']; ?>
          </span>
          <span class="badge-pill" style="background: #fefce8; color: #854d0e; border: 1px solid #fef08a; font-weight: 700; font-size: 12px; padding: 4px 12px;">
            Dinas Luar: <?php echo $statsPejabatAdmin['dinas_luar']; ?>
          </span>
          <?php if ($statsPejabatAdmin['cuti'] > 0): ?>
            <span class="badge-pill" style="background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-weight: 700; font-size: 12px; padding: 4px 12px;">
              Cuti/Izin: <?php echo $statsPejabatAdmin['cuti']; ?>
            </span>
          <?php endif; ?>
          <span class="badge-pill" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 12px; font-weight: 700; padding: 4px 12px;">
            Total: <?php echo $statsPejabatAdmin['total']; ?> Pejabat
          </span>
        </div>
      </div>

      <!-- Card Modern Tabel Pejabat -->
      <div class="menu-tree-card" style="margin-bottom: 0;">
        <div class="menu-tree-header">
          <div class="menu-tree-info">
            <span class="menu-tree-title">Daftar Status Pejabat Hari Ini</span>
            <span class="badge-pill badge-pill-active">Tampil Real-time di Publik</span>
          </div>
          <div class="menu-tree-actions" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span style="font-size: 12px; color: #64748b;">
              <i class="fa fa-calendar-check-o" style="color: #006316;"></i> Tanggal: <strong><?php echo date('d') . ' ' . ($namaBulanIndo[date('m')] ?? date('F')) . ' ' . date('Y'); ?></strong>
            </span>
          </div>
        </div>

        <div class="table-responsive" style="border: none; margin-bottom: 0;">
          <table class="table table-hover menu-table-modern">
            <thead>
              <tr>
                <th style="width: 45px; text-align: center;">No</th>
                <th style="width: 280px;">Nama Pejabat</th>
                <th style="width: 250px;">Jabatan</th>
                <th style="width: 150px; text-align: center;">Status Kehadiran</th>
                <th>Keterangan / Lokasi Saat Ini</th>
                <th style="width: 110px; text-align: center;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php $nPjb = 1; foreach ($listPejabatAdmin as $pjb): ?>
                <?php
                  $st = strtolower(trim($pjb['status'] ?? ''));
                  $badgePjbClass = 'badge-pill-selesai';
                  $labelPjb = 'Di Kantor';
                  if (strpos($st, 'dinas') !== false || strpos($st, 'luar') !== false) {
                      $badgePjbClass = 'badge-pill-pending';
                      $labelPjb = 'Dinas Luar';
                  } elseif (strpos($st, 'cuti') !== false || strpos($st, 'izin') !== false) {
                      $badgePjbClass = 'badge-pill-ditolak';
                      $labelPjb = 'Cuti / Izin';
                  }
                  $pjbJson = htmlspecialchars(json_encode($pjb, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
                ?>
                <tr>
                  <td style="text-align: center;">
                    <span class="badge-menu-order">#<?php echo $nPjb++; ?></span>
                  </td>
                  <td>
                    <div style="display: flex; align-items: center; gap: 10px;">
                      <span style="width: 32px; height: 32px; border-radius: 50%; background: <?php echo htmlspecialchars($pjb['warna_avatar'] ?? '#006316'); ?>; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 11px; flex-shrink: 0; overflow: hidden; border: 1px solid #e2e8f0;">
                        <?php if (!empty($pjb['foto']) && file_exists(__DIR__ . '/../' . ltrim($pjb['foto'], '/'))): ?>
                          <img src="../<?php echo htmlspecialchars(ltrim($pjb['foto'], '/')); ?>" alt="<?php echo htmlspecialchars($pjb['nama']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                          <?php echo htmlspecialchars($pjb['inisial'] ?? 'P'); ?>
                        <?php endif; ?>
                      </span>
                      <div>
                        <strong style="color: #0f172a; font-size: 13px; display: block; line-height: 1.25;"><?php echo htmlspecialchars($pjb['nama']); ?></strong>
                        <?php if (!empty($pjb['foto'])): ?>
                          <span style="font-size: 10.5px; color: #166534; font-weight: 600;"><i class="fa fa-picture-o"></i> Foto Ada</span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span style="color: #475569; font-size: 12px; font-weight: 600;"><?php echo htmlspecialchars($pjb['jabatan']); ?></span>
                  </td>
                  <td style="text-align: center;">
                    <span class="badge-pill <?php echo $badgePjbClass; ?>">
                      <?php echo htmlspecialchars($labelPjb); ?>
                    </span>
                  </td>
                  <td>
                    <span style="color: #64748b; font-size: 12px;">
                      <i class="fa fa-map-marker" style="color: #94a3b8; margin-right: 3px;"></i>
                      <?php echo htmlspecialchars($pjb['keterangan'] ?? '-'); ?>
                    </span>
                  </td>
                  <td style="text-align: center;">
                    <div style="display: flex; justify-content: center; gap: 6px;">
                      <button type="button" class="btn-modern-action btn-modern-sm btn-modern-ghost" onclick='handleEditStatusPejabat(<?php echo $pjbJson; ?>)' title="Ubah Data & Status Pejabat">
                        <i class="fa fa-pencil"></i>
                      </button>
                      <form action="index.php?tab=pejabat" method="POST" style="display: inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data pejabat <?php echo htmlspecialchars(addslashes($pjb['nama'])); ?>?');">
                        <input type="hidden" name="action_type" value="delete_pejabat">
                        <input type="hidden" name="pejabat_id" value="<?php echo htmlspecialchars($pjb['id']); ?>">
                        <button type="submit" class="btn-modern-action btn-modern-sm btn-modern-danger" title="Hapus Pejabat">
                          <i class="fa fa-trash-o"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php elseif ($activeTab === 'pengguna' && ppid_is_super_admin()): ?>
    <!-- TAB 7: KELOLA PENGGUNA & HAK AKSES ADMIN -->
    <div class="stat-card-row">
      <div class="row">
        <div class="col-md-3 col-sm-6" style="margin-bottom: 15px;">
          <div class="stat-box box-total">
            <div>
              <div class="stat-num"><?php echo count($allUsersAdmin); ?></div>
              <div class="stat-label">Total Akun Admin</div>
            </div>
            <div class="stat-icon" style="background: #e0f2fe; color: #0284c7;">
              <i class="fa fa-users"></i>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom: 15px;">
          <div class="stat-box">
            <div>
              <div class="stat-num" style="color: #b45309;"><?php echo $countSuperAdmin; ?></div>
              <div class="stat-label">Administrator Utama</div>
            </div>
            <div class="stat-icon" style="background: #fef3c7; color: #b45309;">
              <i class="fa fa-shield"></i>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom: 15px;">
          <div class="stat-box">
            <div>
              <div class="stat-num" style="color: #059669;"><?php echo $countActiveSubAdmin; ?></div>
              <div class="stat-label">Sub-Admin Aktif</div>
            </div>
            <div class="stat-icon" style="background: #dcfce7; color: #059669;">
              <i class="fa fa-check-circle"></i>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom: 15px;">
          <div class="stat-box">
            <div>
              <div class="stat-num" style="color: #dc2626;"><?php echo $countInactiveSubAdmin; ?></div>
              <div class="stat-label">Sub-Admin Nonaktif</div>
            </div>
            <div class="stat-icon" style="background: #fee2e2; color: #dc2626;">
              <i class="fa fa-user-times"></i>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Panel Tabel Pengguna -->
    <div class="admin-panel">
      <div class="panel-header">
        <div>
          <h3>Kelola Pengguna</h3>
        </div>
        <div style="display: flex; gap: 8px;">
          <button type="button" class="btn-modern-action btn-modern-accent" style="height: 34px; padding: 0 14px; font-size: 13px;" onclick="openAddUserModal()">
            <i class="fa fa-plus-circle"></i> Tambah Pengguna Baru
          </button>
        </div>
      </div>

      <!-- Info Alert Banner Pengguna -->
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 18px; margin-bottom: 20px; font-size: 13px; color: #475569; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 8px;">
          <i class="fa fa-info-circle" style="color: #006316; font-size: 16px;"></i>
          <span>Kelola akun Administrator Utama dan Sub-Admin serta pembagian hak akses menu PPID.</span>
        </div>
        <span class="badge-pill" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 12px; font-weight: 700; padding: 4px 12px;">
          Total: <?php echo count($allUsersAdmin); ?> Pengguna
        </span>
      </div>

      <!-- Card Modern Tabel Pengguna -->
      <div class="menu-tree-card" style="margin-bottom: 0;">
        <div class="menu-tree-header">
          <div class="menu-tree-info">
            <span class="menu-tree-title">Daftar Akun Pengguna Admin</span>
            <span class="badge-pill badge-pill-active">Tersimpan di Database</span>
          </div>
          <div class="menu-tree-actions" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span style="font-size: 12px; color: #64748b;">
              <i class="fa fa-shield" style="color: #006316;"></i> Otoritas: <strong>Super Admin</strong>
            </span>
          </div>
        </div>

        <div class="table-responsive" style="border: none; margin-bottom: 0;">
          <table class="table table-hover menu-table-modern">
            <thead>
              <tr>
                <th style="width: 45px; text-align: center;">No</th>
                <th style="width: 250px;">Nama Pengguna</th>
                <th style="width: 140px;">Peran</th>
                <th>Hak Akses Modul Ditugaskan</th>
                <th style="width: 110px; text-align: center;">Status</th>
                <th style="width: 140px;">Terdaftar</th>
                <th style="width: 120px; text-align: center;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($allUsersAdmin)): ?>
                <tr>
                  <td colspan="7" style="text-align: center; padding: 30px; color: #94a3b8;">
                    <i class="fa fa-user-times" style="font-size: 32px; margin-bottom: 8px; display: block;"></i>
                    Belum ada data pengguna admin.
                  </td>
                </tr>
              <?php endif; ?>

              <?php foreach ($allUsersAdmin as $idx => $usr): 
                $isSuper = (($usr['role'] ?? '') === 'SUPER_ADMIN');
                $perms = $usr['permissions'] ?? [];
                if (!is_array($perms)) {
                  $perms = json_decode($perms, true) ?: [];
                }
                $usrJson = htmlspecialchars(json_encode([
                  'id' => $usr['id'],
                  'username' => $usr['username'],
                  'name' => $usr['name'],
                  'role' => $usr['role'],
                  'permissions' => $perms,
                  'status' => $usr['status']
                ]), ENT_QUOTES, 'UTF-8');
              ?>
                <tr>
                  <td style="text-align: center;">
                    <span class="badge-menu-order">#<?php echo $idx + 1; ?></span>
                  </td>
                  <td>
                    <div style="display: flex; align-items: center; gap: 10px;">
                      <span style="width: 32px; height: 32px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px; flex-shrink: 0; <?php echo $isSuper ? 'background: #006316; color: #ffffff;' : 'background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;'; ?>">
                        <?php echo strtoupper(substr($usr['name'] ?: $usr['username'], 0, 1)); ?>
                      </span>
                      <div>
                        <strong style="color: #0f172a; font-size: 13px; display: block;">
                          <?php echo htmlspecialchars($usr['name'] ?: $usr['username']); ?>
                        </strong>
                        <span style="color: #64748b; font-size: 11px; font-family: monospace;">
                          @<?php echo htmlspecialchars($usr['username']); ?>
                        </span>
                      </div>
                    </div>
                  </td>
                  <td>
                    <?php if ($isSuper): ?>
                      <span class="badge-pill" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">
                        <i class="fa fa-shield"></i> Super Admin
                      </span>
                    <?php else: ?>
                      <span class="badge-pill" style="background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;">
                        <i class="fa fa-user-tag"></i> Sub-Admin
                      </span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                      <?php if ($isSuper || in_array('*', $perms)): ?>
                        <span class="badge-pill" style="background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                          <i class="fa fa-unlock-alt"></i> Akses Penuh (Semua Modul)
                        </span>
                      <?php else: ?>
                        <?php 
                          $hasAny = false;
                          foreach ($availableModules as $mKey => $mInfo): 
                            if (in_array($mKey, $perms)):
                              $hasAny = true;
                        ?>
                          <span class="badge-pill" style="background: #f8fafc; color: #006316; border: 1px solid #cbd5e1;" title="<?php echo htmlspecialchars($mInfo['desc']); ?>">
                            <i class="fa <?php echo $mInfo['icon']; ?>" style="font-size: 10px;"></i> <?php echo htmlspecialchars($mInfo['name']); ?>
                          </span>
                        <?php 
                            endif;
                          endforeach; 
                          if (!$hasAny):
                        ?>
                          <span class="badge-pill" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca;">
                            <i class="fa fa-ban"></i> Belum ada izin
                          </span>
                        <?php endif; ?>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td style="text-align: center;">
                    <?php if ($usr['status'] === 'AKTIF'): ?>
                      <span class="badge-pill badge-pill-selesai">
                        <i class="fa fa-check-circle"></i> Aktif
                      </span>
                    <?php else: ?>
                      <span class="badge-pill badge-pill-ditolak">
                        <i class="fa fa-times-circle"></i> Nonaktif
                      </span>
                    <?php endif; ?>
                  </td>
                  <td style="color: #64748b; font-size: 12px;">
                    <?php echo date('d/m/Y H:i', strtotime($usr['createdAt'])); ?>
                  </td>
                  <td style="text-align: center;">
                    <div style="display: flex; justify-content: center; gap: 6px;">
                      <button type="button" class="btn-modern-action btn-modern-sm btn-modern-ghost" onclick='handleEditUser(<?php echo $usrJson; ?>)' title="Ubah Hak Akses / Password">
                        <i class="fa fa-pencil"></i>
                      </button>
                      <?php if (!$isSuper): ?>
                        <form action="index.php?tab=pengguna" method="POST" style="display: inline;" onsubmit="return confirm('Apakah Anda yakin ingin mengubah status akun <?php echo htmlspecialchars(addslashes($usr['username'])); ?>?');">
                          <input type="hidden" name="action_type" value="toggle_user_status">
                          <input type="hidden" name="user_id" value="<?php echo (int)$usr['id']; ?>">
                          <button type="submit" class="btn-modern-action btn-modern-sm btn-modern-ghost" title="<?php echo ($usr['status'] === 'AKTIF' ? 'Nonaktifkan Akun' : 'Aktifkan Akun'); ?>">
                            <i class="fa <?php echo ($usr['status'] === 'AKTIF' ? 'fa-pause' : 'fa-play'); ?>"></i>
                          </button>
                        </form>
                        <form action="index.php?tab=pengguna" method="POST" style="display: inline;" onsubmit="return confirm('PERINGATAN: Apakah Anda yakin ingin menghapus admin <?php echo htmlspecialchars(addslashes($usr['username'])); ?>? Tindakan ini tidak dapat dibatalkan.');">
                          <input type="hidden" name="action_type" value="delete_user">
                          <input type="hidden" name="user_id" value="<?php echo (int)$usr['id']; ?>">
                          <button type="submit" class="btn-modern-action btn-modern-sm btn-modern-danger" title="Hapus Admin">
                            <i class="fa fa-trash-o"></i>
                          </button>
                        </form>
                      <?php else: ?>
                        <span class="btn-modern-action btn-modern-sm btn-modern-ghost" style="opacity: 0.5; cursor: not-allowed;" title="Akun Administrator Utama dilindungi sistem">
                          <i class="fa fa-lock"></i>
                        </span>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php elseif ($activeTab === 'no_access'): ?>
    <div class="panel panel-default" style="border-radius: 12px; border: 1px solid #e2e8f0; margin-top: 30px; text-align: center; padding: 50px 20px; background: #ffffff; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
      <div style="font-size: 52px; color: #f59e0b; margin-bottom: 16px;"><i class="fa fa-shield"></i></div>
      <h3 style="font-weight: 800; color: #0f172a; margin-top: 0; font-family: 'Oswald', sans-serif;">Akses Menu Belum Ditugaskan</h3>
      <p style="color: #64748b; font-size: 14px; max-width: 520px; margin: 0 auto 20px; line-height: 1.6;">
        Akun Anda (<strong><?php echo htmlspecialchars($_SESSION['ppid_admin']); ?></strong>) saat ini belum diberikan hak akses ke modul dashboard manapun. Silakan hubungi <strong>Administrator Utama</strong> untuk memberikan izin menu yang ditugaskan kepada Anda.
      </p>
      <a href="auth.php?action=logout" class="btn btn-danger" style="border-radius: 20px; font-weight: 600; padding: 7px 20px;">
        <i class="fa fa-sign-out"></i> Keluar dari Dashboard
      </a>
    </div>
  <?php endif; ?>

</main>

<!-- Modal Update Status & Tindak Lanjut Permohonan -->
<div class="modal fade" id="modalUpdatePermohonan" tabindex="-1" role="dialog" aria-labelledby="modalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
      <form action="index.php?tab=permohonan<?php echo (!empty($statusFilter) ? '&status=' . urlencode($statusFilter) : ''); ?>" method="POST">
        <input type="hidden" name="action_type" value="update_status">
        <input type="hidden" id="modal_regNo" name="regNo">

        <div class="modal-header" style="background: #006316; color: #ffffff;">
          <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 1;">&times;</button>
          <h4 class="modal-title" id="modalLabel" style="font-weight: 700;">
            Kelola Permohonan
          </h4>
        </div>

        <div class="modal-body" style="padding: 25px;">
          <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 15px; border-radius: 6px; margin-bottom: 20px;">
            <div style="font-size: 12px; color: #64748b;">Nomor Registrasi:</div>
            <strong id="modal_display_regNo" style="font-size: 16px; color: #006316;"></strong>
            <div id="modal_display_name" style="font-size: 13px; font-weight: 700; color: #1e293b; margin-top: 4px;"></div>
          </div>

          <div class="form-group">
            <label for="modal_status" style="font-weight: 700; color: #334155;">Status:</label>
            <select id="modal_status" name="status" class="form-control" style="height: 40px; font-weight: 700; border-radius: 6px;">
              <option value="PENDING">PENDING - Verifikasi Berkas</option>
              <option value="PROSES">PROSES - Dokumen Sedang Disiapkan</option>
              <option value="SELESAI">SELESAI - Selesai Ditanggapi</option>
              <option value="DITOLAK">DITOLAK - Ditolak / Dikecualikan</option>
            </select>
          </div>

          <div class="form-group">
            <label for="modal_statusNotes" style="font-weight: 700; color: #334155;">Catatan / Tanggapan:</label>
            <textarea id="modal_statusNotes" name="statusNotes" class="form-control" rows="4" placeholder="Tuliskan catatan tindak lanjut, tautan dokumen, atau petunjuk pengambilan..." style="border-radius: 6px;"></textarea>
          </div>
        </div>

        <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px;">
          <button type="button" class="btn-modern-action btn-modern-ghost" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn-modern-action btn-modern-accent">
            <i class="fa fa-save"></i> <span>Simpan Perubahan</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Tambah / Edit Menu Utama -->
<div class="modal fade" id="modalMenu" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
      <div class="modal-header" style="background: #006316; color: #ffffff;">
        <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 1;">&times;</button>
        <h4 class="modal-title" id="modalMenuTitle" style="font-weight: 700;">Tambah Menu Utama</h4>
      </div>
      <div class="modal-body" style="padding: 25px;">
        <input type="hidden" id="menu_form_id">
        <div class="form-group">
          <label style="font-weight: 700; color: #334155;">Judul Menu Utama <span style="color: #dc2626;">*</span></label>
          <input type="text" id="menu_form_title" class="form-control" placeholder="Contoh: Galeri Publik, Profil, dll..." required>
        </div>
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label style="font-weight: 700; color: #334155;">Tipe Menu</label>
              <select id="menu_form_type" class="form-control" onchange="toggleMenuFormFields()">
                <option value="dropdown">Dropdown (Memiliki Sub-Menu)</option>
                <option value="page">Halaman Dinamis (Isi Konten Langsung)</option>
                <option value="link">Tautan URL / Link Khusus</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label style="font-weight: 700; color: #334155;">Urutan Posisi</label>
              <input type="number" id="menu_form_order" class="form-control" value="1" min="1">
            </div>
          </div>
        </div>

        <div id="menu_field_slug" class="form-group" style="display: none;">
          <label style="font-weight: 700; color: #334155;">Slug Halaman (Otomatis jika kosong)</label>
          <input type="text" id="menu_form_slug" class="form-control" placeholder="contoh: galeri-publik">
          <small style="color: #64748b;">Halaman akan diakses via <code>page.php?slug=...</code></small>
        </div>

        <div id="menu_field_url" class="form-group" style="display: none;">
          <label style="font-weight: 700; color: #334155;">Alamat URL Tujuan</label>
          <input type="text" id="menu_form_url" class="form-control" placeholder="https://... atau namafile.php">
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label style="font-weight: 700; color: #334155;">Target Tautan</label>
              <select id="menu_form_target" class="form-control">
                <option value="_self">Buka di Tab Sama (_self)</option>
                <option value="_blank">Buka di Tab Baru (_blank)</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label style="font-weight: 700; color: #334155;">Status</label>
              <select id="menu_form_status" class="form-control">
                <option value="1">Aktif / Tampilkan</option>
                <option value="0">Disembunyikan</option>
              </select>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px;">
        <button type="button" class="btn-modern-action btn-modern-ghost" data-dismiss="modal">Batal</button>
        <button type="button" class="btn-modern-action btn-modern-accent" onclick="submitMenuForm()">
          <i class="fa fa-save"></i> <span>Simpan Menu</span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah / Edit Sub-Menu -->
<div class="modal fade" id="modalSubmenu" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
      <div class="modal-header" style="background: #006316; color: #ffffff;">
        <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 1;">&times;</button>
        <h4 class="modal-title" id="modalSubmenuTitle" style="font-weight: 700;">Tambah Sub-Menu</h4>
      </div>
      <div class="modal-body" style="padding: 25px;">
        <input type="hidden" id="submenu_parent_id">
        <input type="hidden" id="submenu_form_id">

        <div style="background: #f1f5f9; border: 1px solid #e2e8f0; padding: 10px 14px; border-radius: 6px; margin-bottom: 15px; font-size: 13px;">
          Induk Menu: <strong id="submenu_parent_name" style="color: #006316;"></strong>
        </div>

        <div class="form-group">
          <label style="font-weight: 700; color: #334155;">Judul Sub-Menu <span style="color: #dc2626;">*</span></label>
          <input type="text" id="submenu_form_title" class="form-control" placeholder="Contoh: Visi & Misi, Maklumat, dll..." required>
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label style="font-weight: 700; color: #334155;">Tipe Sub-Menu</label>
              <select id="submenu_form_type" class="form-control" onchange="toggleSubmenuFormFields()">
                <option value="page">Halaman Dinamis (Isi Konten)</option>
                <option value="link">Tautan URL / Link Khusus</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label style="font-weight: 700; color: #334155;">Urutan Posisi</label>
              <input type="number" id="submenu_form_order" class="form-control" value="1" min="1">
            </div>
          </div>
        </div>

        <div id="submenu_field_slug" class="form-group">
          <label style="font-weight: 700; color: #334155;">Slug Halaman (Otomatis jika kosong)</label>
          <input type="text" id="submenu_form_slug" class="form-control" placeholder="contoh: visi-misi">
          <small style="color: #64748b;">Halaman akan diakses via <code>page.php?slug=...</code></small>
        </div>

        <div id="submenu_field_url" class="form-group" style="display: none;">
          <label style="font-weight: 700; color: #334155;">Alamat URL Tujuan</label>
          <input type="text" id="submenu_form_url" class="form-control" placeholder="https://... atau namafile.php">
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label style="font-weight: 700; color: #334155;">Target Tautan</label>
              <select id="submenu_form_target" class="form-control">
                <option value="_self">Buka di Tab Sama (_self)</option>
                <option value="_blank">Buka di Tab Baru (_blank)</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label style="font-weight: 700; color: #334155;">Status</label>
              <select id="submenu_form_status" class="form-control">
                <option value="1">Aktif / Tampilkan</option>
                <option value="0">Disembunyikan</option>
              </select>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px;">
        <button type="button" class="btn-modern-action btn-modern-ghost" data-dismiss="modal">Batal</button>
        <button type="button" class="btn-modern-action btn-modern-accent" onclick="submitSubmenuForm()">
          <i class="fa fa-save"></i> <span>Simpan Sub-Menu</span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah / Edit Infografis (Unggah Manual) -->
<div class="modal fade" id="modalInfografis" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
      <div class="modal-header" style="background: #006316; color: #ffffff;">
        <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 1;">&times;</button>
        <h4 class="modal-title" id="modalInfografisTitle" style="font-weight: 700;">Tambah Infografis Manual</h4>
      </div>
      <div class="modal-body" style="padding: 22px 25px;">
        <input type="hidden" id="info_form_id">
        <input type="hidden" id="info_form_existing_img">

        <div class="form-group">
          <label style="font-weight: 700; color: #334155; margin-bottom: 6px;">
            Pilih Berkas Gambar Poster <span style="color: #dc2626;">*</span>
            <span style="color: #64748b; font-weight: 400; font-size: 11px;">(JPG, PNG, WEBP maks 5MB)</span>
          </label>
          <input type="file" id="info_form_file" class="form-control" accept="image/*" onchange="previewInfografisUpload(this)" style="padding: 6px 10px; height: auto;">
        </div>

        <!-- Wadah Pratinjau Gambar -->
        <div id="info_preview_wrap" class="form-group" style="display: none; margin-bottom: 16px;">
          <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px; text-align: center;">
            <img id="info_preview_img" src="" alt="Pratinjau" style="max-height: 200px; max-width: 100%; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
          </div>
        </div>

        <div class="form-group">
          <label style="font-weight: 700; color: #334155; margin-bottom: 6px;">Judul / Keterangan Infografis <span style="color: #dc2626;">*</span></label>
          <input type="text" id="info_form_title" class="form-control" placeholder="Contoh: Peringatan Hari Besar Keagamaan" required style="border-radius: 6px; border: 1px solid #cbd5e1;">
        </div>

        <div class="form-group">
          <label style="font-weight: 700; color: #334155; margin-bottom: 6px;">Tautan Tujuan Saat Diklik <span style="color: #64748b; font-weight: 400; font-size: 11px;">(Opsional)</span></label>
          <input type="text" id="info_form_link" class="form-control" placeholder="https://kaltara.kemenag.go.id atau tautan berita" style="border-radius: 6px; border: 1px solid #cbd5e1;">
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="form-group" style="margin-bottom: 0;">
              <label style="font-weight: 700; color: #334155; margin-bottom: 6px;">Urutan Tampilan</label>
              <input type="number" id="info_form_order" class="form-control" value="1" min="1" style="border-radius: 6px; border: 1px solid #cbd5e1;">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group" style="margin-bottom: 0;">
              <label style="font-weight: 700; color: #334155; margin-bottom: 6px;">Status Publikasi</label>
              <select id="info_form_status" class="form-control" style="border-radius: 6px; border: 1px solid #cbd5e1;">
                <option value="1">Tayang di Slider</option>
                <option value="0">Draf (Disembunyikan)</option>
              </select>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px;">
        <button type="button" class="btn-modern-action btn-modern-ghost" data-dismiss="modal">Batal</button>
        <button type="button" id="btnSubmitInfografis" class="btn-modern-action btn-modern-accent" onclick="submitInfografisForm()">
          <i class="fa fa-save"></i> <span>Simpan Infografis</span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah / Edit Agenda Pimpinan -->
<div class="modal fade" id="modalAgenda" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document" style="max-width: 720px;">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
      <form action="index.php?tab=agenda" method="POST">
        <input type="hidden" name="action_type" id="agenda_form_action" value="save_agenda">
        <input type="hidden" name="agenda_id" id="agenda_form_id" value="">

        <div class="modal-header" style="background: #006316; color: #ffffff; padding: 16px 20px;">
          <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 1;">&times;</button>
          <h4 class="modal-title" id="modalAgendaTitle" style="font-weight: 700; font-family: 'Oswald', sans-serif; font-size: 18px;">
            <i class="fa fa-calendar-plus-o"></i> Tambah Agenda Pimpinan Baru
          </h4>
        </div>

        <div class="modal-body" style="padding: 24px;">
          <div class="form-group">
            <label style="font-weight: 700; color: #334155;">Judul Kegiatan / Agenda <span style="color: #dc2626;">*</span></label>
            <input type="text" name="judul" id="agenda_judul" class="form-control" placeholder="Contoh: Rapat Koordinasi Evaluasi Layanan Informasi Publik" required style="border-radius: 6px; border: 1px solid #cbd5e1;">
          </div>

          <div class="row">
            <div class="col-md-4">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Tanggal Kegiatan <span style="color: #dc2626;">*</span></label>
                <input type="date" name="tanggal" id="agenda_tanggal" class="form-control" value="<?php echo date('Y-m-d'); ?>" required style="border-radius: 6px; border: 1px solid #cbd5e1;">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Jam Mulai (WITA) <span style="color: #dc2626;">*</span></label>
                <input type="time" name="jam_mulai" id="agenda_jam_mulai" class="form-control" value="09:00" required style="border-radius: 6px; border: 1px solid #cbd5e1;">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Jam Selesai (WITA) <span style="color: #dc2626;">*</span></label>
                <input type="time" name="jam_selesai" id="agenda_jam_selesai" class="form-control" value="11:30" required style="border-radius: 6px; border: 1px solid #cbd5e1;">
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Pimpinan yang Menghadiri <span style="color: #dc2626;">*</span></label>
                <input type="text" name="pimpinan" id="agenda_pimpinan" list="listPimpinan" class="form-control" placeholder="Ketik atau pilih nama/jabatan..." required style="border-radius: 6px; border: 1px solid #cbd5e1;">
                <datalist id="listPimpinan">
                  <option value="Kepala Kantor Wilayah Kemenag Kaltara">
                  <option value="Kepala Bagian Tata Usaha">
                  <option value="Kepala Bidang Bimas Islam">
                  <option value="Kepala Bidang Pendidikan Islam">
                  <option value="Kepala Bidang Haji & Bimas Islam">
                  <option value="Pembimas Kristen">
                  <option value="Pembimas Katolik">
                  <option value="Pembimas Hindu">
                  <option value="Pembimas Buddha">
                  <option value="Tim PPID Kanwil Kemenag Kaltara">
                </datalist>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Tempat / Lokasi Kegiatan <span style="color: #dc2626;">*</span></label>
                <input type="text" name="lokasi" id="agenda_lokasi" class="form-control" placeholder="Contoh: Aula Utama Kanwil Kemenag Kaltara" required style="border-radius: 6px; border: 1px solid #cbd5e1;">
              </div>
            </div>
          </div>

          <div class="form-group">
            <label style="font-weight: 700; color: #334155;">Keterangan / Catatan Agenda <span style="color: #64748b; font-weight: 400; font-size: 11px;">(Opsional)</span></label>
            <textarea name="keterangan" id="agenda_keterangan" class="form-control" rows="3" placeholder="Informasi tambahan peserta rapat, disposisi, atau maklumat penting..." style="border-radius: 6px; border: 1px solid #cbd5e1;"></textarea>
          </div>

          <div class="form-group" style="margin-bottom: 0;">
            <label style="font-weight: 700; color: #334155;">Status Kegiatan</label>
            <select name="status" id="agenda_status" class="form-control" style="border-radius: 6px; border: 1px solid #cbd5e1;">
              <option value="Terjadwal" selected>Terjadwal</option>
              <option value="Dibatalkan">Dibatalkan</option>
            </select>
            <small style="color: #64748b; font-size: 11px; margin-top: 4px; display: block;">
              <i class="fa fa-info-circle" style="color: #006316;"></i> Catatan: Status <strong>Sedang Berlangsung</strong> dan <strong>Selesai</strong> akan diperbarui otomatis oleh sistem saat memasuki waktu kegiatan (WITA).
            </small>
          </div>
        </div>

        <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px;">
          <button type="button" class="btn-modern-action btn-modern-ghost" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn-modern-action btn-modern-accent">
            <i class="fa fa-save"></i> <span id="btnAgendaSubmitText">Simpan Agenda</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Tambah & Ubah Pejabat -->
<div class="modal fade" id="modalStatusPejabat" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document" style="max-width: 540px;">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
      <form action="index.php?tab=pejabat" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action_type" id="pejabat_form_action" value="save_pejabat">
        <input type="hidden" name="pejabat_id" id="pejabat_edit_id" value="">

        <div class="modal-header" style="background: #006316; color: #ffffff; padding: 16px 20px;">
          <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 1;">&times;</button>
          <h4 class="modal-title" id="modalPejabatTitle" style="font-weight: 700; font-family: 'Oswald', sans-serif; font-size: 18px;">
            <i class="fa fa-user-circle"></i> Ubah Status Kehadiran Pejabat
          </h4>
        </div>

        <div class="modal-body" style="padding: 20px;">
          <div class="form-group">
            <label style="font-weight: 700; color: #334155;">Nama Lengkap & Gelar <span style="color: #dc2626;">*</span></label>
            <input type="text" name="nama" id="pejabat_edit_nama" class="form-control" required placeholder="Contoh: H. Muh. Saleh, S.Ag., M.Pd.I." style="border-radius: 6px; border: 1px solid #cbd5e1;">
          </div>

          <div class="form-group">
            <label style="font-weight: 700; color: #334155;">Jabatan / Bidang <span style="color: #dc2626;">*</span></label>
            <input type="text" name="jabatan" id="pejabat_edit_jabatan" class="form-control" required placeholder="Contoh: Kepala Bidang Bimas Islam" style="border-radius: 6px; border: 1px solid #cbd5e1;">
          </div>

          <div class="form-group">
            <label style="font-weight: 700; color: #334155;">Foto Profil Pejabat <span style="color: #64748b; font-weight: 400; font-size: 11px;">(Opsional, format JPG, PNG, WEBP)</span></label>
            <div style="display: flex; align-items: center; gap: 12px; margin-top: 4px;">
              <div id="pejabat_foto_preview_box" style="width: 64px; height: 64px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 2px solid #cbd5e1; flex-shrink: 0;">
                <i class="fa fa-user" id="pejabat_foto_placeholder_icon" style="font-size: 28px; color: #94a3b8;"></i>
                <img id="pejabat_foto_preview_img" src="" alt="Preview" style="width: 100%; height: 100%; object-fit: cover; display: none;">
              </div>
              <div style="flex: 1;">
                <input type="file" name="foto" id="pejabat_edit_foto" class="form-control" accept="image/jpeg,image/png,image/webp,image/jpg" style="border-radius: 6px; border: 1px solid #cbd5e1; font-size: 12px;" onchange="previewPejabatFoto(this);">
                <input type="hidden" name="existing_foto" id="pejabat_existing_foto" value="">
                <small style="color: #64748b; font-size: 11px; margin-top: 3px; display: block;">Biarkan kosong jika tidak ingin mengubah foto atau tetap menggunakan inisial nama.</small>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label style="font-weight: 700; color: #334155;">Status Kehadiran Hari Ini <span style="color: #dc2626;">*</span></label>
            <select name="status" id="pejabat_edit_status" class="form-control" required style="border-radius: 6px; border: 1px solid #cbd5e1;">
              <option value="Di Kantor">Di Kantor (Hadir di Lingkungan Kantor)</option>
              <option value="Dinas Luar">Dinas Luar (Tugas Luar Kantor / Daerah)</option>
              <option value="Cuti / Izin">Cuti / Izin (Tidak di Tempat)</option>
            </select>
          </div>

          <div class="form-group" style="margin-bottom: 0;">
            <label style="font-weight: 700; color: #334155;">Keterangan Lokasi / Agenda Kegiatan <span style="color: #64748b; font-weight: 400; font-size: 11px;">(Opsional)</span></label>
            <input type="text" name="keterangan" id="pejabat_edit_keterangan" class="form-control" placeholder="Contoh: Monitoring Layanan KUA di Tanjung Palas" style="border-radius: 6px; border: 1px solid #cbd5e1;">
            <small style="color: #64748b; font-size: 11px; margin-top: 4px; display: block;">Keterangan ini otomatis tampil pada kartu pejabat di halaman publik <strong>agenda.php</strong> saat status Dinas Luar.</small>
          </div>
        </div>

        <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px;">
          <button type="button" class="btn-modern-action btn-modern-ghost" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn-modern-action btn-modern-accent">
            <i class="fa fa-save"></i> <span id="btnPejabatSubmitText">Simpan Data</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if (ppid_is_super_admin()): ?>
<!-- Modal Tambah Pengguna Admin Baru -->
<div class="modal fade" id="modalAddUser" tabindex="-1" role="dialog" aria-labelledby="modalAddUserTitle">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
      <form action="index.php?tab=pengguna" method="POST">
        <input type="hidden" name="action_type" value="add_user">

        <div class="modal-header" style="background: #006316; color: #ffffff; padding: 16px 20px;">
          <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 1;">&times;</button>
          <h4 class="modal-title" id="modalAddUserTitle" style="font-weight: 700; font-family: 'Oswald', sans-serif; font-size: 18px;">
            <i class="fa fa-user-plus"></i> Tambah Pengguna Admin Baru
          </h4>
        </div>

        <div class="modal-body" style="padding: 24px;">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Username Akun <span style="color: #dc2626;">*</span></label>
                <input type="text" name="username" class="form-control" placeholder="Contoh: admin_humas" required pattern="[a-zA-Z0-9_\.\-]+" title="Hanya huruf, angka, titik, strip, dan garis bawah" style="border-radius: 6px; border: 1px solid #cbd5e1;">
                <small style="color: #64748b; font-size: 11px;">Digunakan untuk masuk login ke sistem. Tanpa spasi.</small>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Nama Lengkap / Jabatan <span style="color: #dc2626;">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="Contoh: Ahmad Fauzi (Staf Humas)" required style="border-radius: 6px; border: 1px solid #cbd5e1;">
                <small style="color: #64748b; font-size: 11px;">Nama ini akan ditampilkan pada header dashboard.</small>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Kata Sandi (Password) <span style="color: #dc2626;">*</span></label>
                <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6" style="border-radius: 6px; border: 1px solid #cbd5e1;">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Peran Pengguna</label>
                <select name="role" id="add_user_role" class="form-control" style="border-radius: 6px; border: 1px solid #cbd5e1;" onchange="handleRoleChange('add')">
                  <option value="SUB_ADMIN" selected>Sub-Admin / Petugas</option>
                  <option value="SUPER_ADMIN">Administrator Utama</option>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Status Akun</label>
                <select name="status" class="form-control" style="border-radius: 6px; border: 1px solid #cbd5e1;">
                  <option value="AKTIF" selected>AKTIF</option>
                  <option value="NONAKTIF">NONAKTIF</option>
                </select>
              </div>
            </div>
          </div>

          <div class="form-group" id="perm_section_add" style="margin-top: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
              <label style="font-weight: 700; color: #334155; margin-bottom: 0;">
                Penugasan Menu / Hak Akses Modul <span style="color: #dc2626;">*</span>
              </label>
              <div style="display: flex; gap: 6px;">
                <button type="button" class="btn btn-default btn-xs" onclick="selectAllPerms('add')" style="border-radius: 4px; font-weight: 600;">
                  <i class="fa fa-check-square-o"></i> Pilih Semua
                </button>
                <button type="button" class="btn btn-default btn-xs" onclick="deselectAllPerms('add')" style="border-radius: 4px; font-weight: 600;">
                  <i class="fa fa-square-o"></i> Hapus Semua
                </button>
              </div>
            </div>
            <p style="color: #64748b; font-size: 12px; margin-bottom: 12px;">
              Pilih satu atau beberapa menu yang diizinkan untuk diakses dan dikelola oleh admin ini:
            </p>

            <div class="row">
              <?php foreach ($availableModules as $mKey => $mInfo): ?>
                <div class="col-md-6" style="margin-bottom: 10px;">
                  <label style="display: flex; align-items: flex-start; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; cursor: pointer; transition: all 0.15s; margin-bottom: 0; font-weight: normal;">
                    <input type="checkbox" name="permissions[]" value="<?php echo $mKey; ?>" class="perm-cb-add" style="margin-top: 2px;">
                    <div>
                      <strong style="color: #0f172a; font-size: 13px; display: block;">
                        <i class="fa <?php echo $mInfo['icon']; ?>" style="color: #006316; margin-right: 4px;"></i>
                        <?php echo htmlspecialchars($mInfo['name']); ?>
                      </strong>
                      <span style="color: #64748b; font-size: 11px; line-height: 1.3; display: block; margin-top: 2px;">
                        <?php echo htmlspecialchars($mInfo['desc']); ?>
                      </span>
                    </div>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div id="super_admin_note_add" style="display: none; background: #fef3c7; border: 1px solid #fde68a; border-radius: 8px; padding: 12px 16px; color: #92400e; font-size: 13px; margin-top: 10px;">
            <i class="fa fa-info-circle" style="font-size: 15px; margin-right: 4px;"></i>
            <strong>Akun Administrator Utama:</strong> Memiliki akses penuh secara default ke seluruh modul sistem (termasuk menu Pengguna).
          </div>
        </div>

        <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px;">
          <button type="button" class="btn-modern-action btn-modern-ghost" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn-modern-action btn-modern-accent">
            <i class="fa fa-save"></i> <span>Simpan Pengguna Baru</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit Pengguna Admin -->
<div class="modal fade" id="modalEditUser" tabindex="-1" role="dialog" aria-labelledby="modalEditUserTitle">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
      <form action="index.php?tab=pengguna" method="POST">
        <input type="hidden" name="action_type" value="update_user">
        <input type="hidden" name="user_id" id="edit_user_id">
        <input type="hidden" name="role" id="edit_user_role">

        <div class="modal-header" style="background: #006316; color: #ffffff; padding: 16px 20px;">
          <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 1;">&times;</button>
          <h4 class="modal-title" id="modalEditUserTitle" style="font-weight: 700; font-family: 'Oswald', sans-serif; font-size: 18px;">
            <i class="fa fa-pencil-square-o"></i> Edit Pengguna & Hak Akses
          </h4>
        </div>

        <div class="modal-body" style="padding: 24px;">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Username Akun</label>
                <input type="text" id="edit_user_username" class="form-control" readonly style="border-radius: 6px; border: 1px solid #cbd5e1; background: #f1f5f9; color: #64748b; font-family: monospace;">
                <small style="color: #64748b; font-size: 11px;">Username tidak dapat diubah setelah dibuat.</small>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Nama Lengkap / Jabatan <span style="color: #dc2626;">*</span></label>
                <input type="text" name="name" id="edit_user_name" class="form-control" required style="border-radius: 6px; border: 1px solid #cbd5e1;">
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Kata Sandi Baru</label>
                <input type="password" name="new_password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah sandi" minlength="6" style="border-radius: 6px; border: 1px solid #cbd5e1;">
                <small style="color: #64748b; font-size: 11px;">Isi hanya jika ingin mengganti kata sandi akun ini (min 6 karakter).</small>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Peran Pengguna</label>
                <div id="edit_user_role_badge" style="margin-top: 6px;"></div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label style="font-weight: 700; color: #334155;">Status Akun</label>
                <select name="status" id="edit_user_status" class="form-control" style="border-radius: 6px; border: 1px solid #cbd5e1;">
                  <option value="AKTIF">AKTIF</option>
                  <option value="NONAKTIF">NONAKTIF</option>
                </select>
              </div>
            </div>
          </div>

          <div class="form-group" id="perm_section_edit" style="margin-top: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
              <label style="font-weight: 700; color: #334155; margin-bottom: 0;">
                Penugasan Menu / Hak Akses Modul <span style="color: #dc2626;">*</span>
              </label>
              <div style="display: flex; gap: 6px;" id="perm_buttons_edit">
                <button type="button" class="btn btn-default btn-xs" onclick="selectAllPerms('edit')" style="border-radius: 4px; font-weight: 600;">
                  <i class="fa fa-check-square-o"></i> Pilih Semua
                </button>
                <button type="button" class="btn btn-default btn-xs" onclick="deselectAllPerms('edit')" style="border-radius: 4px; font-weight: 600;">
                  <i class="fa fa-square-o"></i> Hapus Semua
                </button>
              </div>
            </div>
            <p style="color: #64748b; font-size: 12px; margin-bottom: 12px;">
              Tentukan modul yang dapat diakses oleh admin ini:
            </p>

            <div class="row">
              <?php foreach ($availableModules as $mKey => $mInfo): ?>
                <div class="col-md-6" style="margin-bottom: 10px;">
                  <label style="display: flex; align-items: flex-start; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; cursor: pointer; transition: all 0.15s; margin-bottom: 0; font-weight: normal;">
                    <input type="checkbox" name="permissions[]" value="<?php echo $mKey; ?>" id="perm_edit_<?php echo $mKey; ?>" class="perm-cb-edit" style="margin-top: 2px;">
                    <div>
                      <strong style="color: #0f172a; font-size: 13px; display: block;">
                        <i class="fa <?php echo $mInfo['icon']; ?>" style="color: #006316; margin-right: 4px;"></i>
                        <?php echo htmlspecialchars($mInfo['name']); ?>
                      </strong>
                      <span style="color: #64748b; font-size: 11px; line-height: 1.3; display: block; margin-top: 2px;">
                        <?php echo htmlspecialchars($mInfo['desc']); ?>
                      </span>
                    </div>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div id="super_admin_note_edit" style="display: none; background: #fef3c7; border: 1px solid #fde68a; border-radius: 8px; padding: 12px 16px; color: #92400e; font-size: 13px; margin-top: 10px;">
            <i class="fa fa-info-circle" style="font-size: 15px; margin-right: 4px;"></i>
            <strong>Akun Administrator Utama:</strong> Memiliki akses penuh secara default ke seluruh modul sistem. Status dan hak akses Super Admin dikunci demi keamanan sistem.
          </div>
        </div>

        <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px;">
          <button type="button" class="btn-modern-action btn-modern-ghost" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn-modern-action btn-modern-accent">
            <i class="fa fa-save"></i> <span>Perbarui Data Pengguna</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>


<script src="../assets/js/jquery.min.js"></script>
<script src="../assets/js/bootstrap.min.js"></script>

<script>
function previewPejabatFoto(input) {
  if (input.files && input.files[0]) {
    var reader = new FileReader();
    reader.onload = function(e) {
      $('#pejabat_foto_preview_img').attr('src', e.target.result).show();
      $('#pejabat_foto_placeholder_icon').hide();
    };
    reader.readAsDataURL(input.files[0]);
  }
}

function openAddPejabatModal() {
  $('#pejabat_form_action').val('save_pejabat');
  $('#pejabat_edit_id').val('');
  $('#pejabat_edit_nama').val('');
  $('#pejabat_edit_jabatan').val('');
  $('#pejabat_edit_status').val('Di Kantor');
  $('#pejabat_edit_keterangan').val('');
  $('#pejabat_existing_foto').val('');
  $('#pejabat_edit_foto').val('');
  $('#pejabat_foto_preview_img').attr('src', '').hide();
  $('#pejabat_foto_placeholder_icon').show();
  $('#modalPejabatTitle').html('<i class="fa fa-user-plus"></i> Tambah Pejabat Baru');
  $('#btnPejabatSubmitText').text('Simpan Pejabat');
  $('#modalStatusPejabat').modal('show');
}

function handleEditStatusPejabat(pejabat) {
  if (!pejabat) return;
  $('#pejabat_form_action').val('save_pejabat');
  $('#pejabat_edit_id').val(pejabat.id || '');
  $('#pejabat_edit_nama').val(pejabat.nama || '');
  $('#pejabat_edit_jabatan').val(pejabat.jabatan || '');
  $('#pejabat_edit_status').val(pejabat.status || 'Di Kantor');
  $('#pejabat_edit_keterangan').val(pejabat.keterangan || '');
  $('#pejabat_existing_foto').val(pejabat.foto || '');
  $('#pejabat_edit_foto').val('');
  if (pejabat.foto) {
    $('#pejabat_foto_preview_img').attr('src', '../' + pejabat.foto.replace(/^\/+/, '')).show();
    $('#pejabat_foto_placeholder_icon').hide();
  } else {
    $('#pejabat_foto_preview_img').attr('src', '').hide();
    $('#pejabat_foto_placeholder_icon').show();
  }
  $('#modalPejabatTitle').html('<i class="fa fa-pencil-square-o"></i> Ubah Data & Status Kehadiran Pejabat');
  $('#btnPejabatSubmitText').text('Simpan Perubahan');
  $('#modalStatusPejabat').modal('show');
}

function openAddAgendaModal() {
  var actionEl = document.getElementById('agenda_form_action');
  if (actionEl) actionEl.value = 'save_agenda';
  var idEl = document.getElementById('agenda_form_id');
  if (idEl) idEl.value = '';
  var titleEl = document.getElementById('modalAgendaTitle');
  if (titleEl) titleEl.innerHTML = '<i class="fa fa-calendar-plus-o"></i> Tambah Agenda Pimpinan Baru';
  var btnTextEl = document.getElementById('btnAgendaSubmitText');
  if (btnTextEl) btnTextEl.textContent = 'Simpan Agenda';
  
  var judulEl = document.getElementById('agenda_judul');
  if (judulEl) judulEl.value = '';
  var tglEl = document.getElementById('agenda_tanggal');
  if (tglEl) tglEl.value = '<?php echo date('Y-m-d'); ?>';
  var jmMulaiEl = document.getElementById('agenda_jam_mulai');
  if (jmMulaiEl) jmMulaiEl.value = '09:00';
  var jmSelesaiEl = document.getElementById('agenda_jam_selesai');
  if (jmSelesaiEl) jmSelesaiEl.value = '11:30';
  var pimpinanEl = document.getElementById('agenda_pimpinan');
  if (pimpinanEl) pimpinanEl.value = 'Kepala Kantor Wilayah Kemenag Kaltara';
  var lokasiEl = document.getElementById('agenda_lokasi');
  if (lokasiEl) lokasiEl.value = 'Aula Utama Kanwil Kemenag Kaltara';
  var ketEl = document.getElementById('agenda_keterangan');
  if (ketEl) ketEl.value = '';
  var statusEl = document.getElementById('agenda_status');
  if (statusEl) statusEl.value = 'Terjadwal';

  $('#modalAgenda').modal('show');
}

function handleEditAgenda(btn) {
  try {
    var raw = btn.getAttribute('data-agenda');
    if (!raw) return;
    var data = JSON.parse(raw);
    openEditAgendaModal(data);
  } catch (e) {
    console.error('Error parsing agenda data:', e);
  }
}

function openEditAgendaModal(data) {
  if (!data) return;
  var actionEl = document.getElementById('agenda_form_action');
  if (actionEl) actionEl.value = 'update_agenda';
  var idEl = document.getElementById('agenda_form_id');
  if (idEl) idEl.value = data.id || '';
  var titleEl = document.getElementById('modalAgendaTitle');
  if (titleEl) titleEl.innerHTML = '<i class="fa fa-pencil"></i> Edit Agenda Pimpinan';
  var btnTextEl = document.getElementById('btnAgendaSubmitText');
  if (btnTextEl) btnTextEl.textContent = 'Perbarui Agenda';

  var judulEl = document.getElementById('agenda_judul');
  if (judulEl) judulEl.value = data.judul || '';
  var tglEl = document.getElementById('agenda_tanggal');
  if (tglEl) tglEl.value = data.tanggal || '';
  var jmMulaiEl = document.getElementById('agenda_jam_mulai');
  if (jmMulaiEl) jmMulaiEl.value = data.jam_mulai || '09:00';
  var jmSelesaiEl = document.getElementById('agenda_jam_selesai');
  if (jmSelesaiEl) jmSelesaiEl.value = data.jam_selesai || '11:30';
  var pimpinanEl = document.getElementById('agenda_pimpinan');
  if (pimpinanEl) pimpinanEl.value = data.pimpinan || '';
  var lokasiEl = document.getElementById('agenda_lokasi');
  if (lokasiEl) lokasiEl.value = data.lokasi || '';
  var ketEl = document.getElementById('agenda_keterangan');
  if (ketEl) ketEl.value = data.keterangan || '';
  var statusEl = document.getElementById('agenda_status');
  if (statusEl) statusEl.value = (data.status === 'Dibatalkan') ? 'Dibatalkan' : 'Terjadwal';

  $('#modalAgenda').modal('show');
}
function openUpdateModal(data) {
  document.getElementById('modal_regNo').value = data.regNo;
  document.getElementById('modal_display_regNo').textContent = data.regNo;
  document.getElementById('modal_display_name').textContent = data.name + ' (NIK: ' + (data.nik || '-') + ')';
  document.getElementById('modal_status').value = (data.status || 'PENDING').toUpperCase();
  document.getElementById('modal_statusNotes').value = data.statusNotes || '';
  $('#modalUpdatePermohonan').modal('show');
}

var currentImgPosPercent = 50;
var currentImgFit = 'cover';

function applyImagePosition(percent) {
  percent = parseInt(percent, 10);
  if (isNaN(percent)) percent = 50;
  percent = Math.max(0, Math.min(100, percent));
  currentImgPosPercent = percent;

  var img = document.getElementById('preview-img-display');
  if (img) {
    img.style.objectPosition = 'center ' + percent + '%';
  }
  var slider = document.getElementById('img-pos-slider');
  if (slider) {
    slider.value = percent;
  }
  var badge = document.getElementById('pos-display-badge');
  if (badge) {
    badge.textContent = 'Posisi: ' + percent + '%';
  }
}

function applyImageFit(fit) {
  currentImgFit = (fit === 'contain') ? 'contain' : 'cover';
  var img = document.getElementById('preview-img-display');
  if (img) {
    img.style.objectFit = currentImgFit;
  }
  var btnCover = document.getElementById('btn-fit-cover');
  var btnContain = document.getElementById('btn-fit-contain');
  if (btnCover && btnContain) {
    if (currentImgFit === 'cover') {
      btnCover.className = 'btn btn-success btn-xs';
      btnCover.style.background = '#006316';
      btnCover.style.borderColor = '#006316';
      btnCover.style.color = '#ffffff';
      btnCover.style.fontWeight = '700';

      btnContain.className = 'btn btn-default btn-xs';
      btnContain.style.background = '';
      btnContain.style.borderColor = '';
      btnContain.style.color = '';
      btnContain.style.fontWeight = '600';
    } else {
      btnContain.className = 'btn btn-success btn-xs';
      btnContain.style.background = '#006316';
      btnContain.style.borderColor = '#006316';
      btnContain.style.color = '#ffffff';
      btnContain.style.fontWeight = '700';

      btnCover.className = 'btn btn-default btn-xs';
      btnCover.style.background = '';
      btnCover.style.borderColor = '';
      btnCover.style.color = '';
      btnCover.style.fontWeight = '600';
    }
  }
}

document.addEventListener('DOMContentLoaded', function() {
  var frameBox = document.getElementById('img-frame-box');
  if (!frameBox) return;

  var isDragging = false;
  var startY = 0;
  var startPos = 50;

  frameBox.addEventListener('mousedown', function(e) {
    if (e.button !== 0) return;
    isDragging = true;
    startY = e.clientY;
    startPos = currentImgPosPercent;
    frameBox.style.cursor = 'grabbing';
    e.preventDefault();
  });

  window.addEventListener('mousemove', function(e) {
    if (!isDragging) return;
    var deltaY = e.clientY - startY;
    var newPos = Math.round(startPos - (deltaY * 0.4));
    newPos = Math.max(0, Math.min(100, newPos));
    applyImagePosition(newPos);
  });

  window.addEventListener('mouseup', function() {
    if (isDragging) {
      isDragging = false;
      frameBox.style.cursor = 'ns-resize';
    }
  });

  frameBox.addEventListener('touchstart', function(e) {
    if (e.touches.length === 1) {
      isDragging = true;
      startY = e.touches[0].clientY;
      startPos = currentImgPosPercent;
    }
  }, { passive: true });

  window.addEventListener('touchmove', function(e) {
    if (!isDragging || e.touches.length !== 1) return;
    var deltaY = e.touches[0].clientY - startY;
    var newPos = Math.round(startPos - (deltaY * 0.4));
    newPos = Math.max(0, Math.min(100, newPos));
    applyImagePosition(newPos);
  }, { passive: true });

  window.addEventListener('touchend', function() {
    isDragging = false;
  });
});

function fetchNewsFromUrl() {
  var url = document.getElementById('kemenag_url').value.trim();
  if (!url) {
    alert('Silakan masukkan tautan URL berita terlebih dahulu.');
    return;
  }

  var btn = document.getElementById('btn-fetch-news');
  var icon = document.getElementById('fetch-icon');
  btn.disabled = true;
  icon.className = 'fa fa-spinner fa-spin';

  $.ajax({
    url: 'api_news.php',
    type: 'POST',
    data: { action: 'scrape', url: url },
    dataType: 'json',
    success: function(res) {
      btn.disabled = false;
      icon.className = 'fa fa-cloud-download';

      if (res.success) {
        document.getElementById('preview-img-display').src = res.img;
        document.getElementById('edit-img-url').value = res.img;
        document.getElementById('edit-title').value = res.title;
        document.getElementById('edit-date').value = res.published_at;
        document.getElementById('edit-link').value = res.link;
        document.getElementById('edit-preview').value = res.preview;

        applyImagePosition(50);
        applyImageFit('cover');

        document.getElementById('preview-container').style.display = 'block';
        document.getElementById('preview-container').scrollIntoView({ behavior: 'smooth' });
      } else {
        alert(res.message || 'Gagal menarik data dari link tersebut.');
      }
    },
    error: function() {
      btn.disabled = false;
      icon.className = 'fa fa-cloud-download';
      alert('Terjadi kendala saat menghubungi server scraping.');
    }
  });
}

function saveScrapedNews() {
  var data = {
    action: 'save',
    title: document.getElementById('edit-title').value.trim(),
    img: document.getElementById('edit-img-url').value.trim(),
    published_at: document.getElementById('edit-date').value.trim(),
    link: document.getElementById('edit-link').value.trim(),
    preview: document.getElementById('edit-preview').value.trim(),
    img_position: 'center ' + currentImgPosPercent + '%',
    img_fit: currentImgFit
  };

  if (!data.title || !data.link) {
    alert('Judul dan tautan berita tidak boleh kosong.');
    return;
  }

  $.ajax({
    url: 'api_news.php',
    type: 'POST',
    data: data,
    dataType: 'json',
    success: function(res) {
      if (res.success) {
        alert(res.message || 'Berita berhasil dipublikasikan!');
        window.location.href = 'index.php?tab=berita';
      } else {
        alert(res.message || 'Gagal menyimpan berita.');
      }
    },
    error: function() {
      alert('Terjadi kesalahan jaringan.');
    }
  });
}


function toggleMenuAccordion(menuId) {
  var $body = $('#menu-body-' + menuId);
  var $card = $('#card-' + menuId);

  if ($body.is(':visible')) {
    $body.slideUp(200);
    $card.removeClass('is-expanded');
  } else {
    $body.slideDown(200);
    $card.addClass('is-expanded');
  }
  updateToggleAllButtonState();
}

var allMenusExpanded = false;
function toggleAllAccordions() {
  allMenusExpanded = !allMenusExpanded;
  if (allMenusExpanded) {
    $('.menu-tree-body').slideDown(200);
    $('.menu-tree-card.has-accordion').addClass('is-expanded');
    $('#icon-toggle-all').removeClass('fa-expand').addClass('fa-compress');
    $('#text-toggle-all').text('Tutup Semua');
  } else {
    $('.menu-tree-body').slideUp(200);
    $('.menu-tree-card.has-accordion').removeClass('is-expanded');
    $('#icon-toggle-all').removeClass('fa-compress').addClass('fa-expand');
    $('#text-toggle-all').text('Buka Semua');
  }
}

function updateToggleAllButtonState() {
  setTimeout(function() {
    var total = $('.menu-tree-body').length;
    var visible = $('.menu-tree-body:visible').length;
    if (visible === total && total > 0) {
      allMenusExpanded = true;
      $('#icon-toggle-all').removeClass('fa-expand').addClass('fa-compress');
      $('#text-toggle-all').text('Tutup Semua');
    } else {
      allMenusExpanded = false;
      $('#icon-toggle-all').removeClass('fa-compress').addClass('fa-expand');
      $('#text-toggle-all').text('Buka Semua');
    }
  }, 220);
}

function openAddMenuModal() {
  document.getElementById('modalMenuTitle').textContent = 'Tambah Menu Utama';
  document.getElementById('menu_form_id').value = '';
  document.getElementById('menu_form_title').value = '';
  document.getElementById('menu_form_type').value = 'dropdown';
  document.getElementById('menu_form_order').value = '<?php echo count($navMenusAdmin) + 1; ?>';
  document.getElementById('menu_form_slug').value = '';
  document.getElementById('menu_form_url').value = '';
  document.getElementById('menu_form_target').value = '_self';
  document.getElementById('menu_form_status').value = '1';
  toggleMenuFormFields();
  $('#modalMenu').modal('show');
}

function openEditMenuModal(data) {
  document.getElementById('modalMenuTitle').textContent = 'Edit Menu Utama: ' + (data.title || '');
  document.getElementById('menu_form_id').value = data.id || '';
  document.getElementById('menu_form_title').value = data.title || '';
  document.getElementById('menu_form_type').value = data.type || 'dropdown';
  document.getElementById('menu_form_order').value = data.order || 1;
  document.getElementById('menu_form_slug').value = data.slug || '';
  document.getElementById('menu_form_url').value = data.url || '';
  document.getElementById('menu_form_target').value = data.target || '_self';
  document.getElementById('menu_form_status').value = (typeof data.status !== 'undefined') ? data.status : 1;
  toggleMenuFormFields();
  $('#modalMenu').modal('show');
}

function toggleMenuFormFields() {
  var type = document.getElementById('menu_form_type').value;
  var slugField = document.getElementById('menu_field_slug');
  var urlField = document.getElementById('menu_field_url');

  if (type === 'page') {
    slugField.style.display = 'block';
    urlField.style.display = 'none';
  } else if (type === 'link') {
    slugField.style.display = 'none';
    urlField.style.display = 'block';
  } else {
    slugField.style.display = 'none';
    urlField.style.display = 'none';
  }
}

function submitMenuForm() {
  var title = document.getElementById('menu_form_title').value.trim();
  if (!title) {
    alert('Judul menu utama tidak boleh kosong.');
    return;
  }

  var data = {
    action: 'save_menu',
    id: document.getElementById('menu_form_id').value.trim(),
    title: title,
    type: document.getElementById('menu_form_type').value,
    order: document.getElementById('menu_form_order').value,
    slug: document.getElementById('menu_form_slug').value.trim(),
    url: document.getElementById('menu_form_url').value.trim(),
    target: document.getElementById('menu_form_target').value,
    status: document.getElementById('menu_form_status').value
  };

  $.ajax({
    url: 'api_menu.php',
    type: 'POST',
    data: data,
    dataType: 'json',
    success: function(res) {
      if (res.success) {
        alert(res.message || 'Menu berhasil disimpan!');
        window.location.href = 'index.php?tab=menu';
      } else {
        alert(res.message || 'Gagal menyimpan menu.');
      }
    },
    error: function() {
      alert('Terjadi kesalahan jaringan.');
    }
  });
}

function deleteMenu(id, title) {
  if (!confirm('Apakah Anda yakin ingin menghapus menu utama "' + title + '" beserta seluruh sub-menunya?')) {
    return;
  }

  $.ajax({
    url: 'api_menu.php',
    type: 'POST',
    data: { action: 'delete_menu', id: id },
    dataType: 'json',
    success: function(res) {
      if (res.success) {
        alert(res.message || 'Menu berhasil dihapus.');
        window.location.href = 'index.php?tab=menu';
      } else {
        alert(res.message || 'Gagal menghapus menu.');
      }
    },
    error: function() {
      alert('Terjadi kesalahan jaringan.');
    }
  });
}

function openAddSubmenuModal(parentId, parentTitle) {
  var $body = $('#menu-body-' + parentId);
  var $card = $('#card-' + parentId);
  if ($body.length && !$body.is(':visible')) {
    $body.slideDown(200);
    $card.addClass('is-expanded');
    updateToggleAllButtonState();
  }

  document.getElementById('modalSubmenuTitle').textContent = 'Tambah Sub-Menu';
  document.getElementById('submenu_parent_id').value = parentId;
  document.getElementById('submenu_form_id').value = '';
  document.getElementById('submenu_parent_name').textContent = parentTitle || parentId;
  document.getElementById('submenu_form_title').value = '';
  document.getElementById('submenu_form_type').value = 'page';
  document.getElementById('submenu_form_order').value = 1;
  document.getElementById('submenu_form_slug').value = '';
  document.getElementById('submenu_form_url').value = '';
  document.getElementById('submenu_form_target').value = '_self';
  document.getElementById('submenu_form_status').value = '1';
  toggleSubmenuFormFields();
  $('#modalSubmenu').modal('show');
}

function openEditSubmenuModal(parentId, data) {
  document.getElementById('modalSubmenuTitle').textContent = 'Edit Sub-Menu: ' + (data.title || '');
  document.getElementById('submenu_parent_id').value = parentId;
  document.getElementById('submenu_form_id').value = data.id || '';
  document.getElementById('submenu_parent_name').textContent = 'Induk Menu (' + parentId + ')';
  document.getElementById('submenu_form_title').value = data.title || '';
  document.getElementById('submenu_form_type').value = data.type || 'page';
  document.getElementById('submenu_form_order').value = data.order || 1;
  document.getElementById('submenu_form_slug').value = data.slug || '';
  document.getElementById('submenu_form_url').value = data.url || '';
  document.getElementById('submenu_form_target').value = data.target || '_self';
  document.getElementById('submenu_form_status').value = (typeof data.status !== 'undefined') ? data.status : 1;
  toggleSubmenuFormFields();
  $('#modalSubmenu').modal('show');
}

function toggleSubmenuFormFields() {
  var type = document.getElementById('submenu_form_type').value;
  var slugField = document.getElementById('submenu_field_slug');
  var urlField = document.getElementById('submenu_field_url');

  if (type === 'page') {
    slugField.style.display = 'block';
    urlField.style.display = 'none';
  } else {
    slugField.style.display = 'none';
    urlField.style.display = 'block';
  }
}

function submitSubmenuForm() {
  var title = document.getElementById('submenu_form_title').value.trim();
  if (!title) {
    alert('Judul sub-menu tidak boleh kosong.');
    return;
  }

  var data = {
    action: 'save_submenu',
    parent_id: document.getElementById('submenu_parent_id').value.trim(),
    id: document.getElementById('submenu_form_id').value.trim(),
    title: title,
    type: document.getElementById('submenu_form_type').value,
    order: document.getElementById('submenu_form_order').value,
    slug: document.getElementById('submenu_form_slug').value.trim(),
    url: document.getElementById('submenu_form_url').value.trim(),
    target: document.getElementById('submenu_form_target').value,
    status: document.getElementById('submenu_form_status').value
  };

  $.ajax({
    url: 'api_menu.php',
    type: 'POST',
    data: data,
    dataType: 'json',
    success: function(res) {
      if (res.success) {
        alert(res.message || 'Sub-menu berhasil disimpan!');
        window.location.href = 'index.php?tab=menu';
      } else {
        alert(res.message || 'Gagal menyimpan sub-menu.');
      }
    },
    error: function() {
      alert('Terjadi kesalahan jaringan.');
    }
  });
}

function deleteSubmenu(parentId, id, title) {
  if (!confirm('Apakah Anda yakin ingin menghapus sub-menu "' + title + '"?')) {
    return;
  }

  $.ajax({
    url: 'api_menu.php',
    type: 'POST',
    data: { action: 'delete_submenu', parent_id: parentId, id: id },
    dataType: 'json',
    success: function(res) {
      if (res.success) {
        alert(res.message || 'Sub-menu berhasil dihapus.');
        window.location.href = 'index.php?tab=menu';
      } else {
        alert(res.message || 'Gagal menghapus sub-menu.');
      }
    },
    error: function() {
      alert('Terjadi kesalahan jaringan.');
    }
  });
}


function openEditContent(slug) {
  slug = (slug || '').trim();
  if (!slug) {
    alert('Slug halaman tidak valid.');
    return;
  }
  window.location.href = 'editor.php?slug=' + encodeURIComponent(slug);
}


function openAddInfografisModal() {
  document.getElementById('modalInfografisTitle').textContent = 'Tambah Infografis Manual';
  document.getElementById('info_form_id').value = '';
  document.getElementById('info_form_title').value = '';
  document.getElementById('info_form_existing_img').value = '';
  document.getElementById('info_form_file').value = '';
  document.getElementById('info_form_link').value = '';
  document.getElementById('info_form_order').value = '<?php echo count($infografisListAdmin) + 1; ?>';
  document.getElementById('info_form_status').value = '1';
  document.getElementById('info_preview_wrap').style.display = 'none';
  document.getElementById('info_preview_img').src = '';
  $('#modalInfografis').modal('show');
}

function openEditInfografisModal(data) {
  document.getElementById('modalInfografisTitle').textContent = 'Edit Infografis';
  document.getElementById('info_form_id').value = data.id || '';
  document.getElementById('info_form_title').value = data.title || '';
  document.getElementById('info_form_existing_img').value = data.img || '';
  document.getElementById('info_form_file').value = '';
  document.getElementById('info_form_link').value = data.link || '';
  document.getElementById('info_form_order').value = data.sort_order || 1;
  document.getElementById('info_form_status').value = (typeof data.is_active !== 'undefined') ? data.is_active : 1;

  if (data.img) {
    var imgSrc = (data.img.startsWith('http://') || data.img.startsWith('https://') || data.img.startsWith('/')) ? data.img : ('../' + data.img);
    document.getElementById('info_preview_img').src = imgSrc;
    document.getElementById('info_preview_wrap').style.display = 'block';
  } else {
    document.getElementById('info_preview_wrap').style.display = 'none';
  }
  $('#modalInfografis').modal('show');
}

function fetchFromPanelInstagramUrl() {
  var url = document.getElementById('panel_instagram_url').value.trim();
  if (!url) {
    alert('Silakan masukkan tautan link Instagram atau web terlebih dahulu.');
    return;
  }

  var btn = document.getElementById('btn-fetch-ig-panel');
  var icon = document.getElementById('fetch-ig-panel-icon');
  btn.disabled = true;
  icon.className = 'fa fa-spinner fa-spin';

  $.ajax({
    url: 'api_infografis.php',
    type: 'POST',
    data: { action: 'fetch_og', url: url },
    dataType: 'json',
    success: function(res) {
      btn.disabled = false;
      icon.className = 'fa fa-download';

      if (res.success) {
        var displaySrc = (res.img.startsWith('http') || res.img.startsWith('/')) ? res.img : ('../' + res.img);
        document.getElementById('panel-preview-img-display').src = displaySrc;
        document.getElementById('panel-edit-img').value = res.img;
        document.getElementById('panel-edit-title').value = res.title || '';
        document.getElementById('panel-edit-link').value = res.link || url;
        document.getElementById('panel-preview-container').style.display = 'block';
        document.getElementById('panel-preview-container').scrollIntoView({ behavior: 'smooth' });
      } else {
        alert(res.message || 'Gagal menarik og:image dari link tersebut.');
      }
    },
    error: function() {
      btn.disabled = false;
      icon.className = 'fa fa-download';
      alert('Terjadi kendala jaringan saat menarik data.');
    }
  });
}

function savePanelScrapedInfografis() {
  var title = document.getElementById('panel-edit-title').value.trim();
  var img = document.getElementById('panel-edit-img').value.trim();
  var link = document.getElementById('panel-edit-link').value.trim();
  var sortOrder = document.getElementById('panel-edit-order').value.trim();

  if (!title) {
    alert('Judul infografis wajib diisi.');
    return;
  }
  if (!img) {
    alert('Gambar infografis belum tersedia.');
    return;
  }

  var btn = document.getElementById('btn-save-panel-info');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Menyimpan...';

  $.ajax({
    url: 'api_infografis.php',
    type: 'POST',
    data: {
      action: 'save',
      id: '',
      title: title,
      existing_img: img,
      link: link,
      sort_order: sortOrder,
      is_active: 1
    },
    dataType: 'json',
    success: function(res) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-check"></i> <span>Simpan Infografis</span>';
      if (res.success) {
        alert(res.message || 'Infografis berhasil disimpan!');
        window.location.href = 'index.php?tab=infografis';
      } else {
        alert(res.message || 'Gagal menyimpan infografis.');
      }
    },
    error: function() {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-check"></i> <span>Simpan Infografis</span>';
      alert('Terjadi kendala jaringan saat menyimpan.');
    }
  });
}

function previewInfografisUpload(input) {
  if (input.files && input.files[0]) {
    var file = input.files[0];
    if (file.size > 5 * 1024 * 1024) {
      alert('Ukuran berkas melebihi batas 5MB.');
      input.value = '';
      return;
    }
    var reader = new FileReader();
    reader.onload = function(e) {
      document.getElementById('info_preview_img').src = e.target.result;
      document.getElementById('info_preview_wrap').style.display = 'block';
    };
    reader.readAsDataURL(file);
  }
}

function submitInfografisForm() {
  var title = document.getElementById('info_form_title').value.trim();
  if (!title) {
    alert('Judul infografis wajib diisi.');
    return;
  }

  var existingImg = document.getElementById('info_form_existing_img').value.trim();
  var fileInput = document.getElementById('info_form_file');

  if (!existingImg && (!fileInput.files || !fileInput.files.length)) {
    alert('Harap pilih berkas gambar poster infografis.');
    return;
  }

  var formData = new FormData();
  formData.append('action', 'save');
  formData.append('id', document.getElementById('info_form_id').value.trim());
  formData.append('title', title);
  formData.append('existing_img', existingImg);
  formData.append('link', document.getElementById('info_form_link').value.trim());
  formData.append('sort_order', document.getElementById('info_form_order').value);
  formData.append('is_active', document.getElementById('info_form_status').value);

  if (fileInput.files && fileInput.files.length > 0) {
    formData.append('image_file', fileInput.files[0]);
  }

  var btn = document.getElementById('btnSubmitInfografis');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Menyimpan...';

  $.ajax({
    url: 'api_infografis.php',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    dataType: 'json',
    success: function(res) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-save"></i> <span>Simpan Infografis</span>';
      if (res.success) {
        alert(res.message || 'Infografis berhasil disimpan!');
        window.location.href = 'index.php?tab=infografis';
      } else {
        alert(res.message || 'Gagal menyimpan infografis.');
      }
    },
    error: function() {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-save"></i> <span>Simpan Infografis</span>';
      alert('Terjadi kendala saat menghubungi server.');
    }
  });
}

function toggleInfografisStatus(id, newStatus) {
  var actionText = newStatus === 1 ? 'mengaktifkan' : 'menonaktifkan';
  if (!confirm('Apakah Anda yakin ingin ' + actionText + ' infografis ini?')) {
    return;
  }

  $.ajax({
    url: 'api_infografis.php',
    type: 'POST',
    data: { action: 'toggle_status', id: id, status: newStatus },
    dataType: 'json',
    success: function(res) {
      if (res.success) {
        window.location.href = 'index.php?tab=infografis';
      } else {
        alert(res.message || 'Gagal mengubah status.');
      }
    },
    error: function() {
      alert('Terjadi kesalahan komunikasi ke server.');
    }
  });
}

function deleteInfografis(id, title) {
  if (!confirm('Apakah Anda yakin ingin menghapus infografis "' + title + '"? Tindakan ini tidak dapat dibatalkan.')) {
    return;
  }

  $.ajax({
    url: 'api_infografis.php',
    type: 'POST',
    data: { action: 'delete', id: id },
    dataType: 'json',
    success: function(res) {
      if (res.success) {
        alert(res.message || 'Infografis berhasil dihapus.');
        window.location.href = 'index.php?tab=infografis';
      } else {
        alert(res.message || 'Gagal menghapus infografis.');
      }
    },
    error: function() {
      alert('Terjadi kesalahan jaringan.');
    }
  });
}

function openAddUserModal() {
  $('#modalAddUser').modal('show');
}

function selectAllPerms(formType) {
  $('.perm-cb-' + formType).prop('checked', true);
}

function deselectAllPerms(formType) {
  $('.perm-cb-' + formType).prop('checked', false);
}

function handleRoleChange(formType) {
  var role = $('#' + formType + '_user_role').val();
  if (role === 'SUPER_ADMIN') {
    $('.perm-cb-' + formType).prop('checked', true).prop('disabled', true);
    $('#perm_section_' + formType).hide();
    $('#super_admin_note_' + formType).show();
  } else {
    $('.perm-cb-' + formType).prop('disabled', false);
    $('#perm_section_' + formType).show();
    $('#super_admin_note_' + formType).hide();
  }
}

function handleEditUser(user) {
  $('#edit_user_id').val(user.id);
  $('#edit_user_username').val(user.username);
  $('#edit_user_name').val(user.name || user.username);
  $('#edit_user_role').val(user.role);
  $('#edit_user_status').val(user.status || 'AKTIF');

  var isSuper = (user.role === 'SUPER_ADMIN');
  if (isSuper) {
    $('#edit_user_role_badge').html('<span class="badge-pill" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a;"><i class="fa fa-shield"></i> Super Admin</span>');
    $('#edit_user_status').prop('disabled', true);
    $('#perm_section_edit').hide();
    $('#super_admin_note_edit').show();
  } else {
    $('#edit_user_role_badge').html('<span class="badge-pill" style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0;"><i class="fa fa-user-tag"></i> Sub-Admin</span>');
    $('#edit_user_status').prop('disabled', false);
    $('#perm_section_edit').show();
    $('#super_admin_note_edit').hide();

    $('.perm-cb-edit').prop('checked', false).prop('disabled', false);

    var perms = user.permissions || [];
    if (perms.indexOf('*') !== -1) {
      $('.perm-cb-edit').prop('checked', true);
    } else {
      perms.forEach(function(p) {
        $('#perm_edit_' + p).prop('checked', true);
      });
    }
  }

  $('#modalEditUser').modal('show');
}
</script>
</body>
</html>
