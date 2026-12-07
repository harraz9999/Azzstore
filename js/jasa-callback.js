/**
 * AZZSTORE - JASA CALLBACK MOBILE LEGENDS (JAVASCRIPT LOGIC)
 * Pengendalian pemilihan pakej order, borang data akaun & kod undangan,
 * kaedah pembayaran, AJAX checkout ke order.php, dan ulasan pelanggan.
 */

// --- PEMBOLEHUBAH GLOBAL & STATE HALAMAN ---
let selectedProductPrice = 0;
let selectedProductName = "";
let selectedProductTitle = "";
let selectedPaymentName = "";
let currentCategoryName = "Jasa Callback Mobile Legends";
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout;
let currentCreatedOrderData = null;

// Memuatkan senarai ulasan dari LocalStorage khusus Jasa Callback
let userReviewsList = JSON.parse(localStorage.getItem('azzstore_callback_user_reviews')) || [];

// Pangkalan data carian produk lalai
const defaultProductDatabase = [
    { nama: "Joki Rank Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2690.jpeg", url: "joki-rank.php" },
    { nama: "Gift Item Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2754.jpeg", url: "gift-item.php" },
    { nama: "Gift Skin Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2761.jpeg", url: "gift-skin.php" },
    { nama: "Gift Starlight Card Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2751.jpeg", url: "starlight.php" },
    { nama: "Sewa Squad Verified Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2757.jpeg", url: "sewa-squad.php" },
    { nama: "Joki Spin Skin & Item Limited", img: "https://arleta.site/interactivelink/4533/IMG_2760.jpeg", url: "joki-skin-limited.php" },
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

// Dapatkan rujukan elemen DOM
const searchInput = document.getElementById('searchInput');
const searchDropdown = document.getElementById('searchDropdown');
const searchBtnIcon = document.getElementById('searchBtnIcon');
const quantityDisplay = document.getElementById('quantityDisplay');

/* ========================================================
   1. INISIALISASI HALAMAN PADA DOMCONTENTLOADED
   ======================================================== */
window.addEventListener('DOMContentLoaded', () => {
    // Buka Notis Syarat & Peraturan automatik jika modal ada
    openModal();
    window.scrollTo({ top: 0, left: 0, behavior: 'instant' });

    selectedProductName = "";
    selectedProductTitle = "";
    selectedProductPrice = 0;

    const stickyBar = document.getElementById('stickyBottomBar');
    if (stickyBar) stickyBar.classList.remove('show-bar');

    updateStickyDisplay();
    loadSavedReviews();
    initLiveSearch();
    initPaymentMarquee();
});

/* ========================================================
   2. SISTEM LIVE SEARCH BAR & HASIL CARIAN
   ======================================================== */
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
                const img = item.img || item.image || item.image_url || 'https://arleta.site/interactivelink/4533/IMG_2758.jpeg';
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
    if (productName.toLowerCase().includes("callback")) {
        event.preventDefault();
        if (searchDropdown) searchDropdown.style.display = "none";
        if (searchInput) searchInput.value = "";
        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass";
        const sectionOrder = document.getElementById('section-order');
        if (sectionOrder) sectionOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showNotification("Menonjolkan Kategori: Jasa Callback Mobile Legends", true);
    }
}

/* ========================================================
   3. PEMILIHAN PAKEJ ORDER (STEP 2)
   ======================================================== */
function selectOrder(element) {
    if (!element) return;

    if (element.classList.contains('selected') || element.classList.contains('active-package')) {
        // Nyahpilih pakej jika diklik kali kedua
        element.classList.remove('selected');
        element.classList.remove('active-package');
        selectedProductPrice = 0;
        selectedProductName = "";
        selectedProductTitle = "";
    } else {
        // Buang pilihan kad sebelumnya
        const cards = document.querySelectorAll('.order-card');
        cards.forEach(card => {
            card.classList.remove('selected');
            card.classList.remove('active-package');
        });

        // Tandakan kad yang dipilih
        element.classList.add('selected');
        element.classList.add('active-package');

        selectedProductPrice = parseFloat(element.getAttribute('data-price') || '0');
        selectedProductName = element.getAttribute('data-title') || '';
        selectedProductTitle = element.getAttribute('data-full-title') || selectedProductName;
    }

    updateStickyDisplay();
}

