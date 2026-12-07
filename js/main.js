/**
 * Azzstore - main.js
 * Pengurusan UI, Tema, Carian Live, Carousel, Slider Flash Sale, & Marquee
 */

document.addEventListener('DOMContentLoaded', function () {
    initTheme();
    initStoreAnnouncementMarquee();
    initFlashSaleSlider();
    initSearch();
    initCarousel();
    initCategoryTabs();
    initPaymentMarquee();
});

/* ========================================================
   1. PENGURUSAN TEMA (DARK / LIGHT MODE DENGAN LOCALSTORAGE)
   ======================================================== */
function initTheme() {
    const savedTheme = localStorage.getItem('azzstore_theme');
    const themeText = document.getElementById('themeText');

    if (savedTheme === 'light') {
        document.body.classList.add('light-mode');
        if (themeText) themeText.textContent = "Dark Mode";
    } else {
        document.body.classList.remove('light-mode');
        if (themeText) themeText.textContent = "Light Mode";
    }
}

function toggleTheme() {
    const body = document.body;
    const themeText = document.getElementById('themeText');
    body.classList.toggle('light-mode');
    
    if (body.classList.contains('light-mode')) {
        if (themeText) themeText.textContent = "Dark Mode";
        localStorage.setItem('azzstore_theme', 'light');
    } else {
        if (themeText) themeText.textContent = "Light Mode";
        localStorage.setItem('azzstore_theme', 'dark');
    }
}

/* ========================================================
   2. SIDEBAR MODEN
   ======================================================== */
function openSidebar() { 
    const overlay = document.getElementById('sidebarOverlay');
    const sidebar = document.getElementById('sidebarMenu');
    if (overlay) overlay.style.display = 'block'; 
    if (sidebar) sidebar.classList.add('active'); 
}

function closeSidebar() { 
    const overlay = document.getElementById('sidebarOverlay');
    const sidebar = document.getElementById('sidebarMenu');
    if (overlay) overlay.style.display = 'none'; 
    if (sidebar) sidebar.classList.remove('active'); 
}

/* ========================================================
   3. FUNGSI SLIDER AUTOMATIK FLASH SALE (SNAP TEPAT)
   ======================================================== */
function initFlashSaleSlider() {
    const sliderWrapper = document.getElementById('flashsaleSliderWrapper');
    if (!sliderWrapper) return;

    let autoSlideTimer;

    function getScrollStep() {
        const firstCard = sliderWrapper.querySelector('.flashsale-card');
        if (!firstCard) return 326;
        const track = sliderWrapper.querySelector('.flashsale-track');
        const style = window.getComputedStyle(track);
        const gap = parseFloat(style.gap) || 16;
        return firstCard.offsetWidth + gap;
    }

    function startAutoSlide() {
        autoSlideTimer = setInterval(() => {
            const step = getScrollStep();
            const maxScroll = sliderWrapper.scrollWidth - sliderWrapper.clientWidth;
            
            if (sliderWrapper.scrollLeft >= maxScroll - 15) {
                sliderWrapper.scrollTo({ left: 0, behavior: 'smooth' });
            } else {
                const currentIndex = Math.round(sliderWrapper.scrollLeft / step);
                const nextScrollLeft = (currentIndex + 1) * step;
                sliderWrapper.scrollTo({ left: nextScrollLeft, behavior: 'smooth' });
            }
        }, 3500);
    }

    function stopAutoSlide() {
        clearInterval(autoSlideTimer);
    }

    startAutoSlide();

    sliderWrapper.addEventListener('mouseenter', stopAutoSlide);
    sliderWrapper.addEventListener('mouseleave', startAutoSlide);
    sliderWrapper.addEventListener('touchstart', stopAutoSlide, { passive: true });
    sliderWrapper.addEventListener('touchend', startAutoSlide, { passive: true });
}

/* ========================================================
   4. DATABASE PRODUK & FUNGSI CARIAN LIVE
   ======================================================== */
