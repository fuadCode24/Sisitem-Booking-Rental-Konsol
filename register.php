<?php
session_start();
// Redirect ke halaman utama jika sudah login
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$message = $_GET['message'] ?? '';
$status = $_GET['status'] ?? '';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Ebooking System</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Oxanium:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Variabel Warna dan Font - Konsisten */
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
            overflow: hidden;
            min-height: 100vh;
            /* === PENTING: Perubahan di sini untuk layout Flexbox === */
            display: flex; /* Menggunakan Flexbox untuk layout utama */
            /* justify-content: center; */ /* Hapus ini agar sidebar menempel kiri */
            /* align-items: center; */ /* Hapus ini agar konten bisa punya align sendiri */
        }

        /* Background efek gaming yang konsisten */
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

        /* Overlay gelap di atas background */
        body::after {
            content: '';
            position: fixed;
            top: 0;
            /* === PENTING: Perubahan di sini untuk overlay agar tidak menutupi sidebar === */
            left: 0; /* Dimulai dari 0 untuk menutupi seluruh lebar */
            width: 100%;
            height: 100%;
            background-color: var(--overlay-dark);
            z-index: -1;
        }

        .register-container {
            background-color: var(--primary-medium);
            padding: 40px;
            border-radius: 15px;
            box-shadow: var(--shadow-deep);
            width: 100%;
            max-width: 450px;
            z-index: 2;
            border: 2px solid var(--accent-blue);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            animation: fadeIn 0.8s ease-out;

            /* === PENTING: Perubahan di sini untuk posisi konten === */
            margin-left: 250px; /* Sebesar lebar sidebar agar tidak tertutup */
            display: flex; /* Tambahkan flex untuk mengatur konten di dalamnya secara vertikal */
            flex-direction: column;
            justify-content: center; /* Pusatkan secara vertikal di dalam containernya */
            align-items: center; /* Pusatkan secara horizontal di dalam containernya */
            flex-grow: 1; /* Biarkan konten mengambil sisa ruang yang tersedia */
            padding-left: 20px; /* Sedikit padding tambahan dari sidebar */
            padding-right: 20px;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: var(--accent-blue);
            font-family: var(--font-heading);
            letter-spacing: 2px;
            text-shadow: 0 0 10px rgba(0, 191, 255, 0.7);
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--text-on-dark);
            font-size: 1.1em;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 15px;
            margin-bottom: 25px;
            border: 1px solid var(--primary-light);
            border-radius: 8px;
            font-size: 1.1em;
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.3);
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: var(--accent-blue);
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.5), 0 0 0 3px rgba(0, 191, 255, 0.3);
            outline: none;
        }

        button {
            width: 100%;
            padding: 15px;
            background: var(--accent-green);
            border: none;
            color: white;
            font-size: 1.2em;
            font-weight: 700;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: var(--shadow-medium);
            letter-spacing: 1px;
        }

        button:hover {
            background: #28A728;
            transform: translateY(-2px);
            box-shadow: var(--shadow-deep);
        }

        p {
            text-align: center;
            margin-top: 25px;
            font-size: 1em;
            color: var(--text-on-dark);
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

        /* Alert styling for messages (if passed back) */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            text-align: center;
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

        /* Sidebar */
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed; /* Membuat sidebar tetap di tempatnya saat scroll */
            top: 0; /* Posisikan di bagian paling atas */
            left: 0; /* Posisikan di bagian paling kiri */
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            padding-top: 30px;
            box-shadow: var(--shadow-deep);
            border-right: 2px solid var(--accent-blue);
            display: flex;
            flex-direction: column;
            align-items: center;
            z-index: 3; /* Pastikan sidebar di atas overlay */
        }

        .sidebar .logo {
            height: 100px;
            margin-bottom: 20px;
            filter: drop-shadow(0 0 8px rgba(0, 191, 255, 0.6));
        }

        .sidebar a {
            display: flex;
            align-items: center;
            color: var(--text-on-dark);
            padding: 15px 25px;
            text-decoration: none;
            width: 100%;
            transition: background-color 0.3s ease, color 0.3s ease, transform 0.2s ease;
            font-weight: 600;
            font-size: 1.1em;
            border-bottom: 1px solid var(--border-subtle);
            box-sizing: border-box; /* Pastikan padding tidak menambah lebar melebihi 100% */
        }

        .sidebar a:last-child {
            border-bottom: none;
        }

        .sidebar a:hover, .sidebar a.active {
            background-color: var(--primary-medium);
            color: var(--accent-blue);
            transform: translateX(5px);
        }

        .sidebar a .nav-icon {
            height: 24px;
            margin-right: 15px;
            filter: invert(100%) brightness(1.5);
            transition: filter 0.3s ease;
        }

        .sidebar a:hover .nav-icon, .sidebar a.active .nav-icon {
            filter: invert(70%) sepia(100%) saturate(2000%) hue-rotate(180deg) brightness(1.2);
        }

        /* Responsive */
        @media (max-width: 992px) {
            /* Untuk layar yang lebih kecil, mungkin Anda ingin sidebar tersembunyi
               atau menjadi overlay yang bisa dibuka/ditutup.
               Untuk saat ini, kita akan membuatnya tetap di kiri tapi konten akan menyesuaikan. */
            .sidebar {
                width: 200px; /* Sidebar sedikit lebih kecil */
            }
            .register-container {
                margin-left: 200px; /* Menyesuaikan dengan lebar sidebar yang baru */
                max-width: calc(100% - 220px); /* Memungkinkan konten mengambil lebih banyak ruang jika perlu */
            }
        }

        @media (max-width: 768px) {
            /* Pada tablet dan mobile, sidebar mungkin tidak ideal di kiri.
               Anda bisa menyembunyikannya dan menggunakan tombol hamburger,
               atau membuatnya menjadi full-width di bagian atas atau bawah. */
            body {
                flex-direction: column; /* Ubah layout menjadi kolom */
                align-items: center; /* Pusatkan konten */
                overflow-y: auto; /* Izinkan scroll vertikal */
            }
            .sidebar {
                position: relative; /* Buat sidebar tidak fixed lagi */
                width: 100%; /* Lebar penuh */
                height: auto; /* Tinggi menyesuaikan konten */
                padding-top: 15px;
                border-right: none;
                border-bottom: 2px solid var(--accent-blue); /* Garis di bawah sidebar */
                box-shadow: var(--shadow-medium);
            }
            .sidebar .logo {
                height: 80px;
                margin-bottom: 15px;
            }
            .sidebar a {
                padding: 10px 20px;
                font-size: 1em;
            }
            .register-container {
                margin-left: 0; /* Hapus margin kiri */
                margin-top: 20px; /* Beri jarak dari sidebar di atasnya */
                padding: 30px 25px;
                max-width: 90%; /* Ambil 90% lebar viewport */
            }
            h2 {
                font-size: 1.8em;
                margin-bottom: 25px;
            }
            label {
                font-size: 1em;
            }
            input[type="text"],
            input[type="password"],
            button {
                padding: 12px;
                font-size: 1em;
            }
        }
    </style>
