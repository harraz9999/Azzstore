<?php
// starlight.php - Halaman Jasa Gift Starlight Mobile Legends Azzstore
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
require_once __DIR__ . '/db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userName   = $isLoggedIn ? $_SESSION['user_name'] : '';
$userEmail  = $isLoggedIn ? $_SESSION['user_email'] : '';
$userPhone  = $isLoggedIn ? ($_SESSION['user_phone'] ?? '') : '';

// Gambar profil lalai
$defaultAvatar = 'uploads/avatars/default-avatar.svg';
$userAvatar = ($isLoggedIn && !empty($_SESSION['user_avatar']) && file_exists(__DIR__ . '/' . $_SESSION['user_avatar']))
    ? $_SESSION['user_avatar']
    : $defaultAvatar;

$userRole = $_SESSION['user_role'] ?? 'member';
if ($isLoggedIn) {
    $roleStmt = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    $roleStmt->execute([(int)$_SESSION['user_id']]);
    $dbRole = $roleStmt->fetchColumn();
    if ($dbRole) {
        $userRole = $dbRole;
        $_SESSION['user_role'] = $dbRole;
    }
}

$starlightPackages = [];
try {
    $pkgStmt = $pdo->query("SELECT * FROM service_packages WHERE page_slug = 'starlight' AND is_active = 1 ORDER BY sort_order ASC, id ASC");
    $starlightPackages = $pkgStmt ? $pkgStmt->fetchAll() : [];
} catch (PDOException $e) {
    $starlightPackages = [];
}
checkStoreMaintenanceMode($pdo);
$pageSeo = getPageSeoConfig($pdo, 'starlight', 'AZZSTORE - Jasa Gift Starlight Mobile Legends', '', true);
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= htmlspecialchars($pageSeo['title'], ENT_QUOTES, 'UTF-8') ?></title>
    <?php if ($pageSeo['meta_description'] !== ''): ?>
    <meta name="description" content="<?= htmlspecialchars($pageSeo['meta_description'], ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta name="robots" content="<?= htmlspecialchars($pageSeo['robots'], ENT_QUOTES, 'UTF-8') ?>">
    
    <!-- Font Awesome Icons & Google Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Fail CSS Utama & Fail CSS Khusus Starlight Terasing -->
    <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="css/starlight.css?v=<?= time() ?>">
</head>
<body data-logged-in="<?= $isLoggedIn ? 'true' : 'false' ?>">
<script>window.AZZ_IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;</script>

<!-- Notifikasi Amaran & Makluman -->
<div id="notificationBox" class="notification-box"></div>

<!-- ==========================================
     NAVIGATION BAR
     ========================================== -->
<header class="navbar">
    <a href="index.php" class="logo-container">
        <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="AZZSTORE" class="logo-img">
    </a>

    <div class="search-wrapper-block">
        <div class="search-container">
            <input type="text" id="searchInput" class="search-input" placeholder="Cari Game, Voucher, Dll">
            <button class="search-btn" id="searchActionBtn" onclick="handleSearchIconClick()" aria-label="Cari">
                <i class="fa-solid fa-magnifying-glass" id="searchBtnIcon"></i>
            </button>
        </div>
        <div id="searchDropdown" class="search-dropdown-results"></div>
    </div>

    <?php if ($isLoggedIn): ?>
      <!-- Pemicu Avatar & Maklumat Pengguna Bila Sudah Log In -->
      <div class="nav-actions" onclick="openSidebar()" title="Buka Menu Sidebar">
        <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar" class="nav-avatar">
        <div class="nav-user-info">
          <span class="nav-user-name"><?= htmlspecialchars($userName) ?></span>
          <span class="nav-user-email"><?= htmlspecialchars($userEmail) ?></span>
        </div>
      </div>
    <?php else: ?>
      <!-- Butang Menu Hamburger Bila Belum Log In -->
      <div class="navbar-right-box">
        <button type="button" class="btn-masuk-nav" onclick="openAuthModal()">
          <i class="fa-solid fa-arrow-right-to-bracket"></i>
          <span>Daftar Masuk / Log Masuk</span>
        </button>
        <button class="menu-toggle" onclick="openSidebar()" aria-label="Toggle Menu">
          <i class="fa-solid fa-bars"></i>
        </button>
      </div>
    <?php endif; ?>
</header>

