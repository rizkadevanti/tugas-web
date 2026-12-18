<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('admin');

    $db = new Database();
    $conn = $db->getConnection();

    $pesan = "";

    // Mengambil data kategori
    $query_kategori = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
    $data_kategori = $query_kategori->fetchAll(PDO::FETCH_ASSOC);

    // Proses tambah produk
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

        // Mengambil nama kategori
        $query_kategori = $conn->prepare("SELECT nama_kategori FROM kategori WHERE id_kategori = ?");
        $query_kategori->execute([$id_kategori]);
        $kategori = $query_kategori->fetch(PDO::FETCH_ASSOC);

        // Menentukan kode awalan berdasarkan kategori
        $daftar_kode = [
            'buket bunga pita' => 'BP',
            'buket bunga kawat' => 'BK',
            'fresh flower' => 'FF',
            'aksesori lucu' => 'AL',
            'kartu ucapan' => 'KU',
            'buket custom' => 'BC',
            'jepit rambut' => 'JR',
            'bando lucu' => 'BL',
            'gantungan kunci' => 'GK',
            'stiker lucu' => 'SL',
            'boneka mini' => 'BM'
        ];

        $nama_kategori = strtolower(trim($kategori['nama_kategori'] ?? ''));

        if (!$kategori) {
            $pesan = "Kategori produk tidak valid.";
        } else {

            if (isset($daftar_kode[$nama_kategori])) {
                $prefix = $daftar_kode[$nama_kategori];
            } else {
                $kata = preg_split('/\s+/', preg_replace('/[^a-z\s]/', '', $nama_kategori));
                $prefix = strtoupper(substr($kata[0] ?? 'P', 0, 1) . substr($kata[1] ?? ($kata[0] ?? 'R'), 0, 1));
                if (strlen($prefix) < 2) {
                    $prefix = str_pad($prefix, 2, 'X');
                }
            }

            // Membuat kode produk otomatis
            $query_kode = $conn->prepare("
                SELECT kode_produk FROM produk
                WHERE kode_produk LIKE ?
                ORDER BY CAST(SUBSTRING(kode_produk, 3) AS UNSIGNED) DESC, id_produk DESC
                LIMIT 1
            ");
            $query_kode->execute([$prefix . '%']);
            $kode_terakhir = $query_kode->fetch(PDO::FETCH_ASSOC);

            $nomor = 1;

            if ($kode_terakhir) {
                $nomor = (int) substr($kode_terakhir['kode_produk'], 2) + 1;
            }

            $kode_produk = $prefix . str_pad($nomor, 3, '0', STR_PAD_LEFT);

            // Validasi diskon
            if ($diskon < 0 || $diskon > 100) {
                $pesan = "Diskon harus antara 0 sampai 100 persen.";
            } elseif ($diskon > 0 && (empty($_POST['tanggal_mulai_diskon']) || empty($_POST['tanggal_akhir_diskon']))) {
                $pesan = "Tanggal mulai dan akhir diskon harus diisi.";
            } elseif ($diskon > 0 && $_POST['tanggal_akhir_diskon'] < $_POST['tanggal_mulai_diskon']) {
                $pesan = "Tanggal akhir diskon tidak boleh lebih awal dari tanggal mulai.";
            } else {

                $nama_foto = null;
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
                            }
                        }
                    }
                }

                // Menyimpan data produk
                if ($pesan == "") {

                    try {

                        $query = $conn->prepare("
                            INSERT INTO produk
                            (kode_produk, id_kategori, nama_produk, deskripsi, harga, stok, foto, diskon, tanggal_mulai_diskon, tanggal_akhir_diskon, status_produk)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");

                        $query->execute([
                            $kode_produk,
                            $id_kategori,
                            $nama_produk,
                            $deskripsi,
                            $harga,
                            $stok,
                            $nama_foto,
                            $diskon,
                            $tanggal_mulai_diskon,
                            $tanggal_akhir_diskon,
                            $status_produk
                        ]);

                        header("Location: produk.php");
                        exit;

                    } catch (PDOException $e) {

                        if ($nama_foto != null && file_exists($folder_foto . $nama_foto)) {
                            unlink($folder_foto . $nama_foto);
                        }

                        $pesan = "Produk gagal ditambahkan. Silakan periksa kembali data produk.";
                    }
                }
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk | Mellune</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/css/adminlte.min.css">

    <style>
        
body {
    background-color: #f8f6fa;
}

/* HEADER */
.app-header {
    background-color: #ffffff;
}

/* SIDEBAR */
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

/* LOGO SIDEBAR */
.sidebar-brand {
    height: auto;
    padding: 15px 10px;
    white-space: normal;
}

/* WARNA MENU SIDEBAR */
.app-sidebar .nav-link,
.app-sidebar .nav-link p,
.app-sidebar .nav-link i {
    color: #555555;
}

.app-sidebar .nav-link:hover {
    color: #9270b0;
    background-color: rgba(182, 154, 203, 0.2);
}

.app-sidebar .nav-link:hover p,
.app-sidebar .nav-link:hover i {
    color: #9270b0;
}

.app-sidebar .nav-link.active {
    color: #9270b0;
    background-color: rgba(182, 154, 203, 0.2);
}

.app-sidebar .nav-link.active p,
.app-sidebar .nav-link.active i {
    color: #9270b0;
}

/* KONTEN UTAMA */
.app-main {
    margin-left: 250px !important;
    width: calc(100% - 250px);
}

/* JUDUL HALAMAN */
.judul-halaman {
    color: #9270b0;
}

/* CARD */
.card {
    border: none;
    border-radius: 10px;
}

.card-header {
    background-color: #ffffff;
}

/* TOMBOL */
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
    display: none;
}

    </style>
    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body class="layout-fixed sidebar-expand-lg">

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
                <h3 class="judul-halaman">Tambah Produk</h3>
                <p class="text-secondary mb-0">Tambahkan produk baru ke toko Mellune.</p>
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
                        <h5 class="mb-0">Form Tambah Produk</h5>
                    </div>

                    <div class="card-body">

                        <form method="POST" enctype="multipart/form-data">

                            <div class="row">

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Kategori Produk</label>
                                    <select name="id_kategori" class="form-select" required>
                                        <option value="">Pilih Kategori</option>

                                        <?php foreach ($data_kategori as $row) { ?>
                                            <option value="<?php echo $row['id_kategori']; ?>"
                                                <?php echo (isset($_POST['id_kategori']) && $_POST['id_kategori'] == $row['id_kategori']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($row['nama_kategori']); ?>
                                            </option>
                                        <?php } ?>

                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nama Produk</label>
                                    <input type="text" name="nama_produk" class="form-control"
                                        value="<?php echo htmlspecialchars($_POST['nama_produk'] ?? ''); ?>"
                                        placeholder="Masukkan nama produk" required>
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Deskripsi Produk</label>
                                    <textarea name="deskripsi" class="form-control" rows="3"
                                        placeholder="Masukkan deskripsi produk"><?php echo htmlspecialchars($_POST['deskripsi'] ?? ''); ?></textarea>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Harga Produk (Rp)</label>
                                    <input type="number" name="harga" class="form-control"
                                        min="0" step="1" value="<?php echo htmlspecialchars($_POST['harga'] ?? ''); ?>"
                                        placeholder="Masukkan harga" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Stok Produk</label>
                                    <input type="number" name="stok" class="form-control"
                                        min="0" value="<?php echo htmlspecialchars($_POST['stok'] ?? '0'); ?>"
                                        placeholder="Masukkan stok" required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Diskon (%)</label>
                                    <input type="number" name="diskon" class="form-control"
                                        min="0" max="100" value="<?php echo htmlspecialchars($_POST['diskon'] ?? '0'); ?>"
                                        placeholder="Masukkan diskon">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Status Produk</label>
                                    <select name="status_produk" class="form-select" required>
                                        <option value="aktif">Aktif</option>
                                        <option value="nonaktif">Nonaktif</option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tanggal Mulai Diskon</label>
                                    <input type="date" name="tanggal_mulai_diskon" class="form-control"
                                        value="<?php echo htmlspecialchars($_POST['tanggal_mulai_diskon'] ?? ''); ?>">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tanggal Akhir Diskon</label>
                                    <input type="date" name="tanggal_akhir_diskon" class="form-control"
                                        value="<?php echo htmlspecialchars($_POST['tanggal_akhir_diskon'] ?? ''); ?>">
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Foto Produk</label>
                                    <input type="file" name="foto" class="form-control"
                                        accept=".jpg,.jpeg,.png,.webp" onchange="previewFoto(event)">
                                    <small class="text-secondary">Format JPG, PNG, atau WEBP. Maksimal 5 MB.</small>

                                    <img id="gambar-preview" class="preview-foto" alt="Preview foto produk">
                                </div>

                            </div>

                            <hr>

                            <div class="d-flex justify-content-end gap-2">
                                <a href="produk.php" class="btn btn-secondary">
                                    Kembali
                                </a>

                                <button type="submit" name="simpan" class="btn btn-mellune">
                                    <i class="bi bi-save"></i> Simpan Produk
                                </button>
                            </div>

                        </form>

                    </div>
                </div>

            </div>
        </div>

    </main>

</div>

<script>
    function previewFoto(event) {
        const gambar = document.getElementById('gambar-preview');
        const file = event.target.files[0];

        if (file) {
            gambar.src = URL.createObjectURL(file);
            gambar.style.display = 'block';
        } else {
            gambar.style.display = 'none';
        }
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/js/adminlte.min.js"></script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>