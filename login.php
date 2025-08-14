<?php
session_start();
// Redirect ke halaman utama jika sudah login
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit(); // Penting: Hentikan eksekusi setelah redirect
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Ebooking System</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Oxanium:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Variabel Warna dan Font - Konsisten */
        :root {
            --primary-dark: #1A2C3C; /* Sangat gelap, mendekati hitam kebiruan */
            --primary-medium: #2F4154; /* Biru keabu-abuan gelap */
            --primary-light: #4A637F; /* Biru keabu-abuan medium */
            --accent-blue: #00BFFF; /* Deep Sky Blue - Aksen utama */
            --accent-red: #FF4500; /* OrangeRed - Aksen peringatan/danger */
            --accent-green: #32CD32; /* LimeGreen - Aksen sukses */
            --text-on-dark: #F0F8FF; /* AliceBlue - Teks terang untuk background gelap */
            --text-on-light: #2D3436; /* Charcoal - Teks gelap untuk background terang */
            --overlay-dark: rgba(0, 0, 0, 0.6); /* Overlay gelap transparan */
            --overlay-light: rgba(255, 255, 255, 0.9); /* Overlay terang transparan */
            --border-subtle: rgba(255, 255, 255, 0.1); /* Border tipis untuk elemen gelap */
            --shadow-deep: 0 5px 20px rgba(0, 0, 0, 0.4); /* Bayangan dalam */
            --shadow-medium: 0 2px 10px rgba(0, 0, 0, 0.25); /* Bayangan sedang */

            --font-heading: 'Orbitron', sans-serif;
            --font-body: 'Oxanium', sans-serif;
        }

        body {
            margin: 0;
            font-family: var(--font-body);
            color: var(--text-on-dark); /* Default teks terang */
            position: relative;
            z-index: 1;
            overflow: hidden; /* Pastikan tidak ada scrollbar di body */
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        /* Background efek gaming yang konsisten */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('img/gtaBG.jpg'); /* Ganti dengan gambar BG gaming Anda */
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            z-index: -2; /* Di bawah overlay */
            filter: blur(8px); /* Efek blur pada background */
            -webkit-filter: blur(8px);
            transform: scale(1.03); /* Sedikit zoom untuk mengisi blur */
            transition: filter 0.3s ease;
        }

        /* Overlay gelap di atas background */
        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: var(--overlay-dark); /* Overlay yang lebih gelap */
            z-index: -1; /* Di atas background, di bawah konten */
        }

        .login-container {
            background-color: var(--primary-medium); /* Warna kartu login */
            padding: 40px;
            border-radius: 15px; /* Sudut lebih melengkung */
            box-shadow: var(--shadow-deep); /* Bayangan yang lebih dalam */
            width: 100%;
            max-width: 450px; /* Sedikit lebih lebar */
            z-index: 2; /* Pastikan di atas overlay */
            border: 2px solid var(--accent-blue); /* Border aksen */
            backdrop-filter: blur(5px); /* Efek blur pada kartu */
            -webkit-backdrop-filter: blur(5px);
            animation: fadeIn 0.8s ease-out; /* Animasi fade-in */
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: var(--accent-blue); /* Judul dengan warna aksen */
            font-family: var(--font-heading); /* Font judul gaming */
            letter-spacing: 2px;
            text-shadow: 0 0 10px rgba(0, 191, 255, 0.7); /* Efek cahaya */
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
            border: 1px solid var(--primary-light); /* Border input */
            border-radius: 8px;
            font-size: 1.1em;
            background-color: var(--primary-dark); /* Background input gelap */
            color: var(--text-on-dark);
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.3); /* Bayangan dalam */
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: var(--accent-blue);
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.5), 0 0 0 3px rgba(0, 191, 255, 0.3); /* Cahaya saat fokus */
            outline: none;
        }

        button {
            width: 100%;
            padding: 15px;
            background: var(--accent-green); /* Tombol login hijau */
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
            background: #28A728; /* Darker green */
            transform: translateY(-2px); /* Efek angkat saat hover */
            box-shadow: var(--shadow-deep);
        }

        p {
            text-align: center;
            margin-top: 25px;
            font-size: 1em;
            color: var(--text-on-dark);
        }

        a {
            color: var(--accent-blue); /* Link dengan warna aksen */
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease, text-shadow 0.3s ease;
        }

        a:hover {
            text-decoration: underline;
            color: #00E5FF; /* Warna sedikit lebih terang saat hover */
            text-shadow: 0 0 8px rgba(0, 191, 255, 0.8);
        }

        /* Responsive */
        @media (max-width: 576px) {
            .login-container {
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
            input[type="password"],
            button {
                padding: 12px;
                font-size: 1em;
            }
        }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Login User</h2>
    <form method="POST" action="login_proses.php">
        <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" name="username" id="username" required autocomplete="username">
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" name="password" id="password" required autocomplete="current-password">
        </div>
        <button type="submit">Login</button>
    </form>
    <p>Belum punya akun? <a href="request_akun_pelanggan.php">Daftar Member Sekarang</a></p>
</div>

</body>
</html>