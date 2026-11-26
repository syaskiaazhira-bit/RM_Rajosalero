<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'database.php';
require_once __DIR__ . '/../includes/pengaturan.php';

$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$folderUpload = __DIR__ . '/../images/';
$pesan = "";
$jenisPesan = "sukses";

$kolomTeks = [
    'nama_toko' => 'Nama Toko',
    'tagline'   => 'Tagline (kalimat singkat di bawah nama)',
    'alamat'    => 'Alamat',
    'telepon'   => 'Nomor Telepon',
    'email'     => 'Email',
    'jam_buka'  => 'Jam Buka',
    'link_maps' => 'Link Google Maps (untuk tombol "Buka di Google Maps")'
];

// =======================
// SIMPAN
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = "";
    $lama = ambilPengaturan($conn);

    // Data teks
    foreach ($kolomTeks as $kunci => $label) {
        $nilai = trim($_POST[$kunci] ?? '');
        if ($kunci === 'nama_toko' && $nilai === '') {
            $error = "Nama toko tidak boleh kosong.";
            break;
        }
        simpanPengaturan($conn, $kunci, $nilai);
    }

    // Logo & favicon (opsional)
    if ($error === "") {
        foreach (['logo', 'favicon'] as $kunci) {
            if (!isset($_FILES[$kunci]) || $_FILES[$kunci]['error'] !== UPLOAD_ERR_OK) {
                continue;
            }

            $ext = strtolower(pathinfo($_FILES[$kunci]['name'], PATHINFO_EXTENSION));
            $boleh = ['jpg', 'jpeg', 'png', 'webp', 'ico', 'svg'];

            if (!in_array($ext, $boleh) || $_FILES[$kunci]['size'] > 2 * 1024 * 1024) {
                $error = "File " . ucfirst($kunci) . " harus JPG, PNG, WEBP, ICO, atau SVG, maksimal 2 MB.";
                break;
            }

            $namaFile = $kunci . '_' . time() . '.' . $ext;

            if (move_uploaded_file($_FILES[$kunci]['tmp_name'], $folderUpload . $namaFile)) {
                // Hapus file lama bila diganti
                if (!empty($lama[$kunci]) && file_exists(__DIR__ . '/../' . $lama[$kunci])) {
                    unlink(__DIR__ . '/../' . $lama[$kunci]);
                }
                simpanPengaturan($conn, $kunci, 'images/' . $namaFile);
            } else {
                $error = "File " . ucfirst($kunci) . " gagal diunggah.";
                break;
            }
        }
    }

    if ($error !== "") {
        $pesan = $error;
        $jenisPesan = "error";
    } else {
        header("Location: pengaturan.php?status=simpan");
        exit;
    }
}

if (isset($_GET['status']) && $_GET['status'] === 'simpan') {
    $pesan = "Pengaturan berhasil disimpan.";
    $jenisPesan = "sukses";
}

$set = ambilPengaturan($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Website | RM Rajo Salero</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .kotak-pesan { padding: 14px 18px; border-radius: 10px; margin: 0 0 20px; }
        .kotak-pesan.sukses { background: #e6f4ea; color: #1e6b34; }
        .kotak-pesan.error  { background: #fbe7e6; color: #9d2824; }
        .kartu-admin { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 4px 14px rgba(0,0,0,.06); margin-bottom: 24px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 20px; }
        .grid-2 .lebar { grid-column: 1 / -1; }
        .kolom label { display: block; font-weight: 600; margin-bottom: 6px; font-size: .9rem; }
        .kolom input, .kolom textarea { width: 100%; padding: 10px 12px; border: 1px solid #d8c9bc; border-radius: 8px; font-family: inherit; box-sizing: border-box; }
        .kolom textarea { min-height: 70px; resize: vertical; }
        .kolom small { color: #806b5d; display: block; margin-top: 4px; }
        .gambar-box { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .preview { width: 64px; height: 64px; object-fit: contain; border: 1px solid #eee2d7; border-radius: 10px; background: #faf6f1; padding: 6px; }
        .btn-admin { padding: 11px 22px; background: #7d1f1b; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-admin:hover { background: #9d2824; }
        @media (max-width: 768px) { .grid-2 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <p class="breadcrumb">Admin / Pengaturan Website</p>
            <h1>Pengaturan Website</h1>
            <p class="welcome">Perubahan di sini akan tampil di navbar, footer, dan halaman Kontak.</p>
        </div>
    </header>

    <?php if ($pesan !== ""): ?>
        <div class="kotak-pesan <?= $jenisPesan ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <form method="POST" action="pengaturan.php" enctype="multipart/form-data">

        <section class="kartu-admin">
            <h2 style="margin-bottom:16px;">Informasi Toko</h2>

            <div class="grid-2">
                <div class="kolom">
                    <label for="nama_toko">Nama Toko</label>
                    <input type="text" id="nama_toko" name="nama_toko" required maxlength="100"
                           value="<?= htmlspecialchars($set['nama_toko']) ?>">
                </div>

                <div class="kolom">
                    <label for="telepon">Nomor Telepon</label>
                    <input type="text" id="telepon" name="telepon" maxlength="30"
                           value="<?= htmlspecialchars($set['telepon']) ?>">
                </div>

                <div class="kolom lebar">
                    <label for="tagline">Tagline</label>
                    <input type="text" id="tagline" name="tagline" maxlength="200"
                           value="<?= htmlspecialchars($set['tagline']) ?>">
                </div>

                <div class="kolom lebar">
                    <label for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat"><?= htmlspecialchars($set['alamat']) ?></textarea>
                </div>

                <div class="kolom">
                    <label for="jam_buka">Jam Buka</label>
                    <input type="text" id="jam_buka" name="jam_buka" maxlength="100"
                           value="<?= htmlspecialchars($set['jam_buka']) ?>">
                </div>

                <div class="kolom">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" maxlength="100"
                           value="<?= htmlspecialchars($set['email']) ?>">
                </div>

                <div class="kolom lebar">
                    <label for="link_maps"><?= htmlspecialchars($kolomTeks['link_maps']) ?></label>
                    <input type="url" id="link_maps" name="link_maps" maxlength="500"
                           value="<?= htmlspecialchars($set['link_maps']) ?>">
                    <small>Salin link dari Google Maps lewat tombol Bagikan.</small>
                </div>
            </div>
        </section>

        <section class="kartu-admin">
            <h2 style="margin-bottom:16px;">Logo & Favicon</h2>

            <div class="grid-2">
                <div class="kolom">
                    <label>Logo (tampil di navbar)</label>
                    <div class="gambar-box">
                        <?php if (!empty($set['logo'])): ?>
                            <img class="preview" src="../<?= htmlspecialchars($set['logo']) ?>" alt="Logo">
                        <?php endif; ?>
                        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,.svg">
                    </div>
                    <small>Kosongkan jika tidak ingin mengganti logo. Jika belum ada logo, nama toko yang ditampilkan.</small>
                </div>

                <div class="kolom">
                    <label>Favicon (ikon di tab browser)</label>
                    <div class="gambar-box">
                        <?php if (!empty($set['favicon'])): ?>
                            <img class="preview" src="../<?= htmlspecialchars($set['favicon']) ?>" alt="Favicon">
                        <?php endif; ?>
                        <input type="file" name="favicon" accept=".jpg,.jpeg,.png,.webp,.ico,.svg">
                    </div>
                    <small>Disarankan gambar persegi, misalnya 64 x 64 piksel.</small>
                </div>
            </div>
        </section>

        <button type="submit" class="btn-admin">Simpan Pengaturan</button>
    </form>

</main>

</body>
</html>