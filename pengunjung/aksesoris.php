<?php
    session_start();

    // Koneksi database
    include __DIR__ . '/../config.php';

    $db = new Database();
    $conn = $db->getConnection();

    // Mengambil kata pencarian
    $pencarian = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';

    // Mengambil kategori
    $kategori = isset($_GET['kategori']) && is_string($_GET['kategori']) ? $_GET['kategori'] : '';

// Mengambil daftar kategori aksesori
$query_kategori = $conn->query("
    SELECT * FROM kategori
    WHERE nama_kategori IN (
        'Aksesori Lucu',
        'Kartu Ucapan',
        'Jepit Rambut',
        'Bando Lucu',
        'Gantungan Kunci',
        'Stiker Lucu',
        'Boneka Mini'
    )
    ORDER BY nama_kategori ASC
");

    $data_kategori = $query_kategori->fetchAll(PDO::FETCH_ASSOC);

// Mengambil data produk aksesori
$sql_produk = "
    SELECT produk.*, kategori.nama_kategori
    FROM produk
    JOIN kategori ON produk.id_kategori = kategori.id_kategori
    WHERE produk.status_produk = 'aktif'
    AND kategori.nama_kategori IN (
        'Aksesori Lucu',
        'Kartu Ucapan',
        'Jepit Rambut',
        'Bando Lucu',
        'Gantungan Kunci',
        'Stiker Lucu',
        'Boneka Mini'
    )
";
    $parameter = [];

    // Filter pencarian produk
    if ($pencarian != '') {
        $sql_produk .= "
            AND (
                produk.nama_produk LIKE ?
                OR produk.deskripsi LIKE ?
            )
        ";

        $parameter[] = "%$pencarian%";
        $parameter[] = "%$pencarian%";
    }

    // Filter kategori produk
    if ($kategori != '') {
        $sql_produk .= " AND kategori.nama_kategori = ?";
        $parameter[] = $kategori;
    }

    $sql_produk .= " ORDER BY produk.id_produk DESC";

    $query_produk = $conn->prepare($sql_produk);
    $query_produk->execute($parameter);

    $data_produk = $query_produk->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koleksi Aksesori | Mellune</title>

    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="../assets/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background-color: #faf8fc;
            color: #51445f;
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
            text-decoration: none;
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

        .header-aksesoris {
            background: linear-gradient(120deg, #f3e8f8, #eadcf3);
            padding: 55px 20px;
            text-align: center;
        }

        .header-aksesoris h1 {
            color: #79549b;
            font-weight: bold;
            margin-bottom: 12px;
        }

        .container-produk {
            max-width: 1200px;
            margin: auto;
            padding: 40px 20px;
        }

        .judul-bagian {
            color: #79549b;
            font-weight: bold;
        }

        .filter-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        }

        .form-control,
        .form-select {
            border-radius: 8px;
            border-color: #e5d9ed;
        }

        .btn-cari {
            background: #9270b0;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 9px 20px;
        }

        .btn-cari:hover {
            background: #795a99;
            color: white;
        }

        .card-produk {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            height: 100%;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
            transition: 0.3s;
        }

        .card-produk:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 18px rgba(146, 112, 176, 0.15);
        }

        .foto-produk {
            width: 100%;
            height: 230px;
            object-fit: cover;
            background: #f3eaf7;
        }

        .isi-produk {
            padding: 17px;
        }

        .kategori-produk {
            color: #9270b0;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .nama-produk {
            color: #51445f;
            font-weight: bold;
            font-size: 17px;
            min-height: 42px;
        }

        .harga-produk {
            color: #9270b0;
            font-size: 18px;
            font-weight: bold;
        }

        .harga-lama {
            color: #999;
            font-size: 13px;
            text-decoration: line-through;
        }

        .badge-diskon {
            background: #f7d9e8;
            color: #a34f7c;
            padding: 5px 9px;
            border-radius: 6px;
            font-size: 12px;
        }

        .btn-detail {
            display: block;
            text-align: center;
            background: #9270b0;
            color: white;
            padding: 9px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 12px;
        }

        .btn-detail:hover {
            background: #795a99;
            color: white;
        }

        .produk-kosong {
            background: white;
            padding: 50px 20px;
            border-radius: 15px;
            text-align: center;
        }

        .produk-kosong i {
            font-size: 45px;
            color: #b69acb;
        }

        footer {
            background: #f0e8f5;
            color: #79549b;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }

        @media (max-width: 576px) {
            .foto-produk {
                height: 180px;
            }

            .nama-produk {
                font-size: 15px;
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
            <a href="aksesoris.php" class="active">Aksesori</a>
            <a href="pengenalan_custom.php">Buket Custom</a>
        </div>

    </nav>

    <!-- Header Aksesori -->
    <section class="header-aksesoris">

        <h1>Koleksi Aksesori Mellune</h1>

        <p class="mb-0">
            Lengkapi hadiah spesialmu dengan aksesori lucu dan kartu ucapan.
        </p>

    </section>

    <!-- Daftar Produk -->
    <div class="container-produk">

        <div class="text-center mb-4">
            <h3 class="judul-bagian">Temukan Aksesori Favoritmu</h3>
            <p>Berbagai aksesori dan kartu ucapan untuk melengkapi hadiahmu.</p>
        </div>

        <!-- Pencarian dan Filter -->
        <div class="filter-box">

            <form method="GET">

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Cari Produk</label>

                        <input type="text" name="cari" class="form-control"
                            placeholder="Cari aksesori..."
                            value="<?= htmlspecialchars($pencarian); ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Kategori Aksesori</label>

                        <select name="kategori" class="form-select">

                            <option value="">Semua Aksesori</option>

                            <?php foreach ($data_kategori as $kat) : ?>

                                <option value="<?= htmlspecialchars($kat['nama_kategori']); ?>"
                                    <?= $kategori == $kat['nama_kategori'] ? 'selected' : ''; ?>>

                                    <?= htmlspecialchars($kat['nama_kategori']); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-2 d-flex align-items-end">

                        <button type="submit" class="btn-cari w-100">
                            <i class="bi bi-search"></i> Cari
                        </button>

                    </div>

                </div>

            </form>

        </div>

        <!-- Menampilkan Produk -->
        <div class="row g-4">

            <?php if (count($data_produk) > 0) : ?>

                <?php foreach ($data_produk as $produk) : ?>

                    <?php
                        // Menghitung harga diskon
                        $harga_asli = (float) $produk['harga'];
                        $diskon_aktif = mellune_is_discount_active($produk);
                        $harga_diskon = mellune_discounted_price($produk);

                        // Mengatur foto produk
                        $foto_produk = !empty($produk['foto'])
                            ? '../assets/image/produk/' . $produk['foto']
                            : '../assets/image/logo.jpeg';

                        // Mengatur link detail produk
                        $link_detail = 'detail_produk.php?id=' . $produk['id_produk'];
                    ?>

                    <div class="col-6 col-md-4 col-lg-3">

                        <div class="card-produk">

                            <img src="<?= htmlspecialchars($foto_produk); ?>"
                                alt="<?= htmlspecialchars($produk['nama_produk']); ?>"
                                class="foto-produk">

                            <div class="isi-produk">

                                <div class="kategori-produk">
                                    <?= htmlspecialchars($produk['nama_kategori']); ?>
                                </div>

                                <h5 class="nama-produk">
                                    <?= htmlspecialchars($produk['nama_produk']); ?>
                                </h5>

                                <?php if ($diskon_aktif) : ?>

                                    <span class="badge-diskon">
                                        Diskon <?= (int) $produk['diskon']; ?>%
                                    </span>

                                    <div class="harga-lama mt-2">
                                        Rp<?= number_format($harga_asli, 0, ',', '.'); ?>
                                    </div>

                                    <div class="harga-produk">
                                        Rp<?= number_format($harga_diskon, 0, ',', '.'); ?>
                                    </div>

                                <?php else : ?>

                                    <div class="harga-produk mt-3">
                                        Rp<?= number_format($harga_asli, 0, ',', '.'); ?>
                                    </div>

                                <?php endif; ?>

                                <a href="<?= htmlspecialchars($link_detail); ?>"
                                    class="btn-detail">
                                    Lihat Detail <i class="bi bi-arrow-right"></i>
                                </a>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else : ?>

                <div class="col-12">

                    <div class="produk-kosong">

                        <i class="bi bi-gift"></i>

                        <h5 class="mt-3">Produk Aksesori Belum Tersedia</h5>

                        <p class="text-muted">
                            Maaf, belum ada produk yang sesuai dengan pencarianmu.
                        </p>

                        <a href="aksesoris.php" class="btn-cari text-decoration-none">
                            Lihat Semua Aksesori
                        </a>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>
