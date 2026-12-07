/**
 * AZZSTORE - JAVASCRIPT LOGIK LAMAN ROOM TOURNAMENT MOBILE LEGENDS
 * Mengendalikan pemilihan data room, pembayaran, pengesahan, dan tempahan
 */

const CAT_ROOM_TOURNAMENT = "Room Tournament Mobile Legends";

let selectedProductPrice = 0;
let selectedProductName = "";
let selectedProductTitle = "";
let selectedPaymentName = "";
let currentCategoryName = CAT_ROOM_TOURNAMENT;
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout = null;
let currentCreatedOrderData = null;

// Senarai ulasan pelanggan daripada LocalStorage
let userReviewsList = [];
try {
    userReviewsList = JSON.parse(localStorage.getItem('azzstore_room_tournament_user_reviews')) || [];
} catch (e) {
    userReviewsList = [];
}

// Pangkalan data carian lalai
const defaultCatalogServices = [
    { nama: "Joki Rank Mobile Legends", subtext: "Moonton", img: "https://arleta.site/interactivelink/4533/IMG_2690.jpeg", url: "joki-rank.php" },
    { nama: "Gift Item Mobile Legends", subtext: "Via Friend", img: "https://arleta.site/interactivelink/4533/IMG_2754.jpeg", url: "gift-item.php" },
    { nama: "Gift Skin Mobile Legends", subtext: "Via Friend", img: "https://arleta.site/interactivelink/4533/IMG_2761.jpeg", url: "gift-skin.php" },
    { nama: "Gift Starlight Card", subtext: "Via Friend", img: "https://arleta.site/interactivelink/4533/IMG_2751.jpeg", url: "starlight.php" },
    { nama: "Sewa Squad Verified", subtext: "Slot Squad", img: "https://arleta.site/interactivelink/4533/IMG_2757.jpeg", url: "sewa-squad.php" },
    { nama: "Joki Spin Skin & Item Limited", subtext: "Via Login", img: "https://arleta.site/interactivelink/4533/IMG_2760.jpeg", url: "joki-skin-limited.php" },
    { nama: "Diamond Via Login", subtext: "Via Login", img: "https://arleta.site/interactivelink/4533/IMG_2752.jpeg", url: "via-login.php" },
    { nama: "Room Tournament Mobile Legends", subtext: "Room MLBB", img: "https://arleta.site/interactivelink/4533/IMG_2755.jpeg", url: "room-tournament.php" },
    { nama: "Joki Rising", subtext: "Jasa MLBB", img: "https://arleta.site/interactivelink/4533/IMG_2753.jpeg", url: "joki-rising.php" },
    { nama: "Kode Redeem Mobile Legends", subtext: "Kod Segera", img: "https://arleta.site/interactivelink/4533/IMG_2759.jpeg", url: "kode-redeem.php" },
    { nama: "Jasa Profile Mobile Legends", subtext: "Populer", img: "https://arleta.site/interactivelink/4533/IMG_2756.jpeg", url: "jasa-profile.php" },
    { nama: "Joki Classic Mobile Legends", subtext: "Winrate", img: "https://arleta.site/interactivelink/4533/IMG_2749.jpeg", url: "joki-classic.php" },
    { nama: "Gift Charisma Mobile Legends", subtext: "Karisma", img: "https://arleta.site/interactivelink/4533/IMG_2750.jpeg", url: "gift-charisma.php" },
    { nama: "Jasa Callback Mobile Legends", subtext: "Jasa MLBB", img: "https://arleta.site/interactivelink/4533/IMG_2758.jpeg", url: "jasa-callback.php" },
    { nama: "Diamond Mobile Legends Malaysia", subtext: "Via Id Server", img: "https://arleta.site/interactivelink/4533/IMG_2845.jpeg", url: "#" }
];

const productDatabase = (window.AZZSTORE_PRODUCTS && window.AZZSTORE_PRODUCTS.length > 0)
    ? window.AZZSTORE_PRODUCTS
    : defaultCatalogServices;

