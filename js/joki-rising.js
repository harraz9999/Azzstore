/**
 * AZZSTORE - JOKI RISING MOBILE LEGENDS (JAVASCRIPT LOGIC)
 * Pengurusan Pakej Dinamik, Live Search, Integrasi order.php, Modal & Ulasan
 */

let selectedProductPrice = 0;
let selectedProductName = "";
let selectedProductTitle = "";
let selectedPaymentName = "";
let currentCategoryName = "Joki Rising Mobile Legends";
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout;
let currentCreatedOrderData = null;

// Senarai ulasan pelanggan daripada localStorage
let userReviewsList = JSON.parse(localStorage.getItem('azzstore_jokirising_user_reviews')) || [];

// Sandaran Pangkalan Data Live Search jika window.AZZSTORE_PRODUCTS tiada
const defaultProductDatabase = [
    { nama: "Joki Rank Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2690.jpeg", url: "joki-rank.php" },
    { nama: "Gift Item Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2754.jpeg", url: "gift-item.php" },
    { nama: "Gift Skin Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2761.jpeg", url: "gift-skin.php" },
    { nama: "Gift Starlight Card Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2751.jpeg", url: "starlight.php" },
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
    { nama: "Diamond Mobile Legends Malaysia", img: "https://arleta.site/interactivelink/4533/IMG_2845.jpeg", url: "#" }
];

/* ========================================================
   1. INISIALISASI HALAMAN PADA WINDOW ONLOAD
   ======================================================== */
window.addEventListener('DOMContentLoaded', () => {
    // Buka Notis Syarat & Peraturan automatik jika modal ada
    openModal();
    window.scrollTo(0, 0);

    selectedProductName = "";
    selectedProductTitle = "";
    selectedProductPrice = 0;
    const stickyBar = document.getElementById('stickyBottomBar');
    if (stickyBar) stickyBar.classList.remove('show-bar');
    updateStickyDisplay();

    // Inisialisasi Tema (Dark/Light Mode)
    initThemeState();

    // Muat ulasan tersimpan
    loadSavedReviews();

    // Inisialisasi Live Search & Marquee
    initLiveSearch();
    initPaymentMarquee();
});

/* ========================================================
   2. PENGURUSAN TEMA (DARK / LIGHT MODE)
   ======================================================== */
function initThemeState() {
    const savedTheme = localStorage.getItem('azzstore_theme');
    const body = document.body;
    const themeText = document.getElementById('themeText');

    if (savedTheme === 'light') {
        body.classList.add('light-mode');
        if (themeText) themeText.textContent = "Dark Mode";
    } else {
        body.classList.remove('light-mode');
        if (themeText) themeText.textContent = "Light Mode";
    }
}

function toggleTheme() {
    const body = document.body;
    const themeText = document.getElementById('themeText');
    body.classList.toggle('light-mode');

    const isLight = body.classList.contains('light-mode');
    localStorage.setItem('azzstore_theme', isLight ? 'light' : 'dark');
    if (themeText) themeText.textContent = isLight ? "Dark Mode" : "Light Mode";
}

/* ========================================================
   3. MODAL SYARAT & PERATURAN & SIDEBAR
   ======================================================== */
function openModal() {
    const modal = document.getElementById('popupModal');
    if (modal) {
        modal.classList.remove('hidden');
        window.scrollTo(0, 0);
    }
}

