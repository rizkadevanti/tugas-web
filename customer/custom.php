<?php
    include '../config.php';

    mellune_require_role('pelanggan');

    $db = new Database();
    $conn = $db->getConnection();

    $id_user = $_SESSION['id_user'];

    // Mengambil ID produk Buket Custom
    $id_produk = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    $query_produk = $conn->prepare("
        SELECT produk.*, kategori.nama_kategori
        FROM produk
        JOIN kategori ON produk.id_kategori = kategori.id_kategori
        WHERE produk.id_produk = ?
        AND kategori.nama_kategori = 'Buket Custom'
        AND produk.status_produk = 'aktif'
    ");
    $query_produk->execute([$id_produk]);
    $produk = $query_produk->fetch(PDO::FETCH_ASSOC);

    // Memeriksa produk Buket Custom
    if (!$produk) {
        echo "<script>
            alert('Produk Buket Custom tidak ditemukan!');
            window.location = 'index.php';
        </script>";
        exit;
    }

    // Mengambil data bunga custom yang aktif
    $query_bunga = $conn->query("
        SELECT * FROM bunga_custom
        WHERE status = 'aktif'
        ORDER BY tipe_buket ASC, nama_bunga ASC
    ");

    $data_bunga = $query_bunga->fetchAll(PDO::FETCH_ASSOC);

    // Mengelompokkan bunga berdasarkan tipe buket
    $daftar_bunga = [];

    foreach ($data_bunga as $bunga) {
        $daftar_bunga[$bunga['tipe_buket']][] = [
            'id_bunga' => $bunga['id_bunga'],
            'nama_bunga' => $bunga['nama_bunga'],
            'harga' => (float) $bunga['harga']
        ];
    }

    // Harga kertas
    $harga_kertas = 5000;

    // Harga ukuran
    $harga_ukuran = [
        'Kecil' => 10000,
        'Sedang' => 20000,
        'Besar' => 30000
    ];

    // Harga dekorasi
    $harga_dekorasi = [
        'Tidak ada' => 0,
        'Pita' => 5000,
        'Boneka kecil' => 10000,
        'Pita dan boneka kecil' => 15000
    ];

    // Menyimpan pesanan Buket Custom
    if (isset($_POST['lanjut_checkout'])) {

        $tipe_buket = trim($_POST['tipe_buket'] ?? '');
        $id_bunga = (int) ($_POST['id_bunga'] ?? 0);
        $jumlah_bunga = (int) ($_POST['jumlah_bunga'] ?? 0);
        $jenis_kertas = trim($_POST['jenis_kertas'] ?? '');
        $ukuran = trim($_POST['ukuran'] ?? '');
        $dekorasi_tambahan = trim($_POST['dekorasi_tambahan'] ?? '');
        $catatan_custom = trim($_POST['catatan_custom'] ?? '');

        // Mengambil harga bunga dari database
        $query_pilih_bunga = $conn->prepare("
            SELECT * FROM bunga_custom
            WHERE id_bunga = ?
            AND tipe_buket = ?
            AND status = 'aktif'
        ");
        $query_pilih_bunga->execute([$id_bunga, $tipe_buket]);
        $data_pilih_bunga = $query_pilih_bunga->fetch(PDO::FETCH_ASSOC);

        // Memeriksa pilihan Buket Custom
        if (
            !$data_pilih_bunga ||
            $jumlah_bunga < 1 ||
            $jumlah_bunga > 100 ||
            !isset($harga_ukuran[$ukuran]) ||
            !isset($harga_dekorasi[$dekorasi_tambahan]) ||
            !in_array($jenis_kertas, ['Kraft', 'Korea', 'Jaring']) ||
            !in_array($tipe_buket, ['Bunga Asli', 'Bunga Kawat', 'Bunga Pita'])
        ) {
            echo "<script>
                alert('Pilihan Buket Custom tidak valid atau bunga sudah tidak tersedia!');
                window.history.back();
            </script>";
            exit;
        }

        $jenis_bunga = $data_pilih_bunga['nama_bunga'];
        $harga_bunga = (float) $data_pilih_bunga['harga'];

        // Menghitung harga custom
        $harga_custom =
            ($harga_bunga * $jumlah_bunga) +
            $harga_kertas +
            $harga_ukuran[$ukuran] +
            $harga_dekorasi[$dekorasi_tambahan];

        // Upload foto referensi
        $foto_referensi = null;

        if (
            isset($_FILES['foto_referensi']) &&
            $_FILES['foto_referensi']['error'] != UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES['foto_referensi']['error'] != UPLOAD_ERR_OK) {
                echo "<script>
                    alert('Foto referensi gagal diunggah!');
                    window.history.back();
                </script>";
                exit;
            }

            $folder_upload = __DIR__ . '/uploads/referensi/';

            if (!is_dir($folder_upload)) {
                mkdir($folder_upload, 0777, true);
            }

            $nama_file = $_FILES['foto_referensi']['name'];
            $ukuran_file = $_FILES['foto_referensi']['size'];
            $tmp_file = $_FILES['foto_referensi']['tmp_name'];

            $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
            $ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'webp'];

            $info_gambar = getimagesize($tmp_file);

            // Memeriksa foto referensi
            if (
                !in_array($ekstensi, $ekstensi_diizinkan) ||
                $ukuran_file > 3 * 1024 * 1024 ||
                $info_gambar === false
            ) {
                echo "<script>
                    alert('Foto harus JPG, PNG, atau WEBP dengan ukuran maksimal 3 MB!');
                    window.history.back();
                </script>";
                exit;
            }

            // Membuat nama file baru
            $foto_referensi = time() . '_' . uniqid() . '.' . $ekstensi;

            // Memindahkan foto ke folder upload
            if (!move_uploaded_file($tmp_file, $folder_upload . $foto_referensi)) {
                echo "<script>
                    alert('Foto referensi gagal disimpan!');
                    window.history.back();
                </script>";
                exit;
            }
        }

        // Menyimpan data custom ke session
        $_SESSION['custom_checkout'] = [
            'id_produk' => $id_produk,
            'id_bunga' => $id_bunga,
            'tipe_buket' => $tipe_buket,
            'jenis_bunga' => $tipe_buket . ' - ' . $jenis_bunga,
            'nama_bunga' => $jenis_bunga,
            'jumlah_bunga' => $jumlah_bunga,
            'jenis_kertas' => $jenis_kertas,
            'ukuran' => $ukuran,
            'dekorasi_tambahan' => $dekorasi_tambahan,
            'catatan_custom' => $catatan_custom,
            'foto_referensi' => $foto_referensi,
            'harga_custom' => $harga_custom
        ];

        // Mengarahkan ke halaman checkout
        header("Location: checkout.php?mode=langsung&id_produk=" . $id_produk . "&jumlah=1");
        exit;
    }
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
        }

        .container-custom {
            max-width: 850px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.06);
        }

        .judul-custom {
            color: #9270b0;
            font-weight: bold;
        }

        .form-label {
            font-weight: 600;
        }

        .form-control,
        .form-select {
            border-radius: 8px;
        }

        .harga-box {
            background: #f5eef9;
            border-radius: 10px;
            padding: 18px;
            margin-top: 20px;
        }

        .harga-total {
            color: #9270b0;
            font-size: 25px;
            font-weight: bold;
        }

        .btn-custom {
            background: #9270b0;
            color: white;
            border: none;
            padding: 11px 25px;
            border-radius: 8px;
        }

        .btn-custom:hover {
            background: #795a99;
            color: white;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body>

    <div class="container-custom">

        <a href="index.php" class="text-decoration-none">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>

        <div class="text-center mt-3 mb-4">
            <h3 class="judul-custom">Buat Buket Custom</h3>
            <p>Atur buket sesuai keinginanmu!</p>
        </div>

        <form method="POST" enctype="multipart/form-data">

            <div class="mb-3">
                <label class="form-label">Tipe Buket</label>
                <select name="tipe_buket" id="tipe_buket" class="form-select" required>
                    <option value="">Pilih tipe buket</option>
                    <option value="Bunga Asli">Bunga Asli</option>
                    <option value="Bunga Kawat">Bunga Kawat</option>
                    <option value="Bunga Pita">Bunga Pita</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Jenis Bunga</label>
                <select name="id_bunga" id="id_bunga" class="form-select" required disabled>
                    <option value="">Pilih tipe buket terlebih dahulu</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Jumlah Bunga</label>
                <input type="number" name="jumlah_bunga" id="jumlah_bunga"
                    class="form-control" min="1" max="100" value="5" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Jenis Kertas</label>
                <select name="jenis_kertas" class="form-select" required>
                    <option value="">Pilih jenis kertas</option>
                    <option value="Kraft">Kraft</option>
                    <option value="Korea">Korea</option>
                    <option value="Jaring">Jaring</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Ukuran Buket</label>
                <select name="ukuran" id="ukuran" class="form-select" required>
                    <option value="">Pilih ukuran</option>
                    <option value="Kecil">Kecil</option>
                    <option value="Sedang">Sedang</option>
                    <option value="Besar">Besar</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Dekorasi Tambahan</label>
                <select name="dekorasi_tambahan" id="dekorasi_tambahan"
                    class="form-select" required>
                    <option value="">Pilih dekorasi</option>
                    <option value="Tidak ada">Tidak ada</option>
                    <option value="Pita">Pita</option>
                    <option value="Boneka kecil">Boneka kecil</option>
                    <option value="Pita dan boneka kecil">Pita dan boneka kecil</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Foto Referensi (Opsional)</label>
                <input type="file" name="foto_referensi" class="form-control"
                    accept=".jpg,.jpeg,.png,.webp">
                <small class="text-muted">Format JPG, PNG, WEBP maksimal 3 MB.</small>
            </div>

            <div class="mb-3">
                <label class="form-label">Catatan Tambahan</label>
                <textarea name="catatan_custom" class="form-control" rows="3"
                    placeholder="Tuliskan warna atau detail yang kamu inginkan..."></textarea>
            </div>

            <!-- Menampilkan rincian harga -->
            <div class="harga-box">

                <div class="d-flex justify-content-between">
                    <span>Harga bunga</span>
                    <span id="tampil_bunga">Rp0</span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>Harga kertas</span>
                    <span>Rp5.000</span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>Biaya ukuran</span>
                    <span id="tampil_ukuran">Rp0</span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>Biaya dekorasi</span>
                    <span id="tampil_dekorasi">Rp0</span>
                </div>

                <hr>

                <div class="d-flex justify-content-between align-items-center">
                    <strong>Total Harga</strong>
                    <span class="harga-total" id="total_harga">Rp5.000</span>
                </div>

            </div>

            <div class="d-flex justify-content-between mt-4">

                <a href="index.php" class="btn btn-light">
                    Batal
                </a>

                <button type="submit" name="lanjut_checkout" class="btn-custom">
                    Lanjut Checkout <i class="bi bi-arrow-right"></i>
                </button>

            </div>

        </form>

    </div>

    <script>
        // Mengambil data bunga dari database
        const daftarBunga = <?php echo json_encode($daftar_bunga); ?>;

        // Harga kertas
        const hargaKertas = 5000;

        // Harga ukuran
        const hargaUkuran = {
            'Kecil': 10000,
            'Sedang': 20000,
            'Besar': 30000
        };

        // Harga dekorasi
        const hargaDekorasi = {
            'Tidak ada': 0,
            'Pita': 5000,
            'Boneka kecil': 10000,
            'Pita dan boneka kecil': 15000
        };

        // Mengubah format harga ke Rupiah
        function formatRupiah(angka) {
            return 'Rp' + angka.toLocaleString('id-ID');
        }

        // Menampilkan pilihan bunga berdasarkan tipe buket
        function tampilkanBunga() {

            const tipe = document.getElementById('tipe_buket').value;
            const pilihanBunga = document.getElementById('id_bunga');

            pilihanBunga.innerHTML = '<option value="">Pilih jenis bunga</option>';

            pilihanBunga.disabled = true;

            if (daftarBunga[tipe] && daftarBunga[tipe].length > 0) {

                daftarBunga[tipe].forEach(function(bunga) {

                    const option = document.createElement('option');

                    option.value = bunga.id_bunga;
                    option.textContent = bunga.nama_bunga + ' - ' + formatRupiah(bunga.harga);
                    option.dataset.harga = bunga.harga;

                    pilihanBunga.appendChild(option);
                });

                pilihanBunga.disabled = false;

            } else if (tipe != '') {

                pilihanBunga.innerHTML = '<option value="">Belum ada bunga tersedia</option>';
            }

            hitungTotal();
        }

        // Menghitung harga Buket Custom
        function hitungTotal() {

            const jumlah = parseInt(document.getElementById('jumlah_bunga').value) || 0;
            const pilihanBunga = document.getElementById('id_bunga');
            const bungaTerpilih = pilihanBunga.options[pilihanBunga.selectedIndex];

            const hargaBunga = bungaTerpilih && bungaTerpilih.dataset.harga
                ? parseFloat(bungaTerpilih.dataset.harga)
                : 0;

            const ukuran = document.getElementById('ukuran').value;
            const dekorasi = document.getElementById('dekorasi_tambahan').value;

            const totalBunga = jumlah * hargaBunga;
            const totalUkuran = hargaUkuran[ukuran] || 0;
            const totalDekorasi = hargaDekorasi[dekorasi] || 0;

            const total = totalBunga + hargaKertas + totalUkuran + totalDekorasi;

            document.getElementById('tampil_bunga').textContent = formatRupiah(totalBunga);
            document.getElementById('tampil_ukuran').textContent = formatRupiah(totalUkuran);
            document.getElementById('tampil_dekorasi').textContent = formatRupiah(totalDekorasi);
            document.getElementById('total_harga').textContent = formatRupiah(total);
        }

        // Memperbarui pilihan bunga ketika tipe berubah
        document.getElementById('tipe_buket').addEventListener('change', tampilkanBunga);

        // Memperbarui harga ketika pilihan berubah
        document.getElementById('id_bunga').addEventListener('change', hitungTotal);
        document.getElementById('jumlah_bunga').addEventListener('input', hitungTotal);
        document.getElementById('ukuran').addEventListener('change', hitungTotal);
        document.getElementById('dekorasi_tambahan').addEventListener('change', hitungTotal);

        // Menghitung harga saat halaman dibuka
        hitungTotal();
    </script>

    <script src="../assets/js/mellune-ui.js"></script>
</body>
</html>
