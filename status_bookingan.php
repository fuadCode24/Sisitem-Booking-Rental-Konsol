<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = new mysqli("localhost", "root", "", "ebooking");
if ($conn->connect_error) die("Koneksi gagal: " . $conn->connect_error);

// Mengambil notifikasi dari session, jika ada (untuk konsistensi dengan index.php)
$notifs = isset($_SESSION['notifications']) ? $_SESSION['notifications'] : [];

// Pastikan user sudah login
if (!isset($_SESSION['user']['nama'])) {
    // Redirect ke halaman login jika belum login
    header("Location: login.php");
    exit();
}

// Ambil nama user dari session
$nama_user = $_SESSION['user']['nama'];

// === START PAGINATION CONFIG ===
$records_per_page = 10; // Jumlah baris per halaman
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}
$offset = ($current_page - 1) * $records_per_page;
// === END PAGINATION CONFIG ===

// Auto-cancel jika lebih dari 20 menit setelah dikonfirmasi dan belum bayar
// Pastikan ini dieksekusi sebelum mengambil data untuk ditampilkan
$autoCancelQuery = "UPDATE bookings
                    SET status = 'canceled'
                    WHERE status = 'booked'
                    AND is_paid = 0
                    AND proof_of_payment IS NULL
                    AND confirmed_at IS NOT NULL
                    AND TIMESTAMPDIFF(MINUTE, confirmed_at, NOW()) > 20";
$conn->query($autoCancelQuery);


// ====================================================================
// --- LOGIC PENGECEKAN DAN PENAMBAHAN NOTIFIKASI STRUK DIKIRIM ---
// ====================================================================

$checkStrukNotifQuery = "SELECT id, room_name, booking_date
                         FROM bookings
                         WHERE nama = ?
                         AND status = 'booked'
                         AND is_paid = 1
                         AND struk_dikirim = 1
                         AND struk_notif_sent = 0"; // Memilih yang belum dinotifikasi

$stmtStrukNotif = $conn->prepare($checkStrukNotifQuery);
$stmtStrukNotif->bind_param("s", $nama_user);
$stmtStrukNotif->execute();
$resultStrukNotif = $stmtStrukNotif->get_result();

if ($resultStrukNotif->num_rows > 0) {
    while ($rowNotif = $resultStrukNotif->fetch_assoc()) {
        $notifMessage = "Struk pembookingan untuk " . htmlspecialchars($rowNotif['room_name']) . " pada tanggal " . htmlspecialchars($rowNotif['booking_date']) . " sudah bisa di-download!";
        $_SESSION['notifications'][] = $notifMessage; // Tambahkan ke session notifikasi
        $notifs[] = $notifMessage; // Juga tambahkan ke array $notifs saat ini (untuk tampilan di halaman ini)

        // Update database untuk menandai bahwa notifikasi sudah dikirim
        // Ini mencegah notifikasi muncul berulang kali untuk bookingan yang sama
        $updateStrukNotif = "UPDATE bookings SET struk_notif_sent = 1 WHERE id = ?";
        $stmtUpdateStruk = $conn->prepare($updateStrukNotif);
        $stmtUpdateStruk->bind_param("i", $rowNotif['id']);
        $stmtUpdateStruk->execute();
        $stmtUpdateStruk->close();
    }
}
$stmtStrukNotif->close();

// ====================================================================
// --- AKHIR LOGIC PENGECEKAN DAN PENAMBAHAN NOTIFIKASI STRUK DIKIRIM ---
// ====================================================================


// === PAGINATION LOGIC ===
// Hitung total records untuk user yang sedang login
$total_records_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM bookings WHERE nama = ?");
$total_records_stmt->bind_param("s", $nama_user);
$total_records_stmt->execute();
$total_records_result = $total_records_stmt->get_result();
$total_records = $total_records_result->fetch_assoc()['total'];
$total_records_stmt->close();

$total_pages = ceil($total_records / $records_per_page);

