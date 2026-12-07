/* ==========================================================================
   AZZSTORE - LOGIK JAVASCRIPT GIFT ITEM MOBILE LEGENDS
   Menyokong:
   - Pakej Dinamik Pangkalan Data (service_packages: gift-item)
   - Tempahan Disambungkan ke order.php (Kategori: Gift Item)
   - Validasi Borang & Konfirmasi Pesanan (Joki Rank Style)
   - Modal Kejayaan Pesanan & Pautan Sejarah Transaksi
   - Sistem Penilaian & Ulasan Pelanggan (localStorage)
   - Live Search Navbar & Marquee Footer
   - Tema Gelap / Terang (localStorage: azzstore_theme)
   ========================================================================== */

const CAT_GIFT_ITEM = "Gift Items Mobile Legends";

// Pangkalan Data Carian Katalog Servis AZZSTORE
const fallbackProductDatabase = [
    { nama: "Joki Rank Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2690.jpeg", url: "joki-rank.php", subtext: "Jasa MLBB" },
    { nama: "Gift Item Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2754.jpeg", url: "gift-item.php", subtext: "Via Friend" },
    { nama: "Gift Skin Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2761.jpeg", url: "gift-skin.php", subtext: "Via Friend" },
    { nama: "Gift Starlight Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2751.jpeg", url: "starlight.php", subtext: "Via Berteman" },
    { nama: "Sewa Squad Verified Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2757.jpeg", url: "sewa-squad.php", subtext: "Jasa MLBB" },
    { nama: "Joki Skin & Item Limited", img: "https://arleta.site/interactivelink/4533/IMG_2760.jpeg", url: "joki-skin-limited.php", subtext: "Jasa MLBB" },
    { nama: "Via Login Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2752.jpeg", url: "via-login.php", subtext: "Jasa MLBB" },
    { nama: "Room Tournament Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2755.jpeg", url: "room-tournament.php", subtext: "Jasa MLBB" },
    { nama: "Joki Rising Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2753.jpeg", url: "joki-rising.php", subtext: "Jasa MLBB" },
    { nama: "Kode Redeem Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2759.jpeg", url: "kode-redeem.php", subtext: "Jasa MLBB" },
    { nama: "Jasa Profile Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2756.jpeg", url: "jasa-profile.php", subtext: "Jasa MLBB" },
    { nama: "Joki Classic Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2749.jpeg", url: "joki-classic.php", subtext: "Jasa MLBB" },
    { nama: "Gift Charisma Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2750.jpeg", url: "gift-charisma.php", subtext: "Jasa MLBB" },
    { nama: "Jasa Callback Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2758.jpeg", url: "jasa-callback.php", subtext: "Jasa MLBB" },
    { nama: "Diamond Mobile Legend Malaysia", img: "https://arleta.site/interactivelink/4533/IMG_2845.jpeg", url: "#", subtext: "Malaysia" }
];

const productDatabase = (Array.isArray(window.AZZSTORE_PRODUCTS) && window.AZZSTORE_PRODUCTS.length > 0)
    ? window.AZZSTORE_PRODUCTS
    : fallbackProductDatabase;

// Senarai Pakej Lalai Gift Item (Fallback jika pangkalan data belum disuntik)
const fallbackPackages = [
    { title: "Emote 79 Diamond", display_title: "Emote 79 Diamond", price: 4.00 },
    { title: "Emote 109 Diamond", display_title: "Emote 109 Diamond", price: 6.00 },
    { title: "Create Squad Langsung Jadi 199 Diamond", display_title: "Create Squad Langsung Jadi 199 Diamond", price: 9.00 },
    { title: "Change Name Card 239 Diamond", display_title: "Change Name Card 239 Diamond", price: 11.00 },
    { title: "Change Name Squad Langsung Proses 299 Diamond", display_title: "Change Name Squad Langsung Proses 299 Diamond", price: 13.50 },
    { title: "Change Flag 300 Diamond", display_title: "Change Flag 300 Diamond", price: 13.50 },
    { title: "Magic Chess Pass", display_title: "Magic Chess Pass", price: 19.00 }
];

