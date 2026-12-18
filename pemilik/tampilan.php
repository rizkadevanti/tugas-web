<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('admin');

    $db = new Database();
    $conn = $db->getConnection();

    $pesan_error = '';

    // Mengambil pengaturan toko
    $query_banner = $conn->query("SELECT * FROM pengaturan_toko WHERE id_pengaturan = 1");
    $data_banner = $query_banner->fetch(PDO::FETCH_ASSOC);

    // Mengambil data produk
    $query_produk = $conn->query("
        SELECT *
        FROM produk
        WHERE status_produk = 'aktif'
        ORDER BY id_produk DESC
    ");
    $data_produk = $query_produk->fetchAll(PDO::FETCH_ASSOC);

    // Menyimpan tampilan toko
    if (isset($_POST['simpan_tampilan'])) {

        // Mengubah banner
        if (isset($_FILES['banner']) && $_FILES['banner']['error'] != UPLOAD_ERR_NO_FILE) {

            if ($_FILES['banner']['error'] !== UPLOAD_ERR_OK) {
                $pesan_error = 'Banner gagal diunggah.';
            } else {
                $tipe_file = mime_content_type($_FILES['banner']['tmp_name']);
                $ukuran_file = $_FILES['banner']['size'];

                $daftar_tipe = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($daftar_tipe[$tipe_file])) {
                    $pesan_error = 'Format banner harus JPG, PNG, atau WEBP.';
                } elseif ($ukuran_file > 5000000) {
                    $pesan_error = 'Ukuran banner maksimal 5 MB.';
                } else {

                    $nama_file = 'banner_' . uniqid() . '.' . $daftar_tipe[$tipe_file];
                    $lokasi_file = '../assets/image/' . $nama_file;

                    if (move_uploaded_file($_FILES['banner']['tmp_name'], $lokasi_file)) {

                        $query_update = $conn->prepare("
                            UPDATE pengaturan_toko
                            SET banner = ?
                            WHERE id_pengaturan = 1
                        ");
                        $query_update->execute([$nama_file]);

                        $data_banner['banner'] = $nama_file;
                    } else {
                        $pesan_error = 'Gagal menyimpan file banner.';
                    }
                }
            }
        }

        if ($pesan_error === '') {
            // Mengubah pilihan Best Seller
            $conn->query("DELETE FROM produk_tampilan WHERE jenis_tampilan = 'best_seller'");

            if (isset($_POST['best_seller']) && is_array($_POST['best_seller'])) {

                foreach ($_POST['best_seller'] as $id_produk) {

                    $query_simpan = $conn->prepare("
                        INSERT INTO produk_tampilan (id_produk, jenis_tampilan)
                        SELECT id_produk, 'best_seller'
                        FROM produk
                        WHERE id_produk = ? AND status_produk = 'aktif'
                    ");
                    $query_simpan->execute([(int) $id_produk]);
                }
            }

            // Mengubah pilihan Limited Sale
            $conn->query("DELETE FROM produk_tampilan WHERE jenis_tampilan = 'limited_sale'");

            if (isset($_POST['limited_sale']) && is_array($_POST['limited_sale'])) {

                foreach ($_POST['limited_sale'] as $id_produk) {

                    $query_simpan = $conn->prepare("
                        INSERT INTO produk_tampilan (id_produk, jenis_tampilan)
                        SELECT id_produk, 'limited_sale'
                        FROM produk
                        WHERE id_produk = ? AND status_produk = 'aktif'
                    ");
                    $query_simpan->execute([(int) $id_produk]);
                }
            }

            echo "<script>
                alert('Tampilan toko berhasil disimpan!');
                window.location.href = 'tampilan.php';
            </script>";
            exit;
        }
    }

    // Mengambil produk Best Seller
    $query_best = $conn->query("
        SELECT id_produk
        FROM produk_tampilan
        WHERE jenis_tampilan = 'best_seller'
    ");
    $data_best = $query_best->fetchAll(PDO::FETCH_COLUMN);

    // Mengambil produk Limited Sale
    $query_limited = $conn->query("
        SELECT id_produk
        FROM produk_tampilan
        WHERE jenis_tampilan = 'limited_sale'
    ");
    $data_limited = $query_limited->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tampilan Toko | Mellune</title>

    <link rel="stylesheet" href="../assets/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
body {
    background-color: #faf8fc;
    color: #555555;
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

.sidebar-brand {
    height: auto;
    padding: 15px 10px;
    white-space: normal;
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

.app-header {
    display: none !important;
}

.app-main {
    margin-left: 250px !important;
    margin-top: 0 !important;
    padding-top: 0 !important;
    width: calc(100% - 250px);
    background-color: #faf8fc;
}

.app-content-header {
    padding-top: 20px !important;
    padding-bottom: 5px !important;
}
.app-content-header .judul-halaman {
    margin-top: 20px !important;
}
.app-content {
    background-color: #faf8fc;
}

.judul-halaman {
    color: #9270b0;
}

.card {
    background-color: #ffffff;
    border: 1px solid #eee6f3;
    box-shadow: 0 2px 8px rgba(146, 112, 176, 0.08);
    border-radius: 10px;
}

.card-header {
    background-color: #f8f3fb;
    color: #6f5688;
    border-bottom: 1px solid #eee6f3;
}

.table {
    color: #555555;
}

.table thead th {
    background-color: #f5eef9;
    color: #6f5688;
}

.btn-mellune {
    background-color: #b69acb;
    color: white;
    border: none;
}

.btn-mellune:hover {
    background-color: #9270b0;
    color: white;
}

.foto-banner {
    width: 100%;
    max-height: 250px;
    object-fit: cover;
    border-radius: 8px;
}

.foto-produk {
    width: 65px;
    height: 65px;
    object-fit: cover;
    border-radius: 8px;
}
.app-content-header {
    padding-top: 0 !important;
    padding-bottom: 0 !important;
}

.app-content-header .container-fluid {
    padding-top: 0 !important;
    margin-top: 0 !important;
}
.deskripsi-halaman {
    color: #000000;
}
</style>
    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">

    <div class="app-wrapper">

        <!-- HEADER -->
        <nav class="app-header navbar navbar-expand bg-body">

            <div class="container-fluid">

                <ul class="navbar-nav">

                    <li class="nav-item">
                        <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
                            <i class="bi bi-list"></i>
                        </a>
                    </li>

                </ul>

            </div>

        </nav>

        <!-- SIDEBAR -->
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
                    <a href="tampilan.php" class="nav-link active">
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
        
        <!-- KONTEN UTAMA -->
        <main class="app-main">

            <!-- HEADER KONTEN -->
            <div class="app-content-header">

                <div class="container-fluid">

                    <h3 class="mb-1 judul-halaman">Tampilan Toko</h3>

                    <p class="deskripsi-halaman mb-0">
    Atur banner dan produk yang ditampilkan pada halaman utama pelanggan.
</p>

                </div>

            </div>

            <div class="app-content">

                <div class="container-fluid p-4">

                    <?php if ($pesan_error !== '') { ?>
                        <div class="alert alert-danger">
                            <?php echo htmlspecialchars($pesan_error); ?>
                        </div>
                    <?php } ?>

                    <form method="POST" enctype="multipart/form-data">

                        <!-- BANNER TOKO -->
                        <div class="card mb-4">

                            <div class="card-header">
                                <h5 class="mb-0">Banner Utama</h5>
                            </div>

                            <div class="card-body">

                                <?php if (!empty($data_banner['banner'])) { ?>

                                    <div class="mb-3">
                                        <img src="../assets/image/<?php echo htmlspecialchars($data_banner['banner']); ?>"
                                            class="foto-banner"
                                            alt="Banner Mellune">
                                    </div>

                                <?php } ?>

                                <label class="form-label">Ganti Banner</label>

                                <input type="file"
                                    name="banner"
                                    class="form-control"
                                    accept="image/jpeg,image/png,image/webp">

                                <small class="text-secondary">
                                    Format JPG, PNG, atau WEBP. Maksimal 5 MB.
                                </small>

                            </div>

                        </div>

                        <!-- BEST SELLER -->
                        <div class="card mb-4">

                            <div class="card-header">
                                <h5 class="mb-1">Best Seller</h5>
                                <small class="text-secondary">
                                    Pilih produk yang ingin ditampilkan sebagai Best Seller.
                                </small>
                            </div>

                            <div class="card-body">

                                <?php if (count($data_produk) > 0) { ?>

                                    <div class="table-responsive">

                                        <table class="table table-bordered table-hover align-middle mb-0">

                                            <thead>
                                                <tr>
                                                    <th width="60">Pilih</th>
                                                    <th width="90">Foto</th>
                                                    <th>Nama Produk</th>
                                                    <th>Harga</th>
                                                    <th>Stok</th>
                                                </tr>
                                            </thead>

                                            <tbody>

                                                <?php foreach ($data_produk as $row) { ?>

                                                    <tr>

                                                        <td class="text-center">
                                                            <input type="checkbox"
                                                                name="best_seller[]"
                                                                value="<?php echo $row['id_produk']; ?>"
                                                                <?php if (in_array($row['id_produk'], $data_best)) { echo 'checked'; } ?>>
                                                        </td>

                                                        <td>

                                                            <?php if (!empty($row['foto'])) { ?>

                                                                <img src="../assets/image/produk/<?php echo htmlspecialchars($row['foto']); ?>"
                                                                    class="foto-produk"
                                                                    alt="Foto Produk">

                                                            <?php } else { ?>

                                                                <span class="text-secondary">Tidak ada foto</span>

                                                            <?php } ?>

                                                        </td>

                                                        <td><?php echo htmlspecialchars($row['nama_produk']); ?></td>

                                                        <td>Rp<?php echo number_format($row['harga'], 0, ',', '.'); ?></td>

                                                        <td><?php echo $row['stok']; ?></td>

                                                    </tr>

                                                <?php } ?>

                                            </tbody>

                                        </table>

                                    </div>

                                <?php } else { ?>

                                    <p class="text-secondary mb-0">Belum ada produk aktif.</p>

                                <?php } ?>

                            </div>

                        </div>

                        <!-- LIMITED SALE -->
                        <div class="card mb-4">

                            <div class="card-header">
                                <h5 class="mb-1">Limited Sale</h5>
                                <small class="text-secondary">
                                    Pilih produk yang ingin ditampilkan pada bagian Limited Sale.
                                </small>
                            </div>

                            <div class="card-body">

                                <?php if (count($data_produk) > 0) { ?>

                                    <div class="table-responsive">

                                        <table class="table table-bordered table-hover align-middle mb-0">

                                            <thead>
                                                <tr>
                                                    <th width="60">Pilih</th>
                                                    <th width="90">Foto</th>
                                                    <th>Nama Produk</th>
                                                    <th>Harga</th>
                                                    <th>Stok</th>
                                                </tr>
                                            </thead>

                                            <tbody>

                                                <?php foreach ($data_produk as $row) { ?>

                                                    <tr>

                                                        <td class="text-center">
                                                            <input type="checkbox"
                                                                name="limited_sale[]"
                                                                value="<?php echo $row['id_produk']; ?>"
                                                                <?php if (in_array($row['id_produk'], $data_limited)) { echo 'checked'; } ?>>
                                                        </td>

                                                        <td>

                                                            <?php if (!empty($row['foto'])) { ?>

                                                                <img src="../assets/image/produk/<?php echo htmlspecialchars($row['foto']); ?>"
                                                                    class="foto-produk"
                                                                    alt="Foto Produk">

                                                            <?php } else { ?>

                                                                <span class="text-secondary">Tidak ada foto</span>

                                                            <?php } ?>

                                                        </td>

                                                        <td><?php echo htmlspecialchars($row['nama_produk']); ?></td>

                                                        <td>Rp<?php echo number_format($row['harga'], 0, ',', '.'); ?></td>

                                                        <td><?php echo $row['stok']; ?></td>

                                                    </tr>

                                                <?php } ?>

                                            </tbody>

                                        </table>

                                    </div>

                                <?php } else { ?>

                                    <p class="text-secondary mb-0">Belum ada produk aktif.</p>

                                <?php } ?>

                            </div>

                        </div>

                        <!-- TOMBOL SIMPAN -->
                        <div class="text-end mb-4">

                            <button type="submit" name="simpan_tampilan" class="btn btn-mellune">
                                <i class="bi bi-save"></i> Simpan Tampilan
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </main>

    </div>

    <script src="../assets/js/adminlte.min.js"></script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>
