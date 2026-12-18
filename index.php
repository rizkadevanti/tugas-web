<?php
    session_start();

    // Koneksi database
    include 'config.php';

    $db = new Database();
    $conn = $db->getConnection();

    // Memeriksa Login
    $sudah_login = isset($_SESSION['id_user']);
    $role_login = $_SESSION['role'] ?? '';

    // Mengambil kata pencarian
    $pencarian = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';

    // Mengambil data produk berdasarkan pencarian
    $data_pencarian = [];

    if ($pencarian != '') {
        $query_pencarian = $conn->prepare("
            SELECT produk.*, kategori.nama_kategori
            FROM produk
            JOIN kategori ON produk.id_kategori = kategori.id_kategori
            WHERE produk.status_produk = 'aktif'
            AND (
                produk.nama_produk LIKE ?
                OR produk.deskripsi LIKE ?
                OR kategori.nama_kategori LIKE ?
            )
            ORDER BY produk.id_produk DESC
        ");

        $kata_pencarian = "%$pencarian%";

        $query_pencarian->execute([
            $kata_pencarian,
            $kata_pencarian,
            $kata_pencarian
        ]);

        $data_pencarian = $query_pencarian->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil pengaturan toko
    $query_banner = $conn->query("
        SELECT *
        FROM pengaturan_toko
        WHERE id_pengaturan = 1
    ");
    $data_banner = $query_banner->fetch(PDO::FETCH_ASSOC);

    // Mengambil produk Diskon
    $query_diskon = $conn->query("
        SELECT *
        FROM produk
        WHERE status_produk = 'aktif'
        AND diskon > 0
        AND (tanggal_mulai_diskon IS NULL OR tanggal_mulai_diskon <= NOW())
        AND (tanggal_akhir_diskon IS NULL OR tanggal_akhir_diskon >= NOW())
        ORDER BY id_produk DESC
    ");
    $data_diskon = $query_diskon->fetchAll(PDO::FETCH_ASSOC);

    // Mengambil produk New Products
    $query_produk = $conn->query("
        SELECT *
        FROM produk
        WHERE status_produk = 'aktif'
        ORDER BY id_produk DESC
        LIMIT 8
    ");
    $data_produk = $query_produk->fetchAll(PDO::FETCH_ASSOC);

    // Mengambil produk Best Seller
    $query_best = $conn->query("
        SELECT produk.*
        FROM produk_tampilan
        JOIN produk ON produk_tampilan.id_produk = produk.id_produk
        WHERE produk_tampilan.jenis_tampilan = 'best_seller'
        AND produk.status_produk = 'aktif'
        ORDER BY produk_tampilan.id_tampilan DESC
    ");
    $data_best = $query_best->fetchAll(PDO::FETCH_ASSOC);

    // Mengambil produk Buket Custom
    $query_custom = $conn->query("
        SELECT produk.id_produk
        FROM produk
        JOIN kategori ON produk.id_kategori = kategori.id_kategori
        WHERE kategori.nama_kategori = 'Buket Custom'
        AND produk.status_produk = 'aktif'
        ORDER BY produk.id_produk DESC
        LIMIT 1
    ");
    $data_custom = $query_custom->fetch(PDO::FETCH_ASSOC);

    // Menentukan link Buket Custom dan detail produk
    $prefix_custom = ($sudah_login && $role_login !== 'admin') ? 'customer/' : 'pengunjung/';
    if ($data_custom) {
        $link_custom = $prefix_custom . 'pengenalan_custom.php?id=' . $data_custom['id_produk'];
    } else {
        $link_custom = $prefix_custom . 'pengenalan_custom.php';
    }
    $link_detail_base = ($sudah_login && $role_login !== 'admin') ? 'customer/detail_produk.php?id=' : 'pengunjung/detail_produk.php?id=';

    // Mengambil produk Limited Sale
    $query_limited = $conn->query("
        SELECT produk.*
        FROM produk_tampilan
        JOIN produk ON produk_tampilan.id_produk = produk.id_produk
        WHERE produk_tampilan.jenis_tampilan = 'limited_sale'
        AND produk.status_produk = 'aktif'
        ORDER BY produk_tampilan.id_tampilan DESC
    ");
    $data_limited = $query_limited->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mellune | Bouquet & Accessories</title>

    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="assets/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/mellune-responsive.css">

    <style>
        body {
            background-color: #faf8fc;
            color: #555555;
        }

        .top-header {
            background-color: #b69acb;
            color: white;
            padding: 8px 20px;
            font-size: 14px;
        }

        .main-header {
            background-color: white;
            padding: 15px 20px;
        }

        .logo-toko {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 50%;
        }

        .main-navbar {
            background-color: #b69acb;
        }

        .main-navbar a {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            display: inline-block;
        }

        .main-navbar a:hover {
            background-color: #9674b4;
        }

        /* Dropdown Produk */
/* Dropdown Produk */
.dropdown-produk {
    position: relative;
}

.dropdown-toggle-produk {
    background: none;
    border: none;
    cursor: pointer;
    color: white;
    padding: 12px 20px;
    display: inline-block;
    font: inherit;
}

.dropdown-toggle-produk:hover {
    background-color: #9674b4;
}

.dropdown-menu-produk {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    min-width: 200px;
    background-color: white;
    border: 1px solid #eee6f3;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(146, 112, 176, 0.12);
    padding: 8px 0;
    z-index: 9999;
}

.dropdown-menu-produk.show {
    display: block;
}

.dropdown-menu-produk a {
    display: block;
    padding: 10px 15px;
    color: #6f5688;
    text-decoration: none;
}

.dropdown-menu-produk a:hover {
    background-color: #f5eef9;
    color: #9270b0;
}

        .judul-produk {
            color: #9270b0;
        }

        .produk-card {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            height: 100%;
            box-shadow: 0 2px 8px rgba(146, 112, 176, 0.08);
        }

        .produk-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .produk-card h5 {
            color: #6f5688;
        }

        .diskon {
            background: linear-gradient(135deg, #c9a4df, #f3b6d8);
            color: white;
        }

        .harga-diskon {
            color: #dc3545;
        }

        /* Popup Login */
        .popup-login {
            display: none;
            position: fixed;
            z-index: 9999;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            justify-content: center;
            align-items: center;
        }

        .popup-login-content {
            background: #ffffff;
            padding: 30px;
            width: 90%;
            max-width: 400px;
            border-radius: 15px;
            text-align: center;
        }

        .popup-login-content h3 {
            color: #9270b0;
            margin-bottom: 10px;
        }

        .popup-login-content p {
            color: #777777;
            margin-bottom: 20px;
        }

        .btn-popup {
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-setuju {
            background-color: #b69acb;
            color: white;
        }

        .btn-nanti {
            background-color: #eeeeee;
            color: #555555;
        }
    </style>
</head>

<body class="bg-body-tertiary">

    <div class="app-wrapper">

        <!-- HEADER -->
        <header class="app-header sticky-top">

            <!-- HEADER ATAS -->
            <div class="top-header">
                <div class="container-fluid d-flex justify-content-between">

                    <div>
                        Alamat Toko &nbsp; | &nbsp; Nomor Telepon
                    </div>

                    <div>
                        Bahasa: Indonesia &nbsp; | &nbsp; Media Sosial Resmi
                    </div>

                </div>
            </div>

            <!-- HEADER UTAMA -->
            <div class="main-header">
                <div class="container-fluid d-flex align-items-center justify-content-between">

                    <div class="d-flex align-items-center">

                        <img src="assets/image/logo.jpeg"
                             alt="Logo Toko"
                             class="logo-toko">

                        <div class="ms-2">
                            <h4 class="mb-0">Mellune</h4>
                            <small>Bouquet & Accessories</small>
                        </div>

                    </div>

                    <div class="w-50">

                        <form method="GET" action="index.php">

                            <div class="input-group">

                                <input type="text"
                                       name="cari"
                                       class="form-control"
                                       placeholder="Cari buket, aksesori, atau lainnya..."
                                       value="<?= htmlspecialchars($pencarian); ?>">

                                <button type="submit" class="btn text-white"
                                    style="background-color: #9270b0;">
                                    <i class="bi bi-search"></i>
                                </button>

                            </div>

                        </form>

                    </div>

                    <!-- MENU AKUN -->
                    <div>

                        <?php if ($sudah_login && $role_login === 'admin') { ?>

                            <a href="pemilik/index.php" class="text-secondary text-decoration-none">
                                <i class="bi bi-speedometer2"></i>
                                Dashboard Pemilik
                            </a>

                            &nbsp;&nbsp;

                            <a href="logout.php" class="text-secondary text-decoration-none">
                                <i class="bi bi-box-arrow-right"></i>
                                Keluar
                            </a>

                        <?php } elseif ($sudah_login) { ?>

                            <a href="customer/kranjang.php" class="text-secondary text-decoration-none">
                                <i class="bi bi-cart-fill"></i>
                                Keranjang
                            </a>

                            &nbsp;&nbsp;

                            <a href="customer/akun.php" class="text-secondary text-decoration-none">
                                <i class="bi bi-person-circle"></i>
                                Akun
                            </a>

                        <?php } else { ?>

                            <a href="register.php" class="text-secondary text-decoration-none">
                                <i class="bi bi-person-plus-fill"></i>
                                Register
                            </a>

                            &nbsp;&nbsp;

                            <a href="login.php" class="text-secondary text-decoration-none">
                                <i class="bi bi-box-arrow-in-right"></i>
                                Login
                            </a>

                        <?php } ?>

                    </div>

                </div>
            </div>

            <!-- NAVBAR -->
            <nav class="main-navbar">

                <div class="container-fluid d-flex justify-content-center">

                    <a href="index.php">Beranda</a>

                   <!-- Dropdown Produk -->
<div class="dropdown-produk">

    <button type="button" class="dropdown-toggle-produk" id="btnProduk">
        Produk
        <i class="bi bi-chevron-down"></i>
    </button>

    <div class="dropdown-menu-produk" id="menuProduk">

        <a href="<?= htmlspecialchars($link_custom); ?>">
            <i class="bi bi-flower1"></i>
            Buket Custom
        </a>

        <a href="<?= ($sudah_login && $role_login !== 'admin') ? 'customer/buket.php' : 'pengunjung/buket.php'; ?>">
            <i class="bi bi-flower2"></i>
            Buket
        </a>

        <a href="<?= ($sudah_login && $role_login !== 'admin') ? 'customer/aksesoris.php' : 'pengunjung/aksesoris.php'; ?>">
            <i class="bi bi-stars"></i>
            Aksesori
        </a>

    </div>

</div>
                    <a href="#diskon">Diskon</a>
                    <a href="#limited-sale">Limited Sale</a>
                    <a href="#best-seller">Best Seller</a>
                    <a href="#new-products">New Products</a>

                </div>

            </nav>

        </header>

        <!-- KONTEN UTAMA -->
        <main class="app-main">

            <div class="app-content">

                <div class="container-fluid px-0">

                    <!-- HASIL PENCARIAN -->
                    <?php if ($pencarian != '') { ?>

                        <section class="p-4 mb-4">

                            <h3 class="judul-produk mb-3">
                                Hasil Pencarian: <?= htmlspecialchars($pencarian); ?>
                            </h3>

                            <div class="row">

                                <?php if (count($data_pencarian) > 0) { ?>

                                    <?php foreach ($data_pencarian as $row) { ?>

                                        <div class="col-6 col-md-4 col-lg-3 mb-3">

                                            <a href="<?= $link_detail_base . (int) $row['id_produk']; ?>"
                                                class="text-dark text-decoration-none">

                                                <div class="produk-card">

                                                    <?php if (!empty($row['foto'])) { ?>
                                                        <img src="assets/image/produk/<?= htmlspecialchars($row['foto']); ?>"
                                                            alt="Produk">
                                                    <?php } ?>

                                                    <div class="p-3">

                                                        <small class="text-muted">
                                                            <?= htmlspecialchars($row['nama_kategori']); ?>
                                                        </small>

                                                        <h5 class="mt-2">
                                                            <?= htmlspecialchars($row['nama_produk']); ?>
                                                        </h5>

                                                        <?php if (mellune_is_discount_active($row)) { ?>
                                                            <del class="text-muted small">Rp<?= number_format($row['harga'], 0, ',', '.'); ?></del>
                                                            <p class="harga-diskon fw-bold mb-0">
                                                                Rp<?= number_format(mellune_discounted_price($row), 0, ',', '.'); ?>
                                                            </p>
                                                        <?php } else { ?>
                                                            <p>
                                                                Rp<?= number_format($row['harga'], 0, ',', '.'); ?>
                                                            </p>
                                                        <?php } ?>

                                                    </div>

                                                </div>

                                            </a>

                                        </div>

                                    <?php } ?>

                                <?php } else { ?>

                                    <div class="col-12">

                                        <div class="produk-card p-4 text-center">

                                            <i class="bi bi-search fs-1"
                                                style="color: #b69acb;"></i>

                                            <h5 class="mt-3">
                                                Produk Tidak Ditemukan
                                            </h5>

                                            <p class="text-secondary">
                                                Maaf, produk yang kamu cari belum tersedia.
                                            </p>

                                        </div>

                                    </div>

                                <?php } ?>

                            </div>

                            <a href="index.php" class="btn btn-sm text-white"
                                style="background-color: #9270b0;">
                                <i class="bi bi-arrow-left"></i>
                                Kembali ke Beranda
                            </a>

                        </section>

                    <?php } ?>

                    <!-- BANNER -->
                    <section id="banner" class="mb-4">

                        <?php if (!empty($data_banner['banner'])) { ?>

                            <div class="mb-4">

                                <img src="assets/image/<?= htmlspecialchars($data_banner['banner']); ?>"
                                     alt="Banner Mellune"
                                     class="img-fluid w-100">

                            </div>

                        <?php } ?>

                    </section>

                    <!-- DISKON -->
                    <?php if (count($data_diskon) > 0) { ?>

                        <section id="diskon" class="p-4 mb-4 diskon">

                            <h3>Diskon %</h3>

                            <p>Temukan produk pilihan dengan penawaran spesial dari Mellune.</p>

                            <div class="row">

                                <?php foreach ($data_diskon as $row) { ?>

                                    <?php
                                        $harga_diskon = $row['harga'] - ($row['harga'] * $row['diskon'] / 100);
                                    ?>

                                    <div class="col-6 col-md-4 col-lg-3 mb-3">

                                        <a href="<?= $link_detail_base . (int) $row['id_produk']; ?>"
                                            class="text-dark text-decoration-none">

                                            <div class="produk-card">

                                                <?php if (!empty($row['foto'])) { ?>
                                                    <img src="assets/image/produk/<?= htmlspecialchars($row['foto']); ?>"
                                                        alt="Produk">
                                                <?php } ?>

                                                <div class="p-3">

                                                    <span class="badge bg-danger">
                                                        <?= $row['diskon']; ?>% Diskon
                                                    </span>

                                                    <h5 class="mt-2">
                                                        <?= htmlspecialchars($row['nama_produk']); ?>
                                                    </h5>

                                                    <del>
                                                        Rp<?= number_format($row['harga'], 0, ',', '.'); ?>
                                                    </del>

                                                    <h5 class="harga-diskon">
                                                        Rp<?= number_format($harga_diskon, 0, ',', '.'); ?>
                                                    </h5>

                                                </div>

                                            </div>

                                        </a>

                                    </div>

                                <?php } ?>

                            </div>

                        </section>

                    <?php } ?>

                    <!-- NEW PRODUCTS -->
                    <section id="new-products" class="p-4 mb-4 new-products">

                        <h3 class="judul-produk mb-4">New Products</h3>

                        <div class="row">

                            <?php if (count($data_produk) > 0) { ?>

                                <?php foreach ($data_produk as $row) { ?>

                                    <div class="col-6 col-md-4 col-lg-3 mb-3">

                                        <a href="<?= $link_detail_base . (int) $row['id_produk']; ?>"
                                            class="text-dark text-decoration-none">

                                            <div class="produk-card">

                                                <?php if (!empty($row['foto'])) { ?>
                                                    <img src="assets/image/produk/<?= htmlspecialchars($row['foto']); ?>"
                                                        alt="Produk">
                                                <?php } ?>

                                                <div class="p-3">

                                                    <span class="badge bg-success">New</span>

                                                    <h5 class="mt-2">
                                                        <?= htmlspecialchars($row['nama_produk']); ?>
                                                    </h5>

                                                    <?php if (mellune_is_discount_active($row)) { ?>
                                                        <del class="text-muted small">Rp<?= number_format($row['harga'], 0, ',', '.'); ?></del>
                                                        <p class="harga-diskon fw-bold mb-0">
                                                            Rp<?= number_format(mellune_discounted_price($row), 0, ',', '.'); ?>
                                                        </p>
                                                    <?php } else { ?>
                                                        <p>
                                                            Rp<?= number_format($row['harga'], 0, ',', '.'); ?>
                                                        </p>
                                                    <?php } ?>

                                                </div>

                                            </div>

                                        </a>

                                    </div>

                                <?php } ?>

                            <?php } else { ?>

                                <p class="text-secondary">Belum ada produk.</p>

                            <?php } ?>

                        </div>

                    </section>

                    <!-- BEST SELLER -->
                    <section id="best-seller" class="p-4 mb-4 best-seller">

                        <h3 class="judul-produk mb-4">Best Seller</h3>

                        <div class="row">

                            <?php if (count($data_best) > 0) { ?>

                                <?php foreach ($data_best as $row) { ?>

                                    <div class="col-6 col-md-4 col-lg-3 mb-3">

                                        <a href="<?= $link_detail_base . (int) $row['id_produk']; ?>"
                                            class="text-dark text-decoration-none">

                                            <div class="produk-card">

                                                <?php if (!empty($row['foto'])) { ?>
                                                    <img src="assets/image/produk/<?= htmlspecialchars($row['foto']); ?>"
                                                        alt="Produk">
                                                <?php } ?>

                                                <div class="p-3">

                                                    <h5>
                                                        <?= htmlspecialchars($row['nama_produk']); ?>
                                                    </h5>

                                                    <?php if (mellune_is_discount_active($row)) { ?>
                                                        <del class="text-muted small">Rp<?= number_format($row['harga'], 0, ',', '.'); ?></del>
                                                        <p class="harga-diskon fw-bold mb-0">
                                                            Rp<?= number_format(mellune_discounted_price($row), 0, ',', '.'); ?>
                                                        </p>
                                                    <?php } else { ?>
                                                        <p>
                                                            Rp<?= number_format($row['harga'], 0, ',', '.'); ?>
                                                        </p>
                                                    <?php } ?>

                                                </div>

                                            </div>

                                        </a>

                                    </div>

                                <?php } ?>

                            <?php } else { ?>

                                <p class="text-secondary">Belum ada produk Best Seller.</p>

                            <?php } ?>

                        </div>

                    </section>

                    <!-- LIMITED SALE -->
                    <section id="limited-sale" class="p-4 mb-4 limited-sale">

                        <h3 class="judul-produk mb-4">Limited Sale</h3>

                        <div class="row">

                            <?php if (count($data_limited) > 0) { ?>

                                <?php foreach ($data_limited as $row) { ?>

                                    <div class="col-6 col-md-4 col-lg-3 mb-3">

                                        <a href="<?= $link_detail_base . (int) $row['id_produk']; ?>"
                                            class="text-dark text-decoration-none">

                                            <div class="produk-card">

                                                <?php if (!empty($row['foto'])) { ?>
                                                    <img src="assets/image/produk/<?= htmlspecialchars($row['foto']); ?>"
                                                        alt="Produk">
                                                <?php } ?>

                                                <div class="p-3">

                                                    <h5>
                                                        <?= htmlspecialchars($row['nama_produk']); ?>
                                                    </h5>

                                                    <?php if (mellune_is_discount_active($row)) { ?>
                                                        <del class="text-muted small">Rp<?= number_format($row['harga'], 0, ',', '.'); ?></del>
                                                        <p class="harga-diskon fw-bold mb-0">
                                                            Rp<?= number_format(mellune_discounted_price($row), 0, ',', '.'); ?>
                                                        </p>
                                                    <?php } else { ?>
                                                        <p>
                                                            Rp<?= number_format($row['harga'], 0, ',', '.'); ?>
                                                        </p>
                                                    <?php } ?>

                                                </div>

                                            </div>

                                        </a>

                                    </div>

                                <?php } ?>

                            <?php } else { ?>

                                <p class="text-secondary">Belum ada produk Limited Sale.</p>

                            <?php } ?>

                        </div>

                    </section>

                </div>

            </div>

        </main>

    </div>

    <!-- POPUP LOGIN -->
    <?php if (!$sudah_login) { ?>

        <div class="popup-login" id="popupLogin">

            <div class="popup-login-content">

                <h3>Selamat Datang di Mellune!</h3>

                <p>
                    Yuk, masuk untuk menikmati pengalaman
                    berbelanja yang lebih mudah.
                </p>

                <button type="button" class="btn-popup btn-setuju"
                    onclick="setujuLogin()">
                    Setuju
                </button>

                <button type="button" class="btn-popup btn-nanti"
                    onclick="tutupPopup()">
                    Nanti Saja
                </button>

            </div>

        </div>

    <?php } ?>

    <script>
        // Mengatur Popup Login
        window.addEventListener('load', function() {

            <?php if (!$sudah_login) { ?>

                setTimeout(function() {
                    document.getElementById('popupLogin').style.display = 'flex';
                }, 5000);

            <?php } ?>

        });

        // Menutup Popup Login
        function tutupPopup() {
            document.getElementById('popupLogin').style.display = 'none';
        }

        // Mengarahkan ke Halaman Login
        function setujuLogin() {
            window.location.href = 'login.php';
        }

       // Mengatur Dropdown Produk
document.addEventListener('DOMContentLoaded', function () {

    const btnProduk = document.getElementById('btnProduk');
    const menuProduk = document.getElementById('menuProduk');

    if (btnProduk && menuProduk) {

        // Membuka dan menutup dropdown
        btnProduk.addEventListener('click', function (event) {

            event.stopPropagation();

            menuProduk.classList.toggle('show');

        });

        // Menutup dropdown ketika klik di luar menu
        document.addEventListener('click', function (event) {

            if (!event.target.closest('.dropdown-produk')) {

                menuProduk.classList.remove('show');

            }

        });

    }

});
</script>
<script src="assets/js/mellune-ui.js"></script>
</body>
</html>
