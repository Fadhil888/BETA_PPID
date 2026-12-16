<?php
require_once __DIR__ . '/config/rate_limiter.php';
check_rate_limit(100, 60);

require_once __DIR__ . '/config/db.php';
$stats = get_ppid_stats();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>Statistik & Rekapitulasi Layanan - PPID Kanwil Kemenag Kaltara</title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/font-awesome.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/animate.css">
<link rel="stylesheet" type="text/css" href="assets/css/slick.css">
<link rel="stylesheet" type="text/css" href="assets/css/theme.css">
<link rel="stylesheet" type="text/css" href="assets/css/style.min.css">
<style>
.stat-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 20px;
  text-align: center;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  margin-bottom: 20px;
}
.stat-card .num {
  font-size: 32px;
  font-weight: 800;
  line-height: 1;
  margin: 10px 0 5px 0;
}
.stat-card .label-text {
  font-size: 13px;
  color: #64748b;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}
</style>
</head>
<body>
<div id="preloader">
  <div id="status">&nbsp;</div>
</div>
<a class="scrollToTop" href="#"><i class="fa fa-angle-up"></i></a>
<div class="container">
  <?php include('header.php');?>

  <section id="mainContent">
    <div class="content_top">
      <div class="row">
        <div class="col-lg-3 col-md-3 col-sm-3">
          <div class="content_middle_leftbar">
            <?php include('side-left.php');?>
          </div>
        </div>
        
        <div class="col-lg-6 col-md-6 col-sm-6">
          <div class="single_page_area wow fadeInDown">
            <h2 style="color:#000000;" class="post_titile">Statistik & Rekapitulasi Layanan Informasi Publik</h2>
            <p style="color: #64748b; font-size: 13px; margin-bottom: 20px;">
              Transparansi rekapitulasi penanganan permohonan informasi publik pada Kantor Wilayah Kementerian Agama Provinsi Kalimantan Utara.
            </p>

            <div class="row">
              <div class="col-md-4 col-sm-4">
                <div class="stat-card" style="border-top: 4px solid #006316;">
                  <div class="label-text">Total Permohonan</div>
                  <div class="num" style="color: #006316;"><?php echo htmlspecialchars((string)$stats['total']); ?></div>
                  <span style="font-size: 11px; color: #94a3b8;">Permohonan Masuk</span>
                </div>
              </div>
              <div class="col-md-4 col-sm-4">
                <div class="stat-card" style="border-top: 4px solid #006316;">
                  <div class="label-text">Terselesaikan</div>
                  <div class="num" style="color: #006316;"><?php echo htmlspecialchars((string)$stats['selesai']); ?></div>
                  <span style="font-size: 11px; color: #94a3b8;">Dipenuhi / Selesai</span>
                </div>
              </div>
              <div class="col-md-4 col-sm-4">
                <div class="stat-card" style="border-top: 4px solid #006316;">
                  <div class="label-text">Keberatan / Sengketa</div>
                  <div class="num" style="color: #333333;"><?php echo htmlspecialchars((string)$stats['keberatan']); ?></div>
                  <span style="font-size: 11px; color: #94a3b8;">Pengajuan Keberatan</span>
                </div>
              </div>
            </div>

            <h3 style="font-size: 15px; font-weight: 700; color: #1e293b; margin-top: 20px; margin-bottom: 12px;">
              Rekapitulasi Pelayanan Berdasarkan Media Permohonan
            </h3>
            <table class="table table-bordered table-striped" style="font-size: 13px;">
              <thead>
                <tr style="background: #f8fafc;">
                  <th style="width: 50px; text-align: center;">No</th>
                  <th>Kategori Saluran</th>
                  <th style="text-align: center;">Persentase</th>
                  <th style="text-align: center;">Status Rata-Rata</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td style="text-align: center;">1</td>
                  <td>Portal Web PPID Online</td>
                  <td style="text-align: center;"><strong>68%</strong></td>
                  <td style="text-align: center;"><span class="label label-success">1 - 3 Hari Kerja</span></td>
                </tr>
                <tr>
                  <td style="text-align: center;">2</td>
                  <td>Layanan Langsung (Datang ke Kantor)</td>
                  <td style="text-align: center;"><strong>22%</strong></td>
                  <td style="text-align: center;"><span class="label label-success">Selesai di Tempat / 1 Hari</span></td>
                </tr>
                <tr>
                  <td style="text-align: center;">3</td>
                  <td>Surat / Email Resmi / Pos</td>
                  <td style="text-align: center;"><strong>10%</strong></td>
                  <td style="text-align: center;"><span class="label label-info">3 - 5 Hari Kerja</span></td>
                </tr>
              </tbody>
            </table>

            <h3 style="font-size: 15px; font-weight: 700; color: #1e293b; margin-top: 25px; margin-bottom: 12px;">
              Standar Waktu Penyelesaian
            </h3>
            <div class="alert alert-info" style="font-size: 12px; line-height: 1.6; border-radius: 6px;">
              Sesuai UU No. 14 Tahun 2008 dan KMA No. 92 Tahun 2019, PPID Kanwil Kemenag Kaltara memberikan pemberitahuan tertulis atas permohonan informasi publik selambat-lambatnya <strong>10 (sepuluh) hari kerja</strong> sejak diterimanya permohonan, dan dapat diperpanjang paling lambat <strong>7 (tujuh) hari kerja</strong>.
            </div>

            <div style="text-align: center; margin-top: 25px;">
              <a href="ajukan.php" class="btn btn-success" style="background: #006316; border-color: #006316; font-weight: 700;">
                <i class="fa fa-pencil-square-o"></i> Ajukan Permohonan Informasi Sekarang
              </a>
            </div>

          </div>
        </div>

        <div class="col-lg-3 col-md-3 col-sm-3">
          <div class="content_middle_rightbar">
            <?php include('side-right.php');?>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<footer id="footer">
  <?php include('footer.php');?>
</footer>

<script src="assets/js/jquery.min.js"></script> 
<script src="assets/js/bootstrap.min.js"></script> 
<script src="assets/js/wow.min.js"></script> 
<script src="assets/js/slick.min.js"></script> 
<script src="assets/js/custom.min.js"></script>
</body>
</html>
