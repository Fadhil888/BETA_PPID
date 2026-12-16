<?php
require_once __DIR__ . '/config/rate_limiter.php';
check_rate_limit(100, 60);
?>
<header id="header">
  <div class="row">
    <div class="col-lg-12 col-md-12">
      <div class="header_bottom" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; flex-wrap: wrap; gap: 15px;">
        <div class="header_branding">
          <a href="index.php" style="display: inline-flex; align-items: center; text-decoration: none;">
            <img src="images/logo1.png" alt="PPID Kemenag Kalimantan Utara" style="height: 105px; max-height: 105px; width: auto; max-width: 100%; object-fit: contain;">
          </a>
        </div>
        <div class="header_contacts" style="display: flex; align-items: center; gap: 15px;">
          <a href="https://wa.me/6285111646161" target="_blank" class="hidden-xs" style="text-decoration: none; color: inherit;" title="Hubungi WhatsApp Layanan Informasi Publik">
            <div class="header_hotline" style="display: flex; align-items: center; gap: 12px; background: #006316; border: 1px solid #006316; padding: 9px 18px; border-radius: 10px; box-shadow: 0 4px 14px rgba(0, 99, 22, 0.25); transition: all 0.3s ease;">
              <div style="width: 42px; height: 42px; background: #ffffff; color: #006316; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);">
                <i class="fa fa-whatsapp"></i>
              </div>
              <div style="text-align: left;">
                <div style="font-size: 11px; color: #ffffff; opacity: 0.9; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase;">Layanan Informasi Publik</div>
                <div style="font-size: 16px; font-weight: 800; color: #ffffff; line-height: 1.2; letter-spacing: 0.03em;">0851-1164-6161</div>
              </div>
            </div>
          </a>
          <a href="https://kaltara.kemenag.go.id" target="_blank" class="hidden-xs" title="Portal Kemenag Kaltara & Pusaka Super App" style="display: inline-block;">
            <img src="images/pusaka_icon.png" alt="Pusaka Super App" style="height: 58px; width: auto; filter: drop-shadow(0 2px 6px rgba(0,0,0,0.12));">
          </a>
        </div>
      </div>
    </div>
  </div>
