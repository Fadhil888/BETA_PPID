<?php
require_once __DIR__ . '/config/rate_limiter.php';
check_rate_limit(60, 60);

require_once __DIR__ . '/config/db.php';

$query = trim($_GET['regNo'] ?? ($_POST['regNo'] ?? ''));
$searchResult = null;
$searched = false;

if (!empty($query)) {
    $searched = true;
    $searchResult = cari_permohonan_ppid($query);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>Lacak Status Permohonan - PPID Kanwil Kemenag Kaltara</title>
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
    background-color: #f1f5f9;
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
    .nav-action-btns .btn {
      font-size: 12px !important;
      padding: 6px 11px !important;
      white-space: nowrap !important;
      display: inline-flex !important;
      align-items: center !important;
      gap: 5px !important;
      border-radius: 6px !important;
    }
    main.container {
      padding-left: 10px !important;
      padding-right: 10px !important;
    }
    .tracking-card {
      padding: 22px 14px !important;
      margin: 15px auto !important;
      border-radius: 10px !important;
      width: 100% !important;
      box-shadow: 0 4px 15px rgba(0,0,0,0.04) !important;
    }
    .tracking-header {
      padding-bottom: 14px !important;
      margin-bottom: 18px !important;
    }
    .tracking-header h2 {
      font-size: 20px !important;
      line-height: 1.3 !important;
    }
    .search-form-box {
      padding: 14px 12px !important;
      margin-bottom: 20px !important;
      border-radius: 8px !important;
    }
    .search-input-group {
      gap: 8px !important;
    }
    .search-input-group input {
      height: 44px !important;
      padding: 8px 12px !important;
      font-size: 14px !important;
    }
    .btn-lacak-submit {
      height: 44px !important;
      padding: 0 16px !important;
      font-size: 14px !important;
      white-space: nowrap !important;
      flex-shrink: 0 !important;
    }
    .timeline-tracker {
      margin: 22px 0 25px 0 !important;
    }
    .timeline-track-bar {
      top: 18px !important;
      left: 8% !important;
      right: 8% !important;
    }
    .tracker-circle {
      width: 36px !important;
      height: 36px !important;
      font-size: 14px !important;
      margin-bottom: 6px !important;
      border-width: 2.5px !important;
    }
    .tracker-label {
      font-size: 10.5px !important;
      line-height: 1.25 !important;
    }
    .result-panel {
      margin-top: 20px !important;
      border-radius: 8px !important;
    }
    .result-panel-header {
      padding: 12px 14px !important;
    }
    .result-panel-header strong {
      font-size: 16px !important;
    }
    .status-badge-lg {
      padding: 5px 12px !important;
      font-size: 11.5px !important;
    }
    .result-table td {
      padding: 10px 12px !important;
      font-size: 12.5px !important;
    }
    .result-table td:first-child {
      width: 38% !important;
    }
    .official-notes-box {
      margin: 14px 10px !important;
      padding: 12px 12px !important;
    }
    .btn-no-print {
      gap: 8px !important;
    }
    .btn-no-print .btn {
      font-size: 12px !important;
      padding: 8px 12px !important;
      width: 100% !important;
      max-width: 100% !important;
    }
  }
  @media (max-width: 480px) {
    main.container {
      padding-left: 6px !important;
      padding-right: 6px !important;
    }
    .tracking-card {
      padding: 16px 10px !important;
      margin: 10px auto !important;
    }
    .search-form-box {
      padding: 12px 10px !important;
    }
    .search-input-group {
      gap: 6px !important;
    }
    .search-input-group input {
      font-size: 13px !important;
      padding: 8px 10px !important;
    }
    .btn-lacak-submit {
      padding: 0 14px !important;
      font-size: 13px !important;
    }
    .tracker-circle {
      width: 32px !important;
      height: 32px !important;
      font-size: 12px !important;
    }
    .tracker-label {
      font-size: 9.5px !important;
    }
    .timeline-track-bar {
      top: 16px !important;
    }
    .result-table td {
      padding: 8px 10px !important;
      font-size: 12px !important;
    }
    .official-notes-box {
      margin: 12px 6px !important;
      padding: 10px 10px !important;
    }
  }
  @media (max-width: 380px) {
    .nav-action-btns .btn {
      font-size: 11px !important;
      padding: 5px 8px !important;
      gap: 4px !important;
    }
  }
  .tracking-card {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 8px 25px rgba(0,0,0,0.05);
    padding: 35px 40px;
    margin: 35px auto;
    max-width: 840px;
  }
  .tracking-header {
    text-align: center;
    border-bottom: 2px solid #f1f5f9;
    padding-bottom: 20px;
    margin-bottom: 25px;
  }
  .tracking-header h2 {
    color: #006316;
    font-family: 'Oswald', sans-serif;
    font-weight: 700;
    font-size: 26px;
    margin: 0;
    letter-spacing: 0.02em;
  }
  .search-form-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 30px;
  }
  .search-form-box label {
    font-weight: 700;
    color: #334155;
    font-size: 13px;
    margin-bottom: 8px;
    display: block;
  }
  .search-input-group {
    display: flex;
    gap: 10px;
  }
  .search-input-group input {
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    height: 48px;
    font-size: 14px;
    padding: 10px 16px;
    box-shadow: none;
    flex: 1;
  }
  .search-input-group input:focus {
    border-color: #006316;
    box-shadow: 0 0 0 3px rgba(0, 99, 22, 0.15);
    outline: none;
  }
  .btn-lacak-submit {
    background: #006316;
    border: 1px solid #006316;
    color: #ffffff;
    font-weight: 700;
    font-size: 14px;
    padding: 0 25px;
    border-radius: 6px;
    letter-spacing: 0.02em;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s;
  }
  .btn-lacak-submit:hover {
    background: #004d11;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(0, 99, 22, 0.35);
  }

  /* Visual Progress Tracker */
  .timeline-tracker {
    display: flex;
    justify-content: space-between;
    position: relative;
    margin: 30px 0 35px 0;
  }
  .timeline-track-bar {
    position: absolute;
    top: 20px;
    left: 12.5%;
    right: 12.5%;
    height: 4px;
    background: #e2e8f0;
    z-index: 1;
    border-radius: 2px;
    overflow: hidden;
  }
  .timeline-track-bar .timeline-progress {
    height: 100%;
    background: #006316;
    transition: width 0.4s ease;
    border-radius: 2px;
  }
  .tracker-step {
    position: relative;
    z-index: 3;
    text-align: center;
    flex: 1;
  }
  .tracker-circle {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #ffffff;
    border: 3px solid #cbd5e1;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 8px auto;
    font-size: 16px;
    color: #94a3b8;
    transition: all 0.2s;
  }
  .tracker-label {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    line-height: 1.3;
  }
  .tracker-step.completed .tracker-circle {
    background: #006316;
    border-color: #006316;
    color: #ffffff;
  }
  .tracker-step.completed .tracker-label {
    color: #006316;
  }
  .tracker-step.active .tracker-circle {
    background: #ffffff;
    border-color: #006316;
    color: #006316;
    box-shadow: 0 0 0 4px rgba(0, 99, 22, 0.2);
  }
  .tracker-step.active .tracker-label {
    color: #006316;
  }
  .tracker-step.rejected .tracker-circle {
    background: #dc2626;
    border-color: #dc2626;
    color: #ffffff;
  }
  .tracker-step.rejected .tracker-label {
    color: #dc2626;
  }

  .status-badge-lg {
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 800;
    display: inline-block;
    letter-spacing: 0.03em;
  }
  .status-pending { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
  .status-proses { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
  .status-selesai { background: #dcfce7; color: #006316; border: 1px solid #bbf7d0; }
  .status-ditolak { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

  .result-panel {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    margin-top: 25px;
    background: #ffffff;
  }
  .result-panel-header {
    background: #f8fafc;
    padding: 16px 20px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
  }
  .result-table {
    margin-bottom: 0;
    font-size: 13px;
  }
  .result-table td {
    padding: 12px 20px !important;
  }
  .official-notes-box {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 8px;
    padding: 16px;
    margin: 20px;
  }
  .help-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    padding: 20px;
    border-radius: 10px;
    margin-top: 30px;
  }
  @media print {
    .portal-nav, .nav-action-btns, .btn-no-print, #footer, #a11y-widget-container, .search-form-box {
      display: none !important;
    }
    .tracking-card {
      box-shadow: none !important;
      border: none !important;
      max-width: 100% !important;
      margin: 0 !important;
      padding: 10px !important;
    }
  }
</style>
</head>
<body>

<header class="portal-nav">
  <div class="container">
    <div class="row portal-nav-row" style="display: flex; align-items: center;">
      <div class="col-xs-12 col-sm-6 brand-col">
        <a href="index.php" class="brand-link">
          <img src="images/logo1.png" alt="PPID Kemenag Kaltara">
        </a>
      </div>
      <div class="col-xs-12 col-sm-6 actions-col">
        <div class="nav-action-btns">
          <a href="index.php" class="btn btn-default btn-sm" style="font-weight: 600;">
            <i class="fa fa-arrow-left"></i> Beranda PPID
          </a>
          <a href="ajukan.php" class="btn btn-default btn-sm" style="font-weight: 600; color: #006316;">
            <i class="fa fa-edit"></i> Ajukan Permohonan
          </a>
          <a href="https://wa.me/6285111646161" target="_blank" class="btn btn-success btn-sm" style="background: #006316; border-color: #006316; font-weight: 600;">
            <i class="fa fa-whatsapp"></i> Hotline
          </a>
        </div>
      </div>
    </div>
  </div>
</header>

<main class="container">
  <div class="tracking-card wow fadeInDown">
    <div class="tracking-header">
      <h2>Lacak Status Permohonan Informasi</h2>
    </div>

    <div class="search-form-box">
      <form action="lacak.php" method="GET">
        <label for="regNo">Nomor Registrasi Permohonan</label>
        <div class="search-input-group">
          <input type="text" id="regNo" name="regNo" placeholder="Masukkan nomor registrasi (contoh: PPID-2026-XXXX)" value="<?php echo htmlspecialchars($query); ?>" required>
          <button type="submit" class="btn-lacak-submit">
            <i class="fa fa-search"></i> Lacak
          </button>
        </div>
      </form>
    </div>

    <?php if ($searched): ?>
      <?php if ($searchResult): ?>
        <?php 
          $rawStatus = strtoupper($searchResult['status'] ?? 'PENDING');
          $badgeClass = 'status-pending';
          $progressWidth = '33.3%';
          $step1 = 'completed';
          $step2 = 'active';
          $step3 = '';
          $step4 = '';

          if ($rawStatus === 'PROSES') {
              $badgeClass = 'status-proses';
              $progressWidth = '66.6%';
              $step1 = 'completed';
              $step2 = 'completed';
              $step3 = 'active';
              $step4 = '';
          } elseif ($rawStatus === 'SELESAI' || $rawStatus === 'SUDAH_RESPON') {
              $badgeClass = 'status-selesai';
              $progressWidth = '100%';
              $step1 = 'completed';
              $step2 = 'completed';
              $step3 = 'completed';
              $step4 = 'completed';
          } elseif ($rawStatus === 'DITOLAK' || $rawStatus === 'KEBERATAN') {
              $badgeClass = 'status-ditolak';
              $progressWidth = '33.3%';
              $step1 = 'completed';
              $step2 = 'rejected';
          }
        ?>

        <div class="timeline-tracker">
          <div class="timeline-track-bar">
            <div class="timeline-progress" style="width: <?php echo $progressWidth; ?>;"></div>
          </div>
          
          <div class="tracker-step <?php echo $step1; ?>">
            <div class="tracker-circle"><i class="fa fa-file-text-o"></i></div>
            <div class="tracker-label">Permohonan<br/>Diajukan</div>
          </div>

          <div class="tracker-step <?php echo $step2; ?>">
            <div class="tracker-circle"><i class="fa fa-check-square-o"></i></div>
            <div class="tracker-label">Verifikasi<br/>Berkas</div>
          </div>

          <div class="tracker-step <?php echo $step3; ?>">
            <div class="tracker-circle"><i class="fa fa-hourglass-half"></i></div>
            <div class="tracker-label">Sedang<br/>Diproses</div>
          </div>

          <div class="tracker-step <?php echo $step4; ?>">
            <div class="tracker-circle"><i class="fa fa-flag-checkered"></i></div>
            <div class="tracker-label">Selesai &bull;<br/>Tanggapan Siap</div>
          </div>
        </div>

        <div class="result-panel">
          <div class="result-panel-header">
            <div>
              <span style="color: #64748b; font-size: 12px; display: block;">Nomor Registrasi:</span>
              <strong style="font-size: 18px; color: #006316; letter-spacing: 0.03em;"><?php echo htmlspecialchars($searchResult['regNo']); ?></strong>
            </div>
            <div>
              <span class="status-badge-lg <?php echo $badgeClass; ?>">
                Status: <?php echo htmlspecialchars($rawStatus); ?>
              </span>
            </div>
          </div>

          <table class="table table-striped result-table">
            <tr>
              <td style="width: 32%; font-weight: 700; color: #334155;">Nama Pemohon</td>
              <td><strong><?php echo htmlspecialchars($searchResult['name']); ?></strong></td>
            </tr>
            <tr>
              <td style="font-weight: 700; color: #334155;">Waktu Pengajuan</td>
              <td><?php echo htmlspecialchars($searchResult['createdAt'] ?? date('d-m-Y')); ?></td>
            </tr>
            <tr>
              <td style="font-weight: 700; color: #334155;">Informasi yang Dimohon</td>
              <td><?php echo nl2br(htmlspecialchars($searchResult['info'])); ?></td>
            </tr>
            <tr>
              <td style="font-weight: 700; color: #334155;">Tujuan Penggunaan</td>
              <td><?php echo nl2br(htmlspecialchars($searchResult['purpose'])); ?></td>
            </tr>
          </table>

          <?php if (!empty($searchResult['statusNotes'])): ?>
            <div class="official-notes-box">
              <h4 style="font-size: 14px; font-weight: 800; color: #006316; margin-top: 0; display: flex; align-items: center; gap: 6px;">
                <i class="fa fa-commenting-o"></i> Catatan & Tindak Lanjut Petugas PPID:
              </h4>
              <p style="font-size: 13px; color: #166534; margin: 0; line-height: 1.6;">
                <?php echo nl2br(htmlspecialchars($searchResult['statusNotes'])); ?>
              </p>
            </div>
          <?php endif; ?>
        </div>

        <div class="btn-no-print" style="text-align: center; margin-top: 25px; display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
          <button onclick="window.print()" class="btn btn-default" style="font-weight: 700; padding: 10px 20px;">
            <i class="fa fa-print"></i> Cetak Status Permohonan
          </button>
          <a href="https://wa.me/6285111646161?text=Halo%20PPID%20Kemenag%20Kaltara,%20saya%20ingin%20menanyakan%20permohonan%20dengan%20No%20Registrasi%20<?php echo urlencode($searchResult['regNo']); ?>" target="_blank" class="btn btn-success" style="background: #006316; border-color: #006316; font-weight: 700; padding: 10px 20px;">
            <i class="fa fa-whatsapp"></i> Konfirmasi via WhatsApp
          </a>
          <a href="lacak.php" class="btn btn-default" style="font-weight: 600; padding: 10px 20px;">
            Lacak Nomor Lain
          </a>
        </div>

      <?php else: ?>
        <div class="alert alert-warning" style="border-radius: 8px; font-size: 13px; padding: 18px;">
          <h4 style="font-size: 15px; font-weight: 700; margin: 0 0 6px 0; color: #92400e;">
            <i class="fa fa-exclamation-triangle"></i> Permohonan Tidak Ditemukan
          </h4>
          <p style="margin: 0; color: #78350f;">
            Data permohonan dengan Nomor Registrasi <strong>"<?php echo htmlspecialchars($query); ?>"</strong> belum tercatat di sistem kami. Pastikan nomor registrasi (format: <code>PPID-2026-XXXX</code>) yang Anda masukkan sudah benar.
          </p>
        </div>
      <?php endif; ?>
    <?php endif; ?>

  </div>
</main>

<footer id="footer" style="margin-top: 40px;">
  <?php include __DIR__ . '/footer.php'; ?>
</footer>

<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/js/wow.min.js"></script>
<script>
  new WOW({ animateClass: 'animated', offset: 30 }).init();
</script>
</body>
</html>
