<?php
require_once __DIR__ . '/config/rate_limiter.php';
check_rate_limit(60, 60);

require_once __DIR__ . '/config/db.php';
$newsItems = get_kemenag_news(5);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>PPID Kantor Wilayah Kementerian Agama Provinsi Kalimantan Utara</title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Portal Pejabat Pengelola Informasi dan Dokumentasi (PPID) Kantor Wilayah Kementerian Agama Provinsi Kalimantan Utara">
<link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/font-awesome.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/animate.css">
<link rel="stylesheet" type="text/css" href="assets/css/slick.css">
<link rel="stylesheet" type="text/css" href="assets/css/theme.css">
<link rel="stylesheet" type="text/css" href="assets/css/style.min.css?v=1.8">
<style>
td { height:30px; }
.welcome_banner {
  margin-bottom: 25px;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 4px 12px rgba(0,0,0,0.08);
  border: 1px solid #e2e8f0;
}
.welcome_banner img {
  width: 100%;
  height: auto;
  display: block;
}

/* Slider Sorotan Berita Utama - Overlay Judul di Atas Gambar */
.content_middle_middle {
  border-left: none !important;
  border-right: none !important;
  margin-top: 0 !important;
  float: none !important;
  width: 100% !important;
  position: relative;
}
.content_middle_middle:before,
.content_middle_middle:after {
  display: none !important;
}

.content_middle_middle .slick_slider2 {
  position: relative;
  overflow: hidden;
  border-radius: 8px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  margin-bottom: 20px;
  background: #0f172a;
}

/* Biarkan Slick menghitung lebar slide secara alami tanpa dipaksa 100%!important yang memicu slide turun baris */
.single_featured_slide {
  height: 330px;
  background: #0f172a;
  border-radius: 8px;
  overflow: hidden;
}

.slider_item_box {
  display: block;
  position: relative;
  width: 100%;
  height: 100%;
  overflow: hidden;
  border-radius: 8px;
  text-decoration: none !important;
}

.slider_item_box img {
  width: 100% !important;
  height: 100% !important;
  display: block;
  border-radius: 8px;
  object-fit: cover !important;
  transition: transform 0.4s ease;
}

.slider_item_box:hover img {
  transform: scale(1.04);
}

@media (max-width: 767px) {
  .content_middle_middle .slick_slider2,
  .single_featured_slide,
  .slider_item_box {
    height: 240px !important;
    max-height: 240px !important;
  }
  .slider_item_box img {
    height: 100% !important;
    object-fit: cover !important;
  }
}

/* Tombol Navigasi Prev/Next di Sudut Atas Gambar */
.content_middle_middle .slick-prev, 
.content_middle_middle .slick-next {
  position: absolute !important;
  top: 15px !important;
  z-index: 25 !important;
  width: 32px !important;
  height: 32px !important;
  border-radius: 6px !important;
  background-color: #006316 !important;
  border: 1px solid rgba(255, 255, 255, 0.45) !important;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.4) !important;
  transition: all 0.2s ease !important;
  padding: 0 !important;
  cursor: pointer !important;
}
.content_middle_middle .slick-prev {
  left: 15px !important;
}
.content_middle_middle .slick-next {
  left: 54px !important;
  right: auto !important;
}
.content_middle_middle .slick-prev:hover,
.content_middle_middle .slick-next:hover {
  background-color: #004d11 !important;
  opacity: 1 !important;
  transform: scale(1.06);
}

/* Indikator Dots di Sudut Kanan Atas Gambar */
.content_middle_middle .slick-dots {
  position: absolute !important;
  top: 16px !important;
  right: 15px !important;
  bottom: auto !important;
  left: auto !important;
  width: auto !important;
  margin: 0 !important;
  padding: 4px 8px !important;
  background: rgba(0, 0, 0, 0.45) !important;
  border-radius: 12px !important;
  z-index: 25 !important;
  display: flex !important;
  align-items: center !important;
  gap: 5px !important;
}
.content_middle_middle .slick-dots li {
  margin: 0 !important;
  width: 8px !important;
  height: 8px !important;
  display: inline-block !important;
}
.content_middle_middle .slick-dots li button {
  width: 8px !important;
  height: 8px !important;
  padding: 0 !important;
  border-radius: 50% !important;
  background: rgba(255, 255, 255, 0.55) !important;
}
.content_middle_middle .slick-dots li button:before {
  display: none !important;
}
.content_middle_middle .slick-dots li.slick-active button {
  background: #22c55e !important;
  transform: scale(1.3);
}