function closeModal() {
    const modal = document.getElementById('popupModal');
    if (modal) modal.classList.add('hidden');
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

/* ========================================================
   4. TOGGLE LIHAT PASSWORD AKAUN GAME
   ======================================================== */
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

/* ========================================================
   5. PEMILIHAN PAKEJ JOKI RISING & STICKY DISPLAY
   ======================================================== */
function selectPackage(element, title, price) {
    if (!element) return;
    const isAlreadySelected = element.classList.contains('selected') || element.classList.contains('active-package');

    if (isAlreadySelected) {
        element.classList.remove('selected', 'active-package', 'active-choice');
        selectedProductName = "";
        selectedProductTitle = "";
        selectedProductPrice = 0;
    } else {
        document.querySelectorAll('.order-selection-card').forEach(c => {
            c.classList.remove('selected', 'active-package', 'active-choice');
        });
        element.classList.add('selected', 'active-package', 'active-choice');

        selectedProductName = title;
        selectedProductTitle = title;
        selectedProductPrice = parseFloat(price) || 0;
    }

    updateStickyDisplay();
}

function updateStickyDisplay() {
    const barElement = document.getElementById('stickyBottomBar');
    const priceDisplay = document.getElementById('stickyPriceDisplay');
    const orderDisplay = document.getElementById('stickyOrderDisplay');
    const paymentDisplay = document.getElementById('stickyPaymentDisplay');

    const isMaintenance = document.querySelector('.maintenance-container') !== null;

    if (isMaintenance) {
        if (barElement) barElement.classList.add('show-bar');
        if (priceDisplay) priceDisplay.textContent = "RM 0.00";
        if (orderDisplay) orderDisplay.textContent = "Produk Dalam Gangguan (Belum Pilih Order)";
        if (paymentDisplay) {
            paymentDisplay.textContent = selectedPaymentName ? "via " + selectedPaymentName : "Sila hubungi WhatsApp Admin";
        }
        return;
    }

    if (!selectedProductName || selectedProductName === "") {
        if (barElement) barElement.classList.remove('show-bar');
        if (priceDisplay) priceDisplay.textContent = "RM 0.00";
        if (orderDisplay) orderDisplay.textContent = "Belum Pilih Order";
        if (paymentDisplay) {
            paymentDisplay.textContent = selectedPaymentName ? "via " + selectedPaymentName : "";
        }
        return;
    }

    if (barElement) barElement.classList.add('show-bar');
    let totalCost = (selectedProductPrice * currentQuantity).toFixed(2);
    if (priceDisplay) priceDisplay.textContent = "RM " + totalCost;
    if (orderDisplay) orderDisplay.textContent = selectedProductName + " (x" + currentQuantity + ")";

    if (paymentDisplay) {
        paymentDisplay.textContent = (selectedPaymentName !== "") ? "via " + selectedPaymentName : "";
    }
}

/* ========================================================
   6. KAEDAH PEMBAYARAN (ACCORDION & PILIHAN)
   ======================================================== */
function toggleDropdown(element) {
    const wrapper = element.parentElement;
    const isOpen = wrapper.classList.contains('open');
    document.querySelectorAll('.payment-accordion-wrapper').forEach(w => w.classList.remove('open'));
    if (!isOpen) wrapper.classList.add('open');
}

function selectSubPayment(element) {
    if (element.classList.contains('active-choice')) {
        element.classList.remove('active-choice');
        selectedPaymentName = "";
    } else {
        document.querySelectorAll('.sub-payment-card').forEach(card => card.classList.remove('active-choice'));
        element.classList.add('active-choice');
        selectedPaymentName = element.querySelector('.sub-pay-text').textContent.trim();
    }
    updateStickyDisplay();
}

/* ========================================================
   7. KUANTITI PEMBELIAN (+ / -)
   ======================================================== */
function increaseQuantity() {
    currentQuantity++;
    const qDisp = document.getElementById('quantityDisplay');
    if (qDisp) qDisp.textContent = currentQuantity;
    updateStickyDisplay();
}

function decreaseQuantity() {
    if (currentQuantity > 1) {
        currentQuantity--;
        const qDisp = document.getElementById('quantityDisplay');
        if (qDisp) qDisp.textContent = currentQuantity;
        updateStickyDisplay();
    }
}

/* ========================================================
   8. NOTIFIKASI TOAST
   ======================================================== */
function showNotification(message, isSuccess = false) {
    const box = document.getElementById('notificationBox');
    if (!box) return;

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
    }, 2800);
}

