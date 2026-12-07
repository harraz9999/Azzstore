<?php
// jasa-callback.php - Halaman Jasa Callback Mobile Legends Azzstore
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

$callbackPackages = [];
$searchCatalog = [];
$bannerImgUrl = 'https://arleta.site/interactivelink/4533/IMG_2758.jpeg';

try {
    $pkgStmt = $pdo->query("SELECT title, display_title, price, original_price FROM service_packages WHERE page_slug = 'jasa-callback' AND is_active = 1 ORDER BY sort_order ASC, id ASC");
    $callbackPackages = $pkgStmt ? $pkgStmt->fetchAll() : [];

    $catStmt = $pdo->query("SELECT title, subtitle, image_url, target_url FROM catalog_services ORDER BY sort_order ASC, id ASC");
    $catalogServices = $catStmt ? $catStmt->fetchAll() : [];
    foreach ($catalogServices as $c) {
        $searchCatalog[] = [
            'nama'    => trim($c['title'] . ' ' . $c['subtitle']),
            'subtext' => $c['subtitle'],
            'img'     => $c['image_url'],
            'url'     => $c['target_url']
        ];
        $tUrl   = strtolower(trim((string)($c['target_url'] ?? '')));
        $cTitle = strtolower(trim((string)($c['title'] ?? '')));
        if (
            !empty($c['image_url'])
            && (strpos($tUrl, 'jasa-callback.php') !== false || strpos($cTitle, 'callback') !== false)
        ) {
            $bannerImgUrl = $c['image_url'];
        }
    }
} catch (PDOException $e) {
    $callbackPackages = [];
}

$storeSysSettings = getSiteSettings($pdo, [
    'notif_enable_web_toast' => '1',
]);

checkStoreMaintenanceMode($pdo);
$pageSeo = getPageSeoConfig($pdo, 'jasa-callback', 'AZZSTORE - Jasa Callback Mobile Legends', 'Perkhidmatan Jasa Callback Mobile Legends pantas, terjamin dan selamat di Azzstore.', true);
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

    <!-- Fail CSS Utama & Halaman Jasa Callback -->
    <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="css/jasa-callback.css?v=<?= time() ?>">
</head>
<body data-logged-in="<?= $isLoggedIn ? 'true' : 'false' ?>">
<script>window.AZZ_IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;</script>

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

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- ==========================================
     SIDEBAR MODEN AZZSTORE
     ========================================== -->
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

        <?php if ($isLoggedIn): ?>
          <?php if (in_array($userRole, ['admin', 'staff', 'superadmin', 'owner'], true)): ?>
            <a href="admin.php" class="sidebar-item" style="text-decoration: none;">
                <i class="fa-solid fa-gauge-high"></i>
                <span><?= $userRole === 'staff' ? 'Panel Staf' : 'Panel Admin' ?></span>
            </a>
          <?php endif; ?>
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
          <!-- Tetapan Profil (Bila Sudah Login) -->
          <div class="sidebar-item" onclick="openProfileModal()" style="cursor: pointer;">
              <i class="fa-solid fa-user-gear"></i>
              <span>Tetapan Profil</span>
          </div>

          <!-- Butang Log Keluar Merah (Kekal Seperti Asal) -->
          <div class="sidebar-item sidebar-logout" onclick="handleLogout(event)" style="cursor: pointer;">
              <i class="fa-solid fa-right-from-bracket"></i>
              <span>Log Keluar</span>
          </div>
        <?php else: ?>
          <!-- Butang Log Masuk / Daftar (Bila Belum Login) -->
          <div class="sidebar-item" onclick="openAuthModal()" style="cursor: pointer;">
              <i class="fa-solid fa-right-to-bracket icon-login"></i>
              <span>Daftar Masuk / Log Masuk</span>
          </div>
        <?php endif; ?>
    </div>
</nav>

<!-- ==========================================
     KANDUNGAN UTAMA HALAMAN (MAIN CONTENT)
     ========================================== -->
