<?php
/**
 * Halaman Publik: Agenda Pimpinan
 * PPID Kanwil Kementerian Agama Provinsi Kalimantan Utara
 * Layout: 1 Baris 2 Kolom (Kiri: Kalender, Kanan: Info Kegiatan)
 */

require_once __DIR__ . '/config/rate_limiter.php';
check_rate_limit(100, 60);

require_once __DIR__ . '/config/agenda_helper.php';
require_once __DIR__ . '/config/pejabat_helper.php';

// Data Keberadaan Pejabat Hari Ini
$dataPejabatHariIni = get_status_pejabat_hari_ini();
$listPejabat = $dataPejabatHariIni['pejabat'] ?? [];
$statsPejabat = get_ringkasan_kehadiran_pejabat($listPejabat);

// Inisialisasi parameter bulan dan tahun
$bulanDipilih = isset($_GET['bulan']) ? sprintf('%02d', (int)$_GET['bulan']) : date('m');
$tahunDipilih = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$tanggalDipilih = isset($_GET['tanggal']) ? trim($_GET['tanggal']) : '';

// Validasi
if ((int)$bulanDipilih < 1 || (int)$bulanDipilih > 12) $bulanDipilih = date('m');
if ($tahunDipilih < 2020 || $tahunDipilih > 2035) $tahunDipilih = (int)date('Y');

$namaBulanIndo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

$namaHariIndo = [
    'Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa',
    'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'
];

$hariIniTs = time();
$tglHariIniIndo = ($namaHariIndo[date('D', $hariIniTs)] ?? '') . ', ' . date('d', $hariIniTs) . ' ' . ($namaBulanIndo[date('m', $hariIniTs)] ?? '') . ' ' . date('Y', $hariIniTs);

// Bulan sebelumnya & berikutnya
$prevBulan = (int)$bulanDipilih - 1;
$prevTahun = $tahunDipilih;
if ($prevBulan < 1) {
    $prevBulan = 12;
    $prevTahun--;
}

$nextBulan = (int)$bulanDipilih + 1;
$nextTahun = $tahunDipilih;
if ($nextBulan > 12) {
    $nextBulan = 1;
    $nextTahun++;
}

// Ambil seluruh agenda pada bulan dan tahun ini
$agendaBulanIni = get_semua_agenda_ppid($bulanDipilih, $tahunDipilih);

// Kelompokkan per tanggal
$agendaPerTanggal = [];
foreach ($agendaBulanIni as $item) {
    $tgl = $item['tanggal'] ?? '';
    if (!empty($tgl)) {
        if (!isset($agendaPerTanggal[$tgl])) {
            $agendaPerTanggal[$tgl] = [];
        }
        $agendaPerTanggal[$tgl][] = $item;
    }
}

// Filter tampilan
if (!empty($tanggalDipilih)) {
    $agendaTampil = array_filter($agendaBulanIni, function($item) use ($tanggalDipilih) {
        return ($item['tanggal'] ?? '') === $tanggalDipilih;
    });
} else {
    $agendaTampil = $agendaBulanIni;
}
$agendaTampil = array_values($agendaTampil);
$totalAgendaTampil = count($agendaTampil);

// Pagination: Maksimal 4 agenda per halaman
$perPage = 4;
$totalPages = max(1, (int)ceil($totalAgendaTampil / $perPage));
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;
$agendaPageList = array_slice($agendaTampil, $offset, $perPage);

