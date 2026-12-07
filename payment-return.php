<?php
/**
 * payment-return.php - Pengesahan Pelayan-ke-Pelayan Apabila Pelanggan Kembali dari HitPay.
 * TIDAK mempercayai parameter GET mentah; sentiasa menyemak status sebenar melalui API HitPay
 * sebelum mengemas kini status pesanan dan mengalih arah ke `invoice.php`.
 */
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/hitpay-gateway.php';

$invoiceParam = trim((string)($_GET['invoice'] ?? ($_GET['reference'] ?? '')));
if ($invoiceParam === '') {
    header('Location: sejarah-transaksi.php');
    exit;
}

try {
    $stmtTx = $pdo->prepare("SELECT gateway_request_id, gateway_status FROM payment_transactions WHERE order_id = ? LIMIT 1");
    $stmtTx->execute([$invoiceParam]);
    $txRow = $stmtTx->fetch(PDO::FETCH_ASSOC);

    if ($txRow && !empty($txRow['gateway_request_id'])) {
        $gwRes = hitpayGetPaymentRequestStatus((string)$txRow['gateway_request_id']);
        if (!empty($gwRes['success']) && is_array($gwRes['data'])) {
            $sync = hitpaySyncOrderStatusFromGateway($pdo, $invoiceParam, $gwRes['data'], 'return_verify');
            $gwSt = $sync['gateway_status'] ?? '';
            if ($gwSt === 'completed') {
                $_SESSION['payment_flash_toast'] = [
                    'title'   => 'Pembayaran Berjaya',
                    'message' => "Pembayaran untuk invois {$invoiceParam} telah disahkan! Pesanan anda sedang diproses.",
                    'variant' => 'success',
                ];
            } elseif (in_array($gwSt, ['failed', 'expired', 'canceled', 'cancelled'], true)) {
                $_SESSION['payment_flash_toast'] = [
                    'title'   => 'Pembayaran Tidak Dilengkapkan',
                    'message' => "Transaksi pembayaran bagi {$invoiceParam} telah dibatalkan atau gagal.",
                    'variant' => 'error',
                ];
            } else {
                $_SESSION['payment_flash_toast'] = [
                    'title'   => 'Menunggu Pengesahan Bayaran',
                    'message' => "Status invois {$invoiceParam} masih menunggu pengesahan pembayaran.",
                    'variant' => '',
                ];
            }
        }
    }
} catch (Throwable $e) {
    azzstoreLogServerError('payment_return', $e);
}

header('Location: invoice.php?invoice=' . rawurlencode($invoiceParam));
exit;