<?php include __DIR__ . '/quick-nav-bar.php'; ?>
<main class="main-content">

    <!-- Banner Utama Produk -->
    <div class="product-banner-container">
        <div class="product-banner-wrapper">
            <img src="<?= htmlspecialchars($bannerImgUrl) ?>" alt="Banner Jasa Callback" class="product-banner-img">
            <h1 class="product-title-overlay">Jasa Callback Mobile Legends</h1>
        </div>
    </div>

    <!-- Banner Ciri-ciri Servis -->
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

    <!-- Deskripsi Servis Callback -->
    <section class="game-desc-box">
        <h2 class="game-desc-heading">Deskripsi Game</h2>
        <p class="game-desc-text">
            Jasa Callback Mobile Legends Merupakan Jasa Yang Hanya Memerlukan Kode Undangan Untuk Menyelesaikan Misi Callback Memanggil Player Mobile Legends Yang Sudah Tidak Aktif. Pastikan Korang Sudah Faham dengan Syarat dan Peraturan Yang Ada.
        </p>
        <button type="button" class="btn-cara-beli" onclick="openModal()">
            <i class="fa-solid fa-circle-info"></i> Lihat Cara Pembelian
        </button>
    </section>

    <!-- LANGKAH 1: Masukkan Data Akaun -->
    <section class="account-data-box" id="section-akaun">
        <div class="account-data-header">
            <div class="account-step-num">1</div>
            <h2 class="account-data-title">Masukkan Data Akaun</h2>
        </div>
        <div class="account-data-body">
            <div class="form-group">
                <label for="gameId">ID</label>
                <input type="text" id="gameId" class="input-field" placeholder="Masukkan ID Game (Contoh: 12345678)" required>
            </div>

            <div class="form-group">
                <label for="nickname">Nickname</label>
                <input type="text" id="nickname" class="input-field" placeholder="Masukkan Nickname Game" required>
            </div>

            <div class="form-group">
                <label for="invitationCode">Kod Undangan</label>
                <input type="text" id="invitationCode" class="input-field" placeholder="Masukkan Kod Undangan Callback" required>
            </div>
        </div>
    </section>

    <!-- LANGKAH 2: Pilih Order Pakej Callback -->
    <section class="account-data-box" id="section-order">
        <div class="account-data-header">
            <div class="account-step-num">2</div>
            <h2 class="account-data-title">Pilih Order</h2>
        </div>

        <div class="account-data-body">
            <div class="badge-clean-text">
                <img src="https://arleta.site/interactivelink/4533/IMG_2515-1.gif" alt="Proses"> Proses 24 Jam (Max 48 Jam)
            </div>

            <?php if (empty($callbackPackages)): ?>
            <!-- Paparan Gangguan Sekiranya Tiada Pakej Aktif -->
            <div class="maintenance-container">
                <i class="fa-solid fa-triangle-exclamation maintenance-icon"></i>
                <h3 class="maintenance-title">Produk Dalam Gangguan</h3>
                <p class="maintenance-desc">
                    Maaf, perkhidmatan untuk Jasa Callback Mobile Legends sedang dalam penyelenggaraan sistem sementara waktu. Sila semak semula sebentar lagi atau hubungi admin.
                </p>
            </div>
            <?php else: ?>
            <!-- Senarai Kad Pakej Jasa Callback Dinamik -->
            <div class="order-grid">
                <?php foreach ($callbackPackages as $pkg): ?>
                    <?php
                    $displayTitle = !empty($pkg['display_title']) ? $pkg['display_title'] : $pkg['title'];
                    $fullTitle    = $pkg['title'];
                    $priceNum     = (float)$pkg['price'];
                    ?>
                    <div class="order-card" 
                         data-title="<?= htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8') ?>" 
                         data-full-title="<?= htmlspecialchars($fullTitle, ENT_QUOTES, 'UTF-8') ?>" 
                         data-price="<?= number_format($priceNum, 2, '.', '') ?>" 
                         onclick="selectOrder(this)">
                        <div class="order-selected-badge">Dipilih</div>
                        <h3 class="order-item-title"><?= htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8') ?></h3>
                        <div class="price-container">
                            <span class="current-price">RM <?= number_format($priceNum, 2) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- LANGKAH 3: Pilih Kaedah Pembayaran -->
    <section class="account-data-box" id="section-pembayaran">
        <div class="account-data-header">
            <div class="account-step-num">3</div>
            <h2 class="account-data-title">Pilih Kaedah Pembayaran</h2>
        </div>

        <div class="account-data-body">
            <div class="payment-method-container">
                <!-- FPX Online Banking -->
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

    <!-- LANGKAH 4: Data Pembeli -->
    <section class="account-data-box" id="section-pembeli">
        <div class="account-data-header">
            <div class="account-step-num">4</div>
            <h2 class="account-data-title">Data Pembeli</h2>
        </div>
        <div class="account-data-body">
            <div class="form-group">
                <label for="whatsappNumber">Nombor WhatsApp</label>
                <input type="text" id="whatsappNumber" class="input-field" value="<?= htmlspecialchars($userPhone) ?>" placeholder="01xxxxxxxx" required>
            </div>
        </div>
    </section>

    <!-- LANGKAH 5: Input Jumlah Kuantiti -->
    <section class="account-data-box">
        <div class="account-data-header">
            <div class="account-step-num">5</div>
            <h2 class="account-data-title">Input Jumlah</h2>
        </div>
        <div class="account-data-body">
            <div class="form-group">
                <label>Kuantiti Pembelian</label>
                <div class="quantity-control-wrapper">
                    <button type="button" class="quantity-btn btn-minus" onclick="decreaseQuantity()" aria-label="Kurangkan Kuantiti">-</button>
                    <div class="quantity-value" id="quantityDisplay">1</div>
                    <button type="button" class="quantity-btn btn-plus" onclick="increaseQuantity()" aria-label="Tambah Kuantiti">+</button>
                </div>
            </div>
        </div>
    </section>

    <!-- LANGKAH 6: Penilaian & Ulasan Pelanggan -->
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
                <h3 class="add-review-title">
                    <i class="fa-solid fa-pen-to-square" style="color:var(--primary-cyan);"></i> Tulis Ulasan Anda
                </h3>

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
                        <input type="text" id="reviewName" class="input-field" value="<?= htmlspecialchars($userName) ?>" placeholder="Contoh: Farhan / PlayerML" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 16px;">
                        <label for="reviewText">Komen & Pengalaman Servis Kami</label>
                        <textarea id="reviewText" class="input-field review-textarea" placeholder="Tuliskan ulasan mengenai kelajuan & perkhidmatan Jasa Callback di AZZSTORE..." required></textarea>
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
     STICKY BOTTOM BAR
     ========================================== -->
