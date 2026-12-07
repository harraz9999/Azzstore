<?php
// reviews.php - API Ulasan & Komen Pelanggan (Wajib Log Masuk & Diselaraskan dengan Panel Admin)
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

function sanitizeReviewPageSlug(string $raw): string {
    $slug = strtolower(trim($raw));
    $slug = preg_replace('/\.php$/i', '', $slug);
    $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
    return $slug !== '' ? substr($slug, 0, 60) : 'general';
}

function formatReviewTimeLabel(?string $createdAt): string {
    if (!$createdAt) {
        return 'Disahkan';
    }
    $ts = strtotime($createdAt);
    if (!$ts) {
        return 'Disahkan';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Baru sahaja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' minit lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' jam lalu';
    }
    return date('d M Y, h:i A', $ts);
}

function importLegacyReviewBatch(PDO $pdo, string $pageSlug, array $items, string $defaultTag = ''): int {
    if (empty($items)) {
        return 0;
    }

    $stmtCheck = $pdo->prepare("
        SELECT COUNT(*) FROM product_reviews
        WHERE page_slug = :slug AND customer_name = :name AND comment = :comment
    ");
    $stmtIns = $pdo->prepare("
        INSERT INTO product_reviews (page_slug, customer_name, rating, comment, service_tag, user_id)
        VALUES (:slug, :name, :rating, :comment, :tag, :uid)
    ");

    // joki-rank & jasa-callback disimpan secara push (lama -> baharu), halaman lain secara unshift (baharu -> lama)
    $orderedItems = in_array($pageSlug, ['joki-rank', 'jasa-callback'], true)
        ? array_slice($items, 0, 100)
        : array_reverse(array_slice($items, 0, 100));

    $imported = 0;
    $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    foreach ($orderedItems as $it) {
        if (!is_array($it)) continue;
        $name    = mb_substr(trim((string)($it['name'] ?? '')), 0, 100);
        $comment = mb_substr(trim((string)($it['comment'] ?? $it['text'] ?? '')), 0, 1500);
        $rating  = max(1, min(5, (int)($it['rating'] ?? 5)));
        $tag     = mb_substr(trim((string)($it['serviceTag'] ?? $defaultTag)), 0, 150);

        if ($name === '' || $comment === '') continue;

        $stmtCheck->execute([':slug' => $pageSlug, ':name' => $name, ':comment' => $comment]);
        if ((int)$stmtCheck->fetchColumn() === 0) {
            $stmtIns->execute([
                ':slug'    => $pageSlug,
                ':name'    => $name,
                ':rating'  => $rating,
                ':comment' => $comment,
                ':tag'     => $tag,
                ':uid'     => $uid,
            ]);
            $imported++;
        }
    }

    return $imported;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $pageSlug = sanitizeReviewPageSlug($_GET['page'] ?? '');
        $stmt = $pdo->prepare("
            SELECT id, page_slug, customer_name, rating, comment, service_tag, created_at
            FROM product_reviews
            WHERE page_slug = :slug
            ORDER BY id DESC
            LIMIT 200
        ");
        $stmt->execute([':slug' => $pageSlug]);
        $rows = $stmt->fetchAll();

        $reviews = [];
        foreach ($rows as $r) {
            $reviews[] = [
                'id'         => (int)$r['id'],
                'name'       => (string)$r['customer_name'],
                'rating'     => max(1, min(5, (int)$r['rating'])),
                'comment'    => (string)$r['comment'],
                'serviceTag' => (string)$r['service_tag'],
                'time'       => formatReviewTimeLabel($r['created_at'] ?? null),
            ];
        }

        echo json_encode([
            'status'  => 'success',
            'reviews' => $reviews,
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $rawBody = file_get_contents('php://input');
        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        azzstoreRequireCsrfOrExit($payload);

        $action = trim((string)($payload['action'] ?? 'submit'));

        // Migrasi ulasan lama dari localStorage (Hanya Admin/Staff disahkan sahaja dibenarkan)
        if ($action === 'sync_legacy_bulk' || $action === 'sync_legacy') {
            $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
            $roleAllowed = false;
            if ($uid > 0) {
                $stmtRole = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
                $stmtRole->execute([$uid]);
                $dbRole = strtolower(trim((string)$stmtRole->fetchColumn()));
                $roleAllowed = in_array($dbRole, ['admin', 'staff'], true);
            }
            if (!$roleAllowed) {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Akses ditolak! Hanya Admin atau Staf dibenarkan menyegerakkan data lama.']);
                exit;
            }

            if ($action === 'sync_legacy_bulk') {
                $batches = isset($payload['batches']) && is_array($payload['batches']) ? $payload['batches'] : [];
                $totalImported = 0;
                foreach ($batches as $rawSlug => $batchInfo) {
                    $slug = sanitizeReviewPageSlug((string)$rawSlug);
                    $items = [];
                    $defaultTag = '';
                    if (is_array($batchInfo) && isset($batchInfo['items']) && is_array($batchInfo['items'])) {
                        $items = $batchInfo['items'];
                        $defaultTag = (string)($batchInfo['defaultTag'] ?? '');
                    } elseif (is_array($batchInfo)) {
                        $items = $batchInfo;
                    }
                    $totalImported += importLegacyReviewBatch($pdo, $slug, $items, $defaultTag);
                }
                echo json_encode(['status' => 'success', 'imported' => $totalImported]);
                exit;
            }

            $pageSlug = sanitizeReviewPageSlug((string)($payload['page_slug'] ?? ''));
            $items    = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : [];
            $imported = importLegacyReviewBatch($pdo, $pageSlug, $items, (string)($payload['defaultTag'] ?? ''));
            echo json_encode(['status' => 'success', 'imported' => $imported]);
            exit;
        }

        // Hantar ulasan baharu (WAJIB LOG MASUK TERLEBIH DAHULU)
        if ($action === 'submit') {
            if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
                echo json_encode([
                    'status'       => 'error',
                    'require_auth' => true,
                    'message'      => 'Sila log masuk ke akaun anda terlebih dahulu untuk menghantar komen & ulasan!'
                ]);
                exit;
            }

            $userId   = (int)$_SESSION['user_id'];
            $pageSlug = sanitizeReviewPageSlug((string)($payload['page_slug'] ?? ''));
            $rawName  = trim((string)($payload['name'] ?? ''));
            if ($rawName === '' || strtolower($rawName) === 'tetamu') {
                $rawName = trim((string)($_SESSION['user_name'] ?? 'Ahli Azzstore'));
            }
            $name    = mb_substr($rawName !== '' ? $rawName : 'Ahli Azzstore', 0, 100);
            $comment = mb_substr(trim((string)($payload['comment'] ?? '')), 0, 1500);
            $rating  = max(1, min(5, (int)($payload['rating'] ?? 5)));
            $tag     = mb_substr(trim((string)($payload['serviceTag'] ?? '')), 0, 150);

            if ($comment === '') {
                echo json_encode(['status' => 'error', 'message' => 'Sila tulis komen atau ulasan anda terlebih dahulu.']);
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO product_reviews (page_slug, customer_name, rating, comment, service_tag, user_id)
                VALUES (:slug, :name, :rating, :comment, :tag, :uid)
            ");
            $stmt->execute([
                ':slug'    => $pageSlug,
                ':name'    => $name,
                ':rating'  => $rating,
                ':comment' => $comment,
                ':tag'     => $tag,
                ':uid'     => $userId,
            ]);

            if (function_exists('logActivityEvent')) {
                logActivityEvent($pdo, 'review_submitted', 'products', "Ulasan baharu ({$rating}★) dihantar oleh '{$name}' pada halaman '{$pageSlug}'.");
            }

            echo json_encode([
                'status'  => 'success',
                'message' => 'Terima kasih! Ulasan anda telah berjaya disimpan.',
            ]);
            exit;
        }

        echo json_encode(['status' => 'error', 'message' => 'Tindakan tidak sah.']);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Kaedah permintaan tidak disokong.']);
} catch (Throwable $e) {
    azzstoreLogServerError('reviews', $e);
    echo json_encode(['status' => 'error', 'message' => 'Ralat pelayan semasa memproses ulasan. Sila cuba sebentar lagi.']);
}
