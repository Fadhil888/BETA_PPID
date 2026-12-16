
<div id="a11y-widget-container">
  
  <button type="button" id="a11y-toggle-btn" class="a11y-trigger-btn" aria-label="Buka Sarana Aksesibilitas Disabilitas" title="Sarana Aksesibilitas">
    <i class="fa fa-wheelchair"></i>
  </button>

  
  <div id="a11y-panel" class="a11y-popup-panel" role="dialog" aria-labelledby="a11y-title" style="display: none;">
    <div class="a11y-header">
      <h3 id="a11y-title">Sarana</h3>
      <button type="button" id="a11y-close-btn" class="a11y-close-btn" aria-label="Tutup Panel">&times;</button>
    </div>

    
    <div class="a11y-lang-switch">
      <button type="button" id="a11y-btn-id" class="active">Indonesia</button>
      <button type="button" id="a11y-btn-en">Inggris</button>
    </div>

    
    <div class="a11y-menu-list">
      <button type="button" class="a11y-btn-item" id="a11y-speech" data-action="speech">
        <i class="fa fa-volume-up"></i>
        <span class="a11y-txt" data-id="Moda Suara" data-en="Screen Reader">Moda Suara</span>
      </button>

      <button type="button" class="a11y-btn-item" id="a11y-zoom-in" data-action="zoomIn">
        <i class="fa fa-search-plus"></i>
        <span class="a11y-txt" data-id="Perbesar Teks" data-en="Increase Text">Perbesar Teks</span>
      </button>

      <button type="button" class="a11y-btn-item" id="a11y-zoom-out" data-action="zoomOut">
        <i class="fa fa-search-minus"></i>
        <span class="a11y-txt" data-id="Perkecil Teks" data-en="Decrease Text">Perkecil Teks</span>
      </button>

      <button type="button" class="a11y-btn-item" id="a11y-grayscale" data-action="grayscale">
        <i class="fa fa-barcode"></i>
        <span class="a11y-txt" data-id="Skala Abu - Abu" data-en="Grayscale">Skala Abu - Abu</span>
      </button>

      <button type="button" class="a11y-btn-item" id="a11y-contrast" data-action="contrast">
        <i class="fa fa-adjust"></i>
        <span class="a11y-txt" data-id="Kontras Tinggi" data-en="High Contrast">Kontras Tinggi</span>
      </button>

      <button type="button" class="a11y-btn-item" id="a11y-dark" data-action="dark">
        <i class="fa fa-eye"></i>
        <span class="a11y-txt" data-id="Latar Gelap" data-en="Dark Background">Latar Gelap</span>
      </button>

      <button type="button" class="a11y-btn-item" id="a11y-light" data-action="light">
        <i class="fa fa-lightbulb-o"></i>
        <span class="a11y-txt" data-id="Latar Terang" data-en="Light Background">Latar Terang</span>
      </button>

      <button type="button" class="a11y-btn-item" id="a11y-readable-font" data-action="readableFont">
        <i class="fa fa-font"></i>
        <span class="a11y-txt" data-id="Tulisan Dapat Dibaca" data-en="Readable Font">Tulisan Dapat Dibaca</span>
      </button>

      <button type="button" class="a11y-btn-item" id="a11y-underline" data-action="underline">
        <i class="fa fa-link"></i>
        <span class="a11y-txt" data-id="Garis Bawahi Tautan" data-en="Underline Links">Garis Bawahi Tautan</span>
      </button>

      <button type="button" class="a11y-btn-item" id="a11y-justify" data-action="justify">
        <i class="fa fa-align-justify"></i>
        <span class="a11y-txt" data-id="Rata Tulisan" data-en="Justify Text">Rata Tulisan</span>
      </button>

      <button type="button" class="a11y-btn-item a11y-reset-btn" id="a11y-reset" data-action="reset">
        <i class="fa fa-refresh"></i>
        <span class="a11y-txt" data-id="Atur Ulang" data-en="Reset">Atur Ulang</span>
      </button>
    </div>
  </div>
</div>

