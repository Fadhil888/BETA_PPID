<?php
require_once __DIR__ . '/config/db.php';
$infografisList = get_semua_infografis_ppid(true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>Infografis - PPID Kanwil Kemenag Kaltara</title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Kumpulan materi visual infografis resmi, alur permohonan informasi publik, dan maklumat pelayanan PPID Kantor Wilayah Kementerian Agama Provinsi Kalimantan Utara.">
<link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/font-awesome.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/animate.css">
<link rel="stylesheet" type="text/css" href="assets/css/slick.css">
<link rel="stylesheet" type="text/css" href="assets/css/theme.css">
<link rel="stylesheet" type="text/css" href="assets/css/style.min.css">
<style>
.infografis-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 20px;
  margin-top: 20px;
}
.infografis-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
  display: flex;
  flex-direction: column;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.infografis-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
  border-color: #cbd5e1;
}
.infografis-card-thumb {
  position: relative;
  background: #0f172a;
  height: 260px;
  overflow: hidden;
  cursor: pointer;
}
.infografis-card-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.3s ease;
}
.infografis-card:hover .infografis-card-thumb img {
  transform: scale(1.04);
}
.infografis-card-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 99, 22, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.25s ease;
  color: #ffffff;
  font-size: 14px;
  font-weight: 700;
  gap: 8px;
}
.infografis-card-thumb:hover .infografis-card-overlay {
  opacity: 1;
}
.infografis-card-body {
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  flex-grow: 1;
  background: #ffffff;
}
.infografis-card-title {
  font-size: 14px;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.45;
  margin-bottom: 12px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  height: 40px;
}
.infografis-card-actions {
  margin-top: auto;
  display: flex;
  gap: 8px;
  align-items: center;
}
.btn-info-action {
  flex: 1;
  text-align: center;
  font-size: 12px;
  font-weight: 600;
  padding: 7px 10px;
  border-radius: 6px;
  text-decoration: none !important;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  transition: background 0.15s ease;
}
.btn-info-primary {
  background: #006316;
  color: #ffffff !important;
  border: 1px solid #006316;
}
.btn-info-primary:hover {
  background: #004f12;
}
.btn-info-secondary {
  background: #f8fafc;
  color: #334155 !important;
  border: 1px solid #cbd5e1;
}
.btn-info-secondary:hover {
  background: #f1f5f9;
}
</style>
</head>
<body>

<div id="preloader">
  <div id="status">&nbsp;</div>
</div>
<a class="scrollToTop" href="#"><i class="fa fa-angle-up"></i></a>

<div class="container">
  <?php include('header.php'); ?>

  <section id="mainContent">
    <div class="content_top">
      <div class="row">
        
        <div class="col-lg-3 col-md-3 col-sm-3">
          <div class="content_middle_leftbar">
            <?php include('side-left.php'); ?>
          </div>
        </div>

        
        <div class="col-lg-6 col-md-6 col-sm-6">
          <div class="single_page_area wow fadeInDown">
            <ol class="breadcrumb" style="background: transparent; padding: 0 0 10px 0; margin-bottom: 12px; font-size: 12px;">
              <li><a href="index.php"><i class="fa fa-home"></i> Beranda</a></li>
              <li>Informasi Publik</li>
              <li class="active">Infografis</li>
            </ol>

            <div style="border-bottom: 2px solid #006316; padding-bottom: 10px; margin-bottom: 18px;">
              <h2 style="color: #006316; margin: 0; font-size: 22px; font-weight: 700;">
                Infografis
              </h2>
              <p style="color: #64748b; font-size: 13px; margin: 6px 0 0 0; line-height: 1.5;">
                Penyajian informasi visual resmi mengenai tata cara dan alur permohonan informasi publik, maklumat layanan, serta publikasi program Kementerian Agama Provinsi Kalimantan Utara.
              </p>
            </div>

            <?php if (empty($infografisList)): ?>
              <div style="text-align: center; padding: 40px 20px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">
                <i class="fa fa-picture-o" style="font-size: 40px; color: #94a3b8; margin-bottom: 10px;"></i>
                <h4 style="color: #475569; font-weight: 700;">Belum Ada Infografis</h4>
                <p style="color: #64748b; font-size: 13px;">Materi infografis saat ini sedang disiapkan oleh tim PPID.</p>
              </div>
            <?php else: ?>
              <div class="infografis-grid">
                <?php foreach ($infografisList as $info): ?>
                  <?php 
                    $imgSrc = htmlspecialchars($info['img']);
                    $title = htmlspecialchars($info['title']);
                    $linkUrl = !empty($info['link']) ? htmlspecialchars($info['link']) : '';
                    $isExternal = (strpos($linkUrl, 'http://') === 0 || strpos($linkUrl, 'https://') === 0);
                  ?>
                  <div class="infografis-card">
                    <div class="infografis-card-thumb" onclick="openLightbox('<?php echo $imgSrc; ?>', '<?php echo addslashes($title); ?>', '<?php echo addslashes($linkUrl); ?>')" title="Klik untuk memperbesar">
                      <img src="<?php echo $imgSrc; ?>" alt="<?php echo $title; ?>" loading="lazy">
                      <div class="infografis-card-overlay">
                        <i class="fa fa-search-plus fa-lg"></i> Perbesar
                      </div>
                    </div>
                    <div class="infografis-card-body">
                      <div class="infografis-card-title" title="<?php echo $title; ?>">
                        <?php echo $title; ?>
                      </div>
                      <div class="infografis-card-actions">
                        <button type="button" class="btn-info-action btn-info-primary" onclick="openLightbox('<?php echo $imgSrc; ?>', '<?php echo addslashes($title); ?>', '<?php echo addslashes($linkUrl); ?>')">
                          <i class="fa fa-eye"></i> Lihat
                        </button>
                        <?php if (!empty($linkUrl)): ?>
                          <a href="<?php echo $linkUrl; ?>" <?php echo $isExternal ? 'target="_blank" rel="noopener noreferrer"' : ''; ?> class="btn-info-action btn-info-secondary" title="Buka tautan terkait">
                            <i class="fa fa-external-link"></i> Tautan
                          </a>
                        <?php else: ?>
                          <a href="<?php echo $imgSrc; ?>" download class="btn-info-action btn-info-secondary" title="Unduh gambar infografis">
                            <i class="fa fa-download"></i> Unduh
                          </a>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div style="margin-top: 30px; padding: 16px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
              <div>
                <strong style="color: #166534; font-size: 14px; display: block;">Butuh Layanan Informasi Publik?</strong>
                <span style="color: #15803d; font-size: 12.5px;">Ajukan permohonan informasi secara online secara cepat dan terdata.</span>
              </div>
              <a href="ajukan.php" class="btn btn-success" style="background: #006316; border-color: #006316; font-weight: 700; border-radius: 6px;">
                <i class="fa fa-pencil"></i> Ajukan Permohonan Sekarang
              </a>
            </div>

          </div>
        </div>

        
        <div class="col-lg-3 col-md-3 col-sm-3">
          <div class="content_middle_rightbar">
            <?php include('side-right.php'); ?>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>


