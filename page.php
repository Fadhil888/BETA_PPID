<?php
/**
 * Renderer Halaman Konten Dinamis PPID Kanwil Kemenag Kalimantan Utara
 */

require_once __DIR__ . '/config/menu_helper.php';

$slug = trim($_GET['slug'] ?? '');
if (empty($slug)) {
    header('Location: index.php');
    exit;
}

$pageData = get_page_content($slug);

$pageTitle = $pageData ? $pageData['title'] : 'Halaman Tidak Ditemukan';
$rawContent = $pageData ? $pageData['content'] : '<div class="alert alert-warning">Mohon maaf, halaman yang Anda cari belum memiliki konten atau tidak ditemukan. <a href="index.php">Kembali ke Beranda</a></div>';
$pageContent = function_exists('ppid_clean_and_balance_html') ? ppid_clean_and_balance_html($rawContent) : $rawContent;
// Pastikan tombol hapus dokumen admin selalu disaring agar tidak pernah muncul di tampilan publik
$pageContent = preg_replace('/<button[^>]*class=["\'][^"\']*pdf-inline-remove-btn[^"\']*["\'][^>]*>.*?<\/button>/is', '', $pageContent);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title><?php echo htmlspecialchars($pageTitle); ?> - PPID Kementerian Agama</title>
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
  .single_page_content {
    line-height: 1.8;
    color: #1e293b;
    font-size: 14px;
  }
  .single_page_content p {
    text-align: justify;
    margin-bottom: 16px;
  }
  .single_page_content h3, .single_page_content h4 {
    color: #006316;
    font-weight: 700;
  }
  /* Styling Tabel Transparan & Bersih (Menghilangkan Garis Hitam Kaku) */
  .single_page_content table,
  .single_page_content table[border="1"],
  .single_page_content table[border] {
    width: 100% !important;
    margin-top: 15px !important;
    margin-bottom: 25px !important;
    border-collapse: collapse !important;
    border: 1px solid transparent !important;
    border-color: transparent !important;
    background: #ffffff;
  }
  .single_page_content table th,
  .single_page_content table td {
    border: 1px solid transparent !important;
    border-color: transparent !important;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
    padding: 10px 14px !important;
    vertical-align: middle;
    line-height: 1.6;
  }
  .single_page_content table th {
    background-color: #f1f5f9 !important;
    color: #006316 !important;
    font-weight: 700;
    font-size: 14px;
    border-bottom: 2px solid #006316 !important;
    padding: 12px 14px !important;
  }
  .single_page_content table.table-theme-solid-green th {
    background-color: #006316 !important;
    color: #ffffff !important;
    border-bottom: 2px solid #004d11 !important;
  }
  .single_page_content table.table-theme-gray th {
    background-color: #f8fafc !important;
    color: #1e293b !important;
    border-bottom: 2px solid #cbd5e1 !important;
  }
  .single_page_content table tr td b,
  .single_page_content table tr td strong {
    color: #006316;
  }
  .single_page_content table tr:nth-child(even) td {
    background-color: rgba(248, 250, 252, 0.7);
  }
  .single_page_content table tr:hover td {
    background-color: rgba(0, 99, 22, 0.04);
  }
  .single_page_content table td a {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: #006316;
    font-weight: 600;
    font-size: 12px;
    text-decoration: none !important;
    background: rgba(0, 99, 22, 0.08);
    padding: 3px 10px;
    border-radius: 4px;
    transition: all 0.15s ease;
  }
  .single_page_content table td a:hover {
    background: #006316;
    color: #ffffff !important;
  }
  .single_page_content blockquote {
    border-left: 4px solid #006316;
    background: #f8fafc;
    padding: 12px 18px;
    font-style: italic;
    color: #334155;
  }
  /* Gaya Pratinjau PDF & Kartu Dokumen Publik */
  .pdf-viewer-card {
    max-width: 100%;
    margin: 20px 0;
  }
  /* Bilah info header dokumen hanya untuk editor admin, disembunyikan di halaman publik */
  .pdf-viewer-card .pdf-viewer-header {
    display: none !important;
  }
  .pdf-inline-remove-btn {
    display: none !important;
  }
  @media (max-width: 768px) {
    .pdf-viewer-card > div {
      height: 480px !important;
    }
    .pdf-viewer-card iframe {
      height: 480px !important;
    }
    .pdf-download-box {
      flex-direction: column !important;
      align-items: flex-start !important;
      gap: 12px !important;
    }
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
            <h2 style="color:#000000; font-family: 'Oswald', sans-serif; letter-spacing: 0.02em;" class="post_titile"><?php echo htmlspecialchars($pageTitle); ?></h2>
            <div class="single_page_content">
              <?php echo $pageContent; ?>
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

<footer id="footer">
  <?php include('footer.php'); ?>
</footer>

<script src="assets/js/jquery.min.js"></script> 
<script src="assets/js/bootstrap.min.js"></script> 
<script src="assets/js/wow.min.js"></script> 
<script src="assets/js/slick.min.js"></script> 
<script src="assets/js/custom.min.js"></script>
</body>
</html>