<style>
/* CSS Widget Aksesibilitas */
.a11y-trigger-btn {
  position: fixed;
  bottom: 20px;
  left: 20px;
  z-index: 999999;
  background: #006316; /* Warna tema resmi template v5 */
  color: #ffffff;
  border: none;
  width: 50px;
  height: 50px;
  border-radius: 50%;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 26px;
  transition: all 0.25s ease;
  outline: none;
  animation: a11yPulse 2.5s infinite;
}
@keyframes a11yPulse {
  0% {
    box-shadow: 2px 4px 14px rgba(0, 0, 0, 0.25), 0 0 0 0 rgba(0, 99, 22, 0.6);
  }
  70% {
    box-shadow: 2px 4px 14px rgba(0, 0, 0, 0.25), 0 0 0 10px rgba(0, 99, 22, 0);
  }
  100% {
    box-shadow: 2px 4px 14px rgba(0, 0, 0, 0.25), 0 0 0 0 rgba(0, 99, 22, 0);
  }
}
.a11y-trigger-btn:hover {
  background: #004d11;
  width: 56px;
  box-shadow: 4px 6px 18px rgba(0, 0, 0, 0.35);
}

.a11y-popup-panel {
  position: fixed;
  top: 15%;
  left: 65px;
  z-index: 1000000;
  width: 280px;
  max-width: 90vw;
  max-height: 80vh;
  overflow-y: auto;
  background: #ffffff;
  border: 2px solid #000000;
  border-radius: 6px;
  box-shadow: 0 12px 35px rgba(0, 0, 0, 0.35);
  padding: 16px 14px;
  font-family: inherit;
  color: #000000;
  animation: a11yFadeIn 0.2s ease-out;
}

@keyframes a11yFadeIn {
  from { opacity: 0; transform: translateY(-8px); }
  to { opacity: 1; transform: translateY(0); }
}

.a11y-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
  position: relative;
}
.a11y-header h3 {
  margin: 0;
  width: 100%;
  text-align: center;
  font-size: 18px;
  font-weight: 800;
  color: #000000;
  font-family: 'Oswald', sans-serif;
  letter-spacing: 0.02em;
}
.a11y-close-btn {
  position: absolute;
  right: 0;
  top: -4px;
  background: none;
  border: none;
  font-size: 24px;
  font-weight: 700;
  color: #64748b;
  cursor: pointer;
  padding: 0 4px;
  line-height: 1;
}
.a11y-close-btn:hover {
  color: #000000;
}

.a11y-lang-switch {
  display: flex;
  background: #e2e8f0;
  border-radius: 20px;
  padding: 3px;
  margin-bottom: 14px;
}
.a11y-lang-switch button {
  flex: 1;
  background: transparent;
  border: none;
  padding: 6px 0;
  border-radius: 18px;
  font-size: 13px;
  font-weight: 700;
  color: #334155;
  cursor: pointer;
  transition: all 0.2s ease;
}
.a11y-lang-switch button.active {
  background: #ffffff;
  color: #000000;
  box-shadow: 0 2px 5px rgba(0,0,0,0.15);
}

