<?php
class Database
{
    private $db = null;
    private $servername = "localhost";
    private $username = "root";
    private $password = "";
    private $dbname = "mellune";
    private $port = "3306";

    public function __construct()
    {
        try {
            $this->db = new PDO(
                "mysql:host=$this->servername;port=$this->port;dbname=$this->dbname;charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            $this->db = null;
        }
    }

    public function getConnection()
    {
        if (!$this->db instanceof PDO) {
            http_response_code(500);
            die("Koneksi database gagal. Silakan periksa layanan MySQL.");
        }

        return $this->db;
    }
}

if (!function_exists('mellune_start_session')) {
    function mellune_start_session(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}

if (!function_exists('mellune_require_role')) {
    function mellune_require_role(string $expected_role, string $login_url = '../login.php'): void
    {
        mellune_start_session();

        if (!isset($_SESSION['id_user'])) {
            header("Location: " . $login_url);
            exit;
        }

        $role = $_SESSION['role'] ?? '';
        if ($role !== $expected_role) {
            if ($role === 'admin') {
                header("Location: ../pemilik/index.php");
            } else {
                header("Location: ../customer/index.php");
            }
            exit;
        }
    }
}

if (!function_exists('mellune_is_discount_active')) {
    function mellune_is_discount_active(array $produk): bool
    {
        $diskon = (int) ($produk['diskon'] ?? 0);
        if ($diskon <= 0) {
            return false;
        }

        $sekarang = time();
        $mulai = $produk['tanggal_mulai_diskon'] ?? null;
        $akhir = $produk['tanggal_akhir_diskon'] ?? null;

        if (!empty($mulai) && $sekarang < strtotime($mulai)) {
            return false;
        }

        if (!empty($akhir) && $sekarang > strtotime($akhir)) {
            return false;
        }

        return true;
    }
}

if (!function_exists('mellune_discounted_price')) {
    function mellune_discounted_price(array $produk): float
    {
        $harga = (float) ($produk['harga'] ?? 0);
        if (mellune_is_discount_active($produk)) {
            $diskon = (int) $produk['diskon'];
            return $harga - ($harga * $diskon / 100);
        }

        return $harga;
    }
}
?>