<!-- ==========================================
     SIDEBAR MODEN AZZSTORE
     ========================================== -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<nav class="sidebar" id="sidebarMenu">
    <button class="sidebar-close" onclick="closeSidebar()" aria-label="Tutup Menu">
        <i class="fa-solid fa-xmark"></i>
    </button>

    <?php if ($isLoggedIn): ?>
      <!-- Header Pengguna (Bila Sudah Login) -->
      <div class="sidebar-header-user" onclick="openProfileModal()" title="Klik untuk Buka Tetapan Profil">
        <div class="sidebar-avatar-wrapper">
          <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar Pengguna" class="sidebar-user-avatar-img">
          <span class="sidebar-avatar-edit-badge" title="Tukar Foto Profil"><i class="fa-solid fa-pen"></i></span>
        </div>
        <div class="sidebar-user-details-box">
          <h3 class="sidebar-user-name-title"><?= htmlspecialchars($userName) ?></h3>
          <p class="sidebar-user-email-text"><?= htmlspecialchars($userEmail) ?></p>
        </div>
      </div>
    <?php else: ?>
      <!-- Header Logo Asal Azzstore (Bila Belum Login) -->
      <div class="sidebar-header">
          <a href="index.php" style="display: flex; align-items: center; gap: 15px; text-decoration: none;">
              <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="Logo" class="sidebar-logo">
              <span class="sidebar-title">AZZSTORE</span>
          </a>
      </div>
    <?php endif; ?>

    <div class="sidebar-menu-list">
        <a href="index.php" onclick="closeSidebar()" class="sidebar-item" style="text-decoration: none;">
            <i class="fa-solid fa-house"></i>
            <span>Laman Utama</span>
        </a>

        <?php if ($isLoggedIn && in_array($userRole, ['admin', 'staff'], true)): ?>
          <a href="admin.php" class="sidebar-item" style="text-decoration: none;">
              <i class="fa-solid fa-gauge-high"></i>
              <span><?= $userRole === 'staff' ? 'Panel Staf' : 'Panel Admin' ?></span>
          </a>
        <?php endif; ?>

        <?php if ($isLoggedIn): ?>
          <a href="sejarah-transaksi.php" class="sidebar-item" style="text-decoration: none;">
              <i class="fa-solid fa-clock-rotate-left"></i>
              <span>Sejarah Transaksi</span>
          </a>
        <?php endif; ?>

        <div class="sidebar-item" onclick="toggleTheme()" style="cursor: pointer;">
            <i class="fa-solid fa-circle-half-stroke icon-mode"></i>
            <span id="themeText">Light Mode</span>
        </div>

        <a href="cek-pesanan.php" class="sidebar-item" style="text-decoration: none;">
            <i class="fa-solid fa-clipboard-list icon-pesanan"></i>
            <span>Cek Order</span>
        </a>

        <a href="https://whatsapp.com/channel/0029VbCSB6HK5cDAigYgqR3j" target="_blank" class="sidebar-item" style="text-decoration: none;">
            <i class="fa-brands fa-whatsapp icon-whatsapp"></i>
            <span>Channel Whatsapp</span>
        </a>

        <a href="https://wa.me/601156455981" target="_blank" class="sidebar-item" style="text-decoration: none;">
            <i class="fa-solid fa-headset icon-admin"></i>
            <span>Whatsapp Admin</span>
        </a>

        <?php if ($isLoggedIn): ?>
          <!-- Tetapan Profil Pengguna -->
          <div class="sidebar-item" onclick="openProfileModal()" style="cursor: pointer;">
              <i class="fa-solid fa-user-gear"></i>
              <span>Tetapan Profil</span>
          </div>

          <!-- Butang Log Keluar Merah -->
          <div class="sidebar-item sidebar-logout" onclick="handleLogout(event)" style="cursor: pointer;">
              <i class="fa-solid fa-right-from-bracket"></i>
              <span>Log Keluar</span>
          </div>
        <?php else: ?>
          <!-- Butang Log Masuk -->
          <div class="sidebar-item" onclick="openAuthModal()" style="cursor: pointer;">
              <i class="fa-solid fa-right-to-bracket icon-login"></i>
              <span>Daftar Masuk / Log Masuk</span>
          </div>
        <?php endif; ?>
    </div>
</nav>

<!-- ==========================================
     KANDUNGAN UTAMA (STARLIGHT ORDER PAGE)
     ========================================== -->
