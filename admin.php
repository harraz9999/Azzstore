<?php
// admin.php - Papan Pemuka Admin & Staf Azzstore (Kawalan Akses Berasaskan Peranan)
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/smtp-mailer.php';

// 1. KAWALAN AKSES: Pastikan pengguna telah log masuk dan mempunyai role === 'admin' atau 'staff'
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];
$stmtAdmin = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmtAdmin->execute([':id' => $currentUserId]);
$adminUser = $stmtAdmin->fetch();

$currentUserRole = strtolower(trim($adminUser['role'] ?? 'member'));
if (!$adminUser || !in_array($currentUserRole, ['admin', 'staff'], true)) {
    header('Location: index.php');
    exit;
}

$_SESSION['user_role'] = $currentUserRole;
$isAdmin = ($currentUserRole === 'admin');
$isStaff = ($currentUserRole === 'staff');

$adminName   = $adminUser['full_name'] ?: ($isAdmin ? 'Super Admin' : 'Staff Kedai');
$adminEmail  = $adminUser['email'] ?: ($isAdmin ? 'Bahagian Admin' : 'Pembantu Kedai');
$defaultAvatar = 'https://api.dicebear.com/7.x/avataaars/svg?seed=Harraz';
$adminAvatar = (!empty($adminUser['avatar']) && file_exists(__DIR__ . '/' . $adminUser['avatar']))
    ? $adminUser['avatar']
    : $defaultAvatar;

// Definisi kebenaran (permissions) lalai bagi Staff vs Admin
$defaultStaffPerms = [
    'manage_orders'   => true,  // Urus pesanan & kemas kini status
    'view_invoices'   => true,  // Lihat & cetak invois, resit & saluran bayaran
    'manage_products' => true,  // Urus harga produk, flash sale & katalog produk
    'view_cost'       => false, // Lihat Kos Modal Produk & Keuntungan Bersih (Admin sahaja secara lalai)
    'delete_records'  => false  // Padam rekod pesanan / produk (Admin sahaja secara lalai)
];

function resolveUserPermissions(string $role, ?string $rawJson, array $defaultStaff): array {
    if ($role === 'admin') {
        return [
            'manage_orders'   => true,
            'view_invoices'   => true,
            'manage_products' => true,
            'view_cost'       => true,
            'delete_records'  => true,
            'manage_users'    => true,
            'manage_settings' => true
        ];
    }
    $perms = $defaultStaff;
    if (!empty($rawJson)) {
        $decoded = json_decode($rawJson, true);
        if (is_array($decoded)) {
            foreach ($defaultStaff as $k => $v) {
                if (array_key_exists($k, $decoded)) {
                    $perms[$k] = (bool)$decoded[$k];
                }
            }
        }
    }
    // Sekatan mutlak: Hanya Admin boleh menguruskan pengguna/staf & tetapan sistem/sasaran
    $perms['manage_users']    = false;
    $perms['manage_settings'] = false;
    return $perms;
}

$userPerms = resolveUserPermissions($currentUserRole, $adminUser['staff_permissions'] ?? null, $defaultStaffPerms);

function hasAccess(string $permKey): bool {
    global $isAdmin, $userPerms;
    if ($isAdmin) return true;
    return !empty($userPerms[$permKey]);
}

// Fungsi pembantu untuk membina senarai Notifikasi Admin/Staf (Pesanan Masuk & Pengguna Daftar Akaun)
function buildAdminNotificationsPayload(PDO $pdo, bool $includeOrders = true, bool $includeUsers = true): array {
    $maxOrderId = 0;
    $maxUserId  = 0;
    $items      = [];

    if ($includeOrders) {
        $recentOrders = $pdo->query("SELECT id, order_id, customer_name, customer_phone, service_name, price, status, created_at FROM orders ORDER BY id DESC LIMIT 15")->fetchAll();
        foreach ($recentOrders as $o) {
            $oid = (int)$o['id'];
            if ($oid > $maxOrderId) $maxOrderId = $oid;
            $st = strtolower(trim($o['status'] ?? 'pending'));
            if ($st === 'completed') $st = 'success';
            if ($st === 'cancelled') $st = 'cancel';

            $cust = trim($o['customer_name'] ?: ($o['customer_phone'] ?: 'Pelanggan'));
            $priceFmt = 'RM ' . number_format((float)($o['price'] ?? 0), 2);
            $items[] = [
                'uid'        => 'order_' . $oid,
                'type'       => 'order',
                'id'         => $oid,
                'ref'        => (string)$o['order_id'],
                'title_bm'   => 'Pesanan Masuk: ' . $o['order_id'],
                'title_bi'   => 'New Order: ' . $o['order_id'],
                'desc'       => $cust . ' • ' . ($o['service_name'] ?: 'Servis') . ' (' . $priceFmt . ')',
                'status'     => $st,
                'created_at' => (string)$o['created_at'],
                'timestamp'  => strtotime((string)$o['created_at']) ?: 0
            ];
        }
    }

    if ($includeUsers) {
        $recentUsers = $pdo->query("SELECT id, full_name, email, phone, role, created_at FROM users ORDER BY id DESC LIMIT 15")->fetchAll();
        foreach ($recentUsers as $u) {
            $uid = (int)$u['id'];
            if ($uid > $maxUserId) $maxUserId = $uid;
            $name = trim($u['full_name'] ?: 'Pengguna Baharu');
            $contact = trim($u['email'] ?: '') . (!empty($u['phone']) ? ' • ' . trim($u['phone']) : '');
            $items[] = [
                'uid'        => 'user_' . $uid,
                'type'       => 'user',
                'id'         => $uid,
                'ref'        => '#' . $uid,
                'title_bm'   => 'Daftar Akaun: ' . $name,
                'title_bi'   => 'New Account: ' . $name,
                'desc'       => $contact ?: 'Ahli berdaftar baharu',
                'role'       => (string)($u['role'] ?? 'member'),
                'created_at' => (string)$u['created_at'],
                'timestamp'  => strtotime((string)$u['created_at']) ?: 0
            ];
        }
    }

    usort($items, function ($a, $b) {
        if ($b['timestamp'] === $a['timestamp']) {
            return $b['id'] <=> $a['id'];
        }
        return $b['timestamp'] <=> $a['timestamp'];
    });

    return [
        'items'        => array_slice($items, 0, 20),
        'max_order_id' => $maxOrderId,
        'max_user_id'  => $maxUserId
    ];
}

// Fungsi pembantu untuk membaca Activity Logs berserta statistik ringkas keselamatan
function buildAdminActivityLogsPayload(PDO $pdo, string $category = '', string $search = ''): array {
    $logs = [];
    $stats = [
        'total'         => 0,
        'today_logins'  => 0,
        'failed_logins' => 0,
        'changes_today' => 0,
    ];

    try {
        $statsRow = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN event_type = 'login_success' AND DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) AS today_logins,
                SUM(CASE WHEN event_type = 'login_failed' THEN 1 ELSE 0 END) AS failed_logins,
                SUM(CASE WHEN category IN ('orders', 'products', 'users', 'settings') AND DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) AS changes_today
            FROM activity_logs
        ")->fetch(PDO::FETCH_ASSOC);

        if ($statsRow) {
            $stats = [
                'total'         => (int)($statsRow['total'] ?? 0),
                'today_logins'  => (int)($statsRow['today_logins'] ?? 0),
                'failed_logins' => (int)($statsRow['failed_logins'] ?? 0),
                'changes_today' => (int)($statsRow['changes_today'] ?? 0),
            ];
        }

        $where = [];
        $params = [];
        $catClean = trim($category);
        if ($catClean !== '' && in_array($catClean, ['auth', 'security', 'orders', 'products', 'users', 'settings'], true)) {
            $where[] = 'category = :cat';
            $params[':cat'] = $catClean;
        }
        $searchClean = trim($search);
        if ($searchClean !== '') {
            $where[] = '(actor_name LIKE :q1 OR actor_email LIKE :q2 OR event_type LIKE :q3 OR description LIKE :q4 OR ip_address LIKE :q5)';
            $like = '%' . $searchClean . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        $sql = 'SELECT id, user_id, actor_name, actor_email, actor_role, event_type, category, description, ip_address, created_at FROM activity_logs';
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC LIMIT 150';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $logs = [];
    }

    return [
        'logs'  => $logs,
        'stats' => $stats,
    ];
}