/* Caption Overlay di Bawah Gambar dengan Gradasi Hitam */
.slider_caption_overlay {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  background: linear-gradient(to top, rgba(0, 0, 0, 0.94) 0%, rgba(0, 0, 0, 0.65) 55%, rgba(0, 0, 0, 0.05) 90%, transparent 100%);
  padding: 45px 20px 18px 20px;
  z-index: 5;
  text-align: left;
  border-radius: 0 0 8px 8px;
  pointer-events: none;
}
.slider_caption_overlay .slider_date_badge {
  display: inline-block;
  font-size: 11px;
  color: #a7f3d0;
  font-weight: 700;
  margin-bottom: 5px;
  text-shadow: 0 1px 3px rgba(0,0,0,0.8);
}
.slider_caption_overlay h4 {
  color: #ffffff !important;
  font-family: 'Oswald', sans-serif;
  font-size: 18px;
  font-weight: 700;
  line-height: 1.35;
  margin: 0;
  text-shadow: 0 2px 5px rgba(0,0,0,0.9);
  letter-spacing: 0.02em;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.slider_item_box:hover .slider_caption_overlay h4 {
  color: #dcfce7 !important;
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
          <div class="welcome_banner wow fadeIn">
            <img src="images/banner1.png" alt="Selamat Datang di Portal PPID Kantor Wilayah Kementerian Agama Provinsi Kalimantan Utara" class="img-responsive">
          </div>

          <h3 style="font-size: 16px; font-weight: 700; color: #006316; border-bottom: 2px solid #006316; padding-bottom: 6px; margin-bottom: 15px;">
            Sorotan & Berita Utama
          </h3>

          <?php if (!empty($newsItems)): ?>
          <div class="content_middle_middle">
            <div class="slick_slider2">
              <?php foreach($newsItems as $v): ?>
                <div class="single_featured_slide"> 
                  <a href="<?php echo htmlspecialchars($v['link']); ?>" target="_blank" class="slider_item_box">
                    <img src="<?php echo htmlspecialchars($v['full_img'] ?? $v['img']); ?>" alt="<?php echo htmlspecialchars($v['title']); ?>" style="object-position: <?php echo htmlspecialchars($v['img_position'] ?? 'center 50%'); ?> !important; object-fit: <?php echo htmlspecialchars($v['img_fit'] ?? 'cover'); ?> !important;" />
                    <div class="slider_caption_overlay">
                      <?php if (!empty($v['published_at'])): ?>
                        <span class="slider_date_badge"><i class="fa fa-calendar"></i> <?php echo htmlspecialchars($v['published_at']); ?></span>
                      <?php endif; ?>
                      <h4><?php echo htmlspecialchars($v['title']); ?></h4>
                    </div>
                  </a>
                </div>
              <?php endforeach; ?>
            </div>
          </div> 
          <?php endif; ?> 

          <div class="single_bottom_rightbar" style="margin-top: 25px;">
            <?php include('news.php');?>
          </div>

          <div style="text-align: center; margin: 25px 0;">
            <a href="https://kaltara.kemenag.go.id" target="_blank" class="btn btn-success" style="background: #006316; border-color: #006316; font-weight: 600; padding: 8px 20px; border-radius: 6px;">
              <i class="fa fa-globe"></i> Kunjungi Portal Kemenag Kaltara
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
<script src="assets/js/slick.min.js"></script> 
<script src="assets/js/custom.min.js"></script>
</body>
</html>