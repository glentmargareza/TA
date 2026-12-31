/**
 * Hero Slider & Spotlight Gallery - Jeep Wukirsari Adventure Tour
 * Mengatur rotasi otomatis foto hero (selalu aktif) dan sorotan galeri smooth di mobile & desktop.
 */

let currentHeroSlide = 0;
const totalHeroSlides = 5;
let heroSlideTimer = null;
let heroPrevCleanupTimer = null;

const defaultHeroSlideLocations = [
    'Susur Kali Gendol',
    'Spot Sunrise',
    'Jalur Offroad',
    'Museum Kampung Hilang',
    'Manuver Air'
];

const heroSlideLocations = (typeof window !== 'undefined' && Array.isArray(window.customHeroLocations) && window.customHeroLocations.length === 5)
    ? window.customHeroLocations
    : defaultHeroSlideLocations;

/**
 * Pindah slide hero berdasarkan indeks (0 sampai 4)
 * @param {number} index
 */
function goToHeroSlide(index) {
    if (index === currentHeroSlide) return;

    const prevSlide = document.getElementById('heroSlide-' + currentHeroSlide);
    const nextSlide = document.getElementById('heroSlide-' + index);

    document.querySelectorAll('#heroSliderContainer .hero-slide').forEach(function (el) {
        if (el !== prevSlide && el !== nextSlide) {
            el.classList.remove('is-active', 'is-prev');
        }
    });
    if (heroPrevCleanupTimer) {
        clearTimeout(heroPrevCleanupTimer);
        heroPrevCleanupTimer = null;
    }

    if (prevSlide) {
        prevSlide.classList.remove('is-active');
        prevSlide.classList.add('is-prev');
    }

    if (nextSlide) {
        void nextSlide.offsetWidth;
        nextSlide.classList.remove('is-prev');
        nextSlide.classList.add('is-active');
    }

    heroPrevCleanupTimer = setTimeout(function () {
        if (prevSlide) prevSlide.classList.remove('is-prev');
    }, 1200);

    // Sinkronkan kapsul desktop (Prev / 01 / 05 / Next) + label rute aktif
    const counter = document.getElementById('heroSlideCounter');
    const locLabel = document.getElementById('heroLocationLabel');
    if (counter) {
        counter.textContent = String(index + 1).padStart(2, '0') + ' / ' + String(totalHeroSlides).padStart(2, '0');
    }
    if (locLabel) {
        locLabel.textContent = heroSlideLocations[index] || heroSlideLocations[0];
    }

    // Sinkronkan titik putih murni di mode mobile
    document.querySelectorAll('#heroMobileDots .hero-mobile-dot').forEach(function (dot, i) {
        if (i === index) {
            dot.className = 'hero-mobile-dot block w-2.5 h-2.5 bg-white opacity-100 scale-115 shadow-[0_0_8px_rgba(255,255,255,0.75)] rounded-full transition-[opacity,background-color,transform] duration-300';
        } else {
            dot.className = 'hero-mobile-dot block w-2.5 h-2.5 bg-white/45 opacity-70 rounded-full transition-[opacity,background-color,transform] duration-300';
        }
    });

    currentHeroSlide = index;
    restartHeroAutoSlide();
}

/**
 * Geser ke slide hero sebelumnya
 */
function prevHeroSlide() {
    goToHeroSlide((currentHeroSlide - 1 + totalHeroSlides) % totalHeroSlides);
}

/**
 * Geser ke slide hero berikutnya
 */
function nextHeroSlide() {
    goToHeroSlide((currentHeroSlide + 1) % totalHeroSlides);
}

/**
 * Interval auto-slide selalu aktif (tanpa fungsi jeda/putar)
 */
function restartHeroAutoSlide() {
    if (heroSlideTimer) clearInterval(heroSlideTimer);
    heroSlideTimer = setInterval(nextHeroSlide, 5000);
}

/* ================= SPOTLIGHT GALLERY ROTATION ================= */
let currentGalleryIndex = 0;
const totalGalleryItems = 5;
let galleryAutoTimer = null;
let galleryCleanupTimer = null;

