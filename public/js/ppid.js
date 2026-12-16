/* ============================================================
   PPID — JavaScript
   Handles: nav scroll, bg slider, fade-in, search, form, status cek
   ============================================================ */

// ── Global Success Modal ──────────────────────────────────────
window.showSuccessModal = function(title, message, redirectUrl = '/', downloadUrl = null) {
    let modal = document.getElementById('successModalPPID');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'successModalPPID';
        modal.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(15,23,42,0.6);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);z-index:9999;display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity 0.3s ease;pointer-events:none;';
        
        modal.innerHTML = `
            <div style="background:#ffffff;border-radius:16px;padding:2.5rem;max-width:420px;width:92%;text-align:center;box-shadow:0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);transform:translateY(30px) scale(0.95);transition:all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
                <div style="width:72px;height:72px;background:rgba(16, 185, 129, 0.1);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;color:#10b981;font-size:2.5rem;">
                    <i class="fa-solid fa-check-circle"></i>
                </div>
                <h3 id="successModalTitle" style="font-size:1.35rem;font-weight:800;color:#0f172a;margin-bottom:0.75rem;"></h3>
                <div id="successModalMessage" style="color:#475569;font-size:0.95rem;line-height:1.6;margin-bottom:2rem;"></div>
                <div style="display:flex; gap:1rem; flex-direction:column;">
                    <a id="successModalDownloadBtn" target="_blank" href="#" style="display:none; width:100%; padding:0.85rem; border-radius:8px; font-weight:700; text-decoration:none; color:#1b8f68; border:2px solid #1b8f68; background:#fff; transition:all 0.2s;"><i class="fa-solid fa-download"></i> Download Tanda Bukti (PDF)</a>
                    <a id="successModalBtn" href="/" style="width:100%; display:inline-block; padding:0.85rem; border-radius:8px; font-weight:700; text-decoration:none; color:#ffffff; background:#1b8f68; transition:background 0.2s;">Selesai</a>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        // Hover effect manual
        const btn = document.getElementById('successModalBtn');
        btn.addEventListener('mouseenter', () => btn.style.background = '#157655');
        btn.addEventListener('mouseleave', () => btn.style.background = '#1b8f68');
        
        const dBtn = document.getElementById('successModalDownloadBtn');
        dBtn.addEventListener('mouseenter', () => { dBtn.style.background = '#1b8f68'; dBtn.style.color = '#fff'; });
        dBtn.addEventListener('mouseleave', () => { dBtn.style.background = '#fff'; dBtn.style.color = '#1b8f68'; });
    }
    
    document.getElementById('successModalTitle').innerText = title;
    document.getElementById('successModalMessage').innerHTML = message;
    document.getElementById('successModalBtn').href = redirectUrl;
    
    const downloadBtn = document.getElementById('successModalDownloadBtn');
    if (downloadUrl) {
        downloadBtn.href = downloadUrl;
        downloadBtn.style.display = 'inline-block';
    } else {
        downloadBtn.style.display = 'none';
    }
    
    // Tampilkan dengan animasi
    setTimeout(() => {
        modal.style.opacity = '1';
        modal.style.pointerEvents = 'auto';
        const modalBox = modal.querySelector('div');
        modalBox.style.transform = 'translateY(0) scale(1)';
    }, 10);
};

// ── Nav scroll effect ────────────────────────────────────────
(function initNav() {
    const nav = document.getElementById('ppidNav');
    const toggle = document.getElementById('navToggle');
    const menu = document.getElementById('ppidNavMenu');
    if (!nav) return;

    // Scroll effect
    const onScroll = () => {
        nav.classList.toggle('is-scrolled', window.scrollY > 40);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Mobile toggle
    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const isOpen = menu.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // Toggle dropdown mobile click
    const dropdownToggles = document.querySelectorAll('.ppid-dropdown-toggle');
    dropdownToggles.forEach(toggle => {
        toggle.addEventListener('click', (e) => {
            if (window.innerWidth <= 768) {
                e.preventDefault();
                // Find the parent dropdown wrapper
                const dropdown = toggle.closest('.ppid-dropdown');
                if (dropdown) {
                    dropdown.classList.toggle('is-open');
                }
            }
        });
    });

    // Smooth scroll untuk anchor links umum (selain profil tabs)
    document.querySelectorAll('.ppid-anchor').forEach(link => {
        link.addEventListener('click', e => {
            const href = link.getAttribute('href') || '';
            const hashIndex = href.indexOf('#');
            if (hashIndex !== -1) {
                const hash = href.slice(hashIndex);
                const target = document.querySelector(hash);
                if (target) {
                    e.preventDefault();
                    const navH = nav ? nav.getBoundingClientRect().height : 72;
                    const top = window.scrollY + target.getBoundingClientRect().top - navH - 24;
                    window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
                    // Close mobile nav
                    if (menu) menu.classList.remove('is-open');
                    if (toggle) toggle.setAttribute('aria-expanded', 'false');
                }
            }
        });
    });

    // Tabs logic khusus halaman profil PPID
    const profileMain = document.querySelector('.ppid-profil-main');
    if (profileMain) {
        const contentBlocks = profileMain.querySelectorAll('.ppid-content-block');
        const profileLinks = document.querySelectorAll('.ppid-sidebar-nav a, .ppid-dropdown-item');

        const showSection = (hash, forceScroll = false) => {
            // Dapatkan ID target dari hash
            let targetId = (hash || '').split('#')[1];
            // Cek apakah element target ada di halaman
            let targetBlock = targetId ? document.getElementById(targetId) : null;
            
            // Jika target tidak valid atau bukan bagian dari content block, fallback ke seksi pertama
            if (!targetBlock || !targetBlock.classList.contains('ppid-content-block')) {
                const firstBlock = contentBlocks[0];
                targetId = firstBlock ? firstBlock.id : '';
            }

            contentBlocks.forEach(block => {
                if (block.id === targetId) {
                    block.style.display = 'block';
                    // Force agar langsung terlihat dengan transisi fade-in
                    setTimeout(() => {
                        block.classList.add('fade-in-visible');
                    }, 20);
                } else {
                    block.style.display = 'none';
                    block.classList.remove('fade-in-visible');
                }
            });

            // Update class is-active pada navigasi sidebar
            document.querySelectorAll('.ppid-sidebar-nav a').forEach(a => {
                const href = a.getAttribute('href') || '';
                const hashIdx = href.indexOf('#');
                const aHash = hashIdx !== -1 ? href.substring(hashIdx) : '';
                const active = aHash === '#' + targetId;
                a.classList.toggle('is-active', active);
            });

            // Update class is-active pada menu dropdown navbar
            document.querySelectorAll('.ppid-dropdown-item').forEach(item => {
                const href = item.getAttribute('href') || '';
                const hashIdx = href.indexOf('#');
                const itemHash = hashIdx !== -1 ? href.substring(hashIdx) : '';
                const active = itemHash === '#' + targetId;
                item.classList.toggle('is-active', active);
            });

            // Scroll halus ke atas area konten saat berpindah section
            if (forceScroll || (hash && hash !== '#')) {
                const navH = nav ? nav.getBoundingClientRect().height : 72;
                const containerOffset = document.querySelector('.ppid-profil-layout').offsetTop;
                window.scrollTo({
                    top: containerOffset - navH - 24,
                    behavior: 'smooth'
                });
            }
        };

        // Event listener saat link navigasi di-klik
        profileLinks.forEach(link => {
            link.addEventListener('click', e => {
                const href = link.getAttribute('href') || '';
                const hashIndex = href.indexOf('#');
                if (hashIndex !== -1) {
                    const hash = href.slice(hashIndex);
                    const linkPath = href.substring(0, hashIndex);
                    
                    // Cek apakah tujuan link mengarah ke halaman yang sama dengan halaman saat ini
                    const isSamePage = !linkPath || 
                                     linkPath === window.location.pathname || 
                                     (linkPath === '/profil' && window.location.pathname === '/profil') ||
                                     (linkPath === '/layanan' && window.location.pathname === '/layanan');

                    if (isSamePage) {
                        e.preventDefault();
                        // Update hash di url tanpa trigger scroll bawaan browser
                        history.pushState(null, '', hash);
                        showSection(hash, true);

                        // Tutup menu mobile & dropdown setelah memilih
                        if (menu) menu.classList.remove('is-open');
                        if (toggle) toggle.setAttribute('aria-expanded', 'false');
                        if (dropdown) dropdown.classList.remove('is-open');
                    }
                }
            });
        });

        // Event listener ketika tombol back/forward browser di-klik
        window.addEventListener('hashchange', () => {
            showSection(window.location.hash, true);
        });

        // Jalankan saat pertama kali halaman diload
        showSection(window.location.hash);
    }
})();

// ── Hero Background Slider ───────────────────────────────────
(function initBgSlider() {
    const slider = document.getElementById('heroBgSlider');
    if (!slider) return;
    const slides = Array.from(slider.querySelectorAll('.hero-bg-slide'));
    if (slides.length <= 1) return;
    let current = 0;
    setInterval(() => {
        slides[current].classList.remove('is-active');
        current = (current + 1) % slides.length;
        slides[current].classList.add('is-active');
    }, 5500);
})();

// ── Fade-in animations (IntersectionObserver) ────────────────
(function initFadeIn() {
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

    document.querySelectorAll('.fade-in-element').forEach(el => observer.observe(el));
})();

// ── Search bar ───────────────────────────────────────────────
(function initSearch() {
    const input = document.getElementById('ppidSearchInput');
    const btn = document.getElementById('ppidSearchBtn');
    if (!input || !btn) return;

    const doSearch = () => {
        const q = input.value.trim();
        if (!q) {
            input.focus();
            return;
        }
        window.location.href = '/informasi?q=' + encodeURIComponent(q);
    };

    btn.addEventListener('click', doSearch);
    input.addEventListener('keydown', e => {
        if (e.key === 'Enter') doSearch();
    });

    function showSearchResult(q) {
        const existing = document.getElementById('ppidSearchNotif');
        if (existing) existing.remove();

        const notif = document.createElement('div');
        notif.id = 'ppidSearchNotif';
        notif.style.cssText = `
            position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 9999;
            background: #ffffff; border: 1px solid var(--border);
            border-radius: 1rem; box-shadow: 0 24px 48px rgba(15,23,42,0.14);
            padding: 1rem 1.25rem; max-width: 360px;
            animation: slideInUp 0.3s ease;
        `;
        notif.innerHTML = `
            <style>@keyframes slideInUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }</style>
            <div style="display:flex; align-items:flex-start; gap:0.75rem;">
                <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,var(--brand-500),var(--brand-700));color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:0.9rem;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <div>
                    <div style="font-weight:800;font-size:0.9rem;color:var(--ink-900);margin-bottom:0.2rem;">Pencarian: "${escapeHtmlPPID(q)}"</div>
                    <div style="font-size:0.82rem;color:var(--ink-500);">
                        Fitur pencarian dokumen sedang dalam pengembangan. Silakan ajukan permohonan informasi untuk dokumen spesifik.
                    </div>
                    <a href="#layanan" id="ppidSearchNotifLink" style="display:inline-flex;align-items:center;gap:0.35rem;margin-top:0.5rem;font-size:0.82rem;font-weight:700;color:var(--brand-600);">
                        Ajukan Permohonan <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
                <button id="ppidSearchNotifClose" style="border:none;background:none;color:var(--ink-300);cursor:pointer;padding:0;font-size:1rem;line-height:1;flex-shrink:0;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        `;
        document.body.appendChild(notif);

        const closeBtn = notif.querySelector('#ppidSearchNotifClose');
        if (closeBtn) closeBtn.addEventListener('click', () => notif.remove());

        const anchorLink = notif.querySelector('#ppidSearchNotifLink');
        if (anchorLink) {
            anchorLink.addEventListener('click', e => {
                e.preventDefault();
                notif.remove();
                const target = document.querySelector('#layanan');
                if (target) {
                    const nav = document.getElementById('ppidNav');
                    const navH = nav ? nav.getBoundingClientRect().height : 72;
                    window.scrollTo({ top: target.offsetTop - navH - 16, behavior: 'smooth' });
                }
            });
        }

        setTimeout(() => notif.remove(), 8000);
    }
})();

