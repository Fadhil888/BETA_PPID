<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>Jadwal Pelayanan - PPID Kanwil Kemenag Kaltara</title>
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
.schedule-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 20px;
  margin-bottom: 20px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.schedule-card h3 {
  color: #006316;
  font-size: 16px;
  font-weight: 700;
  margin-top: 0;
  margin-bottom: 15px;
  border-bottom: 1px solid #f1f5f9;
  padding-bottom: 8px;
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
            <h2 style="color:#000000;" class="post_titile">Jadwal Pelayanan Informasi Publik (WITA)</h2>
            <div class="single_page_content">
              <br/>
              <p style="line-height: 1.8; text-align: justify;">
                Layanan permohonan informasi langsung pada Meja Layanan PPID Unit Kantor Wilayah Kementerian Agama Provinsi Kalimantan Utara dilaksanakan pada hari kerja (Senin s.d Jumat) dengan zona waktu <strong>WITA (Waktu Indonesia Tengah)</strong>:
              </p>

              <div class="schedule-card" style="border-top: 4px solid #006316;">
                <h3>1. SENIN s.d KAMIS</h3>
                <table class="table table-bordered" style="font-size: 13px; margin-bottom: 0;">
                  <tr>
                    <td style="width: 40%; font-weight: 700; background: #f8fafc;">Jam Layanan</td>
                    <td><strong style="color: #006316;">08.00 WITA - 16.00 WITA</strong></td>
                  </tr>
                  <tr>
                    <td style="font-weight: 700; background: #f8fafc;">Istirahat, Sholat & Makan</td>
                    <td>12.00 WITA - 13.00 WITA</td>
                  </tr>
                </table>
              </div>

              <div class="schedule-card" style="border-top: 4px solid #006316;">
                <h3>2. JUMAT</h3>
                <table class="table table-bordered" style="font-size: 13px; margin-bottom: 0;">
                  <tr>
                    <td style="width: 40%; font-weight: 700; background: #f8fafc;">Jam Layanan</td>
                    <td><strong style="color: #006316;">08.00 WITA - 16.00 WITA</strong></td>
                  </tr>
                  <tr>
                    <td style="font-weight: 700; background: #f8fafc;">Istirahat, Sholat Jumat & Makan</td>
                    <td>11.30 WITA - 13.30 WITA</td>
                  </tr>
                </table>
              </div>

              <div class="alert alert-success" style="font-size: 13px; line-height: 1.7; border-radius: 6px;">
                <strong>Layanan Online 24 Jam:</strong><br/>
                Pengajuan permohonan informasi publik secara daring melalui website dapat dilakukan kapan saja (24 jam / 7 hari). Permohonan yang masuk di luar jam kerja atau hari libur akan segera diproses pada hari kerja berikutnya.
              </div>

              <div style="text-align: center; margin-top: 20px;">
                <a href="ajukan.php" class="btn btn-success" style="background: #006316; border-color: #006316; font-weight: 700;">
                  <i class="fa fa-pencil-square-o"></i> Ajukan Permohonan Daring Sekarang
                </a>
              </div>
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