<div class="sticky-bottom-bar" id="stickyBottomBar">
    <div class="sticky-info-area">
        <p class="sticky-price" id="stickyPriceDisplay">RM 0.00</p>
        <p class="sticky-order-details" id="stickyOrderDisplay">Sila pilih Jenis Order</p>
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
     FOOTER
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
                <a href="https://wa.me/601156455981" target="_blank" rel="noopener noreferrer">Hubungi Kami</a>
                <a href="https://whatsapp.com/channel/0029VbCSB6HK5cDAigYgqR3j" target="_blank" rel="noopener noreferrer">Channel whatsapp</a>
            </div>
        </div>
        <div class="footer-section">
            <h3 class="footer-heading">Ikuti Kami</h3>
            <div class="social-media-box">
                <a href="https://www.tiktok.com/@animespot.glob?_r=1&_t=ZS-96lVKPbwc6a" target="_blank" rel="noopener noreferrer" class="social-icon" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
                <a href="https://www.instagram.com/azz.storemlbb?utm_source=qr" target="_blank" rel="noopener noreferrer" class="social-icon" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <a href="https://wa.me/601156455981" target="_blank" rel="noopener noreferrer" class="social-icon" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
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
     MODAL POPUP: NOTA PENTING / SYARAT & PERATURAN
     ========================================== -->