/* ========================================================
   4. KEMASKINI PAPARAN BAR BAWAH (STICKY BOTTOM BAR)
   ======================================================== */
function updateStickyDisplay() {
    const barElement = document.getElementById('stickyBottomBar');
    const priceDisplay = document.getElementById('stickyPriceDisplay');
    const orderDisplay = document.getElementById('stickyOrderDisplay');
    const paymentDisplay = document.getElementById('stickyPaymentDisplay');

    if (!barElement) return;

    const isMaintenance = document.querySelector('.maintenance-container') !== null;

    if (isMaintenance) {
        barElement.classList.add('show-bar');
        if (priceDisplay) priceDisplay.textContent = "RM 0.00";
        if (orderDisplay) orderDisplay.textContent = "Produk Dalam Gangguan";
        if (paymentDisplay) {
            paymentDisplay.textContent = selectedPaymentName !== "" ? "via " + selectedPaymentName : "Sila hubungi WhatsApp Admin";
        }
        return;
    }

    if (selectedProductName !== "") {
        barElement.classList.add('show-bar');
        const totalCost = (selectedProductPrice * currentQuantity).toFixed(2);
        if (priceDisplay) priceDisplay.textContent = "RM " + totalCost;
        if (orderDisplay) orderDisplay.textContent = selectedProductName + " (x" + currentQuantity + ")";
    } else {
        barElement.classList.remove('show-bar');
        if (priceDisplay) priceDisplay.textContent = "RM 0.00";
        if (orderDisplay) orderDisplay.textContent = "Sila pilih Jenis Order";
    }

    if (paymentDisplay) {
        if (selectedPaymentName !== "") {
            paymentDisplay.textContent = "via " + selectedPaymentName;
        } else {
            paymentDisplay.textContent = "";
        }
    }
}

/* ========================================================
   5. KAEDAH PEMBAYARAN ACCORDION (STEP 3)
   ======================================================== */
function toggleDropdown(element) {
    const wrapper = element.parentElement;
    const isOpen = wrapper.classList.contains('open');

    const allWrappers = document.querySelectorAll('.payment-accordion-wrapper');
    allWrappers.forEach(w => w.classList.remove('open'));

    if (!isOpen) {
        wrapper.classList.add('open');
    }
}

function selectSubPayment(element) {
    if (element.classList.contains('active-choice')) {
        element.classList.remove('active-choice');
        selectedPaymentName = "";
    } else {
        const allSubCards = document.querySelectorAll('.sub-payment-card');
        allSubCards.forEach(card => card.classList.remove('active-choice'));

        element.classList.add('active-choice');
        selectedPaymentName = element.querySelector('.sub-pay-text').textContent.trim();
    }
    updateStickyDisplay();
}

/* ========================================================
   6. KUANTITI PEMBELIAN (STEP 5)
   ======================================================== */
function increaseQuantity() {
    currentQuantity++;
    if (quantityDisplay) quantityDisplay.textContent = currentQuantity;
    updateStickyDisplay();
}

function decreaseQuantity() {
    if (currentQuantity > 1) {
        currentQuantity--;
        if (quantityDisplay) quantityDisplay.textContent = currentQuantity;
        updateStickyDisplay();
    }
}

