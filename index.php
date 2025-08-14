<?php
// Pastikan session sudah dimulai di awal
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengambil notifikasi dari session, jika ada
$notifs = isset($_SESSION['notifications']) ? $_SESSION['notifications'] : [];

// Koneksi ke database
$conn = new mysqli("localhost", "root", "", "ebooking");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Daftar ruangan
$rooms = array_merge(
    array_map(fn($i) => "Reguler $i", range(1, 8)),
    array_map(fn($i) => "VIP $i", range(1, 3)),
    array_map(fn($i) => "VVIP $i", range(1, 3))
);

// Mendapatkan tanggal dari GET request atau tanggal hari ini
$date = $_GET['date'] ?? date('Y-m-d');

// Mengambil data booking untuk tanggal yang dipilih
$bookings = [];
$stmt = $conn->prepare("SELECT room_name, start_hour, duration FROM bookings WHERE booking_date = ? AND status = 'booked'");
$stmt->bind_param("s", $date);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    for ($i = 0; $i < $row['duration']; $i++) {
        $hour = ($row['start_hour'] + $i) % 24;
        $bookings[$row['room_name']][$hour] = true;
    }
}

// --- LOGIKA BOOKING (DIKEMBALIKAN KE VERSI ASLI ANDA) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_booking'])) {
    // Mengambil data dari form
    $nama = htmlspecialchars($_POST['nama'] ?? '');
    $room = $_POST['room'] ?? '';
    $book_date = $_POST['tanggal'] ?? '';
    $start = isset($_POST['jam_mulai']) ? (int)$_POST['jam_mulai'] : null;
    $dur = isset($_POST['durasi']) ? (int)$_POST['durasi'] : null;

    // Cek konflik booking
    $conflict = false;
    $stmt = $conn->prepare("SELECT start_hour, duration FROM bookings WHERE room_name=? AND booking_date=? AND status = 'booked'"); // Hanya cek yang sudah 'booked'
    $stmt->bind_param("ss", $room, $book_date);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        for ($i = 0; $i < $row['duration']; $i++) {
            $existing_hour = ($row['start_hour'] + $i) % 24;
            for ($j = 0; $j < $dur; $j++) {
                if ($existing_hour == (($start + $j) % 24)) {
                    $conflict = true;
                    break 2; // Keluar dari kedua loop jika ada konflik
                }
            }
        }
    }

    // Jika tidak ada konflik, simpan booking
    if (!$conflict) {
        $stmt = $conn->prepare("INSERT INTO bookings (nama, room_name, booking_date, start_hour, duration, status) VALUES (?, ?, ?, ?, ?, 'request')");
        // Perhatikan: di sini saya mengembalikan ke `nama` dari form, bukan `id_user`.
        // Jika Anda ingin menggunakan id_user, pastikan kolomnya ada di tabel bookings dan sesuaikan bind_param.
        $stmt->bind_param("sssii", $nama, $room, $book_date, $start, $dur);
        if ($stmt->execute()) {
            $_SESSION['notifications'][] = "Booking berhasil! Menunggu konfirmasi admin."; // Tambahkan notifikasi ke session
            header("Location: index.php?date=$book_date"); // Redirect untuk mencegah resubmission form
            exit();
        } else {
            $_SESSION['notifications'][] = "Gagal menyimpan booking. Silakan coba lagi.";
            header("Location: index.php?date=$book_date");
            exit();
        }
    } else {
        $_SESSION['notifications'][] = "Slot tersebut sudah dibooking. Silakan pilih jam lain.";
        header("Location: index.php?date=$book_date");
        exit();
    }
}
// --- AKHIR LOGIKA BOOKING ---
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Point Tasikmalaya - Jadwal & Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Oxanium:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Variabel Warna dan Font yang Diperbarui */
        :root {
            --primary-dark: #1A2C3C; /* Biru Gelap - untuk background header, footer, atau elemen penting */
            --primary-medium: #2F4154; /* Biru Keabu-abuan Sedang */
            --primary-light: #4A637F; /* Biru Keabu-abuan Lebih Terang */
            --accent-blue: #00BFFF; /* Biru Cerah (Deep Sky Blue) - Aksen utama, tombol, hover */
            --accent-red: #FF4500; /* Merah Oranye (Orange Red) - Danger, logout */
            --accent-green: #32CD32; /* Hijau Limau (Lime Green) - Success, free status */
            --text-on-dark: #F0F8FF; /* Putih Kebiruan (AliceBlue) - Teks di latar belakang gelap */
            --text-on-light: #2D3436; /* Abu-abu Gelap - Teks di latar belakang terang */
            --overlay-dark: rgba(0, 0, 0, 0.6); /* Overlay gelap transparan */
            --overlay-light: rgba(255, 255, 255, 0.9); /* Overlay putih transparan untuk konten */
            --border-subtle: rgba(255, 255, 255, 0.1); /* Garis border halus di elemen gelap */
            --shadow-deep: 0 5px 20px rgba(0, 0, 0, 0.4); /* Bayangan dalam untuk elemen penting */
            --shadow-medium: 0 2px 10px rgba(0, 0, 0, 0.25); /* Bayangan sedang */

            /* Font Family */
            --font-heading: 'Orbitron', sans-serif; /* Font futuristik untuk judul */
            --font-body: 'Oxanium', sans-serif; /* Font yang mudah dibaca, sedikit gaya game */
        }

        /* Fungsi untuk darken color - tidak didukung langsung di CSS, harus manual atau preprocessor */
        /* Sebagai workaround, kita akan menentukan warna darken secara manual di properti hover */
        .darken-accent-red-10 { background-color: #CC3700; } /* manual darken dari #FF4500 */
        .darken-accent-blue-10 { background-color: #009ACD; } /* manual darken dari #00BFFF */
        .darken-accent-green-8 { background-color: #28A728; } /* manual darken dari #32CD32 */


        body {
            margin: 0;
            font-family: var(--font-body);
            color: var(--text-on-dark); /* Default teks body berwarna terang */
            position: relative;
            z-index: 1;
            overflow-x: hidden;
            min-height: 100vh; /* Pastikan body mengambil tinggi penuh viewport */
            display: flex; /* Menggunakan flexbox untuk tata letak utama */
            flex-direction: column; /* Konten disusun kolom */
        }

        /* Pseudo-element untuk gambar background yang buram */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('img/gtaBG.jpg'); /* Pastikan path ini benar */
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            z-index: -2;
            filter: blur(8px); /* Tingkat keburaman sedikit ditingkatkan */
            -webkit-filter: blur(8px);
            transform: scale(1.03); /* Sedikit lebih zoom untuk menghindari tepi buram */
            transition: filter 0.3s ease; /* Transisi halus untuk efek blur */
        }

        /* Overlay semi-transparan di atas gambar buram untuk meningkatkan kontras teks */
        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: var(--overlay-dark); /* Menggunakan variabel overlay gelap */
            z-index: -1;
        }

        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background-color: var(--primary-dark); /* Menggunakan primary-dark untuk background header */
            color: var(--text-on-dark);
            padding: 10px 25px; /* Padding sedikit lebih besar */
            position: sticky; /* Sticky header saat scroll */
            top: 0;
            z-index: 100; /* Z-index sangat tinggi agar selalu di atas */
            box-shadow: var(--shadow-deep); /* Bayangan lebih dalam */
            border-bottom: 2px solid var(--accent-blue); /* Garis bawah aksen */
        }

        .header-buttons {
            display: flex;
            align-items: center;
            gap: 15px; /* Jarak antar tombol dan teks lebih besar */
        }

        .header-buttons a, .header-buttons span {
            font-size: 1.05rem; /* Ukuran font sedikit lebih besar */
            font-weight: 600; /* Lebih tebal */
            text-shadow: 0 0 5px rgba(0,0,0,0.5); /* Bayangan teks ringan */
        }

        .header-buttons a {
            background-color: var(--accent-red);
            color: white;
            padding: 8px 16px; /* Padding tombol lebih besar */
            border-radius: 6px; /* Border radius sedikit lebih besar */
            text-decoration: none;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: var(--shadow-medium);
            border: 1px solid rgba(255,255,255,0.2); /* Border halus */
        }

        .header-buttons a:hover {
            background-color: #CC3700; /* Menggunakan manual darken */
            transform: translateY(-2px); /* Sedikit naik saat hover */
        }

        .notification-wrapper {
            position: relative;
        }

        #notif-btn {
            background-color: var(--accent-blue);
            border: none;
            padding: 8px 16px;
            color: white;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
            font-weight: 600;
            box-shadow: var(--shadow-medium);
            border: 1px solid rgba(255,255,255,0.2);
        }

        #notif-btn:hover {
            background-color: #009ACD; /* Menggunakan manual darken */
            transform: translateY(-2px);
        }

        .notif-dropdown {
            display: none;
            position: absolute;
            top: 100%; /* Turun di bawah tombol */
            right: 0;
            background-color: var(--overlay-light); /* Background dropdown lebih terang */
            color: var(--text-on-light); /* Teks gelap di dropdown */
            min-width: 300px; /* Lebar minimum dropdown */
            box-shadow: var(--shadow-medium);
            border-radius: 8px; /* Sudut lebih melengkung */
            padding: 15px;
            z-index: 1000;
            opacity: 0; /* Mulai tersembunyi */
            transform: translateY(10px); /* Mulai sedikit di bawah */
            transition: opacity 0.3s ease, transform 0.3s ease;
            border: 1px solid var(--border-subtle);
        }

        .notification-wrapper:hover .notif-dropdown {
            display: block;
            opacity: 1; /* Muncul penuh */
            transform: translateY(0); /* Kembali ke posisi normal */
        }

        .notif-dropdown p {
            margin-bottom: 8px;
            border-bottom: 1px solid rgba(0,0,0,0.05); /* Garis pemisah notifikasi */
            padding-bottom: 8px;
        }
        .notif-dropdown p:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }


        .logo-title {
            display: flex;
            align-items: center;
            gap: 15px; /* Jarak antara logo dan judul */
        }

        .logo {
            height: 80px; /* Ukuran logo sedikit lebih besar */
            filter: drop-shadow(0 0 8px rgba(0, 191, 255, 0.6)); /* Efek glow pada logo */
        }

        .logo-title h2 {
            color: var(--text-on-dark); /* Warna teks putih kebiruan */
            font-family: var(--font-heading); /* Menggunakan font Orbitron */
            font-size: 2.5em; /* Ukuran font lebih besar untuk judul */
            font-weight: 700; /* Bold */
            text-shadow: 0 0 10px var(--accent-blue), 0 0 20px rgba(0, 191, 255, 0.4); /* Efek glow pada teks */
            margin: 0;
            letter-spacing: 2px; /* Jarak antar huruf */
        }

        .nav {
            background-color: var(--primary-medium); /* Background semi-transparan untuk navbar */
            border-radius: 0 0 10px 10px; /* Sudut lebih melengkung di bawah */
            padding: 12px 0; /* Padding sedikit lebih besar */
            position: relative;
            z-index: 50; /* Di bawah header, di atas konten */
            box-shadow: var(--shadow-medium);
            border-top: 1px solid var(--border-subtle); /* Garis atas halus */
        }

        .nav-item {
            margin: 0 20px; /* Jarak antar item nav lebih besar */
        }

        .nav-icon {
            height: 22px; /* Ukuran ikon sedikit lebih besar */
            margin-right: 8px;
            vertical-align: middle;
            filter: drop-shadow(0 0 3px rgba(255,255,255,0.5)); /* Bayangan ringan pada ikon */
        }

        .nav-link {
            padding: 10px 18px; /* Padding nav link lebih besar */
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-on-dark); /* Warna teks navigasi terang */
            font-weight: 700; /* Lebih tebal */
            text-decoration: none;
            transition: color 0.3s ease, background-color 0.3s ease, transform 0.2s ease;
            border-radius: 8px; /* Border radius untuk hover/aktif */
            text-shadow: 0 0 5px rgba(0,0,0,0.3);
        }

        .nav-link:hover {
            color: var(--accent-blue); /* Warna aksen saat hover */
            background-color: rgba(255, 255, 255, 0.1); /* Background transparan saat hover */
            transform: translateY(-2px); /* Efek naik saat hover */
        }

        .nav-link.active {
            color: var(--accent-blue); /* Warna untuk menu aktif */
            background-color: rgba(0, 191, 255, 0.15); /* Background aksen transparan untuk aktif */
            border-bottom: 3px solid var(--accent-blue); /* Garis bawah aksen untuk aktif */
            border-radius: 0 0 8px 8px; /* Hanya di bagian bawah */
            text-underline-offset: 4px; /* Menghilangkan underline asli */
            text-decoration: none; /* Menghilangkan underline asli */
        }

        .content {
            flex-grow: 1; /* Memastikan konten mengisi ruang yang tersedia */
            max-width: 1200px; /* Lebar maksimal konten sedikit lebih besar */
            margin: 30px auto;
            background-color: var(--overlay-light); /* Background putih semi-transparan untuk konten utama */
            padding: 30px; /* Padding lebih besar */
            border-radius: 12px; /* Sudut lebih melengkung */
            box-shadow: var(--shadow-deep); /* Bayangan lebih dalam */
            color: var(--text-on-light); /* Warna teks default untuk konten */
            border: 1px solid rgba(0,0,0,0.1); /* Border halus */
        }

        h1, h2, h3 {
            color: var(--primary-dark); /* Warna judul yang konsisten dan gelap */
            font-family: var(--font-heading); /* Menggunakan font Orbitron untuk judul */
            letter-spacing: 1px;
            margin-bottom: 20px; /* Spasi bawah judul */
        }

        p {
            line-height: 1.6; /* Keterbacaan paragraf lebih baik */
        }

        table {
            border-collapse: separate; /* Menggunakan separate untuk border-radius */
            border-spacing: 0; /* Menghilangkan spasi antar sel */
            width: 100%;
            background-color: white;
            border-radius: 10px; /* Border-radius untuk tabel */
            overflow: hidden; /* Penting untuk border-radius pada tabel */
            box-shadow: var(--shadow-medium);
            margin-top: 25px; /* Jarak atas tabel */
            border: 1px solid var(--border-subtle); /* Border luar tabel */
        }

        th, td {
            padding: 12px 10px; /* Padding sel lebih besar */
            text-align: center;
            border: 1px solid rgba(0,0,0,0.1); /* Border sel yang lebih halus */
            font-size: 0.95rem; /* Ukuran font sedikit disesuaikan */
            word-break: break-word;
            color: var(--text-on-light);
        }

        th {
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            font-weight: 700;
            position: sticky; /* Sticky header tabel */
            top: 0; /* Agar header tabel tetap terlihat saat scroll */
            z-index: 10; /* Di atas sel, di bawah header utama */
        }

        td.free {
            background-color: var(--accent-green);
            color: white;
            font-weight: bold;
            transition: background-color 0.2s ease;
        }
        td.free:hover {
            background-color: #28A728; /* Menggunakan manual darken */
            cursor: pointer; /* Menandakan bisa diklik */
        }

        td.booked {
            background-color: var(--accent-red);
            color: white;
            font-weight: bold;
            cursor: not-allowed; /* Kursor tidak diizinkan */
            opacity: 0.8; /* Sedikit lebih redup */
        }
        td.booked:hover {
            opacity: 1; /* Kembali normal saat hover */
        }

        form {
            background-color: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: var(--shadow-medium);
            margin-top: 30px;
            border: 1px solid rgba(0,0,0,0.1);
        }

        form label {
            display: block;
            margin-bottom: 12px; /* Jarak antar label */
            font-weight: 600;
            color: var(--text-on-light);
        }

        form input, form select {
            font-size: 1rem;
            padding: 10px; /* Padding input lebih besar */
            width: 100%;
            box-sizing: border-box;
            border: 1px solid rgba(0,0,0,0.2); /* Border input, pakai rgba agar sedikit transparan dengan background form */
            border-radius: 5px;
            color: var(--text-on-light);
            background-color: #F8F8F8; /* Background input sedikit abu-abu */
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        form input:focus, form select:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(0, 191, 255, 0.2); /* Efek fokus glow */
            outline: none; /* Hilangkan outline default browser */
        }

        form button {
            background: var(--accent-blue);
            color: white;
            border: none;
            padding: 12px 20px; /* Padding tombol lebih besar */
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-top: 20px; /* Jarak atas tombol */
            box-shadow: var(--shadow-medium);
        }

        form button:hover {
            background: #009ACD; /* Menggunakan manual darken */
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 191, 255, 0.4); /* Efek bayangan lebih menonjol */
        }

        /* Input khusus read-only agar terlihat berbeda */
        form input[readonly] {
            background-color: #E0E0E0; /* Background abu-abu */
            cursor: not-allowed;
            border-color: #CCC;
        }


        .status-message {
            padding: 15px; /* Padding lebih besar */
            border-radius: 8px;
            margin: 20px 0; /* Margin lebih besar */
            color: white;
            font-weight: bold;
            text-align: center;
            box-shadow: var(--shadow-medium);
            border: 1px solid rgba(255,255,255,0.2);
            animation: fadein 0.5s; /* Animasi fade in */
        }

        .status-message.success {
            background: var(--accent-green);
        }

        .status-message.error {
            background: var(--accent-red);
        }

        hr {
            margin: 50px 0 30px; /* Margin lebih besar */
            border-top: 1px dashed rgba(0,0,0,0.2); /* Garis putus-putus halus, disesuaikan agar cocok dengan background terang */
        }

        /* Footer */
        .footer {
            margin-top: auto; /* Mendorong footer ke bawah */
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            text-align: center;
            padding: 20px;
            font-size: 0.9em;
            border-top: 2px solid var(--accent-blue);
            box-shadow: 0 -2px 10px rgba(0,0,0,0.3);
            z-index: 50; /* Di atas background buram */
        }

        /* Animasi */
        @keyframes fadein {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Perbaikan kecil: Bootstrap nav-underline defaultnya warna biru. */
        /* Kita sudah override dengan nav-link active di atas, jadi ini tidak terlalu penting. */
        /* Jika ada isu, mungkin perlu override lebih spesifik. */

    </style>
</head>
<body>
<div class="header">
    <div class="logo-title">
        <img src="img/LogoGP_.png" alt="Logo Game Point" class="logo">
        <h2>GAME POINT TASIKMALAYA</h2>
    </div>
    <div class="header-buttons">
        <?php if (isset($_SESSION['user'])): ?>
            <div class="notification-wrapper">
                <button id="notif-btn">🔔 Notifikasi</button>
                <div id="notif-dropdown" class="notif-dropdown">
                    <?php if (!empty($notifs)): ?>
                        <?php foreach ($notifs as $notif): ?>
                            <p><?= htmlspecialchars($notif) ?></p>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Tidak ada notifikasi baru.</p>
                    <?php endif; ?>
                    <?php unset($_SESSION['notifications']); // clear setelah ditampilkan ?>
                </div>
            </div>
            <span>Halo, <strong><?= htmlspecialchars($_SESSION['user']['nama']) ?></strong></span>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="request_akun_pelanggan.php">Daftar</a>
        <?php endif; ?>
    </div>
</div>
<?php if (isset($_SESSION['user'])): ?>
    <ul class="nav justify-content-center nav-underline">
      <li class="nav-item">
        <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>" aria-current="page" href="index.php">
            <img src="img/date.svg" alt="Jadwal" class="nav-icon"> Jadwal dan Pembookingan
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'status_bookingan.php') ? 'active' : '' ?>" href="status_bookingan.php">
            <img src="img/list.svg" alt="Status" class="nav-icon"> Status Pembookingan
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'riwayat.php') ? 'active' : '' ?>" href="riwayat.php">
            <img src="img/history.svg" alt="Riwayat" class="nav-icon"> Riwayat Bookingan
        </a>
      </li>
    </ul>
