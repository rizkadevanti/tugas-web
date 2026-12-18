<?php
include '../config.php';

mellune_require_role('pelanggan');

$db = new Database();
$conn = $db->getConnection();

$id_user = $_SESSION['id_user'];
$pesan_error = '';

// Menghapus produk dari favorit
if (isset($_POST['hapus_favorit'])) {

    $id_favorit = (int) ($_POST['id_favorit'] ?? 0);

    $query_hapus = $conn->prepare("
        DELETE FROM favorit
        WHERE id_favorit = :id_favorit
        AND id_user = :id_user
    ");

    $query_hapus->execute([
        ':id_favorit' => $id_favorit,
        ':id_user' => $id_user
    ]);

    header("Location: favorit.php");
    exit;
}

// Menambahkan produk favorit ke keranjang
if (isset($_POST['tambah_keranjang'])) {

    $id_produk = (int) ($_POST['id_produk'] ?? 0);

    // Memeriksa produk dan stok
    $query_produk = $conn->prepare("
        SELECT id_produk, stok, status_produk
        FROM produk
        WHERE id_produk = :id_produk
    ");

    $query_produk->execute([
        ':id_produk' => $id_produk
    ]);

    $data_produk = $query_produk->fetch(PDO::FETCH_ASSOC);

    if (
        $data_produk &&
        $data_produk['status_produk'] == 'aktif' &&
        $data_produk['stok'] > 0
    ) {

        // Memeriksa apakah produk sudah ada di keranjang
        $query_cek = $conn->prepare("
            SELECT id_keranjang, jumlah
            FROM keranjang
            WHERE id_user = :id_user
            AND id_produk = :id_produk
        ");

        $query_cek->execute([
            ':id_user' => $id_user,
            ':id_produk' => $id_produk
        ]);

        $data_cek = $query_cek->fetch(PDO::FETCH_ASSOC);

        if ($data_cek) {

            $jumlah_baru = min(
                $data_cek['jumlah'] + 1,
                $data_produk['stok']
            );

            $query_update = $conn->prepare("
                UPDATE keranjang
                SET jumlah = :jumlah
                WHERE id_keranjang = :id_keranjang
                AND id_user = :id_user
            ");

            $query_update->execute([
                ':jumlah' => $jumlah_baru,
                ':id_keranjang' => $data_cek['id_keranjang'],
                ':id_user' => $id_user
            ]);

        } else {

            $query_tambah = $conn->prepare("
                INSERT INTO keranjang
                (id_user, id_produk, jumlah)
                VALUES
                (:id_user, :id_produk, 1)
            ");

            $query_tambah->execute([
                ':id_user' => $id_user,
                ':id_produk' => $id_produk
            ]);
        }

        header("Location: kranjang.php");
        exit;
    } else {
        $pesan_error = "Produk tidak aktif atau stok sedang habis.";
    }
}

// Mengambil produk favorit pelanggan
$query_favorit = $conn->prepare("
    SELECT
        favorit.id_favorit,
        favorit.tanggal_ditambahkan,
        produk.id_produk,
        produk.nama_produk,
        produk.foto,
        produk.harga,
        produk.diskon,
        produk.stok,
        produk.status_produk,
        produk.tanggal_mulai_diskon,
        produk.tanggal_akhir_diskon
    FROM favorit
    INNER JOIN produk
    ON favorit.id_produk = produk.id_produk
    WHERE favorit.id_user = :id_user
    ORDER BY favorit.tanggal_ditambahkan DESC
");

$query_favorit->execute([
    ':id_user' => $id_user
]);

$data_favorit = $query_favorit->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Favorit Saya | Mellune</title>

    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="../assets/css/adminlte.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        body {
            background-color: #faf8fc;
            color: #555555;
        }

        .top-header {
            background-color: #b69acb;
            color: white;
            padding: 8px 20px;
            font-size: 14px;
        }

        .main-header {
            background-color: white;
            padding: 15px 20px;
            box-shadow: 0 2px 8px rgba(146, 112, 176, 0.08);
        }

        .logo-toko {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 50%;
        }

        .judul-halaman {
            color: #9270b0;
            font-weight: 600;
        }

        .btn-kembali {
            color: #9270b0;
            text-decoration: none;
            border: 1px solid #d9c8e5;
            padding: 9px 16px;
            border-radius: 8px;
            background-color: white;
        }

        .btn-kembali:hover {
            background-color: #f5eef9;
            color: #765593;
        }

        .produk-card {
            background-color: white;
            border-radius: 12px;
            overflow: hidden;
            height: 100%;
            border: 1px solid #eee6f3;
            box-shadow: 0 2px 8px rgba(146, 112, 176, 0.07);
            transition: 0.2s;
        }

        .produk-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(146, 112, 176, 0.13);
        }

        .produk-card img {
            width: 100%;
            height: 220px;
            object-fit: cover;
        }

        .foto-kosong {
            width: 100%;
            height: 220px;
            background-color: #f5eef9;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9270b0;
        }

        .nama-produk {
            color: #6f5688;
            font-weight: 600;
        }

        .harga-produk {
            color: #9270b0;
            font-weight: 600;
        }

        .btn-detail {
            background-color: #eee5f5;
            color: #805f9e;
            border: none;
            border-radius: 7px;
            padding: 8px 12px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-detail:hover {
            background-color: #dfd0eb;
            color: #6f5688;
        }

        .btn-keranjang {
            background-color: #b69acb;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 8px 12px;
        }

        .btn-keranjang:hover {
            background-color: #9674b4;
            color: white;
        }

        .btn-hapus {
            background-color: #fff0f2;
            color: #d36c83;
            border: none;
            border-radius: 7px;
            padding: 8px 12px;
        }

        .btn-hapus:hover {
            background-color: #fbdde4;
            color: #c44f6d;
        }

        .favorit-kosong {
            background-color: white;
            border: 1px solid #eee6f3;
            border-radius: 12px;
            padding: 60px 20px;
            text-align: center;
        }

        .favorit-kosong i {
            font-size: 65px;
            color: #c9b3da;
        }

        .btn-belanja {
            display: inline-block;
            background-color: #b69acb;
            color: white;
            text-decoration: none;
            padding: 10px 22px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .btn-belanja:hover {
            background-color: #9674b4;
            color: white;
        }

        .stok-habis {
            color: #d36c83;
            font-size: 13px;
        }

        @media (max-width: 767px) {

            .produk-card img,
            .foto-kosong {
                height: 180px;
            }

        }

    </style>

    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body>

    <div class="app-wrapper">

        <!-- HEADER -->
        <header class="app-header sticky-top">

            <!-- HEADER ATAS -->
            <div class="top-header">

                <div class="container-fluid d-flex justify-content-between">

                    <div>
                        Alamat Toko &nbsp; | &nbsp; Nomor Telepon
                    </div>

                    <div>
                        Bahasa: Indonesia
                    </div>

                </div>

            </div>

            <!-- HEADER UTAMA -->
            <div class="main-header">

                <div class="container-fluid d-flex align-items-center justify-content-between">

                    <div class="d-flex align-items-center">

                        <img src="../assets/image/logo.jpeg"
                            alt="Logo Mellune"
                            class="logo-toko">

                        <div class="ms-2">
                            <h4 class="mb-0">Mellune</h4>
                            <small>Bouquet & Accessories</small>
                        </div>

                    </div>

                    <a href="index.php" class="btn-kembali">
                        <i class="bi bi-arrow-left"></i>
                        Kembali Belanja
                    </a>

                </div>

            </div>

        </header>

        <!-- KONTEN UTAMA -->
        <main class="app-main">

            <div class="app-content">

                <div class="container-fluid p-4">

                    <h3 class="judul-halaman mb-2">
                        <i class="bi bi-heart-fill"></i>
                        Produk Favorit Saya
                    </h3>

                    <p class="text-muted mb-4">
                        Kumpulan produk yang kamu sukai di Mellune.
                    </p>

                    <?php if (!empty($pesan_error)) { ?>
                        <div class="alert alert-warning">
                            <?= htmlspecialchars($pesan_error); ?>
                        </div>
                    <?php } ?>

                    <div class="row">

                        <?php if (count($data_favorit) > 0) { ?>

                            <?php foreach ($data_favorit as $row) { ?>

                                <?php

                                $harga = $row['harga'];

                                $diskon_aktif =
                                    !empty($row['diskon']) &&
                                    $row['diskon'] > 0 &&
                                    (empty($row['tanggal_mulai_diskon']) ||
                                        $row['tanggal_mulai_diskon'] <= date('Y-m-d H:i:s')) &&
                                    (empty($row['tanggal_akhir_diskon']) ||
                                        $row['tanggal_akhir_diskon'] >= date('Y-m-d H:i:s'));

                                if ($diskon_aktif) {
                                    $harga = $harga - ($harga * $row['diskon'] / 100);
                                }

                                ?>

                                <div class="col-6 col-md-4 col-lg-3 mb-4">

                                    <div class="produk-card">

                                        <!-- FOTO PRODUK -->
                                        <?php if (!empty($row['foto'])) { ?>

                                            <img src="../assets/image/produk/<?php echo htmlspecialchars($row['foto']); ?>"
                                                alt="<?php echo htmlspecialchars($row['nama_produk']); ?>">

                                        <?php } else { ?>

                                            <div class="foto-kosong">
                                                <i class="bi bi-image fs-1"></i>
                                            </div>

                                        <?php } ?>

                                        <div class="p-3">

                                            <?php if ($diskon_aktif) { ?>

                                                <span class="badge bg-danger mb-2">
                                                    Diskon <?php echo $row['diskon']; ?>%
                                                </span>

                                            <?php } ?>

                                            <h5 class="nama-produk">
                                                <?php echo htmlspecialchars($row['nama_produk']); ?>
                                            </h5>

                                            <?php if ($diskon_aktif) { ?>

                                                <del class="text-muted small">
                                                    Rp<?php echo number_format($row['harga'], 0, ',', '.'); ?>
                                                </del>

                                            <?php } ?>

                                            <h5 class="harga-produk">
                                                Rp<?php echo number_format($harga, 0, ',', '.'); ?>
                                            </h5>

                                            <?php if ($row['status_produk'] != 'aktif') { ?>

                                                <p class="stok-habis mb-2">
                                                    Produk tidak tersedia
                                                </p>

                                            <?php } elseif ($row['stok'] <= 0) { ?>

                                                <p class="stok-habis mb-2">
                                                    Stok habis
                                                </p>

                                            <?php } else { ?>

                                                <small class="text-muted">
                                                    Stok: <?php echo $row['stok']; ?>
                                                </small>

                                            <?php } ?>

                                            <hr>

                                            <!-- TOMBOL DETAIL -->
                                            <a href="detail_produk.php?id=<?php echo $row['id_produk']; ?>"
                                                class="btn-detail w-100 mb-2">

                                                <i class="bi bi-eye"></i>
                                                Lihat Detail

                                            </a>

                                            <!-- TOMBOL KERANJANG -->
                                            <?php if ($row['status_produk'] == 'aktif' && $row['stok'] > 0) { ?>

                                                <form method="POST" class="mb-2">

                                                    <input type="hidden"
                                                        name="id_produk"
                                                        value="<?php echo $row['id_produk']; ?>">

                                                    <button type="submit"
                                                        name="tambah_keranjang"
                                                        class="btn-keranjang w-100">

                                                        <i class="bi bi-bag-plus"></i>
                                                        Tambah ke Keranjang

                                                    </button>

                                                </form>

                                            <?php } ?>

                                            <!-- TOMBOL HAPUS FAVORIT -->
                                            <form method="POST"
                                                onsubmit="return confirm('Hapus produk ini dari favorit?')">

                                                <input type="hidden"
                                                    name="id_favorit"
                                                    value="<?php echo $row['id_favorit']; ?>">

                                                <button type="submit"
                                                    name="hapus_favorit"
                                                    class="btn-hapus w-100">

                                                    <i class="bi bi-heartbreak"></i>
                                                    Hapus Favorit

                                                </button>

                                            </form>

                                        </div>

                                    </div>

                                </div>

                            <?php } ?>

                        <?php } else { ?>

                            <div class="col-12">

                                <div class="favorit-kosong">

                                    <i class="bi bi-heart"></i>

                                    <h4 class="judul-halaman mt-3">
                                        Belum Ada Produk Favorit
                                    </h4>

                                    <p class="text-muted">
                                        Yuk, simpan produk yang kamu sukai agar mudah ditemukan kembali.
                                    </p>

                                    <a href="index.php" class="btn-belanja">
                                        <i class="bi bi-shop"></i>
                                        Mulai Belanja
                                    </a>

                                </div>

                            </div>

                        <?php } ?>

                    </div>

                </div>

            </div>

        </main>

    </div>

    <script src="../assets/js/mellune-ui.js"></script>
</body>

</html>
