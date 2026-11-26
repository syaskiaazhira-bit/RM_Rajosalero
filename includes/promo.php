<?php
// Aturan promo: diskon hanya untuk kategori "Paket Nasi Padang",
// hanya pada hari Jumat, dan hanya jika ada promo aktif yang masih berlaku.

date_default_timezone_set('Asia/Jakarta');

function ambilPersenDiskon($conn) {
    $q = mysqli_query($conn,
        "SELECT potongan FROM promo
         WHERE status = 'aktif' AND berlaku_sampai >= CURDATE()
         ORDER BY berlaku_sampai ASC LIMIT 1"
    );
    $row = $q ? mysqli_fetch_assoc($q) : null;
    return $row ? (int)$row['potongan'] : 0;
}

function hargaSetelahPromo($kategori, $hargaAsli, $persenDiskon) {
    $hariIni = (int)date('N'); // 1 = Senin ... 5 = Jumat, 7 = Minggu
    $hariJumat = ($hariIni === 5);

    if ($persenDiskon > 0 && $kategori === 'Paket Nasi Padang' && $hariJumat) {
        return (int)round($hargaAsli * (100 - $persenDiskon) / 100);
    }

    return (int)$hargaAsli;
}