<?php
include '../config.php';

mellune_require_role('pelanggan');

$db = new Database();
$conn = $db->getConnection();

$id_user = $_SESSION['id_user'];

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

// Memeriksa status favorit
$query_cek_favorit = $conn->prepare("
    SELECT id_favorit
    FROM favorit
    WHERE id_user = :id_user
    AND id_produk = :id_produk
");

$query_cek_favorit->execute([
    ':id_user' => $id_user,
    ':id_produk' => $id_produk
]);

$data_favorit = $query_cek_favorit->fetch(PDO::FETCH_ASSOC);

$sudah_favorit = $data_favorit ? true : false;

// Menghitung diskon aktif
$diskon_aktif = mellune_is_discount_active($data_produk);

$harga_normal = $data_produk['harga'];
$harga_produk = mellune_discounted_price($data_produk);

// Menambahkan atau menghapus favorit
if (isset($_POST['ubah_favorit'])) {

    if ($sudah_favorit) {

        $query_hapus_favorit = $conn->prepare("
            DELETE FROM favorit
            WHERE id_user = :id_user
            AND id_produk = :id_produk
        ");

        $query_hapus_favorit->execute([
            ':id_user' => $id_user,
            ':id_produk' => $id_produk
        ]);

    } else {

        $query_tambah_favorit = $conn->prepare("
            INSERT INTO favorit (id_user, id_produk)
            VALUES (:id_user, :id_produk)
        ");

        $query_tambah_favorit->execute([
            ':id_user' => $id_user,
            ':id_produk' => $id_produk
        ]);
    }

    header("Location: detail_produk.php?id=" . $id_produk);
    exit;
}

// Membeli produk langsung tanpa melalui keranjang
if (isset($_POST['beli_sekarang'])) {

    $jumlah = (int) ($_POST['jumlah'] ?? 1);

    if ($jumlah < 1) {
        $jumlah = 1;
    }

    if (
        $data_produk['status_produk'] != 'aktif' ||
        $data_produk['stok'] <= 0
    ) {
        header("Location: detail_produk.php?id=" . $id_produk);
        exit;
    }

    if ($jumlah > $data_produk['stok']) {
        $jumlah = $data_produk['stok'];
    }

    header(
        "Location: checkout.php?mode=langsung&id_produk="
        . $id_produk . "&jumlah=" . $jumlah
    );
    exit;
}

// Membeli buket custom
if (isset($_POST['beli_custom'])) {

    $jenis_bunga = trim($_POST['jenis_bunga'] ?? '');
    $jumlah_bunga = (int) ($_POST['jumlah_bunga'] ?? 0);
    $jenis_kertas = trim($_POST['jenis_kertas'] ?? '');
    $ukuran = trim($_POST['ukuran'] ?? '');
    $dekorasi_tambahan = trim($_POST['dekorasi_tambahan'] ?? '');
    $catatan_custom = trim($_POST['catatan_custom'] ?? '');

    // Memeriksa pilihan custom
    if (
        $jenis_bunga == '' ||
        $jumlah_bunga < 1 ||
        $jenis_kertas == '' ||
        $ukuran == ''
    ) {
        header("Location: detail_produk.php?id=" . $id_produk);
        exit;
    }

    // Memeriksa ketersediaan produk
    if (
        $data_produk['status_produk'] != 'aktif' ||
        $data_produk['stok'] <= 0
    ) {
        header("Location: detail_produk.php?id=" . $id_produk);
        exit;
    }

    // Menyimpan pilihan custom sementara ke session
    $_SESSION['custom_checkout'] = [
        'id_produk' => $id_produk,
        'jenis_bunga' => $jenis_bunga,
        'jumlah_bunga' => $jumlah_bunga,
        'jenis_kertas' => $jenis_kertas,
        'ukuran' => $ukuran,
        'dekorasi_tambahan' => $dekorasi_tambahan,
        'catatan_custom' => $catatan_custom
    ];

    // Mengarahkan ke checkout
    header(
        "Location: checkout.php?mode=langsung&id_produk="
        . $id_produk . "&jumlah=1&custom=1"
    );
    exit;
}

// Menambahkan produk ke keranjang
if (isset($_POST['tambah_keranjang'])) {

    $jumlah = (int) ($_POST['jumlah'] ?? 1);

    if ($jumlah < 1) {
        $jumlah = 1;
    }

    if (
        $data_produk['status_produk'] != 'aktif' ||
        $data_produk['stok'] <= 0
    ) {
        header("Location: detail_produk.php?id=" . $id_produk);
        exit;
    }

    if ($jumlah > $data_produk['stok']) {
        $jumlah = $data_produk['stok'];
    }

    // Memeriksa produk di keranjang
    $query_cek_keranjang = $conn->prepare("
        SELECT id_keranjang, jumlah
        FROM keranjang
        WHERE id_user = :id_user
        AND id_produk = :id_produk
    ");

    $query_cek_keranjang->execute([
        ':id_user' => $id_user,
        ':id_produk' => $id_produk
    ]);

    $data_keranjang = $query_cek_keranjang->fetch(PDO::FETCH_ASSOC);

    if ($data_keranjang) {

        $jumlah_baru = min(
            $data_keranjang['jumlah'] + $jumlah,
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
            ':id_keranjang' => $data_keranjang['id_keranjang'],
            ':id_user' => $id_user
        ]);

    } else {

        $query_tambah = $conn->prepare("
            INSERT INTO keranjang
            (id_user, id_produk, jumlah)
            VALUES
            (:id_user, :id_produk, :jumlah)
        ");

        $query_tambah->execute([
            ':id_user' => $id_user,
            ':id_produk' => $id_produk,
            ':jumlah' => $jumlah
        ]);
    }

    header("Location: detail_produk.php?id=" . $id_produk . "&status=berhasil");
    exit;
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

        .jumlah-input {
            width: 90px;
            border: 1px solid #e2d7eb;
            border-radius: 8px;
            padding: 9px;
            text-align: center;
            color: #6f5688;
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

        .btn-favorit {
            background-color: #fff0f2;
            color: #d36c83;
            border: 1px solid #f4d4dd;
            border-radius: 8px;
            padding: 12px 18px;
            font-weight: 600;
        }

        .btn-favorit:hover {
            background-color: #fbdde4;
            color: #c44f6d;
        }

        .stok-tersedia {
            color: #6b9b79;
        }

        .stok-habis {
            color: #d36c83;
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
                                <form method="POST" class="mt-3">

                                    <button type="submit"
                                        name="ubah_favorit"
                                        class="btn-favorit w-100">

                                        <?php if ($sudah_favorit) { ?>

                                            <i class="bi bi-heart-fill"></i>
                                            Hapus dari Favorit

                                        <?php } else { ?>

                                            <i class="bi bi-heart"></i>
                                            Tambah ke Favorit

                                        <?php } ?>

                                    </button>

                                </form>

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
                                            Tidak tersedia
                                        </span>

                                    <?php } ?>

                                </p>

                                <!-- NOTIFIKASI KERANJANG -->
                                <?php if (isset($_GET['status']) && $_GET['status'] == 'berhasil') { ?>

                                    <div class="alert alert-success alert-dismissible fade show" role="alert">

                                        <i class="bi bi-check-circle-fill"></i>
                                        Produk berhasil ditambahkan ke keranjang!

                                        <button type="button"
                                            class="btn-close"
                                            data-bs-dismiss="alert">
                                        </button>

                                    </div>

                                <?php } ?>

                                <!-- FORM TAMBAH KERANJANG DAN CHECKOUT -->
                                <?php if ($data_produk['status_produk'] == 'aktif' && $data_produk['stok'] > 0) { ?>

                                    <?php if (($data_produk['nama_kategori'] ?? '') == 'Buket Custom') { ?>

                                        <div class="alert alert-info">
                                            <i class="bi bi-flower1"></i>
                                            Atur jenis bunga, jumlah tangkai, kertas, ukuran, dan dekorasi buket impianmu di halaman khusus Buket Custom.
                                        </div>

                                        <a href="custom.php?id=<?php echo (int) $data_produk['id_produk']; ?>"
                                           class="btn-checkout d-inline-block text-center text-decoration-none w-100">
                                            <i class="bi bi-bag-check"></i>
                                            Pesan Buket Custom
                                        </a>

                                    <?php } else { ?>

                                        <!-- FORM PRODUK BIASA -->
                                        <form method="POST">

                                            <div class="mb-4">

                                                <label class="label-detail mb-2">
                                                    Jumlah Produk
                                                </label>

                                                <br>

                                                <input type="number"
                                                    name="jumlah"
                                                    class="jumlah-input"
                                                    value="1"
                                                    min="1"
                                                    max="<?php echo (int) $data_produk['stok']; ?>"
                                                    required>

                                            </div>

                                            <div class="d-flex flex-wrap gap-2">

                                                <button type="submit"
                                                    name="beli_sekarang"
                                                    class="btn-checkout">

                                                    <i class="bi bi-bag-check"></i>
                                                    Beli Sekarang

                                                </button>

                                                <button type="submit"
                                                    name="tambah_keranjang"
                                                    class="btn-keranjang">

                                                    <i class="bi bi-bag-plus"></i>
                                                    Tambah ke Keranjang

                                                </button>

                                            </div>

                                        </form>

                                    <?php } ?>

                                <?php } else { ?>

                                    <p class="stok-habis">
                                        Produk sedang tidak tersedia.
                                    </p>

                                <?php } ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </main>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>

</html>
