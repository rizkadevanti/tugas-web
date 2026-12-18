<?php
include '../config.php';

mellune_require_role('pelanggan');

$db = new Database();
$conn = $db->getConnection();

$id_user = $_SESSION['id_user'];

$pesan_error = '';
$data_produk = [];
$data_alamat = [];
$total_harga = 0;
$mode_checkout = '';
$id_produk_langsung = 0;
$jumlah_langsung = 1;
$id_alamat = 0;
$alamat_terpilih = null;
$berhasil = false;
$kode_pesanan_berhasil = '';
$kode_referensi_berhasil = '';
$id_pesanan_berhasil = 0;
$bukti_pembayaran_berhasil = '';
$metode_pembayaran = 'QRIS';


// Menghitung harga produk setelah diskon
function hitungHargaDiskon($produk)
{
    return mellune_discounted_price($produk);
}


// Menghitung harga Buket Custom dari database bunga_custom
function hitungHargaCustom($conn, $custom)
{
    $harga_kertas = 5000;

    $harga_ukuran = [
        'Kecil' => 10000,
        'Sedang' => 20000,
        'Besar' => 30000
    ];

    $harga_dekorasi = [
        'Tidak ada' => 0,
        'Pita' => 5000,
        'Boneka kecil' => 10000,
        'Pita dan boneka kecil' => 15000
    ];

    $id_bunga = (int) ($custom['id_bunga'] ?? 0);
    $tipe_buket = trim($custom['tipe_buket'] ?? '');
    $nama_bunga = trim($custom['nama_bunga'] ?? '');
    $jenis_bunga = trim($custom['jenis_bunga'] ?? '');
    $jumlah_bunga = (int) ($custom['jumlah_bunga'] ?? 0);
    $jenis_kertas = trim($custom['jenis_kertas'] ?? '');
    $ukuran = trim($custom['ukuran'] ?? '');
    $dekorasi = trim($custom['dekorasi_tambahan'] ?? 'Tidak ada');

    if ($dekorasi === '') {
        $dekorasi = 'Tidak ada';
    }

    if (
        $jumlah_bunga < 1 ||
        $jumlah_bunga > 100 ||
        !in_array($jenis_kertas, ['Kraft', 'Korea', 'Jaring'], true) ||
        !isset($harga_ukuran[$ukuran]) ||
        !isset($harga_dekorasi[$dekorasi])
    ) {
        throw new Exception("Data Buket Custom tidak valid.");
    }

    $data_bunga = null;

    if ($id_bunga > 0) {
        $stmt_bunga = $conn->prepare("
            SELECT id_bunga, nama_bunga, tipe_buket, harga
            FROM bunga_custom
            WHERE id_bunga = ? AND status = 'aktif'
            LIMIT 1
        ");
        $stmt_bunga->execute([$id_bunga]);
        $data_bunga = $stmt_bunga->fetch(PDO::FETCH_ASSOC);
    } elseif ($tipe_buket !== '' && $nama_bunga !== '') {
        $stmt_bunga = $conn->prepare("
            SELECT id_bunga, nama_bunga, tipe_buket, harga
            FROM bunga_custom
            WHERE tipe_buket = ? AND nama_bunga = ? AND status = 'aktif'
            LIMIT 1
        ");
        $stmt_bunga->execute([$tipe_buket, $nama_bunga]);
        $data_bunga = $stmt_bunga->fetch(PDO::FETCH_ASSOC);
    } elseif ($jenis_bunga !== '' && strpos($jenis_bunga, ' - ') !== false) {
        [$parsed_tipe, $parsed_nama] = array_map('trim', explode(' - ', $jenis_bunga, 2));
        $stmt_bunga = $conn->prepare("
            SELECT id_bunga, nama_bunga, tipe_buket, harga
            FROM bunga_custom
            WHERE tipe_buket = ? AND nama_bunga = ? AND status = 'aktif'
            LIMIT 1
        ");
        $stmt_bunga->execute([$parsed_tipe, $parsed_nama]);
        $data_bunga = $stmt_bunga->fetch(PDO::FETCH_ASSOC);
    }

    if (!$data_bunga) {
        throw new Exception("Jenis bunga custom tidak valid atau sudah tidak tersedia.");
    }

    return ((float) $data_bunga['harga'] * $jumlah_bunga) +
        $harga_kertas +
        $harga_ukuran[$ukuran] +
        $harga_dekorasi[$dekorasi];
}


// Mengambil produk berdasarkan mode checkout
function ambilProdukCheckout($conn, $id_user, $mode_checkout, $selected, $id_produk_langsung, $jumlah_langsung, $lock = false)
{
    if ($mode_checkout == 'langsung') {

        $query = "
            SELECT
                p.id_produk,
                p.nama_produk,
                p.foto,
                p.harga,
                p.stok,
                p.diskon,
                p.status_produk,
                p.tanggal_mulai_diskon,
                p.tanggal_akhir_diskon,
                k.nama_kategori
            FROM produk p
            JOIN kategori k ON p.id_kategori = k.id_kategori
            WHERE p.id_produk = ?
        ";

        if ($lock) {
            $query .= " FOR UPDATE";
        }

        $stmt = $conn->prepare($query);
        $stmt->execute([$id_produk_langsung]);

        $produk = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produk) {
            return [];
        }

        if ($produk['nama_kategori'] == 'Buket Custom') {

            if (
                empty($_SESSION['custom_checkout']) ||
                (int) $_SESSION['custom_checkout']['id_produk'] != $id_produk_langsung
            ) {
                return [];
            }

            $data_custom = $_SESSION['custom_checkout'];

            $produk['jenis_bunga'] = $data_custom['jenis_bunga'] ?? null;
            $produk['jumlah_bunga'] = $data_custom['jumlah_bunga'] ?? null;
            $produk['jenis_kertas'] = $data_custom['jenis_kertas'] ?? null;
            $produk['ukuran'] = $data_custom['ukuran'] ?? null;
            $produk['dekorasi_tambahan'] = $data_custom['dekorasi_tambahan'] ?? null;
            $produk['catatan_custom'] = $data_custom['catatan_custom'] ?? null;
            $produk['foto_referensi'] = $data_custom['foto_referensi'] ?? null;

            $harga_custom = hitungHargaCustom($conn, $data_custom);

            $produk['harga'] = $harga_custom;
            $produk['diskon'] = 0;
            $produk['tanggal_mulai_diskon'] = null;
            $produk['tanggal_akhir_diskon'] = null;
            $produk['harga_custom'] = $harga_custom;

        } else {

            $produk['jenis_bunga'] = null;
            $produk['jumlah_bunga'] = null;
            $produk['jenis_kertas'] = null;
            $produk['ukuran'] = null;
            $produk['dekorasi_tambahan'] = null;
            $produk['catatan_custom'] = null;
            $produk['foto_referensi'] = null;
            $produk['harga_custom'] = null;
        }

        $produk['jumlah'] = $jumlah_langsung;

        return [$produk];

    } elseif ($mode_checkout == 'keranjang') {

        if (empty($selected)) {
            return [];
        }

        $placeholder = implode(',', array_fill(0, count($selected), '?'));

        $query = "
            SELECT
                k.id_keranjang,
                k.jumlah,
                p.id_produk,
                p.nama_produk,
                p.foto,
                p.harga,
                p.stok,
                p.diskon,
                p.status_produk,
                p.tanggal_mulai_diskon,
                p.tanggal_akhir_diskon
            FROM keranjang k
            INNER JOIN produk p ON k.id_produk = p.id_produk
            WHERE k.id_user = ?
            AND k.id_keranjang IN ($placeholder)
        ";

        if ($lock) {
            $query .= " FOR UPDATE";
        }

        $stmt = $conn->prepare($query);

        $params = array_merge([$id_user], $selected);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    return [];
}


// Mengambil pilihan produk dari halaman sebelumnya
$selected = [];

if (isset($_POST['selected']) && is_array($_POST['selected'])) {

    $selected = array_values(array_unique(array_filter(
        array_map('intval', $_POST['selected']),
        function ($id) {
            return $id > 0;
        }
    )));
}


// Menentukan mode checkout
if (isset($_POST['mode_checkout'])) {

    $mode_checkout = $_POST['mode_checkout'];

} elseif (isset($_POST['beli_sekarang'])) {

    $mode_checkout = 'langsung';

    $id_produk_langsung = (int) ($_POST['id_produk'] ?? 0);

    $jumlah_langsung = (int) ($_POST['jumlah'] ?? 1);

} elseif (!empty($selected)) {

    $mode_checkout = 'keranjang';

} elseif (
    isset($_GET['mode']) &&
    $_GET['mode'] == 'langsung'
) {

    $mode_checkout = 'langsung';

    $id_produk_langsung = (int) ($_GET['id_produk'] ?? 0);

    $jumlah_langsung = (int) ($_GET['jumlah'] ?? 1);
}


// Mengambil kembali data produk dari form
if ($mode_checkout == 'langsung') {

    $id_produk_langsung = (int) (
        $_POST['id_produk'] ?? $id_produk_langsung
    );

    $jumlah_langsung = (int) (
        $_POST['jumlah'] ?? $jumlah_langsung
    );

    if ($jumlah_langsung < 1) {
        $jumlah_langsung = 1;
    }
}


// Mengambil daftar alamat milik pelanggan
$query_alamat = "
    SELECT *
    FROM alamat
    WHERE id_user = ?
    ORDER BY alamat_utama DESC, id_alamat DESC
";

$stmt_alamat = $conn->prepare($query_alamat);
$stmt_alamat->execute([$id_user]);

$data_alamat = $stmt_alamat->fetchAll(PDO::FETCH_ASSOC);


// Memilih alamat utama secara otomatis
if (!empty($data_alamat)) {

    $alamat_terpilih = $data_alamat[0];

    $id_alamat = (int) $alamat_terpilih['id_alamat'];
}


// Mempertahankan alamat yang dipilih
if (isset($_POST['id_alamat'])) {

    $id_alamat_post = (int) $_POST['id_alamat'];

    foreach ($data_alamat as $alamat) {

        if ((int) $alamat['id_alamat'] == $id_alamat_post) {

            $alamat_terpilih = $alamat;
            $id_alamat = $id_alamat_post;

            break;
        }
    }
}


// Mengambil metode pembayaran yang dipilih
if (isset($_POST['metode_pembayaran'])) {

    $metode_pembayaran = $_POST['metode_pembayaran'];
}


// Memproses upload bukti pembayaran
$id_pesanan_upload_view = 0;

if (isset($_POST['unggah_bukti'])) {

    $id_pesanan_upload = (int) ($_POST['id_pesanan'] ?? 0);
    $id_pesanan_upload_view = $id_pesanan_upload;

    try {

        $query_cek_pembayaran = "
            SELECT
                p.id_pembayaran,
                p.id_pesanan,
                p.metode_pembayaran,
                p.status_pembayaran,
                p.bukti_pembayaran,
                ps.status_pesanan
            FROM pembayaran p
            INNER JOIN pesanan ps ON p.id_pesanan = ps.id_pesanan
            WHERE p.id_pesanan = ?
            AND ps.id_user = ?
            ORDER BY p.id_pembayaran DESC
            LIMIT 1
        ";

        $stmt_cek = $conn->prepare($query_cek_pembayaran);
        $stmt_cek->execute([$id_pesanan_upload, $id_user]);

        $data_pembayaran = $stmt_cek->fetch(PDO::FETCH_ASSOC);

        if (!$data_pembayaran) {
            throw new Exception("Data pembayaran tidak ditemukan.");
        }

        if ($data_pembayaran['status_pesanan'] == 'dibatalkan') {
            throw new Exception("Pesanan sudah dibatalkan.");
        }

        if ($data_pembayaran['metode_pembayaran'] == 'COD') {
            throw new Exception("Metode COD tidak memerlukan upload bukti pembayaran.");
        }

        if (!empty($data_pembayaran['bukti_pembayaran'])) {
            throw new Exception("Bukti pembayaran sudah pernah diunggah.");
        }

        if ($data_pembayaran['status_pembayaran'] != 'menunggu') {
            throw new Exception("Pembayaran tidak dapat menerima bukti lagi.");
        }

        if (
            !isset($_FILES['bukti_pembayaran']) ||
            $_FILES['bukti_pembayaran']['error'] != UPLOAD_ERR_OK
        ) {
            throw new Exception("Silakan pilih file bukti pembayaran terlebih dahulu.");
        }

        $file = $_FILES['bukti_pembayaran'];

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception("Ukuran file maksimal 5 MB.");
        }

        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        $format_diizinkan = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp'
        ];

        if (!isset($format_diizinkan[$ekstensi])) {
            throw new Exception("Format file tidak diizinkan.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime_file = $finfo->file($file['tmp_name']);

        if ($mime_file != $format_diizinkan[$ekstensi]) {
            throw new Exception("File yang diunggah bukan gambar yang valid.");
        }

        $folder_upload = __DIR__ . '/uploads/pembayaran/';

        if (!is_dir($folder_upload)) {
            mkdir($folder_upload, 0755, true);
        }

        $nama_file = 'bukti_' . $id_pesanan_upload . '_' .
            bin2hex(random_bytes(8)) . '.' . $ekstensi;

        $lokasi_file = $folder_upload . $nama_file;

        if (!move_uploaded_file($file['tmp_name'], $lokasi_file)) {
            throw new Exception("Gagal menyimpan file bukti pembayaran.");
        }

        try {

            $query_upload = "
                UPDATE pembayaran
                SET
                    bukti_pembayaran = ?,
                    status_pembayaran = 'menunggu verifikasi',
                    tanggal_pembayaran = COALESCE(tanggal_pembayaran, NOW())
                WHERE id_pembayaran = ?
            ";

            $stmt_upload = $conn->prepare($query_upload);

            $stmt_upload->execute([
                $nama_file,
                $data_pembayaran['id_pembayaran']
            ]);

        } catch (Exception $e) {

            if (file_exists($lokasi_file)) {
                unlink($lokasi_file);
            }

            throw $e;
        }

        header("Location: checkout.php?pesanan=" . $id_pesanan_upload);
        exit;

    } catch (Exception $e) {

        $pesan_error = $e->getMessage();
    }
}


// Memproses pembuatan pesanan
if (isset($_POST['buat_pesanan'])) {

    if (empty($mode_checkout) || empty($data_alamat)) {

        $pesan_error = "Produk atau alamat pengiriman belum tersedia.";

    } elseif (empty($alamat_terpilih)) {

        $pesan_error = "Silakan pilih alamat pengiriman yang benar.";

    } elseif (!in_array($metode_pembayaran, ['QRIS', 'Transfer Bank', 'COD'])) {

        $pesan_error = "Silakan pilih metode pembayaran yang benar.";

    } else {

        try {

            $conn->beginTransaction();

            // Mengambil ulang produk dan mengunci data
            $data_produk = ambilProdukCheckout(
                $conn,
                $id_user,
                $mode_checkout,
                $selected,
                $id_produk_langsung,
                $jumlah_langsung,
                true
            );

            if (
                empty($data_produk) ||
                (
                    $mode_checkout == 'keranjang' &&
                    count($data_produk) != count($selected)
                )
            ) {
                throw new Exception("Produk tidak ditemukan. Silakan ulangi checkout.");
            }

            $total_harga = 0;

            // Memeriksa status produk dan stok
            foreach ($data_produk as $produk) {

                if ($produk['status_produk'] != 'aktif') {
                    throw new Exception(
                        "Produk " . $produk['nama_produk'] . " sudah tidak tersedia."
                    );
                }

                if ((int) $produk['stok'] < (int) $produk['jumlah']) {
                    throw new Exception(
                        "Stok produk " . $produk['nama_produk'] . " tidak mencukupi."
                    );
                }

                $harga = hitungHargaDiskon($produk);

                $subtotal = $harga * (int) $produk['jumlah'];

                $total_harga += $subtotal;
            }


            // Menyusun alamat pengiriman
            $alamat_pengiriman =
                $alamat_terpilih['nama_penerima'] . ' | ' .
                $alamat_terpilih['no_hp'] . ' | ' .
                $alamat_terpilih['detail_alamat'] . ', ' .
                $alamat_terpilih['kecamatan'] . ', ' .
                $alamat_terpilih['kota'] . ', ' .
                $alamat_terpilih['provinsi'] . ' ' .
                $alamat_terpilih['kode_pos'];


            // Mengambil catatan pesanan
            $catatan = trim($_POST['catatan'] ?? '');


            // Membuat kode pesanan
            $kode_pesanan = 'MLN' . date('Ymd') .
                strtoupper(bin2hex(random_bytes(3)));

            $kode_referensi = null;

            if ($metode_pembayaran != 'COD') {

                $kode_referensi = 'PAY' . date('YmdHis') .
                    strtoupper(bin2hex(random_bytes(2)));
            }


            // Menyimpan data pesanan
            $query_pesanan = "
                INSERT INTO pesanan
                (
                    kode_pesanan,
                    id_user,
                    total_harga,
                    catatan,
                    alamat_pengiriman
                )
                VALUES (?, ?, ?, ?, ?)
            ";

            $stmt_pesanan = $conn->prepare($query_pesanan);

            $stmt_pesanan->execute([
                $kode_pesanan,
                $id_user,
                $total_harga,
                $catatan,
                $alamat_pengiriman
            ]);

            $id_pesanan = $conn->lastInsertId();


            // Menyimpan detail setiap produk
            $query_detail = "
                INSERT INTO detail_pesanan
                (
                    id_pesanan,
                    id_produk,
                    nama_produk,
                    jumlah,
                    harga,
                    subtotal,
                    jenis_bunga,
                    jumlah_bunga,
                    jenis_kertas,
                    ukuran,
                    dekorasi_tambahan,
                    catatan_custom,
                    foto_referensi
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt_detail = $conn->prepare($query_detail);
            $stmt_kurangi_stok = $conn->prepare("
                UPDATE produk
                SET stok = stok - ?
                WHERE id_produk = ? AND stok >= ?
            ");

            foreach ($data_produk as $produk) {

                $harga = hitungHargaDiskon($produk);

                $jumlah = (int) $produk['jumlah'];

                $subtotal = $harga * $jumlah;

                $stmt_kurangi_stok->execute([
                    $jumlah,
                    $produk['id_produk'],
                    $jumlah
                ]);

                if ($stmt_kurangi_stok->rowCount() !== 1) {
                    throw new Exception("Stok produk " . $produk['nama_produk'] . " tidak mencukupi.");
                }

                $stmt_detail->execute([
                    $id_pesanan,
                    $produk['id_produk'],
                    $produk['nama_produk'],
                    $jumlah,
                    $harga,
                    $subtotal,
                    $produk['jenis_bunga'] ?? null,
                    $produk['jumlah_bunga'] ?? null,
                    $produk['jenis_kertas'] ?? null,
                    $produk['ukuran'] ?? null,
                    $produk['dekorasi_tambahan'] ?? null,
                    $produk['catatan_custom'] ?? null,
                    $produk['foto_referensi'] ?? null
                ]);
            }


            // Menyimpan data pembayaran
            $query_pembayaran = "
                INSERT INTO pembayaran
                (
                    id_pesanan,
                    metode_pembayaran,
                    kode_referensi,
                    jumlah_bayar
                )
                VALUES (?, ?, ?, ?)
            ";

            $stmt_pembayaran = $conn->prepare($query_pembayaran);

            $stmt_pembayaran->execute([
                $id_pesanan,
                $metode_pembayaran,
                $kode_referensi,
                $total_harga
            ]);


            // Menghapus produk keranjang yang sudah dipesan
            if ($mode_checkout == 'keranjang') {

                $placeholder = implode(',', array_fill(0, count($selected), '?'));

                $query_hapus = "
                    DELETE FROM keranjang
                    WHERE id_user = ?
                    AND id_keranjang IN ($placeholder)
                ";

                $stmt_hapus = $conn->prepare($query_hapus);

                $stmt_hapus->execute(
                    array_merge([$id_user], $selected)
                );
            }


            // Menyelesaikan transaksi database
            $conn->commit();

            if (isset($_SESSION['custom_checkout'])) {
                unset($_SESSION['custom_checkout']);
            }

            // Membuka halaman ringkasan pesanan
            header("Location: checkout.php?pesanan=" . $id_pesanan);
            exit;

        } catch (Exception $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $pesan_error = $e->getMessage();
        }
    }
}


// Mengambil data pesanan yang sudah berhasil dibuat
if (isset($_GET['pesanan']) || $id_pesanan_upload_view > 0) {

    $id_pesanan_berhasil = isset($_GET['pesanan'])
        ? (int) $_GET['pesanan']
        : $id_pesanan_upload_view;

    $query_pesanan_berhasil = "
        SELECT
            ps.*,
            pb.metode_pembayaran,
            pb.kode_referensi,
            pb.jumlah_bayar,
            pb.status_pembayaran,
            pb.bukti_pembayaran
        FROM pesanan ps
        INNER JOIN pembayaran pb ON ps.id_pesanan = pb.id_pesanan
        WHERE ps.id_pesanan = ?
        AND ps.id_user = ?
        ORDER BY pb.id_pembayaran DESC
        LIMIT 1
    ";

    $stmt_pesanan_berhasil = $conn->prepare($query_pesanan_berhasil);

    $stmt_pesanan_berhasil->execute([
        $id_pesanan_berhasil,
        $id_user
    ]);

    $data_pesanan_berhasil = $stmt_pesanan_berhasil->fetch(PDO::FETCH_ASSOC);

    if ($data_pesanan_berhasil) {

        $berhasil = true;

        $kode_pesanan_berhasil = $data_pesanan_berhasil['kode_pesanan'];
        $kode_referensi_berhasil = $data_pesanan_berhasil['kode_referensi'] ?? '';
        $metode_pembayaran = $data_pesanan_berhasil['metode_pembayaran'];
        $bukti_pembayaran_berhasil = $data_pesanan_berhasil['bukti_pembayaran'] ?? '';

        // Mengambil detail produk pesanan
        $query_detail_berhasil = "
            SELECT
                dp.*,
                p.foto
            FROM detail_pesanan dp
            LEFT JOIN produk p ON dp.id_produk = p.id_produk
            WHERE dp.id_pesanan = ?
        ";

        $stmt_detail_berhasil = $conn->prepare($query_detail_berhasil);
        $stmt_detail_berhasil->execute([$id_pesanan_berhasil]);

        $data_detail_berhasil = $stmt_detail_berhasil->fetchAll(PDO::FETCH_ASSOC);

    } else {

        $pesan_error = "Pesanan tidak ditemukan.";
    }
}


// Mengambil produk untuk ditampilkan di halaman checkout
if (!$berhasil && !empty($mode_checkout)) {

    try {
        $data_produk = ambilProdukCheckout(
            $conn,
            $id_user,
            $mode_checkout,
            $selected,
            $id_produk_langsung,
            $jumlah_langsung
        );
    } catch (Exception $e) {
        $pesan_error = $e->getMessage();
        $data_produk = [];
    }

    if (
        empty($pesan_error) &&
        $mode_checkout == 'keranjang' &&
        count($data_produk) != count($selected)
    ) {

        $pesan_error = "Beberapa produk tidak ditemukan di keranjang.";

        $data_produk = [];
    }

    foreach ($data_produk as $produk) {

        if ($produk['status_produk'] != 'aktif') {
            $pesan_error = "Produk " . $produk['nama_produk'] . " sudah tidak tersedia.";
            $data_produk = [];
            break;
        }

        if ((int) $produk['stok'] < (int) $produk['jumlah']) {
            $pesan_error = "Stok produk " . $produk['nama_produk'] . " tidak mencukupi.";
            $data_produk = [];
            break;
        }

        $harga = hitungHargaDiskon($produk);

        $total_harga += $harga * (int) $produk['jumlah'];
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | Mellune</title>

    <link rel="stylesheet" href="../assets/css/adminlte.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        body {
            background: #fff8fc;
            font-family: Arial, sans-serif;
            color: #57465a;
        }

        .header-checkout {
            background: #b78acb;
            color: white;
            padding: 13px 25px;
        }

        .header-checkout a {
            color: white;
            text-decoration: none;
        }

        .judul-halaman {
            color: #80558f;
            font-weight: 700;
        }

        .card-checkout {
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(160, 115, 170, 0.10);
            margin-bottom: 20px;
        }

        .card-checkout .card-header {
            background: white;
            border-bottom: 1px solid #f3e8f5;
            color: #80558f;
            font-weight: 700;
            padding: 17px 20px;
        }

        .card-checkout .card-body {
            padding: 20px;
        }

        .produk-checkout {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f3e8f5;
        }

        .produk-checkout:last-child {
            border-bottom: none;
        }

        .produk-checkout img {
            width: 75px;
            height: 75px;
            object-fit: cover;
            border-radius: 10px;
        }

        .nama-produk {
            font-weight: 600;
            color: #684775;
        }

        .harga-produk {
            color: #a477b3;
            font-weight: 600;
        }

        .alamat-option,
        .metode-option {
            display: block;
            border: 1px solid #ead9ef;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 12px;
            cursor: pointer;
        }

        .alamat-option:has(input:checked),
        .metode-option:has(input:checked) {
            border: 2px solid #b78acb;
            background: #fcf7ff;
        }

        .alamat-option input,
        .metode-option input {
            margin-right: 8px;
            accent-color: #a978bd;
        }

        .alamat-utama {
            background: #f4eafa;
            color: #80558f;
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 10px;
            margin-left: 5px;
        }

        .btn-tambah-alamat {
            display: inline-block;
            color: #9562a9;
            border: 1px dashed #b78acb;
            padding: 10px 15px;
            border-radius: 9px;
            text-decoration: none;
        }

        .btn-tambah-alamat:hover {
            background: #fcf7ff;
            color: #80558f;
        }

        .form-control {
            border: 1px solid #ead9ef;
            border-radius: 9px;
            padding: 10px 12px;
        }

        .form-control:focus {
            border-color: #b78acb;
            box-shadow: 0 0 0 0.15rem rgba(183, 138, 203, 0.15);
        }

        .btn-pesan {
            background: #a978bd;
            color: white;
            border: none;
            border-radius: 9px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
        }

        .btn-pesan:hover {
            background: #9163a6;
            color: white;
        }

        .total-harga {
            color: #9562a9;
            font-size: 20px;
            font-weight: 700;
        }

        .alert-error {
            background: #fff0f0;
            color: #b64c5b;
            border: 1px solid #f5d1d5;
            border-radius: 10px;
            padding: 13px 15px;
            margin-bottom: 20px;
        }

        .alert-success-custom {
            background: white;
            border-radius: 15px;
            padding: 30px 25px;
            box-shadow: 0 3px 15px rgba(160, 115, 170, 0.10);
        }

        .icon-success {
            font-size: 55px;
            color: #a978bd;
            text-align: center;
        }

        .kode-pesanan {
            background: #faf3fc;
            padding: 12px;
            border-radius: 9px;
            color: #80558f;
            font-weight: 700;
            margin: 12px 0;
        }

        .btn-kembali {
            display: inline-block;
            background: #a978bd;
            color: white;
            padding: 11px 22px;
            border-radius: 9px;
            text-decoration: none;
            margin-top: 15px;
        }

        .btn-kembali:hover {
            color: white;
            background: #9163a6;
        }

        .instruksi-pembayaran {
            background: #fcf7ff;
            border: 1px solid #ead9ef;
            border-radius: 12px;
            padding: 18px;
            margin-top: 15px;
        }

        .status-pembayaran {
            display: inline-block;
            background: #fff4d9;
            color: #98732c;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-verifikasi {
            background: #f1eafa;
            color: #80558f;
        }

        .status-berhasil {
            background: #d9f2df;
            color: #28743b;
        }

        .rekening {
            background: white;
            padding: 15px;
            border-radius: 10px;
            margin-top: 10px;
        }

    </style>

    <link rel="stylesheet" href="../assets/css/mellune-responsive.css">
</head>

<body>

    <div class="header-checkout">

        <a href="kranjang.php">
            <i class="bi bi-arrow-left"></i>
            Kembali ke Keranjang
        </a>

    </div>


    <div class="container py-4">

        <?php if (!empty($pesan_error)): ?>

            <div class="alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <?= htmlspecialchars($pesan_error); ?>
            </div>

        <?php endif; ?>


        <?php if ($berhasil): ?>

            <div class="alert-success-custom">

                <div class="icon-success">
                    <i class="bi bi-check-circle-fill"></i>
                </div>

                <h3 class="judul-halaman text-center mt-3">
                    Pesanan Berhasil Dibuat!
                </h3>

                <p class="text-center">
                    Terima kasih sudah berbelanja di Mellune.
                    Berikut ringkasan pesanan kamu.
                </p>


                <div class="card card-checkout mt-4">

                    <div class="card-header">
                        <i class="bi bi-receipt"></i>
                        Informasi Pesanan
                    </div>

                    <div class="card-body">

                        <div class="mb-2">Kode Pesanan:</div>

                        <div class="kode-pesanan">
                            <?= htmlspecialchars($kode_pesanan_berhasil); ?>
                        </div>

                        <div class="d-flex justify-content-between mt-3">
                            <span>Metode Pembayaran</span>
                            <strong>
                                <?= htmlspecialchars($metode_pembayaran); ?>
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between mt-2">
                            <span>Status Pembayaran</span>

                            <?php if ($data_pesanan_berhasil['status_pembayaran'] == 'menunggu verifikasi'): ?>

                                <span class="status-pembayaran status-verifikasi">
                                    Menunggu Verifikasi
                                </span>

                            <?php elseif ($data_pesanan_berhasil['status_pembayaran'] == 'berhasil'): ?>

                                <span class="status-pembayaran status-berhasil">
                                    Berhasil
                                </span>

                            <?php else: ?>

                                <span class="status-pembayaran">
                                    Menunggu Pembayaran
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <div class="card card-checkout">

                    <div class="card-header">
                        <i class="bi bi-box-seam"></i>
                        Ringkasan Produk
                    </div>

                    <div class="card-body">

                        <?php foreach ($data_detail_berhasil as $detail): ?>

                            <div class="produk-checkout">

                                <?php if (!empty($detail['foto'])): ?>

                                    <img
                                        src="../assets/image/produk/<?= htmlspecialchars($detail['foto']); ?>"
                                        alt="<?= htmlspecialchars($detail['nama_produk']); ?>"
                                        onerror="this.style.display='none'"
                                    >

                                <?php endif; ?>

                                <div class="flex-grow-1">

                                    <div class="nama-produk">
                                        <?= htmlspecialchars($detail['nama_produk']); ?>
                                    </div>

                                    <div class="text-muted small">
                                        Jumlah: <?= (int) $detail['jumlah']; ?>
                                    </div>

                                    <?php if (!empty($detail['jenis_bunga'])): ?>

                                        <div class="small mt-2">
                                            Jenis Bunga: <?= htmlspecialchars($detail['jenis_bunga']); ?><br>
                                            Jumlah Bunga: <?= (int) $detail['jumlah_bunga']; ?> tangkai<br>
                                            Jenis Kertas: <?= htmlspecialchars($detail['jenis_kertas']); ?><br>
                                            Ukuran: <?= htmlspecialchars($detail['ukuran']); ?><br>
                                            Dekorasi: <?= htmlspecialchars($detail['dekorasi_tambahan'] ?: 'Tidak ada'); ?><br>
                                            Catatan Custom: <?= htmlspecialchars($detail['catatan_custom'] ?: '-'); ?>
                                        </div>

                                    <?php endif; ?>

                                    <div class="harga-produk mt-2">
                                        Rp <?= number_format($detail['subtotal'], 0, ',', '.'); ?>
                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center">

                            <strong>Total Pembayaran</strong>

                            <span class="total-harga">
                                Rp <?= number_format($data_pesanan_berhasil['total_harga'], 0, ',', '.'); ?>
                            </span>

                        </div>

                    </div>

                </div>


                <div class="card card-checkout">

                    <div class="card-header">
                        <i class="bi bi-credit-card"></i>
                        Informasi Pembayaran
                    </div>

                    <div class="card-body">

                        <?php if ($metode_pembayaran == 'QRIS'): ?>

                            <div class="instruksi-pembayaran text-center">

                                <h5 class="judul-halaman">
                                    Pembayaran QRIS
                                </h5>

                                <p class="text-muted">
                                    Scan QRIS berikut menggunakan aplikasi pembayaran kamu.
                                </p>

                                <img
                                    src="../assets/image/qris.png"
                                    alt="QRIS Mellune"
                                    style="width:250px; max-width:100%; border-radius:12px; border:1px solid #eee; padding:10px;"
                                >

                                <p class="mt-3 mb-0">
                                    Pastikan jumlah pembayaran sesuai dengan total pesanan.
                                </p>

                            </div>

                        <?php elseif ($metode_pembayaran == 'Transfer Bank'): ?>

                            <div class="instruksi-pembayaran">

                                <h5 class="judul-halaman">
                                    Pembayaran Transfer Bank
                                </h5>

                                <p>
                                    Silakan transfer sesuai jumlah pembayaran ke rekening berikut.
                                </p>

                                <div class="rekening">

                                    <div class="text-muted small">
                                        Nama Bank
                                    </div>

                                    <strong>Bank BCA (Contoh)</strong>

                                    <hr>

                                    <div class="text-muted small">
                                        Nomor Rekening
                                    </div>

                                    <strong>0000000000</strong>

                                    <hr>

                                    <div class="text-muted small">
                                        Atas Nama
                                    </div>

                                    <strong>Mellune</strong>

                                </div>

                                <div class="mt-3">
                                    <strong>
                                        Jumlah Transfer:
                                        Rp <?= number_format($data_pesanan_berhasil['total_harga'], 0, ',', '.'); ?>
                                    </strong>
                                </div>

                                <p class="text-muted small mt-3 mb-0">
                                    Informasi rekening di atas masih contoh dan harus diganti dengan rekening toko.
                                </p>

                            </div>

                        <?php elseif ($metode_pembayaran == 'COD'): ?>

                            <div class="instruksi-pembayaran">

                                <h5 class="judul-halaman">
                                    Pembayaran COD
                                </h5>

                                <p class="mb-0">
                                    Kamu dapat membayar pesanan secara langsung
                                    ketika pesanan diterima.
                                </p>

                                <p class="mt-2 mb-0">
                                    Siapkan uang sesuai total pembayaran:
                                    <strong>
                                        Rp <?= number_format($data_pesanan_berhasil['total_harga'], 0, ',', '.'); ?>
                                    </strong>
                                </p>

                            </div>

                        <?php endif; ?>


                        <?php if ($metode_pembayaran != 'COD'): ?>

                            <div class="mt-4">

                                <h5 class="judul-halaman">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                    Upload Bukti Pembayaran
                                </h5>

                                <?php if (empty($bukti_pembayaran_berhasil)): ?>

                                    <p class="text-muted small">
                                        Setelah melakukan pembayaran, unggah foto bukti pembayaran kamu.
                                    </p>

                                    <form method="POST"
                                        action="checkout.php?pesanan=<?= (int) $id_pesanan_berhasil; ?>"
                                        enctype="multipart/form-data">

                                        <input type="hidden"
                                            name="id_pesanan"
                                            value="<?= (int) $id_pesanan_berhasil; ?>">

                                        <div class="mb-3">

                                            <label class="form-label">
                                                Foto Bukti Pembayaran
                                            </label>

                                            <input type="file"
                                                name="bukti_pembayaran"
                                                class="form-control"
                                                accept=".jpg,.jpeg,.png,.webp"
                                                required>

                                            <small class="text-muted">
                                                Format JPG, PNG, WEBP. Maksimal 5 MB.
                                            </small>

                                        </div>

                                        <button type="submit"
                                            name="unggah_bukti"
                                            value="1"
                                            class="btn-pesan">

                                            <i class="bi bi-upload"></i>
                                            Upload Bukti Pembayaran

                                        </button>

                                    </form>

                                <?php else: ?>

                                    <div class="alert alert-success">

                                        <i class="bi bi-check-circle-fill"></i>

                                        Bukti pembayaran berhasil diunggah.

                                        <p class="mb-0 mt-2">
                                            Silakan tunggu verifikasi dari pemilik toko.
                                        </p>

                                    </div>

                                <?php endif; ?>

                            </div>

                        <?php else: ?>

                            <div class="alert alert-info mt-3 mb-0">
                                Pembayaran COD tidak memerlukan upload bukti pembayaran.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>


                <div class="text-center">

                    <p class="text-muted small">
                        Status pembayaran akan diperbarui setelah dikonfirmasi oleh pemilik toko.
                    </p>

                    <a href="index.php" class="btn-kembali">
                        <i class="bi bi-house"></i>
                        Kembali ke Beranda
                    </a>

                </div>

            </div>


        <?php else: ?>

            <h3 class="judul-halaman mb-4">
                <i class="bi bi-bag-check"></i>
                Checkout
            </h3>


            <?php if (empty($data_alamat)): ?>

                <div class="card card-checkout">

                    <div class="card-body text-center py-5">

                        <i class="bi bi-geo-alt" style="font-size: 45px; color: #b78acb;"></i>

                        <h5 class="mt-3">Belum Ada Alamat Pengiriman</h5>

                        <p class="text-muted">
                            Tambahkan alamat terlebih dahulu sebelum membuat pesanan.
                        </p>

                        <a href="tambah_alamat.php" class="btn-kembali">
                            <i class="bi bi-plus-circle"></i>
                            Tambah Alamat
                        </a>

                    </div>

                </div>


            <?php elseif (!empty($data_produk)): ?>

                <form method="POST" action="checkout.php">

                    <input type="hidden" name="mode_checkout" value="<?= htmlspecialchars($mode_checkout); ?>">

                    <?php if ($mode_checkout == 'keranjang'): ?>

                        <?php foreach ($selected as $id): ?>

                            <input
                                type="hidden"
                                name="selected[]"
                                value="<?= (int) $id; ?>"
                            >

                        <?php endforeach; ?>

                    <?php elseif ($mode_checkout == 'langsung'): ?>

                        <input type="hidden"
                            name="id_produk"
                            value="<?= (int) $id_produk_langsung; ?>">

                        <input type="hidden"
                            name="jumlah"
                            value="<?= (int) $jumlah_langsung; ?>">

                    <?php endif; ?>


                    <div class="row">

                        <div class="col-lg-7">

                            <div class="card card-checkout">

                                <div class="card-header">
                                    <i class="bi bi-box-seam"></i>
                                    Produk yang Dipesan
                                </div>

                                <div class="card-body">

                                    <?php foreach ($data_produk as $produk): ?>

                                        <?php
                                            $harga = hitungHargaDiskon($produk);
                                            $subtotal = $harga * (int) $produk['jumlah'];
                                        ?>

                                        <div class="produk-checkout">

                                            <?php if (!empty($produk['foto'])): ?>
                                                <img
                                                    src="../assets/image/produk/<?= htmlspecialchars($produk['foto']); ?>"
                                                    alt="<?= htmlspecialchars($produk['nama_produk']); ?>"
                                                    onerror="this.style.display='none'"
                                                >
                                            <?php endif; ?>

                                            <div class="flex-grow-1">

                                                <div class="nama-produk">
                                                    <?= htmlspecialchars($produk['nama_produk']); ?>
                                                </div>

                                                <div class="text-muted">
                                                    Jumlah: <?= (int) $produk['jumlah']; ?>
                                                </div>

                                                <?php if (!empty($produk['jenis_bunga'])): ?>

                                                    <div class="mt-2 small">

                                                        <div>
                                                            <strong>Jenis Bunga:</strong>
                                                            <?= htmlspecialchars($produk['jenis_bunga']); ?>
                                                        </div>

                                                        <div>
                                                            <strong>Jumlah Bunga:</strong>
                                                            <?= (int) $produk['jumlah_bunga']; ?> tangkai
                                                        </div>

                                                        <div>
                                                            <strong>Jenis Kertas:</strong>
                                                            <?= htmlspecialchars($produk['jenis_kertas']); ?>
                                                        </div>

                                                        <div>
                                                            <strong>Ukuran:</strong>
                                                            <?= htmlspecialchars($produk['ukuran']); ?>
                                                        </div>

                                                        <div>
                                                            <strong>Dekorasi:</strong>
                                                            <?= htmlspecialchars($produk['dekorasi_tambahan'] ?: 'Tidak ada'); ?>
                                                        </div>

                                                        <div>
                                                            <strong>Catatan Custom:</strong>
                                                            <?= htmlspecialchars($produk['catatan_custom'] ?: '-'); ?>
                                                        </div>

                                                        <?php if (!empty($produk['foto_referensi'])): ?>

                                                            <div class="mt-2">
                                                                <strong>Foto Referensi:</strong><br>

                                                                <a href="uploads/referensi/<?= rawurlencode($produk['foto_referensi']); ?>" target="_blank">
                                                                    Lihat foto referensi
                                                                </a>
                                                            </div>

                                                        <?php endif; ?>

                                                    </div>

                                                <?php endif; ?>

                                                <div class="harga-produk">
                                                    Rp <?= number_format($subtotal, 0, ',', '.'); ?>
                                                </div>

                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            </div>


                            <div class="card card-checkout">

                                <div class="card-header">
                                    <i class="bi bi-geo-alt"></i>
                                    Alamat Pengiriman
                                </div>

                                <div class="card-body">

                                    <p class="text-muted small">
                                        Pilih alamat tujuan pengiriman pesanan kamu.
                                    </p>

                                    <?php foreach ($data_alamat as $alamat): ?>

                                        <label class="alamat-option">

                                            <input
                                                type="radio"
                                                name="id_alamat"
                                                value="<?= (int) $alamat['id_alamat']; ?>"
                                                <?= ((int) $alamat['id_alamat'] == $id_alamat) ? 'checked' : ''; ?>
                                                required
                                            >

                                            <strong>
                                                <?= htmlspecialchars($alamat['nama_penerima']); ?>
                                            </strong>

                                            <?php if ((int) $alamat['alamat_utama'] == 1): ?>

                                                <span class="alamat-utama">
                                                    Alamat Utama
                                                </span>

                                            <?php endif; ?>

                                            <div class="text-muted small mt-2">

                                                <?= htmlspecialchars($alamat['no_hp']); ?><br>

                                                <?= htmlspecialchars($alamat['detail_alamat']); ?>,
                                                <?= htmlspecialchars($alamat['kecamatan']); ?>,
                                                <?= htmlspecialchars($alamat['kota']); ?>,
                                                <?= htmlspecialchars($alamat['provinsi']); ?>,
                                                <?= htmlspecialchars($alamat['kode_pos']); ?>

                                            </div>

                                        </label>

                                    <?php endforeach; ?>


                                    <a href="tambah_alamat.php" class="btn-tambah-alamat mt-2">
                                        <i class="bi bi-plus-circle"></i>
                                        Tambah Alamat
                                    </a>

                                </div>

                            </div>


                            <div class="card card-checkout">

                                <div class="card-header">
                                    <i class="bi bi-chat-left-text"></i>
                                    Catatan Pesanan
                                </div>

                                <div class="card-body">

                                    <textarea
                                        name="catatan"
                                        class="form-control"
                                        rows="3"
                                        placeholder="Catatan tambahan untuk pesanan (opsional)..."
                                    ><?= htmlspecialchars($_POST['catatan'] ?? ''); ?></textarea>

                                </div>

                            </div>

                        </div>


                        <div class="col-lg-5">

                            <div class="card card-checkout">

                                <div class="card-header">
                                    <i class="bi bi-credit-card"></i>
                                    Metode Pembayaran
                                </div>

                                <div class="card-body">

                                    <label class="metode-option">

                                        <input type="radio"
                                            name="metode_pembayaran"
                                            value="QRIS"
                                            <?= $metode_pembayaran == 'QRIS' ? 'checked' : ''; ?>
                                            required>

                                        <i class="bi bi-qr-code"></i>
                                        <strong>QRIS</strong>

                                        <div class="text-muted small mt-1">
                                            Bayar menggunakan scan QRIS.
                                        </div>

                                    </label>


                                    <label class="metode-option">

                                        <input type="radio"
                                            name="metode_pembayaran"
                                            value="Transfer Bank"
                                            <?= $metode_pembayaran == 'Transfer Bank' ? 'checked' : ''; ?>>

                                        <i class="bi bi-bank"></i>
                                        <strong>Transfer Bank</strong>

                                        <div class="text-muted small mt-1">
                                            Transfer melalui rekening bank.
                                        </div>

                                    </label>


                                    <label class="metode-option">

                                        <input type="radio"
                                            name="metode_pembayaran"
                                            value="COD"
                                            <?= $metode_pembayaran == 'COD' ? 'checked' : ''; ?>>

                                        <i class="bi bi-truck"></i>
                                        <strong>COD (Bayar di Tempat)</strong>

                                        <div class="text-muted small mt-1">
                                            Bayar saat pesanan diterima.
                                        </div>

                                    </label>

                                </div>

                            </div>


                            <div class="card card-checkout">

                                <div class="card-header">
                                    <i class="bi bi-receipt"></i>
                                    Ringkasan Pesanan
                                </div>

                                <div class="card-body">

                                    <div class="d-flex justify-content-between mb-3">

                                        <span>Jumlah produk</span>

                                        <strong>
                                            <?= count($data_produk); ?> produk
                                        </strong>

                                    </div>

                                    <hr>

                                    <div class="d-flex justify-content-between align-items-center mb-4">

                                        <strong>Total Pembayaran</strong>

                                        <span class="total-harga">
                                            Rp <?= number_format($total_harga, 0, ',', '.'); ?>
                                        </span>

                                    </div>

                                    <button
                                        type="submit"
                                        name="buat_pesanan"
                                        value="1"
                                        class="btn-pesan"
                                    >

                                        Buat Pesanan
                                        <i class="bi bi-arrow-right"></i>

                                    </button>

                                </div>

                            </div>

                            <div class="text-muted small">

                                <i class="bi bi-info-circle"></i>

                                Pastikan produk, alamat, dan metode pembayaran sudah benar sebelum membuat pesanan.

                            </div>

                        </div>

                    </div>

                </form>


            <?php else: ?>

                <div class="card card-checkout">

                    <div class="card-body text-center py-5">

                        <i class="bi bi-cart-x" style="font-size: 45px; color: #b78acb;"></i>

                        <h5 class="mt-3">Tidak Ada Produk untuk Checkout</h5>

                        <p class="text-muted">
                            Silakan pilih produk terlebih dahulu.
                        </p>

                        <a href="index.php" class="btn-kembali">
                            Kembali ke Beranda
                        </a>

                    </div>

                </div>

            <?php endif; ?>

        <?php endif; ?>

    </div>

    <script src="../assets/js/mellune-ui.js"></script>
</body>

</html>
