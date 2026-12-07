<?php
// diamond-mobile-legends-via-id-server.php - Halaman Topup Diamond Mobile Legends Via ID Server Azzstore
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

$diamondPackages = [];
$regularDiamondPackages = [];
$passPackages = [];
$customDiamondGroups = [];
$customDiamondIcons  = [];
$searchCatalog = [];

// Gambar lalai dari homepage untuk Diamond Mobile Legends (IMG_2845.jpeg)
$bannerImgUrl = 'https://arleta.site/interactivelink/4533/IMG_2845.jpeg';

try {
    $pkgStmt = $pdo->query("SELECT title, display_title, price, original_price, sub_category, sub_category_icon FROM service_packages WHERE (page_slug = 'diamond-mobile-legends-via-id-server' OR page_slug = 'diamond-id-server') AND is_active = 1 ORDER BY sort_order ASC, id ASC");
    $diamondPackages = $pkgStmt ? $pkgStmt->fetchAll() : [];

    foreach ($diamondPackages as $pkg) {
        $rawSub  = trim((string)($pkg['sub_category'] ?? ''));
        $rawIcon = trim((string)($pkg['sub_category_icon'] ?? ''));
        if ($rawSub !== '') {
            $lowSub = strtolower($rawSub);
            if ($lowSub === 'pilihan diamond' || $lowSub === 'diamond') {
                $regularDiamondPackages[] = $pkg;
            } elseif ($lowSub === 'weekly pass & pass' || $lowSub === 'pass') {
                $passPackages[] = $pkg;
            } else {
                if (!isset($customDiamondGroups[$rawSub])) {
                    $customDiamondGroups[$rawSub] = [];
                }
                if ($rawIcon !== '' && empty($customDiamondIcons[$rawSub])) {
                    $customDiamondIcons[$rawSub] = $rawIcon;
                }
                $customDiamondGroups[$rawSub][] = $pkg;
            }
            continue;
        }
        $rawTitle = strtolower($pkg['title'] . ' ' . $pkg['display_title']);
        if (strpos($rawTitle, 'pass') !== false || strpos($rawTitle, 'weekly') !== false || strpos($rawTitle, 'twilight') !== false) {
            $passPackages[] = $pkg;
        } else {
            $regularDiamondPackages[] = $pkg;
        }
    }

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
            && (strpos($tUrl, 'diamond-mobile-legends-via-id-server.php') !== false || (strpos($cTitle, 'diamond') !== false && strpos($cTitle, 'id & server') !== false))
        ) {
            $bannerImgUrl = $c['image_url'];
        }
    }
} catch (PDOException $e) {
    $diamondPackages = [];
}

$storeSysSettings = getSiteSettings($pdo, [
    'notif_enable_web_toast' => '1',
]);

checkStoreMaintenanceMode($pdo);
$pageSeo = getPageSeoConfig($pdo, 'diamond-mobile-legends-via-id-server', 'AZZSTORE - Diamond Mobile Legends Via ID Server', '', true);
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

    <!-- Fail CSS Utama & Halaman Diamond Mobile Legends Via ID Server -->
    <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="css/diamond-mobile-legends-via-id-server.css?v=<?= time() ?>">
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
     SIDEBAR MODEN AZZSTORE (TANPA ULASAN PELANGGAN)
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

          <!-- Butang Log Keluar Merah -->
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
     KANDUNGAN UTAMA HALAMAN DIAMOND VIA ID SERVER
     ========================================== -->