/* ========================================================
   1. INISIALISASI & FUNGSI TEMA
   ======================================================== */
window.addEventListener('DOMContentLoaded', () => {
    // Buka Popup Cara Pembelian / Syarat & Peraturan secara automatik
    openModal();
    window.scrollTo({ top: 0, left: 0, behavior: 'instant' });

    // Laraskan tema mod gelap / terang
    const savedTheme = localStorage.getItem('azzstore_theme');
    const themeText = document.getElementById('themeText');
    if (savedTheme === 'light') {
        document.body.classList.add('light-mode');
        if (themeText) themeText.textContent = "Dark Mode";
    } else {
        document.body.classList.remove('light-mode');
        if (themeText) themeText.textContent = "Light Mode";
    }

    // Paparkan bar lekat (sticky bottom bar)
    const stickyBar = document.getElementById('stickyBottomBar');
    if (stickyBar) stickyBar.classList.remove('show-bar');
    updateStickyDisplay();

    // Muatkan ulasan pelanggan
    loadSavedReviews();

    // Sediakan carian live
    setupLiveSearch();

    // Sediakan animasi marquee kaedah pembayaran
    setupPaymentMarquee();
});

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
   2. NOTIFIKASI TOAST & MODAL NOTA PENTING
   ======================================================== */
function showNotification(message, isSuccess = false) {
    const box = document.getElementById('notificationBox');
    if (!box) return;
    box.textContent = message;
    if (isSuccess) {
        box.classList.remove('error');
        box.classList.add('success');
    } else {
        box.classList.remove('success');
        box.classList.add('error');
    }
    box.style.display = 'block';

    clearTimeout(notifTimeout);
    notifTimeout = setTimeout(() => {
        box.style.display = 'none';
    }, 2800);
}

