/**
 * Hero Slider - Jeep Wukirsari Adventure Tour
 * Mengatur pergantian foto latar belakang dan teks lokasi saat angka 01-05 diklik
 */

let currentHeroSlide = 0;
const totalHeroSlides = 5;
let heroSlideTimer = null;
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
    if (prevSlide) {
        prevSlide.classList.remove('opacity-100', 'z-10');
        prevSlide.classList.add('opacity-0', 'z-0');
    }

    const nextSlide = document.getElementById('heroSlide-' + index);
    if (nextSlide) {
        nextSlide.classList.remove('opacity-0', 'z-0');
        nextSlide.classList.add('opacity-100', 'z-10');
    }

    const indicators = document.querySelectorAll('#heroSlideButtons .hero-indicator');
    indicators.forEach(function (btn, i) {
        if (i === index) {
            btn.className = 'hero-indicator min-w-[44px] min-h-[44px] sm:min-w-0 sm:min-h-0 inline-flex items-center justify-center font-semibold text-white border-b-2 border-emerald-400 pb-0.5 text-xs sm:text-sm transition-all cursor-pointer px-1 tabular-nums';
            btn.setAttribute('aria-selected', 'true');
        } else {
            btn.className = 'hero-indicator min-w-[44px] min-h-[44px] sm:min-w-0 sm:min-h-0 inline-flex items-center justify-center font-semibold text-white/80 hover:text-white border-b-2 border-transparent pb-0.5 text-xs sm:text-sm transition-all cursor-pointer px-1 tabular-nums';
            btn.setAttribute('aria-selected', 'false');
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
});

