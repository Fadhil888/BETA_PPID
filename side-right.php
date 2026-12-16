<div class="single_sidebar wow fadeInDown" style="background: transparent; padding: 10px 18px 24px 18px; border: none; border-bottom: 1px solid #e2e8f0; margin-bottom: 28px;">
  <h4 style="margin-top: 5px; font-weight: 700; color: #006316; border-bottom: 2px solid #006316; padding-bottom: 8px;">
    Hubungi Kami
  </h4>
  <div style="font-size: 13px; color: #334155; line-height: 1.6; margin-top: 10px;">
    <strong style="color: #0f172a;">Sekretariat PPID Unit</strong><br/>
    Kantor Wilayah Kementerian Agama Provinsi Kalimantan Utara<br/>
    <span style="color: #64748b; font-size: 12px;"><i class="fa fa-map-marker"></i> Jl. Ahmad Yani Poros Bulungan-Berau Km.2 Tanjung Selor, Bulungan 77212</span>

    <div style="border-top: 1px solid #e2e8f0; padding-top: 12px; margin-top: 14px;">
      <strong style="font-size: 12px; color: #475569; display: block; margin-bottom: 8px;">Media Sosial Resmi:</strong>
      <div style="display: flex; flex-direction: column; gap: 6px;">
        <a href="https://kaltara.kemenag.go.id/" target="_blank" class="social-widget-link" title="Website Resmi Kanwil Kemenag Kaltara">
          <img src="images/logo_kemenag.png" alt="Website" class="social-widget-icon">
          <span class="social-widget-text" style="color: #006316;">kaltara.kemenag.go.id</span>
        </a>
        <a href="mailto:kanwilkaltara@kemenag.go.id" class="social-widget-link" title="Email Resmi Kanwil Kemenag Kaltara">
          <img src="images/email.png?v=2" alt="Email" class="social-widget-icon">
          <span class="social-widget-text" style="color: #ea4335;">kanwilkaltara@kemenag.go.id</span>
        </a>
        <a href="https://www.instagram.com/kemenagkaltara/?hl=id" target="_blank" class="social-widget-link" title="Instagram Resmi @kemenagkaltara">
          <img src="images/ig.png" alt="Instagram" class="social-widget-icon is-round">
          <span class="social-widget-text" style="color: #e1306c;">@kemenagkaltara</span>
        </a>
        <a href="https://www.youtube.com/c/kanwilkemenagkaltara" target="_blank" class="social-widget-link" title="YouTube Resmi Kanwil Kemenag Kaltara">
          <img src="images/yt.png" alt="YouTube" class="social-widget-icon is-round">
          <span class="social-widget-text" style="color: #dc2626;">Kanwil Kemenag Kaltara</span>
        </a>
        <a href="https://www.facebook.com/kemenagkaltara/?locale=id_ID" target="_blank" class="social-widget-link" title="Facebook Resmi Kemenag Kaltara">
          <img src="images/fb.png" alt="Facebook" class="social-widget-icon is-round">
          <span class="social-widget-text" style="color: #1877f2;">kemenagkaltara</span>
        </a>
        <a href="https://www.tiktok.com/@kemenagkaltara/photo/7597668021699726600" target="_blank" class="social-widget-link" title="TikTok Resmi @kemenagkaltara">
          <img src="images/tiktok.png" alt="TikTok" class="social-widget-icon is-round">
          <span class="social-widget-text" style="color: #0f172a;">@kemenagkaltara</span>
        </a>
      </div>
    </div>
  </div>
</div>

<div class="single_sidebar wow fadeInDown" style="background: transparent; padding: 10px 18px 24px 18px; border: none; border-bottom: 1px solid #e2e8f0; margin-bottom: 28px;">
  <h4 style="margin-top: 5px; font-weight: 700; color: #006316; border-bottom: 2px solid #006316; padding-bottom: 8px;">
    Survei Kepuasan
  </h4>
  <p style="font-size: 12px; color: #64748b; margin-top: 10px; margin-bottom: 10px;">Bantu kami meningkatkan kualitas pelayanan informasi publik:</p>
  
  <a href="https://survei.kemenagkaltara.com/" target="_blank" style="display: block; text-decoration: none; border-radius: 8px; overflow: hidden; border: 1px solid #cbd5e1;" title="Kunjungi Portal Survei Kepuasan Masyarakat">
    <img src="images/survei_banner.jpg" width="100%" style="display: block; width: 100%; height: auto;" alt="Survei Kepuasan Masyarakat - Kanwil Kemenag Kaltara">
  </a>

  <div style="margin-top: 10px;">
    <a href="https://survei.kemenagkaltara.com/" target="_blank" class="btn btn-success btn-block" style="background: #006316; border-color: #006316; font-weight: 600; font-size: 13px; padding: 9px 14px; border-radius: 6px; display: flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; color: #ffffff;">
      <i class="fa fa-pencil-square-o"></i> <span>Isi Survei Kepuasan</span> <i class="fa fa-angle-right"></i>
    </a>
  </div>
</div>

