<?php
// Mulakan sesi pengguna selamat
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
require_once __DIR__ . '/db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userName   = $isLoggedIn ? $_SESSION['user_name'] : '';
$userEmail  = $isLoggedIn ? $_SESSION['user_email'] : '';
$userPhone  = $isLoggedIn ? ($_SESSION['user_phone'] ?? '') : '';
$userRole   = 'member';

if ($isLoggedIn) {
    $stmtRole = $pdo->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
    $stmtRole->execute([':id' => (int)$_SESSION['user_id']]);
    $roleVal = $stmtRole->fetchColumn();
    if ($roleVal) {
        $userRole = $roleVal;
        $_SESSION['user_role'] = $roleVal;
    }
}

// Ambil produk Flash Sale aktif & Katalog Servis dari pangkalan data (Sync dengan Admin Dashboard)
$flashSales = $pdo->query("SELECT * FROM flash_sales WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
$catalogServices = $pdo->query("SELECT * FROM catalog_services ORDER BY sort_order ASC, id ASC")->fetchAll();

$trendingItems = array_filter($catalogServices, fn($c) => (int)$c['is_trending'] === 1);
$mlbbItems     = array_filter($catalogServices, fn($c) => $c['category'] === 'mlbb' || $c['category'] === 'game');
$gameItems     = array_filter($catalogServices, fn($c) => $c['category'] === 'game');
$appItems      = array_filter($catalogServices, fn($c) => $c['category'] === 'app');

$searchCatalog = [];
foreach ($catalogServices as $c) {
    $searchCatalog[] = [
        'nama'     => trim($c['title'] . ' ' . $c['subtitle']),
        'subtext'  => $c['subtitle'],
        'category' => $c['category'],
        'img'      => $c['image_url'],
        'url'      => $c['target_url']
    ];
}

// Gambar profil lalai (default jika belum muat naik foto)
$defaultAvatar = 'uploads/avatars/default-avatar.svg';
$userAvatar = ($isLoggedIn && !empty($_SESSION['user_avatar']) && file_exists(__DIR__ . '/' . $_SESSION['user_avatar']))
    ? $_SESSION['user_avatar']
    : $defaultAvatar;

// Tetapan Pengumuman & Notifikasi Web daripada Admin
$storeSysSettings = getSiteSettings($pdo, [
    'announcement_enabled'   => '0',
    'announcement_badge'     => 'INFO',
    'announcement_text'      => '',
    'announcement_link_text' => '',
    'announcement_link_url'  => '',
    'announcement_theme'     => 'sky',
    'notif_enable_web_toast' => '1',
]);
checkStoreMaintenanceMode($pdo);
$pageSeo = getPageSeoConfig($pdo, 'home', 'Homepage Azzstore', '', true);
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageSeo['title'], ENT_QUOTES, 'UTF-8') ?></title>
  <?php if ($pageSeo['meta_description'] !== ''): ?>
  <meta name="description" content="<?= htmlspecialchars($pageSeo['meta_description'], ENT_QUOTES, 'UTF-8') ?>">
  <?php endif; ?>
  <meta name="robots" content="<?= htmlspecialchars($pageSeo['robots'], ENT_QUOTES, 'UTF-8') ?>">
  
  <!-- Font Awesome Icons & Google Fonts -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Fail CSS Utama Terasing -->
  <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
