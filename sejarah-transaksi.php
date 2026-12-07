<?php
// sejarah-transaksi.php - Halaman Sejarah Transaksi (Pengguna Log Masuk & Pesanan Sesi Semasa)
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
require_once __DIR__ . '/db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userId     = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;
$userName   = $isLoggedIn ? ($_SESSION['user_name'] ?? '') : 'Tetamu';
$userEmail  = $isLoggedIn ? ($_SESSION['user_email'] ?? '') : '';
$userPhone  = $isLoggedIn ? ($_SESSION['user_phone'] ?? '') : '';
$userRole   = 'member';

if ($isLoggedIn) {
    $stmtRole = $pdo->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
    $stmtRole->execute([':id' => $userId]);
    $roleVal = $stmtRole->fetchColumn();
    if ($roleVal) {
        $userRole = $roleVal;
        $_SESSION['user_role'] = $roleVal;
    }
}

// Gambar profil pengguna (default jika belum muat naik foto)
$defaultAvatar = 'uploads/avatars/default-avatar.svg';
$userAvatar = ($isLoggedIn && !empty($_SESSION['user_avatar']) && file_exists(__DIR__ . '/' . $_SESSION['user_avatar']))
    ? $_SESSION['user_avatar']
    : $defaultAvatar;

$searchInvoiceParam = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$guestOrderIds = (isset($_SESSION['guest_order_ids']) && is_array($_SESSION['guest_order_ids']))
    ? array_values(array_filter(array_map('strval', $_SESSION['guest_order_ids'])))
    : [];

// Ambil rekod pesanan milik pengguna atau sesi semasa daripada pangkalan data sahaja
$userOrders = [];
try {
    if ($isLoggedIn) {
        $guestClause = '';
        $params = [$userId, $userEmail];
        if (!empty($guestOrderIds)) {
            $placeholders = implode(',', array_fill(0, count($guestOrderIds), '?'));
            $guestClause = " OR order_id IN ({$placeholders})";
            $params = array_merge($params, $guestOrderIds);
        }
        $stmt = $pdo->prepare("
            SELECT *,
                   GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(created_at, INTERVAL 24 HOUR))) AS remaining_seconds
            FROM orders
            WHERE user_id = ?
               OR (user_id IS NULL AND customer_email IS NOT NULL AND customer_email != '' AND customer_email = ?)
               {$guestClause}
            ORDER BY created_at DESC
        ");
        $stmt->execute($params);
        $userOrders = $stmt->fetchAll();
    } elseif (!empty($guestOrderIds)) {
        $placeholders = implode(',', array_fill(0, count($guestOrderIds), '?'));
        $stmt = $pdo->prepare("
            SELECT *,
                   GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(created_at, INTERVAL 24 HOUR))) AS remaining_seconds
            FROM orders
            WHERE order_id IN ({$placeholders})
            ORDER BY created_at DESC
        ");
        $stmt->execute($guestOrderIds);
        $userOrders = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    azzstoreLogServerError('sejarah_transaksi', $e);
    $userOrders = [];
}

// Fungsi bantuan untuk nama bulan Bahasa Melayu dan gambar kategori
function getMalayMonthName($dateStr) {
    $monthNum = (int)date('n', strtotime($dateStr));
    $months = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Mac',
        4  => 'April',
        5  => 'Mei',
        6  => 'Jun',
        7  => 'Julai',
        8  => 'Ogos',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Disember'
    ];
    return $months[$monthNum] ?? 'November';
}

