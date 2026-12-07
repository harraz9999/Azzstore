/* ==========================================================================
   LOGIK JAVASCRIPT HALAMAN JASA GIFT SKIN MLBB - AZZSTORE
   Menyokong Pakej Dinamik Admin (Item Shop & Event Skin), Live Search DB,
   Order ke order.php, Tema Gelap/Terang (localStorage), Modal Kejayaan & Ulasan
   ========================================================================== */

const SUB_ALL        = "all";
const SUB_ITEM_SHOP  = "item-shop";
const SUB_EVENT_SKIN = "event-skin";
const SUB_PRE_ORDER  = "pre-order";

const fallbackCategoryData = {
    [SUB_ITEM_SHOP]: [
        { title: "Item Shop - Painted 188 Diamond", display_title: "Painted 188 Diamond", price: 8.00, original_price: null },
        { title: "Item Shop - Basic 269 Diamond", display_title: "Basic 269 Diamond", price: 11.00, original_price: null },
        { title: "Item Shop - Basic 299 Diamond", display_title: "Basic 299 Diamond", price: 13.00, original_price: null },
        { title: "Item Shop - Elite 399 Diamond", display_title: "Elite 399 Diamond", price: 16.00, original_price: null },
        { title: "Item Shop - Elite 599 Diamond", display_title: "Elite 599 Diamond", price: 23.00, original_price: null },
        { title: "Item Shop - Hero (Bukan Skin) 599 Diamond", display_title: "Hero (Bukan Skin) 599 Diamond", price: 23.00, original_price: null },
        { title: "Item Shop - Special / Summer / Valentine / Halloween / MPL / Create (749 Diamond)", display_title: "Special / Summer / Valentine / Halloween / MPL / Create (749 Diamond)", price: 35.00, original_price: null },
        { title: "Item Shop - Epic / S.A.B.E.R / Blazing / V.E.N.O.M / Dragon / Create (899 Diamond)", display_title: "Epic / S.A.B.E.R / Blazing / V.E.N.O.M / Dragon / Create (899 Diamond)", price: 40.00, original_price: null },
        { title: "Item Shop - Lightborn / P.Ace 1089 Diamond", display_title: "Lightborn / P.Ace 1089 Diamond", price: 45.00, original_price: null }
    ],
    [SUB_EVENT_SKIN]: [
        { title: "Event Skin - Pharsa All Star Pass Basic", display_title: "Pharsa All Star Pass Basic", price: 17.00, original_price: null },
        { title: "Event Skin - Pharsa All Star Pass Premium", display_title: "Pharsa All Star Pass Premium", price: 25.00, original_price: null },
        { title: "Event Skin - Karina Zodiac", display_title: "Karina Zodiac", price: 35.00, original_price: null },
        { title: "Event Skin - Ling All Star - Phantom Current", display_title: "Ling All Star - Phantom Current", price: 39.00, original_price: null }
    ]
};

function detectGiftSkinSubCategory(title, displayTitle) {
    const raw = (String(title || '') + ' ' + String(displayTitle || '')).toLowerCase();
    if (
        raw.includes('pre order') ||
        raw.includes('pre-order') ||
        raw.includes('preorder')
    ) {
        return SUB_PRE_ORDER;
    }
    if (
        raw.includes('event skin') ||
        raw.includes('all star') ||
        raw.includes('zodiac') ||
        raw.includes('pass basic') ||
        raw.includes('pass premium') ||
        raw.includes('event berjalan')
    ) {
        return SUB_EVENT_SKIN;
    }
    return SUB_ITEM_SHOP;
}

const customSubCategories = [];

function buildSubCategoryIconHtml(rawIcon) {
    const ic = String(rawIcon || '').trim();
    if (!ic) return '<i class="fa-solid fa-tags"></i>';
    if (ic.startsWith('fa-')) return `<i class="${escapeHtml(ic)}"></i>`;
    return `<img src="${escapeHtml(ic)}" alt="Option Icon">`;
}

