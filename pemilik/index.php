<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('admin');

    $db = new Database();
    $conn = $db->getConnection();

    // Menghitung total produk
    $query_produk = $conn->query("SELECT COUNT(*) AS total FROM produk");
    $total_produk = $query_produk->fetch(PDO::FETCH_ASSOC)['total'];

    // Menghitung total pesanan
    $query_pesanan = $conn->query("SELECT COUNT(*) AS total FROM pesanan");
    $total_pesanan = $query_pesanan->fetch(PDO::FETCH_ASSOC)['total'];

    // Menghitung pesanan menunggu konfirmasi
    $query_menunggu = $conn->query("SELECT COUNT(*) AS total FROM pesanan WHERE status_pesanan = 'menunggu konfirmasi'");
    $total_menunggu = $query_menunggu->fetch(PDO::FETCH_ASSOC)['total'];

    // Menghitung total penjualan
    $query_penjualan = $conn->query("SELECT SUM(jumlah_bayar) AS total FROM pembayaran WHERE status_pembayaran = 'berhasil'");
    $total_penjualan = $query_penjualan->fetch(PDO::FETCH_ASSOC)['total'];

        // Mengambil data penjualan 30 hari terakhir
    $query_grafik = $conn->query("
        SELECT DATE(tanggal_pembayaran) AS tanggal, SUM(jumlah_bayar) AS total
        FROM pembayaran
        WHERE status_pembayaran = 'berhasil'
        AND tanggal_pembayaran >= CURDATE() - INTERVAL 29 DAY
        GROUP BY DATE(tanggal_pembayaran)
        ORDER BY tanggal ASC
    ");

    $data_grafik = [];

    while ($row = $query_grafik->fetch(PDO::FETCH_ASSOC)) {
        $data_grafik[$row['tanggal']] = $row['total'];
    }

    // Mengambil data penjualan per bulan
    $query_bulanan = $conn->query("
        SELECT DATE_FORMAT(tanggal_pembayaran, '%Y-%m') AS bulan, SUM(jumlah_bayar) AS total
        FROM pembayaran
        WHERE status_pembayaran = 'berhasil'
        AND tanggal_pembayaran >= DATE_FORMAT(CURDATE() - INTERVAL 5 MONTH, '%Y-%m-01')
        GROUP BY DATE_FORMAT(tanggal_pembayaran, '%Y-%m')
        ORDER BY bulan ASC
    ");

    $data_bulanan = [];

    while ($row = $query_bulanan->fetch(PDO::FETCH_ASSOC)) {
        $data_bulanan[$row['bulan']] = $row['total'];
    }

        // Menyiapkan data grafik harian
    $label_harian = [];
    $nilai_harian = [];

    for ($i = 29; $i >= 0; $i--) {
        $tanggal = date('Y-m-d', strtotime("-$i days"));

        $label_harian[] = date('d/m', strtotime($tanggal));
        $nilai_harian[] = $data_grafik[$tanggal] ?? 0;
    }

    // Menyiapkan data grafik bulanan
    $label_bulanan = [];
    $nilai_bulanan = [];

    for ($i = 5; $i >= 0; $i--) {
        $bulan = date('Y-m', strtotime("-$i months"));

        $label_bulanan[] = date('M Y', strtotime($bulan . '-01'));
        $nilai_bulanan[] = $data_bulanan[$bulan] ?? 0;
    }

    // Mengambil data pesanan terbaru
    $query_pesanan_terbaru = $conn->query("
        SELECT pesanan.*, users.nama_lengkap
        FROM pesanan
        JOIN users ON pesanan.id_user = users.id_user
        ORDER BY pesanan.tanggal_pesanan DESC
        LIMIT 5
    ");
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Pemilik | Mellune</title>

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

        .info-box {
            background-color: #ffffff;
            border-radius: 10px;
        }

        .info-box-icon {
            background-color: #eee3f5;
            color: #9270b0;
            border-radius: 10px;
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
            <a href="index.php" class="brand-link">
            </a>
        </div>

        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column menu-utama" role="menu">

                    <li class="nav-item">
                        <a href="index.php" class="nav-link active">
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
                        <a href="laporan.php" class="nav-link">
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
                <h3 class="judul-halaman">Dashboard Pemilik</h3>
                <p>Selamat datang di halaman pengelolaan toko Mellune.</p>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                <div class="row">

                    <div class="col-lg-3 col-6">
                        <div class="info-box">
                            <span class="info-box-icon">
                                <i class="bi bi-box-seam"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Produk</span>
                                <span class="info-box-number"><?php echo $total_produk; ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="info-box">
                            <span class="info-box-icon">
                                <i class="bi bi-bag-check"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Pesanan</span>
                                <span class="info-box-number"><?php echo $total_pesanan; ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="info-box">
                            <span class="info-box-icon">
                                <i class="bi bi-clock-history"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Menunggu Konfirmasi</span>
                                <span class="info-box-number"><?php echo $total_menunggu; ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="info-box">
                            <span class="info-box-icon">
                                <i class="bi bi-cash-stack"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Penjualan</span>
                                <span class="info-box-number">Rp<?php echo number_format($total_penjualan ?? 0, 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="card mt-3">
                    <div class="card-header">
                        <h3 class="card-title">Grafik Penjualan</h3>

                        <div class="card-tools">
                            <button type="button" class="btn btn-sm btn-mellune" onclick="ubahGrafik(7)">7 Hari</button>
                            <button type="button" class="btn btn-sm btn-mellune" onclick="ubahGrafik(14)">14 Hari</button>
                            <button type="button" class="btn btn-sm btn-mellune" onclick="ubahGrafik(30)">30 Hari</button>
                            <button type="button" class="btn btn-sm btn-mellune" onclick="ubahGrafik('bulan')">Per Bulan</button>
                        </div>
                    </div>

                    <div class="card-body">
                        <canvas id="grafikPenjualan" height="100"></canvas>
                    </div>
                </div>
                <div class="card mt-3">
    <div class="card-header">
        <h3 class="card-title">Pesanan Terbaru</h3>
    </div>

    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Nama Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Total Harga</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($row = $query_pesanan_terbaru->fetch(PDO::FETCH_ASSOC)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['kode_pesanan']); ?></td>
                        <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($row['tanggal_pesanan'])); ?></td>
                        <td>Rp<?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>
                        <td><?php echo htmlspecialchars($row['status_pesanan']); ?></td>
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
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    var labelHarian = <?php echo json_encode($label_harian); ?>;
    var nilaiHarian = <?php echo json_encode($nilai_harian); ?>;

    var labelBulanan = <?php echo json_encode($label_bulanan); ?>;
    var nilaiBulanan = <?php echo json_encode($nilai_bulanan); ?>;

    var grafik = new Chart(document.getElementById('grafikPenjualan'), {
        type: 'line',
        data: {
            labels: labelHarian,
            datasets: [{
                label: 'Penjualan',
                data: nilaiHarian,
                borderColor: '#9270b0',
                backgroundColor: 'rgba(182, 154, 203, 0.2)',
                borderWidth: 2,
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp' + value.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });

    function ubahGrafik(periode) {
        if (periode === 'bulan') {
            grafik.data.labels = labelBulanan;
            grafik.data.datasets[0].data = nilaiBulanan;
        } else {
            grafik.data.labels = labelHarian.slice(-periode);
            grafik.data.datasets[0].data = nilaiHarian.slice(-periode);
        }

        grafik.update();
    }
</script>
    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>