function getCategoryThumb($category, $serviceName) {
    $text = strtolower($category . ' ' . $serviceName);
    if (strpos($text, 'callback') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2758.jpeg';
    }
    if (strpos($text, 'joki skin') !== false || strpos($text, 'item limited') !== false || strpos($text, 'luckybox') !== false || strpos($text, 'border airplane') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2760.jpeg';
    }
    if (strpos($text, 'rising') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2753.jpeg';
    }
    if (strpos($text, 'classic') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2749.jpeg';
    }
    if (strpos($text, 'via login') !== false || strpos($text, 'vialogin') !== false || strpos($text, 'diamond via login') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2752.jpeg';
    }
    if (strpos($text, 'id server') !== false || strpos($text, 'via id') !== false || strpos($text, 'diamond') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2845.jpeg';
    }
    if (strpos($text, 'joki') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2690.jpeg';
    }
    if (strpos($text, 'starlight') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2751.jpeg';
    }
    if (strpos($text, 'profile') !== false || strpos($text, 'profil') !== false || strpos($text, 'view album') !== false || strpos($text, 'love album') !== false || strpos($text, 'follower') !== false || strpos($text, 'komen album') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2756.jpeg';
    }
    if (strpos($text, 'charisma') !== false || strpos($text, 'angel ark') !== false || strpos($text, 'paradise island') !== false || strpos($text, 'goldmoon lantern') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2750.jpeg';
    }
    if (strpos($text, 'squad') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2757.jpeg';
    }
    if (strpos($text, 'gift skin') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2761.jpeg';
    }
    if (strpos($text, 'redeem') !== false || strpos($text, 'kode redeem') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2759.jpeg';
    }
    if (strpos($text, 'gift item') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2754.jpeg';
    }
    if (strpos($text, 'tournament') !== false || strpos($text, 'room') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2755.jpeg';
    }
    return 'https://arleta.site/interactivelink/4533/IMG_2752.jpeg';
}

