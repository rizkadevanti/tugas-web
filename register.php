<?php
session_start();

include 'config.php';

$database = new Database();
$conn = $database->getConnection();

if (isset($_POST['register'])) {

    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $gender_input = trim($_POST['gender'] ?? '');
    $gender = in_array($gender_input, ['Laki-laki', 'Perempuan'], true) ? $gender_input : null;
    $raw_password = $_POST['password'] ?? '';
    $raw_konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($nama_lengkap === '' || $email === '' || $no_hp === '' || $raw_password === '') {

        $pesan = "Semua data wajib diisi.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $pesan = "Format email tidak valid.";

    } elseif ($raw_password !== $raw_konfirmasi) {

        $pesan = "Konfirmasi password tidak sesuai.";

    } else {

        $cek_email = $conn->prepare("SELECT id_user FROM users WHERE email = :email LIMIT 1");
        $cek_email->execute(['email' => $email]);

        if ($cek_email->fetch(PDO::FETCH_ASSOC)) {

            $pesan = "Email sudah terdaftar. Silakan gunakan email lain atau masuk.";

        } else {

            $password = md5($raw_password);

            try {
                $query = $conn->prepare("INSERT INTO users (nama_lengkap, gender, email, no_hp, password, role) VALUES (:nama_lengkap, :gender, :email, :no_hp, :password, 'pelanggan')");

                $query->execute([
                    'nama_lengkap' => $nama_lengkap,
                    'gender' => $gender,
                    'email' => $email,
                    'no_hp' => $no_hp,
                    'password' => $password
                ]);

                header("Location: login.php");
                exit;
            } catch (PDOException $e) {
                $pesan = "Pendaftaran gagal. Silakan periksa kembali data kamu.";
            }

        }

    }

}
?>

<!DOCTYPE html>
<html lang="id">

<!--begin::Head-->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Mellune</title>

    <!--begin::Required Plugin(AdminLTE)-->
    <link rel="stylesheet" href="assets/css/adminlte.min.css">
    <!--end::Required Plugin(AdminLTE)-->

    <style>
        body {
            background: linear-gradient(135deg, 
                #d8c2ed 0%,
                #ffffff 50%,
                #f0cadd 100%);
            min-height: 100vh;
        }

        .card {
            background-color: #fbfcf6;
            border: none;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(120, 80, 150, 0.15);
        }
    </style>
    <link rel="stylesheet" href="assets/css/mellune-responsive.css">
</head>
<!--end::Head-->

<!--begin::Body-->
<body>

    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">

            <div class="col-md-5">

                <!--begin::Card-->
                <div class="card">

                    <div class="card-body" style="padding: 35px;">

                        <!--begin::Logo-->
                        <div class="text-center mb-3">
                            <img src="assets/image/logo.jpeg" alt="Logo Mellune" width="100" height="100" style="border-radius: 50%; object-fit: cover;">
                        </div>
                        <!--end::Logo-->

                        <h3 class="text-center">Buat Akun Mellune</h3>
                        <p class="text-center">Silakan lengkapi data untuk membuat akun.</p>

                        <?php if (isset($pesan)) { ?>
                            <div class="alert alert-danger">
                                <?php echo $pesan; ?>
                            </div>
                        <?php } ?>

                        <!--begin::Form-->
                        <!--begin::Form-->
<form method="POST">

    <div class="form-group mb-3">
        <label>Nama Lengkap</label>
        <input type="text" name="nama_lengkap" class="form-control" placeholder="Masukkan nama lengkap" required>
    </div>

    <div class="form-group mb-3">
        <label>Gender (Opsional)</label>
        <select name="gender" class="form-control">
            <option value="">Pilih gender</option>
            <option value="Laki-laki">Laki-laki</option>
            <option value="Perempuan">Perempuan</option>
        </select>
    </div>

    <div class="form-group mb-3">
        <label>Email</label>
        <input type="email" name="email" class="form-control" placeholder="Masukkan email" required>
    </div>

    <div class="form-group mb-3">
        <label>Nomor HP</label>
        <input type="text" name="no_hp" class="form-control" placeholder="Masukkan nomor HP" required>
    </div>

    <div class="form-group mb-3">
        <label>Password</label>
        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
    </div>

    <div class="form-group mb-3">
        <label>Konfirmasi Password</label>
        <input type="password" name="konfirmasi_password" class="form-control" placeholder="Masukkan ulang password" required>
    </div>

    <button type="submit" name="register" class="btn btn-primary btn-block mt-3">
        Daftar
    </button>

</form>
<!--end::Form-->
                        <!--end::Form-->

                    </div>

                </div>
                <!--end::Card-->

            </div>

        </div>
    </div>

    <script src="assets/js/mellune-ui.js"></script>
</body>
<!--end::Body-->

</html>
