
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

    // Mengambil data profil pelanggan
    $nama_pelanggan = $data_user['nama_lengkap'];
    $foto_profil = $data_user['foto_profil'] ?? '';

    $pesan_error = '';

    // Menyimpan alamat pelanggan
    if (isset($_POST['simpan'])) {

        $nama_penerima = trim($_POST['nama_penerima'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        $provinsi = trim($_POST['provinsi'] ?? '');
        $kota = trim($_POST['kota'] ?? '');
        $kecamatan = trim($_POST['kecamatan'] ?? '');
        $kode_pos = trim($_POST['kode_pos'] ?? '');
        $detail_alamat = trim($_POST['detail_alamat'] ?? '');

        if ($nama_penerima === '' || $no_hp === '' || $provinsi === '' || $kota === '' || $kecamatan === '' || $kode_pos === '' || $detail_alamat === '') {
            $pesan_error = 'Semua kolom alamat wajib diisi.';
        } else {

        // Memeriksa apakah pelanggan sudah memiliki alamat
        $query_jumlah = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM alamat
            WHERE id_user = ?
        ");

        $query_jumlah->execute([$id_user]);
        $jumlah_alamat = $query_jumlah->fetch(PDO::FETCH_ASSOC);

        $alamat_utama = isset($_POST['alamat_utama']) ? 1 : 0;

        // Alamat pertama otomatis menjadi alamat utama
        if ($jumlah_alamat['total'] == 0) {
            $alamat_utama = 1;
        }

        try {

            $conn->beginTransaction();

            // Mengubah alamat utama sebelumnya
            if ($alamat_utama == 1) {
                $query_ubah = $conn->prepare("
                    UPDATE alamat
                    SET alamat_utama = 0
                    WHERE id_user = ?
                ");

                $query_ubah->execute([$id_user]);
            }

            // Menambahkan alamat baru
            $query_simpan = $conn->prepare("
                INSERT INTO alamat
                (id_user, nama_penerima, no_hp, provinsi, kota, kecamatan, kode_pos, detail_alamat, alamat_utama)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $query_simpan->execute([
                $id_user,
                $nama_penerima,
                $no_hp,
                $provinsi,
                $kota,
                $kecamatan,
                $kode_pos,
                $detail_alamat,
                $alamat_utama
            ]);

            $conn->commit();

            header("Location: alamat.php");
            exit;
        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $pesan_error = "Alamat gagal disimpan.";
        }
        }
    }
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Alamat | Mellune</title>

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
        }

        .sidebar-brand {
            height: auto;
            padding: 20px 10px;
            white-space: normal;
            display: flex;
            flex-direction: column;
            align-items: center;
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

        .form-control {
            border-radius: 7px;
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

            <div class="foto-profil">
                <?php if (!empty($foto_profil) && file_exists('uploads/profil/' . $foto_profil)) { ?>
                    <img src="uploads/profil/<?= htmlspecialchars($foto_profil); ?>"
                         alt="Foto Profil">
                <?php } else { ?>
                    <i class="bi bi-person-fill"></i>
                <?php } ?>
            </div>

            <div class="nama-pelanggan">
                <?= htmlspecialchars($nama_pelanggan); ?>
            </div>

            <small class="text-secondary">
                Pelanggan Mellune
            </small>

        </div>

        <div class="sidebar-wrapper">

            <nav class="mt-2">

                <ul class="nav sidebar-menu flex-column menu-utama"
                    data-lte-toggle="treeview"
                    role="menu"
                    data-accordion="false">

                    <!-- MENU AKUN -->
                    <li class="nav-item menu-open">
                        <a href="#" class="nav-link active">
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
                                <a href="alamat.php" class="nav-link active">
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
                        <a href="pesanan.php" class="nav-link">
                            <i class="nav-icon bi bi-bag"></i>
                            <p>Pesanan</p>
                        </a>
                    </li>

                    <!-- MENU KERANJANG -->
                    <li class="nav-item">
                        <a href="kranjang.php" class="nav-link">
                            <i class="nav-icon bi bi-cart"></i>
                            <p>Keranjang</p>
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

            </nav>

        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="app-main">

        <!-- JUDUL HALAMAN -->
        <div class="app-content-header">

            <div class="container-fluid">

                <h3 class="judul-halaman mb-0">
                    Tambah Alamat
                </h3>

                <p class="text-secondary mt-2">
                    Tambahkan alamat pengiriman baru untuk akun Mellune.
                </p>

            </div>

        </div>

        <!-- FORM TAMBAH ALAMAT -->
        <div class="app-content">

            <div class="container-fluid">

                <div class="card">

                    <div class="card-header">
                        <h5 class="judul-halaman mb-0">
                            Form Tambah Alamat
                        </h5>
                    </div>

                    <div class="card-body">

                        <?php if (!empty($pesan_error)) { ?>

                            <div class="alert alert-danger">
                                <?= htmlspecialchars($pesan_error); ?>
                            </div>

                        <?php } ?>

                        <form method="POST">

                            <div class="form-group mb-3">
                                <label>Nama Penerima</label>
                                <input type="text"
                                       name="nama_penerima"
                                       class="form-control"
                                       placeholder="Masukkan nama penerima"
                                       required>
                            </div>

                            <div class="form-group mb-3">
                                <label>Nomor HP</label>
                                <input type="text"
                                       name="no_hp"
                                       class="form-control"
                                       placeholder="Masukkan nomor HP"
                                       required>
                            </div>

                            <div class="form-group mb-3">
                                <label>Provinsi</label>
                                <input type="text"
                                       name="provinsi"
                                       class="form-control"
                                       placeholder="Masukkan provinsi"
                                       required>
                            </div>

                            <div class="form-group mb-3">
                                <label>Kota / Kabupaten</label>
                                <input type="text"
                                       name="kota"
                                       class="form-control"
                                       placeholder="Masukkan kota atau kabupaten"
                                       required>
                            </div>

                            <div class="form-group mb-3">
                                <label>Kecamatan</label>
                                <input type="text"
                                       name="kecamatan"
                                       class="form-control"
                                       placeholder="Masukkan kecamatan"
                                       required>
                            </div>

                            <div class="form-group mb-3">
                                <label>Kode Pos</label>
                                <input type="text"
                                       name="kode_pos"
                                       class="form-control"
                                       placeholder="Masukkan kode pos"
                                       required>
                            </div>

                            <div class="form-group mb-3">
                                <label>Detail Alamat</label>
                                <textarea name="detail_alamat"
                                          class="form-control"
                                          rows="3"
                                          placeholder="Nama jalan, nomor rumah, RT/RW, patokan..."
                                          required></textarea>
                            </div>

                            <div class="form-check mb-4">
                                <input type="checkbox"
                                       name="alamat_utama"
                                       class="form-check-input"
                                       id="alamat_utama">

                                <label class="form-check-label" for="alamat_utama">
                                    Jadikan sebagai alamat utama
                                </label>
                            </div>

                            <div class="d-flex justify-content-end gap-2">

                                <a href="alamat.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i>
                                    Kembali
                                </a>

                                <button type="submit"
                                        name="simpan"
                                        class="btn btn-mellune">
                                    <i class="bi bi-save"></i>
                                    Simpan Alamat
                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </main>

</div>

<!-- AdminLTE JS -->
<script src="../assets/js/adminlte.min.js"></script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>
