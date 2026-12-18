<?php
    session_start();

    // Koneksi database
    include '../config.php';

    $db = new Database();
    $conn = $db->getConnection();

    // Mengambil produk Buket Custom
    $query_produk = $conn->query("
        SELECT produk.id_produk
        FROM produk
        JOIN kategori ON produk.id_kategori = kategori.id_kategori
        WHERE kategori.nama_kategori = 'Buket Custom'
        AND produk.status_produk = 'aktif'
        ORDER BY produk.id_produk DESC
        LIMIT 1
    ");

    $produk_custom = $query_produk->fetch(PDO::FETCH_ASSOC);

    $link_custom = $produk_custom
        ? '../customer/custom.php?id=' . $produk_custom['id_produk']
        : 'index.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buket Custom | Mellune</title>

    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="../assets/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background-color: #faf8fc;
            color: #51445f;
            font-family: Arial, sans-serif;
        }

        .navbar-custom {
            background: white;
            padding: 15px 6%;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        }

        .logo-mellune {
            color: #9270b0;
            font-size: 25px;
            font-weight: bold;
        }

        .navbar-custom a {
            color: #51445f;
            text-decoration: none;
            font-weight: 500;
        }

        .navbar-custom a:hover,
        .navbar-custom a.active {
            color: #9270b0;
        }

        .hero {
            background: linear-gradient(110deg, #f3e8f8, #eadcf3);
            padding: 75px 8%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 30px;
        }

        .hero-content {
            max-width: 520px;
        }

        .hero-label {
            display: inline-block;
            background: white;
            color: #9270b0;
            padding: 8px 18px;
            border-radius: 30px;
            margin-bottom: 15px;
        }

        .hero h1 {
            color: #79549b;
            font-size: 48px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .hero p {
            font-size: 17px;
            line-height: 1.7;
        }

        .hero img {
            width: 45%;
            height: 340px;
            object-fit: cover;
            border-radius: 25px;
        }

        .btn-custom {
            display: inline-block;
            background: #9270b0;
            color: white !important;
            padding: 12px 25px;
            border-radius: 10px;
            text-decoration: none;
            margin-top: 15px;
            transition: 0.3s;
        }

        .btn-custom:hover {
            background: #795a99;
            color: white;
        }

        .bagian {
            padding: 55px 6%;
        }

        .judul-bagian {
            text-align: center;
            color: #79549b;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .deskripsi-bagian {
            text-align: center;
            color: #81738b;
            margin-bottom: 35px;
        }

        .card-buket {
            background: white;
            border-radius: 18px;
            overflow: hidden;
            height: 100%;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
        }

        .card-buket img {
            width: 100%;
            height: 210px;
            object-fit: cover;
        }

        .card-buket .isi-card {
            padding: 20px;
        }

        .card-buket h5 {
            color: #79549b;
            font-weight: bold;
        }

        .galeri-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            height: 100%;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
        }

        .galeri-card img {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }

        .galeri-card h6 {
            text-align: center;
            color: #79549b;
            font-weight: bold;
            padding: 15px 5px;
            margin: 0;
        }

        .tutorial-card {
            display: flex;
            align-items: center;
            gap: 18px;
            background: white;
            padding: 17px;
            border-radius: 13px;
            margin-bottom: 12px;
            border: 1px solid #eee4f4;
        }

        .nomor-tutorial {
            min-width: 45px;
            height: 45px;
            background: #f0e5f7;
            color: #9270b0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }

        .tutorial-card h6 {
            color: #79549b;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .informasi-box {
            background: #f1e6f8;
            padding: 30px;
            border-radius: 18px;
            height: 100%;
        }

        .informasi-box h5 {
            color: #79549b;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .informasi-box p {
            margin-bottom: 15px;
        }

        .penutup {
            margin: 20px 6% 50px;
            padding: 45px 25px;
            text-align: center;
            background: linear-gradient(120deg, #f3e7f8, #eadcf3);
            border-radius: 20px;
        }

        .penutup h2 {
            color: #79549b;
            font-weight: bold;
        }

        footer {
            background: #f0e8f5;
            color: #79549b;
            text-align: center;
            padding: 20px;
        }

        @media (max-width: 768px) {
            .hero {
                flex-direction: column;
                padding: 45px 6%;
            }

            .hero h1 {
                font-size: 36px;
            }

            .hero img {
                width: 100%;
                height: 250px;
            }

            .navbar-custom {
                padding: 12px 5%;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body>

    <!-- Navbar -->
    <nav class="navbar-custom d-flex justify-content-between align-items-center flex-wrap">
        <a href="index.php" class="logo-mellune">
            <i class="bi bi-flower1"></i> Mellune
        </a>

        <div class="d-flex gap-4 flex-wrap mt-2 mt-md-0">
            <a href="index.php">Beranda</a>
            <a href="buket.php">Buket</a>
            <a href="aksesoris.php">Aksesori</a>
            <a href="pengenalan_custom.php" class="active">Buket Custom</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">

        <div class="hero-content">
            <span class="hero-label">Buket Custom Mellune ♡</span>

            <h1>Create Your Own Bouquet</h1>

            <p>
                Buat buket spesial sesuai selera dan kreativitasmu
                bersama Mellune. Pilih bunga, tentukan ukuran,
                dan tambahkan dekorasi favoritmu!
            </p>

            <button type="button" class="btn-custom" onclick="peringatanLogin()">
    Mulai Buat Buket <i class="bi bi-arrow-right"></i>
</button>
        </div>

        <img src="../assets/image/galeri_custom/hero_custom.jpeg"
            alt="Buket Custom Mellune">

    </section>

    <!-- Jenis Buket -->
    <section class="bagian">

        <h2 class="judul-bagian">Kenali Jenis Buket Custom</h2>

        <p class="deskripsi-bagian">
            Pilih jenis buket yang sesuai dengan preferensimu.
        </p>

        <div class="row g-4">

            <div class="col-md-4">
                <div class="card-buket">
                    <img src="../assets/image/galeri_custom/bunga_asli.jpeg"
                        alt="Bunga Asli">

                    <div class="isi-card">
                        <h5><i class="bi bi-flower2"></i> Bunga Asli</h5>
                        <p>
                            Buket menggunakan bunga segar dengan pilihan
                            Mawar, Tulip, dan Daisy.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card-buket">
                    <img src="../assets/image/galeri_custom/bunga_kawat.jpeg"
                        alt="Bunga Kawat">

                    <div class="isi-card">
                        <h5><i class="bi bi-flower1"></i> Bunga Kawat</h5>
                        <p>
                            Buket bunga handmade dari kawat bulu
                            dengan pilihan Mawar, Tulip, dan Daisy.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card-buket">
                    <img src="../assets/image/galeri_custom/bunga_pita.jpeg"
                        alt="Bunga Pita">

                    <div class="isi-card">
                        <h5><i class="bi bi-gift"></i> Bunga Pita</h5>
                        <p>
                            Buket bunga handmade dari pita dengan
                            pilihan Mawar, Tulip, dan Daisy.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- Galeri Inspirasi -->
    <section class="bagian" style="background-color: #f6eff9;">

        <h2 class="judul-bagian">Galeri Inspirasi Buket Custom</h2>

        <p class="deskripsi-bagian">
            Temukan inspirasi buket impianmu di sini!
        </p>

        <div class="row g-4">

            <div class="col-6 col-md-3">
                <div class="galeri-card">
                    <img src="../assets/image/galeri_custom/pink.jpeg"
                        alt="Sweet Pink Bouquet">

                    <h6>Sweet Pink Bouquet</h6>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="galeri-card">
                    <img src="../assets/image/galeri_custom/tulip.jpeg"
                        alt="Sunny Tulip Bouquet">

                    <h6>Sunny Tulip Bouquet</h6>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="galeri-card">
                    <img src="../assets/image/galeri_custom/daisy.jpeg"
                        alt="Daisy Handmade">

                    <h6>Daisy Handmade</h6>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="galeri-card">
                    <img src="../assets/image/galeri_custom/bloom.jpeg"
                        alt="Ribbon Bloom">

                    <h6>Ribbon Bloom</h6>
                </div>
            </div>

        </div>
    </section>

    <!-- Tutorial dan Informasi -->
    <section class="bagian">

        <div class="row g-4">

            <div class="col-lg-6">

                <h2 class="judul-bagian text-start mb-4">
                    <i class="bi bi-clipboard-check"></i>
                    Bagaimana Cara Memesan?
                </h2>

                <div class="tutorial-card">
                    <div class="nomor-tutorial">01</div>
                    <div>
                        <h6>Pilih Jenis Bunga</h6>
                        <p class="mb-0">
                            Pilih bunga asli, bunga kawat, atau bunga pita.
                        </p>
                    </div>
                </div>

                <div class="tutorial-card">
                    <div class="nomor-tutorial">02</div>
                    <div>
                        <h6>Tentukan Jumlah Bunga</h6>
                        <p class="mb-0">
                            Atur jumlah bunga sesuai keinginan.
                        </p>
                    </div>
                </div>

                <div class="tutorial-card">
                    <div class="nomor-tutorial">03</div>
                    <div>
                        <h6>Pilih Tampilan Buket</h6>
                        <p class="mb-0">
                            Tentukan kertas, ukuran, dan dekorasi.
                        </p>
                    </div>
                </div>

                <div class="tutorial-card">
                    <div class="nomor-tutorial">04</div>
                    <div>
                        <h6>Tambahkan Referensi</h6>
                        <p class="mb-0">
                            Unggah foto inspirasi dan tuliskan catatan tambahan jika ada.
                        </p>
                    </div>
                </div>

                <div class="tutorial-card">
                    <div class="nomor-tutorial">05</div>
                    <div>
                        <h6>Lanjutkan Checkout</h6>
                        <p class="mb-0">
                            Periksa rincian pesanan dan lakukan pembayaran.
                        </p>
                    </div>
                </div>

            </div>

            <div class="col-lg-6">

                <div class="informasi-box">

                    <h5>
                        <i class="bi bi-info-circle"></i>
                        Informasi Penting Sebelum Memesan
                    </h5>

                    <p>
                        <i class="bi bi-check-circle-fill text-success"></i>
                        Harga menyesuaikan pilihan bunga dan jumlahnya.
                    </p>

                    <p>
                        <i class="bi bi-check-circle-fill text-success"></i>
                        Biaya tambahan bergantung pada ukuran dan dekorasi yang dipilih.
                    </p>

                    <p>
                        <i class="bi bi-check-circle-fill text-success"></i>
                        Foto referensi bersifat opsional.
                    </p>

                    <p>
                        <i class="bi bi-check-circle-fill text-success"></i>
                        Pesanan akan diproses setelah pembayaran dikonfirmasi.
                    </p>

                </div>

            </div>

        </div>
    </section>

    <!-- Penutup -->
    <section class="penutup">

        <h2>Your Bouquet, Your Story.</h2>

        <p>
            Wujudkan buket impianmu bersama Mellune.
        </p>

        <button type="button" class="btn-custom" onclick="peringatanLogin()">
    Mulai Buat Buket <i class="bi bi-arrow-right"></i>
</button>

    </section>

    <!-- Footer -->
    <footer>
        <p class="mb-0">
            &copy; <?= date('Y'); ?> Mellune | Bouquet & Accessories
        </p>
    </footer>
<script>
    function peringatanLogin() {
        alert('Silakan login terlebih dahulu untuk melakukan transaksi.');
    }
</script>
    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>