<?php
require_once __DIR__ . '/config/db.php';
$infografisSliderItems = get_semua_infografis_ppid(true);
?>
<div class="single_sidebar wow fadeInDown" style="background: transparent; padding: 10px 18px 24px 18px; border: none; border-bottom: 1px solid #e2e8f0; margin-bottom: 28px;">
  <h4 style="margin-top: 5px; font-weight: 700; color: #006316; border-bottom: 2px solid #006316; padding-bottom: 8px;">
    Infografis
  </h4>

  <style>
  .infografis-slider-container {
    position: relative;
    margin-top: 14px;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #cbd5e1;
    background: transparent;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
    line-height: 0;
    font-size: 0;
    padding: 0;
  }
  .ppid-infografis-slider,
  .ppid-infografis-slider.slick-slider {
    margin: 0 !important;
    padding: 0 !important;
    line-height: 0;
    font-size: 0;
  }
  .ppid-infografis-slider .slick-list {
    margin: 0 !important;
    padding: 0 !important;
    line-height: 0;
  }
  .ppid-infografis-slider .slick-track {
    margin: 0 !important;
    padding: 0 !important;
  }
  .ppid-infografis-slider:not(.slick-initialized) .infografis-slide-item:not(:first-child) {
    display: none;
  }
  .infografis-slide-item {
    outline: none;
    margin: 0 !important;
    padding: 0 !important;
    line-height: 0;
  }
  .infografis-slide-item a {
    display: block;
    position: relative;
    text-decoration: none;
    background: transparent;
    overflow: hidden;
    margin: 0 !important;
    padding: 0 !important;
    line-height: 0;
  }
  .infografis-slide-item img {
    width: 100%;
    height: auto;
    display: block;
    margin: 0 !important;
    padding: 0 !important;
    vertical-align: bottom;
    transition: transform 0.35s ease;
  }
  .infografis-slide-item:hover img {
    transform: scale(1.02);
  }
  </style>

  <div class="infografis-slider-container">
    <div id="ppid-infografis-slider" class="ppid-infografis-slider">
      <?php if (!empty($infografisSliderItems)): ?>
        <?php foreach ($infografisSliderItems as $info): ?>
          <div class="infografis-slide-item">
            <?php 
              $linkUrl = !empty($info['link']) ? $info['link'] : 'infografis.php';
              $isExternal = (strpos($linkUrl, 'http://') === 0 || strpos($linkUrl, 'https://') === 0);
            ?>
            <a href="<?php echo htmlspecialchars($linkUrl); ?>" <?php echo $isExternal ? 'target="_blank" rel="noopener noreferrer"' : ''; ?> title="<?php echo htmlspecialchars($info['title']); ?>">
              <img src="<?php echo htmlspecialchars($info['img']); ?>" alt="<?php echo htmlspecialchars($info['title']); ?>">
            </a>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="infografis-slide-item">
          <a href="ajukan.php" title="Alur Permohonan Informasi Publik">
            <img src="images/tc_permohonan.jpg" alt="Alur Permohonan">
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
  (function() {
    function initInfografisSlider() {
      if (typeof jQuery !== 'undefined' && typeof jQuery.fn.slick !== 'undefined') {
        var $slider = jQuery('#ppid-infografis-slider');
        if ($slider.length && !$slider.hasClass('slick-initialized')) {
          $slider.slick({
            dots: false,
            infinite: true,
            speed: 500,
            slidesToShow: 1,
            slidesToScroll: 1,
            autoplay: true,
            autoplaySpeed: 3800,
            arrows: false,
            adaptiveHeight: true,
            pauseOnHover: true
          });
        }
      } else {
        setTimeout(initInfografisSlider, 120);
      }
    }
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
      initInfografisSlider();
    } else {
      document.addEventListener('DOMContentLoaded', initInfografisSlider);
    }
  })();
  </script>
</div>

<div class="single_category wow fadeInDown" style="background: transparent; padding: 10px 18px 20px 18px; border: none; margin-bottom: 25px;">
  <h2> <span class="bold_line"><span></span></span> <span class="solid_line"></span> <a href="statistik.php" class="title_text">STATISTIK</a></h2>
  <br/>
  <?php 
    require_once __DIR__ . '/config/db.php';
    $stats = get_ppid_stats();
  ?> 
  <div style="background: transparent; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px; margin-bottom: 12px;">
    <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #cbd5e1;">
      <span style="color: #475569; font-size: 13px;">Jumlah Permohonan:</span>
      <strong style="color: #0f172a; font-size: 14px;"><?php echo htmlspecialchars((string)$stats['total']); ?></strong>
    </div>
    <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #cbd5e1;">
      <span style="color: #475569; font-size: 13px;">Kasus Terselesaikan:</span>
      <strong style="color: #006316; font-size: 14px;"><?php echo htmlspecialchars((string)$stats['selesai']); ?></strong>
    </div>
    <div style="display: flex; justify-content: space-between; padding: 6px 0;">
      <span style="color: #475569; font-size: 13px;">Jumlah Keberatan:</span>
      <strong style="color: #000000; font-size: 14px;"><?php echo htmlspecialchars((string)$stats['keberatan']); ?></strong>
    </div>
  </div>
  <a href="statistik.php" class="btn btn-default btn-block" style="border: 1px solid #cbd5e1; font-weight: 600; color: #334155; background: #ffffff;">
    <i class="fa fa-bar-chart"></i> Rekapitulasi Statistik
  </a>
</div>