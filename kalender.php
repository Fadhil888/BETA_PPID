<?php
require_once __DIR__ . '/config/db.php';
$events = [];
$pdo = get_db_connection();
if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM `jadwal` LIMIT 50");
        while($d = $stmt->fetch()) {
            $events[] = [
                'title' => $d['kegiatan'] ?? '',
                'start' => $d['mulai'] ?? '',
                'end' => $d['selesai'] ?? '',
                'url' => $d['link'] ?? ''
            ];
        }
    } catch(Throwable $e) {}
}
if (empty($events)) {
    $currYear = date('Y');
    $currMonth = date('m');
    $events = [
        ['title' => 'Rakor PPID & Layanan KIP Kanwil Kemenag Kaltara', 'start' => "{$currYear}-{$currMonth}-08", 'end' => "{$currYear}-{$currMonth}-09", 'url' => 'https://kaltara.kemenag.go.id'],
        ['title' => 'Uji Konsekuensi Informasi Publik', 'start' => "{$currYear}-{$currMonth}-16", 'end' => "{$currYear}-{$currMonth}-17", 'url' => 'li_sop.php'],
        ['title' => 'Pemutakhiran Daftar Informasi Publik (DIP) Kaltara', 'start' => "{$currYear}-{$currMonth}-24", 'end' => "{$currYear}-{$currMonth}-25", 'url' => 'if_berkala.php']
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="images/logo_kemenag.png" type="image/png">
<link rel="icon" href="images/logo_kemenag.png" type="image/png">
<title>Agenda Kegiatan - PPID Kanwil Kemenag Kaltara</title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/font-awesome.min.css">
<link rel="stylesheet" type="text/css" href="assets/css/animate.css">
<link rel="stylesheet" type="text/css" href="assets/css/slick.css">
<link rel="stylesheet" type="text/css" href="assets/css/theme.css">
<link rel="stylesheet" type="text/css" href="assets/css/style.min.css">

<link href="calendar/main.css" rel="stylesheet" />
<style>
td { height:30px; }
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
            <h2 style="color:#000000;" class="post_titile">Agenda Kegiatan Kemenag Kalimantan Utara</h2>
            <div class="single_page_content">
              <br/>
              <div class="col-lg-12" style="padding: 0;">
                <div id="calendar"></div>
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

<script src="calendar/jquery-3.2.1.min.js"></script>
<script src="calendar/main.js"></script>
<script src="calendar/moment.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var calendarEl = document.getElementById('calendar');
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            events: <?php echo json_encode($events); ?>,
            editable: false,
            eventLimit: true, 
            selectable: true,
            eventColor: '#006316'
        });
        calendar.render();
    });
</script>
<script src="assets/js/bootstrap.min.js"></script> 
<script src="assets/js/wow.min.js"></script> 
<script src="assets/js/slick.min.js"></script> 
<script src="assets/js/custom.min.js"></script>
</body>
</html>