function mapOrderStatusBadge($dbStatus) {
    $st = strtolower(trim($dbStatus));
    if ($st === 'completed' || $st === 'success') return 'success';
    if ($st === 'cancelled' || $st === 'cancel') return 'cancel';
    if ($st === 'refund') return 'refund';
    if ($st === 'processing') return 'processing';
    return 'pending';
}
checkStoreMaintenanceMode($pdo);
$pageSeo = getPageSeoConfig($pdo, 'sejarah-transaksi', 'AZZSTORE - Sejarah Transaksi', '', false);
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

    <!-- Fail CSS Utama & Fail CSS Khusus Sejarah Transaksi Terasing -->
    <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="css/sejarah-transaksi.css?v=<?= time() ?>">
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

        <!-- AVATAR & MAKLUMAT PENGGUNA MENJADI PEMICU SIDEBAR -->
        <?php if ($isLoggedIn): ?>
        <div class="nav-actions" onclick="openSidebar()" title="Buka Menu Sidebar">
            <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar" class="nav-avatar">
            <div class="nav-user-info">
                <span class="nav-user-name"><?= htmlspecialchars($userName) ?></span>
                <span class="nav-user-email"><?= htmlspecialchars($userEmail) ?></span>
            </div>
        </div>
        <?php else: ?>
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
         SIDEBAR NAVIGASI MODEN
         ========================================== -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
    <nav class="sidebar" id="sidebarMenu">
        <button class="sidebar-close" onclick="closeSidebar()">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <?php if ($isLoggedIn): ?>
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
        <div class="sidebar-header">
            <a href="index.php" style="display: flex; align-items: center; gap: 15px; text-decoration: none;">
                <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="Logo" class="sidebar-logo">
                <span class="sidebar-title">AZZSTORE</span>
            </a>
        </div>
        <?php endif; ?>

        <div class="sidebar-menu-list">
            <a href="index.php" class="sidebar-item" style="text-decoration: none;">
                <i class="fa-solid fa-house"></i>
                <span>Laman Utama</span>
            </a>

            <?php if ($isLoggedIn && in_array($userRole, ['admin', 'staff'], true)): ?>
            <a href="admin.php" class="sidebar-item" style="text-decoration: none;">
                <i class="fa-solid fa-gauge-high"></i>
                <span><?= $userRole === 'staff' ? 'Panel Staf' : 'Panel Admin' ?></span>
            </a>
            <?php endif; ?>

            <!-- 1. SEJARAH TRANSAKSI (HALAMAN SEMASA) -->
            <a href="javascript:void(0)" onclick="closeSidebar()" class="sidebar-item" style="text-decoration: none; background-color: var(--glow-cyan); color: var(--primary-cyan);">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>Sejarah Transaksi</span>
            </a>

            <!-- MENU-MENU BERIKUTNYA -->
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
            <!-- 2. TETAPAN PROFIL -->
            <div class="sidebar-item" onclick="openProfileModal()" style="cursor: pointer;">
                <i class="fa-solid fa-user-gear"></i>
                <span>Tetapan Profil</span>
            </div>

            <!-- 3. LOG KELUAR -->
            <div class="sidebar-item sidebar-logout" onclick="handleLogout(event)" style="cursor: pointer;">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Log Keluar</span>
            </div>
            <?php else: ?>
            <div class="sidebar-item" onclick="openAuthModal()" style="cursor: pointer;">
                <i class="fa-solid fa-right-to-bracket icon-login"></i>
                <span>Daftar Masuk / Log Masuk</span>
            </div>
            <?php endif; ?>
        </div>
    </nav>

    <?php if ($isLoggedIn): ?>
    <!-- ==========================================
         MODAL TETAPAN PROFIL
         ========================================== -->
    <div id="profileModalOverlay" class="profile-modal-overlay" onclick="closeProfileModalOutside(event)">
        <div class="profile-modal-container">
            <button class="auth-close-btn" onclick="closeProfileModal()">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <!-- BAHAGIAN 1: KAD MAKLUMAT PROFIL -->
            <div class="profile-section-card">
                <div class="profile-header-user">
                    <div class="profile-avatar-wrapper">
                        <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar User" class="profile-avatar-img">
                        <span class="profile-avatar-badge"><i class="fa-brands fa-instagram"></i></span>
                    </div>
                    <div class="profile-user-info">
                        <h3 class="profile-user-name"><?= htmlspecialchars($userName) ?></h3>
                        <p class="profile-user-email"><?= htmlspecialchars($userEmail) ?></p>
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

            <!-- BAHAGIAN 2: SECURITY PASSWORD -->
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

            <!-- BAHAGIAN 3: PIN SECURITY -->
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
    <?php else: ?>
    <!-- ==========================================
         POPUP AUTH MODAL (LOG MASUK / DAFTAR)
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
    <?php endif; ?>

    <!-- ==========================================
         KANDUNGAN UTAMA SEJARAH TRANSAKSI
         ========================================== -->
    <?php include __DIR__ . '/quick-nav-bar.php'; ?>
    <main class="main-content">

        <!-- BANNER HEADER -->
        <section class="transaction-banner-box">
            <h1 class="banner-title" style="text-shadow: none !important;">Sejarah Transaksi</h1>
            <p class="banner-subtitle">Cek order yang belum dibayar atau sedang diproses disini</p>
        </section>

        <!-- BORANG CARIAN & PENAPIS -->
        <section class="filter-section">
            <div class="search-trx-box">
                <i class="fa-solid fa-clipboard-list search-trx-icon"></i>
                <input type="text" id="trxSearchInput" class="search-trx-input" placeholder="Masukkan Nombor Transaksi Anda">
                <button class="btn-trx-search" onclick="submitTransactionSearchOrFilter()"><i class="fa-solid fa-magnifying-glass"></i></button>
            </div>

            <div class="filter-dropdown-row">
                <select id="monthSelect" class="filter-select" onchange="filterTransactions()">
                    <option value="Semua" selected>Semua Bulan</option>
                    <option value="Januari">Januari</option>
                    <option value="Februari">Februari</option>
                    <option value="Mac">Mac</option>
                    <option value="April">April</option>
                    <option value="Mei">Mei</option>
                    <option value="Jun">Jun</option>
                    <option value="Julai">Julai</option>
                    <option value="Ogos">Ogos</option>
                    <option value="September">September</option>
                    <option value="Oktober">Oktober</option>
                    <option value="November">November</option>
                    <option value="Disember">Disember</option>
                </select>

                <select id="statusSelect" class="filter-select" onchange="filterTransactions()">
                    <option value="Semua" selected>Semua</option>
                    <option value="processing">Processing</option>
                    <option value="success">Success</option>
                    <option value="pending">Pending</option>
                    <option value="refund">Refund</option>
                    <option value="cancel">Cancel</option>
                </select>
            </div>

            <div class="clear-filter-bar">
                <span class="clear-filter-label">Reset Tapisan</span>
                <button class="btn-clear-x" onclick="resetFilters()" title="Kosongkan Tapisan"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </section>

        <!-- BUTANG DOWNLOAD EXCEL -->
        <button class="btn-download-excel" onclick="downloadExcelFile()">
            <i class="fa-solid fa-file-excel"></i> Download Excel File
        </button>

        <!-- SENARAI KAD TRANSAKSI (MENGIKUT REKOD DATABASE SAHAJA) -->
        <section class="trx-list-container" id="trxListContainer">

            <?php if (!empty($userOrders)): ?>
                <?php foreach ($userOrders as $order): ?>
                    <?php
                        $invoiceId      = $order['order_id'];
                        $orderMonth     = getMalayMonthName($order['created_at']);
                        $badgeType      = mapOrderStatusBadge($order['status']);
                        $thumbUrl       = getCategoryThumb($order['service_category'] ?? '', $order['service_name'] ?? '');
                        $priceFormatted = 'RM ' . number_format((float)$order['price'], 2);
                        $remainingSec   = isset($order['remaining_seconds'])
                            ? max(0, min(86400, (int)$order['remaining_seconds']))
                            : max(0, min(86400, (strtotime((string)($order['created_at'] ?? '')) ?: time()) + 86400 - time()));
                    ?>
                    <div class="trx-card"
                         data-invoice="<?= htmlspecialchars($invoiceId) ?>"
                         data-service="<?= htmlspecialchars($order['service_name']) ?>"
                         data-customer="<?= htmlspecialchars($order['customer_name'] ?: $userName) ?>"
                         data-price="<?= htmlspecialchars($priceFormatted) ?>"
                         data-month="<?= htmlspecialchars($orderMonth) ?>"
                         data-status="<?= htmlspecialchars($badgeType) ?>"
                         onclick="window.location.href='invoice.php?invoice=<?= urlencode($invoiceId) ?>'"
                         title="Klik untuk lihat Invois <?= htmlspecialchars($invoiceId) ?>">
                        <div class="trx-card-header">
                            <div class="trx-invoice-badge"><?= htmlspecialchars($invoiceId) ?></div>
                            <div class="trx-status-wrap">
                                <div class="trx-status-badge <?= htmlspecialchars($badgeType) ?>"><?= htmlspecialchars($badgeType) ?></div>
                                <?php if ($badgeType === 'pending'): ?>
                                    <div class="trx-pending-timer" data-remaining-sec="<?= (int)$remainingSec ?>">
                                        <i class="fa-regular fa-clock"></i>
                                        <span class="trx-timer-text">--:--:--</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="trx-card-body">
                            <div class="trx-thumb-box">
                                <img src="<?= htmlspecialchars($thumbUrl) ?>" alt="<?= htmlspecialchars($order['service_name']) ?>" class="trx-thumb-img">
                            </div>
                            <div class="trx-details-info">
                                <h3 class="trx-item-title"><?= htmlspecialchars($order['service_name']) ?></h3>
                                <p class="trx-item-sub"><?= htmlspecialchars($order['service_category'] ?: 'Servis Mobile Legends') ?></p>
                                <p class="trx-item-price"><?= htmlspecialchars($priceFormatted) ?></p>
                                <p class="trx-item-date"><i class="fa-regular fa-calendar-days"></i> Tarikh Transaksi: <?= htmlspecialchars($order['created_at']) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- MESEJ JIKA TIADA TRANSAKSI DI DATABASE ATAU TIADA YANG SEPADAN TAPISAN -->
            <div id="trxEmptyMessage" class="trx-empty-message" style="<?= empty($userOrders) ? 'display: block;' : 'display: none;' ?>">
                <i class="fa-solid fa-receipt"></i>
                <strong>Tiada rekod transaksi dijumpai</strong>
                <p style="margin: 6px 0 0 0; font-size: 13px;">Belum ada pesanan dalam pangkalan data atau tiada transaksi yang sepadan dengan tapisan anda.</p>
            </div>

        </section>

    </main>

    <!-- FLOATING CUSTOMER SERVICE WIDGET -->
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
         FAIL JAVASCRIPT TERASING
         ========================================== -->
    <script src="js/main.js?v=<?= time() ?>"></script>
    <script src="js/auth.js?v=<?= time() ?>"></script>
    <script src="js/sejarah-transaksi.js?v=<?= time() ?>"></script>
</body>
</html>
