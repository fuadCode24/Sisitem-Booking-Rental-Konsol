<?php
session_start(); // Pastikan session_start() ada di awal setiap halaman yang membutuhkan sesi

// --- BAGIAN PENGECEKAN LOGIN ---
// Periksa apakah pengguna sudah login
// Asumsi: Saat login berhasil, Anda menyimpan ID pengguna atau username di $_SESSION['user_id'] atau $_SESSION['username']
// Jika Anda menyimpan role pengguna, Anda juga bisa memeriksanya di sini, misalnya $_SESSION['user_role'] == 'admin'

if (!isset($_SESSION['user_id']) && !isset($_SESSION['username'])) {
    // Jika tidak ada sesi user_id atau username, berarti belum login
    // Redirect ke halaman login
    header("Location: login_admin.php"); // Ganti login.php dengan nama file halaman login Anda
    exit(); // Penting untuk menghentikan eksekusi script setelah redirect
}

// Opsional: Jika ini halaman admin, pastikan juga rolenya adalah admin
// if (isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'admin') {
//     header("Location: unauthorized.php"); // Atau redirect ke halaman error/dashboard user biasa
//     exit();
// }
// --- AKHIR BAGIAN PENGECEKAN LOGIN ---


$conn = new mysqli("localhost", "root", "", "ebooking");

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Tanggal filter default hari ini
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// Ambil total booking hari itu
$total = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_date = '$tanggal'")->fetch_assoc()['total'];
$booked = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_date = '$tanggal' AND status = 'booked'")->fetch_assoc()['total'];
$request = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_date = '$tanggal' AND status = 'request'")->fetch_assoc()['total'];
$rejected = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_date = '$tanggal' AND status = 'rejected'")->fetch_assoc()['total'];

// Persentase penggunaan per room
$rooms = ["Reguler 1", "Reguler 2", "Reguler 3", "VIP 1", "VIP 2", "VIP 3", "VVIP 1", "VVIP 2", "VVIP 3"];
$roomData = [];
foreach ($rooms as $room) {
    $jumlah = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_date = '$tanggal' AND room_name = '$room' AND status = 'booked'")->fetch_assoc()['total'];
    $roomData[$room] = $total > 0 ? round(($jumlah / $total) * 100) : 0;
}

