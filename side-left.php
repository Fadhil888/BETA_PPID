<style>
/* Styling Kartu Layanan Interaktif PPID */
.service-action-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  border-radius: 8px;
  text-decoration: none !important;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  transition: background-color 0.15s ease, border-color 0.15s ease;
  position: relative;
  cursor: pointer;
}

/* Efek hover sama persis seperti widget sosial media */
.service-action-card:hover,
.service-action-card:focus {
  text-decoration: none !important;
  background: #ffffff !important;
  border-color: #cbd5e1 !important;
  transform: none !important;
  box-shadow: none !important;
}

.service-action-card:hover .service-card-title,
.service-action-card:focus .service-card-title {
  color: #1e293b !important;
}

.service-action-card:hover .service-card-chevron,
.service-action-card:focus .service-card-chevron {
  color: #64748b !important;
  transform: none !important;
}

.service-action-card:hover .service-card-icon-box,
.service-action-card:focus .service-card-icon-box {
  transform: none !important;
}

/* Kotak Ikon Berwarna Cerah (Vibrant Gradient Badges) */
.service-card-icon-box {
  width: 38px;
  height: 38px;
  border-radius: 9px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  flex-shrink: 0;
}

/* Ikon Hijau Emerald untuk Ajukan Online */
.service-card-icon-box.icon-emerald {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  color: #ffffff;
  box-shadow: 0 3px 8px rgba(16, 185, 129, 0.35);
}

/* Ikon Biru Sky/Azure untuk Lacak Permohonan */
.service-card-icon-box.icon-blue {
  background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
  color: #ffffff;
  box-shadow: 0 3px 8px rgba(14, 165, 233, 0.35);
}

/* Ikon Merah PDF untuk Formulir Manual */
.service-card-icon-box.icon-red {
  background: linear-gradient(135deg, #f87171 0%, #dc2626 100%);
  color: #ffffff;
  box-shadow: 0 3px 8px rgba(220, 38, 38, 0.35);
}

.service-card-body {
  flex: 1;
  min-width: 0;
}

.service-card-title {
  font-size: 13.5px;
  font-weight: 700;
  line-height: 1.3;
  color: #1e293b;
  display: block;
}

.service-card-chevron {
  font-size: 13px;
  flex-shrink: 0;
  color: #94a3b8;
}

/* Sembunyikan widget kiri di layar ponsel dan tablet */
@media (max-width: 991px) {
  .side-left-mobile-container,
  .content_middle_leftbar {
    display: none !important;
    visibility: hidden !important;
    height: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
    overflow: hidden !important;
  }
}
</style>

<div class="side-left-mobile-container">
<div class="single_sidebar wow fadeInDown" style="background: transparent; padding: 10px 18px 24px 18px; border: none; border-bottom: 1px solid #e2e8f0; margin-bottom: 28px;">
  <h4 style="margin-top: 5px; font-weight: 700; color: #006316; border-bottom: 2px solid #006316; padding-bottom: 8px; margin-bottom: 14px;">
    Layanan Permohonan
  </h4>

  <div style="display: flex; flex-direction: column; gap: 9px;">
    
    <a href="ajukan.php" class="service-action-card card-ajukan" title="Ajukan Permohonan Informasi Online">
      <div class="service-card-icon-box icon-emerald">
        <i class="fa fa-pencil-square-o"></i>
      </div>
      <div class="service-card-body">
        <span class="service-card-title">Ajukan Online</span>
      </div>
      <i class="fa fa-angle-right service-card-chevron"></i>
    </a>

    
    <a href="lacak.php" class="service-action-card card-lacak" title="Lacak Status Permohonan Informasi">
      <div class="service-card-icon-box icon-blue">
        <i class="fa fa-search"></i>
      </div>
      <div class="service-card-body">
        <span class="service-card-title">Lacak Permohonan</span>
      </div>
      <i class="fa fa-angle-right service-card-chevron"></i>
    </a>

    
    <a href="manual.php" class="service-action-card card-manual" title="Unduh Formulir Permohonan Manual (PDF)">
      <div class="service-card-icon-box icon-red">
        <i class="fa fa-file-pdf-o"></i>
      </div>
      <div class="service-card-body">
        <span class="service-card-title">Formulir Manual (PDF)</span>
      </div>
      <i class="fa fa-download service-card-chevron" style="font-size: 12px;"></i>
    </a>
  </div>
</div>

<div class="single_category wow fadeInDown" style="background: transparent; padding: 10px 18px 20px 18px; border: none; margin-bottom: 25px;">
  <h2> <span class="bold_line"><span></span></span> <span class="solid_line"></span> <a href="#" class="title_text">PORTAL LAYANAN</a> </h2>
  <div style="line-height: 2.2; text-align: center; padding-top: 15px;">
      <div style="margin-bottom: 18px;">
        <a href="https://kaltara.kemenag.go.id/" target="_blank">
          <img src="images/logo_kemenag.png" style="height: 45px; width: auto; object-fit: contain;"><br/>
          <strong style="font-size: 12px; color: #1e293b;">Website Kanwil Kaltara</strong>
        </a>
      </div>

      <div style="margin-bottom: 18px;">
        <a href="https://pusaka.kemenag.go.id/" target="_blank">
          <img src="images/pusaka_icon.png" width="30%"><br/>
          <strong style="font-size: 12px; color: #1e293b;">Pusaka Super App</strong>
        </a>
      </div>

      <div style="margin-bottom: 18px;">
        <a href="https://jdih.kemenag.go.id/" target="_blank">
          <img src="images/jdih-logo.png" width="25%"><br/>
          <strong style="font-size: 12px; color: #1e293b;">JDIH Produk Hukum</strong>
        </a>
      </div>

      <div style="margin-bottom: 18px;">
        <a href="https://satudata.kemenag.go.id/" target="_blank">
          <img src="images/logosatudata.png" width="65%"><br/>
          <strong style="font-size: 12px; color: #1e293b;">Satu Data Kemenag</strong>
        </a>
      </div>

      <div style="margin-bottom: 18px;">
        <a href="https://bpjph.halal.go.id/" target="_blank">
          <img src="images/halal.png" style="height: 40px; width: auto;"><br/>
          <strong style="font-size: 12px; color: #1e293b;">Layanan Produk Halal</strong>
        </a>
      </div>

      <div style="margin-bottom: 18px;">
        <a href="https://www.lapor.go.id/" target="_blank">
          <img src="images/lapor.png" width="40%"><br/>
          <strong style="font-size: 12px; color: #1e293b;">SP4N LAPOR!</strong>
        </a>
      </div>

      <div style="margin-bottom: 18px;">
        <a href="https://lpse.kemenag.go.id/eproc4/" target="_blank">
          <img src="images/lpse-logo.png" width="50%"><br/>
          <strong style="font-size: 12px; color: #1e293b;">LPSE Kemenag</strong>
        </a>
      </div>
  </div>
</div>
</div>