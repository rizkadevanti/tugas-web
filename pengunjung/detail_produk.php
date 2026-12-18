<?php
    session_start();

    // Koneksi database
    include __DIR__ . '/../config.php';

    $db = new Database();
    $conn = $db->getConnection();

    // Memeriksa Login
    $sudah_login = isset($_SESSION['id_user']);

    // Mengambil ID produk
    $id_produk = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    if ($id_produk <= 0) {
        header("Location: index.php");
        exit;
    }

    // Mengambil data produk dan kategori
    $query_produk = $conn->prepare("
        SELECT
            produk.*,
            kategori.nama_kategori
        FROM produk
        LEFT JOIN kategori
        ON produk.id_kategori = kategori.id_kategori
        WHERE produk.id_produk = :id_produk
        AND produk.status_produk = 'aktif'
    ");

    $query_produk->execute([
        ':id_produk' => $id_produk
    ]);

    $data_produk = $query_produk->fetch(PDO::FETCH_ASSOC);

    // Memeriksa produk
    if (!$data_produk) {
        header("Location: index.php");
        exit;
    }

    // Menghitung diskon aktif
    $waktu_sekarang = date('Y-m-d H:i:s');

    $diskon_aktif =
        $data_produk['diskon'] > 0 &&
        (
            empty($data_produk['tanggal_mulai_diskon']) ||
            $data_produk['tanggal_mulai_diskon'] <= $waktu_sekarang
        ) &&
        (
            empty($data_produk['tanggal_akhir_diskon']) ||
            $data_produk['tanggal_akhir_diskon'] >= $waktu_sekarang
        );

    $harga_normal = $data_produk['harga'];
    $harga_produk = $harga_normal;

    if ($diskon_aktif) {
        $harga_produk = $harga_normal -
            ($harga_normal * $data_produk['diskon'] / 100);
    }
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Produk | Mellune</title>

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

        .detail-card {
            background-color: white;
            border: 1px solid #eee6f3;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(146, 112, 176, 0.07);
        }

        .foto-produk {
            width: 100%;
            height: 430px;
            object-fit: cover;
            border-radius: 12px;
            background-color: #f5eef9;
        }

        .foto-kosong {
            width: 100%;
            height: 430px;
            background-color: #f5eef9;
            color: #9270b0;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
.btn-favorit {
    width: 100%;
    margin-top: 12px;
    background-color: white;
    color: #d36c83;
    border: 1px solid #e8b6c5;
    border-radius: 8px;
    padding: 11px 20px;
    font-weight: 600;
}

.btn-favorit:hover {
    background-color: #fff3f6;
    color: #c05270;
}
        .nama-produk {
            color: #6f5688;
            font-weight: 700;
        }

        .harga-produk {
            color: #9270b0;
            font-size: 27px;
            font-weight: 700;
        }

        .deskripsi-produk {
            color: #777777;
            line-height: 1.8;
        }

        .label-detail {
            color: #9270b0;
            font-weight: 600;
        }

        .stok-tersedia {
            color: #6b9b79;
        }

        .stok-habis {
            color: #d36c83;
        }

        .btn-keranjang {
            background-color: #b69acb;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 20px;
            font-weight: 600;
        }

        .btn-keranjang:hover {
            background-color: #9674b4;
            color: white;
        }

        .btn-checkout {
            background-color: #8e6eaa;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 20px;
            font-weight: 600;
        }

        .btn-checkout:hover {
            background-color: #76558f;
            color: white;
        }

        @media (max-width: 767px) {

            .detail-card {
                padding: 15px;
            }

            .foto-produk,
            .foto-kosong {
                height: 280px;
            }

        }

    </style>

    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body>

    <div class="app-wrapper">

        <!-- HEADER -->
        <header class="app-header sticky-top">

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

                    <div class="d-flex align-items-center gap-3">

                        <?php if ($sudah_login) { ?>

                            <a href="../customer/kranjang.php" class="text-secondary text-decoration-none">
                                <i class="bi bi-cart-fill"></i>
                                Keranjang
                            </a>

                            <a href="../customer/akun.php" class="text-secondary text-decoration-none">
                                <i class="bi bi-person-circle"></i>
                                Akun
                            </a>

                        <?php } else { ?>

                            <a href="../register.php" class="text-secondary text-decoration-none">
                                <i class="bi bi-person-plus-fill"></i>
                                Register
                            </a>

                            <a href="../login.php" class="text-secondary text-decoration-none">
                                <i class="bi bi-box-arrow-in-right"></i>
                                Login
                            </a>

                        <?php } ?>

                        <a href="index.php" class="btn-kembali">
                            <i class="bi bi-arrow-left"></i>
                            Kembali Belanja
                        </a>

                    </div>

                </div>

            </div>

        </header>

        <!-- KONTEN UTAMA -->
        <main class="app-main">

            <div class="app-content">

                <div class="container-fluid p-4">

                    <div class="detail-card">

                        <div class="row">

                            <!-- FOTO PRODUK -->
                            <div class="col-lg-5 mb-4 mb-lg-0">

                                <?php if (!empty($data_produk['foto'])) { ?>

                                    <img src="../assets/image/produk/<?php echo htmlspecialchars($data_produk['foto']); ?>"
                                        alt="<?php echo htmlspecialchars($data_produk['nama_produk']); ?>"
                                        class="foto-produk">

                                <?php } else { ?>

                                    <div class="foto-kosong">
                                        <i class="bi bi-image fs-1"></i>
                                    </div>

                                <?php } ?>

                                <!-- TOMBOL FAVORIT -->
                                <button type="button"
                                    class="btn-favorit"
                                    onclick="peringatanLogin()">

                                    <i class="bi bi-heart"></i>
                                    Favorit

                                </button>

                            </div>

                            <!-- INFORMASI PRODUK -->
                            <div class="col-lg-7">

                                <span class="badge bg-light text-secondary mb-2">
                                    <?php echo htmlspecialchars($data_produk['nama_kategori'] ?? 'Tanpa Kategori'); ?>
                                </span>

                                <h2 class="nama-produk mb-3">
                                    <?php echo htmlspecialchars($data_produk['nama_produk']); ?>
                                </h2>

                                <p class="text-muted mb-3">
                                    Kode Produk:
                                    <?php echo htmlspecialchars($data_produk['kode_produk']); ?>
                                </p>

                                <!-- HARGA -->
                                <?php if ($diskon_aktif) { ?>

                                    <span class="badge bg-danger mb-2">
                                        Diskon <?php echo $data_produk['diskon']; ?>%
                                    </span>

                                    <p class="text-muted mb-1">
                                        <del>
                                            Rp<?php echo number_format($harga_normal, 0, ',', '.'); ?>
                                        </del>
                                    </p>

                                <?php } ?>

                                <div class="harga-produk mb-3">
                                    Rp<?php echo number_format($harga_produk, 0, ',', '.'); ?>
                                </div>

                                <hr>

                                <!-- DESKRIPSI -->
                                <h5 class="label-detail">
                                    Deskripsi Produk
                                </h5>

                                <p class="deskripsi-produk">
                                    <?php
                                    echo !empty($data_produk['deskripsi'])
                                        ? nl2br(htmlspecialchars($data_produk['deskripsi']))
                                        : 'Belum ada deskripsi untuk produk ini.';
                                    ?>
                                </p>

                                <hr>

                                <!-- STOK -->
                                <p class="mb-3">

                                    <strong class="label-detail">
                                        Ketersediaan:
                                    </strong>

                                    <?php if ($data_produk['status_produk'] == 'aktif' && $data_produk['stok'] > 0) { ?>

                                        <span class="stok-tersedia">
                                            <i class="bi bi-check-circle-fill"></i>
                                            Tersedia (<?php echo $data_produk['stok']; ?>)
                                        </span>

                                    <?php } else { ?>

                                        <span class="stok-habis">
                                            <i class="bi bi-x-circle-fill"></i>
                                            Stok habis
                                        </span>

                                    <?php } ?>

                                </p>

                                <!-- TOMBOL TRANSAKSI -->
                                <?php if ($data_produk['stok'] > 0) { ?>

                                    <div class="d-flex flex-wrap gap-2">

                                        <button type="button"
                                            class="btn-keranjang"
                                            onclick="peringatanLogin()">

                                            <i class="bi bi-bag-plus"></i>
                                            Tambah ke Keranjang

                                        </button>

                                        <button type="button"
                                            class="btn-checkout"
                                            onclick="peringatanLogin()">

                                            <i class="bi bi-bag-check"></i>
                                            Beli Sekarang

                                        </button>

                                    </div>

                                <?php } else { ?>

                                    <p class="stok-habis">
                                        Produk sedang tidak tersedia.
                                    </p>

                                <?php } ?>

                                <?php if (!$sudah_login) { ?>

                                    <div class="alert alert-light mt-3">
                                        <i class="bi bi-info-circle"></i>
                                        Silakan login terlebih dahulu untuk melakukan pembelian produk.
                                    </div>

                                <?php } ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </main>

    </div>

    <!-- NOTIFIKASI LOGIN -->
    <script>
        function peringatanLogin() {

            <?php if (!$sudah_login) { ?>

                alert('Silakan login terlebih dahulu untuk melakukan transaksi.');

            <?php } else { ?>

                alert('Silakan gunakan halaman pelanggan untuk melakukan transaksi.');

            <?php } ?>

        }
    </script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>

</html>
