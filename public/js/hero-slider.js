/**
 * Hero Slider - Jeep Wukirsari Adventure Tour
 * Mengatur pergantian foto latar belakang dan teks lokasi saat angka 01-05 diklik
 */

let currentHeroSlide = 0;
const totalHeroSlides = 5;
let heroSlideTimer = null;
let heroPrevCleanupTimer = null;
let isHeroAutoPaused = false;

const heroPrefersReducedMotion = typeof window !== 'undefined'
    && typeof window.matchMedia === 'function'
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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
 * Pindah slide foto berdasarkan nomor indeks (0 sampai 4)
 * @param {number} index
 */
function goToHeroSlide(index) {
    if (index === currentHeroSlide) return;

    const prevSlide = document.getElementById('heroSlide-' + currentHeroSlide);
    const nextSlide = document.getElementById('heroSlide-' + index);

    // Bersihkan sisa state transisi cepat agar crossfade tetap mulus tanpa kedip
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
        // Trigger reflow ringan agar scale drift selalu mulai mulus dari awal
        void nextSlide.offsetWidth;
        nextSlide.classList.remove('is-prev');
        nextSlide.classList.add('is-active');
    }

    heroPrevCleanupTimer = setTimeout(function () {
        if (prevSlide) prevSlide.classList.remove('is-prev');
    }, 1200);

    const indicators = document.querySelectorAll('#heroSlideButtons .hero-indicator');
    indicators.forEach(function (btn, i) {
        const dot = btn.querySelector('.hero-dot');
        if (i === index) {
            btn.setAttribute('aria-selected', 'true');
            if (dot) {
                dot.className = 'hero-dot block w-2.5 h-2.5 rounded-full transition-[opacity,background-color,transform] duration-300 bg-white opacity-100 scale-115 shadow-[0_0_8px_rgba(255,255,255,0.75)]';
            }
        } else {
            btn.setAttribute('aria-selected', 'false');
            if (dot) {
                dot.className = 'hero-dot block w-2.5 h-2.5 rounded-full transition-[opacity,background-color,transform] duration-300 bg-white/40 opacity-65 hover:bg-white/80';
            }
        }
    });

    currentHeroSlide = index;
    if (!isHeroAutoPaused) {
        restartHeroAutoSlide();
    }
}

/**
 * Bergeser ke slide sebelumnya
 */
function prevHeroSlide() {
    const prevIndex = (currentHeroSlide - 1 + totalHeroSlides) % totalHeroSlides;
    goToHeroSlide(prevIndex);
}

/**
 * Otomatis bergeser ke slide berikutnya
 */
function nextHeroSlide() {
    const nextIndex = (currentHeroSlide + 1) % totalHeroSlides;
    goToHeroSlide(nextIndex);
}

/**
 * Reset interval timer auto-slide setiap 5 detik
 */
function restartHeroAutoSlide() {
    if (heroSlideTimer) clearInterval(heroSlideTimer);
    if (isHeroAutoPaused || heroPrefersReducedMotion) return;
    heroSlideTimer = setInterval(nextHeroSlide, 5000);
}

/**
 * Jeda atau lanjutkan auto-slide hero demi kontrol gerak aksesibel
 */
function toggleHeroAutoSlide() {
    isHeroAutoPaused = !isHeroAutoPaused;
    if (isHeroAutoPaused) {
        if (heroSlideTimer) {
            clearInterval(heroSlideTimer);
            heroSlideTimer = null;
        }
    } else {
        heroSlideTimer = setInterval(nextHeroSlide, 5000);
    }

    const toggleBtn = document.getElementById('heroAutoToggle');
    const pauseIcon = document.getElementById('heroAutoPauseIcon');
    const playIcon = document.getElementById('heroAutoPlayIcon');
    if (toggleBtn) {
        toggleBtn.setAttribute('aria-pressed', isHeroAutoPaused ? 'true' : 'false');
        toggleBtn.setAttribute('aria-label', isHeroAutoPaused ? 'Putar slide otomatis' : 'Jeda slide otomatis');
    }
    if (pauseIcon && playIcon) {
        pauseIcon.classList.toggle('hidden', isHeroAutoPaused);
        playIcon.classList.toggle('hidden', !isHeroAutoPaused);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    if (heroPrefersReducedMotion) {
        isHeroAutoPaused = true;
        const toggleBtn = document.getElementById('heroAutoToggle');
        const pauseIcon = document.getElementById('heroAutoPauseIcon');
        const playIcon = document.getElementById('heroAutoPlayIcon');
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-pressed', 'true');
            toggleBtn.setAttribute('aria-label', 'Putar slide otomatis');
        }
        if (pauseIcon && playIcon) {
            pauseIcon.classList.add('hidden');
            playIcon.classList.remove('hidden');
        }
    } else {
        restartHeroAutoSlide();
    }

    // Dukungan swipe sentuh pada hero section di HP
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
});