// Query data booking milik user untuk halaman saat ini
$query = "SELECT * FROM bookings WHERE nama = ? ORDER BY booking_date DESC, start_hour DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
// 'sii' karena 1 string (nama), 2 integer (limit, offset)
$stmt->bind_param("sii", $nama_user, $records_per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();
// === END PAGINATION LOGIC ===
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Point Tasikmalaya - Status Pembookingan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Oxanium:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Variabel Warna dan Font yang Diperbarui - Sama dengan index.php */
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

        /* Konten utama */
        .content-wrapper { /* Mengganti .container mt-4 menjadi .content-wrapper */
            flex-grow: 1; /* Memastikan konten mengisi ruang yang tersedia */
            max-width: 1200px; /* Lebar maksimal konten */
            margin: 30px auto;
            background-color: var(--overlay-light); /* Background putih semi-transparan untuk konten utama */
            padding: 30px; /* Padding lebih besar */
            border-radius: 12px; /* Sudut lebih melengkung */
            box-shadow: var(--shadow-deep); /* Bayangan lebih dalam */
            color: var(--text-on-light); /* Warna teks default untuk konten */
            border: 1px solid rgba(0,0,0,0.1); /* Border halus */
        }

        h3 { /* Judul di dalam content-wrapper */
            color: var(--primary-dark);
            font-family: var(--font-heading);
            letter-spacing: 1px;
            margin-bottom: 20px;
        }

        /* Tabel */
        table {
            border-collapse: separate; /* Menggunakan separate untuk border-radius */
            border-spacing: 0; /* Menghilangkan spasi antar sel */
            width: 100%;
            background-color: white;
            border-radius: 10px; /* Border-radius untuk tabel */
            overflow: hidden; /* Penting untuk border-radius pada tabel */
            box-shadow: var(--shadow-medium);
            margin-top: 25px; /* Jarak atas tabel */
            border: 1px solid rgba(0,0,0,0.1); /* Border luar tabel */
        }

        th, td {
            padding: 12px 10px; /* Padding sel lebih besar */
            text-align: center;
            border: 1px solid rgba(0,0,0,0.1); /* Border sel yang lebih halus */
            font-size: 0.95rem; /* Ukuran font sedikit disesuaikan */
            word-break: break-word;
            color: var(--text-on-light);
        }

        thead.table-dark th { /* Override Bootstrap's table-dark */
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            font-weight: 700;
        }

        .badge {
            padding: 8px 12px; /* Padding badge lebih besar */
            font-size: 0.9em;
            font-weight: 700;
            border-radius: 5px; /* Border radius badge */
            text-transform: capitalize; /* Kapitalisasi status */
        }

        .badge.bg-success { background-color: var(--accent-green) !important; }
        .badge.bg-warning { background-color: #FFC107 !important; color: var(--text-on-dark) !important; } /* Bootstrap warning */
        .badge.bg-danger { background-color: var(--accent-red) !important; }
        .badge.bg-secondary { background-color: var(--primary-medium) !important; }
        .badge.bg-info { background-color: #17A2B8 !important; } /* Menambahkan warna info untuk 'Bukti Pembayaran Diperiksa' */


        .btn-warning {
            background-color: #FFC107;
            color: var(--text-on-dark);
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 600;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }
        .btn-warning:hover {
            background-color: #E0A800; /* Darker yellow */
            transform: translateY(-1px);
        }
        .btn-info {
            background-color: #17A2B8; /* Bootstrap info */
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 600;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }
        .btn-info:hover {
            background-color: #138496; /* Darker cyan */
            transform: translateY(-1px);
        }

        /* Footer - Sama dengan index.php */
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

        /* Pesan "Belum ada data pembookingan" */
        .no-booking-message {
            padding: 20px;
            background-color: var(--overlay-light);
            border-radius: 8px;
            text-align: center;
            margin-top: 30px;
            box-shadow: var(--shadow-medium);
            color: var(--text-on-light);
            font-weight: 600;
        }

        /* Pagination Styles */
        .pagination {
            display: flex;
            justify-content: center;
            padding: 20px 0;
            gap: 5px;
        }

        .pagination a, .pagination span {
            display: block;
            padding: 8px 16px;
            text-decoration: none;
            color: var(--accent-blue);
            background-color: var(--primary-medium);
            border: 1px solid var(--accent-blue);
            border-radius: 5px;
            transition: background-color 0.3s ease, color 0.3s ease;
            font-weight: 600;
        }

        .pagination a:hover {
            background-color: var(--accent-blue);
            color: var(--text-on-dark);
        }

        .pagination span.current-page {
            background-color: var(--accent-blue);
            color: var(--text-on-dark);
            border-color: var(--accent-blue);
            cursor: default;
        }

        .pagination span.disabled {
            color: #777;
            background-color: #ddd;
            border-color: #bbb;
            cursor: not-allowed;
        }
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
            <a href="register.php">Daftar</a>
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

<div class="content-wrapper">
    <h3>Status Pembookingan Anda</h3>
    <?php if ($result->num_rows > 0): ?>
        <table class="table table-bordered table-hover mt-3">
            <thead class="table-dark">
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Ruangan</th>
                    <th>Tanggal</th>
                    <th>Jam Mulai</th>
                    <th>Durasi (jam)</th>
                    <th>Harga</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = $offset + 1; // Sesuaikan nomor urut dengan offset ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['room_name']) ?></td>
                        <td><?= htmlspecialchars($row['booking_date']) ?></td>
                        <td><?= htmlspecialchars($row['start_hour']) ?>:00</td>
                        <td><?= htmlspecialchars($row['duration']) ?></td>
                        <?php
                        $day = date('N', strtotime($row['booking_date'])); // 1 = Senin ... 7 = Minggu
                        $rate = 0;

                        // Gunakan strpos untuk mendeteksi nama tipe ruangan
                        if (strpos($row['room_name'], 'Reguler') !== false) {
                            $rate = ($day >= 1 && $day <= 4) ? 10000 : 15000;
                        } elseif (strpos($row['room_name'], 'VIP') !== false && strpos($row['room_name'], 'VVIP') === false) {
                            $rate = ($day >= 1 && $day <= 4) ? 20000 : 30000;
                        } elseif (strpos($row['room_name'], 'VVIP') !== false) {
                            $rate = ($day >= 1 && $day <= 4) ? 35000 : 45000;
                        }

                        $total_harga = $rate * $row['duration'];
                        ?>
                        <td>Rp<?= number_format($total_harga, 0, ',', '.') ?></td>
                        <td>
                        <?php
                            $status_class = '';
                            $status_display_text = htmlspecialchars($row['status']); // Default display text

                            if ($row['status'] === 'request') {
                                $status_class = 'bg-secondary'; // Menunggu konfirmasi admin
                            } elseif ($row['status'] === 'booked' && !$row['is_paid'] && $row['proof_of_payment'] === null) {
                                // Admin sudah confirm, belum bayar, belum upload bukti
                                echo '<form method="post" action="bayar.php" style="display:inline;">';
                                echo '<input type="hidden" name="booking_id" value="' . $row['id'] . '">';
                                echo '<input type="hidden" name="page" value="' . $current_page . '">'; // Tambahkan input hidden untuk halaman
                                echo '<button type="submit" class="btn btn-warning btn-sm">Menunggu Pembayaran</button>';
                                echo '</form>';
                                $status_display_text = ''; // Kosongkan display text karena sudah ada tombol
                            } elseif ($row['status'] === 'booked' && $row['proof_of_payment'] !== null && !$row['is_paid']) {
                                // Admin sudah confirm, sudah upload bukti, tapi belum dibayar/diverifikasi
                                $status_class = 'bg-info'; // Bisa pakai warna lain jika ada
                                $status_display_text = 'Bukti Pembayaran Diperiksa';
                            } elseif ($row['status'] === 'booked' && $row['is_paid']) {
                                // Sudah booked dan sudah lunas
                                $status_class = 'bg-success';
                                $status_display_text = 'Lunas';
                                // Tambahkan tombol download struk di sini jika struk_dikirim = 1
                            } elseif ($row['status'] === 'canceled') {
                                $status_class = 'bg-danger';
                                $status_display_text = 'Dibatalkan';
                            } else {
                                $status_class = 'bg-secondary'; // Default jika status tidak terdefinisi
                            }
                        ?>
                        <?php if ($status_display_text !== ''): // Hanya tampilkan badge jika ada teks ?>
                            <span class="badge <?= $status_class ?>"><?= $status_display_text ?></span>
                        <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="pagination">
            <?php if ($current_page > 1): ?>
                <a href="?page=<?= $current_page - 1 ?>">Sebelumnya</a>
            <?php else: ?>
                <span class="disabled">Sebelumnya</span>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == $current_page): ?>
                    <span class="current-page"><?= $i ?></span>
                <?php else: ?>
                    <a href="?page=<?= $i ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($current_page < $total_pages): ?>
                <a href="?page=<?= $current_page + 1 ?>">Berikutnya</a>
            <?php else: ?>
                <span class="disabled">Berikutnya</span>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <p class="no-booking-message">Belum ada data pembookingan.</p>
    <?php endif; ?>
</div>

<footer class="footer">
    <p>&copy; <?= date('Y') ?> Game Point Tasikmalaya. All rights reserved.</p>
    <p>SEGERA BOOKING!!!</p>
</footer>

</body>
</html>
<?php $stmt->close(); $conn->close(); ?>