function normalizeGiftSkinSubKey(pkg) {
    const rawSub = String(pkg && pkg.sub_category ? pkg.sub_category : '').trim();
    const rawIcon = String(pkg && pkg.sub_category_icon ? pkg.sub_category_icon : '').trim();
    if (rawSub !== '') {
        const low = rawSub.toLowerCase();
        if (low === 'item shop' || low === 'item-shop') return SUB_ITEM_SHOP;
        if (low === 'skin event berjalan' || low === 'event skin' || low === 'event-skin') return SUB_EVENT_SKIN;
        if (low === 'pre order' || low === 'pre-order' || low === 'preorder') return SUB_PRE_ORDER;
        const customKey = 'custom-' + low.replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        const existing = customSubCategories.find(c => c.key === customKey);
        if (!existing) {
            customSubCategories.push({ key: customKey, label: rawSub, icon: rawIcon });
        } else if (!existing.icon && rawIcon) {
            existing.icon = rawIcon;
        }
        return customKey;
    }
    return detectGiftSkinSubCategory(pkg.title, pkg.display_title);
}

function buildCategoryData() {
    const dbPackages = Array.isArray(window.GIFT_SKIN_PACKAGES) ? window.GIFT_SKIN_PACKAGES : [];
    if (dbPackages.length === 0) {
        return {
            [SUB_ALL]: [],
            [SUB_ITEM_SHOP]: [],
            [SUB_EVENT_SKIN]: [],
            [SUB_PRE_ORDER]: []
        };
    }

    const grouped = {
        [SUB_ALL]: [],
        [SUB_ITEM_SHOP]: [],
        [SUB_EVENT_SKIN]: [],
        [SUB_PRE_ORDER]: []
    };

    dbPackages.forEach(pkg => {
        const sub = normalizeGiftSkinSubKey(pkg);
        if (!grouped[sub]) grouped[sub] = [];
        const priceNum = parseFloat(pkg.price || 0);
        const origRaw = pkg.original_price !== null && pkg.original_price !== undefined && pkg.original_price !== ''
            ? parseFloat(pkg.original_price)
            : null;

        const item = {
            title: pkg.title || pkg.display_title || '',
            display_title: pkg.display_title || pkg.title || '',
            price: priceNum,
            original_price: (origRaw && origRaw > priceNum) ? origRaw : null
        };
        grouped[sub].push(item);
        grouped[SUB_ALL].push(item);
    });

    return grouped;
}