/* ========================================================
   9. MODAL PENGESAHAN (CONFIRMATION MODAL) & CHECKOUT
   ======================================================== */
function openConfirmModal() {
    if (typeof requireLoginOrPrompt === 'function') {
        if (!requireLoginOrPrompt("Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!")) {
            return;
        }
    }
    const modal = document.getElementById('confirmModal');
    if (modal) modal.classList.remove('hidden');
}

function closeConfirmModal() {
    const modal = document.getElementById('confirmModal');
    if (modal) modal.classList.add('hidden');
}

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

    // 1. Semak jika produk dalam gangguan
    const isMaintenance = document.querySelector('.maintenance-container') !== null;
    if (isMaintenance) {
        showNotification("⚠️ Maaf, pembayaran tidak boleh diteruskan kerana produk ini masih Dalam Gangguan. Sila hubungi WhatsApp Admin untuk urusan manual.");
        const secOrder = document.getElementById('section-order');
        if (secOrder) secOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    // 2. Semak jika belum pilih order
    if (!selectedProductName || selectedProductName === "" || selectedProductPrice <= 0) {
        showNotification("⚠️ Sila pilih order Joki Rising anda terlebih dahulu sebelum meneruskan pembayaran!");
        const secOrder = document.getElementById('section-order');
        if (secOrder) secOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    const accountUser = document.getElementById('accountUser') ? document.getElementById('accountUser').value.trim() : "";
    const accountPassword = document.getElementById('accountPassword') ? document.getElementById('accountPassword').value.trim() : "";
    const loginChoice = document.getElementById('loginChoice') ? document.getElementById('loginChoice').value : "";
    const requestHero = document.getElementById('requestHero') ? document.getElementById('requestHero').value.trim() : "";
    const whatsappNumber = document.getElementById('whatsappNumber') ? document.getElementById('whatsappNumber').value.trim() : "";

    if (accountUser === "") {
        showNotification("Sila isi Username / Email / Nombor WhatsApp akaun anda!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' });
        return;
    }

    if (accountPassword === "") {
        showNotification("Sila isi Kata Laluan akaun game anda!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' });
        return;
    }

    if (!loginChoice) {
        showNotification("Sila pilih Login Melalui (Moonton, TikTok, Google, dll)!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' });
        return;
    }

    if (selectedPaymentName === "") {
        showNotification("Sila pilih Kaedah Pembayaran anda!");
        const sec = document.getElementById('section-pembayaran');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' });
        return;
    }

    if (whatsappNumber === "") {
        showNotification("Sila isi Nombor WhatsApp anda!");
        const sec = document.getElementById('section-pembeli');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' });
        return;
    }

    let totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    let productWithQty = selectedProductName + " (x" + currentQuantity + ")";
    let fullDataString = `${accountUser}|${accountPassword}|${loginChoice}|${productWithQty}|${requestHero || '-'}`;

    const cUser = document.getElementById('c-userid');
    const cNick = document.getElementById('c-nickname');
    const cLay  = document.getElementById('c-layanan');
    const cData = document.getElementById('c-data');

    if (cUser) cUser.textContent = accountUser;
    if (cNick) cNick.textContent = loginChoice;
    if (cLay)  cLay.textContent  = productWithQty;
    if (cData) cData.textContent = requestHero !== "" ? requestHero : "-";

    const c2Title    = document.getElementById('c2-title');
    const c2SubCat   = document.getElementById('c2-subtitle-cat');
    const c2PriceTop = document.getElementById('c2-price-top');
    const c2Payment  = document.getElementById('c2-payment');
    const c2Harga    = document.getElementById('c2-harga');
    const c2Kontak   = document.getElementById('c2-kontak');
    const c2TotalMid = document.getElementById('c2-total-mid');
    const c2PayLogo  = document.getElementById('c2-pay-logo-text');
    const c2BigPrice = document.getElementById('c2-big-price');

    if (c2Title) c2Title.textContent = selectedProductName + " x" + currentQuantity;
    if (c2SubCat) c2SubCat.textContent = currentCategoryName;
    if (c2PriceTop) c2PriceTop.textContent = totalAmount;
    if (c2Payment) c2Payment.textContent = selectedPaymentName;
    if (c2Harga) c2Harga.textContent = "RM " + totalAmount;
    if (c2Kontak) c2Kontak.textContent = whatsappNumber;
    if (c2TotalMid) c2TotalMid.textContent = "RM " + totalAmount;
    if (c2PayLogo) c2PayLogo.innerHTML = '<i class="fa-solid fa-wallet"></i> ' + escapeHtml(selectedPaymentName);
    if (c2BigPrice) c2BigPrice.textContent = "RM " + totalAmount;

    openConfirmModal();
}

/* ========================================================
   10. PROSES PEMBAYARAN KE PANGKALAN DATA (order.php)
   ======================================================== */
function processFinalPayment() {
    if (typeof requireLoginOrPrompt === 'function') {
        if (!requireLoginOrPrompt("Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!")) {
            return;
        }
    }

    const btn = document.querySelector('.btn-selesaikan-new');
    const originalBtnText = btn ? btn.innerHTML : '';

    const accountUser = document.getElementById('accountUser') ? document.getElementById('accountUser').value.trim() : "";
    const accountPassword = document.getElementById('accountPassword') ? document.getElementById('accountPassword').value.trim() : "";
    const loginChoice = document.getElementById('loginChoice') ? document.getElementById('loginChoice').value : "";
    const requestHero = document.getElementById('requestHero') ? document.getElementById('requestHero').value.trim() : "-";
    const whatsappNumber = document.getElementById('whatsappNumber') ? document.getElementById('whatsappNumber').value.trim() : "";

    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const orderNameForDb = selectedProductTitle || selectedProductName;
    const productWithQty = `${selectedProductName} (x${currentQuantity})`;
    const fullDataString = `${accountUser}|${accountPassword}|${loginChoice}|${productWithQty}|${requestHero}`;

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan Pesanan...';
    }

    fetch('order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'create_order',
            category: 'Joki Rising Mobile Legends',
            order_name: orderNameForDb,
            quantity: currentQuantity,
            price: totalAmount,
            payment_method: selectedPaymentName,
            whatsapp: whatsappNumber,
            user_id: accountUser,
            account_id: accountUser,
            password: accountPassword,
            login_method: loginChoice,
            request_hero: requestHero,
            order_data: fullDataString
        })
    })
    .then(res => res.json())
    .then(result => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalBtnText;
        }

        if (result.status === 'success') {
            if (result.redirect_url) {
                window.__azzRedirectingToGateway = true;
                closeConfirmModal();
                showNotification("Mengalihkan ke gerbang pembayaran HitPay...", true);
                window.location.href = result.redirect_url;
                return;
            }
            closeConfirmModal();
            currentCreatedOrderData = result;

            const resOrderId = document.getElementById('succOrderId');
            const resService = document.getElementById('succService');
            const resPrice   = document.getElementById('succPrice');
            const resDataBox = document.getElementById('succDataBox');
            const btnWaAdmin = document.getElementById('succBtnWaAdmin');
            const btnCek     = document.getElementById('succBtnCek');

            if (resOrderId) resOrderId.textContent = result.order_id;
            if (resService) resService.textContent = result.service_name;
            if (resPrice) resPrice.textContent = 'RM ' + result.price;
            if (resDataBox) resDataBox.textContent = result.data;
            if (btnWaAdmin && result.whatsapp_url) btnWaAdmin.href = result.whatsapp_url;
            if (btnCek) btnCek.href = 'sejarah-transaksi.php?q=' + encodeURIComponent(result.order_id);

            const successModal = document.getElementById('orderSuccessModal');
            if (successModal) successModal.classList.remove('hidden');

            showNotification("Pesanan Joki Rising berjaya!", true);
        } else {
            if (result.require_login && typeof openAuthModal === 'function') {
                openAuthModal();
            }
            showNotification(result.message || "Ralat semasa menyimpan pesanan.", false);
        }
    })
    .catch(err => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalBtnText;
        }
        showNotification("Ralat rangkaian: Tidak dapat menghubungi pelayan.", false);
        console.error("Order error:", err);
    });
}

