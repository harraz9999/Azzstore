/**
 * AZZSTORE - TOPUP VIA LOGIN MOBILE LEGENDS (JAVASCRIPT LOGIC)
 * Pengendalian pemilihan produk, tab kategori, borang akaun,
 * pengesahan pesanan, AJAX pesanan ke pangkalan data, dan ulasan pelanggan.
 */

// --- PEMBOLEHUBAH GLOBAL & STATE HALAMAN ---
let selectedProductPrice = 0;
let selectedProductName = ""; 
let selectedPaymentName = "";
let currentCategoryName = "Topup Via Login Mobile Legends"; 
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout; 
let lastPlacedOrderData = null;

// Memuatkan senarai ulasan dari LocalStorage khusus untuk Topup Via Login
let userReviewsList = JSON.parse(localStorage.getItem('azzstore_vialogin_user_reviews')) || [];

// Pangkalan data carian produk lalai jika catalog_services tidak di-inject
const defaultProductDatabase = [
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

// Dapatkan rujukan elemen carian
const searchInput = document.getElementById('searchInput');
const searchDropdown = document.getElementById('searchDropdown');
const searchBtnIcon = document.getElementById('searchBtnIcon');
const quantityDisplay = document.getElementById('quantityDisplay');

// ========================================================
// 1. INISIALISASI HALAMAN BILA SELESAI DIMUAT NAIK
// ========================================================
window.addEventListener('DOMContentLoaded', () => {
    // Paparkan modal Syarat & Peraturan secara automatik
    openModal();
    window.scrollTo({ top: 0, left: 0, behavior: 'instant' }); 
    
    // Kemaskini paparan bar bawah & muat ulasan
    const stickyBar = document.getElementById('stickyBottomBar');
    if (stickyBar) stickyBar.classList.remove('show-bar');
    updateStickyBarValues();
    loadSavedReviews();
    initLiveSearch();
    initPaymentMarquee();
});

// ========================================================
// 2. SISTEM LIVE SEARCH BAR & DROPDOWN HASIL CARIAN
// ========================================================
function getActiveProductList() {
    if (window.AZZSTORE_PRODUCTS && Array.isArray(window.AZZSTORE_PRODUCTS) && window.AZZSTORE_PRODUCTS.length > 0) {
        return window.AZZSTORE_PRODUCTS;
    }
    return defaultProductDatabase;
}

function initLiveSearch() {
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

        const productList = getActiveProductList();
        const hasilTapis = productList.filter(produk => {
            const nama = (produk.nama || produk.title || '').toLowerCase();
            return nama.includes(keyword);
        });

        if (hasilTapis.length > 0) {
            let htmlKandungan = '';
            hasilTapis.forEach(item => {
                const nama = item.nama || item.title || 'Servis Azzstore';
                const img = item.img || item.image || item.image_url || 'https://arleta.site/interactivelink/4533/IMG_2752.jpeg';
                const url = item.url || item.target_url || '#';
                let subtext = item.subtext || "Jasa MLBB";
                if (nama.includes("Gift Starlight") || nama.includes("Diamond")) {
                    subtext = nama.includes("Diamond") ? "Malaysia" : "Via Berteman";
                }

                const isJokiRank = (nama === "Joki Rank Mobile Legends");
                const addZoomClass = isJokiRank ? "search-zoom-joki" : "";

                htmlKandungan += `
                    <a href="${escapeHtml(url)}" class="search-result-item" onclick="handleSearchClick('${escapeJs(nama)}', event)">
                        <div style="width: 42px; height: 42px; border-radius: 8px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                            <img src="${escapeHtml(img)}" class="${addZoomClass}" alt="${escapeHtml(nama)}">
                        </div>
                        <div class="search-result-info">
                            <h4>${escapeHtml(nama)}</h4>
                            <p>(${escapeHtml(subtext)})</p>
                        </div>
                    </a>
                `;
            });
            searchDropdown.innerHTML = htmlKandungan;
            searchDropdown.style.display = 'block';
        } else {
            searchDropdown.innerHTML = `
                <div style="padding: 16px 20px; font-size: 14px; color: var(--teks-placeholder); text-align: center; font-weight: bold;">
                    <i class="fa-solid fa-circle-xmark"></i> produk tidak dijumpai
                </div>`;
            searchDropdown.style.display = 'block';
        }
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.search-wrapper-block')) {
            searchDropdown.style.display = 'none';
        } else if (searchInput.value.trim().length > 0) {
            searchDropdown.style.display = 'block';
        }
    });
}

