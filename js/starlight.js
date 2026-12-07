/**
 * Azzstore - starlight.js
 * Logik Interaksi Halaman Jasa Gift Starlight & Penghantaran Pesanan ke DB
 */

let selectedProductPrice = 0;
let selectedProductName = "";
let selectedPaymentName = "";
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout; 
let currentCreatedOrderData = null;

// Memuatkan senarai ulasan dari LocalStorage
let userReviewsList = JSON.parse(localStorage.getItem('azzstore_starlight_user_reviews')) || [];

document.addEventListener('DOMContentLoaded', function () {
    window.scrollTo({ top: 0, left: 0, behavior: 'instant' }); 
    openModal();
    
    const stickyBar = document.getElementById('stickyBottomBar');
    if (stickyBar) stickyBar.classList.remove('show-bar');
    
    loadSavedReviews();
    initStarlightPaymentMarquee();
    initStarlightSearch();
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

function openOrderSuccessModal() {
    const modal = document.getElementById('orderSuccessModal');
    if (modal) modal.classList.remove('hidden');
}

function closeOrderSuccessModal() {
    const modal = document.getElementById('orderSuccessModal');
    if (modal) modal.classList.add('hidden');
}

/* ========================================================
   2. PILIHAN ORDER, HARGA & STICKY BOTTOM BAR
   ======================================================== */
function updateStickyDisplay() {
    const barElement = document.getElementById('stickyBottomBar');
    const priceDisplay = document.getElementById('stickyPriceDisplay');
    const orderDisplay = document.getElementById('stickyOrderDisplay');
    const paymentDisplay = document.getElementById('stickyPaymentDisplay');

    if (!barElement || !priceDisplay || !orderDisplay) return;

    const isMaintenance = document.querySelector('.maintenance-container') !== null;
    if (isMaintenance) {
        barElement.classList.add('show-bar');
        priceDisplay.textContent = "RM 0.00";
        orderDisplay.textContent = "Produk Dalam Gangguan (Belum Pilih Order)";
        if (paymentDisplay) paymentDisplay.textContent = "Sila hubungi WhatsApp Admin";
        return;
    }

    if (selectedProductName !== "") {
        barElement.classList.add('show-bar');
        let totalCost = (selectedProductPrice * currentQuantity).toFixed(2);
        priceDisplay.textContent = "RM " + totalCost;
        orderDisplay.textContent = selectedProductName + " (x" + currentQuantity + ")";
    } else {
        barElement.classList.remove('show-bar');
        priceDisplay.textContent = "RM 0.00";
        orderDisplay.textContent = "Sila pilih order starlight";
    }

    if (paymentDisplay) {
        if (selectedPaymentName !== "") {
            paymentDisplay.textContent = "via " + selectedPaymentName;
        } else {
            paymentDisplay.textContent = ""; 
        }
    }
}

function selectOrder(element) {
    if (element.classList.contains('selected')) {
        element.classList.remove('selected'); 
        selectedProductPrice = 0;
        selectedProductName = "";
    } else {
        const cards = document.querySelectorAll('.order-card');
        cards.forEach(card => card.classList.remove('selected'));
        
        element.classList.add('selected'); 
        selectedProductPrice = parseFloat(element.getAttribute('data-price')) || 0;
        selectedProductName = element.getAttribute('data-title') || "";
    }
    updateStickyDisplay();
}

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
        const textElem = element.querySelector('.sub-pay-text');
        selectedPaymentName = textElem ? textElem.textContent.trim() : "";
    } 
    updateStickyDisplay();
}

function increaseQuantity() {
    currentQuantity++;
    const quantityDisplay = document.getElementById('quantityDisplay');
    if (quantityDisplay) quantityDisplay.textContent = currentQuantity;
    updateStickyDisplay();
}

function decreaseQuantity() {
    if (currentQuantity > 1) {
        currentQuantity--;
        const quantityDisplay = document.getElementById('quantityDisplay');
        if (quantityDisplay) quantityDisplay.textContent = currentQuantity;
        updateStickyDisplay();
    }
}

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
    notifTimeout = setTimeout(() => { box.style.display = 'none'; }, 2600);
}