function closeOrderSuccessModal() {
    const successModal = document.getElementById('orderSuccessModal');
    if (successModal) successModal.classList.add('hidden');
}

function copyOrderDataToClipboard() {
    if (!currentCreatedOrderData) {
        showNotification("Tiada data pesanan untuk disalin!");
        return;
    }
    const txt = `PESANAN AZZSTORE\nNo Invois: ${currentCreatedOrderData.order_id}\nItem: ${currentCreatedOrderData.service_name}\nJumlah: RM ${currentCreatedOrderData.price}\nData: ${currentCreatedOrderData.data}`;
    navigator.clipboard.writeText(txt).then(() => {
        showNotification("Maklumat pesanan berjaya disalin!", true);
    }).catch(() => {
        showNotification("Gagal menyalin ke papan klip.");
    });
}

/* ========================================================
   11. SISTEM ULASAN & PENILAIAN PELANGGAN (LOCALSTORAGE)
   ======================================================== */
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
    if (userReviewsList.length === 0) return;

    const emptyMsg = document.getElementById('emptyReviewMsg');
    if (emptyMsg) emptyMsg.remove();

    const totalCount = userReviewsList.length;
    const sumRating = userReviewsList.reduce((acc, item) => acc + item.rating, 0);
    const avgRating = (sumRating / totalCount).toFixed(1);

    const avgEl = document.getElementById('avgRatingScore');
    const cntEl = document.getElementById('reviewCountNum');
    if (avgEl) avgEl.textContent = avgRating;
    if (cntEl) cntEl.textContent = totalCount;

    for (let i = 1; i <= 5; i++) {
        const countStarI = userReviewsList.filter(item => item.rating === i).length;
        const percentage = Math.round((countStarI / totalCount) * 100);
        const bar = document.getElementById(`bar-${i}`);
        const pct = document.getElementById(`pct-${i}`);
        if (bar) bar.style.width = percentage + '%';
        if (pct) pct.textContent = percentage + '%';
    }

    const container = document.getElementById('reviewsContainer');
    if (!container) return;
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

        const initialLetter = (item.name && item.name.length > 0) ? item.name.charAt(0).toUpperCase() : 'U';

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
            <div class="review-service-tag">${escapeHtml(item.serviceTag || 'Joki Rising MLBB')}</div>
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

    if (!name || !comment) return;

    const currentTag = selectedProductName !== "" ? selectedProductName : "Joki Rising MLBB";

    const newReview = {
        name: name,
        comment: comment,
        rating: selectedReviewRating,
        serviceTag: currentTag,
        time: "Baru sahaja"
    };

    userReviewsList.unshift(newReview);
    localStorage.setItem('azzstore_jokirising_user_reviews', JSON.stringify(userReviewsList));

    loadSavedReviews();

    const form = document.getElementById('reviewForm');
    if (form) form.reset();
    setReviewRating(5);
    showNotification("Terima kasih! Ulasan anda telah berjaya disimpan.", true);
}

