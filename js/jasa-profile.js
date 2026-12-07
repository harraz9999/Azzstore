/* ==========================================================================
   LOGIK JAVASCRIPT HALAMAN JASA PROFILE MLBB - AZZSTORE
   Menyokong Pakej Dinamik Admin, Live Search Database, Order ke order.php,
   Tema Gelap/Terang (localStorage), Modal Kejayaan & Ulasan Pelanggan
   ========================================================================== */

const fallbackCategoryData = {
    "View Album": [
        { title: "View Album - 10000 View", display_title: "10000 View", price: 6.50, original_price: null },
        { title: "View Album - 20000 View", display_title: "20000 View", price: 13.00, original_price: null },
        { title: "View Album - 50000 View", display_title: "50000 View", price: 29.00, original_price: null },
        { title: "View Album - 100000 View", display_title: "100000 View", price: 58.00, original_price: null }
    ],
    "Like Profil": [
        { title: "Like Profil - 500 Like", display_title: "500 Like", price: 10.00, original_price: null },
        { title: "Like Profil - 1000 Like", display_title: "1000 Like", price: 15.00, original_price: null },
        { title: "Like Profil - 2000 Like", display_title: "2000 Like", price: 30.00, original_price: null },
        { title: "Like Profil - 5000 Like", display_title: "5000 Like", price: 65.00, original_price: null },
        { title: "Like Profil - 10000 Like", display_title: "10000 Like", price: 125.00, original_price: null },
        { title: "Like Profil - 20000 Like", display_title: "20000 Like", price: 230.00, original_price: null }
    ],
    "Love Album": [
        { title: "Love Album - 500 Love", display_title: "500 Love", price: 10.00, original_price: null },
        { title: "Love Album - 1000 Love", display_title: "1000 Love", price: 15.00, original_price: null },
        { title: "Love Album - 2000 Love", display_title: "2000 Love", price: 30.00, original_price: null },
        { title: "Love Album - 5000 Love", display_title: "5000 Love", price: 65.00, original_price: null },
        { title: "Love Album - 10000 Love", display_title: "10000 Love", price: 125.00, original_price: null },
        { title: "Love Album - 20000 Love", display_title: "20000 Love", price: 230.00, original_price: null }
    ],
    "Follower": [
        { title: "Follower - 500 Follower", display_title: "500 Follower", price: 15.00, original_price: null },
        { title: "Follower - 1000 Follower", display_title: "1000 Follower", price: 30.00, original_price: null }
    ],
    "Komen Album": [
        { title: "Komen Album - 1000 Komen", display_title: "1000 Komen", price: 13.50, original_price: null },
        { title: "Komen Album - 2000 Komen", display_title: "2000 Komen", price: 27.00, original_price: null }
    ]
};

function detectPackageCategory(title, displayTitle) {
    const text = (String(title || '') + ' ' + String(displayTitle || '')).toLowerCase();
    if (text.includes('view')) return 'View Album';
    if (text.includes('like')) return 'Like Profil';
    if (text.includes('love')) return 'Love Album';
    if (text.includes('follower')) return 'Follower';
    if (text.includes('komen')) return 'Komen Album';
    return 'View Album';
}

const customProfileCategories = [];

const customProfileCategoryIcons = {};

function buildCategoryData() {
    const dbPackages = Array.isArray(window.JASA_PROFILE_PACKAGES) ? window.JASA_PROFILE_PACKAGES : [];
    const builtIn = ["View Album", "Like Profil", "Love Album", "Follower", "Komen Album"];
    if (dbPackages.length === 0) {
        return {
            "View Album": [],
            "Like Profil": [],
            "Love Album": [],
            "Follower": [],
            "Komen Album": []
        };
    }

    const grouped = {
        "View Album": [],
        "Like Profil": [],
        "Love Album": [],
        "Follower": [],
        "Komen Album": []
    };

    dbPackages.forEach(pkg => {
        const rawSub = String(pkg.sub_category || '').trim();
        const rawIcon = String(pkg.sub_category_icon || '').trim();
        let cat = '';
        if (rawSub !== '') {
            const matched = builtIn.find(b => b.toLowerCase() === rawSub.toLowerCase());
            cat = matched || rawSub;
            if (!matched) {
                if (!customProfileCategories.includes(cat)) {
                    customProfileCategories.push(cat);
                }
                if (rawIcon && !customProfileCategoryIcons[cat]) {
                    customProfileCategoryIcons[cat] = rawIcon;
                }
            }
        } else {
            cat = detectPackageCategory(pkg.title, pkg.display_title);
        }
        if (!grouped[cat]) grouped[cat] = [];
        const orig = pkg.original_price !== null && pkg.original_price !== undefined && pkg.original_price !== ''
            ? parseFloat(pkg.original_price)
            : null;
        grouped[cat].push({
            title: pkg.title || pkg.display_title || '',
            display_title: pkg.display_title || pkg.title || '',
            price: parseFloat(pkg.price || 0),
            original_price: (orig && orig > parseFloat(pkg.price || 0)) ? orig : null
        });
    });

    return grouped;
}