const productDatabase = Array.isArray(window.AZZSTORE_PRODUCTS) && window.AZZSTORE_PRODUCTS.length > 0
  ? window.AZZSTORE_PRODUCTS
  : [
    { nama: "Joki Rank Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2690.jpeg", url: "joki-rank.php" },
    { nama: "Gift Item Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2754.jpeg", url: "gift-item.php" },
    { nama: "Gift Skin Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2761.jpeg", url: "gift-skin.php" },
    { nama: "Gift Starlight Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2751.jpeg", url: "starlight.php" },
    { nama: "Sewa Squad Verified Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2757.jpeg", url: "sewa-squad.php" },
    { nama: "Joki Skin & Item Limited", img: "https://arleta.site/interactivelink/4533/IMG_2760.jpeg", url: "joki-skin-limited.php" },
    { nama: "Via Login Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2752.jpeg", url: "via-login.php" },
    { nama: "Room Tournament Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2755.jpeg", url: "room-tournament.php" },
    { nama: "Joki Rising Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2753.jpeg", url: "joki-rising.php" },
    { nama: "Kode Redeem Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2759.jpeg", url: "kode-redeem.php" },
    { nama: "Jasa Profile Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2756.jpeg", url: "jasa-profile.php" },
    { nama: "Joki Classic Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2749.jpeg", url: "joki-classic.php" },
    { nama: "Gift Charisma Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2750.jpeg", url: "gift-charisma.php" },
    { nama: "Jasa Callback Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2758.jpeg", url: "jasa-callback.php" },
    { nama: "Diamond Mobile Legend", img: "https://arleta.site/interactivelink/4533/IMG_2845.jpeg", url: "#" }
];

function escapeSearchHtml(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function safeSearchUrl(url) {
    const raw = String(url == null ? '#' : url).trim();
    if (/^\s*(javascript|data|vbscript):/i.test(raw)) return '#';
    return raw || '#';
}

function initSearch() {
    const searchInput = document.getElementById('searchInput');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchBtnIcon = document.getElementById('searchBtnIcon');

    if (!searchInput) return;

    searchInput.addEventListener('input', function() {
        const keyword = this.value.trim().toLowerCase();
        
        if (keyword.length === 0) {
            searchDropdown.style.display = 'none';
            searchDropdown.innerHTML = '';
            if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass"; 
            return;
        }

        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-xmark";

        let hasilTapis = productDatabase.filter(produk => {
            return produk.nama.toLowerCase().includes(keyword);
        });

        if (hasilTapis.length > 0) {
            let htmlKandungan = '';
            hasilTapis.forEach(item => {
                let subtext = "Jasa MLBB";
                if (item.category === "app") {
                    subtext = "App & Voucher";
                } else if (item.nama.includes("Gift Starlight") || item.nama.includes("Diamond Mobile Legend")) {
                    subtext = item.nama.includes("Diamond") ? "Malaysia" : "Via Berteman";
                }

                htmlKandungan += `
                    <a href="${escapeSearchHtml(safeSearchUrl(item.url))}" class="search-result-item">
                        <div style="width: 42px; height: 42px; border-radius: 8px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                            <img src="${escapeSearchHtml(safeSearchUrl(item.img))}" alt="${escapeSearchHtml(item.nama)}">
                        </div>
                        <div class="search-result-info">
                            <h4>${escapeSearchHtml(item.nama)}</h4>
                            <p>(${escapeSearchHtml(subtext)})</p>
                        </div>
                    </a>
                `;
            });
            searchDropdown.innerHTML = htmlKandungan;
            searchDropdown.style.display = 'block';
        } 
        else {
            searchDropdown.innerHTML = `
                <div style="padding: 16px 20px; font-size: 14px; color: var(--teks-placeholder); text-align: center; font-weight: bold;">
                    <i class="fa-solid fa-circle-xmark"></i> Produk Tidak Dijumpai
                </div>`;
            searchDropdown.style.display = 'block';
        }
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.search-wrapper-block')) {
            if (searchDropdown) searchDropdown.style.display = 'none';
        } else if (searchInput && searchInput.value.trim().length > 0) {
            if (searchDropdown) searchDropdown.style.display = 'block';
        }
    });
}

function handleSearchIconClick() {
    const searchInput = document.getElementById('searchInput');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchBtnIcon = document.getElementById('searchBtnIcon');

    if (searchBtnIcon && searchBtnIcon.classList.contains('fa-xmark')) {
        if (searchInput) {
            searchInput.value = ''; 
            searchInput.focus();
        }
        if (searchDropdown) {
            searchDropdown.style.display = 'none';
            searchDropdown.innerHTML = '';
        }
        searchBtnIcon.className = "fa-solid fa-magnifying-glass";
    }
}

/* ========================================================
   5. FUNGSI CAROUSEL BANNER (SWIPE & AUTO-SLIDE)
   ======================================================== */
