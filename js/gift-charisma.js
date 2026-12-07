/* ==========================================================================
   LOGIK JAVASCRIPT HALAMAN GIFT CHARISMA MLBB - AZZSTORE
   Menyokong Pakej Dinamik Admin, Live Search Database, Order ke order.php,
   Tema Gelap/Terang (localStorage), Modal Kejayaan & Ulasan Pelanggan
   ========================================================================== */

const CAT_LIMITED = "Limited 5 - 60 Menit (Max 24 Jam)";
const CAT_PROSES  = "Proses 5 - 60 Menit (Max 24 Jam)";

const fallbackCategoryData = {
    [CAT_LIMITED]: [
        { title: "Limited - 2k Point Charisma", display_title: "2k Point Charisma", price: 0.50, original_price: null },
        { title: "Limited - 10k Point Charisma", display_title: "10k Point Charisma", price: 2.00, original_price: null },
        { title: "Limited - 20k Point Charisma", display_title: "20k Point Charisma", price: 4.00, original_price: null },
        { title: "Limited - 50k Point Charisma", display_title: "50k Point Charisma", price: 10.00, original_price: null },
        { title: "Limited - 100k Point Charisma", display_title: "100k Point Charisma", price: 16.00, original_price: null }
    ],
    [CAT_PROSES]: [
        { title: "Proses - Adorable Smilodon", display_title: "Adorable Smilodon", price: 1.00, original_price: null },
        { title: "Proses - 1 Charisma Bebas Pilih (20 Diamond)", display_title: "1 Charisma Bebas Pilih (20 Diamond)", price: 1.00, original_price: null },
        { title: "Proses - Racing Helmet", display_title: "Racing Helmet", price: 1.00, original_price: null },
        { title: "Proses - Lucky Keychain", display_title: "Lucky Keychain", price: 1.00, original_price: null },
        { title: "Proses - Skywhale", display_title: "Skywhale", price: 1.00, original_price: null },
        { title: "Proses - Airship", display_title: "Airship", price: 1.00, original_price: null },
        { title: "Proses - Nanas Paw", display_title: "Nanas Paw", price: 1.00, original_price: null },
        { title: "Proses - Lucky Straw Dolls", display_title: "Lucky Straw Dolls", price: 1.00, original_price: null },
        { title: "Proses - Harleys Magic Hat", display_title: "Harleys Magic Hat", price: 1.00, original_price: null },
        { title: "Proses - Haunted Dolls Candy", display_title: "Haunted Dolls Candy", price: 1.00, original_price: null },
        { title: "Proses - Diggies Colored Egg", display_title: "Diggies Colored Egg", price: 1.00, original_price: null },
        { title: "Proses - Angelas Doll", display_title: "Angelas Doll", price: 1.00, original_price: null },
        { title: "Proses - No. 10 Jersey", display_title: "No. 10 Jersey", price: 1.00, original_price: null },
        { title: "Proses - Kaguras Seimei Umbrella", display_title: "Kaguras Seimei Umbrella", price: 1.00, original_price: null },
        { title: "Proses - Blessing Lantern", display_title: "Blessing Lantern", price: 1.00, original_price: null },
        { title: "Proses - 5 Charisma Random (100 Diamonds)", display_title: "5 Charisma Random (100 Diamonds)", price: 5.00, original_price: null },
        { title: "Proses - 10 Charisma Random (200 Diamonds)", display_title: "10 Charisma Random (200 Diamonds)", price: 10.00, original_price: null },
        { title: "Proses - Angel Ark", display_title: "Angel Ark", price: 21.00, original_price: null },
        { title: "Proses - Paradise Island", display_title: "Paradise Island", price: 21.00, original_price: null },
        { title: "Proses - Goldmoon Lantern", display_title: "Goldmoon Lantern", price: 35.00, original_price: null }
    ]
};

