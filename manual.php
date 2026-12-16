
<!DOCTYPE html>
<html>
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>PPID Kementerian Agama</title>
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
td
{
  height:30px;
}

</style>
<!--[if lt IE 9]>
<script src="assets/js/html5shiv.min.js"></script>
<script src="assets/js/respond.min.js"></script>
<![endif]-->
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
               <h2 style="color:#000000;" class="post_titile">Permohonan Informasi Manual</h2>
                <div class="single_page_content">
                    <p>Dokumen-dokumen terkait layanan informasi:</p>
                  <table border="1">
                      <tr>
                          <td>Formulir Permohonan Informasi</td>
                          <td><a href="files/permohonan/41formulir permohonan informasi-ok.pdf">lihat</a></td>
                      </tr>
                      <tr>
                          <td>Formulir Keberatan</td>
                          <td><a href="files/permohonan/86formulir-Keberatan-ok.pdf">lihat</a></td>
                      </tr>
                      <tr>
                          <td>Pemberitahuan Tertulis</td>
                          <td><a href="files/permohonan/63Formulir pemberitahuan tertulis-ok.pdf">lihat</a></td>
                      </tr>
                      <tr>
                          <td>Surat Keputusan Penolakan Permohonan Informasi</td>
                          <td><a href="files/permohonan/96formulir surat keputusan penolakan-ok.pdf">lihat</a></td>
                      </tr>
                  </table>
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
<?php include('./footer.php');?>
</footer>
<script src="assets/js/jquery.min.js"></script> 
<script src="assets/js/bootstrap.min.js"></script> 
<script src="assets/js/wow.min.js"></script> 
<script src="assets/js/slick.min.js"></script> 
<script src="assets/js/custom.min.js"></script>
</body>
</html>