<?php include __DIR__ . '/quick-nav-bar.php'; ?>
<main class="main-content">

    <!-- Banner Produk Starlight -->
    <div class="product-banner-container">
        <div class="product-banner-wrapper">
            <img src="https://arleta.site/interactivelink/4533/IMG_2751.jpeg" alt="Banner Gift Starlight" class="product-banner-img">
            <h1 class="product-title-overlay">Gift Starlight Mobile Legends</h1>
        </div>
    </div>

    <!-- Ciri-Ciri Utama Servis -->
    <section class="features-banner">
        <div class="feature-item">
            <i class="fa-solid fa-headset"></i>
            <div class="feature-title">Servis 24/7</div>
        </div>
        <div class="feature-item">
            <i class="fa-solid fa-shield-halved"></i>
            <div class="feature-title">Layanan Terjamin</div>
        </div>
        <div class="feature-item">
            <i class="fa-solid fa-wallet"></i>
            <div class="feature-title">Pembayaran Selamat</div>
        </div>
    </section>

    <!-- Deskripsi Game & Syarat Pembelian -->
    <section class="game-desc-box">
        <h2 class="game-desc-heading">Deskripsi Game</h2>
        <p class="game-desc-text">
            Jasa Gift Starlight Card Memerlukan Berteman Sesama Player Selama 7-10 Hari. Order Gift Starlight Card = Paham Syarat dan Peraturan Yang tertera.
        </p>
        <button type="button" class="btn-cara-beli" onclick="openModal()">
            <i class="fa-solid fa-circle-info"></i> Lihat Cara Pembelian
        </button>
    </section>

    <!-- LANGKAH 1: MASUKKAN DATA AKAUN GAME -->
    <section class="account-data-box" id="section-akaun">
        <div class="account-data-header">
            <div class="account-step-num">1</div>
            <h2 class="account-data-title">Masukkan Data Akaun</h2>
        </div>

        <div class="account-data-body">
            <div class="form-row-split">
                <div class="form-group user-id-width">
                    <label for="userId">User ID</label>
                    <input type="text" id="userId" class="input-field" placeholder="Masukkan ID">
                </div>
                <div class="form-group server-width">
                    <label for="serverId">Server</label>
                    <input type="text" id="serverId" class="input-field" placeholder="Server">
                </div>
            </div>

            <div class="form-group">
                <label for="nickname">NickName</label>
                <input type="text" id="nickname" class="input-field" placeholder="Masukkan Nickname">
            </div>

            <div class="form-group">
                <label for="kategoriStarlight" style="color: var(--primary-cyan) !important; font-size: 13px; font-weight: bold;">Pilihan Kategori Starlight</label>
                <select id="kategoriStarlight" class="input-field select-field">
                    <option value="" disabled selected>-- Pilih Jenis Starlight --</option>
                    <option value="starlight-standard">Starlight Card Basic</option>
                    <option value="starlight-premium">Starlight Card Premium</option>
                </select>
            </div>
        </div>
    </section>

    <!-- LANGKAH 2: PILIH ORDER -->
    <section class="account-data-box" id="section-order">
        <div class="account-data-header">
            <div class="account-step-num">2</div>
            <h2 class="account-data-title">Pilih Order</h2>
        </div>

        <div class="account-data-body">
            <?php if (!empty($starlightPackages)): ?>
            <div class="text-preorder">
                <img src="https://arleta.site/interactivelink/4533/IMG_2471.gif" class="preorder-gif-icon" alt="Preorder Icon"> Pre Order
            </div>

            <div class="order-grid">
                <?php foreach ($starlightPackages as $pkg): ?>
                <div class="order-card" data-title="<?= htmlspecialchars($pkg['title']) ?>" data-price="<?= number_format((float)$pkg['price'], 2, '.', '') ?>" onclick="selectOrder(this)">
                    <div class="order-selected-badge">Dipilih</div>
                    <h3 class="order-item-title"><?= htmlspecialchars($pkg['display_title'] ?: $pkg['title']) ?></h3>
                    <div class="price-container">
                        <?php if (!empty($pkg['original_price']) && (float)$pkg['original_price'] > 0): ?>
                            <span class="original-price">RM <?= number_format((float)$pkg['original_price'], 2) ?></span>
                        <?php endif; ?>
                        <span class="current-price">RM <?= number_format((float)$pkg['price'], 2) ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="maintenance-container">
                <div class="maintenance-icon-wrapper">
                    <img src="https://arleta.site/interactivelink/4533/IMG_2499.gif" alt="Icon Proses">
                </div>
                <h3 class="maintenance-title">Produk Dalam Gangguan</h3>
                <p class="maintenance-subtitle">
                    Sila hubungi pihak pengurusan kami untuk urusan manual atau tempahan lanjut melalui:
                    <br><br>
                    <a href="https://wa.me/601156455981" class="maintenance-link" target="_blank">
                        <i class="fa-brands fa-whatsapp"></i> WhatsApp Admin (011-56455981)
                    </a>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- LANGKAH 3: KAEDAH PEMBAYARAN -->
    <section class="account-data-box" id="section-pembayaran">
        <div class="account-data-header">
            <div class="account-step-num">3</div>
            <h2 class="account-data-title">Pilih Kaedah Pembayaran</h2>
        </div>

        <div class="account-data-body">
            <div class="payment-method-container">
                <!-- FPX -->
                <div class="payment-accordion-wrapper">
                    <div class="payment-row-bar" onclick="toggleDropdown(this)">
                        <span class="payment-text-title">FPX Online Banking</span>
                        <i class="fa-solid fa-chevron-down payment-chevron-icon"></i>
                    </div>
                    <div class="payment-dropdown-content">
                        <div class="dropdown-inner-title">Pilihan FPX:</div>
                        <div class="sub-payment-card" onclick="selectSubPayment(this)">
                            <img src="https://arleta.site/interactivelink/4533/IMG_2490.png" alt="FPX" class="sub-pay-logo">
                            <span class="sub-pay-text">FPX Online Banking</span>
                        </div>
                    </div>
                </div>

                <!-- QR DuitNow -->
                <div class="payment-accordion-wrapper">
                    <div class="payment-row-bar" onclick="toggleDropdown(this)">
                        <span class="payment-text-title">QR Duit Now</span>
                        <i class="fa-solid fa-chevron-down payment-chevron-icon"></i>
                    </div>
                    <div class="payment-dropdown-content">
                        <div class="dropdown-inner-title">Pilihan QR:</div>
                        <div class="sub-payment-card" onclick="selectSubPayment(this)">
                            <img src="https://arleta.site/interactivelink/4533/IMG_2491.png" alt="DuitNow" class="sub-pay-logo">
                            <span class="sub-pay-text">QR Duit Now</span>
                        </div>
                    </div>
                </div>

                <!-- E-Wallet -->
                <div class="payment-accordion-wrapper">
                    <div class="payment-row-bar" onclick="toggleDropdown(this)">
                        <span class="payment-text-title">E-Wallet</span>
                        <i class="fa-solid fa-chevron-down payment-chevron-icon"></i>
                    </div>
                    <div class="payment-dropdown-content">
                        <div class="dropdown-inner-title">Pilihan E-Wallet:</div>
                        <div class="sub-payment-card" onclick="selectSubPayment(this)">
                            <img src="https://arleta.site/interactivelink/4533/IMG_2493.png" alt="TnG" class="sub-pay-logo">
                            <span class="sub-pay-text">Touch 'n Go eWallet</span>
                        </div>
                        <div class="sub-payment-card" onclick="selectSubPayment(this)">
                            <img src="https://arleta.site/interactivelink/4533/IMG_2492.png" alt="Boost" class="sub-pay-logo">
                            <span class="sub-pay-text">Boost eWallet</span>
                        </div>
                        <div class="sub-payment-card" onclick="selectSubPayment(this)">
                            <img src="https://arleta.site/interactivelink/4533/IMG_2494.jpeg" alt="ShopeePay" class="sub-pay-logo">
                            <span class="sub-pay-text">ShopeePay</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- LANGKAH 4: DATA PEMBELI -->
    <section class="account-data-box" id="section-pembeli">
        <div class="account-data-header">
            <div class="account-step-num">4</div>
            <h2 class="account-data-title">Data Pembeli</h2>
        </div>
        <div class="account-data-body">
            <div class="form-group">
                <label for="whatsappNumber">Nombor WhatsApp</label>
                <input type="text" id="whatsappNumber" class="input-field" placeholder="01xxxxxxxx" value="<?= htmlspecialchars($userPhone) ?>">
            </div>
        </div>
    </section>

    <!-- LANGKAH 5: INPUT JUMLAH / KUANTITI -->
    <section class="account-data-box">
        <div class="account-data-header">
            <div class="account-step-num">5</div>
            <h2 class="account-data-title">Input Jumlah</h2>
        </div>
        <div class="account-data-body">
            <div class="form-group">
                <label>Kuantiti Pembelian</label>
                <div class="quantity-control-wrapper">
                    <button type="button" class="quantity-btn btn-minus" onclick="decreaseQuantity()">-</button>
                    <div class="quantity-value" id="quantityDisplay">1</div>
                    <button type="button" class="quantity-btn btn-plus" onclick="increaseQuantity()">+</button>
                </div>
            </div>
        </div>
    </section>

    <!-- LANGKAH 6: PENILAIAN & ULASAN PELANGGAN -->
    <section class="account-data-box" id="section-ulasan">
        <div class="account-data-header">
            <div class="account-step-num">6</div>
            <h2 class="account-data-title">Penilaian & Ulasan Pelanggan</h2>
        </div>

        <div class="account-data-body">
            <!-- Kad Ringkasan Rating -->
            <div class="reviews-summary-card">
                <div class="rating-score-box">
                    <div class="big-rating-number" id="avgRatingScore">0.0</div>
                    <div class="rating-stars-gold">
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                    </div>
                    <div class="total-reviews-count" id="totalReviewsText">Berdasarkan <span id="reviewCountNum">0</span> Ulasan</div>
                </div>

                <div class="rating-breakdown">
                    <div class="rating-bar-row">
                        <span>5 <i class="fa-solid fa-star" style="color:#f59e0b; font-size:10px;"></i></span>
                        <div class="rating-bar-track"><div class="rating-bar-fill" id="bar-5" style="width: 0%;"></div></div>
                        <span id="pct-5">0%</span>
                    </div>
                    <div class="rating-bar-row">
                        <span>4 <i class="fa-solid fa-star" style="color:#f59e0b; font-size:10px;"></i></span>
                        <div class="rating-bar-track"><div class="rating-bar-fill" id="bar-4" style="width: 0%;"></div></div>
                        <span id="pct-4">0%</span>
                    </div>
                    <div class="rating-bar-row">
                        <span>3 <i class="fa-solid fa-star" style="color:#f59e0b; font-size:10px;"></i></span>
                        <div class="rating-bar-track"><div class="rating-bar-fill" id="bar-3" style="width: 0%;"></div></div>
                        <span id="pct-3">0%</span>
                    </div>
                    <div class="rating-bar-row">
                        <span>2 <i class="fa-solid fa-star" style="color:#f59e0b; font-size:10px;"></i></span>
                        <div class="rating-bar-track"><div class="rating-bar-fill" id="bar-2" style="width: 0%;"></div></div>
                        <span id="pct-2">0%</span>
                    </div>
                    <div class="rating-bar-row">
                        <span>1 <i class="fa-solid fa-star" style="color:#f59e0b; font-size:10px;"></i></span>
                        <div class="rating-bar-track"><div class="rating-bar-fill" id="bar-1" style="width: 0%;"></div></div>
                        <span id="pct-1">0%</span>
                    </div>
                </div>
            </div>

            <!-- Borang Tulis Ulasan -->
            <div class="add-review-box">
                <h3 class="add-review-title"><i class="fa-solid fa-pen-to-square" style="color:var(--primary-cyan);"></i> Tulis Ulasan Anda</h3>

                <form id="reviewForm" onsubmit="handleReviewSubmit(event)">
                    <div class="form-group" style="margin-bottom: 12px;">
                        <label>Pilih Penilaian (Bintang)</label>
                        <div class="star-rating-select" id="starPicker">
                            <i class="fa-solid fa-star active" data-rating="1" onclick="setReviewRating(1)"></i>
                            <i class="fa-solid fa-star active" data-rating="2" onclick="setReviewRating(2)"></i>
                            <i class="fa-solid fa-star active" data-rating="3" onclick="setReviewRating(3)"></i>
                            <i class="fa-solid fa-star active" data-rating="4" onclick="setReviewRating(4)"></i>
                            <i class="fa-solid fa-star active" data-rating="5" onclick="setReviewRating(5)"></i>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 12px;">
                        <label for="reviewName">Nama / Gelaran Akaun</label>
                        <input type="text" id="reviewName" class="input-field" placeholder="Contoh: Farhan / PlayerML" value="<?= htmlspecialchars($userName) ?>" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 16px;">
                        <label for="reviewText">Komen & Pengalaman Servis Kami</label>
                        <textarea id="reviewText" class="input-field review-textarea" placeholder="Tuliskan ulasan mengenai kelajuan & perkhidmatan di AZZSTORE..." required></textarea>
                    </div>

                    <button type="submit" class="btn-submit-review">
                        <i class="fa-solid fa-paper-plane"></i> Hantar Ulasan
                    </button>
                </form>
            </div>

            <!-- Senarai Paparan Ulasan -->
            <div class="reviews-list-grid" id="reviewsContainer">
                <div class="empty-review-box" id="emptyReviewMsg">
                    <i class="fa-solid fa-comments"></i>
                    <div>Belum ada ulasan lagi. Jadilah yang pertama memberikan ulasan!</div>
                </div>
            </div>
        </div>
    </section>

