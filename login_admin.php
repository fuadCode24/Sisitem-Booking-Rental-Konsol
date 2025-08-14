<?php
session_start();

// Jika sudah login, redirect ke halaman admin dashboard (beranda.php)
// Ini mencegah pengguna yang sudah login untuk melihat halaman login lagi
if (isset($_SESSION['user_id']) || isset($_SESSION['username'])) {
    header("Location: beranda.php");
    exit();
}

$error_message = ""; // Variabel untuk menyimpan pesan error

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Pastikan Anda sudah mengonfigurasi koneksi database ini dengan benar
    $conn = new mysqli("localhost", "root", "", "ebooking"); 

    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }

    $username = $_POST['username'];
    $password = $_POST['password'];

    // Melindungi dari SQL Injection
    $username = $conn->real_escape_string($username);
    
    // Query untuk memeriksa kredensial admin dari tabel 'admin'
    // Mengambil id, username, dan password. Kolom 'nama' tidak relevan untuk login.
    $sql = "SELECT id, username, password FROM admin WHERE username = '$username'"; 
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        // Verifikasi password yang di-hash
        // Pastikan password di DB Anda disimpan menggunakan password_hash()
        if (password_verify($password, $user['password'])) {
            // Karena tidak ada kolom 'role' yang dicek, langsung anggap user ini admin
            // Anda bisa secara manual menetapkan role 'admin' di sesi jika ingin menggunakannya di halaman lain
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = 'admin'; // Menetapkan role secara default di sesi

            header("Location: beranda.php"); // Redirect ke halaman beranda admin
            exit();
        } else {
            $error_message = "Username atau password salah.";
        }
    } else {
        $error_message = "Username atau password salah.";
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Game Point</title>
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

        .login-container {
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

        .login-container .logo {
            height: 120px;
            margin-bottom: 25px;
            filter: drop-shadow(0 0 10px rgba(0, 191, 255, 0.8));
        }

        .login-container h2 {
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

        /* Gaya untuk tombol register */
        .btn-register {
            background-color: transparent;
            border: 2px solid var(--accent-blue);
            color: var(--accent-blue);
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.3s ease, color 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
            width: 100%;
            margin-top: 15px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-register:hover {
            background-color: rgba(0, 191, 255, 0.1);
            color: var(--accent-blue);
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }

    </style>
</head>
<body>

<div class="login-container">
    <img src="img/LogoGP_.png" alt="Logo Game Point" class="logo">
    <h2>Login Admin</h2>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?= $error_message ?>
        </div>
    <?php endif; ?>

    <form action="login_admin.php" method="POST">
        <div class="form-floating mb-3">
            <input type="text" class="form-control" id="username" name="username" placeholder="Username Anda" required>
            <label for="username">Username</label>
        </div>
        <div class="form-floating mb-4">
            <input type="password" class="form-control" id="password" name="password" placeholder="Password Anda" required>
            <label for="password">Password</label>
        </div>
        <button type="submit" class="btn btn-primary">Login</button>
    </form>

    <a href="register_admin.php" class="btn-register">Buat Akun Admin Baru</a>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>