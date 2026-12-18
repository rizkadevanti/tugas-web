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
    $username = $data_user['username'] ?? '';
    $email = $data_user['email'];
    $no_hp = $data_user['no_hp'];
    $gender = $data_user['gender'] ?? '';
    $foto_profil = $data_user['foto_profil'] ?? '';

    $pesan_error = "";

    // Menyimpan perubahan profil
    if (isset($_POST['simpan'])) {

        $nama_pelanggan = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        $gender = trim($_POST['gender'] ?? '');

        $foto_baru = $foto_profil;
        $nama_file_lama = $foto_profil;
        $upload_berhasil = true;

        if ($nama_pelanggan === '' || $username === '' || $email === '' || $no_hp === '' || !in_array($gender, ['Laki-laki', 'Perempuan'], true)) {
            $pesan_error = "Semua data profil wajib diisi dengan benar.";
            $upload_berhasil = false;
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pesan_error = "Format email tidak valid.";
            $upload_berhasil = false;
        } else {
            $cek_duplikat = $conn->prepare("
                SELECT id_user FROM users
                WHERE (email = ? OR username = ?) AND id_user != ?
                LIMIT 1
            ");
            $cek_duplikat->execute([$email, $username, $id_user]);
            if ($cek_duplikat->fetch(PDO::FETCH_ASSOC)) {
                $pesan_error = "Email atau username sudah digunakan oleh akun lain.";
                $upload_berhasil = false;
            }
        }

        // Memeriksa foto profil yang diunggah
        if ($upload_berhasil && isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] != UPLOAD_ERR_NO_FILE) {

            if ($_FILES['foto_profil']['error'] != UPLOAD_ERR_OK) {
                $pesan_error = "Foto gagal diunggah.";
                $upload_berhasil = false;
            } elseif ($_FILES['foto_profil']['size'] > 2 * 1024 * 1024) {
                $pesan_error = "Ukuran foto maksimal 2 MB.";
                $upload_berhasil = false;
            } else {

                $info_foto = getimagesize($_FILES['foto_profil']['tmp_name']);

                $tipe_foto = $info_foto['mime'] ?? '';

                $daftar_tipe = [
                    'image/jpeg' => '.jpg',
                    'image/png' => '.png',
                    'image/webp' => '.webp'
                ];

                if (!$info_foto || !isset($daftar_tipe[$tipe_foto])) {
                    $pesan_error = "Format foto harus JPG, PNG, atau WEBP.";
                    $upload_berhasil = false;
                } else {

                    // Menentukan nama dan lokasi penyimpanan foto
                    $folder_foto = 'uploads/profil/';

                    if (!is_dir($folder_foto)) {
                        mkdir($folder_foto, 0777, true);
                    }

                    $nama_file = 'foto_' . $id_user . '_' . bin2hex(random_bytes(8)) . $daftar_tipe[$tipe_foto];

                    if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $folder_foto . $nama_file)) {
                        $foto_baru = $nama_file;
                    } else {
                        $pesan_error = "Foto gagal disimpan.";
                        $upload_berhasil = false;
                    }
                }
            }
        }

        // Memperbarui data profil pelanggan
        if ($upload_berhasil) {

            try {
                $query_update = $conn->prepare("
                    UPDATE users
                    SET nama_lengkap = ?,
                        username = ?,
                        email = ?,
                        no_hp = ?,
                        gender = ?,
                        foto_profil = ?
                    WHERE id_user = ?
                ");

                $berhasil = $query_update->execute([
                    $nama_pelanggan,
                    $username,
                    $email,
                    $no_hp,
                    $gender,
                    $foto_baru,
                    $id_user
                ]);

                if ($berhasil) {
                    $_SESSION['nama_lengkap'] = $nama_pelanggan;

                    // Menghapus foto profil lama
                    if ($foto_baru != $nama_file_lama && !empty($nama_file_lama)) {
                        $lokasi_foto_lama = 'uploads/profil/' . basename($nama_file_lama);

                        if (file_exists($lokasi_foto_lama)) {
                            unlink($lokasi_foto_lama);
                        }
                    }

                    header("Location: akun.php");
                    exit;
                } else {
                    $pesan_error = "Data profil gagal diperbarui.";
                }
            } catch (PDOException $e) {
                $pesan_error = "Data profil gagal diperbarui. Periksa email atau username.";
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil | Mellune</title>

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
                /* Mengatur posisi menu sidebar */
        .app-sidebar {
            display: flex;
            flex-direction: column;
        }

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
            min-height: 100%;
        }

        .menu-utama {
            flex: 1;
        }

        .menu-keluar {
            margin-top: auto;
            flex-shrink: 0;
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
                                <a href="profil.php" class="nav-link active">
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

                <h3 class="judul-halaman">Edit Profil</h3>

                <p class="text-secondary">
                    Ubah informasi akun pelanggan Mellune.
                </p>

            </div>

        </div>

        <div class="app-content">

            <div class="container-fluid">

                <!-- FORM EDIT PROFIL -->
                <div class="card">

                    <div class="card-header">
                        <h5 class="judul-halaman mb-0">
                            Informasi Profil
                        </h5>
                    </div>

                    <div class="card-body">

                        <form method="POST" enctype="multipart/form-data">
                            <?php if (!empty($pesan_error)) { ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($pesan_error); ?>
    </div>
<?php } ?>
<!-- FOTO PROFIL -->
<div class="mb-4 text-center">

    <label class="form-label d-block">Foto Profil</label>

    <div class="foto-profil mx-auto">
        <?php if (!empty($foto_profil) && file_exists('uploads/profil/' . $foto_profil)) { ?>
            <img src="uploads/profil/<?= htmlspecialchars($foto_profil); ?>"
                 alt="Foto Profil">
        <?php } else { ?>
            <i class="bi bi-person-fill"></i>
        <?php } ?>
    </div>

    <input type="file"
           name="foto_profil"
           class="form-control mt-3"
           accept="image/jpeg,image/png,image/webp">

    <small class="text-secondary">
        Format JPG, PNG, atau WEBP. Maksimal 2 MB.
    </small>

</div>
                            <!-- NAMA LENGKAP -->
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>

                                <input type="text"
                                       name="nama_lengkap"
                                       class="form-control"
                                       value="<?= htmlspecialchars($nama_pelanggan); ?>"
                                       required>
                            </div>

                            <!-- USERNAME -->
                            <div class="mb-3">
                                <label class="form-label">Username</label>

                                <input type="text"
                                       name="username"
                                       class="form-control"
                                       value="<?= htmlspecialchars($username); ?>"
                                       required>
                            </div>

                            <!-- EMAIL -->
                            <div class="mb-3">
                                <label class="form-label">Email</label>

                                <input type="email"
                                       name="email"
                                       class="form-control"
                                       value="<?= htmlspecialchars($email); ?>"
                                       required>
                            </div>

                            <!-- NOMOR HP -->
                            <div class="mb-3">
                                <label class="form-label">Nomor HP</label>

                                <input type="text"
                                       name="no_hp"
                                       class="form-control"
                                       value="<?= htmlspecialchars($no_hp); ?>"
                                       required>
                            </div>

                            <!-- JENIS KELAMIN -->
                            <div class="mb-3">
                                <label class="form-label">Jenis Kelamin</label>

                                <select name="gender" class="form-select" required>
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="Laki-laki" <?= $gender == 'Laki-laki' ? 'selected' : ''; ?>>
                                        Laki-laki
                                    </option>
                                    <option value="Perempuan" <?= $gender == 'Perempuan' ? 'selected' : ''; ?>>
                                        Perempuan
                                    </option>
                                </select>
                            </div>

                            <!-- TOMBOL -->
                            <div class="text-end mt-4">

                                <a href="akun.php" class="btn btn-secondary">
                                    Batal
                                </a>

                                <button type="submit" name="simpan" class="btn btn-mellune">
                                    <i class="bi bi-save"></i>
                                    Simpan Perubahan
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