</main>

<!-- ==========================================
     STICKY BOTTOM BAR (CHECKOUT)
     ========================================== -->
<div class="sticky-bottom-bar" id="stickyBottomBar">
    <div class="sticky-info-area">
        <p class="sticky-price" id="stickyPriceDisplay">RM 0.00</p>
        <p class="sticky-order-details" id="stickyOrderDisplay">Sila pilih order starlight</p>
        <p class="sticky-payment-details" id="stickyPaymentDisplay"></p>
    </div>
    <button type="button" class="btn-submit-checkout" onclick="validateAndCheckout()">
        <i class="fa-solid fa-credit-card"></i> Teruskan Pembayaran
    </button>
</div>

<!-- ==========================================
     FLOATING CUSTOMER SERVICE WIDGET
     ========================================== -->
<a href="https://wa.me/601156455981" target="_blank" class="floating-cs-widget">
    <div class="cs-widget-text">
        <span class="cs-widget-sub">CUSTOMER SERVICE?</span>
        <span class="cs-widget-main">CLICK HERE</span>
    </div>
    <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="CS Logo" class="cs-widget-avatar">
</a>

<!-- ==========================================
     FOOTER AZZSTORE
     ========================================== -->
<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-brand">
            <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="AZZSTORE" class="footer-logo">
            <p class="footer-desc">
                Servis 24 Jam Non-Stop. Semua Keperluan Ada di Sini. Top Up Termurah dan Terpercaya. 202603094902 (003840354-P)
            </p>
        </div>
        <div class="footer-section">
            <h3 class="footer-heading">Sokongan</h3>
            <div class="footer-links">
                <a href="https://wa.me/601156455981" target="_blank">Hubungi Kami</a>
                <a href="https://whatsapp.com/channel/0029VbCSB6HK5cDAigYgqR3j" target="_blank">Channel WhatsApp</a>
            </div>
        </div>
        <div class="footer-section">
            <h3 class="footer-heading">Ikuti Kami</h3>
            <div class="social-media-box">
                <a href="https://www.tiktok.com/@kapten.mentol?_r=1&_t=ZS-96kYj0eujDs" target="_blank" class="social-icon"><i class="fa-brands fa-tiktok"></i></a>
                <a href="https://www.instagram.com/azz.storemlbb?utm_source=qr" target="_blank" class="social-icon"><i class="fa-brands fa-instagram"></i></a>
                <a href="https://wa.me/601156455981" target="_blank" class="social-icon"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
        </div>

        <div class="payment-section">
            <h3 class="footer-heading">Pembayaran</h3>
            <div class="payment-carousel-wrapper" id="paymentWrapper">
                <div class="payment-grid" id="paymentGrid">
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7688-1.jpeg" alt="Bank Islam"></div>
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_2476.png" alt="Touch 'n go"></div>
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7689.jpeg" alt="SPayLater"></div>
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7691.jpeg" alt="Boost"></div>
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7692.jpeg" alt="Maybank"></div>
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7693.jpeg" alt="Public Bank"></div>
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7696.jpeg" alt="CIMB Clicks"></div>
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7694.jpeg" alt="Hong Leong Bank"></div>
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7695.jpeg" alt="Alliance Bank"></div>
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7697.jpeg" alt="Bank Muamalat"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-copyright">
        &copy; 2026 AZZSTORE. All Rights Reserved. 202603094902 (003840354-P)
    </div>