function openModal() {
    const modal = document.getElementById('popupModal');
    if (modal) modal.classList.remove('hidden');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function closeModal() {
    const modal = document.getElementById('popupModal');
    if (modal) modal.classList.add('hidden');
}

/* ========================================================
   3. MENU SIDEBAR
   ======================================================== */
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
   4. PILIHAN PAKEJ ORDER (JIKA DIKONFIGURASIKAN)
   ======================================================== */
function selectPackage(card, title, price) {
    if (!card) return;
    const isAlreadySelected = card.classList.contains('selected') || card.classList.contains('active-package');

    if (isAlreadySelected) {
        card.classList.remove('selected', 'active-package', 'active-choice');
        selectedProductName = "";
        selectedProductTitle = "";
        selectedProductPrice = 0;
    } else {
        document.querySelectorAll('.order-selection-card').forEach(c => {
            c.classList.remove('selected', 'active-package', 'active-choice');
        });
        card.classList.add('selected', 'active-package', 'active-choice');
        selectedProductName = title;
        selectedProductTitle = title;
        selectedProductPrice = parseFloat(price) || 0;
    }

    updateStickyDisplay();
}

/* ========================================================
   5. PILIHAN KAEDAH PEMBAYARAN (ACCORDION)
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
        const textEl = element.querySelector('.sub-pay-text');
        selectedPaymentName = textEl ? textEl.textContent.trim() : "";
    }
    updateStickyDisplay();
}

/* ========================================================
   6. KUANTITI (+ / -) & BAR LEKAT (STICKY BOTTOM BAR)
   ======================================================== */
function increaseQuantity() {
    currentQuantity++;
    const qEl = document.getElementById('quantityDisplay');
    if (qEl) qEl.textContent = currentQuantity;
    updateStickyDisplay();
}

function decreaseQuantity() {
    if (currentQuantity > 1) {
        currentQuantity--;
        const qEl = document.getElementById('quantityDisplay');
        if (qEl) qEl.textContent = currentQuantity;
        updateStickyDisplay();
    }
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
   7. MODAL PENGESAHAN (CONFIRM MODAL) & CHECKOUT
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
        showNotification("⚠️ Maaf, pembayaran tidak boleh diteruskan kerana produk ini masih Dalam Gangguan. Sila hubungi WhatsApp Admin untuk urusan manual.", false);
        const secOrder = document.getElementById('section-order');
        if (secOrder) secOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    // 2. Semak jika pengguna belum memilih order
    if (!selectedProductName || selectedProductName === "" || selectedProductPrice <= 0) {
        showNotification("⚠️ Sila pilih order Room Tournament anda terlebih dahulu sebelum meneruskan pembayaran!", false);
        const secOrder = document.getElementById('section-order');
        if (secOrder) secOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    const accountId = document.getElementById('accountId') ? document.getElementById('accountId').value.trim() : "";
    const accountNickname = document.getElementById('accountNickname') ? document.getElementById('accountNickname').value.trim() : "";
    const roomTime = document.getElementById('roomTime') ? document.getElementById('roomTime').value.trim() : "";
    const roomDate = document.getElementById('roomDate') ? document.getElementById('roomDate').value.trim() : "";
    const roomBan = document.getElementById('roomBan') ? document.getElementById('roomBan').value.trim() : "";
    const whatsappNumber = document.getElementById('whatsappNumber') ? document.getElementById('whatsappNumber').value.trim() : "";

    if (accountId === "") {
        showNotification("Sila isi User ID anda dengan lengkap!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' });
        return;
    }

    if (accountNickname === "") {
        showNotification("Sila isi Nickname akaun game anda!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' });
        return;
    }

    if (!roomTime || !roomDate || !roomBan) {
        showNotification("Sila lengkapkan Waktu, Tarikh, dan Pilihan Ban (6/10 Ban)!");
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
        showNotification("Sila isi Nombor WhatsApp anda untuk tujuan pengesahan!");
        const sec = document.getElementById('section-pembeli');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' });
        return;
    }

    let totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    let productWithQty = selectedProductName + " (x" + currentQuantity + ")";
    let fullDataString = `${accountId}|${accountNickname}|${roomTime}|${roomDate}|${roomBan}|${productWithQty}`;

    const cUser = document.getElementById('c-userid');
    const cNick = document.getElementById('c-nickname');
    const cKat  = document.getElementById('c-kategori-servis');
    const cLay  = document.getElementById('c-layanan');
    const cData = document.getElementById('c-data');

    if (cUser) cUser.textContent = accountId;
    if (cNick) cNick.textContent = accountNickname;
    if (cKat)  cKat.textContent  = currentCategoryName;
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
   8. SIMPAN PESANAN KE PANGKALAN DATA (order.php)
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
    const accountNickname = document.getElementById('accountNickname') ? document.getElementById('accountNickname').value.trim() : "";
    const roomTime = document.getElementById('roomTime') ? document.getElementById('roomTime').value.trim() : "";
    const roomDate = document.getElementById('roomDate') ? document.getElementById('roomDate').value.trim() : "";
    const roomBan = document.getElementById('roomBan') ? document.getElementById('roomBan').value.trim() : "";
    const whatsappNumber = document.getElementById('whatsappNumber') ? document.getElementById('whatsappNumber').value.trim() : "";

    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const orderNameForDb = selectedProductTitle || selectedProductName;
    const productWithQty = `${selectedProductName} (x${currentQuantity})`;
    const fullDataString = `${accountId}|${accountNickname}|${roomTime}|${roomDate}|${roomBan}|${productWithQty}`;

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan Pesanan...';
    }

    fetch('order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'create_order',
            category: 'Room Tournament Mobile Legends',
            order_name: orderNameForDb,
            quantity: currentQuantity,
            price: totalAmount,
            payment_method: selectedPaymentName,
            whatsapp: whatsappNumber,
            user_id: accountId,
            nickname: accountNickname,
            room_time: roomTime,
            room_date: roomDate,
            room_ban: roomBan,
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

            showNotification("Pesanan Room Tournament berjaya!", true);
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
                     + `KAEDAH: ${currentCreatedOrderData.payment_method}\n`
                     + `DATA: ${currentCreatedOrderData.data}`;
    navigator.clipboard.writeText(textToCopy).then(() => {
        showNotification("Maklumat pesanan telah disalin ke papan keratan!", true);
    }).catch(() => {
        showNotification("Gagal menyalin maklumat pesanan.", false);
    });
}

function closeOrderSuccessModal() {
    const modal = document.getElementById('orderSuccessModal');
    if (modal) modal.classList.add('hidden');
}

/* ========================================================
   9. SISTEM ULASAN & PENILAIAN PELANGGAN (REVIEWS)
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
            <div class="review-service-tag">${escapeHtml(rev.serviceTag || CAT_ROOM_TOURNAMENT)}</div>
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

    const currentTag = selectedProductName !== "" ? selectedProductName : CAT_ROOM_TOURNAMENT;

    const newReview = {
        name: name,
        comment: comment,
        rating: selectedReviewRating,
        serviceTag: currentTag,
        time: "Baru sahaja"
    };

    userReviewsList.unshift(newReview);
    try {
        localStorage.setItem('azzstore_room_tournament_user_reviews', JSON.stringify(userReviewsList));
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
   10. SISTEM CARIAN LIVE (LIVE SEARCH)
   ======================================================== */
function setupLiveSearch() {
    const searchInput = document.getElementById('searchInput');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchBtnIcon = document.getElementById('searchBtnIcon');

    if (!searchInput || !searchDropdown) return;

    searchInput.addEventListener('input', function() {
        const keyword = this.value.trim().toLowerCase();

        if (keyword.length === 0) {
            searchDropdown.style.display = "none";
            if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass";
            return;
        }

        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-xmark";

        const hasilTapis = productDatabase.filter(produk => {
            return (produk.nama && produk.nama.toLowerCase().includes(keyword)) ||
                   (produk.subtext && produk.subtext.toLowerCase().includes(keyword));
        });

        if (hasilTapis.length > 0) {
            let htmlKandungan = '';
            hasilTapis.forEach(item => {
                let subtext = item.subtext || "Jasa MLBB";
                const isSelf = item.nama && item.nama.toLowerCase().includes("room tournament");
                const targetHref = isSelf ? "room-tournament.php" : item.url;
                const isJokiRank = (item.nama === "Joki Rank Mobile Legends");
                const addZoomClass = isJokiRank ? "search-zoom-joki" : "";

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
            searchDropdown.innerHTML = `<div style="padding: 16px; text-align: center; color: var(--teks-pudar); font-size: 13px;"><i class="fa-solid fa-circle-xmark"></i> Tiada padanan produk dijumpai</div>`;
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

function handleSearchClick(productName, event) {
    if (productName && productName.toLowerCase().includes("room tournament")) {
        if (event) event.preventDefault();
        const searchDropdown = document.getElementById('searchDropdown');
        const searchInput = document.getElementById('searchInput');
        const searchBtnIcon = document.getElementById('searchBtnIcon');

        if (searchDropdown) searchDropdown.style.display = "none";
        if (searchInput) searchInput.value = "";
        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass";

        const secOrder = document.getElementById('section-order');
        if (secOrder) secOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showNotification("Menonjolkan Kategori: Room Tournament MLBB", true);
    }
}

/* ========================================================
   11. MARQUEE KAEDAH PEMBAYARAN DI FOOTER
   ======================================================== */
function setupPaymentMarquee() {
    const grid = document.getElementById('paymentGrid');
    const wrapper = document.getElementById('paymentWrapper');
    if (!grid || !wrapper) return;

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

/* ========================================================
   12. FUNGSI UTILITI SANITASI TEKS
   ======================================================== */
function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
