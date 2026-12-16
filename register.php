<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>Pendaftaran Pemohon - PPID Kanwil Kemenag Kaltara</title>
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
            <i class="fa fa-info-circle" style="font-size: 48px; color: #006316; margin-bottom: 15px;"></i>
            <h2 style="color: #006316; font-size: 20px; font-weight: 800; margin-top: 0;">Kemudahan Akses Informasi Publik</h2>
            <p style="color: #64748b; font-size: 14px; line-height: 1.7; margin: 15px 0 25px 0;">
              Masyarakat <strong>tidak perlu membuat akun atau mendaftar terlebih dahulu</strong> untuk mengajukan permohonan informasi publik di Kanwil Kemenag Kalimantan Utara. Anda dapat langsung mengisi formulir online dan memperoleh Nomor Registrasi pelacakan secara instan.
            </p>
            <div style="display: flex; gap: 10px; justify-content: center;">
              <a href="ajukan.php" class="btn btn-success" style="background: #006316; border-color: #006316; font-weight: 700; padding: 10px 20px;">
                <i class="fa fa-pencil-square-o"></i> Langsung Isi Formulir Permohonan
              </a>
              <a href="lacak.php" class="btn btn-default" style="font-weight: 600; padding: 10px 20px;">
                <i class="fa fa-search"></i> Lacak Status Permohonan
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
<script src="assets/js/custom.min.js"></script>
</body>
</html>