</footer>

<!-- ==========================================
     MODAL 1: NOTA PENTING CARA PEMBELIAN
     ========================================== -->
<div class="modal-overlay hidden" id="popupModal">
    <div class="modal-box" tabindex="-1">
        <div class="modal-header">
            <div class="header-title"><i class="fa-solid fa-bell"></i> NOTA PENTING</div>
            <button type="button" class="close-x" onclick="closeModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body">
            <div class="sub-title"><i class="fa-solid fa-triangle-exclamation" style="color: var(--primary-cyan);"></i> Syarat & Peraturan Gift Starlight Card ‼️</div>
            <hr class="divider">
            <ul class="modal-list">
                <li>Setelah Order, Admin Akan Menghubungi anda Untuk Memberikan ID Gifter. <span class="highlight-orange">(Max 48 Jam)</span>.</li>
                <li><span class="highlight-orange">Kirim Screenshot</span> apabila sudah followback/ add ID Gifter.</li>
                <li>Berkawan Selama <span class="highlight-orange">7 - 10 Hari.</span></li>
                <li>Tunggu 7 - 10 Hari, Starlight Card Akan Dikirim Ke Akaun anda Sesuai Giliran.</li>
                <li>Tidak Boleh Ganti Order / Tidak Boleh Refund / Tidak Boleh Mengganti Akaun order.</li>
                <li>Jika Ganti Nickname, Konfirm pada Admin.</li>
                <li>Sengaja Unfollow = Menunggu 7 - 10 Hari Lagi atau Hangus.</li>
                <li>Order Lagi = Menunggu Kembali Karena Berbeza Id Gifter.</li>
                <li>Membeli = Paham Syarat & Keperluan dan Bersedia Menunggu Wajib Sabar Dan Tidak Terburu-buru.</li>
            </ul>
            <div class="warning-text">
                ‼️ Jika Admin Belum Menghubungi anda Dalam 24 Jam, Sila WhatsApp Admin <a href="https://wa.me/601156455981" class="phone-link" target="_blank">601156455981</a> kerana mungkin nombor WhatsApp anda salah.
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-tutup" onclick="closeModal()">TUTUP</button>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL 2: PENGESAHAN PESANAN (CONFIRM MODAL)
     ========================================== -->
