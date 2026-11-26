<?php
// Helper pengaturan website (nama toko, alamat, telepon, jam, logo, dll.)

function ambilPengaturan($conn) {
    $data = [
        'nama_toko' => 'RM Rajo Salero',
        'tagline'   => '',
        'alamat'    => '',
        'telepon'   => '',
        'email'     => '',
        'jam_buka'  => '',
        'link_maps' => '',
        'logo'      => '',
        'favicon'   => ''
    ];

    $q = mysqli_query($conn, "SELECT kunci, nilai FROM pengaturan");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $data[$r['kunci']] = $r['nilai'];
        }
    }

    return $data;
}

function simpanPengaturan($conn, $kunci, $nilai) {
    $stmt = mysqli_prepare($conn,
        "INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)"
    );
    mysqli_stmt_bind_param($stmt, "ss", $kunci, $nilai);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}