/* ========================================================
   3. PENGESAHAN MAKLUMAT SEBELUM BAYAR (CHECKOUT)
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

    const userId = document.getElementById('userId').value.trim();
    const serverId = document.getElementById('serverId').value.trim();
    const nickname = document.getElementById('nickname').value.trim();
    const kategoriStarlightElem = document.getElementById('kategoriStarlight');
    const kategoriStarlight = kategoriStarlightElem ? kategoriStarlightElem.value : "";
    const whatsappNumber = document.getElementById('whatsappNumber').value.trim();

    if (userId === "" || serverId === "") {
        showNotification("Sila isi User ID dan Server dengan lengkap!");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' }); 
        return;
    }
    if (nickname === "") {
        showNotification("Sila isi NickName akaun anda");
        const sec = document.getElementById('section-akaun');
        if (sec) sec.scrollIntoView({ behavior: 'smooth' }); 
        return;
    }
    if (kategoriStarlight === "") {
        showNotification("Sila pilih Pilihan Kategori Starlight terlebih dahulu!");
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
    let orderDataString = userId + "|" + serverId + "|" + selectedProductName + " x" + currentQuantity;

    // Paparkan data pada jadual modal konfirmasi
    document.getElementById('c-userid').textContent = userId;
    document.getElementById('c-server').textContent = serverId;
    document.getElementById('c-order').textContent = selectedProductName + " (x" + currentQuantity + ")";
    document.getElementById('c-data').textContent = orderDataString;

    document.getElementById('c2-title').textContent = selectedProductName + " x" + currentQuantity;
    document.getElementById('c2-price-top').textContent = totalAmount;
    
    document.getElementById('c2-payment').textContent = selectedPaymentName;
    document.getElementById('c2-harga').textContent = "RM " + totalAmount;
    document.getElementById('c2-kontak').textContent = whatsappNumber;
    document.getElementById('c2-total-mid').textContent = "RM " + totalAmount;
    
    document.getElementById('c2-pay-logo-text').innerHTML = '<i class="fa-solid fa-wallet"></i> ' + selectedPaymentName;
    document.getElementById('c2-big-price').textContent = "RM " + totalAmount;

    openConfirmModal();
}

/* ========================================================
   4. SIMPAN PESANAN KE DALAM DATABASE (TERUSKAN PEMBAYARAN)
   ======================================================== */
function processFinalPayment() {
    if (typeof requireLoginOrPrompt === 'function') {
        if (!requireLoginOrPrompt("Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!")) {
            return;
        }
    }

    const btn = document.querySelector('.btn-selesaikan-new');
    const originalBtnText = btn ? btn.innerHTML : '';

    const userId = document.getElementById('userId').value.trim();
    const serverId = document.getElementById('serverId').value.trim();
    const nickname = document.getElementById('nickname').value.trim();
    const kategoriStarlightElem = document.getElementById('kategoriStarlight');
    const kategoriStarlight = kategoriStarlightElem ? kategoriStarlightElem.options[kategoriStarlightElem.selectedIndex].text : "";
    const whatsappNumber = document.getElementById('whatsappNumber').value.trim();
    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const orderDataString = userId + "|" + serverId + "|" + selectedProductName + " x" + currentQuantity;

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan Pesanan...';
    }

    const payload = {
        action: 'create_order',
        user_id: userId,
        server_id: serverId,
        nickname: nickname,
        kategori: kategoriStarlight,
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
            const resDataBox = document.getElementById('succDataBox');
            const resService = document.getElementById('succService');
            const resPrice   = document.getElementById('succPrice');
            const btnWaAdmin = document.getElementById('succBtnWaAdmin');
            const btnCek     = document.getElementById('succBtnCek');

            if (resOrderId) resOrderId.textContent = result.order_id;
            if (resDataBox) resDataBox.textContent = result.data;
            if (resService) resService.textContent = result.service_name;
            if (resPrice)   resPrice.textContent   = "RM " + result.price;
            if (btnWaAdmin && result.whatsapp_url) btnWaAdmin.href = result.whatsapp_url;
            if (btnCek) btnCek.href = "sejarah-transaksi.php?q=" + encodeURIComponent(result.order_id);

            openOrderSuccessModal();
            showNotification("Pesanan Starlight berjaya!", true);
        } else {
            if (result.require_login && typeof openAuthModal === 'function') {
                openAuthModal();
            }
            showNotification(result.message || "Ralat semasa menyimpan pesanan.", false);
        }
    })
    .catch(err => {
        console.error("Order error:", err);
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalBtnText;
        }
        showNotification("Ralat sambungan ke pelayan! Sila cuba sebentar lagi.");
    });
}

function copyOrderDataToClipboard() {
    if (!currentCreatedOrderData || !currentCreatedOrderData.data) {
        showNotification("Tiada data pesanan untuk disalin.");
        return;
    }
    const textToCopy = `No. Pesanan: ${currentCreatedOrderData.order_id}\nData: ${currentCreatedOrderData.data}`;
    navigator.clipboard.writeText(textToCopy).then(() => {
        showNotification("Data pesanan berjaya disalin ke papan keratan!", true);
    }).catch(() => {
        showNotification("Gagal menyalin teks.");
    });
}