<div class="modal-overlay hidden" id="confirmModal">
    <div class="confirm-modal-box">
        <div class="confirm-header-bar">
            <span><i class="fa-solid fa-shield-halved" style="color:var(--primary-cyan);"></i> Pengesahan Maklumat</span>
            <button type="button" class="close-x-confirm" onclick="closeConfirmModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="confirm-scrollable">
            <div class="confirm-title-area">
                <h2>Konfirmkan Pesanan Anda</h2>
                <p>Pastikan data semua betul, kemudian boleh klik <strong>Teruskan Pembayaran</strong></p>
            </div>
            
            <div class="confirm-table">
                <div class="confirm-row">
                    <div class="confirm-label">User ID</div>
                    <div class="confirm-value" id="c-userid">-</div>
                </div>
                <div class="confirm-row">
                    <div class="confirm-label">Server</div>
                    <div class="confirm-value" id="c-server">-</div>
                </div>
                <div class="confirm-row">
                    <div class="confirm-label">Order</div>
                    <div class="confirm-value" id="c-order">-</div>
                </div>
                <div class="confirm-row data-row">
                    <div class="confirm-label">Data</div>
                    <div class="confirm-value" id="c-data">-</div>
                </div>
            </div>

            <div class="cp-header">
                <div class="cp-left">
                    <img src="https://arleta.site/interactivelink/4533/IMG_2751.jpeg" alt="Produk" class="cp-image">
                    <div class="cp-text">
                        <div class="cp-title" id="c2-title">Produk Title x1</div>
                        <div class="cp-subtitle">Gift Starlight Card Mobile Legends</div>
                    </div>
                </div>
                <div class="cp-right">
                    <div class="cp-currency">RM</div>
                    <div class="cp-price" id="c2-price-top">0.00</div>
                </div>
            </div>

            <div class="cwc-card">
                <div class="cwc-row"><span>Pembayaran</span><span class="cwc-bold" id="c2-payment">-</span></div>
                <div class="cwc-row"><span>Harga Produk</span><span class="cwc-bold" id="c2-harga">RM 0.00</span></div>
                <div class="cwc-row"><span>Potongan Harga</span><span class="cwc-bold">RM 0.00</span></div>
                <div class="cwc-row"><span>Nombor WhatsApp</span><span class="cwc-bold" id="c2-kontak">-</span></div>

                <div class="cwc-total-row"><span>Total Bayar</span><span id="c2-total-mid">RM 0.00</span></div>
                <div class="cwc-note">*Harga sudah termasuk cukai</div>
            </div>

            <div class="cwc-card">
                <div class="cwc-pay-title" id="c2-pay-logo-text"><i class="fa-solid fa-wallet"></i> Pembayaran</div>
                <div class="cwc-big-price" id="c2-big-price">RM 0.00</div>

                <!-- BUTANG SIMPAN KE DATABASE & TERUSKAN PEMBAYARAN -->
                <button type="button" class="btn-selesaikan-new" onclick="processFinalPayment()">
                    <i class="fa-solid fa-money-bill-wave"></i> Teruskan Pembayaran
                </button>

                <div class="cwc-secure-text">
                    <i class="fa-solid fa-circle-check"></i> Pembayaran & pesanan anda terjamin selamat
                </div>
            </div>
        </div> 
    </div>
</div>

<!-- ==========================================
     MODAL 3: KEJAYAAN PESANAN (SUCCESS ORDER MODAL)
     ========================================== -->
<div class="modal-overlay hidden" id="orderSuccessModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="header-title"><i class="fa-solid fa-circle-check"></i> PESANAN BERJAYA</div>
            <button type="button" class="close-x" onclick="closeOrderSuccessModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="order-success-modal">
            <div class="order-success-icon">
                <img src="images/pesanan-berjaya.gif?v=<?= time() ?>" alt="Pesanan Berjaya" class="order-success-gif">
            </div>
            <h3 class="order-success-title">Pesanan Berjaya Dihantar!</h3>
            <p class="order-success-desc">Data pesanan anda telah selamat didaftarkan ke dalam sistem kami.</p>

            <div class="order-info-card">
                <div class="info-line">
                    <span style="color:var(--teks-pudar);">No. Pesanan:</span>
                    <strong style="color:var(--primary-cyan);" id="succOrderId">-</strong>
                </div>
                <div class="info-line">
                    <span style="color:var(--teks-pudar);">Item:</span>
                    <span id="succService">-</span>
                </div>
                <div class="info-line">
                    <span style="color:var(--teks-pudar);">Jumlah:</span>
                    <span style="color:var(--primary-cyan);" id="succPrice">-</span>
                </div>
                <div style="margin-top: 10px; font-size: 12px; color: var(--teks-pudar);">Format Data Pesanan:</div>
                <div class="order-data-box-highlight" id="succDataBox">-</div>
            </div>

            <div class="order-actions-group">
                <a href="#" id="succBtnWaAdmin" target="_blank" class="btn-order-action btn-wa">
                    <i class="fa-brands fa-whatsapp"></i> Hantar Data ke WhatsApp Admin
                </a>
                <button type="button" class="btn-order-action btn-secondary" onclick="copyOrderDataToClipboard()">
                    <i class="fa-solid fa-copy"></i> Salin Maklumat Pesanan
                </button>
                <a href="sejarah-transaksi.php" id="succBtnCek" class="btn-order-action btn-cek">
                    <i class="fa-solid fa-clock-rotate-left"></i> Semak Status di Sejarah Transaksi
                </a>
                <button type="button" class="btn-order-action btn-secondary" onclick="closeOrderSuccessModal()">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL 4: POPUP AUTH (LOG MASUK / DAFTAR)
     ========================================== -->