/* ========================================================
   7. NOTIFIKASI TOAST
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
    }, 2600);
}

/* ========================================================
   8. PENGESAHAN MODAL (CONFIRMATION MODAL & CHECKOUT)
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
        showNotification("⚠️ Maaf, sistem pesanan automatik ditutup sekarang kerana Produk Dalam Gangguan.");
        const secOrder = document.getElementById('section-order');
        if (secOrder) secOrder.scrollIntoView({ behavior: 'smooth' });
        return;
    }

    // 2. Semak jika belum pilih order
    if (!selectedProductName || selectedProductName === "" || selectedProductPrice <= 0) {
        showNotification("⚠️ Sila pilih order Jasa Callback anda terlebih dahulu sebelum meneruskan pembayaran!");
        const secOrder = document.getElementById('section-order');
        if (secOrder) secOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    const gameId = document.getElementById('gameId') ? document.getElementById('gameId').value.trim() : "";
    const nickname = document.getElementById('nickname') ? document.getElementById('nickname').value.trim() : "";
    const invitationCode = document.getElementById('invitationCode') ? document.getElementById('invitationCode').value.trim() : "";
    const whatsappNumber = document.getElementById('whatsappNumber') ? document.getElementById('whatsappNumber').value.trim() : "";

    if (gameId === "") {
        showNotification("Sila isi ID Game dengan lengkap!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (nickname === "") {
        showNotification("Sila isi Nickname anda!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (invitationCode === "") {
        showNotification("Sila isi Kod Undangan Callback anda!");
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

    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const productWithQty = selectedProductName + " (x" + currentQuantity + ")";
    const fullDataString = `${gameId}|${nickname}|${invitationCode}|${productWithQty}`;

    const cUser = document.getElementById('c-userid');
    const cNick = document.getElementById('c-nickname');
    const cInvi = document.getElementById('c-invitation');
    const cLay  = document.getElementById('c-layanan');
    const cData = document.getElementById('c-data');

    if (cUser) cUser.textContent = gameId;
    if (cNick) cNick.textContent = nickname;
    if (cInvi) cInvi.textContent = invitationCode;
    if (cLay)  cLay.textContent  = productWithQty;
    if (cData) cData.textContent = fullDataString;

    const c2Title    = document.getElementById('c2-title');
    const c2PriceTop = document.getElementById('c2-price-top');
    const c2Payment  = document.getElementById('c2-payment');
    const c2Harga    = document.getElementById('c2-harga');
    const c2Kontak   = document.getElementById('c2-kontak');
    const c2TotalMid = document.getElementById('c2-total-mid');
    const c2PayLogo  = document.getElementById('c2-pay-logo-text');
    const c2BigPrice = document.getElementById('c2-big-price');

    if (c2Title) c2Title.textContent = selectedProductName + " x" + currentQuantity;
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
   9. PROSES PESANAN KE PANGKALAN DATA (order.php)
   ======================================================== */
function processFinalPayment() {
    if (typeof requireLoginOrPrompt === 'function') {
        if (!requireLoginOrPrompt("Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!")) {
            return;
        }
    }

    const btn = document.querySelector('.btn-selesaikan-new');
    const originalBtnText = btn ? btn.innerHTML : '';

    const gameId = document.getElementById('gameId') ? document.getElementById('gameId').value.trim() : "";
    const nickname = document.getElementById('nickname') ? document.getElementById('nickname').value.trim() : "";
    const invitationCode = document.getElementById('invitationCode') ? document.getElementById('invitationCode').value.trim() : "";
    const whatsappNumber = document.getElementById('whatsappNumber') ? document.getElementById('whatsappNumber').value.trim() : "";

    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const orderNameForDb = selectedProductTitle || selectedProductName;
    const productWithQty = `${selectedProductName} (x${currentQuantity})`;
    const fullDataString = `${gameId}|${nickname}|${invitationCode}|${productWithQty}`;

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan Pesanan...';
    }

    fetch('order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'create_order',
            category: 'Jasa Callback Mobile Legends',
            order_name: orderNameForDb,
            quantity: currentQuantity,
            price: totalAmount,
            payment_method: selectedPaymentName,
            whatsapp: whatsappNumber,
            user_id: gameId,
            account_id: gameId,
            nickname: nickname,
            invitation_code: invitationCode,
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
            const btnInvoice = document.getElementById('succBtnInvoice');

            if (resOrderId) resOrderId.textContent = result.order_id;
            if (resService) resService.textContent = result.service_name;
            if (resPrice) resPrice.textContent = 'RM ' + result.price;
            if (resDataBox) resDataBox.textContent = result.data;
            if (btnWaAdmin && result.whatsapp_url) btnWaAdmin.href = result.whatsapp_url;
            if (btnCek) btnCek.href = 'sejarah-transaksi.php?q=' + encodeURIComponent(result.order_id);
            if (btnInvoice) btnInvoice.href = 'invoice.php?order_id=' + encodeURIComponent(result.order_id);

            const successModal = document.getElementById('orderSuccessModal');
            if (successModal) successModal.classList.remove('hidden');

            showNotification("Pesanan Jasa Callback berjaya!", true);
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
    });
}