function initCarousel() {
    const wrapper = document.getElementById('carouselWrapper');
    const track = document.getElementById('carouselTrack');
    const slides = document.querySelectorAll('.carousel-slide');
    const dotsContainer = document.getElementById('carouselDots');

    if (!wrapper || !track || slides.length === 0) return;

    let currentIndex = 0;
    let autoSlideInterval;
    let startX = 0;
    let isDragging = false;

    // Bersihkan dot sedia ada jika ada
    if (dotsContainer) dotsContainer.innerHTML = '';

    slides.forEach((_, index) => {
        const dot = document.createElement('div');
        dot.classList.add('dot');
        if (index === 0) dot.classList.add('active');
        dot.addEventListener('click', () => goToSlide(index));
        if (dotsContainer) dotsContainer.appendChild(dot);
    });

    function updateCarousel() {
        track.style.transition = 'transform 0.4s ease-out';
        track.style.transform = `translateX(-${currentIndex * 100}%)`;
        const dots = document.querySelectorAll('.dot');
        dots.forEach((dot, index) => { dot.classList.toggle('active', index === currentIndex); });
    }

    function goToSlide(index) { 
        currentIndex = index; 
        updateCarousel(); 
        resetAutoSlide(); 
    }

    function nextSlide() { 
        currentIndex = (currentIndex + 1) % slides.length; 
        updateCarousel(); 
    }

    function startAutoSlide() { 
        autoSlideInterval = setInterval(nextSlide, 4000); 
    }

    function resetAutoSlide() { 
        clearInterval(autoSlideInterval); 
        startAutoSlide(); 
    }

    function getPositionX(event) { 
        return event.type.includes('mouse') ? event.pageX : event.touches[0].clientX; 
    }

    function touchStart(event) { 
        isDragging = true; 
        startX = getPositionX(event); 
        clearInterval(autoSlideInterval); 
    }
    
    function touchMove(event) {
        if (!isDragging) return;
        const currentX = getPositionX(event);
        const diffX = currentX - startX;
        track.style.transition = 'none';
        const wrapperWidth = wrapper.clientWidth;
        const currentPos = -currentIndex * wrapperWidth;
        track.style.transform = `translateX(${currentPos + diffX}px)`;
    }

    function touchEnd() {
        if (!isDragging) return;
        isDragging = false;
        const movedBy = track.getBoundingClientRect().x - (-currentIndex * wrapper.clientWidth);
        
        if (movedBy < -50 && currentIndex < slides.length - 1) { 
            currentIndex++; 
        } else if (movedBy > 50 && currentIndex > 0) { 
            currentIndex--; 
        }

        updateCarousel();
        startAutoSlide();
    }

    wrapper.addEventListener('touchstart', touchStart, { passive: true });
    wrapper.addEventListener('touchend', touchEnd);
    wrapper.addEventListener('touchmove', touchMove, { passive: true });
    wrapper.addEventListener('mousedown', touchStart);
    wrapper.addEventListener('mouseup', touchEnd);
    wrapper.addEventListener('mouseleave', () => { if (isDragging) touchEnd(); });
    wrapper.addEventListener('mousemove', touchMove);

    startAutoSlide();
}

/* ========================================================
   6. FUNGSI KATEGORI TABS & SHOW MORE
   ======================================================== */
function initCategoryTabs() {
    const categoryScroll = document.getElementById('categoryScroll');
    const scrollLeft = document.getElementById('scrollLeft');
    const scrollRight = document.getElementById('scrollRight');
    const categoryTabs = document.querySelectorAll('.category-tab');
    const categoryContents = document.querySelectorAll('.category-content');

    if (scrollLeft && categoryScroll) {
        scrollLeft.addEventListener('click', () => { 
            categoryScroll.scrollBy({ left: -150, behavior: 'smooth' }); 
        });
    }
    if (scrollRight && categoryScroll) {
        scrollRight.addEventListener('click', () => { 
            categoryScroll.scrollBy({ left: 150, behavior: 'smooth' }); 
        });
    }

    function setupCategoryCards(contentElement) {
        const cards = contentElement.querySelectorAll('.poster-card');
        const showMoreWrap = contentElement.querySelector('.show-more-wrap');
        const showMoreBtn = contentElement.querySelector('.show-more-btn');
        let isExpanded = false;

        function renderCards() {
            if (cards.length <= 12) {
                if (showMoreWrap) showMoreWrap.style.display = 'none';
                cards.forEach(card => card.classList.remove('hidden-card'));
            } else {
                if (showMoreWrap) showMoreWrap.style.display = 'flex';
                cards.forEach((card, index) => {
                    if (index < 12 || isExpanded) { 
                        card.classList.remove('hidden-card'); 
                    } else { 
                        card.classList.add('hidden-card'); 
                    }
                });
            }
        }

        renderCards();

        if (showMoreBtn) {
            showMoreBtn.onclick = () => {
                isExpanded = !isExpanded;
                if (isExpanded) { 
                    showMoreBtn.innerHTML = 'Show Less <i class="fa-solid fa-chevron-up"></i>'; 
                } else { 
                    showMoreBtn.innerHTML = 'Show More <i class="fa-solid fa-chevron-down"></i>'; 
                }
                renderCards();
            };
        }
    }

    categoryContents.forEach(content => { setupCategoryCards(content); });

    categoryTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            categoryTabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');

            const catId = tab.getAttribute('data-category');
            categoryContents.forEach(content => {
                content.classList.remove('active');
                if (content.id === `cat-${catId}`) {
                    content.classList.add('active');
                    setupCategoryCards(content);
                }
            });
        });
    });
}

