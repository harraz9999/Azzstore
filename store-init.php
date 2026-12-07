<?php
// store-init.php - Inisialisasi Jadual & Data Lalai untuk Penyegerakan Admin Dashboard & Halaman Utama
if (!isset($pdo)) {
    return;
}

require_once __DIR__ . '/security.php';
azzstoreEnableHtmlCsrfInjector();

try {
    $__schemaReadyFast = !empty($_SESSION['azzstore_schema_ready_v3']);
    if (!$__schemaReadyFast) {
        try {
            $__chkReady = $pdo->query("SELECT setting_value FROM site_settings WHERE setting_key = 'azzstore_schema_ready_v3' LIMIT 1");
            if ($__chkReady && $__chkReady->fetchColumn() === '1') {
                $_SESSION['azzstore_schema_ready_v3'] = true;
                $__schemaReadyFast = true;
            }
        } catch (Throwable $__e) {
            $__schemaReadyFast = false;
        }
    }

    if (!$__schemaReadyFast) {
        @set_time_limit(180);

    // 0. Pastikan jadual had cubaan (`rate_limits`) sentiasa wujud untuk keselamatan log masuk & reset
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `rate_limits` (
            `rate_key` VARCHAR(64) NOT NULL,
            `attempts` INT(11) NOT NULL DEFAULT 0,
            `first_attempt_at` DATETIME NOT NULL,
            `blocked_until` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`rate_key`),
            INDEX `idx_blocked_until` (`blocked_until`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Semak penanda versi skema supaya migrasi berat (SHOW COLUMNS / ALTER TABLE) hanya berjalan sekali sahaja
    $schemaMigrated = false;
    try {
        $chkSchemaStmt = $pdo->query("SELECT setting_value FROM site_settings WHERE setting_key = 'azzstore_schema_sec_v1' LIMIT 1");
        $schemaMigrated = ($chkSchemaStmt && $chkSchemaStmt->fetchColumn() === '1');
    } catch (Throwable $e) {
        $schemaMigrated = false;
    }

    // 1. Pastikan jadual `users` mempunyai lajur `role` (member, staff, admin) & `staff_permissions`
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `users` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `full_name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(100) NOT NULL UNIQUE,
            `phone` VARCHAR(25) NOT NULL,
            `avatar` VARCHAR(255) DEFAULT NULL,
            `password` VARCHAR(255) NOT NULL,
            `pin` VARCHAR(255) DEFAULT NULL,
            `role` ENUM('member', 'staff', 'admin') DEFAULT 'member',
            `staff_permissions` TEXT NULL DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (!$schemaMigrated) {
        // Pastikan jadual `users` sedia ada menyokong role 'staff' & lajur `staff_permissions`
        $roleCol = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'role'")->fetch();
        if ($roleCol && stripos($roleCol['Type'] ?? '', 'staff') === false) {
            $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('member', 'staff', 'admin') DEFAULT 'member'");
        }
        $permColCheck = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'staff_permissions'")->fetch();
        if (!$permColCheck) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `staff_permissions` TEXT NULL DEFAULT NULL AFTER `role`");
        }
    }

    // Keselamatan: Jangan promosi sesi web atau pendaftaran awam menjadi admin secara automatik.
    // Hanya benarkan promosi CLI sekali gus sekiranya dijalankan terus melalui CLI persediaan pelayan.
    if (PHP_SAPI === 'cli') {
        $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($adminCount === 0) {
            $firstUserId = $pdo->query("SELECT id FROM users ORDER BY id ASC LIMIT 1")->fetchColumn();
            if ($firstUserId) {
                $stmtPromote = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
                $stmtPromote->execute([(int)$firstUserId]);
            }
        }
    }

    // 2. Pastikan jadual `orders` wujud serta mempunyai lajur `cost_price` dan semua pilihan `status`
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `orders` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `order_id` VARCHAR(50) NOT NULL UNIQUE,
            `user_id` INT(11) NULL,
            `customer_name` VARCHAR(100) NOT NULL,
            `customer_phone` VARCHAR(25) NOT NULL,
            `customer_email` VARCHAR(100) NULL,
            `service_name` VARCHAR(150) NOT NULL,
            `service_category` VARCHAR(50) DEFAULT 'General',
            `user_game_id` VARCHAR(100) NULL,
            `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `cost_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `payment_method` VARCHAR(50) DEFAULT 'Online Banking / E-Wallet',
            `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
            `notes` TEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_order_id` (`order_id`),
            INDEX `idx_phone` (`customer_phone`),
            INDEX `idx_user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (!$schemaMigrated) {
        // Tambah lajur `cost_price` jika jadual `orders` dicipta lebih awal tanpanya
        $colCheck = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'cost_price'")->fetch();
        if (!$colCheck) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `cost_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `price`");
        }

        // Pastikan lajur `status` menyokong semua nilai (pending, processing, completed, success, refund, cancelled, cancel)
        $pdo->exec("ALTER TABLE `orders` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'pending'");
    }

    // Cipta jadual `site_settings` terlebih dahulu supaya penanda semai awal (initial_store_seeded_v1) dapat disemak
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `site_settings` (
            `setting_key` VARCHAR(50) NOT NULL PRIMARY KEY,
            `setting_value` TEXT NULL,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $isAlreadySeeded = ($pdo->query("SELECT setting_value FROM site_settings WHERE setting_key = 'initial_store_seeded_v1' LIMIT 1")->fetchColumn() === '1');
    if (!$isAlreadySeeded) {
        $existingUsersCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($existingUsersCount > 0) {
            $pdo->exec("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('initial_store_seeded_v1', '1')");
            $isAlreadySeeded = true;
        }
    }

    // 3. Cipta jadual `service_packages`
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `service_packages` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `page_slug` VARCHAR(50) NOT NULL,
            `sub_category` VARCHAR(100) NULL DEFAULT NULL,
            `sub_category_icon` VARCHAR(255) NULL DEFAULT NULL,
            `title` VARCHAR(150) NOT NULL,
            `display_title` VARCHAR(150) NOT NULL,
            `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `original_price` DECIMAL(10,2) NULL DEFAULT NULL,
            `cost_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `sort_order` INT(11) NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_page_slug` (`page_slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Pastikan lajur `sub_category` wujud pada jadual `service_packages` bagi sokongan option/sub-kategori dinamik
    $pkgCols = $pdo->query("SHOW COLUMNS FROM service_packages")->fetchAll(PDO::FETCH_COLUMN);
    if (is_array($pkgCols) && !in_array('sub_category', $pkgCols, true)) {
        $pdo->exec("ALTER TABLE `service_packages` ADD COLUMN `sub_category` VARCHAR(100) NULL DEFAULT NULL AFTER `page_slug`");
    }
    if (is_array($pkgCols) && !in_array('sub_category_icon', $pkgCols, true)) {
        $pdo->exec("ALTER TABLE `service_packages` ADD COLUMN `sub_category_icon` VARCHAR(255) NULL DEFAULT NULL AFTER `sub_category`");
    }

    if (!$isAlreadySeeded) {
        $pkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages")->fetchColumn();
        if ($pkgCount === 0) {
            $defaultPackages = [
                // Starlight Packages
                ['starlight', 'Starlight Card Basic November', 'Starlight Card Basic November', 14.00, 18.00, 11.50, 1],
                ['starlight', 'Starlight Card Premium', 'Starlight Card Premium', 28.00, null, 23.00, 2],
                // Joki Rank Packages
                ['joki-rank', 'Grandmaster / Star', 'Grandmaster / Star', 2.00, null, 1.50, 1],
                ['joki-rank', 'Epic / Star', 'Epic / Star', 3.00, null, 2.20, 2],
                ['joki-rank', 'Legend / Star', 'Legend / Star', 4.00, null, 3.00, 3],
                ['joki-rank', 'Mythic / Star', 'Mythic / Star', 5.00, null, 3.80, 4],
                ['joki-rank', 'Mythic Honor / Star', 'Honor / Star', 6.00, null, 4.50, 5],
                ['joki-rank', 'Mythic Glory / Star', 'Glory / Star', 7.00, null, 5.50, 6],
                ['joki-rank', 'Mythic Immortal / Star', 'Immortal / Star', 9.00, null, 7.00, 7],
                ['joki-rank', 'Mythic Full Grading', 'Mythic Full Grading', 20.00, null, 15.00, 8],
            ];
            $insPkg = $pdo->prepare("
                INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($defaultPackages as $pkg) {
                $insPkg->execute($pkg);
            }
        }

        $jpPkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE page_slug = 'jasa-profile'")->fetchColumn();
        if ($jpPkgCount === 0) {
            $jasaProfilePackages = [
                ['jasa-profile', 'View Album - 10000 View', '10000 View', 6.50, null, 5.20, 1],
                ['jasa-profile', 'View Album - 20000 View', '20000 View', 13.00, null, 10.40, 2],
                ['jasa-profile', 'View Album - 50000 View', '50000 View', 29.00, null, 23.20, 3],
                ['jasa-profile', 'View Album - 100000 View', '100000 View', 58.00, null, 46.40, 4],
                ['jasa-profile', 'Like Profil - 500 Like', '500 Like', 10.00, null, 8.00, 5],
                ['jasa-profile', 'Like Profil - 1000 Like', '1000 Like', 15.00, null, 12.00, 6],
                ['jasa-profile', 'Like Profil - 2000 Like', '2000 Like', 30.00, null, 24.00, 7],
                ['jasa-profile', 'Like Profil - 5000 Like', '5000 Like', 65.00, null, 52.00, 8],
                ['jasa-profile', 'Like Profil - 10000 Like', '10000 Like', 125.00, null, 100.00, 9],
                ['jasa-profile', 'Like Profil - 20000 Like', '20000 Like', 230.00, null, 184.00, 10],
                ['jasa-profile', 'Love Album - 500 Love', '500 Love', 10.00, null, 8.00, 11],
                ['jasa-profile', 'Love Album - 1000 Love', '1000 Love', 15.00, null, 12.00, 12],
                ['jasa-profile', 'Love Album - 2000 Love', '2000 Love', 30.00, null, 24.00, 13],
                ['jasa-profile', 'Love Album - 5000 Love', '5000 Love', 65.00, null, 52.00, 14],
                ['jasa-profile', 'Love Album - 10000 Love', '10000 Love', 125.00, null, 100.00, 15],
                ['jasa-profile', 'Love Album - 20000 Love', '20000 Like', 230.00, null, 184.00, 16],
                ['jasa-profile', 'Follower - 500 Follower', '500 Follower', 15.00, null, 12.00, 17],
                ['jasa-profile', 'Follower - 1000 Follower', '1000 Follower', 30.00, null, 24.00, 18],
                ['jasa-profile', 'Komen Album - 1000 Komen', '1000 Komen', 13.50, null, 10.80, 19],
                ['jasa-profile', 'Komen Album - 2000 Komen', '2000 Komen', 27.00, null, 21.60, 20],
            ];
            $insJpPkg = $pdo->prepare("
                INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($jasaProfilePackages as $pkg) {
                $insJpPkg->execute($pkg);
            }
        }

        $gcPkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE page_slug = 'gift-charisma'")->fetchColumn();
        if ($gcPkgCount === 0) {
            $giftCharismaPackages = [
                ['gift-charisma', 'Limited - 2k Point Charisma', '2k Point Charisma', 0.50, null, 0.40, 1],
                ['gift-charisma', 'Limited - 10k Point Charisma', '10k Point Charisma', 2.00, null, 1.60, 2],
                ['gift-charisma', 'Limited - 20k Point Charisma', '20k Point Charisma', 4.00, null, 3.20, 3],
                ['gift-charisma', 'Limited - 50k Point Charisma', '50k Point Charisma', 10.00, null, 8.00, 4],
                ['gift-charisma', 'Limited - 100k Point Charisma', '100k Point Charisma', 16.00, null, 12.80, 5],
                ['gift-charisma', 'Proses - Adorable Smilodon', 'Adorable Smilodon', 1.00, null, 0.80, 6],
                ['gift-charisma', 'Proses - 1 Charisma Bebas Pilih (20 Diamond)', '1 Charisma Bebas Pilih (20 Diamond)', 1.00, null, 0.80, 7],
                ['gift-charisma', 'Proses - Racing Helmet', 'Racing Helmet', 1.00, null, 0.80, 8],
                ['gift-charisma', 'Proses - Lucky Keychain', 'Lucky Keychain', 1.00, null, 0.80, 9],
                ['gift-charisma', 'Proses - Skywhale', 'Skywhale', 1.00, null, 0.80, 10],
                ['gift-charisma', 'Proses - Airship', 'Airship', 1.00, null, 0.80, 11],
                ['gift-charisma', 'Proses - Nanas Paw', 'Nanas Paw', 1.00, null, 0.80, 12],
                ['gift-charisma', 'Proses - Lucky Straw Dolls', 'Lucky Straw Dolls', 1.00, null, 0.80, 13],
                ['gift-charisma', 'Proses - Harleys Magic Hat', 'Harleys Magic Hat', 1.00, null, 0.80, 14],
                ['gift-charisma', 'Proses - Haunted Dolls Candy', 'Haunted Dolls Candy', 1.00, null, 0.80, 15],
                ['gift-charisma', 'Proses - Diggies Colored Egg', 'Diggies Colored Egg', 1.00, null, 0.80, 16],
                ['gift-charisma', 'Proses - Angelas Doll', 'Angelas Doll', 1.00, null, 0.80, 17],
                ['gift-charisma', 'Proses - No. 10 Jersey', 'No. 10 Jersey', 1.00, null, 0.80, 18],
                ['gift-charisma', 'Proses - Kaguras Seimei Umbrella', 'Kaguras Seimei Umbrella', 1.00, null, 0.80, 19],
                ['gift-charisma', 'Proses - Blessing Lantern', 'Blessing Lantern', 1.00, null, 0.80, 20],
                ['gift-charisma', 'Proses - 5 Charisma Random (100 Diamonds)', '5 Charisma Random (100 Diamonds)', 5.00, null, 4.00, 21],
                ['gift-charisma', 'Proses - 10 Charisma Random (200 Diamonds)', '10 Charisma Random (200 Diamonds)', 10.00, null, 8.00, 22],
                ['gift-charisma', 'Proses - Angel Ark', 'Angel Ark', 21.00, null, 16.80, 23],
                ['gift-charisma', 'Proses - Paradise Island', 'Paradise Island', 21.00, null, 16.80, 24],
                ['gift-charisma', 'Proses - Goldmoon Lantern', 'Goldmoon Lantern', 35.00, null, 28.00, 25],
            ];
            $insGcPkg = $pdo->prepare("
                INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($giftCharismaPackages as $pkg) {
                $insGcPkg->execute($pkg);
            }
        }

        $ssPkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE page_slug = 'sewa-squad'")->fetchColumn();
        if ($ssPkgCount === 0) {
            $sewaSquadPackages = [
                ['sewa-squad', 'Sewa Squad - 5 Hari', '5 Hari', 6.00, null, 4.80, 1],
                ['sewa-squad', 'Sewa Squad - 7 Hari', '7 Hari', 8.00, null, 6.40, 2],
                ['sewa-squad', 'Sewa Squad - 10 Hari', '10 Hari', 11.00, null, 8.80, 3],
                ['sewa-squad', 'Sewa Squad - 15 Hari', '15 Hari', 16.00, null, 12.80, 4],
                ['sewa-squad', 'Sewa Squad - 30 Hari', '30 Hari', 30.00, null, 24.00, 5],
                ['sewa-squad', 'Sewa Squad - 60 Hari', '60 Hari', 58.00, null, 46.40, 6],
                ['sewa-squad', 'Sewa Squad - 90 Hari', '90 Hari', 88.00, null, 70.40, 7],
            ];
            $insSsPkg = $pdo->prepare("
                INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($sewaSquadPackages as $pkg) {
                $insSsPkg->execute($pkg);
            }
        }

        $gsPkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE page_slug = 'gift-skin'")->fetchColumn();
        if ($gsPkgCount === 0) {
            $giftSkinPackages = [
                ['gift-skin', 'Item Shop - Painted 188 Diamond', 'Painted 188 Diamond', 8.00, null, 6.40, 1],
                ['gift-skin', 'Item Shop - Basic 269 Diamond', 'Basic 269 Diamond', 11.00, null, 8.80, 2],
                ['gift-skin', 'Item Shop - Basic 299 Diamond', 'Basic 299 Diamond', 13.00, null, 10.40, 3],
                ['gift-skin', 'Item Shop - Elite 399 Diamond', 'Elite 399 Diamond', 16.00, null, 12.80, 4],
                ['gift-skin', 'Item Shop - Elite 599 Diamond', 'Elite 599 Diamond', 23.00, null, 18.40, 5],
                ['gift-skin', 'Item Shop - Hero (Bukan Skin) 599 Diamond', 'Hero (Bukan Skin) 599 Diamond', 23.00, null, 18.40, 6],
                ['gift-skin', 'Item Shop - Special / Summer / Valentine / Halloween / MPL / Create (749 Diamond)', 'Special / Summer / Valentine / Halloween / MPL / Create (749 Diamond)', 35.00, null, 28.00, 7],
                ['gift-skin', 'Item Shop - Epic / S.A.B.E.R / Blazing / V.E.N.O.M / Dragon / Create (899 Diamond)', 'Epic / S.A.B.E.R / Blazing / V.E.N.O.M / Dragon / Create (899 Diamond)', 40.00, null, 32.00, 8],
                ['gift-skin', 'Item Shop - Lightborn / P.Ace 1089 Diamond', 'Lightborn / P.Ace 1089 Diamond', 45.00, null, 36.00, 9],
                ['gift-skin', 'Event Skin - Pharsa All Star Pass Basic', 'Pharsa All Star Pass Basic', 17.00, null, 13.60, 10],
                ['gift-skin', 'Event Skin - Pharsa All Star Pass Premium', 'Pharsa All Star Pass Premium', 25.00, null, 20.00, 11],
                ['gift-skin', 'Event Skin - Karina Zodiac', 'Karina Zodiac', 35.00, null, 28.00, 12],
                ['gift-skin', 'Event Skin - Ling All Star - Phantom Current', 'Ling All Star - Phantom Current', 39.00, null, 31.20, 13],
            ];
            $insGsPkg = $pdo->prepare("
                INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($giftSkinPackages as $pkg) {
                $insGsPkg->execute($pkg);
            }
        }

        $jslPkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE page_slug = 'joki-skin-limited'")->fetchColumn();
        if ($jslPkgCount === 0) {
            $jokiSkinLimitedPackages = [
                ['joki-skin-limited', 'Moskov / Karrie / Selena - Luckybox', 'Moskov / Karrie / Selena - Luckybox', 200.00, null, 160.00, 1],
                ['joki-skin-limited', 'Alice New Collector - Dreaming Monarch', 'Alice New Collector - Dreaming Monarch', 250.00, null, 200.00, 2],
                ['joki-skin-limited', 'Balmond / Valir / Arlott / Layla - Collector', 'Balmond / Valir / Arlott / Layla - Collector', 220.00, null, 176.00, 3],
                ['joki-skin-limited', 'Border Airplane', 'Border Airplane', 100.00, null, 80.00, 4],
                ['joki-skin-limited', 'Border Airplane + 1000 Diamonds', 'Border Airplane + 1000 Diamonds', 140.00, null, 112.00, 5],
            ];
            $insJslPkg = $pdo->prepare("
                INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($jokiSkinLimitedPackages as $pkg) {
                $insJslPkg->execute($pkg);
            }
        }

        $krPkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE page_slug = 'kode-redeem'")->fetchColumn();
        if ($krPkgCount === 0) {
            $kodeRedeemPackages = [
                ['kode-redeem', 'Border Allstar/Emote Tai-Coon', 'Border Allstar/Emote Tai-Coon', 2.50, null, 2.00, 1],
                ['kode-redeem', 'Skin Lightborn Alucard/Harith/Granger/Tigreal', 'Skin Lightborn Alucard/Harith/Granger/Tigreal', 35.00, null, 28.00, 2],
            ];
            $insKrPkg = $pdo->prepare("
                INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($kodeRedeemPackages as $pkg) {
                $insKrPkg->execute($pkg);
            }
        }

        $giPkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE page_slug = 'gift-item'")->fetchColumn();
        if ($giPkgCount === 0) {
            $giftItemPackages = [
                ['gift-item', 'Emote 79 Diamond', 'Emote 79 Diamond', 4.00, null, 3.20, 1],
                ['gift-item', 'Emote 109 Diamond', 'Emote 109 Diamond', 6.00, null, 4.80, 2],
                ['gift-item', 'Create Squad Langsung Jadi 199 Diamond', 'Create Squad Langsung Jadi 199 Diamond', 9.00, null, 7.20, 3],
                ['gift-item', 'Change Name Card 239 Diamond', 'Change Name Card 239 Diamond', 11.00, null, 8.80, 4],
                ['gift-item', 'Change Name Squad Langsung Proses 299 Diamond', 'Change Name Squad Langsung Proses 299 Diamond', 13.50, null, 10.80, 5],
                ['gift-item', 'Change Flag 300 Diamond', 'Change Flag 300 Diamond', 13.50, null, 10.80, 6],
                ['gift-item', 'Magic Chess Pass', 'Magic Chess Pass', 19.00, null, 15.20, 7],
            ];
            $insGiPkg = $pdo->prepare("
                INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($giftItemPackages as $pkg) {
                $insGiPkg->execute($pkg);
            }
        }
    }

    // Inisialisasi pakej lalai untuk Jasa Callback Mobile Legends
    $cbPkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE page_slug = 'jasa-callback'")->fetchColumn();
    $cbSeeded = (int)$pdo->query("SELECT COUNT(*) FROM site_settings WHERE setting_key = 'initial_callback_seeded'")->fetchColumn();
    if ($cbPkgCount === 0 && $cbSeeded === 0) {
            $callbackPackagesSeed = [
                ['jasa-callback', 'Call Back Friends', 'Call Back Friends', 15.00, null, 12.00, 1],
                ['jasa-callback', 'Call Back Friends - Get Skin Epic / Venom / S.A.B.E.R / Special', 'Call Back Friends - Get Skin Epic / Venom', 13.00, null, 10.40, 2],
            ];
            $insCbPkg = $pdo->prepare("
                INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($callbackPackagesSeed as $pkg) {
                $insCbPkg->execute($pkg);
            }
        }
        $pdo->exec("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('initial_callback_seeded', '1')");

    // 4. Cipta jadual `flash_sales` (Untuk Seksyen Flash Sale di index.php)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `flash_sales` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `title` VARCHAR(180) NOT NULL,
            `price_now` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `price_was` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `stock_left` INT(11) NOT NULL DEFAULT 10,
            `progress_pct` INT(11) NOT NULL DEFAULT 75,
            `image_url` VARCHAR(255) NOT NULL,
            `target_url` VARCHAR(255) NOT NULL DEFAULT '#',
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (!$isAlreadySeeded) {
        $fsCount = (int)$pdo->query("SELECT COUNT(*) FROM flash_sales")->fetchColumn();
        if ($fsCount === 0) {
            $defaultFlashSales = [
                ['Gift Skin Mobile Legends Bane / Cyclops / Gloo', 30.00, 55.00, 15, 75, 'https://arleta.site/interactivelink/4533/IMG_2761.jpeg', 'gift-skin.php'],
                ['Gift Starlight Card Mobile Legends Instant Delivery', 11.50, 18.00, 8, 85, 'https://arleta.site/interactivelink/4533/IMG_2751.jpeg', 'starlight.php'],
                ['Diamond Mobile Legends Via Login Pack Hemat', 25.00, 40.00, 20, 60, 'https://arleta.site/interactivelink/4533/IMG_2752.jpeg', '#'],
                ['Joki Rank Mobile Legends Mythic Placement', 45.00, 70.00, 3, 90, 'https://arleta.site/interactivelink/4533/IMG_2690.jpeg', 'joki-rank.php'],
            ];
            $insFs = $pdo->prepare("
                INSERT INTO flash_sales (title, price_now, price_was, stock_left, progress_pct, image_url, target_url)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($defaultFlashSales as $fs) {
                $insFs->execute($fs);
            }
        }
    }

    // 5. Cipta jadual `catalog_services` (Untuk Kad Produk Trending & Kategori di index.php)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `catalog_services` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `title` VARCHAR(150) NOT NULL,
            `subtitle` VARCHAR(100) NOT NULL DEFAULT 'Mobile Legends',
            `category` VARCHAR(50) NOT NULL DEFAULT 'mlbb',
            `image_url` VARCHAR(255) NOT NULL,
            `target_url` VARCHAR(255) NOT NULL DEFAULT '#',
            `is_trending` TINYINT(1) NOT NULL DEFAULT 0,
            `trending_region` VARCHAR(100) NULL DEFAULT NULL,
            `sort_order` INT(11) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (!$isAlreadySeeded) {
        $catCount = (int)$pdo->query("SELECT COUNT(*) FROM catalog_services")->fetchColumn();
        if ($catCount === 0) {
            $defaultCatalog = [
                // MLBB Services
                ['Joki Rank', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2690.jpeg', 'joki-rank.php', 1, 'Moonton', 1],
                ['Gift Item Mobile Legends', 'Via Friend', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2754.jpeg', 'gift-item.php', 0, null, 2],
                ['Gift Skin Mobile Legends', 'Via Friend', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2761.jpeg', 'gift-skin.php', 1, 'Via Friend', 3],
                ['Gift Starlight Card', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2751.jpeg', 'starlight.php', 1, 'Via Friend', 4],
                ['Sewa Squad Verified', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2757.jpeg', 'sewa-squad.php', 0, null, 5],
                ['Joki Spin Skin & Item Limited', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2760.jpeg', 'joki-skin-limited.php', 1, 'Via Login', 6],
                ['Diamond Via Login', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2752.jpeg', 'via-login.php', 0, null, 7],
                ['Room Tournament', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2755.jpeg', 'room-tournament.php', 0, null, 8],
                ['Joki Rising', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2753.jpeg', 'joki-rising.php', 0, null, 9],
                ['Kode Redeem', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2759.jpeg', 'kode-redeem.php', 0, null, 10],
                ['Jasa Profile', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2756.jpeg', 'jasa-profile.php', 1, 'Moonton', 11],
                ['Joki Classic', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2749.jpeg', 'joki-classic.php', 0, null, 12],
                ['Gift Charisma', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2750.jpeg', 'gift-charisma.php', 0, null, 13],
                ['Jasa Callback', 'Mobile Legends', 'mlbb', 'https://arleta.site/interactivelink/4533/IMG_2758.jpeg', 'jasa-callback.php', 0, null, 14],
                ['Diamond Mobile Legends Malaysia', 'Via Id & Server', 'game', 'https://arleta.site/interactivelink/4533/IMG_2845.jpeg', '#', 1, 'Via Id Server', 15],
                // App & Vouchers
                ['Netflix', 'Premium', 'app', 'https://arleta.site/interactivelink/4533/IMG_2756.jpeg', '#', 0, null, 16],
                ['Iqiyi', 'Vip', 'app', 'https://arleta.site/interactivelink/4533/IMG_2760.jpeg', '#', 0, null, 17],
                ['Canva', 'Pro', 'app', 'https://arleta.site/interactivelink/4533/IMG_2761.jpeg', '#', 0, null, 18],
                ['CapCut', 'Pro', 'app', 'https://arleta.site/interactivelink/4533/IMG_2751.jpeg', '#', 0, null, 19],
                ['Youtube', 'Premium', 'app', 'https://arleta.site/interactivelink/4533/IMG_2845.jpeg', '#', 0, null, 20],
                ['Loklok', 'Vip', 'app', 'https://arleta.site/interactivelink/4533/IMG_2690.jpeg', '#', 0, null, 21],
                ['Xbox', 'Game Pass', 'app', 'https://arleta.site/interactivelink/4533/IMG_2756.jpeg', '#', 0, null, 22],
                ['Vidio', 'Premier', 'app', 'https://arleta.site/interactivelink/4533/IMG_2760.jpeg', '#', 0, null, 23],
                ['Steam', 'Wallet Code', 'app', 'https://arleta.site/interactivelink/4533/IMG_2761.jpeg', '#', 0, null, 24],
                ['Riot Games', 'Points', 'app', 'https://arleta.site/interactivelink/4533/IMG_2751.jpeg', '#', 0, null, 25],
            ];
            $insCat = $pdo->prepare("
                INSERT INTO catalog_services (title, subtitle, category, image_url, target_url, is_trending, trending_region, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($defaultCatalog as $cat) {
                $insCat->execute($cat);
            }
        }

        $pdo->exec("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('initial_store_seeded_v1', '1')");
    }

    // Tetapkan emel penghantar Gmail lalai jika belum wujud
    $pdo->exec("
        INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`)
        VALUES ('smtp_gmail_user', 'azzstoremlbb@gmail.com')
    ");

    // 7. Cipta jadual `page_routes` (Pengurusan Pusat Pautan Halaman, Routing URL & SEO)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `page_routes` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `slug` VARCHAR(60) NOT NULL UNIQUE,
            `page_title` VARCHAR(150) NOT NULL,
            `target_file` VARCHAR(150) NOT NULL,
            `canonical_path` VARCHAR(150) NOT NULL,
            `meta_description` VARCHAR(255) DEFAULT '',
            `show_in_nav` TINYINT(1) NOT NULL DEFAULT 1,
            `is_indexable` TINYINT(1) NOT NULL DEFAULT 1,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 8. Cipta jadual `product_reviews` (Penilaian & Komen Pelanggan untuk Semua Halaman Produk)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `product_reviews` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `page_slug` VARCHAR(60) NOT NULL,
            `customer_name` VARCHAR(100) NOT NULL,
            `rating` TINYINT(1) NOT NULL DEFAULT 5,
            `comment` TEXT NOT NULL,
            `service_tag` VARCHAR(150) NOT NULL DEFAULT '',
            `user_id` INT(11) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_page_slug` (`page_slug`),
            KEY `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Padam sekali sahaja komen 'Harraz Shah' pada halaman Diamond seperti diminta Admin
    $cleanHarrazFlag = (int)$pdo->query("SELECT COUNT(*) FROM site_settings WHERE setting_key = 'cleanup_harraz_diamond_rev_v1'")->fetchColumn();
    if ($cleanHarrazFlag === 0) {
        $pdo->exec("
            DELETE FROM product_reviews
            WHERE LOWER(TRIM(customer_name)) LIKE '%harraz shah%'
              AND page_slug IN ('diamond-mobile-legends-via-id-server', 'via-login')
        ");
        $pdo->exec("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('cleanup_harraz_diamond_rev_v1', '1')");
    }

    // 9. Cipta jadual `product_page_guides` (Deskripsi Game & Popup Lihat Cara Pembelian boleh disunting oleh Admin)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `product_page_guides` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `page_slug` VARCHAR(60) NOT NULL UNIQUE,
            `desc_heading` VARCHAR(150) NOT NULL DEFAULT 'Deskripsi Game',
            `desc_text` TEXT NOT NULL,
            `btn_label` VARCHAR(100) NOT NULL DEFAULT 'Lihat Cara Pembelian',
            `modal_header` VARCHAR(120) NOT NULL DEFAULT 'NOTA PENTING',
            `guide_title` VARCHAR(200) NOT NULL DEFAULT '',
            `guide_steps` TEXT NOT NULL,
            `guide_note` TEXT NOT NULL,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Naik taraf pautan catalog_services untuk Jasa Profile, Gift Charisma, Sewa Squad Verified, Gift Skin & Joki Skin Limited
    $pdo->exec("UPDATE catalog_services SET target_url = 'gift-item.php' WHERE target_url = '#' AND (title LIKE '%Gift Item%' OR subtitle LIKE '%Gift Item%')");
    $pdo->exec("UPDATE catalog_services SET target_url = 'room-tournament.php' WHERE (target_url = '#' OR target_url LIKE '%tournament%') AND (title LIKE '%Room%' OR subtitle LIKE '%Room%')");
    $pdo->exec("UPDATE catalog_services SET target_url = 'joki-rising.php' WHERE (target_url = '#' OR target_url = '' OR target_url IS NULL) AND (title LIKE '%Joki Rising%' OR subtitle LIKE '%Joki Rising%')");
    $pdo->exec("UPDATE catalog_services SET target_url = 'jasa-profile.php' WHERE LOWER(title) LIKE '%jasa profile%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'gift-charisma.php' WHERE LOWER(title) LIKE '%gift charisma%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'sewa-squad.php' WHERE LOWER(title) LIKE '%sewa squad%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'gift-skin.php' WHERE LOWER(title) LIKE '%gift skin%' AND LOWER(title) NOT LIKE '%limited%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'joki-skin-limited.php' WHERE (LOWER(title) LIKE '%skin & item limited%' OR LOWER(title) LIKE '%spin skin%') AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'kode-redeem.php' WHERE (LOWER(title) LIKE '%kode redeem%' OR LOWER(title) LIKE '%redeem%') AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'room-tournament.php' WHERE LOWER(title) LIKE '%room tournament%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'joki-rising.php' WHERE LOWER(title) LIKE '%joki rising%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'joki-classic.php' WHERE LOWER(title) LIKE '%joki classic%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'via-login.php' WHERE (LOWER(title) LIKE '%via login%' OR LOWER(title) LIKE '%diamond via login%') AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'diamond-mobile-legends-via-id-server.php' WHERE (LOWER(title) LIKE '%diamond%mobile legends%' OR LOWER(title) LIKE '%via id%') AND LOWER(title) NOT LIKE '%via login%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE catalog_services SET target_url = 'jasa-callback.php' WHERE LOWER(title) LIKE '%callback%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE flash_sales SET target_url = 'gift-skin.php' WHERE LOWER(title) LIKE '%gift skin%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE flash_sales SET target_url = 'via-login.php' WHERE LOWER(title) LIKE '%via login%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");
    $pdo->exec("UPDATE flash_sales SET target_url = 'diamond-mobile-legends-via-id-server.php' WHERE (LOWER(title) LIKE '%diamond%mobile legends%' OR LOWER(title) LIKE '%via id%') AND LOWER(title) NOT LIKE '%via login%' AND (target_url = '#' OR target_url = '' OR target_url IS NULL)");

    // Benihkan pakej lalai bagi Topup Via Login jika belum pernah dibenihkan
    $vlPkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE page_slug = 'via-login'")->fetchColumn();
    $vlSeeded = (int)$pdo->query("SELECT COUNT(*) FROM site_settings WHERE setting_key = 'initial_vialogin_seeded'")->fetchColumn();
    if ($vlPkgCount === 0 && $vlSeeded === 0) {
        $viaLoginPackagesSeed = [
            // First Topup
            ['via-login', '86 Diamonds (First Topup)', '86 Diamonds', 5.00, null, 4.00, 1],
            ['via-login', '172 Diamonds (First Topup)', '172 Diamonds', 10.00, null, 8.00, 2],
            ['via-login', '257 Diamonds (First Topup)', '257 Diamonds', 15.00, null, 12.00, 3],
            ['via-login', '344 Diamonds (First Topup)', '344 Diamonds', 20.00, null, 16.00, 4],
            ['via-login', '429 Diamonds (First Topup)', '429 Diamonds', 25.00, null, 20.00, 5],
            // Regular Topup
            ['via-login', '10 Diamonds', '10 Diamonds', 1.00, null, 0.80, 6],
            ['via-login', '20 Diamonds', '20 Diamonds', 2.00, null, 1.60, 7],
            ['via-login', '50 Diamonds', '50 Diamonds', 4.00, null, 3.20, 8],
            ['via-login', '100 Diamonds', '100 Diamonds', 7.00, null, 5.60, 9],
            ['via-login', '150 Diamonds', '150 Diamonds', 11.50, null, 9.20, 10],
            ['via-login', '200 Diamonds', '200 Diamonds', 15.00, null, 12.00, 11],
            ['via-login', '250 Diamonds', '250 Diamonds', 18.50, null, 14.80, 12],
            ['via-login', '300 Diamonds', '300 Diamonds', 22.00, null, 17.60, 13],
            ['via-login', '350 Diamonds', '350 Diamonds', 26.00, null, 20.80, 14],
            ['via-login', '400 Diamonds', '400 Diamonds', 30.00, null, 24.00, 15],
            ['via-login', '450 Diamonds', '450 Diamonds', 33.50, null, 26.80, 16],
            ['via-login', '500 Diamonds', '500 Diamonds', 37.00, null, 29.60, 17],
            ['via-login', '600 Diamonds', '600 Diamonds', 44.00, null, 35.20, 18],
            ['via-login', '700 Diamonds', '700 Diamonds', 51.50, null, 41.20, 19],
            ['via-login', '800 Diamonds', '800 Diamonds', 58.50, null, 46.80, 20],
            ['via-login', '900 Diamonds', '900 Diamonds', 66.00, null, 52.80, 21],
            ['via-login', '1000 Diamonds', '1000 Diamonds', 73.00, null, 58.40, 22],
            ['via-login', '1200 Diamonds', '1200 Diamonds', 87.00, null, 69.60, 23],
            ['via-login', '1500 Diamonds', '1500 Diamonds', 110.00, null, 88.00, 24],
            ['via-login', '2000 Diamonds', '2000 Diamonds', 145.00, null, 116.00, 25],
            ['via-login', '2500 Diamonds', '2500 Diamonds', 180.00, null, 144.00, 26],
            ['via-login', '3000 Diamonds', '3000 Diamonds', 215.00, null, 172.00, 27],
            ['via-login', '4000 Diamonds', '4000 Diamonds', 285.00, null, 228.00, 28],
            ['via-login', '5000 Diamonds', '5000 Diamonds', 355.00, null, 284.00, 29],
            ['via-login', '6000 Diamonds', '6000 Diamonds', 425.00, null, 340.00, 30],
            ['via-login', '7000 Diamonds', '7000 Diamonds', 495.00, null, 396.00, 31],
        ];
        $insVlPkg = $pdo->prepare("
            INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($viaLoginPackagesSeed as $pkg) {
            $insVlPkg->execute($pkg);
        }
        $pdo->exec("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('initial_vialogin_seeded', '1')");
    }

    // Benihkan pakej lalai bagi Diamond Mobile Legends Via ID Server jika belum wujud
    $dmlPkgCount = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE page_slug = 'diamond-mobile-legends-via-id-server'")->fetchColumn();
    $dmlSeeded = (int)$pdo->query("SELECT COUNT(*) FROM site_settings WHERE setting_key = 'initial_dml_idserver_seeded'")->fetchColumn();
    if ($dmlPkgCount === 0 && $dmlSeeded === 0) {
        $diamondIdPackagesSeed = [
            // Pilihan Diamond
            ['diamond-mobile-legends-via-id-server', '86 Diamonds', '86 Diamonds', 6.50, null, 5.20, 1],
            ['diamond-mobile-legends-via-id-server', '172 Diamonds', '172 Diamonds', 13.00, null, 10.40, 2],
            ['diamond-mobile-legends-via-id-server', '257 Diamonds', '257 Diamonds', 19.50, null, 15.60, 3],
            ['diamond-mobile-legends-via-id-server', '343 Diamonds', '343 Diamonds', 26.00, null, 20.80, 4],
            ['diamond-mobile-legends-via-id-server', '429 Diamonds', '429 Diamonds', 32.50, null, 26.00, 5],
            ['diamond-mobile-legends-via-id-server', '514 Diamonds', '514 Diamonds', 39.00, null, 31.20, 6],
            ['diamond-mobile-legends-via-id-server', '706 Diamonds', '706 Diamonds', 52.00, null, 41.60, 7],
            ['diamond-mobile-legends-via-id-server', '878 Diamonds', '878 Diamonds', 65.00, null, 52.00, 8],
            ['diamond-mobile-legends-via-id-server', '963 Diamonds', '963 Diamonds', 72.00, null, 57.60, 9],
            ['diamond-mobile-legends-via-id-server', '1412 Diamonds', '1412 Diamonds', 105.00, null, 84.00, 10],
            ['diamond-mobile-legends-via-id-server', '2195 Diamonds', '2195 Diamonds', 160.00, null, 128.00, 11],
            ['diamond-mobile-legends-via-id-server', '3688 Diamonds', '3688 Diamonds', 265.00, null, 212.00, 12],
            ['diamond-mobile-legends-via-id-server', '5532 Diamonds', '5532 Diamonds', 395.00, null, 316.00, 13],
            // Pass
            ['diamond-mobile-legends-via-id-server', 'Weekly Diamond Pass', 'Weekly Diamond Pass', 8.50, null, 6.80, 14],
            ['diamond-mobile-legends-via-id-server', 'Twilight Pass', 'Twilight Pass', 42.00, null, 33.60, 15],
        ];
        $insDmlPkg = $pdo->prepare("
            INSERT INTO service_packages (page_slug, title, display_title, price, original_price, cost_price, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($diamondIdPackagesSeed as $pkg) {
            $insDmlPkg->execute($pkg);
        }
        $pdo->exec("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('initial_dml_idserver_seeded', '1')");
    }

    $routeCount = (int)$pdo->query("SELECT COUNT(*) FROM page_routes")->fetchColumn();
    if ($routeCount > 0) {
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('jasa-callback', 'Jasa Callback Mobile Legends - Azzstore', 'jasa-callback.php', '/jasa-callback.php', 'Perkhidmatan Jasa Callback Mobile Legends pantas, terjamin dan selamat di Azzstore.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('jasa-profile', 'Jasa Profile Mobile Legends - Azzstore', 'jasa-profile.php', '/jasa-profile.php', 'Beli perkhidmatan View Album, Like Profil, Love Album, Follower dan Komen Album Mobile Legends dengan pantas dan selamat.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('gift-charisma', 'Gift Charisma Mobile Legends - Azzstore', 'gift-charisma.php', '/gift-charisma.php', 'Beli Gift Charisma Mobile Legends Limited dan Proses pantas serta terpercaya di Azzstore.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('sewa-squad', 'Sewa Squad Verified Mobile Legends - Azzstore', 'sewa-squad.php', '/sewa-squad.php', 'Sewa Squad Verified Mobile Legends dengan pilihan slot 5 hingga 90 hari secara pantas dan selamat.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('gift-skin', 'Jasa Gift Skin Mobile Legends - Azzstore', 'gift-skin.php', '/gift-skin.php', 'Beli Jasa Gift Skin Mobile Legends Item Shop dan Skin Event Berjalan dengan pantas serta terpercaya di Azzstore.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('joki-skin-limited', 'Joki Skin & Item Limited - Azzstore', 'joki-skin-limited.php', '/joki-skin-limited.php', 'Perkhidmatan Joki Spin Skin & Item Limited Mobile Legends Luckybox, Collector dan Border secara pantas dan selamat.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('kode-redeem', 'Redeem Kod Mobile Legends - Azzstore', 'kode-redeem.php', '/kode-redeem.php', 'Tebus Kod Redeem Mobile Legends Border Allstar, Emote dan Skin Lightborn pantas serta terpercaya di Azzstore.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('room-tournament', 'Room Tournament Mobile Legends - Azzstore', 'room-tournament.php', '/room-tournament.php', 'Sewa Room Tournament Mobile Legends resmi dengan akses Hero, Skin dan Emblem terbuka semua di Azzstore.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('joki-rising', 'Joki Rising Mobile Legends - Azzstore', 'joki-rising.php', '/joki-rising.php', 'Perkhidmatan Joki Rising Mobile Legends pantas, selamat dan terpercaya di Azzstore.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('joki-classic', 'Joki Classic Mobile Legends - Azzstore', 'joki-classic.php', '/joki-classic.php', 'Perkhidmatan Joki Classic & Push Winrate Mobile Legends pantas, selamat dan terpercaya di Azzstore.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('via-login', 'Topup Via Login Mobile Legends - Azzstore', 'via-login.php', '/via-login.php', 'Topup Diamond Mobile Legends Via Login pantas, murah dan selamat dengan proses pantas di Azzstore.', 1, 1, 1)
        ");
        $pdo->exec("
            INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES ('diamond-mobile-legends-via-id-server', 'Diamond Mobile Legends Via ID Server - Azzstore', 'diamond-mobile-legends-via-id-server.php', '/diamond-mobile-legends-via-id-server.php', 'Topup Diamond Mobile Legends pantas, murah dan selamat dengan proses pantas melalui User ID dan Server di Azzstore.', 1, 1, 1)
        ");
    }
    if ($routeCount === 0) {
        $defaultRoutes = [
            ['home', 'Homepage Azzstore', 'index.php', '/index.php', 'Kedai top up diamond Mobile Legends, Starlight Card dan jasa joki rank pantas serta dipercayai.', 1, 1, 1],
            ['starlight', 'Gift Starlight MLBB - Azzstore', 'starlight.php', '/starlight.php', 'Beli pakej Gift Starlight Card Mobile Legends Basic dan Premium dengan harga berpatutan.', 1, 1, 1],
            ['joki-rank', 'Jasa Joki Rank MLBB - Azzstore', 'joki-rank.php', '/joki-rank.php', 'Perkhidmatan joki rank Mobile Legends pantas dan selamat dari Grandmaster hingga Immortal.', 1, 1, 1],
            ['jasa-profile', 'Jasa Profile Mobile Legends - Azzstore', 'jasa-profile.php', '/jasa-profile.php', 'Beli perkhidmatan View Album, Like Profil, Love Album, Follower dan Komen Album Mobile Legends dengan pantas dan selamat.', 1, 1, 1],
            ['gift-charisma', 'Gift Charisma Mobile Legends - Azzstore', 'gift-charisma.php', '/gift-charisma.php', 'Beli Gift Charisma Mobile Legends Limited dan Proses pantas serta terpercaya di Azzstore.', 1, 1, 1],
            ['sewa-squad', 'Sewa Squad Verified Mobile Legends - Azzstore', 'sewa-squad.php', '/sewa-squad.php', 'Sewa Squad Verified Mobile Legends dengan pilihan slot 5 hingga 90 hari secara pantas dan selamat.', 1, 1, 1],
            ['gift-skin', 'Jasa Gift Skin Mobile Legends - Azzstore', 'gift-skin.php', '/gift-skin.php', 'Beli Jasa Gift Skin Mobile Legends Item Shop dan Skin Event Berjalan dengan pantas serta terpercaya di Azzstore.', 1, 1, 1],
            ['joki-skin-limited', 'Joki Skin & Item Limited - Azzstore', 'joki-skin-limited.php', '/joki-skin-limited.php', 'Perkhidmatan Joki Spin Skin & Item Limited Mobile Legends Luckybox, Collector dan Border secara pantas dan selamat.', 1, 1, 1],
            ['kode-redeem', 'Redeem Kod Mobile Legends - Azzstore', 'kode-redeem.php', '/kode-redeem.php', 'Tebus Kod Redeem Mobile Legends Border Allstar, Emote dan Skin Lightborn pantas serta terpercaya di Azzstore.', 1, 1, 1],
            ['room-tournament', 'Room Tournament Mobile Legends - Azzstore', 'room-tournament.php', '/room-tournament.php', 'Sewa Room Tournament Mobile Legends resmi dengan akses Hero, Skin dan Emblem terbuka semua di Azzstore.', 1, 1, 1],
            ['joki-rising', 'Joki Rising Mobile Legends - Azzstore', 'joki-rising.php', '/joki-rising.php', 'Perkhidmatan Joki Rising Mobile Legends pantas, selamat dan terpercaya di Azzstore.', 1, 1, 1],
            ['joki-classic', 'Joki Classic Mobile Legends - Azzstore', 'joki-classic.php', '/joki-classic.php', 'Perkhidmatan Joki Classic & Push Winrate Mobile Legends pantas, selamat dan terpercaya di Azzstore.', 1, 1, 1],
            ['via-login', 'Topup Via Login Mobile Legends - Azzstore', 'via-login.php', '/via-login.php', 'Topup Diamond Mobile Legends Via Login pantas, murah dan selamat dengan proses pantas di Azzstore.', 1, 1, 1],
            ['jasa-callback', 'Jasa Callback Mobile Legends - Azzstore', 'jasa-callback.php', '/jasa-callback.php', 'Perkhidmatan Jasa Callback Mobile Legends pantas, terjamin dan selamat di Azzstore.', 1, 1, 1],
            ['cek-pesanan', 'Cek Status Pesanan - Azzstore', 'cek-pesanan.php', '/cek-pesanan.php', 'Semak status pesanan top up dan rekod invois Azzstore anda secara langsung.', 1, 1, 1],
            ['sejarah-transaksi', 'Sejarah Transaksi - Azzstore', 'sejarah-transaksi.php', '/sejarah-transaksi.php', 'Lihat senarai dan sejarah transaksi pesanan akaun anda di Azzstore.', 1, 0, 1],
            ['invoice', 'Invois Rasmi - Azzstore', 'invoice.php', '/invoice.php', 'Paparan dan cetakan invois rasmi transaksi Azzstore.', 0, 0, 1],
        ];
        $insRoute = $pdo->prepare("
            INSERT INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($defaultRoutes as $rt) {
            $insRoute->execute($rt);
        }
    }

    // Pastikan laluan reset-password wujud dalam `page_routes`
    $pdo->exec("
        INSERT IGNORE INTO page_routes (slug, page_title, target_file, canonical_path, meta_description, show_in_nav, is_indexable, is_active)
        VALUES ('reset-password', 'Tetapkan Kata Laluan Baharu - Azzstore', 'reset-password.php', '/reset-password.php', 'Tetapkan semula kata laluan akaun Azzstore anda melalui pautan pengesahan emel.', 0, 0, 1)
    ");

    // 8. Cipta jadual `password_resets` (Untuk Token Pautan Set Semula Kata Laluan melalui Emel)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `password_resets` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `user_id` INT(11) NOT NULL,
            `email` VARCHAR(100) NOT NULL,
            `token_hash` VARCHAR(64) NOT NULL,
            `expires_at` DATETIME NOT NULL,
            `used_at` DATETIME NULL DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_token_hash` (`token_hash`),
            INDEX `idx_user_id` (`user_id`),
            INDEX `idx_expires_at` (`expires_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 9. Cipta jadual `activity_logs` (Rekod Keselamatan Log Masuk & Perubahan Data)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `activity_logs` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `user_id` INT(11) NULL,
            `actor_name` VARCHAR(100) NOT NULL DEFAULT 'System',
            `actor_email` VARCHAR(120) NULL,
            `actor_role` VARCHAR(30) NOT NULL DEFAULT 'guest',
            `event_type` VARCHAR(60) NOT NULL,
            `category` VARCHAR(30) NOT NULL DEFAULT 'security',
            `description` VARCHAR(255) NOT NULL,
            `ip_address` VARCHAR(45) NULL,
            `user_agent` VARCHAR(255) NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_category` (`category`),
            INDEX `idx_event_type` (`event_type`),
            INDEX `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 10. Cipta jadual `reviews` (Penilaian Bintang & Ulasan Pesanan Pelanggan)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `reviews` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `order_id` VARCHAR(50) NULL,
            `user_id` INT(11) NULL,
            `service_name` VARCHAR(150) NOT NULL,
            `customer_name` VARCHAR(100) NOT NULL,
            `rating` INT(1) NOT NULL DEFAULT 5,
            `review_text` TEXT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_order_id` (`order_id`),
            INDEX `idx_user_id` (`user_id`),
            INDEX `idx_rating` (`rating`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 11. Cipta jadual `payment_transactions` untuk rekod gerbang pembayaran (HitPay)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `payment_transactions` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `order_id` VARCHAR(50) NOT NULL UNIQUE,
            `gateway` VARCHAR(30) NOT NULL DEFAULT 'hitpay',
            `gateway_request_id` VARCHAR(100) NOT NULL,
            `checkout_url` VARCHAR(500) NOT NULL,
            `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `currency` VARCHAR(10) NOT NULL DEFAULT 'MYR',
            `gateway_status` VARCHAR(40) NOT NULL DEFAULT 'pending',
            `payment_id` VARCHAR(100) NULL DEFAULT NULL,
            `raw_status_updated_at` DATETIME NULL DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_gateway_req_id` (`gateway_request_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if (!$schemaMigrated) {
        $pdo->exec("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('azzstore_schema_sec_v1', '1')");
    }

    // Migrasi sekali sahaja untuk format nombor invois lama (`AZST` + 10 digit + `AZ`)
    $legacyOrderMigrated = ($pdo->query("SELECT COUNT(*) FROM site_settings WHERE setting_key = 'legacy_order_id_migrated_v1'")->fetchColumn() > 0);
    if (!$legacyOrderMigrated) {
        $oldOrdersStmt = $pdo->query("SELECT id, order_id FROM orders");
        $allOrderRows = $oldOrdersStmt ? $oldOrdersStmt->fetchAll() : [];
        foreach ($allOrderRows as $row) {
            if (!preg_match('/^AZST\d{10}AZ$/', (string)$row['order_id'])) {
                do {
                    $rand10 = (string)random_int(1000000000, 9999999999);
                    $newInvId = 'AZST' . $rand10 . 'AZ';
                    $chk = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_id = ?");
                    $chk->execute([$newInvId]);
                } while ((int)$chk->fetchColumn() > 0);
                $upd = $pdo->prepare("UPDATE orders SET order_id = ? WHERE id = ?");
                $upd->execute([$newInvId, $row['id']]);
            }
        }
        $pdo->exec("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('legacy_order_id_migrated_v1', '1')");
    }

        $pdo->exec("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('azzstore_schema_ready_v3', '1')");
        $_SESSION['azzstore_schema_ready_v3'] = true;
    }
} catch (PDOException $e) {
    if (function_exists('azzstoreLogServerError')) {
        azzstoreLogServerError('store_init', $e);
    }
}

if (!function_exists('getSiteSettings')) {
    /**
     * Baca senarai nilai konfigurasi daripada `site_settings` dengan nilai lalai.
     */
    function getSiteSettings(PDO $pdo, array $defaults): array {
        $result = $defaults;
        if (empty($defaults)) {
            return $result;
        }
        try {
            $keys = array_keys($defaults);
            $placeholders = implode(',', array_fill(0, count($keys), '?'));
            $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ({$placeholders})");
            $stmt->execute($keys);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $k = $row['setting_key'] ?? '';
                if (array_key_exists($k, $result) && $row['setting_value'] !== null) {
                    $result[$k] = (string)$row['setting_value'];
                }
            }
        } catch (PDOException $e) {
            // Gunakan nilai lalai jika jadual belum tersedia
        }
        return $result;
    }
}

if (!function_exists('upsertSiteSettings')) {
    /**
     * Simpan atau kemas kini beberapa tetapan ke dalam `site_settings`.
     */
    function upsertSiteSettings(PDO $pdo, array $pairs): void {
        if (empty($pairs)) {
            return;
        }
        $stmt = $pdo->prepare("
            INSERT INTO site_settings (setting_key, setting_value)
            VALUES (:k, :v)
            ON DUPLICATE KEY UPDATE setting_value = :v2
        ");
        foreach ($pairs as $k => $v) {
            $stmt->execute([
                ':k'  => (string)$k,
                ':v'  => (string)$v,
                ':v2' => (string)$v,
            ]);
        }
    }
}

if (!function_exists('logActivityEvent')) {
    /**
     * Rekod aktiviti keselamatan, log masuk dan perubahan data ke jadual `activity_logs`.
     */
    function logActivityEvent(PDO $pdo, string $eventType, string $category, string $description, ?array $actorOverride = null): void {
        try {
            $actor = is_array($actorOverride) ? $actorOverride : [];
            $userId = array_key_exists('user_id', $actor)
                ? $actor['user_id']
                : (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null);
            $actorName = trim((string)($actor['name'] ?? ($_SESSION['user_name'] ?? 'Guest')));
            if ($actorName === '') {
                $actorName = 'Guest';
            }
            $actorEmail = trim((string)($actor['email'] ?? ($_SESSION['user_email'] ?? '')));
            $actorRole  = trim((string)($actor['role'] ?? ($_SESSION['user_role'] ?? 'guest')));
            if ($actorRole === '') {
                $actorRole = 'guest';
            }

            $ipAddress = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
            $userAgent = mb_substr(trim((string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255);

            $stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, actor_name, actor_email, actor_role, event_type, category, description, ip_address, user_agent)
                VALUES (:uid, :aname, :aemail, :arole, :etype, :cat, :desc_txt, :ip, :ua)
            ");
            $stmt->execute([
                ':uid'      => $userId !== null ? (int)$userId : null,
                ':aname'    => mb_substr($actorName, 0, 100),
                ':aemail'   => $actorEmail !== '' ? mb_substr($actorEmail, 0, 120) : null,
                ':arole'    => mb_substr($actorRole, 0, 30),
                ':etype'    => mb_substr($eventType, 0, 60),
                ':cat'      => mb_substr($category, 0, 30),
                ':desc_txt' => mb_substr($description, 0, 255),
                ':ip'       => $ipAddress !== '' ? mb_substr($ipAddress, 0, 45) : null,
                ':ua'       => $userAgent !== '' ? $userAgent : null,
            ]);
        } catch (Throwable $e) {
            // Jangan gagalkan operasi utama sekiranya log tidak dapat ditulis
        }
    }
}

if (!function_exists('azzstoreIsOrderPaymentPaid')) {
    /**
     * Semak sama ada status pembayaran pesanan telah berjaya disahkan (completed / telah diproses).
     */
    function azzstoreIsOrderPaymentPaid(array $orderRow): bool {
        $gwStatus = strtolower(trim((string)($orderRow['gateway_status'] ?? '')));
        if ($gwStatus === 'completed') {
            return true;
        }
        $orderSt = strtolower(trim((string)($orderRow['status'] ?? 'pending')));
        return in_array($orderSt, ['processing', 'success', 'completed', 'refund'], true);
    }
}

if (!function_exists('azzstoreExpireUnpaidOrders')) {
    /**
     * Batalkan secara automatik sebarang pesanan `pending` yang masih belum dibayar melebihi 24 jam (1 hari).
     */
    function azzstoreExpireUnpaidOrders(PDO $pdo): int {
        static $ranThisRequest = false;
        if ($ranThisRequest) {
            return 0;
        }
        $ranThisRequest = true;

        try {
            $stmtExp = $pdo->prepare("
                UPDATE orders o
                LEFT JOIN payment_transactions pt ON pt.order_id = o.order_id
                SET o.status = 'cancel'
                WHERE o.status = 'pending'
                  AND o.created_at <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                  AND (pt.gateway_status IS NULL OR LOWER(pt.gateway_status) != 'completed')
            ");
            $stmtExp->execute();
            $affected = $stmtExp->rowCount();

            if ($affected > 0) {
                $pdo->exec("
                    UPDATE payment_transactions pt
                    INNER JOIN orders o ON o.order_id = pt.order_id
                    SET pt.gateway_status = 'expired', pt.raw_status_updated_at = NOW()
                    WHERE pt.gateway_status = 'pending'
                      AND o.status = 'cancel'
                      AND o.created_at <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                ");
                logActivityEvent(
                    $pdo,
                    'order_auto_cancelled',
                    'orders',
                    "{$affected} pesanan belum dibayar melebihi 24 jam telah dibatalkan secara automatik."
                );
            }
            return $affected;
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (PHP_SAPI !== 'cli' && isset($pdo)) {
    azzstoreExpireUnpaidOrders($pdo);
}

if (!function_exists('getPageSeoConfig')) {
    /**
     * Dapatkan konfigurasi tajuk, meta description & robots bagi sesuatu slug halaman.
     */
    function getPageSeoConfig(PDO $pdo, string $slug, string $defaultTitle, string $defaultDesc = '', bool $defaultIndexable = true): array {
        $config = [
            'title'            => $defaultTitle,
            'meta_description' => $defaultDesc,
            'robots'           => $defaultIndexable ? 'index, follow' : 'noindex, nofollow',
            'canonical_path'   => '',
        ];
        try {
            $stmt = $pdo->prepare("SELECT page_title, meta_description, canonical_path, is_indexable, is_active FROM page_routes WHERE slug = :slug LIMIT 1");
            $stmt->execute([':slug' => $slug]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && (int)($row['is_active'] ?? 1) === 1) {
                if (!empty($row['page_title'])) {
                    $config['title'] = (string)$row['page_title'];
                }
                if (isset($row['meta_description']) && trim((string)$row['meta_description']) !== '') {
                    $config['meta_description'] = trim((string)$row['meta_description']);
                }
                $config['robots'] = ((int)($row['is_indexable'] ?? 1) === 1) ? 'index, follow' : 'noindex, nofollow';
                $config['canonical_path'] = trim((string)($row['canonical_path'] ?? ''));
            }
        } catch (PDOException $e) {
            // Kekalkan nilai lalai
        }
        return $config;
    }
}

if (!function_exists('checkStoreMaintenanceMode')) {
    /**
     * Sekat akses pelawat awam apabila Mod Penyelenggaraan aktif (Admin kekal mempunyai akses).
     */
    function checkStoreMaintenanceMode(PDO $pdo, bool $isJsonEndpoint = false): void {
        $maint = getSiteSettings($pdo, [
            'maintenance_enabled' => '0',
            'maintenance_title'   => 'Laman Sedang Diselenggara',
            'maintenance_message' => 'Kami sedang melakukan penambahbaikan sistem untuk pengalaman yang lebih pantas. Sila cuba sebentar lagi.',
            'maintenance_eta'     => 'Dijangka kembali dalam masa terdekat',
        ]);

        $isAdminSession = isset($_SESSION['user_role']) && strtolower((string)$_SESSION['user_role']) === 'admin';
        $isPreview = $isAdminSession && isset($_GET['preview_maintenance']) && $_GET['preview_maintenance'] === '1';

        if (($maint['maintenance_enabled'] ?? '0') !== '1' && !$isPreview) {
            return;
        }
        if ($isAdminSession && !$isPreview) {
            return;
        }

        if ($isJsonEndpoint) {
            http_response_code(503);
            echo json_encode([
                'status'  => 'error',
                'message' => $maint['maintenance_message'] ?: 'Kedai sedang dalam penyelenggaraan sementara. Sila cuba sebentar lagi.'
            ]);
            exit;
        }

        http_response_code(503);
        header('Retry-After: 300');
        $mTitle = htmlspecialchars($maint['maintenance_title'] ?: 'Laman Sedang Diselenggara', ENT_QUOTES, 'UTF-8');
        $mMsg   = htmlspecialchars($maint['maintenance_message'] ?: 'Kami sedang melakukan penambahbaikan sistem. Sila kembali sebentar lagi.', ENT_QUOTES, 'UTF-8');
        $mEta   = htmlspecialchars($maint['maintenance_eta'] ?? '', ENT_QUOTES, 'UTF-8');
        ?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <?= function_exists('azzstoreCsrfHeadSnippet') ? azzstoreCsrfHeadSnippet() : '' ?>
  <title><?= $mTitle ?> | Azzstore</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
      font-family: 'Segoe UI', Inter, system-ui, sans-serif;
      background: radial-gradient(circle at top, #082f49 0%, #020617 55%, #010308 100%);
      color: #f8fafc;
    }
    .maint-card {
      width: 100%;
      max-width: 500px;
      background: rgba(5, 12, 30, 0.92);
      border: 1px solid rgba(56, 189, 248, 0.25);
      border-radius: 20px;
      padding: 36px 28px;
      text-align: center;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
    }
    .maint-icon {
      width: 72px;
      height: 72px;
      margin: 0 auto 20px;
      border-radius: 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(245, 158, 11, 0.14);
      border: 1px solid rgba(245, 158, 11, 0.35);
      color: #fbbf24;
      font-size: 30px;
    }
    .maint-badge {
      display: inline-block;
      padding: 4px 12px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.6px;
      text-transform: uppercase;
      background: rgba(56, 189, 248, 0.15);
      color: #38bdf8;
      border: 1px solid rgba(56, 189, 248, 0.3);
      margin-bottom: 12px;
    }
    h1 { margin: 0 0 10px; font-size: 24px; line-height: 1.25; }
    p { margin: 0 0 18px; font-size: 14px; line-height: 1.65; color: #94a3b8; }
    .maint-eta {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 14px;
      border-radius: 10px;
      background: rgba(15, 23, 42, 0.8);
      border: 1px solid rgba(148, 163, 184, 0.2);
      font-size: 12.5px;
      color: #e2e8f0;
      margin-bottom: 18px;
    }
    .maint-actions { margin-top: 8px; display: flex; flex-direction: column; gap: 10px; align-items: center; }
    .maint-link {
      background: none;
      border: none;
      color: #64748b;
      font-size: 12px;
      cursor: pointer;
      text-decoration: underline;
    }
    .maint-link:hover { color: #38bdf8; }
    .maint-admin-box {
      display: none;
      width: 100%;
      margin-top: 16px;
      padding-top: 16px;
      border-top: 1px solid rgba(148, 163, 184, 0.18);
      text-align: left;
    }
    .maint-admin-box.open { display: block; }
    .maint-input {
      width: 100%;
      padding: 10px 12px;
      margin-bottom: 10px;
      border-radius: 10px;
      border: 1px solid rgba(56, 189, 248, 0.25);
      background: #081329;
      color: #f8fafc;
      font-size: 13px;
      outline: none;
    }
    .maint-btn {
      width: 100%;
      padding: 10px 14px;
      border-radius: 10px;
      border: none;
      background: #0284c7;
      color: #fff;
      font-weight: 700;
      font-size: 13px;
      cursor: pointer;
    }
    .maint-btn:hover { background: #0369a1; }
    .maint-err { color: #f87171; font-size: 12px; margin-bottom: 8px; display: none; }
  </style>
</head>
<body>
  <div class="maint-card">
    <div class="maint-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div>
    <div class="maint-badge">Under Maintenance</div>
    <h1><?= $mTitle ?></h1>
    <p><?= $mMsg ?></p>
    <?php if ($mEta !== ''): ?>
      <div class="maint-eta"><i class="fa-regular fa-clock"></i> <span><?= $mEta ?></span></div>
    <?php endif; ?>
    <div class="maint-actions">
      <?php if ($isPreview): ?>
        <a href="admin.php#maintenance-mode" class="maint-btn" style="text-decoration:none; display:inline-block; width:auto; padding:10px 20px;">Kembali ke Panel Admin</a>
      <?php else: ?>
        <button type="button" class="maint-link" onclick="document.getElementById('maintAdminBox').classList.toggle('open')">Log Masuk Admin</button>
      <?php endif; ?>
    </div>
    <?php if (!$isPreview): ?>
      <form id="maintAdminBox" class="maint-admin-box" onsubmit="return submitMaintAdminLogin(event)">
        <div id="maintAdminErr" class="maint-err"></div>
        <input type="text" id="maintAdminUser" class="maint-input" placeholder="Emel Admin" required>
        <input type="password" id="maintAdminPass" class="maint-input" placeholder="Kata Laluan" required>
        <button type="submit" id="maintAdminBtn" class="maint-btn">Masuk Panel Admin</button>
      </form>
      <script>
        async function submitMaintAdminLogin(e) {
          e.preventDefault();
          var err = document.getElementById('maintAdminErr');
          var btn = document.getElementById('maintAdminBtn');
          err.style.display = 'none';
          btn.disabled = true;
          try {
            var res = await fetch('auth.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                action: 'login',
                username: document.getElementById('maintAdminUser').value.trim(),
                password: document.getElementById('maintAdminPass').value
              })
            });
            var data = await res.json();
            if (data.status === 'success' && data.user && data.user.role === 'admin') {
              window.location.href = 'admin.php';
            } else if (data.status === 'success') {
              err.textContent = 'Mod penyelenggaraan aktif. Hanya akaun Admin dibenarkan mengakses laman ini buat masa ini.';
              err.style.display = 'block';
            } else {
              err.textContent = data.message || 'Log masuk gagal.';
              err.style.display = 'block';
            }
          } catch (ex) {
            err.textContent = 'Ralat sambungan pelayan.';
            err.style.display = 'block';
          } finally {
            btn.disabled = false;
          }
          return false;
        }
      </script>
    <?php endif; ?>
  </div>
</body>
</html>
        <?php
        exit;
    }
}

if (!function_exists('getStoreProductGuidePages')) {
    function getStoreProductGuidePages(): array {
        return [
            'diamond-mobile-legends-via-id-server' => 'Diamond MLBB (Via ID & Server)',
            'via-login'                            => 'Via Login Mobile Legends',
            'starlight'                            => 'Gift Starlight Card',
            'joki-rank'                            => 'Joki Rank Mobile Legends',
            'joki-classic'                         => 'Joki Classic Mobile Legends',
            'joki-rising'                          => 'Joki Rising Mobile Legends',
            'joki-skin-limited'                    => 'Joki Skin & Item Limited',
            'gift-skin'                            => 'Gift Skin Mobile Legends',
            'gift-item'                            => 'Gift Item Mobile Legends',
            'gift-charisma'                        => 'Gift Charisma Mobile Legends',
            'sewa-squad'                           => 'Sewa Squad Verified',
            'room-tournament'                      => 'Room Tournament MLBB',
            'kode-redeem'                          => 'Kode Redeem Mobile Legends',
            'jasa-profile'                         => 'Jasa Profile Mobile Legends',
            'jasa-callback'                        => 'Jasa Callback Mobile Legends',
        ];
    }

    function cleanExtractedGuideHtmlText(string $raw): string {
        $clean = preg_replace('/<br\s*\/?>/i', "\n", $raw);
        $clean = strip_tags((string)$clean);
        $clean = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = array_map(fn($l) => preg_replace('/[ \t]+/', ' ', trim($l)), explode("\n", $clean));
        return trim(implode("\n", array_filter($lines, fn($l) => $l !== '')));
    }

    function extractDefaultProductPageGuide(string $slug): array {
        $defaults = [
            'page_slug'     => $slug,
            'desc_heading'  => 'Deskripsi Game',
            'desc_text'     => '',
            'btn_label'     => 'Lihat Cara Pembelian',
            'modal_header'  => 'NOTA PENTING',
            'guide_title'   => 'Syarat & Panduan Pembelian',
            'guide_steps'   => '',
            'guide_note'    => '',
            'is_customized' => 0,
        ];

        $filePath = __DIR__ . '/' . $slug . '.php';
        if (!is_file($filePath)) {
            return $defaults;
        }
        $src = @file_get_contents($filePath);
        if ($src === false || $src === '') {
            return $defaults;
        }

        if (preg_match('/<h2[^>]*class="[^"]*\bgame-desc-heading\b[^"]*"[^>]*>(.*?)<\/h2>/is', $src, $mHead)) {
            $val = cleanExtractedGuideHtmlText($mHead[1]);
            if ($val !== '') $defaults['desc_heading'] = $val;
        }
        if (preg_match('/<p[^>]*class="[^"]*\bgame-desc-text\b[^"]*"[^>]*>(.*?)<\/p>/is', $src, $mDesc)) {
            $defaults['desc_text'] = cleanExtractedGuideHtmlText($mDesc[1]);
        }
        if (preg_match('/<button[^>]*class="[^"]*\bbtn-cara-beli\b[^"]*"[^>]*>(.*?)<\/button>/is', $src, $mBtn)) {
            $val = cleanExtractedGuideHtmlText($mBtn[1]);
            if ($val !== '') $defaults['btn_label'] = $val;
        }
        if (preg_match('/<div[^>]*\bid="popupModal"[^>]*>(.*?)<div\s+class="modal-footer">/is', $src, $mModal)) {
            $modalChunk = $mModal[1];
            if (preg_match('/<div[^>]*class="header-title"[^>]*>(.*?)<\/div>/is', $modalChunk, $mHdr)) {
                $val = cleanExtractedGuideHtmlText($mHdr[1]);
                if ($val !== '') $defaults['modal_header'] = $val;
            }
            if (preg_match('/<div[^>]*class="sub-title"[^>]*>(.*?)<\/div>/is', $modalChunk, $mSub)) {
                $val = cleanExtractedGuideHtmlText($mSub[1]);
                if ($val !== '') $defaults['guide_title'] = $val;
            }
            if (preg_match_all('/<li\b[^>]*>(.*?)<\/li>/is', $modalChunk, $mLis)) {
                $stepLines = [];
                foreach ($mLis[1] as $liHtml) {
                    $txt = str_replace("\n", ' ', cleanExtractedGuideHtmlText($liHtml));
                    if ($txt !== '') $stepLines[] = $txt;
                }
                $defaults['guide_steps'] = implode("\n", $stepLines);
            }
            $notesFound = [];
            if (preg_match('/<div[^>]*class="warning-text-box"[^>]*>(.*?)<\/div>/is', $modalChunk, $mWarnBox)) {
                $t = cleanExtractedGuideHtmlText($mWarnBox[1]);
                if ($t !== '') $notesFound[] = $t;
            }
            if (preg_match('/<div[^>]*class="warning-text"[^>]*>(.*?)<\/div>/is', $modalChunk, $mWarn)) {
                $t = cleanExtractedGuideHtmlText($mWarn[1]);
                if ($t !== '') $notesFound[] = $t;
            }
            $defaults['guide_note'] = implode("\n", $notesFound);
        }

        return $defaults;
    }

    function getAllProductPageGuidesForAdmin(PDO $pdo): array {
        $pages = getStoreProductGuidePages();
        $savedMap = [];
        try {
            $rows = $pdo->query("SELECT * FROM product_page_guides")->fetchAll();
            foreach ($rows as $r) {
                $savedMap[$r['page_slug']] = $r;
            }
        } catch (Throwable $e) {}

        $result = [];
        foreach ($pages as $slug => $label) {
            $def = extractDefaultProductPageGuide($slug);
            if (isset($savedMap[$slug])) {
                $s = $savedMap[$slug];
                $result[$slug] = [
                    'page_slug'     => $slug,
                    'page_label'    => $label,
                    'desc_heading'  => (string)$s['desc_heading'],
                    'desc_text'     => (string)$s['desc_text'],
                    'btn_label'     => (string)$s['btn_label'],
                    'modal_header'  => (string)$s['modal_header'],
                    'guide_title'   => (string)$s['guide_title'],
                    'guide_steps'   => (string)$s['guide_steps'],
                    'guide_note'    => (string)$s['guide_note'],
                    'is_customized' => 1,
                    'updated_at'    => (string)($s['updated_at'] ?? ''),
                ];
            } else {
                $def['page_label'] = $label;
                $def['updated_at'] = '';
                $result[$slug] = $def;
            }
        }
        return $result;
    }

    function applyStoreProductPageGuideToHtml(string $html, array $guide): string {
        $headingSafe = htmlspecialchars((string)($guide['desc_heading'] ?? 'Deskripsi Game'), ENT_QUOTES, 'UTF-8');
        $descSafe    = nl2br(htmlspecialchars((string)($guide['desc_text'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $btnSafe     = htmlspecialchars((string)($guide['btn_label'] ?? 'Lihat Cara Pembelian'), ENT_QUOTES, 'UTF-8');
        $hdrSafe     = htmlspecialchars((string)($guide['modal_header'] ?? 'NOTA PENTING'), ENT_QUOTES, 'UTF-8');
        $titleSafe   = htmlspecialchars((string)($guide['guide_title'] ?? ''), ENT_QUOTES, 'UTF-8');

        $rawSteps = preg_split('/\r\n|\r|\n/', (string)($guide['guide_steps'] ?? ''));
        $stepsHtml = '';
        $num = 1;
        foreach ($rawSteps as $line) {
            $lineTrim = trim($line);
            if ($lineTrim === '') continue;
            $lineSafe = htmlspecialchars($lineTrim, ENT_QUOTES, 'UTF-8');
            $stepsHtml .= '<li data-num="' . $num . '">' . $lineSafe . '</li>';
            $num++;
        }

        $noteRaw = trim((string)($guide['guide_note'] ?? ''));
        $noteSafe = '';
        if ($noteRaw !== '') {
            $escapedNote = nl2br(htmlspecialchars($noteRaw, ENT_QUOTES, 'UTF-8'));
            // Kekalkan pautan klik WhatsApp jika nombor telefon ditulis dalam nota amaran
            $escapedNote = preg_replace_callback('/\b(60\d{8,11})\b/', function ($m) {
                return '<a href="https://wa.me/' . $m[1] . '" class="phone-link" target="_blank">' . $m[1] . '</a>';
            }, $escapedNote);
            $noteSafe = '<div class="warning-text">' . $escapedNote . '</div>';
        }

        $modalBodyHtml = '';
        if ($titleSafe !== '') {
            $modalBodyHtml .= '<div class="sub-title"><i class="fa-solid fa-circle-exclamation" style="color: var(--primary-cyan);"></i> ' . $titleSafe . '</div><hr class="divider">';
        }
        if ($stepsHtml !== '') {
            $modalBodyHtml .= '<ul class="modal-list">' . $stepsHtml . '</ul>';
        }
        $modalBodyHtml .= $noteSafe;

        $html = preg_replace_callback(
            '/(<h2\b[^>]*\bclass="[^"]*\bgame-desc-heading\b[^"]*"[^>]*>).*?(<\/h2>)/is',
            fn($m) => $m[1] . '<i class="fa-solid fa-gamepad"></i> ' . $headingSafe . $m[2],
            $html,
            1
        ) ?? $html;

        $html = preg_replace_callback(
            '/(<p\b[^>]*\bclass="[^"]*\bgame-desc-text\b[^"]*"[^>]*>).*?(<\/p>)/is',
            fn($m) => $m[1] . $descSafe . $m[2],
            $html,
            1
        ) ?? $html;

        $html = preg_replace_callback(
            '/(<button\b[^>]*\bclass="[^"]*\bbtn-cara-beli\b[^"]*"[^>]*>).*?(<\/button>)/is',
            fn($m) => $m[1] . '<i class="fa-solid fa-circle-info"></i> ' . $btnSafe . $m[2],
            $html,
            1
        ) ?? $html;

        $html = preg_replace_callback(
            '/(<div\b[^>]*\bid="popupModal"[^>]*>.*?<div\s+class="header-title">)(.*?)(<\/div>.*?<div\s+class="modal-body">)(.*?)(<\/div>\s*<div\s+class="modal-footer">)/is',
            fn($m) => $m[1] . '<i class="fa-solid fa-bell"></i> ' . $hdrSafe . $m[3] . $modalBodyHtml . $m[5],
            $html,
            1
        ) ?? $html;

        return $html;
    }
}

// Aktifkan suntikan Server-Side secara automatik bagi halaman produk yang telah dikemas kini oleh Admin
if (PHP_SAPI !== 'cli' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $activeScriptSlug = strtolower(preg_replace('/\.php$/i', '', basename($_SERVER['SCRIPT_FILENAME'] ?? '')));
    $guidePagesMap = getStoreProductGuidePages();
    if (isset($guidePagesMap[$activeScriptSlug])) {
        try {
            $stmtGuide = $pdo->prepare("SELECT * FROM product_page_guides WHERE page_slug = :slug LIMIT 1");
            $stmtGuide->execute([':slug' => $activeScriptSlug]);
            $customGuideRow = $stmtGuide->fetch();
            if ($customGuideRow) {
                ob_start(function (string $buffer) use ($customGuideRow): string {
                    return applyStoreProductPageGuideToHtml($buffer, $customGuideRow);
                });
            }
        } catch (Throwable $e) {
            // Abaikan jika jadual belum tersedia
        }
    }
}