function handleSearchIconClick() {
    if (!searchInput) return;
    if (searchBtnIcon && searchBtnIcon.classList.contains('fa-xmark')) {
        searchInput.value = '';
        searchDropdown.style.display = 'none';
        searchDropdown.innerHTML = '';
        searchBtnIcon.className = "fa-solid fa-magnifying-glass";
        searchInput.focus();
    }
}

function handleSearchClick(productName, event) {
    if (productName.toLowerCase().includes("via login")) {
        event.preventDefault();
        if (searchDropdown) searchDropdown.style.display = "none";
        if (searchInput) searchInput.value = "";
        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass";
        const sectionOrder = document.getElementById('section-order');
        if (sectionOrder) sectionOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showNotification("Menonjolkan Kategori: Topup Via Login MLBB", true);
    }
}

// ========================================================
// 3. PENGENDALIAN TABS ORDER (FIRST TOPUP / TOPUP)
// ========================================================
function switchOrderTab(tabName, btnEl) {
    const tabBtns = document.querySelectorAll('.order-tab-btn');
    tabBtns.forEach(btn => btn.classList.remove('active-tab'));

    // Buang pilihan aktif dari kad apabila menukar tab
    const allCards = document.querySelectorAll('.product-item-card');
    allCards.forEach(card => {
        card.classList.remove('active-product');
        card.classList.remove('selected');
    });

    selectedProductPrice = 0;
    selectedProductName = "";
    updateStickyBarValues();

    document.querySelectorAll('#section-order .products-grid-layout').forEach(grid => {
        grid.classList.add('hidden');
    });

    const targetGrid = document.getElementById('tab-' + tabName);
    if (targetGrid) targetGrid.classList.remove('hidden');

    if (btnEl) {
        btnEl.classList.add('active-tab');
    } else {
        const matchedBtn = document.querySelector(`.order-tab-btn[data-tab-key="${tabName}"]`);
        if (matchedBtn) {
            matchedBtn.classList.add('active-tab');
        } else if (tabName === 'first-topup' && tabBtns[0]) {
            tabBtns[0].classList.add('active-tab');
        } else if (tabName === 'topup' && tabBtns[1]) {
            tabBtns[1].classList.add('active-tab');
        }
    }
}

// ========================================================
// 4. PEMILIHAN PAKEJ PRODUK & STICKY BOTTOM BAR
// ========================================================
function selectProductCard(element, price, name) {
    const isAlreadySelected = element.classList.contains('active-product') || element.classList.contains('selected');

    // Buang status aktif dari semua kad
    const allCards = document.querySelectorAll('.product-item-card');
    allCards.forEach(card => {
        card.classList.remove('active-product');
        card.classList.remove('selected');
    });

    if (isAlreadySelected) {
        // Toggle batal pilih
        selectedProductPrice = 0;
        selectedProductName = "";
    } else {
        element.classList.add('active-product');
        element.classList.add('selected');
        selectedProductPrice = parseFloat(price) || 0;
        selectedProductName = name;
    }

    updateStickyBarValues();
}