<div id="authModalOverlay" class="auth-modal-overlay" onclick="closeAuthModalOutside(event)">
    <div class="auth-container">
        <button type="button" class="auth-close-btn" onclick="closeAuthModal()">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <h2>Selamat Datang di <br><span class="highlight">Azzstore</span></h2>
        <p id="auth-form-desc">Sila log masuk ke akaun anda atau daftar ahli baharu.</p>

        <div id="error-box" class="error-notification"></div>
        <div id="success-box" class="success-notification"></div>

        <div class="auth-tabs" id="auth-tabs">
            <div class="auth-tab active" onclick="showAuthForm('login', event)">Masuk</div>
            <div class="auth-tab" onclick="showAuthForm('register', event)">Daftar</div>
        </div>

        <!-- Borang Log Masuk -->
        <form id="login" class="auth-form-section active" onsubmit="handleLogin(event)" novalidate>
            <label>Emel atau Nama Pengguna</label>
            <div class="auth-input-group">
                <span class="auth-input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                </span>
                <input type="text" id="login-username" placeholder="Masukkan emel atau nama pengguna" required>
            </div>

            <label>Kata Laluan</label>
            <div class="auth-input-group auth-password-container">
                <span class="auth-input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                </span>
                <input type="password" id="login-password" placeholder="Masukkan kata laluan" required>
                <span class="auth-toggle-password" onclick="toggleAuthPassword('login-password')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </span>
            </div>

            <span class="auth-forgot-link" onclick="showForgotPassword()">Lupa Kata Laluan?</span>
            <button type="submit" class="auth-btn-submit">Masuk Sekarang</button>
        </form>

        <!-- Borang Pendaftaran -->
        <form id="register" class="auth-form-section" onsubmit="handleRegister(event)" novalidate>
            <label>Nama Penuh</label>
            <div class="auth-input-group">
                <span class="auth-input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                </span>
                <input type="text" id="reg-name" placeholder="Masukkan nama penuh" required>
            </div>

            <label>Alamat Emel</label>
            <div class="auth-input-group">
                <span class="auth-input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                </span>
                <input type="email" id="reg-email" placeholder="Masukkan alamat emel" required>
            </div>

            <label>Nombor WhatsApp</label>
            <div class="auth-input-group">
                <span class="auth-input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                </span>
                <input type="tel" id="reg-phone" placeholder="Contoh: 0123456789" required>
            </div>

            <label>Kata Laluan</label>
            <div class="auth-input-group auth-password-container">
                <span class="auth-input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                </span>
                <input type="password" id="reg-password" placeholder="Min. 8 karakter (Huruf & Nombor)" required>
                <span class="auth-toggle-password" onclick="toggleAuthPassword('reg-password')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </span>
            </div>

            <label>Sahkan Kata Laluan</label>
            <div class="auth-input-group auth-password-container">
                <span class="auth-input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                </span>
                <input type="password" id="reg-password-confirm" placeholder="Masukkan semula kata laluan" required>
                <span class="auth-toggle-password" onclick="toggleAuthPassword('reg-password-confirm')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </span>
            </div>

            <button type="submit" class="auth-btn-submit">Daftar Akaun</button>
        </form>

        <!-- Borang Lupa Kata Laluan -->
        <form id="forgot-password" class="auth-form-section" onsubmit="handleForgotPassword(event)" novalidate>
            <label>Emel atau Nombor Telefon</label>
            <div class="auth-input-group">
                <span class="auth-input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                </span>
                <input type="text" id="forgot-input" placeholder="Masukkan emel atau no. telefon terdaftar" required>
            </div>

            <button type="submit" class="auth-btn-submit">Hantar Pautan Reset</button>
            <span class="auth-back-link" onclick="backToLogin()">Kembali ke Log Masuk</span>
        </form>
    </div>
</div>

<!-- ==========================================
     MODAL 5: TETAPAN PROFIL PENGGUNA
     ========================================== -->