// Keadaan Aplikasi (App State)
let selectedProductPrice = 0;
let selectedProductName = "";
let selectedProductTitle = "";
let selectedPaymentName = "";
let currentCategoryName = CAT_GIFT_ITEM;
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout = null;
let currentCreatedOrderData = null;

// Senarai Ulasan dari LocalStorage
let userReviewsList = [];
try {
    userReviewsList = JSON.parse(localStorage.getItem('azzstore_gift_item_user_reviews')) || [];
} catch (e) {
    userReviewsList = [];
}

/* ========================================================
   FUNGSI BANTUAN ESCAPE HTML
   ======================================================== */
function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

/* ========================================================
   1. PENJANAAN KAD ORDER SECARA DINAMIK
   ======================================================== */
function renderOrderGrid() {
    if (document.querySelector('.maintenance-container') !== null) return;
    const gridContainer = document.getElementById('mainOrderGrid');
    if (!gridContainer) return;

    const packages = Array.isArray(window.GIFT_ITEM_PACKAGES) ? window.GIFT_ITEM_PACKAGES : [];
    if (packages.length === 0) return;

    let html = '';
    packages.forEach(pkg => {
        const title = pkg.display_title || pkg.title;
        const fullTitle = pkg.title || title;
        const price = parseFloat(pkg.price).toFixed(2);

        html += `
            <div class="order-card" data-title="${escapeHtml(title)}" data-fulltitle="${escapeHtml(fullTitle)}" data-price="${price}" onclick="selectOrder(this)">
                <div class="order-selected-badge">Dipilih</div>
                <h3 class="order-item-title">${escapeHtml(title)}</h3>
                <div class="price-container">
                    <span class="current-price">RM ${price}</span>
                </div>
            </div>
        `;
    });

    gridContainer.innerHTML = html;
}

/* ========================================================
   2. LOGIK PEMILIHAN ORDER, PEMBAYARAN & KUANTITI
   ======================================================== */
function selectOrder(element) {
    if (element.classList.contains('selected')) {
        element.classList.remove('selected');
        selectedProductPrice = 0;
        selectedProductName = "";
        selectedProductTitle = "";
    } else {
        const cards = document.querySelectorAll('.order-card');
        cards.forEach(card => card.classList.remove('selected'));

        element.classList.add('selected');
        selectedProductPrice = parseFloat(element.getAttribute('data-price')) || 0;
        selectedProductName = element.getAttribute('data-title') || "";
        selectedProductTitle = element.getAttribute('data-fulltitle') || selectedProductName;
    }
    updateStickyDisplay();
}

function toggleDropdown(element) {
    const wrapper = element.closest('.payment-accordion-wrapper') || element.parentElement;
    if (!wrapper) return;

    const isOpen = wrapper.classList.contains('open');

    // Tutup accordion pembayaran lain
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
        const payText = element.querySelector('.sub-pay-text');
        selectedPaymentName = payText ? payText.textContent.trim() : "";
    }
    updateStickyDisplay();
}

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

function updateStickyDisplay() {
    const barElement = document.getElementById('stickyBottomBar');
    const priceDisplay = document.getElementById('stickyPriceDisplay');
    const orderDisplay = document.getElementById('stickyOrderDisplay');
    const paymentDisplay = document.getElementById('stickyPaymentDisplay');
    if (!barElement || !priceDisplay || !orderDisplay || !paymentDisplay) return;

    const isMaintenance = document.querySelector('.maintenance-container') !== null;
    if (isMaintenance) {
        barElement.classList.add('show-bar');
        priceDisplay.textContent = "RM 0.00";
        orderDisplay.textContent = "Produk Dalam Gangguan (Belum Pilih Order)";
        paymentDisplay.textContent = selectedPaymentName !== "" ? ("via " + selectedPaymentName) : "Sila hubungi WhatsApp Admin";
        return;
    }

    if (selectedProductName !== "") {
        barElement.classList.add('show-bar');
        const totalCost = (selectedProductPrice * currentQuantity).toFixed(2);
        priceDisplay.textContent = "RM " + totalCost;
        orderDisplay.textContent = selectedProductName + " (x" + currentQuantity + ")";
    } else {
        barElement.classList.remove('show-bar');
        priceDisplay.textContent = "RM 0.00";
        orderDisplay.textContent = "Sila pilih Jenis Order";
    }

    if (selectedPaymentName !== "") {
        paymentDisplay.textContent = "via " + selectedPaymentName;
    } else {
        paymentDisplay.textContent = "";
    }
}

