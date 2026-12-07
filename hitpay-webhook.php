<?php
/**
 * hitpay-webhook.php - Penerima Webhook Pelayan-ke-Pelayan HitPay.
 * Mengesahkan tandatangan HMAC-SHA256 menggunakan Salt sebelum mengemas kini status pesanan.
 */
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/hitpay-gateway.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$rawBody   = (string)file_get_contents('php://input');
$headerSig = (string)($_SERVER['HTTP_HITPAY_SIGNATURE'] ?? ($_SERVER['HTTP_X_HITPAY_SIGNATURE'] ?? ''));
$postData  = $_POST;

if (!hitpayVerifyWebhookSignature($rawBody, $headerSig, $postData)) {
    @error_log('[Azzstore][HitPay Webhook] Invalid signature rejected.');
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid signature']);
    exit;
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    $payload = $postData;
}

$orderId   = trim((string)($payload['reference_number'] ?? ''));
$requestId = trim((string)($payload['payment_request_id'] ?? ($payload['id'] ?? '')));

if ($orderId === '' && $requestId !== '') {
    try {
        $stmtFind = $pdo->prepare("SELECT order_id FROM payment_transactions WHERE gateway_request_id = ? LIMIT 1");
        $stmtFind->execute([$requestId]);
        $foundOrd = $stmtFind->fetchColumn();
        if ($foundOrd) {
            $orderId = (string)$foundOrd;
        }
    } catch (Throwable $e) {
        azzstoreLogServerError('hitpay_webhook_lookup', $e);
    }
}

if ($orderId === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing reference_number']);
    exit;
}

try {
    // Semakan pengesahan silang terus dari API HitPay jika request_id tersedia
    $verifiedData = $payload;
    if ($requestId !== '') {
        $liveStatus = hitpayGetPaymentRequestStatus($requestId);
        if (!empty($liveStatus['success']) && is_array($liveStatus['data'])) {
            $verifiedData = $liveStatus['data'];
        }
    }

    hitpaySyncOrderStatusFromGateway($pdo, $orderId, $verifiedData, 'webhook');
    http_response_code(200);
    echo json_encode(['status' => 'ok']);
} catch (Throwable $e) {
    azzstoreLogServerError('hitpay_webhook_sync', $e);
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Internal server error']);
}
