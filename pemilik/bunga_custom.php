<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('admin');

    $db = new Database();
    $conn = $db->getConnection();

    $pesan = '';
    $jenis_pesan = '';

    // Folder penyimpanan foto
    $folder_foto = '../assets/image/bunga_custom/';
    $folder_upload = __DIR__ . '/../assets/image/bunga_custom/';

    // Membuat folder jika belum tersedia
    if (!is_dir($folder_upload)) {
        mkdir($folder_upload, 0777, true);
    }

    // Menambahkan bunga
    if (isset($_POST['aksi']) && $_POST['aksi'] == 'tambah') {

        $nama_bunga = trim($_POST['nama_bunga']);
        $tipe_buket = $_POST['tipe_buket'];
        $harga = (float) $_POST['harga'];
        $foto = NULL;

        // Memeriksa foto
        if (!empty($_FILES['foto']['name'])) {

            $file = $_FILES['foto'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $pesan = 'Gagal mengunggah foto bunga.';
                $jenis_pesan = 'danger';
            } else {
                $ukuran_file = $file['size'];
                $info_foto = getimagesize($file['tmp_name']);

                if ($ukuran_file > 5 * 1024 * 1024) {
                    $pesan = 'Ukuran foto maksimal 5 MB.';
                    $jenis_pesan = 'danger';
                } elseif (!$info_foto || !in_array($info_foto['mime'], ['image/jpeg', 'image/png', 'image/webp'])) {
                    $pesan = 'Format foto harus JPG, PNG, atau WEBP.';
                    $jenis_pesan = 'danger';
                } else {

                    $ekstensi = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    $nama_file = uniqid('bunga_') . '.' . $ekstensi[$info_foto['mime']];

                    if (move_uploaded_file($file['tmp_name'], $folder_upload . $nama_file)) {
                        $foto = $nama_file;
                    } else {
                        $pesan = 'Foto bunga gagal disimpan.';
                        $jenis_pesan = 'danger';
                    }
                }
            }
        }

        if ($pesan == '') {

            if ($nama_bunga == '' || !in_array($tipe_buket, ['Bunga Asli', 'Bunga Kawat', 'Bunga Pita']) || $harga <= 0) {

                $pesan = 'Data bunga belum lengkap atau tidak valid.';
                $jenis_pesan = 'danger';

            } else {

                $query_tambah = $conn->prepare("
                    INSERT INTO bunga_custom
                    (nama_bunga, tipe_buket, harga, foto, status)
                    VALUES (?, ?, ?, ?, 'aktif')
                ");

                $query_tambah->execute([
                    $nama_bunga,
                    $tipe_buket,
                    $harga,
                    $foto
                ]);

                header("Location: bunga_custom.php?pesan=tambah");
                exit;
            }
        }
    }

    // Mengubah data bunga
    if (isset($_POST['aksi']) && $_POST['aksi'] == 'ubah') {

        $id_bunga = (int) $_POST['id_bunga'];
        $nama_bunga = trim($_POST['nama_bunga']);
        $tipe_buket = $_POST['tipe_buket'];
        $harga = (float) $_POST['harga'];

        // Mengambil foto lama
        $query_foto_lama = $conn->prepare("
            SELECT foto FROM bunga_custom
            WHERE id_bunga = ?
        ");
        $query_foto_lama->execute([$id_bunga]);
        $data_foto_lama = $query_foto_lama->fetch(PDO::FETCH_ASSOC);

        if (!$data_foto_lama) {
            $pesan = 'Data bunga tidak ditemukan.';
            $jenis_pesan = 'danger';
        } elseif ($nama_bunga == '' || !in_array($tipe_buket, ['Bunga Asli', 'Bunga Kawat', 'Bunga Pita']) || $harga <= 0) {
            $pesan = 'Data bunga belum lengkap atau tidak valid.';
            $jenis_pesan = 'danger';
        } else {

            $foto = $data_foto_lama['foto'];
            $foto_baru = false;

            // Memeriksa foto baru
            if (!empty($_FILES['foto']['name'])) {

                $file = $_FILES['foto'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $pesan = 'Gagal mengunggah foto bunga.';
                    $jenis_pesan = 'danger';
                } else {
                    $ukuran_file = $file['size'];
                    $info_foto = getimagesize($file['tmp_name']);

                    if ($ukuran_file > 5 * 1024 * 1024) {
                        $pesan = 'Ukuran foto maksimal 5 MB.';
                        $jenis_pesan = 'danger';
                    } elseif (!$info_foto || !in_array($info_foto['mime'], ['image/jpeg', 'image/png', 'image/webp'])) {
                        $pesan = 'Format foto harus JPG, PNG, atau WEBP.';
                        $jenis_pesan = 'danger';
                    } else {

                        $ekstensi = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        $nama_file = uniqid('bunga_') . '.' . $ekstensi[$info_foto['mime']];

                        if (move_uploaded_file($file['tmp_name'], $folder_upload . $nama_file)) {
                            $foto = $nama_file;
                            $foto_baru = true;
                        } else {
                            $pesan = 'Foto bunga gagal disimpan.';
                            $jenis_pesan = 'danger';
                        }
                    }
                }
            }

            if ($pesan == '') {

                $query_ubah = $conn->prepare("
                    UPDATE bunga_custom
                    SET nama_bunga = ?,
                        tipe_buket = ?,
                        harga = ?,
                        foto = ?
                    WHERE id_bunga = ?
                ");

                $query_ubah->execute([
                    $nama_bunga,
                    $tipe_buket,
                    $harga,
                    $foto,
                    $id_bunga
                ]);

                // Menghapus foto lama jika diganti
                if ($foto_baru && !empty($data_foto_lama['foto'])) {
                    $foto_lama = $folder_upload . $data_foto_lama['foto'];

                    if (file_exists($foto_lama)) {
                        unlink($foto_lama);
                    }
                }

                header("Location: bunga_custom.php?pesan=ubah");
                exit;
            }
        }
    }

    // Mengubah status bunga
    if (isset($_POST['ubah_status'])) {

        $id_bunga = (int) $_POST['id_bunga'];
        $status = $_POST['status'];

        if (in_array($status, ['aktif', 'nonaktif'])) {

            $query_status = $conn->prepare("
                UPDATE bunga_custom
                SET status = ?
                WHERE id_bunga = ?
            ");

            $query_status->execute([$status, $id_bunga]);
        }

        header("Location: bunga_custom.php?pesan=status");
        exit;
    }

    // Menghapus bunga
    if (isset($_POST['hapus_bunga'])) {

        $id_bunga = (int) $_POST['id_bunga'];

        // Mengambil foto bunga
        $query_foto = $conn->prepare("
            SELECT foto FROM bunga_custom
            WHERE id_bunga = ?
        ");
        $query_foto->execute([$id_bunga]);
        $data_foto = $query_foto->fetch(PDO::FETCH_ASSOC);

        if ($data_foto) {

            $query_hapus = $conn->prepare("
                DELETE FROM bunga_custom
                WHERE id_bunga = ?
            ");

            $query_hapus->execute([$id_bunga]);

            // Menghapus file foto
            if (!empty($data_foto['foto'])) {

                $file_foto = $folder_upload . $data_foto['foto'];

                if (file_exists($file_foto)) {
                    unlink($file_foto);
                }
            }
        }

        header("Location: bunga_custom.php?pesan=hapus");
        exit;
    }

    // Menampilkan pesan
    if (isset($_GET['pesan'])) {

        if ($_GET['pesan'] == 'tambah') {
            $pesan = 'Bunga berhasil ditambahkan.';
            $jenis_pesan = 'success';
        } elseif ($_GET['pesan'] == 'ubah') {
            $pesan = 'Data bunga berhasil diubah.';
            $jenis_pesan = 'success';
        } elseif ($_GET['pesan'] == 'hapus') {
            $pesan = 'Bunga berhasil dihapus.';
            $jenis_pesan = 'success';
        } elseif ($_GET['pesan'] == 'status') {
            $pesan = 'Status bunga berhasil diubah.';
            $jenis_pesan = 'success';
        }
    }

    // Mengambil data bunga
    $query_bunga = $conn->query("
        SELECT * FROM bunga_custom
        ORDER BY tipe_buket ASC, nama_bunga ASC
    ");
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Bunga Custom | Mellune</title>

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
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.card-header .btn-mellune {
    margin-left: auto !important;
}

        .btn-mellune {
            background-color: #b69acb;
            color: #ffffff;
        }

        .btn-mellune:hover {
            background-color: #9270b0;
            color: #ffffff;
        }

        .foto-bunga {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 8px;
        }

        .foto-kosong {
            width: 65px;
            height: 65px;
            border-radius: 8px;
            background-color: #eee3f5;
            color: #9270b0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
        }

        .form-label {
            font-weight: 500;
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
                        <a href="bunga_custom.php" class="nav-link active">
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
                <h3 class="judul-halaman">Kelola Bunga Custom</h3>
                <p>Kelola jenis bunga dan harga untuk pesanan buket custom Mellune.</p>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                <?php if ($pesan != '') { ?>
                    <div class="alert alert-<?php echo $jenis_pesan; ?> alert-dismissible fade show">
                        <?php echo htmlspecialchars($pesan); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php } ?>

                <div class="card">

<div class="card-header">

    <h3 class="card-title mb-0">
        Daftar Bunga Custom
    </h3>

    <button type="button"
        class="btn btn-mellune"
        onclick="tambahBunga()"
        data-bs-toggle="modal"
        data-bs-target="#modalBunga">

        <i class="bi bi-plus-circle"></i>
        Tambah Bunga

    </button>

</div>

    <div class="card-body">

        <!-- Tabel Daftar Bunga Custom -->
        <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">

                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="12%">Foto</th>
                                    <th>Nama Bunga</th>
                                    <th>Tipe Buket</th>
                                    <th>Harga per Tangkai</th>
                                    <th>Status</th>
                                    <th width="20%">Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php
                                    $no = 1;

                                    if ($query_bunga->rowCount() > 0) {
                                        while ($row = $query_bunga->fetch(PDO::FETCH_ASSOC)) {
                                ?>

                                    <tr>

                                        <td><?php echo $no++; ?></td>

                                        <td>
                                            <?php if (!empty($row['foto']) && file_exists($folder_upload . $row['foto'])) { ?>
                                                <img src="<?php echo $folder_foto . htmlspecialchars($row['foto']); ?>" class="foto-bunga" alt="Foto bunga">
                                            <?php } else { ?>
                                                <div class="foto-kosong">
                                                    <i class="bi bi-flower1"></i>
                                                </div>
                                            <?php } ?>
                                        </td>

                                        <td><?php echo htmlspecialchars($row['nama_bunga']); ?></td>

                                        <td><?php echo htmlspecialchars($row['tipe_buket']); ?></td>

                                        <td>Rp<?php echo number_format($row['harga'], 0, ',', '.'); ?></td>

                                        <td>
                                            <?php if ($row['status'] == 'aktif') { ?>
                                                <span class="badge text-bg-success">Aktif</span>
                                            <?php } else { ?>
                                                <span class="badge text-bg-secondary">Nonaktif</span>
                                            <?php } ?>
                                        </td>

                                        <td>

                                            <button type="button" class="btn btn-sm btn-warning"
                                                onclick="ubahBunga(
                                                    '<?php echo $row['id_bunga']; ?>',
                                                    '<?php echo htmlspecialchars($row['nama_bunga'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($row['tipe_buket'], ENT_QUOTES); ?>',
                                                    '<?php echo $row['harga']; ?>'
                                                )"
                                                data-bs-toggle="modal" data-bs-target="#modalBunga">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="id_bunga" value="<?php echo $row['id_bunga']; ?>">

                                                <?php if ($row['status'] == 'aktif') { ?>
                                                    <input type="hidden" name="status" value="nonaktif">
                                                    <button type="submit" name="ubah_status" class="btn btn-sm btn-secondary" title="Nonaktifkan">
                                                        <i class="bi bi-toggle-on"></i>
                                                    </button>
                                                <?php } else { ?>
                                                    <input type="hidden" name="status" value="aktif">
                                                    <button type="submit" name="ubah_status" class="btn btn-sm btn-success" title="Aktifkan">
                                                        <i class="bi bi-toggle-off"></i>
                                                    </button>
                                                <?php } ?>
                                            </form>

                                            <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus bunga ini?')">
                                                <input type="hidden" name="id_bunga" value="<?php echo $row['id_bunga']; ?>">
                                                <button type="submit" name="hapus_bunga" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>

                                        </td>

                                    </tr>

                                <?php
                                        }
                                    } else {
                                ?>

                                    <tr>
                                        <td colspan="7" class="text-center">Belum ada data bunga custom.</td>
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

<!-- MODAL TAMBAH DAN EDIT BUNGA -->
<div class="modal fade" id="modalBunga" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form method="POST" enctype="multipart/form-data" id="formBunga">

    <input type="hidden" name="aksi" id="aksi" value="tambah">

    <div class="modal-header">
                    <h5 class="modal-title" id="judulModal">Tambah Bunga Custom</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="id_bunga" id="id_bunga">

                    <div class="mb-3">
                        <label class="form-label">Nama Bunga</label>
                        <input type="text" name="nama_bunga" id="nama_bunga" class="form-control" placeholder="Masukkan nama bunga" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tipe Buket</label>
                        <select name="tipe_buket" id="tipe_buket" class="form-select" required>
                            <option value="">-- Pilih Tipe Buket --</option>
                            <option value="Bunga Asli">Bunga Asli</option>
                            <option value="Bunga Kawat">Bunga Kawat</option>
                            <option value="Bunga Pita">Bunga Pita</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Harga per Tangkai</label>
                        <input type="number" name="harga" id="harga" class="form-control" min="1" placeholder="Masukkan harga bunga" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Foto Bunga</label>
                        <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <small class="text-muted">Format JPG, PNG, WEBP. Maksimal 5 MB.</small>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="tombolSimpan" class="btn btn-mellune">Simpan</button>
                </div>

            </form>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/adminlte.min.js"></script>

<script>

    // Mengatur modal tambah bunga
function tambahBunga() {

    document.getElementById('formBunga').reset();

    document.getElementById('judulModal').innerText = 'Tambah Bunga Custom';
    document.getElementById('aksi').value = 'tambah';
    document.getElementById('tombolSimpan').innerText = 'Simpan';
    document.getElementById('id_bunga').value = '';
}

// Mengatur modal edit bunga
function ubahBunga(id, nama, tipe, harga) {

    document.getElementById('formBunga').reset();

    document.getElementById('judulModal').innerText = 'Edit Bunga Custom';
    document.getElementById('aksi').value = 'ubah';
    document.getElementById('tombolSimpan').innerText = 'Simpan Perubahan';

    document.getElementById('id_bunga').value = id;
    document.getElementById('nama_bunga').value = nama;
    document.getElementById('tipe_buket').value = tipe;
    document.getElementById('harga').value = harga;
}
</script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>