/* ========================================================
   3. KAWALAN MODAL & SIDEBAR
   ======================================================== */
function openModal() {
    const modal = document.getElementById('popupModal');
    if (modal) modal.classList.remove('hidden');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function closeModal() {
    const modal = document.getElementById('popupModal');
    if (modal) modal.classList.add('hidden');
}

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

function closeOrderSuccessModal() {
    const modal = document.getElementById('orderSuccessModal');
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
   4. NOTIFIKASI TOAST
   ======================================================== */
function showNotification(message, isSuccess = false) {
    const notif = document.getElementById('notificationBox');
    if (!notif) return;

    notif.textContent = message;
    if (isSuccess) {
        notif.style.background = 'linear-gradient(135deg, #10b981, #059669)';
    } else {
        notif.style.background = 'linear-gradient(135deg, #dc2626, #991b1b)';
    }
    notif.style.display = 'block';

    clearTimeout(notifTimeout);
    notifTimeout = setTimeout(() => {
        notif.style.display = 'none';
    }, 3200);
}

/* ========================================================
   5. PENGESAHAN & CHECKOUT (VALIDATION & CHECKOUT)
   ======================================================== */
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

    const isMaintenance = document.querySelector('.maintenance-container') !== null;
    if (isMaintenance) {
        showNotification("⚠️ Maaf, pembayaran tidak boleh diteruskan kerana produk ini masih Dalam Gangguan. Sila hubungi WhatsApp Admin untuk urusan manual.", false);
        const sec = document.getElementById('section-order');
        if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    const accountId = document.getElementById('accountId') ? document.getElementById('accountId').value.trim() : "";
    const accountServer = document.getElementById('accountServer') ? document.getElementById('accountServer').value.trim() : "";
    const accountNickname = document.getElementById('accountNickname') ? document.getElementById('accountNickname').value.trim() : "";
    const whatsappNumber = document.getElementById('whatsappNumber') ? document.getElementById('whatsappNumber').value.trim() : "";

    if (accountId === "") {
        showNotification("Sila isi User ID anda!");
        document.getElementById('section-akaun')?.scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (accountServer === "") {
        showNotification("Sila isi Server anda!");
        document.getElementById('section-akaun')?.scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (accountNickname === "") {
        showNotification("Sila isi Nickname anda!");
        document.getElementById('section-akaun')?.scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (selectedProductName === "") {
        showNotification("Sila pilih Jenis Order anda!");
        document.getElementById('section-order')?.scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (selectedPaymentName === "") {
        showNotification("Sila pilih Kaedah Pembayaran anda!");
        document.getElementById('section-pembayaran')?.scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (whatsappNumber === "") {
        showNotification("Sila isi Nombor WhatsApp anda!");
        document.getElementById('section-pembeli')?.scrollIntoView({ behavior: 'smooth' });
        return;
    }

    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const userCombined = `${accountId} (${accountServer})`;
    const productWithQty = `${selectedProductName} (x${currentQuantity})`;
    const orderDataString = `${userCombined}|${accountNickname}|${productWithQty}`;

    // Isi jadual ringkasan modal konfirmasi pesanan (Joki Rank style)
    const cUserid = document.getElementById('c-userid');
    const cNickname = document.getElementById('c-nickname');
    const cKategori = document.getElementById('c-kategori-servis');
    const cLayanan = document.getElementById('c-layanan');
    const cData = document.getElementById('c-data');

    if (cUserid) cUserid.textContent = userCombined;
    if (cNickname) cNickname.textContent = accountNickname;
    if (cKategori) cKategori.textContent = currentCategoryName;
    if (cLayanan) cLayanan.textContent = productWithQty;
    if (cData) cData.textContent = orderDataString;

    const c2Title = document.getElementById('c2-title');
    const c2PriceTop = document.getElementById('c2-price-top');
    const c2Payment = document.getElementById('c2-payment');
    const c2Harga = document.getElementById('c2-harga');
    const c2Kontak = document.getElementById('c2-kontak');
    const c2TotalMid = document.getElementById('c2-total-mid');
    const c2PayLogo = document.getElementById('c2-pay-logo-text');
    const c2BigPrice = document.getElementById('c2-big-price');

    if (c2Title) c2Title.textContent = `${selectedProductName} x${currentQuantity}`;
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
   6. PROSES PEMBAYARAN KE PANGKALAN DATA (order.php)
   ======================================================== */
function processFinalPayment() {
    if (typeof requireLoginOrPrompt === 'function') {
        if (!requireLoginOrPrompt("Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!")) {
            return;
        }
    }

    const btn = document.querySelector('.btn-selesaikan-new');
    const originalBtnText = btn ? btn.innerHTML : '';

    const accountId = document.getElementById('accountId') ? document.getElementById('accountId').value.trim() : "";
    const accountServer = document.getElementById('accountServer') ? document.getElementById('accountServer').value.trim() : "";
    const accountNickname = document.getElementById('accountNickname') ? document.getElementById('accountNickname').value.trim() : "";
    const whatsappNumber = document.getElementById('whatsappNumber') ? document.getElementById('whatsappNumber').value.trim() : "";
    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const orderNameForDb = selectedProductTitle || selectedProductName;
    const userCombined = `${accountId} (${accountServer})`;
    const productWithQty = `${selectedProductName} (x${currentQuantity})`;
    const orderDataString = `${userCombined}|${accountNickname}|${productWithQty}`;

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan Pesanan...';
    }

    fetch('order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'create_order',
            category: 'Gift Item',
            user_id: accountId,
            server_id: accountServer,
            nickname: accountNickname,
            order_name: orderNameForDb,
            quantity: currentQuantity,
            price: totalAmount,
            payment_method: selectedPaymentName,
            whatsapp: whatsappNumber,
            data: orderDataString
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

            showNotification("Pesanan Gift Item berjaya!", true);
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

function copyOrderDataToClipboard() {
    if (!currentCreatedOrderData) return;
    const textToCopy = `NO. PESANAN: ${currentCreatedOrderData.order_id}\n`
                     + `SERVIS: ${currentCreatedOrderData.service_name}\n`
                     + `JUMLAH: RM ${currentCreatedOrderData.price}\n`
                     + `DATA: ${currentCreatedOrderData.data}`;

    navigator.clipboard.writeText(textToCopy).then(() => {
        showNotification("Maklumat pesanan berjaya disalin!", true);
    }).catch(() => {
        showNotification("Gagal menyalin, sila salin secara manual.", false);
    });
}

/* ========================================================
   7. TEMA GELAP & TERANG (DARK / LIGHT MODE)
   ======================================================== */
function toggleTheme() {
    const body = document.body;
    body.classList.toggle('light-mode');
    const isLight = body.classList.contains('light-mode');
    const themeText = document.getElementById('themeText');
    if (themeText) {
        themeText.textContent = isLight ? "Dark Mode" : "Light Mode";
    }
    localStorage.setItem('azzstore_theme', isLight ? 'light' : 'dark');
}

/* ========================================================
   8. SISTEM ULASAN PELANGGAN (REVIEWS)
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
    const emptyMsg = document.getElementById('emptyReviewMsg');
    const avgScoreEl = document.getElementById('avgRatingScore');
    const totalRevEl = document.getElementById('totalReviewsText');
    const countNumEl = document.getElementById('reviewCountNum');
    if (!container) return;

    if (!userReviewsList || userReviewsList.length === 0) {
        if (emptyMsg) emptyMsg.style.display = 'block';
        if (avgScoreEl) avgScoreEl.textContent = "5.0";
        if (totalRevEl) totalRevEl.textContent = "Berdasarkan 0 Ulasan";
        if (countNumEl) countNumEl.textContent = "0";

        for (let i = 1; i <= 5; i++) {
            const bar = document.getElementById(`bar-${i}`);
            const pct = document.getElementById(`pct-${i}`);
            if (bar) bar.style.width = "0%";
            if (pct) pct.textContent = "0%";
        }
        return;
    }

    if (emptyMsg) emptyMsg.style.display = 'none';

    let sum = 0;
    const counts = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };
    container.innerHTML = '';

    userReviewsList.forEach(rev => {
        const score = parseInt(rev.rating, 10) || 5;
        sum += score;
        if (counts[score] !== undefined) counts[score]++;

        let starsHtml = '';
        for (let s = 1; s <= 5; s++) {
            if (s <= score) {
                starsHtml += `<i class="fa-solid fa-star"></i>`;
            } else {
                starsHtml += `<i class="fa-regular fa-star" style="color:var(--teks-placeholder);"></i>`;
            }
        }

        const avatarInitial = (rev.name && rev.name.trim().length > 0)
            ? rev.name.trim().charAt(0).toUpperCase()
            : 'U';

        const card = document.createElement('div');
        card.className = 'review-card-item';
        card.innerHTML = `
            <div class="review-user-header">
                <div class="review-avatar">${avatarInitial}</div>
                <div class="review-user-meta">
                    <h4>${escapeHtml(rev.name)} <i class="fa-solid fa-circle-check verified-badge" title="Pembeli Disahkan"></i></h4>
                    <p class="review-time">${escapeHtml(rev.time || 'Disahkan')}</p>
                </div>
            </div>
            <div class="review-stars">${starsHtml}</div>
            <p class="review-text-body">${escapeHtml(rev.comment)}</p>
            <div class="review-service-tag">${escapeHtml(rev.serviceTag || CAT_GIFT_ITEM)}</div>
        `;
        container.appendChild(card);
    });

    const total = userReviewsList.length;
    const avg = (sum / total).toFixed(1);

    if (avgScoreEl) avgScoreEl.textContent = avg;
    if (totalRevEl) totalRevEl.textContent = `Berdasarkan ${total} Ulasan`;
    if (countNumEl) countNumEl.textContent = total;

    for (let r = 1; r <= 5; r++) {
        const percentage = Math.round(((counts[r] || 0) / total) * 100);
        const bar = document.getElementById(`bar-${r}`);
        const pct = document.getElementById(`pct-${r}`);
        if (bar) bar.style.width = percentage + "%";
        if (pct) pct.textContent = percentage + "%";
    }
}

function handleReviewSubmit(e) {
    if (e && e.preventDefault) e.preventDefault();

    const nameInput = document.getElementById('reviewName');
    const textInput = document.getElementById('reviewText');
    if (!nameInput || !textInput) return;

    const name = nameInput.value.trim();
    const comment = textInput.value.trim();

    if (!name || !comment) {
        showNotification("Sila lengkapkan nama dan teks ulasan anda!");
        return;
    }

    const currentTag = selectedProductName !== "" ? selectedProductName : CAT_GIFT_ITEM;

    const newReview = {
        name: name,
        comment: comment,
        rating: selectedReviewRating,
        serviceTag: currentTag,
        time: "Baru sahaja"
    };

    userReviewsList.unshift(newReview);
    try {
        localStorage.setItem('azzstore_gift_item_user_reviews', JSON.stringify(userReviewsList));
    } catch (err) {
        console.error("Local storage error:", err);
    }

    nameInput.value = '';
    textInput.value = '';
    setReviewRating(5);
    loadSavedReviews();
    showNotification("Ulasan anda berjaya dihantar! Terima kasih.", true);
}

/* ========================================================
   9. LIVE SEARCH GAME & SERVIS
   ======================================================== */
function handleSearchClick(productName, event) {
    const searchDropdown = document.getElementById('searchDropdown');
    const searchInput = document.getElementById('searchInput');
    const searchBtnIcon = document.getElementById('searchBtnIcon');

    if (productName === "Gift Item Mobile Legends" || productName === "Gift Items Mobile Legends") {
        if (event) event.preventDefault();
        if (searchDropdown) searchDropdown.style.display = "none";
        if (searchInput) searchInput.value = "";
        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass";
        document.getElementById('section-order')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showNotification("Menonjolkan Kategori: Gift Item MLBB", true);
    }
}

function handleSearchIconClick() {
    const searchInput = document.getElementById('searchInput');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchBtnIcon = document.getElementById('searchBtnIcon');
    if (!searchInput) return;

    if (searchBtnIcon && searchBtnIcon.classList.contains('fa-xmark')) {
        searchInput.value = "";
        if (searchDropdown) searchDropdown.style.display = "none";
        searchBtnIcon.className = "fa-solid fa-magnifying-glass";
    } else {
        searchInput.focus();
    }
}

/* ========================================================
   10. INISIALISASI PADA DOMContentLoaded
   ======================================================== */
document.addEventListener('DOMContentLoaded', () => {
    // Muatkan tema pilihan
    const savedTheme = localStorage.getItem('azzstore_theme');
    const themeText = document.getElementById('themeText');
    if (savedTheme === 'light') {
        document.body.classList.add('light-mode');
        if (themeText) themeText.textContent = "Dark Mode";
    } else {
        document.body.classList.remove('light-mode');
        if (themeText) themeText.textContent = "Light Mode";
    }

    // Bina kad order dinamik
    if (!document.querySelector('.maintenance-container')) {
        renderOrderGrid();
    }
    updateStickyDisplay();

    // Muatkan ulasan pelanggan
    loadSavedReviews();

    // Buka popup nota penting secara automatik pada lawatan pertama
    openModal();

    // Sediakan carian live
    const searchInput = document.getElementById('searchInput');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchBtnIcon = document.getElementById('searchBtnIcon');

    if (searchInput && searchDropdown && searchBtnIcon) {
        searchInput.addEventListener('input', function() {
            const keyword = this.value.trim().toLowerCase();

            if (keyword.length === 0) {
                searchDropdown.style.display = "none";
                searchBtnIcon.className = "fa-solid fa-magnifying-glass";
                return;
            }

            searchBtnIcon.className = "fa-solid fa-xmark";

            const hasilTapis = productDatabase.filter(produk => {
                return (produk.nama && produk.nama.toLowerCase().includes(keyword)) ||
                       (produk.subtext && produk.subtext.toLowerCase().includes(keyword));
            });

            if (hasilTapis.length > 0) {
                let htmlKandungan = '';
                hasilTapis.forEach(item => {
                    let subtext = item.subtext || "Jasa MLBB";
                    const isSelf = item.nama.includes("Gift Item");
                    const targetHref = isSelf ? "gift-item.php" : item.url;
                    const addZoomClass = (item.nama.includes("Starlight") || item.nama.includes("Sewa Squad")) ? 'img-zoom-custom' : '';

                    htmlKandungan += `
                        <a href="${targetHref}" class="search-result-item" onclick="handleSearchClick('${escapeHtml(item.nama)}', event)">
                            <div style="width: 42px; height: 42px; border-radius: 8px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.2);">
                                <img src="${item.img}" class="${addZoomClass}" alt="${escapeHtml(item.nama)}" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            <div class="search-result-info">
                                <h4>${escapeHtml(item.nama)}</h4>
                                <p>(${escapeHtml(subtext)})</p>
                            </div>
                        </a>
                    `;
                });
                searchDropdown.innerHTML = htmlKandungan;
                searchDropdown.style.display = "block";
            } else {
                searchDropdown.innerHTML = `<div style="padding: 16px; text-align: center; color: var(--teks-pudar); font-size: 13px;">Tiada padanan dijumpai</div>`;
                searchDropdown.style.display = "block";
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

    // Animasi Footer Marquee Carousel Pembayaran
    const grid = document.getElementById('paymentGrid');
    const wrapper = document.getElementById('paymentWrapper');
    if (grid && wrapper) {
        const originalContent = grid.innerHTML;
        grid.innerHTML = originalContent + originalContent;

        let speed = 0.8;
        let isPaused = false;
        let positionX = 0;

        wrapper.addEventListener('mouseenter', () => isPaused = true);
        wrapper.addEventListener('mouseleave', () => isPaused = false);
        wrapper.addEventListener('touchstart', () => isPaused = true, { passive: true });
        wrapper.addEventListener('touchend', () => isPaused = false, { passive: true });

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
});