/* ========================================================
   7. MARQUEE PEMBAYARAN FOOTER (LUNCUR AUTOMATIK)
   ======================================================== */
function initPaymentMarquee() {
    const grid = document.getElementById('paymentGrid');
    const wrapperPayment = document.getElementById('paymentWrapper');
    if (!grid || !wrapperPayment) return;

    let positionX = 0;
    const originalContent = grid.innerHTML;
    grid.innerHTML = originalContent + originalContent; // Gandakan logo untuk loop lancar

    let speed = 0.8; 
    let isPaused = false;

    wrapperPayment.addEventListener('mouseenter', () => isPaused = true);
    wrapperPayment.addEventListener('mouseleave', () => isPaused = false);
    wrapperPayment.addEventListener('touchstart', () => isPaused = true, { passive: true });
    wrapperPayment.addEventListener('touchend', () => isPaused = false, { passive: true });

    function animasiLuncur() {
        if (!isPaused) {
            positionX -= speed;
            if (Math.abs(positionX) >= grid.scrollWidth / 2) {
                positionX = 0;
            }
            grid.style.transform = `translateX(${positionX}px)`;
        }
        requestAnimationFrame(animasiLuncur);
    }
    requestAnimationFrame(animasiLuncur);
}

/* ========================================================
   8. ANIMASI MARQUEE SEPANDUK PENGUMUMAN (KANAN KE KIRI)
   ======================================================== */
function initStoreAnnouncementMarquee() {
    const viewport = document.getElementById('storeAnnouncementViewport');
    const track = document.getElementById('storeAnnouncementTrack');
    const textEl = document.getElementById('storeAnnouncementText');
    if (!viewport || !track || !textEl) return;

    const removeClones = () => {
        track.querySelectorAll('.ann-marquee-clone').forEach(el => el.remove());
    };

    const syncMarquee = () => {
        const cleanText = (textEl.textContent || '').trim();
        if (!cleanText) {
            viewport.classList.remove('is-marquee');
            viewport.style.removeProperty('--marquee-duration');
            removeClones();
            return;
        }

        const wasMarquee = viewport.classList.contains('is-marquee');
        const padRight = wasMarquee ? (parseFloat(getComputedStyle(textEl).paddingRight) || 0) : 0;
        const pureTextWidth = Math.max(0, textEl.scrollWidth - padRight);
        let viewportWidth = viewport.clientWidth;

        const isOverflowing = viewportWidth > 0 && pureTextWidth > (viewportWidth + 2);
        const isLongSentence = cleanText.length >= 60;

        if (!isOverflowing && !isLongSentence) {
            viewport.classList.remove('is-marquee');
            viewport.style.removeProperty('--marquee-duration');
            removeClones();
            return;
        }

        if (!wasMarquee) {
            viewport.classList.add('is-marquee');
            viewportWidth = viewport.clientWidth || viewportWidth;
        }

        const activePadRight = parseFloat(getComputedStyle(textEl).paddingRight) || 56;
        const unitWidth = Math.max(1, pureTextWidth + activePadRight);
        const copiesPerHalf = (viewportWidth > 0 && unitWidth > 1)
            ? Math.max(1, Math.ceil(viewportWidth / unitWidth))
            : 1;
        const neededClones = (copiesPerHalf * 2) - 1;

        const existingClones = track.querySelectorAll('.ann-marquee-clone');
        if (existingClones.length === neededClones) {
            existingClones.forEach(clone => {
                if (clone.textContent !== cleanText) clone.textContent = cleanText;
            });
        } else {
            removeClones();
            for (let i = 0; i < neededClones; i++) {
                const clone = document.createElement('span');
                clone.className = 'store-announcement-text ann-marquee-clone';
                clone.setAttribute('aria-hidden', 'true');
                clone.textContent = cleanText;
                track.appendChild(clone);
            }
        }

        const halfWidth = unitWidth * copiesPerHalf;
        const nextDuration = Math.max(8, Math.min(60, Math.round(halfWidth / 70)));
        const prevDuration = parseInt(viewport.style.getPropertyValue('--marquee-duration') || '0', 10);
        if (!wasMarquee || Math.abs(nextDuration - prevDuration) >= 2) {
            viewport.style.setProperty('--marquee-duration', `${nextDuration}s`);
        }
    };

    syncMarquee();
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(syncMarquee);
    }

    let resizeTimer = null;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(syncMarquee, 120);
    });
}

