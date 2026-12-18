<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('admin');

    $db = new Database();
    $conn = $db->getConnection();

    $pesan = "";

    // Mengambil ID produk
    $id_produk = $_GET['id'] ?? '';

    // Mengambil data produk
    $query_produk = $conn->prepare("SELECT * FROM produk WHERE id_produk = ?");
    $query_produk->execute([$id_produk]);
    $produk = $query_produk->fetch(PDO::FETCH_ASSOC);

    if (!$produk) {
        header("Location: produk.php");
        exit;
    }

    // Mengambil data kategori
    $query_kategori = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
    $data_kategori = $query_kategori->fetchAll(PDO::FETCH_ASSOC);

    // Proses edit produk
    if (isset($_POST['simpan'])) {

        $id_kategori = $_POST['id_kategori'];
        $nama_produk = $_POST['nama_produk'];
        $deskripsi = $_POST['deskripsi'];
        $harga = $_POST['harga'];
        $stok = $_POST['stok'];
        $diskon = $_POST['diskon'];
        $tanggal_mulai_diskon = !empty($_POST['tanggal_mulai_diskon']) ? $_POST['tanggal_mulai_diskon'] . ' 00:00:00' : null;
        $tanggal_akhir_diskon = !empty($_POST['tanggal_akhir_diskon']) ? $_POST['tanggal_akhir_diskon'] . ' 23:59:59' : null;
        $status_produk = $_POST['status_produk'];

        // Validasi kategori
        $query_kategori = $conn->prepare("SELECT id_kategori FROM kategori WHERE id_kategori = ?");
        $query_kategori->execute([$id_kategori]);
        $kategori = $query_kategori->fetch(PDO::FETCH_ASSOC);

        if (!$kategori) {
            $pesan = "Kategori produk tidak valid.";
        } elseif ($diskon < 0 || $diskon > 100) {
            $pesan = "Diskon harus antara 0 sampai 100 persen.";
        } elseif ($diskon > 0 && (empty($_POST['tanggal_mulai_diskon']) || empty($_POST['tanggal_akhir_diskon']))) {
            $pesan = "Tanggal mulai dan akhir diskon harus diisi.";
        } elseif ($diskon > 0 && $_POST['tanggal_akhir_diskon'] < $_POST['tanggal_mulai_diskon']) {
            $pesan = "Tanggal akhir diskon tidak boleh lebih awal dari tanggal mulai.";
        } else {

            $nama_foto = $produk['foto'];
            $folder_foto = '../assets/image/produk/';

            // Upload foto produk
            if (!empty($_FILES['foto']['name'])) {

                $tipe_file = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                    $pesan = "Foto gagal diunggah.";
                } else {

                    $file_tmp = $_FILES['foto']['tmp_name'];
                    $ukuran_file = $_FILES['foto']['size'];

                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_file = finfo_file($finfo, $file_tmp);
                    finfo_close($finfo);

                    if (!isset($tipe_file[$mime_file])) {
                        $pesan = "Foto harus berformat JPG, PNG, atau WEBP.";
                    } elseif ($ukuran_file > 5 * 1024 * 1024) {
                        $pesan = "Ukuran foto maksimal 5 MB.";
                    } elseif (!is_dir($folder_foto)) {
                        $pesan = "Folder foto produk tidak ditemukan.";
                    } else {

                        $ekstensi = $tipe_file[$mime_file];
                        $nama_foto = uniqid('produk_') . '.' . $ekstensi;

                        if (!move_uploaded_file($file_tmp, $folder_foto . $nama_foto)) {
                            $pesan = "Foto gagal disimpan.";
                            $nama_foto = $produk['foto'];
                        }
                    }
                }
            }

            // Memperbarui data produk
            if ($pesan == "") {

                try {

                    $query = $conn->prepare("
                        UPDATE produk SET
                            id_kategori = ?,
                            nama_produk = ?,
                            deskripsi = ?,
                            harga = ?,
                            stok = ?,
                            foto = ?,
                            diskon = ?,
                            tanggal_mulai_diskon = ?,
                            tanggal_akhir_diskon = ?,
                            status_produk = ?
                        WHERE id_produk = ?
                    ");

                    $query->execute([
                        $id_kategori,
                        $nama_produk,
                        $deskripsi,
                        $harga,
                        $stok,
                        $nama_foto,
                        $diskon,
                        $tanggal_mulai_diskon,
                        $tanggal_akhir_diskon,
                        $status_produk,
                        $id_produk
                    ]);

                    // Menghapus foto lama jika foto diganti
                    if ($nama_foto != $produk['foto'] && !empty($produk['foto'])) {
                        if (file_exists($folder_foto . $produk['foto'])) {
                            unlink($folder_foto . $produk['foto']);
                        }
                    }

                    header("Location: produk.php");
                    exit;

                } catch (PDOException $e) {

                    if ($nama_foto != $produk['foto'] && file_exists($folder_foto . $nama_foto)) {
                        unlink($folder_foto . $nama_foto);
                    }

                    $pesan = "Produk gagal diperbarui. Silakan periksa kembali data produk.";
                }
            }
        }

        // Mempertahankan data form jika gagal
        $produk['id_kategori'] = $id_kategori;
        $produk['nama_produk'] = $nama_produk;
        $produk['deskripsi'] = $deskripsi;
        $produk['harga'] = $harga;
        $produk['stok'] = $stok;
        $produk['diskon'] = $diskon;
        $produk['tanggal_mulai_diskon'] = $_POST['tanggal_mulai_diskon'];
        $produk['tanggal_akhir_diskon'] = $_POST['tanggal_akhir_diskon'];
        $produk['status_produk'] = $status_produk;
    }
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk | Mellune</title>

    <link rel="stylesheet" href="../assets/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background-color: #f8f6fa;
        }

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

        .sidebar-brand {
            height: auto;
            padding: 15px 10px;
            white-space: normal;
        }

        .app-main {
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

        .preview-foto {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
            margin-top: 10px;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body class="layout-fixed bg-body-tertiary">

<div class="app-wrapper">

    <!-- Sidebar -->
    <aside class="app-sidebar shadow" data-bs-theme="light">

        <div class="sidebar-brand">
            <div class="text-center">
                <img src="../assets/image/logo.jpeg" alt="Logo Mellune" width="100" height="100" style="border-radius: 50%; object-fit: cover;">
                <div class="ms-2">
                    <h4 class="mb-0">Mellune</h4>
                    <small>Bouquet & Accessories</small>
                </div>
            </div>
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
                        <a href="produk.php" class="nav-link active">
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

    <!-- Main Content -->
    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">
                <h3 class="judul-halaman">Edit Produk</h3>
                <p class="text-secondary mb-0">Ubah informasi produk toko Mellune.</p>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                <?php if ($pesan != "") { ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($pesan); ?>
                    </div>
                <?php } ?>

                <div class="card">

                    <div class="card-header">
                        <h5 class="mb-0">Form Edit Produk</h5>
                    </div>

                    <div class="card-body">

                        <form method="POST" enctype="multipart/form-data">

                            <div class="row">

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Kode Produk</label>
                                    <input type="text" class="form-control"
                                        value="<?php echo htmlspecialchars($produk['kode_produk']); ?>" readonly>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Kategori Produk</label>
                                    <select name="id_kategori" class="form-select" required>
                                        <?php foreach ($data_kategori as $row) { ?>
                                            <option value="<?php echo $row['id_kategori']; ?>"
                                                <?php echo ($produk['id_kategori'] == $row['id_kategori']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($row['nama_kategori']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nama Produk</label>
                                    <input type="text" name="nama_produk" class="form-control"
                                        value="<?php echo htmlspecialchars($produk['nama_produk']); ?>" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Harga Produk (Rp)</label>
                                    <input type="number" name="harga" class="form-control"
                                        min="0" step="1"
                                        value="<?php echo htmlspecialchars($produk['harga']); ?>" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Stok Produk</label>
                                    <input type="number" name="stok" class="form-control"
                                        min="0"
                                        value="<?php echo htmlspecialchars($produk['stok']); ?>" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Diskon (%)</label>
                                    <input type="number" name="diskon" class="form-control"
                                        min="0" max="100"
                                        value="<?php echo htmlspecialchars($produk['diskon']); ?>">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Status Produk</label>
                                    <select name="status_produk" class="form-select" required>
                                        <option value="aktif" <?php echo ($produk['status_produk'] == 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                                        <option value="nonaktif" <?php echo ($produk['status_produk'] == 'nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tanggal Mulai Diskon</label>
                                    <input type="date" name="tanggal_mulai_diskon" class="form-control"
                                        value="<?php echo !empty($produk['tanggal_mulai_diskon']) ? date('Y-m-d', strtotime($produk['tanggal_mulai_diskon'])) : ''; ?>">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tanggal Akhir Diskon</label>
                                    <input type="date" name="tanggal_akhir_diskon" class="form-control"
                                        value="<?php echo !empty($produk['tanggal_akhir_diskon']) ? date('Y-m-d', strtotime($produk['tanggal_akhir_diskon'])) : ''; ?>">
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Deskripsi Produk</label>
                                    <textarea name="deskripsi" class="form-control" rows="3"><?php echo htmlspecialchars($produk['deskripsi'] ?? ''); ?></textarea>
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Foto Produk</label>

                                    <?php if (!empty($produk['foto'])) { ?>
                                        <div>
                                            <img src="../assets/image/produk/<?php echo htmlspecialchars($produk['foto']); ?>"
                                                class="preview-foto" alt="Foto produk">
                                        </div>
                                    <?php } else { ?>
                                        <p class="text-secondary">Belum ada foto produk.</p>
                                    <?php } ?>

                                    <input type="file" name="foto" class="form-control mt-2"
                                        accept=".jpg,.jpeg,.png,.webp">
                                    <small class="text-secondary">Kosongkan jika tidak ingin mengganti foto. Format JPG, PNG, atau WEBP. Maksimal 5 MB.</small>
                                </div>

                            </div>

                            <hr>

                            <div class="d-flex justify-content-end gap-2">
                                <a href="produk.php" class="btn btn-secondary">
                                    Kembali
                                </a>

                                <button type="submit" name="simpan" class="btn btn-mellune">
                                    <i class="bi bi-save"></i> Simpan Perubahan
                                </button>
                            </div>

                        </form>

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