function renderCustomProfileCategoryButtons() {
    if (customProfileCategories.length === 0) return;
    const track = document.getElementById('categoryScrollContainer') || document.querySelector('.category-scroll-container');
    if (!track) return;
    customProfileCategories.forEach(catName => {
        const btn = document.createElement('div');
        btn.className = 'category-item-btn';
        btn.onclick = function() { switchCategory(this, catName); };
        const ic = customProfileCategoryIcons[catName] || '';
        const iconInner = !ic
            ? '<i class="fa-solid fa-tags"></i>'
            : (ic.startsWith('fa-') ? `<i class="${escapeHtml(ic)}"></i>` : `<img src="${escapeHtml(ic)}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">`);
        btn.innerHTML = `<div class="category-circle-icon" style="overflow:hidden;">${iconInner}</div><p class="category-item-title">${escapeHtml(catName)}</p>`;
        track.appendChild(btn);
    });
}

const categoryData = buildCategoryData();

const fallbackProductDatabase = [
    { nama: "Joki Rank Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2690.jpeg", url: "joki-rank.php", subtext: "Jasa MLBB" },
    { nama: "Gift Item Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2754.jpeg", url: "gift-item.php", subtext: "Jasa MLBB" },
    { nama: "Gift Skin Mobile Legends", img: "https://arleta.site/interactivelink/4533/IMG_2761.jpeg", url: "gift-skin.php", subtext: "Jasa MLBB" },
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

let selectedProductPrice = 0;
let selectedProductName = "";
let selectedProductTitle = "";
let selectedPaymentName = "";
let currentCategoryName = "View Album";
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout;
let currentCreatedOrderData = null;

let userReviewsList = [];
try {
    userReviewsList = JSON.parse(localStorage.getItem('azzstore_profile_user_reviews')) || [];
} catch (e) {
    userReviewsList = [];
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text == null ? '' : String(text);
    return div.innerHTML;
}

function getFormattedProductName(withQty) {
    if (!selectedProductName) return "";
    const full = selectedProductTitle || selectedProductName;
    const base = full.toLowerCase().includes(currentCategoryName.toLowerCase())
        ? full
        : (currentCategoryName + " - " + selectedProductName);
    return withQty ? `${base} (x${currentQuantity})` : base;
}

/* ========================================================
   1. KAWALAN MODAL & SIDEBAR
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
   2. KATEGORI SLIDER & PILIHAN PAKEJ
   ======================================================== */
function scrollCategory(direction) {
    const container = document.getElementById('categoryScrollContainer');
    if (!container) return;
    const scrollAmount = 180;
    container.scrollBy({ left: direction === 'left' ? -scrollAmount : scrollAmount, behavior: 'smooth' });
}

function renderOrderGrid(category) {
    if (document.querySelector('.maintenance-container') !== null) return;
    const gridContainer = document.getElementById('mainOrderGrid');
    if (!gridContainer) return;
    gridContainer.innerHTML = "";

    const products = categoryData[category] || [];
    if (products.length === 0) {
        gridContainer.innerHTML = `
            <div class="empty-review-box" style="grid-column: 1 / -1; padding: 25px 16px;">
                <i class="fa-solid fa-box-open" style="font-size: 26px;"></i>
                <div>Tiada pakej aktif buat masa ini bagi kategori ${escapeHtml(category)}.</div>
            </div>
        `;
        return;
    }

    products.forEach(product => {
        const priceNum = parseFloat(product.price || 0);
        const origNum = product.original_price ? parseFloat(product.original_price) : null;

        const card = document.createElement('div');
        card.className = 'order-card';
        card.setAttribute('data-title', product.display_title || product.title);
        card.setAttribute('data-full-title', product.title || product.display_title);
        card.setAttribute('data-price', priceNum.toFixed(2));
        card.onclick = function() { selectOrder(this); };

        const origHtml = (origNum && origNum > priceNum)
            ? `<span class="original-price">RM ${origNum.toFixed(2)}</span>`
            : '';

        card.innerHTML = `
            <div class="order-selected-badge">Dipilih</div>
            <h3 class="order-item-title">${escapeHtml(product.display_title || product.title)}</h3>
            <div class="price-container">
                ${origHtml}
                <span class="current-price">RM ${priceNum.toFixed(2)}</span>
            </div>
        `;
        gridContainer.appendChild(card);
    });
}

function switchCategory(element, categoryName) {
    document.querySelectorAll('.category-item-btn').forEach(cat => cat.classList.remove('active-cat'));
    if (element) element.classList.add('active-cat');
    currentCategoryName = categoryName;

    selectedProductPrice = 0;
    selectedProductName = "";
    selectedProductTitle = "";

    renderOrderGrid(categoryName);
    updateStickyDisplay();
}

function selectOrder(element) {
    if (element.classList.contains('selected')) {
        element.classList.remove('selected');
        selectedProductPrice = 0;
        selectedProductName = "";
        selectedProductTitle = "";
    } else {
        document.querySelectorAll('.order-card').forEach(card => card.classList.remove('selected'));
        element.classList.add('selected');
        selectedProductPrice = parseFloat(element.getAttribute('data-price'));
        selectedProductName = element.getAttribute('data-title');
        selectedProductTitle = element.getAttribute('data-full-title') || selectedProductName;
    }
    updateStickyDisplay();
}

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
            paymentDisplay.textContent = selectedPaymentName !== "" ? ("via " + selectedPaymentName) : "Sila hubungi WhatsApp Admin";
        }
        return;
    }

    if (selectedProductName !== "") {
        barElement.classList.add('show-bar');
        const totalCost = (selectedProductPrice * currentQuantity).toFixed(2);
        if (priceDisplay) priceDisplay.textContent = "RM " + totalCost;
        if (orderDisplay) orderDisplay.textContent = getFormattedProductName(true);
    } else {
        barElement.classList.remove('show-bar');
        if (priceDisplay) priceDisplay.textContent = "RM 0.00";
        if (orderDisplay) orderDisplay.textContent = "Sila pilih order";
    }

    if (paymentDisplay) {
        paymentDisplay.textContent = selectedPaymentName !== "" ? ("via " + selectedPaymentName) : "";
    }
}

