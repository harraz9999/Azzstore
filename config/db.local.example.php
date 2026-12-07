<?php
/**
 * Contoh konfigurasi pangkalan data & kunci aplikasi untuk pelayan Live (Production).
 * Salin fail ini sebagai `config/db.local.php` sebelum muat naik ke hosting
 * dan isikan kredensial MySQL yang kuat (BUKAN root tanpa kata laluan).
 */
return [
    'host'     => 'localhost',
    'dbname'   => 'azzstore_db',
    'username' => 'azzstore_user',
    'password' => 'GANTIKAN_DENGAN_KATA_LALUAN_KUAT',
    // 'app_key' => 'JANA_64_AKSARA_HEX_RAWAK_DI_SINI',
    // 'app_url' => 'https://domainanda.com',
];
