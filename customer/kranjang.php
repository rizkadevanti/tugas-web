<?php
include '../config.php';

mellune_require_role('pelanggan');

$db = new Database();
$conn = $db->getConnection();

$id_user = $_SESSION['id_user'];

// Menghapus produk dari keranjang
if (isset($_POST['hapus'])) {

    $id_keranjang = (int) ($_POST['id_keranjang'] ?? 0);

    $query_hapus = $conn->prepare("
        DELETE FROM keranjang
        WHERE id_keranjang = :id_keranjang
        AND id_user = :id_user
    ");

    $query_hapus->execute([
        ':id_keranjang' => $id_keranjang,
        ':id_user' => $id_user
    ]);

    header("Location: kranjang.php");
    exit;
}

// Mengubah jumlah produk
if (isset($_POST['ubah_jumlah'])) {

    $id_keranjang = (int) ($_POST['id_keranjang'] ?? 0);
    $jumlah = max(1, (int) ($_POST['jumlah'] ?? 1));

    // Mengambil stok produk
    $query_stok = $conn->prepare("
        SELECT produk.stok, produk.status_produk
        FROM keranjang
        INNER JOIN produk
        ON keranjang.id_produk = produk.id_produk
        WHERE keranjang.id_keranjang = :id_keranjang
        AND keranjang.id_user = :id_user
    ");

    $query_stok->execute([
        ':id_keranjang' => $id_keranjang,
        ':id_user' => $id_user
    ]);

    $data_stok = $query_stok->fetch(PDO::FETCH_ASSOC);

    if ($data_stok && $data_stok['status_produk'] == 'aktif' && $data_stok['stok'] > 0) {

        $jumlah = min($jumlah, (int) $data_stok['stok']);

        $query_ubah = $conn->prepare("
            UPDATE keranjang
            SET jumlah = :jumlah
            WHERE id_keranjang = :id_keranjang
            AND id_user = :id_user
        ");

        $query_ubah->execute([
            ':jumlah' => $jumlah,
            ':id_keranjang' => $id_keranjang,
            ':id_user' => $id_user
        ]);
    }

    header("Location: kranjang.php");
    exit;
}

// Mengambil data keranjang pelanggan
$query_keranjang = $conn->prepare("
    SELECT
        keranjang.id_keranjang,
        keranjang.jumlah,
        produk.id_produk,
        produk.nama_produk,
        produk.foto,
        produk.harga,
        produk.stok,
        produk.diskon,
        produk.status_produk,
        produk.tanggal_mulai_diskon,
        produk.tanggal_akhir_diskon
    FROM keranjang
    INNER JOIN produk
    ON keranjang.id_produk = produk.id_produk
    WHERE keranjang.id_user = :id_user
    ORDER BY keranjang.id_keranjang DESC
");

$query_keranjang->execute([
    ':id_user' => $id_user
]);

$data_keranjang = $query_keranjang->fetchAll(PDO::FETCH_ASSOC);

// Menghitung harga setiap produk
foreach ($data_keranjang as &$row) {

    $harga = mellune_discounted_price($row);

    $row['harga_setelah_diskon'] = $harga;
    $row['subtotal'] = $harga * $row['jumlah'];
    $row['tersedia'] = ($row['status_produk'] == 'aktif' && (int) $row['stok'] > 0);
}

unset($row);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang Belanja | Mellune</title>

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

        .keranjang-card {
            background-color: white;
            border: 1px solid #eee6f3;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(146, 112, 176, 0.06);
        }

        .foto-produk {
            width: 110px;
            height: 110px;
            object-fit: cover;
            border-radius: 10px;
            background-color: #f5eef9;
        }

        .foto-kosong {
            width: 110px;
            height: 110px;
            background-color: #f5eef9;
            color: #9270b0;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .nama-produk {
            color: #6f5688;
            font-weight: 600;
        }

        .harga-produk {
            color: #9270b0;
            font-weight: 600;
        }

        .jumlah-input {
            width: 75px;
            text-align: center;
            border: 1px solid #e2d7eb;
            border-radius: 7px;
            padding: 6px;
            color: #6f5688;
        }

        .btn-ubah {
            border: none;
            background-color: #eee5f5;
            color: #805f9e;
            padding: 7px 12px;
            border-radius: 7px;
        }

        .btn-hapus {
            border: none;
            background-color: #fff0f2;
            color: #d36c83;
            padding: 7px 12px;
            border-radius: 7px;
        }

        .ringkasan {
            background-color: white;
            border: 1px solid #eee6f3;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 2px 8px rgba(146, 112, 176, 0.06);
            position: sticky;
            top: 140px;
        }

        .total-harga {
            color: #9270b0;
            font-size: 23px;
            font-weight: 700;
        }

        .btn-checkout {
            background-color: #b69acb;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px;
            width: 100%;
            text-align: center;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-checkout:hover:not(:disabled) {
            background-color: #9674b4;
            color: white;
        }

        .btn-checkout:disabled {
            background-color: #d7c9e1;
            cursor: not-allowed;
        }

        .keranjang-kosong {
            background-color: white;
            border: 1px solid #eee6f3;
            border-radius: 12px;
            padding: 60px 20px;
            text-align: center;
        }

        .keranjang-kosong i {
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

        .pilih-checkbox {
            width: 19px;
            height: 19px;
            accent-color: #a783c2;
            cursor: pointer;
        }

        .pilih-semua {
            color: #805f9e;
            font-weight: 600;
            cursor: pointer;
        }

        .jumlah-dipilih {
            color: #9270b0;
            font-size: 14px;
        }

        @media (max-width: 767px) {

            .foto-produk,
            .foto-kosong {
                width: 85px;
                height: 85px;
            }

            .keranjang-card {
                padding: 13px;
            }

            .ringkasan {
                position: static;
                margin-top: 15px;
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

                    <h3 class="judul-halaman mb-4">
                        <i class="bi bi-bag-heart"></i>
                        Keranjang Belanja
                    </h3>

                    <?php if (count($data_keranjang) > 0) { ?>

                        <div class="row">

                            <!-- DAFTAR KERANJANG -->
                            <div class="col-lg-8">

                                <!-- PILIH SEMUA -->
                                <div class="keranjang-card d-flex align-items-center justify-content-between">

                                    <div class="d-flex align-items-center gap-2">

                                        <input type="checkbox"
                                            id="pilihSemua"
                                            class="pilih-checkbox">

                                        <label for="pilihSemua" class="pilih-semua mb-0">
                                            Pilih Semua
                                        </label>

                                    </div>

                                    <span class="jumlah-dipilih" id="jumlahDipilih">
                                        0 produk dipilih
                                    </span>

                                </div>

                                <?php foreach ($data_keranjang as $row) { ?>

                                    <div class="keranjang-card">

                                        <div class="row align-items-center">

                                            <!-- CHECKBOX -->
                                            <div class="col-auto">

                                                <input type="checkbox"
                                                    class="pilih-produk pilih-checkbox"
                                                    form="formCheckout"
                                                    name="selected[]"
                                                    value="<?php echo $row['id_keranjang']; ?>"
                                                    data-subtotal="<?php echo $row['subtotal']; ?>"
                                                    <?php echo !$row['tersedia'] ? 'disabled' : ''; ?>>

                                            </div>

                                            <!-- FOTO PRODUK -->
                                            <div class="col-auto">

                                                <?php if (!empty($row['foto'])) { ?>

                                                    <img src="../assets/image/produk/<?php echo htmlspecialchars($row['foto']); ?>"
                                                        alt="<?php echo htmlspecialchars($row['nama_produk']); ?>"
                                                        class="foto-produk">

                                                <?php } else { ?>

                                                    <div class="foto-kosong">
                                                        <i class="bi bi-image fs-2"></i>
                                                    </div>

                                                <?php } ?>

                                            </div>

                                            <!-- INFORMASI PRODUK -->
                                            <div class="col">

                                                <h5 class="nama-produk mb-2">
                                                    <?php echo htmlspecialchars($row['nama_produk']); ?>
                                                </h5>

                                                <p class="harga-produk mb-1">
                                                    Rp<?php echo number_format($row['harga_setelah_diskon'], 0, ',', '.'); ?>
                                                </p>

                                                <?php if ($row['tersedia']) { ?>
                                                    <small class="text-muted">
                                                        Stok tersedia: <?php echo (int) $row['stok']; ?>
                                                    </small>
                                                <?php } else { ?>
                                                    <span class="badge bg-danger">
                                                        <?php echo $row['status_produk'] != 'aktif' ? 'Produk tidak aktif' : 'Stok habis'; ?>
                                                    </span>
                                                <?php } ?>

                                                <div class="mt-3 d-flex flex-wrap align-items-center gap-2">

                                                    <?php if ($row['tersedia']) { ?>
                                                        <!-- FORM UBAH JUMLAH -->
                                                        <form method="POST" class="d-flex align-items-center gap-2">

                                                            <input type="hidden"
                                                                name="id_keranjang"
                                                                value="<?php echo $row['id_keranjang']; ?>">

                                                            <input type="number"
                                                                name="jumlah"
                                                                class="jumlah-input"
                                                                value="<?php echo min((int) $row['jumlah'], (int) $row['stok']); ?>"
                                                                min="1"
                                                                max="<?php echo (int) $row['stok']; ?>"
                                                                required>

                                                            <button type="submit"
                                                                name="ubah_jumlah"
                                                                class="btn-ubah">

                                                                <i class="bi bi-check-lg"></i>
                                                                Ubah

                                                            </button>

                                                        </form>
                                                    <?php } ?>

                                                    <!-- FORM HAPUS -->
                                                    <form method="POST"
                                                        onsubmit="return confirm('Hapus produk ini dari keranjang?')">

                                                        <input type="hidden"
                                                            name="id_keranjang"
                                                            value="<?php echo $row['id_keranjang']; ?>">

                                                        <button type="submit"
                                                            name="hapus"
                                                            class="btn-hapus">

                                                            <i class="bi bi-trash"></i>
                                                            Hapus

                                                        </button>

                                                    </form>

                                                </div>

                                            </div>

                                            <!-- SUBTOTAL -->
                                            <div class="col-md-auto mt-3 mt-md-0">

                                                <small class="text-muted">
                                                    Subtotal
                                                </small>

                                                <h5 class="harga-produk mb-0">
                                                    Rp<?php echo number_format($row['subtotal'], 0, ',', '.'); ?>
                                                </h5>

                                            </div>

                                        </div>

                                    </div>

                                <?php } ?>

                            </div>

                            <!-- RINGKASAN BELANJA -->
                            <div class="col-lg-4">

                                <div class="ringkasan">

                                    <h5 class="judul-halaman mb-4">
                                        Ringkasan Belanja
                                    </h5>

                                    <div class="d-flex justify-content-between mb-3">

                                        <span class="text-muted">
                                            Produk dipilih
                                        </span>

                                        <strong id="jumlahProduk">
                                            0 produk
                                        </strong>

                                    </div>

                                    <hr>

                                    <div class="d-flex justify-content-between align-items-center mb-4">

                                        <strong>Total Belanja</strong>

                                        <span class="total-harga" id="totalBelanja">
                                            Rp0
                                        </span>

                                    </div>

                                    <!-- FORM CHECKOUT -->
                                    <form method="POST" action="checkout.php" id="formCheckout">

                                        <button type="submit"
                                            class="btn-checkout"
                                            id="tombolCheckout"
                                            disabled>

                                            Lanjut Checkout
                                            <i class="bi bi-arrow-right"></i>

                                        </button>

                                    </form>

                                    <small class="text-muted d-block text-center mt-3">
                                        Pilih produk yang ingin kamu beli.
                                    </small>

                                </div>

                            </div>

                        </div>

                    <?php } else { ?>

                        <!-- KERANJANG KOSONG -->
                        <div class="keranjang-kosong">

                            <i class="bi bi-bag-x"></i>

                            <h4 class="judul-halaman mt-3">
                                Keranjang Masih Kosong
                            </h4>

                            <p class="text-muted">
                                Yuk, temukan buket dan aksesori favoritmu di Mellune.
                            </p>

                            <a href="index.php" class="btn-belanja">
                                <i class="bi bi-shop"></i>
                                Mulai Belanja
                            </a>

                        </div>

                    <?php } ?>

                </div>

            </div>

        </main>

    </div>

    <!-- JAVASCRIPT PILIH PRODUK -->
    <script>

        const pilihSemua = document.getElementById('pilihSemua');

        const daftarCheckbox = document.querySelectorAll('.pilih-produk');

        const jumlahDipilih = document.getElementById('jumlahDipilih');

        const jumlahProduk = document.getElementById('jumlahProduk');

        const totalBelanja = document.getElementById('totalBelanja');

        const tombolCheckout = document.getElementById('tombolCheckout');

        // Format rupiah
        function formatRupiah(angka) {

            return 'Rp' + new Intl.NumberFormat('id-ID', {
                maximumFractionDigits: 0
            }).format(angka);

        }

        // Menghitung produk yang dipilih
        function hitungBelanja() {

            let total = 0;
            let jumlah = 0;

            daftarCheckbox.forEach(function(checkbox) {

                if (checkbox.checked) {

                    total += Number(checkbox.dataset.subtotal);
                    jumlah++;

                }

            });

            // Mengubah ringkasan
            jumlahDipilih.textContent = jumlah + ' produk dipilih';

            jumlahProduk.textContent = jumlah + ' produk';

            totalBelanja.textContent = formatRupiah(total);

            // Tombol checkout aktif jika ada produk dipilih
            tombolCheckout.disabled = jumlah === 0;

            // Memperbarui status pilih semua
            if (daftarCheckbox.length > 0) {

                pilihSemua.checked = jumlah === daftarCheckbox.length;

                pilihSemua.indeterminate =
                    jumlah > 0 && jumlah < daftarCheckbox.length;

            }

        }

        // Pilih semua produk
        pilihSemua.addEventListener('change', function() {

            daftarCheckbox.forEach(function(checkbox) {

                checkbox.checked = pilihSemua.checked;

            });

            hitungBelanja();

        });

        // Pilihan setiap produk
        daftarCheckbox.forEach(function(checkbox) {

            checkbox.addEventListener('change', hitungBelanja);

        });

        // Perhitungan awal
        hitungBelanja();

    </script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>

</html>
