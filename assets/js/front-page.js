/**
 * Front Page Logic (Sliders)
 */
document.addEventListener('DOMContentLoaded', function () {
    // Hero Swiper
    const heroSwiperEl = document.querySelector('.hero-swiper');
    let heroSwiper = null;
    if (heroSwiperEl) {
        const slidesCount = heroSwiperEl.querySelectorAll('.swiper-slide:not(.swiper-slide-duplicate)').length;
        heroSwiper = new Swiper('.hero-swiper', {
            loop: slidesCount > 1,
            speed: 700,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            },
            effect: 'fade',
            fadeEffect: { crossFade: true },
            pagination: {
                el: '.hero-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '#hero-next',
                prevEl: '#hero-prev',
            },
            a11y: {
                prevSlideMessage: (typeof wt_front_params !== 'undefined') ? wt_front_params.prev_slide : 'Previous slide',
                nextSlideMessage: (typeof wt_front_params !== 'undefined') ? wt_front_params.next_slide : 'Next slide',
            },
            on: {
                click: function (swiper, event) {
                    if (event.target.closest('.hero-cta-btn')) return;

                    const activeSlide = swiper.slides[swiper.activeIndex];
                    const link = activeSlide ? activeSlide.dataset.link : null;
                    const target = activeSlide ? activeSlide.dataset.target : '_self';

                    if (link) {
                        window.open(link, target);
                    }
                },
            },
        });

        // Sync timed hero SVG logo visibility with video currentTime
        const timedLogoSyncs = [];
        heroSwiperEl.querySelectorAll('.swiper-slide').forEach(function (slide) {
            const video = slide.querySelector('video');
            const logoEl = slide.querySelector('[data-logo-intervals]');
            if (!video || !logoEl) return;

            let intervals = [];
            try {
                intervals = JSON.parse(logoEl.getAttribute('data-logo-intervals') || '[]');
            } catch (e) {
                intervals = [];
            }
            if (!Array.isArray(intervals) || intervals.length === 0) return;

            function isVisibleAtTime(t) {
                return intervals.some(function (iv) {
                    return t >= iv.start && (iv.end === null || t < iv.end);
                });
            }

            let lastVisible = null;
            let tickRaf = null;

            function syncLogo() {
                const multiSlide = heroSwiperEl.classList.contains('swiper-initialized')
                    && heroSwiperEl.querySelectorAll('.swiper-slide').length > 1;
                const isSlideActive = !multiSlide || slide.classList.contains('swiper-slide-active');
                const shouldShow = isSlideActive && isVisibleAtTime(video.currentTime || 0);

                if (shouldShow !== lastVisible) {
                    lastVisible = shouldShow;
                    logoEl.classList.toggle('is-logo-visible', shouldShow);
                    logoEl.classList.toggle('is-logo-hidden', !shouldShow);
                }
            }

            function tick() {
                syncLogo();
                if (!video.paused && !video.ended) {
                    tickRaf = requestAnimationFrame(tick);
                } else {
                    tickRaf = null;
                }
            }

            function startTicker() {
                if (tickRaf === null && !video.paused && !video.ended) {
                    tickRaf = requestAnimationFrame(tick);
                }
            }

            function stopTicker() {
                if (tickRaf !== null) {
                    cancelAnimationFrame(tickRaf);
                    tickRaf = null;
                }
            }

            video.addEventListener('loadedmetadata', syncLogo);
            video.addEventListener('timeupdate', syncLogo);
            video.addEventListener('seeked', syncLogo);
            video.addEventListener('playing', function () {
                syncLogo();
                startTicker();
            });
            video.addEventListener('pause', stopTicker);
            video.addEventListener('ended', function () {
                stopTicker();
                syncLogo();
            });

            requestAnimationFrame(function () {
                syncLogo();
                startTicker();
            });

            timedLogoSyncs.push(syncLogo);
        });

        if (heroSwiper && timedLogoSyncs.length > 0) {
            heroSwiper.on('slideChangeTransitionStart', function () {
                timedLogoSyncs.forEach(function (fn) { fn(); });
            });
        }
    }

    const headerEl = document.querySelector('header');
    let lastHeaderOffset = null;
    function syncHeroHeight() {
        if (!headerEl) return;
        const adminBar = document.getElementById('wpadminbar');
        const adminBarHeight = adminBar ? adminBar.offsetHeight : 0;
        const totalOffset = Math.round(headerEl.offsetHeight + adminBarHeight);
        if (totalOffset > 0 && totalOffset !== lastHeaderOffset) {
            lastHeaderOffset = totalOffset;
            document.documentElement.style.setProperty('--wt-header-height', totalOffset + 'px');
            if (heroSwiper && typeof heroSwiper.update === 'function') {
                heroSwiper.update();
            }
        }
    }
    syncHeroHeight();
    window.addEventListener('load', syncHeroHeight);
    let resizeRaf = null;
    window.addEventListener('resize', function () {
        if (resizeRaf) cancelAnimationFrame(resizeRaf);
        resizeRaf = requestAnimationFrame(syncHeroHeight);
    });

    // Brand Swiper
    const brandSwiperEl = document.querySelector('.brand-swiper');
    if (brandSwiperEl) {
        const brandSlidesCount = brandSwiperEl.querySelectorAll('.swiper-slide:not(.swiper-slide-duplicate)').length;
        new Swiper('.brand-swiper', {
            slidesPerView: 2,
            spaceBetween: 16,
            loop: brandSlidesCount > 5,
            autoplay: {
                delay: 3000,
                disableOnInteraction: false,
            },
            navigation: {
                nextEl: '#brand-next',
                prevEl: '#brand-prev',
            },
            breakpoints: {
                640: {
                    slidesPerView: 3,
                    spaceBetween: 24,
                },
                768: {
                    slidesPerView: 4,
                    spaceBetween: 32,
                },
                1024: {
                    slidesPerView: 5,
                    spaceBetween: 40,
                },
            }
        });
    }
});