</head>
<body data-logged-in="<?= $isLoggedIn ? 'true' : 'false' ?>">
<script>window.AZZ_IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;</script>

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
        <button class="search-btn" id="searchActionBtn" onclick="handleSearchIconClick()">
          <i class="fa-solid fa-magnifying-glass" id="searchBtnIcon"></i>
        </button>
      </div>
      <div id="searchDropdown" class="search-dropdown-results"></div>
    </div>

    <?php if ($isLoggedIn): ?>
      <!-- AVATAR & MAKLUMAT PENGGUNA PEMICU SIDEBAR BILA LOG IN -->
      <div class="nav-actions" onclick="openSidebar()" title="Buka Menu Sidebar">
        <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar" class="nav-avatar">
        <div class="nav-user-info">
          <span class="nav-user-name"><?= htmlspecialchars($userName) ?></span>
          <span class="nav-user-email"><?= htmlspecialchars($userEmail) ?></span>
        </div>
      </div>
    <?php else: ?>
      <!-- IKON HAMBURGER BILA BELUM LOG IN -->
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

  <?php if (($storeSysSettings['announcement_enabled'] ?? '0') === '1' && trim((string)($storeSysSettings['announcement_text'] ?? '')) !== ''): ?>
    <?php
      $annThemeKey = $storeSysSettings['announcement_theme'] ?? 'sky';
      $annThemeClass = match ($annThemeKey) {
          'emerald' => 'theme-emerald',
          'amber' => 'theme-amber',
          'red' => 'theme-red',
          default => '',
      };
      $annBadge = trim((string)($storeSysSettings['announcement_badge'] ?? 'INFO'));
      $annText = trim((string)($storeSysSettings['announcement_text'] ?? ''));
      $annLinkText = trim((string)($storeSysSettings['announcement_link_text'] ?? ''));
      $annLinkUrl = trim((string)($storeSysSettings['announcement_link_url'] ?? ''));
      $annSafeUrl = '';
      if ($annLinkUrl !== '' && preg_match('/^(https?:\/\/|\/|#|[a-zA-Z0-9_\-\.]+\.php)/i', $annLinkUrl)) {
          $annSafeUrl = $annLinkUrl;
      }
    ?>
    <div id="storeAnnouncementBar" class="store-announcement-bar <?= htmlspecialchars($annThemeClass, ENT_QUOTES, 'UTF-8') ?>" role="region" aria-label="Pengumuman Kedai">
      <div class="store-announcement-content">
        <?php if ($annBadge !== ''): ?>
          <span class="store-announcement-badge"><?= htmlspecialchars($annBadge, ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
        <div id="storeAnnouncementViewport" class="store-announcement-viewport">
          <div id="storeAnnouncementTrack" class="store-announcement-track">
            <span id="storeAnnouncementText" class="store-announcement-text"><?= htmlspecialchars($annText, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>
        <?php if ($annSafeUrl !== '' && $annLinkText !== ''): ?>
          <a href="<?= htmlspecialchars($annSafeUrl, ENT_QUOTES, 'UTF-8') ?>" class="store-announcement-link"><?= htmlspecialchars($annLinkText, ENT_QUOTES, 'UTF-8') ?></a>
        <?php endif; ?>
      </div>
      <button type="button" class="store-announcement-close" aria-label="Tutup pengumuman" onclick="var bar = document.getElementById('storeAnnouncementBar'); if (bar) bar.style.display='none';">&times;</button>
    </div>
  <?php endif; ?>

  <!-- ==========================================
       SIDEBAR MODEN AZZSTORE
       ========================================== -->
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
  <nav class="sidebar" id="sidebarMenu">
    <button class="sidebar-close" onclick="closeSidebar()">
        <i class="fa-solid fa-xmark"></i>
    </button>
    
    <?php if ($isLoggedIn): ?>
      <!-- HEADER PENGGUNA BILA DAH LOG IN (GAMBAR PROFILE, NAMA & EMEL) -->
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
      <!-- HEADER LOGO ASAL AZZSTORE BILA BELUM LOG IN -->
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
          <?php if (in_array($userRole, ['admin', 'staff'], true)): ?>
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
       MODAL TETAPAN PROFIL PENGGUNA
       ========================================== -->
  <div id="profileModalOverlay" class="profile-modal-overlay" onclick="closeProfileModalOutside(event)">
    <div class="profile-modal-container">
        <button class="auth-close-btn" onclick="closeProfileModal()">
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

            <button class="btn-theme-ocean" style="margin-bottom: 18px;" onclick="document.getElementById('profilePicUpload').click()">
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

            <button class="btn-theme-ocean" onclick="handleSaveProfileInfo(this)">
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
            <button class="btn-theme-ocean" onclick="handleSaveNewPassword(this)">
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
                <button class="btn-secondary-otp" onclick="handleSendOtp(this)">Kirim OTP</button>
                <button class="btn-theme-ocean" style="flex: 1.2;" onclick="handleSavePin(this)">Simpan Perubahan</button>
            </div>
        </div>
    </div>
  </div>

  <!-- ==========================================
       NAVIGASI PANTAS ATAS BANNER (HOME, CEK ORDER, CALCULATOR)
       ========================================== -->
  <section class="hero-quick-nav" aria-label="Navigasi Pantas">
    <a href="index.php" class="hero-quick-btn active">
      <i class="fa-solid fa-house"></i>
      <span>Home</span>
    </a>
    <a href="cek-pesanan.php" class="hero-quick-btn">
      <i class="fa-solid fa-clipboard-list"></i>
      <span>Cek Order</span>
    </a>
    <button type="button" class="hero-quick-btn" onclick="openCalculatorModal()">
      <i class="fa-solid fa-calculator"></i>
      <span>Calculator</span>
    </button>
  </section>

  <!-- ==========================================
       CAROUSEL BANNER SECTION
       ========================================== -->
  <section class="carousel-container">
    <div class="carousel-wrapper" id="carouselWrapper">
      <div class="carousel-track" id="carouselTrack">
        <div class="carousel-slide">
          <img src="images/banner-azzstore.jpg" alt="Azzstore Official Banner">
        </div>
        <div class="carousel-slide">
          <div class="banner-overlay-content">
            <span class="banner-badge">Special Promo</span>
            <h2 class="banner-title">Mobile Legends <span>Bonus TopUp</span></h2>
            <p class="banner-date">Get Extra Diamonds Up To 50% Cashback</p>
            <a href="#" class="banner-btn">Top Up Now!</a>
          </div>
        </div>
        <div class="carousel-slide">
          <div class="banner-overlay-content">
            <span class="banner-badge">Exclusive Deal</span>
            <h2 class="banner-title">Weekly Pass <span>Discount</span></h2>
            <p class="banner-date">Instant Delivery • Safe & Instant Topup</p>
            <a href="#" class="banner-btn">Claim Now</a>
          </div>
        </div>
      </div>
      <div class="carousel-dots" id="carouselDots"></div>
    </div>
  </section>

  <!-- ==========================================
       BAHAGIAN FLASH SALE (AUTO SLIDER FIXED)
       ========================================== -->
  <section class="flashsale-container">
    <div class="flashsale-box-wrapper">
      <div class="flashsale-header">
        <div class="flashsale-title-wrap">
          <div class="flashsale-badge">
            <i class="fa-solid fa-bolt"></i> FLASH SALE
          </div>
        </div>
      </div>

      <!-- Bekas Slider Produk Flash Sale -->
      <div class="flashsale-slider-wrapper" id="flashsaleSliderWrapper">
        <div class="flashsale-track">
          <?php foreach ($flashSales as $fs): ?>
          <a href="<?= htmlspecialchars($fs['target_url']) ?>" class="flashsale-card">
            <div class="flashsale-card-img-wrap">
              <img src="<?= htmlspecialchars($fs['image_url']) ?>" alt="<?= htmlspecialchars($fs['title']) ?>" class="flashsale-card-img">
              <span class="flashsale-tag-badge">Flash Sale</span>
            </div>
            <div class="flashsale-card-info">
              <h3 class="flashsale-item-title"><?= htmlspecialchars($fs['title']) ?></h3>
              <div class="flashsale-price-group">
                <span class="price-now">RM <?= number_format((float)$fs['price_now'], 2) ?></span>
                <?php if ((float)$fs['price_was'] > 0): ?>
                <span class="price-was">RM <?= number_format((float)$fs['price_was'], 2) ?></span>
                <?php endif; ?>
              </div>
              <div class="flashsale-progress-container">
                <div class="flashsale-progress-bar">
                  <div class="flashsale-progress-fill" style="width: <?= max(5, min(100, (int)$fs['progress_pct'])) ?>%;"></div>
                  <span class="flashsale-progress-text"><i class="fa-solid fa-fire"></i> Baki <?= (int)$fs['stock_left'] ?> Stok</span>
                </div>
              </div>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- ==========================================
       TRENDING PRODUCTS SECTION
       ========================================== -->
  <section class="trending-container">
    <div class="trending-header">
      <div class="trending-title-wrap">
        <img src="https://arleta.site/interactivelink/4533/IMG_2513.gif" alt="Trending Icon" class="trending-icon-img">
        <h2 class="trending-title">Trending</h2>
      </div>
      <p class="trending-subtitle">Berikut adalah antara produk yang paling laris pada masa ini.</p>
    </div>
    <div class="trending-grid">
      <?php foreach ($trendingItems as $tr): ?>
      <a href="<?= htmlspecialchars($tr['target_url']) ?>" class="product-card">
        <img src="<?= htmlspecialchars($tr['image_url']) ?>" alt="<?= htmlspecialchars($tr['title']) ?>" class="product-img">
        <div class="product-info">
          <div class="product-name"><?= htmlspecialchars($tr['title']) ?></div>
          <div class="product-region"><?= htmlspecialchars($tr['trending_region'] ?: $tr['subtitle']) ?></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ==========================================
       CATEGORY FILTER & POSTER CARDS SECTION
       ========================================== -->
  <section class="category-section" id="section-ulasan">
    <div class="category-filter-wrapper">
      <button class="nav-arrow" id="scrollLeft"><i class="fa-solid fa-chevron-left"></i></button>
      <div class="category-scroll-container" id="categoryScroll">
        <div class="category-tab active" data-category="all">All Services</div>
        <div class="category-tab" data-category="mlbb">Mobile Legends Services</div>
        <div class="category-tab" data-category="game">Game Top-Up</div>
        <div class="category-tab" data-category="app">App & Vouchers</div>
      </div>
      <button class="nav-arrow" id="scrollRight"><i class="fa-solid fa-chevron-right"></i></button>
    </div>

    <!-- Category Content 1: All Services -->
    <div class="category-content active" id="cat-all">
      <div class="category-header">
        <div class="category-header-line"></div>
        <h2 class="category-header-title">All Services</h2>
      </div>
      <div class="poster-grid">
        <?php foreach ($catalogServices as $cs): ?>
        <a href="<?= htmlspecialchars($cs['target_url']) ?>" class="poster-card"><div class="poster-img-wrap"><img src="<?= htmlspecialchars($cs['image_url']) ?>" class="poster-img" alt="<?= htmlspecialchars($cs['title']) ?>"></div><div class="poster-footer"><div class="poster-title-main"><?= htmlspecialchars($cs['title']) ?></div><div class="poster-title-sub"><?= htmlspecialchars($cs['subtitle']) ?></div></div></a>
        <?php endforeach; ?>
      </div>
      <div class="show-more-wrap"><button class="show-more-btn">Show More <i class="fa-solid fa-chevron-down"></i></button></div>
    </div>

    <!-- Category Content 2: Mobile Legends Services -->
    <div class="category-content" id="cat-mlbb">
      <div class="category-header">
        <div class="category-header-line"></div>
        <h2 class="category-header-title">Mobile Legends Services</h2>
      </div>
      <div class="poster-grid">
        <?php foreach ($mlbbItems as $cs): ?>
        <a href="<?= htmlspecialchars($cs['target_url']) ?>" class="poster-card"><div class="poster-img-wrap"><img src="<?= htmlspecialchars($cs['image_url']) ?>" class="poster-img" alt="<?= htmlspecialchars($cs['title']) ?>"></div><div class="poster-footer"><div class="poster-title-main"><?= htmlspecialchars($cs['title']) ?></div><div class="poster-title-sub"><?= htmlspecialchars($cs['subtitle']) ?></div></div></a>
        <?php endforeach; ?>
      </div>
      <div class="show-more-wrap"><button class="show-more-btn">Show More <i class="fa-solid fa-chevron-down"></i></button></div>
    </div>

    <!-- Category Content 3: Game Top-Up -->
    <div class="category-content" id="cat-game">
      <div class="category-header">
        <div class="category-header-line"></div>
        <h2 class="category-header-title">Game Top-Up</h2>
      </div>
      <div class="poster-grid">
        <?php foreach ($gameItems as $cs): ?>
        <a href="<?= htmlspecialchars($cs['target_url']) ?>" class="poster-card"><div class="poster-img-wrap"><img src="<?= htmlspecialchars($cs['image_url']) ?>" class="poster-img" alt="<?= htmlspecialchars($cs['title']) ?>"></div><div class="poster-footer"><div class="poster-title-main"><?= htmlspecialchars($cs['title']) ?></div><div class="poster-title-sub"><?= htmlspecialchars($cs['subtitle']) ?></div></div></a>
        <?php endforeach; ?>
      </div>
      <div class="show-more-wrap"><button class="show-more-btn">Show More <i class="fa-solid fa-chevron-down"></i></button></div>
    </div>

    <!-- Category Content 4: App & Vouchers -->
    <div class="category-content" id="cat-app">
      <div class="category-header">
        <div class="category-header-line"></div>
        <h2 class="category-header-title">App & Vouchers</h2>
      </div>
      <div class="poster-grid">
        <?php foreach ($appItems as $cs): ?>
        <a href="<?= htmlspecialchars($cs['target_url']) ?>" class="poster-card"><div class="poster-img-wrap"><img src="<?= htmlspecialchars($cs['image_url']) ?>" class="poster-img" alt="<?= htmlspecialchars($cs['title']) ?>"></div><div class="poster-footer"><div class="poster-title-main"><?= htmlspecialchars($cs['title']) ?></div><div class="poster-title-sub"><?= htmlspecialchars($cs['subtitle']) ?></div></div></a>
        <?php endforeach; ?>
      </div>
      <div class="show-more-wrap"><button class="show-more-btn">Show More <i class="fa-solid fa-chevron-down"></i></button></div>
    </div>
  </section>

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
       FOOTER DENGAN MARQUEE PEMBAYARAN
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
          <a href="https://www.tiktok.com/@animespot.glob?_r=1&_t=ZS-96lVKPbwc6a" target="_blank" class="social-icon"><i class="fa-brands fa-tiktok"></i></a>
          <a href="https://www.instagram.com/azz.storemlbb?utm_source=qr" target="_blank" class="social-icon"><i class="fa-brands fa-instagram"></i></a>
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
       POPUP AUTH MODAL (LOG MASUK / DAFTAR)
       ========================================== -->
  <div id="authModalOverlay" class="auth-modal-overlay" onclick="closeAuthModalOutside(event)">
    <div class="auth-container">
        <button class="auth-close-btn" onclick="closeAuthModal()">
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
       MODAL KALKULATOR MLBB (WIN RATE, MAGIC WHEEL, ZODIAC)
       ========================================== -->
  <div id="calculatorModalOverlay" class="calc-modal-overlay" onclick="if(event.target === this) closeCalculatorModal()">
    <div class="calc-modal-box">
      <div class="calc-modal-header">
        <div class="calc-modal-title"><i class="fa-solid fa-calculator"></i> Kalkulator MLBB</div>
        <button type="button" class="calc-modal-close" onclick="closeCalculatorModal()" aria-label="Tutup">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>

      <div class="calc-tabs">
        <button type="button" class="calc-tab-btn active" onclick="switchCalcTab('winrate', this)">Win Rate</button>
        <button type="button" class="calc-tab-btn" onclick="switchCalcTab('magicwheel', this)">Magic Wheel</button>
        <button type="button" class="calc-tab-btn" onclick="switchCalcTab('zodiac', this)">Zodiac</button>
      </div>

      <div class="calc-modal-body">
        <!-- Tab 1: Win Rate -->
        <div id="calc-tab-winrate" class="calc-tab-pane active">
          <div class="calc-field">
            <label for="calcTotalMatch">Jumlah Match Sekarang</label>
            <input type="number" id="calcTotalMatch" class="calc-input" min="1" placeholder="cth: 350" oninput="calculateWinRate()">
          </div>
          <div class="calc-field">
            <label for="calcCurrentWr">Win Rate Sekarang (%)</label>
            <input type="number" id="calcCurrentWr" class="calc-input" min="0" max="100" step="0.1" placeholder="cth: 54.5" oninput="calculateWinRate()">
          </div>
          <div class="calc-field">
            <label for="calcTargetWr">Target Win Rate (%)</label>
            <input type="number" id="calcTargetWr" class="calc-input" min="1" max="99.9" step="0.1" placeholder="cth: 60" oninput="calculateWinRate()">
          </div>
          <div id="calcWrResult" class="calc-result-box">
            Masukkan jumlah match, win rate sekarang &amp; target win rate anda.
          </div>
        </div>

        <!-- Tab 2: Magic Wheel -->
        <div id="calc-tab-magicwheel" class="calc-tab-pane">
          <div class="calc-field">
            <label for="calcMagicPoints">Magic Core Sekarang (0 - 199)</label>
            <input type="number" id="calcMagicPoints" class="calc-input" min="0" max="199" value="0" placeholder="cth: 120" oninput="calculateMagicWheel()">
          </div>
          <div id="calcMagicResult" class="calc-result-box"></div>
        </div>

        <!-- Tab 3: Zodiac -->
        <div id="calc-tab-zodiac" class="calc-tab-pane">
          <div class="calc-field">
            <label for="calcZodiacPoints">Star Power Sekarang (0 - 99)</label>
            <input type="number" id="calcZodiacPoints" class="calc-input" min="0" max="99" value="0" placeholder="cth: 50" oninput="calculateZodiac()">
          </div>
          <div id="calcZodiacResult" class="calc-result-box"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ==========================================
       FAIL JAVASCRIPT TERASING
       ========================================== -->
  <script>
    window.AZZSTORE_PRODUCTS = <?= json_encode($searchCatalog, JSON_UNESCAPED_SLASHES) ?>;
    window.AZZSTORE_WEB_OTP_TOAST = <?= ($storeSysSettings['notif_enable_web_toast'] ?? '1') === '1' ? 'true' : 'false' ?>;
  </script>
  <script src="js/main.js?v=<?= time() ?>"></script>
  <script src="js/auth.js?v=<?= time() ?>"></script>
</body>
</html>