// 2. PEMPROSESAN TINDAKAN AJAX (POST JSON) UNTUK SYNC DENGAN SEMUA HALAMAN LAIN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    @ini_set('display_errors', '0');
    header('Content-Type: application/json; charset=utf-8');
    $rawInput = file_get_contents('php://input');
    $payload = json_decode($rawInput, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    azzstoreRequireCsrfOrExit($payload);

    $action = trim($payload['action'] ?? '');

    try {
        // 0. Semakan Notifikasi Langsung (Live Polling untuk Pesanan Masuk & Pendaftaran Akaun)
        if ($action === 'get_notifications') {
            $notifToggles = getSiteSettings($pdo, [
                'notif_enable_orders' => '1',
                'notif_enable_users'  => '1',
            ]);
            $notifData = buildAdminNotificationsPayload(
                $pdo,
                hasAccess('manage_orders') && ($notifToggles['notif_enable_orders'] === '1'),
                $isAdmin && ($notifToggles['notif_enable_users'] === '1')
            );
            echo json_encode([
                'status'       => 'success',
                'items'        => $notifData['items'],
                'max_order_id' => $notifData['max_order_id'],
                'max_user_id'  => $notifData['max_user_id']
            ]);
            exit;
        }

        // A. Kemas kini Status / Harga Jualan / Modal API Pesanan (Sync dengan sejarah-transaksi.php, invoice.php, cek-pesanan.php)
        if ($action === 'update_order') {
            if (!hasAccess('manage_orders')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Anda tidak mempunyai kebenaran untuk mengurus pesanan.']);
                exit;
            }
            $id        = (int)($payload['id'] ?? 0);
            $status    = strtolower(trim($payload['status'] ?? 'pending'));
            $costPrice = (hasAccess('view_cost') && isset($payload['cost_price'])) ? (float)$payload['cost_price'] : null;
            $price     = isset($payload['price']) ? (float)$payload['price'] : null;

            $allowedStatuses = ['pending', 'processing', 'success', 'completed', 'refund', 'cancel', 'cancelled'];
            if (!in_array($status, $allowedStatuses, true)) {
                $status = 'pending';
            }

            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'ID pesanan tidak sah.']);
                exit;
            }
            if (($price !== null && ($price < 0 || $price > 100000)) || ($costPrice !== null && ($costPrice < 0 || $costPrice > 100000))) {
                echo json_encode(['status' => 'error', 'message' => 'Nilai harga atau kos tidak sah (mestilah antara RM 0.00 hingga RM 100,000.00).']);
                exit;
            }

            $stmtCheckOrd = $pdo->prepare("
                SELECT o.id, o.order_id, o.status, pt.gateway_status
                FROM orders o
                LEFT JOIN payment_transactions pt ON pt.order_id = o.order_id
                WHERE o.id = :id
                LIMIT 1
            ");
            $stmtCheckOrd->execute([':id' => $id]);
            $existingOrder = $stmtCheckOrd->fetch(PDO::FETCH_ASSOC);
            if (!$existingOrder) {
                echo json_encode(['status' => 'error', 'message' => 'Pesanan tidak dijumpai.']);
                exit;
            }

            $isOrderPaid = azzstoreIsOrderPaymentPaid($existingOrder);
            $requiresPaidStatuses = ['processing', 'success', 'completed', 'refund'];
            if (!$isOrderPaid && in_array($status, $requiresPaidStatuses, true)) {
                $currentNorm = strtolower(trim((string)($existingOrder['status'] ?? 'pending')));
                if ($currentNorm === 'cancelled') {
                    $currentNorm = 'cancel';
                } elseif (!in_array($currentNorm, ['pending', 'cancel'], true)) {
                    $currentNorm = 'pending';
                }
                echo json_encode([
                    'status'         => 'error',
                    'payment_locked' => true,
                    'current_status' => $currentNorm,
                    'message'        => 'Pembayaran pelanggan belum berjaya disahkan! Admin tidak boleh menukar status kepada Sedang Diproses, Berjaya atau Dipulangkan selagi pelanggan belum membuat pembayaran.'
                ]);
                exit;
            }

            if ($costPrice !== null && $price !== null) {
                $stmt = $pdo->prepare("UPDATE orders SET status = :status, cost_price = :cost, price = :price WHERE id = :id");
                $stmt->execute([':status' => $status, ':cost' => $costPrice, ':price' => $price, ':id' => $id]);
            } elseif ($costPrice !== null) {
                $stmt = $pdo->prepare("UPDATE orders SET status = :status, cost_price = :cost WHERE id = :id");
                $stmt->execute([':status' => $status, ':cost' => $costPrice, ':id' => $id]);
            } elseif ($price !== null) {
                $stmt = $pdo->prepare("UPDATE orders SET status = :status, price = :price WHERE id = :id");
                $stmt->execute([':status' => $status, ':price' => $price, ':id' => $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE orders SET status = :status WHERE id = :id");
                $stmt->execute([':status' => $status, ':id' => $id]);
            }

            logActivityEvent($pdo, 'order_updated', 'orders', "Mengemas kini pesanan ID #{$id} kepada status '{$status}'.");

            $emailNotifNote = '';
            if (in_array($status, ['success', 'completed'], true)) {
                try {
                    require_once __DIR__ . '/receipt-pdf.php';
                    $emailRes = azzstoreSendOrderSuccessNotificationEmail($pdo, $id, 'order_completed');
                    if (!empty($emailRes['sent'])) {
                        $emailNotifNote = ' Emel resit PDF turut dihantar ke ' . $emailRes['email'] . '.';
                    }
                } catch (Throwable $emailErr) {
                    if (function_exists('azzstoreLogServerError')) {
                        azzstoreLogServerError('admin_order_success_email', $emailErr);
                    }
                }
            }

            echo json_encode(['status' => 'success', 'message' => 'Pesanan berjaya dikemas kini & diselaraskan!' . $emailNotifNote]);
            exit;
        }

        // B. Padam Pesanan
        if ($action === 'delete_order') {
            if (!hasAccess('manage_orders') || !hasAccess('delete_records')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin atau Staf yang diberi kebenaran boleh memadam pesanan.']);
                exit;
            }
            $id = (int)($payload['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM orders WHERE id = :id");
            $stmt->execute([':id' => $id]);
            logActivityEvent($pdo, 'order_deleted', 'orders', "Memadam rekod pesanan ID #{$id}.");
            echo json_encode(['status' => 'success', 'message' => 'Rekod pesanan telah dipadamkan.']);
            exit;
        }

        // C. Tambah / Kemas kini Pakej Servis (Sync dengan starlight.php & joki-rank.php)
        if ($action === 'save_package') {
            if (!hasAccess('manage_products')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Anda tidak mempunyai kebenaran mengurus produk.']);
                exit;
            }
            $id = (int)($payload['id'] ?? 0);

            // Muat naik ikon/gambar pilihan sub-kategori jika ada
            $uploadedSubIconPath = '';
            if (isset($_FILES['sub_category_icon_file']) && $_FILES['sub_category_icon_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['sub_category_icon_file'];
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    echo json_encode(['status' => 'error', 'message' => 'Gagal memproses fail ikon option yang dimuat naik.']);
                    exit;
                }
                if ($file['size'] > 5 * 1024 * 1024) {
                    echo json_encode(['status' => 'error', 'message' => 'Saiz ikon terlalu besar (Maksimum 5MB dibenarkan).']);
                    exit;
                }
                $mimeToExt = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                    'image/gif'  => 'gif',
                ];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if (!isset($mimeToExt[$mimeType]) || @getimagesize($file['tmp_name']) === false) {
                    echo json_encode(['status' => 'error', 'message' => 'Format ikon tidak disokong. Sila muat naik JPG, PNG, WEBP atau GIF yang sah.']);
                    exit;
                }
                $uploadDir = __DIR__ . '/uploads/subcat/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $newFileName = 'subcat_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $mimeToExt[$mimeType];
                if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
                    echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan fail ikon ke pelayan.']);
                    exit;
                }
                $uploadedSubIconPath = 'uploads/subcat/' . $newFileName;
            }

            if ($id > 0) {
                $stmtOld = $pdo->prepare("SELECT * FROM service_packages WHERE id = :id LIMIT 1");
                $stmtOld->execute([':id' => $id]);
                $oldRow = $stmtOld->fetch();
                if (!$oldRow) {
                    echo json_encode(['status' => 'error', 'message' => 'Pakej tidak dijumpai.']);
                    exit;
                }

                $pageSlug      = trim($payload['page_slug'] ?? '') !== '' ? trim($payload['page_slug']) : $oldRow['page_slug'];
                $subCategory   = array_key_exists('sub_category', $payload)
                    ? mb_substr(trim((string)($payload['sub_category'] ?? '')), 0, 100)
                    : (string)($oldRow['sub_category'] ?? '');
                $subCategoryDb = ($subCategory !== '') ? $subCategory : null;

                $rawSubIcon = array_key_exists('sub_category_icon', $payload)
                    ? mb_substr(trim((string)($payload['sub_category_icon'] ?? '')), 0, 255)
                    : (string)($oldRow['sub_category_icon'] ?? '');
                $subIconFinal = $uploadedSubIconPath !== '' ? $uploadedSubIconPath : $rawSubIcon;
                if ($subIconFinal !== '' && strpos($subIconFinal, 'fa-') !== 0 && !azzstoreIsSafeUrl($subIconFinal)) {
                    if ($uploadedSubIconPath !== '' && is_file(__DIR__ . '/' . $uploadedSubIconPath)) {
                        @unlink(__DIR__ . '/' . $uploadedSubIconPath);
                    }
                    echo json_encode(['status' => 'error', 'message' => 'URL ikon option tidak sah.']);
                    exit;
                }
                $subIconDb = ($subCategoryDb !== null && $subIconFinal !== '') ? $subIconFinal : null;

                $title         = trim($payload['title'] ?? '') !== '' ? trim($payload['title']) : $oldRow['title'];
                $displayTitle  = trim($payload['display_title'] ?? '') !== '' ? trim($payload['display_title']) : $oldRow['display_title'];
                $price         = ($payload['price'] !== '' && $payload['price'] !== null) ? (float)$payload['price'] : (float)$oldRow['price'];
                $originalPrice = ($payload['original_price'] !== '' && $payload['original_price'] !== null) ? (float)$payload['original_price'] : null;
                $costPrice     = (hasAccess('view_cost') && $payload['cost_price'] !== '' && $payload['cost_price'] !== null)
                    ? (float)$payload['cost_price']
                    : (float)$oldRow['cost_price'];
                $sortOrder     = ($payload['sort_order'] !== '' && $payload['sort_order'] !== null) ? (int)$payload['sort_order'] : (int)$oldRow['sort_order'];

                if ($price <= 0 || $price > 100000 || $costPrice < 0 || $costPrice > 100000 || ($originalPrice !== null && ($originalPrice < 0 || $originalPrice > 100000))) {
                    echo json_encode(['status' => 'error', 'message' => 'Nilai harga pakej tidak sah.']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    UPDATE service_packages 
                    SET page_slug = :slug, sub_category = :subcat, sub_category_icon = :subicon, title = :title, display_title = :dtitle, price = :price, original_price = :orig, cost_price = :cost, sort_order = :sort
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':slug'    => $pageSlug,
                    ':subcat'  => $subCategoryDb,
                    ':subicon' => $subIconDb,
                    ':title'   => $title,
                    ':dtitle'  => $displayTitle,
                    ':price'   => $price,
                    ':orig'    => $originalPrice,
                    ':cost'    => $costPrice,
                    ':sort'    => $sortOrder,
                    ':id'      => $id
                ]);
                logActivityEvent($pdo, 'package_updated', 'products', "Mengemas kini pakej servis '{$title}'.");
                echo json_encode(['status' => 'success', 'message' => 'Pakej servis berjaya dikemas kini!']);
            } else {
                $pageSlug      = trim($payload['page_slug'] ?? 'starlight');
                $subCategory   = mb_substr(trim((string)($payload['sub_category'] ?? '')), 0, 100);
                $subCategoryDb = ($subCategory !== '') ? $subCategory : null;

                $rawSubIcon   = mb_substr(trim((string)($payload['sub_category_icon'] ?? '')), 0, 255);
                $subIconFinal = $uploadedSubIconPath !== '' ? $uploadedSubIconPath : $rawSubIcon;
                if ($subIconFinal !== '' && strpos($subIconFinal, 'fa-') !== 0 && !azzstoreIsSafeUrl($subIconFinal)) {
                    if ($uploadedSubIconPath !== '' && is_file(__DIR__ . '/' . $uploadedSubIconPath)) {
                        @unlink(__DIR__ . '/' . $uploadedSubIconPath);
                    }
                    echo json_encode(['status' => 'error', 'message' => 'URL ikon option tidak sah.']);
                    exit;
                }
                $subIconDb = ($subCategoryDb !== null && $subIconFinal !== '') ? $subIconFinal : null;

                $title         = trim($payload['title'] ?? '');
                $displayTitle  = trim($payload['display_title'] ?? $title);
                $price         = (float)($payload['price'] ?? 0);
                $originalPrice = ($payload['original_price'] !== '' && $payload['original_price'] !== null) ? (float)$payload['original_price'] : null;
                $costPrice     = hasAccess('view_cost') ? (float)($payload['cost_price'] ?? 0) : 0.00;
                $sortOrder     = (int)($payload['sort_order'] ?? 10);

                if ($title === '' || $price <= 0 || $price > 100000 || $costPrice < 0 || $costPrice > 100000) {
                    echo json_encode(['status' => 'error', 'message' => 'Sila lengkapkan nama pakej dan harga jualan yang sah.']);
                    exit;
                }
                if ($displayTitle === '') {
                    $displayTitle = $title;
                }

                $stmt = $pdo->prepare("
                    INSERT INTO service_packages (page_slug, sub_category, sub_category_icon, title, display_title, price, original_price, cost_price, sort_order, is_active)
                    VALUES (:slug, :subcat, :subicon, :title, :dtitle, :price, :orig, :cost, :sort, 1)
                ");
                $stmt->execute([
                    ':slug'    => $pageSlug,
                    ':subcat'  => $subCategoryDb,
                    ':subicon' => $subIconDb,
                    ':title'   => $title,
                    ':dtitle'  => $displayTitle,
                    ':price'   => $price,
                    ':orig'    => $originalPrice,
                    ':cost'    => $costPrice,
                    ':sort'    => $sortOrder
                ]);
                logActivityEvent($pdo, 'package_created', 'products', "Menambah pakej servis baharu '{$title}'.");
                echo json_encode(['status' => 'success', 'message' => 'Pakej servis baharu berjaya ditambah!']);
            }
            exit;
        }

        // D. Padam Pakej Servis
        if ($action === 'delete_package') {
            if (!hasAccess('manage_products') || !hasAccess('delete_records')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Anda tidak dibenarkan memadam pakej servis.']);
                exit;
            }
            $id = (int)($payload['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM service_packages WHERE id = :id");
            $stmt->execute([':id' => $id]);
            logActivityEvent($pdo, 'package_deleted', 'products', "Memadam pakej servis ID #{$id}.");
            echo json_encode(['status' => 'success', 'message' => 'Pakej servis berjaya dipadamkan.']);
            exit;
        }

        // D2. Padam Semua Pakej Servis Mengikut Kategori (page_slug)
        if ($action === 'delete_category_packages') {
            if (!hasAccess('manage_products') || !hasAccess('delete_records')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Anda tidak dibenarkan memadam pakej servis.']);
                exit;
            }
            $pageSlug = trim($payload['page_slug'] ?? '');
            if ($pageSlug === '') {
                echo json_encode(['status' => 'error', 'message' => 'Kategori tidak sah.']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM service_packages WHERE page_slug = :slug");
            $stmt->execute([':slug' => $pageSlug]);
            logActivityEvent($pdo, 'category_packages_deleted', 'products', "Memadam semua pakej servis bagi kategori '{$pageSlug}'.");
            echo json_encode(['status' => 'success', 'message' => 'Semua pakej dalam kategori ini berjaya dipadamkan.']);
            exit;
        }

        // E. Tambah / Kemas kini Produk Flash Sale (Sync dengan index.php)
        if ($action === 'save_flash_sale') {
            if (!hasAccess('manage_products')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Anda tidak mempunyai kebenaran mengurus produk.']);
                exit;
            }
            $id = (int)($payload['id'] ?? 0);

            if ($id > 0) {
                $stmtOld = $pdo->prepare("SELECT * FROM flash_sales WHERE id = :id LIMIT 1");
                $stmtOld->execute([':id' => $id]);
                $oldRow = $stmtOld->fetch();
                if (!$oldRow) {
                    echo json_encode(['status' => 'error', 'message' => 'Produk Flash Sale tidak dijumpai.']);
                    exit;
                }

                $title       = trim($payload['title'] ?? '') !== '' ? trim($payload['title']) : $oldRow['title'];
                $priceNow    = (isset($payload['price_now']) && $payload['price_now'] !== '') ? (float)$payload['price_now'] : (float)$oldRow['price_now'];
                $priceWas    = (isset($payload['price_was']) && $payload['price_was'] !== '') ? (float)$payload['price_was'] : (float)$oldRow['price_was'];
                $stockLeft   = (isset($payload['stock_left']) && $payload['stock_left'] !== '') ? (int)$payload['stock_left'] : (int)$oldRow['stock_left'];
                $progressPct = (isset($payload['progress_pct']) && $payload['progress_pct'] !== '') ? max(5, min(100, (int)$payload['progress_pct'])) : (int)$oldRow['progress_pct'];
                $imageUrl    = trim($payload['image_url'] ?? '') !== '' ? trim($payload['image_url']) : $oldRow['image_url'];
                $targetUrl   = trim($payload['target_url'] ?? '') !== '' ? trim($payload['target_url']) : $oldRow['target_url'];

                if ($priceNow <= 0 || $priceNow > 100000 || $priceWas < 0 || $priceWas > 100000 || $stockLeft < 0) {
                    echo json_encode(['status' => 'error', 'message' => 'Nilai harga atau stok Flash Sale tidak sah.']);
                    exit;
                }
                if (!azzstoreIsSafeUrl($imageUrl) || !azzstoreIsSafeUrl($targetUrl)) {
                    echo json_encode(['status' => 'error', 'message' => 'URL imej atau pautan sasaran tidak sah.']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    UPDATE flash_sales 
                    SET title = :title, price_now = :now, price_was = :was, stock_left = :stock, progress_pct = :pct, image_url = :img, target_url = :url
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':title' => $title,
                    ':now'   => $priceNow,
                    ':was'   => $priceWas,
                    ':stock' => $stockLeft,
                    ':pct'   => $progressPct,
                    ':img'   => $imageUrl,
                    ':url'   => $targetUrl,
                    ':id'    => $id
                ]);
                logActivityEvent($pdo, 'flash_sale_updated', 'products', "Mengemas kini Flash Sale '{$title}'.");
                echo json_encode(['status' => 'success', 'message' => 'Produk Flash Sale berjaya dikemas kini!']);
            } else {
                $title       = trim($payload['title'] ?? '');
                $priceNow    = (float)($payload['price_now'] ?? 0);
                $priceWas    = (float)($payload['price_was'] ?? 0);
                $stockLeft   = (int)($payload['stock_left'] ?? 10);
                $progressPct = max(5, min(100, (int)($payload['progress_pct'] ?? 75)));
                $imageUrl    = trim($payload['image_url'] ?? 'https://arleta.site/interactivelink/4533/IMG_2751.jpeg');
                $targetUrl   = trim($payload['target_url'] ?? '#');

                if ($title === '' || $priceNow <= 0 || $priceNow > 100000 || $priceWas < 0 || $priceWas > 100000 || $stockLeft < 0) {
                    echo json_encode(['status' => 'error', 'message' => 'Sila lengkapkan nama produk Flash Sale, harga promosi dan stok yang sah.']);
                    exit;
                }
                if (!azzstoreIsSafeUrl($imageUrl) || !azzstoreIsSafeUrl($targetUrl)) {
                    echo json_encode(['status' => 'error', 'message' => 'URL imej atau pautan sasaran tidak sah.']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    INSERT INTO flash_sales (title, price_now, price_was, stock_left, progress_pct, image_url, target_url, is_active)
                    VALUES (:title, :now, :was, :stock, :pct, :img, :url, 1)
                ");
                $stmt->execute([
                    ':title' => $title,
                    ':now'   => $priceNow,
                    ':was'   => $priceWas,
                    ':stock' => $stockLeft,
                    ':pct'   => $progressPct,
                    ':img'   => $imageUrl,
                    ':url'   => $targetUrl
                ]);
                logActivityEvent($pdo, 'flash_sale_created', 'products', "Menambah produk Flash Sale '{$title}'.");
                echo json_encode(['status' => 'success', 'message' => 'Produk Flash Sale baharu berjaya ditambah!']);
            }
            exit;
        }

        // F. Padam Produk Flash Sale
        if ($action === 'delete_flash_sale') {
            if (!hasAccess('manage_products') || !hasAccess('delete_records')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Anda tidak dibenarkan memadam produk Flash Sale.']);
                exit;
            }
            $id = (int)($payload['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM flash_sales WHERE id = :id");
            $stmt->execute([':id' => $id]);
            logActivityEvent($pdo, 'flash_sale_deleted', 'products', "Memadam produk Flash Sale ID #{$id}.");
            echo json_encode(['status' => 'success', 'message' => 'Produk Flash Sale berjaya dipadamkan.']);
            exit;
        }

        // G. Tambah / Kemas kini Katalog Produk & Trending (Sync dengan index.php & Carian Live)
        if ($action === 'save_catalog') {
            if (!hasAccess('manage_products')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Anda tidak mempunyai kebenaran mengurus katalog produk.']);
                exit;
            }
            $id = (int)($payload['id'] ?? 0);
            $oldRow = null;

            if ($id > 0) {
                $stmtOld = $pdo->prepare("SELECT * FROM catalog_services WHERE id = :id LIMIT 1");
                $stmtOld->execute([':id' => $id]);
                $oldRow = $stmtOld->fetch();
                if (!$oldRow) {
                    echo json_encode(['status' => 'error', 'message' => 'Produk katalog tidak dijumpai.']);
                    exit;
                }
            } elseif (trim($payload['title'] ?? '') === '') {
                echo json_encode(['status' => 'error', 'message' => 'Nama produk tidak boleh kosong.']);
                exit;
            }

            $uploadedImagePath = '';
            if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['image_file'];
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    echo json_encode(['status' => 'error', 'message' => 'Gagal memproses fail gambar yang dimuat naik.']);
                    exit;
                }
                if ($file['size'] > 5 * 1024 * 1024) {
                    echo json_encode(['status' => 'error', 'message' => 'Saiz gambar terlalu besar (Maksimum 5MB dibenarkan).']);
                    exit;
                }
                $mimeToExt = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                    'image/gif'  => 'gif',
                ];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if (!isset($mimeToExt[$mimeType]) || @getimagesize($file['tmp_name']) === false) {
                    echo json_encode(['status' => 'error', 'message' => 'Format gambar tidak disokong atau fail rosak. Sila muat naik JPG, PNG, WEBP atau GIF yang sah.']);
                    exit;
                }

                $uploadDir = __DIR__ . '/uploads/catalog/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $newFileName = 'catalog_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $mimeToExt[$mimeType];
                if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
                    echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan fail gambar ke pelayan.']);
                    exit;
                }
                $uploadedImagePath = 'uploads/catalog/' . $newFileName;
            }

            $rawImgUrl = trim($payload['image_url'] ?? '');

            if ($id > 0) {
                $title          = trim($payload['title'] ?? '') !== '' ? trim($payload['title']) : $oldRow['title'];
                $subtitle       = trim($payload['subtitle'] ?? '') !== '' ? trim($payload['subtitle']) : $oldRow['subtitle'];
                $category       = trim($payload['category'] ?? '') !== '' ? trim($payload['category']) : $oldRow['category'];
                $imageUrl       = $uploadedImagePath !== '' ? $uploadedImagePath : ($rawImgUrl !== '' ? $rawImgUrl : $oldRow['image_url']);
                $targetUrl      = trim($payload['target_url'] ?? '') !== '' ? trim($payload['target_url']) : $oldRow['target_url'];
                if (!azzstoreIsSafeUrl($imageUrl) || !azzstoreIsSafeUrl($targetUrl)) {
                    if ($uploadedImagePath !== '' && is_file(__DIR__ . '/' . $uploadedImagePath)) {
                        @unlink(__DIR__ . '/' . $uploadedImagePath);
                    }
                    echo json_encode(['status' => 'error', 'message' => 'URL imej atau pautan sasaran tidak sah.']);
                    exit;
                }
                $isTrending     = !empty($payload['is_trending']) ? 1 : 0;
                $trendingRegion = trim($payload['trending_region'] ?? '') !== '' ? trim($payload['trending_region']) : ($oldRow['trending_region'] ?: $subtitle);
                $sortOrder      = ($payload['sort_order'] !== '' && $payload['sort_order'] !== null) ? (int)$payload['sort_order'] : (int)$oldRow['sort_order'];

                $stmt = $pdo->prepare("
                    UPDATE catalog_services 
                    SET title = :title, subtitle = :sub, category = :cat, image_url = :img, target_url = :url, is_trending = :trend, trending_region = :region, sort_order = :sort
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':title'  => $title,
                    ':sub'    => $subtitle,
                    ':cat'    => $category,
                    ':img'    => $imageUrl,
                    ':url'    => $targetUrl,
                    ':trend'  => $isTrending,
                    ':region' => $trendingRegion,
                    ':sort'   => $sortOrder,
                    ':id'     => $id
                ]);
                $oldImg = (string)($oldRow['image_url'] ?? '');
                if (
                    $oldImg !== ''
                    && $oldImg !== $imageUrl
                    && str_starts_with($oldImg, 'uploads/catalog/')
                    && !str_contains($oldImg, '..')
                    && is_file(__DIR__ . '/' . $oldImg)
                ) {
                    $chkRef = $pdo->prepare("SELECT COUNT(*) FROM catalog_services WHERE image_url = ?");
                    $chkRef->execute([$oldImg]);
                    if ((int)$chkRef->fetchColumn() === 0) {
                        @unlink(__DIR__ . '/' . $oldImg);
                    }
                }
                logActivityEvent($pdo, 'catalog_updated', 'products', "Mengemas kini produk katalog '{$title}'.");
                echo json_encode(['status' => 'success', 'message' => 'Produk katalog berjaya dikemas kini!']);
            } else {
                $title          = trim($payload['title'] ?? '');
                $subtitle       = trim($payload['subtitle'] ?? '') !== '' ? trim($payload['subtitle']) : 'Mobile Legends';
                $category       = trim($payload['category'] ?? '') !== '' ? trim($payload['category']) : 'mlbb';
                $imageUrl       = $uploadedImagePath !== '' ? $uploadedImagePath : ($rawImgUrl !== '' ? $rawImgUrl : 'https://arleta.site/interactivelink/4533/IMG_2751.jpeg');
                $targetUrl      = trim($payload['target_url'] ?? '') !== '' ? trim($payload['target_url']) : '#';
                if (!azzstoreIsSafeUrl($imageUrl) || !azzstoreIsSafeUrl($targetUrl)) {
                    if ($uploadedImagePath !== '' && is_file(__DIR__ . '/' . $uploadedImagePath)) {
                        @unlink(__DIR__ . '/' . $uploadedImagePath);
                    }
                    echo json_encode(['status' => 'error', 'message' => 'URL imej atau pautan sasaran tidak sah.']);
                    exit;
                }
                $isTrending     = !empty($payload['is_trending']) ? 1 : 0;
                $trendingRegion = trim($payload['trending_region'] ?? '') !== '' ? trim($payload['trending_region']) : $subtitle;
                $sortOrder      = ($payload['sort_order'] !== '' && $payload['sort_order'] !== null) ? (int)$payload['sort_order'] : 20;

                $stmt = $pdo->prepare("
                    INSERT INTO catalog_services (title, subtitle, category, image_url, target_url, is_trending, trending_region, sort_order)
                    VALUES (:title, :sub, :cat, :img, :url, :trend, :region, :sort)
                ");
                $stmt->execute([
                    ':title'  => $title,
                    ':sub'    => $subtitle,
                    ':cat'    => $category,
                    ':img'    => $imageUrl,
                    ':url'    => $targetUrl,
                    ':trend'  => $isTrending,
                    ':region' => $trendingRegion,
                    ':sort'   => $sortOrder
                ]);
                logActivityEvent($pdo, 'catalog_created', 'products', "Menambah produk katalog baharu '{$title}'.");
                echo json_encode(['status' => 'success', 'message' => 'Produk katalog baharu berjaya ditambah!']);
            }
            exit;
        }

        // H. Padam Produk Katalog
        if ($action === 'delete_catalog') {
            if (!hasAccess('manage_products') || !hasAccess('delete_records')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Anda tidak dibenarkan memadam produk katalog.']);
                exit;
            }
            $id = (int)($payload['id'] ?? 0);
            $stmtOldCat = $pdo->prepare("SELECT image_url FROM catalog_services WHERE id = :id LIMIT 1");
            $stmtOldCat->execute([':id' => $id]);
            $oldCatImg = (string)$stmtOldCat->fetchColumn();

            $stmt = $pdo->prepare("DELETE FROM catalog_services WHERE id = :id");
            $stmt->execute([':id' => $id]);

            if (
                $oldCatImg !== ''
                && str_starts_with($oldCatImg, 'uploads/catalog/')
                && !str_contains($oldCatImg, '..')
                && is_file(__DIR__ . '/' . $oldCatImg)
            ) {
                $chkRef = $pdo->prepare("SELECT COUNT(*) FROM catalog_services WHERE image_url = ?");
                $chkRef->execute([$oldCatImg]);
                if ((int)$chkRef->fetchColumn() === 0) {
                    @unlink(__DIR__ . '/' . $oldCatImg);
                }
            }

            logActivityEvent($pdo, 'catalog_deleted', 'products', "Memadam produk katalog ID #{$id}.");
            echo json_encode(['status' => 'success', 'message' => 'Produk katalog berjaya dipadamkan.']);
            exit;
        }

        // I. Tukar Peranan Pengguna (Admin / Staff / Member) - Admin Sahaja
        if ($action === 'update_user_role') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin dibenarkan mengubah peranan pengguna.']);
                exit;
            }
            $id   = (int)($payload['id'] ?? 0);
            $role = strtolower(trim($payload['role'] ?? 'member'));
            if (!in_array($role, ['member', 'staff', 'admin'], true)) {
                $role = 'member';
            }

            if ($id === $currentUserId && $role !== 'admin') {
                echo json_encode(['status' => 'error', 'message' => 'Anda tidak boleh menurunkan status Admin akaun anda sendiri.']);
                exit;
            }

            if ($role === 'staff') {
                $stmtChk = $pdo->prepare("SELECT staff_permissions FROM users WHERE id = :id LIMIT 1");
                $stmtChk->execute([':id' => $id]);
                $existingPerms = $stmtChk->fetchColumn();
                $permJson = (!empty($existingPerms) && is_array(json_decode($existingPerms, true)))
                    ? $existingPerms
                    : json_encode($defaultStaffPerms);

                $stmt = $pdo->prepare("UPDATE users SET role = :role, staff_permissions = :perms WHERE id = :id");
                $stmt->execute([':role' => $role, ':perms' => $permJson, ':id' => $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE id = :id");
                $stmt->execute([':role' => $role, ':id' => $id]);
            }

            logActivityEvent($pdo, 'user_role_updated', 'users', "Menukar peranan pengguna ID #{$id} kepada '{$role}'.");
            echo json_encode(['status' => 'success', 'message' => 'Peranan pengguna berjaya dikemas kini!']);
            exit;
        }

        // I2. Kemas kini Kebenaran Akses Khusus Staff (Staff Permissions) - Admin Sahaja
        if ($action === 'save_staff_permissions') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin dibenarkan mengurus kawalan akses Staf.']);
                exit;
            }
            $id = (int)($payload['id'] ?? 0);
            $rawPerms = $payload['permissions'] ?? [];
            if ($id <= 0 || !is_array($rawPerms)) {
                echo json_encode(['status' => 'error', 'message' => 'Data kebenaran akses tidak sah.']);
                exit;
            }
            if ($id === $currentUserId) {
                echo json_encode(['status' => 'error', 'message' => 'Akaun Admin anda sendiri sentiasa mempunyai akses penuh.']);
                exit;
            }

            $cleanPerms = [];
            foreach ($defaultStaffPerms as $permKey => $defaultVal) {
                $cleanPerms[$permKey] = !empty($rawPerms[$permKey]);
            }
            $permJson = json_encode($cleanPerms);

            $stmt = $pdo->prepare("UPDATE users SET staff_permissions = :perms WHERE id = :id");
            $stmt->execute([':perms' => $permJson, ':id' => $id]);
            logActivityEvent($pdo, 'staff_permissions_updated', 'security', "Mengemas kini kebenaran akses staf ID #{$id}.");
            echo json_encode(['status' => 'success', 'message' => 'Kawalan akses Staf berjaya disimpan!', 'permissions' => $cleanPerms]);
            exit;
        }

        // I3. Tambah Akaun Staf / Admin Baharu Secara Terus - Admin Sahaja
        if ($action === 'create_staff_user') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin dibenarkan mendaftar Staf baharu.']);
                exit;
            }
            $fullName = trim($payload['full_name'] ?? '');
            $email    = trim($payload['email'] ?? '');
            $phone    = trim($payload['phone'] ?? '');
            $password = (string)($payload['password'] ?? '');
            $role     = ($payload['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';
            $rawPerms = $payload['permissions'] ?? $defaultStaffPerms;

            if ($fullName === '' || $email === '' || $phone === '' || $password === '') {
                echo json_encode(['status' => 'error', 'message' => 'Sila lengkapkan nama, emel, nombor WhatsApp dan kata laluan.']);
                exit;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['status' => 'error', 'message' => 'Format alamat emel tidak sah.']);
                exit;
            }
            $hasLetter = preg_match('/[a-zA-Z]/', $password);
            $hasNumber = preg_match('/[0-9]/', $password);
            if (strlen($password) < 8 || !$hasLetter || !$hasNumber) {
                echo json_encode(['status' => 'error', 'message' => 'Kata laluan staf mestilah sekurang-kurangnya 8 aksara dengan gabungan huruf dan nombor.']);
                exit;
            }

            $stmtDup = $pdo->prepare("SELECT email, phone FROM users WHERE email = :email OR phone = :phone LIMIT 1");
            $stmtDup->execute([':email' => $email, ':phone' => $phone]);
            $dupRow = $stmtDup->fetch();
            if ($dupRow) {
                $dupMsg = strcasecmp((string)($dupRow['email'] ?? ''), $email) === 0
                    ? 'Alamat emel ini sudah didaftarkan. Anda boleh menukar peranan akaun sedia ada dalam senarai.'
                    : 'Nombor WhatsApp ini sudah didaftarkan oleh akaun lain.';
                echo json_encode(['status' => 'error', 'message' => $dupMsg]);
                exit;
            }

            $cleanPerms = [];
            foreach ($defaultStaffPerms as $permKey => $defaultVal) {
                $cleanPerms[$permKey] = is_array($rawPerms) ? !empty($rawPerms[$permKey]) : $defaultVal;
            }
            $permJson = $role === 'staff' ? json_encode($cleanPerms) : null;
            $hashed   = password_hash($password, PASSWORD_BCRYPT);

            $stmtIns = $pdo->prepare("
                INSERT INTO users (full_name, email, phone, password, role, staff_permissions, avatar)
                VALUES (:name, :email, :phone, :pass, :role, :perms, NULL)
            ");
            $stmtIns->execute([
                ':name'  => $fullName,
                ':email' => $email,
                ':phone' => $phone,
                ':pass'  => $hashed,
                ':role'  => $role,
                ':perms' => $permJson
            ]);

            logActivityEvent($pdo, 'staff_user_created', 'users', "Mendaftarkan akaun {$role} baharu ({$email}).");
            echo json_encode(['status' => 'success', 'message' => 'Akaun ' . ($role === 'admin' ? 'Admin' : 'Staff') . ' baharu berjaya didaftarkan!']);
            exit;
        }

        // I4. Simpan & Uji Tetapan Gmail SMTP - Admin Sahaja
        if ($action === 'save_smtp_settings' || $action === 'test_smtp_settings') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak!']);
                exit;
            }
            $smtpUser    = trim((string)($payload['smtp_user'] ?? ''));
            $smtpPass    = str_replace(' ', '', trim((string)($payload['smtp_app_password'] ?? '')));
            $smtpFrom    = trim((string)($payload['smtp_from_name'] ?? 'Azzstore Security')) ?: 'Azzstore Security';

            if ($smtpUser === '' || !filter_var($smtpUser, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['status' => 'error', 'message' => 'Sila masukkan alamat Gmail penghantar yang sah.']);
                exit;
            }

            $existingSmtp = getGmailSmtpConfig($pdo);
            if ($smtpPass === '') {
                $smtpPass = $existingSmtp['app_password'];
            }
            if ($smtpPass === '') {
                echo json_encode(['status' => 'error', 'message' => 'Sila masukkan Google App Password 16-aksara untuk akaun Gmail penghantar.']);
                exit;
            }

            upsertSiteSettings($pdo, [
                'smtp_gmail_user'         => $smtpUser,
                'smtp_gmail_app_password' => azzstoreEncryptSecret($smtpPass),
                'smtp_from_name'          => $smtpFrom,
            ]);

            if ($action === 'test_smtp_settings') {
                $targetEmail = trim((string)($adminUser['email'] ?? $smtpUser));
                $testRes = sendGmailSmtpEmail(
                    ['user' => $smtpUser, 'app_password' => $smtpPass, 'from_name' => $smtpFrom],
                    $targetEmail,
                    $adminName,
                    '[AZZSTORE] Ujian Tetapan Gmail SMTP Berjaya',
                    '<p>Tetapan Gmail SMTP Azzstore anda berfungsi dengan baik untuk penghantaran kod OTP.</p>',
                    'Tetapan Gmail SMTP Azzstore anda berfungsi dengan baik untuk penghantaran kod OTP.'
                );
                if (empty($testRes['success'])) {
                    echo json_encode(['status' => 'error', 'message' => $testRes['error'] ?: 'Ujian penghantaran emel gagal.']);
                    exit;
                }
                logActivityEvent($pdo, 'smtp_tested', 'settings', "Menghantar emel ujian SMTP berjaya ke {$targetEmail}.");
                echo json_encode(['status' => 'success', 'message' => "Emel ujian berjaya dihantar ke {$targetEmail}!"]);
                exit;
            }

            logActivityEvent($pdo, 'smtp_saved', 'security', "Mengemas kini konfigurasi Gmail SMTP ({$smtpUser}).");
            echo json_encode(['status' => 'success', 'message' => 'Tetapan Gmail SMTP berjaya disimpan!']);
            exit;
        }

        // I2. Simpan Tetapan Pengumuman (Announcements Settings) - Admin Sahaja
        if ($action === 'save_announcement_settings') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin dibenarkan mengubah tetapan pengumuman.']);
                exit;
            }
            $enabled = !empty($payload['announcement_enabled']) ? '1' : '0';
            $badge   = mb_substr(trim((string)($payload['announcement_badge'] ?? '')), 0, 32);
            $text    = mb_substr(trim((string)($payload['announcement_text'] ?? '')), 0, 300);
            $linkTxt = mb_substr(trim((string)($payload['announcement_link_text'] ?? '')), 0, 60);
            $linkUrl = mb_substr(trim((string)($payload['announcement_link_url'] ?? '')), 0, 255);
            $theme   = trim((string)($payload['announcement_theme'] ?? 'sky'));
            if (!in_array($theme, ['sky', 'emerald', 'amber', 'red'], true)) {
                $theme = 'sky';
            }
            if ($enabled === '1' && $text === '') {
                echo json_encode(['status' => 'error', 'message' => 'Sila isi teks pengumuman sebelum mengaktifkan sepanduk.']);
                exit;
            }
            if ($linkUrl !== '' && !preg_match('/^(https?:\/\/|\/|#|[a-zA-Z0-9_\-\.]+\.php)/i', $linkUrl)) {
                echo json_encode(['status' => 'error', 'message' => 'Pautan butang tidak sah. Gunakan URL https:// atau laluan seperti starlight.php.']);
                exit;
            }

            upsertSiteSettings($pdo, [
                'announcement_enabled'   => $enabled,
                'announcement_badge'     => $badge,
                'announcement_text'      => $text,
                'announcement_link_text' => $linkTxt,
                'announcement_link_url'  => $linkUrl,
                'announcement_theme'     => $theme,
            ]);
            logActivityEvent($pdo, 'announcement_saved', 'settings', 'Mengemas kini tetapan sepanduk pengumuman (' . ($enabled === '1' ? 'Aktif' : 'Dimatikan') . ').');
            echo json_encode(['status' => 'success', 'message' => 'Tetapan Pengumuman berjaya disimpan!']);
            exit;
        }

        // I3. Simpan Tetapan Sistem Notifikasi (Notification System Settings) - Admin Sahaja
        if ($action === 'save_notification_settings') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin dibenarkan mengubah tetapan sistem notifikasi.']);
                exit;
            }
            upsertSiteSettings($pdo, [
                'notif_enable_orders'    => !empty($payload['notif_enable_orders']) ? '1' : '0',
                'notif_enable_users'     => !empty($payload['notif_enable_users']) ? '1' : '0',
                'notif_enable_otp_email' => !empty($payload['notif_enable_otp_email']) ? '1' : '0',
                'notif_enable_web_toast' => !empty($payload['notif_enable_web_toast']) ? '1' : '0',
            ]);
            logActivityEvent($pdo, 'notification_settings_saved', 'settings', 'Mengemas kini kawalan suis sistem notifikasi.');
            echo json_encode(['status' => 'success', 'message' => 'Tetapan Sistem Notifikasi berjaya disimpan!']);
            exit;
        }

        // I8. Simpan Tetapan Mod Penyelenggaraan (Maintenance Mode Toggle) - Admin Sahaja
        if ($action === 'save_maintenance_settings') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin dibenarkan mengubah Mod Penyelenggaraan.']);
                exit;
            }
            $enabled = !empty($payload['maintenance_enabled']) ? '1' : '0';
            $title   = mb_substr(trim((string)($payload['maintenance_title'] ?? '')), 0, 120) ?: 'Laman Sedang Diselenggara';
            $message = mb_substr(trim((string)($payload['maintenance_message'] ?? '')), 0, 500) ?: 'Kami sedang melakukan penambahbaikan sistem untuk pengalaman yang lebih pantas. Sila cuba sebentar lagi.';
            $eta     = mb_substr(trim((string)($payload['maintenance_eta'] ?? '')), 0, 120);

            upsertSiteSettings($pdo, [
                'maintenance_enabled' => $enabled,
                'maintenance_title'   => $title,
                'maintenance_message' => $message,
                'maintenance_eta'     => $eta,
            ]);
            logActivityEvent(
                $pdo,
                'maintenance_updated',
                'security',
                $enabled === '1' ? 'Mengaktifkan Mod Penyelenggaraan laman web.' : 'Menyahaktifkan Mod Penyelenggaraan (laman beroperasi semula).'
            );
            echo json_encode([
                'status'              => 'success',
                'message'             => $enabled === '1' ? 'Mod Penyelenggaraan berjaya DIAKTIFKAN!' : 'Mod Penyelenggaraan DIMATIKAN. Laman kedai kini aktif!',
                'maintenance_enabled' => $enabled,
            ]);
            exit;
        }

        // I9. Muat / Tapis Rekod Activity Logs - Admin Sahaja
        if ($action === 'get_activity_logs') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak!']);
                exit;
            }
            $catFilter = trim((string)($payload['category'] ?? ''));
            $searchQ   = trim((string)($payload['search'] ?? ''));
            $logsData  = buildAdminActivityLogsPayload($pdo, $catFilter, $searchQ);
            echo json_encode([
                'status' => 'success',
                'logs'   => $logsData['logs'],
                'stats'  => $logsData['stats'],
            ]);
            exit;
        }

        // I10. Padam Log Aktiviti (Lama >30 Hari atau Kosongkan Semua) - Admin Sahaja
        if ($action === 'clear_activity_logs') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak!']);
                exit;
            }
            $mode = trim((string)($payload['mode'] ?? 'old'));
            if ($mode === 'all') {
                $pdo->exec("DELETE FROM activity_logs");
                logActivityEvent($pdo, 'activity_logs_cleared', 'security', 'Mengosongkan semua rekod Activity Logs.');
                $msg = 'Semua rekod log aktiviti telah dikosongkan.';
            } else {
                $stmtOld = $pdo->prepare("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
                $stmtOld->execute();
                logActivityEvent($pdo, 'activity_logs_pruned', 'security', 'Memadam rekod Activity Logs melebihi 30 hari.');
                $msg = 'Rekod log yang melebihi 30 hari berjaya dibersihkan.';
            }
            $logsData = buildAdminActivityLogsPayload($pdo, '', '');
            echo json_encode([
                'status'  => 'success',
                'message' => $msg,
                'logs'    => $logsData['logs'],
                'stats'   => $logsData['stats'],
            ]);
            exit;
        }

        // J. Padam Pengguna - Admin Sahaja
        if ($action === 'delete_user') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin dibenarkan memadam akaun pengguna.']);
                exit;
            }
            $id = (int)($payload['id'] ?? 0);
            if ($id === $currentUserId) {
                echo json_encode(['status' => 'error', 'message' => 'Anda tidak boleh memadam akaun anda sendiri.']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute([':id' => $id]);
            logActivityEvent($pdo, 'user_deleted', 'users', "Memadam akaun pengguna ID #{$id}.");
            echo json_encode(['status' => 'success', 'message' => 'Akaun pengguna berjaya dipadamkan.']);
            exit;
        }

        // K. Kemas kini Sasaran Bulanan (Monthly Target) - Admin Sahaja
        if ($action === 'save_monthly_target') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin dibenarkan mengubah sasaran bulanan.']);
                exit;
            }
            $newTarget = isset($payload['monthly_target']) ? (float)$payload['monthly_target'] : 0.00;
            if ($newTarget < 1000 || $newTarget > 100000000) {
                echo json_encode(['status' => 'error', 'message' => 'Sasaran bulanan mestilah antara RM 1,000 hingga RM 100,000,000.']);
                exit;
            }
            upsertSiteSettings($pdo, ['monthly_target' => (string)$newTarget]);
            logActivityEvent($pdo, 'monthly_target_updated', 'settings', 'Menetapkan sasaran jualan bulanan kepada RM ' . number_format($newTarget, 2) . '.');
            echo json_encode(['status' => 'success', 'message' => 'Sasaran bulanan berjaya dikemas kini!', 'monthly_target' => $newTarget]);
            exit;
        }

        // L. Padam Komen / Ulasan Pelanggan (Individu & Pukal)
        if ($action === 'delete_review') {
            if (!$isAdmin && !hasAccess('delete_records')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin dibenarkan memadam komen pelanggan.']);
                exit;
            }
            $id = (int)($payload['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'ID komen tidak sah.']);
                exit;
            }
            $stmtRev = $pdo->prepare("SELECT customer_name, page_slug FROM product_reviews WHERE id = :id LIMIT 1");
            $stmtRev->execute([':id' => $id]);
            $revInfo = $stmtRev->fetch();

            $stmtDel = $pdo->prepare("DELETE FROM product_reviews WHERE id = :id");
            $stmtDel->execute([':id' => $id]);

            $descName = $revInfo ? "oleh '{$revInfo['customer_name']}' ({$revInfo['page_slug']})" : "ID #{$id}";
            logActivityEvent($pdo, 'review_deleted', 'products', "Memadam komen/ulasan pelanggan {$descName}.");
            echo json_encode(['status' => 'success', 'message' => 'Komen pelanggan berjaya dipadamkan!']);
            exit;
        }

        if ($action === 'delete_all_reviews') {
            if (!$isAdmin) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin dibenarkan mengosongkan semua komen.']);
                exit;
            }
            $pdo->exec("DELETE FROM product_reviews");
            logActivityEvent($pdo, 'reviews_cleared', 'products', 'Mengosongkan semua komen/ulasan pelanggan di laman web.');
            echo json_encode(['status' => 'success', 'message' => 'Semua komen pelanggan berjaya dipadamkan!']);
            exit;
        }

        // M. Simpan / Reset Deskripsi Game & Popup Lihat Cara Pembelian (Semua 15 Halaman Produk)
        if ($action === 'save_page_guide') {
            if (!hasAccess('manage_products')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Anda tidak mempunyai kebenaran mengurus produk.']);
                exit;
            }
            $validPages = getStoreProductGuidePages();
            $slug = strtolower(trim((string)($payload['page_slug'] ?? '')));
            if (!isset($validPages[$slug])) {
                echo json_encode(['status' => 'error', 'message' => 'Halaman produk tidak sah.']);
                exit;
            }

            $descHeading = mb_substr(trim((string)($payload['desc_heading'] ?? 'Deskripsi Game')), 0, 150) ?: 'Deskripsi Game';
            $descText    = mb_substr(trim((string)($payload['desc_text'] ?? '')), 0, 4000);
            $btnLabel    = mb_substr(trim((string)($payload['btn_label'] ?? 'Lihat Cara Pembelian')), 0, 100) ?: 'Lihat Cara Pembelian';
            $modalHeader = mb_substr(trim((string)($payload['modal_header'] ?? 'NOTA PENTING')), 0, 120) ?: 'NOTA PENTING';
            $guideTitle  = mb_substr(trim((string)($payload['guide_title'] ?? '')), 0, 200);
            $guideSteps  = mb_substr(trim((string)($payload['guide_steps'] ?? '')), 0, 8000);
            $guideNote   = mb_substr(trim((string)($payload['guide_note'] ?? '')), 0, 2000);

            if ($descText === '') {
                echo json_encode(['status' => 'error', 'message' => 'Teks Deskripsi tidak boleh dibiarkan kosong.']);
                exit;
            }

            $stmtUp = $pdo->prepare("
                INSERT INTO product_page_guides (page_slug, desc_heading, desc_text, btn_label, modal_header, guide_title, guide_steps, guide_note)
                VALUES (:slug, :dh, :dt, :bl, :mh, :gt, :gs, :gn)
                ON DUPLICATE KEY UPDATE
                    desc_heading = VALUES(desc_heading),
                    desc_text    = VALUES(desc_text),
                    btn_label    = VALUES(btn_label),
                    modal_header = VALUES(modal_header),
                    guide_title  = VALUES(guide_title),
                    guide_steps  = VALUES(guide_steps),
                    guide_note   = VALUES(guide_note)
            ");
            $stmtUp->execute([
                ':slug' => $slug,
                ':dh'   => $descHeading,
                ':dt'   => $descText,
                ':bl'   => $btnLabel,
                ':mh'   => $modalHeader,
                ':gt'   => $guideTitle,
                ':gs'   => $guideSteps,
                ':gn'   => $guideNote,
            ]);

            $pageLbl = $validPages[$slug];
            logActivityEvent($pdo, 'page_guide_updated', 'products', "Mengemas kini Deskripsi & Cara Pembelian bagi halaman '{$pageLbl}'.");
            echo json_encode([
                'status'  => 'success',
                'message' => "Deskripsi & Cara Pembelian untuk '{$pageLbl}' berjaya disimpan!",
                'guide'   => [
                    'page_slug'     => $slug,
                    'page_label'    => $pageLbl,
                    'desc_heading'  => $descHeading,
                    'desc_text'     => $descText,
                    'btn_label'     => $btnLabel,
                    'modal_header'  => $modalHeader,
                    'guide_title'   => $guideTitle,
                    'guide_steps'   => $guideSteps,
                    'guide_note'    => $guideNote,
                    'is_customized' => 1,
                ],
            ]);
            exit;
        }

        if ($action === 'reset_page_guide') {
            if (!hasAccess('manage_products')) {
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Anda tidak mempunyai kebenaran mengurus produk.']);
                exit;
            }
            $validPages = getStoreProductGuidePages();
            $slug = strtolower(trim((string)($payload['page_slug'] ?? '')));
            if (!isset($validPages[$slug])) {
                echo json_encode(['status' => 'error', 'message' => 'Halaman produk tidak sah.']);
                exit;
            }

            $stmtDel = $pdo->prepare("DELETE FROM product_page_guides WHERE page_slug = :slug");
            $stmtDel->execute([':slug' => $slug]);

            $def = extractDefaultProductPageGuide($slug);
            $def['page_label'] = $validPages[$slug];
            logActivityEvent($pdo, 'page_guide_reset', 'products', "Menetapkan semula Deskripsi & Cara Pembelian halaman '{$validPages[$slug]}' kepada asal.");
            echo json_encode([
                'status'  => 'success',
                'message' => "Halaman '{$validPages[$slug]}' telah dikembalikan kepada teks asal!",
                'guide'   => $def,
            ]);
            exit;
        }

        echo json_encode(['status' => 'error', 'message' => 'Tindakan tidak dikenali.']);
        exit;
    } catch (PDOException $e) {
        azzstoreLogServerError('admin_post', $e);
        echo json_encode(['status' => 'error', 'message' => 'Ralat pangkalan data berlaku. Sila cuba sebentar lagi.']);
        exit;
    }
}

// 3. PENGIRAAN DATA PAPAN PEMUKA DARI PANGKALAN DATA SEBENAR
$allOrders = $pdo->query("
    SELECT o.*, pt.gateway_status, pt.payment_id AS gateway_payment_id
    FROM orders o
    LEFT JOIN payment_transactions pt ON pt.order_id = o.order_id
    ORDER BY o.created_at DESC
")->fetchAll();
$servicePackages = $pdo->query("SELECT * FROM service_packages ORDER BY FIELD(page_slug, 'starlight', 'joki-rank', 'jasa-profile', 'gift-charisma', 'sewa-squad', 'gift-skin', 'joki-skin-limited', 'kode-redeem', 'gift-item', 'room-tournament', 'joki-rising', 'joki-classic', 'via-login', 'jasa-callback', 'diamond-mobile-legends-via-id-server'), sort_order ASC, id ASC")->fetchAll();
$flashSales = $pdo->query("SELECT * FROM flash_sales ORDER BY id ASC")->fetchAll();
$catalogServices = $pdo->query("SELECT * FROM catalog_services ORDER BY FIELD(category, 'mlbb', 'game', 'app'), sort_order ASC, id ASC")->fetchAll();
$allUsers = $isAdmin
    ? $pdo->query("SELECT id, full_name, email, phone, role, staff_permissions, avatar, created_at FROM users ORDER BY FIELD(role, 'admin', 'staff', 'member'), created_at DESC")->fetchAll()
    : [];
$initialNotifToggles = getSiteSettings($pdo, [
    'notif_enable_orders' => '1',
    'notif_enable_users'  => '1',
]);
$initialNotifPayload = buildAdminNotificationsPayload(
    $pdo,
    hasAccess('manage_orders') && ($initialNotifToggles['notif_enable_orders'] === '1'),
    $isAdmin && ($initialNotifToggles['notif_enable_users'] === '1')
);

// Segerakkan gambar kategori daripada Katalog (atau guna imej lalai kategori)
$starlightCatImg       = 'https://arleta.site/interactivelink/4533/IMG_2751.jpeg';
$jokiCatImg            = 'https://arleta.site/interactivelink/4533/IMG_2690.jpeg';
$jasaProfileCatImg     = 'https://arleta.site/interactivelink/4533/IMG_2756.jpeg';
$giftCharismaCatImg    = 'https://arleta.site/interactivelink/4533/IMG_2750.jpeg';
$sewaSquadCatImg       = 'https://arleta.site/interactivelink/4533/IMG_2757.jpeg';
$giftSkinCatImg        = 'https://arleta.site/interactivelink/4533/IMG_2761.jpeg';
$jokiSkinLimitedCatImg = 'https://arleta.site/interactivelink/4533/IMG_2760.jpeg';
$kodeRedeemCatImg      = 'https://arleta.site/interactivelink/4533/IMG_2759.jpeg';
$giftItemCatImg        = 'https://arleta.site/interactivelink/4533/IMG_2754.jpeg';
$roomTournamentCatImg  = 'https://arleta.site/interactivelink/4533/IMG_2755.jpeg';
$jokiRisingCatImg      = 'https://arleta.site/interactivelink/4533/IMG_2753.jpeg';
$jokiClassicCatImg     = 'https://arleta.site/interactivelink/4533/IMG_2749.jpeg';
$viaLoginCatImg        = 'https://arleta.site/interactivelink/4533/IMG_2752.jpeg';
$jasaCallbackCatImg    = 'https://arleta.site/interactivelink/4533/IMG_2758.jpeg';
$diamondIdCatImg       = 'https://arleta.site/interactivelink/4533/IMG_2845.jpeg';
foreach ($catalogServices as $csItem) {
    $tUrl   = strtolower(trim($csItem['target_url'] ?? ''));
    $cTitle = strtolower(trim($csItem['title'] ?? ''));
    if (!empty($csItem['image_url'])) {
        if (strpos($tUrl, 'starlight.php') !== false || strpos($cTitle, 'starlight') !== false) {
            $starlightCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'joki-rank.php') !== false || strpos($cTitle, 'joki rank') !== false) {
            $jokiCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'jasa-profile.php') !== false || strpos($cTitle, 'jasa profile') !== false) {
            $jasaProfileCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'gift-charisma.php') !== false || strpos($cTitle, 'charisma') !== false) {
            $giftCharismaCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'sewa-squad.php') !== false || strpos($cTitle, 'sewa squad') !== false) {
            $sewaSquadCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'gift-skin.php') !== false || (strpos($cTitle, 'gift skin') !== false && strpos($cTitle, 'limited') === false)) {
            $giftSkinCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'joki-skin-limited.php') !== false || strpos($cTitle, 'skin & item limited') !== false || strpos($cTitle, 'spin skin') !== false) {
            $jokiSkinLimitedCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'kode-redeem.php') !== false || strpos($cTitle, 'kode redeem') !== false || strpos($cTitle, 'redeem kod') !== false) {
            $kodeRedeemCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'gift-item.php') !== false || strpos($cTitle, 'gift item') !== false) {
            $giftItemCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'room-tournament.php') !== false || strpos($cTitle, 'room tournament') !== false) {
            $roomTournamentCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'joki-rising.php') !== false || strpos($cTitle, 'joki rising') !== false) {
            $jokiRisingCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'joki-classic.php') !== false || strpos($cTitle, 'joki classic') !== false) {
            $jokiClassicCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'via-login.php') !== false || strpos($cTitle, 'via login') !== false) {
            $viaLoginCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'jasa-callback.php') !== false || strpos($cTitle, 'callback') !== false) {
            $jasaCallbackCatImg = $csItem['image_url'];
        } elseif (strpos($tUrl, 'diamond-mobile-legends-via-id-server.php') !== false || strpos($cTitle, 'diamond mobile legend') !== false) {
            $diamondIdCatImg = $csItem['image_url'];
        }
    }
}