function closeOrderSuccessModal() {
    const modal = document.getElementById('orderSuccessModal');
    if (modal) modal.classList.add('hidden');
}

function closeSuccessModal() {
    closeOrderSuccessModal();
}

function copyOrderDataToClipboard() {
    let orderId = '';
    let service = '';
    let price   = '';
    let dataBox = '';

    if (currentCreatedOrderData) {
        orderId = currentCreatedOrderData.order_id || '';
        service = currentCreatedOrderData.service_name || '';
        price   = 'RM ' + (currentCreatedOrderData.price || '');
        dataBox = currentCreatedOrderData.data || '';
    } else {
        const elId = document.getElementById('succOrderId');
        const elSvc = document.getElementById('succService');
        const elPr = document.getElementById('succPrice');
        const elDt = document.getElementById('succDataBox');
        if (elId) orderId = elId.textContent.trim();
        if (elSvc) service = elSvc.textContent.trim();
        if (elPr) price = elPr.textContent.trim();
        if (elDt) dataBox = elDt.textContent.trim();
    }

    if (!orderId || orderId === '-') return;

    const textToCopy = `NO. PESANAN: ${orderId}\n`
                     + `SERVIS: ${service}\n`
                     + `JUMLAH: ${price}\n`
                     + `DATA: ${dataBox}`;

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(textToCopy).then(() => {
            showNotification("Maklumat pesanan berjaya disalin!", true);
        }).catch(() => {
            promptCopy(textToCopy);
        });
    } else {
        promptCopy(textToCopy);
    }
}

function copyOrderId() {
    const el = document.getElementById('succOrderId');
    if (!el) return;
    const orderId = el.textContent.trim();
    if (!orderId || orderId === '-') return;

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(orderId).then(() => {
            showNotification("No. Pesanan disalin: " + orderId, true);
        }).catch(() => {
            promptCopy(orderId);
        });
    } else {
        promptCopy(orderId);
    }
}

function promptCopy(text) {
    const tempInput = document.createElement('textarea');
    tempInput.value = text;
    document.body.appendChild(tempInput);
    tempInput.select();
    document.execCommand('copy');
    document.body.removeChild(tempInput);
    showNotification("Maklumat pesanan disalin!", true);
}

/* ========================================================
   10. MODAL SYARAT & PERATURAN & SIDEBAR
   ======================================================== */
