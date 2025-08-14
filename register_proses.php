<?php
session_start();

// Redirect ke halaman utama jika sudah login (opsional)
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$success_message = "";
$error_message = "";

// Koneksi ke database
$conn = new mysqli("localhost", "root", "", "ebooking"); // Ganti 'ebooking' jika nama database berbeda

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Proses jika form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Validasi input dasar
    if (empty($nama) || empty($username) || empty($password)) {
        $error_message = "Semua field harus diisi.";
    } elseif (strlen($username) < 4) { // Contoh: minimal panjang username 4 karakter
        $error_message = "Username minimal 4 karakter.";
    } elseif (strlen($password) < 6) { // Contoh: minimal panjang password 6 karakter
        $error_message = "Password minimal 6 karakter.";
    } elseif ($username === $password) { // Validasi: Username dan Password tidak boleh sama
        $error_message = "Username dan Password tidak boleh sama.";
    } else {
        // 1. Validasi: Cek apakah username sudah ada di tabel 'admin'
        // Tabel Anda adalah 'admin' berdasarkan image_deb541.png dan image_5d6659.png
        $stmt = $conn->prepare("SELECT id FROM user WHERE username = ?"); 
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error_message = "Username sudah digunakan. Silakan pilih username lain.";
        } else {
            // Hash password sebelum disimpan ke database
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Masukkan data pengguna baru ke tabel 'admin'
            // Pastikan kolom 'nama' di database Anda bertipe VARCHAR(100) seperti di image_deb541.png
            $stmt = $conn->prepare("INSERT INTO user (nama, username, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $nama, $username, $hashed_password);

            if ($stmt->execute()) {
                $success_message = "Registrasi berhasil! Anda sekarang bisa <a href='login.php' class='alert-link'>Login di sini</a>.";
            } else {
                $error_message = "Terjadi kesalahan saat mendaftar: " . $stmt->error;
            }
        }
        if (isset($stmt)) { // Pastikan $stmt ada sebelum ditutup
            $stmt->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pendaftaran Akun - Ebooking System</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Oxanium:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* CSS yang sama dengan halaman register.php Anda */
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

        .message-container { /* Ganti dari .register-container */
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

        h2 {
            font-family: var(--font-heading);
            color: var(--primary-dark);
            margin-bottom: 30px;
            letter-spacing: 1.5px;
            text-shadow: 0 0 8px rgba(0,0,0,0.1);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .alert-success {
            background-color: rgba(50, 205, 50, 0.9);
            color: white;
            border-color: var(--accent-green);
        }

        .alert-danger {
            background-color: rgba(255, 69, 0, 0.9);
            color: white;
            border-color: var(--accent-red);
        }

        .alert-link {
            color: white;
            text-decoration: underline;
        }
        .alert-link:hover {
            color: lightgray;
        }

        p {
            margin-top: 25px;
            font-size: 1em;
            color: var(--text-on-light);
        }

        a {
            color: var(--accent-blue);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease, text-shadow 0.3s ease;
        }

        a:hover {
            text-decoration: underline;
            color: #00E5FF;
            text-shadow: 0 0 8px rgba(0, 191, 255, 0.8);
        }
    </style>
</head>
<body>

<div class="message-container">
    <h2>Status Pendaftaran Akun</h2>

    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success">
            <?= $success_message ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger">
            <?= $error_message ?>
        </div>
    <?php endif; ?>

    <p>Kembali ke <a href="login.php">Halaman Login</a></p>
</div>

</body>
</html>