function updateStickyBarValues() {
    const barElement = document.getElementById('stickyBottomBar');
    const priceDisplay = document.getElementById('stickyPriceDisplay');
    const orderDisplay = document.getElementById('stickyOrderDisplay');
    const paymentDisplay = document.getElementById('stickyPaymentDisplay');

    const hasMaintenance = document.querySelector('.maintenance-container') !== null;

    if (hasMaintenance) {
        if (barElement) barElement.classList.add('show-bar');
        if (priceDisplay) priceDisplay.textContent = "RM 0.00";
        if (orderDisplay) orderDisplay.textContent = "Produk Dalam Gangguan";
        if (paymentDisplay) {
            paymentDisplay.textContent = selectedPaymentName ? "via " + selectedPaymentName : "Sila hubungi WhatsApp Admin";
        }
        return;
    }

    if (selectedProductName !== "") {
        let totalUnitPrice = selectedProductPrice * currentQuantity;
        if (priceDisplay) priceDisplay.textContent = "RM " + totalUnitPrice.toFixed(2);
        if (orderDisplay) orderDisplay.textContent = selectedProductName + " (x" + currentQuantity + ")";
        if (barElement) barElement.classList.add('show-bar');
    } else {
        if (priceDisplay) priceDisplay.textContent = "RM 0.00";
        if (orderDisplay) {
            orderDisplay.textContent = "Belum Pilih Order";
        }
        if (barElement) {
            barElement.classList.remove('show-bar');
        }
    }

    if (paymentDisplay) {
        paymentDisplay.textContent = selectedPaymentName !== "" ? "Kaedah: " + selectedPaymentName : "";
    }
}

// ========================================================
// 5. PENGURUSAN KUANTITI PEMBELIAN (+ / -)
// ========================================================
function increaseQuantity() { 
    currentQuantity++; 
    if (quantityDisplay) quantityDisplay.textContent = currentQuantity; 
    updateStickyBarValues();
}

function decreaseQuantity() { 
    if (currentQuantity > 1) { 
        currentQuantity--; 
        if (quantityDisplay) quantityDisplay.textContent = currentQuantity; 
        updateStickyBarValues();
    } 
}

// ========================================================
// 6. KAEDAH PEMBAYARAN ACCORDION
// ========================================================
function toggleDropdown(element) {
    const wrapper = element.parentElement;
    const isOpen = wrapper.classList.contains('open');
    const allWrappers = document.querySelectorAll('.payment-accordion-wrapper');
    allWrappers.forEach(w => w.classList.remove('open'));
    if (!isOpen) wrapper.classList.add('open');
}

function selectSubPayment(element) {
    if (element.classList.contains('active-choice')) {
        element.classList.remove('active-choice'); 
        selectedPaymentName = "";
    } else {
        const allSubCards = document.querySelectorAll('.sub-payment-card');
        allSubCards.forEach(card => card.classList.remove('active-choice'));
        element.classList.add('active-choice'); 
        const labelEl = element.querySelector('.sub-pay-text');
        selectedPaymentName = labelEl ? labelEl.textContent.trim() : "";
    }
    updateStickyBarValues();
}

