<?php

$current_page = basename($_SERVER['PHP_SELF']);

$admin_name = $_SESSION['admin_name'] ?? 'Admin';

$admin_username = $_SESSION['admin_username'] ?? 'admin';

?>


<aside class="sidebar">


    <!-- BRAND -->

    <div class="brand-admin">


        <div class="brand-logo">
            RS
        </div>


        <div>

            <h2>
                RM Rajo Salero
            </h2>

            <span>
                ADMIN PANEL
            </span>

        </div>


    </div>



    <!-- MENU -->

    <nav class="sidebar-menu">



        <?php if (bisaAkses('dashboard.php')): ?>
        <a
            href="dashboard.php"
            class="menu-item <?= $current_page === 'dashboard.php' ? 'active' : ''; ?>"
        >

            <span class="menu-icon">
                ▦
            </span>

            <span>
                Dashboard
            </span>

        </a>
        <?php endif; ?>



        <?php if (bisaAkses('produk.php')): ?>
        <a
            href="produk.php"
            class="menu-item <?= $current_page === 'produk.php' ? 'active' : ''; ?>"
        >

            <span class="menu-icon">
                🍽
            </span>

            <span>
                Produk
            </span>

        </a>
        <?php endif; ?>



        <?php if (bisaAkses('pesanan.php')): ?>
        <a
            href="pesanan.php"
            class="menu-item <?= $current_page === 'pesanan.php' ? 'active' : ''; ?>"
        >

            <span class="menu-icon">
                🧾
            </span>

            <span>
                Pesanan
            </span>

        </a>
        <?php endif; ?>

 <a
            href="kategori.php"
            class="menu-item <?= $current_page === 'kategori.php' ? 'active' : ''; ?>"
        >
            <span class="menu-icon">
                🗂️
            </span>
            <span>
                Kategori
            </span>
        </a>  

                <?php if (bisaAkses('pengaturan.php')): ?>
        <a
            href="pengaturan.php"
            class="menu-item <?= $current_page === 'pengaturan.php' ? 'active' : ''; ?>"
        >
            <span class="menu-icon">
                ⚙️
            </span>
            <span>
                Pengaturan Website
            </span>
        </a>
        <?php endif; ?>

                <?php if (bisaAkses('analitik.php')): ?>
        <a
            href="analitik.php"
            class="menu-item <?= $current_page === 'analitik.php' ? 'active' : ''; ?>"
        >
            <span class="menu-icon">
                📊
            </span>
            <span>
                Analitik
            </span>
        </a>
        <?php endif; ?>

                <?php if (bisaAkses('pengembalian.php')): ?>
        <a
            href="pengembalian.php"
            class="menu-item <?= $current_page === 'pengembalian.php' ? 'active' : ''; ?>"
        >
            <span class="menu-icon">
                ↩️
            </span>
            <span>
                Pengembalian
            </span>
        </a>
        <?php endif; ?>

                <?php if (bisaAkses('crm.php')): ?>
        <a
            href="crm.php"
            class="menu-item <?= $current_page === 'crm.php' ? 'active' : ''; ?>"
        >
            <span class="menu-icon">
                👥
            </span>
            <span>
                CRM Pelanggan
            </span>
        </a>
        <?php endif; ?>

                <?php if (bisaAkses('pengguna.php')): ?>
        <a
            href="pengguna.php"
            class="menu-item <?= $current_page === 'pengguna.php' ? 'active' : ''; ?>"
        >
            <span class="menu-icon">
                🔐
            </span>
            <span>
                Pengguna
            </span>
        </a>
        <?php endif; ?>
        
        <?php if (bisaAkses('stok_menu.php')): ?>
        <a
            href="stok_menu.php"
            class="menu-item <?= $current_page === 'stok_menu.php' ? 'active' : ''; ?>"
        >
            <span class="menu-icon">
                🍽️
            </span>
            <span>
                Stok Menu
            </span>
        </a>
        <?php endif; ?>

        <?php if (bisaAkses('bahan_baku.php')): ?>
        <a
            href="bahan_baku.php"
            class="menu-item <?= $current_page === 'bahan_baku.php' ? 'active' : ''; ?>"
        >

            <span class="menu-icon">
                📦
            </span>

            <span>
                Bahan Baku
            </span>

        </a>
        <?php endif; ?>

                <?php if (bisaAkses('pengiriman.php')): ?>
        <a
            href="pengiriman.php"
            class="menu-item <?= $current_page === 'pengiriman.php' ? 'active' : ''; ?>"
        >
            <span class="menu-icon">
                🚚
            </span>
            <span>
                Pengiriman
            </span>
        </a>
        <?php endif; ?>


        <?php if (bisaAkses('pembayaran.php')): ?>
        <a
            href="pembayaran.php"
            class="menu-item <?= $current_page === 'pembayaran.php' ? 'active' : ''; ?>"
        >

            <span class="menu-icon">
                💳
            </span>

            <span>
                Pembayaran
            </span>

        </a>
        <?php endif; ?>



        <?php if (bisaAkses('keuangan.php')): ?>
        <a
            href="keuangan.php"
            class="menu-item <?= $current_page === 'keuangan.php' ? 'active' : ''; ?>"
        >

            <span class="menu-icon">
                💰
            </span>

            <span>
                Keuangan
            </span>

        </a>
        <?php endif; ?>



        <?php if (bisaAkses('sdm.php')): ?>
        <a
            href="sdm.php"
            class="menu-item <?= $current_page === 'sdm.php' ? 'active' : ''; ?>"
        >

            <span class="menu-icon">
                👥
            </span>

            <span>
                SDM
            </span>

        </a>
        <?php endif; ?>



        <?php if (bisaAkses('laporan.php')): ?>
        <a
            href="laporan.php"
            class="menu-item <?= $current_page === 'laporan.php' ? 'active' : ''; ?>"
        >

            <span class="menu-icon">
                📊
            </span>

            <span>
                Laporan
            </span>

        </a>
        <?php endif; ?>


    </nav>



    <!-- BOTTOM -->

    <div class="sidebar-bottom">


        <!-- PROFILE -->

        <?php if (bisaAkses('profil.php')): ?>
        <a
            href="profil.php"
            class="admin-profile"
            style="text-decoration:none; color:inherit;"
        >


            <div class="profile-avatar">

                <?= strtoupper(substr($admin_name, 0, 1)); ?>

            </div>


            <div class="profile-info">


                <strong>

                    <?= htmlspecialchars($admin_name); ?>

                </strong>


                <span>

                    <?= htmlspecialchars($admin_username); ?>

                </span>


            </div>


        </a>
        <?php endif; ?>



        <!-- LOGOUT -->

        <a
            href="logout.php"
            class="logout"
        >

            <span>
                ↪
            </span>

            Logout

        </a>


    </div>


</aside>