function syncGalleryHighlight(nextIdx) {
    if (nextIdx === currentGalleryIndex) return;

    const prevStage = document.getElementById('galleryStageItem-' + currentGalleryIndex);
    const nextStage = document.getElementById('galleryStageItem-' + nextIdx);

    document.querySelectorAll('#gallerySpotlightStage .gallery-stage-slide').forEach(function (el) {
        if (el !== prevStage && el !== nextStage) {
            el.classList.remove('is-active', 'is-prev');
        }
    });
    if (galleryCleanupTimer) {
        clearTimeout(galleryCleanupTimer);
        galleryCleanupTimer = null;
    }

    if (prevStage) {
        prevStage.classList.remove('is-active');
        prevStage.classList.add('is-prev');
    }
    if (nextStage) {
        void nextStage.offsetWidth;
        nextStage.classList.remove('is-prev');
        nextStage.classList.add('is-active');
    }

    galleryCleanupTimer = setTimeout(function () {
        if (prevStage) prevStage.classList.remove('is-prev');
    }, 900);

    const captions = Array.isArray(window.homeGalleryCaptions) ? window.homeGalleryCaptions : [];
    const captionEl = document.getElementById('galleryStageCaption');
    const badgeEl = document.getElementById('galleryCounterBadge');
    if (captionEl && captions[nextIdx] !== undefined) {
        captionEl.textContent = captions[nextIdx];
    }
    if (badgeEl) {
        badgeEl.textContent = String(nextIdx + 1).padStart(2, '0') + ' / ' + String(totalGalleryItems).padStart(2, '0') + ' Sorotan';
    }

    document.querySelectorAll('.gallery-thumb-desktop').forEach(function (btn, i) {
        const num = btn.querySelector('.gallery-thumb-num');
        const active = i === nextIdx;
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
        btn.className = active
            ? 'gallery-thumb-desktop group w-full flex-1 min-h-[76px] p-2.5 rounded-2xl border-2 border-wukirsari-primary bg-wukirsari-sage/85 flex items-center gap-3.5 text-left transition-colors cursor-pointer'
            : 'gallery-thumb-desktop group w-full flex-1 min-h-[76px] p-2.5 rounded-2xl border border-wukirsari-border bg-white hover:bg-wukirsari-cream/70 flex items-center gap-3.5 text-left transition-colors cursor-pointer';
        if (num) {
            num.className = active
                ? 'gallery-thumb-num text-xs font-bold text-wukirsari-primary tabular-nums block'
                : 'gallery-thumb-num text-xs font-bold text-merapiText-muted tabular-nums block';
        }
    });

    document.querySelectorAll('.gallery-thumb-mobile').forEach(function (btn, i) {
        const active = i === nextIdx;
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
        btn.className = active
            ? 'gallery-thumb-mobile aspect-[4/3] min-h-[48px] rounded-xl overflow-hidden border-2 border-wukirsari-primary opacity-100 transition-[opacity,transform,border-color] duration-300 cursor-pointer bg-wukirsari-sage'
            : 'gallery-thumb-mobile aspect-[4/3] min-h-[48px] rounded-xl overflow-hidden border-2 border-wukirsari-border opacity-60 hover:opacity-90 transition-[opacity,transform,border-color] duration-300 cursor-pointer bg-wukirsari-sage';
    });

    currentGalleryIndex = nextIdx;
}

function restartGalleryAutoRotate() {
    if (galleryAutoTimer) clearInterval(galleryAutoTimer);
    galleryAutoTimer = setInterval(function () {
        syncGalleryHighlight((currentGalleryIndex + 1) % totalGalleryItems);
    }, 4200);
}

function selectGalleryHighlight(index) {
    syncGalleryHighlight(index);
    restartGalleryAutoRotate();
}

document.addEventListener('DOMContentLoaded', function () {
    restartHeroAutoSlide();

    const heroSection = document.getElementById('heroSection');
    if (heroSection) {
        let touchStartX = 0;
        let touchStartY = 0;
        heroSection.addEventListener('touchstart', function (e) {
            if (!e.touches || !e.touches.length) return;
            touchStartX = e.touches[0].clientX;
            touchStartY = e.touches[0].clientY;
        }, { passive: true });
        heroSection.addEventListener('touchend', function (e) {
            if (!e.changedTouches || !e.changedTouches.length) return;
            const dx = e.changedTouches[0].clientX - touchStartX;
            const dy = e.changedTouches[0].clientY - touchStartY;
            if (Math.abs(dx) >= 40 && Math.abs(dx) > Math.abs(dy)) {
                if (dx < 0) nextHeroSlide();
                else prevHeroSlide();
            }
        }, { passive: true });
    }

    const galleryStage = document.getElementById('gallerySpotlightStage');
    const galleryContainer = document.getElementById('galeriShowcase');
    if (galleryStage) {
        restartGalleryAutoRotate();

        let gTouchX = 0;
        let gTouchY = 0;
        galleryStage.addEventListener('touchstart', function (e) {
            if (!e.touches || !e.touches.length) return;
            gTouchX = e.touches[0].clientX;
            gTouchY = e.touches[0].clientY;
        }, { passive: true });
        galleryStage.addEventListener('touchend', function (e) {
            if (!e.changedTouches || !e.changedTouches.length) return;
            const dx = e.changedTouches[0].clientX - gTouchX;
            const dy = e.changedTouches[0].clientY - gTouchY;
            if (Math.abs(dx) >= 40 && Math.abs(dx) > Math.abs(dy)) {
                const target = dx < 0
                    ? (currentGalleryIndex + 1) % totalGalleryItems
                    : (currentGalleryIndex - 1 + totalGalleryItems) % totalGalleryItems;
                selectGalleryHighlight(target);
            }
        }, { passive: true });

        if (galleryContainer) {
            galleryContainer.addEventListener('mouseenter', function () {
                if (galleryAutoTimer) clearInterval(galleryAutoTimer);
            });
            galleryContainer.addEventListener('mouseleave', function () {
                restartGalleryAutoRotate();
            });
        }
    }
});