function openModal() {
    const modal = document.getElementById('popupModal');
    if (modal) modal.classList.remove('hidden');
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

// Semak tema disimpan
(function initSavedTheme() {
    const saved = localStorage.getItem('azzstore_theme');
    if (saved === 'light') {
        document.body.classList.add('light-mode');
        const themeText = document.getElementById('themeText');
        if (themeText) themeText.textContent = "Dark Mode";
    }
})();

/* ========================================================
   11. SISTEM ULASAN PELANGGAN (LOCALSTORAGE)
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
    const container = document.getElementById('reviewsContainer');
    const avgScoreEl = document.getElementById('avgRatingScore');
    const countNumEl = document.getElementById('reviewCountNum');
    if (!container) return;

    if (userReviewsList.length === 0) {
        container.innerHTML = `
            <div class="empty-review-box" id="emptyReviewMsg">
                <i class="fa-solid fa-comments"></i>
                <div>Belum ada ulasan lagi. Jadilah yang pertama memberikan ulasan!</div>
            </div>`;
        if (avgScoreEl) avgScoreEl.textContent = "0.0";
        if (countNumEl) countNumEl.textContent = "0";
        resetReviewBars();
        return;
    }

    let totalRating = 0;
    const counts = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };
    let html = '';

    userReviewsList.slice().reverse().forEach((rev, originalIdx) => {
        const actualIndex = userReviewsList.length - 1 - originalIdx;
        totalRating += rev.rating;
        counts[rev.rating] = (counts[rev.rating] || 0) + 1;

        let starsHtml = '';
        for (let i = 1; i <= 5; i++) {
            starsHtml += i <= rev.rating 
                ? '<i class="fa-solid fa-star"></i>' 
                : '<i class="fa-regular fa-star" style="color:var(--teks-placeholder);"></i>';
        }

        html += `
            <div class="review-card-item">
                <div class="review-card-header">
                    <div>
                        <div class="review-card-name">${escapeHtml(rev.name)}</div>
                        <div class="review-card-stars">${starsHtml}</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span class="review-card-date">${escapeHtml(rev.date)}</span>
                        <button class="review-trash-btn" onclick="deleteReview(${actualIndex})" title="Padam Ulasan">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
                <p class="review-card-text">${escapeHtml(rev.comment)}</p>
            </div>
        `;
    });

    container.innerHTML = html;

    const count = userReviewsList.length;
    const avg = (totalRating / count).toFixed(1);
    if (avgScoreEl) avgScoreEl.textContent = avg;
    if (countNumEl) countNumEl.textContent = count;

    for (let r = 1; r <= 5; r++) {
        const pct = Math.round((counts[r] / count) * 100);
        const bar = document.getElementById('bar-' + r);
        const pctText = document.getElementById('pct-' + r);
        if (bar) bar.style.width = pct + '%';
        if (pctText) pctText.textContent = pct + '%';
    }
}

function resetReviewBars() {
    for (let r = 1; r <= 5; r++) {
        const bar = document.getElementById('bar-' + r);
        const pctText = document.getElementById('pct-' + r);
        if (bar) bar.style.width = '0%';
        if (pctText) pctText.textContent = '0%';
    }
}

function handleReviewSubmit(e) {
    e.preventDefault();
    const nameInput = document.getElementById('reviewName');
    const textInput = document.getElementById('reviewText');

    const name = nameInput ? nameInput.value.trim() : "";
    const comment = textInput ? textInput.value.trim() : "";

    if (!name || !comment) {
        showNotification("Sila isi nama dan ulasan anda.");
        return;
    }

    const today = new Date();
    const dateFormatted = today.toLocaleDateString('ms-MY', { day: 'numeric', month: 'short', year: 'numeric' });

    userReviewsList.push({
        name: name,
        comment: comment,
        rating: selectedReviewRating,
        date: dateFormatted
    });

    localStorage.setItem('azzstore_callback_user_reviews', JSON.stringify(userReviewsList));

    if (nameInput) nameInput.value = '';
    if (textInput) textInput.value = '';
    setReviewRating(5);

    loadSavedReviews();
    showNotification("Terima kasih atas ulasan anda!", true);
}

function deleteReview(index) {
    if (confirm("Adakah anda pasti ingin memadam ulasan ini?")) {
        userReviewsList.splice(index, 1);
        localStorage.setItem('azzstore_callback_user_reviews', JSON.stringify(userReviewsList));
        loadSavedReviews();
        showNotification("Ulasan telah dipadam.");
    }
}

/* ========================================================
   12. MARQUEE PEMBAYARAN KAKI HALAMAN
   ======================================================== */
function initPaymentMarquee() {
    const grid = document.getElementById('paymentGrid');
    const wrapper = document.getElementById('paymentWrapper');
    if (!grid || !wrapper) return;

    // Klonkan elemen untuk animasi berterusan yang lancar
    const content = grid.innerHTML;
    grid.innerHTML = content + content;

    let posX = 0;
    const speed = 0.5;

    function animate() {
        posX -= speed;
        if (Math.abs(posX) >= grid.scrollWidth / 2) {
            posX = 0;
        }
        grid.style.transform = `translateX(${posX}px)`;
        requestAnimationFrame(animate);
    }
    requestAnimationFrame(animate);
}

/* ========================================================
   13. HELPER FUNCTIONS
   ======================================================== */
function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function escapeJs(text) {
    if (text === null || text === undefined) return '';
    return String(text).replace(/'/g, "\\'").replace(/"/g, '\\"');
}
