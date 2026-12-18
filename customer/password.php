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
    $pesan_sukses = '';

    // Mengubah password pelanggan
    if (isset($_POST['ubah_password'])) {

        $password_lama = $_POST['password_lama'] ?? '';
        $password_baru = $_POST['password_baru'] ?? '';
        $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

        // Memeriksa password lama
        if (md5($password_lama) != $data_user['password']) {

            $pesan_error = 'Password saat ini tidak sesuai.';

        } elseif ($password_baru === '') {

            $pesan_error = 'Password baru tidak boleh kosong.';

        } elseif ($password_baru != $konfirmasi_password) {

            $pesan_error = 'Konfirmasi password baru tidak sesuai.';

        } elseif ($password_lama == $password_baru) {

            $pesan_error = 'Password baru tidak boleh sama dengan password lama.';

        } else {

            // Mengenkripsi password baru
            $password_terenkripsi = md5($password_baru);

            // Memperbarui password pelanggan
            $query_ubah = $conn->prepare("
                UPDATE users
                SET password = ?
                WHERE id_user = ?
            ");

            $query_ubah->execute([
                $password_terenkripsi,
                $id_user
            ]);

            header("Location: password.php?status=berhasil");
            exit;
        }
    }

    // Menampilkan pesan berhasil
    if (isset($_GET['status']) && $_GET['status'] == 'berhasil') {
        $pesan_sukses = 'Password berhasil diperbarui.';
    }
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password | Mellune</title>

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

        .form-password {
            max-width: 650px;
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
                                <a href="alamat.php" class="nav-link">
                                    <i class="nav-icon bi bi-geo-alt"></i>
                                    <p>Alamat</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="password.php" class="nav-link active">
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

        <div class="app-content-header">

            <div class="container-fluid">

                <h3 class="judul-halaman mb-0">
                    Ubah Password
                </h3>

                <p class="text-secondary mt-2">
                    Perbarui password akun pelanggan Mellune untuk menjaga keamanan akun.
                </p>

            </div>

        </div>

        <div class="app-content">

            <div class="container-fluid">

                <div class="card form-password">

                    <div class="card-header">
                        <h5 class="judul-halaman mb-0">
                            <i class="bi bi-shield-lock me-2"></i>
                            Password
                        </h5>
                    </div>

                    <div class="card-body">

                        <?php if (!empty($pesan_error)) { ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-circle me-2"></i>
                                <?= htmlspecialchars($pesan_error); ?>
                            </div>
                        <?php } ?>

                        <?php if (!empty($pesan_sukses)) { ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle me-2"></i>
                                <?= htmlspecialchars($pesan_sukses); ?>
                            </div>
                        <?php } ?>

                        <form method="POST">

                            <div class="mb-3">
                                <label class="form-label">
                                    Password Saat Ini
                                </label>

                                <input type="password"
                                       name="password_lama"
                                       class="form-control"
                                       placeholder="Masukkan password saat ini"
                                       autocomplete="current-password"
                                       required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    Password Baru
                                </label>

                                <input type="password"
                                       name="password_baru"
                                       class="form-control"
                                       placeholder="Masukkan password baru"
                                       autocomplete="new-password"
                                       required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    Konfirmasi Password Baru
                                </label>

                                <input type="password"
                                       name="konfirmasi_password"
                                       class="form-control"
                                       placeholder="Masukkan ulang password baru"
                                       autocomplete="new-password"
                                       required>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-end gap-2">

                                <a href="akun.php" class="btn btn-secondary">
                                    Batal
                                </a>

                                <button type="submit"
                                        name="ubah_password"
                                        class="btn btn-mellune">
                                    <i class="bi bi-save me-1"></i>
                                    Update Password
                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </main>

</div>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- AdminLTE JS -->
<script src="../assets/js/adminlte.min.js"></script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>