// ========================================================
// 7. PENGESAHAN BORANG & POPUP MODAL CHECKOUT
// ========================================================
function validateAndCheckout() {
    // 0. Sekat jika pengguna belum log masuk dan automatik buka popup log masuk
    if (typeof requireLoginOrPrompt === 'function') {
        if (!requireLoginOrPrompt("Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!")) {
            return;
        }
    } else if (typeof isUserLoggedIn === 'function' && !isUserLoggedIn()) {
        if (typeof showNotification === 'function') {
            showNotification("Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!", false);
        }
        if (typeof openAuthModal === 'function') {
            openAuthModal();
        }
        return;
    }

    // 1. Sekat jika produk dalam gangguan
    const hasMaintenance = document.querySelector('.maintenance-container') !== null;
    if (hasMaintenance) {
        showNotification("⚠️ Produk ini sedang dalam gangguan teknikal. Sila hubungi Admin kami melalui WhatsApp.");
        return;
    }

    // 2. Semak data akaun
    const accUserEl = document.getElementById('accountUser');
    const accPassEl = document.getElementById('accountPassword');
    const loginViaEl = document.getElementById('loginChoice');
    const procTimeEl = document.getElementById('processTime');
    const waNumEl = document.getElementById('whatsappNumber');

    const accUser = accUserEl ? accUserEl.value.trim() : "";
    const accPass = accPassEl ? accPassEl.value.trim() : "";
    const loginVia = loginViaEl ? loginViaEl.value : "";
    const procTime = procTimeEl ? procTimeEl.value : "";
    const waNum = waNumEl ? waNumEl.value.trim() : "";

    if (accUser === "") {
        showNotification("⚠️ Sila masukkan Username / Email / Nombor WhatsApp akaun anda!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        if (accUserEl) accUserEl.focus();
        return;
    }

    if (accPass === "") {
        showNotification("⚠️ Sila masukkan Kata Laluan akaun anda!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        if (accPassEl) accPassEl.focus();
        return;
    }

    if (!loginVia) {
        showNotification("⚠️ Sila pilih kaedah Log Masuk (Login Via) akaun anda!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        if (loginViaEl) loginViaEl.focus();
        return;
    }

    if (!procTime) {
        showNotification("⚠️ Sila pilih Waktu Proses topup anda!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        if (procTimeEl) procTimeEl.focus();
        return;
    }

    // 3. Semak pemilihan pakej
    if (selectedProductName === "" || selectedProductPrice <= 0) {
        showNotification("⚠️ Sila pilih order Topup Via Login anda terlebih dahulu sebelum meneruskan!");
        document.getElementById('section-order').scrollIntoView({ behavior: 'smooth' });
        return;
    }

    // 4. Semak kaedah pembayaran
    if (selectedPaymentName === "") {
        showNotification("⚠️ Sila pilih kaedah pembayaran anda!");
        document.getElementById('section-pembayaran').scrollIntoView({ behavior: 'smooth' });
        return;
    }

    // 5. Semak nombor WhatsApp
    if (waNum === "") {
        showNotification("⚠️ Sila masukkan Nombor WhatsApp anda untuk menerima resit dan kemaskini!");
        document.getElementById('section-pembeli').scrollIntoView({ behavior: 'smooth' });
        if (waNumEl) waNumEl.focus();
        return;
    }

    // Masukkan data ke dalam Modal Pengesahan (Confirm Modal)
    const finalPrice = selectedProductPrice * currentQuantity;
    const orderFormatted = `${selectedProductName} (x${currentQuantity})`;
    const fullOrderData = `${accUser}|${accPass}|${loginVia}|${orderFormatted}|${procTime}`;

    document.getElementById('c-userid').textContent = accUser;
    document.getElementById('c-password').textContent = accPass; 
    document.getElementById('c-nickname').textContent = loginVia;
    document.getElementById('c-kategori-servis').textContent = currentCategoryName;
    document.getElementById('c-layanan').textContent = orderFormatted;
    document.getElementById('c-data').textContent = procTime;
    document.getElementById('c-format-data').textContent = fullOrderData;

    document.getElementById('c2-title').textContent = orderFormatted;
    document.getElementById('c2-price-top').textContent = finalPrice.toFixed(2);
    document.getElementById('c2-payment').textContent = selectedPaymentName;
    document.getElementById('c2-harga').textContent = "RM " + finalPrice.toFixed(2);
    document.getElementById('c2-kontak').textContent = waNum;
    document.getElementById('c2-total-mid').textContent = "RM " + finalPrice.toFixed(2);
    document.getElementById('c2-big-price').textContent = "RM " + finalPrice.toFixed(2);

    document.getElementById('confirmModal').classList.remove('hidden');
}

// ========================================================
// 8. PROSES PESANAN AKHIR KE PANGKALAN DATA (AJAX KE ORDER.PHP)
// ========================================================
function processFinalPayment() {
    if (typeof requireLoginOrPrompt === 'function') {
        if (!requireLoginOrPrompt("Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!")) {
            return;
        }
    }

    const accUser = document.getElementById('accountUser').value.trim();
    const accPass = document.getElementById('accountPassword').value.trim();
    const loginVia = document.getElementById('loginChoice').value;
    const procTime = document.getElementById('processTime').value;
    const waNum = document.getElementById('whatsappNumber').value.trim();
    const finalPrice = selectedProductPrice * currentQuantity;
    const orderFormatted = `${selectedProductName} (x${currentQuantity})`;
    const fullOrderData = `${accUser}|${accPass}|${loginVia}|${orderFormatted}|${procTime}`;

    const btnSubmit = document.querySelector('.btn-selesaikan-new');
    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Memproses Pesanan...`;
    }

    const payload = {
        category: 'Topup Via Login Mobile Legends',
        account_id: accUser,
        user_id: accUser,
        password: accPass,
        login_method: loginVia,
        process_time: procTime,
        waktu_proses: procTime,
        service: selectedProductName,
        order_name: selectedProductName,
        price: finalPrice,
        quantity: currentQuantity,
        payment_method: selectedPaymentName,
        whatsapp: waNum,
        order_data: fullOrderData
    };

    fetch('order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = `<i class="fa-solid fa-money-bill-wave"></i> Selesaikan Pembayaran`;
        }

        if (data.status === 'success') {
            if (data.redirect_url) {
                window.__azzRedirectingToGateway = true;
                closeConfirmModal();
                showNotification("Mengalihkan ke gerbang pembayaran HitPay...", true);
                window.location.href = data.redirect_url;
                return;
            }
            closeConfirmModal();
            lastPlacedOrderData = {
                orderId: data.order_id,
                service: orderFormatted,
                priceFormatted: "RM " + finalPrice.toFixed(2),
                fullData: fullOrderData,
                whatsapp: waNum,
                invoiceUrl: data.redirect_url || `invoice.php?order_id=${data.order_id}`
            };

            showOrderSuccessModal(lastPlacedOrderData);
            showNotification("Pesanan Topup Via Login berjaya!", true);
        } else {
            if (data.require_login && typeof openAuthModal === 'function') {
                openAuthModal();
            }
            showNotification("❌ Ralat: " + (data.message || "Gagal memproses pesanan. Sila cuba lagi."));
        }
    })
    .catch(err => {
        if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = `<i class="fa-solid fa-money-bill-wave"></i> Selesaikan Pembayaran`;
        }
        console.error('Order Submit Error:', err);
        showNotification("❌ Ralat pelayan semasa menghantar pesanan. Sila pastikan sambungan internet anda stabil.");
    });
}

function showOrderSuccessModal(info) {
    const succOrderId = document.getElementById('succOrderId');
    const succService = document.getElementById('succService');
    const succPrice = document.getElementById('succPrice');
    const succDataBox = document.getElementById('succDataBox');
    const succBtnWaAdmin = document.getElementById('succBtnWaAdmin');
    const succBtnCek = document.getElementById('succBtnCek');

    if (succOrderId) succOrderId.textContent = info.orderId;
    if (succService) succService.textContent = info.service;
    if (succPrice) succPrice.textContent = info.priceFormatted;
    if (succDataBox) succDataBox.textContent = info.fullData;

    if (succBtnCek) {
        succBtnCek.href = info.invoiceUrl;
    }

    if (succBtnWaAdmin) {
        const adminMsg = `Halo Admin AZZSTORE,\nSaya ingin mengesahkan pesanan Topup Via Login Mobile Legends:\n\n` +
            `*No. Pesanan:* ${info.orderId}\n` +
            `*Item:* ${info.service}\n` +
            `*Harga:* ${info.priceFormatted}\n` +
            `*Kaedah Bayar:* ${selectedPaymentName}\n` +
            `*WhatsApp:* ${info.whatsapp}\n` +
            `*Format Data:* \n${info.fullData}\n\n` +
            `Mohon bantu untuk semak dan proses ya. Terima kasih!`;
        succBtnWaAdmin.href = `https://wa.me/601156455981?text=${encodeURIComponent(adminMsg)}`;
    }

    const modal = document.getElementById('orderSuccessModal');
    if (modal) modal.classList.remove('hidden');
}

function closeOrderSuccessModal() {
    const modal = document.getElementById('orderSuccessModal');
    if (modal) modal.classList.add('hidden');
}

function copyOrderDataToClipboard() {
    if (!lastPlacedOrderData) return;
    const textToCopy = `PESANAN AZZSTORE - TOPUP VIA LOGIN\nNo. Pesanan: ${lastPlacedOrderData.orderId}\nItem: ${lastPlacedOrderData.service}\nJumlah: ${lastPlacedOrderData.priceFormatted}\nData: ${lastPlacedOrderData.fullData}`;
    navigator.clipboard.writeText(textToCopy).then(() => {
        showNotification("Data pesanan berjaya disalin ke papan keratan (clipboard)!", true);
    }).catch(() => {
        showNotification("Gagal menyalin secara automatik. Sila salin secara manual.");
    });
}

// ========================================================
// 9. SISTEM PENILAIAN & ULASAN PELANGGAN (LOCALSTORAGE)
// ========================================================
function setReviewRating(rating) {
    selectedReviewRating = rating;
    const stars = document.querySelectorAll('#starPicker i');
    stars.forEach((star, idx) => {
        if (idx < rating) {
            star.classList.add('active');
        } else {
            star.classList.remove('active');
        }
    });
}

function loadSavedReviews() {
    const container = document.getElementById('reviewsContainer');
    if (!container) return;

    if (userReviewsList.length === 0) {
        container.innerHTML = `
            <div class="empty-review-box" id="emptyReviewMsg">
                <i class="fa-solid fa-comments"></i>
                <div>Belum ada ulasan lagi. Jadilah yang pertama memberikan ulasan!</div>
            </div>`;
        return;
    }

    const totalCount = userReviewsList.length;
    const sumRating = userReviewsList.reduce((acc, item) => acc + (item.rating || 5), 0);
    const avgRating = (sumRating / totalCount).toFixed(1);

    const avgRatingEl = document.getElementById('avgRatingScore');
    const reviewCountEl = document.getElementById('reviewCountNum');
    if (avgRatingEl) avgRatingEl.textContent = avgRating;
    if (reviewCountEl) reviewCountEl.textContent = totalCount;

    for (let i = 1; i <= 5; i++) {
        const countStarI = userReviewsList.filter(item => item.rating === i).length;
        const percentage = Math.round((countStarI / totalCount) * 100);
        const barEl = document.getElementById(`bar-${i}`);
        const pctEl = document.getElementById(`pct-${i}`);
        if (barEl) barEl.style.width = percentage + '%';
        if (pctEl) pctEl.textContent = percentage + '%';
    }

    container.innerHTML = ''; 

    userReviewsList.forEach(item => {
        let starsHtml = '';
        for (let i = 1; i <= 5; i++) {
            if (i <= item.rating) {
                starsHtml += `<i class="fa-solid fa-star"></i>`;
            } else {
                starsHtml += `<i class="fa-regular fa-star" style="color:var(--teks-placeholder);"></i>`;
            }
        }

        const initialLetter = (item.name || 'P').charAt(0).toUpperCase();

        const card = document.createElement('div');
        card.className = 'review-card-item';
        card.innerHTML = `
            <div class="review-user-header">
                <div class="review-avatar">${escapeHtml(initialLetter)}</div>
                <div class="review-user-meta">
                    <h4>${escapeHtml(item.name)} <i class="fa-solid fa-circle-check verified-badge" title="Pembeli Disahkan"></i></h4>
                    <p class="review-time">${escapeHtml(item.time || 'Disahkan')}</p>
                </div>
            </div>
            <div class="review-stars">
                ${starsHtml}
            </div>
            <p class="review-text-body">${escapeHtml(item.comment)}</p>
            <div class="review-service-tag">${escapeHtml(item.serviceTag || 'Via Login MLBB')}</div>
        `;
        container.appendChild(card);
    });
}

function handleReviewSubmit(e) {
    e.preventDefault();
    const nameInput = document.getElementById('reviewName');
    const textInput = document.getElementById('reviewText');

    const name = nameInput ? nameInput.value.trim() : "";
    const comment = textInput ? textInput.value.trim() : "";

    if (!name || !comment) {
        showNotification("⚠️ Sila isi nama dan ulasan anda!");
        return;
    }

    const currentTag = selectedProductName !== "" ? selectedProductName : "Topup Via Login MLBB";

    const newReview = {
        name: name,
        comment: comment,
        rating: selectedReviewRating,
        serviceTag: currentTag,
        time: "Baru sahaja"
    };

    userReviewsList.unshift(newReview);
    localStorage.setItem('azzstore_vialogin_user_reviews', JSON.stringify(userReviewsList));

    loadSavedReviews();

    document.getElementById('reviewForm').reset();
    setReviewRating(5);
    showNotification("Terima kasih! Ulasan anda telah berjaya disimpan.", true);
}

// ========================================================
// 10. FUNGSI UTILITI LAIN (THEME, MODALS, NOTIFIKASI)
// ========================================================
function togglePassword() {
    const passwordInput = document.getElementById('accountPassword');
    const toggleIcon = document.getElementById('passwordToggle');
    if (!passwordInput || !toggleIcon) return;
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
    } else {
        passwordInput.type = 'password';
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
    }
}

function toggleTheme() {
    const body = document.body;
    const themeText = document.getElementById('themeText');
    body.classList.toggle('light-mode');
    const isLight = body.classList.contains('light-mode');
    if (themeText) themeText.textContent = isLight ? "Dark Mode" : "Light Mode";
    localStorage.setItem('azzstore_theme', isLight ? 'light' : 'dark');
}

// Semak tema tersimpan
(function checkInitialTheme() {
    const savedTheme = localStorage.getItem('azzstore_theme');
    if (savedTheme === 'light') {
        document.body.classList.add('light-mode');
        const themeText = document.getElementById('themeText');
        if (themeText) themeText.textContent = "Dark Mode";
    }
})();

function showNotification(message, isSuccess = false) {
    const box = document.getElementById('notificationBox');
    if (!box) return;
    box.textContent = message;
    box.style.display = 'block';
    box.style.background = isSuccess 
        ? 'linear-gradient(135deg, #059669, #047857)' 
        : 'linear-gradient(135deg, #dc2626, #991b1b)';
    box.style.boxShadow = isSuccess 
        ? '0 10px 25px rgba(5, 150, 105, 0.4)' 
        : '0 10px 25px rgba(220, 38, 38, 0.4)';

    clearTimeout(notifTimeout);
    notifTimeout = setTimeout(() => { box.style.display = 'none'; }, 2600);
}

function openModal() {
    const m = document.getElementById('popupModal');
    if (m) m.classList.remove('hidden');
}

function closeModal() {
    const m = document.getElementById('popupModal');
    if (m) m.classList.add('hidden');
}

function closeConfirmModal() {
    const m = document.getElementById('confirmModal');
    if (m) m.classList.add('hidden');
}

function openSidebar() {
    const overlay = document.getElementById('sidebarOverlay');
    const menu = document.getElementById('sidebarMenu');
    if (overlay) overlay.style.display = 'block';
    if (menu) menu.classList.add('active');
}

function closeSidebar() {
    const overlay = document.getElementById('sidebarOverlay');
    const menu = document.getElementById('sidebarMenu');
    if (overlay) overlay.style.display = 'none';
    if (menu) menu.classList.remove('active');
}

// ANIMASI MARQUEE FOOTER
function initPaymentMarquee() {
    let positionX = 0;
    const grid = document.getElementById('paymentGrid');
    const wrapper = document.getElementById('paymentWrapper');
    
    if (grid && wrapper) {
        const originalContent = grid.innerHTML;
        grid.innerHTML = originalContent + originalContent; 

        let speed = 0.8; 
        let isPaused = false;

        wrapper.addEventListener('mouseenter', () => isPaused = true);
        wrapper.addEventListener('mouseleave', () => isPaused = false);
        wrapper.addEventListener('touchstart', () => isPaused = true);
        wrapper.addEventListener('touchend', () => isPaused = false);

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
}

// Helpers untuk keselamatan XSS
function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function escapeJs(str) {
    if (!str) return '';
    return String(str).replace(/'/g, "\\'").replace(/"/g, '\\"');
}