.a11y-menu-list {
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.a11y-btn-item {
  display: flex;
  align-items: center;
  gap: 14px;
  width: 100%;
  padding: 8px 10px;
  background: transparent;
  border: none;
  border-radius: 4px;
  font-size: 14px;
  font-weight: 600;
  color: #000000;
  text-align: left;
  cursor: pointer;
  transition: all 0.15s ease;
}
.a11y-btn-item i {
  font-size: 16px;
  width: 20px;
  text-align: center;
  color: #000000;
}
.a11y-btn-item:hover {
  background: #f1f5f9;
  color: #006316;
}
.a11y-btn-item:hover i {
  color: #006316;
}
.a11y-btn-item.is-active {
  background: rgba(0, 99, 22, 0.1);
  color: #006316;
}
.a11y-btn-item.is-active i {
  color: #006316;
}
.a11y-reset-btn {
  margin-top: 6px;
  border-top: 1px solid #e2e8f0;
  padding-top: 10px;
}

/* Modifikasi DOM Saat Mode Aksesibilitas Aktif */
html.a11y-grayscale {
  filter: grayscale(100%) !important;
  -webkit-filter: grayscale(100%) !important;
}
html.a11y-contrast {
  filter: contrast(160%) !important;
  -webkit-filter: contrast(160%) !important;
}
html.a11y-dark body {
  background-color: #121212 !important;
  color: #f1f5f9 !important;
}
html.a11y-dark .container,
html.a11y-dark .single_page_area,
html.a11y-dark .single_sidebar,
html.a11y-dark .content_middle_middle,
html.a11y-dark .panel,
html.a11y-dark .panel-default,
html.a11y-dark .panel-heading,
html.a11y-dark .panel-body,
html.a11y-dark .table,
html.a11y-dark .table td,
html.a11y-dark .table th,
html.a11y-dark .card,
html.a11y-dark .satker-card,
html.a11y-dark .schedule-card,
html.a11y-dark .stat-card,
html.a11y-dark #header,
html.a11y-dark .header_bottom,
html.a11y-dark #footer,
html.a11y-dark .footer_bottom {
  background-color: #1e1e1e !important;
  color: #e2e8f0 !important;
  border-color: #334155 !important;
}
html.a11y-dark h1, html.a11y-dark h2, html.a11y-dark h3, html.a11y-dark h4, html.a11y-dark h5, html.a11y-dark strong {
  color: #ffffff !important;
}
html.a11y-dark a {
  color: #7dc34d !important;
}
html.a11y-dark img, html.a11y-dark video {
  opacity: 0.88;
}

html.a11y-readable-font body, 
html.a11y-readable-font body * {
  font-family: Arial, Helvetica, sans-serif !important;
  letter-spacing: 0.03em !important;
  line-height: 1.8 !important;
}

html.a11y-underline a {
  text-decoration: underline !important;
}

html.a11y-justify p, 
html.a11y-justify .single_page_content {
  text-align: justify !important;
}

/* Tooltip Moda Suara */
.a11y-speech-speaking {
  outline: 2px dashed #006316 !important;
  background-color: rgba(0, 99, 22, 0.12) !important;
}
</style>

<script>
(function() {
  var panel = document.getElementById('a11y-panel');
  var toggleBtn = document.getElementById('a11y-toggle-btn');
  var closeBtn = document.getElementById('a11y-close-btn');
  var btnId = document.getElementById('a11y-btn-id');
  var btnEn = document.getElementById('a11y-btn-en');
  var currentLang = 'id';
  var speechActive = false;
  var currentZoom = 100;

  // Toggle Panel
  toggleBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    if (panel.style.display === 'none' || panel.style.display === '') {
      panel.style.display = 'block';
    } else {
      panel.style.display = 'none';
    }
  });

  closeBtn.addEventListener('click', function() {
    panel.style.display = 'none';
  });

  document.addEventListener('click', function(e) {
    if (!panel.contains(e.target) && e.target !== toggleBtn && !toggleBtn.contains(e.target)) {
      panel.style.display = 'none';
    }
  });

  // Ganti Bahasa Panel (Indonesia / Inggris)
  function setLanguage(lang) {
    currentLang = lang;
    if (lang === 'id') {
      btnId.classList.add('active');
      btnEn.classList.remove('active');
      document.getElementById('a11y-title').textContent = 'Sarana';
    } else {
      btnEn.classList.add('active');
      btnId.classList.remove('active');
      document.getElementById('a11y-title').textContent = 'Accessibility';
    }

    var textSpans = document.querySelectorAll('.a11y-txt');
    textSpans.forEach(function(span) {
      span.textContent = lang === 'id' ? span.getAttribute('data-id') : span.getAttribute('data-en');
    });
  }

  btnId.addEventListener('click', function() { setLanguage('id'); });
  btnEn.addEventListener('click', function() { setLanguage('en'); });

  // Aksi-aksi Aksesibilitas
  var root = document.documentElement;

  function speakText(text) {
    if (!('speechSynthesis' in window)) {
      alert('Browser Anda tidak mendukung fitur membaca suara.');
      return;
    }
    window.speechSynthesis.cancel();
    var cleanText = text.replace(/<[^>]*>/g, ' ').trim();
    if (!cleanText) return;
    var utter = new SpeechSynthesisUtterance(cleanText);
    utter.lang = currentLang === 'id' ? 'id-ID' : 'en-US';
    utter.rate = 0.95;
    window.speechSynthesis.speak(utter);
  }

  // Klik teks di halaman saat moda suara aktif
  document.addEventListener('click', function(e) {
    if (!speechActive) return;
    if (panel.contains(e.target) || toggleBtn.contains(e.target)) return;

    var target = e.target.closest('p, h1, h2, h3, h4, h5, td, li, a');
    if (target) {
      document.querySelectorAll('.a11y-speech-speaking').forEach(function(el) {
        el.classList.remove('a11y-speech-speaking');
      });
      target.classList.add('a11y-speech-speaking');
      speakText(target.innerText || target.textContent);
      setTimeout(function() {
        target.classList.remove('a11y-speech-speaking');
      }, 4000);
    }
  });

  // Tombol Moda Suara
  var btnSpeech = document.getElementById('a11y-speech');
  btnSpeech.addEventListener('click', function() {
    speechActive = !speechActive;
    if (speechActive) {
      this.classList.add('is-active');
      speakText(currentLang === 'id' ? 'Moda suara aktif. Silakan klik teks yang ingin Anda dengarkan.' : 'Speech mode active. Please click any text to listen.');
    } else {
      this.classList.remove('is-active');
      window.speechSynthesis.cancel();
    }
  });

  // Perbesar Teks
  document.getElementById('a11y-zoom-in').addEventListener('click', function() {
    if (currentZoom < 140) {
      currentZoom += 10;
      root.style.fontSize = currentZoom + '%';
    }
  });

  // Perkecil Teks
  document.getElementById('a11y-zoom-out').addEventListener('click', function() {
    if (currentZoom > 80) {
      currentZoom -= 10;
      root.style.fontSize = currentZoom + '%';
    }
  });

  // Skala Abu - Abu
  var btnGrayscale = document.getElementById('a11y-grayscale');
  btnGrayscale.addEventListener('click', function() {
    root.classList.toggle('a11y-grayscale');
    this.classList.toggle('is-active', root.classList.contains('a11y-grayscale'));
  });

  // Kontras Tinggi
  var btnContrast = document.getElementById('a11y-contrast');
  btnContrast.addEventListener('click', function() {
    root.classList.toggle('a11y-contrast');
    this.classList.toggle('is-active', root.classList.contains('a11y-contrast'));
  });

  // Latar Gelap (Dark Mode)
  var btnDark = document.getElementById('a11y-dark');
  var btnLight = document.getElementById('a11y-light');
  btnDark.addEventListener('click', function() {
    root.classList.add('a11y-dark');
    btnDark.classList.add('is-active');
    btnLight.classList.remove('is-active');
  });

  // Latar Terang (Light Mode)
  btnLight.addEventListener('click', function() {
    root.classList.remove('a11y-dark');
    btnDark.classList.remove('is-active');
    btnLight.classList.add('is-active');
    setTimeout(function() {
      btnLight.classList.remove('is-active');
    }, 1000);
  });

  // Tulisan Dapat Dibaca (Readable Font)
  var btnReadable = document.getElementById('a11y-readable-font');
  btnReadable.addEventListener('click', function() {
    root.classList.toggle('a11y-readable-font');
    this.classList.toggle('is-active', root.classList.contains('a11y-readable-font'));
  });

  // Garis Bawahi Tautan
  var btnUnderline = document.getElementById('a11y-underline');
  btnUnderline.addEventListener('click', function() {
    root.classList.toggle('a11y-underline');
    this.classList.toggle('is-active', root.classList.contains('a11y-underline'));
  });

  // Rata Tulisan (Justify)
  var btnJustify = document.getElementById('a11y-justify');
  btnJustify.addEventListener('click', function() {
    root.classList.toggle('a11y-justify');
    this.classList.toggle('is-active', root.classList.contains('a11y-justify'));
  });

  // Atur Ulang (Reset)
  document.getElementById('a11y-reset').addEventListener('click', function() {
    root.classList.remove('a11y-grayscale', 'a11y-contrast', 'a11y-dark', 'a11y-readable-font', 'a11y-underline', 'a11y-justify');
    currentZoom = 100;
    root.style.fontSize = '';
    speechActive = false;
    if ('speechSynthesis' in window) window.speechSynthesis.cancel();
    document.querySelectorAll('.a11y-btn-item').forEach(function(btn) {
      btn.classList.remove('is-active');
    });
  });
})();
</script>
