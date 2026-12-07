<?php
/**
 * receipt-pdf.php - Penjana PDF Invois / Resit Rasmi Azzstore (Pure PHP, tanpa pustaka luar)
 * & Pembantu Penghantaran Emel Notifikasi Pelanggan berserta Lampiran PDF.
 */

require_once __DIR__ . '/smtp-mailer.php';

/**
 * Pastikan lajur penjejakan penghantaran emel wujud dalam jadual `orders`.
 */
function ensureOrderEmailTrackingColumns(PDO $pdo): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $cols = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN);
        if (is_array($cols)) {
            if (!in_array('paid_email_sent_at', $cols, true)) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN paid_email_sent_at DATETIME NULL DEFAULT NULL");
            }
            if (!in_array('success_email_sent_at', $cols, true)) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN success_email_sent_at DATETIME NULL DEFAULT NULL");
            }
        }
    } catch (Throwable $e) {
        // Abaikan jika gagal menambah lajur; fungsi penghantaran tetap berjalan
    }
}

/**
 * Bersihkan teks kepada ASCII/WinAnsi yang selamat untuk fon standard PDF (Helvetica).
 */
function azzstorePdfSafeText(string $text): string {
    $text = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $text);
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }
    $text = preg_replace('/[^\x20-\x7E\xA0-\xFF]/', '', $text) ?? $text;
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
}

/**
 * Balut teks panjang kepada beberapa baris mengikut had aksara.
 */
function azzstorePdfWrapLines(string $text, int $maxChars = 34, int $maxLines = 3): array {
    $clean = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    if ($clean === '') {
        return ['-'];
    }
    $wrapped = wordwrap($clean, $maxChars, "\n", true);
    $lines   = explode("\n", $wrapped);
    if (count($lines) > $maxLines) {
        $lines = array_slice($lines, 0, $maxLines);
        $lastIdx = $maxLines - 1;
        $lines[$lastIdx] = rtrim(mb_substr($lines[$lastIdx], 0, max(1, $maxChars - 3))) . '...';
    }
    return $lines;
}

/**
 * Anggaran lebar teks (dalam pt) untuk fon standard Helvetica / Helvetica-Bold supaya penjajaran kanan & tengah tepat.
 */
function azzstorePdfApproxWidth(string $text, float $fontSize, bool $bold = false): float {
    $len = strlen($text);
    $factor = $bold ? 0.56 : 0.50;
    $narrow = substr_count($text, 'i') + substr_count($text, 'l') + substr_count($text, 'I')
        + substr_count($text, '.') + substr_count($text, ',') + substr_count($text, ':')
        + substr_count($text, ' ') + substr_count($text, '-');
    $wide = substr_count($text, 'W') + substr_count($text, 'M') + substr_count($text, 'm');
    $effectiveLen = max(0.0, $len - ($narrow * 0.42) + ($wide * 0.28));
    return $effectiveLen * $fontSize * $factor;
}

/**
 * Muat logo Azzstore dalam format JPEG untuk disematkan terus dalam PDF (tanpa bergantung kepada GD).
 */
function azzstorePdfBuildLogoJpeg(): ?array {
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    $jpegPath = __DIR__ . '/images/azzstore-logo-pdf.jpg';
    if (file_exists($jpegPath)) {
        $jpegBytes = @file_get_contents($jpegPath);
        if (is_string($jpegBytes) && $jpegBytes !== '') {
            $info = function_exists('getimagesizefromstring') ? @getimagesizefromstring($jpegBytes) : false;
            $w    = (is_array($info) && !empty($info[0])) ? (int)$info[0] : 180;
            $h    = (is_array($info) && !empty($info[1])) ? (int)$info[1] : 180;
            $cached = [
                'data'   => $jpegBytes,
                'width'  => $w,
                'height' => $h,
            ];
            return $cached;
        }
    }

    $logoPath = __DIR__ . '/images/azzstore-logo.png';
    if (!file_exists($logoPath) || !function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
        $cached = null;
        return null;
    }

    $raw = @file_get_contents($logoPath);
    if ($raw === false || $raw === '') {
        $cached = null;
        return null;
    }

    $src = @imagecreatefromstring($raw);
    if (!$src) {
        $cached = null;
        return null;
    }

    $srcW  = imagesx($src);
    $srcH  = imagesy($src);
    $size  = 180;
    $dst   = imagecreatetruecolor($size, $size);
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefill($dst, 0, 0, $white);
    imagealphablending($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, $srcW, $srcH);

    ob_start();
    imagejpeg($dst, null, 92);
    $jpegBytes = ob_get_clean();
    imagedestroy($src);
    imagedestroy($dst);

    if (!is_string($jpegBytes) || $jpegBytes === '') {
        $cached = null;
        return null;
    }

    $cached = [
        'data'   => $jpegBytes,
        'width'  => $size,
        'height' => $size,
    ];
    return $cached;
}