</head>
<body>
<div class="sidebar">
    <img src="img/LogoGP_.png" alt="Logo" class="logo">
    <a href="beranda.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'beranda.php') ? 'active' : '' ?>">
        <img src="img/beranda.svg" alt="Beranda" class="nav-icon"> Beranda
    </a>
    <a href="admin_booking.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin_booking.php') ? 'active' : '' ?>">
        <img src="img/req.svg" alt="Request" class="nav-icon"> Request Bookingan
    </a>
    <a href="payment.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'payment.php') ? 'active' : '' ?>">
        <img src="img/payment.svg" alt="Payment" class="nav-icon"> Payment
    </a>
    <a href="register.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'register.php') ? 'active' : '' ?>">
        <img src="img/bookWalk.svg" alt="Walk In" class="nav-icon"> Pendaftaran akun Pelanggan
    </a>
    <a href="logout_admin.php">
        <img src="img/logout.svg" alt="Logout" class="nav-icon"> Logout
    </a>
</div>
<div class="register-container">
    <h2>Request Akun</h2>
    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $status ?>">
            <?= $message ?>
        </div>
    <?php endif; ?>
    <form method="POST" action="register_proses.php">
        <div class="form-group">
            <label for="nama">Nama Lengkap:</label>
            <input type="text" name="nama" id="nama" required autocomplete="name">
        </div>
        <div class="form-group">
            <label for="username">Masukan Username:</label>
            <input type="text" name="username" id="username" required autocomplete="new-username">
        </div>
        <div class="form-group">
            <label for="password">Masukan Password:</label>
            <input type="password" name="password" id="password" required autocomplete="new-password">
        </div>
        <button type="submit">Daftar Akun</button>
    </form>
    <p>Sudah punya akun? <a href="login.php">Login Sekarang</a></p>
</div>

</body>
</html>