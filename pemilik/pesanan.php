<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('admin');

    $db = new Database();
    $conn = $db->getConnection();

    $pesan_error = '';

    // Mengubah status pesanan dan pembayaran sekaligus
    if (isset($_POST['simpan_perubahan'])) {

        $id_pesanan = (int) ($_POST['id_pesanan'] ?? 0);
        $status_pesanan = $_POST['status_pesanan'] ?? '';
        $status_pembayaran = $_POST['status_pembayaran'] ?? '';

        $daftar_status = [
            'menunggu konfirmasi',
            'diproses',
            'selesai',
            'dibatalkan'
        ];

        $daftar_pembayaran = [
            'menunggu',
            'menunggu verifikasi',
            'berhasil',
            'gagal',
            'kedaluwarsa'
        ];

        if (
            $id_pesanan > 0 &&
            in_array($status_pesanan, $daftar_status, true) &&
            in_array($status_pembayaran, $daftar_pembayaran, true)
        ) {

            try {

                $conn->beginTransaction();

                $stmt_lama = $conn->prepare("SELECT status_pesanan FROM pesanan WHERE id_pesanan = ? FOR UPDATE");
                $stmt_lama->execute([$id_pesanan]);
                $pesanan_lama = $stmt_lama->fetch(PDO::FETCH_ASSOC);

                if (!$pesanan_lama) {
                    throw new Exception("Pesanan tidak ditemukan.");
                }

                $status_lama = $pesanan_lama['status_pesanan'];

                // Mengembalikan atau mengurangi stok saat status pembatalan berubah
                if ($status_lama !== 'dibatalkan' && $status_pesanan === 'dibatalkan') {
                    $stmt_items = $conn->prepare("SELECT id_produk, jumlah FROM detail_pesanan WHERE id_pesanan = ? AND id_produk IS NOT NULL");
                    $stmt_items->execute([$id_pesanan]);
                    $stmt_restore = $conn->prepare("UPDATE produk SET stok = stok + ? WHERE id_produk = ?");
                    while ($item = $stmt_items->fetch(PDO::FETCH_ASSOC)) {
                        $stmt_restore->execute([(int) $item['jumlah'], (int) $item['id_produk']]);
                    }
                } elseif ($status_lama === 'dibatalkan' && $status_pesanan !== 'dibatalkan') {
                    $stmt_items = $conn->prepare("SELECT id_produk, nama_produk, jumlah FROM detail_pesanan WHERE id_pesanan = ? AND id_produk IS NOT NULL");
                    $stmt_items->execute([$id_pesanan]);
                    $stmt_kurang = $conn->prepare("UPDATE produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?");
                    while ($item = $stmt_items->fetch(PDO::FETCH_ASSOC)) {
                        $qty = (int) $item['jumlah'];
                        $stmt_kurang->execute([$qty, (int) $item['id_produk'], $qty]);
                        if ($stmt_kurang->rowCount() !== 1) {
                            throw new Exception("Stok produk " . $item['nama_produk'] . " tidak mencukupi untuk mengaktifkan kembali pesanan.");
                        }
                    }
                }

                // Mengubah status pesanan
                $query = $conn->prepare("
                    UPDATE pesanan
                    SET status_pesanan = ?
                    WHERE id_pesanan = ?
                ");

                $query->execute([
                    $status_pesanan,
                    $id_pesanan
                ]);

                // Mengubah status pembayaran (isi tanggal_pembayaran jika berhasil)
                if ($status_pembayaran === 'berhasil') {
                    $query = $conn->prepare("
                        UPDATE pembayaran
                        SET status_pembayaran = ?,
                            tanggal_pembayaran = COALESCE(tanggal_pembayaran, NOW())
                        WHERE id_pesanan = ?
                    ");
                } else {
                    $query = $conn->prepare("
                        UPDATE pembayaran
                        SET status_pembayaran = ?
                        WHERE id_pesanan = ?
                    ");
                }

                $query->execute([
                    $status_pembayaran,
                    $id_pesanan
                ]);

                $conn->commit();

                header("Location: pesanan.php?detail=" . $id_pesanan);
                exit;

            } catch (Exception $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $pesan_error = $e->getMessage();
            }
        } else {
            header("Location: pesanan.php?detail=" . $id_pesanan);
            exit;
        }
    }

    // Mengambil detail pesanan
    $pesanan = null;
    $query_detail = null;

    if (isset($_GET['detail'])) {

        $id_pesanan = $_GET['detail'];

        $query = $conn->prepare("
            SELECT pesanan.*, users.nama_lengkap, users.email, users.no_hp,
                   pembayaran.id_pembayaran, pembayaran.bukti_pembayaran,
                   pembayaran.metode_pembayaran, pembayaran.kode_referensi,
                   pembayaran.jumlah_bayar, pembayaran.status_pembayaran,
                   pembayaran.tanggal_pembayaran
            FROM pesanan
            JOIN users ON pesanan.id_user = users.id_user
            LEFT JOIN pembayaran ON pesanan.id_pesanan = pembayaran.id_pesanan
            WHERE pesanan.id_pesanan = ?
            ORDER BY pembayaran.id_pembayaran DESC
            LIMIT 1
        ");

        $query->execute([$id_pesanan]);
        $pesanan = $query->fetch(PDO::FETCH_ASSOC);

        if ($pesanan) {

            // Mengambil produk dalam pesanan
            $query_detail = $conn->prepare("
                SELECT *
                FROM detail_pesanan
                WHERE id_pesanan = ?
            ");

            $query_detail->execute([$id_pesanan]);
        }
    }

    // Mengambil data daftar pesanan
    $cari = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
    $filter_status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';

    $sql = "
        SELECT pesanan.*, users.nama_lengkap,
               pembayaran.metode_pembayaran,
               pembayaran.status_pembayaran
        FROM pesanan
        JOIN users ON pesanan.id_user = users.id_user
        LEFT JOIN pembayaran ON pesanan.id_pesanan = pembayaran.id_pesanan
        WHERE 1=1
    ";

    $parameter = [];

    if (!empty($cari)) {
        $sql .= " AND (pesanan.kode_pesanan LIKE ? OR users.nama_lengkap LIKE ?)";
        $parameter[] = "%$cari%";
        $parameter[] = "%$cari%";
    }

    if (!empty($filter_status)) {
        $sql .= " AND pesanan.status_pesanan = ?";
        $parameter[] = $filter_status;
    }

    $sql .= " ORDER BY pesanan.tanggal_pesanan DESC";

    $query_pesanan = $conn->prepare($sql);
    $query_pesanan->execute($parameter);
    $daftar_pesanan = $query_pesanan->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan | Mellune</title>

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
                        <a href="pesanan.php" class="nav-link active">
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
                <?php if (isset($_GET['detail'])) { ?>
                    <h3 class="judul-halaman">Detail Pesanan</h3>
                    <p>Informasi lengkap pesanan pelanggan Mellune.</p>
                <?php } else { ?>
                    <h3 class="judul-halaman">Pesanan</h3>
                    <p>Kelola pesanan yang masuk dari pelanggan Mellune.</p>
                <?php } ?>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                <?php if (isset($_GET['detail'])) { ?>

                    <?php if ($pesanan) { ?>

                        <?php if ($pesan_error != '') { ?>
                            <div class="alert alert-danger">
                                <?php echo htmlspecialchars($pesan_error); ?>
                            </div>
                        <?php } ?>

                        <div class="mb-3">
                            <a href="pesanan.php" class="btn btn-secondary btn-sm">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                        </div>

                        <div class="card mb-3">
                            <div class="card-header">
                                <h3 class="card-title">Informasi Pesanan</h3>
                            </div>

                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <strong>Kode Pesanan</strong>
                                        <p><?php echo htmlspecialchars($pesanan['kode_pesanan']); ?></p>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <strong>Tanggal Pesanan</strong>
                                        <p><?php echo date('d-m-Y H:i', strtotime($pesanan['tanggal_pesanan'])); ?></p>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <strong>Nama Pelanggan</strong>
                                        <p><?php echo htmlspecialchars($pesanan['nama_lengkap']); ?></p>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <strong>Email</strong>
                                        <p><?php echo htmlspecialchars($pesanan['email']); ?></p>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <strong>Nomor HP</strong>
                                        <p><?php echo htmlspecialchars($pesanan['no_hp']); ?></p>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <strong>Alamat Pengiriman</strong>
                                        <p><?php echo !empty($pesanan['alamat_pengiriman']) ? nl2br(htmlspecialchars($pesanan['alamat_pengiriman'])) : '-'; ?></p>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <strong>Catatan Pesanan</strong>
                                        <p><?php echo !empty($pesanan['catatan']) ? nl2br(htmlspecialchars($pesanan['catatan'])) : '-'; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-3">
                            <div class="card-header">
                                <h3 class="card-title">Detail Produk</h3>
                            </div>

                            <div class="card-body table-responsive">
                                <table class="table table-bordered table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Produk</th>
                                            <th>Detail Custom</th>
                                            <th>Jumlah</th>
                                            <th>Harga</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php
                                            $no = 1;

                                            if ($query_detail->rowCount() > 0) {
                                                while ($detail = $query_detail->fetch(PDO::FETCH_ASSOC)) {
                                        ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>

                                                <td><?php echo htmlspecialchars($detail['nama_produk']); ?></td>

                                                <td>
                                                    <?php
                                                        $custom = [];

                                                        if (!empty($detail['jenis_bunga'])) {
                                                            $custom[] = "Jenis bunga: " . $detail['jenis_bunga'];
                                                        }

                                                        if (!empty($detail['jumlah_bunga'])) {
                                                            $custom[] = "Jumlah bunga: " . $detail['jumlah_bunga'];
                                                        }

                                                        if (!empty($detail['jenis_kertas'])) {
                                                            $custom[] = "Jenis kertas: " . $detail['jenis_kertas'];
                                                        }

                                                        if (!empty($detail['ukuran'])) {
                                                            $custom[] = "Ukuran: " . $detail['ukuran'];
                                                        }

                                                        if (!empty($detail['dekorasi_tambahan'])) {
                                                            $custom[] = "Dekorasi: " . $detail['dekorasi_tambahan'];
                                                        }

                                                        if (!empty($detail['catatan_custom'])) {
                                                            $custom[] = "Catatan: " . $detail['catatan_custom'];
                                                        }

                                                        if (!empty($custom)) {
                                                            echo nl2br(htmlspecialchars(implode("\n", $custom)));
                                                        } else {
                                                            echo '-';
                                                        }
                                                    ?>
                                                </td>

                                                <td><?php echo $detail['jumlah']; ?></td>

                                                <td>Rp<?php echo number_format($detail['harga'], 0, ',', '.'); ?></td>

                                                <td>Rp<?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></td>
                                            </tr>
                                        <?php
                                                }
                                            } else {
                                        ?>
                                            <tr>
                                                <td colspan="6" class="text-center">Belum ada detail produk.</td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>

                                <div class="text-end mt-3">
                                    <h5>Total Pesanan: <strong>Rp<?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?></strong></h5>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-3">
                            <div class="card-header">
                                <h3 class="card-title">Informasi Pembayaran</h3>
                            </div>

                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <strong>Metode Pembayaran</strong>
                                        <p><?php echo htmlspecialchars($pesanan['metode_pembayaran'] ?? '-'); ?></p>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <strong>Kode Referensi</strong>
                                        <p><?php echo htmlspecialchars($pesanan['kode_referensi'] ?? '-'); ?></p>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <strong>Jumlah Bayar</strong>
                                        <p>
                                            <?php
                                                if ($pesanan['jumlah_bayar'] !== null) {
                                                    echo 'Rp' . number_format($pesanan['jumlah_bayar'], 0, ',', '.');
                                                } else {
                                                    echo '-';
                                                }
                                            ?>
                                        </p>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <strong>Status Pembayaran</strong>
                                        <p>
                                            <?php if ($pesanan['status_pembayaran'] == 'berhasil') { ?>
                                                <span class="badge bg-success">Berhasil</span>
                                            <?php } elseif ($pesanan['status_pembayaran'] == 'gagal') { ?>
                                                <span class="badge bg-danger">Gagal</span>
                                            <?php } elseif ($pesanan['status_pembayaran'] == 'kedaluwarsa') { ?>
                                                <span class="badge bg-secondary">Kedaluwarsa</span>
                                            <?php } elseif ($pesanan['status_pembayaran'] == 'menunggu verifikasi') { ?>
                                                <span class="badge bg-info">Menunggu Verifikasi</span>
                                            <?php } elseif ($pesanan['status_pembayaran'] == 'menunggu') { ?>
                                                <span class="badge bg-warning">Menunggu</span>
                                            <?php } else { ?>
                                                <span class="badge bg-secondary">Belum ada pembayaran</span>
                                            <?php } ?>
                                        </p>
                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <strong>Bukti Pembayaran</strong>

                                        <div class="mt-2">

                                            <?php if (!empty($pesanan['bukti_pembayaran'])) { ?>

                                                <?php
                                                    $lokasi_bukti = '../customer/uploads/pembayaran/'
                                                                  . $pesanan['bukti_pembayaran'];
                                                ?>

                                                <?php if (file_exists($lokasi_bukti)) { ?>

                                                    <!-- GAMBAR YANG BISA DIKLIK -->
                                                    <img src="<?= htmlspecialchars($lokasi_bukti); ?>"
                                                         alt="Bukti Pembayaran Pelanggan"
                                                         class="gambar-bukti"
                                                         data-bs-toggle="modal"
                                                         data-bs-target="#modalBuktiPembayaran"
                                                         style="width: 150px; height: 150px; object-fit: cover; border-radius: 8px; cursor: pointer;">

                                                    <p class="text-secondary mt-2 mb-0">
                                                        <small>
                                                            <i class="bi bi-zoom-in"></i>
                                                            Klik gambar untuk memperbesar.
                                                        </small>
                                                    </p>

                                                <?php } else { ?>

                                                    <span class="text-danger">
                                                        File bukti pembayaran tidak ditemukan.
                                                    </span>

                                                <?php } ?>

                                            <?php } else { ?>

                                                <span class="text-secondary">
                                                    Belum ada bukti pembayaran.
                                                </span>

                                            <?php } ?>

                                        </div>

                                    </div>

                                </div>
                            </div>
                        </div>

                        <!-- POPUP BUKTI PEMBAYARAN -->
                        <div class="modal fade" id="modalBuktiPembayaran" tabindex="-1">

                            <div class="modal-dialog modal-dialog-centered modal-lg">

                                <div class="modal-content">

                                    <div class="modal-header">
                                        <h5 class="modal-title judul-halaman">
                                            Bukti Pembayaran Pelanggan
                                        </h5>

                                        <button type="button"
                                                class="btn-close"
                                                data-bs-dismiss="modal">
                                        </button>
                                    </div>

                                    <div class="modal-body text-center">

                                        <?php if ($pesan_error != '') { ?>
                            <div class="alert alert-danger">
                                <?php echo htmlspecialchars($pesan_error); ?>
                            </div>
                        <?php } ?>

                        <div class="mb-3">
                                            <button type="button" class="btn btn-mellune btn-sm" onclick="zoomGambar(0.2)">
                                                <i class="bi bi-zoom-in"></i> Zoom In
                                            </button>

                                            <button type="button" class="btn btn-secondary btn-sm" onclick="zoomGambar(-0.2)">
                                                <i class="bi bi-zoom-out"></i> Zoom Out
                                            </button>

                                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetZoom()">
                                                Reset
                                            </button>
                                        </div>

                                        <div style="overflow: auto; max-height: 70vh;">

                                            <img id="gambarBuktiZoom"
                                                 src="<?= !empty($pesanan['bukti_pembayaran'])
                                                    ? htmlspecialchars('../customer/uploads/pembayaran/' . $pesanan['bukti_pembayaran'])
                                                    : ''; ?>"
                                                 alt="Bukti Pembayaran"
                                                 style="max-width: 100%; width: 100%; height: auto; transform-origin: center center;">

                                        </div>

                                    </div>

                                    <div class="modal-footer">
                                        <button type="button"
                                                class="btn btn-secondary"
                                                data-bs-dismiss="modal">
                                            Tutup
                                        </button>
                                    </div>

                                </div>

                            </div>

                        </div>

                        <!-- KELOLA STATUS PESANAN DAN PEMBAYARAN -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h3 class="card-title">Kelola Status Pesanan</h3>
                            </div>

                            <div class="card-body">

                                <?php if (!empty($pesanan['id_pembayaran'])) { ?>

                                    <form method="POST">

                                        <input type="hidden" name="id_pesanan"
                                            value="<?php echo $pesanan['id_pesanan']; ?>">

                                        <div class="row">

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Status Pembayaran</label>

                                                <select name="status_pembayaran" class="form-select" required>
                                                    <option value="menunggu" <?php echo $pesanan['status_pembayaran'] == 'menunggu' ? 'selected' : ''; ?>>
                                                        Menunggu
                                                    </option>

                                                    <option value="menunggu verifikasi" <?php echo $pesanan['status_pembayaran'] == 'menunggu verifikasi' ? 'selected' : ''; ?>>
                                                        Menunggu Verifikasi
                                                    </option>

                                                    <option value="berhasil" <?php echo $pesanan['status_pembayaran'] == 'berhasil' ? 'selected' : ''; ?>>
                                                        Berhasil
                                                    </option>

                                                    <option value="gagal" <?php echo $pesanan['status_pembayaran'] == 'gagal' ? 'selected' : ''; ?>>
                                                        Gagal
                                                    </option>

                                                    <option value="kedaluwarsa" <?php echo $pesanan['status_pembayaran'] == 'kedaluwarsa' ? 'selected' : ''; ?>>
                                                        Kedaluwarsa
                                                    </option>
                                                </select>
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Status Pesanan</label>

                                                <select name="status_pesanan" class="form-select" required>
                                                    <option value="menunggu konfirmasi" <?php echo $pesanan['status_pesanan'] == 'menunggu konfirmasi' ? 'selected' : ''; ?>>
                                                        Menunggu Konfirmasi
                                                    </option>

                                                    <option value="diproses" <?php echo $pesanan['status_pesanan'] == 'diproses' ? 'selected' : ''; ?>>
                                                        Diproses
                                                    </option>

                                                    <option value="selesai" <?php echo $pesanan['status_pesanan'] == 'selesai' ? 'selected' : ''; ?>>
                                                        Selesai
                                                    </option>

                                                    <option value="dibatalkan" <?php echo $pesanan['status_pesanan'] == 'dibatalkan' ? 'selected' : ''; ?>>
                                                        Dibatalkan
                                                    </option>
                                                </select>
                                            </div>

                                        </div>

                                        <button type="submit" name="simpan_perubahan" class="btn btn-mellune">
                                            <i class="bi bi-save"></i> Simpan Semua Perubahan
                                        </button>

                                    </form>

                                <?php } else { ?>

                                    <p class="text-secondary mb-0">Belum ada data pembayaran.</p>

                                <?php } ?>

                            </div>
                        </div>

                    <?php } else { ?>

                        <div class="card">
                            <div class="card-body text-center">
                                <p class="mb-3">Pesanan tidak ditemukan.</p>
                                <a href="pesanan.php" class="btn btn-mellune btn-sm">Kembali ke Pesanan</a>
                            </div>
                        </div>

                    <?php } ?>

                <?php } else { ?>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Daftar Pesanan</h3>
                        </div>

                        <div class="card-body">

                            <form method="GET" class="mb-3">
                                <div class="row">
                                    <div class="col-md-5 mb-2">
                                        <input type="text" name="cari" class="form-control" placeholder="Cari kode pesanan atau nama pelanggan..." value="<?php echo htmlspecialchars($cari); ?>">
                                    </div>

                                    <div class="col-md-4 mb-2">
                                        <select name="status" class="form-select">
                                            <option value="">Semua Status</option>
                                            <option value="menunggu konfirmasi" <?php echo $filter_status == 'menunggu konfirmasi' ? 'selected' : ''; ?>>Menunggu Konfirmasi</option>
                                            <option value="diproses" <?php echo $filter_status == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                            <option value="selesai" <?php echo $filter_status == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                            <option value="dibatalkan" <?php echo $filter_status == 'dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3 mb-2">
                                        <button type="submit" class="btn btn-mellune">
                                            <i class="bi bi-search"></i> Cari
                                        </button>

                                        <a href="pesanan.php" class="btn btn-secondary">
                                            Reset
                                        </a>
                                    </div>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Kode Pesanan</th>
                                            <th>Pelanggan</th>
                                            <th>Tanggal Pesanan</th>
                                            <th>Total Harga</th>
                                            <th>Pembayaran</th>
                                            <th>Status Pesanan</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php
                                            $no = 1;

                                            if (count($daftar_pesanan) > 0) {
                                                foreach ($daftar_pesanan as $row) {
                                        ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>

                                                <td><?php echo htmlspecialchars($row['kode_pesanan']); ?></td>

                                                <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>

                                                <td><?php echo date('d-m-Y H:i', strtotime($row['tanggal_pesanan'])); ?></td>

                                                <td>Rp<?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>

                                                <td>
                                                    <?php if ($row['status_pembayaran'] == 'berhasil') { ?>
                                                        <span class="badge bg-success">Berhasil</span>
                                                    <?php } elseif ($row['status_pembayaran'] == 'menunggu verifikasi') { ?>
                                                        <span class="badge bg-info">Menunggu Verifikasi</span>
                                                    <?php } elseif ($row['status_pembayaran'] == 'menunggu') { ?>
                                                        <span class="badge bg-warning">Menunggu</span>
                                                    <?php } elseif ($row['status_pembayaran'] == 'gagal') { ?>
                                                        <span class="badge bg-danger">Gagal</span>
                                                    <?php } elseif ($row['status_pembayaran'] == 'kedaluwarsa') { ?>
                                                        <span class="badge bg-secondary">Kedaluwarsa</span>
                                                    <?php } else { ?>
                                                        <span class="badge bg-secondary">Belum ada data</span>
                                                    <?php } ?>
                                                </td>

                                                <td>
                                                    <?php if ($row['status_pesanan'] == 'menunggu konfirmasi') { ?>
                                                        <span class="badge bg-warning">Menunggu Konfirmasi</span>
                                                    <?php } elseif ($row['status_pesanan'] == 'diproses') { ?>
                                                        <span class="badge bg-info">Diproses</span>
                                                    <?php } elseif ($row['status_pesanan'] == 'selesai') { ?>
                                                        <span class="badge bg-success">Selesai</span>
                                                    <?php } else { ?>
                                                        <span class="badge bg-danger">Dibatalkan</span>
                                                    <?php } ?>
                                                </td>

                                                <td>
                                                    <a href="pesanan.php?detail=<?php echo $row['id_pesanan']; ?>" class="btn btn-mellune btn-sm">
                                                        <i class="bi bi-eye"></i> Detail
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php
                                                }
                                            } else {
                                        ?>
                                            <tr>
                                                <td colspan="8" class="text-center">Belum ada pesanan.</td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>

                <?php } ?>

            </div>
        </div>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="../assets/js/adminlte.min.js"></script>

<script>
    let ukuranZoom = 1;

    function zoomGambar(perubahan) {

        ukuranZoom += perubahan;

        if (ukuranZoom > 3) {
            ukuranZoom = 3;
        }

        if (ukuranZoom < 0.5) {
            ukuranZoom = 0.5;
        }

        document.getElementById('gambarBuktiZoom').style.transform =
            'scale(' + ukuranZoom + ')';
    }

    function resetZoom() {

        ukuranZoom = 1;

        document.getElementById('gambarBuktiZoom').style.transform =
            'scale(1)';
    }

    const modalBukti = document.getElementById('modalBuktiPembayaran');
    if (modalBukti) {
        modalBukti.addEventListener('hidden.bs.modal', resetZoom);
    }
</script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>