// Kumpulkan Pakej Servis mengikut Kategori Halaman (starlight, joki-rank, jasa-profile, gift-charisma, sewa-squad, gift-skin, joki-skin-limited, kode-redeem, gift-item)
$packageCategoryMeta = [
    'starlight' => [
        'label' => 'Starlight Card MLBB',
        'sub'   => 'Halaman: starlight.php',
        'icon'  => 'fa-solid fa-star text-yellow-400',
        'image' => $starlightCatImg,
        'badge' => 'bg-sky-500/15 text-[#38bdf8] border-sky-500/30'
    ],
    'joki-rank' => [
        'label' => 'Joki Rank Mobile Legends',
        'sub'   => 'Halaman: joki-rank.php',
        'icon'  => 'fa-solid fa-trophy text-purple-400',
        'image' => $jokiCatImg,
        'badge' => 'bg-purple-500/15 text-purple-400 border-purple-500/30'
    ],
    'jasa-profile' => [
        'label' => 'Jasa Profile Mobile Legends',
        'sub'   => 'Halaman: jasa-profile.php',
        'icon'  => 'fa-solid fa-heart text-pink-400',
        'image' => $jasaProfileCatImg,
        'badge' => 'bg-cyan-500/15 text-cyan-400 border-cyan-500/30'
    ],
    'gift-charisma' => [
        'label' => 'Gift Charisma Mobile Legends',
        'sub'   => 'Halaman: gift-charisma.php',
        'icon'  => 'fa-solid fa-wand-magic-sparkles text-amber-400',
        'image' => $giftCharismaCatImg,
        'badge' => 'bg-amber-500/15 text-amber-400 border-amber-500/30'
    ],
    'sewa-squad' => [
        'label' => 'Sewa Squad Verified MLBB',
        'sub'   => 'Halaman: sewa-squad.php',
        'icon'  => 'fa-solid fa-users text-emerald-400',
        'image' => $sewaSquadCatImg,
        'badge' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'
    ],
    'gift-skin' => [
        'label' => 'Jasa Gift Skin MLBB',
        'sub'   => 'Halaman: gift-skin.php',
        'icon'  => 'fa-solid fa-shirt text-indigo-400',
        'image' => $giftSkinCatImg,
        'badge' => 'bg-indigo-500/15 text-indigo-400 border-indigo-500/30'
    ],
    'joki-skin-limited' => [
        'label' => 'Joki Skin & Item Limited',
        'sub'   => 'Halaman: joki-skin-limited.php',
        'icon'  => 'fa-solid fa-crown text-rose-400',
        'image' => $jokiSkinLimitedCatImg,
        'badge' => 'bg-rose-500/15 text-rose-400 border-rose-500/30'
    ],
    'kode-redeem' => [
        'label' => 'Kode Redeem MLBB',
        'sub'   => 'Halaman: kode-redeem.php',
        'icon'  => 'fa-solid fa-gift text-sky-400',
        'image' => $kodeRedeemCatImg,
        'badge' => 'bg-sky-500/15 text-[#38bdf8] border-sky-500/30'
    ],
    'gift-item' => [
        'label' => 'Gift Item MLBB',
        'sub'   => 'Halaman: gift-item.php',
        'icon'  => 'fa-solid fa-box-open text-cyan-400',
        'image' => $giftItemCatImg,
        'badge' => 'bg-cyan-500/15 text-cyan-400 border-cyan-500/30'
    ],
    'room-tournament' => [
        'label' => 'Room Tournament MLBB',
        'sub'   => 'Halaman: room-tournament.php',
        'icon'  => 'fa-solid fa-gamepad text-emerald-400',
        'image' => $roomTournamentCatImg,
        'badge' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'
    ],
    'joki-rising' => [
        'label' => 'Joki Rising Mobile Legends',
        'sub'   => 'Halaman: joki-rising.php',
        'icon'  => 'fa-solid fa-bolt text-yellow-400',
        'image' => $jokiRisingCatImg,
        'badge' => 'bg-amber-500/15 text-amber-400 border-amber-500/30'
    ],
    'joki-classic' => [
        'label' => 'Joki Classic Mobile Legends',
        'sub'   => 'Halaman: joki-classic.php',
        'icon'  => 'fa-solid fa-fire text-sky-400',
        'image' => $jokiClassicCatImg,
        'badge' => 'bg-sky-500/15 text-[#38bdf8] border-sky-500/30'
    ],
    'via-login' => [
        'label' => 'Topup Via Login MLBB',
        'sub'   => 'Halaman: via-login.php',
        'icon'  => 'fa-solid fa-gem text-cyan-400',
        'image' => $viaLoginCatImg,
        'badge' => 'bg-cyan-500/15 text-cyan-400 border-cyan-500/30'
    ],
    'jasa-callback' => [
        'label' => 'Jasa Callback MLBB',
        'sub'   => 'Halaman: jasa-callback.php',
        'icon'  => 'fa-solid fa-phone-volume text-yellow-400',
        'image' => $jasaCallbackCatImg,
        'badge' => 'bg-amber-500/15 text-amber-400 border-amber-500/30'
    ],
    'diamond-mobile-legends-via-id-server' => [
        'label' => 'Diamond MLBB (Via ID & Server)',
        'sub'   => 'Halaman: diamond-mobile-legends-via-id-server.php',
        'icon'  => 'fa-solid fa-gem text-[#38bdf8]',
        'image' => $diamondIdCatImg,
        'badge' => 'bg-sky-500/15 text-[#38bdf8] border-sky-500/30'
    ],
];
$packagesByCategory = [
    'starlight'         => [],
    'joki-rank'         => [],
    'jasa-profile'      => [],
    'gift-charisma'     => [],
    'sewa-squad'        => [],
    'gift-skin'         => [],
    'joki-skin-limited' => [],
    'kode-redeem'       => [],
    'gift-item'         => [],
    'room-tournament'   => [],
    'joki-rising'       => [],
    'joki-classic'      => [],
    'via-login'         => [],
    'jasa-callback'     => [],
    'diamond-mobile-legends-via-id-server' => []
];
foreach ($servicePackages as $pkg) {
    $slug = $pkg['page_slug'] ?: 'starlight';
    if (!isset($packagesByCategory[$slug])) {
        $packagesByCategory[$slug] = [];
        $packageCategoryMeta[$slug] = [
            'label' => strtoupper($slug),
            'sub'   => 'Halaman: ' . $slug . '.php',
            'icon'  => 'fa-solid fa-tags text-[#38bdf8]',
            'image' => 'https://arleta.site/interactivelink/4533/IMG_2752.jpeg',
            'badge' => 'bg-sky-500/15 text-[#38bdf8] border-sky-500/30'
        ];
    }
    $packagesByCategory[$slug][] = $pkg;
}

// Kumpulkan Katalog Produk & Servis mengikut Kategori Homepage (mlbb, game, app)
$catalogCategoryMeta = [
    'mlbb' => [
        'label' => 'Mobile Legends Services',
        'short' => 'MLBB Services',
        'icon'  => 'fa-solid fa-shield-halved text-[#38bdf8]',
        'badge' => 'bg-sky-500/15 text-[#38bdf8] border-sky-500/30'
    ],
    'game' => [
        'label' => 'Game Top-Up',
        'short' => 'Game Top-Up',
        'icon'  => 'fa-solid fa-gamepad text-purple-400',
        'badge' => 'bg-purple-500/15 text-purple-400 border-purple-500/30'
    ],
    'app' => [
        'label' => 'App & Vouchers',
        'short' => 'App & Vouchers',
        'icon'  => 'fa-solid fa-ticket text-emerald-400',
        'badge' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'
    ]
];
$catalogByCategory = [
    'mlbb' => [],
    'game' => [],
    'app'  => []
];
$trendingCatalogCount = 0;
foreach ($catalogServices as $cs) {
    $catKey = strtolower(trim($cs['category'] ?: 'mlbb'));
    if (!isset($catalogByCategory[$catKey])) {
        $catalogByCategory[$catKey] = [];
        $catalogCategoryMeta[$catKey] = [
            'label' => strtoupper($catKey),
            'short' => strtoupper($catKey),
            'icon'  => 'fa-solid fa-layer-group text-[#38bdf8]',
            'badge' => 'bg-sky-500/15 text-[#38bdf8] border-sky-500/30'
        ];
    }
    $catalogByCategory[$catKey][] = $cs;
    if ((int)($cs['is_trending'] ?? 0) === 1) {
        $trendingCatalogCount++;
    }
}

// Statistik Status & Kewangan
$totalSales      = 0.00;
$netProfit       = 0.00;
$monthSales      = 0.00;
$prevMonthSales  = 0.00;
$monthlySalesMap = [];

$countSuccess    = 0;
$countProcessing = 0;
$countPending    = 0;
$countRefund     = 0;
$countCancel     = 0;

$currentYearMonth = date('Y-m');
$prevYearMonth    = date('Y-m', strtotime('first day of last month'));

// Sediakan struktur data Jualan Harian 7 Hari Terakhir untuk Chart.js
$dayShortMalay = [
    'Mon' => 'Isn',
    'Tue' => 'Sel',
    'Wed' => 'Rab',
    'Thu' => 'Kha',
    'Fri' => 'Jum',
    'Sat' => 'Sab',
    'Sun' => 'Aha'
];
$chartLabels   = [];
$chartLabelsBI = [];
$chartDailyMap = [];
for ($i = 6; $i >= 0; $i--) {
    $dateKey = date('Y-m-d', strtotime("-{$i} days"));
    $dayEng  = date('D', strtotime($dateKey));
    $chartLabels[]   = $dayShortMalay[$dayEng] ?? $dayEng;
    $chartLabelsBI[] = $dayEng;
    $chartDailyMap[$dateKey] = 0.00;
}

$paymentSummary = [];

foreach ($allOrders as $ord) {
    $st    = strtolower(trim($ord['status'] ?? 'pending'));
    $price = (float)($ord['price'] ?? 0);
    $cost  = (float)($ord['cost_price'] ?? 0);
    if ($cost <= 0 && $price > 0) {
        $cost = round($price * 0.85, 2);
    }

    // Kira mengikut 5 kategori status
    if ($st === 'completed' || $st === 'success') {
        $countSuccess++;
    } elseif ($st === 'processing') {
        $countProcessing++;
    } elseif ($st === 'refund') {
        $countRefund++;
    } elseif ($st === 'cancelled' || $st === 'cancel') {
        $countCancel++;
    } else {
        $countPending++;
    }

    // Kira jualan & untung bersih bagi pesanan yang tidak dibatalkan / dipulangkan
    if (!in_array($st, ['refund', 'cancel', 'cancelled'], true)) {
        $totalSales += $price;
        $netProfit  += max(0, $price - $cost);

        $ordDate = substr($ord['created_at'] ?? '', 0, 10);
        $ordYM   = substr($ord['created_at'] ?? '', 0, 7);

        if ($ordYM && preg_match('/^\d{4}-\d{2}$/', $ordYM)) {
            $monthlySalesMap[$ordYM] = ($monthlySalesMap[$ordYM] ?? 0.0) + $price;
        }

        if ($ordYM === $currentYearMonth) {
            $monthSales += $price;
        } elseif ($ordYM === $prevYearMonth) {
            $prevMonthSales += $price;
        }

        if (isset($chartDailyMap[$ordDate])) {
            $chartDailyMap[$ordDate] += $price;
        }
    }

    $payMethod = trim($ord['payment_method'] ?: 'Touch \'n Go eWallet');
    if (!isset($paymentSummary[$payMethod])) {
        $paymentSummary[$payMethod] = ['count' => 0, 'total' => 0.00];
    }
    $paymentSummary[$payMethod]['count']++;
    $paymentSummary[$payMethod]['total'] += $price;
}

$chartDataValues = array_values($chartDailyMap);

// Baca Sasaran Bulanan daripada pangkalan data (lalai RM 50,000)
$monthlyTarget = 50000.00;
try {
    $stmtTgt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'monthly_target' LIMIT 1");
    $stmtTgt->execute();
    $savedTgt = $stmtTgt->fetchColumn();
    if ($savedTgt !== false && is_numeric($savedTgt) && (float)$savedTgt > 0) {
        $monthlyTarget = (float)$savedTgt;
    }
} catch (Exception $e) {
    // Abaikan jika jadual belum wujud
}

$targetPercent = $monthlyTarget > 0 ? min(100, round(($monthSales / $monthlyTarget) * 100, 1)) : 0;
$smtpConfig = $isAdmin ? getGmailSmtpConfig($pdo) : ['user' => '', 'app_password' => '', 'from_name' => 'Azzstore Security'];
$annSettings = $isAdmin ? getSiteSettings($pdo, [
    'announcement_enabled'   => '0',
    'announcement_badge'     => 'INFO',
    'announcement_text'      => '',
    'announcement_link_text' => '',
    'announcement_link_url'  => '',
    'announcement_theme'     => 'sky',
]) : [];
$notifSettings = $isAdmin ? getSiteSettings($pdo, [
    'notif_enable_orders'    => '1',
    'notif_enable_users'     => '1',
    'notif_enable_otp_email' => '1',
    'notif_enable_web_toast' => '1',
]) : [];
$maintenanceSettings = $isAdmin ? getSiteSettings($pdo, [
    'maintenance_enabled' => '0',
    'maintenance_title'   => 'Laman Sedang Diselenggara',
    'maintenance_message' => 'Kami sedang melakukan penambahbaikan sistem untuk pengalaman yang lebih pantas. Sila cuba sebentar lagi.',
    'maintenance_eta'     => 'Dijangka kembali dalam masa terdekat',
]) : [];
$activityLogsPayload = $isAdmin ? buildAdminActivityLogsPayload($pdo) : ['logs' => [], 'stats' => ['total' => 0, 'today_logins' => 0, 'failed_logins' => 0, 'changes_today' => 0]];