function detectCharismaCategory(title, displayTitle) {
    const text = (String(title || '') + ' ' + String(displayTitle || '')).toLowerCase();
    if (text.includes('limited') || text.includes('point charisma')) {
        return CAT_LIMITED;
    }
    return CAT_PROSES;
}

const customCharismaCategories = [];

const customCharismaCategoryIcons = {};

function buildCategoryData() {
    const dbPackages = Array.isArray(window.GIFT_CHARISMA_PACKAGES) ? window.GIFT_CHARISMA_PACKAGES : [];
    const builtIn = [CAT_LIMITED, CAT_PROSES];
    if (dbPackages.length === 0) {
        return {
            [CAT_LIMITED]: [],
            [CAT_PROSES]: []
        };
    }

    const grouped = {
        [CAT_LIMITED]: [],
        [CAT_PROSES]: []
    };

    dbPackages.forEach(pkg => {
        const rawSub = String(pkg.sub_category || '').trim();
        const rawIcon = String(pkg.sub_category_icon || '').trim();
        let cat = '';
        if (rawSub !== '') {
            const matched = builtIn.find(b => b.toLowerCase() === rawSub.toLowerCase());
            cat = matched || rawSub;
            if (!matched) {
                if (!customCharismaCategories.includes(cat)) {
                    customCharismaCategories.push(cat);
                }
                if (rawIcon && !customCharismaCategoryIcons[cat]) {
                    customCharismaCategoryIcons[cat] = rawIcon;
                }
            }
        } else {
            cat = detectCharismaCategory(pkg.title, pkg.display_title);
        }
        if (!grouped[cat]) grouped[cat] = [];
        const priceNum = parseFloat(pkg.price || 0);
        const origRaw = pkg.original_price !== null && pkg.original_price !== undefined && pkg.original_price !== ''
            ? parseFloat(pkg.original_price)
            : null;
        grouped[cat].push({
            title: pkg.title || pkg.display_title || '',
            display_title: pkg.display_title || pkg.title || '',
            price: priceNum,
            original_price: (origRaw && origRaw > priceNum) ? origRaw : null
        });
    });

    return grouped;
}