// ========================================================
// 7. KALKULATOR MLBB (WIN RATE, MAGIC WHEEL, ZODIAC)
// ========================================================
function openCalculatorModal() {
    const overlay = document.getElementById('calculatorModalOverlay');
    if (!overlay) return;
    overlay.classList.add('active');
    calculateMagicWheel();
    calculateZodiac();
}

function closeCalculatorModal() {
    const overlay = document.getElementById('calculatorModalOverlay');
    if (overlay) overlay.classList.remove('active');
}

function switchCalcTab(tabName, btnEl) {
    document.querySelectorAll('.calc-tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.calc-tab-pane').forEach(pane => pane.classList.remove('active'));
    if (btnEl) btnEl.classList.add('active');
    const target = document.getElementById('calc-tab-' + tabName);
    if (target) target.classList.add('active');
}

function calculateWinRate() {
    const resEl = document.getElementById('calcWrResult');
    if (!resEl) return;
    const total = parseFloat(document.getElementById('calcTotalMatch')?.value || '');
    const current = parseFloat(document.getElementById('calcCurrentWr')?.value || '');
    const target = parseFloat(document.getElementById('calcTargetWr')?.value || '');

    if (isNaN(total) || isNaN(current) || isNaN(target) || total <= 0) {
        resEl.textContent = 'Masukkan jumlah match, win rate sekarang & target win rate anda.';
        return;
    }
    if (current < 0 || current > 100 || target <= 0 || target >= 100) {
        resEl.textContent = 'Sila masukkan peratus Win Rate antara 0% hingga 99.9%.';
        return;
    }
    if (target <= current) {
        resEl.innerHTML = 'Target Win Rate anda sudah tercapai (atau lebih rendah daripada Win Rate sekarang).';
        return;
    }

    const totalWinsNow = total * (current / 100);
    const neededWins = Math.ceil(((target * total) - (100 * totalWinsNow)) / (100 - target));
    resEl.innerHTML = `Anda memerlukan sekitar <strong>${neededWins} kemenangan berturut-turut</strong> (tanpa kalah) untuk mencapai Win Rate <strong>${target}%</strong>.`;
}

function calculateMagicWheel() {
    const resEl = document.getElementById('calcMagicResult');
    if (!resEl) return;
    let pts = parseInt(document.getElementById('calcMagicPoints')?.value || '0', 10);
    if (isNaN(pts) || pts < 0) pts = 0;
    if (pts > 199) pts = 199;

    const neededPts = 200 - pts;
    const fiveSpinSets = Math.floor(neededPts / 5);
    const remainder = neededPts % 5;
    const maxDiamonds = (fiveSpinSets * 270) + (remainder * 60);
    resEl.innerHTML = `Baki Magic Core diperlukan: <strong>${neededPts} poin</strong>.<br>Anggaran maksimum diperlukan: <strong>${maxDiamonds} Diamonds</strong>.`;
}

function calculateZodiac() {
    const resEl = document.getElementById('calcZodiacResult');
    if (!resEl) return;
    let pts = parseInt(document.getElementById('calcZodiacPoints')?.value || '0', 10);
    if (isNaN(pts) || pts < 0) pts = 0;
    if (pts > 99) pts = 99;

    const neededPts = 100 - pts;
    const maxDiamonds = neededPts < 90 ? (neededPts * 20) : (neededPts * 17);
    resEl.innerHTML = `Baki Star Power diperlukan: <strong>${neededPts} poin</strong>.<br>Anggaran maksimum diperlukan: <strong>~${maxDiamonds} Diamonds</strong>.`;
}
