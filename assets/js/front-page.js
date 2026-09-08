/**
 * Front Page Logic (Sliders)
 */
document.addEventListener('DOMContentLoaded', function () {
    // Hero Swiper
    const heroSwiperEl = document.querySelector('.hero-swiper');
    if (heroSwiperEl) {
        const slidesCount = heroSwiperEl.querySelectorAll('.swiper-slide:not(.swiper-slide-duplicate)').length;
        new Swiper('.hero-swiper', {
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
    }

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
