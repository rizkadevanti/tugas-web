<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('admin');

    $db = new Database();
    $conn = $db->getConnection();

    // Mengambil tanggal filter
    $tanggal_mulai = isset($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : date('Y-m-01');
    $tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

    // Menghitung total pendapatan
    $query_pendapatan = $conn->prepare("
        SELECT SUM(jumlah_bayar) AS total
        FROM pembayaran
        WHERE status_pembayaran = 'berhasil'
        AND tanggal_pembayaran >= :tanggal_mulai
        AND tanggal_pembayaran < DATE_ADD(:tanggal_akhir, INTERVAL 1 DAY)
    ");

    $query_pendapatan->execute([
        ':tanggal_mulai' => $tanggal_mulai,
        ':tanggal_akhir' => $tanggal_akhir
    ]);

    $total_pendapatan = $query_pendapatan->fetch(PDO::FETCH_ASSOC)['total'];

    // Menghitung jumlah transaksi berhasil
    $query_transaksi = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM pembayaran
        WHERE status_pembayaran = 'berhasil'
        AND tanggal_pembayaran >= :tanggal_mulai
        AND tanggal_pembayaran < DATE_ADD(:tanggal_akhir, INTERVAL 1 DAY)
    ");

    $query_transaksi->execute([
        ':tanggal_mulai' => $tanggal_mulai,
        ':tanggal_akhir' => $tanggal_akhir
    ]);

    $total_transaksi = $query_transaksi->fetch(PDO::FETCH_ASSOC)['total'];

    // Menghitung rata-rata transaksi
    $rata_transaksi = $total_transaksi > 0 ? $total_pendapatan / $total_transaksi : 0;

    // Mengambil riwayat penjualan
    $query_laporan = $conn->prepare("
        SELECT pembayaran.*, pesanan.kode_pesanan,
        pesanan.id_user, users.nama_lengkap
        FROM pembayaran
        JOIN pesanan ON pembayaran.id_pesanan = pesanan.id_pesanan
        JOIN users ON pesanan.id_user = users.id_user
        WHERE pembayaran.status_pembayaran = 'berhasil'
        AND pembayaran.tanggal_pembayaran >= :tanggal_mulai
        AND pembayaran.tanggal_pembayaran < DATE_ADD(:tanggal_akhir, INTERVAL 1 DAY)
        ORDER BY pembayaran.tanggal_pembayaran DESC
    ");

    $query_laporan->execute([
        ':tanggal_mulai' => $tanggal_mulai,
        ':tanggal_akhir' => $tanggal_akhir
    ]);
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Penjualan | Mellune</title>

    <link rel="stylesheet" href="../assets/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        .app-header {
            background-color: #ffffff;
        }

        .app-sidebar {
            background-color: #f0e8f5;
            position: fixed !important;
            top: 0 !important;
            bottom: 0 !important;
            height: 100vh !important;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .app-sidebar .sidebar-wrapper {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
        }

        .app-sidebar .sidebar-wrapper nav {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
        }

        .menu-utama {
            flex: 1;
        }

        .menu-keluar {
            margin-top: auto;
            flex-shrink: 0;
        }

        .app-main {
            margin-left: 250px !important;
            width: calc(100% - 250px);
        }

        .sidebar-brand {
            height: auto;
            padding: 15px 10px;
            white-space: normal;
        }

        .judul-halaman {
            color: #9270b0;
        }

        .info-box {
            background-color: #ffffff;
            border-radius: 10px;
        }

        .info-box-icon {
            background-color: #eee3f5;
            color: #9270b0;
            border-radius: 10px;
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

        .form-control {
            border-radius: 7px;
        }

        @media print {
            .app-sidebar,
            .app-header,
            .btn,
            form {
                display: none !important;
            }

            .app-main {
                margin-left: 0 !important;
                width: 100% !important;
            }

            .app-content {
                padding: 0 !important;
            }
        }

    </style>
    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body class="layout-fixed bg-body-tertiary">

<div class="app-wrapper">

    <aside class="app-sidebar shadow" data-bs-theme="light">
        <div class="sidebar-brand">
            <div class="text-center">
                <img src="../assets/image/logo.jpeg" alt="Logo Mellune" width="100" height="100" style="border-radius: 50%; object-fit: cover;">
                <div class="ms-2">
                    <h4 class="mb-0">Mellune</h4>
                    <small>Bouquet & Accessories</small>
                </div>
            </div>
            <a href="index.php" class="brand-link"></a>
        </div>

        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column menu-utama" role="menu">

                    <li class="nav-item">
                        <a href="index.php" class="nav-link">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="produk.php" class="nav-link">
                            <i class="nav-icon bi bi-box-seam"></i>
                            <p>Kelola Produk</p>
                        </a>
                    </li>
<li class="nav-item">
    <a href="bunga_custom.php" class="nav-link">
        <i class="nav-icon bi bi-flower1"></i>
        <p>Kelola Bunga Custom</p>
    </a>
</li>
                    <li class="nav-item">
                        <a href="pesanan.php" class="nav-link">
                            <i class="nav-icon bi bi-bag"></i>
                            <p>Pesanan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="tampilan.php" class="nav-link">
                            <i class="nav-icon bi bi-image"></i>
                            <p>Tampilan Toko</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="laporan.php" class="nav-link active">
                            <i class="nav-icon bi bi-graph-up"></i>
                            <p>Laporan Penjualan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="pelanggan.php" class="nav-link">
                            <i class="nav-icon bi bi-people"></i>
                            <p>Data Pelanggan</p>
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

    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">
                <h3 class="judul-halaman">Laporan Penjualan</h3>
                <p>Kelola dan lihat laporan penjualan toko Mellune.</p>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                <!-- FILTER TANGGAL -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Filter Laporan</h3>
                    </div>

                    <div class="card-body">

                        <form method="GET" action="laporan.php">

                            <div class="row align-items-end">

                                <div class="col-md-4 mb-2">
                                    <label>Tanggal Mulai</label>
                                    <input type="date" name="tanggal_mulai"
                                        class="form-control"
                                        value="<?php echo htmlspecialchars($tanggal_mulai); ?>"
                                        required>
                                </div>

                                <div class="col-md-4 mb-2">
                                    <label>Tanggal Akhir</label>
                                    <input type="date" name="tanggal_akhir"
                                        class="form-control"
                                        value="<?php echo htmlspecialchars($tanggal_akhir); ?>"
                                        required>
                                </div>

                                <div class="col-md-4 mb-2">
                                    <button type="submit" class="btn btn-mellune">
                                        <i class="bi bi-search"></i> Tampilkan
                                    </button>

                                    <button type="button" class="btn btn-secondary"
                                        onclick="window.print()">
                                        <i class="bi bi-printer"></i> Cetak
                                    </button>
                                </div>

                            </div>

                        </form>

                    </div>
                </div>

                <!-- RINGKASAN PENJUALAN -->
                <div class="row mt-3">

                    <div class="col-lg-4 col-12">
                        <div class="info-box">
                            <span class="info-box-icon">
                                <i class="bi bi-cash-stack"></i>
                            </span>

                            <div class="info-box-content">
                                <span class="info-box-text">Total Pendapatan</span>
                                <span class="info-box-number">
                                    Rp<?php echo number_format($total_pendapatan ?? 0, 0, ',', '.'); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-12">
                        <div class="info-box">
                            <span class="info-box-icon">
                                <i class="bi bi-receipt"></i>
                            </span>

                            <div class="info-box-content">
                                <span class="info-box-text">Jumlah Transaksi</span>
                                <span class="info-box-number">
                                    <?php echo $total_transaksi; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-12">
                        <div class="info-box">
                            <span class="info-box-icon">
                                <i class="bi bi-calculator"></i>
                            </span>

                            <div class="info-box-content">
                                <span class="info-box-text">Rata-rata Transaksi</span>
                                <span class="info-box-number">
                                    Rp<?php echo number_format($rata_transaksi, 0, ',', '.'); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- TABEL LAPORAN -->
                <div class="card mt-3">

                    <div class="card-header">
                        <h3 class="card-title">Riwayat Penjualan</h3>
                    </div>

                    <div class="card-body table-responsive">

                        <table class="table table-bordered table-hover">

                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Kode Pesanan</th>
                                    <th>Nama Pelanggan</th>
                                    <th>Tanggal Pembayaran</th>
                                    <th>Jumlah Bayar</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php
                                    $no = 1;
                                    $ada_data = false;
                                ?>

                                <?php while ($row = $query_laporan->fetch(PDO::FETCH_ASSOC)) { ?>

                                    <?php $ada_data = true; ?>

                                    <tr>
                                        <td><?php echo $no++; ?></td>

                                        <td>
                                            <?php echo htmlspecialchars($row['kode_pesanan']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row['nama_lengkap']); ?>
                                        </td>

                                        <td>
                                            <?php echo date('d-m-Y H:i', strtotime($row['tanggal_pembayaran'])); ?>
                                        </td>

                                        <td>
                                            Rp<?php echo number_format($row['jumlah_bayar'], 0, ',', '.'); ?>
                                        </td>

                                        <td>
                                            <span class="badge bg-success">
                                                <?php echo htmlspecialchars($row['status_pembayaran']); ?>
                                            </span>
                                        </td>
                                    </tr>

                                <?php } ?>

                                <?php if (!$ada_data) { ?>

                                    <tr>
                                        <td colspan="6" class="text-center">
                                            Belum ada data penjualan pada periode ini.
                                        </td>
                                    </tr>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>
        </div>

    </main>

</div>

<script src="../assets/js/adminlte.min.js"></script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>
