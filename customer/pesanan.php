<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('pelanggan');

    $db = new Database();
    $conn = $db->getConnection();

    // Mengambil data pelanggan yang login
    $id_user = $_SESSION['id_user'];

    $query_user = $conn->prepare("
        SELECT *
        FROM users
        WHERE id_user = ?
    ");

    $query_user->execute([$id_user]);
    $data_user = $query_user->fetch(PDO::FETCH_ASSOC);

    if (!$data_user) {
        header("Location: ../logout.php");
        exit;
    }

    // Mengambil nama pelanggan
    $nama_pelanggan = $data_user['nama_lengkap'];
    $foto_profil = $data_user['foto_profil'] ?? '';

    // Mengambil status pesanan
    $status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : 'semua';

    // Mengambil kata pencarian
    $cari = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';

    // Mengambil data pesanan pelanggan
    $query = "
        SELECT *
        FROM pesanan
        WHERE id_user = ?
    ";

    $parameter = [$id_user];

// Filter berdasarkan status pesanan dan pembayaran
if ($status == 'belum_dibayar') {

    $query .= "
        AND status_pesanan != 'dibatalkan'
        AND EXISTS (
            SELECT 1
            FROM pembayaran
            WHERE pembayaran.id_pesanan = pesanan.id_pesanan
            AND pembayaran.status_pembayaran = 'menunggu'
            AND pembayaran.metode_pembayaran != 'COD'
        )
    ";

} elseif ($status != 'semua') {

    $query .= " AND status_pesanan = ?";
    $parameter[] = $status;

}

    // Pencarian berdasarkan kode pesanan
    if ($cari != '') {
        $query .= " AND kode_pesanan LIKE ?";
        $parameter[] = "%$cari%";
    }

    $query .= " ORDER BY tanggal_pesanan DESC";

    $query_pesanan = $conn->prepare($query);
    $query_pesanan->execute($parameter);
    $data_pesanan = $query_pesanan->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Pelanggan | Mellune</title>

    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="../assets/css/adminlte.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        .top-header {
            background-color: #b69acb;
            color: white;
            padding: 8px 20px;
            font-size: 14px;

            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 38px;
            z-index: 1050;
            box-sizing: border-box;
        }

        .main-header {
            background: linear-gradient(to right, #b69acb, #c9a4df, #f3b6d8);
            padding: 15px 20px;

            position: fixed;
            top: 38px;
            left: 0;
            width: 100%;
            height: 90px;
            z-index: 1049;
            box-sizing: border-box;
        }

        .logo-toko {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 50%;
        }

        .app-header {
            position: relative;
            display: block;
            width: 100%;
            height: 128px;
            padding: 0;
            background-color: white;
        }

        .app-sidebar {
            position: fixed !important;
            top: 128px !important;
            bottom: 0;
            height: calc(100vh - 128px) !important;
            background-color: #f0e8f5;

            display: flex;
            flex-direction: column;
        }

        .sidebar-brand {
            height: auto;
            padding: 20px 10px;
            white-space: normal;
            display: flex;
            flex-direction: column;
            align-items: center;
            flex-shrink: 0;
        }

        .foto-profil {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background-color: #d9c6e8;
            color: #9270b0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin-bottom: 10px;
        }

        .foto-profil img {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            object-fit: cover;
        }

        .nama-pelanggan {
            color: #9270b0;
            font-weight: 600;
            text-align: center;
        }

        .app-main {
            margin-top: 0 !important;
            margin-left: 250px !important;
            width: calc(100% - 250px);
        }

        .judul-halaman {
            color: #9270b0;
        }

        .card {
            border: none;
            border-radius: 10px;
        }

        .card-header {
            background-color: #ffffff;
        }

        .btn-mellune {
            background-color: #b69acb;
            color: #ffffff;
        }

        .btn-mellune:hover {
            background-color: #9270b0;
            color: #ffffff;
        }

        .nav-pesanan .nav-link {
            color: #555555;
            border-bottom: 3px solid transparent;
            border-radius: 0;
        }

        .nav-pesanan .nav-link.active {
            color: #9270b0;
            border-bottom: 3px solid #b69acb;
            background-color: transparent;
        }

        .status-pesanan {
            color: #9270b0;
            font-weight: 600;
        }

        /* Mengatur posisi menu sidebar */
        .app-sidebar .sidebar-wrapper {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
            overflow-y: auto;
        }

        .app-sidebar .sidebar-wrapper nav {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 100%;
        }

        .menu-utama {
            flex: 1;
        }

        .menu-keluar {
            margin-top: auto;
            flex-shrink: 0;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body class="layout-fixed bg-body-tertiary">

<div class="app-wrapper">

    <!-- HEADER -->
    <header class="app-header">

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

                    <img src="../assets/image/logo.jpeg"
                         alt="Logo Toko"
                         class="logo-toko">

                    <div class="ms-2">
                        <h4 class="mb-0">Mellune</h4>
                        <small>Bouquet & Accessories</small>
                    </div>

                </div>

                <form method="GET" action="index.php" class="w-50">
                    <div class="input-group">
                        <input type="text"
                               name="cari"
                               class="form-control"
                               placeholder="Cari buket, aksesori, atau lainnya...">
                        <button type="submit" class="btn text-white" style="background-color: #9270b0;">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>

                <div>
                    <a href="kranjang.php" class="text-secondary text-decoration-none">
                        <i class="bi bi-cart-fill"></i>
                        Kranjang
                    </a>

                    &nbsp;&nbsp;

         <a href="index.php" class="text-secondary text-decoration-none">

                        Kembali
                    </a>
                </div>


            </div>
        </div>

    </header>

    <!-- SIDEBAR -->
    <aside class="app-sidebar shadow" data-bs-theme="light">

        <div class="sidebar-brand">

            <!-- FOTO PROFIL PELANGGAN -->
            <div class="foto-profil">
                <?php if (!empty($foto_profil) && file_exists('uploads/profil/' . $foto_profil)) { ?>
                    <img src="uploads/profil/<?= htmlspecialchars($foto_profil); ?>"
                         alt="Foto Profil">
                <?php } else { ?>
                    <i class="bi bi-person-fill"></i>
                <?php } ?>
            </div>

            <!-- NAMA PELANGGAN -->
            <div class="nama-pelanggan">
                <?= htmlspecialchars($nama_pelanggan); ?>
            </div>

            <small class="text-secondary">
                Pelanggan Mellune
            </small>

        </div>

        <div class="sidebar-wrapper">

            <nav class="mt-2">

                <!-- MENU UTAMA -->
                <ul class="nav sidebar-menu flex-column menu-utama"
                    data-lte-toggle="treeview"
                    role="menu"
                    data-accordion="false">

                    <!-- MENU AKUN -->
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon bi bi-person-circle"></i>
                            <p>
                                Akun
                                <i class="nav-arrow bi bi-chevron-right"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            <li class="nav-item">
                                <a href="profil.php" class="nav-link">
                                    <i class="nav-icon bi bi-person"></i>
                                    <p>Profil</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="alamat.php" class="nav-link">
                                    <i class="nav-icon bi bi-geo-alt"></i>
                                    <p>Alamat</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="password.php" class="nav-link">
                                    <i class="nav-icon bi bi-lock"></i>
                                    <p>Ubah Password</p>
                                </a>
                            </li>

                        </ul>
                    </li>

                    <!-- MENU PESANAN -->
                    <li class="nav-item">
                        <a href="pesanan.php" class="nav-link active">
                            <i class="nav-icon bi bi-bag"></i>
                            <p>Pesanan</p>
                        </a>
                    </li>

                    <!-- MENU FAVORIT -->
                    <li class="nav-item">
                        <a href="favorit.php" class="nav-link">
                            <i class="nav-icon bi bi-heart"></i>
                            <p>Favorit</p>
                        </a>
                    </li>

                </ul>

                <!-- MENU KELUAR -->
                <div class="menu-keluar">

                    <ul class="nav sidebar-menu flex-column">

                        <li class="nav-item">
                            <a href="../logout.php" class="nav-link">
                                <i class="nav-icon bi bi-box-arrow-right"></i>
                                <p>Keluar</p>
                            </a>
                        </li>

                    </ul>

                </div>

            </nav>

        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="app-main">

        <!-- JUDUL HALAMAN -->
        <div class="app-content-header">

            <div class="container-fluid">

                <h3 class="judul-halaman">Pesanan Saya</h3>

                <p class="text-secondary">
                    Lihat dan pantau semua pesanan kamu di Mellune.
                </p>

            </div>

        </div>

        <div class="app-content">

            <div class="container-fluid">

                <!-- TAB STATUS PESANAN -->
                <div class="card mb-3">

                    <div class="card-body p-0">

                        <ul class="nav nav-pesanan nav-fill">

                            <li class="nav-item">
                                <a href="pesanan.php"
                                   class="nav-link <?= $status == 'semua' ? 'active' : ''; ?>">
                                    Semua
                                </a>
                            </li>
<li class="nav-item">
    <a href="pesanan.php?status=belum_dibayar"
       class="nav-link <?= $status == 'belum_dibayar' ? 'active' : ''; ?>">
        Belum Dibayar
    </a>
</li>
                            <li class="nav-item">
                                <a href="pesanan.php?status=menunggu%20konfirmasi"
                                   class="nav-link <?= $status == 'menunggu konfirmasi' ? 'active' : ''; ?>">
                                    Menunggu Konfirmasi
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="pesanan.php?status=diproses"
                                   class="nav-link <?= $status == 'diproses' ? 'active' : ''; ?>">
                                    Diproses
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="pesanan.php?status=selesai"
                                   class="nav-link <?= $status == 'selesai' ? 'active' : ''; ?>">
                                    Selesai
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="pesanan.php?status=dibatalkan"
                                   class="nav-link <?= $status == 'dibatalkan' ? 'active' : ''; ?>">
                                    Dibatalkan
                                </a>
                            </li>

                        </ul>

                    </div>

                </div>

                <!-- PENCARIAN PESANAN -->
                <div class="card mb-3">

                    <div class="card-body">

                        <form method="GET" action="pesanan.php">

                            <?php if ($status != 'semua') { ?>
                                <input type="hidden" name="status" value="<?= htmlspecialchars($status); ?>">
                            <?php } ?>

                            <div class="input-group">

                                <span class="input-group-text bg-white">
                                    <i class="bi bi-search"></i>
                                </span>

                                <input type="text"
                                       name="cari"
                                       class="form-control"
                                       placeholder="Cari kode pesanan..."
                                       value="<?= htmlspecialchars($cari); ?>">

                                <button type="submit" class="btn btn-mellune">
                                    Cari
                                </button>

                            </div>

                        </form>

                    </div>

                </div>

                <!-- DAFTAR PESANAN -->
                <?php if (count($data_pesanan) > 0) { ?>

                    <?php foreach ($data_pesanan as $pesanan) { ?>
<?php

// Mengambil detail produk dalam pesanan
$query_detail = $conn->prepare("
    SELECT
        detail_pesanan.*,
        produk.foto
    FROM detail_pesanan
    LEFT JOIN produk
        ON detail_pesanan.id_produk = produk.id_produk
    WHERE detail_pesanan.id_pesanan = ?
");

$query_detail->execute([$pesanan['id_pesanan']]);
$data_detail = $query_detail->fetchAll(PDO::FETCH_ASSOC);


// Mengambil data pembayaran
$query_pembayaran = $conn->prepare("
    SELECT *
    FROM pembayaran
    WHERE id_pesanan = ?
    ORDER BY id_pembayaran DESC
    LIMIT 1
");

$query_pembayaran->execute([$pesanan['id_pesanan']]);
$data_pembayaran = $query_pembayaran->fetch(PDO::FETCH_ASSOC);

?>
                        <div class="card mb-3">

                            <div class="card-header d-flex justify-content-between align-items-center">

                                <div>
                                    <i class="bi bi-bag-heart"></i>
                                    <strong>Mellune</strong>

                                    <span class="text-secondary ms-2">
                                        <?= htmlspecialchars($pesanan['kode_pesanan']); ?>
                                    </span>
                                </div>

                                <span class="status-pesanan text-uppercase">
                                    <?= htmlspecialchars($pesanan['status_pesanan']); ?>
                                </span>

                            </div>

                            
<div class="card-body">

    <h6>
        Pesanan #<?= htmlspecialchars($pesanan['kode_pesanan']); ?>
    </h6>

    <p class="text-secondary mb-3">
        <i class="bi bi-calendar3"></i>
        <?= htmlspecialchars($pesanan['tanggal_pesanan']); ?>
    </p>

    <!-- DAFTAR PRODUK -->
    <?php if (count($data_detail) > 0) { ?>

        <?php foreach ($data_detail as $detail) { ?>

            <div class="d-flex align-items-center mb-3">

                <!-- FOTO PRODUK -->
                <div class="me-3">

                    <?php
                    $foto_produk = $detail['foto'] ?? '';
                    $lokasi_foto = '../assets/image/produk/' . $foto_produk;
                    ?>

                    <?php if (!empty($foto_produk) && file_exists($lokasi_foto)) { ?>

                        <img src="<?= htmlspecialchars($lokasi_foto); ?>"
                             alt="Foto Produk"
                             style="width: 80px; height: 80px; object-fit: cover; border-radius: 10px;">

                    <?php } else { ?>

                        <div class="d-flex align-items-center justify-content-center"
                             style="width: 80px; height: 80px; background-color: #f0e8f5; border-radius: 10px;">

                            <i class="bi bi-image judul-halaman"
                               style="font-size: 30px;"></i>

                        </div>

                    <?php } ?>

                </div>

                <!-- INFORMASI PRODUK -->
                <div class="flex-grow-1">

                    <h6 class="mb-1">
                        <?= htmlspecialchars($detail['nama_produk']); ?>
                    </h6>

                    <p class="text-secondary mb-1">
                        Jumlah: <?= $detail['jumlah']; ?>
                    </p>

                    <small class="text-secondary">
                        Rp<?= number_format($detail['harga'], 0, ',', '.'); ?>
                        × <?= $detail['jumlah']; ?>
                    </small>

                    <div class="status-pesanan mt-1">
                        Subtotal:
                        Rp<?= number_format($detail['subtotal'], 0, ',', '.'); ?>
                    </div>

                </div>

            </div>

            <hr>

        <?php } ?>

    <?php } else { ?>

        <p class="text-secondary">
            Detail produk belum tersedia.
        </p>

    <?php } ?>


    <!-- STATUS PESANAN -->
    <p class="text-secondary mb-2">
        Status Pesanan:
        <strong class="status-pesanan">
            <?= htmlspecialchars($pesanan['status_pesanan']); ?>
        </strong>
    </p>


    <!-- STATUS PEMBAYARAN -->
    <div class="mt-3 p-3 rounded"
         style="background-color: #f8f3fb;">

        <h6 class="judul-halaman">
            <i class="bi bi-credit-card"></i>
            Informasi Pembayaran
        </h6>

        <?php if ($data_pembayaran) { ?>

            <?php if ($data_pembayaran['status_pembayaran'] == 'menunggu') { ?>

                <span class="badge bg-warning text-dark">
                    Menunggu Pembayaran
                </span>

                <p class="text-secondary mt-2 mb-0">
                    Pesanan ini belum dibayar.
                </p>

            <?php } elseif ($data_pembayaran['status_pembayaran'] == 'berhasil') { ?>

                <span class="badge bg-success">
                    Pembayaran Berhasil
                </span>

                <p class="text-secondary mt-2 mb-0">
                    Pembayaran sudah berhasil dilakukan.
                </p>

            <?php } else { ?>

                <span class="badge bg-danger">
                    <?= htmlspecialchars($data_pembayaran['status_pembayaran']); ?>
                </span>

            <?php } ?>

            <p class="text-secondary mt-2 mb-0">
                Metode:
                <?= htmlspecialchars($data_pembayaran['metode_pembayaran'] ?? 'QRIS'); ?>
            </p>

            <p class="text-secondary mb-0">
                Kode Referensi:
                <?= htmlspecialchars($data_pembayaran['kode_referensi'] ?? '-'); ?>
            </p>

        <?php } else { ?>

            <span class="badge bg-secondary">
                Belum Ada Data Pembayaran
            </span>

        <?php } ?>

    </div>

</div>

<?php if ($data_pembayaran && $data_pembayaran['status_pembayaran'] == 'menunggu' && $data_pembayaran['metode_pembayaran'] != 'COD' && $pesanan['status_pesanan'] != 'dibatalkan') { ?>

    <a href="detail_pembayaran.php?id=<?= $pesanan['id_pesanan']; ?>"
       class="btn btn-mellune mt-3">

        <i class="bi bi-qr-code"></i>
        Lihat Pembayaran

    </a>

<?php } ?>

                            </div>

                            <div class="card-footer bg-white text-end">

                                <span class="text-secondary">
                                    Total Pesanan
                                </span>

                                <h5 class="judul-halaman">
                                    Rp<?= number_format($pesanan['total_harga'], 0, ',', '.'); ?>
                                </h5>

                            </div>

                        </div>

                    <?php } ?>

                <?php } else { ?>

                    <div class="card">

                        <div class="card-body text-center py-5">

                            <i class="bi bi-bag-x judul-halaman" style="font-size: 50px;"></i>

                            <h5 class="mt-3">Belum Ada Pesanan</h5>

                            <p class="text-secondary">
                                Kamu belum memiliki pesanan pada kategori ini.
                            </p>

                            <a href="index.php" class="btn btn-mellune">
                                Kembali ke Toko
                            </a>

                        </div>

                    </div>

                <?php } ?>

            </div>

        </div>

    </main>

</div>

<!-- AdminLTE JS -->
<script src="../assets/js/adminlte.min.js"></script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>