function renderCustomGiftSkinTabs() {
    if (customSubCategories.length === 0) return;
    const tabsContainer = document.querySelector('.sub-category-tabs');
    if (!tabsContainer) return;
    customSubCategories.forEach(cat => {
        if (tabsContainer.querySelector(`[data-custom-sub="${cat.key}"]`)) return;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sub-tab-btn';
        btn.setAttribute('data-custom-sub', cat.key);
        btn.onclick = function() { switchSubCategory(cat.key, this); };
        btn.innerHTML = `${buildSubCategoryIconHtml(cat.icon)} ${escapeHtml(cat.label)}`;
        tabsContainer.appendChild(btn);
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
let currentSubCategory = SUB_ALL;
let currentQuantity = 1;
let selectedReviewRating = 5;
let notifTimeout;
let currentCreatedOrderData = null;

let userReviewsList = [];
try {
    userReviewsList = JSON.parse(localStorage.getItem('azzstore_gift_skin_user_reviews')) || [];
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
   2. SUB-KATEGORI & PILIHAN PAKEJ GIFT SKIN
   ======================================================== */
function createOrderCardElement(product, subKey) {
    const priceNum = parseFloat(product.price || 0);
    const origNum = product.original_price ? parseFloat(product.original_price) : null;

    const card = document.createElement('div');
    card.className = 'order-card';
    card.setAttribute('data-sub', subKey);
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
    return card;
}

function renderOrderGrid(subType) {
    if (document.querySelector('.maintenance-container') !== null) return;
    const gridContainer = document.getElementById('orderGridContainer');
    if (!gridContainer) return;
    gridContainer.innerHTML = '';

    if (subType === SUB_ALL) {
        const groups = [
            {
                key: SUB_ITEM_SHOP,
                label: 'Item Shop',
                iconHtml: '<img src="https://arleta.site/interactivelink/4533/IMG_2517.gif" alt="Icon Item Shop">'
            },
            {
                key: SUB_EVENT_SKIN,
                label: 'Skin Event Berjalan',
                iconHtml: '<img src="https://arleta.site/interactivelink/4533/IMG_2516.gif" alt="Icon Skin Event">'
            },
            {
                key: SUB_PRE_ORDER,
                label: 'Pre Order',
                iconHtml: '<svg class="preorder-clock-svg" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9.5" stroke="currentColor" stroke-width="2"/><line class="clock-hour-hand" x1="12" y1="12" x2="12" y2="7" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line class="clock-minute-hand" x1="12" y1="12" x2="16.5" y2="12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="12" r="1.3" fill="currentColor"/></svg>'
            }
        ];
        customSubCategories.forEach(cat => {
            groups.push({
                key: cat.key,
                label: cat.label,
                iconHtml: buildSubCategoryIconHtml(cat.icon)
            });
        });
        let totalRendered = 0;
        groups.forEach(group => {
            const items = categoryData[group.key] || [];
            if (items.length === 0) return;

            const header = document.createElement('div');
            header.className = 'order-group-header';
            header.innerHTML = `${group.iconHtml}<span>${escapeHtml(group.label)}</span>`;
            gridContainer.appendChild(header);

            items.forEach(product => {
                gridContainer.appendChild(createOrderCardElement(product, group.key));
                totalRendered++;
            });
        });

        if (totalRendered === 0) {
            gridContainer.innerHTML = `
                <div class="empty-review-box" style="grid-column: 1 / -1; padding: 25px 16px;">
                    <i class="fa-solid fa-box-open" style="font-size: 26px;"></i>
                    <div>Tiada pakej aktif buat masa ini bagi kategori ini.</div>
                </div>
            `;
        }
        return;
    }

    const products = categoryData[subType] || [];
    if (products.length === 0) {
        gridContainer.innerHTML = `
            <div class="empty-review-box" style="grid-column: 1 / -1; padding: 25px 16px;">
                <i class="fa-solid fa-box-open" style="font-size: 26px;"></i>
                <div>Tiada pakej aktif buat masa ini bagi kategori ini.</div>
            </div>
        `;
        return;
    }

    products.forEach(product => {
        gridContainer.appendChild(createOrderCardElement(product, subType));
    });
}

function switchSubCategory(subType, tabButton) {
    currentSubCategory = subType;
    selectedProductPrice = 0;
    selectedProductName = "";
    selectedProductTitle = "";

    document.querySelectorAll('.sub-tab-btn').forEach(btn => btn.classList.remove('active'));
    if (tabButton) tabButton.classList.add('active');

    renderOrderGrid(subType);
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
        if (orderDisplay) orderDisplay.textContent = "Sila pilih Jenis Order anda";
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

    const userId = document.getElementById('userId').value.trim();
    const nickName = document.getElementById('nickName').value.trim();
    const heroName = document.getElementById('heroName').value.trim();
    const skinName = document.getElementById('skinName').value.trim();
    const whatsappNumber = document.getElementById('whatsappNumber').value.trim();

    if (userId === "") {
        showNotification("Sila isi User ID anda dengan lengkap!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (nickName === "") {
        showNotification("Sila isi NickName akaun anda!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (heroName === "") {
        showNotification("Sila isi Nama Hero!");
        document.getElementById('section-akaun').scrollIntoView({ behavior: 'smooth' });
        return;
    }
    if (skinName === "") {
        showNotification("Sila isi Nama Skin yang diinginkan!");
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
    document.getElementById('c-userid').textContent = userId;
    document.getElementById('c-nickname').textContent = nickName;
    document.getElementById('c-heroname').textContent = heroName;
    document.getElementById('c-skinname').textContent = skinName;
    document.getElementById('c-layanan').textContent = `${selectedProductName} (x${currentQuantity})`;
    document.getElementById('c-data').textContent = `${userId}|${nickName}|${heroName}|${skinName}|${selectedProductName} x${currentQuantity}`;

    document.getElementById('c2-title').textContent = `${selectedProductName} x${currentQuantity}`;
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

    const userId = document.getElementById('userId').value.trim();
    const nickName = document.getElementById('nickName').value.trim();
    const heroName = document.getElementById('heroName').value.trim();
    const skinName = document.getElementById('skinName').value.trim();
    const whatsappNumber = document.getElementById('whatsappNumber').value.trim();
    const totalAmount = (selectedProductPrice * currentQuantity).toFixed(2);
    const orderNameForDb = selectedProductTitle || selectedProductName;
    const subCategoryLabel = currentSubCategory === SUB_EVENT_SKIN ? 'Skin Event Berjalan' : 'Item Shop';
    const orderDataString = `${userId}|${nickName}|${heroName}|${skinName}|${selectedProductName} x${currentQuantity}`;

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
    }

    fetch('order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'create_order',
            category: 'Gift Skin',
            user_id: userId,
            nickname: nickName,
            hero_name: heroName,
            skin_name: skinName,
            kategori: subCategoryLabel,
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

            showNotification("Pesanan Gift Skin berjaya!", true);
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

/* ========================================================
   7. CARIAN LIVE NAVBAR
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

        const hasilTapis = productDatabase.filter(produk => produk.nama.toLowerCase().includes(keyword));
        searchBtnIcon.className = "fa-solid fa-xmark";

        if (hasilTapis.length > 0) {
            let htmlKandungan = '';
            hasilTapis.forEach(item => {
                const isJokiRank = item.nama.toLowerCase().includes("joki rank");
                const addZoomClass = isJokiRank ? "search-zoom-joki" : "";
                const subText = item.subtext ? `(${item.subtext})` : "(Jasa MLBB)";
                const safeNama = escapeHtml(item.nama);
                const safeUrl = escapeHtml(item.url || '#');
                const safeImg = escapeHtml(item.img || '');

                htmlKandungan += `
                    <a href="${safeUrl}" class="search-result-item" data-product-name="${safeNama}">
                        <img src="${safeImg}" class="${addZoomClass}" alt="${safeNama}">
                        <div class="search-result-info">
                            <h4>${safeNama}</h4>
                            <p>${escapeHtml(subText)}</p>
                        </div>
                    </a>
                `;
            });
            searchDropdown.innerHTML = htmlKandungan;
            searchDropdown.querySelectorAll('.search-result-item').forEach(link => {
                link.addEventListener('click', function(ev) {
                    handleSearchClick(this.getAttribute('data-product-name') || '', ev);
                });
            });
            searchDropdown.style.display = 'block';
        } else {
            searchDropdown.innerHTML = `
                <div style="padding: 16px 20px; font-size: 14px; color: var(--teks-placeholder); text-align: center; font-weight: bold;">
                    <i class="fa-solid fa-circle-xmark"></i> produk tidak dijumpai
                </div>`;
            searchDropdown.style.display = 'block';
        }
    });
}

function handleSearchIconClick() {
    if (!searchInput || !searchDropdown || !searchBtnIcon) return;
    if (searchBtnIcon.classList.contains('fa-xmark')) {
        searchInput.value = '';
        searchDropdown.style.display = 'none';
        searchDropdown.innerHTML = '';
        searchBtnIcon.className = "fa-solid fa-magnifying-glass";
        searchInput.focus();
    }
}

function handleSearchClick(productName, event) {
    const normalized = String(productName || '').toLowerCase();
    if (normalized.includes("gift skin") && !normalized.includes("limited")) {
        if (event) event.preventDefault();
        if (searchDropdown) searchDropdown.style.display = "none";
        if (searchInput) searchInput.value = "";
        if (searchBtnIcon) searchBtnIcon.className = "fa-solid fa-magnifying-glass";
        const sectionOrder = document.getElementById('section-order');
        if (sectionOrder) sectionOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showNotification("Menonjolkan Kategori: Gift Skin MLBB", true);
    }
}

document.addEventListener('click', function(e) {
    if (!searchDropdown || !searchInput) return;
    if (!e.target.closest('.search-wrapper-block')) {
        searchDropdown.style.display = 'none';
    } else if (searchInput.value.trim().length > 0) {
        searchDropdown.style.display = 'block';
    }
});

/* ========================================================
   8. LOGIK REVIEW & PENILAIAN PELANGGAN (LOCALSTORAGE)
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
    const avgEl = document.getElementById('avgRatingScore');
    const countEl = document.getElementById('reviewCountNum');
    if (!container || !avgEl || !countEl) return;

    if (userReviewsList.length === 0) {
        avgEl.textContent = '0.0';
        countEl.textContent = '0';
        for (let i = 1; i <= 5; i++) {
            const bar = document.getElementById(`bar-${i}`);
            const pct = document.getElementById(`pct-${i}`);
            if (bar) bar.style.width = '0%';
            if (pct) pct.textContent = '0%';
        }
        return;
    }

    const emptyMsg = document.getElementById('emptyReviewMsg');
    if (emptyMsg) emptyMsg.remove();

    const totalCount = userReviewsList.length;
    const sumRating = userReviewsList.reduce((acc, item) => acc + (parseInt(item.rating, 10) || 5), 0);
    const avgRating = (sumRating / totalCount).toFixed(1);

    avgEl.textContent = avgRating;
    countEl.textContent = String(totalCount);

    for (let i = 1; i <= 5; i++) {
        const countStarI = userReviewsList.filter(item => parseInt(item.rating, 10) === i).length;
        const percentage = Math.round((countStarI / totalCount) * 100);
        const bar = document.getElementById(`bar-${i}`);
        const pct = document.getElementById(`pct-${i}`);
        if (bar) bar.style.width = percentage + '%';
        if (pct) pct.textContent = percentage + '%';
    }

    container.innerHTML = '';

    userReviewsList.forEach(item => {
        const ratingNum = Math.min(5, Math.max(1, parseInt(item.rating, 10) || 5));
        let starsHtml = '';
        for (let i = 1; i <= 5; i++) {
            if (i <= ratingNum) {
                starsHtml += `<i class="fa-solid fa-star"></i>`;
            } else {
                starsHtml += `<i class="fa-regular fa-star" style="color:var(--teks-placeholder);"></i>`;
            }
        }

        const safeName = escapeHtml(item.name || 'Pelanggan');
        const safeTime = escapeHtml(item.time || 'Disahkan');
        const safeComment = escapeHtml(item.comment || '');
        const safeTag = escapeHtml(item.serviceTag || 'Gift Skin MLBB');
        const initialLetter = escapeHtml((item.name || 'P').trim().charAt(0).toUpperCase() || 'P');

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
    if (!nameInput || !textInput) return;

    const name = nameInput.value.trim();
    const comment = textInput.value.trim();
    if (!name || !comment) return;

    const currentTag = selectedProductName !== "" ? selectedProductName : "Gift Skin MLBB";

    const newReview = {
        name: name,
        comment: comment,
        rating: selectedReviewRating,
        serviceTag: currentTag,
        time: "Baru sahaja"
    };

    userReviewsList.unshift(newReview);
    try {
        localStorage.setItem('azzstore_gift_skin_user_reviews', JSON.stringify(userReviewsList));
    } catch (err) {
        // Abaikan jika localStorage penuh
    }

    loadSavedReviews();
    document.getElementById('reviewForm').reset();
    setReviewRating(5);
    showNotification("Terima kasih! Ulasan anda telah berjaya disimpan.", true);
}

/* ========================================================
   9. INISIALISASI HALAMAN & MARQUEE FOOTER
   ======================================================== */
let positionX = 0;

window.addEventListener('DOMContentLoaded', () => {
    if (!document.querySelector('.maintenance-container')) {
        renderCustomGiftSkinTabs();
        renderOrderGrid(currentSubCategory);
    }
});

window.addEventListener('load', () => {
    window.scrollTo({ top: 0, left: 0, behavior: 'instant' });

    if (localStorage.getItem('azzstore_theme') === 'light') {
        document.body.classList.add('light-mode');
        const themeText = document.getElementById('themeText');
        if (themeText) themeText.textContent = "Dark Mode";
    }

    updateStickyDisplay();
    openModal();
    loadSavedReviews();

    const grid = document.getElementById('paymentGrid');
    const wrapper = document.getElementById('paymentWrapper');
    if (!grid || !wrapper) return;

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
});
