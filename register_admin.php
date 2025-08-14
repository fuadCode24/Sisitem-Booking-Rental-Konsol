<?php
session_start();

$success_message = "";
$error_message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Pastikan Anda sudah mengonfigurasi koneksi database ini dengan benar
    $conn = new mysqli("localhost", "root", "", "ebooking"); 

    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }

    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    // Jika Anda ingin input nama terpisah, tambahkan baris ini:
    // $nama = $_POST['nama']; 

    // Validasi input
    if (empty($username) || empty($password) || empty($confirm_password)) {
        $error_message = "Semua kolom harus diisi.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Konfirmasi password tidak cocok.";
    } elseif (strlen($password) < 6) { // Minimal 6 karakter
        $error_message = "Password minimal 6 karakter.";
    } else {
        // Bersihkan username dari potensi SQL Injection
        $username = $conn->real_escape_string($username);
        // Jika Anda punya input nama terpisah, bersihkan juga:
        // $nama = $conn->real_escape_string($nama);

        // Cek apakah username sudah ada
        $check_sql = "SELECT id FROM admin WHERE username = '$username'";
        $check_result = $conn->query($check_sql);

        if ($check_result->num_rows > 0) {
            $error_message = "Username sudah terdaftar. Silakan gunakan username lain.";
        } else {
            // Hash password sebelum disimpan
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Masukkan data admin baru ke tabel 'admin'
            // Mengisi kolom 'nama' dengan 'username' sebagai default.
            // PENTING: Jika 'nama' di DB Anda adalah INT, ini akan GAGAL jika username tidak murni angka.
            // Anda SANGAT disarankan mengubah tipe data 'nama' menjadi VARCHAR.
            $insert_sql = "INSERT INTO admin (username, password, nama) VALUES ('$username', '$hashed_password', '$username')";
            
            // Jika Anda punya input nama terpisah, gunakan ini:
            // $insert_sql = "INSERT INTO admin (username, password, nama) VALUES ('$username', '$hashed_password', '$nama')";

            if ($conn->query($insert_sql) === TRUE) {
                $success_message = "Akun admin berhasil dibuat! Anda sekarang bisa <a href='login_admin.php' class='alert-link'>Login di sini</a>.";
                // Opsional: Redirect langsung ke halaman login setelah sukses
                // header("Location: login_admin.php?register_success=true");
                // exit();
            } else {
                $error_message = "Error: " . $insert_sql . "<br>" . $conn->error;
            }
        }
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Admin - Game Point</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Oxanium:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Variabel Warna dan Font - Sama dengan halaman lain */
        :root {
            --primary-dark: #1A2C3C;
            --primary-medium: #2F4154;
            --primary-light: #4A637F;
            --accent-blue: #00BFFF;
            --accent-red: #FF4500;
            --accent-green: #32CD32;
            --text-on-dark: #F0F8FF;
            --text-on-light: #2D3436;
            --overlay-dark: rgba(0, 0, 0, 0.6);
            --overlay-light: rgba(255, 255, 255, 0.9);
            --border-subtle: rgba(255, 255, 255, 0.1);
            --shadow-deep: 0 5px 20px rgba(0, 0, 0, 0.4);
            --shadow-medium: 0 2px 10px rgba(0, 0, 0, 0.25);
            --font-heading: 'Orbitron', sans-serif;
            --font-body: 'Oxanium', sans-serif;
        }

        body {
            margin: 0;
            font-family: var(--font-body);
            color: var(--text-on-dark);
            position: relative;
            z-index: 1;
            overflow-x: hidden;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('img/gtaBG.jpg');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            z-index: -2;
            filter: blur(8px);
            -webkit-filter: blur(8px);
            transform: scale(1.03);
            transition: filter 0.3s ease;
        }

        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: var(--overlay-dark);
            z-index: -1;
        }

        .register-container {
            background-color: var(--overlay-light);
            padding: 40px;
            border-radius: 15px;
            box-shadow: var(--shadow-deep);
            text-align: center;
            width: 100%;
            max-width: 450px;
            border: 2px solid var(--accent-blue);
            animation: fadeInScale 0.5s ease-out forwards;
            position: relative;
            z-index: 10;
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .register-container .logo {
            height: 120px;
            margin-bottom: 25px;
            filter: drop-shadow(0 0 10px rgba(0, 191, 255, 0.8));
        }

        .register-container h2 {
            font-family: var(--font-heading);
            color: var(--primary-dark);
            margin-bottom: 30px;
            letter-spacing: 1.5px;
            text-shadow: 0 0 8px rgba(0,0,0,0.1);
        }

        .form-floating label {
            color: var(--primary-medium);
        }

        .form-control {
            background-color: white;
            border: 1px solid var(--primary-light);
            border-radius: 8px;
            padding: 15px;
            color: var(--text-on-light);
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-control:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 0.25rem rgba(0, 191, 255, 0.25);
            outline: none;
        }

        .btn-primary {
            background-color: var(--accent-blue);
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 700;
            color: white;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: var(--shadow-medium);
            width: 100%;
            margin-top: 20px;
        }

        .btn-primary:hover {
            background-color: #009ACD;
            transform: translateY(-2px);
            box-shadow: var(--shadow-deep);
        }

        .alert-danger {
            background-color: rgba(255, 69, 0, 0.9);
            color: white;
            border-color: var(--accent-red);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .alert-success {
            background-color: rgba(50, 205, 50, 0.9);
            color: white;
            border-color: var(--accent-green);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 20px;
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="register-container">
    <img src="img/LogoGP_.png" alt="Logo Game Point" class="logo">
    <h2>Daftar Akun Admin Baru</h2>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?= $error_message ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success" role="alert">
            <?= $success_message ?>
        </div>
    <?php endif; ?>

    <form action="register_admin.php" method="POST">
        <div class="form-floating mb-3">
            <input type="text" class="form-control" id="username" name="username" placeholder="Username Baru" required>
            <label for="username">Username</label>
        </div>
        <div class="form-floating mb-3">
            <input type="password" class="form-control" id="password" name="password" placeholder="Password Baru" required>
            <label for="password">Password</label>
        </div>
        <div class="form-floating mb-4">
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Konfirmasi Password" required>
            <label for="confirm_password">Konfirmasi Password</label>
        </div>
        <button type="submit" class="btn btn-primary">Daftar Akun</button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>