<?php include __DIR__ . '/quick-nav-bar.php'; ?>
<main class="main-content">

    <!-- BANNER PRODUK -->
    <div class="product-banner-container">
        <div class="product-banner-wrapper">
            <img src="<?= htmlspecialchars($bannerImgUrl) ?>" alt="Banner Diamond Mobile Legends Via ID Server" class="product-banner-img">
            <h1 class="product-title-overlay">Diamond Mobile Legends Via ID Server</h1>
        </div>
    </div>

    <!-- SEKSYEN FEATURES BANNER -->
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

    <!-- DESKRIPSI GAME -->
    <section class="game-desc-box">
        <h2 class="game-desc-heading"><i class="fa-solid fa-gamepad"></i> Deskripsi Game</h2>
        <p class="game-desc-text">
            Top Up Diamond Mobile Legends Bang Bang (Malaysia) pantas, murah dan terpercaya di AZZSTORE. Pembelian diproses secara automatik 1-5 minit hanya menggunakan User ID &amp; Server ID tanpa perlu login ke akaun anda!
        </p>
        <button type="button" class="btn-cara-beli" onclick="openModal()">
            <i class="fa-solid fa-circle-info"></i> Lihat Cara Pembelian
        </button>
    </section>

    <!-- LANGKAH 1: MASUKKAN DATA AKAUN (USER ID & SERVER ID) -->
    <section class="account-data-box" id="section-akaun">
        <div class="account-data-header">
            <div class="account-step-num">1</div>
            <h2 class="account-data-title">Masukkan Data Akaun</h2>
        </div>

        <div class="account-data-body">
            <div class="form-row-split">
                <div class="form-group user-id-width">
                    <label for="userId">User ID</label>
                    <input type="text" id="userId" class="input-field" placeholder="Contoh: 12345678" required>
                </div>
                <div class="form-group server-width">
                    <label for="serverId">Server (Zone ID)</label>
                    <input type="text" id="serverId" class="input-field" placeholder="Contoh: 2145" required>
                </div>
            </div>
            <small style="color: var(--teks-pudar); font-size: 12px; margin-top: -5px;">
                *Untuk mencari User ID &amp; Server anda, klik avatar profil anda dalam permainan Mobile Legends. Contoh: 12345678 (2145).
            </small>
        </div>
    </section>

    <!-- LANGKAH 2: PILIH ORDER -->
    <section class="account-data-box" id="section-order">
        <div class="account-data-header">
            <div class="account-step-num">2</div>
            <h2 class="account-data-title">Pilih Order</h2>
        </div>

        <div class="account-data-body">
            <?php if (!empty($diamondPackages)): ?>
                <div class="order-tabs-container" style="flex-wrap: wrap;">
                    <button type="button" class="order-tab-btn active-tab" data-tab-key="diamond" onclick="switchOrderTab('diamond', this)">
                        <img src="https://arleta.site/interactivelink/4533/IMG_2514.gif" class="sub-cat-icon-gif" alt="Icon Diamond">
                        Pilihan Diamond
                    </button>
                    <button type="button" class="order-tab-btn" data-tab-key="pass" onclick="switchOrderTab('pass', this)">
                        <img src="https://arleta.site/interactivelink/4533/IMG_2512.gif" class="sub-cat-icon-gif" alt="Icon Pass">
                        Weekly Pass &amp; Pass
                    </button>
                    <?php $cIdx = 0; foreach ($customDiamondGroups as $cLabel => $cItems): $cKey = 'custom-' . (++$cIdx); $cIcon = $customDiamondIcons[$cLabel] ?? ''; ?>
                    <button type="button" class="order-tab-btn" data-tab-key="<?= htmlspecialchars($cKey) ?>" onclick="switchOrderTab('<?= htmlspecialchars($cKey) ?>', this)">
                        <?php if ($cIcon !== '' && strpos($cIcon, 'fa-') === 0): ?>
                            <i class="<?= htmlspecialchars($cIcon) ?>" style="font-size: 16px; color: var(--primary-cyan);"></i>
                        <?php elseif ($cIcon !== ''): ?>
                            <img src="<?= htmlspecialchars($cIcon) ?>" class="sub-cat-icon-gif" alt="<?= htmlspecialchars($cLabel) ?>">
                        <?php else: ?>
                            <i class="fa-solid fa-tags" style="font-size: 16px; color: var(--primary-cyan);"></i>
                        <?php endif; ?>
                        <?= htmlspecialchars($cLabel) ?>
                    </button>
                    <?php endforeach; ?>
                </div>

                <!-- Tab 1: Pilihan Diamond Biasa -->
                <div id="tab-diamond" class="products-grid-layout">
                    <?php if (!empty($regularDiamondPackages)): ?>
                        <?php foreach ($regularDiamondPackages as $pkg): ?>
                            <div class="product-item-card" onclick="selectProductCard(this, <?= (float)$pkg['price'] ?>, <?= htmlspecialchars((string)json_encode((string)($pkg['display_title'] ?: $pkg['title'])), ENT_QUOTES, 'UTF-8') ?>)">
                                <div class="order-selected-badge">Dipilih</div>
                                <div class="prod-card-title"><?= htmlspecialchars($pkg['display_title'] ?: $pkg['title'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if (!empty($pkg['original_price']) && (float)$pkg['original_price'] > (float)$pkg['price']): ?>
                                    <div style="font-size: 12px; color: #ef4444; text-decoration: line-through; font-weight: 600;">RM <?= number_format((float)$pkg['original_price'], 2) ?></div>
                                <?php endif; ?>
                                <div class="prod-card-price">RM <?= number_format((float)$pkg['price'], 2) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="grid-column: 1 / -1; text-align: center; padding: 25px 15px; color: var(--teks-pudar); font-size: 13px;">
                            Tiada pakej Diamond aktif pada masa ini.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tab 2: Pass & Promo -->
                <div id="tab-pass" class="products-grid-layout hidden">
                    <?php if (!empty($passPackages)): ?>
                        <?php foreach ($passPackages as $pkg): ?>
                            <div class="product-item-card" onclick="selectProductCard(this, <?= (float)$pkg['price'] ?>, <?= htmlspecialchars((string)json_encode((string)($pkg['display_title'] ?: $pkg['title'])), ENT_QUOTES, 'UTF-8') ?>)">
                                <div class="order-selected-badge">Dipilih</div>
                                <div class="prod-card-title"><?= htmlspecialchars($pkg['display_title'] ?: $pkg['title'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if (!empty($pkg['original_price']) && (float)$pkg['original_price'] > (float)$pkg['price']): ?>
                                    <div style="font-size: 12px; color: #ef4444; text-decoration: line-through; font-weight: 600;">RM <?= number_format((float)$pkg['original_price'], 2) ?></div>
                                <?php endif; ?>
                                <div class="prod-card-price">RM <?= number_format((float)$pkg['price'], 2) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="grid-column: 1 / -1; text-align: center; padding: 25px 15px; color: var(--teks-pudar); font-size: 13px;">
                            Tiada pakej Pass aktif pada masa ini.
                        </div>
                    <?php endif; ?>
                </div>

                <?php $cIdx = 0; foreach ($customDiamondGroups as $cLabel => $cItems): $cKey = 'custom-' . (++$cIdx); ?>
                <div id="tab-<?= htmlspecialchars($cKey) ?>" class="products-grid-layout hidden">
                    <?php foreach ($cItems as $pkg): ?>
                        <div class="product-item-card" onclick="selectProductCard(this, <?= (float)$pkg['price'] ?>, <?= htmlspecialchars((string)json_encode((string)($pkg['display_title'] ?: $pkg['title'])), ENT_QUOTES, 'UTF-8') ?>)">
                            <div class="order-selected-badge">Dipilih</div>
                            <div class="prod-card-title"><?= htmlspecialchars($pkg['display_title'] ?: $pkg['title'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php if (!empty($pkg['original_price']) && (float)$pkg['original_price'] > (float)$pkg['price']): ?>
                                <div style="font-size: 12px; color: #ef4444; text-decoration: line-through; font-weight: 600;">RM <?= number_format((float)$pkg['original_price'], 2) ?></div>
                            <?php endif; ?>
                            <div class="prod-card-price">RM <?= number_format((float)$pkg['price'], 2) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>

            <?php else: ?>
                <!-- Paparan Gangguan Sekiranya Tiada Pakej -->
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

    <!-- LANGKAH 3: PILIH KAEDAH PEMBAYARAN -->
    <section class="account-data-box" id="section-pembayaran">
        <div class="account-data-header">
            <div class="account-step-num">3</div>
            <h2 class="account-data-title">Pilih Kaedah Pembayaran</h2>
        </div>

        <div class="account-data-body">
            <div class="payment-method-container">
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

    <!-- LANGKAH 5: INPUT JUMLAH -->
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
            <h2 class="account-data-title">Penilaian &amp; Ulasan Pelanggan</h2>
        </div>

        <div class="account-data-body">
            <!-- Summary Rating Card -->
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

            <!-- Form Tambah Review -->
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
                        <input type="text" id="reviewName" class="input-field" placeholder="Contoh: KaptenAzz / Farhan" value="<?= htmlspecialchars($userName) ?>" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 16px;">
                        <label for="reviewText">Komen &amp; Pengalaman Servis Kami</label>
                        <textarea id="reviewText" class="input-field review-textarea" placeholder="Tuliskan ulasan mengenai kelajuan &amp; perkhidmatan di AZZSTORE..." required></textarea>
                    </div>

                    <button type="submit" class="btn-submit-review">
                        <i class="fa-solid fa-paper-plane"></i> Hantar Ulasan
                    </button>
                </form>
            </div>

            <!-- List Paparan Semua Reviews -->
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
<div class="sticky-bottom-bar show-bar" id="stickyBottomBar">
    <div class="sticky-info-area">
        <p class="sticky-price" id="stickyPriceDisplay">RM 0.00</p>
        <p class="sticky-order-details" id="stickyOrderDisplay"><?= !empty($diamondPackages) ? 'Belum Pilih Order' : 'Produk Dalam Gangguan' ?></p>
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
                <a href="https://www.tiktok.com/@animespot.glob?_r=1&_t=ZS-96lVKPbwc6a" class="social-icon"><i class="fa-brands fa-tiktok"></i></a>
                <a href="https://www.instagram.com/azz.storemlbb?utm_source=qr" class="social-icon"><i class="fa-brands fa-instagram"></i></a>
                <a href="https://wa.me/601156455981" target="_blank" class="social-icon"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
        </div>

        <div class="payment-section">
            <h3 class="footer-heading">Pembayaran</h3>
            <div class="payment-carousel-wrapper" id="paymentWrapper">
                <div class="payment-grid" id="paymentGrid">
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7688-1.jpeg" alt="Bank Islam"></div>
                    <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_2476.png" alt="Touch 'n Go"></div>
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
     MODAL 1: SYARAT & PANDUAN TOPUP VIA ID SERVER
     ========================================== -->
<div class="modal-overlay hidden" id="popupModal">
    <div class="modal-box" tabindex="-1">
        <div class="modal-header">
            <div class="header-title"><i class="fa-solid fa-bell"></i> NOTIS PENTING</div>
            <button type="button" class="close-x" onclick="closeModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body">
            <div class="sub-title"><i class="fa-solid fa-circle-exclamation" style="color: var(--primary-cyan);"></i> Panduan Topup Diamond Via ID Server</div>
            <hr class="divider">

            <div class="warning-text-box">
                PROSES AUTOMATIK 1-5 MINIT SETELAH PEMBAYARAN BERJAYA
            </div>

            <div class="sub-title-section">Cara &amp; Syarat Pesanan:</div>
            <ul class="modal-list">
                <li data-num="1">Masukkan User ID &amp; Server (Zone ID) akaun game anda dengan tepat.</li>
                <li data-num="2">Masukkan NickName akaun game anda untuk verifikasi.</li>
                <li data-num="3">Pilih pakej Diamond atau Pass yang diinginkan.</li>
                <li data-num="4">Pilih kaedah pembayaran selamat (FPX, QR DuitNow, E-Wallet).</li>
                <li data-num="5">Masukkan nombor WhatsApp aktif untuk menerima resit dan status pesanan.</li>
                <li data-num="6">Klik Teruskan Pembayaran dan selesaikan transaksi.</li>
                <li data-num="7">Diamond akan dihantar terus ke akaun Mobile Legends anda secara rasmi &amp; 100% Legal!</li>
            </ul>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-tutup" onclick="closeModal()">TUTUP</button>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL 2: PENGESAHAN PESANAN (CONFIRMATION MODAL)
     ========================================== -->
<div class="modal-overlay hidden" id="confirmModal">
    <div class="confirm-modal-box">
        <div class="confirm-header-bar">
            <button type="button" class="close-x-confirm" onclick="closeConfirmModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="confirm-scrollable">
            <div class="confirm-title-area">
                <h2>Konfirmkan Pesanan Anda</h2>
                <p>Pastikan data akaun betul, Lalu klik <strong>Selesaikan Pembayaran</strong></p>
            </div>
            <div class="confirm-table">
                <div class="confirm-row">
                    <div class="confirm-label">User ID</div>
                    <div class="confirm-value" id="c-userid">-</div>
                </div>
                <div class="confirm-row">
                    <div class="confirm-label">Server (Zone)</div>
                    <div class="confirm-value" id="c-server">-</div>
                </div>
                <div class="confirm-row">
                    <div class="confirm-label">Servis</div>
                    <div class="confirm-value" id="c-kategori-servis">-</div>
                </div>
                <div class="confirm-row">
                    <div class="confirm-label">Order</div>
                    <div class="confirm-value" id="c-layanan">-</div>
                </div>
                <div class="confirm-row">
                    <div class="confirm-label">Data penuh</div>
                    <div class="confirm-value" id="c-format-data" style="justify-content: flex-start !important; text-align: left !important; direction: ltr !important;">-</div>
                </div>
            </div>

            <div class="cp-header">
                <div class="cp-left">
                    <img src="<?= htmlspecialchars($bannerImgUrl) ?>" alt="Produk" class="cp-image">
                    <div class="cp-text">
                        <div class="cp-title" id="c2-title">Produk Title x1</div>
                        <div class="cp-subtitle" id="c2-subtitle-cat">Diamond Mobile Legends Via ID Server</div>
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
            <p class="order-success-desc">Data pesanan Diamond Mobile Legends Via ID Server anda telah selamat didaftarkan ke dalam sistem kami.</p>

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

        <!-- Borang Log Masuk (Login) -->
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

        <!-- Borang Pendaftaran (Register) -->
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

        <!-- Bahagian 1: Maklumat Profil & Muat Naik Gambar -->
        <div class="profile-section-card">
            <div class="profile-header-user">
                <div class="profile-avatar-wrapper">
                    <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar User" class="profile-avatar-img">
                    <span class="profile-avatar-badge"><i class="fa-brands fa-instagram"></i></span>
                </div>
                <div class="profile-user-info">
                    <h3 class="profile-user-name"><?= htmlspecialchars($userName ?: 'Pengguna Azzstore') ?></h3>
                    <p class="profile-user-email"><?= htmlspecialchars($userEmail ?: 'emel@azzstore.com') ?></p>
                </div>
            </div>

            <button type="button" class="btn-theme-ocean" style="margin-bottom: 18px;" onclick="document.getElementById('profilePicUpload').click()">
                Upload Foto Profile
            </button>
            <input type="file" id="profilePicUpload" style="display: none;" accept="image/*" onchange="handleAvatarUpload(event)">

            <div class="profile-field-group">
                <label>Nama Lengkap</label>
                <input type="text" id="profile-fullname-input" class="profile-field-input" value="<?= htmlspecialchars($userName) ?>">
            </div>

            <div class="profile-field-group">
                <label>Email</label>
                <input type="email" class="profile-field-input" value="<?= htmlspecialchars($userEmail) ?>" readonly>
            </div>

            <div class="profile-field-group">
                <label>Nomor Whatsapp</label>
                <input type="tel" id="profile-phone-input" class="profile-field-input" value="<?= htmlspecialchars($userPhone) ?>">
            </div>

            <button type="button" class="btn-theme-ocean" onclick="handleSaveProfileInfo(this)">
                Simpan Perubahan
            </button>
        </div>

        <!-- Bahagian 2: Keselamatan Kata Laluan -->
        <div class="profile-section-card">
            <h3 class="profile-section-title">Security Password</h3>
            <div class="profile-field-group">
                <label>Password Lama</label>
                <div class="profile-pass-wrapper">
                    <input type="password" id="old-pass-input" class="profile-field-input" placeholder="Masukan Password Lama">
                    <span class="profile-pass-toggle" onclick="togglePassVisibility('old-pass-input')">
                        <i class="fa-regular fa-eye-slash"></i>
                    </span>
                </div>
            </div>
            <div class="profile-field-group">
                <label>Password Baru</label>
                <div class="profile-pass-wrapper">
                    <input type="password" id="new-pass-input" class="profile-field-input" placeholder="Masukan Password Baru">
                    <span class="profile-pass-toggle" onclick="togglePassVisibility('new-pass-input')">
                        <i class="fa-regular fa-eye-slash"></i>
                    </span>
                </div>
            </div>
            <div class="profile-field-group">
                <label>Konfirmasi Password</label>
                <div class="profile-pass-wrapper">
                    <input type="password" id="confirm-pass-input" class="profile-field-input" placeholder="Konfirmasi Password Baru">
                    <span class="profile-pass-toggle" onclick="togglePassVisibility('confirm-pass-input')">
                        <i class="fa-regular fa-eye-slash"></i>
                    </span>
                </div>
            </div>
            <button type="button" class="btn-theme-ocean" onclick="handleSaveNewPassword(this)">
                Simpan Perubahan
            </button>
        </div>

        <!-- Bahagian 3: Keselamatan PIN -->
        <div class="profile-section-card">
            <h3 class="profile-section-title">PIN Security</h3>
            <div class="profile-field-group">
                <label>OTP</label>
                <input type="text" id="pin-otp-input" class="profile-field-input" placeholder="Masukan OTP">
            </div>
            <div class="profile-field-group">
                <label>PIN Baru</label>
                <div class="profile-pass-wrapper">
                    <input type="password" id="pin-baru-input" class="profile-field-input" placeholder="Masukan PIN Baru" maxlength="6">
                    <span class="profile-pass-toggle" onclick="togglePassVisibility('pin-baru-input')">
                        <i class="fa-regular fa-eye-slash"></i>
                    </span>
                </div>
            </div>
            <div class="profile-field-group">
                <label>Konfirmasi PIN</label>
                <div class="profile-pass-wrapper">
                    <input type="password" id="pin-confirm-input" class="profile-field-input" placeholder="Masukan Konfirmasi PIN" maxlength="6">
                    <span class="profile-pass-toggle" onclick="togglePassVisibility('pin-confirm-input')">
                        <i class="fa-regular fa-eye-slash"></i>
                    </span>
                </div>
            </div>
            <div class="profile-dual-btns">
                <button type="button" class="btn-secondary-otp" onclick="handleSendOtp(this)">Kirim OTP</button>
                <button type="button" class="btn-theme-ocean" style="flex: 1.2;" onclick="handleSavePin(this)">Simpan Perubahan</button>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
     FAIL-FAIL JAVASCRIPT
     ========================================== -->
<script>
    window.DIAMOND_PACKAGES = <?= json_encode($diamondPackages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
    window.AZZSTORE_PRODUCTS = <?= json_encode($searchCatalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
    window.AZZSTORE_WEB_OTP_TOAST = <?= ($storeSysSettings['notif_enable_web_toast'] ?? '1') === '1' ? 'true' : 'false' ?>;
</script>
<script src="js/auth.js?v=<?= time() ?>"></script>
<script src="js/diamond-mobile-legends-via-id-server.js?v=<?= time() ?>"></script>

</body>
</html>