<div class="modal-overlay hidden" id="popupModal">
    <div class="modal-box" tabindex="-1">
        <div class="modal-header">
            <div class="header-title"><i class="fa-solid fa-bell"></i> NOTA PENTING</div>
            <button class="close-x" onclick="closeModal()" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body">
            <div class="sub-title"><i class="fa-solid fa-triangle-exclamation" style="color: var(--primary-cyan);"></i> Syarat &amp; Peraturan Jasa Callback ‼️</div>
            <hr class="divider">
            <ul class="modal-list">
                <li>Masukkan ID, Nickname, &amp; Kod Undangan.</li>
                <li>Pilih order.</li>
                <li>Pilih Kaedah Pembayaran.</li>
                <li>Masukkan Nombor WhatsApp Anda.</li>
                <li>Masukkan Kod Promo Jika Ada.</li>
                <li>Klik Lakukan Pembayaran &amp; Selesaikan Pembayaranmu.</li>
                <li>Diproses Sesuai Giliran Satu Persatu.</li>
                <li>Membeli = Faham S&amp;K dan Bersedia Menunggu Wajib Sabar Dan Tidak Terburu-buru.</li>
            </ul>
            <div class="warning-text">
                ‼️ Jika Admin Belum Menghubungi anda Dalam 24 Jam, Silahkan WhatsApp Admin <a href="https://wa.me/601156455981" class="phone-link" target="_blank" rel="noopener noreferrer">601156455981</a> kerana mungkin nombor WhatsApp anda Salah.
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-tutup" onclick="closeModal()">TUTUP</button>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL PENGESAHAN PESANAN (CONFIRM MODAL)
     ========================================== -->
<div class="modal-overlay hidden" id="confirmModal">
    <div class="confirm-modal-box">
        <div class="confirm-header-bar">
            <button class="close-x-confirm" onclick="closeConfirmModal()" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="confirm-scrollable">
            <div class="confirm-title-area">
                <h2>Konfirmkan Pesanan Anda</h2>
                <p>Pastikan data akaun betul, Kemudian boleh klik <strong>Selesaikan Pembayaran</strong></p>
            </div>
            <div class="confirm-table">
                <div class="confirm-row">
                    <div class="confirm-label">ID Game</div>
                    <div class="confirm-value" id="c-userid">-</div>
                </div>
                <div class="confirm-row">
                    <div class="confirm-label">Nickname</div>
                    <div class="confirm-value" id="c-nickname">-</div>
                </div>
                <div class="confirm-row">
                    <div class="confirm-label">Kod Undangan</div>
                    <div class="confirm-value" id="c-invitation">-</div>
                </div>
                <div class="confirm-row">
                    <div class="confirm-label">Order</div>
                    <div class="confirm-value" id="c-layanan">-</div>
                </div>
                <div class="confirm-row">
                    <div class="confirm-label">Data</div>
                    <div class="confirm-value" id="c-data" style="justify-content: flex-start !important; text-align: left !important; direction: ltr !important;">-</div>
                </div>
            </div>

            <div class="cp-header">
                <div class="cp-left">
                    <img src="<?= htmlspecialchars($bannerImgUrl) ?>" alt="Produk" class="cp-image">
                    <div class="cp-text">
                        <div class="cp-title" id="c2-title">Produk Title x1</div>
                        <div class="cp-subtitle">Jasa Callback Mobile Legends</div>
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

                <button type="button" class="btn-selesaikan-new" onclick="processFinalPayment()">
                    <i class="fa-solid fa-money-bill-wave"></i> Selesaikan Pembayaran
                </button>

                <div class="cwc-secure-text">
                    <i class="fa-solid fa-circle-check"></i> Pembayaran anda dijamin selamat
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
                <img src="images/pesanan-berjaya.gif" alt="Pesanan Berjaya" class="order-success-gif">
            </div>
            <h3 class="order-success-title">Pesanan Berjaya Dihantar!</h3>
            <p class="order-success-desc">Data pesanan jasa callback anda telah selamat didaftarkan ke dalam sistem kami.</p>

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
     MODAL LOG MASUK & DAFTAR (AUTH MODAL)
     ========================================== -->
