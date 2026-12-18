<?php
    // Koneksi database
    include '../config.php';

    mellune_require_role('admin');

    $db = new Database();
    $conn = $db->getConnection();

    // Mengambil ID produk
    $id_produk = $_GET['id'] ?? '';

    // Mengambil data produk
    $query_produk = $conn->prepare("SELECT * FROM produk WHERE id_produk = ?");
    $query_produk->execute([$id_produk]);
    $produk = $query_produk->fetch(PDO::FETCH_ASSOC);

    if ($produk) {

        try {

            // Menghapus data produk
            $query = $conn->prepare("DELETE FROM produk WHERE id_produk = ?");
            $query->execute([$id_produk]);

            // Menghapus foto produk
            if (!empty($produk['foto'])) {

                $folder_foto = '../assets/image/produk/';

                if (file_exists($folder_foto . $produk['foto'])) {
                    unlink($folder_foto . $produk['foto']);
                }
            }

        } catch (PDOException $e) {

            // Jika produk masih digunakan dalam pesanan
            header("Location: produk.php?pesan=gagal_hapus");
            exit;
        }
    }

    header("Location: produk.php");
    exit;
?>
