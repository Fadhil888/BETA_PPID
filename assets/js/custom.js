jQuery(document).ready(function() {
    // for hover dropdown menu (hanya aktif di desktop)
    $('ul.nav li.dropdown').hover(function() {
        if (window.innerWidth > 767) {
            $(this).find('.dropdown-menu').stop(true, true).delay(150).fadeIn(150);
        }
    }, function() {
        if (window.innerWidth > 767) {
            $(this).find('.dropdown-menu').stop(true, true).delay(150).fadeOut(150);
        }
    });

    // Penyesuaian posisi dropdown mengambang di mobile dan pastikan hanya satu yang terbuka
    $(document).on('show.bs.dropdown', '#navarea .dropdown', function () {
        if (window.innerWidth <= 767) {
            // Tutup dropdown lain yang sedang terbuka
            $('#navarea .dropdown').not(this).removeClass('open');
            $('#navarea .dropdown-menu').not($(this).find('> .dropdown-menu')).css('display', '');
        }
    });

    $(document).on('show.bs.dropdown shown.bs.dropdown', '#navarea .dropdown', function () {
        if (window.innerWidth <= 767) {
            var navEl = document.getElementById('navarea');
            var btn = $(this).find('> a')[0];
            var $menu = $(this).find('> .dropdown-menu');
            if (navEl && btn && $menu.length) {
                var navRect = navEl.getBoundingClientRect();
                var btnRect = btn.getBoundingClientRect();
                var topPos = Math.max(Math.round(navRect.bottom), 0);
                
                var menuWidth = Math.min(240, window.innerWidth - 16);
                var leftPos = Math.round(btnRect.left);
                
                // Jika tombol terlalu di kanan layar, geser menu ke kiri agar tetap muat
                if (leftPos + menuWidth > window.innerWidth - 8) {
                    leftPos = window.innerWidth - menuWidth - 8;
                }
                if (leftPos < 8) {
                    leftPos = 8;
                }

                $menu.css({
                    'position': 'fixed',
                    'top': topPos + 'px',
                    'left': leftPos + 'px',
                    'right': 'auto',
                    'width': menuWidth + 'px',
                    'min-width': menuWidth + 'px',
                    'max-width': (window.innerWidth - 16) + 'px',
                    'border-radius': '0px',
                    'bottom': 'auto',
                    'display': 'block'
                });
            }
        }
    });

    // Reset saat dropdown ditutup
    $(document).on('hide.bs.dropdown hidden.bs.dropdown', '#navarea .dropdown', function () {
        if (window.innerWidth <= 767) {
            $(this).find('> .dropdown-menu').css('display', '');
        }
    });

    // Tutup dropdown saat pengguna mengetuk di luar navbar pada mode mobile
    $(document).on('click touchstart', function (e) {
        if (window.innerWidth <= 767) {
            if (!$(e.target).closest('#navarea').length) {
                $('#navarea .dropdown').removeClass('open');
                $('#navarea .dropdown-menu').css('display', '');
            }
        }
    });
    // slick slider call 
    $('.slick_slider').slick({
        dots: true,
        infinite: true,
        speed: 500,
        slidesToShow: 1,
        slide: 'div',
        autoplay: true,
        autoplaySpeed: 2000,
        cssEase: 'linear'
    });
    // slick slider2 call 
    $('.slick_slider2').slick({
        dots: true,
        infinite: true,
        speed: 600,
        autoplay: true,
        autoplaySpeed: 4000,
        pauseOnHover: true,
        fade: true,
        slide: '.single_featured_slide',
        cssEase: 'linear'
    });
    //Check to see if the window is top if not then display button
    jQuery(window).scroll(function() {
        if ($(this).scrollTop() > 300) {
            $('.scrollToTop').fadeIn();
        } else {
            $('.scrollToTop').fadeOut();
        }
    });
    //Click event to scroll to top
    $('.scrollToTop').click(function() {
        $('html, body').animate({
            scrollTop: 0
        }, 800);
        return false;
    });
});

wow = new WOW({
    animateClass: 'animated',
    offset: 100
});
wow.init();

jQuery(window).load(function() { // makes sure the whole site is loaded
    $('#status').fadeOut(); // will first fade out the loading animation
    $('#preloader').delay(100).fadeOut('slow'); // will fade out the white DIV that covers the website.
    $('body').delay(100).css({
        'overflow': 'visible'
    });
})