<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>Bantuan Akses - PPID Kanwil Kemenag Kaltara</title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/font-awesome.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/animate.css">
<link rel="stylesheet" type="text/css" href="assets/css/theme.css">
<link rel="stylesheet" type="text/css" href="assets/css/style.min.css">
</head>
<body>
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
          <div class="single_page_area wow fadeInDown" style="text-align: center;">
            <i class="fa fa-question-circle" style="font-size: 48px; color: #d97706; margin-bottom: 15px;"></i>
            <h2 style="color: #1e293b; font-size: 20px; font-weight: 800; margin-top: 0;">Bantuan Akses Akun & Pelacakan</h2>
            <p style="color: #64748b; font-size: 14px; line-height: 1.7; margin: 15px 0 25px 0;">
              Jika Anda merupakan petugas admin yang mengalami kendala login, atau pemohon yang lupa Nomor Registrasi, silakan hubungi Administrator Sistem melalui kontak resmi berikut:
            </p>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; margin-bottom: 20px; text-align: left; font-size: 13px;">
              <strong>Desk Layanan Informasi PPID:</strong><br/>
              <i class="fa fa-whatsapp"></i> WhatsApp: <a href="https://wa.me/6285111646161" target="_blank" style="color: #006316; font-weight: 700;">0851-1164-6161</a><br/>
              <i class="fa fa-envelope"></i> Email: <a href="mailto:kanwilkaltara@kemenag.go.id" style="color: #006316;">kanwilkaltara@kemenag.go.id</a><br/>
              <i class="fa fa-map-marker"></i> Alamat: Jl. Ahmad Yani Poros Bulungan-Berau Km.2 Tanjung Selor 77212
            </div>
            <a href="login.php" class="btn btn-default" style="font-weight: 600;">
              <i class="fa fa-arrow-left"></i> Kembali ke Halaman Login
            </a>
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
<script src="assets/js/custom.min.js"></script>
</body>
</html>
