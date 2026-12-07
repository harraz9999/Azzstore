/**
 * Azzstore - joki-rank.js
 * Logik Interaksi Halaman Jasa Joki Rank Mobile Legends & Penghantaran Pesanan ke DB
 */

let selectedProductPrice = 0;
let selectedProductName = "";
let selectedPaymentName = "";
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout = null; 
let currentCreatedOrderData = null;

// Memuatkan senarai ulasan dari LocalStorage khusus Joki Rank
let userReviewsList = JSON.parse(localStorage.getItem('azzstore_joki_user_reviews')) || [];

// Pangkalan Data Carian Pantas (Live Search)
const productDatabase = [
    { nama: "Joki Rank Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2690.jpeg", url: "joki-rank.php" },
    { nama: "Gift Starlight Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2751.jpeg", url: "starlight.php" },
    { nama: "Gift Item Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2754.jpeg", url: "gift-item.php" },
    { nama: "Gift Skin Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2761.jpeg", url: "gift-skin.php" },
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

document.addEventListener('DOMContentLoaded', function () {
    window.scrollTo({ top: 0, left: 0, behavior: 'instant' }); 
    openModal();
    
    updateStickyDisplay();
    
    loadSavedReviews();
    initJokiPaymentMarquee();
    initJokiSearch();
});

/* ========================================================
   1. PENGURUSAN MODAL & SIDEBAR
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

/* ========================================================
   2. TOGGLE PASSWORD VISIBILITY
   ======================================================== */
function togglePasswordVisibility() {
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('togglePasswordBtn');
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
   3. LOGIK PEMILIHAN ORDER, PEMBAYARAN & KUANTITI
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
        if (orderDisplay) orderDisplay.textContent = "Produk Dalam Gangguan (Belum Pilih Order)";
        if (paymentDisplay) {
            paymentDisplay.textContent = selectedPaymentName ? "via " + selectedPaymentName : "Sila hubungi WhatsApp Admin";
            paymentDisplay.style.display = "block";
        }
        return;
    }

    if (selectedProductName !== "") {
        barElement.classList.add('show-bar');
        let totalCost = (selectedProductPrice * currentQuantity).toFixed(2);
        
        if (priceDisplay) priceDisplay.textContent = "RM " + totalCost;
        if (orderDisplay) orderDisplay.textContent = selectedProductName + " (x" + currentQuantity + ")";
        
        if (selectedPaymentName !== "") {
            if (paymentDisplay) {
                paymentDisplay.textContent = "Bayar via: " + selectedPaymentName;
                paymentDisplay.style.display = "block";
            }
        } else {
            if (paymentDisplay) paymentDisplay.style.display = "none";
        }
    } else {
        barElement.classList.remove('show-bar');
    }
}