function renderCustomCharismaCategoryButtons() {
    if (customCharismaCategories.length === 0) return;
    const track = document.querySelector('.category-scroll-container');
    if (!track) return;
    customCharismaCategories.forEach(catName => {
        const btn = document.createElement('div');
        btn.className = 'category-item-btn';
        btn.onclick = function() { switchCategory(this, catName); };
        const ic = customCharismaCategoryIcons[catName] || '';
        const iconInner = !ic
            ? '<i class="fa-solid fa-tags" style="font-size:18px;color:var(--primary-cyan);"></i>'
            : (ic.startsWith('fa-') ? `<i class="${escapeHtml(ic)}" style="font-size:18px;color:var(--primary-cyan);"></i>` : `<img src="${escapeHtml(ic)}" alt="${escapeHtml(catName)}">`);
        btn.innerHTML = `<div class="category-custom-icon">${iconInner}</div><p class="category-item-title">${escapeHtml(catName)}</p>`;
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
let currentCategoryName = CAT_LIMITED;
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout;
let currentCreatedOrderData = null;

let userReviewsList = [];
try {
    userReviewsList = JSON.parse(localStorage.getItem('azzstore_charisma_user_reviews')) || [];
} catch (e) {
    userReviewsList = [];
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text == null ? '' : String(text);
    return div.innerHTML;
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
   2. KATEGORI & PILIHAN ORDER
   ======================================================== */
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
        if (orderDisplay) orderDisplay.textContent = selectedProductName + " (x" + currentQuantity + ")";
    } else {
        barElement.classList.remove('show-bar');
        if (priceDisplay) priceDisplay.textContent = "RM 0.00";
        if (orderDisplay) orderDisplay.textContent = "Sila pilih pakej order";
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
    const accountServer = document.getElementById('accountServer').value.trim();
    const accountNickname = document.getElementById('accountNickname').value.trim();
    const whatsappNumber = document.getElementById('whatsappNumber').value.trim();

    if (accountId === "") {
        showNotification("Sila isi User ID Akaun anda!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (accountServer === "") {
        showNotification("Sila isi Server Akaun anda!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (accountNickname === "") {
        showNotification("Sila isi Nickname Akaun anda!");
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
    document.getElementById('c-userid').textContent = `${accountId} (${accountServer})`;
    document.getElementById('c-nickname').textContent = accountNickname;
    document.getElementById('c-kategori-servis').textContent = currentCategoryName;
    document.getElementById('c-layanan').textContent = `${selectedProductName} (x${currentQuantity})`;
    document.getElementById('c-data').textContent = `${accountId}|${accountServer}|${accountNickname}|${selectedProductName} x${currentQuantity}`;
    document.getElementById('c2-title').textContent = `${selectedProductName} x${currentQuantity}`;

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
    document.getElementById('c2-price-top').textContent = totalAmount;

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
    const accountServer = document.getElementById('accountServer').value.trim();
    const accountNickname = document.getElementById('accountNickname').value.trim();
    const whatsappNumber = document.getElementById('whatsappNumber').value.trim();
    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const orderNameForDb = selectedProductTitle || selectedProductName;

    const orderDataString = `${accountId}|${accountServer}|${accountNickname}|${selectedProductName} x${currentQuantity}`;

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
    }

    fetch('order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'create_order',
            category: 'Gift Charisma',
            user_id: accountId,
            server_id: accountServer,
            nickname: accountNickname,
            kategori: currentCategoryName,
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

            showNotification("Pesanan Gift Charisma berjaya!", true);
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
   7. SISTEM ULASAN & PENILAIAN PELANGGAN (IKUT JOKI-RANK)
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
        const safeTag = escapeHtml(item.serviceTag || 'Gift Charisma MLBB');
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

    const currentTag = selectedProductName !== "" ? selectedProductName : "Gift Charisma MLBB";

    userReviewsList.unshift({
        name: name,
        comment: comment,
        rating: selectedReviewRating,
        serviceTag: currentTag,
        time: "Baru sahaja"
    });
    localStorage.setItem('azzstore_charisma_user_reviews', JSON.stringify(userReviewsList));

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

                const isSelfProduct = String(item.nama || '').toLowerCase().includes('gift charisma');
                htmlKandungan += `
                    <a href="${escapeHtml(item.url || '#')}" class="search-result-item"${isSelfProduct ? ' data-self-charisma="1"' : ''}>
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

            const selfLink = searchDropdown.querySelector('[data-self-charisma="1"]');
            if (selfLink) {
                selfLink.addEventListener('click', (ev) => {
                    ev.preventDefault();
                    searchDropdown.style.display = "none";
                    searchInput.value = "";
                    searchBtnIcon.className = "fa-solid fa-magnifying-glass";
                    const section = document.getElementById('section-order');
                    if (section) section.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    showNotification("Menonjolkan Kategori: Gift Charisma MLBB", true);
                });
            }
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
    if (!document.querySelector('.maintenance-container')) {
        renderCustomCharismaCategoryButtons();
        renderOrderGrid(currentCategoryName);
    }
    updateStickyDisplay();
    loadSavedReviews();
});

window.addEventListener('load', () => {
    const grid = document.getElementById('paymentGrid');
    const wrapper = document.getElementById('paymentWrapper');
    if (grid && wrapper) {
        const originalContent = grid.innerHTML;
        grid.innerHTML = originalContent + originalContent;

        let posisiX = 0;
        const speed = 0.8;
        let isPaused = false;

        wrapper.addEventListener('mouseenter', () => { isPaused = true; });
        wrapper.addEventListener('mouseleave', () => { isPaused = false; });
        wrapper.addEventListener('touchstart', () => { isPaused = true; });
        wrapper.addEventListener('touchend', () => { isPaused = false; });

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
});
