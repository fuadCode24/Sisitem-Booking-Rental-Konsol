<?php
session_start();
// Opsional: Redirect jika user sudah login.
// Jika Anda ingin pelanggan yang sudah login tidak bisa mengakses halaman ini, aktifkan kode di bawah.
/*
if (isset($_SESSION['user'])) {
    header("Location: index.php"); // Atau ke halaman dashboard pelanggan
    exit();
}
*/

// Ambil pesan dari URL jika ada (setelah redirect dari proses_request_akun.php)
$message = $_GET['message'] ?? '';
$status = $_GET['status'] ?? ''; // 'success' atau 'danger'

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Akun - Ebooking System</title>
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
            overflow: hidden; /* Mencegah scrollbar */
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

        .request-container {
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
        input[type="date"],
        input[type="tel"] {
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
            box-sizing: border-box; /* Penting agar padding tidak menambah lebar */
        }

        /* Styling khusus untuk placeholder dan ikon kalender input date di beberapa browser */
        input[type="date"]::-webkit-datetime-edit { color: var(--text-on-dark); }
        input[type="date"]::-webkit-datetime-edit-fields-wrapper { color: var(--text-on-dark); }
        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(1); /* Membuat ikon kalender putih */
            cursor: pointer;
        }

        input[type="text"]:focus,
        input[type="date"]:focus,
        input[type="tel"]:focus {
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

        /* Alert styling */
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

        /* Responsive */
        @media (max-width: 576px) {
            .request-container {
                margin: 20px;
                padding: 30px 25px;
            }
            h2 {
                font-size: 1.8em;
                margin-bottom: 25px;
            }
            label {
                font-size: 1em;
            }
            input[type="text"],
            input[type="date"],
            input[type="tel"],
            button {
                padding: 12px;
                font-size: 1em;
            }
        }
    </style>
</head>
<body>

<div class="request-container">
    <h2>Ajukan Akun Baru</h2>

    <?php if (!empty($message) && $status == 'success'): ?>
        <div class="alert alert-success">
            <?= $message ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($message) && $status == 'danger'): ?>
        <div class="alert alert-danger">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <p>Silakan isi data di bawah ini untuk mengajukan pembuatan akun.</p>
    <p>Admin akan menghubungi Anda melalui WhatsApp setelah akun selesai dibuat.</p>
    
    <form method="POST" action="proses_request_akun.php">
        <div class="form-group">
            <label for="nama_lengkap">Nama Lengkap:</label>
            <input type="text" name="nama_lengkap" id="nama_lengkap" required autocomplete="name">
        </div>
        <div class="form-group">
            <label for="tanggal_lahir">Tanggal Lahir:</label>
            <input type="date" name="tanggal_lahir" id="tanggal_lahir" required>
        </div>
        <div class="form-group">
            <label for="nomor_whatsapp">Nomor WhatsApp:</label>
            <input type="tel" name="nomor_whatsapp" id="nomor_whatsapp" pattern="[0-9]{10,15}" title="Masukkan nomor WhatsApp yang valid (contoh: 081234567890)" placeholder="Contoh: 081234567890" required>
        </div>
        <button type="submit">Kirim Permintaan Akun</button>
    </form>
    <p>Sudah punya akun? <a href="login.php">Login Sekarang</a></p>
</div>

</body>
</html>