function selectOrder(element) {
    if (element.classList.contains('selected') || element.classList.contains('active-choice')) {
        element.classList.remove('selected', 'active-choice');
        selectedProductName = "";
        selectedProductPrice = 0;
    } else {
        document.querySelectorAll('.order-card').forEach(card => card.classList.remove('selected', 'active-choice'));
        element.classList.add('selected', 'active-choice');

        selectedProductName = element.getAttribute('data-title');
        selectedProductPrice = parseFloat(element.getAttribute('data-price'));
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
    if (element.classList.contains('active-choice') || element.classList.contains('selected')) {
        element.classList.remove('active-choice', 'selected');
        selectedPaymentName = "";
    } else {
        const allSubCards = document.querySelectorAll('.sub-payment-card');
        allSubCards.forEach(card => card.classList.remove('active-choice', 'selected'));

        element.classList.add('active-choice', 'selected');
        const paymentText = element.querySelector('.sub-pay-text');
        selectedPaymentName = paymentText ? paymentText.textContent.trim() : "";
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

/* ========================================================
   4. NOTIFIKASI TOAST / AMARAN
   ======================================================== */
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
   5. VALIDASI & SEMAKAN SEBELUM CHECKOUT (CONFIRM MODAL)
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

    const emailPhone = document.getElementById('emailPhone').value.trim();
    const passwordInput = document.getElementById('password').value.trim();
    const loginMethodElem = document.getElementById('loginMethod');
    const loginMethod = loginMethodElem ? loginMethodElem.value : "";
    const requestHero = document.getElementById('requestHero').value.trim();
    const whatsappNumber = document.getElementById('whatsappNumber').value.trim();

    if (emailPhone === "") {
        showNotification("Sila isi Email/Username/Nombor Hp dengan lengkap!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' }); 
        return;
    }
    if (passwordInput === "") {
        showNotification("Sila isi Password anda!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' }); 
        return;
    }
    if (loginMethod === "") {
        showNotification("Sila pilih kaedah Login!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' }); 
        return;
    }
    if (selectedProductName === "") {
        showNotification("Sila pilih Jenis Order anda!");
        const sec = document.getElementById('section-order');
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
    let finalRequest = requestHero === "" ? "-" : requestHero;

    // Format DATA yang tepat: emailPhone|passwordInput|loginMethod|productWithQty|finalRequest
    let orderDataString = emailPhone + "|" + passwordInput + "|" + loginMethod + "|" + productWithQty + "|" + finalRequest;

    // Paparkan data pada jadual modal konfirmasi
    const cUserId = document.getElementById('c-userid');
    const cPassword = document.getElementById('c-password');
    const cServer = document.getElementById('c-server');
    const cLayanan = document.getElementById('c-layanan');
    const cRequest = document.getElementById('c-request');
    const cData = document.getElementById('c-data');

    if (cUserId) cUserId.textContent = emailPhone;
    if (cPassword) cPassword.textContent = passwordInput; 
    if (cServer) cServer.textContent = loginMethod;
    if (cLayanan) cLayanan.textContent = productWithQty;
    if (cRequest) cRequest.textContent = finalRequest;
    if (cData) cData.textContent = orderDataString;

    const c2Title = document.getElementById('c2-title');
    const c2PriceTop = document.getElementById('c2-price-top');
    const c2Payment = document.getElementById('c2-payment');
    const c2Harga = document.getElementById('c2-harga');
    const c2Kontak = document.getElementById('c2-kontak');
    const c2TotalMid = document.getElementById('c2-total-mid');
    const c2PayLogo = document.getElementById('c2-pay-logo-text');
    const c2BigPrice = document.getElementById('c2-big-price');

    if (c2Title) c2Title.textContent = productWithQty;
    if (c2PriceTop) c2PriceTop.textContent = totalAmount;
    if (c2Payment) c2Payment.textContent = selectedPaymentName;
    if (c2Harga) c2Harga.textContent = "RM " + totalAmount;
    if (c2Kontak) c2Kontak.textContent = whatsappNumber;
    if (c2TotalMid) c2TotalMid.textContent = "RM " + totalAmount;
    if (c2PayLogo) c2PayLogo.innerHTML = '<i class="fa-solid fa-wallet"></i> ' + selectedPaymentName;
    if (c2BigPrice) c2BigPrice.textContent = "RM " + totalAmount;

    openConfirmModal();
}

/* ========================================================
   6. SIMPAN PESANAN KE DALAM DATABASE (SELESAIKAN PEMBAYARAN)
   ======================================================== */
function processFinalPayment() {
    if (typeof requireLoginOrPrompt === 'function') {
        if (!requireLoginOrPrompt("Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!")) {
            return;
        }
    }

    const btn = document.querySelector('.btn-selesaikan-new');
    const originalBtnText = btn ? btn.innerHTML : '';

    const emailPhone = document.getElementById('emailPhone').value.trim();
    const passwordInput = document.getElementById('password').value.trim();
    const loginMethodElem = document.getElementById('loginMethod');
    const loginMethod = loginMethodElem ? loginMethodElem.value : "Moonton";
    const requestHero = document.getElementById('requestHero').value.trim();
    const whatsappNumber = document.getElementById('whatsappNumber').value.trim();
    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const productWithQty = selectedProductName + " (x" + currentQuantity + ")";
    const finalRequest = requestHero === "" ? "-" : requestHero;

    // Format DATA yang tepat yang disimpan ke pangkalan data
    const orderDataString = emailPhone + "|" + passwordInput + "|" + loginMethod + "|" + productWithQty + "|" + finalRequest;

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan Pesanan...';
    }

    const payload = {
        action: 'create_order',
        category: 'Joki Rank',
        account_id: emailPhone,
        password: passwordInput,
        login_method: loginMethod,
        request_hero: finalRequest,
        order_name: selectedProductName,
        quantity: currentQuantity,
        price: totalAmount,
        payment_method: selectedPaymentName,
        whatsapp: whatsappNumber,
        order_data: orderDataString
    };

    fetch('order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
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

            // Set maklumat dalam Success Modal
            currentCreatedOrderData = result;
            const resOrderId = document.getElementById('succOrderId');
            const resService = document.getElementById('succService');
            const resPrice = document.getElementById('succPrice');
            const resDataBox = document.getElementById('succDataBox');
            const btnWaAdmin = document.getElementById('succBtnWaAdmin');
            const btnCek = document.getElementById('succBtnCek');

            if (resOrderId) resOrderId.textContent = result.order_id;
            if (resService) resService.textContent = result.service_name;
            if (resPrice) resPrice.textContent = 'RM ' + result.price;
            if (resDataBox) resDataBox.textContent = result.data;
            if (btnWaAdmin && result.whatsapp_url) btnWaAdmin.href = result.whatsapp_url;
            if (btnCek) btnCek.href = 'sejarah-transaksi.php?q=' + encodeURIComponent(result.order_id);

            // Buka Modal Kejayaan
            const successModal = document.getElementById('orderSuccessModal');
            if (successModal) successModal.classList.remove('hidden');

            showNotification("Pesanan Joki Rank berjaya!", true);

            // Kosongkan kata laluan untuk perlindungan keselamatan pengguna
            const passField = document.getElementById('password');
            if (passField) passField.value = '';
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

// Salin maklumat pesanan ke papan keratan (clipboard)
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
   7. TEMA GELAP / TERANG (DARK / LIGHT MODE)
   ======================================================== */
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

// Terapkan pilihan tema disimpan
(function applyPersistedTheme() {
    const savedTheme = localStorage.getItem('azzstore_theme');
    if (savedTheme === 'light') {
        document.body.classList.add('light-mode');
        const themeText = document.getElementById('themeText');
        if (themeText) themeText.textContent = "Dark Mode";
    }
})();

/* ========================================================
   8. SISTEM ULASAN & PENILAIAN PELANGGAN (REVIEWS)
   ======================================================== */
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

function loadSavedReviews() {
    const container = document.getElementById('reviewsContainer');
    const emptyMsg = document.getElementById('emptyReviewMsg');
    const avgScore = document.getElementById('avgRatingScore');
    const reviewCountNum = document.getElementById('reviewCountNum');
    
    if (!container) return;

    if (userReviewsList.length === 0) {
        if (emptyMsg) emptyMsg.style.display = 'block';
        if (avgScore) avgScore.textContent = '0.0';
        if (reviewCountNum) reviewCountNum.textContent = '0';
        for (let i = 1; i <= 5; i++) {
            const bar = document.getElementById(`bar-${i}`);
            const pct = document.getElementById(`pct-${i}`);
            if (bar) bar.style.width = '0%';
            if (pct) pct.textContent = '0%';
        }
        return;
    }

    if (emptyMsg) emptyMsg.style.display = 'none';

    let totalScore = 0;
    let counts = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };

    container.innerHTML = '';

    // Paparkan ulasan bermula daripada yang terbaharu
    userReviewsList.slice().reverse().forEach(rev => {
        totalScore += rev.rating;
        counts[rev.rating]++;

        let starsHtml = '';
        for (let s = 1; s <= 5; s++) {
            starsHtml += s <= rev.rating 
                ? '<i class="fa-solid fa-star"></i>' 
                : '<i class="fa-regular fa-star" style="color:var(--teks-tab-inactive);"></i>';
        }

        const reviewCard = document.createElement('div');
        reviewCard.className = 'review-card-item';
        reviewCard.innerHTML = `
            <div class="review-header-flex">
                <div class="review-user-name">${escapeHtml(rev.name)}</div>
                <div class="review-date-text">${escapeHtml(rev.date)}</div>
            </div>
            <div class="review-stars-display">${starsHtml}</div>
            <div class="review-comment-text">${escapeHtml(rev.comment)}</div>
        `;
        container.appendChild(reviewCard);
    });

    const totalReviews = userReviewsList.length;
    const average = (totalScore / totalReviews).toFixed(1);
    
    if (avgScore) avgScore.textContent = average;
    if (reviewCountNum) reviewCountNum.textContent = totalReviews;

    for (let i = 1; i <= 5; i++) {
        const percent = Math.round((counts[i] / totalReviews) * 100);
        const bar = document.getElementById(`bar-${i}`);
        const pct = document.getElementById(`pct-${i}`);
        if (bar) bar.style.width = percent + '%';
        if (pct) pct.textContent = percent + '%';
    }
}

function handleReviewSubmit(e) {
    e.preventDefault();
    const nameInput = document.getElementById('reviewName');
    const textInput = document.getElementById('reviewText');

    const name = nameInput ? nameInput.value.trim() : '';
    const comment = textInput ? textInput.value.trim() : '';

    if (!name || !comment) {
        showNotification("Sila isi nama dan ulasan anda!");
        return;
    }

    const today = new Date();
    const dateFormatted = today.toLocaleDateString('ms-MY', { day: 'numeric', month: 'short', year: 'numeric' });

    const newReview = {
        name: name,
        rating: selectedReviewRating,
        comment: comment,
        date: dateFormatted
    };

    userReviewsList.push(newReview);
    localStorage.setItem('azzstore_joki_user_reviews', JSON.stringify(userReviewsList));

    if (nameInput) nameInput.value = '';
    if (textInput) textInput.value = '';
    setReviewRating(5);

    loadSavedReviews();
    showNotification("Terima kasih! Ulasan anda berjaya diterbitkan.", true);
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}

/* ========================================================
   9. CARIAN PANTAS (LIVE SEARCH)
   ======================================================== */
function initJokiSearch() {
    const searchInput = document.getElementById('searchInput');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchBtnIcon = document.getElementById('searchBtnIcon');

    if (!searchInput || !searchDropdown) return;

    searchInput.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        
        if (query.length === 0) {
            searchDropdown.style.display = 'none';
            searchDropdown.innerHTML = '';
            if (searchBtnIcon) {
                searchBtnIcon.className = "fa-solid fa-magnifying-glass";
                searchBtnIcon.style.color = "";
            }
            return;
        }

        const filtered = productDatabase.filter(item => item.nama.toLowerCase().includes(query));

        if (filtered.length > 0) {
            let html = '';
            filtered.forEach(item => {
                html += `
                    <div class="search-item" onclick="handleSearchClick('${escapeHtml(item.nama)}', '${item.url}', event)">
                        <img src="${item.img}" alt="${escapeHtml(item.nama)}">
                        <span>${escapeHtml(item.nama)}</span>
                    </div>
                `;
            });
            searchDropdown.innerHTML = html;
            searchDropdown.style.display = 'block';

            if (searchBtnIcon) {
                searchBtnIcon.className = "fa-solid fa-circle-check";
                searchBtnIcon.style.color = "var(--color-success)";
            }
        } else {
            searchDropdown.innerHTML = '<div class="no-result">Tiada produk ditemui</div>';
            searchDropdown.style.display = 'block';

            if (searchBtnIcon) {
                searchBtnIcon.className = "fa-solid fa-circle-xmark";
                searchBtnIcon.style.color = "var(--color-error)";
            }
        }
    });

    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
            searchDropdown.style.display = 'none';
        }
    });
}

function handleSearchIconClick() {
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;
    const query = searchInput.value.trim().toLowerCase();
    
    if (query === "") {
        showNotification("Sila taip nama produk yang dicari");
        searchInput.focus();
        return;
    }

    const matched = productDatabase.find(item => item.nama.toLowerCase().includes(query));
    if (matched && matched.url && matched.url !== "#") {
        window.location.href = matched.url;
    } else {
        showNotification("Produk \"" + query + "\" sedang diproses atau tiada dalam pangkalan data.");
    }
}

function handleSearchClick(productName, url, event) {
    if (event) event.stopPropagation();
    const searchDropdown = document.getElementById('searchDropdown');
    if (searchDropdown) searchDropdown.style.display = 'none';

    if (url && url !== "#") {
        window.location.href = url;
    } else {
        showNotification("Produk: " + productName + " (Akan datang tidak lama lagi!)");
    }
}

/* ========================================================
   10. ANIMASI CAROUSEL / MARQUEE PEMBAYARAN FOOTER
   ======================================================== */
function initJokiPaymentMarquee() {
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