// Data Komen & Ulasan Pelanggan
$reviewPageNames = [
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
$allReviews = [];
try {
    $allReviews = $pdo->query("SELECT * FROM product_reviews ORDER BY id DESC")->fetchAll();
} catch (Throwable $e) {
    $allReviews = [];
}
$totalReviewsCount = count($allReviews);
$sumReviewRating = 0;
$fiveStarReviewsCount = 0;
$todayReviewsCount = 0;
$reviewsCountByPage = [];
$todayDateStr = date('Y-m-d');
foreach ($allReviews as $rv) {
    $rVal = max(1, min(5, (int)($rv['rating'] ?? 5)));
    $sumReviewRating += $rVal;
    if ($rVal === 5) $fiveStarReviewsCount++;
    if (!empty($rv['created_at']) && strpos((string)$rv['created_at'], $todayDateStr) === 0) {
        $todayReviewsCount++;
    }
    $pSlug = (string)($rv['page_slug'] ?? 'general');
    $reviewsCountByPage[$pSlug] = ($reviewsCountByPage[$pSlug] ?? 0) + 1;
}
arsort($reviewsCountByPage);
$avgReviewRating = $totalReviewsCount > 0 ? number_format($sumReviewRating / $totalReviewsCount, 1) : '0.0';
$adminPageGuides = hasAccess('manage_products') ? getAllProductPageGuidesForAdmin($pdo) : [];

if ($prevMonthSales > 0) {
    $growthPct = round((($monthSales - $prevMonthSales) / $prevMonthSales) * 100, 1);
} else {
    $growthPct = $monthSales > 0 ? 100.0 : 0.0;
}

$recentOrders = array_slice($allOrders, 0, 8);

// Fungsi pembantu untuk paparan baris pesanan
function getAdminOrderBadgeHtml($status) {
    $st = strtolower(trim($status));
    if ($st === 'completed' || $st === 'success') {
        return '<span class="px-2.5 py-1 rounded-md bg-emerald-500 text-white text-[10px] sm:text-xs border border-emerald-600 font-semibold">Berjaya</span>';
    }
    if ($st === 'processing') {
        return '<span class="px-2.5 py-1 rounded-md bg-yellow-500 text-slate-950 text-[10px] sm:text-xs border border-yellow-600 font-semibold">Sedang Diproses</span>';
    }
    if ($st === 'refund') {
        return '<span class="px-2.5 py-1 rounded-md bg-red-500 text-white text-[10px] sm:text-xs border border-red-600 font-semibold">Dipulangkan</span>';
    }
    if ($st === 'cancelled' || $st === 'cancel') {
        return '<span class="px-2.5 py-1 rounded-md bg-red-600 text-white text-[10px] sm:text-xs border border-red-700 font-semibold">Dibatalkan</span>';
    }
    return '<span class="px-2.5 py-1 rounded-md bg-orange-500 text-white text-[10px] sm:text-xs border border-orange-600 font-semibold">Tertunda</span>';
}

function normalizeStatusValue($status) {
    $st = strtolower(trim($status));
    if ($st === 'completed' || $st === 'success') return 'success';
    if ($st === 'processing') return 'processing';
    if ($st === 'refund') return 'refund';
    if ($st === 'cancelled' || $st === 'cancel') return 'cancel';
    return 'pending';
}

// Ekstrak bahagian "Data" sama seperti halaman invoice.php (serasi penyulitan ENCv1)
function extractInvoiceOrderData(array $order): string {
    $orderDataDisplay = $order['user_game_id'] ?? '-';
    $rawNotes = azzstoreDecryptSecret((string)($order['notes'] ?? ''));
    if ($rawNotes !== '') {
        if (preg_match('/Data:\s*(.*?)(?:\s*\|\s*(?:Req Hero|Req Item\/Skin|Nickname|Kod Undangan|Kategori|Waktu Proses):|$)/i', $rawNotes, $matches)) {
            $orderDataDisplay = trim($matches[1]);
        } else {
            $orderDataDisplay = trim($rawNotes);
        }
    }
    return $orderDataDisplay !== '' ? $orderDataDisplay : '-';
}

// Gambar produk sama seperti halaman invoice.php
function getAdminOrderProductThumb(string $category, string $serviceName): string {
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
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AZZSTORE - Papan Pemuka Admin</title>

    <!-- FontAwesome Font -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts: Inter & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Tailwind Config Customization (Deep Ocean Dark Mode & Clean Light Mode via CSS Variables) -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        jakarta: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        ocean: {
                            body: 'rgb(var(--ocean-body-rgb) / <alpha-value>)',
                            panel: 'rgb(var(--ocean-panel-rgb) / <alpha-value>)',
                            nav: 'var(--ocean-nav)',
                            input: 'rgb(var(--ocean-input-rgb) / <alpha-value>)',
                            border: 'rgb(var(--ocean-border-rgb) / <alpha-value>)',
                            primary: 'rgb(var(--ocean-primary-rgb) / <alpha-value>)',
                            secondary: 'rgb(var(--ocean-secondary-rgb) / <alpha-value>)',
                            text: 'rgb(var(--ocean-text-rgb) / <alpha-value>)',
                            muted: 'rgb(var(--ocean-muted-rgb) / <alpha-value>)',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Fail CSS Khusus Admin Dashboard -->
    <link rel="stylesheet" href="css/admin.css?v=<?= time() ?>">
</head>
<body class="h-screen flex overflow-hidden relative">

    <!-- Notifikasi Toast Admin -->
    <div id="adminToast" class="admin-toast">
        <i class="fa-solid fa-circle-check text-[#38bdf8]" id="adminToastIcon"></i>
        <span id="adminToastText" data-i18n="toast_saved_default">Berjaya disimpan!</span>
    </div>

    <!-- Overlay untuk Sidebar (Mobile) -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/70 z-40 hidden lg:hidden backdrop-blur-sm transition-opacity"></div>

    <!-- ================= SIDEBAR ================= -->
    <aside id="sidebar" class="w-64 bg-ocean-panel flex flex-col justify-between border-r border-ocean-border shadow-2xl z-50 fixed inset-y-0 left-0 transform -translate-x-full lg:translate-x-0 lg:static transition duration-300 ease-in-out">
        <div class="flex-1 flex flex-col overflow-hidden relative">
            <!-- Logo Section & Sidebar Notification Bell -->
            <div class="h-16 flex items-center justify-between px-5 border-b border-ocean-border shrink-0">
                <a href="index.php" class="flex items-center gap-2.5" data-i18n-title="sidebar_back_home_title" title="Kembali ke Laman Utama">
                    <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="AZZSTORE" class="h-9 w-auto object-contain shrink-0">
                    <div class="flex flex-col leading-none">
                        <span class="text-lg font-jakarta font-bold text-ocean-text tracking-wide">AZZSTORE</span>
                        <span class="text-[11px] <?= $isStaff ? 'text-amber-400' : 'text-[#38bdf8]' ?> mt-1 font-medium" data-i18n="<?= $isStaff ? 'sidebar_subtitle_staff' : 'sidebar_subtitle' ?>"><?= $isStaff ? 'Panel Staf' : 'Panel Admin' ?></span>
                    </div>
                </a>

                <div class="flex items-center gap-2">
                    <?php if ($isAdmin || hasAccess('manage_orders')): ?>
                    <!-- Notification Bell pada Sidebar (Ikon Sahaja) -->
                    <button type="button" id="sidebarBellBtn" onclick="toggleSidebarNotifications(event)" class="relative w-9 h-9 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-ocean-text hover:text-[#38bdf8] flex items-center justify-center transition-all cursor-pointer shadow-sm" data-i18n-title="sidebar_bell_title" title="Notifikasi Pesanan Masuk &amp; Pendaftaran Akaun">
                        <i id="sidebarBellIcon" class="fa-solid fa-bell text-sm"></i>
                        <span id="sidebarBellBadge" class="hidden absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center shadow-md ring-2 ring-ocean-panel">0</span>
                    </button>
                    <?php endif; ?>

                    <!-- Butang Tutup (X) untuk Mobile -->
                    <button id="closeSidebar" class="lg:hidden text-ocean-muted hover:text-ocean-text">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            <?php if ($isAdmin || hasAccess('manage_orders')): ?>
            <!-- Popup Notifikasi (Muncul terus di bawah Loceng apabila diklik, Maksimum 5) -->
            <div id="sidebarNotifPanel" onclick="event.stopPropagation()" class="hidden absolute left-3 right-3 top-16 z-50 bg-ocean-panel border border-ocean-border rounded-xl p-3 shadow-2xl ring-1 ring-[#38bdf8]/30 transition-all">
                <div class="flex items-center justify-between mb-2 px-1">
                    <div class="flex items-center gap-1.5">
                        <i class="fa-solid fa-bell text-[#38bdf8] text-xs"></i>
                        <span class="text-xs font-bold text-ocean-text font-jakarta" data-i18n="notif_title">Notifikasi Masuk</span>
                    </div>
                    <button type="button" onclick="markAllNotificationsRead(event)" class="text-[10px] text-[#38bdf8] hover:underline font-semibold cursor-pointer" data-i18n="notif_mark_read">
                        Tandakan Dibaca
                    </button>
                </div>

                <!-- Tab Penapis Notifikasi (Semua / Pesanan / Akaun) -->
                <div class="grid <?= $isAdmin ? 'grid-cols-3' : 'grid-cols-2' ?> gap-1 bg-ocean-input p-1 rounded-lg border border-ocean-border mb-2 text-[10px] font-semibold">
                    <button type="button" onclick="filterSidebarNotifications('all', this)" class="notif-tab-btn py-1 rounded bg-ocean-primary text-white transition-all cursor-pointer" data-i18n="notif_tab_all">Semua</button>
                    <button type="button" onclick="filterSidebarNotifications('order', this)" class="notif-tab-btn py-1 rounded text-ocean-muted hover:text-ocean-text transition-all cursor-pointer" data-i18n="notif_tab_orders">Pesanan</button>
                    <?php if ($isAdmin): ?>
                    <button type="button" onclick="filterSidebarNotifications('user', this)" class="notif-tab-btn py-1 rounded text-ocean-muted hover:text-ocean-text transition-all cursor-pointer" data-i18n="notif_tab_users">Akaun</button>
                    <?php endif; ?>
                </div>

                <!-- Senarai Maksimum 5 Notifikasi Terkini -->
                <div id="sidebarNotifList" class="space-y-1.5">
                    <!-- Diisi secara dinamik oleh js/admin.js (Maksimum 5) -->
                </div>
            </div>
            <?php endif; ?>

            <!-- Navigation Menu -->
            <nav class="flex-1 overflow-y-auto p-4 space-y-1.5">
                <!-- Item 1: Papan Pemuka -->
                <a href="#dashboard" onclick="switchAdminSection('dashboard', this, event)" class="admin-nav-link active flex items-center gap-3 text-ocean-muted hover:text-ocean-text hover:bg-ocean-input px-3 py-2.5 rounded-lg font-medium">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                    <span data-i18n="nav_dashboard">Papan Pemuka</span>
                </a>

                <?php if (hasAccess('manage_orders') || hasAccess('view_invoices')): ?>
                <!-- Dropdown Kategori: Finance (Kewangan) -->
                <div class="space-y-1" id="financeDropdownWrapper">
                    <button type="button" id="financeDropdownBtn" onclick="toggleFinanceDropdown()" class="w-full flex items-center justify-between text-left text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2.5 rounded-lg font-medium transition-all cursor-pointer group">
                        <div class="flex items-center gap-3 text-left min-w-0">
                            <svg class="w-5 h-5 shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span data-i18n="nav_finance" class="font-medium transition-colors text-left">Finance</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <?php if (hasAccess('manage_orders')): ?>
                            <span id="financePendingBadge" class="<?= $countPending > 0 ? '' : 'hidden ' ?>px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-red-500 text-white shadow-sm"><?= $countPending ?></span>
                            <?php endif; ?>
                            <svg id="financeChevron" class="w-4 h-4 shrink-0 text-ocean-muted/70 group-hover:text-[#38bdf8] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </button>

                    <!-- Submenu Dropdown Finance (Transactions, Payments Gateways, Invoices, Receipts) -->
                    <div id="financeSubmenu" class="space-y-1 pl-2 pr-1 py-1 ml-4 transition-all hidden">
                        <?php if (hasAccess('manage_orders')): ?>
                        <!-- Sub-Item 1: Transactions -->
                        <a href="#orders" onclick="switchAdminSection('orders', this, event)" class="admin-nav-link flex items-center justify-between text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-receipt text-xs opacity-75"></i>
                                <span data-i18n="nav_transactions">Transactions</span>
                            </div>
                            <span id="sidebarPendingBadge" class="<?= $countPending > 0 ? '' : 'hidden ' ?>px-1.5 py-0.5 text-[9px] font-bold rounded-full bg-red-500 text-white shadow-sm"><?= $countPending ?></span>
                        </a>
                        <?php endif; ?>

                        <?php if (hasAccess('view_invoices')): ?>
                        <!-- Sub-Item 2: Payments Gateways -->
                        <a href="#payments" onclick="switchAdminSection('payments', this, event)" class="admin-nav-link flex items-center justify-between text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-credit-card text-xs opacity-75"></i>
                                <span data-i18n="nav_payments">Payments Gateways</span>
                            </div>
                        </a>

                        <!-- Sub-Item 3: Invoices -->
                        <a href="#invoices" onclick="switchAdminSection('invoices', this, event)" class="admin-nav-link flex items-center gap-2.5 text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-file-invoice-dollar text-xs opacity-75"></i>
                            <span data-i18n="nav_invoices">Invoices</span>
                        </a>

                        <!-- Sub-Item 4: Receipts (Pesanan Selesai / Success) -->
                        <a href="#receipts" onclick="switchAdminSection('receipts', this, event)" class="admin-nav-link flex items-center gap-2.5 text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-receipt text-xs opacity-75"></i>
                            <span data-i18n="nav_receipts">Receipts</span>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (hasAccess('manage_products')): ?>
                <!-- Dropdown Kategori: Pengurusan Produk (Product Management) -->
                <div class="space-y-1" id="productsDropdownWrapper">
                    <button type="button" id="productsDropdownBtn" onclick="toggleProductsDropdown()" class="w-full flex items-center justify-between text-left text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2.5 rounded-lg font-medium transition-all cursor-pointer group">
                        <div class="flex items-center gap-3 text-left min-w-0">
                            <svg class="w-5 h-5 shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                            <span data-i18n="nav_products" class="font-medium transition-colors text-left">Pengurusan Produk</span>
                        </div>
                        <svg id="productsChevron" class="w-4 h-4 shrink-0 text-ocean-muted/70 group-hover:text-[#38bdf8] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    <!-- Submenu Dropdown Pengurusan Produk (Harga Produk, Flash Sale, Katalog Produk) -->
                    <div id="productsSubmenu" class="space-y-1 pl-2 pr-1 py-1 ml-4 transition-all hidden">
                        <!-- Sub-Item 1: Harga Produk -->
                        <a href="#products-packages" id="nav-prod-packages" onclick="openProductCategory('packages', this, event)" class="admin-nav-link flex items-center gap-2.5 text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-tags text-xs opacity-75"></i>
                            <span data-i18n="nav_prod_packages">Harga Produk</span>
                        </a>

                        <!-- Sub-Item 2: Produk Flash Sale -->
                        <a href="#products-flashsale" id="nav-prod-flashsale" onclick="openProductCategory('flashsale', this, event)" class="admin-nav-link flex items-center gap-2.5 text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-bolt text-xs opacity-75"></i>
                            <span data-i18n="nav_prod_flashsale">Produk Flash Sale</span>
                        </a>

                        <!-- Sub-Item 3: Katalog Produk -->
                        <a href="#products-catalog" id="nav-prod-catalog" onclick="openProductCategory('catalog', this, event)" class="admin-nav-link flex items-center gap-2.5 text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-gamepad text-xs opacity-75"></i>
                            <span data-i18n="nav_prod_catalog">Katalog Produk</span>
                        </a>

                        <!-- Sub-Item 4: Deskripsi & Cara Pembelian -->
                        <a href="#products-guides" id="nav-prod-guides" onclick="openProductCategory('guides', this, event)" class="admin-nav-link flex items-center gap-2.5 text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-book-open text-xs opacity-75"></i>
                            <span data-i18n="nav_prod_guides">Deskripsi &amp; Cara Pembelian</span>
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (hasAccess('view_cost')): ?>
                <!-- Item: Kos Modal Produk -->
                <a href="#api" onclick="switchAdminSection('api', this, event)" class="admin-nav-link flex items-center gap-3 text-ocean-muted hover:text-ocean-text hover:bg-ocean-input px-3 py-2.5 rounded-lg font-medium">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    <span data-i18n="nav_cost">Kos Modal Produk</span>
                </a>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                <!-- Item 6: User Management -->
                <a href="#users" onclick="switchAdminSection('users', this, event)" class="admin-nav-link flex items-center gap-3 text-ocean-muted hover:text-ocean-text hover:bg-ocean-input px-3 py-2.5 rounded-lg font-medium">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span data-i18n="nav_users">User Management</span>
                </a>
                <?php endif; ?>

                <?php if ($isAdmin || hasAccess('delete_records')): ?>
                <!-- Item 6B: Pengurusan Ulasan & Komen Pelanggan -->
                <a href="#reviews" onclick="switchAdminSection('reviews', this, event)" class="admin-nav-link flex items-center justify-between text-ocean-muted hover:text-ocean-text hover:bg-ocean-input px-3 py-2.5 rounded-lg font-medium">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
                        <span data-i18n="nav_reviews">Ulasan &amp; Komen</span>
                    </div>
                    <span id="sidebarReviewsBadge" class="<?= $totalReviewsCount > 0 ? '' : 'hidden ' ?>px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-sky-500/20 text-[#38bdf8] border border-sky-500/30"><?= $totalReviewsCount ?></span>
                </a>
                <?php endif; ?>

                <?php if ($isAdmin): ?>

                <!-- Dropdown Kategori: Announcements system -->
                <div class="space-y-1" id="announcementsDropdownWrapper">
                    <button type="button" id="announcementsDropdownBtn" onclick="toggleAnnouncementsDropdown()" class="w-full flex items-center justify-between text-left text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2.5 rounded-lg font-medium transition-all cursor-pointer group">
                        <div class="flex items-center gap-3 text-left min-w-0">
                            <svg class="w-5 h-5 shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
                            <span data-i18n="nav_announcements_system" class="font-medium transition-colors text-left">Announcements system</span>
                        </div>
                        <svg id="announcementsChevron" class="w-4 h-4 shrink-0 text-ocean-muted/70 group-hover:text-[#38bdf8] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    <!-- Submenu Dropdown Announcements system -->
                    <div id="announcementsSubmenu" class="space-y-1 pl-2 pr-1 py-1 ml-4 transition-all hidden">
                        <a href="#announcements-settings" onclick="switchAdminSection('announcements-settings', this, event)" class="admin-nav-link flex items-center gap-2.5 text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-bullhorn text-xs opacity-75"></i>
                            <span data-i18n="nav_announcements_settings">Announcements settings</span>
                        </a>
                        <a href="#notification-system-settings" onclick="switchAdminSection('notification-system-settings', this, event)" class="admin-nav-link flex items-center gap-2.5 text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-bell text-xs opacity-75"></i>
                            <span data-i18n="nav_notification_settings">Notification System settings</span>
                        </a>
                    </div>
                </div>

                <!-- Dropdown Kategori: Tetapan Sistem (System Settings) -->
                <div class="space-y-1" id="settingsDropdownWrapper">
                    <button type="button" id="settingsDropdownBtn" onclick="toggleSettingsDropdown()" class="w-full flex items-center justify-between text-left text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2.5 rounded-lg font-medium transition-all cursor-pointer group">
                        <div class="flex items-center gap-3 text-left min-w-0">
                            <svg class="w-5 h-5 shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span data-i18n="nav_settings" class="font-medium transition-colors text-left">Tetapan Sistem</span>
                        </div>
                        <svg id="settingsChevron" class="w-4 h-4 shrink-0 text-ocean-muted/70 group-hover:text-[#38bdf8] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    <!-- Submenu Dropdown Tetapan Sistem -->
                    <div id="settingsSubmenu" class="space-y-1 pl-2 pr-1 py-1 ml-4 transition-all hidden">
                        <a href="#settings" onclick="switchAdminSection('settings', this, event)" class="admin-nav-link flex items-center gap-2.5 text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-envelope-open-text text-xs opacity-75"></i>
                            <span data-i18n="nav_email_otp">Tetapan Emel OTP</span>
                        </a>
                        <a href="#maintenance-mode" onclick="switchAdminSection('maintenance-mode', this, event)" class="admin-nav-link flex items-center justify-between text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-screwdriver-wrench text-xs opacity-75"></i>
                                <span data-i18n="nav_maintenance">Maintenance Mode Toggle</span>
                            </div>
                            <span id="sidebarMaintBadge" data-i18n="maint_badge" class="<?= ($maintenanceSettings['maintenance_enabled'] ?? '0') === '1' ? '' : 'hidden ' ?>px-1.5 py-0.5 text-[9px] font-bold rounded-full bg-amber-500/20 text-amber-400 border border-amber-500/30">AKTIF</span>
                        </a>
                        <a href="#activity-logs" onclick="switchAdminSection('activity-logs', this, event)" class="admin-nav-link flex items-center gap-2.5 text-ocean-muted hover:text-[#38bdf8] hover:bg-[#0284c7]/10 px-3 py-2 rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-shield-halved text-xs opacity-75"></i>
                            <span data-i18n="nav_activity_logs">Activity Logs</span>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </nav>
        </div>

        <!-- Bottom Profile & Logout Section -->
        <div class="p-4 border-t border-ocean-border bg-ocean-panel shrink-0">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-full bg-ocean-input overflow-hidden shrink-0 border border-ocean-border">
                    <img src="<?= htmlspecialchars($adminAvatar) ?>" alt="<?= htmlspecialchars($adminName) ?>" class="admin-sidebar-avatar-img w-full h-full object-cover">
                </div>
                <div class="flex-1 overflow-hidden">
                    <div class="flex items-center gap-1.5">
                        <p class="admin-sidebar-user-name text-sm text-ocean-text font-semibold truncate"><?= htmlspecialchars($adminName) ?></p>
                        <span data-i18n="<?= $isAdmin ? 'sidebar_role_admin' : 'sidebar_role_staff' ?>" class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase shrink-0 <?= $isAdmin ? 'bg-sky-500/20 text-[#38bdf8] border border-sky-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30' ?>">
                            <?= $isAdmin ? 'Admin' : 'Staf' ?>
                        </span>
                    </div>
                    <p class="admin-sidebar-user-email text-[11px] text-ocean-muted truncate"><?= htmlspecialchars($adminEmail) ?></p>
                </div>
                <a href="index.php" data-i18n-title="sidebar_store_title" title="Lihat Kedai Utama" class="text-ocean-muted hover:text-[#38bdf8] transition-colors">
                    <i class="fa-solid fa-store"></i>
                </a>
            </div>
            <button onclick="handleAdminLogout()" class="flex items-center gap-2 text-ocean-muted hover:text-red-400 transition-colors px-2 w-full text-sm font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                <span data-i18n="nav_logout">Log Keluar</span>
            </button>
        </div>
    </aside>
    <!-- ================= END SIDEBAR ================= -->

    <!-- Main Content -->
    <main class="flex-1 flex flex-col overflow-hidden w-full">

        <!-- Topbar -->
        <header class="h-16 bg-ocean-nav backdrop-blur-xl flex items-center justify-between px-4 sm:px-6 border-b border-ocean-border shadow-md shrink-0">
            <div class="flex items-center gap-3">
                <!-- Hamburger Menu Button -->
                <button id="openSidebar" class="lg:hidden text-ocean-muted hover:text-ocean-text transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>

                <!-- Search (Hidden on very small mobile, visible on sm and up) -->
                <div class="hidden sm:flex items-center w-full max-w-xs md:w-96 bg-ocean-input rounded-full border border-ocean-border px-4 py-2 focus-within:border-ocean-primary focus-within:ring-1 focus-within:ring-ocean-primary transition-all shadow-[inset_0_2px_4px_rgba(0,0,0,0.4)]">
                    <svg class="w-4 h-4 text-ocean-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" id="globalAdminSearch" oninput="handleGlobalSearch(this.value)" data-i18n-placeholder="search_global_placeholder" placeholder="Cari ID Pesanan, Pelanggan, Produk..." class="bg-transparent border-none outline-none text-sm text-ocean-text ml-2 w-full placeholder:text-ocean-muted/70">
                </div>
            </div>

            <!-- Theme Switcher (Single Toggle Button), Language Switcher (BM / BI), Date & Quick Store Button -->
            <div class="flex items-center gap-2 overflow-x-auto whitespace-nowrap hide-scrollbar pb-1 sm:pb-0">
                <!-- Satu Butang Suis Dark Mode / Light Mode -->
                <button type="button" id="themeToggleBtn" onclick="toggleAdminTheme()" class="flex items-center gap-1.5 bg-ocean-input hover:bg-ocean-border border border-ocean-border hover:border-[#38bdf8] px-3 py-1.5 rounded-lg text-xs font-bold text-ocean-text transition-all shrink-0 cursor-pointer shadow-sm" data-i18n-title="theme_toggle_title" title="Tukar Mod Gelap / Cerah">
                    <i id="themeToggleIcon" class="fa-solid fa-moon text-[#38bdf8]"></i>
                    <span id="themeToggleLabel" data-i18n="theme_dark_mode">Mod Gelap</span>
                </button>

                <!-- Language Switcher (BM / BI) -->
                <div class="flex items-center bg-ocean-input border border-ocean-border rounded-lg p-0.5 shrink-0 shadow-[inset_0_2px_4px_rgba(0,0,0,0.2)]" data-i18n-title="lang_switch_title" title="Tukar Bahasa">
                    <button type="button" id="langBtnBM" onclick="setAdminLanguage('bm')" class="px-2.5 py-1 rounded-md text-xs font-bold transition-all bg-ocean-primary text-white shadow-sm">
                        BM
                    </button>
                    <button type="button" id="langBtnBI" onclick="setAdminLanguage('bi')" class="px-2.5 py-1 rounded-md text-xs font-bold transition-all text-ocean-muted hover:text-ocean-text">
                        BI
                    </button>
                </div>

                <a href="index.php" class="flex items-center gap-1.5 bg-ocean-primary/15 border border-ocean-primary/40 px-3 py-1.5 rounded-lg text-xs sm:text-sm text-[#38bdf8] hover:bg-ocean-primary/25 transition-colors shrink-0 font-semibold">
                    <i class="fa-solid fa-up-right-from-square text-xs"></i>
                    <span data-i18n="btn_view_store">Lihat Kedai</span>
                </a>
                <!-- Date Filter -->
                <button class="hidden sm:flex items-center gap-2 bg-ocean-input border border-ocean-border px-3 py-1.5 rounded-lg text-sm text-ocean-text hover:bg-ocean-border transition-colors shrink-0 font-medium shadow-[inset_0_2px_4px_rgba(0,0,0,0.2)]">
                    <svg class="w-4 h-4 text-ocean-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    <span id="tarikhPenuh" class="hidden md:inline">Hari ini, ...</span>
                    <span id="tarikhPendek" class="md:hidden">...</span>
                    <svg class="w-4 h-4 text-ocean-muted/70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>
            </div>
        </header>

        <!-- Dashboard Content Container -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-6 flex flex-col justify-between">

            <!-- =========================================================================
                 SEKSYEN 1: PAPAN PEMUKA UTAMA (DASHBOARD)
                 ========================================================================= -->
            <div id="section-dashboard" class="admin-section active">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4 sm:mb-6">
                    <h1 class="text-xl sm:text-2xl font-bold text-ocean-text font-jakarta" data-i18n="dash_title">Ringkasan Papan Pemuka</h1>
                    <div class="flex items-center gap-2">
                        <?php if (hasAccess('manage_orders')): ?>
                        <button onclick="switchAdminSectionByName('orders')" class="px-3 py-1.5 rounded-lg bg-ocean-input border border-ocean-border hover:border-ocean-primary text-xs font-semibold text-ocean-text transition-colors">
                            <i class="fa-solid fa-list-check mr-1 text-[#38bdf8]"></i> <span data-i18n="btn_manage_orders">Urus Pesanan</span>
                        </button>
                        <?php endif; ?>
                        <?php if (hasAccess('manage_products')): ?>
                        <button onclick="switchAdminSectionByName('products')" class="px-3 py-1.5 rounded-lg bg-ocean-input border border-ocean-border hover:border-ocean-primary text-xs font-semibold text-ocean-text transition-colors">
                            <i class="fa-solid fa-box-open mr-1 text-[#38bdf8]"></i> <span data-i18n="btn_manage_products">Urus Produk</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 <?= hasAccess('view_cost') ? 'xl:grid-cols-3' : '' ?> gap-4 mb-6">
                    <!-- Total Jualan -->
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-5 relative overflow-hidden shadow-lg">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-ocean-primary/10 rounded-full -mr-10 -mt-10 blur-xl"></div>
                        <div class="flex justify-between items-start relative z-10">
                            <div>
                                <p class="text-sm font-medium text-ocean-text" data-i18n="stat_total_sales">Jumlah Jualan</p>
                                <p class="text-[11px] text-ocean-muted mt-0.5" data-i18n="stat_total_sales_sub">Keseluruhan Jualan</p>
                                <h3 id="statTotalSales" class="text-2xl sm:text-3xl font-bold text-ocean-text mt-2 font-jakarta">RM <?= number_format($totalSales, 2) ?></h3>
                            </div>
                        </div>
                    </div>

                    <?php if (hasAccess('view_cost')): ?>
                    <!-- Untung Bersih -->
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-5 relative overflow-hidden shadow-lg">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-emerald-600/10 rounded-full -mr-10 -mt-10 blur-xl"></div>
                        <div class="flex justify-between items-start relative z-10">
                            <div>
                                <p class="text-sm font-medium text-ocean-text" data-i18n="stat_net_profit">Keuntungan Bersih</p>
                                <p class="text-[11px] text-ocean-muted mt-0.5" data-i18n="stat_net_profit_sub">Jumlah Keuntungan (Jualan - Modal)</p>
                                <h3 id="statNetProfit" class="text-2xl sm:text-3xl font-bold text-emerald-400 mt-2 font-jakarta">RM <?= number_format($netProfit, 2) ?></h3>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Status Transaksi (5 Status) -->
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4 sm:p-5 shadow-lg flex flex-col justify-center">
                        <div class="mb-1">
                            <p class="text-sm font-medium text-ocean-text" data-i18n="stat_tx_status">Status Transaksi</p>
                        </div>
                        <p id="statTotalOrdersLabel" data-total-orders="<?= count($allOrders) ?>" class="text-[11px] text-ocean-muted mb-3">Jumlah Transaksi Keseluruhan (<?= count($allOrders) ?> Pesanan)</p>
                        <div class="grid grid-cols-5 gap-2 items-end">
                            <div class="text-center">
                                <span id="statCountSuccess" class="block text-[15px] sm:text-lg font-bold text-emerald-400"><?= $countSuccess ?></span>
                                <span class="text-[9px] sm:text-[10px] text-ocean-muted" data-i18n="status_success_short">Berjaya</span>
                            </div>
                            <div class="text-center">
                                <span id="statCountProcessing" class="block text-[15px] sm:text-lg font-bold text-yellow-400"><?= $countProcessing ?></span>
                                <span class="text-[9px] sm:text-[10px] text-ocean-muted" data-i18n="status_processing_short">Diproses</span>
                            </div>
                            <div class="text-center">
                                <span id="statCountPending" class="block text-[15px] sm:text-lg font-bold text-orange-400"><?= $countPending ?></span>
                                <span class="text-[9px] sm:text-[10px] text-ocean-muted" data-i18n="status_pending_short">Tertunda</span>
                            </div>
                            <div class="text-center">
                                <span id="statCountRefund" class="block text-[15px] sm:text-lg font-bold text-red-400"><?= $countRefund ?></span>
                                <span class="text-[9px] sm:text-[10px] text-ocean-muted" data-i18n="status_refund_short">Pulangan</span>
                            </div>
                            <div class="text-center">
                                <span id="statCountCancel" class="block text-[15px] sm:text-lg font-bold text-red-500"><?= $countCancel ?></span>
                                <span class="text-[9px] sm:text-[10px] text-ocean-muted" data-i18n="status_cancel_short">Batal</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart & Jualan Terkini Area -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                    <!-- Main Chart -->
                    <div class="lg:col-span-2 bg-ocean-panel border border-ocean-border rounded-xl p-4 sm:p-5 relative w-full shadow-lg">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="font-semibold text-ocean-text text-sm sm:text-base font-jakarta" data-i18n="chart_daily_title">Statistik Jualan Harian</h3>
                                <p class="text-[11px] sm:text-xs text-ocean-muted" data-i18n="chart_daily_sub">Graf Jualan Harian (7 Hari Terakhir)</p>
                            </div>
                        </div>
                        <div class="h-48 sm:h-64 w-full relative">
                            <canvas id="salesChart"></canvas>
                        </div>
                    </div>

                    <!-- Total Jualan Bulanan -->
                    <div class="lg:col-span-1 bg-ocean-panel border border-ocean-border rounded-xl p-4 sm:p-6 shadow-lg flex flex-col justify-center relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-ocean-primary/10 rounded-full -mr-10 -mt-10 blur-xl"></div>
                        <div class="relative z-10">
                            <div class="flex items-center justify-between gap-3 mb-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-ocean-primary/20 text-[#38bdf8] flex items-center justify-center border border-ocean-primary/30 shrink-0">
                                        <i class="fa-solid fa-chart-pie text-lg"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-semibold text-ocean-text text-sm sm:text-base font-jakarta" data-i18n="chart_monthly_title">Total Jualan Bulanan</h3>
                                        <p class="text-[10px] sm:text-[11px] text-ocean-muted" id="bulanTerkiniLabel">Memuatkan...</p>
                                    </div>
                                </div>
                                <!-- Dropdown Pilihan Bulan -->
                                <div class="shrink-0">
                                    <select id="dashMonthSelect" onchange="changeDashMonth(this.value)" class="bg-ocean-input border border-ocean-border hover:border-ocean-primary text-ocean-text text-xs rounded-lg px-2.5 py-1.5 outline-none font-medium cursor-pointer transition-colors shadow-sm focus:border-ocean-primary">
                                        <?php
                                        $availableMonths = [];
                                        $curYM = date('Y-m');
                                        foreach ($allOrders as $o) {
                                            if (!empty($o['created_at'])) {
                                                $ym = substr($o['created_at'], 0, 7);
                                                if ($ym && preg_match('/^\d{4}-\d{2}$/', $ym) && !in_array($ym, $availableMonths, true)) {
                                                    $availableMonths[] = $ym;
                                                }
                                            }
                                        }
                                        for ($m = 0; $m <= 11; $m++) {
                                            $ym = date('Y-m', strtotime("-{$m} months"));
                                            if (!in_array($ym, $availableMonths, true)) {
                                                $availableMonths[] = $ym;
                                            }
                                        }
                                        rsort($availableMonths);

                                        $monthNamesMalay = [
                                            '01' => 'Januari', '02' => 'Februari', '03' => 'Mac', '04' => 'April',
                                            '05' => 'Mei', '06' => 'Jun', '07' => 'Julai', '08' => 'Ogos',
                                            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Disember'
                                        ];

                                        foreach ($availableMonths as $ym):
                                            $ymParts = explode('-', $ym);
                                            $mNum = $ymParts[1] ?? '01';
                                            $yNum = $ymParts[0] ?? date('Y');
                                            $mName = $monthNamesMalay[$mNum] ?? date('F', strtotime("{$ym}-01"));
                                            $isCurrent = ($ym === $curYM);
                                            $optLabel = "{$mName} {$yNum}" . ($isCurrent ? ' (Semasa)' : '');
                                        ?>
                                            <option value="<?= htmlspecialchars($ym) ?>" <?= $isCurrent ? 'selected' : '' ?>><?= htmlspecialchars($optLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="mt-4">
                                <h2 id="dashMonthSalesAmount" class="text-3xl sm:text-4xl font-bold text-ocean-text font-jakarta">RM <?= number_format($monthSales, 2) ?></h2>
                                <div class="flex items-center gap-2 mt-3">
                                    <span id="dashMonthGrowthBadge" class="px-2 py-1 rounded-md <?= $growthPct >= 0 ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' ?> text-[10px] sm:text-xs font-medium flex items-center gap-1">
                                        <i id="dashMonthGrowthIcon" class="fa-solid <?= $growthPct >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' ?>"></i> 
                                        <span id="dashMonthGrowthText"><?= ($growthPct >= 0 ? '+' : '') . $growthPct ?>%</span>
                                    </span>
                                    <span id="dashMonthCompareLabel" class="text-[10px] sm:text-xs text-ocean-muted" data-i18n="from_last_month">dari bulan lepas</span>
                                </div>
                            </div>
                            <div class="mt-8">
                                <div class="flex justify-between items-center text-[10px] sm:text-[11px] mb-2">
                                    <span class="text-ocean-muted flex items-center gap-1.5">
                                        <span data-i18n="monthly_target_label">Sasaran Bulanan</span> 
                                        (<span id="dashMonthlyTargetText">RM <?= number_format($monthlyTarget, 0) ?></span>)
                                        <?php if ($isAdmin): ?>
                                        <button type="button" onclick="openEditMonthlyTargetModal()" class="text-[#38bdf8] hover:text-sky-300 p-1 hover:bg-ocean-input rounded transition-colors" data-i18n-title="edit_target_title" title="Edit Sasaran Bulanan">
                                            <i class="fa-solid fa-pen-to-square text-xs"></i>
                                        </button>
                                        <?php endif; ?>
                                    </span>
                                    <span id="dashTargetPercent" class="text-[#38bdf8] font-bold"><?= $targetPercent ?>%</span>
                                </div>
                                <div class="w-full bg-ocean-input rounded-full h-2.5 border border-ocean-border overflow-hidden">
                                    <div id="dashTargetProgressBar" class="bg-gradient-to-r from-ocean-secondary to-[#38bdf8] h-2.5 rounded-full transition-all duration-500" style="width: <?= max(2, $targetPercent) ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders Table -->
                <div class="bg-ocean-panel border border-ocean-border rounded-xl overflow-hidden mb-6 shadow-lg">
                    <div class="p-4 sm:p-5 border-b border-ocean-border flex justify-between items-center">
                        <h3 class="font-semibold text-ocean-text text-sm sm:text-base font-jakarta" data-i18n="recent_orders_title">Order Terkini</h3>
                        <?php if (hasAccess('manage_orders') || hasAccess('view_invoices')): ?>
                        <button onclick="switchAdminSectionByName('<?= hasAccess('manage_orders') ? 'orders' : 'invoices' ?>')" class="text-xs text-[#38bdf8] hover:underline font-medium">
                            <span data-i18n="btn_view_all">Lihat Semua</span> (<span id="recentOrdersTotalCount"><?= count($allOrders) ?></span>) <i class="fa-solid fa-arrow-right ml-1"></i>
                        </button>
                        <?php else: ?>
                        <span class="text-xs text-ocean-muted font-medium"><span data-i18n="total_colon">Jumlah:</span> <span id="recentOrdersTotalCount"><?= count($allOrders) ?></span></span>
                        <?php endif; ?>
                    </div>
                    <div class="overflow-x-auto w-full">
                        <table class="w-full text-left text-[11px] sm:text-sm whitespace-nowrap">
                            <thead class="bg-ocean-body/60 text-ocean-muted border-b border-ocean-border text-[10px] sm:text-xs uppercase font-semibold">
                                <tr>
                                    <th class="px-4 sm:px-6 py-3 sm:py-4" data-i18n="th_order_id">ID Pesanan</th>
                                    <th class="px-4 sm:px-6 py-3 sm:py-4" data-i18n="th_data">Data</th>
                                    <th class="px-4 sm:px-6 py-3 sm:py-4" data-i18n="th_product">Produk</th>
                                    <th class="px-4 sm:px-6 py-3 sm:py-4" data-i18n="th_sell_price">Harga Jualan</th>
                                    <?php if (hasAccess('view_cost')): ?>
                                    <th class="px-4 sm:px-6 py-3 sm:py-4" data-i18n="th_cost_price">Kos Modal</th>
                                    <?php endif; ?>
                                    <th class="px-4 sm:px-6 py-3 sm:py-4" data-i18n="th_quick_status">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ocean-border">
                                <?php if (empty($recentOrders)): ?>
                                <tr>
                                    <td colspan="<?= hasAccess('view_cost') ? 6 : 5 ?>" class="px-6 py-8 text-center text-ocean-muted" data-i18n="no_orders_yet">Tiada rekod pesanan lagi.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($recentOrders as $idx => $ro): 
                                    $normSt = normalizeStatusValue($ro['status'] ?? 'pending');
                                    $costVal = (float)($ro['cost_price'] ?? 0);
                                    if ($costVal <= 0) $costVal = round((float)$ro['price'] * 0.85, 2);
                                    $roInvoiceData = extractInvoiceOrderData($ro);
                                    $roThumbUrl = getAdminOrderProductThumb($ro['service_category'] ?? '', $ro['service_name'] ?? '');
                                ?>
                                <tr id="dash-order-row-<?= (int)$ro['id'] ?>" class="hover:bg-ocean-input/50 transition-colors">
                                    <td class="px-4 sm:px-6 py-3 sm:py-4 text-[#38bdf8] font-medium">
                                        <?php if (hasAccess('view_invoices') || hasAccess('manage_orders')): ?>
                                        <a href="invoice.php?invoice=<?= urlencode($ro['order_id']) ?>" target="_blank" class="hover:underline flex items-center gap-1.5" data-i18n-title="title_open_invoice" title="Buka Invois">
                                            <?= htmlspecialchars($ro['order_id']) ?>
                                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px] opacity-70"></i>
                                        </a>
                                        <?php else: ?>
                                        <span><?= htmlspecialchars($ro['order_id']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 sm:px-6 py-3 sm:py-4">
                                        <div class="text-ocean-text font-medium"><?= htmlspecialchars($roInvoiceData) ?></div>
                                        <div class="text-[9px] sm:text-[11px] text-ocean-muted"><?= htmlspecialchars($ro['customer_name'] ?: $ro['customer_phone']) ?></div>
                                    </td>
                                    <td class="px-4 sm:px-6 py-3 sm:py-4 text-ocean-text flex items-center gap-2.5">
                                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-ocean-input border border-ocean-border overflow-hidden shrink-0">
                                            <img src="<?= htmlspecialchars($roThumbUrl) ?>" class="w-full h-full object-cover" alt="Icon">
                                        </div>
                                        <div>
                                            <div class="font-semibold"><?= htmlspecialchars($ro['service_name']) ?></div>
                                            <div class="text-[10px] text-ocean-muted"><?php if (!empty($ro['service_category'])): ?><?= htmlspecialchars($ro['service_category']) ?><?php else: ?><span data-i18n="default_mlbb_cat">Servis Mobile Legends</span><?php endif; ?></div>
                                        </div>
                                    </td>
                                    <td id="dash-order-price-<?= (int)$ro['id'] ?>" class="px-4 sm:px-6 py-3 sm:py-4 text-ocean-text font-medium">RM <?= number_format((float)$ro['price'], 2) ?></td>
                                    <?php if (hasAccess('view_cost')): ?>
                                    <td id="dash-order-cost-<?= (int)$ro['id'] ?>" class="px-4 sm:px-6 py-3 sm:py-4 text-ocean-muted">RM <?= number_format($costVal, 2) ?></td>
                                    <?php endif; ?>
                                    <td class="px-4 sm:px-6 py-3 sm:py-4">
                                        <span id="dash-order-badge-<?= (int)$ro['id'] ?>" data-status="<?= htmlspecialchars($normSt) ?>"><?= getAdminOrderBadgeHtml($ro['status'] ?? 'pending') ?></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- =========================================================================
                 SEKSYEN 2: TRANSAKSI / SENARAI PESANAN PENUH
                 ========================================================================= -->
            <?php if (hasAccess('manage_orders')): ?>
            <div id="section-orders" class="admin-section">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-ocean-text font-jakarta" data-i18n="orders_title">Pengurusan Transaksi & Pesanan</h1>
                        <p class="text-xs text-ocean-muted mt-1" data-i18n="orders_subtitle">Ubah harga, kos modal atau status pesanan di sini — ia akan dikemas kini secara langsung (live) pada jadual, statistik & fail Excel.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="exportOrdersToExcel()" class="flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs sm:text-sm font-semibold px-3.5 py-2 rounded-lg transition-colors shadow-md shrink-0" data-i18n-title="btn_download_excel_title" title="Muat Turun Senarai Transaksi ke Excel (.xls)">
                            <i class="fa-solid fa-file-excel"></i>
                            <span data-i18n="btn_download_excel">Download Excel</span>
                        </button>
                        <select id="orderStatusFilter" onchange="filterOrdersTable()" class="bg-ocean-input border border-ocean-border text-ocean-text text-xs sm:text-sm rounded-lg px-3 py-2 outline-none focus:border-ocean-primary">
                            <option value="all" id="filterOptAll">Semua Status (<?= count($allOrders) ?>)</option>
                            <option value="pending" id="filterOptPending">Tertunda / Pending (<?= $countPending ?>)</option>
                            <option value="processing" id="filterOptProcessing">Sedang Diproses (<?= $countProcessing ?>)</option>
                            <option value="success" id="filterOptSuccess">Berjaya / Success (<?= $countSuccess ?>)</option>
                            <option value="refund" id="filterOptRefund">Dipulangkan / Refund (<?= $countRefund ?>)</option>
                            <option value="cancel" id="filterOptCancel">Dibatalkan / Cancel (<?= $countCancel ?>)</option>
                        </select>
                        <input type="text" id="orderTableSearch" oninput="filterOrdersTable()" data-i18n-placeholder="orders_search_placeholder" placeholder="Cari No. Invois / Telefon / Nama..." class="bg-ocean-input border border-ocean-border text-ocean-text text-xs sm:text-sm rounded-lg px-3 py-2 outline-none focus:border-ocean-primary w-56">
                    </div>
                </div>

                <div class="bg-ocean-panel border border-ocean-border rounded-xl overflow-hidden mb-6 shadow-lg">
                    <div class="overflow-x-auto w-full">
                        <table class="w-full text-left text-[11px] sm:text-sm whitespace-nowrap" id="fullOrdersTable">
                            <thead class="bg-ocean-body/60 text-ocean-muted border-b border-ocean-border text-[10px] sm:text-xs uppercase font-semibold">
                                <tr>
                                    <th class="px-4 py-3.5" data-i18n="th_invoice_date">No. Invois & Tarikh</th>
                                    <th class="px-4 py-3.5" data-i18n="th_customer_wa">Pelanggan & WhatsApp</th>
                                    <th class="px-4 py-3.5" data-i18n="th_product_data">Produk & Data</th>
                                    <th class="px-4 py-3.5" data-i18n="th_sell_price_rm">Harga Jualan (RM)</th>
                                    <?php if (hasAccess('view_cost')): ?>
                                    <th class="px-4 py-3.5" data-i18n="th_cost_price_rm">Kos Modal (RM)</th>
                                    <?php endif; ?>
                                    <th class="px-4 py-3.5" data-i18n="th_order_status">Status Pesanan</th>
                                    <th class="px-4 py-3.5 text-right" data-i18n="th_actions">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ocean-border">
                                <?php if (empty($allOrders)): ?>
                                <tr>
                                    <td colspan="<?= hasAccess('view_cost') ? 7 : 6 ?>" class="px-6 py-8 text-center text-ocean-muted" data-i18n="no_orders_db">Tiada rekod pesanan ditemui dalam pangkalan data.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($allOrders as $ord):
                                    $normSt = normalizeStatusValue($ord['status'] ?? 'pending');
                                    $isOrderPaid = azzstoreIsOrderPaymentPaid($ord);
                                    $gwStLower = strtolower(trim((string)($ord['gateway_status'] ?? '')));
                                    $costVal = (float)($ord['cost_price'] ?? 0);
                                    if ($costVal <= 0) $costVal = round((float)$ord['price'] * 0.85, 2);
                                    $invoiceOrderData = extractInvoiceOrderData($ord);
                                    $decryptedOrdNotes = azzstoreDecryptSecret((string)($ord['notes'] ?? ''));
                                    $ordThumbUrl = getAdminOrderProductThumb($ord['service_category'] ?? '', $ord['service_name'] ?? '');
                                    $searchBlob = strtolower($ord['order_id'] . ' ' . $ord['customer_name'] . ' ' . $ord['customer_phone'] . ' ' . $ord['service_name'] . ' ' . $invoiceOrderData . ' ' . ($ord['user_game_id'] ?? '') . ' ' . $decryptedOrdNotes);
                                ?>
                                <tr id="order-row-<?= (int)$ord['id'] ?>"
                                    class="order-row hover:bg-ocean-input/50 transition-colors"
                                    data-order-id="<?= (int)$ord['id'] ?>"
                                    data-status="<?= $normSt ?>"
                                    data-invoice="<?= htmlspecialchars($ord['order_id']) ?>"
                                    data-date="<?= htmlspecialchars($ord['created_at']) ?>"
                                    data-customer="<?= htmlspecialchars($ord['customer_name']) ?>"
                                    data-phone="<?= htmlspecialchars($ord['customer_phone']) ?>"
                                    data-product="<?= htmlspecialchars($ord['service_name']) ?>"
                                    data-orderdata="<?= htmlspecialchars($invoiceOrderData) ?>"
                                    data-payment="<?= htmlspecialchars($ord['payment_method'] ?? '') ?>"
                                    data-search="<?= htmlspecialchars($searchBlob) ?>">
                                    <td class="px-4 py-3.5">
                                        <a href="invoice.php?invoice=<?= urlencode($ord['order_id']) ?>" target="_blank" class="text-[#38bdf8] font-bold hover:underline flex items-center gap-1">
                                            <?= htmlspecialchars($ord['order_id']) ?>
                                            <i class="fa-solid fa-up-right-from-square text-[10px]"></i>
                                        </a>
                                        <div class="text-[11px] text-ocean-muted mt-0.5"><?= htmlspecialchars($ord['created_at']) ?></div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="text-ocean-text font-semibold"><?= htmlspecialchars($ord['customer_name']) ?></div>
                                        <div class="text-[11px] text-ocean-muted flex items-center gap-2 mt-0.5">
                                            <span><?= htmlspecialchars($ord['customer_phone']) ?></span>
                                            <?php if (!empty($ord['customer_phone'])): 
                                                $cleanWa = preg_replace('/[^0-9]/', '', $ord['customer_phone']);
                                                if (str_starts_with($cleanWa, '0')) $cleanWa = '6' . $cleanWa;
                                            ?>
                                            <a href="https://wa.me/<?= htmlspecialchars($cleanWa) ?>" target="_blank" class="text-emerald-400 hover:text-emerald-300" data-i18n-title="title_whatsapp_cust" title="WhatsApp Pelanggan">
                                                <i class="fa-brands fa-whatsapp"></i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-start gap-2.5">
                                            <img src="<?= htmlspecialchars($ordThumbUrl) ?>" alt="Produk" class="w-9 h-9 rounded-lg object-cover border border-ocean-border shrink-0 mt-0.5">
                                            <div>
                                                <div class="text-ocean-text font-semibold"><?= htmlspecialchars($ord['service_name']) ?></div>
                                                <div class="text-[11px] text-ocean-text font-medium mt-0.5"><?= htmlspecialchars($invoiceOrderData) ?></div>
                                                <div class="text-[10px] text-[#38bdf8] mt-0.5 flex flex-wrap items-center gap-1.5">
                                                    <span><?= htmlspecialchars($ord['payment_method'] ?? '') ?></span>
                                                    <?php if ($isOrderPaid): ?>
                                                        <span class="text-emerald-400 font-semibold">(Berjaya)</span>
                                                    <?php elseif ($gwStLower === 'expired' || $normSt === 'cancel'): ?>
                                                        <span class="text-red-500 font-semibold">(Batal / Tamat Tempoh)</span>
                                                    <?php else: ?>
                                                        <span class="text-amber-500 font-semibold">(Belum Bayar)</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <input type="number" step="0.01" id="order-price-<?= (int)$ord['id'] ?>" value="<?= number_format((float)$ord['price'], 2, '.', '') ?>" oninput="recalculateLiveOrderStats(<?= (int)$ord['id'] ?>)" onchange="saveOrderRow(<?= (int)$ord['id'] ?>, true)" class="w-24 bg-ocean-input border border-ocean-border rounded-lg px-2.5 py-1 text-ocean-text text-xs focus:border-ocean-primary outline-none">
                                    </td>
                                    <?php if (hasAccess('view_cost')): ?>
                                    <td class="px-4 py-3.5">
                                        <input type="number" step="0.01" id="order-cost-<?= (int)$ord['id'] ?>" value="<?= number_format($costVal, 2, '.', '') ?>" oninput="recalculateLiveOrderStats(<?= (int)$ord['id'] ?>)" onchange="saveOrderRow(<?= (int)$ord['id'] ?>, true)" class="w-24 bg-ocean-input border border-ocean-border rounded-lg px-2.5 py-1 text-ocean-muted text-xs focus:border-ocean-primary outline-none">
                                    </td>
                                    <?php endif; ?>
                                    <td class="px-4 py-3.5">
                                        <select id="order-status-<?= (int)$ord['id'] ?>" data-payment-paid="<?= $isOrderPaid ? '1' : '0' ?>" data-prev-status="<?= htmlspecialchars($normSt) ?>" onchange="saveOrderRow(<?= (int)$ord['id'] ?>, true)" class="bg-ocean-input border border-ocean-border text-ocean-text text-xs rounded-lg px-2.5 py-1.5 outline-none focus:border-ocean-primary">
                                            <option value="pending" data-i18n="opt_status_pending" <?= $normSt === 'pending' ? 'selected' : '' ?>>Tertunda</option>
                                            <option value="processing" data-i18n="opt_status_processing" <?= $normSt === 'processing' ? 'selected' : '' ?> <?= !$isOrderPaid ? 'disabled' : '' ?>>Sedang Diproses<?= !$isOrderPaid ? ' 🔒' : '' ?></option>
                                            <option value="success" data-i18n="opt_status_success" <?= $normSt === 'success' ? 'selected' : '' ?> <?= !$isOrderPaid ? 'disabled' : '' ?>>Berjaya<?= !$isOrderPaid ? ' 🔒' : '' ?></option>
                                            <option value="refund" data-i18n="opt_status_refund" <?= $normSt === 'refund' ? 'selected' : '' ?> <?= !$isOrderPaid ? 'disabled' : '' ?>>Dipulangkan<?= !$isOrderPaid ? ' 🔒' : '' ?></option>
                                            <option value="cancel" data-i18n="opt_status_cancel" <?= $normSt === 'cancel' ? 'selected' : '' ?>>Dibatalkan</option>
                                        </select>
                                    </td>
                                    <td class="px-4 py-3.5 text-right space-x-1.5">
                                        <button onclick="saveOrderRow(<?= (int)$ord['id'] ?>)" class="px-3 py-1.5 rounded-lg bg-ocean-primary hover:bg-ocean-secondary text-white text-xs font-semibold transition-colors" data-i18n-title="title_save_changes" title="Simpan Perubahan">
                                            <i class="fa-solid fa-floppy-disk mr-1"></i> <span data-i18n="btn_save">Simpan</span>
                                        </button>
                                        <a href="invoice.php?invoice=<?= urlencode($ord['order_id']) ?>" target="_blank" class="inline-block px-2.5 py-1.5 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-[#38bdf8] text-xs" data-i18n-title="title_view_invoice" title="Lihat Invois">
                                            <i class="fa-solid fa-file-invoice"></i>
                                        </a>
                                        <?php if (hasAccess('delete_records')): ?>
                                        <button onclick="deleteOrderRow(<?= (int)$ord['id'] ?>)" class="px-2.5 py-1.5 rounded-lg bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs" data-i18n-title="title_delete_order" title="Padam Pesanan">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- =========================================================================
                 SEKSYEN: PENGURUSAN INVOIS (FINANCE -> INVOICES)
                 ========================================================================= -->
            <?php if (hasAccess('view_invoices')): ?>
            <div id="section-invoices" class="admin-section">
                <!-- Header & Tindakan Cepat -->
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-ocean-text font-jakarta" data-i18n="invoices_title">Pengurusan Invois Pelanggan</h1>
                        <p class="text-xs text-ocean-muted mt-1" data-i18n="invoices_subtitle">Semak status dan carian terperinci invois rasmi bagi setiap transaksi pelanggan.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Penapis Status Invois -->
                        <select id="invoiceStatusFilter" onchange="filterInvoicesTable()" class="bg-ocean-input border border-ocean-border text-ocean-text text-xs sm:text-sm rounded-lg px-3 py-2 outline-none focus:border-ocean-primary cursor-pointer">
                            <option value="all">Semua Status (<?= count($allOrders) ?>)</option>
                            <option value="success">Invois Selesai / Berjaya (<?= $countSuccess ?>)</option>
                            <option value="pending">Invois Belum Bayar / Tertunda (<?= $countPending ?>)</option>
                            <option value="processing">Sedang Diproses (<?= $countProcessing ?>)</option>
                            <option value="refund">Dipulangkan / Refund (<?= $countRefund ?>)</option>
                            <option value="cancel">Dibatalkan (<?= $countCancel ?>)</option>
                        </select>
                        <!-- Kotak Carian Invois -->
                        <div class="relative w-56 sm:w-64">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-ocean-muted text-xs pointer-events-none"></i>
                            <input type="text" id="invoiceTableSearch" oninput="filterInvoicesTable()" data-i18n-placeholder="invoices_search_placeholder" placeholder="Cari No. Invois / Pelanggan..." class="w-full bg-ocean-input border border-ocean-border text-ocean-text text-xs sm:text-sm rounded-lg pl-8 pr-3 py-2 outline-none focus:border-ocean-primary">
                        </div>
                    </div>
                </div>

                <!-- Kad Jadual Senarai Invois -->
                <div class="bg-ocean-panel border border-ocean-border rounded-xl overflow-hidden mb-6 shadow-lg">
                    <div class="p-4 border-b border-ocean-border flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-bold text-ocean-text text-sm sm:text-base font-jakarta" data-i18n="invoices_list_heading">Senarai Invois Rasmi Pelanggan</h3>
                    </div>

                    <div class="overflow-x-auto w-full">
                        <table class="w-full text-left text-xs sm:text-sm whitespace-nowrap" id="fullInvoicesTable">
                            <thead class="bg-ocean-body/60 text-ocean-muted border-b border-ocean-border text-[10px] sm:text-xs uppercase font-semibold">
                                <tr>
                                    <th class="px-4 py-3.5" data-i18n="th_invoice_date">No. Invois & Tarikh</th>
                                    <th class="px-4 py-3.5" data-i18n="th_inv_cust">Maklumat Pelanggan</th>
                                    <th class="px-4 py-3.5" data-i18n="th_inv_service">Servis & Butiran Data</th>
                                    <th class="px-4 py-3.5" data-i18n="th_inv_total">Jumlah (RM)</th>
                                    <th class="px-4 py-3.5" data-i18n="th_inv_method">Kaedah Bayaran</th>
                                    <th class="px-4 py-3.5" data-i18n="th_inv_status">Status Invois</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ocean-border">
                                <?php if (empty($allOrders)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-ocean-muted" data-i18n="no_invoices_db">Tiada rekod invois ditemui dalam pangkalan data.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($allOrders as $inv):
                                    $invNormSt = normalizeStatusValue($inv['status'] ?? 'pending');
                                    $invData = extractInvoiceOrderData($inv);
                                    $invThumb = getAdminOrderProductThumb($inv['service_category'] ?? '', $inv['service_name'] ?? '');
                                    $cleanPhone = preg_replace('/[^0-9]/', '', (string)$inv['customer_phone']);
                                    if (str_starts_with($cleanPhone, '0')) {
                                        $cleanPhone = '60' . substr($cleanPhone, 1);
                                    }
                                    $searchBlob = strtolower($inv['order_id'] . ' ' . $inv['customer_name'] . ' ' . $inv['customer_phone'] . ' ' . $inv['service_name'] . ' ' . $invData . ' ' . ($inv['payment_method'] ?? ''));
                                ?>
                                <tr id="invoice-row-<?= (int)$inv['id'] ?>"
                                    class="invoice-table-row hover:bg-ocean-input/40 transition-colors"
                                    data-invoice="<?= htmlspecialchars($inv['order_id']) ?>"
                                    data-status="<?= htmlspecialchars($invNormSt) ?>"
                                    data-search="<?= htmlspecialchars($searchBlob) ?>">
                                    <!-- No. Invois & Tarikh -->
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-2">
                                            <a href="invoice.php?invoice=<?= urlencode($inv['order_id']) ?>" target="_blank" class="font-bold text-[#38bdf8] hover:underline flex items-center gap-1.5" data-i18n-title="title_open_invoice" title="Buka Halaman Invois">
                                                <span><?= htmlspecialchars($inv['order_id']) ?></span>
                                                <i class="fa-solid fa-up-right-from-square text-[10px]"></i>
                                            </a>
                                        </div>
                                        <div class="text-[11px] text-ocean-muted mt-0.5 flex items-center gap-1">
                                            <i class="fa-regular fa-clock text-[10px]"></i>
                                            <?= htmlspecialchars(date('d M Y, H:i', strtotime($inv['created_at'] ?? 'now'))) ?>
                                        </div>
                                    </td>

                                    <!-- Pelanggan & WhatsApp -->
                                    <td class="px-4 py-3.5">
                                        <div class="font-semibold text-ocean-text"><?php if (!empty($inv['customer_name'])): ?><?= htmlspecialchars($inv['customer_name']) ?><?php else: ?><span data-i18n="guest_customer">Pelanggan Tetamu</span><?php endif; ?></div>
                                        <?php if (!empty($inv['customer_phone'])): ?>
                                        <a href="https://wa.me/<?= htmlspecialchars($cleanPhone) ?>" target="_blank" class="text-[11px] text-emerald-400 hover:underline flex items-center gap-1 mt-0.5">
                                            <i class="fa-brands fa-whatsapp text-xs"></i>
                                            <?= htmlspecialchars($inv['customer_phone']) ?>
                                        </a>
                                        <?php else: ?>
                                        <div class="text-[11px] text-ocean-muted">-</div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Servis & Data -->
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-2.5">
                                            <img src="<?= htmlspecialchars($invThumb) ?>" alt="Prod" class="w-8 h-8 rounded-lg object-cover border border-ocean-border shrink-0">
                                            <div>
                                                <div class="font-semibold text-ocean-text text-xs sm:text-sm"><?= htmlspecialchars($inv['service_name']) ?></div>
                                                <div class="text-[11px] text-ocean-muted"><?= htmlspecialchars($invData) ?></div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Jumlah Bayaran (RM) -->
                                    <td class="px-4 py-3.5 font-bold text-emerald-400 font-jakarta text-sm">
                                        RM <?= number_format((float)$inv['price'], 2) ?>
                                    </td>

                                    <!-- Kaedah Bayaran -->
                                    <td class="px-4 py-3.5">
                                        <span class="px-2 py-1 rounded bg-ocean-input border border-ocean-border text-ocean-text text-xs font-medium">
                                            <i class="fa-solid fa-credit-card mr-1 text-[#38bdf8] text-[10px]"></i>
                                            <?= htmlspecialchars($inv['payment_method'] ?: 'Touch \'n Go') ?>
                                        </span>
                                    </td>

                                    <!-- Status Invois -->
                                    <td class="px-4 py-3.5">
                                        <span id="invoice-badge-<?= (int)$inv['id'] ?>">
                                            <?= getAdminOrderBadgeHtml($inv['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- =========================================================================
                 SEKSYEN 2B: PENGURUSAN RESIT RASMI (RECEIPTS - PESANAN SELESAI / SUCCESS)
                 ========================================================================= -->
            <div id="section-receipts" class="admin-section">
                <!-- Header & Tindakan Cepat -->
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-ocean-text font-jakarta" data-i18n="receipts_title">Pengurusan Resit Rasmi (Receipts)</h1>
                        <p class="text-xs text-ocean-muted mt-1" data-i18n="receipts_subtitle">Senarai semua pesanan yang telah selesai dan berjaya dibayar (Success / Completed).</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Kotak Carian Resit -->
                        <div class="relative w-56 sm:w-64">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-ocean-muted text-xs pointer-events-none"></i>
                            <input type="text" id="receiptsTableSearch" oninput="filterReceiptsTable()" data-i18n-placeholder="receipts_search_placeholder" placeholder="Cari No. Resit / Pelanggan..." class="w-full bg-ocean-input border border-ocean-border text-ocean-text text-xs sm:text-sm rounded-lg pl-8 pr-3 py-2 outline-none focus:border-ocean-primary">
                        </div>
                    </div>
                </div>

                <!-- Kad Jadual Senarai Resit -->
                <div class="bg-ocean-panel border border-ocean-border rounded-xl overflow-hidden mb-6 shadow-lg">
                    <div class="p-4 border-b border-ocean-border flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-bold text-ocean-text text-sm sm:text-base font-jakarta" data-i18n="receipts_list_heading">Senarai Resit Rasmi Pelanggan</h3>
                    </div>

                    <div class="overflow-x-auto w-full">
                        <table class="w-full text-left text-xs sm:text-sm whitespace-nowrap" id="fullReceiptsTable">
                            <thead class="bg-ocean-body/60 text-ocean-muted border-b border-ocean-border text-[10px] sm:text-xs uppercase font-semibold">
                                <tr>
                                    <th class="px-4 py-3.5" data-i18n="th_rec_no">No. Resit & Tarikh</th>
                                    <th class="px-4 py-3.5" data-i18n="th_inv_cust">Maklumat Pelanggan</th>
                                    <th class="px-4 py-3.5" data-i18n="th_inv_service">Servis & Butiran Data</th>
                                    <th class="px-4 py-3.5" data-i18n="th_rec_paid">Jumlah Dibayar (RM)</th>
                                    <th class="px-4 py-3.5" data-i18n="th_inv_method">Kaedah Bayaran</th>
                                    <th class="px-4 py-3.5" data-i18n="th_rec_status">Status Resit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ocean-border">
                                <?php
                                $successOrders = array_filter($allOrders, function($o) {
                                    $st = strtolower(trim($o['status'] ?? 'pending'));
                                    return ($st === 'completed' || $st === 'success');
                                });
                                ?>
                                <?php if (empty($successOrders)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-ocean-muted" data-i18n="no_receipts_db">Tiada rekod resit pesanan selesai ditemui.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($successOrders as $rec):
                                    $recData = extractInvoiceOrderData($rec);
                                    $recThumb = getAdminOrderProductThumb($rec['service_category'] ?? '', $rec['service_name'] ?? '');
                                    $cleanPhoneRec = preg_replace('/[^0-9]/', '', (string)$rec['customer_phone']);
                                    if (str_starts_with($cleanPhoneRec, '0')) {
                                        $cleanPhoneRec = '60' . substr($cleanPhoneRec, 1);
                                    }
                                    $searchBlobRec = strtolower($rec['order_id'] . ' ' . $rec['customer_name'] . ' ' . $rec['customer_phone'] . ' ' . $rec['service_name'] . ' ' . $recData . ' ' . ($rec['payment_method'] ?? ''));
                                ?>
                                <tr id="receipt-row-<?= (int)$rec['id'] ?>"
                                    class="receipt-table-row hover:bg-ocean-input/40 transition-colors"
                                    data-receipt="<?= htmlspecialchars($rec['order_id']) ?>"
                                    data-search="<?= htmlspecialchars($searchBlobRec) ?>">
                                    <!-- No. Resit & Tarikh -->
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-2">
                                            <a href="invoice.php?invoice=<?= urlencode($rec['order_id']) ?>" target="_blank" class="font-bold text-[#38bdf8] hover:underline flex items-center gap-1.5" data-i18n-title="title_open_receipt" title="Buka Resit Rasmi">
                                                <span><?= htmlspecialchars($rec['order_id']) ?></span>
                                                <i class="fa-solid fa-up-right-from-square text-[10px]"></i>
                                            </a>
                                        </div>
                                        <div class="text-[11px] text-ocean-muted mt-0.5 flex items-center gap-1">
                                            <i class="fa-regular fa-clock text-[10px]"></i>
                                            <?= htmlspecialchars(date('d M Y, H:i', strtotime($rec['created_at'] ?? 'now'))) ?>
                                        </div>
                                    </td>

                                    <!-- Pelanggan & WhatsApp -->
                                    <td class="px-4 py-3.5">
                                        <div class="font-semibold text-ocean-text"><?php if (!empty($rec['customer_name'])): ?><?= htmlspecialchars($rec['customer_name']) ?><?php else: ?><span data-i18n="guest_customer">Pelanggan Tetamu</span><?php endif; ?></div>
                                        <?php if (!empty($rec['customer_phone'])): ?>
                                        <a href="https://wa.me/<?= htmlspecialchars($cleanPhoneRec) ?>" target="_blank" class="text-[11px] text-emerald-400 hover:underline flex items-center gap-1 mt-0.5">
                                            <i class="fa-brands fa-whatsapp text-xs"></i>
                                            <?= htmlspecialchars($rec['customer_phone']) ?>
                                        </a>
                                        <?php else: ?>
                                        <div class="text-[11px] text-ocean-muted">-</div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Servis & Data -->
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-2.5">
                                            <img src="<?= htmlspecialchars($recThumb) ?>" alt="Prod" class="w-8 h-8 rounded-lg object-cover border border-ocean-border shrink-0">
                                            <div>
                                                <div class="font-semibold text-ocean-text text-xs sm:text-sm"><?= htmlspecialchars($rec['service_name']) ?></div>
                                                <div class="text-[11px] text-ocean-muted"><?= htmlspecialchars($recData) ?></div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Jumlah Bayaran (RM) -->
                                    <td class="px-4 py-3.5 font-bold text-emerald-400 font-jakarta text-sm">
                                        RM <?= number_format((float)$rec['price'], 2) ?>
                                    </td>

                                    <!-- Kaedah Bayaran -->
                                    <td class="px-4 py-3.5">
                                        <span class="px-2 py-1 rounded bg-ocean-input border border-ocean-border text-ocean-text text-xs font-medium">
                                            <i class="fa-solid fa-credit-card mr-1 text-[#38bdf8] text-[10px]"></i>
                                            <?= htmlspecialchars($rec['payment_method'] ?: 'Touch \'n Go') ?>
                                        </span>
                                    </td>

                                    <!-- Status Resit -->
                                    <td class="px-4 py-3.5">
                                        <span class="px-2.5 py-1 rounded-md bg-emerald-500 text-white text-[10px] sm:text-xs border border-emerald-600 font-semibold" data-i18n="status_done_badge">Selesai</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- =========================================================================
                 SEKSYEN 3: PENGURUSAN PRODUK (PAKEJ HARGA, FLASH SALE & KATALOG HOMEPAGE)
                 ========================================================================= -->
            <?php if (hasAccess('manage_products')): ?>
            <div id="section-products" class="admin-section">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div>
                        <h1 id="productsSectionHeading" class="text-xl sm:text-2xl font-bold text-ocean-text font-jakarta" data-i18n="products_title">Harga Produk</h1>
                        <p id="productsSectionSubheading" class="text-xs text-ocean-muted mt-1" data-i18n="products_subtitle">Tambah, ubah harga jualan, atau sunting pakej bagi halaman Starlight & Joki Rank.</p>
                    </div>
                </div>

                <!-- SUB-TAB 3A: PAKEJ HARGA STARLIGHT & JOKI RANK -->
                <div id="prod-tab-packages" class="prod-subtab-content">
                    <!-- Borang Tambah / Edit Pakej (Tersembunyi Secara Default, Muncul Bila Tekan Edit) -->
                    <div id="packageFormCard" class="hidden max-w-2xl mx-auto bg-ocean-panel border border-ocean-primary ring-1 ring-ocean-primary/40 rounded-xl p-6 shadow-xl mb-6 transition-all">
                        <div class="flex items-center justify-between gap-2 mb-5 pb-3 border-b border-ocean-border">
                            <h3 class="font-bold text-ocean-text text-base sm:text-lg font-jakarta flex items-center gap-2" id="pkgFormTitle">
                                <i class="fa-solid fa-pen-to-square text-[#38bdf8]"></i> <span data-i18n="pkg_form_title_edit">Edit Pakej Servis</span>
                            </h3>
                            <button type="button" onclick="closePackageForm()" class="px-3 py-1.5 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-ocean-muted hover:text-ocean-text text-xs font-semibold cursor-pointer flex items-center gap-1.5">
                                <i class="fa-solid fa-arrow-left"></i> <span data-i18n="btn_back_to_list">Kembali ke Senarai</span>
                            </button>
                        </div>
                        <form id="packageForm" onsubmit="submitPackageForm(event)" class="space-y-4">
                            <input type="hidden" id="pkg_id" value="0">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="pkg_cat_label">Kategori / Halaman Produk</label>
                                    <select id="pkg_page_slug" onchange="updatePackageSubCategorySuggestions(this.value)" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                    <option value="starlight" data-i18n="pkg_opt_starlight">Kad Starlight (starlight.php)</option>
                                    <option value="joki-rank" data-i18n="pkg_opt_joki">Joki Rank MLBB (joki-rank.php)</option>
                                    <option value="jasa-profile" data-i18n="pkg_opt_jasa_profile">Jasa Profile MLBB (jasa-profile.php)</option>
                                    <option value="gift-charisma" data-i18n="pkg_opt_gift_charisma">Gift Charisma MLBB (gift-charisma.php)</option>
                                    <option value="sewa-squad" data-i18n="pkg_opt_sewa_squad">Sewa Squad Verified MLBB (sewa-squad.php)</option>
                                    <option value="gift-skin" data-i18n="pkg_opt_gift_skin">Jasa Gift Skin MLBB (gift-skin.php)</option>
                                    <option value="joki-skin-limited" data-i18n="pkg_opt_joki_skin_limited">Joki Skin &amp; Item Limited (joki-skin-limited.php)</option>
                                    <option value="kode-redeem" data-i18n="pkg_opt_kode_redeem">Kode Redeem MLBB (kode-redeem.php)</option>
                                    <option value="gift-item" data-i18n="pkg_opt_gift_item">Gift Item MLBB (gift-item.php)</option>
                                    <option value="room-tournament" data-i18n="pkg_opt_room_tournament">Room Tournament MLBB (room-tournament.php)</option>
                                    <option value="joki-rising" data-i18n="pkg_opt_joki_rising">Joki Rising MLBB (joki-rising.php)</option>
                                    <option value="joki-classic" data-i18n="pkg_opt_joki_classic">Joki Classic MLBB (joki-classic.php)</option>
                                    <option value="via-login" data-i18n="pkg_opt_via_login">Topup Via Login MLBB (via-login.php)</option>
                                    <option value="jasa-callback" data-i18n="pkg_opt_jasa_callback">Jasa Callback MLBB (jasa-callback.php)</option>
                                    <option value="diamond-mobile-legends-via-id-server" data-i18n="pkg_opt_diamond_id_server">Diamond MLBB Via ID &amp; Server (diamond-mobile-legends-via-id-server.php)</option>
                                </select>
                                </div>
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block text-xs text-ocean-muted">Option / Sub-Kategori <span class="text-[10px] opacity-75">(Kosong = Auto)</span></label>
                                        <button type="button" onclick="startNewPackageOption()" class="text-[11px] font-semibold text-[#38bdf8] hover:underline cursor-pointer">
                                            <i class="fa-solid fa-plus mr-0.5"></i> Add Baru
                                        </button>
                                    </div>
                                    <input type="text" id="pkg_sub_category" list="pkgSubCategorySuggestions" oninput="syncSubCategoryIconFromExisting(this.value)" placeholder="cth: Love Album / Pre Order / Collector" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                    <datalist id="pkgSubCategorySuggestions"></datalist>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1">Ikon / Gambar Option <span class="text-[10px] opacity-75">(URL / Kelas FA, pilihan)</span></label>
                                    <input type="text" id="pkg_sub_category_icon" oninput="previewPackageSubCategoryIcon(this.value)" placeholder="cth: https://... atau fa-solid fa-crown" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1">Atau Muat Naik Gambar / GIF Option</label>
                                    <div class="flex items-center gap-2">
                                        <input type="file" id="pkg_sub_category_icon_file" accept="image/*" onchange="previewPackageSubCategoryFile(this)" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-2.5 py-2 text-xs text-ocean-text file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-sky-500/15 file:text-[#38bdf8] cursor-pointer">
                                        <div id="pkgSubCatIconPreview" class="w-9 h-9 rounded-lg bg-ocean-input border border-ocean-border flex items-center justify-center shrink-0 overflow-hidden text-[#38bdf8] text-sm">
                                            <i class="fa-solid fa-tags opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="pkg_title_label">Nama Penuh Pakej (Data Pesanan)</label>
                                    <input type="text" id="pkg_title" data-i18n-placeholder="pkg_title_ph" placeholder="cth: Starlight Card Basic / Epic / Star" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="pkg_display_label">Tajuk Paparan Kad</label>
                                    <input type="text" id="pkg_display_title" data-i18n-placeholder="pkg_title_ph" placeholder="cth: Starlight Card Basic / Epic / Star" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 <?= hasAccess('view_cost') ? 'sm:grid-cols-4' : 'sm:grid-cols-3' ?> gap-3">
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="pkg_price_label">Harga Jual (RM)</label>
                                    <input type="number" step="0.01" id="pkg_price" placeholder="12.00" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                                <div>
                                    <label class="block text-xs text-red-400 font-semibold mb-1" data-i18n="pkg_orig_price_label">Harga Asal (RM)</label>
                                    <input type="number" step="0.01" id="pkg_original_price" placeholder="20.00" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-red-400 font-semibold outline-none focus:border-red-400">
                                </div>
                                <?php if (hasAccess('view_cost')): ?>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="pkg_cost_label">Kos Modal (RM)</label>
                                    <input type="number" step="0.01" id="pkg_cost_price" placeholder="10.00" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                                <?php else: ?>
                                <input type="hidden" id="pkg_cost_price" value="0">
                                <?php endif; ?>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="pkg_sort_label">Susunan Urutan</label>
                                    <input type="number" id="pkg_sort_order" value="10" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                            </div>
                            <div class="flex gap-3 pt-3 border-t border-ocean-border">
                                <button type="submit" id="pkgSubmitBtn" class="flex-1 bg-ocean-primary hover:bg-ocean-secondary text-white font-semibold py-2.5 rounded-lg text-sm transition-colors cursor-pointer">
                                    <i class="fa-solid fa-floppy-disk mr-1"></i> <span data-i18n="btn_save_changes">Simpan Perubahan</span>
                                </button>
                                <button type="button" id="pkgCancelBtn" onclick="closePackageForm()" class="px-5 py-2.5 bg-ocean-input border border-ocean-border hover:border-red-400/60 text-ocean-muted hover:text-red-400 rounded-lg text-sm font-semibold transition-colors cursor-pointer">
                                    <i class="fa-solid fa-xmark mr-1"></i> <span data-i18n="btn_cancel">Batal</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Senarai Pakej Harga: Dipisahkan Mengikut Kad & Jadual Kategori Bebas -->
                    <div id="packageListCard" class="space-y-6 mb-6">
                        <!-- Bar Kawalan & Butang Tapisan Kategori -->
                        <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4 shadow-lg space-y-3">
                            <div class="flex flex-wrap justify-between items-center gap-2">
                                <div>
                                    <h3 class="font-semibold text-ocean-text text-sm sm:text-base font-jakarta"><span data-i18n="pkg_list_heading">Senarai Pakej Servis Mengikut Kategori</span> (<?= count($servicePackages) ?>)</h3>
                                    <span class="text-xs text-ocean-muted" data-i18n-html="pkg_list_hint_html">Klik <b class="text-[#38bdf8]">Edit</b> pada mana-mana pakej untuk membuka borang suntingan</span>
                                </div>
                                <button type="button" onclick="startNewPackage()" class="px-3 py-1.5 rounded-lg bg-sky-500/15 border border-sky-500/30 hover:bg-sky-500/25 text-[#38bdf8] text-xs font-semibold cursor-pointer transition-colors">
                                    <i class="fa-solid fa-plus mr-1"></i> <span data-i18n="btn_add_pkg">Tambah Pakej Baru</span>
                                </button>
                            </div>
                            <!-- Tab Tapisan Kategori Pakej -->
                            <div class="flex flex-wrap gap-2">
                                <button type="button" onclick="filterPackageCategory('all', this)" class="pkg-cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-primary text-white transition-all cursor-pointer">
                                    <span data-i18n="all_categories">Semua Kategori</span> (<?= count($servicePackages) ?>)
                                </button>
                                <?php foreach ($packagesByCategory as $catSlug => $pkgItems): 
                                    if (empty($pkgItems)) continue;
                                    $meta = $packageCategoryMeta[$catSlug] ?? ['label' => strtoupper($catSlug)];
                                ?>
                                <button type="button" onclick="filterPackageCategory('<?= htmlspecialchars($catSlug) ?>', this)" class="pkg-cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer">
                                    <?= htmlspecialchars($meta['label']) ?> (<?= count($pkgItems) ?>)
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <?php if (empty($servicePackages)): ?>
                        <div class="bg-ocean-panel border border-ocean-border rounded-xl p-8 text-center text-ocean-muted">
                            <i class="fa-solid fa-box-open text-2xl mb-2 opacity-60"></i>
                            <p class="text-sm font-semibold text-ocean-text">Tiada Pakej Servis Aktif</p>
                            <p class="text-xs mt-1">Semua pakej telah dipadamkan (halaman produk kini memaparkan "Produk Dalam Gangguan"). Klik <b>Tambah Pakej Baru</b> di sebelah kiri untuk menambah semula.</p>
                        </div>
                        <?php endif; ?>

                        <!-- Setiap Kategori Dipisahkan Menjadi Table & Kad Tersendiri -->
                        <?php foreach ($packagesByCategory as $catSlug => $pkgItems): 
                            if (empty($pkgItems)) continue;
                            $meta = $packageCategoryMeta[$catSlug];
                        ?>
                        <div class="pkg-category-card bg-ocean-panel border border-ocean-border rounded-xl overflow-hidden shadow-lg" data-pkg-cat="<?= htmlspecialchars($catSlug) ?>">
                            <!-- Baris Banner Tajuk Kategori (Terserlah & Berwarna) -->
                            <div class="category-banner-header px-4 sm:px-6 py-3.5 border-b border-ocean-border">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm sm:text-base font-extrabold text-ocean-text font-jakarta tracking-wide">
                                            <?= htmlspecialchars($meta['label']) ?>
                                        </span>
                                    </div>
                                    <?php if (hasAccess('delete_records')): ?>
                                    <button type="button" onclick="deleteCategoryPackages('<?= htmlspecialchars($catSlug, ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') ?>')" class="px-2.5 py-1 rounded-lg bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs font-semibold cursor-pointer transition-colors">
                                        <i class="fa-solid fa-trash-can mr-1"></i> Padam Kategori Ini
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <!-- Jadual Khusus Kategori Ini -->
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs sm:text-sm whitespace-nowrap">
                                    <thead class="bg-ocean-body/60 text-ocean-muted border-b border-ocean-border text-[10px] sm:text-xs uppercase font-semibold">
                                        <tr>
                                            <th class="px-4 py-3" data-i18n="th_category">Kategori</th>
                                            <th class="px-4 py-3" data-i18n="th_pkg_name">Nama Pakej</th>
                                            <th class="px-4 py-3" data-i18n="th_sell_short">Harga Jual</th>
                                            <th class="px-4 py-3" data-i18n="th_orig_short">Harga Asal</th>
                                            <?php if (hasAccess('view_cost')): ?>
                                            <th class="px-4 py-3" data-i18n="th_cost_price">Kos Modal</th>
                                            <?php endif; ?>
                                            <th class="px-4 py-3 text-right" data-i18n="th_actions">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-ocean-border">
                                        <?php foreach ($pkgItems as $pkg):
                                            $catImg = $meta['image'] ?? getAdminOrderProductThumb($catSlug, $pkg['title'] ?? '');
                                        ?>
                                        <tr id="pkg-row-<?= (int)$pkg['id'] ?>" data-pkg-cat="<?= htmlspecialchars($catSlug) ?>" class="pkg-table-row hover:bg-ocean-input/50 transition-colors">
                                            <td class="px-4 py-3">
                                                <div class="flex items-center gap-3">
                                                    <img src="<?= htmlspecialchars($catImg) ?>" alt="<?= htmlspecialchars($meta['label']) ?>" class="w-9 h-9 rounded-lg object-cover border border-ocean-border shrink-0">
                                                    <span class="text-ocean-text font-semibold text-xs sm:text-sm">
                                                        <?= htmlspecialchars($meta['label']) ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-ocean-text font-semibold"><?= htmlspecialchars($pkg['display_title']) ?></div>
                                                <div class="text-[11px] text-ocean-muted"><?= htmlspecialchars($pkg['title']) ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-emerald-400 font-bold">RM <?= number_format((float)$pkg['price'], 2) ?></td>
                                            <td class="px-4 py-3 <?= $pkg['original_price'] ? 'text-red-400 font-semibold line-through' : 'text-ocean-muted' ?>"><?= $pkg['original_price'] ? 'RM ' . number_format((float)$pkg['original_price'], 2) : '-' ?></td>
                                            <?php if (hasAccess('view_cost')): ?>
                                            <td class="px-4 py-3 text-ocean-muted">RM <?= number_format((float)$pkg['cost_price'], 2) ?></td>
                                            <?php endif; ?>
                                            <td class="px-4 py-3 text-right space-x-1">
                                                <button type="button" onclick="editPackageById(<?= (int)$pkg['id'] ?>)" class="px-3 py-1 rounded bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-[#38bdf8] text-xs font-medium cursor-pointer">
                                                    <i class="fa-solid fa-pen mr-1"></i> <span data-i18n="btn_edit">Edit</span>
                                                </button>
                                                <?php if (hasAccess('delete_records')): ?>
                                                <button type="button" onclick="deletePackage(<?= (int)$pkg['id'] ?>)" class="px-2.5 py-1 rounded bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs cursor-pointer">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="px-4 py-2.5 bg-ocean-body/40 border-t border-ocean-border flex justify-end">
                                <button type="button" onclick="startNewPackage('<?= htmlspecialchars($catSlug, ENT_QUOTES, 'UTF-8') ?>')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-500/15 border border-sky-500/30 hover:bg-sky-500/25 text-[#38bdf8] text-xs font-semibold cursor-pointer transition-colors">
                                    <i class="fa-solid fa-plus"></i> <span data-i18n="btn_add_pkg">Tambah Pakej Baru</span>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- SUB-TAB 3B: PRODUK FLASH SALE (HOMEPAGE) -->
                <div id="prod-tab-flashsale" class="prod-subtab-content hidden">
                    <!-- Borang Tambah / Edit Flash Sale (Tersembunyi Secara Default, Muncul Bila Tekan Edit) -->
                    <div id="flashSaleFormCard" class="hidden max-w-2xl mx-auto bg-ocean-panel border border-ocean-primary ring-1 ring-ocean-primary/40 rounded-xl p-6 shadow-xl mb-6 transition-all">
                        <div class="flex items-center justify-between gap-2 mb-5 pb-3 border-b border-ocean-border">
                            <h3 class="font-bold text-ocean-text text-base sm:text-lg font-jakarta flex items-center gap-2" id="fsFormTitle">
                                <i class="fa-solid fa-bolt text-yellow-400"></i> <span data-i18n="fs_form_title_edit">Edit Produk Flash Sale</span>
                            </h3>
                            <button type="button" onclick="closeFlashSaleForm()" class="px-3 py-1.5 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-ocean-muted hover:text-ocean-text text-xs font-semibold cursor-pointer flex items-center gap-1.5">
                                <i class="fa-solid fa-arrow-left"></i> <span data-i18n="btn_back_to_list">Kembali ke Senarai</span>
                            </button>
                        </div>
                        <form id="flashSaleForm" onsubmit="submitFlashSaleForm(event)" class="space-y-4">
                            <input type="hidden" id="fs_id" value="0">
                            <div>
                                <label class="block text-xs text-ocean-muted mb-1" data-i18n="fs_title_label">Nama Produk Flash Sale</label>
                                <input type="text" id="fs_title" data-i18n-placeholder="fs_title_ph" placeholder="cth: Gift Starlight Card Mobile Legends" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="fs_promo_price_label">Harga Promo (RM)</label>
                                    <input type="number" step="0.01" id="fs_price_now" placeholder="11.50" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                                <div>
                                    <label class="block text-xs text-red-400 font-semibold mb-1" data-i18n="pkg_orig_price_label">Harga Asal (RM)</label>
                                    <input type="number" step="0.01" id="fs_price_was" placeholder="18.00" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-red-400 font-semibold outline-none focus:border-red-400">
                                </div>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="fs_stock_label">Stok</label>
                                    <input type="number" id="fs_stock_left" value="10" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="fs_img_label">URL Gambar Produk</label>
                                    <input type="text" id="fs_image_url" placeholder="https://arleta.site/interactivelink/4533/IMG_2751.jpeg" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="fs_target_label">Pautan Halaman (URL Sasaran)</label>
                                    <input type="text" id="fs_target_url" data-i18n-placeholder="fs_target_ph" placeholder="starlight.php atau joki-rank.php atau #" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                            </div>
                            <div class="flex gap-3 pt-3 border-t border-ocean-border">
                                <button type="submit" id="fsSubmitBtn" class="flex-1 bg-ocean-primary hover:bg-ocean-secondary text-white font-semibold py-2.5 rounded-lg text-sm transition-colors cursor-pointer">
                                    <i class="fa-solid fa-floppy-disk mr-1"></i> <span data-i18n="btn_save_changes">Simpan Perubahan</span>
                                </button>
                                <button type="button" id="fsCancelBtn" onclick="closeFlashSaleForm()" class="px-5 py-2.5 bg-ocean-input border border-ocean-border hover:border-red-400/60 text-ocean-muted hover:text-red-400 rounded-lg text-sm font-semibold transition-colors cursor-pointer">
                                    <i class="fa-solid fa-xmark mr-1"></i> <span data-i18n="btn_cancel">Batal</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Senarai Kad Flash Sale (Paparan Default Sahaja) -->
                    <div id="flashSaleListCard" class="bg-ocean-panel border border-ocean-border rounded-xl overflow-hidden shadow-lg mb-6">
                        <div class="p-4 border-b border-ocean-border flex flex-wrap justify-between items-center gap-2">
                            <div>
                                <h3 class="font-semibold text-ocean-text text-sm sm:text-base font-jakarta"><span data-i18n="fs_list_heading">Senarai Produk Flash Sale</span> (<?= count($flashSales) ?>)</h3>
                                <span class="text-xs text-ocean-muted" data-i18n-html="fs_list_hint_html">Klik <b class="text-[#38bdf8]">Edit</b> pada produk untuk membuka borang suntingan</span>
                            </div>
                            <button type="button" onclick="startNewFlashSale()" class="px-3 py-1.5 rounded-lg bg-sky-500/15 border border-sky-500/30 hover:bg-sky-500/25 text-[#38bdf8] text-xs font-semibold cursor-pointer transition-colors">
                                <i class="fa-solid fa-plus mr-1"></i> <span data-i18n="btn_add_fs">Tambah Flash Sale Baru</span>
                            </button>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs sm:text-sm whitespace-nowrap">
                                <thead class="bg-ocean-body/60 text-ocean-muted border-b border-ocean-border text-[10px] sm:text-xs uppercase font-semibold">
                                    <tr>
                                        <th class="px-4 py-3" data-i18n="th_product">Produk</th>
                                        <th class="px-4 py-3" data-i18n="th_promo_price">Harga Promo</th>
                                        <th class="px-4 py-3" data-i18n="th_orig_short">Harga Asal</th>
                                        <th class="px-4 py-3" data-i18n="th_stock_bar">Stok</th>
                                        <th class="px-4 py-3 text-right" data-i18n="th_actions">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-ocean-border">
                                    <?php foreach ($flashSales as $fs): ?>
                                    <tr id="fs-row-<?= (int)$fs['id'] ?>" class="fs-table-row hover:bg-ocean-input/50 transition-colors">
                                        <td class="px-4 py-3 flex items-center gap-3">
                                            <img src="<?= htmlspecialchars($fs['image_url']) ?>" alt="Img" class="w-10 h-10 rounded-lg object-cover border border-ocean-border shrink-0">
                                            <div>
                                                <div class="text-ocean-text font-semibold max-w-xs truncate"><?= htmlspecialchars($fs['title']) ?></div>
                                                <div class="text-[11px] text-[#38bdf8]"><?= htmlspecialchars($fs['target_url']) ?></div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-emerald-400 font-bold">RM <?= number_format((float)$fs['price_now'], 2) ?></td>
                                        <td class="px-4 py-3 text-red-400 font-semibold line-through">RM <?= number_format((float)$fs['price_was'], 2) ?></td>
                                        <td class="px-4 py-3">
                                            <span class="text-orange-400 font-semibold" data-stock-count="<?= (int)$fs['stock_left'] ?>">Baki <?= (int)$fs['stock_left'] ?></span>
                                        </td>
                                        <td class="px-4 py-3 text-right space-x-1">
                                            <button type="button" onclick="editFlashSaleById(<?= (int)$fs['id'] ?>)" class="px-3 py-1 rounded bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-[#38bdf8] text-xs font-medium cursor-pointer">
                                                <i class="fa-solid fa-pen mr-1"></i> <span data-i18n="btn_edit">Edit</span>
                                            </button>
                                            <?php if (hasAccess('delete_records')): ?>
                                            <button type="button" onclick="deleteFlashSale(<?= (int)$fs['id'] ?>)" class="px-2.5 py-1 rounded bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs cursor-pointer">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- SUB-TAB 3C: KATALOG PRODUK & TRENDING HOMEPAGE -->
                <div id="prod-tab-catalog" class="prod-subtab-content hidden">
                    <!-- Borang Tambah / Edit Katalog (Tersembunyi Secara Default, Muncul Bila Tekan Edit) -->
                    <div id="catalogFormCard" class="hidden max-w-2xl mx-auto bg-ocean-panel border border-ocean-primary ring-1 ring-ocean-primary/40 rounded-xl p-6 shadow-xl mb-6 transition-all">
                        <div class="flex items-center justify-between gap-2 mb-5 pb-3 border-b border-ocean-border">
                            <h3 class="font-bold text-ocean-text text-base sm:text-lg font-jakarta flex items-center gap-2" id="catFormTitle">
                                <i class="fa-solid fa-gamepad text-[#38bdf8]"></i> <span data-i18n="cat_form_title_edit">Edit Produk Katalog</span>
                            </h3>
                            <button type="button" onclick="closeCatalogForm()" class="px-3 py-1.5 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-ocean-muted hover:text-ocean-text text-xs font-semibold cursor-pointer flex items-center gap-1.5">
                                <i class="fa-solid fa-arrow-left"></i> <span data-i18n="btn_back_to_list">Kembali ke Senarai</span>
                            </button>
                        </div>
                        <form id="catalogForm" onsubmit="submitCatalogForm(event)" class="space-y-4">
                            <input type="hidden" id="cat_id" value="0">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="cat_title_label">Nama Produk / Servis</label>
                                    <input type="text" id="cat_title" data-i18n-placeholder="cat_title_ph" placeholder="cth: Joki Rank / Netflix" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="cat_subtitle_label">Sub-tajuk / Jenis</label>
                                    <input type="text" id="cat_subtitle" data-i18n-placeholder="cat_subtitle_ph" placeholder="cth: Mobile Legends / Premium" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="cat_service_label">Kategori Servis</label>
                                    <select id="cat_category" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                        <option value="mlbb" data-i18n="cat_opt_mlbb">Servis Mobile Legends</option>
                                        <option value="game" data-i18n="cat_opt_game">Tambah Nilai Permainan</option>
                                        <option value="app" data-i18n="cat_opt_app">Aplikasi &amp; Baucar</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="cat_sort_label">Urutan</label>
                                    <input type="number" id="cat_sort_order" value="20" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                            </div>
                            <div class="p-3.5 rounded-lg bg-ocean-input/60 border border-ocean-border space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="block text-xs font-semibold text-ocean-text" data-i18n="cat_poster_section_label">Gambar Poster Produk</label>
                                    <span class="text-[11px] text-ocean-muted" data-i18n="cat_poster_hint">Muat naik fail gambar atau masukkan URL (pilihan)</span>
                                </div>
                                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                                    <div class="w-16 h-16 rounded-lg bg-ocean-panel border border-ocean-border overflow-hidden shrink-0 flex items-center justify-center">
                                        <img id="cat_image_preview" src="https://arleta.site/interactivelink/4533/IMG_2751.jpeg" alt="Poster Preview" class="w-full h-full object-cover">
                                    </div>
                                    <div class="flex-1 w-full space-y-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <input type="file" id="cat_image_file" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" onchange="handleCatalogFileChange(this)">
                                            <button type="button" onclick="document.getElementById('cat_image_file').click()" class="px-3 py-1.5 rounded-lg bg-ocean-primary hover:bg-ocean-secondary text-white text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5">
                                                <i class="fa-solid fa-cloud-arrow-up"></i> <span data-i18n="cat_btn_upload_img">Muat Naik Gambar</span>
                                            </button>
                                            <button type="button" id="cat_clear_file_btn" onclick="clearCatalogFileSelection()" class="hidden px-2.5 py-1.5 rounded-lg bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs font-medium cursor-pointer">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                            <span id="cat_image_file_name" class="text-[11px] text-ocean-muted truncate max-w-xs" data-i18n="cat_no_file">Tiada fail dipilih</span>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] text-ocean-muted mb-1" data-i18n="cat_poster_label">URL Gambar Poster (Pilihan)</label>
                                            <input type="text" id="cat_image_url" oninput="updateCatalogImagePreview()" data-i18n-placeholder="cat_poster_ph" placeholder="Pilihan: https://... atau biarkan kosong jika muat naik gambar" class="w-full bg-ocean-panel border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs text-ocean-muted mb-1" data-i18n="fs_target_label">Pautan Halaman (URL Sasaran)</label>
                                <input type="text" id="cat_target_url" data-i18n-placeholder="fs_target_ph" placeholder="joki-rank.php atau starlight.php atau #" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            </div>
                            <div class="p-3.5 rounded-lg bg-ocean-input border border-ocean-border space-y-2">
                                <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-ocean-text">
                                    <input type="checkbox" id="cat_is_trending" class="rounded accent-ocean-primary w-4 h-4">
                                    <span data-i18n="cat_trending_check">Paparkan di Bahagian TRENDING Laman Utama</span>
                                </label>
                                <div>
                                    <label class="block text-[11px] text-ocean-muted mb-1" data-i18n="cat_trending_region_label">Label Wilayah Trending (Jika Trending)</label>
                                    <input type="text" id="cat_trending_region" data-i18n-placeholder="cat_trending_region_ph" placeholder="cth: Via Friend / Moonton / Via Id Server" class="w-full bg-ocean-panel border border-ocean-border rounded-lg px-3 py-2 text-xs text-ocean-text outline-none focus:border-ocean-primary">
                                </div>
                            </div>
                            <div class="flex gap-3 pt-3 border-t border-ocean-border">
                                <button type="submit" id="catSubmitBtn" class="flex-1 bg-ocean-primary hover:bg-ocean-secondary text-white font-semibold py-2.5 rounded-lg text-sm transition-colors cursor-pointer">
                                    <i class="fa-solid fa-floppy-disk mr-1"></i> <span data-i18n="btn_save_changes">Simpan Perubahan</span>
                                </button>
                                <button type="button" id="catCancelBtn" onclick="closeCatalogForm()" class="px-5 py-2.5 bg-ocean-input border border-ocean-border hover:border-red-400/60 text-ocean-muted hover:text-red-400 rounded-lg text-sm font-semibold transition-colors cursor-pointer">
                                    <i class="fa-solid fa-xmark mr-1"></i> <span data-i18n="btn_cancel">Batal</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Senarai Produk Katalog: Dipisahkan Mengikut Kad & Jadual Kategori Bebas -->
                    <div id="catalogListCard" class="space-y-6 mb-6">
                        <!-- Bar Kawalan & Butang Tapisan Kategori -->
                        <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4 shadow-lg space-y-3">
                            <div class="flex flex-wrap justify-between items-center gap-2">
                                <div>
                                    <h3 class="font-semibold text-ocean-text text-sm sm:text-base font-jakarta"><span data-i18n="cat_list_heading">Senarai Katalog Produk &amp; Servis Mengikut Kategori</span> (<?= count($catalogServices) ?>)</h3>
                                    <span class="text-xs text-ocean-muted" data-i18n-html="cat_list_hint_html">Klik <b class="text-[#38bdf8]">Edit</b> pada mana-mana servis untuk membuka borang suntingan</span>
                                </div>
                                <button type="button" onclick="startNewCatalog()" class="px-3 py-1.5 rounded-lg bg-sky-500/15 border border-sky-500/30 hover:bg-sky-500/25 text-[#38bdf8] text-xs font-semibold cursor-pointer transition-colors">
                                    <i class="fa-solid fa-plus mr-1"></i> <span data-i18n="btn_add_cat">Tambah Servis Baru</span>
                                </button>
                            </div>
                            <!-- Tab Tapisan Kategori Katalog -->
                            <div class="flex flex-wrap gap-2">
                                <button type="button" onclick="filterCatalogCategory('all', this)" class="cat-filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-primary text-white transition-all cursor-pointer">
                                    <span data-i18n="all_categories">Semua Kategori</span> (<?= count($catalogServices) ?>)
                                </button>
                                <?php
                                $catI18nMap = ['mlbb' => 'cat_opt_mlbb', 'game' => 'cat_opt_game', 'app' => 'cat_opt_app'];
                                foreach ($catalogByCategory as $catKey => $catItems): 
                                    $cMeta = $catalogCategoryMeta[$catKey] ?? ['label' => strtoupper($catKey)];
                                    $catI18nKey = $catI18nMap[$catKey] ?? '';
                                ?>
                                <button type="button" onclick="filterCatalogCategory('<?= htmlspecialchars($catKey) ?>', this)" class="cat-filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer">
                                    <?php if ($catI18nKey): ?><span data-i18n="<?= $catI18nKey ?>"><?= htmlspecialchars($cMeta['label']) ?></span><?php else: ?><?= htmlspecialchars($cMeta['label']) ?><?php endif; ?> (<?= count($catItems) ?>)
                                </button>
                                <?php endforeach; ?>
                                <button type="button" onclick="filterCatalogCategory('trending', this)" class="cat-filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer">
                                    <span data-i18n="trending_only">Trending Sahaja</span> (<?= $trendingCatalogCount ?>)
                                </button>
                            </div>
                        </div>

                        <!-- Setiap Kategori Katalog Dipisahkan Menjadi Table & Kad Tersendiri -->
                        <?php foreach ($catalogByCategory as $catKey => $catItems): 
                            if (empty($catItems)) continue;
                            $cMeta = $catalogCategoryMeta[$catKey];
                            $catBannerI18n = $catI18nMap[$catKey] ?? '';
                        ?>
                        <div class="cat-category-card bg-ocean-panel border border-ocean-border rounded-xl overflow-hidden shadow-lg" data-cat-group="<?= htmlspecialchars($catKey) ?>">
                            <!-- Baris Banner Tajuk Kategori Katalog (Terserlah & Berwarna) -->
                            <div class="category-banner-header px-4 sm:px-6 py-3.5 border-b border-ocean-border">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm sm:text-base font-extrabold text-ocean-text font-jakarta tracking-wide"<?= $catBannerI18n ? ' data-i18n="' . $catBannerI18n . '"' : '' ?>>
                                            <?= htmlspecialchars($cMeta['label']) ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <!-- Jadual Khusus Kategori Ini -->
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs sm:text-sm whitespace-nowrap">
                                    <thead class="bg-ocean-body/60 text-ocean-muted border-b border-ocean-border text-[10px] sm:text-xs uppercase font-semibold">
                                        <tr>
                                            <th class="px-4 py-3" data-i18n="th_prod_service">Produk / Servis</th>
                                            <th class="px-4 py-3" data-i18n="th_category">Kategori</th>
                                            <th class="px-4 py-3" data-i18n="th_trending">Trending</th>
                                            <th class="px-4 py-3" data-i18n="th_link">Pautan</th>
                                            <th class="px-4 py-3 text-right" data-i18n="th_actions">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-ocean-border">
                                        <?php foreach ($catItems as $cs): ?>
                                        <tr id="cat-row-<?= (int)$cs['id'] ?>" data-cat-group="<?= htmlspecialchars($catKey) ?>" data-is-trending="<?= (int)$cs['is_trending'] ?>" class="cat-table-row hover:bg-ocean-input/50 transition-colors">
                                            <td class="px-4 py-3 flex items-center gap-3">
                                                <img src="<?= htmlspecialchars($cs['image_url']) ?>" alt="Img" class="w-10 h-10 rounded-lg object-cover border border-ocean-border shrink-0">
                                                <div>
                                                    <div class="text-ocean-text font-semibold"><?= htmlspecialchars($cs['title']) ?></div>
                                                    <div class="text-[11px] text-ocean-muted"><?= htmlspecialchars($cs['subtitle']) ?></div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="text-ocean-text text-xs font-medium"<?= $catBannerI18n ? ' data-i18n="' . $catBannerI18n . '"' : '' ?>>
                                                    <?= htmlspecialchars($cMeta['short']) ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <?php if ((int)$cs['is_trending'] === 1): ?>
                                                <span class="text-ocean-text text-xs font-medium">Trending</span>
                                                <?php else: ?>
                                                <span class="text-ocean-muted text-xs">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-ocean-muted text-xs"><?= htmlspecialchars($cs['target_url']) ?></td>
                                            <td class="px-4 py-3 text-right space-x-1">
                                                <button type="button" onclick="editCatalogById(<?= (int)$cs['id'] ?>)" class="px-3 py-1 rounded bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-[#38bdf8] text-xs font-medium cursor-pointer">
                                                    <i class="fa-solid fa-pen mr-1"></i> <span data-i18n="btn_edit">Edit</span>
                                                </button>
                                                <?php if (hasAccess('delete_records')): ?>
                                                <button type="button" onclick="deleteCatalog(<?= (int)$cs['id'] ?>)" class="px-2.5 py-1 rounded bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs cursor-pointer">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- SUB-TAB 3D: DESKRIPSI GAME & POPUP LIHAT CARA PEMBELIAN -->
                <div id="prod-tab-guides" class="prod-subtab-content hidden">
                    <!-- Borang Sunting Deskripsi & Cara Pembelian -->
                    <div id="guideFormCard" class="hidden max-w-3xl mx-auto bg-ocean-panel border border-ocean-primary ring-1 ring-ocean-primary/40 rounded-xl p-5 sm:p-6 shadow-xl mb-6 transition-all">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-5 pb-3 border-b border-ocean-border">
                            <h3 class="font-bold text-ocean-text text-base sm:text-lg font-jakarta flex items-center gap-2">
                                <i class="fa-solid fa-book-open text-[#38bdf8]"></i>
                                <span data-i18n="guide_form_title">Sunting Deskripsi &amp; Cara Pembelian</span>
                            </h3>
                            <div class="flex items-center gap-2">
                                <a id="guideOpenLivePageLink" href="starlight.php" target="_blank" class="px-3 py-1.5 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-[#38bdf8] text-xs font-semibold flex items-center gap-1.5">
                                    <i class="fa-solid fa-up-right-from-square text-[10px]"></i> <span data-i18n="guide_btn_view_page">Lihat Halaman</span>
                                </a>
                                <button type="button" onclick="closePageGuideForm()" class="px-3 py-1.5 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-ocean-muted hover:text-ocean-text text-xs font-semibold cursor-pointer flex items-center gap-1.5">
                                    <i class="fa-solid fa-arrow-left"></i> <span data-i18n="btn_back_to_list">Kembali ke Senarai</span>
                                </button>
                            </div>
                        </div>

                        <form id="pageGuideForm" onsubmit="savePageGuideForm(event)" class="space-y-5">
                            <div>
                                <label class="block text-xs font-semibold text-ocean-muted mb-1.5" data-i18n="guide_select_page_label">Pilih Halaman Produk</label>
                                <select id="guide_page_slug" onchange="onGuidePageSelectChange()" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2.5 text-xs sm:text-sm font-semibold text-ocean-text outline-none focus:border-ocean-primary">
                                    <?php foreach ($adminPageGuides as $gSlug => $gData): ?>
                                    <option value="<?= htmlspecialchars($gSlug) ?>"><?= htmlspecialchars($gData['page_label']) ?> (<?= htmlspecialchars($gSlug) ?>.php)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Kotak 1: Bahagian Deskripsi Halaman -->
                            <div class="bg-ocean-body/40 border border-ocean-border rounded-xl p-4 space-y-3.5">
                                <div class="text-xs font-extrabold uppercase tracking-wider text-[#38bdf8] flex items-center gap-1.5">
                                    <i class="fa-solid fa-gamepad"></i> <span data-i18n="guide_sec_desc">1. Kotak Deskripsi Halaman</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs text-ocean-muted mb-1" data-i18n="guide_desc_heading_lbl">Tajuk Deskripsi</label>
                                        <input type="text" id="guide_desc_heading" maxlength="150" placeholder="Deskripsi Game" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs text-ocean-muted mb-1" data-i18n="guide_btn_label_lbl">Teks Butang Cara Pembelian</label>
                                        <input type="text" id="guide_btn_label" maxlength="100" placeholder="Lihat Cara Pembelian" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary" required>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="guide_desc_text_lbl">Isi Teks Deskripsi</label>
                                    <textarea id="guide_desc_text" rows="3" maxlength="4000" placeholder="Tulis penerangan produk/servis di sini..." class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary leading-relaxed" required></textarea>
                                </div>
                            </div>

                            <!-- Kotak 2: Bahagian Popup Lihat Cara Pembelian -->
                            <div class="bg-ocean-body/40 border border-ocean-border rounded-xl p-4 space-y-3.5">
                                <div class="text-xs font-extrabold uppercase tracking-wider text-[#38bdf8] flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-info"></i> <span data-i18n="guide_sec_modal">2. Popup "Lihat Cara Pembelian"</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs text-ocean-muted mb-1" data-i18n="guide_modal_hdr_lbl">Tajuk Bar Atas Popup</label>
                                        <input type="text" id="guide_modal_header" maxlength="120" placeholder="NOTA PENTING" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                    </div>
                                    <div>
                                        <label class="block text-xs text-ocean-muted mb-1" data-i18n="guide_title_lbl">Sub-Tajuk Syarat / Panduan</label>
                                        <input type="text" id="guide_title" maxlength="200" placeholder="Syarat & Peraturan Pembelian" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="guide_steps_lbl">Senarai Langkah / Syarat Pembelian (Satu baris = satu poin senarai)</label>
                                    <textarea id="guide_steps" rows="7" maxlength="8000" placeholder="Masukkan langkah 1&#10;Masukkan langkah 2&#10;Masukkan langkah 3" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary leading-relaxed"></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="guide_note_lbl">Nota Amaran Bawah Popup (Pilihan)</label>
                                    <textarea id="guide_note" rows="2" maxlength="2000" placeholder="cth: Jika Admin belum menghubungi anda dalam 24 jam, sila WhatsApp 601156455981." class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary leading-relaxed"></textarea>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                                <button type="button" onclick="resetPageGuideToDefault()" class="px-4 py-2 rounded-lg bg-amber-500/10 border border-amber-500/30 hover:bg-amber-500/20 text-amber-400 text-xs font-semibold cursor-pointer flex items-center gap-1.5">
                                    <i class="fa-solid fa-rotate-left"></i> <span data-i18n="guide_btn_reset">Reset ke Teks Asal</span>
                                </button>
                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="closePageGuideForm()" class="px-4 py-2 rounded-lg bg-ocean-input border border-ocean-border hover:border-ocean-muted text-ocean-muted hover:text-ocean-text text-xs font-semibold cursor-pointer" data-i18n="btn_cancel">Batal</button>
                                    <button type="submit" id="btnSavePageGuide" class="px-5 py-2 rounded-lg bg-ocean-primary hover:bg-[#0369a1] text-white text-xs sm:text-sm font-bold shadow-md cursor-pointer flex items-center gap-1.5">
                                        <i class="fa-solid fa-floppy-disk"></i> <span data-i18n="btn_save_changes">Simpan Perubahan</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Senarai Semua 15 Halaman Produk -->
                    <div id="guideListContainer" class="bg-ocean-panel border border-ocean-border rounded-xl shadow-lg overflow-hidden">
                        <div class="p-4 border-b border-ocean-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="relative flex-1 max-w-md">
                                <i class="fa-solid fa-magnifying-glass text-xs text-ocean-muted absolute left-3 top-1/2 -translate-y-1/2"></i>
                                <input type="text" id="guideListSearch" oninput="filterPageGuidesList()" data-i18n-placeholder="guide_search_ph" placeholder="Cari nama halaman atau teks deskripsi..." class="w-full bg-ocean-input border border-ocean-border rounded-lg pl-9 pr-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            </div>
                            <span class="text-xs text-ocean-muted"><?= count($adminPageGuides) ?> <span data-i18n="guide_pages_total_lbl">Halaman Servis</span></span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs sm:text-sm">
                                <thead class="bg-ocean-body/60 text-ocean-muted border-b border-ocean-border text-[10px] sm:text-xs uppercase font-semibold">
                                    <tr>
                                        <th class="px-4 py-3" data-i18n="th_guide_page">Halaman Produk</th>
                                        <th class="px-4 py-3" data-i18n="th_guide_desc">Ringkasan Deskripsi</th>
                                        <th class="px-4 py-3" data-i18n="th_guide_btn">Butang &amp; Panduan</th>
                                        <th class="px-4 py-3" data-i18n="th_status">Status</th>
                                        <th class="px-4 py-3 text-right" data-i18n="th_actions">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-ocean-border">
                                    <?php foreach ($adminPageGuides as $gSlug => $gItem):
                                        $stepCnt = count(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$gItem['guide_steps']))));
                                        $isCust  = !empty($gItem['is_customized']);
                                        $gSearch = strtolower($gItem['page_label'] . ' ' . $gSlug . ' ' . $gItem['desc_text'] . ' ' . $gItem['guide_title']);
                                    ?>
                                    <tr id="guide-row-<?= htmlspecialchars($gSlug) ?>" data-search="<?= htmlspecialchars($gSearch) ?>" class="guide-table-row hover:bg-ocean-input/50 transition-colors">
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <div class="font-semibold text-ocean-text"><?= htmlspecialchars($gItem['page_label']) ?></div>
                                            <a href="<?= htmlspecialchars($gSlug) ?>.php" target="_blank" class="text-[11px] text-[#38bdf8] hover:underline inline-flex items-center gap-1 mt-0.5">
                                                <?= htmlspecialchars($gSlug) ?>.php <i class="fa-solid fa-up-right-from-square text-[9px]"></i>
                                            </a>
                                        </td>
                                        <td class="px-4 py-3.5 max-w-md">
                                            <div class="text-[11px] font-bold text-ocean-muted mb-0.5 guide-row-heading"><?= htmlspecialchars($gItem['desc_heading']) ?></div>
                                            <p class="text-xs text-ocean-text line-clamp-2 guide-row-desc"><?= htmlspecialchars($gItem['desc_text']) ?></p>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <div class="text-xs font-semibold text-ocean-text guide-row-btn"><?= htmlspecialchars($gItem['btn_label']) ?></div>
                                            <div class="text-[11px] text-ocean-muted mt-0.5"><span class="guide-row-stepcnt"><?= $stepCnt ?></span> <span data-i18n="guide_steps_count_unit">langkah panduan</span></div>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <span class="guide-row-badge px-2 py-0.5 rounded-full text-[10px] font-bold border <?= $isCust ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-ocean-input text-ocean-muted border-ocean-border' ?>">
                                                <?= $isCust ? 'Dikemas Kini' : 'Teks Asal' ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                            <button type="button" onclick="editPageGuideBySlug('<?= htmlspecialchars($gSlug, ENT_QUOTES) ?>')" class="px-3 py-1.5 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-[#38bdf8] text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5">
                                                <i class="fa-solid fa-pen"></i> <span data-i18n="btn_edit">Edit</span>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- =========================================================================
                 SEKSYEN 4: KOS MODAL PRODUK (DISUSUN MENGIKUT KATEGORI)
                 ========================================================================= -->
            <?php if (hasAccess('view_cost')): ?>
            <div id="section-api" class="admin-section">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-ocean-text font-jakarta" data-i18n="cost_title">Kos Modal Produk</h1>
                        <p class="text-xs text-ocean-muted mt-1" data-i18n="cost_subtitle">Semak margin keuntungan setiap pakej servis mengikut kategori berdasarkan Harga Jualan tolak Kos Modal.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="filterApiCategory('all', this)" class="api-cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-primary text-white transition-all cursor-pointer">
                            <span data-i18n="all_categories">Semua Kategori</span> (<?= count($servicePackages) ?>)
                        </button>
                        <?php foreach ($packagesByCategory as $catSlug => $pkgItems): 
                            if (empty($pkgItems)) continue;
                            $meta = $packageCategoryMeta[$catSlug] ?? ['label' => strtoupper($catSlug)];
                        ?>
                        <button type="button" onclick="filterApiCategory('<?= htmlspecialchars($catSlug) ?>', this)" class="api-cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer">
                            <?= htmlspecialchars($meta['label']) ?> (<?= count($pkgItems) ?>)
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Setiap Kategori Kos Modal Dipisahkan Menjadi Table & Kad Tersendiri -->
                <div class="space-y-6 mb-6">
                    <?php foreach ($packagesByCategory as $catSlug => $pkgItems): 
                        if (empty($pkgItems)) continue;
                        $meta = $packageCategoryMeta[$catSlug];
                    ?>
                    <div class="api-category-card bg-ocean-panel border border-ocean-border rounded-xl overflow-hidden shadow-lg" data-api-cat="<?= htmlspecialchars($catSlug) ?>">
                        <!-- Baris Banner Tajuk Kategori Kos Modal (Terserlah & Berwarna) -->
                        <div class="category-banner-header px-6 py-3.5 border-b border-ocean-border">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm sm:text-base font-extrabold text-ocean-text font-jakarta tracking-wide">
                                        <?= htmlspecialchars($meta['label']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <!-- Jadual Khusus Kos Modal Kategori Ini -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs sm:text-sm whitespace-nowrap">
                                <thead class="bg-ocean-body/60 text-ocean-muted border-b border-ocean-border text-[10px] sm:text-xs uppercase font-semibold">
                                    <tr>
                                        <th class="px-6 py-3.5" data-i18n="th_category">Kategori</th>
                                        <th class="px-6 py-3.5" data-i18n="th_cost_service">Servis / Pakej</th>
                                        <th class="px-6 py-3.5" data-i18n="th_sell_price">Harga Jualan</th>
                                        <th class="px-6 py-3.5" data-i18n="th_cost_price">Kos Modal</th>
                                        <th class="px-6 py-3.5" data-i18n="th_cost_profit">Untung Bersih / Unit</th>
                                        <th class="px-6 py-3.5" data-i18n="th_cost_margin">Margin (%)</th>
                                        <th class="px-6 py-3.5 text-right" data-i18n="th_cost_edit">Ubah Kos</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-ocean-border">
                                    <?php foreach ($pkgItems as $pkg): 
                                        $sell  = (float)$pkg['price'];
                                        $modal = (float)$pkg['cost_price'];
                                        $profit = $sell - $modal;
                                        $margin = $sell > 0 ? round(($profit / $sell) * 100, 1) : 0;
                                        $catImg = $meta['image'] ?? getAdminOrderProductThumb($catSlug, $pkg['title'] ?? '');
                                    ?>
                                    <tr data-api-cat="<?= htmlspecialchars($catSlug) ?>" class="api-table-row hover:bg-ocean-input/50 transition-colors">
                                        <td class="px-6 py-3.5">
                                            <div class="flex items-center gap-3">
                                                <img src="<?= htmlspecialchars($catImg) ?>" alt="<?= htmlspecialchars($meta['label']) ?>" class="w-9 h-9 rounded-lg object-cover border border-ocean-border shrink-0">
                                                <span class="text-ocean-text font-semibold text-xs sm:text-sm">
                                                    <?= htmlspecialchars($meta['label']) ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-3.5 font-medium text-ocean-text">
                                            <?= htmlspecialchars($pkg['title']) ?>
                                        </td>
                                        <td class="px-6 py-3.5 text-ocean-text font-semibold">RM <?= number_format($sell, 2) ?></td>
                                        <td class="px-6 py-3.5 text-ocean-muted">RM <?= number_format($modal, 2) ?></td>
                                        <td class="px-6 py-3.5 text-emerald-400 font-bold">+ RM <?= number_format($profit, 2) ?></td>
                                        <td class="px-6 py-3.5">
                                            <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-400 text-xs font-semibold"><?= $margin ?>%</span>
                                        </td>
                                        <td class="px-6 py-3.5 text-right">
                                            <button type="button" onclick="switchAdminSectionByName('products'); editPackageById(<?= (int)$pkg['id'] ?>)" class="text-xs text-[#38bdf8] hover:underline cursor-pointer">
                                                <span data-i18n="btn_edit_cost">Edit Modal</span> <i class="fa-solid fa-pen ml-1"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- =========================================================================
                 SEKSYEN 5: GERBANG PEMBAYARAN
                 ========================================================================= -->
            <?php if (hasAccess('view_invoices')): ?>
            <div id="section-payments" class="admin-section">
                <h1 class="text-xl sm:text-2xl font-bold text-ocean-text mb-2 font-jakarta" data-i18n="payments_title">Statistik Gerbang Pembayaran</h1>
                <p class="text-xs text-ocean-muted mb-6" data-i18n="payments_subtitle">Ringkasan saluran pembayaran yang dipilih oleh pelanggan semasa membuat pesanan.</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                    <?php if (empty($paymentSummary)): ?>
                    <div class="col-span-3 bg-ocean-panel border border-ocean-border rounded-xl p-6 text-center text-ocean-muted" data-i18n="no_payments_yet">
                        Tiada transaksi pembayaran direkodkan lagi.
                    </div>
                    <?php else: ?>
                    <?php foreach ($paymentSummary as $methodName => $stat): ?>
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-5 shadow-lg flex items-center justify-between">
                        <div>
                            <p class="text-xs text-ocean-muted uppercase font-semibold" data-i18n="pay_channel_label">Saluran Pembayaran</p>
                            <h3 class="text-base font-bold text-ocean-text mt-1"><?= htmlspecialchars($methodName) ?></h3>
                            <p class="text-xs text-[#38bdf8] mt-1"><?= (int)$stat['count'] ?> <span data-i18n="pay_tx_suffix">Transaksi</span></p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-ocean-muted" data-i18n="pay_total_label">Jumlah Kutipan</span>
                            <div class="text-lg font-bold text-emerald-400 font-jakarta">RM <?= number_format((float)$stat['total'], 2) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- =========================================================================
                 SEKSYEN 6: USER MANAGEMENT (TERMASUK STAF & KAWALAN AKSES) - ADMIN SAHAJA
                 ========================================================================= -->
            <?php if ($isAdmin):
                $countRoleAll = count($allUsers);
                $countRoleAdmin = 0;
                $countRoleStaff = 0;
                $countRoleMember = 0;
                foreach ($allUsers as $uCnt) {
                    $rCnt = strtolower(trim($uCnt['role'] ?? 'member'));
                    if ($rCnt === 'admin') {
                        $countRoleAdmin++;
                    } elseif ($rCnt === 'staff') {
                        $countRoleStaff++;
                    } else {
                        $countRoleMember++;
                    }
                }
            ?>
            <div id="section-users" class="admin-section">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-ocean-text font-jakarta" data-i18n="users_title">Pengguna, Staf & Kawalan Akses</h1>
                        <p class="text-xs text-ocean-muted mt-1" data-i18n="users_subtitle">Urus akaun pelanggan, tambah pembantu kedai (Staff) dan kawal akses berbeza antara Admin vs. Staff.</p>
                    </div>
                    <button type="button" onclick="openCreateStaffModal()" class="flex items-center gap-2 bg-ocean-primary hover:bg-ocean-secondary text-white text-xs sm:text-sm font-semibold px-4 py-2.5 rounded-lg transition-colors shadow-md cursor-pointer shrink-0">
                        <i class="fa-solid fa-user-plus"></i>
                        <span data-i18n="btn_add_staff">Tambah Staf / Admin</span>
                    </button>
                </div>

                <!-- Bar Penapis Peranan & Carian Pengguna -->
                <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4 shadow-lg mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="filterUsersByRole('all', this)" data-role-tab="all" class="user-role-tab px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-primary text-white transition-all cursor-pointer">
                            <span data-i18n="role_tab_all">Semua</span> (<?= $countRoleAll ?>)
                        </button>
                        <button type="button" onclick="filterUsersByRole('admin', this)" data-role-tab="admin" class="user-role-tab px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer">
                            <span data-i18n="role_tab_admin">Admin</span> (<?= $countRoleAdmin ?>)
                        </button>
                        <button type="button" onclick="filterUsersByRole('staff', this)" data-role-tab="staff" class="user-role-tab px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer">
                            <span data-i18n="role_tab_staff">Staf</span> (<?= $countRoleStaff ?>)
                        </button>
                        <button type="button" onclick="filterUsersByRole('member', this)" data-role-tab="member" class="user-role-tab px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer">
                            <span data-i18n="role_tab_member">Ahli</span> (<?= $countRoleMember ?>)
                        </button>
                    </div>
                    <div class="relative w-full sm:w-64">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-ocean-muted text-xs pointer-events-none"></i>
                        <input type="text" id="userTableSearch" oninput="filterUsersTable()" data-i18n-placeholder="users_search_placeholder" placeholder="Cari nama, emel atau WhatsApp..." class="w-full bg-ocean-input border border-ocean-border text-ocean-text text-xs sm:text-sm rounded-lg pl-8 pr-3 py-2 outline-none focus:border-ocean-primary">
                    </div>
                </div>

                <div class="bg-ocean-panel border border-ocean-border rounded-xl overflow-hidden mb-6 shadow-lg">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm whitespace-nowrap" id="usersManagementTable">
                            <thead class="bg-ocean-body/60 text-ocean-muted border-b border-ocean-border text-[10px] sm:text-xs uppercase font-semibold">
                                <tr>
                                    <th class="px-5 py-3.5">ID</th>
                                    <th class="px-5 py-3.5" data-i18n="th_users_name">Nama Pengguna</th>
                                    <th class="px-5 py-3.5" data-i18n="th_users_contact">Emel & WhatsApp</th>
                                    <th class="px-5 py-3.5" data-i18n="th_users_joined">Tarikh Daftar</th>
                                    <th class="px-5 py-3.5" data-i18n="th_users_role">Peranan</th>
                                    <th class="px-5 py-3.5" data-i18n="th_users_access">Kawalan Akses</th>
                                    <th class="px-5 py-3.5 text-right" data-i18n="th_actions">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ocean-border">
                                <?php foreach ($allUsers as $u):
                                    $uId   = (int)$u['id'];
                                    $uRole = strtolower(trim($u['role'] ?? 'member'));
                                    $uPerms = resolveUserPermissions($uRole, $u['staff_permissions'] ?? null, $defaultStaffPerms);
                                    $uSearchBlob = strtolower(($u['full_name'] ?? '') . ' ' . ($u['email'] ?? '') . ' ' . ($u['phone'] ?? '') . ' ' . $uRole);
                                    $permTags = [
                                        'manage_orders'   => 'Pesanan',
                                        'view_invoices'   => 'Invois',
                                        'manage_products' => 'Produk',
                                        'view_cost'       => 'Kos Modal',
                                        'delete_records'  => 'Padam'
                                    ];
                                ?>
                                <tr id="user-row-<?= $uId ?>" class="user-table-row hover:bg-ocean-input/50 transition-colors" data-role="<?= htmlspecialchars($uRole) ?>" data-search="<?= htmlspecialchars($uSearchBlob) ?>">
                                    <td class="px-5 py-3.5 text-ocean-muted">#<?= $uId ?></td>
                                    <td class="px-5 py-3.5 font-semibold text-ocean-text"><?= htmlspecialchars($u['full_name']) ?></td>
                                    <td class="px-5 py-3.5">
                                        <div class="text-ocean-text text-xs"><?= htmlspecialchars($u['email']) ?></div>
                                        <div class="text-[11px] text-ocean-muted mt-0.5"><?= htmlspecialchars($u['phone'] ?: '-') ?></div>
                                    </td>
                                    <td class="px-5 py-3.5 text-ocean-muted text-xs"><?= htmlspecialchars($u['created_at']) ?></td>
                                    <td class="px-5 py-3.5">
                                        <?php if ($uId === $currentUserId): ?>
                                        <span class="text-xs font-medium text-ocean-text" data-i18n="role_admin_self" data-i18n-title="role_admin_self_title" title="Anda tidak boleh menukar peranan akaun sendiri">
                                            Admin (Anda)
                                        </span>
                                        <?php else: ?>
                                        <select onchange="updateUserRole(<?= $uId ?>, this.value)" class="bg-ocean-input border border-ocean-border text-xs rounded-lg px-2.5 py-1.5 text-ocean-text outline-none focus:border-ocean-primary cursor-pointer">
                                            <option value="member" data-i18n="opt_role_member" <?= $uRole === 'member' ? 'selected' : '' ?>>Ahli / Pelanggan</option>
                                            <option value="staff" data-i18n="opt_role_staff" <?= $uRole === 'staff' ? 'selected' : '' ?>>Staf / Pembantu Kedai</option>
                                            <option value="admin" data-i18n="opt_role_admin" <?= $uRole === 'admin' ? 'selected' : '' ?>>Admin Azzstore</option>
                                        </select>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <?php if ($uRole === 'admin'): ?>
                                        <span class="text-xs text-ocean-muted font-medium" data-i18n="access_full">Akses Penuh</span>
                                        <?php elseif ($uRole === 'staff'):
                                            $enabledLabels = [];
                                            foreach ($permTags as $pKey => $pLabel) {
                                                if (!empty($uPerms[$pKey])) {
                                                    $enabledLabels[] = $pLabel;
                                                }
                                            }
                                            $permSummaryText = !empty($enabledLabels) ? implode(', ', $enabledLabels) : 'Papan Pemuka Sahaja';
                                        ?>
                                        <div class="flex items-center gap-2.5">
                                            <span class="text-xs text-ocean-muted" data-staff-perms="<?= htmlspecialchars(implode(',', array_keys(array_filter($uPerms)))) ?>"><?= htmlspecialchars($permSummaryText) ?></span>
                                            <button type="button" onclick="openStaffPermissionsModal(<?= $uId ?>)" class="text-xs text-[#38bdf8] hover:underline font-medium cursor-pointer" data-i18n="btn_manage_access">
                                                Atur Akses
                                            </button>
                                        </div>
                                        <?php else: ?>
                                        <span class="text-xs text-ocean-muted" data-i18n="access_customer">Akaun Pelanggan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <?php if ($uId !== $currentUserId): ?>
                                        <button onclick="deleteUserAccount(<?= $uId ?>)" class="px-2.5 py-1 rounded bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs cursor-pointer">
                                            <i class="fa-solid fa-trash"></i> <span data-i18n="btn_delete">Padam</span>
                                        </button>
                                        <?php else: ?>
                                        <button type="button" onclick="openEditOwnAccountModal()" class="px-3 py-1 rounded bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-[#38bdf8] text-xs font-medium cursor-pointer">
                                            <i class="fa-solid fa-pen mr-1"></i> <span data-i18n="btn_edit">Edit</span>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- =========================================================================
                 SEKSYEN 6B: PENGURUSAN ULASAN & KOMEN PELANGGAN (DELETE COMMENTS)
                 ========================================================================= -->
            <?php if ($isAdmin || hasAccess('delete_records')): ?>
            <div id="section-reviews" class="admin-section">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-ocean-text mb-1 font-jakarta" data-i18n="reviews_title">Pengurusan Ulasan &amp; Komen</h1>
                        <p class="text-xs text-ocean-muted" data-i18n="reviews_subtitle">Pantau, tapis dan padam komen atau ulasan pelanggan daripada semua halaman servis di laman web anda.</p>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="flex items-center gap-2">
                        <button type="button" id="btnDeleteAllReviews" onclick="deleteAllCustomerReviews()" class="<?= $totalReviewsCount > 0 ? '' : 'hidden ' ?>px-3.5 py-2 rounded-lg bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs font-semibold transition-colors cursor-pointer flex items-center gap-1.5">
                            <i class="fa-solid fa-trash-can"></i> <span data-i18n="btn_delete_all_reviews">Padam Semua Komen</span>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Kad Ringkasan Statistik Ulasan -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4">
                        <div class="text-[11px] text-ocean-muted" data-i18n="rev_stat_total">Jumlah Komen</div>
                        <div id="revStatTotal" class="text-xl font-extrabold text-ocean-text mt-1"><?= $totalReviewsCount ?></div>
                    </div>
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4">
                        <div class="text-[11px] text-ocean-muted" data-i18n="rev_stat_avg">Purata Penilaian</div>
                        <div class="flex items-center gap-1.5 mt-1">
                            <span id="revStatAvg" class="text-xl font-extrabold text-amber-400"><?= $avgReviewRating ?></span>
                            <i class="fa-solid fa-star text-amber-400 text-sm"></i>
                        </div>
                    </div>
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4">
                        <div class="text-[11px] text-ocean-muted" data-i18n="rev_stat_5star">Ulasan 5 Bintang</div>
                        <div id="revStatFiveStar" class="text-xl font-extrabold text-emerald-400 mt-1"><?= $fiveStarReviewsCount ?></div>
                    </div>
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4">
                        <div class="text-[11px] text-ocean-muted" data-i18n="rev_stat_today">Komen Hari Ini</div>
                        <div id="revStatToday" class="text-xl font-extrabold text-[#38bdf8] mt-1"><?= $todayReviewsCount ?></div>
                    </div>
                </div>

                <!-- Carian, Penapis & Senarai Komen -->
                <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4 sm:p-5 shadow-lg">
                    <?php if (!empty($reviewsCountByPage)): ?>
                    <div id="adminReviewPagePillsWrap" class="mb-4 pb-3 border-b border-ocean-border/60">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-ocean-muted mb-2" data-i18n="rev_active_pages_label">Halaman yang Mempunyai Komen Aktif:</div>
                        <div id="adminReviewPagePills" class="flex flex-wrap gap-2">
                            <button type="button" onclick="selectAdminReviewPageQuick('')" class="px-2.5 py-1 rounded-full bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-xs font-semibold text-ocean-text cursor-pointer transition-colors">
                                <span data-i18n="rev_filter_all_pages">Semua Halaman Produk</span> (<span id="pillTotalReviewsCount"><?= $totalReviewsCount ?></span>)
                            </button>
                            <?php foreach ($reviewsCountByPage as $pSlug => $pCnt):
                                $pLbl = $reviewPageNames[$pSlug] ?? ucfirst(str_replace('-', ' ', $pSlug));
                            ?>
                            <button type="button" data-pill-page="<?= htmlspecialchars($pSlug) ?>" onclick="selectAdminReviewPageQuick('<?= htmlspecialchars($pSlug, ENT_QUOTES) ?>')" class="px-2.5 py-1 rounded-full bg-sky-500/15 border border-sky-500/30 hover:bg-sky-500/25 text-xs font-semibold text-[#38bdf8] cursor-pointer transition-colors">
                                <?= htmlspecialchars($pLbl) ?> (<span class="pill-page-count"><?= $pCnt ?></span>)
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="flex flex-col sm:flex-row gap-3 mb-4">
                        <div class="relative flex-1">
                            <i class="fa-solid fa-magnifying-glass text-xs text-ocean-muted absolute left-3 top-1/2 -translate-y-1/2"></i>
                            <input type="text" id="adminReviewSearch" oninput="filterAdminReviews()" data-i18n-placeholder="rev_search_ph" placeholder="Cari nama pelanggan, isi komen atau pakej..." class="w-full bg-ocean-input border border-ocean-border rounded-lg pl-9 pr-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary">
                        </div>
                        <select id="adminReviewPageFilter" onchange="filterAdminReviews()" class="bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            <option value="" data-i18n="rev_filter_all_pages">Semua Halaman Produk</option>
                            <?php foreach ($reviewPageNames as $slugKey => $pageLabel): ?>
                            <option value="<?= htmlspecialchars($slugKey) ?>"><?= htmlspecialchars($pageLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="adminReviewRatingFilter" onchange="filterAdminReviews()" class="bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            <option value="" data-i18n="rev_filter_all_stars">Semua Bintang</option>
                            <option value="5">5 ★</option>
                            <option value="4">4 ★</option>
                            <option value="3">3 ★</option>
                            <option value="2">2 ★</option>
                            <option value="1">1 ★</option>
                        </select>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-ocean-border text-[11px] uppercase tracking-wider text-ocean-muted">
                                    <th class="py-3 px-3" data-i18n="th_rev_customer">Pelanggan</th>
                                    <th class="py-3 px-3" data-i18n="th_rev_page">Halaman / Pakej</th>
                                    <th class="py-3 px-3" data-i18n="th_rev_rating">Penilaian</th>
                                    <th class="py-3 px-3" data-i18n="th_rev_comment">Komen / Ulasan</th>
                                    <th class="py-3 px-3" data-i18n="th_rev_date">Tarikh</th>
                                    <th class="py-3 px-3 text-right" data-i18n="th_rev_action">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody id="adminReviewsTableBody" class="divide-y divide-ocean-border/60 text-xs sm:text-sm">
                                <?php if (empty($allReviews)): ?>
                                <tr id="adminReviewsEmptyRow">
                                    <td colspan="6" class="py-8 text-center text-ocean-muted text-xs" data-i18n="rev_empty_msg">Belum ada komen atau ulasan pelanggan direkodkan lagi.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($allReviews as $rv):
                                    $revId      = (int)$rv['id'];
                                    $revSlug    = (string)($rv['page_slug'] ?? 'general');
                                    $revPageLbl = $reviewPageNames[$revSlug] ?? ucfirst(str_replace('-', ' ', $revSlug));
                                    $revPageUrl = preg_match('/^[a-z0-9\-]+$/', $revSlug) && file_exists(__DIR__ . '/' . $revSlug . '.php')
                                        ? ($revSlug . '.php#section-ulasan')
                                        : 'index.php';
                                    $revName    = (string)($rv['customer_name'] ?? 'Pelanggan');
                                    $revInitial = mb_strtoupper(mb_substr($revName, 0, 1)) ?: 'U';
                                    $revRating  = max(1, min(5, (int)($rv['rating'] ?? 5)));
                                    $revComment = (string)($rv['comment'] ?? '');
                                    $revTag     = (string)($rv['service_tag'] ?? '');
                                    $revDateRaw = (string)($rv['created_at'] ?? '');
                                    $revIsToday = ($revDateRaw !== '' && strpos($revDateRaw, $todayDateStr) === 0) ? '1' : '0';
                                    $revDateFmt = $revDateRaw ? date('d M Y, h:i A', strtotime($revDateRaw)) : '-';
                                    $searchBlob = strtolower($revName . ' ' . $revComment . ' ' . $revTag . ' ' . $revPageLbl);
                                ?>
                                <tr id="admin-review-row-<?= $revId ?>"
                                    class="admin-review-row hover:bg-ocean-input/40 transition-colors"
                                    data-page="<?= htmlspecialchars($revSlug) ?>"
                                    data-rating="<?= $revRating ?>"
                                    data-today="<?= $revIsToday ?>"
                                    data-search="<?= htmlspecialchars($searchBlob) ?>">
                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-8 h-8 rounded-full bg-sky-500/20 border border-sky-500/30 text-[#38bdf8] font-bold text-xs flex items-center justify-center shrink-0">
                                                <?= htmlspecialchars($revInitial) ?>
                                            </div>
                                            <span class="font-semibold text-ocean-text"><?= htmlspecialchars($revName) ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <a href="<?= htmlspecialchars($revPageUrl) ?>" target="_blank" class="font-semibold text-[#38bdf8] hover:underline inline-flex items-center gap-1 text-xs">
                                            <?= htmlspecialchars($revPageLbl) ?> <i class="fa-solid fa-arrow-up-right-from-square text-[10px] opacity-75"></i>
                                        </a>
                                        <?php if ($revTag !== ''): ?>
                                        <div class="text-[11px] text-ocean-muted mt-0.5"><?= htmlspecialchars($revTag) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        <div class="flex items-center gap-0.5 text-amber-400 text-xs">
                                            <?php for ($si = 1; $si <= 5; $si++): ?>
                                                <?php if ($si <= $revRating): ?>
                                                    <i class="fa-solid fa-star"></i>
                                                <?php else: ?>
                                                    <i class="fa-regular fa-star text-ocean-muted/40"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3 max-w-md">
                                        <p class="text-ocean-text text-xs sm:text-sm leading-relaxed break-words"><?= nl2br(htmlspecialchars($revComment)) ?></p>
                                    </td>
                                    <td class="py-3.5 px-3 whitespace-nowrap text-xs text-ocean-muted">
                                        <?= htmlspecialchars($revDateFmt) ?>
                                    </td>
                                    <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                        <button type="button" onclick="deleteCustomerReview(<?= $revId ?>)" class="px-2.5 py-1.5 rounded-lg bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5">
                                            <i class="fa-solid fa-trash"></i> <span data-i18n="btn_delete">Padam</span>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- =========================================================================
                 SEKSYEN 7: TETAPAN SISTEM (EMEL OTP & SMTP) - ADMIN SAHAJA
                 ========================================================================= -->
            <div id="section-settings" class="admin-section">
                <h1 class="text-xl sm:text-2xl font-bold text-ocean-text mb-2 font-jakarta" data-i18n="settings_title">Tetapan Emel OTP (Gmail SMTP)</h1>
                <p class="text-xs text-ocean-muted mb-6" data-i18n="settings_subtitle">Konfigurasi penghantaran kod pengesahan OTP pengguna melalui pelayan Gmail SMTP rasmi kedai anda.</p>

                <!-- Konfigurasi Gmail SMTP untuk Penghantaran Kod OTP -->
                <div class="bg-ocean-panel border border-ocean-border rounded-xl p-5 sm:p-6 shadow-lg max-w-2xl">
                    <div class="pb-3 mb-4 border-b border-ocean-border">
                        <h3 class="font-bold text-ocean-text text-sm sm:text-base font-jakarta" data-i18n="smtp_card_title">Tetapan Emel OTP (Gmail SMTP)</h3>
                        <p class="text-xs text-ocean-muted mt-0.5" data-i18n-html="smtp_card_sub_html">Digunakan untuk menghantar kod OTP ke alamat emel setiap pengguna apabila klik <b>Kirim OTP</b>.</p>
                    </div>
                    <form id="smtpSettingsForm" onsubmit="submitSmtpSettingsForm(event)" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs text-ocean-muted mb-1" data-i18n="smtp_user_label">Emel Gmail Penghantar</label>
                                <input type="email" id="smtp_gmail_user" value="<?= htmlspecialchars($smtpConfig['user']) ?>" placeholder="azzstoremlbb@gmail.com" required class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            </div>
                            <div>
                                <label class="block text-xs text-ocean-muted mb-1" data-i18n="smtp_from_label">Nama Paparan Penghantar</label>
                                <input type="text" id="smtp_from_name" value="<?= htmlspecialchars($smtpConfig['from_name']) ?>" placeholder="Azzstore Security" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs text-ocean-muted mb-1" data-i18n="smtp_pass_label">Kata Laluan Aplikasi Google (16 Aksara)</label>
                            <input type="password" id="smtp_app_password" data-i18n-placeholder="<?= !empty($smtpConfig['app_password']) ? 'smtp_pass_saved_ph' : 'smtp_pass_new_ph' ?>" placeholder="<?= !empty($smtpConfig['app_password']) ? 'Sudah disimpan (isi hanya jika mahu tukar)' : 'cth: abcd efgh ijkl mnop' ?>" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            <p class="text-[11px] text-ocean-muted mt-1.5" data-i18n-html="smtp_pass_hint_html">Jana Kata Laluan Aplikasi di tetapan keselamatan Akaun Google anda (<code class="text-[#38bdf8]">myaccount.google.com/apppasswords</code>) apabila 2-Step Verification aktif.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5 pt-1">
                            <button type="submit" id="btnSaveSmtpSettings" class="px-4 py-2 rounded-lg bg-ocean-primary hover:bg-ocean-secondary text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-1.5">
                                <i class="fa-solid fa-floppy-disk"></i> <span data-i18n="btn_save_smtp">Simpan Tetapan SMTP</span>
                            </button>
                            <button type="button" id="btnTestSmtpSettings" onclick="testSmtpSettings()" class="px-4 py-2 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-[#38bdf8] text-xs font-semibold transition-colors cursor-pointer flex items-center gap-1.5">
                                <i class="fa-solid fa-paper-plane"></i> <span data-i18n="btn_test_smtp">Hantar Emel Ujian</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =========================================================================
                 SEKSYEN 8A: ANNOUNCEMENTS SETTINGS - ADMIN SAHAJA
                 ========================================================================= -->
            <div id="section-announcements-settings" class="admin-section">
                <div class="mb-6">
                    <h1 class="text-xl sm:text-2xl font-bold text-ocean-text mb-1 font-jakarta" data-i18n="ann_title">Tetapan Pengumuman</h1>
                    <p class="text-xs text-ocean-muted" data-i18n="ann_subtitle">Urus sepanduk pengumuman langsung yang dipaparkan di bahagian atas halaman utama kedai (Laman Utama).</p>
                </div>

                <!-- Pratonton Langsung (Live Preview) -->
                <div class="mb-5 max-w-3xl">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-ocean-muted mb-2" data-i18n="ann_preview_label">Pratonton Langsung Laman Utama</div>
                    <div id="annPreviewBar" class="rounded-xl border border-sky-500/35 bg-gradient-to-r from-sky-900/50 to-sky-700/30 px-4 py-2.5 flex items-center justify-center gap-2.5 text-xs sm:text-sm text-ocean-text overflow-hidden transition-all">
                        <span id="annPreviewBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-sky-600 text-white shrink-0"><?= htmlspecialchars($annSettings['announcement_badge'] ?: 'INFO') ?></span>
                        <div id="annPreviewViewport" class="ann-preview-viewport">
                            <div id="annPreviewTrack" class="ann-preview-track">
                                <span id="annPreviewText" class="ann-preview-text font-semibold"<?= empty($annSettings['announcement_text']) ? ' data-i18n="ann_preview_fallback"' : '' ?>><?= htmlspecialchars($annSettings['announcement_text'] ?: 'Contoh mesej pengumuman atau promosi terkini Azzstore.') ?></span>
                            </div>
                        </div>
                        <span id="annPreviewLink" class="underline font-bold text-[#38bdf8] shrink-0 whitespace-nowrap <?= empty($annSettings['announcement_link_text']) ? 'hidden' : '' ?>"><?= htmlspecialchars($annSettings['announcement_link_text']) ?></span>
                    </div>
                </div>

                <!-- Borang Tetapan Pengumuman -->
                <div class="bg-ocean-panel border border-ocean-border rounded-xl p-5 sm:p-6 shadow-lg max-w-3xl">
                    <form id="announcementSettingsForm" onsubmit="submitAnnouncementSettingsForm(event)" class="space-y-4">
                        <label class="flex items-center justify-between gap-4 p-3.5 rounded-xl bg-ocean-input/60 border border-ocean-border cursor-pointer">
                            <div>
                                <div class="text-sm font-bold text-ocean-text" data-i18n="ann_enable_title">Aktifkan Sepanduk Pengumuman</div>
                                <div class="text-xs text-ocean-muted mt-0.5" data-i18n="ann_enable_desc">Paparkan bar pengumuman ini kepada semua pelawat di Laman Utama.</div>
                            </div>
                            <div class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" id="ann_enabled" <?= ($annSettings['announcement_enabled'] ?? '0') === '1' ? 'checked' : '' ?> onchange="updateAnnouncementPreview()" class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-700 rounded-full peer peer-checked:bg-ocean-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                            </div>
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-ocean-muted mb-1" data-i18n="ann_theme_label">Tema Warna Sepanduk</label>
                                <select id="ann_theme" onchange="updateAnnouncementPreview()" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                                    <option value="sky" data-i18n="ann_theme_sky" <?= ($annSettings['announcement_theme'] ?? 'sky') === 'sky' ? 'selected' : '' ?>>Biru Laut (Info / Lalai)</option>
                                    <option value="emerald" data-i18n="ann_theme_emerald" <?= ($annSettings['announcement_theme'] ?? '') === 'emerald' ? 'selected' : '' ?>>Hijau Zamrud (Promosi)</option>
                                    <option value="amber" data-i18n="ann_theme_amber" <?= ($annSettings['announcement_theme'] ?? '') === 'amber' ? 'selected' : '' ?>>Kuning Emas (Peringatan)</option>
                                    <option value="red" data-i18n="ann_theme_red" <?= ($annSettings['announcement_theme'] ?? '') === 'red' ? 'selected' : '' ?>>Merah (Penting / Penyelenggaraan)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-ocean-muted mb-1" data-i18n="ann_badge_label">Label Lencana (Pilihan)</label>
                                <input type="text" id="ann_badge" maxlength="32" value="<?= htmlspecialchars($annSettings['announcement_badge'] ?? 'INFO') ?>" oninput="updateAnnouncementPreview()" data-i18n-placeholder="ann_badge_ph" placeholder="cth: PROMO / INFO" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-ocean-muted mb-1" data-i18n="ann_text_label">Teks Pengumuman Utama</label>
                            <textarea id="ann_text" rows="2" maxlength="300" oninput="updateAnnouncementPreview()" data-i18n-placeholder="ann_text_ph" placeholder="cth: Promosi Starlight Pass hujung minggu kini dibuka dengan harga istimewa!" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary resize-none"><?= htmlspecialchars($annSettings['announcement_text'] ?? '') ?></textarea>
                            <p class="text-[11px] text-ocean-muted mt-1" data-i18n="ann_text_limit">Maksimum 300 aksara.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-ocean-muted mb-1" data-i18n="ann_link_text_label">Teks Pautan Butang (Pilihan)</label>
                                <input type="text" id="ann_link_text" maxlength="60" value="<?= htmlspecialchars($annSettings['announcement_link_text'] ?? '') ?>" oninput="updateAnnouncementPreview()" data-i18n-placeholder="ann_link_text_ph" placeholder="cth: Lihat Pakej" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            </div>
                            <div>
                                <label class="block text-xs text-ocean-muted mb-1" data-i18n="ann_link_url_label">URL Pautan Butang (Pilihan)</label>
                                <input type="text" id="ann_link_url" maxlength="255" value="<?= htmlspecialchars($annSettings['announcement_link_url'] ?? '') ?>" oninput="updateAnnouncementPreview()" data-i18n-placeholder="ann_link_url_ph" placeholder="cth: starlight.php atau https://..." class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            </div>
                        </div>

                        <div class="pt-1">
                            <button type="submit" id="btnSaveAnnouncementSettings" class="px-4 py-2 rounded-lg bg-ocean-primary hover:bg-ocean-secondary text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-1.5">
                                <i class="fa-solid fa-floppy-disk"></i> <span data-i18n="btn_save_ann">Simpan Tetapan Pengumuman</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =========================================================================
                 SEKSYEN 8B: NOTIFICATION SYSTEM SETTINGS - ADMIN SAHAJA
                 ========================================================================= -->
            <div id="section-notification-system-settings" class="admin-section">
                <div class="mb-6">
                    <h1 class="text-xl sm:text-2xl font-bold text-ocean-text mb-1 font-jakarta" data-i18n="notif_sys_title">Tetapan Sistem Notifikasi</h1>
                    <p class="text-xs text-ocean-muted" data-i18n="notif_sys_subtitle">Kawal modul notifikasi langsung Panel Admin, notifikasi web pelanggan, dan penghantaran emel OTP.</p>
                </div>

                <div class="max-w-3xl">
                    <!-- Kawalan Suis Sistem Notifikasi -->
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-5 sm:p-6 shadow-lg">
                        <div class="pb-3 mb-4 border-b border-ocean-border">
                            <h3 class="font-bold text-ocean-text text-sm sm:text-base font-jakarta" data-i18n="notif_ctrl_title">Kawalan Notifikasi Sistem</h3>
                            <p class="text-xs text-ocean-muted mt-0.5" data-i18n="notif_ctrl_sub">Hidupkan atau matikan setiap saluran notifikasi secara masa nyata.</p>
                        </div>
                        <form id="notificationSettingsForm" onsubmit="submitNotificationSettingsForm(event)" class="space-y-3.5">
                            <label class="flex items-center justify-between gap-4 p-3.5 rounded-xl bg-ocean-input/60 border border-ocean-border cursor-pointer">
                                <div>
                                    <div class="text-sm font-semibold text-ocean-text" data-i18n="notif_orders_title">Notifikasi Pesanan Masuk (Panel Admin)</div>
                                    <div class="text-xs text-ocean-muted mt-0.5" data-i18n="notif_orders_desc">Terima amaran loceng langsung apabila ada pesanan baharu atau status tertunda.</div>
                                </div>
                                <div class="relative inline-flex items-center shrink-0">
                                    <input type="checkbox" id="notif_enable_orders" <?= ($notifSettings['notif_enable_orders'] ?? '1') === '1' ? 'checked' : '' ?> class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-700 rounded-full peer peer-checked:bg-ocean-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                                </div>
                            </label>

                            <label class="flex items-center justify-between gap-4 p-3.5 rounded-xl bg-ocean-input/60 border border-ocean-border cursor-pointer">
                                <div>
                                    <div class="text-sm font-semibold text-ocean-text" data-i18n="notif_users_title">Notifikasi Pendaftaran Pengguna (Panel Admin)</div>
                                    <div class="text-xs text-ocean-muted mt-0.5" data-i18n="notif_users_desc">Paparkan amaran pada loceng admin apabila pelanggan baharu mendaftar akaun.</div>
                                </div>
                                <div class="relative inline-flex items-center shrink-0">
                                    <input type="checkbox" id="notif_enable_users" <?= ($notifSettings['notif_enable_users'] ?? '1') === '1' ? 'checked' : '' ?> class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-700 rounded-full peer peer-checked:bg-ocean-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                                </div>
                            </label>

                            <label class="flex items-center justify-between gap-4 p-3.5 rounded-xl bg-ocean-input/60 border border-ocean-border cursor-pointer">
                                <div>
                                    <div class="text-sm font-semibold text-ocean-text" data-i18n="notif_otp_title">Penghantaran Kod OTP ke Emel</div>
                                    <div class="text-xs text-ocean-muted mt-0.5" data-i18n="notif_otp_desc">Benarkan sistem menghantar kod OTP pengesahan ke emel pengguna melalui Gmail SMTP.</div>
                                </div>
                                <div class="relative inline-flex items-center shrink-0">
                                    <input type="checkbox" id="notif_enable_otp_email" <?= ($notifSettings['notif_enable_otp_email'] ?? '1') === '1' ? 'checked' : '' ?> class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-700 rounded-full peer peer-checked:bg-ocean-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                                </div>
                            </label>

                            <label class="flex items-center justify-between gap-4 p-3.5 rounded-xl bg-ocean-input/60 border border-ocean-border cursor-pointer">
                                <div>
                                    <div class="text-sm font-semibold text-ocean-text" data-i18n="notif_toast_title">Notifikasi Toast Web Pelanggan (OTP)</div>
                                    <div class="text-xs text-ocean-muted mt-0.5" data-i18n="notif_toast_desc">Paparkan notifikasi terapung di skrin laman utama apabila pengguna klik Kirim OTP.</div>
                                </div>
                                <div class="relative inline-flex items-center shrink-0">
                                    <input type="checkbox" id="notif_enable_web_toast" <?= ($notifSettings['notif_enable_web_toast'] ?? '1') === '1' ? 'checked' : '' ?> class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-700 rounded-full peer peer-checked:bg-ocean-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                                </div>
                            </label>

                            <div class="pt-1.5">
                                <button type="submit" id="btnSaveNotificationSettings" class="px-4 py-2 rounded-lg bg-ocean-primary hover:bg-ocean-secondary text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-1.5">
                                    <i class="fa-solid fa-floppy-disk"></i> <span data-i18n="btn_save_notif">Simpan Tetapan Notifikasi</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- =========================================================================
                 SEKSYEN 9B: MAINTENANCE MODE TOGGLE - ADMIN SAHAJA
                 ========================================================================= -->
            <div id="section-maintenance-mode" class="admin-section">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-ocean-text mb-1 font-jakarta" data-i18n="maint_title">Suis Mod Penyelenggaraan</h1>
                        <p class="text-xs text-ocean-muted" data-i18n-html="maint_subtitle_html">Suis pantas untuk mengaktifkan atau menutup paparan skrin <b>Sedang Diselenggara</b> kepada pelanggan kedai.</p>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span id="maintStatusPill" data-i18n="<?= ($maintenanceSettings['maintenance_enabled'] ?? '0') === '1' ? 'maint_pill_on' : 'maint_pill_off' ?>" class="px-3 py-1 rounded-full text-xs font-bold border <?= ($maintenanceSettings['maintenance_enabled'] ?? '0') === '1' ? 'bg-amber-500/15 text-amber-400 border-amber-500/35' : 'bg-emerald-500/15 text-emerald-400 border-emerald-500/35' ?>">
                            <?= ($maintenanceSettings['maintenance_enabled'] ?? '0') === '1' ? 'AKTIF (SEDANG DISELENGGARA)' : 'LANGSUNG (KEDAI BEROPERASI)' ?>
                        </span>
                        <a href="index.php?preview_maintenance=1" target="_blank" class="px-3 py-1.5 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-[#38bdf8] text-xs font-semibold transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-eye"></i> <span data-i18n="btn_preview_screen">Pratonton Skrin</span>
                        </a>
                    </div>
                </div>

                <div class="bg-ocean-panel border border-ocean-border rounded-xl p-5 sm:p-6 shadow-lg max-w-3xl space-y-5">
                    <div class="p-3.5 rounded-xl bg-sky-500/10 border border-sky-500/25 text-xs text-ocean-muted flex items-start gap-2.5">
                        <i class="fa-solid fa-shield-halved text-[#38bdf8] mt-0.5 shrink-0"></i>
                        <span data-i18n-html="maint_admin_notice_html">Akaun <b>Admin</b> kekal mempunyai akses penuh ke Panel Admin dan laman kedai walaupun Mod Penyelenggaraan diaktifkan. Gunakan butang <b>Pratonton Skrin</b> atau tetingkap Inkognito untuk menyemak paparan pelanggan.</span>
                    </div>

                    <form id="maintenanceSettingsForm" onsubmit="submitMaintenanceSettingsForm(event)" class="space-y-4">
                        <label class="flex items-center justify-between gap-4 p-4 rounded-xl bg-ocean-input/70 border border-ocean-border cursor-pointer">
                            <div>
                                <div class="text-sm font-bold text-ocean-text" data-i18n="maint_switch_title">Aktifkan Skrin "Sedang Diselenggara"</div>
                                <div class="text-xs text-ocean-muted mt-0.5" data-i18n="maint_switch_desc">Menyekat sementara halaman utama kedai, halaman tempahan dan penghantaran pesanan baharu dengan status HTTP 503.</div>
                            </div>
                            <div class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" id="maint_enabled" <?= ($maintenanceSettings['maintenance_enabled'] ?? '0') === '1' ? 'checked' : '' ?> onchange="updateMaintenanceStatusBadge()" class="sr-only peer">
                                <div class="w-12 h-6 bg-slate-700 rounded-full peer peer-checked:bg-amber-500 transition-colors after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-6"></div>
                            </div>
                        </label>

                        <div>
                            <label class="block text-xs text-ocean-muted mb-1" data-i18n="maint_heading_label">Tajuk Paparan Penyelenggaraan</label>
                            <input type="text" id="maint_title" maxlength="120" value="<?= htmlspecialchars($maintenanceSettings['maintenance_title'] ?? 'Laman Sedang Diselenggara') ?>" required class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                        </div>

                        <div>
                            <label class="block text-xs text-ocean-muted mb-1" data-i18n="maint_msg_label">Mesej Makluman kepada Pelanggan</label>
                            <textarea id="maint_message" rows="3" maxlength="500" required class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary resize-none"><?= htmlspecialchars($maintenanceSettings['maintenance_message'] ?? '') ?></textarea>
                        </div>

                        <div>
                            <label class="block text-xs text-ocean-muted mb-1" data-i18n="maint_eta_label">Anggaran Masa Kembali (ETA - Pilihan)</label>
                            <input type="text" id="maint_eta" maxlength="120" value="<?= htmlspecialchars($maintenanceSettings['maintenance_eta'] ?? '') ?>" data-i18n-placeholder="maint_eta_ph" placeholder="cth: Dijangka beroperasi semula jam 12:00 tengah malam" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                        </div>

                        <div class="pt-1">
                            <button type="submit" id="btnSaveMaintenanceSettings" class="px-4 py-2 rounded-lg bg-ocean-primary hover:bg-ocean-secondary text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-1.5">
                                <i class="fa-solid fa-floppy-disk"></i> <span data-i18n="btn_save_maint">Simpan Tetapan Penyelenggaraan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =========================================================================
                 SEKSYEN 9C: ACTIVITY LOGS (REKOD KESELAMATAN & AUDIT) - ADMIN SAHAJA
                 ========================================================================= -->
            <div id="section-activity-logs" class="admin-section">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-ocean-text mb-1 font-jakarta" data-i18n="logs_title">Log Aktiviti</h1>
                        <p class="text-xs text-ocean-muted" data-i18n="logs_subtitle">Rekod keselamatan masa nyata yang memantau log masuk, percubaan gagal, penukaran kata laluan/PIN dan perubahan data sistem.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="btnRefreshLogs" onclick="refreshActivityLogs()" class="px-3.5 py-2 rounded-lg bg-ocean-input border border-ocean-border hover:border-[#38bdf8] text-[#38bdf8] text-xs font-semibold transition-colors cursor-pointer flex items-center gap-1.5">
                            <i class="fa-solid fa-rotate"></i> <span data-i18n="btn_refresh">Muat Semula</span>
                        </button>
                        <button type="button" onclick="clearActivityLogs('old')" class="px-3.5 py-2 rounded-lg bg-ocean-input border border-ocean-border hover:border-amber-400 text-amber-400 text-xs font-semibold transition-colors cursor-pointer flex items-center gap-1.5">
                            <i class="fa-solid fa-broom"></i> <span data-i18n="btn_prune_logs">Buang &gt;30 Hari</span>
                        </button>
                        <button type="button" onclick="clearActivityLogs('all')" class="px-3.5 py-2 rounded-lg bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs font-semibold transition-colors cursor-pointer flex items-center gap-1.5">
                            <i class="fa-solid fa-trash-can"></i> <span data-i18n="btn_clear_logs">Kosongkan Log</span>
                        </button>
                    </div>
                </div>

                <!-- Statistik Activity Logs -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4">
                        <div class="text-[11px] text-ocean-muted" data-i18n="logs_stat_total">Jumlah Rekod Log</div>
                        <div id="logStatTotal" class="text-xl font-extrabold text-ocean-text mt-1"><?= (int)($activityLogsPayload['stats']['total'] ?? 0) ?></div>
                    </div>
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4">
                        <div class="text-[11px] text-ocean-muted" data-i18n="logs_stat_logins">Log Masuk Hari Ini</div>
                        <div id="logStatLogins" class="text-xl font-extrabold text-emerald-400 mt-1"><?= (int)($activityLogsPayload['stats']['today_logins'] ?? 0) ?></div>
                    </div>
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4">
                        <div class="text-[11px] text-ocean-muted" data-i18n="logs_stat_failed">Percubaan Gagal</div>
                        <div id="logStatFailed" class="text-xl font-extrabold text-red-400 mt-1"><?= (int)($activityLogsPayload['stats']['failed_logins'] ?? 0) ?></div>
                    </div>
                    <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4">
                        <div class="text-[11px] text-ocean-muted" data-i18n="logs_stat_changes">Perubahan Data Hari Ini</div>
                        <div id="logStatChanges" class="text-xl font-extrabold text-[#38bdf8] mt-1"><?= (int)($activityLogsPayload['stats']['changes_today'] ?? 0) ?></div>
                    </div>
                </div>

                <!-- Penapis & Jadual Log Aktiviti -->
                <div class="bg-ocean-panel border border-ocean-border rounded-xl p-4 sm:p-5 shadow-lg">
                    <div class="flex flex-col sm:flex-row gap-3 mb-4">
                        <div class="relative flex-1">
                            <i class="fa-solid fa-magnifying-glass text-xs text-ocean-muted absolute left-3 top-1/2 -translate-y-1/2"></i>
                            <input type="text" id="activityLogSearch" oninput="debouncedFetchActivityLogs()" data-i18n-placeholder="logs_search_ph" placeholder="Cari nama, emel, peristiwa, keterangan atau IP..." class="w-full bg-ocean-input border border-ocean-border rounded-lg pl-9 pr-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary">
                        </div>
                        <select id="activityLogCategory" onchange="refreshActivityLogs()" class="bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-xs sm:text-sm text-ocean-text outline-none focus:border-ocean-primary">
                            <option value="" data-i18n="logs_cat_all">Semua Kategori</option>
                            <option value="auth" data-i18n="logs_cat_auth">Pengesahan</option>
                            <option value="security" data-i18n="logs_cat_security">Keselamatan</option>
                            <option value="orders" data-i18n="logs_cat_orders">Pesanan</option>
                            <option value="products" data-i18n="logs_cat_products">Produk</option>
                            <option value="users" data-i18n="logs_cat_users">Pengguna</option>
                            <option value="settings" data-i18n="logs_cat_settings">Tetapan Sistem</option>
                        </select>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-ocean-border text-[11px] uppercase tracking-wider text-ocean-muted">
                                    <th class="py-2.5 px-3" data-i18n="th_logs_time">Masa</th>
                                    <th class="py-2.5 px-3" data-i18n="th_logs_actor">Pengguna / Pelaku</th>
                                    <th class="py-2.5 px-3" data-i18n="th_logs_cat">Kategori</th>
                                    <th class="py-2.5 px-3" data-i18n="th_logs_event">Peristiwa &amp; Keterangan</th>
                                    <th class="py-2.5 px-3" data-i18n="th_logs_ip">Alamat IP</th>
                                </tr>
                            </thead>
                            <tbody id="activityLogsTableBody" class="divide-y divide-ocean-border/60 text-xs">
                                <tr><td colspan="5" class="py-6 text-center text-ocean-muted" data-i18n="logs_loading">Memuatkan rekod log aktiviti...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <?php if ($isAdmin): ?>
    <!-- Modal Atur Kawalan Akses Staf (Staff Permissions) -->
    <div id="modalStaffPermissions" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm hidden" onclick="if(event.target === this) closeStaffPermissionsModal()">
        <div class="bg-ocean-panel border border-ocean-border rounded-2xl w-full max-w-md p-5 sm:p-6 shadow-2xl relative">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-ocean-border">
                <div class="flex items-center gap-2.5 text-ocean-text">
                    <div class="w-8 h-8 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center border border-amber-500/30">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-sm sm:text-base font-jakarta" data-i18n="modal_perm_title">Kawalan Akses Staf</h3>
                        <p id="permStaffSubtitle" class="text-[11px] text-ocean-muted" data-i18n="modal_perm_sub">Pilih modul yang dibenarkan untuk pembantu kedai.</p>
                    </div>
                </div>
                <button type="button" onclick="closeStaffPermissionsModal()" class="text-ocean-muted hover:text-ocean-text p-1.5 rounded-lg hover:bg-ocean-input transition-colors cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
            <form onsubmit="submitStaffPermissions(event)" class="space-y-3">
                <input type="hidden" id="permStaffUserId" value="0">

                <label class="flex items-start gap-3 p-3 rounded-xl bg-ocean-input border border-ocean-border hover:border-ocean-primary/60 cursor-pointer transition-colors">
                    <input type="checkbox" id="perm_manage_orders" class="mt-0.5 rounded accent-ocean-primary w-4 h-4 shrink-0">
                    <div>
                        <div class="text-xs font-bold text-ocean-text" data-i18n="perm_orders_title">Urus Pesanan &amp; Status</div>
                        <div class="text-[11px] text-ocean-muted" data-i18n="perm_orders_desc">Lihat senarai transaksi, kemas kini harga jualan &amp; status pesanan (Tertunda, Diproses, Berjaya).</div>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-3 rounded-xl bg-ocean-input border border-ocean-border hover:border-ocean-primary/60 cursor-pointer transition-colors">
                    <input type="checkbox" id="perm_view_invoices" class="mt-0.5 rounded accent-ocean-primary w-4 h-4 shrink-0">
                    <div>
                        <div class="text-xs font-bold text-ocean-text" data-i18n="perm_inv_title">Lihat Invois, Resit &amp; Saluran Bayaran</div>
                        <div class="text-[11px] text-ocean-muted" data-i18n="perm_inv_desc">Akses bahagian Invois, Resit &amp; statistik Gerbang Pembayaran.</div>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-3 rounded-xl bg-ocean-input border border-ocean-border hover:border-ocean-primary/60 cursor-pointer transition-colors">
                    <input type="checkbox" id="perm_manage_products" class="mt-0.5 rounded accent-ocean-primary w-4 h-4 shrink-0">
                    <div>
                        <div class="text-xs font-bold text-ocean-text" data-i18n="perm_prod_title">Urus Produk, Harga &amp; Jualan Kilat</div>
                        <div class="text-[11px] text-ocean-muted" data-i18n="perm_prod_desc">Tambah atau sunting Pakej Harga Produk, Jualan Kilat &amp; Katalog Produk.</div>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-3 rounded-xl bg-ocean-input border border-red-500/30 hover:border-red-400/60 cursor-pointer transition-colors">
                    <input type="checkbox" id="perm_view_cost" class="mt-0.5 rounded accent-red-500 w-4 h-4 shrink-0">
                    <div>
                        <div class="text-xs font-bold text-red-400" data-i18n="perm_cost_title">Lihat Kos Modal &amp; Keuntungan Bersih</div>
                        <div class="text-[11px] text-ocean-muted" data-i18n="perm_cost_desc">Papar kad Untung Bersih, kolum Kos Modal dan halaman Kos Modal Produk (Sensitif).</div>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-3 rounded-xl bg-ocean-input border border-red-500/30 hover:border-red-400/60 cursor-pointer transition-colors">
                    <input type="checkbox" id="perm_delete_records" class="mt-0.5 rounded accent-red-500 w-4 h-4 shrink-0">
                    <div>
                        <div class="text-xs font-bold text-red-400" data-i18n="perm_del_title">Padam Rekod Pesanan &amp; Produk</div>
                        <div class="text-[11px] text-ocean-muted" data-i18n="perm_del_desc">Benarkan butang Padam bagi rekod transaksi atau pakej servis.</div>
                    </div>
                </label>

                <div class="p-2.5 rounded-lg bg-ocean-body/60 border border-ocean-border text-[11px] text-ocean-muted flex items-start gap-2">
                    <i class="fa-solid fa-lock text-[#38bdf8] mt-0.5 shrink-0"></i>
                    <span data-i18n-html="perm_lock_html">Sekatan Tetap: Akaun <b>Staf</b> tidak dibenarkan mengakses Pengurusan Pengguna, Tetapan Sistem atau Sasaran Bulanan.</span>
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" onclick="closeStaffPermissionsModal()" class="px-3.5 py-2 rounded-xl bg-ocean-input hover:bg-ocean-border text-ocean-text text-xs font-medium transition-colors cursor-pointer" data-i18n="btn_cancel">
                        Batal
                    </button>
                    <button type="submit" id="btnSaveStaffPerms" class="px-4 py-2 rounded-xl bg-ocean-primary hover:bg-ocean-secondary text-white text-xs font-bold shadow-md transition-colors flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-check"></i> <span data-i18n="btn_save_perms">Simpan Kawalan Akses</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Daftar Akaun Staf / Admin Baharu -->
    <div id="modalCreateStaff" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm hidden" onclick="if(event.target === this) closeCreateStaffModal()">
        <div class="bg-ocean-panel border border-ocean-border rounded-2xl w-full max-w-lg p-5 sm:p-6 shadow-2xl relative max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-ocean-border">
                <div class="flex items-center gap-2.5 text-ocean-text">
                    <div class="w-8 h-8 rounded-lg bg-ocean-primary/20 text-[#38bdf8] flex items-center justify-center border border-ocean-primary/30">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-sm sm:text-base font-jakarta" data-i18n="modal_staff_title">Tambah Akaun Staf / Admin</h3>
                        <p class="text-[11px] text-ocean-muted" data-i18n="modal_staff_sub">Cipta akaun pembantu kedai dengan kawalan akses khusus.</p>
                    </div>
                </div>
                <button type="button" onclick="closeCreateStaffModal()" class="text-ocean-muted hover:text-ocean-text p-1.5 rounded-lg hover:bg-ocean-input transition-colors cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
            <form id="createStaffForm" onsubmit="submitCreateStaffForm(event)" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-ocean-muted mb-1" data-i18n="staff_name_label">Nama Penuh</label>
                        <input type="text" id="new_staff_name" data-i18n-placeholder="staff_name_ph" placeholder="cth: Ahmad Pembantu" required class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                    </div>
                    <div>
                        <label class="block text-xs text-ocean-muted mb-1" data-i18n="staff_phone_label">No. WhatsApp</label>
                        <input type="text" id="new_staff_phone" data-i18n-placeholder="staff_phone_ph" placeholder="cth: 0123456789" required class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-ocean-muted mb-1" data-i18n="staff_email_label">Alamat Emel</label>
                        <input type="email" id="new_staff_email" placeholder="staf@azzstore.com" required class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                    </div>
                    <div>
                        <label class="block text-xs text-ocean-muted mb-1" data-i18n="staff_pass_label">Kata Laluan (Min. 6 aksara)</label>
                        <input type="password" id="new_staff_password" minlength="6" placeholder="••••••••" required class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-ocean-muted mb-1" data-i18n="staff_role_label">Peranan Akaun</label>
                    <select id="new_staff_role" onchange="toggleCreateStaffPermsSection()" class="w-full bg-ocean-input border border-ocean-border rounded-lg px-3 py-2 text-sm text-ocean-text outline-none focus:border-ocean-primary cursor-pointer">
                        <option value="staff" data-i18n="staff_role_opt_staff" selected>Staf / Pembantu Kedai (Akses Terhad)</option>
                        <option value="admin" data-i18n="staff_role_opt_admin">Admin Azzstore (Akses Penuh)</option>
                    </select>
                </div>

                <div id="createStaffPermsWrapper" class="p-3.5 rounded-xl bg-ocean-body/50 border border-ocean-border space-y-2">
                    <p class="text-xs font-bold text-ocean-text mb-1" data-i18n="staff_perms_heading">Kebenaran Akses Staf:</p>
                    <label class="flex items-center gap-2.5 text-xs text-ocean-text cursor-pointer">
                        <input type="checkbox" id="new_perm_manage_orders" checked class="rounded accent-ocean-primary w-4 h-4">
                        <span data-i18n="staff_perm_orders">Urus Pesanan &amp; Status Transaksi</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-xs text-ocean-text cursor-pointer">
                        <input type="checkbox" id="new_perm_view_invoices" checked class="rounded accent-ocean-primary w-4 h-4">
                        <span data-i18n="staff_perm_inv">Lihat Invois, Resit &amp; Pembayaran</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-xs text-ocean-text cursor-pointer">
                        <input type="checkbox" id="new_perm_manage_products" checked class="rounded accent-ocean-primary w-4 h-4">
                        <span data-i18n="staff_perm_prod">Urus Produk, Harga &amp; Jualan Kilat</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-xs text-red-400 cursor-pointer">
                        <input type="checkbox" id="new_perm_view_cost" class="rounded accent-red-500 w-4 h-4">
                        <span data-i18n="staff_perm_cost">Lihat Kos Modal Produk &amp; Keuntungan Bersih</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-xs text-red-400 cursor-pointer">
                        <input type="checkbox" id="new_perm_delete_records" class="rounded accent-red-500 w-4 h-4">
                        <span data-i18n="staff_perm_del">Benarkan Padam Rekod Pesanan / Produk</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" onclick="closeCreateStaffModal()" class="px-3.5 py-2 rounded-xl bg-ocean-input hover:bg-ocean-border text-ocean-text text-xs font-medium transition-colors cursor-pointer" data-i18n="btn_cancel">
                        Batal
                    </button>
                    <button type="submit" id="btnCreateStaffSubmit" class="px-4 py-2 rounded-xl bg-ocean-primary hover:bg-ocean-secondary text-white text-xs font-bold shadow-md transition-colors flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-user-check"></i> <span data-i18n="btn_create_account">Cipta Akaun</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Akaun Sendiri (Sama Seperti Tetapan Profil) -->
    <div id="modalEditOwnAccount" class="profile-modal-overlay" onclick="if(event.target === this) closeEditOwnAccountModal()">
        <div class="profile-modal-container">
            <button type="button" class="auth-close-btn" onclick="closeEditOwnAccountModal()">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <!-- Bahagian 1: Maklumat Profil & Muat Naik Gambar -->
            <div class="profile-section-card">
                <div class="profile-header-user">
                    <div class="profile-avatar-wrapper">
                        <img id="editOwnAvatarPreview" src="<?= htmlspecialchars($adminAvatar) ?>" alt="Avatar User" class="profile-avatar-img">
                        <span class="profile-avatar-badge"><i class="fa-brands fa-instagram"></i></span>
                    </div>
                    <div class="profile-user-info">
                        <h3 id="editOwnDisplayName" class="profile-user-name"><?= htmlspecialchars($adminName) ?></h3>
                        <p id="editOwnDisplayEmail" class="profile-user-email"><?= htmlspecialchars($adminEmail) ?></p>
                    </div>
                </div>

                <button type="button" class="btn-theme-ocean" style="margin-bottom: 18px;" onclick="document.getElementById('editOwnAvatarUpload').click()" data-i18n="btn_upload_avatar">
                    Muat Naik Foto Profil
                </button>
                <input type="file" id="editOwnAvatarUpload" style="display: none;" accept="image/*" onchange="handleAdminAvatarUpload(event)">

                <div class="profile-field-group">
                    <label data-i18n="own_name_label">Nama Penuh</label>
                    <input type="text" id="edit_own_name" class="profile-field-input" value="<?= htmlspecialchars($adminName) ?>">
                </div>

                <div class="profile-field-group">
                    <label data-i18n="own_email_label">Emel</label>
                    <input type="email" id="edit_own_email" class="profile-field-input" value="<?= htmlspecialchars($adminEmail) ?>" readonly>
                </div>

                <div class="profile-field-group">
                    <label data-i18n="own_phone_label">Nombor WhatsApp</label>
                    <input type="tel" id="edit_own_phone" class="profile-field-input" value="<?= htmlspecialchars($adminUser['phone'] ?? '') ?>">
                </div>

                <button type="button" class="btn-theme-ocean" onclick="submitEditOwnProfileInfo(this)" data-i18n="btn_save_changes">
                    Simpan Perubahan
                </button>
            </div>

            <!-- Bahagian 2: Keselamatan Kata Laluan -->
            <div class="profile-section-card">
                <h3 class="profile-section-title" data-i18n="own_pass_title">Keselamatan Kata Laluan</h3>
                <div class="profile-field-group">
                    <label data-i18n="own_old_pass_label">Kata Laluan Lama</label>
                    <div class="profile-pass-wrapper">
                        <input type="password" id="edit_own_old_password" class="profile-field-input" data-i18n-placeholder="own_old_pass_ph" placeholder="Masukkan Kata Laluan Lama">
                        <span class="profile-pass-toggle" onclick="toggleAdminPassVisibility('edit_own_old_password', this)">
                            <i class="fa-regular fa-eye-slash"></i>
                        </span>
                    </div>
                </div>
                <div class="profile-field-group">
                    <label data-i18n="own_new_pass_label">Kata Laluan Baharu</label>
                    <div class="profile-pass-wrapper">
                        <input type="password" id="edit_own_password" class="profile-field-input" data-i18n-placeholder="own_new_pass_ph" placeholder="Masukkan Kata Laluan Baharu">
                        <span class="profile-pass-toggle" onclick="toggleAdminPassVisibility('edit_own_password', this)">
                            <i class="fa-regular fa-eye-slash"></i>
                        </span>
                    </div>
                </div>
                <div class="profile-field-group">
                    <label data-i18n="own_confirm_pass_label">Sahkan Kata Laluan</label>
                    <div class="profile-pass-wrapper">
                        <input type="password" id="edit_own_confirm_password" class="profile-field-input" data-i18n-placeholder="own_confirm_pass_ph" placeholder="Sahkan Kata Laluan Baharu">
                        <span class="profile-pass-toggle" onclick="toggleAdminPassVisibility('edit_own_confirm_password', this)">
                            <i class="fa-regular fa-eye-slash"></i>
                        </span>
                    </div>
                </div>
                <button type="button" class="btn-theme-ocean" onclick="submitEditOwnPassword(this)" data-i18n="btn_save_changes">
                    Simpan Perubahan
                </button>
            </div>

            <!-- Bahagian 3: Keselamatan PIN -->
            <div class="profile-section-card">
                <h3 class="profile-section-title" data-i18n="own_pin_title">Keselamatan PIN</h3>
                <div class="profile-field-group">
                    <label data-i18n="own_otp_label">OTP</label>
                    <input type="text" id="edit_own_pin_otp" class="profile-field-input" data-i18n-placeholder="own_otp_ph" placeholder="Masukkan OTP">
                </div>
                <div class="profile-field-group">
                    <label data-i18n="own_new_pin_label">PIN Baharu</label>
                    <div class="profile-pass-wrapper">
                        <input type="password" id="edit_own_pin" class="profile-field-input" data-i18n-placeholder="own_new_pin_ph" placeholder="Masukkan PIN Baharu" maxlength="6">
                        <span class="profile-pass-toggle" onclick="toggleAdminPassVisibility('edit_own_pin', this)">
                            <i class="fa-regular fa-eye-slash"></i>
                        </span>
                    </div>
                </div>
                <div class="profile-field-group">
                    <label data-i18n="own_confirm_pin_label">Sahkan PIN</label>
                    <div class="profile-pass-wrapper">
                        <input type="password" id="edit_own_pin_confirm" class="profile-field-input" data-i18n-placeholder="own_confirm_pin_ph" placeholder="Masukkan Pengesahan PIN" maxlength="6">
                        <span class="profile-pass-toggle" onclick="toggleAdminPassVisibility('edit_own_pin_confirm', this)">
                            <i class="fa-regular fa-eye-slash"></i>
                        </span>
                    </div>
                </div>
                <div class="profile-dual-btns">
                    <button type="button" class="btn-secondary-otp" onclick="handleAdminSendOtp(this)" data-i18n="btn_send_otp">Kirim OTP</button>
                    <button type="button" class="btn-theme-ocean" style="flex: 1.2;" onclick="submitEditOwnPin(this)" data-i18n="btn_save_changes">Simpan Perubahan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Sasaran Bulanan -->
    <div id="modalEditMonthlyTarget" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm hidden" onclick="if(event.target === this) closeEditMonthlyTargetModal()">
        <div class="bg-ocean-panel border border-ocean-border rounded-2xl w-full max-w-sm p-5 sm:p-6 shadow-2xl relative">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-ocean-border">
                <div class="flex items-center gap-2.5 text-ocean-text">
                    <div class="w-8 h-8 rounded-lg bg-ocean-primary/20 text-[#38bdf8] flex items-center justify-center border border-ocean-primary/30">
                        <i class="fa-solid fa-bullseye"></i>
                    </div>
                    <h3 class="font-bold text-sm sm:text-base font-jakarta" data-i18n="modal_target_title">Edit Sasaran Bulanan</h3>
                </div>
                <button type="button" onclick="closeEditMonthlyTargetModal()" class="text-ocean-muted hover:text-ocean-text p-1.5 rounded-lg hover:bg-ocean-input transition-colors">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
            <form onsubmit="handleSaveMonthlyTarget(event)">
                <label class="block text-xs text-ocean-muted mb-1.5" data-i18n="modal_target_label">Jumlah Sasaran Jualan Bulanan (Min. RM 1,000)</label>
                <div class="relative mb-5">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-ocean-muted">RM</span>
                    <input type="number" id="inputNewMonthlyTarget" step="500" min="1000" placeholder="1000" required class="w-full bg-ocean-input border border-ocean-border rounded-xl pl-11 pr-4 py-2.5 text-ocean-text text-sm font-semibold outline-none focus:border-ocean-primary transition-colors">
                </div>
                <div class="flex justify-end gap-2.5">
                    <button type="button" onclick="closeEditMonthlyTargetModal()" class="px-3.5 py-2 rounded-xl bg-ocean-input hover:bg-ocean-border text-ocean-text text-xs font-medium transition-colors" data-i18n="btn_cancel">
                        Batal
                    </button>
                    <button type="submit" id="btnSaveMonthlyTarget" class="px-4 py-2 rounded-xl bg-ocean-primary hover:bg-ocean-secondary text-white text-xs font-bold shadow-md transition-colors flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i> <span data-i18n="btn_save_target">Simpan Sasaran</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Data Dinamik untuk Chart.js & Pengurusan Produk -->
    <?php
    $staffPermsLookup = [];
    if ($isAdmin) {
        foreach ($allUsers as $uRow) {
            $rName = strtolower(trim($uRow['role'] ?? 'member'));
            $uAvatarUrl = (!empty($uRow['avatar']) && file_exists(__DIR__ . '/' . $uRow['avatar']))
                ? $uRow['avatar']
                : $defaultAvatar;
            $staffPermsLookup[(int)$uRow['id']] = [
                'id'          => (int)$uRow['id'],
                'full_name'   => $uRow['full_name'] ?? '',
                'email'       => $uRow['email'] ?? '',
                'phone'       => $uRow['phone'] ?? '',
                'avatar'      => $uAvatarUrl,
                'role'        => $rName,
                'permissions' => resolveUserPermissions($rName, $uRow['staff_permissions'] ?? null, $defaultStaffPerms)
            ];
        }
    }
    ?>
    <script id="adminRuntimeDataJson" type="application/json"><?= json_encode([
        'packages'    => $servicePackages,
        'flash_sales' => $flashSales,
        'catalog'     => $catalogServices,
        'staff_users' => $staffPermsLookup,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
    <script>
        window.ADMIN_CHART_LABELS      = <?= json_encode($chartLabels) ?>;
        window.ADMIN_CHART_LABELS_BI   = <?= json_encode($chartLabelsBI) ?>;
        window.ADMIN_CHART_DATA        = <?= json_encode($chartDataValues) ?>;
        window.ADMIN_PACKAGES          = <?= json_encode($servicePackages, JSON_UNESCAPED_SLASHES) ?>;
        window.ADMIN_FLASH_SALES       = <?= json_encode($flashSales, JSON_UNESCAPED_SLASHES) ?>;
        window.ADMIN_CATALOG           = <?= json_encode($catalogServices, JSON_UNESCAPED_SLASHES) ?>;
        window.ADMIN_PAGE_GUIDES       = <?= json_encode($adminPageGuides, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        window.ADMIN_NOTIFICATIONS     = <?= json_encode($initialNotifPayload, JSON_UNESCAPED_SLASHES) ?>;
        window.ADMIN_USER_ROLE         = <?= json_encode($currentUserRole) ?>;
        window.ADMIN_CURRENT_USER_ID   = <?= (int)$currentUserId ?>;
        window.ADMIN_PERMISSIONS       = <?= json_encode($userPerms) ?>;
        window.ADMIN_MONTH_SALES_MAP   = <?= json_encode($monthlySalesMap) ?>;
        window.ADMIN_STAFF_USERS       = <?= json_encode($staffPermsLookup, JSON_UNESCAPED_SLASHES) ?>;
        window.ADMIN_ACTIVITY_LOGS     = <?= json_encode($activityLogsPayload['logs'], JSON_UNESCAPED_SLASHES) ?>;
        window.ADMIN_ACTIVITY_STATS    = <?= json_encode($activityLogsPayload['stats']) ?>;
        window.currentMonthlyTarget    = <?= (float)$monthlyTarget ?>;
        window.selectedDashMonth       = '<?= date('Y-m') ?>';
    </script>

    <!-- Fail JavaScript Khusus Admin Dashboard -->
    <script src="js/admin.js?v=<?= time() ?>"></script>
</body>
</html>