/**
 * Jana kandungan binari PDF (A4) mengikut gaya rasmi #print-invoice-layout di invoice.php.
 */
function buildAzzstoreReceiptPdf(array $order, string $triggerType = 'order_completed'): string {
    $invoiceNo       = (string)($order['order_id'] ?? 'AZZ-ORDER');
    $serviceName     = (string)($order['service_name'] ?? 'Produk Azzstore');
    $serviceCategory = (string)($order['service_category'] ?? 'Top Up / Servis');
    $orderData       = trim((string)($order['user_game_id'] ?? '-'));
    if ($orderData === '') {
        $orderData = '-';
    }
    $paymentMethod   = trim((string)($order['payment_method'] ?? 'Online Banking / FPX'));
    if ($paymentMethod === '') {
        $paymentMethod = 'Online Banking / FPX';
    }
    $priceFormatted  = 'RM ' . number_format((float)($order['price'] ?? 0), 2);
    $rawDate         = (string)($order['created_at'] ?? date('Y-m-d H:i:s'));
    $ts              = strtotime($rawDate) ?: time();
    $dateFormatted   = date('d M Y, h:i A', $ts);

    $rawStatus = strtolower(trim((string)($order['status'] ?? 'pending')));
    $isCompleted = in_array($rawStatus, ['success', 'completed', 'selesai', 'berjaya', 'done'], true)
        || $triggerType === 'order_completed';

    $docTitle      = $isCompleted ? 'RESIT' : 'INVOIS';
    $docSubTitle   = $isCompleted ? 'RESIT RASMI PEMBAYARAN' : 'SALINAN PELANGGAN';
    $statusLabel   = $isCompleted ? 'SUCCESS' : 'PROCESSING';
    $payLabel      = 'SUCCESS';

    $logoImg = azzstorePdfBuildLogoJpeg();

    // Saiz A4: 595 x 842 pt, margin kiri/kanan 42 pt (lebar kandungan 511 pt)
    $cmds = [];

    // 1. HEADER (.p-header): Kiri Logo Bulat + AZZSTORE, Kanan INVOIS/RESIT
    $cx = 68.0; $cy = 772.0; $r = 26.0; $k = 0.55228 * $r;
    $circlePath = sprintf(
        "%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c",
        $cx, $cy + $r,
        $cx + $k, $cy + $r, $cx + $r, $cy + $k, $cx + $r, $cy,
        $cx + $r, $cy - $k, $cx + $k, $cy - $r, $cx, $cy - $r,
        $cx - $k, $cy - $r, $cx - $r, $cy - $k, $cx - $r, $cy,
        $cx - $r, $cy + $k, $cx - $k, $cy + $r, $cx, $cy + $r
    );

    if ($logoImg !== null) {
        $cmds[] = "q";
        $cmds[] = "52 0 0 52 42 746 cm /Im1 Do";
        $cmds[] = "Q";
    } else {
        $cmds[] = "0.059 0.090 0.165 rg"; // #0f172a
        $cmds[] = $circlePath . " f";
        $cmds[] = "0.118 0.227 0.541 RG 1.5 w"; // #1e3a8a ring
        $cmds[] = $circlePath . " S";
        $cmds[] = "0.220 0.741 0.973 rg"; // #38bdf8 monogram AZ
        $cmds[] = "BT /F2 17 Tf 55 766 Td (AZ) Tj ET";
    }

    // Teks jenama di sebelah logo (.p-brand)
    $cmds[] = "0.059 0.090 0.165 rg"; // #0f172a
    $cmds[] = "BT /F2 23 Tf 104 779 Td (" . azzstorePdfSafeText('AZZSTORE') . ") Tj ET";
    $cmds[] = "0.118 0.161 0.231 rg"; // #1e293b
    $cmds[] = "BT /F2 8.2 Tf 104 763 Td (" . azzstorePdfSafeText('SERVIS 24 JAM NON-STOP.') . ") Tj ET";
    $cmds[] = "BT /F2 8.2 Tf 104 752 Td (" . azzstorePdfSafeText('TOP UP TERMURAH & TERPERCAYA.') . ") Tj ET";

    // Teks Header Kanan (.p-header-right)
    $rightX = 553.0;
    $titleW = azzstorePdfApproxWidth($docTitle, 28.0, true);
    $subW   = azzstorePdfApproxWidth($docSubTitle, 9.5, true);
    $cmds[] = "0.059 0.090 0.165 rg"; // #0f172a
    $cmds[] = sprintf("BT /F2 28 Tf %.2f 772 Td (%s) Tj ET", $rightX - $titleW, azzstorePdfSafeText($docTitle));
    $cmds[] = "0.200 0.255 0.333 rg"; // #334155
    $cmds[] = sprintf("BT /F2 9.5 Tf %.2f 754 Td (%s) Tj ET", $rightX - $subW, azzstorePdfSafeText($docSubTitle));

    // 2. BAR NOMBOR INVOIS SOLID BIRU (.p-invoice-bar: #1e3a8a)
    $cmds[] = "0.118 0.227 0.541 rg"; // #1e3a8a
    $cmds[] = "42 695 511 36 re f";
    $invW = azzstorePdfApproxWidth($invoiceNo, 19.0, true);
    $cmds[] = "1 1 1 rg";
    $cmds[] = sprintf("BT /F2 19 Tf %.2f 706 Td (%s) Tj ET", 297.5 - ($invW / 2.0), azzstorePdfSafeText($invoiceNo));

    // Tarikh Transaksi (.p-date)
    $dateText = 'Tarikh Transaksi: ' . $dateFormatted;
    $dateW    = azzstorePdfApproxWidth($dateText, 10.0, false);
    $cmds[] = "0 0 0 rg";
    $cmds[] = sprintf("BT /F1 10 Tf %.2f 674 Td (%s) Tj ET", 297.5 - ($dateW / 2.0), azzstorePdfSafeText($dateText));

    // 3. DUA KOLOM RINCIAN (.p-body-grid)
    // Kolom Kiri: x = 42..295 (lebar 253), Kolom Kanan: x = 320..553 (lebar 233)
    $cmds[] = "0.059 0.090 0.165 rg"; // #0f172a
    $cmds[] = "BT /F2 12 Tf 42 630 Td (" . azzstorePdfSafeText('RINCIAN PESANAN') . ") Tj ET";
    $cmds[] = "BT /F2 12 Tf 320 630 Td (" . azzstorePdfSafeText('RINCIAN PEMBAYARAN') . ") Tj ET";
    $cmds[] = "0.059 0.090 0.165 RG 1.8 w";
    $cmds[] = "42 622 m 295 622 l S";
    $cmds[] = "320 622 m 553 622 l S";

    // Kolom Kiri: Produk & Harga (.p-product)
    $serviceLines = azzstorePdfWrapLines($serviceName, 34, 3);
    $yLeft = 598.0;
    $cmds[] = "0 0 0 rg";
    foreach ($serviceLines as $idx => $sLine) {
        $suffix = ($idx === count($serviceLines) - 1) ? ' /' : '';
        $cmds[] = sprintf("BT /F2 11.5 Tf 42 %.2f Td (%s) Tj ET", $yLeft, azzstorePdfSafeText($sLine . $suffix));
        $yLeft -= 15.0;
    }
    $cmds[] = "BT /F2 11 Tf 42 " . sprintf('%.2f', $yLeft) . " Td (" . azzstorePdfSafeText($serviceCategory) . ") Tj ET";
    $yLeft -= 20.0;
    $cmds[] = "BT /F2 14 Tf 42 " . sprintf('%.2f', $yLeft) . " Td (" . azzstorePdfSafeText($priceFormatted) . ") Tj ET";
    $yLeft -= 28.0;

    // Jadual Harga Kiri (.p-table-row & .p-total-box)
    $hargaW = azzstorePdfApproxWidth($priceFormatted, 10.0, false);
    $cmds[] = "0 0 0 rg";
    $cmds[] = sprintf("BT /F1 10 Tf 42 %.2f Td (%s) Tj ET", $yLeft, azzstorePdfSafeText('Harga Produk'));
    $cmds[] = sprintf("BT /F1 10 Tf %.2f %.2f Td (%s) Tj ET", 295.0 - $hargaW, $yLeft, azzstorePdfSafeText($priceFormatted));
    $yLeft -= 18.0;

    $feeStr = 'RM 0.00';
    $feeW   = azzstorePdfApproxWidth($feeStr, 10.0, false);
    $cmds[] = sprintf("BT /F1 10 Tf 42 %.2f Td (%s) Tj ET", $yLeft, azzstorePdfSafeText('Fee'));
    $cmds[] = sprintf("BT /F1 10 Tf %.2f %.2f Td (%s) Tj ET", 295.0 - $feeW, $yLeft, azzstorePdfSafeText($feeStr));
    $yLeft -= 30.0;

    // .p-total-box (Solid #1e3a8a dengan teks putih)
    $cmds[] = "0.118 0.227 0.541 rg"; // #1e3a8a
    $cmds[] = sprintf("42 %.2f 253 28 re f", $yLeft - 6.0);
    $totalValW = azzstorePdfApproxWidth($priceFormatted, 12.0, true);
    $cmds[] = "1 1 1 rg";
    $cmds[] = sprintf("BT /F2 12 Tf 52 %.2f Td (%s) Tj ET", $yLeft + 4.0, azzstorePdfSafeText('Total Bayar'));
    $cmds[] = sprintf("BT /F2 12 Tf %.2f %.2f Td (%s) Tj ET", 285.0 - $totalValW, $yLeft + 4.0, azzstorePdfSafeText($priceFormatted));

    // Kolom Kanan: Rincian Pembayaran (.p-payment-list)
    $dataLines = azzstorePdfWrapLines($orderData, 24, 3);
    $yRight = 598.0;
    $rightRows = [
        ['Status Order', $statusLabel],
        ['Status Pembayaran', $payLabel],
    ];
    foreach ($rightRows as $rRow) {
        $valW = azzstorePdfApproxWidth($rRow[1], 10.0, true);
        $cmds[] = "0 0 0 rg";
        $cmds[] = sprintf("BT /F1 10 Tf 320 %.2f Td (%s) Tj ET", $yRight, azzstorePdfSafeText($rRow[0]));
        $cmds[] = sprintf("BT /F2 10 Tf %.2f %.2f Td (%s) Tj ET", 553.0 - $valW, $yRight, azzstorePdfSafeText($rRow[1]));
        $yRight -= 20.0;
    }

    // Baris Data (kanan, boleh berbilang baris)
    $cmds[] = "0 0 0 rg";
    $cmds[] = sprintf("BT /F1 10 Tf 320 %.2f Td (%s) Tj ET", $yRight, azzstorePdfSafeText('Data'));
    foreach ($dataLines as $dLine) {
        $dW = azzstorePdfApproxWidth($dLine, 10.0, true);
        $cmds[] = sprintf("BT /F2 10 Tf %.2f %.2f Td (%s) Tj ET", 553.0 - $dW, $yRight, azzstorePdfSafeText($dLine));
        $yRight -= 14.0;
    }
    $yRight -= 6.0;

    // Baris Nama Pembayaran
    $pmW = azzstorePdfApproxWidth($paymentMethod, 10.0, true);
    $cmds[] = sprintf("BT /F1 10 Tf 320 %.2f Td (%s) Tj ET", $yRight, azzstorePdfSafeText('Nama Pembayaran'));
    $cmds[] = sprintf("BT /F2 10 Tf %.2f %.2f Td (%s) Tj ET", 553.0 - $pmW, $yRight, azzstorePdfSafeText($paymentMethod));
    $yRight -= 32.0;

    // 4. COP "AUTHORIZED BY AZZSTORE" SENGET (.p-stamp: border #1e3a8a, rotate 12 darjah)
    $stampCx = 468.0;
    $stampCy = min($yRight - 18.0, 445.0);
    $rad     = deg2rad(12.0);
    $cos     = cos($rad);
    $sin     = sin($rad);
    $cmds[] = "q";
    $cmds[] = sprintf("%.4f %.4f %.4f %.4f %.2f %.2f cm", $cos, $sin, -$sin, $cos, $stampCx, $stampCy);
    $cmds[] = "0.118 0.227 0.541 RG 1.8 w";
    $cmds[] = "-68 -22 136 44 re S";
    $cmds[] = "0.7 w";
    $cmds[] = "-64 -18 128 36 re S";
    $cmds[] = "0.118 0.227 0.541 rg";
    $authW = azzstorePdfApproxWidth('AUTHORIZED BY', 8.0, true);
    $azzW  = azzstorePdfApproxWidth('AZZSTORE', 13.0, true);
    $cmds[] = sprintf("BT /F2 8 Tf %.2f 4 Td (%s) Tj ET", -($authW / 2.0), azzstorePdfSafeText('AUTHORIZED BY'));
    $cmds[] = sprintf("BT /F2 13 Tf %.2f -11 Td (%s) Tj ET", -($azzW / 2.0), azzstorePdfSafeText('AZZSTORE'));
    $cmds[] = "Q";

    // 5. FOOTER BAWAH (.p-footer)
    $foot1 = 'Terima Kasih atas Pembelian Anda!';
    $foot2 = 'Admin WhatsApp: +6011-56455981';
    $foot1W = azzstorePdfApproxWidth($foot1, 12.0, true);
    $foot2W = azzstorePdfApproxWidth($foot2, 10.0, false);
    $cmds[] = "0 0 0 rg";
    $cmds[] = sprintf("BT /F2 12 Tf %.2f 120 Td (%s) Tj ET", 297.5 - ($foot1W / 2.0), azzstorePdfSafeText($foot1));
    $cmds[] = sprintf("BT /F1 10 Tf %.2f 102 Td (%s) Tj ET", 297.5 - ($foot2W / 2.0), azzstorePdfSafeText($foot2));

    $streamContent = implode("\n", $cmds);
    $streamLen     = strlen($streamContent);

    // Susun Objek PDF 1.4
    $xobjRes = ($logoImg !== null) ? ' /XObject << /Im1 7 0 R >>' : '';
    $objects = [
        1 => "<< /Type /Catalog /Pages 2 0 R >>",
        2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
        3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >>{$xobjRes} >> /Contents 6 0 R >>",
        4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>",
        5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>",
        6 => "<< /Length {$streamLen} >>\nstream\n{$streamContent}\nendstream",
    ];
    if ($logoImg !== null) {
        $imgLen = strlen($logoImg['data']);
        $objects[7] = "<< /Type /XObject /Subtype /Image /Width {$logoImg['width']} /Height {$logoImg['height']} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length {$imgLen} >>\nstream\n{$logoImg['data']}\nendstream";
    }

    $pdf     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [0 => 0];
    foreach ($objects as $num => $body) {
        $offsets[$num] = strlen($pdf);
        $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $count      = count($objects) + 1;
    $pdf .= "xref\n0 {$count}\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i < $count; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

    return $pdf;
}

/**
 * Bina templat emel HTML & teks biasa untuk notifikasi pembayaran / pesanan berjaya.
 */
function buildOrderSuccessEmailTemplate(array $order, string $triggerType = 'order_completed'): array {
    $invoiceNo     = (string)($order['order_id'] ?? '');
    $customerName  = trim((string)($order['customer_name'] ?? 'Pelanggan Azzstore')) ?: 'Pelanggan Azzstore';
    $serviceName   = (string)($order['service_name'] ?? 'Servis Azzstore');
    $orderData     = trim((string)($order['user_game_id'] ?? '-')) ?: '-';
    $paymentMethod = trim((string)($order['payment_method'] ?? 'Online Banking / FPX')) ?: 'Online Banking / FPX';
    $priceStr      = 'RM ' . number_format((float)($order['price'] ?? 0), 2);
    $isCompleted   = ($triggerType === 'order_completed');

    $safeName    = htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8');
    $safeInvoice = htmlspecialchars($invoiceNo, ENT_QUOTES, 'UTF-8');
    $safeService = htmlspecialchars($serviceName, ENT_QUOTES, 'UTF-8');
    $safeData    = htmlspecialchars($orderData, ENT_QUOTES, 'UTF-8');
    $safeMethod  = htmlspecialchars($paymentMethod, ENT_QUOTES, 'UTF-8');
    $safePrice   = htmlspecialchars($priceStr, ENT_QUOTES, 'UTF-8');

    $subject = $isCompleted
        ? "Pesanan Berjaya & Resit Rasmi (#{$invoiceNo}) - Azzstore"
        : "Pembayaran Disahkan & Invois (#{$invoiceNo}) - Azzstore";

    $headline = $isCompleted
        ? "Pesanan Anda Telah Berjaya Diselesaikan!"
        : "Pembayaran Anda Telah Berjaya Disahkan!";

    $intro = $isCompleted
        ? "Berita baik! Pesanan anda di Azzstore telah berjaya disiapkan dan disahkan selesai. Resit rasmi dalam format PDF turut dilampirkan bersama emel ini."
        : "Terima kasih! Pembayaran anda bagi pesanan di bawah telah berjaya diterima dan disahkan. Pesanan anda kini sedang diproses oleh sistem kami. Salinan invois PDF dilampirkan bersama emel ini.";

    $statusBadgeText = $isCompleted ? 'BERJAYA / SELESAI' : 'PEMBAYARAN BERJAYA (SEDANG DIPROSES)';

    $textBody = "Hai {$customerName},\n\n"
        . "{$headline}\n"
        . "{$intro}\n\n"
        . "No. Invois: #{$invoiceNo}\n"
        . "Produk: {$serviceName}\n"
        . "Data / ID Akaun: {$orderData}\n"
        . "Kaedah Bayaran: {$paymentMethod}\n"
        . "Jumlah Bayaran: {$priceStr}\n"
        . "Status Order: {$statusBadgeText}\n\n"
        . "Sila rujuk fail PDF yang dilampirkan sebagai bukti transaksi rasmi anda.\n"
        . "Jika ada sebarang pertanyaan, hubungi WhatsApp Admin: +6011-56455981.\n\n"
        . "Terima kasih,\nPasukan Azzstore";

    $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="ms">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #cbd5e1;border-radius:14px;overflow:hidden;">
    <div style="background:#0f172a;padding:22px 26px;border-bottom:4px solid #0284c7;">
      <div style="font-size:20px;font-weight:800;color:#ffffff;letter-spacing:0.5px;">AZZSTORE</div>
      <div style="font-size:12px;color:#38bdf8;margin-top:4px;">{$headline}</div>
    </div>
    <div style="padding:26px;">
      <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;color:#1e293b;">
        Hai <strong>{$safeName}</strong>,
      </p>
      <p style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#334155;">
        {$intro}
      </p>
      <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:10px;padding:16px 18px;margin-bottom:18px;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
          <tr>
            <td style="padding:5px 0;color:#64748b;">No. Invois</td>
            <td style="padding:5px 0;text-align:right;font-weight:700;color:#0369a1;">#{$safeInvoice}</td>
          </tr>
          <tr>
            <td style="padding:5px 0;color:#64748b;">Produk / Servis</td>
            <td style="padding:5px 0;text-align:right;font-weight:700;color:#0f172a;">{$safeService}</td>
          </tr>
          <tr>
            <td style="padding:5px 0;color:#64748b;">Data / ID Akaun</td>
            <td style="padding:5px 0;text-align:right;font-weight:600;color:#0f172a;">{$safeData}</td>
          </tr>
          <tr>
            <td style="padding:5px 0;color:#64748b;">Kaedah Bayar</td>
            <td style="padding:5px 0;text-align:right;font-weight:600;color:#0f172a;">{$safeMethod}</td>
          </tr>
          <tr>
            <td style="padding:5px 0;color:#64748b;">Jumlah Bayaran</td>
            <td style="padding:5px 0;text-align:right;font-weight:800;color:#059669;">{$safePrice}</td>
          </tr>
          <tr>
            <td style="padding:5px 0;color:#64748b;">Status Order</td>
            <td style="padding:5px 0;text-align:right;font-weight:700;color:#059669;">{$statusBadgeText}</td>
          </tr>
        </table>
      </div>
      <p style="margin:0 0 10px 0;font-size:12px;line-height:1.5;color:#475569;">
        Lampiran PDF Invois / Resit Rasmi telah disertakan bersama emel ini untuk simpanan anda.
      </p>
      <p style="margin:0;font-size:12px;line-height:1.5;color:#64748b;">
        Perlukan bantuan? Hubungi Admin WhatsApp kami di <strong>+6011-56455981</strong>.
      </p>
    </div>
  </div>
</body>
</html>
HTML;

    return [
        'subject' => $subject,
        'html'    => $htmlBody,
        'text'    => $textBody,
    ];
}

/**
 * Hantar emel notifikasi + lampiran PDF kepada pelanggan apabila pembayaran/pesanan berjaya.
 * Mengelakkan penghantaran berganda bagi pencetus yang sama.
 */
function azzstoreSendOrderSuccessNotificationEmail(PDO $pdo, $orderIdentifier, string $triggerType = 'order_completed'): array {
    ensureOrderEmailTrackingColumns($pdo);

    if (is_int($orderIdentifier) || ctype_digit((string)$orderIdentifier)) {
        $stmt = $pdo->prepare("
            SELECT o.*, COALESCE(NULLIF(o.customer_email, ''), u.email) AS resolved_email
            FROM orders o
            LEFT JOIN users u ON u.id = o.user_id
            WHERE o.id = ?
            LIMIT 1
        ");
        $stmt->execute([(int)$orderIdentifier]);
    } else {
        $stmt = $pdo->prepare("
            SELECT o.*, COALESCE(NULLIF(o.customer_email, ''), u.email) AS resolved_email
            FROM orders o
            LEFT JOIN users u ON u.id = o.user_id
            WHERE o.order_id = ?
            LIMIT 1
        ");
        $stmt->execute([(string)$orderIdentifier]);
    }

    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        return ['sent' => false, 'reason' => 'order_not_found'];
    }

    $trackCol = ($triggerType === 'payment_paid') ? 'paid_email_sent_at' : 'success_email_sent_at';
    if (!empty($order[$trackCol])) {
        return ['sent' => false, 'reason' => 'already_sent'];
    }

    $recipientEmail = trim((string)($order['resolved_email'] ?? ''));
    if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'reason' => 'no_valid_email'];
    }

    $smtpConfig = getGmailSmtpConfig($pdo);
    if (empty($smtpConfig['app_password'])) {
        return ['sent' => false, 'reason' => 'smtp_not_configured'];
    }

    $order['customer_email'] = $recipientEmail;
    $pdfBytes = buildAzzstoreReceiptPdf($order, $triggerType);
    $safeInv  = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($order['order_id'] ?? 'AZZ'));
    $prefix   = ($triggerType === 'order_completed') ? 'Resit-' : 'Invois-';
    $filename = $prefix . ($safeInv ?: 'Azzstore') . '.pdf';

    $tpl = buildOrderSuccessEmailTemplate($order, $triggerType);
    $res = sendGmailSmtpEmail(
        $smtpConfig,
        $recipientEmail,
        (string)($order['customer_name'] ?? 'Pelanggan'),
        $tpl['subject'],
        $tpl['html'],
        $tpl['text'],
        [
            [
                'filename' => $filename,
                'content'  => $pdfBytes,
                'mime'     => 'application/pdf',
            ]
        ]
    );

    if (!empty($res['success'])) {
        try {
            $pdo->prepare("UPDATE orders SET {$trackCol} = NOW() WHERE id = ?")->execute([(int)$order['id']]);
        } catch (Throwable $e) {
            // Abaikan ralat kemas kini timestamp
        }
        return ['sent' => true, 'email' => $recipientEmail];
    }

    return ['sent' => false, 'reason' => 'smtp_failed', 'error' => $res['error'] ?? ''];
}