<div id="authModalOverlay" class="auth-modal-overlay" onclick="closeAuthModalOutside(event)">
    <div class="auth-container">
        <button type="button" class="auth-close-btn" onclick="closeAuthModal()" aria-label="Tutup">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <h2 style="font-size: 20px; font-weight: 800; margin-bottom: 6px; text-align: center;">
            Selamat Datang di <br><span style="color: var(--primary-cyan);">AZZSTORE</span>
        </h2>
        <p id="auth-form-desc" style="font-size: 13px; color: var(--teks-pudar); text-align: center; margin-bottom: 20px;">
            Sila log masuk ke akaun anda atau daftar ahli baharu.
        </p>

        <div id="error-box" class="error-notification"></div>
        <div id="success-box" class="success-notification"></div>

        <div class="auth-tabs" id="auth-tabs">
            <div class="auth-tab active" onclick="showAuthForm('login', event)">Masuk</div>
            <div class="auth-tab" onclick="showAuthForm('register', event)">Daftar</div>
        </div>

        <!-- Borang Masuk -->
        <form id="login" class="auth-form-section active" onsubmit="handleLogin(event)" novalidate>
            <div class="auth-input-group">
                <label for="login-username">Emel atau Nama Pengguna</label>
                <span class="auth-input-icon"><i class="fa-solid fa-user"></i></span>
                <input type="text" id="login-username" placeholder="Masukkan emel atau nama pengguna" required>
            </div>

            <div class="auth-input-group auth-password-container">
                <label for="login-password">Kata Laluan</label>
                <span class="auth-input-icon"><i class="fa-solid fa-lock"></i></span>
                <input type="password" id="login-password" placeholder="Masukkan kata laluan" required>
                <span class="auth-toggle-password" onclick="toggleAuthPassword('login-password')">
                    <i class="fa-regular fa-eye eye-icon"></i>
                </span>
            </div>

            <span class="auth-forgot-link" onclick="showForgotPassword()">Lupa Kata Laluan?</span>
            <button type="submit" class="auth-btn-submit">Masuk Sekarang</button>
        </form>

        <!-- Borang Daftar -->
        <form id="register" class="auth-form-section" onsubmit="handleRegister(event)" novalidate>
            <div class="auth-input-group">
                <label for="reg-name">Nama Penuh</label>
                <span class="auth-input-icon"><i class="fa-solid fa-user"></i></span>
                <input type="text" id="reg-name" placeholder="Masukkan nama penuh" required>
            </div>

            <div class="auth-input-group">
                <label for="reg-email">Alamat Emel</label>
                <span class="auth-input-icon"><i class="fa-solid fa-envelope"></i></span>
                <input type="email" id="reg-email" placeholder="Masukkan alamat emel" required>
            </div>

            <div class="auth-input-group">
                <label for="reg-phone">Nombor WhatsApp</label>
                <span class="auth-input-icon"><i class="fa-solid fa-phone"></i></span>
                <input type="tel" id="reg-phone" placeholder="Contoh: 0123456789" required>
            </div>

            <div class="auth-input-group auth-password-container">
                <label for="reg-password">Kata Laluan</label>
                <span class="auth-input-icon"><i class="fa-solid fa-lock"></i></span>
                <input type="password" id="reg-password" placeholder="Min. 8 aksara (Huruf & Nombor)" required>
                <span class="auth-toggle-password" onclick="toggleAuthPassword('reg-password')">
                    <i class="fa-regular fa-eye eye-icon"></i>
                </span>
            </div>

            <div class="auth-input-group auth-password-container">
                <label for="reg-password-confirm">Sahkan Kata Laluan</label>
                <span class="auth-input-icon"><i class="fa-solid fa-lock"></i></span>
                <input type="password" id="reg-password-confirm" placeholder="Masukkan semula kata laluan" required>
                <span class="auth-toggle-password" onclick="toggleAuthPassword('reg-password-confirm')">
                    <i class="fa-regular fa-eye eye-icon"></i>
                </span>
            </div>

            <button type="submit" class="auth-btn-submit">Daftar Akaun</button>
        </form>

        <!-- Borang Lupa Kata Laluan -->
        <form id="forgot-password" class="auth-form-section" onsubmit="handleForgotPassword(event)" novalidate>
            <div class="auth-input-group">
                <label for="forgot-input">Emel atau Nombor Telefon</label>
                <span class="auth-input-icon"><i class="fa-solid fa-envelope"></i></span>
                <input type="text" id="forgot-input" placeholder="Masukkan emel atau no. telefon berdaftar" required>
            </div>

            <button type="submit" class="auth-btn-submit">Hantar Pautan Reset</button>
            <span class="auth-back-link" onclick="backToLogin()">Kembali ke Log Masuk</span>
        </form>
    </div>
</div>

<?php if ($isLoggedIn): ?>
<!-- ==========================================
     MODAL PROFIL PENGGUNA (PROFILE MODAL)
     ========================================== -->