/* ========================================================
   3. KAEDAH PEMBAYARAN & KUANTITI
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

function increaseQuantity() {
    currentQuantity++;
    const el = document.getElementById('quantityDisplay');
    if (el) el.textContent = currentQuantity;
    updateStickyDisplay();
}

function decreaseQuantity() {
    if (currentQuantity > 1) {
        currentQuantity--;
        const el = document.getElementById('quantityDisplay');
        if (el) el.textContent = currentQuantity;
        updateStickyDisplay();
    }
}

/* ========================================================
   4. NOTIFIKASI & VALIDASI CHECKOUT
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
    }, 3000);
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

    const isMaintenance = document.querySelector('.maintenance-container') !== null;
    if (isMaintenance) {
        showNotification("⚠️ Maaf, pembayaran tidak boleh diteruskan kerana produk ini masih Dalam Gangguan. Sila hubungi WhatsApp Admin untuk urusan manual.", false);
        const sec = document.getElementById('section-order');
        if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    const accountId = document.getElementById('accountId').value.trim();
    const accountNickname = document.getElementById('accountNickname').value.trim();
    const additionalOption = document.getElementById('additionalOption').value;
    const whatsappNumber = document.getElementById('whatsappNumber').value.trim();

    if (accountId === "") {
        showNotification("Sila isi User ID dengan lengkap!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (accountNickname === "") {
        showNotification("Sila isi Nickname anda!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (!additionalOption || additionalOption === "") {
        showNotification("Sila pilih data Tambahan!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (selectedProductName === "") {
        showNotification("Sila pilih Jenis Order anda!");
        document.getElementById('section-order').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (selectedPaymentName === "") {
        showNotification("Sila pilih Kaedah Pembayaran anda!");
        document.getElementById('section-pembayaran').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (whatsappNumber === "") {
        showNotification("Sila isi Nombor WhatsApp anda!");
        document.getElementById('section-pembeli').scrollIntoView({ behavior: 'smooth' });
        return;
    }

    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const productWithQty = getFormattedProductName(true);

    document.getElementById('c-userid').textContent = accountId;
    document.getElementById('c-nickname').textContent = accountNickname;
    document.getElementById('c-tambahan').textContent = additionalOption;
    document.getElementById('c-pakej-baru').textContent = productWithQty;

    document.getElementById('c-data').textContent = `${accountId} | ${accountNickname} | ${additionalOption} | ${productWithQty}`;

    document.getElementById('c2-title').textContent = productWithQty;
    document.getElementById('c2-price-top').textContent = totalAmount;

    document.getElementById('c2-payment').textContent = selectedPaymentName;
    document.getElementById('c2-harga').textContent = "RM " + totalAmount;
    document.getElementById('c2-kontak').textContent = whatsappNumber;
    document.getElementById('c2-total-mid').textContent = "RM " + totalAmount;

    const payLogoText = document.getElementById('c2-pay-logo-text');
    if (payLogoText) {
        payLogoText.innerHTML = '<i class="fa-solid fa-wallet"></i> ';
        payLogoText.appendChild(document.createTextNode(selectedPaymentName));
    }
    document.getElementById('c2-big-price').textContent = "RM " + totalAmount;

    openConfirmModal();
}

/* ========================================================
   5. HANTAR PESANAN KE DATABASE (order.php)
   ======================================================== */
