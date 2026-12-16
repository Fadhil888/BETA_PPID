<?php
require_once __DIR__ . '/config/rate_limiter.php';
check_rate_limit(60, 60);

require_once __DIR__ . '/config/db.php';

$successData = null;
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $nik = trim($_POST['nik'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $info = trim($_POST['info'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');

    if (empty($name) || empty($nik) || empty($phone) || empty($info) || empty($purpose)) {
        $errorMessage = "Mohon lengkapi semua kolom wajib (Nama, NIK, No. HP, Rincian Informasi, dan Tujuan Penggunaan).";
    } elseif (strlen($nik) < 16) {
        $errorMessage = "NIK harus terdiri dari minimal 16 digit angka sesuai KTP.";
    } else {
        $result = simpan_permohonan_ppid([
            'name' => $name,
            'nik' => $nik,
            'phone' => $phone,
            'email' => $email,
            'info' => $info,
            'purpose' => $purpose
        ]);

        if ($result && !empty($result['success'])) {
            $successData = $result;
        } else {
            $errorMessage = "Terjadi kendala teknis saat menyimpan data. Silakan coba kembali atau hubungi hotline kami.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>Formulir Permohonan Informasi Publik - PPID Kanwil Kemenag Kaltara</title>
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
    .form-card {
      padding: 24px 18px !important;
      margin: 15px auto !important;
      border-radius: 10px !important;
      width: 100% !important;
      box-shadow: 0 4px 15px rgba(0,0,0,0.04) !important;
    }
    /* Kecilkan lebar label dan kolom input form sedikit pada mode responsive */
    .form-card form,
    .form-card-header,
    .receipt-container {
      max-width: 92% !important;
      margin-left: auto !important;
      margin-right: auto !important;
    }
    .form-card .row {
      margin-left: 0 !important;
      margin-right: 0 !important;
    }
    .form-card .row > [class*="col-"] {
      padding-left: 0 !important;
      padding-right: 0 !important;
    }
    .form-card-header h2 {
      font-size: 20px !important;
      line-height: 1.3 !important;
    }
  }
  @media (max-width: 480px) {
    main.container {
      padding-left: 8px !important;
      padding-right: 8px !important;
    }
    .form-card {
      padding: 20px 14px !important;
      margin: 10px auto !important;
    }
    .form-card form,
    .form-card-header,
    .receipt-container {
      max-width: 90% !important;
      margin-left: auto !important;
      margin-right: auto !important;
    }
  }
  @media (max-width: 380px) {
    .form-card form,
    .form-card-header,
    .receipt-container {
      max-width: 88% !important;
      margin-left: auto !important;
      margin-right: auto !important;
    }
    .nav-action-btns .btn {
      font-size: 11px !important;
      padding: 5px 8px !important;
      gap: 4px !important;
    }
  }
  .form-card {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 8px 25px rgba(0,0,0,0.05);
    padding: 35px 40px;
    margin: 35px auto;
    max-width: 820px;
  }
  .form-card-header {
    text-align: center;
    border-bottom: 2px solid #f1f5f9;
    padding-bottom: 20px;
    margin-bottom: 25px;
  }
  .form-card-header h2 {
    color: #006316;
    font-family: 'Oswald', sans-serif;
    font-weight: 700;
    font-size: 26px;
    margin: 0;
    letter-spacing: 0.02em;
  }
  .section-title {
    font-size: 14px;
    font-weight: 800;
    color: #006316;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin: 25px 0 15px 0;
    display: flex;
    align-items: center;
    gap: 8px;
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 6px;
  }
  .form-group label {
    font-weight: 700;
    color: #334155;
    font-size: 13px;
    margin-bottom: 6px;
  }
  .form-control {
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    height: 42px;
    font-size: 13px;
    box-shadow: none;
    transition: all 0.2s;
  }
  textarea.form-control {
    height: auto;
  }
  .form-control:focus {
    border-color: #006316;
    box-shadow: 0 0 0 3px rgba(0, 99, 22, 0.15);
  }
  .required-star {
    color: #dc2626;
  }
  .btn-submit-ppid {
    background: #006316;
    border: 1px solid #006316;
    color: #ffffff;
    font-weight: 700;
    font-size: 15px;
    padding: 12px 30px;
    border-radius: 6px;
    letter-spacing: 0.02em;
    transition: all 0.2s;
  }
  .btn-submit-ppid:hover {
    background: #004d11;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(0, 99, 22, 0.35);
  }
  .receipt-container {
    background: #ffffff;
    border: 2px solid #006316;
    border-radius: 12px;
    padding: 35px;
    margin: 20px 0;
    position: relative;
  }
  .receipt-badge-header {
    text-align: center;
    margin-bottom: 25px;
  }
  .regno-highlight {
    font-size: 26px;
    font-weight: 800;
    color: #006316;
    background: #e8f5e9;
    padding: 8px 24px;
    border-radius: 30px;
    display: inline-block;
    letter-spacing: 0.05em;
    border: 1px dashed #006316;
    margin: 10px 0;
  }
  .portal-footer {
    text-align: center;
    padding: 25px 0;
    color: #64748b;
    font-size: 12px;
    border-top: 1px solid #e2e8f0;
    background: #ffffff;
    margin-top: 40px;
  }
  @media print {
    .portal-nav, .nav-action-btns, .btn-no-print, .portal-footer, #a11y-widget-container {
      display: none !important;
    }
    .form-card, .receipt-container {
      box-shadow: none !important;
      border: 1px solid #000000 !important;
      max-width: 100% !important;
      margin: 0 !important;
      padding: 15px !important;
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
          <a href="lacak.php" class="btn btn-default btn-sm" style="font-weight: 600; color: #006316;">
            <i class="fa fa-search"></i> Lacak Status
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
  <div class="form-card wow fadeInDown">
    <div class="form-card-header">
      <h2>Formulir Permohonan Informasi Publik</h2>
    </div>

    <?php if ($successData): ?>
      <div class="receipt-container">
        <div class="receipt-badge-header">
          <i class="fa fa-check-circle" style="font-size: 55px; color: #006316;"></i>
          <h3 style="color: #006316; font-weight: 800; margin: 10px 0 4px 0;">Permohonan Berhasil Terkirim!</h3>
          <p style="color: #475569; font-size: 13px;">Simpan dan catat Nomor Registrasi resmi Anda di bawah ini untuk melacak perkembangan dokumen.</p>
          <div class="regno-highlight"><?php echo htmlspecialchars($successData['regNo']); ?></div>
        </div>

        <table class="table table-bordered" style="background: #ffffff; font-size: 13px;">
          <tr>
            <td style="width: 35%; font-weight: 700; color: #334155; background: #f8fafc;">Nomor Registrasi</td>
            <td><strong style="color: #006316; font-size: 15px;"><?php echo htmlspecialchars($successData['regNo']); ?></strong></td>
          </tr>
          <tr>
            <td style="font-weight: 700; color: #334155; background: #f8fafc;">Nama Pemohon</td>
            <td><?php echo htmlspecialchars($successData['name']); ?></td>
          </tr>
          <tr>
            <td style="font-weight: 700; color: #334155; background: #f8fafc;">Informasi yang Dimohon</td>
            <td><?php echo nl2br(htmlspecialchars($successData['info'])); ?></td>
          </tr>
          <tr>
            <td style="font-weight: 700; color: #334155; background: #f8fafc;">Waktu Pengajuan</td>
            <td><?php echo htmlspecialchars($successData['date']); ?> WITA</td>
          </tr>
          <tr>
            <td style="font-weight: 700; color: #334155; background: #f8fafc;">Status Awal</td>
            <td><span class="label label-warning" style="font-size: 12px; background: #f59e0b;">PENDING / Menunggu Verifikasi Petugas</span></td>
          </tr>
        </table>

        <div class="btn-no-print" style="text-align: center; margin-top: 25px; display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
          <button onclick="window.print()" class="btn btn-default" style="font-weight: 700; padding: 10px 20px;">
            <i class="fa fa-print"></i> Cetak Tanda Terima
          </button>
          <a href="lacak.php?regNo=<?php echo urlencode($successData['regNo']); ?>" class="btn btn-success" style="background: #006316; border-color: #006316; font-weight: 700; padding: 10px 20px;">
            <i class="fa fa-search"></i> Lacak Status Sekarang
          </a>
          <a href="ajukan.php" class="btn btn-default" style="font-weight: 600; padding: 10px 20px;">
            Ajukan Permohonan Baru
          </a>
        </div>
      </div>

    <?php else: ?>

      <?php if ($errorMessage): ?>
        <div class="alert alert-danger" style="border-radius: 8px; font-size: 13px;">
          <i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($errorMessage); ?>
        </div>
      <?php endif; ?>

      <form action="ajukan.php" method="POST">
        <div class="section-title"><i class="fa fa-user"></i> Identitas Pemohon</div>
        
        <div class="form-group">
          <label for="name">Nama Lengkap Pemohon <span class="required-star">*</span></label>
          <input type="text" class="form-control" id="name" name="name" placeholder="Sesuai KTP / Tanda Pengenal Resmi" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
        </div>

        <div class="row">
          <div class="col-md-6 col-sm-6">
            <div class="form-group">
              <label for="nik">Nomor Induk Kependudukan (NIK) <span class="required-star">*</span></label>
              <input type="text" class="form-control" id="nik" name="nik" placeholder="16 digit angka KTP" maxlength="16" required value="<?php echo htmlspecialchars($_POST['nik'] ?? ''); ?>">
            </div>
          </div>
          <div class="col-md-6 col-sm-6">
            <div class="form-group">
              <label for="phone">Nomor HP / WhatsApp Aktif <span class="required-star">*</span></label>
              <input type="text" class="form-control" id="phone" name="phone" placeholder="Contoh: 081234567890" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            </div>
          </div>
        </div>

        <div class="form-group">
          <label for="email">Alamat Email (Opsional)</label>
          <input type="email" class="form-control" id="email" name="email" placeholder="Untuk pengiriman salinan dokumen elektronik" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>

        <div class="section-title"><i class="fa fa-file-text-o"></i> Rincian Kebutuhan Informasi</div>

        <div class="form-group">
          <label for="info">Rincian Informasi yang Dibutuhkan <span class="required-star">*</span></label>
          <textarea class="form-control" id="info" name="info" rows="4" placeholder="Sebutkan secara spesifik rincian informasi publik yang dibutuhkan..." required><?php echo htmlspecialchars($_POST['info'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
          <label for="purpose">Tujuan Penggunaan Informasi <span class="required-star">*</span></label>
          <textarea class="form-control" id="purpose" name="purpose" rows="3" placeholder="Jelaskan peruntukan informasi (misal: Penelitian, referensi kajian, akademis, dll)..." required><?php echo htmlspecialchars($_POST['purpose'] ?? ''); ?></textarea>
        </div>

        <div class="section-title"><i class="fa fa-check-square-o"></i> Pernyataan</div>

        <div class="form-group" style="background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0;">
          <div class="checkbox" style="margin: 0;">
            <label style="font-size: 13px; font-weight: 600; color: #334155;">
              <input type="checkbox" required> Saya menyatakan bahwa data identitas di atas adalah benar dan sah, serta informasi yang saya peroleh akan dipergunakan sesuai dengan ketentuan peraturan perundang-undangan.
            </label>
          </div>
        </div>

        <div style="text-align: center; margin-top: 30px;">
          <button type="submit" class="btn btn-submit-ppid">
            <i class="fa fa-paper-plane"></i> Kirim Permohonan
          </button>
        </div>
      </form>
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