<div id="profileModalOverlay" class="profile-modal-overlay" onclick="closeProfileModalOutside(event)">
    <div class="profile-modal-container">
        <button type="button" class="auth-close-btn" onclick="closeProfileModal()">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div class="profile-modal-header">
            <h2 class="profile-modal-title">Tetapan <span class="highlight">Profil</span></h2>
            <p class="profile-modal-subtitle">Kemaskini maklumat peribadi dan foto akaun anda</p>
        </div>

        <div id="profile-error-box" class="error-notification"></div>
        <div id="profile-success-box" class="success-notification"></div>

        <div class="profile-avatar-section">
            <div class="profile-avatar-preview-wrap">
                <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar Pengguna" id="profileModalAvatarImg" class="profile-avatar-large">
                <label for="avatarFileInput" class="profile-avatar-upload-btn" title="Muat Naik Foto Baharu">
                    <i class="fa-solid fa-camera"></i>
                </label>
                <input type="file" id="avatarFileInput" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;" onchange="handleAvatarSelected(event)">
            </div>
            <p class="profile-avatar-hint">Format JPG, PNG, WEBP (Maksimum 2MB)</p>
        </div>

        <div class="profile-tabs-nav">
            <button type="button" class="profile-tab-btn active" onclick="switchProfileTab('tab-maklumat', event)">Maklumat</button>
            <button type="button" class="profile-tab-btn" onclick="switchProfileTab('tab-keselamatan', event)">Keselamatan</button>
            <button type="button" class="profile-tab-btn" onclick="switchProfileTab('tab-pin', event)">PIN</button>
        </div>

        <!-- Tab 1: Maklumat Asas -->
        <form id="tab-maklumat" class="profile-tab-content active" onsubmit="handleUpdateProfile(event)">
            <div class="auth-input-group">
                <label style="font-size:12px; margin-bottom:4px; display:block; color:var(--teks-pudar);">Nama Penuh</label>
                <span class="auth-input-icon"><i class="fa-solid fa-user"></i></span>
                <input type="text" id="prof-name" value="<?= htmlspecialchars($userName) ?>" placeholder="Nama Penuh" required>
            </div>

            <div class="auth-input-group">
                <label style="font-size:12px; margin-bottom:4px; display:block; color:var(--teks-pudar);">Alamat Emel</label>
                <span class="auth-input-icon"><i class="fa-solid fa-envelope"></i></span>
                <input type="email" id="prof-email" value="<?= htmlspecialchars($userEmail) ?>" readonly style="opacity: 0.7; cursor: not-allowed;" title="Emel tidak boleh diubah">
            </div>

            <div class="auth-input-group">
                <label style="font-size:12px; margin-bottom:4px; display:block; color:var(--teks-pudar);">Nombor WhatsApp</label>
                <span class="auth-input-icon"><i class="fa-brands fa-whatsapp"></i></span>
                <input type="tel" id="prof-phone" value="<?= htmlspecialchars($userPhone) ?>" placeholder="Contoh: 01156455981" required>
            </div>

            <button type="submit" class="auth-btn-submit">Simpan Maklumat</button>
        </form>

        <!-- Tab 2: Keselamatan (Kata Laluan) -->
        <form id="tab-keselamatan" class="profile-tab-content" onsubmit="handleChangePassword(event)">
            <div class="auth-input-group auth-password-container">
                <label style="font-size:12px; margin-bottom:4px; display:block; color:var(--teks-pudar);">Kata Laluan Semasa</label>
                <span class="auth-input-icon"><i class="fa-solid fa-lock"></i></span>
                <input type="password" id="prof-curr-pass" placeholder="Masukkan kata laluan semasa" required>
                <span class="auth-toggle-password" onclick="toggleAuthPassword('prof-curr-pass')">
                    <i class="fa-solid fa-eye"></i>
                </span>
            </div>

            <div class="auth-input-group auth-password-container">
                <label style="font-size:12px; margin-bottom:4px; display:block; color:var(--teks-pudar);">Kata Laluan Baharu</label>
                <span class="auth-input-icon"><i class="fa-solid fa-key"></i></span>
                <input type="password" id="prof-new-pass" placeholder="Min. 8 karakter (Huruf & Nombor)" required>
                <span class="auth-toggle-password" onclick="toggleAuthPassword('prof-new-pass')">
                    <i class="fa-solid fa-eye"></i>
                </span>
            </div>

            <div class="auth-input-group auth-password-container">
                <label style="font-size:12px; margin-bottom:4px; display:block; color:var(--teks-pudar);">Sahkan Kata Laluan Baharu</label>
                <span class="auth-input-icon"><i class="fa-solid fa-check-double"></i></span>
                <input type="password" id="prof-confirm-pass" placeholder="Masukkan semula kata laluan baharu" required>
                <span class="auth-toggle-password" onclick="toggleAuthPassword('prof-confirm-pass')">
                    <i class="fa-solid fa-eye"></i>
                </span>
            </div>

            <button type="submit" class="auth-btn-submit">Kemaskini Kata Laluan</button>
        </form>

        <!-- Tab 3: PIN Keselamatan 6-Digit -->
        <form id="tab-pin" class="profile-tab-content" onsubmit="handleUpdatePin(event)">
            <p style="font-size: 13px; color: var(--teks-pudar); margin-bottom: 15px; line-height: 1.5;">
                Tetapkan atau kemaskini PIN keselamatan 6-digit untuk transaksi pantas dan pengesahan akaun.
            </p>

            <div class="auth-input-group auth-password-container">
                <label style="font-size:12px; margin-bottom:4px; display:block; color:var(--teks-pudar);">PIN 6-Digit</label>
                <span class="auth-input-icon"><i class="fa-solid fa-shield"></i></span>
                <input type="password" id="prof-pin" maxlength="6" pattern="[0-9]{6}" inputmode="numeric" placeholder="Contoh: 123456" required>
                <span class="auth-toggle-password" onclick="toggleAuthPassword('prof-pin')">
                    <i class="fa-solid fa-eye"></i>
                </span>
            </div>

            <button type="submit" class="auth-btn-submit">Simpan PIN</button>
        </form>
    </div>
</div>

<!-- ==========================================
     FAIL-FAIL JAVASCRIPT
     ========================================== -->
<script src="js/auth.js?v=<?= time() ?>"></script>
<script src="js/starlight.js?v=<?= time() ?>"></script>

</body>
</html>