// Kalender setup (Senin s/d Minggu)
$firstDayOfMonth = strtotime("$tahunDipilih-$bulanDipilih-01");
$daysInMonth = (int)date('t', $firstDayOfMonth);
$startDayOfWeek = (int)date('w', $firstDayOfMonth);
$startDayIndex = ($startDayOfWeek === 0) ? 6 : ($startDayOfWeek - 1);
$todayDate = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>Agenda Pimpinan - PPID Kanwil Kemenag Kalimantan Utara</title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/font-awesome.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/animate.css">
<link rel="stylesheet" type="text/css" href="assets/css/theme.css">
<link rel="stylesheet" type="text/css" href="assets/css/style.min.css">
<style>
  body {
    background-color: #f8fafc;
    color: #1e293b;
    font-family: 'Open Sans', sans-serif;
  }
  .portal-nav {
    background: #ffffff;
    border-bottom: 2px solid #006316;
    padding: 10px 0;
    box-shadow: 0 2px 6px rgba(0,0,0,0.04);
  }
  .portal-nav .brand-link {
    display: inline-flex;
    align-items: center;
    text-decoration: none;
  }
  .portal-nav .brand-link img {
    height: 44px;
    width: auto;
    display: block;
  }
  .nav-action-btns {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    height: 100%;
    flex-wrap: wrap;
  }
  @media (max-width: 767px) {
    .portal-nav {
      padding: 10px 0 12px 0 !important;
    }
    .portal-nav .container > .row,
    .portal-nav-row {
      display: flex !important;
      flex-direction: column !important;
      align-items: center !important;
      justify-content: center !important;
      gap: 10px !important;
    }
    .portal-nav .brand-col,
    .portal-nav .actions-col,
    .portal-nav .col-xs-6,
    .portal-nav .col-xs-12 {
      width: 100% !important;
      max-width: 100% !important;
      text-align: center !important;
      padding-left: 10px !important;
      padding-right: 10px !important;
      float: none !important;
    }
    .portal-nav .brand-link {
      display: inline-flex !important;
      justify-content: center !important;
      align-items: center !important;
      width: 100% !important;
      margin: 0 auto !important;
    }
    .portal-nav .brand-link img {
      height: 46px !important;
      max-height: 46px !important;
      width: auto !important;
      max-width: 90% !important;
      object-fit: contain !important;
      margin: 0 auto !important;
    }
    .nav-action-btns {
      justify-content: center !important;
      align-items: center !important;
      flex-wrap: wrap !important;
      gap: 8px !important;
      width: 100% !important;
    }
    .nav-action-btns .btn,
    .nav-action-btns .btn-nav-ghost {
      font-size: 12px !important;
      padding: 6px 11px !important;
      white-space: nowrap !important;
      display: inline-flex !important;
      align-items: center !important;
      gap: 5px !important;
      border-radius: 6px !important;
    }
  }
  @media (max-width: 380px) {
    .nav-action-btns .btn,
    .nav-action-btns .btn-nav-ghost {
      font-size: 11px !important;
      padding: 5px 8px !important;
      gap: 4px !important;
    }
  }
  .btn-nav-ghost {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155 !important;
    font-size: 13px;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 6px;
    text-decoration: none !important;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .btn-nav-ghost:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
    color: #0f172a !important;
  }

  /* Pembungkus Section Agenda & Jarak dari Section Pejabat */
  .agenda-section-wrap {
    margin-top: 48px;
    margin-bottom: 48px;
    scroll-margin-top: 25px;
  }
  @media (max-width: 767px) {
    .agenda-section-wrap {
      margin-top: 32px;
      margin-bottom: 32px;
      scroll-margin-top: 15px;
    }
  }

  /* 1 Baris 2 Kolom Layout */
  .agenda-layout-grid {
    display: grid;
    grid-template-columns: 360px minmax(0, 1fr);
    gap: 20px;
    align-items: start;
    width: 100%;
    min-width: 0;
  }
  @media (max-width: 991px) {
    .agenda-layout-grid {
      grid-template-columns: minmax(0, 1fr);
    }
  }
  .agenda-col-left {
    min-width: 0;
    width: 100%;
  }
  .agenda-col-right {
    min-width: 0;
    width: 100%;
  }

  .card-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    padding: 20px;
    box-sizing: border-box;
    width: 100%;
    min-width: 0;
  }

  /* Calendar Widget (Kolom Kiri) */
  .cal-nav-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f1f5f9;
  }
  .cal-month-title {
    font-family: 'Oswald', sans-serif;
    font-size: 17px;
    font-weight: 700;
    color: #006316;
  }
  .btn-cal-arrow {
    width: 30px;
    height: 30px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    text-decoration: none !important;
    transition: all 0.15s;
  }
  .btn-cal-arrow:hover {
    background: #f1f5f9;
    color: #0f172a;
    border-color: #94a3b8;
  }

  .cal-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 4px;
    text-align: center;
  }
  .cal-header-day {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    padding: 4px 0 8px;
    text-transform: uppercase;
  }
  .cal-header-day.weekend {
    color: #dc2626;
  }
  .cal-cell {
    height: 42px;
    border-radius: 8px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-decoration: none !important;
    color: #334155;
    position: relative;
    transition: all 0.15s ease;
    border: 1px solid transparent;
  }
  .cal-cell.empty {
    cursor: default;
    background: transparent;
  }
  .cal-cell:not(.empty):hover {
    background: #f1f5f9;
    color: #0f172a;
  }
  /* Aksen Tanggal Hari Ini (Today) - Jelas & Kontras */
  .cal-cell.today:not(.selected) {
    background: #fef3c7 !important;
    border: 2px solid #f59e0b !important;
    color: #92400e !important;
    font-weight: 800;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25), 0 2px 5px rgba(217, 119, 6, 0.12);
  }
  .cal-cell.today:not(.selected):hover {
    background: #fde68a !important;
    border-color: #d97706 !important;
    transform: translateY(-1px);
  }
  .cal-cell.today.has-event:not(.selected) {
    background: #fef9c3 !important;
    border: 2px solid #d97706 !important;
    color: #92400e !important;
  }
  .cal-cell.today.has-event:not(.selected) .cal-dot {
    background: #d97706 !important;
  }
  .cal-cell.has-event:not(.selected):not(.today) {
    background: #f0fdf4;
    border-color: #bbf7d0;
    font-weight: 700;
    color: #006316;
  }
  .cal-cell.selected {
    background: #006316 !important;
    color: #ffffff !important;
    font-weight: 700;
  }
  .cal-cell.today.selected {
    border: 2px solid #f59e0b !important;
    box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.4);
  }
  .cal-cell.selected .cal-dot {
    background: #ffffff !important;
  }
  .cal-date-num {
    font-size: 13px;
    line-height: 1;
  }
  .cal-dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #006316;
    margin-top: 3px;
    display: inline-block;
  }
  .cal-today-indicator {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #d97706;
    margin-top: 3px;
    display: inline-block;
  }

  /* Agenda Items (Kolom Kanan) */
  .agenda-list-stack {
    display: flex;
    flex-direction: column;
    gap: 14px;
  }
  .agenda-row-item {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 16px;
    display: flex;
    gap: 16px;
    align-items: stretch;
    transition: all 0.2s ease;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.03);
    min-width: 0;
    width: 100%;
    box-sizing: border-box;
  }
  .agenda-row-item:hover {
    border-color: #cbd5e1;
    box-shadow: 0 4px 16px rgba(0, 99, 22, 0.08);
    transform: translateY(-1px);
  }

  /* Blok Tanggal & Jam Sisi Kiri Kartu */
  .agenda-time-col {
    width: 120px;
    flex-shrink: 0;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    text-align: center;
  }
  .agenda-time-header {
    background: #006316; /* Hijau Utama */
    color: #ffffff;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 6px;
    letter-spacing: 0.04em;
    text-transform: uppercase;
  }
  .agenda-time-body {
    padding: 8px 6px;
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: #f8fafc;
  }
  .agenda-jam {
    font-family: 'Oswald', sans-serif;
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1;
  }
  .agenda-tgl-display {
    display: inline-flex;
    align-items: baseline;
    justify-content: center;
    gap: 4px;
    font-family: 'Oswald', sans-serif;
    line-height: 1;
    margin: 3px 0;
  }
  .agenda-tgl-num {
    font-size: 26px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.02em;
    line-height: 1;
  }
  .agenda-tgl-month {
    font-size: 13px;
    font-weight: 700;
    color: #006316;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    line-height: 1;
  }
  .agenda-jam-sampai {
    margin-top: 6px;
    display: inline-block;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 7px;
    border-radius: 4px;
    line-height: 1.2;
    white-space: nowrap;
  }

  /* Konten Informasi Agenda */
  .agenda-content-col {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 5px;
    overflow: hidden;
  }
  .agenda-item-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
  }
  .agenda-item-title {
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
    letter-spacing: -0.01em;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .status-chip {
    font-size: 11px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 4px;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }
  .status-terjadwal {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
  }
  .status-berlangsung {
    background: #fefce8;
    color: #854d0e;
    border: 1px solid #fef08a;
  }
  .status-selesai {
    background: #f0fdf4;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }
  .status-batal {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
  }

  /* Metadata Agenda: Bersih Tanpa Badge (Hanya Icon + Isi Data) */
  .agenda-tags-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 5px 10px;
    align-items: center;
    margin-top: 0;
    width: 100%;
    min-width: 0;
  }
  .agenda-meta-dot {
    color: #94a3b8;
    font-size: 11px;
    display: inline-block;
    user-select: none;
  }
  .agenda-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: #475569;
    line-height: 1.4;
    min-width: 0;
  }
  .agenda-meta-item i {
    font-size: 14px;
    flex-shrink: 0;
  }
  .agenda-meta-item i.fa-user-circle {
    color: #006316;
  }
  .agenda-meta-item i.fa-map-marker {
    color: #dc2626;
  }
  .agenda-meta-lokasi {
    flex: 1;
    min-width: 0;
    max-width: 100%;
  }
  .agenda-meta-text {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    min-width: 0;
    display: inline-block;
  }

  /* Catatan Agenda: Bersih Tanpa Box / Badge (Hanya Icon + Isi Data) */
  .agenda-item-desc {
    display: flex;
    align-items: flex-start;
    gap: 6px;
    font-size: 13px;
    color: #475569;
    line-height: 1.4;
    margin-top: 0;
    background: transparent;
    border: none;
    padding: 0;
  }
  .agenda-item-desc i {
    color: #64748b; /* Aksen grey */
    margin-top: 2px;
    font-size: 14px;
    flex-shrink: 0;
  }

  /* Badge Total Kegiatan (Header Kanan) */
  .badge-kegiatan-count {
    font-size: 12px;
    font-weight: 700;
    color: #006316;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    padding: 4px 12px;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  /* Pagination Agenda */
  .agenda-pagination-wrap {
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
  }
  .agenda-pagination-info {
    font-size: 12px;
    color: #64748b;
  }
  .agenda-pagination-info strong {
    color: #0f172a;
    font-weight: 700;
  }
  .agenda-pagination-nav {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    padding: 0;
    list-style: none;
  }
  .agenda-pagination-nav li {
    display: inline-block;
  }
  .page-link-btn {
    min-width: 32px;
    height: 32px;
    padding: 0 10px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-size: 12px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none !important;
    transition: all 0.15s ease;
    cursor: pointer;
  }
  .page-link-btn:hover:not(.disabled):not(.active) {
    background: #f1f5f9;
    border-color: #94a3b8;
    color: #006316;
  }
  .page-link-btn.active {
    background: #006316;
    border-color: #006316;
    color: #ffffff;
    font-weight: 700;
    box-shadow: 0 2px 4px rgba(0, 99, 22, 0.2);
    cursor: default;
  }
  .page-link-btn.disabled {
    background: #f8fafc;
    border-color: #e2e8f0;
    color: #cbd5e1;
    cursor: not-allowed;
    pointer-events: none;
  }
  button.page-link-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    cursor: pointer;
    font-family: inherit;
    outline: none;
    line-height: 1;
  }

  /* Section Keberadaan Pejabat Hari Ini (Clean & Non-AI-Slop) */
  .pejabat-outer-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
    flex-wrap: wrap;
    gap: 10px;
  }
  .pejabat-outer-title {
    font-family: 'Oswald', sans-serif;
    font-size: 22px;
    font-weight: 700;
    color: #006316;
    letter-spacing: 0.02em;
    margin: 0;
  }
  .pejabat-filter-nav {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
  }
  .filter-pejabat-btn {
    font-size: 12px;
    font-weight: 600;
    padding: 5px 12px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    cursor: pointer;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;
    transition: all 0.15s ease;
    user-select: none;
  }
  .filter-pejabat-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
    border-color: #94a3b8;
  }
  .filter-pejabat-btn.active {
    background: #006316;
    border-color: #006316;
    color: #ffffff;
  }

  .pejabat-cards-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    width: 100%;
    min-width: 0;
  }
  @media (max-width: 900px) {
    .pejabat-cards-grid {
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
    }
  }
  @media (max-width: 560px) {
    .pejabat-cards-grid {
      grid-template-columns: 1fr;
      gap: 10px;
    }
  }

  .pejabat-card-item {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 13px;
    transition: all 0.15s ease;
    min-width: 0;
    box-sizing: border-box;
  }
  .pejabat-card-item:hover {
    border-color: #cbd5e1;
    background: #f8fafc;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
  }

  .pejabat-avatar-col {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .pejabat-avatar-circle {
    width: 66px;
    height: 66px;
    border-radius: 50%;
    background: #006316;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 20px;
    flex-shrink: 0;
    letter-spacing: -0.02em;
    overflow: hidden;
    border: 2px solid #e2e8f0;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
  }
  .pejabat-avatar-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }

  .pejabat-info-col {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  .pejabat-nama-txt {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .pejabat-jabatan-txt {
    font-size: 11.5px;
    color: #64748b;
    font-weight: 500;
    line-height: 1.25;
    margin-top: 3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: block;
  }

  .pejabat-presence-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 8px;
    margin-top: 6px;
    min-width: 0;
  }
  .pejabat-presence-pill {
    font-size: 11px;
    font-weight: 600;
    padding: 3px 9px;
    border-radius: 4px;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    flex-shrink: 0;
  }
  .presence-pill-kantor {
    background: #f0fdf4;
    color: #166534;
    border: 1px solid #bbf7d0;
  }
  .presence-pill-dinas {
    background: #fefce8;
    color: #854d0e;
    border: 1px solid #fef08a;
  }
  .presence-pill-cuti {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
  }

  .pejabat-lokasi-txt {
    font-size: 11px;
    color: #64748b;
    line-height: 1.35;
    white-space: normal;
    word-break: break-word;
    display: inline-block;
  }
  .pejabat-lokasi-txt i {
    color: #94a3b8;
    margin-right: 3px;
    font-size: 10px;
  }

  @media (max-width: 768px) {
    /* 1. Lebarkan card agenda di HP */
    main.container {
      padding-left: 8px !important;
      padding-right: 8px !important;
    }
    .agenda-layout-grid {
      gap: 16px !important;
    }
    .card-box {
      padding: 14px 10px !important;
    }

    /* 2. Layout per card: tetap berdampingan horizontal (seperti desktop) */
    .agenda-row-item {
      flex-direction: row !important;
      align-items: stretch !important;
      gap: 12px !important;
      padding: 12px 10px !important;
      border-radius: 8px !important;
    }

    /* Tanggal & Waktu di kolom kiri seperti desktop */
    .agenda-time-col {
      width: 98px !important;
      max-width: 98px !important;
      flex-direction: column !important;
      align-items: stretch !important;
      flex-shrink: 0 !important;
      border-radius: 6px !important;
      text-align: center !important;
    }
    .agenda-time-header {
      padding: 5px 4px !important;
      font-size: 11px !important;
      font-weight: 700 !important;
      display: block !important;
      text-align: center !important;
      height: auto !important;
    }
    .agenda-time-body {
      flex-direction: column !important;
      align-items: center !important;
      justify-content: center !important;
      padding: 6px 4px !important;
      gap: 3px !important;
    }
    .agenda-jam {
      font-size: 17px !important;
      line-height: 1 !important;
    }
    .agenda-jam-sampai {
      margin-top: 4px !important;
      font-size: 9.5px !important;
      padding: 2px 4px !important;
      white-space: nowrap !important;
      line-height: 1.2 !important;
    }

    /* Konten Agenda di kolom kanan */
    .agenda-content-col {
      gap: 5px !important;
      justify-content: flex-start !important;
      overflow: hidden !important;
    }

    /* 3. Badge Selesai/Status dipindah ke bawah informasi lokasi di mobile */
    .agenda-item-top {
      display: contents !important;
    }
    .agenda-item-title {
      order: 1 !important;
      width: 100% !important;
      font-size: 14px !important;
      line-height: 1.35 !important;
      margin: 0 0 2px 0 !important;
      display: -webkit-box !important;
      -webkit-line-clamp: 2 !important;
      -webkit-box-orient: vertical !important;
      overflow: hidden !important;
      text-overflow: ellipsis !important;
    }
    .agenda-tags-wrap {
      order: 2 !important;
      flex-direction: column !important;
      align-items: flex-start !important;
      gap: 4px !important;
      width: 100% !important;
    }
    .agenda-meta-dot {
      display: none !important;
    }
    .agenda-meta-item {
      width: 100% !important;
      max-width: 100% !important;
      min-width: 0 !important;
      font-size: 12px !important;
      line-height: 1.35 !important;
      align-items: center !important;
      gap: 6px !important;
      color: #475569 !important;
      overflow: hidden !important;
    }
    .agenda-meta-item i {
      font-size: 13px !important;
      flex-shrink: 0 !important;
    }
    .agenda-meta-lokasi {
      width: 100% !important;
      max-width: 100% !important;
      min-width: 0 !important;
    }
    .agenda-meta-text {
      white-space: nowrap !important;
      overflow: hidden !important;
      text-overflow: ellipsis !important;
      display: block !important;
      flex: 1 !important;
      min-width: 0 !important;
    }
    /* Sembunyikan bagian catatan / (i) di mode responsive mobile (hanya tampil di desktop mode) */
    .agenda-item-desc {
      display: none !important;
    }
    .status-chip {
      order: 3 !important;
      align-self: flex-start !important;
      margin-top: 4px !important;
      font-size: 10.5px !important;
      padding: 2px 8px !important;
    }
  }

  @media (max-width: 480px) {
    main.container {
      padding-left: 6px !important;
      padding-right: 6px !important;
    }
    .card-box {
      padding: 12px 8px !important;
    }
    .agenda-row-item {
      gap: 10px !important;
      padding: 10px 8px !important;
    }
    .agenda-time-col {
      width: 90px !important;
      max-width: 90px !important;
    }
    .agenda-jam {
      font-size: 16px !important;
    }
    .agenda-tgl-num {
      font-size: 18px !important;
    }
    .agenda-tgl-month {
      font-size: 10.5px !important;
    }
    .agenda-jam-sampai {
      font-size: 8.5px !important;
      padding: 1px 3px !important;
    }
    .agenda-item-title {
      font-size: 13.5px !important;
    }
  }

  @media (max-width: 360px) {
    .agenda-time-col {
      width: 82px !important;
      max-width: 82px !important;
    }
    .agenda-time-header {
      font-size: 10px !important;
    }
    .agenda-jam {
      font-size: 15px !important;
    }
    .agenda-tgl-num {
      font-size: 16px !important;
    }
    .agenda-tgl-month {
      font-size: 9.5px !important;
    }
    .agenda-jam-sampai {
      font-size: 8px !important;
      padding: 1px 2px !important;
    }
  }
</style>
</head>
<body>

<header class="portal-nav">
  <div class="container" style="max-width: 1140px;">
    <div class="row portal-nav-row" style="display: flex; align-items: center;">
      <div class="col-xs-12 col-sm-6 brand-col">
        <a href="index.php" class="brand-link" title="PPID Kanwil Kemenag Kalimantan Utara">
          <img src="images/logo1.png" alt="PPID Kemenag Kalimantan Utara">
        </a>
      </div>
      <div class="col-xs-12 col-sm-6 actions-col">
        <div class="nav-action-btns">
          <a href="index.php" class="btn-nav-ghost">
            <i class="fa fa-home"></i> <span>Beranda</span>
          </a>
          <a href="ajukan.php" class="btn-nav-ghost">
            <i class="fa fa-pencil-square-o"></i> <span>Permohonan Informasi</span>
          </a>
        </div>
      </div>
    </div>
  </div>
</header>

<main class="container" style="max-width: 1140px; margin: 25px auto;">
  <div class="pejabat-outer-header wow fadeInDown">
    <h2 class="pejabat-outer-title">
      STATUS KEHADIRAN PEJABAT
    </h2>
    <div class="pejabat-filter-nav">
      <button type="button" class="filter-pejabat-btn active" onclick="filterPejabat('all', this)">
        Semua (<?php echo $statsPejabat['total']; ?>)
      </button>
      <button type="button" class="filter-pejabat-btn" onclick="filterPejabat('kantor', this)">
        Di Kantor (<?php echo $statsPejabat['di_kantor']; ?>)
      </button>
      <button type="button" class="filter-pejabat-btn" onclick="filterPejabat('dinas', this)">
        Dinas Luar (<?php echo $statsPejabat['dinas_luar']; ?>)
      </button>
      <?php if ($statsPejabat['cuti'] > 0): ?>
        <button type="button" class="filter-pejabat-btn" onclick="filterPejabat('cuti', this)">
          Cuti / Izin (<?php echo $statsPejabat['cuti']; ?>)
        </button>
      <?php endif; ?>
    </div>
  </div>

  <div class="card-box wow fadeInDown" style="margin-bottom: 24px;">
    <div class="pejabat-cards-grid" id="pejabatCardsContainer">
      <?php if (!empty($listPejabat)): ?>
        <?php foreach ($listPejabat as $pjb): ?>
          <?php
            $st = strtolower(trim($pjb['status'] ?? ''));
            $statusCategory = 'kantor';
            $statusPillClass = 'presence-pill-kantor';
            $statusLabel = 'Di Kantor';

            if (strpos($st, 'dinas') !== false || strpos($st, 'luar') !== false || strpos($st, 'tugas') !== false) {
                $statusCategory = 'dinas';
                $statusPillClass = 'presence-pill-dinas';
                $statusLabel = 'Dinas Luar';
            } elseif (strpos($st, 'cuti') !== false || strpos($st, 'izin') !== false || strpos($st, 'sakit') !== false) {
                $statusCategory = 'cuti';
                $statusPillClass = 'presence-pill-cuti';
                $statusLabel = 'Cuti / Izin';
            }

            $inisial = !empty($pjb['inisial']) ? $pjb['inisial'] : strtoupper(substr($pjb['nama'], 0, 2));
            $keterangan = trim($pjb['keterangan'] ?? '');
          ?>
          <div class="pejabat-card-item" data-status="<?php echo $statusCategory; ?>">
            <div class="pejabat-avatar-col">
              <div class="pejabat-avatar-circle" style="background: <?php echo htmlspecialchars($pjb['warna_avatar'] ?? '#006316'); ?>;">
                <?php if (!empty($pjb['foto']) && file_exists(__DIR__ . '/' . ltrim($pjb['foto'], '/'))): ?>
                  <img src="<?php echo htmlspecialchars(ltrim($pjb['foto'], '/')); ?>" alt="<?php echo htmlspecialchars($pjb['nama']); ?>" class="pejabat-avatar-img">
                <?php else: ?>
                  <?php echo htmlspecialchars($inisial); ?>
                <?php endif; ?>
              </div>
            </div>
            <div class="pejabat-info-col">
              <span class="pejabat-nama-txt" title="<?php echo htmlspecialchars($pjb['nama']); ?>">
                <?php echo htmlspecialchars($pjb['nama']); ?>
              </span>
              <span class="pejabat-jabatan-txt" title="<?php echo htmlspecialchars($pjb['jabatan']); ?>">
                <?php echo htmlspecialchars($pjb['jabatan']); ?>
              </span>
              <div class="pejabat-presence-row">
                <span class="pejabat-presence-pill <?php echo $statusPillClass; ?>">
                  <?php echo $statusLabel; ?>
                </span>
                <?php if (!empty($keterangan)): ?>
                  <span class="pejabat-lokasi-txt" title="<?php echo htmlspecialchars($keterangan); ?>">
                    <i class="fa fa-map-marker"></i> <?php echo htmlspecialchars($keterangan); ?>
                  </span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div style="grid-column: 1 / -1; padding: 20px; text-align: center; color: #64748b; font-size: 12px;">
          Data status kehadiran pejabat belum diinput untuk hari ini.
        </div>
      <?php endif; ?>
    </div>

    <div id="pejabatPaginationWrap" class="agenda-pagination-wrap" style="display: none;">
      <div class="agenda-pagination-info">
        Menampilkan <strong id="pejabatRangeInfo">1 - 3</strong> dari <strong id="pejabatTotalInfo"><?php echo $statsPejabat['total']; ?></strong> pejabat
      </div>
      <ul class="agenda-pagination-nav" id="pejabatPaginationNav">
      </ul>
    </div>
  </div>

  <section id="section-agenda" class="agenda-section-wrap wow fadeInDown">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h2 style="margin: 0; font-family: 'Oswald', sans-serif; font-size: 22px; font-weight: 700; color: #006316; letter-spacing: 0.02em;">
        AGENDA PIMPINAN
      </h2>
    </div>

    <div id="agenda-dynamic-container">
      <div class="agenda-layout-grid">
        <div class="agenda-col-left">
          <div class="card-box">
            <div class="cal-nav-bar">
              <a href="agenda.php?bulan=<?php echo $prevBulan; ?>&tahun=<?php echo $prevTahun; ?>#section-agenda" class="btn-cal-arrow" title="Bulan Sebelumnya">
                <i class="fa fa-chevron-left"></i>
              </a>
              <span class="cal-month-title">
                <?php echo $namaBulanIndo[$bulanDipilih] . ' ' . $tahunDipilih; ?>
              </span>
              <a href="agenda.php?bulan=<?php echo $nextBulan; ?>&tahun=<?php echo $nextTahun; ?>#section-agenda" class="btn-cal-arrow" title="Bulan Berikutnya">
                <i class="fa fa-chevron-right"></i>
              </a>
            </div>

            <div class="cal-grid">
              <div class="cal-header-day">Sen</div>
              <div class="cal-header-day">Sel</div>
              <div class="cal-header-day">Rab</div>
              <div class="cal-header-day">Kam</div>
              <div class="cal-header-day">Jum</div>
              <div class="cal-header-day weekend">Sab</div>
              <div class="cal-header-day weekend">Min</div>

              <?php
              for ($i = 0; $i < $startDayIndex; $i++) {
                  echo '<div class="cal-cell empty"></div>';
              }

              for ($d = 1; $d <= $daysInMonth; $d++) {
                  $currentDateStr = sprintf('%04d-%02d-%02d', $tahunDipilih, (int)$bulanDipilih, $d);
                  $hasAgenda = isset($agendaPerTanggal[$currentDateStr]);
                  $countAgenda = $hasAgenda ? count($agendaPerTanggal[$currentDateStr]) : 0;
                  $isToday = ($currentDateStr === $todayDate);
                  $isSelected = ($currentDateStr === $tanggalDipilih);

                  $classes = ['cal-cell'];
                  if ($isToday) $classes[] = 'today';
                  if ($isSelected) $classes[] = 'selected';
                  if ($hasAgenda) $classes[] = 'has-event';

                  $cellUrl = 'agenda.php?bulan=' . $bulanDipilih . '&tahun=' . $tahunDipilih . '&tanggal=' . $currentDateStr . '#section-agenda';

                  echo '<a href="' . $cellUrl . '" class="' . implode(' ', $classes) . '" title="' . ($isToday ? 'Hari Ini' . ($hasAgenda ? ' - ' : '') : '') . ($hasAgenda ? ($countAgenda . ' Agenda') : '') . '">';
                  echo '  <span class="cal-date-num">' . $d . '</span>';
                  if ($hasAgenda) {
                      echo '  <span class="cal-dot"></span>';
                  } elseif ($isToday) {
                      echo '  <span class="cal-today-indicator" title="Hari Ini"></span>';
                  }
                  echo '</a>';
              }

              $totalCells = $startDayIndex + $daysInMonth;
              $rem = (7 - ($totalCells % 7)) % 7;
              for ($j = 0; $j < $rem; $j++) {
                  echo '<div class="cal-cell empty"></div>';
              }
              ?>
            </div>

            <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
              <a href="agenda.php?bulan=<?php echo date('m'); ?>&tahun=<?php echo date('Y'); ?>#section-agenda" style="font-size: 11px; font-weight: 600; color: #475569; text-decoration: none;">
                <i class="fa fa-dot-circle-o" style="color: #006316;"></i> Bulan Ini
              </a>
              <?php if (!empty($tanggalDipilih)): ?>
                <a href="agenda.php?bulan=<?php echo $bulanDipilih; ?>&tahun=<?php echo $tahunDipilih; ?>#section-agenda" style="font-size: 11px; font-weight: 700; color: #006316; text-decoration: none;">
                  Semua Agenda Bulan Ini <i class="fa fa-angle-right"></i>
                </a>
              <?php endif; ?>
            </div>

        <div style="margin-top: 10px; padding-top: 8px; border-top: 1px dashed #f1f5f9; display: flex; align-items: center; justify-content: center; gap: 16px; font-size: 11px; color: #64748b;">
          <span style="display: inline-flex; align-items: center; gap: 6px;">
            <span style="width: 7px; height: 7px; border-radius: 50%; background: #006316; display: inline-block;"></span> Ada Agenda
          </span>
          <span style="display: inline-flex; align-items: center; gap: 6px;">
            <span style="width: 12px; height: 12px; background: #fef3c7; border: 2px solid #f59e0b; border-radius: 3px; display: inline-block; box-shadow: 0 0 0 1.5px rgba(245, 158, 11, 0.25);"></span>
            <strong style="color: #92400e;">Hari Ini</strong>
          </span>
        </div>
      </div>
    </div>

    <div class="agenda-col-right">
      <div class="card-box" style="min-height: 380px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
          <div>
            <h4 style="margin: 0; font-family: 'Oswald', sans-serif; font-size: 18px; font-weight: 700; color: #006316; letter-spacing: 0.01em;">
              <?php if (!empty($tanggalDipilih)): ?>
                Agenda: <?php echo date('d', strtotime($tanggalDipilih)) . ' ' . $namaBulanIndo[date('m', strtotime($tanggalDipilih))] . ' ' . date('Y', strtotime($tanggalDipilih)); ?>
              <?php else: ?>
                Agenda: <?php echo $namaBulanIndo[$bulanDipilih] . ' ' . $tahunDipilih; ?>
              <?php endif; ?>
            </h4>
          </div>
          <div>
            <span class="badge-kegiatan-count">
              <i class="fa fa-calendar-check-o"></i> <?php echo $totalAgendaTampil; ?> Kegiatan
            </span>
          </div>
        </div>

        <?php if (!empty($agendaPageList)): ?>
          <div class="agenda-list-stack">
            <?php foreach ($agendaPageList as $agd): ?>
              <?php
                $timeTs = strtotime($agd['tanggal']);
                $dayShort = date('D', $timeTs);
                $dayIndo = $namaHariIndo[$dayShort] ?? '';
                $tglFormatted = $dayIndo . ', ' . date('d', $timeTs) . ' ' . ($namaBulanIndo[date('m', $timeTs)] ?? '') . ' ' . date('Y', $timeTs);
                $tglSingkat = date('d', $timeTs) . ' ' . strtoupper(substr($namaBulanIndo[date('m', $timeTs)] ?? 'SEP', 0, 3));

                $status = $agd['status'] ?? 'Terjadwal';
                $statusBadge = 'status-terjadwal';
                if ($status === 'Sedang Berlangsung') $statusBadge = 'status-berlangsung';
                elseif ($status === 'Selesai') $statusBadge = 'status-selesai';
                elseif ($status === 'Dibatalkan') $statusBadge = 'status-batal';
              ?>
              <div class="agenda-row-item">
                <div class="agenda-time-col">
                  <div class="agenda-time-header">
                    <?php echo htmlspecialchars($agd['jam_mulai'] ?? '08:00'); ?> WITA
                  </div>
                  <div class="agenda-time-body">
                    <div class="agenda-tgl-display">
                      <span class="agenda-tgl-num"><?php echo date('d', $timeTs); ?></span>
                      <span class="agenda-tgl-month"><?php echo strtoupper(substr($namaBulanIndo[date('m', $timeTs)] ?? 'SEP', 0, 3)); ?></span>
                    </div>
                    <div class="agenda-jam-sampai">
                      s/d <?php echo htmlspecialchars($agd['jam_selesai'] ?? 'Selesai'); ?> WITA
                    </div>
                  </div>
                </div>

                <div class="agenda-content-col">
                  <div class="agenda-item-top">
                    <h4 class="agenda-item-title" title="<?php echo htmlspecialchars($agd['judul']); ?>"><?php echo htmlspecialchars($agd['judul']); ?></h4>
                    <span class="status-chip <?php echo $statusBadge; ?>">
                      <?php echo htmlspecialchars($status); ?>
                    </span>
                  </div>

                  <div class="agenda-tags-wrap">
                    <span class="agenda-meta-item agenda-meta-pimpinan" title="<?php echo htmlspecialchars($agd['pimpinan'] ?? 'Kakanwil'); ?>">
                      <i class="fa fa-user-circle"></i>
                      <span><?php echo htmlspecialchars($agd['pimpinan'] ?? 'Kakanwil'); ?></span>
                    </span>
                    <span class="agenda-meta-dot">&bull;</span>
                    <span class="agenda-meta-item agenda-meta-lokasi" title="<?php echo htmlspecialchars($agd['lokasi'] ?? '-'); ?>">
                      <i class="fa fa-map-marker"></i>
                      <span class="agenda-meta-text"><?php echo htmlspecialchars($agd['lokasi'] ?? '-'); ?></span>
                    </span>
                  </div>

                  <?php if (!empty($agd['keterangan'])): ?>
                    <div class="agenda-item-desc" title="<?php echo htmlspecialchars($agd['keterangan']); ?>">
                      <i class="fa fa-info-circle"></i>
                      <span><?php echo htmlspecialchars($agd['keterangan']); ?></span>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if ($totalPages > 1): ?>
            <div class="agenda-pagination-wrap">
              <div class="agenda-pagination-info">
                Menampilkan <strong><?php echo ($offset + 1); ?> - <?php echo min($offset + $perPage, $totalAgendaTampil); ?></strong> dari <strong><?php echo $totalAgendaTampil; ?></strong> kegiatan
              </div>
              <ul class="agenda-pagination-nav">
                <?php
                  $baseUrl = 'agenda.php?bulan=' . $bulanDipilih . '&tahun=' . $tahunDipilih;
                  if (!empty($tanggalDipilih)) {
                      $baseUrl .= '&tanggal=' . urlencode($tanggalDipilih);
                  }
                ?>
                <li>
                  <?php if ($page > 1): ?>
                    <a href="<?php echo $baseUrl . '&p=' . ($page - 1) . '#section-agenda'; ?>" class="page-link-btn" title="Halaman Sebelumnya">
                      <i class="fa fa-angle-left"></i>
                    </a>
                  <?php else: ?>
                    <span class="page-link-btn disabled"><i class="fa fa-angle-left"></i></span>
                  <?php endif; ?>
                </li>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                  <li>
                    <?php if ($p === $page): ?>
                      <span class="page-link-btn active"><?php echo $p; ?></span>
                    <?php else: ?>
                      <a href="<?php echo $baseUrl . '&p=' . $p . '#section-agenda'; ?>" class="page-link-btn">
                        <?php echo $p; ?>
                      </a>
                    <?php endif; ?>
                  </li>
                <?php endfor; ?>

                <li>
                  <?php if ($page < $totalPages): ?>
                    <a href="<?php echo $baseUrl . '&p=' . ($page + 1) . '#section-agenda'; ?>" class="page-link-btn" title="Halaman Berikutnya">
                      <i class="fa fa-angle-right"></i>
                    </a>
                  <?php else: ?>
                    <span class="page-link-btn disabled"><i class="fa fa-angle-right"></i></span>
                  <?php endif; ?>
                </li>
              </ul>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <div style="padding: 50px 20px; text-align: center; color: #64748b;">
            <i class="fa fa-calendar-o" style="font-size: 32px; color: #cbd5e1; margin-bottom: 10px; display: block;"></i>
            <div style="font-size: 13px; font-weight: 600; color: #475569;">Tidak ada agenda kegiatan pada tanggal ini.</div>
            <?php if (!empty($tanggalDipilih)): ?>
              <div style="margin-top: 12px;">
                <a href="agenda.php?bulan=<?php echo $bulanDipilih; ?>&tahun=<?php echo $tahunDipilih; ?>#section-agenda" class="btn-nav-ghost" style="font-size: 11px;">
                  Lihat Semua Agenda Bulan <?php echo $namaBulanIndo[$bulanDipilih]; ?>
                </a>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</section>

</main>

<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script>
var currentPejabatFilter = 'all';
var currentPejabatPage = 1;
var PEJABAT_MOBILE_PAGE_SIZE = 3;

function isMobilePejabat() {
  return window.innerWidth <= 768;
}

function updatePejabatDisplay() {
  var cards = Array.prototype.slice.call(document.querySelectorAll('.pejabat-card-item'));
  var paginationWrap = document.getElementById('pejabatPaginationWrap');
  var paginationNav = document.getElementById('pejabatPaginationNav');
  var rangeInfo = document.getElementById('pejabatRangeInfo');
  var totalInfo = document.getElementById('pejabatTotalInfo');

  var matchedCards = cards.filter(function(c) {
    var cardStatus = c.getAttribute('data-status');
    return currentPejabatFilter === 'all' || cardStatus === currentPejabatFilter;
  });

  var totalItems = matchedCards.length;

  if (!isMobilePejabat()) {
    cards.forEach(function(c) {
      var cardStatus = c.getAttribute('data-status');
      if (currentPejabatFilter === 'all' || cardStatus === currentPejabatFilter) {
        c.style.display = 'flex';
      } else {
        c.style.display = 'none';
      }
    });

    if (paginationWrap) {
      paginationWrap.style.display = 'none';
    }
    return;
  }

  var totalPages = Math.ceil(totalItems / PEJABAT_MOBILE_PAGE_SIZE);
  if (totalPages < 1) totalPages = 1;

  if (currentPejabatPage > totalPages) {
    currentPejabatPage = totalPages;
  }
  if (currentPejabatPage < 1) {
    currentPejabatPage = 1;
  }

  var startIndex = (currentPejabatPage - 1) * PEJABAT_MOBILE_PAGE_SIZE;
  var endIndex = startIndex + PEJABAT_MOBILE_PAGE_SIZE;

  cards.forEach(function(c) {
    c.style.display = 'none';
  });

  matchedCards.forEach(function(c, idx) {
    if (idx >= startIndex && idx < endIndex) {
      c.style.display = 'flex';
    } else {
      c.style.display = 'none';
    }
  });

  if (paginationWrap) {
    if (totalItems > PEJABAT_MOBILE_PAGE_SIZE) {
      paginationWrap.style.display = 'flex';

      if (rangeInfo) {
        rangeInfo.textContent = (startIndex + 1) + ' - ' + Math.min(endIndex, totalItems);
      }
      if (totalInfo) {
        totalInfo.textContent = totalItems;
      }

      if (paginationNav) {
        var navHtml = '';

        navHtml += '<li>';
        if (currentPejabatPage > 1) {
          navHtml += '<a href="javascript:void(0)" class="page-link-btn" onclick="changePejabatPage(' + (currentPejabatPage - 1) + '); return false;" title="Halaman Sebelumnya"><i class="fa fa-angle-left"></i></a>';
        } else {
          navHtml += '<span class="page-link-btn disabled"><i class="fa fa-angle-left"></i></span>';
        }
        navHtml += '</li>';

        for (var p = 1; p <= totalPages; p++) {
          navHtml += '<li>';
          if (p === currentPejabatPage) {
            navHtml += '<span class="page-link-btn active">' + p + '</span>';
          } else {
            navHtml += '<a href="javascript:void(0)" class="page-link-btn" onclick="changePejabatPage(' + p + '); return false;">' + p + '</a>';
          }
          navHtml += '</li>';
        }

        navHtml += '<li>';
        if (currentPejabatPage < totalPages) {
          navHtml += '<a href="javascript:void(0)" class="page-link-btn" onclick="changePejabatPage(' + (currentPejabatPage + 1) + '); return false;" title="Halaman Berikutnya"><i class="fa fa-angle-right"></i></a>';
        } else {
          navHtml += '<span class="page-link-btn disabled"><i class="fa fa-angle-right"></i></span>';
        }
        navHtml += '</li>';

        paginationNav.innerHTML = navHtml;
      }
    } else {
      paginationWrap.style.display = 'none';
    }
  }
}

function filterPejabat(status, btn) {
  currentPejabatFilter = status;
  currentPejabatPage = 1; // Selalu reset ke halaman 1 ketika tab filter diklik

  var buttons = document.querySelectorAll('.filter-pejabat-btn');
  buttons.forEach(function(b) {
    b.classList.remove('active');
  });
  if (btn) btn.classList.add('active');

  updatePejabatDisplay();
}

function changePejabatPage(page) {
  currentPejabatPage = page;
  updatePejabatDisplay();

  var header = document.querySelector('.pejabat-outer-header');
  if (header) {
    var rect = header.getBoundingClientRect();
    if (rect.top < 0) {
      header.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }
}

window.addEventListener('resize', function() {
  updatePejabatDisplay();
});
document.addEventListener('DOMContentLoaded', function() {
  updatePejabatDisplay();
});
updatePejabatDisplay();

function initAgendaAjax() {
  var container = document.getElementById('agenda-dynamic-container');
  if (!container) return;

  container.addEventListener('click', function(e) {
    var link = e.target.closest('a');
    if (!link) return;

    var href = link.getAttribute('href');
    if (!href || href.indexOf('agenda.php') === -1) return;

    e.preventDefault();
    loadAgendaAjax(href);
  });
}

function loadAgendaAjax(url) {
  var container = document.getElementById('agenda-dynamic-container');
  if (!container) {
    window.location.href = url;
    return;
  }

  container.style.transition = 'opacity 0.12s ease';
  container.style.opacity = '0.45';

  fetch(url)
    .then(function(res) {
      if (!res.ok) throw new Error('Network error');
      return res.text();
    })
    .then(function(html) {
      var parser = new DOMParser();
      var doc = parser.parseFromString(html, 'text/html');
      var newContainer = doc.getElementById('agenda-dynamic-container');

      if (newContainer) {
        container.innerHTML = newContainer.innerHTML;
        if (typeof wow !== 'undefined' && typeof wow.sync === 'function') {
          wow.sync();
        }
        if (window.history && window.history.pushState) {
          window.history.pushState(null, '', url);
        }
        var targetSec = document.getElementById('section-agenda');
        if (targetSec) {
          var rect = targetSec.getBoundingClientRect();
          if (rect.top < -20) {
            targetSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
        }
      } else {
        window.location.href = url;
      }
      container.style.opacity = '1';
    })
    .catch(function(err) {
      container.style.opacity = '1';
      window.location.href = url;
    });
}

window.addEventListener('popstate', function() {
  if (window.location.href.indexOf('agenda.php') !== -1) {
    loadAgendaAjax(window.location.href);
  }
});

window.addEventListener('DOMContentLoaded', function() {
  initAgendaAjax();

  var hasHash = window.location.hash === '#section-agenda';
  var hasParam = window.location.search.indexOf('tanggal=') !== -1 || window.location.search.indexOf('bulan=') !== -1;

  if (hasHash || hasParam) {
    setTimeout(function() {
      var targetSec = document.getElementById('section-agenda');
      if (targetSec) {
        targetSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }, 120);
  }
});
</script>
<script src="assets/js/wow.min.js"></script>
<script>
  var wow = new WOW({
    animateClass: 'animated',
    offset: 30
  });
  wow.init();
</script>
</body>
</html>