</header>
<style>
/* Styling Responsif Header Logo & Navbar Mobile */
@media (max-width: 767px) {
  /* 1. Logo Kembali Besar & Proporsional di Tampilan Ponsel */
  .header_bottom {
    justify-content: center !important;
    text-align: center !important;
    padding: 10px 8px !important;
  }
  .header_branding {
    margin: 0 auto !important;
    text-align: center !important;
    width: 100% !important;
    display: flex !important;
    justify-content: center !important;
  }
  .header_branding a {
    display: inline-flex !important;
    justify-content: center !important;
    align-items: center !important;
    width: 100% !important;
  }
  .header_branding img {
    height: auto !important;
    max-height: 105px !important;
    width: auto !important;
    max-width: 95% !important;
    object-fit: contain !important;
  }

  /* 2. Hilangkan Tombol Hamburger */
  .navbar-header,
  .navbar-toggle {
    display: none !important;
  }

  /* 3. Navbar Horisontal Scrollable (Bisa Digeser Menyamping) */
  #navarea {
    position: relative !important;
    overflow: hidden !important;
    background: #006316 !important;
    width: 100% !important;
  }

  /* Efek visual gradient halus di kanan sebagai tanda menu dapat digeser */
  #navarea::after {
    content: "" !important;
    position: absolute !important;
    top: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    width: 24px !important;
    background: linear-gradient(to right, rgba(0, 99, 22, 0) 0%, rgba(0, 99, 22, 0.95) 100%) !important;
    pointer-events: none !important;
    z-index: 5 !important;
  }

  #navarea .navbar {
    border: none !important;
    margin-bottom: 0 !important;
    min-height: auto !important;
    background-color: #006316 !important;
  }
  #navarea .container-fluid {
    padding: 0 !important;
  }
  #navarea .navbar-collapse.collapse,
  #navarea .navbar-collapse.in,
  #navarea .navbar-collapse,
  #navarea #navbar {
    display: block !important;
    visibility: visible !important;
    opacity: 1 !important;
    height: auto !important;
    min-height: 48px !important;
    max-height: none !important;
    padding: 0 !important;
    margin: 0 !important;
    overflow-x: auto !important;
    overflow-y: hidden !important;
    -webkit-overflow-scrolling: touch !important;
    scroll-behavior: smooth !important;
    scrollbar-width: none !important;
    -ms-overflow-style: none !important;
    border: none !important;
    box-shadow: none !important;
  }
  #navarea .navbar-collapse::-webkit-scrollbar,
  #navarea #navbar::-webkit-scrollbar {
    display: none !important;
  }

  /* Menu Tersusun Sejajar Satu Baris ke Kanan */
  #navarea .custom_nav {
    display: flex !important;
    flex-direction: row !important;
    flex-wrap: nowrap !important;
    align-items: stretch !important;
    margin: 0 !important;
    padding: 0 28px 0 10px !important;
    width: max-content !important;
    min-width: 100% !important;
    height: 48px !important;
    min-height: 48px !important;
    border: none !important;
    visibility: visible !important;
    opacity: 1 !important;
    list-style: none !important;
    gap: 0 !important;
  }

  #navarea .custom_nav > li {
    float: none !important;
    display: inline-flex !important;
    align-items: center !important;
    flex-shrink: 0 !important;
    white-space: nowrap !important;
    margin: 0 !important;
    padding: 0 !important;
    height: 48px !important;
    visibility: visible !important;
    opacity: 1 !important;
  }

  #navarea .custom_nav > li > a {
    color: #ffffff !important;
    font-family: "Oswald", sans-serif !important;
    font-size: 13.5px !important;
    font-weight: 700 !important;
    letter-spacing: 0.04em !important;
    text-transform: uppercase !important;
    padding: 0 14px !important;
    height: 48px !important;
    line-height: 48px !important;
    margin: 0 !important;
    border-top: none !important;
    border-bottom: 3px solid transparent !important;
    white-space: nowrap !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    visibility: visible !important;
    opacity: 1 !important;
    text-decoration: none !important;
    user-select: none !important;
    -webkit-user-select: none !important;
    transition: all 0.2s ease !important;
  }

  /* 4. Efek Hover & Aktif Menu (Persis seperti Tampilan Desktop: Background Putih, Teks Hijau, Bentuk Kotak) */
  #navarea .custom_nav > li > a:hover,
  #navarea .custom_nav > li > a:focus,
  #navarea .custom_nav > li.open > a,
  #navarea .custom_nav > li.open > a:hover,
  #navarea .custom_nav > li.open > a:focus,
  #navarea .custom_nav > li.active > a,
  #navarea .custom_nav > li.active > a:hover,
  #navarea .custom_nav > li.active > a:focus {
    background-color: #ffffff !important;
    color: #006316 !important;
    border-color: #006316 !important;
    border-radius: 0 !important;
  }

  #navarea .custom_nav > li > a:hover .caret,
  #navarea .custom_nav > li > a:focus .caret,
  #navarea .custom_nav > li.open > a .caret,
  #navarea .custom_nav > li.open > a:hover .caret,
  #navarea .custom_nav > li.open > a:focus .caret,
  #navarea .custom_nav > li.active > a .caret,
  #navarea .custom_nav > li.active > a:hover .caret {
    border-top-color: #006316 !important;
    border-bottom-color: #006316 !important;
  }

  /* 5. Submenu Dropdown Mobile: Bentuk KOTAK Siku (Tanpa Rounded), Latar Hijau Kemenag */
  /* Secara default tertutup */
  #navarea .dropdown-menu {
    display: none !important;
  }

  /* HANYA dropdown yang sedang berstatus open yang ditampilkan */
  #navarea .navbar-nav > li.dropdown.open > .dropdown-menu {
    display: block !important;
    position: fixed !important;
    border-radius: 0 !important;
    background-color: #006316 !important;
    border: 1px solid #004d11 !important;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4) !important;
    padding: 0 !important;
    margin: 0 !important;
    max-height: 70vh !important;
    overflow-y: auto !important;
    -webkit-overflow-scrolling: touch !important;
    z-index: 10005 !important;
  }

  #navarea .navbar-nav > li.dropdown .dropdown-menu > li {
    border-radius: 0 !important;
    display: block !important;
    width: 100% !important;
  }

  #navarea .navbar-nav > li.dropdown .dropdown-menu > li > a {
    color: #ffffff !important;
    font-family: "Oswald", sans-serif !important;
    font-size: 13.5px !important;
    padding: 10px 18px !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
    border-radius: 0 !important;
    background-color: transparent !important;
    display: block !important;
    white-space: normal !important;
    line-height: 1.4 !important;
    text-decoration: none !important;
    transition: all 0.2s ease !important;
  }

  #navarea .navbar-nav > li.dropdown .dropdown-menu > li:last-child > a {
    border-bottom: none !important;
  }

  /* Hover Item Submenu di Mobile: Latar Putih, Teks Hijau (Sama seperti Desktop) */
  #navarea .navbar-nav > li.dropdown .dropdown-menu > li > a:hover,
  #navarea .navbar-nav > li.dropdown .dropdown-menu > li > a:focus,
  #navarea .navbar-nav > li.dropdown .dropdown-menu > li > a:active,
  #navarea .navbar-nav > li.dropdown .dropdown-menu > li.active > a {
    background-color: #ffffff !important;
    color: #006316 !important;
    border-radius: 0 !important;
    padding-left: 22px !important;
  }
}
</style>
<div id="navarea">
  <nav class="navbar navbar-default" role="navigation">
    <div class="container-fluid">
      <div id="navbar" class="navbar-collapse in">
        <?php 
        require_once __DIR__ . '/config/menu_helper.php';
        $navMenus = get_ppid_navigation();
        ?>
        <ul class="nav navbar-nav custom_nav">
          <li class=""><a href="index.php"><i class="fa fa-home"></i> Beranda</a></li>
          <?php foreach ($navMenus as $menu): ?>
            <?php if (isset($menu['status']) && $menu['status'] == 0) continue; ?>
            <?php 
              $hasSub = (!empty($menu['submenus']) && is_array($menu['submenus']));
              $activeSubs = [];
              if ($hasSub) {
                foreach ($menu['submenus'] as $sm) {
                  if (!isset($sm['status']) || $sm['status'] != 0) {
                    $activeSubs[] = $sm;
                  }
                }
              }
            ?>
            <?php if (!empty($activeSubs)): ?>
              <li class="dropdown">
                <a href="#" class="" data-toggle="dropdown" role="button" aria-expanded="false"><?php echo htmlspecialchars($menu['title']); ?> <span class="caret"></span></a>
                <ul class="dropdown-menu" role="menu">
                  <?php foreach ($activeSubs as $sub): ?>
                    <li>
                      <a href="<?php echo htmlspecialchars($sub['url']); ?>" target="<?php echo htmlspecialchars($sub['target'] ?? '_self'); ?>">
                        <?php echo htmlspecialchars($sub['title']); ?>
                      </a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </li>
            <?php else: ?>
              <li>
                <a href="<?php echo htmlspecialchars($menu['url']); ?>" target="<?php echo htmlspecialchars($menu['target'] ?? '_self'); ?>">
                  <?php echo htmlspecialchars($menu['title']); ?>
                </a>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </nav>
</div>