// ── Form Permohonan ──────────────────────────────────────────
(function initForm() {
    const form = document.getElementById('ppidRequestForm');
    const resultEl = document.getElementById('ppidFormResult');
    const submitBtn = document.getElementById('ppidSubmitBtn');
    if (!form) return;

    form.addEventListener('submit', async e => {
        e.preventDefault();

        const name     = document.getElementById('req-name')?.value.trim();
        const nik      = document.getElementById('req-nik')?.value.trim();
        const phone    = document.getElementById('req-phone')?.value.trim();
        const email    = document.getElementById('req-email')?.value.trim();
        const info     = document.getElementById('req-info')?.value.trim();
        const purpose  = document.getElementById('req-purpose')?.value;

        // Validasi sederhana
        if (!name || !nik || !phone || !info || !purpose) {
            showFormResult('error', '<i class="fa-solid fa-circle-exclamation"></i> Harap lengkapi semua field wajib yang ditandai *');
            return;
        }

        if (nik.length < 16) {
            showFormResult('error', '<i class="fa-solid fa-circle-exclamation"></i> NIK harus 16 digit');
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengirim...';
        }

        try {
            const response = await fetch('/api/ajukan', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ name, nik, phone, email, info, purpose })
            });

            const data = await response.json();

            if (!response.ok || data.error) {
                showFormResult('error', `<i class="fa-solid fa-circle-exclamation"></i> ${data.error || 'Terjadi kesalahan saat mengirim permohonan.'}`);
            } else {
                showFormResult('success', '', data);
                form.reset();
            }
        } catch (err) {
            console.error(err);
            showFormResult('error', '<i class="fa-solid fa-circle-exclamation"></i> Gagal terhubung ke server. Silakan coba lagi nanti.');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Kirim Permohonan';
            }
        }
    });

    function showFormResult(type, html, rawData = null) {
        if (type === 'success') {
            // Tampilkan popup modal
            const regNoHtml = rawData && rawData.regNo ? `<br><br>Nomor registrasi Anda: <strong style="color:var(--brand-700);font-size:1.1rem;">${escapeHtmlPPID(rawData.regNo)}</strong><br><span style="font-size:0.85rem;">Simpan nomor ini untuk mengecek status permohonan.</span>` : '';
            const downloadUrl = rawData && rawData.regNo ? `/cetak-bukti/${rawData.regNo}` : null;
            
            window.showSuccessModal(
                'Permohonan Berhasil Dikirim!', 
                'Terima kasih, permohonan informasi publik Anda telah kami terima dan akan segera diproses.' + regNoHtml,
                '/',
                downloadUrl
            );
            if (resultEl) resultEl.style.display = 'none';
        } else {
            // Tampilkan error inline
            if (!resultEl) return;
            resultEl.style.cssText = `
                display: block;
                padding: 1rem 1.1rem;
                background: #fef2f2;
                border: 1px solid #fecaca;
                border-radius: 0.75rem;
                font-size: 0.9rem;
                line-height: 1.7;
                text-align: center;
                color: #991b1b;
            `;
            resultEl.innerHTML = html;
            resultEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }
})();

