/**
 * AZZSTORE - DIAMOND MOBILE LEGENDS VIA ID SERVER (JAVASCRIPT LOGIC)
 * Pengendalian pemilihan produk, tab kategori, borang akaun (User ID & Server ID),
 * pengesahan pesanan, AJAX pesanan ke pangkalan data, dan ulasan pelanggan.
 */

// --- PEMBOLEHUBAH GLOBAL & STATE HALAMAN ---
let selectedProductPrice = 0;
let selectedProductName = ""; 
let selectedPaymentName = "";
let currentCategoryName = "Diamond Mobile Legends Via ID Server"; 
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout; 
let lastPlacedOrderData = null;

// Memuatkan senarai ulasan dari LocalStorage khusus untuk Diamond Mobile Legends Via ID Server
let userReviewsList = JSON.parse(localStorage.getItem('azzstore_diamond_idserver_user_reviews')) || [];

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
    { nama: "Diamond Mobile Legends Malaysia (Via Id & Server)", img: "https://arleta.site/interactivelink/4533/IMG_2845.jpeg", url: "diamond-mobile-legends-via-id-server.php" }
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
    // Paparkan modal Syarat & Panduan secara automatik
    openModal();
    window.scrollTo({ top: 0, left: 0, behavior: 'instant' }); 
    
    // Kemaskini paparan bar bawah & muat ulasan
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
                const img = item.img || item.image || item.image_url || 'https://arleta.site/interactivelink/4533/IMG_2845.jpeg';
                const url = item.url || item.target_url || '#';
                let subtext = item.subtext || "Jasa MLBB";
                if (nama.includes("Gift Starlight") || nama.includes("Diamond")) {
                    subtext = nama.includes("Diamond") ? "Via Id Server" : "Via Berteman";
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
    if (productName.toLowerCase().includes("via id") || productName.toLowerCase().includes("diamond mobile legends")) {
        event.preventDefault();
        if (searchDropdown) searchDropdown.style.display = 'none';
        if (searchInput) searchInput.value = '';
        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass";
        const sectionOrder = document.getElementById('section-order');
        if (sectionOrder) {
            sectionOrder.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

// ========================================================
// 3. PENGENDALIAN MODAL & SIDEBAR
// ========================================================
function openModal() { 
    const modal = document.getElementById('popupModal');
    if (modal) {
        modal.classList.remove('hidden'); 
        document.body.style.overflow = 'hidden'; 
    }
}

function closeModal() { 
    const modal = document.getElementById('popupModal');
    if (modal) {
        modal.classList.add('hidden'); 
        document.body.style.overflow = 'auto'; 
    }
}

function openSidebar() { 
    const sidebar = document.getElementById('sidebarMenu');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.add('active'); 
    if (overlay) overlay.classList.add('active'); 
    document.body.style.overflow = 'hidden'; 
}

function closeSidebar() { 
    const sidebar = document.getElementById('sidebarMenu');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.remove('active'); 
    if (overlay) overlay.classList.remove('active'); 
    document.body.style.overflow = 'auto'; 
}

function openConfirmModal() { 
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
    const modal = document.getElementById('confirmModal');
    if (modal) {
        modal.classList.remove('hidden'); 
        document.body.style.overflow = 'hidden'; 
    }
}

function closeConfirmModal() { 
    const modal = document.getElementById('confirmModal');
    if (modal) {
        modal.classList.add('hidden'); 
        document.body.style.overflow = 'auto'; 
    }
}

function closeOrderSuccessModal() {
    const modal = document.getElementById('orderSuccessModal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
    }
}

// ========================================================
// 4. PEMILIHAN KAD PRODUK & TAB ORDER
// ========================================================
function switchOrderTab(tabKey, btnEl) {
    const tabBtns = document.querySelectorAll('.order-tab-btn');
    tabBtns.forEach(btn => btn.classList.remove('active-tab'));

    document.querySelectorAll('#section-order .products-grid-layout').forEach(grid => {
        grid.classList.add('hidden');
    });

    const targetGrid = document.getElementById('tab-' + tabKey);
    if (targetGrid) targetGrid.classList.remove('hidden');

    if (btnEl) {
        btnEl.classList.add('active-tab');
    } else {
        const matchedBtn = document.querySelector(`.order-tab-btn[data-tab-key="${tabKey}"]`);
        if (matchedBtn) {
            matchedBtn.classList.add('active-tab');
        } else if (tabKey === 'diamond' && tabBtns[0]) {
            tabBtns[0].classList.add('active-tab');
        } else if (tabKey === 'pass' && tabBtns[1]) {
            tabBtns[1].classList.add('active-tab');
        }
    }
}

function selectProductCard(element, price, name) {
    const isAlreadySelected = element.classList.contains('active-product');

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

    if (selectedProductName !== "") {
        let totalUnitPrice = selectedProductPrice * currentQuantity;
        if (priceDisplay) priceDisplay.textContent = "RM " + totalUnitPrice.toFixed(2);
        if (orderDisplay) orderDisplay.textContent = selectedProductName + " (x" + currentQuantity + ")";
        if (barElement) barElement.classList.add('show-bar');
    } else {
        if (priceDisplay) priceDisplay.textContent = "RM 0.00";
        if (orderDisplay) {
            orderDisplay.textContent = hasMaintenance ? "Produk Dalam Gangguan" : "Belum Pilih Order";
        }
        if (barElement) {
            barElement.classList.add('show-bar');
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

    // 2. Semak data akaun (User ID & Server ID)
    const userIdEl = document.getElementById('userId');
    const serverIdEl = document.getElementById('serverId');
    const waNumEl = document.getElementById('whatsappNumber');

    const userId = userIdEl ? userIdEl.value.trim() : "";
    const serverId = serverIdEl ? serverIdEl.value.trim() : "";
    const waNum = waNumEl ? waNumEl.value.trim() : "";

    if (userId === "") {
        showNotification("⚠️ Sila masukkan User ID akaun game anda!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        if (userIdEl) userIdEl.focus();
        return;
    }

    if (serverId === "") {
        showNotification("⚠️ Sila masukkan Server / Zone ID (cth: 2145) akaun game anda!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        if (serverIdEl) serverIdEl.focus();
        return;
    }

    // 3. Semak pilihan pakej
    if (selectedProductName === "" || selectedProductPrice <= 0) {
        showNotification("⚠️ Sila pilih pakej pesanan Diamond yang anda inginkan!");
        document.getElementById('section-order').scrollIntoView({ behavior: 'smooth' });
        return;
    }

    // 4. Semak kaedah pembayaran
    if (selectedPaymentName === "") {
        showNotification("⚠️ Sila pilih kaedah pembayaran!");
        document.getElementById('section-pembayaran').scrollIntoView({ behavior: 'smooth' });
        return;
    }

    // 5. Semak nombor WhatsApp
    if (waNum === "") {
        showNotification("⚠️ Sila masukkan Nombor WhatsApp anda!");
        document.getElementById('section-pembeli').scrollIntoView({ behavior: 'smooth' });
        if (waNumEl) waNumEl.focus();
        return;
    }

    const totalCalculated = selectedProductPrice * currentQuantity;

    // Paparkan data ke dalam modal pengesahan
    setTextSafe('c-userid', userId);
    setTextSafe('c-server', serverId);
    setTextSafe('c-kategori-servis', currentCategoryName);
    setTextSafe('c-layanan', selectedProductName + " (x" + currentQuantity + ")");
    setTextSafe('c-format-data', `${userId} (${serverId}) | ${selectedProductName} x${currentQuantity}`);

    setTextSafe('c2-title', selectedProductName + " (x" + currentQuantity + ")");
    setTextSafe('c2-subtitle-cat', currentCategoryName);
    setTextSafe('c2-price-top', totalCalculated.toFixed(2));
    setTextSafe('c2-payment', selectedPaymentName);
    setTextSafe('c2-harga', "RM " + totalCalculated.toFixed(2));
    setTextSafe('c2-kontak', waNum);
    setTextSafe('c2-total-mid', "RM " + totalCalculated.toFixed(2));
    setTextSafe('c2-big-price', "RM " + totalCalculated.toFixed(2));

    const logoText = document.getElementById('c2-pay-logo-text');
    if (logoText) {
        logoText.innerHTML = `<i class="fa-solid fa-wallet"></i> Pembayaran: ${escapeHtml(selectedPaymentName)}`;
    }

    openConfirmModal();
}

function setTextSafe(elementId, textValue) {
    const el = document.getElementById(elementId);
    if (el) el.textContent = textValue;
}

// ========================================================
// 8. PEMPROSESAN AKHIR PESANAN (AJAX POST KE ORDER.PHP)
// ========================================================
function processFinalPayment() {
    const btn = document.querySelector('.btn-selesaikan-new');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Memproses Pesanan...`;
    }

    const userId = (document.getElementById('userId')?.value || '').trim();
    const serverId = (document.getElementById('serverId')?.value || '').trim();
    const waNum = (document.getElementById('whatsappNumber')?.value || '').trim();
    const totalAmount = selectedProductPrice * currentQuantity;

    const payload = {
        category: "Diamond Mobile Legends Via ID Server",
        user_id: userId,
        server_id: serverId,
        service: selectedProductName,
        order_name: selectedProductName,
        price: totalAmount,
        quantity: currentQuantity,
        payment_method: selectedPaymentName,
        whatsapp: waNum,
        data_format: `${userId}|${serverId}|${selectedProductName} x${currentQuantity}`
    };

    fetch('order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(data => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = `<i class="fa-solid fa-money-bill-wave"></i> Selesaikan Pembayaran`;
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
                order_id: data.order_id,
                service: selectedProductName + " (x" + currentQuantity + ")",
                price: totalAmount.toFixed(2),
                user_id: userId,
                server_id: serverId,
                payment: selectedPaymentName,
                whatsapp: waNum,
                data_box: `${userId} (${serverId}) | ${selectedProductName} x${currentQuantity}`
            };

            showOrderSuccessModal(lastPlacedOrderData);
            showNotification("Pesanan Diamond Mobile Legends berjaya!", true);
        } else {
            if (data.require_login && typeof openAuthModal === 'function') {
                openAuthModal();
            }
            showNotification("❌ " + (data.message || "Ralat semasa membuat pesanan. Sila cuba lagi."));
        }
    })
    .catch(err => {
        console.error("Fetch Error:", err);
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = `<i class="fa-solid fa-money-bill-wave"></i> Selesaikan Pembayaran`;
        }
        showNotification("❌ Ralat sambungan internet. Sila semak sambungan anda.");
    });
}

function showOrderSuccessModal(order) {
    setTextSafe('succOrderId', order.order_id);
    setTextSafe('succService', order.service);
    setTextSafe('succPrice', 'RM ' + order.price);
    setTextSafe('succDataBox', order.data_box);

    const btnWa = document.getElementById('succBtnWaAdmin');
    if (btnWa) {
        const textMsg = encodeURIComponent(
            `*PESANAN BARU AZZSTORE*\n` +
            `---------------------------\n` +
            `No. Pesanan: ${order.order_id}\n` +
            `Servis: Diamond Mobile Legends Via ID Server\n` +
            `Item: ${order.service}\n` +
            `User ID: ${order.user_id}\n` +
            `Server: ${order.server_id}\n` +
            `Total Bayar: RM ${order.price}\n` +
            `Kaedah Bayar: ${order.payment}\n` +
            `No. WhatsApp: ${order.whatsapp}\n` +
            `---------------------------\n` +
            `Mohon diproses segera. Terima kasih!`
        );
        btnWa.href = `https://wa.me/601156455981?text=${textMsg}`;
    }

    const successModal = document.getElementById('orderSuccessModal');
    if (successModal) {
        successModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
}

function copyOrderDataToClipboard() {
    if (!lastPlacedOrderData) return;
    const textToCopy = 
        `No. Pesanan: ${lastPlacedOrderData.order_id}\n` +
        `Servis: Diamond Mobile Legends Via ID Server\n` +
        `Item: ${lastPlacedOrderData.service}\n` +
        `User ID: ${lastPlacedOrderData.user_id}\n` +
        `Server: ${lastPlacedOrderData.server_id}\n` +
        `Jumlah: RM ${lastPlacedOrderData.price}\n` +
        `Pembayaran: ${lastPlacedOrderData.payment}`;
    
    navigator.clipboard.writeText(textToCopy).then(() => {
        showNotification("✅ Maklumat pesanan berjaya disalin!");
    }).catch(() => {
        showNotification("⚠️ Gagal menyalin maklumat secara automatik.");
    });
}

// ========================================================
// 9. SISTEM PENILAIAN & ULASAN PELANGGAN (REVIEWS)
// ========================================================
function setReviewRating(rating) {
    selectedReviewRating = rating;
    const stars = document.querySelectorAll('#starPicker i');
    stars.forEach((star, index) => {
        if (index < rating) {
            star.classList.add('active');
        } else {
            star.classList.remove('active');
        }
    });
}

function handleReviewSubmit(e) {
    e.preventDefault();
    const nameEl = document.getElementById('reviewName');
    const textEl = document.getElementById('reviewText');
    const name = nameEl ? nameEl.value.trim() : "";
    const text = textEl ? textEl.value.trim() : "";

    if (name === "" || text === "") {
        showNotification("⚠️ Sila lengkapkan nama dan teks ulasan anda.");
        return;
    }

    const newReview = {
        name: name,
        rating: selectedReviewRating,
        text: text,
        date: new Date().toLocaleDateString('ms-MY', { day: 'numeric', month: 'short', year: 'numeric' })
    };

    userReviewsList.unshift(newReview);
    localStorage.setItem('azzstore_diamond_idserver_user_reviews', JSON.stringify(userReviewsList));

    if (textEl) textEl.value = "";
    showNotification("✅ Terima kasih! Ulasan anda telah berjaya dihantar.");
    loadSavedReviews();
}

function loadSavedReviews() {
    const container = document.getElementById('reviewsContainer');
    const avgScoreEl = document.getElementById('avgRatingScore');
    const countNumEl = document.getElementById('reviewCountNum');
    if (!container) return;

    if (userReviewsList.length === 0) {
        container.innerHTML = `
            <div class="empty-review-box" id="emptyReviewMsg">
                <i class="fa-solid fa-comments"></i>
                <div>Belum ada ulasan lagi. Jadilah yang pertama memberikan ulasan!</div>
            </div>
        `;
        if (avgScoreEl) avgScoreEl.textContent = "0.0";
        if (countNumEl) countNumEl.textContent = "0";
        return;
    }

    let totalRating = 0;
    let counts = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };
    let cardsHtml = '';

    userReviewsList.forEach(rev => {
        totalRating += rev.rating;
        if (counts[rev.rating] !== undefined) counts[rev.rating]++;

        let starsHtml = '';
        for (let i = 1; i <= 5; i++) {
            starsHtml += i <= rev.rating 
                ? '<i class="fa-solid fa-star" style="color:#f59e0b;"></i>' 
                : '<i class="fa-regular fa-star" style="color:var(--teks-placeholder);"></i>';
        }

        cardsHtml += `
            <div class="review-item-card">
                <div class="review-card-header">
                    <div class="review-card-author">
                        <div class="review-author-avatar"><i class="fa-solid fa-user"></i></div>
                        <div>
                            <div class="review-author-name">${escapeHtml(rev.name)}</div>
                            <div class="review-date-badge">${escapeHtml(rev.date)}</div>
                        </div>
                    </div>
                    <div class="review-stars-row">${starsHtml}</div>
                </div>
                <div class="review-card-body">${escapeHtml(rev.text)}</div>
            </div>
        `;
    });

    container.innerHTML = cardsHtml;

    const avg = (totalRating / userReviewsList.length).toFixed(1);
    if (avgScoreEl) avgScoreEl.textContent = avg;
    if (countNumEl) countNumEl.textContent = userReviewsList.length;

    // Kemaskini peratus bar rating
    for (let i = 1; i <= 5; i++) {
        const pct = Math.round((counts[i] / userReviewsList.length) * 100);
        const barEl = document.getElementById('bar-' + i);
        const pctEl = document.getElementById('pct-' + i);
        if (barEl) barEl.style.width = pct + '%';
        if (pctEl) pctEl.textContent = pct + '%';
    }
}

// ========================================================
// 10. NOTIFIKASI TOAST & UTILITI
// ========================================================
function showNotification(message, isSuccess = false) {
    const box = document.getElementById('notificationBox');
    if (!box) {
        alert(message);
        return;
    }
    box.textContent = message;
    
    if (isSuccess) {
        box.classList.add('success');
    } else {
        box.classList.remove('success');
    }

    box.style.display = 'block';

    clearTimeout(notifTimeout);
    notifTimeout = setTimeout(() => { 
        box.style.display = 'none'; 
    }, 2500);
}

/* ========================================================
   ANIMASI CAROUSEL / MARQUEE PEMBAYARAN FOOTER (MENGIKUT CONTOH JOKI-RANK)
   ======================================================== */
function initPaymentMarquee() {
    const wrapper = document.getElementById('paymentWrapper');
    const grid = document.getElementById('paymentGrid');
    if (!wrapper || !grid) return;

    // Klonkan elemen untuk efek gelung tanpa henti
    grid.innerHTML += grid.innerHTML;

    let pos = 0;
    const speed = 0.6;
    let isPaused = false;

    wrapper.addEventListener('mouseenter', () => isPaused = true);
    wrapper.addEventListener('mouseleave', () => isPaused = false);
    wrapper.addEventListener('touchstart', () => isPaused = true, { passive: true });
    wrapper.addEventListener('touchend', () => isPaused = false);

    function animasiLuncur() {
        if (!isPaused) {
            pos -= speed;
            if (pos <= -grid.scrollWidth / 2) {
                pos = 0;
            }
            grid.style.transform = `translateX(${pos}px)`;
        }
        requestAnimationFrame(animasiLuncur);
    }

    animasiLuncur();
}

function toggleTheme() {
    document.body.classList.toggle('light-mode');
    const isLight = document.body.classList.contains('light-mode');
    localStorage.setItem('azzstore_theme', isLight ? 'light' : 'dark');
    const themeText = document.getElementById('themeText');
    if (themeText) {
        themeText.textContent = isLight ? "Dark Mode" : "Light Mode";
    }
}

// Semak tema tersimpan
(function() {
    const savedTheme = localStorage.getItem('azzstore_theme');
    if (savedTheme === 'light') {
        document.body.classList.add('light-mode');
        const themeText = document.getElementById('themeText');
        if (themeText) themeText.textContent = "Dark Mode";
    }
})();

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function escapeJs(str) {
    if (!str) return '';
    return String(str).replace(/'/g, "\\'").replace(/"/g, '\\"');
}