function processFinalPayment() {
    if (typeof requireLoginOrPrompt === 'function') {
        if (!requireLoginOrPrompt("Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!")) {
            return;
        }
    }

    const btn = document.querySelector('.btn-selesaikan-new');
    const originalBtnText = btn ? btn.innerHTML : '';

    const accountId = document.getElementById('accountId').value.trim();
    const accountNickname = document.getElementById('accountNickname').value.trim();
    const additionalOption = document.getElementById('additionalOption').value;
    const whatsappNumber = document.getElementById('whatsappNumber').value.trim();
    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const productWithQty = getFormattedProductName(true);
    const orderNameForDb = selectedProductTitle || getFormattedProductName(false);

    const orderDataString = `${accountId}|${accountNickname}|${additionalOption}|${productWithQty}`;

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
    }

    fetch('order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'create_order',
            category: 'Jasa Profile',
            user_id: accountId,
            nickname: accountNickname,
            tambahan: additionalOption,
            order_name: orderNameForDb,
            quantity: currentQuantity,
            price: totalAmount,
            payment_method: selectedPaymentName,
            whatsapp: whatsappNumber,
            order_data: orderDataString
        })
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

            const successModal = document.getElementById('orderSuccessModal');
            if (successModal) successModal.classList.remove('hidden');

            showNotification("Pesanan Jasa Profile berjaya!", true);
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
   6. TEMA GELAP / TERANG (PERSISTENT)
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

(function applyPersistedTheme() {
    const savedTheme = localStorage.getItem('azzstore_theme');
    if (savedTheme === 'light') {
        document.body.classList.add('light-mode');
        const themeText = document.getElementById('themeText');
        if (themeText) themeText.textContent = "Dark Mode";
    }
})();