// 5 bookingan terbaru
// Perhatikan penggunaan ORDER BY id DESC LIMIT 5. Ini bisa jadi kurang efisien untuk tabel besar.
// Lebih baik ORDER BY booking_date DESC, dan/atau tambahkan kondisi lain jika ada.
$latest = $conn->query("SELECT * FROM bookings ORDER BY id DESC LIMIT 5");

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Beranda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Oxanium:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* CSS Anda tetap sama di sini */
        /* Variabel Warna dan Font yang Diperbarui - Sama dengan halaman user */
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

        body {
            margin: 0;
            font-family: var(--font-body);
            color: var(--text-on-dark);
            position: relative;
            z-index: 1;
            overflow-x: hidden;
            min-height: 100vh;
            display: flex; /* Menggunakan flexbox untuk layout keseluruhan */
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

        /* Sidebar */
        .sidebar {
            width: 250px; /* Lebar sidebar sedikit lebih besar */
            height: 100vh;
            position: fixed;
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            padding-top: 30px; /* Padding atas sedikit lebih besar */
            box-shadow: var(--shadow-deep);
            border-right: 2px solid var(--accent-blue); /* Garis pemisah dengan konten */
            display: flex;
            flex-direction: column; /* Konten sidebar disusun vertikal */
            align-items: center; /* Pusatkan logo dan link */
        }

        .sidebar .logo {
            height: 100px; /* Ukuran logo di sidebar */
            margin-bottom: 20px; /* Jarak bawah logo */
            filter: drop-shadow(0 0 8px rgba(0, 191, 255, 0.6));
        }

        .sidebar a {
            display: flex; /* Menggunakan flexbox untuk ikon dan teks */
            align-items: center; /* Pusatkan secara vertikal */
            color: var(--text-on-dark);
            padding: 15px 25px; /* Padding lebih besar */
            text-decoration: none;
            width: 100%; /* Lebar penuh link */
            transition: background-color 0.3s ease, color 0.3s ease, transform 0.2s ease;
            font-weight: 600;
            font-size: 1.1em;
            border-bottom: 1px solid var(--border-subtle); /* Garis pemisah antar link */
        }

        .sidebar a:last-child {
            border-bottom: none; /* Tidak ada garis di link terakhir */
        }

        .sidebar a:hover, .sidebar a.active {
            background-color: var(--primary-medium); /* Warna saat hover/aktif */
            color: var(--accent-blue); /* Teks berubah warna */
            transform: translateX(5px); /* Sedikit bergeser ke kanan */
        }

        .sidebar a .nav-icon {
            height: 24px; /* Ukuran ikon di sidebar */
            margin-right: 15px; /* Jarak antara ikon dan teks */
            filter: invert(100%) brightness(1.5); /* Membuat ikon putih dan sedikit bersinar */
            transition: filter 0.3s ease;
        }

        .sidebar a:hover .nav-icon, .sidebar a.active .nav-icon {
            filter: invert(70%) sepia(100%) saturate(2000%) hue-rotate(180deg) brightness(1.2); /* Warna ikon berubah ke biru */
        }

        /* Main Content */
        .main-content {
            margin-left: 250px; /* Menyesuaikan dengan lebar sidebar */
            padding: 30px; /* Padding lebih besar */
            flex-grow: 1; /* Memastikan konten mengisi sisa ruang */
            color: var(--text-on-light); /* Default teks di konten berwarna gelap */
        }

        .main-content h2 {
            color: var(--text-on-dark); /* Judul utama berwarna terang */
            font-family: var(--font-heading);
            letter-spacing: 2px;
            text-shadow: 0 0 10px var(--accent-blue);
            margin-bottom: 30px;
            text-align: center;
        }
        .main-content h3 {
            color: var(--primary-dark);
            font-family: var(--font-heading);
            letter-spacing: 1px;
            margin-top: 40px;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--accent-blue);
            padding-bottom: 10px;
        }

        /* Form Filter Tanggal */
        .filter-form {
            background-color: var(--overlay-light);
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--shadow-medium);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px; /* Jarak antar elemen form */
        }

        .filter-form label {
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 0; /* Hapus margin bawah default bootstrap */
        }

        .filter-form input[type="date"] {
            border: 1px solid var(--primary-light);
            border-radius: 8px;
            padding: 10px 15px;
            background-color: white;
            color: var(--text-on-light);
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            flex-grow: 1; /* Input tanggal bisa melebar */
            max-width: 200px;
        }

        .filter-form input[type="date"]:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 0.25rem rgba(0, 191, 255, 0.25);
            outline: none;
        }

        .filter-form button {
            background-color: var(--accent-blue);
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 700;
            color: white;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: var(--shadow-medium);
        }

        .filter-form button:hover {
            background-color: #009ACD; /* Darker blue */
            transform: translateY(-2px);
            box-shadow: var(--shadow-deep);
        }

        /* Stat Boxes */
        .stat-boxes {
            display: flex;
            flex-wrap: wrap; /* Agar bisa wrap ke baris baru */
            gap: 20px; /* Jarak antar stat box */
            justify-content: center; /* Pusatkan stat box */
            margin-bottom: 40px;
        }

        .stat-box {
            flex: 1; /* Setiap box mengambil proporsi yang sama */
            min-width: 200px; /* Lebar minimum agar tidak terlalu kecil */
            background: var(--overlay-light);
            padding: 25px; /* Padding lebih besar */
            border-radius: 12px;
            text-align: center;
            box-shadow: var(--shadow-medium);
            border: 1px solid rgba(0,0,0,0.1);
            color: var(--text-on-light);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .stat-box:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-deep);
        }

        .stat-box b {
            display: block; /* Angka di baris baru */
            font-size: 2.5em; /* Ukuran angka lebih besar */
            font-family: var(--font-heading);
            margin-top: 10px;
            color: var(--primary-dark);
            text-shadow: 0 0 5px rgba(0,0,0,0.1);
        }
        .stat-box span { /* Teks di bawah angka */
            font-size: 1.1em;
            font-weight: 600;
        }

        /* Warna spesifik untuk stat box */
        .stat-box.total { background-color: var(--overlay-light); border-left: 5px solid var(--primary-dark); }
        .stat-box.approved { background-color: rgba(200, 255, 200, 0.9); border-left: 5px solid var(--accent-green); } /* Hijau muda */
        .stat-box.pending { background-color: rgba(255, 255, 200, 0.9); border-left: 5px solid #FFD700; } /* Kuning keemasan */
        .stat-box.rejected { background-color: rgba(255, 200, 200, 0.9); border-left: 5px solid var(--accent-red); } /* Merah muda */

        /* Progress Bars (Persentase Ruangan) */
        .room-percentage-section {
            background-color: var(--overlay-light);
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--shadow-medium);
            margin-bottom: 40px;
            border: 1px solid rgba(0,0,0,0.1);
        }

        .room-percentage-section p {
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-on-light);
        }

        .progress-bar-container {
            background: #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
            height: 25px; /* Tinggi progress bar */
            margin-bottom: 15px; /* Jarak antar progress bar */
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
        }

        .progress-bar-inner {
            height: 100%;
            background: var(--accent-blue); /* Warna biru untuk progress */
            text-align: center; /* Teks di tengah bar */
            color: white;
            line-height: 25px; /* Pusatkan teks vertikal */
            font-weight: 700;
            transition: width 0.5s ease-in-out; /* Transisi halus saat width berubah */
            font-size: 0.9em;
        }

        /* Tabel Bookingan Terbaru */
        .latest-bookings-section {
            background-color: var(--overlay-light);
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--shadow-medium);
            border: 1px solid rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--shadow-medium);
            border: 1px solid rgba(0,0,0,0.1);
        }

        th, td {
            padding: 15px 12px; /* Padding lebih besar */
            text-align: left;
            border-bottom: 1px solid rgba(0,0,0,0.08); /* Border bawah lebih halus */
            font-size: 0.95rem;
            color: var(--text-on-light);
        }

        th {
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: sticky; /* Sticky header tabel */
            top: 0;
            z-index: 10;
        }

        tr:nth-child(even) {
            background-color: rgba(0,0,0,0.03); /* Warna baris genap */
        }

        tr:hover {
            background-color: rgba(0, 191, 255, 0.05); /* Hover effect untuk baris */
        }

        /* Status colors in table */
        .status-booked { color: var(--accent-green); font-weight: 700; }
        .status-request { color: #FFD700; font-weight: 700; } /* Kuning keemasan */
        .status-rejected { color: var(--accent-red); font-weight: 700; }
        .status-paid { color: var(--accent-blue); font-weight: 700;} /* Jika ada status paid */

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
    <a href="admin_requests.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin_requests.php') ? 'active' : '' ?>">
        <img src="img/bookWalk.svg" alt="Walk In" class="nav-icon"> Pendaftaran akun Pelanggan
    </a>
    <a href="logout_admin.php">
        <img src="img/logout.svg" alt="Logout" class="nav-icon"> Logout
    </a>
</div>

<div class="main-content">
    <h2>Beranda Admin</h2>

    <form method="get" class="filter-form">
        <label for="tanggal">Tanggal:</label>
        <input type="date" id="tanggal" name="tanggal" value="<?= $tanggal ?>">
        <button type="submit">Tampilkan</button>
    </form>

    <h3>Statistik Booking (<?= $tanggal ?>)</h3>
    <div class="stat-boxes">
        <div class="stat-box total"><span>Total Booking</span><br><b><?= $total ?></b></div>
        <div class="stat-box approved"><span>Disetujui</span><br><b><?= $booked ?></b></div>
        <div class="stat-box pending"><span>Menunggu</span><br><b><?= $request ?></b></div>
        <div class="stat-box rejected"><span>Ditolak</span><br><b><?= $rejected ?></b></div>
    </div>

    <h3>Persentase Penggunaan Ruangan (Booked)</h3>
    <div class="room-percentage-section">
        <?php foreach ($roomData as $room => $percent): ?>
            <p><?= $room ?>: <?= $percent ?>%</p>
            <div class="progress-bar-container">
                <div class="progress-bar-inner" style="width:<?= $percent ?>%"><?= $percent ?>%</div>
            </div>
        <?php endforeach; ?>
    </div>

    <h3>Bookingan Terbaru</h3>
    <div class="latest-bookings-section">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Ruangan</th>
                    <th>Tanggal</th>
                    <th>Jam</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $latest->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['room_name']) ?></td>
                        <td><?= $row['booking_date'] ?></td>
                        <td><?= $row['start_hour'] ?>:00</td>
                        <td>
                            <span class="status-<?= strtolower(htmlspecialchars($row['status'])) ?>">
                                <?= htmlspecialchars(ucfirst($row['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php if ($latest->num_rows == 0): ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">Tidak ada bookingan terbaru.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
<?php $conn->close(); ?>