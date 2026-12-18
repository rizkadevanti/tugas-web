<?php
session_start();

include 'config.php';

$database = new Database();
$conn = $database->getConnection();

if (isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $query = $conn->prepare("SELECT * FROM users WHERE email = :email OR no_hp = :no_hp");
    $query->execute([
        'email' => $username,
        'no_hp' => $username
    ]);

    $data = $query->fetch(PDO::FETCH_ASSOC);

    if ($data) {

        if (md5($password) == $data['password']) {

            $_SESSION['id_user'] = $data['id_user'];
            $_SESSION['nama_lengkap'] = $data['nama_lengkap'];
            $_SESSION['role'] = $data['role'];

            if ($data['role'] == 'admin') {

                header("Location: pemilik/index.php");

            } else {

                header("Location: customer/index.php");

            }

            exit;

        } else {

            $pesan = "Password yang kamu masukkan salah.";

        }

    } else {

        $pesan = "Email atau nomor HP tidak ditemukan.";

    }

}
?>

<!DOCTYPE html>
<html lang="id">

<!--begin::Head-->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Mellune</title>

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

                        <h3 class="text-center">Selamat Datang di Mellune!</h3>

                        <p class="text-center">
                            Silakan masuk ke akun kamu.
                        </p>

                        <?php if (isset($pesan)) { ?>
                            <div class="alert alert-danger">
                                <?php echo htmlspecialchars($pesan); ?>
                            </div>
                        <?php } ?>

                        <!--begin::Form-->
                        <form method="POST">

                            <div class="form-group mb-4">
                                <label>Email atau Nomor HP</label>
                                <input type="text" name="username" class="form-control" placeholder="Masukkan email atau nomor HP" required>
                            </div>

                            <div class="form-group mb-4">
                                <label>Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                            </div>

                            <button type="submit" name="login" class="btn btn-primary btn-block mt-3">
                                Masuk
                            </button>

                        </form>
                        <!--end::Form-->

                        <p class="text-center mt-3">
                            Belum punya akun?
                            <a href="register.php">Daftar sekarang</a>
                        </p>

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
