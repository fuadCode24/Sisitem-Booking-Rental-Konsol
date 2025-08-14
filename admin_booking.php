<?php
session_start();
$conn = new mysqli("localhost", "root", "", "ebooking");

// Perbaikan: Pastikan $conn->connect_error tidak terjadi sebelum query
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// === START PAGINATION CONFIG ===
$records_per_page = 10; // Jumlah baris per halaman
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}
$offset = ($current_page - 1) * $records_per_page;
// === END PAGINATION CONFIG ===


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['action'])) {
    $id = (int)$_POST['id'];
    $action = $_POST['action']; // Ambil action
    $status = ($action === 'approve') ? 'booked' : 'rejected';

    if ($status === 'booked') {
        // Ambil data booking
        // Menggunakan prepared statement untuk SELECT juga lebih aman, meskipun $id sudah di-cast ke int
        $stmt_select = $conn->prepare("SELECT duration, room_name, booking_date, start_hour FROM bookings WHERE id = ?");
        $stmt_select->bind_param("i", $id);
        $stmt_select->execute();
        $booking = $stmt_select->get_result()->fetch_assoc();
        $stmt_select->close();

        // Pastikan $booking tidak null sebelum diakses
        if ($booking) {
            $durasi = (int)$booking['duration'];
            // Mengubah room_name agar konsisten dengan penanganan VIP/Reguler
            $is_vip_room = (stripos($booking['room_name'], 'VIP') !== false || stripos($booking['room_name'], 'VVIP') !== false);
            $tanggal = $booking['booking_date'];
            $jamMulai = str_pad($booking['start_hour'], 2, '0', STR_PAD_LEFT);

            $approved_at = $tanggal . ' ' . $jamMulai . ':00:00';

            $tarifPerJam = ($is_vip_room) ? 20000 : 10000; // Harga VIP 20000, Reguler 10000
            $harga = $durasi * $tarifPerJam;

            $stmt = $conn->prepare("UPDATE bookings SET status = ?, confirmed_at = NOW(), harga = ?, approved_at = ? WHERE id = ?");
            // Perbaikan: Pastikan type binding sesuai dengan tipe data di database
            // 's' untuk string, 'd' untuk double/float, 'i' untuk integer
            $stmt->bind_param("sdsi", $status, $harga, $approved_at, $id); // 'd' untuk harga (double/float)
            if (!$stmt->execute()) {
                // Tambahkan error reporting jika eksekusi gagal
                error_log("Error updating booking (approve): " . $stmt->error);
            }
            $stmt->close();
        } else {
            error_log("Booking with ID $id not found for approval.");
        }
    } else {
        // delete booking jika ditolak
        $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            // Tambahkan error reporting jika eksekusi gagal
            error_log("Error deleting booking (reject): " . $stmt->error);
        }
        $stmt->close();
    }
    // Setelah POST, redirect kembali ke halaman yang sama untuk menghindari resubmission
    // dan mempertahankan halaman paginasi yang sama
    header("Location: admin_booking.php?page=" . $current_page);
    exit();
}

// === PAGINATION LOGIC ===
// Hitung total records untuk status 'request'
$total_records_query = $conn->query("SELECT COUNT(*) AS total FROM bookings WHERE status = 'request'");
$total_records = $total_records_query->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Ambil data booking dengan status 'request' untuk halaman saat ini
$result = $conn->query("SELECT * FROM bookings WHERE status = 'request' ORDER BY booking_date ASC, start_hour ASC LIMIT $records_per_page OFFSET $offset");
// === END PAGINATION LOGIC ===
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Konfirmasi Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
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
            overflow-x: hidden;
            min-height: 100vh;
            display: flex;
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

        /* Sidebar */
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            padding-top: 30px;
            box-shadow: var(--shadow-deep);
            border-right: 2px solid var(--accent-blue);
            display: flex;
            flex-direction: column;
            align-items: center;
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

        /* Main Content */
        .main-content {
            margin-left: 250px;
            padding: 30px;
            flex-grow: 1;
            color: var(--text-on-light);
        }

        .main-content h2 {
            color: var(--text-on-dark);
            font-family: var(--font-heading);
            letter-spacing: 2px;
            text-shadow: 0 0 10px var(--accent-blue);
            margin-bottom: 30px;
            text-align: center;
        }

        /* Tabel Konfirmasi Booking */
        .booking-table-container {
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
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid rgba(0,0,0,0.08);
            font-size: 0.95rem;
            color: var(--text-on-light);
            word-break: break-word; /* Agar teks panjang tidak merusak layout */
        }

        th {
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        tr:nth-child(even) {
            background-color: rgba(0,0,0,0.03);
        }

        tr:hover {
            background-color: rgba(0, 191, 255, 0.05);
        }

        /* Gaya Tombol Aksi */
        .action-buttons {
            display: flex;
            gap: 10px; /* Jarak antar tombol */
            justify-content: center; /* Pusatkan tombol dalam sel */
            align-items: center;
        }

        .action-buttons button {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.1s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        .action-buttons button[name="action"][value="approve"] {
            background-color: var(--accent-green);
            color: white;
        }

        .action-buttons button[name="action"][value="approve"]:hover {
            background-color: #28A728; /* Darker green */
            transform: translateY(-1px);
        }

        .action-buttons button[name="action"][value="reject"] {
            background-color: var(--accent-red);
            color: white;
        }

        .action-buttons button[name="action"][value="reject"]:hover {
            background-color: #CC3700; /* Darker red */
            transform: translateY(-1px);
        }

        /* Pesan Kosong */
        .no-requests-message {
            background-color: var(--overlay-light);
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin-top: 20px;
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
        <img src="img/bookWalk.svg" alt="Walk In" class="nav-icon"> Pendaftaran Akun Pelanggan
    </a>
    <a href="logout_admin.php">
        <img src="img/logout.svg" alt="Logout" class="nav-icon"> Logout
    </a>
</div>

<div class="main-content">
    <h2>Konfirmasi Booking (Admin)</h2>

    <div class="booking-table-container">
        <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Ruangan</th>
                    <th>Tanggal</th>
                    <th>Jam</th>
                    <th>Durasi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['room_name']) ?></td>
                        <td><?= htmlspecialchars($row['booking_date']) ?></td>
                        <td><?= htmlspecialchars($row['start_hour']) ?>:00</td>
                        <td><?= htmlspecialchars($row['duration']) ?> jam</td>
                        <td>
                            <form method="post" class="action-buttons">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($row['id']) ?>">
                                <input type="hidden" name="page" value="<?= htmlspecialchars($current_page) ?>"> <button type="submit" name="action" value="approve">Setujui</button>
                                <button type="submit" name="action" value="reject">Tolak</button>
                            </form>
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
            <p class="no-requests-message">Tidak ada request bookingan yang perlu dikonfirmasi saat ini.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
<?php $conn->close(); ?>