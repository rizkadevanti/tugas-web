<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('admin');

    $db = new Database();
    $conn = $db->getConnection();

    // Pencarian data pelanggan
    $keyword = isset($_GET['keyword']) && is_string($_GET['keyword']) ? trim($_GET['keyword']) : '';

    // Menghitung total pelanggan
    $query_total = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'pelanggan'");
    $total_pelanggan = $query_total->fetch(PDO::FETCH_ASSOC)['total'];

    // Mengambil data pelanggan
    $query_pelanggan = $conn->prepare("
        SELECT *
        FROM users
        WHERE role = 'pelanggan'
        AND (nama_lengkap LIKE :keyword OR email LIKE :keyword)
        ORDER BY tanggal_daftar DESC
    ");

    $query_pelanggan->execute([
        'keyword' => '%' . $keyword . '%'
    ]);
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Pelanggan | Mellune</title>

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
                        <a href="laporan.php" class="nav-link">
                            <i class="nav-icon bi bi-graph-up"></i>
                            <p>Laporan Penjualan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="pelanggan.php" class="nav-link active">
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
                <h3 class="judul-halaman">Data Pelanggan</h3>
                <p>Kelola dan lihat informasi pelanggan yang terdaftar di toko Mellune.</p>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                <!-- TOTAL PELANGGAN -->
                <div class="row">

                    <div class="col-lg-3 col-6">
                        <div class="info-box">
                            <span class="info-box-icon">
                                <i class="bi bi-people"></i>
                            </span>

                            <div class="info-box-content">
                                <span class="info-box-text">Total Pelanggan</span>
                                <span class="info-box-number"><?php echo $total_pelanggan; ?></span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- TABEL DATA PELANGGAN -->
                <div class="card mt-3">

                    <div class="card-header">
                        <h3 class="card-title">Daftar Pelanggan</h3>
                    </div>

                    <div class="card-body">

                        <!-- PENCARIAN -->
                        <form method="GET" action="pelanggan.php" class="mb-3">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="input-group">
                                        <input type="text" name="keyword" class="form-control" placeholder="Cari nama atau email pelanggan..." value="<?php echo htmlspecialchars($keyword); ?>">

                                        <button type="submit" class="btn btn-mellune">
                                            <i class="bi bi-search"></i> Cari
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">

                            <table class="table table-bordered table-hover">

                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th>Nama Pelanggan</th>
                                        <th>Email</th>
                                        <th>Nomor HP</th>
                                        <th>Tanggal Daftar</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php
                                        $no = 1;

                                        if ($query_pelanggan->rowCount() > 0) {
                                            while ($row = $query_pelanggan->fetch(PDO::FETCH_ASSOC)) {
                                    ?>

                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td><?php echo htmlspecialchars($row['no_hp']); ?></td>
                                            <td><?php echo date('d-m-Y', strtotime($row['tanggal_daftar'])); ?></td>
                                        </tr>

                                    <?php
                                            }
                                        } else {
                                    ?>

                                        <tr>
                                            <td colspan="5" class="text-center">
                                                Data pelanggan tidak ditemukan.
                                            </td>
                                        </tr>

                                    <?php } ?>

                                </tbody>

                            </table>

                        </div>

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