<div class="modal fade" id="modalLightbox" tabindex="-1" role="dialog" aria-labelledby="lightboxTitle">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden; background: #0f172a; border: none;">
      <div class="modal-header" style="background: #006316; color: #ffffff; border: none; padding: 12px 20px;">
        <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 1;">&times;</button>
        <h4 class="modal-title" id="lightboxTitle" style="font-weight: 700; font-size: 16px;">
          Pratinjau Infografis
        </h4>
      </div>
      <div class="modal-body" style="padding: 15px; text-align: center; background: #020617;">
        <img id="lightboxImg" src="" alt="Infografis" style="max-width: 100%; max-height: 80vh; object-fit: contain; border-radius: 4px; box-shadow: 0 10px 25px rgba(0,0,0,0.5);">
      </div>
      <div class="modal-footer" style="background: #0f172a; border-top: 1px solid #1e293b; display: flex; justify-content: space-between; align-items: center; padding: 10px 20px;">
        <span id="lightboxCaption" style="color: #94a3b8; font-size: 13px; text-align: left; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 60%;"></span>
        <div style="display: flex; gap: 8px;">
          <a id="lightboxDownloadBtn" href="#" download class="btn btn-default btn-sm" style="font-weight: 600; border-radius: 6px;">
            <i class="fa fa-download"></i> Unduh Berkas
          </a>
          <a id="lightboxLinkBtn" href="#" target="_blank" class="btn btn-success btn-sm" style="background: #006316; border-color: #006316; font-weight: 600; border-radius: 6px; display: none;">
            <i class="fa fa-external-link"></i> Buka Tautan
          </a>
          <button type="button" class="btn btn-default btn-sm" data-dismiss="modal" style="font-weight: 600; border-radius: 6px;">Tutup</button>
        </div>
      </div>
    </div>
  </div>
</div>

<footer id="footer">
  <?php include('footer.php'); ?>
</footer>

<script src="assets/js/jquery.min.js"></script> 
<script src="assets/js/bootstrap.min.js"></script> 
<script src="assets/js/wow.min.js"></script> 
<script src="assets/js/slick.min.js"></script> 
<script src="assets/js/custom.min.js"></script>
<script>
function openLightbox(imgSrc, title, linkUrl) {
  document.getElementById('lightboxTitle').textContent = title;
  document.getElementById('lightboxCaption').textContent = title;
  document.getElementById('lightboxImg').src = imgSrc;
  document.getElementById('lightboxDownloadBtn').href = imgSrc;

  var linkBtn = document.getElementById('lightboxLinkBtn');
  if (linkUrl && linkUrl.trim() !== '') {
    linkBtn.href = linkUrl;
    linkBtn.style.display = 'inline-block';
  } else {
    linkBtn.style.display = 'none';
  }

  $('#modalLightbox').modal('show');
}
</script>
</body>
</html>