<div id="profileModalOverlay" class="profile-modal-overlay" onclick="closeProfileModalOutside(event)">
    <div class="profile-modal-container">
        <button type="button" class="auth-close-btn" onclick="closeProfileModal()" aria-label="Tutup">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <h2 class="profile-modal-title">Profil Saya</h2>
        <p class="profile-modal-subtitle">Kemaskini maklumat peribadi dan kata laluan anda.</p>

        <div id="profile-error-box" class="error-notification"></div>
        <div id="profile-success-box" class="success-notification"></div>

        <div class="profile-tabs-nav">
            <button type="button" class="profile-tab-btn active" onclick="switchProfileTab('info', event)">Maklumat</button>
            <button type="button" class="profile-tab-btn" onclick="switchProfileTab('password', event)">Kata Laluan</button>
        </div>

        <div id="tab-profile-info" class="profile-tab-content active">
            <form id="profileInfoForm" onsubmit="handleProfileUpdate(event)">
                <div class="profile-avatar-section">
                    <div class="profile-avatar-preview-wrap">
                        <img id="profileAvatarPreview" src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar" class="profile-avatar-large">
                        <label for="avatarFileInput" class="profile-avatar-upload-btn" title="Muat Naik Gambar">
                            <i class="fa-solid fa-camera"></i>
                        </label>
                        <input type="file" id="avatarFileInput" accept="image/png, image/jpeg, image/webp" style="display:none;" onchange="previewAvatarImage(this)">
                    </div>
                    <div class="profile-avatar-hint">Format: JPG, PNG, WEBP (Maks: 2MB)</div>
                </div>

                <div class="auth-input-group">
                    <label for="prof-name">Nama Penuh</label>
                    <span class="auth-input-icon"><i class="fa-solid fa-user"></i></span>
                    <input type="text" id="prof-name" value="<?= htmlspecialchars($userName) ?>" required>
                </div>

                <div class="auth-input-group">
                    <label for="prof-email">Alamat Emel</label>
                    <span class="auth-input-icon"><i class="fa-solid fa-envelope"></i></span>
                    <input type="email" id="prof-email" value="<?= htmlspecialchars($userEmail) ?>" required>
                </div>

                <div class="auth-input-group">
                    <label for="prof-phone">Nombor WhatsApp</label>
                    <span class="auth-input-icon"><i class="fa-solid fa-phone"></i></span>
                    <input type="tel" id="prof-phone" value="<?= htmlspecialchars($userPhone) ?>" required>
                </div>

                <button type="submit" class="auth-btn-submit">Simpan Perubahan</button>
            </form>
        </div>

        <div id="tab-profile-password" class="profile-tab-content">
            <form id="profilePasswordForm" onsubmit="handlePasswordUpdate(event)">
                <div class="auth-input-group auth-password-container">
                    <label for="prof-curr-pass">Kata Laluan Semasa</label>
                    <span class="auth-input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="prof-curr-pass" placeholder="Masukkan kata laluan semasa" required>
                    <span class="auth-toggle-password" onclick="toggleAuthPassword('prof-curr-pass')">
                        <i class="fa-regular fa-eye eye-icon"></i>
                    </span>
                </div>

                <div class="auth-input-group auth-password-container">
                    <label for="prof-new-pass">Kata Laluan Baharu</label>
                    <span class="auth-input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="prof-new-pass" placeholder="Min. 8 aksara" required>
                    <span class="auth-toggle-password" onclick="toggleAuthPassword('prof-new-pass')">
                        <i class="fa-regular fa-eye eye-icon"></i>
                    </span>
                </div>

                <div class="auth-input-group auth-password-container">
                    <label for="prof-conf-pass">Sahkan Kata Laluan Baharu</label>
                    <span class="auth-input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="prof-conf-pass" placeholder="Ulang kata laluan baharu" required>
                    <span class="auth-toggle-password" onclick="toggleAuthPassword('prof-conf-pass')">
                        <i class="fa-regular fa-eye eye-icon"></i>
                    </span>
                </div>

                <button type="submit" class="auth-btn-submit">Tukar Kata Laluan</button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- SUNTINGAN DATA PRODUK UNTUK CARIAN PANTAS -->
<script>
    window.AZZSTORE_PRODUCTS = <?= json_encode($searchCatalog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>

<!-- Skrip JavaScript Asas & Halaman Jasa Callback -->
<script src="js/auth.js?v=<?= time() ?>"></script>
<script src="js/jasa-callback.js?v=<?= time() ?>"></script>

</body>
</html>