/* ========================================================
   12. SISTEM LIVE SEARCH
   ======================================================== */
function initLiveSearch() {
    const searchInput = document.getElementById('searchInput');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchBtnIcon = document.getElementById('searchBtnIcon');
    if (!searchInput || !searchDropdown) return;

    const catalog = (window.AZZSTORE_PRODUCTS && window.AZZSTORE_PRODUCTS.length > 0)
        ? window.AZZSTORE_PRODUCTS
        : defaultProductDatabase;

    searchInput.addEventListener('input', function() {
        const keyword = this.value.trim().toLowerCase();

        if (keyword.length === 0) {
            searchDropdown.style.display = 'none';
            searchDropdown.innerHTML = '';
            if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass";
            return;
        }

        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-xmark";

        let hasilTapis = catalog.filter(produk => {
            const nama = (produk.nama || produk.title || '').toLowerCase();
            const sub = (produk.subtext || produk.subtitle || '').toLowerCase();
            return nama.includes(keyword) || sub.includes(keyword);
        });

        if (hasilTapis.length > 0) {
            let htmlKandungan = '';
            hasilTapis.forEach(item => {
                let namaProduk = item.nama || item.title || '';
                let subtext = item.subtext || item.subtitle || "Jasa MLBB";
                let imgUrl = item.img || item.image_url || '';
                let targetUrl = item.url || item.target_url || '#';

                let isJokiRank = namaProduk.toLowerCase().includes("joki rank");
                let addZoomClass = isJokiRank ? "search-zoom-joki" : "";

                htmlKandungan += `
                    <a href="${targetUrl}" class="search-result-item" onclick="handleSearchClick('${escapeHtml(namaProduk)}', event)">
                        <div style="width: 42px; height: 42px; border-radius: 8px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                            <img src="${imgUrl}" class="${addZoomClass}" alt="${escapeHtml(namaProduk)}">
                        </div>
                        <div class="search-result-info">
                            <h4>${escapeHtml(namaProduk)}</h4>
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
    const searchInput = document.getElementById('searchInput');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchBtnIcon = document.getElementById('searchBtnIcon');

    if (searchBtnIcon && searchBtnIcon.classList.contains('fa-xmark')) {
        if (searchInput) searchInput.value = '';
        if (searchDropdown) {
            searchDropdown.style.display = 'none';
            searchDropdown.innerHTML = '';
        }
        searchBtnIcon.className = "fa-solid fa-magnifying-glass";
        if (searchInput) searchInput.focus();
    }
}

function handleSearchClick(productName, event) {
    if (productName.toLowerCase().includes("joki rising")) {
        event.preventDefault();
        const searchDropdown = document.getElementById('searchDropdown');
        const searchInput = document.getElementById('searchInput');
        const searchBtnIcon = document.getElementById('searchBtnIcon');

        if (searchDropdown) searchDropdown.style.display = "none";
        if (searchInput) searchInput.value = "";
        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass";

        const secOrder = document.getElementById('section-order');
        if (secOrder) secOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showNotification("Menonjolkan Kategori: Joki Rising MLBB");
    }
}

/* ========================================================
   13. MARQUEE ANIMATION LOGO PEMBAYARAN FOOTER
   ======================================================== */
function initPaymentMarquee() {
    const grid = document.getElementById('paymentGrid');
    const wrapper = document.getElementById('paymentWrapper');
    if (!grid || !wrapper) return;

    const originalContent = grid.innerHTML;
    grid.innerHTML = originalContent + originalContent;

    let posisiX = 0;
    let speed = 0.8;
    let isPaused = false;

    wrapper.addEventListener('mouseenter', () => isPaused = true);
    wrapper.addEventListener('mouseleave', () => isPaused = false);
    wrapper.addEventListener('touchstart', () => isPaused = true);
    wrapper.addEventListener('touchend', () => isPaused = false);

    function animasiLuncur() {
        if (!isPaused) {
            posisiX -= speed;
            if (Math.abs(posisiX) >= grid.scrollWidth / 2) {
                posisiX = 0;
            }
            grid.style.transform = `translateX(${posisiX}px)`;
        }
        requestAnimationFrame(animasiLuncur);
    }
    requestAnimationFrame(animasiLuncur);
}

/* ========================================================
   14. HELPER UTILITY: ESCAPE HTML
   ======================================================== */
function escapeHtml(string) {
    if (!string) return '';
    return String(string)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
