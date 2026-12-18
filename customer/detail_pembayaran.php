<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('pelanggan');

    $db = new Database();
    $conn = $db->getConnection();

    // Mengambil ID pelanggan dan pesanan
    $id_user = $_SESSION['id_user'];
    $id_pesanan = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    // Token keamanan formulir
    if (!isset($_SESSION['token_pembayaran'])) {
        $_SESSION['token_pembayaran'] = bin2hex(random_bytes(32));
    }

    // Mengambil data pesanan dan pembayaran milik pelanggan
    $query = $conn->prepare("
        SELECT
            pesanan.id_pesanan,
            pesanan.kode_pesanan,
            pesanan.total_harga,
            pesanan.status_pesanan,
            pembayaran.id_pembayaran,
            pembayaran.metode_pembayaran,
            pembayaran.kode_referensi,
            pembayaran.jumlah_bayar,
            pembayaran.status_pembayaran,
            pembayaran.bukti_pembayaran
        FROM pesanan
        INNER JOIN pembayaran
            ON pesanan.id_pesanan = pembayaran.id_pesanan
        WHERE pesanan.id_pesanan = ?
        AND pesanan.id_user = ?
        ORDER BY pembayaran.id_pembayaran DESC
        LIMIT 1
    ");

    $query->execute([$id_pesanan, $id_user]);
    $data_pembayaran = $query->fetch(PDO::FETCH_ASSOC);

    // Memeriksa apakah pesanan ditemukan
    if (!$data_pembayaran) {
        echo "Pesanan atau data pembayaran tidak ditemukan.";
        exit;
    }

    $pesan = '';
    $jenis_pesan = '';

    // Memproses unggahan bukti pembayaran
    if (isset($_POST['kirim_bukti'])) {

        // Memeriksa token keamanan
        if (
            !isset($_POST['token_pembayaran']) ||
            !hash_equals(
                $_SESSION['token_pembayaran'],
                $_POST['token_pembayaran']
            )
        ) {
            $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
            $jenis_pesan = "danger";

        } elseif ($data_pembayaran['status_pesanan'] == 'dibatalkan') {

            $pesan = "Pesanan ini telah dibatalkan.";
            $jenis_pesan = "warning";

        } elseif ($data_pembayaran['metode_pembayaran'] == 'COD') {

            $pesan = "Metode COD tidak memerlukan unggah bukti pembayaran.";
            $jenis_pesan = "info";

        } elseif ($data_pembayaran['status_pembayaran'] != 'menunggu') {

            $pesan = "Bukti pembayaran tidak dapat dikirim pada status ini.";
            $jenis_pesan = "warning";

        } elseif (
            !isset($_FILES['bukti_pembayaran']) ||
            $_FILES['bukti_pembayaran']['error'] != UPLOAD_ERR_OK
        ) {

            $pesan = "Silakan pilih foto bukti pembayaran terlebih dahulu.";
            $jenis_pesan = "danger";

        } else {

            $file = $_FILES['bukti_pembayaran'];

            // Batas ukuran file 3 MB
            $batas_ukuran = 3 * 1024 * 1024;

            if ($file['size'] > $batas_ukuran) {

                $pesan = "Ukuran foto maksimal 3 MB.";
                $jenis_pesan = "danger";

            } else {

                // Memeriksa jenis file berdasarkan isi file
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $tipe_file = $finfo->file($file['tmp_name']);

                $daftar_tipe = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($daftar_tipe[$tipe_file])) {

                    $pesan = "Format foto harus JPG, PNG, atau WEBP.";
                    $jenis_pesan = "danger";

                } elseif (getimagesize($file['tmp_name']) === false) {

                    $pesan = "File yang dipilih bukan gambar yang valid.";
                    $jenis_pesan = "danger";

                } else {

                    // Membuat folder penyimpanan jika belum tersedia
                    $folder_upload = __DIR__ . '/uploads/pembayaran/';

                    if (!is_dir($folder_upload)) {
                        mkdir($folder_upload, 0755, true);
                    }

                    // Membuat nama file secara acak
                    $nama_file = bin2hex(random_bytes(16))
                               . '.'
                               . $daftar_tipe[$tipe_file];

                    $lokasi_file = $folder_upload . $nama_file;

                    // Memindahkan file ke folder upload
                    if (move_uploaded_file($file['tmp_name'], $lokasi_file)) {

                        try {

                            // Memperbarui data pembayaran
                            $query_update = $conn->prepare("
                                UPDATE pembayaran
                                SET bukti_pembayaran = ?,
                                    status_pembayaran = 'menunggu verifikasi',
                                    tanggal_pembayaran = COALESCE(tanggal_pembayaran, NOW())
                                WHERE id_pembayaran = ?
                            ");

                            $query_update->execute([
                                $nama_file,
                                $data_pembayaran['id_pembayaran']
                            ]);

                            // Mengganti token setelah berhasil
                            $_SESSION['token_pembayaran'] = bin2hex(random_bytes(32));

                            // Mengarahkan kembali ke halaman
                            header("Location: detail_pembayaran.php?id=" . $id_pesanan);
                            exit;

                        } catch (PDOException $e) {

                            // Menghapus file jika penyimpanan database gagal
                            if (file_exists($lokasi_file)) {
                                unlink($lokasi_file);
                            }

                            $pesan = "Gagal menyimpan bukti pembayaran.";
                            $jenis_pesan = "danger";
                        }

                    } else {

                        $pesan = "Gagal mengunggah foto. Silakan coba kembali.";
                        $jenis_pesan = "danger";

                    }
                }
            }
        }
    }

    // Mengambil ulang data pembayaran
    $query->execute([$id_pesanan, $id_user]);
    $data_pembayaran = $query->fetch(PDO::FETCH_ASSOC);

    // Lokasi QRIS toko
    $lokasi_qris = '../assets/image/qris.png';

?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Pembayaran | Mellune</title>

    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="../assets/css/adminlte.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        body {
            background-color: #f8f5fa;
        }

        .header-pembayaran {
            background: linear-gradient(to right, #b69acb, #c9a4df, #f3b6d8);
            padding: 20px;
            color: white;
        }

        .logo-toko {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 50%;
        }

        .judul-halaman {
            color: #9270b0;
        }

        .card {
            border: none;
            border-radius: 12px;
        }

        .btn-mellune {
            background-color: #b69acb;
            color: white;
        }

        .btn-mellune:hover {
            background-color: #9270b0;
            color: white;
        }

        .qris-toko {
            max-width: 280px;
            width: 100%;
            height: auto;
            border-radius: 10px;
        }

        .area-upload {
            border: 2px dashed #c9a4df;
            background-color: #faf7fc;
            border-radius: 10px;
            padding: 25px;
            text-align: center;
        }

        .status-menunggu {
            background-color: #fff0c2;
            color: #8a6500;
        }

        .status-verifikasi {
            background-color: #e9ddf5;
            color: #79549b;
        }

        .status-berhasil {
            background-color: #d9f2df;
            color: #28743b;
        }

        .status-gagal {
            background-color: #f8d7da;
            color: #842029;
        }

        .foto-bukti {
            max-width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 10px;
        }

    </style>

    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body>

    <!-- HEADER -->
    <div class="header-pembayaran">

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

            <a href="pesanan.php"
               class="text-white text-decoration-none">

                <i class="bi bi-arrow-left"></i>
                Kembali

            </a>

        </div>

    </div>


    <!-- KONTEN -->
    <div class="container py-4">

        <div class="mb-4">

            <h3 class="judul-halaman">
                Detail Pembayaran
            </h3>

            <p class="text-secondary">
                Selesaikan pembayaran pesanan kamu melalui QRIS Mellune.
            </p>

        </div>


        <!-- PESAN -->
        <?php if ($pesan != '') { ?>

            <div class="alert alert-<?= $jenis_pesan; ?>">
                <?= htmlspecialchars($pesan); ?>
            </div>

        <?php } ?>


        <div class="row">

            <!-- INFORMASI TAGIHAN -->
            <div class="col-md-5">

                <div class="card shadow-sm mb-3">

                    <div class="card-body">

                        <h5 class="judul-halaman">
                            Informasi Pesanan
                        </h5>

                        <hr>

                        <p class="text-secondary mb-1">
                            Kode Pesanan
                        </p>

                        <h6>
                            <?= htmlspecialchars($data_pembayaran['kode_pesanan']); ?>
                        </h6>

                        <p class="text-secondary mb-1 mt-3">
                            Metode Pembayaran
                        </p>

                        <h6>
                            <?= htmlspecialchars($data_pembayaran['metode_pembayaran'] ?? 'QRIS'); ?>
                        </h6>

                        <p class="text-secondary mb-1 mt-3">
                            Kode Referensi
                        </p>

                        <h6>
                            <?= htmlspecialchars($data_pembayaran['kode_referensi'] ?? '-'); ?>
                        </h6>

                        <hr>

                        <p class="text-secondary mb-1">
                            Total Pembayaran
                        </p>

                        <h3 class="judul-halaman">
                            Rp<?= number_format($data_pembayaran['jumlah_bayar'], 0, ',', '.'); ?>
                        </h3>

                        <hr>

                        <p class="text-secondary mb-1">
                            Status Pembayaran
                        </p>

                        <?php
                        $status_bayar = $data_pembayaran['status_pembayaran'];
                        ?>

                        <?php if ($status_bayar == 'menunggu') { ?>

                            <span class="badge status-menunggu p-2">
                                Menunggu Pembayaran
                            </span>

                        <?php } elseif ($status_bayar == 'menunggu verifikasi') { ?>

                            <span class="badge status-verifikasi p-2">
                                Menunggu Verifikasi
                            </span>

                        <?php } elseif ($status_bayar == 'berhasil') { ?>

                            <span class="badge status-berhasil p-2">
                                Pembayaran Berhasil
                            </span>

                        <?php } else { ?>

                            <span class="badge status-gagal p-2">
                                <?= htmlspecialchars($status_bayar); ?>
                            </span>

                        <?php } ?>

                    </div>

                </div>

            </div>


            <!-- QRIS / METODE PEMBAYARAN DAN UPLOAD -->
            <div class="col-md-7">

                <?php $metode_pembayaran = $data_pembayaran['metode_pembayaran'] ?? 'QRIS'; ?>

                <div class="card shadow-sm mb-3">

                    <div class="card-body text-center">

                        <?php if ($metode_pembayaran == 'QRIS') { ?>

                            <h5 class="judul-halaman">
                                Pembayaran QRIS
                            </h5>

                            <p class="text-secondary">
                                Scan QRIS berikut melalui aplikasi pembayaran kamu.
                            </p>

                            <?php if (file_exists($lokasi_qris)) { ?>

                                <img src="<?= htmlspecialchars($lokasi_qris); ?>"
                                     alt="QRIS Mellune"
                                     class="qris-toko">

                            <?php } else { ?>

                                <div class="alert alert-warning">
                                    Gambar QRIS belum tersedia.
                                    Silakan tambahkan file qris.png
                                    ke folder assets/image/.
                                </div>

                            <?php } ?>

                            <p class="text-secondary mt-3 mb-0">
                                Pastikan nominal pembayaran sesuai dengan total tagihan.
                            </p>

                        <?php } elseif ($metode_pembayaran == 'Transfer Bank') { ?>

                            <h5 class="judul-halaman">
                                Pembayaran Transfer Bank
                            </h5>

                            <p class="text-secondary">
                                Silakan transfer sesuai total tagihan ke rekening toko Mellune, lalu unggah bukti transfer di bawah ini.
                            </p>

                        <?php } else { ?>

                            <h5 class="judul-halaman">
                                Pembayaran COD (Bayar di Tempat)
                            </h5>

                            <p class="text-secondary mb-0">
                                Pesanan dibayar secara langsung saat barang diterima. Tidak perlu mengunggah bukti pembayaran.
                            </p>

                        <?php } ?>

                    </div>

                </div>


                
<!-- FORM UPLOAD BUKTI -->
<?php if ($metode_pembayaran != 'COD') { ?>
<div class="card shadow-sm">

    <div class="card-body">

        <h5 class="judul-halaman">
            <i class="bi bi-image"></i>
            Bukti Pembayaran
        </h5>

        <?php if ($data_pembayaran['status_pesanan'] == 'dibatalkan') { ?>

            <div class="alert alert-danger">
                Pesanan ini telah dibatalkan sehingga tidak dapat mengunggah bukti pembayaran.
            </div>

        <?php } elseif ($status_bayar == 'menunggu') { ?>

            <p class="text-secondary">
                Setelah melakukan pembayaran, unggah foto bukti pembayaran kamu.
            </p>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden"
                       name="token_pembayaran"
                       value="<?= htmlspecialchars($_SESSION['token_pembayaran']); ?>">

                <div class="area-upload mb-3">

                    <i class="bi bi-cloud-arrow-up judul-halaman"
                       style="font-size: 40px;"></i>

                    <p class="mt-2 mb-1">
                        Pilih foto bukti pembayaran
                    </p>

                    <small class="text-secondary">
                        JPG, PNG, atau WEBP. Maksimal 3 MB.
                    </small>

                    <input type="file"
                           name="bukti_pembayaran"
                           class="form-control mt-3"
                           accept=".jpg,.jpeg,.png,.webp"
                           required>

                </div>

                <button type="submit"
                        name="kirim_bukti"
                        class="btn btn-mellune w-100">

                    <i class="bi bi-send"></i>
                    Kirim Bukti Pembayaran

                </button>

            </form>

        <?php } elseif ($status_bayar == 'menunggu verifikasi') { ?>

            <div class="alert alert-info">
                Bukti pembayaran sudah dikirim dan sedang diperiksa oleh pemilik toko.
            </div>

            <?php if (!empty($data_pembayaran['bukti_pembayaran'])) { ?>

                <p class="text-secondary">
                    Bukti pembayaran yang dikirim:
                </p>

                <img src="uploads/pembayaran/<?= htmlspecialchars($data_pembayaran['bukti_pembayaran']); ?>"
                     alt="Bukti Pembayaran"
                     class="foto-bukti">

            <?php } ?>

        <?php } elseif ($status_bayar == 'berhasil') { ?>

            <div class="alert alert-success">
                Pembayaran kamu sudah berhasil dikonfirmasi.
            </div>

        <?php } else { ?>

            <div class="alert alert-warning">
                Pembayaran berstatus
                <?= htmlspecialchars($status_bayar); ?>.
                Silakan hubungi pemilik toko jika membutuhkan bantuan.
            </div>

        <?php } ?>

    </div>

</div>
<?php } ?>

            </div>

        </div>

    </div>

    <!-- AdminLTE JS -->
    <script src="../assets/js/adminlte.min.js"></script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>