/* ========================================================
   5. LOGIK PENILAIAN & ULASAN PELANGGAN (LOCALSTORAGE)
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
    const sumRating = userReviewsList.reduce((acc, item) => acc + item.rating, 0);
    const avgRating = (sumRating / totalCount).toFixed(1);

    const avgScoreElem = document.getElementById('avgRatingScore');
    const reviewCountElem = document.getElementById('reviewCountNum');
    if (avgScoreElem) avgScoreElem.textContent = avgRating;
    if (reviewCountElem) reviewCountElem.textContent = totalCount;

    for (let i = 1; i <= 5; i++) {
        const countStarI = userReviewsList.filter(item => item.rating === i).length;
        const percentage = Math.round((countStarI / totalCount) * 100);
        const barElem = document.getElementById(`bar-${i}`);
        const pctElem = document.getElementById(`pct-${i}`);
        if (barElem) barElem.style.width = percentage + '%';
        if (pctElem) pctElem.textContent = percentage + '%';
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

        const initialLetter = (item.name && item.name.length > 0) ? item.name.charAt(0).toUpperCase() : 'A';

        const card = document.createElement('div');
        card.className = 'review-card-item';
        card.innerHTML = `
            <div class="review-user-header">
                <div class="review-avatar">${initialLetter}</div>
                <div class="review-user-meta">
                    <h4>${escapeHtml(item.name)} <i class="fa-solid fa-circle-check verified-badge" title="Pembeli Disahkan"></i></h4>
                    <p class="review-time">${escapeHtml(item.time || 'Disahkan')}</p>
                </div>
            </div>
            <div class="review-stars">
                ${starsHtml}
            </div>
            <p class="review-text-body">${escapeHtml(item.comment)}</p>
            <div class="review-service-tag">${escapeHtml(item.serviceTag || 'Gift Starlight MLBB')}</div>
        `;
        container.appendChild(card);
    });
}

function handleReviewSubmit(e) {
    e.preventDefault();
    const nameInput = document.getElementById('reviewName');
    const textInput = document.getElementById('reviewText');

    if (!nameInput || !textInput) return;

    const name = nameInput.value.trim();
    const comment = textInput.value.trim();

    if (!name || !comment) return;

    const currentTag = selectedProductName !== "" ? selectedProductName : "Gift Starlight MLBB";

    const newReview = {
        name: name,
        comment: comment,
        rating: selectedReviewRating,
        serviceTag: currentTag,
        time: "Baru sahaja"
    };

    userReviewsList.unshift(newReview);
    localStorage.setItem('azzstore_starlight_user_reviews', JSON.stringify(userReviewsList));

    loadSavedReviews();

    const form = document.getElementById('reviewForm');
    if (form) form.reset();
    setReviewRating(5);
    showNotification("Terima kasih! Ulasan anda telah berjaya disimpan.", true);
}

function escapeHtml(text) {
    if (!text) return '';
    return text.replace(/[&<>"']/g, function(m) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
    });
}

/* ========================================================
   6. MARQUEE PEMBAYARAN FOOTER
   ======================================================== */
function initStarlightPaymentMarquee() {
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
   7. LIVE SEARCH
   ======================================================== */
function initStarlightSearch() {
    const searchInput = document.getElementById('searchInput');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchBtnIcon = document.getElementById('searchBtnIcon');

    if (!searchInput || !searchDropdown) return;

    const products = [
        { nama: "Joki Rank Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2690.jpeg", url: "#" },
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

    searchInput.addEventListener('input', function() {
        const keyword = this.value.trim().toLowerCase();
        
        if (keyword.length === 0) {
            searchDropdown.style.display = 'none';
            searchDropdown.innerHTML = '';
            if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass"; 
            return;
        }

        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-xmark"; 

        let hasilTapis = products.filter(produk => {
            return produk.nama.toLowerCase().includes(keyword);
        });

        if (hasilTapis.length > 0) {
            let htmlKandungan = '';
            hasilTapis.forEach(item => {
                htmlKandungan += `
                    <a href="${item.url}" class="search-result-item">
                        <img src="${item.img}" alt="${item.nama}">
                        <div class="search-result-info">
                            <h4>${item.nama}</h4>
                            <p>(Jasa MLBB)</p>
                        </div>
                    </a>
                `;
            });
            searchDropdown.innerHTML = htmlKandungan;
            searchDropdown.style.display = 'block';
        } else {
            searchDropdown.innerHTML = `
                <div style="padding: 16px 20px; font-size: 14px; color: var(--teks-placeholder); text-align: center; font-weight: bold;">
                    <i class="fa-solid fa-circle-xmark"></i> Produk tidak dijumpai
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