/* ========================================================
   7. SISTEM ULASAN PELANGGAN (LOCALSTORAGE + XSS-SAFE)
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
    if (userReviewsList.length === 0) return;

    const emptyMsg = document.getElementById('emptyReviewMsg');
    if (emptyMsg) emptyMsg.remove();

    const totalCount = userReviewsList.length;
    const sumRating = userReviewsList.reduce((acc, item) => acc + item.rating, 0);
    const avgRating = (sumRating / totalCount).toFixed(1);

    const avgEl = document.getElementById('avgRatingScore');
    const countEl = document.getElementById('reviewCountNum');
    if (avgEl) avgEl.textContent = avgRating;
    if (countEl) countEl.textContent = totalCount;

    for (let i = 1; i <= 5; i++) {
        const countStarI = userReviewsList.filter(item => item.rating === i).length;
        const percentage = Math.round((countStarI / totalCount) * 100);
        const barEl = document.getElementById(`bar-${i}`);
        const pctEl = document.getElementById(`pct-${i}`);
        if (barEl) barEl.style.width = percentage + '%';
        if (pctEl) pctEl.textContent = percentage + '%';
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

        const safeName = escapeHtml(item.name);
        const safeComment = escapeHtml(item.comment);
        const safeTag = escapeHtml(item.serviceTag || 'Jasa Profile MLBB');
        const safeTime = escapeHtml(item.time || 'Disahkan');
        const initialLetter = escapeHtml((item.name || 'A').trim().charAt(0).toUpperCase() || 'A');

        const card = document.createElement('div');
        card.className = 'review-card-item';
        card.innerHTML = `
            <div class="review-user-header">
                <div class="review-avatar">${initialLetter}</div>
                <div class="review-user-meta">
                    <h4>${safeName} <i class="fa-solid fa-circle-check verified-badge" title="Pembeli Disahkan"></i></h4>
                    <p class="review-time">${safeTime}</p>
                </div>
            </div>
            <div class="review-stars">
                ${starsHtml}
            </div>
            <p class="review-text-body">${safeComment}</p>
            <div class="review-service-tag">${safeTag}</div>
        `;
        container.appendChild(card);
    });
}

function handleReviewSubmit(e) {
    e.preventDefault();
    const nameInput = document.getElementById('reviewName');
    const textInput = document.getElementById('reviewText');

    const name = nameInput.value.trim();
    const comment = textInput.value.trim();
    if (!name || !comment) return;

    const currentTag = selectedProductName !== "" ? getFormattedProductName(false) : "Jasa Profile MLBB";

    userReviewsList.unshift({
        name: name,
        comment: comment,
        rating: selectedReviewRating,
        serviceTag: currentTag,
        time: "Baru sahaja"
    });
    localStorage.setItem('azzstore_profile_user_reviews', JSON.stringify(userReviewsList));

    loadSavedReviews();

    document.getElementById('reviewForm').reset();
    setReviewRating(5);
    showNotification("Terima kasih! Ulasan anda telah berjaya disimpan.", true);
}

/* ========================================================
   8. LIVE SEARCH & INISIALISASI HALAMAN
   ======================================================== */
const searchInput = document.getElementById('searchInput');
const searchDropdown = document.getElementById('searchDropdown');
const searchBtnIcon = document.getElementById('searchBtnIcon');

if (searchInput && searchDropdown && searchBtnIcon) {
    searchInput.addEventListener('input', function() {
        const keyword = this.value.trim().toLowerCase();

        if (keyword.length === 0) {
            searchDropdown.style.display = 'none';
            searchDropdown.innerHTML = '';
            searchBtnIcon.className = "fa-solid fa-magnifying-glass";
            return;
        }

        searchBtnIcon.className = "fa-solid fa-xmark";

        const hasilTapis = productDatabase.filter(produk =>
            String(produk.nama || '').toLowerCase().includes(keyword)
        );

        if (hasilTapis.length > 0) {
            let htmlKandungan = '';
            hasilTapis.forEach(item => {
                let subtext = item.subtext || "Jasa MLBB";
                if (!item.subtext && (item.nama.includes("Gift Starlight") || item.nama.includes("Diamond Mobile Legend"))) {
                    subtext = item.nama.includes("Diamond") ? "Malaysia" : "Via Berteman";
                }

                htmlKandungan += `
                    <a href="${escapeHtml(item.url || '#')}" class="search-result-item">
                        <div style="width: 42px; height: 42px; border-radius: 8px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                            <img src="${escapeHtml(item.img)}" alt="${escapeHtml(item.nama)}">
                        </div>
                        <div class="search-result-info">
                            <h4>${escapeHtml(item.nama)}</h4>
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
    if (!searchBtnIcon || !searchInput || !searchDropdown) return;
    if (searchBtnIcon.classList.contains('fa-xmark')) {
        searchInput.value = '';
        searchDropdown.style.display = 'none';
        searchDropdown.innerHTML = '';
        searchBtnIcon.className = "fa-solid fa-magnifying-glass";
        searchInput.focus();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    openModal();
    window.scrollTo(0, 0);
    if (!document.querySelector('.maintenance-container')) {
        renderCustomProfileCategoryButtons();
        renderOrderGrid(currentCategoryName);
    }
    updateStickyDisplay();
    loadSavedReviews();
});

let positionX = 0;
window.addEventListener('load', () => {
    const grid = document.getElementById('paymentGrid');
    const wrapper = document.getElementById('paymentWrapper');
    if (grid && wrapper) {
        const originalContent = grid.innerHTML;
        grid.innerHTML = originalContent + originalContent;

        const speed = 0.8;
        let isPaused = false;

        wrapper.addEventListener('mouseenter', () => { isPaused = true; });
        wrapper.addEventListener('mouseleave', () => { isPaused = false; });
        wrapper.addEventListener('touchstart', () => { isPaused = true; });
        wrapper.addEventListener('touchend', () => { isPaused = false; });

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