// ── Cek Status ───────────────────────────────────────────────
(function initStatusChecker() {
    const input     = document.getElementById('statusInput');
    const btn       = document.getElementById('checkStatusBtn');
    const resultEl  = document.getElementById('statusResult');
    if (!btn || !input) return;

    btn.addEventListener('click', async () => {
        const val = input.value.trim();
        if (!val) { input.focus(); return; }

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

        try {
            const response = await fetch('/api/lacak/' + encodeURIComponent(val));
            const data = await response.json();

            if (!resultEl) return;

            if (!response.ok || data.error) {
                resultEl.innerHTML = `
                    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:0.75rem;padding:1rem;text-align:center;font-size:0.88rem;color:#991b1b;">
                        <i class="fa-solid fa-circle-exclamation" style="font-size:1.2rem;margin-bottom:0.4rem;display:block;"></i>
                        Nomor registrasi <strong>${escapeHtmlPPID(val)}</strong> tidak ditemukan.<br>
                        <span style="color:var(--ink-500);font-size:0.82rem;">Pastikan format nomor benar (contoh: PPID-2026-1024)</span>
                    </div>
                `;
            } else {
                // Determine status badge class and label
                let statusLabel = data.status;
                let badgeBg = '#fef3c7';
                let badgeColor = '#92400e';
                
                if (data.status === 'PENDING') {
                    statusLabel = 'Dalam Antrean';
                    badgeBg = '#fef3c7';
                    badgeColor = '#92400e';
                } else if (data.status === 'PROSES') {
                    statusLabel = 'Sedang Diproses';
                    badgeBg = '#dbeafe';
                    badgeColor = '#1e40af';
                } else if (data.status === 'SELESAI') {
                    statusLabel = 'Selesai (Disetujui)';
                    badgeBg = '#d1fae5';
                    badgeColor = '#065f46';
                } else if (data.status === 'DITOLAK') {
                    statusLabel = 'Permohonan Ditolak';
                    badgeBg = '#fee2e2';
                    badgeColor = '#991b1b';
                }

                let notesHtml = '';
                if (data.statusNotes) {
                    notesHtml = `
                        <div style="margin-top: 0.75rem; border-top: 1px solid var(--border); padding-top: 0.75rem; text-align: left;">
                            <span style="font-weight: 700; font-size: 0.8rem; color: var(--ink-700); display: block; margin-bottom: 0.25rem;">Catatan Petugas:</span>
                            <div style="background: #f8fafc; padding: 0.75rem; border-radius: 6px; font-size: 0.82rem; color: var(--ink-600); line-height: 1.4; border-left: 3px solid var(--brand-500);">${escapeHtmlPPID(data.statusNotes)}</div>
                        </div>
                    `;
                }

                // --- Timeline Logic ---
                let step1Color = '#94a3b8';
                let step1Icon = '<div style="width:14px;height:14px;border-radius:50%;background:#e2e8f0;border:2px solid #cbd5e1;position:absolute;left:-1.85rem;top:0.2rem;"></div>';
                let step2Color = '#94a3b8';
                let step2Icon = step1Icon;
                let step3Color = '#94a3b8';
                let step3Icon = step1Icon;
                let step3Label = 'Selesai / Ditolak';

                if (data.status === 'PENDING') {
                    step1Color = '#ea580c'; 
                    step1Icon = '<div style="width:14px;height:14px;border-radius:50%;background:#f59e0b;border:2px solid #fef3c7;position:absolute;left:-1.85rem;top:0.2rem;box-shadow:0 0 0 2px #f59e0b;"></div>';
                } else if (data.status === 'PROSES') {
                    step1Color = '#10b981'; 
                    step1Icon = '<div style="width:18px;height:18px;border-radius:50%;background:#10b981;color:#fff;display:flex;align-items:center;justify-content:center;font-size:0.6rem;position:absolute;left:-1.95rem;top:0.1rem;"><i class="fa-solid fa-check"></i></div>';
                    step2Color = '#3b82f6'; 
                    step2Icon = '<div style="width:14px;height:14px;border-radius:50%;background:#3b82f6;border:2px solid #dbeafe;position:absolute;left:-1.85rem;top:0.2rem;box-shadow:0 0 0 2px #3b82f6;"></div>';
                } else if (data.status === 'SELESAI') {
                    step1Color = '#10b981';
                    step1Icon = '<div style="width:18px;height:18px;border-radius:50%;background:#10b981;color:#fff;display:flex;align-items:center;justify-content:center;font-size:0.6rem;position:absolute;left:-1.95rem;top:0.1rem;"><i class="fa-solid fa-check"></i></div>';
                    step2Color = '#10b981';
                    step2Icon = step1Icon;
                    step3Color = '#10b981';
                    step3Icon = step1Icon;
                    step3Label = 'Selesai (Disetujui)';
                } else if (data.status === 'DITOLAK') {
                    step1Color = '#10b981';
                    step1Icon = '<div style="width:18px;height:18px;border-radius:50%;background:#10b981;color:#fff;display:flex;align-items:center;justify-content:center;font-size:0.6rem;position:absolute;left:-1.95rem;top:0.1rem;"><i class="fa-solid fa-check"></i></div>';
                    step2Color = '#10b981';
                    step2Icon = step1Icon;
                    step3Color = '#ef4444';
                    step3Icon = '<div style="width:18px;height:18px;border-radius:50%;background:#ef4444;color:#fff;display:flex;align-items:center;justify-content:center;font-size:0.65rem;position:absolute;left:-1.95rem;top:0.1rem;"><i class="fa-solid fa-xmark"></i></div>';
                    step3Label = 'Permohonan Ditolak';
                }

                let timelineHtml = `
                    <div style="margin-top: 1.5rem; border-top: 1px dashed var(--border); padding-top: 1.25rem;">
                        <div style="font-weight: 700; font-size: 0.85rem; color: var(--ink-800); margin-bottom: 1rem;">Perkembangan Status:</div>
                        <div style="position: relative; padding-left: 1.5rem; border-left: 2px solid #e2e8f0; display: flex; flex-direction: column; gap: 1.25rem; margin-left: 0.5rem;">
                            
                            <div style="position: relative;">
                                ${step1Icon}
                                <div style="font-size: 0.85rem; font-weight: 700; color: ${step1Color}; line-height: 1.2;">Dalam Antrean</div>
                                <div style="font-size: 0.75rem; color: var(--ink-500); margin-top: 0.1rem;">Permohonan diterima sistem.</div>
                            </div>

                            <div style="position: relative;">
                                ${step2Icon}
                                <div style="font-size: 0.85rem; font-weight: 700; color: ${step2Color}; line-height: 1.2;">Sedang Diproses</div>
                                <div style="font-size: 0.75rem; color: var(--ink-500); margin-top: 0.1rem;">Verifikasi dan penyiapan informasi.</div>
                            </div>

                            <div style="position: relative;">
                                ${step3Icon}
                                <div style="font-size: 0.85rem; font-weight: 700; color: ${step3Color}; line-height: 1.2;">${step3Label}</div>
                                <div style="font-size: 0.75rem; color: var(--ink-500); margin-top: 0.1rem;">Hasil akhir permohonan.</div>
                            </div>

                        </div>
                    </div>
                `;

                const createdDate = new Date(data.createdAt).toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric'
                });

                resultEl.innerHTML = `
                    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:0.75rem;padding:1.25rem; text-align: left;">
                        <div style="display:flex;align-items:center;gap:0.65rem;margin-bottom:0.75rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
                            <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,var(--brand-500),var(--brand-700));color:#fff;display:flex;align-items:center;justify-content:center;font-size:0.9rem;flex-shrink:0;">
                                <i class="fa-solid fa-file-lines"></i>
                            </div>
                            <div>
                                <div style="font-weight:800;font-size:0.9rem;color:var(--ink-900);">${escapeHtmlPPID(data.regNo)}</div>
                                <div style="font-size:0.78rem;color:var(--ink-500);">Pemohon: ${escapeHtmlPPID(data.name)}</div>
                            </div>
                        </div>
                        <div style="display:grid;gap:0.5rem;font-size:0.85rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="color:var(--ink-500);">Status</span>
                                <span style="background:${badgeBg};color:${badgeColor};border-radius:999px;padding:0.15rem 0.65rem;font-weight:800;font-size:0.75rem;text-transform:uppercase;">${statusLabel}</span>
                            </div>
                            <div style="display:flex;justify-content:space-between;">
                                <span style="color:var(--ink-500);">Tanggal Masuk</span>
                                <span style="font-weight:600;color:var(--ink-900);">${createdDate}</span>
                            </div>
                        </div>
                        ${notesHtml}
                        ${timelineHtml}
                    </div>
                `;
            }
        } catch (err) {
            console.error(err);
            if (resultEl) {
                resultEl.innerHTML = `
                    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:0.75rem;padding:1rem;text-align:center;font-size:0.88rem;color:#991b1b;">
                        <i class="fa-solid fa-circle-exclamation" style="font-size:1.2rem;margin-bottom:0.4rem;display:block;"></i>
                        Gagal memuat status. Silakan coba sesaat lagi.
                    </div>
                `;
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i> Cek';
        }
    });

    input.addEventListener('keydown', e => {
        if (e.key === 'Enter') btn.click();
    });
})();

// ── Helper escape HTML ───────────────────────────────────────
function escapeHtmlPPID(str) {
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(String(str ?? '')));
    return div.innerHTML;
}

// ── Number Count Up Animation ────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    const statNumbers = document.querySelectorAll('.ppid-statbox-number');
    if (statNumbers.length === 0) return;

    const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el = entry.target;
                const target = parseInt(el.getAttribute('data-count') || 0, 10);
                if (target > 0) {
                    let start = null;
                    const duration = 1500; // 1.5 detik

                    const step = (timestamp) => {
                        if (!start) start = timestamp;
                        const progress = Math.min((timestamp - start) / duration, 1);
                        
                        // easeOutQuad function for smooth deceleration
                        const easeOut = progress * (2 - progress);
                        el.innerText = Math.floor(easeOut * target);

                        if (progress < 1) {
                            window.requestAnimationFrame(step);
                        } else {
                            el.innerText = target;
                        }
                    };
                    window.requestAnimationFrame(step);
                } else {
                    el.innerText = target;
                }
                obs.unobserve(el);
            }
        });
    }, { threshold: 0.3 });

    statNumbers.forEach(num => observer.observe(num));
});