<?php endif; ?>
<div class="content">
    <h2>Live Schedule</h2>
    <p><strong>Jam Operasional:</strong> 08:00 WIB - 02:00 WIB</p>

    <form method="get" class="form-filter">
        <label>Tanggal:
            <input type="date" name="date" value="<?= $date ?>">
        </label>
        <button type="submit">Tampilkan</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Room</th>
                <?php
                // Header jam dari 08:00 sampai 01:00 (hari berikutnya)
                for ($i = 8; $i <= 23; $i++) {
                    echo "<th>$i:00</th>";
                }
                for ($i = 0; $i <= 1; $i++) {
                    echo "<th>0$i:00</th>"; // Format 00:00, 01:00
                }
                ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rooms as $room): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($room) ?></strong></td>
                    <?php
                    // Display cells for 08:00 to 01:00
                    for ($i = 8; $i <= 23; $i++) {
                        $status = isset($bookings[$room][$i]) ? 'booked' : 'free';
                        echo "<td class='$status'>" . ucfirst($status) . "</td>";
                    }
                    for ($i = 0; $i <= 1; $i++) {
                        $status = isset($bookings[$room][$i]) ? 'booked' : 'free';
                        echo "<td class='$status'>" . ucfirst($status) . "</td>";
                    }
                    ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <hr>

    <?php
    // Menampilkan notifikasi yang disimpan di session
    if (!empty($notifs)) {
        foreach ($notifs as $notif) {
            // Asumsi pesan error/success sudah ditentukan dalam logika booking di atas
            if (strpos($notif, 'berhasil') !== false) {
                echo "<div class='status-message success'>$notif</div>";
            } else {
                echo "<div class='status-message error'>$notif</div>";
            }
        }
        // Bersihkan notifikasi setelah ditampilkan
        unset($_SESSION['notifications']);
    }
    ?>

    <?php if (isset($_SESSION['user'])): ?>
        <h3>Form Booking Ruangan</h3>
        <form method="post">
            <label>Nama:
                <input type="text" name="nama" value="<?= htmlspecialchars($_SESSION['user']['nama']) ?>" readonly required>
            </label>
            <label>Ruangan:
                <select name="room" required>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= htmlspecialchars($r) ?>"><?= htmlspecialchars($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Tanggal Booking:
                <input type="date" name="tanggal" value="<?= $date ?>" min="<?= date('Y-m-d') ?>" required>
            </label>
            <label>Jam Mulai:
                <input type="number" name="jam_mulai" min="0" max="23" required>
            </label>
            <label>Durasi (jam):
                <input type="number" name="durasi" min="1" max="4" required>
            </label>
            <button type="submit" name="submit_booking">Booking Sekarang</button>
        </form>
    <?php else: ?>
        <p class="status-message error">Silakan <a href="login.php" style="color: yellow; text-decoration: underline;">login</a> untuk melakukan booking.</p>
    <?php endif; ?>
</div>

<footer class="footer">
    <p>&copy; <?= date('Y') ?> Game Point Tasikmalaya. All rights reserved.</p>
    <p>SEGERA BOOKING!!!</p>
</footer>

</body>
</html>
<?php $conn->close(); ?>