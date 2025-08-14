<?php
session_start();
$conn = new mysqli("localhost", "root", "", "ebooking");

date_default_timezone_set("Asia/Jakarta");

// Inisialisasi tanggal filter
$filter_date = $_GET['filter_date'] ?? date('Y-m-d');

// --- Paginasi Configuration ---
$records_per_page = 5; // Jumlah baris per halaman
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $records_per_page;

// --- Dapatkan Total Jumlah Data untuk Menghitung Halaman ---
$count_sql = "SELECT COUNT(*) AS total_records FROM bookings WHERE DATE(booking_date) = ?";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("s", $filter_date);
$count_stmt->execute();
$total_records_result = $count_stmt->get_result()->fetch_assoc();
$total_records = $total_records_result['total_records'];
$total_pages = ceil($total_records / $records_per_page);
$count_stmt->close();

// Query untuk mengambil data dengan LIMIT dan OFFSET untuk paginasi
$sql = "SELECT * FROM bookings WHERE DATE(booking_date) = ? ORDER BY booking_date DESC, start_hour DESC LIMIT ?, ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sii", $filter_date, $offset, $records_per_page);
$stmt->execute();
$result = $stmt->get_result();

// --- Fungsi untuk menentukan status pembayaran (modifikasi di sini) ---
function getPaymentStatus($row) {
    if ($row['is_paid'] == 1) {
        return "<span class='status-paid-verified'>Sudah Bayar <br>(Diverifikasi Admin)</span>";
    }

    if (!empty($row['bukti_tf']) && file_exists($row['bukti_tf'])) {
        return "<span class='status-proof-uploaded'>Bukti Diupload <br>(Menunggu Verifikasi)</span>";
    }

    if (!empty($row['approved_at'])) {
        $approvedAt = strtotime($row['approved_at']);
        $now = time();
        $countdownDuration = 5; // Durasi hitung mundur: 5 menit - INI SUDAH BENAR
        $selisihMenit = ($now - $approvedAt) / 60;

        if ($selisihMenit > $countdownDuration) {
            // Jika sudah kadaluarsa dari sisi server (saat load halaman)
            // Tambahkan data-booking-id agar JS bisa memprosesnya jika diperlukan (misal: tombol hapus)
            return "<span class='status-expired' data-booking-id='" . $row['id'] . "'>Sudah Kadaluarsa <br>(Lewat Waktu Pembayaran)</span>";
        } else {
            // Menambahkan data-countdown-target untuk JS
            // Dan data-booking-id untuk identifikasi di JS
            $targetTimestamp = $approvedAt + ($countdownDuration * 60);
            return "<span class='status-pending-payment' data-countdown-target='" . $targetTimestamp . "' data-booking-id='" . $row['id'] . "'>Menunggu Pembayaran <br>(Sisa: <span class='countdown-timer'></span>)</span>";
        }
    }

    return "<span class='status-irrelevant'>N/A</span>";
}
// -------------------------------------------------------------------

// Cek apakah ada permintaan hapus
if (isset($_POST['delete_booking_id'])) {
    $booking_id_to_delete = (int)$_POST['delete_booking_id'];

    // Pertama, ambil info booking untuk verifikasi kondisi (opsional tapi disarankan)
    $stmt_check = $conn->prepare("SELECT approved_at, is_paid FROM bookings WHERE id = ?");
    $stmt_check->bind_param("i", $booking_id_to_delete);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $booking_info = $result_check->fetch_assoc();
    $stmt_check->close();

    // Pastikan booking_info ada dan memenuhi syarat untuk dihapus (misal: belum dibayar dan sudah kadaluarsa)
    if ($booking_info && $booking_info['is_paid'] == 0 && !empty($booking_info['approved_at'])) {
        $approvedAt = strtotime($booking_info['approved_at']);
        $now = time();
        $countdownDuration = 5; // Pastikan durasi sama dengan di fungsi getPaymentStatus - INI SUDAH BENAR
        $selisihMenit = ($now - $approvedAt) / 60;

        if ($selisihMenit > $countdownDuration) {
            // Hapus data booking
            $stmt_delete = $conn->prepare("DELETE FROM bookings WHERE id = ?");
            $stmt_delete->bind_param("i", $booking_id_to_delete);
            if ($stmt_delete->execute()) {
                $_SESSION['message'] = "Booking berhasil dihapus karena kadaluarsa.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Gagal menghapus booking: " . $stmt_delete->error;
                $_SESSION['message_type'] = "danger";
            }
            $stmt_delete->close();
        } else {
            $_SESSION['message'] = "Booking tidak dapat dihapus, waktu pembayaran belum habis.";
            $_SESSION['message_type'] = "warning";
        }
    } else {
        // Logika untuk menghapus booking yang belum disetujui sama sekali (status 'Request')
        // Ini diasumsikan sebagai kasus kadaluarsa juga jika diabaikan admin terlalu lama
        if ($booking_info && $booking_info['is_paid'] == 0 && empty($booking_info['approved_at'])) {
            $stmt_delete = $conn->prepare("DELETE FROM bookings WHERE id = ?");
            $stmt_delete->bind_param("i", $booking_id_to_delete);
            if ($stmt_delete->execute()) {
                $_SESSION['message'] = "Booking berhasil dihapus karena belum diproses.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Gagal menghapus booking: " . $stmt_delete->error;
                $_SESSION['message_type'] = "danger";
            }
            $stmt_delete->close();
        } else {
            $_SESSION['message'] = "Booking tidak ditemukan atau tidak memenuhi syarat untuk dihapus.";
            $_SESSION['message_type'] = "danger";
        }
    }
    // Redirect untuk menghindari resubmission form, sertakan parameter filter dan paginasi
    header("Location: payment.php?filter_date=" . htmlspecialchars($filter_date) . "&page=" . $current_page);
    exit();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Data Pembayaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Oxanium:wght@400;700&display=swap" rel="stylesheet">
    <style>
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

        .filter-section {
            background-color: var(--primary-medium);
            padding: 15px 20px;
            border-radius: 12px;
            box-shadow: var(--shadow-medium);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-section label {
            color: var(--text-on-dark);
            font-weight: 600;
        }

        .filter-section input[type="date"] {
            padding: 8px 12px;
            border: 1px solid var(--border-subtle);
            border-radius: 6px;
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            font-family: var(--font-body);
            font-size: 1em;
            cursor: pointer;
            outline: none;
        }

        .filter-section input[type="date"]:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 2px rgba(0, 191, 255, 0.3);
        }

        .filter-section button {
            padding: 8px 20px;
            background-color: var(--accent-blue);
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.1s ease;
        }

        .filter-section button:hover {
            background-color: #009ACD;
            transform: translateY(-1px);
        }

        .booking-list-container {
            background-color: var(--overlay-light);
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--shadow-medium);
            border: 1px solid rgba(0,0,0,0.1);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--shadow-medium);
            border: 1px solid rgba(0,0,0,0.1);
            min-width: 900px;
        }

        th, td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid rgba(0,0,0,0.08);
            font-size: 0.95rem;
            color: var(--text-on-light);
            word-break: break-word;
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

        /* Status colors and styles */
        .status-paid-verified {
            color: var(--accent-green);
            font-weight: 700;
        }
        .status-proof-uploaded {
            color: var(--accent-blue);
            font-weight: 700;
        }
        .status-expired { /* Added for styling expired status */
            color: var(--accent-red);
            font-weight: 700;
        }
        .status-pending-payment {
            color: #FFD700; /* Yellow */
            font-weight: 700;
        }
        .status-irrelevant {
            color: #aaa;
            font-weight: 500;
            font-style: italic;
        }

        .status-booked { color: var(--accent-green); font-weight: 700; }
        .status-request { color: #FFD700; font-weight: 700; }
        .status-rejected { color: var(--accent-red); font-weight: 700; }


        .bukti-tf-cell {
            text-align: center;
        }
        .bukti-tf-thumbnail {
            max-width: 80px;
            height: auto;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            transition: transform 0.2s ease;
        }
        .bukti-tf-thumbnail:hover {
            transform: scale(1.1);
        }
        .no-bukti-tf {
            color: #aaa;
            font-style: italic;
        }

        .action-buttons-cell {
            text-align: center;
            white-space: nowrap;
        }

        .action-buttons-cell form {
            display: inline-block;
            margin: 0 5px;
        }

        .action-buttons-cell button {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.1s ease, box-shadow 0.2s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            white-space: nowrap;
        }

        .btn-verifikasi {
            background-color: var(--accent-green);
            color: white;
        }
        .btn-verifikasi:hover {
            background-color: #28A728;
            transform: translateY(-1px);
        }

        .btn-cetak {
            background-color: var(--accent-blue);
            color: white;
        }
        .btn-cetak:hover {
            background-color: #009ACD;
            transform: translateY(-1px);
        }

        .btn-cetak-unverified {
            background-color: #6c757d;
            color: white;
        }
        .btn-cetak-unverified:hover {
            background-color: #5a6268;
            transform: translateY(-1px);
        }

        .btn-hapus {
            background-color: var(--accent-red);
            color: white;
        }
        .btn-hapus:hover {
            background-color: #CC3700;
            transform: translateY(-1px);
        }

        .btn-disabled {
            background-color: #cccccc;
            color: #666666;
            cursor: not-allowed;
            opacity: 0.8;
            box-shadow: none;
        }
        .btn-disabled:hover {
            transform: none;
            background-color: #cccccc;
        }

        /* Pesan notifikasi */
        .alert-message {
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
            color: var(--text-on-light);
            box-shadow: var(--shadow-medium);
        }
        .alert-message.success {
            background-color: #d4edda;
            border: 1px solid #28a745;
            color: #155724;
        }
        .alert-message.danger {
            background-color: #f8d7da;
            border: 1px solid #dc3545;
            color: #721c24;
        }
        .alert-message.warning {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
        }

        /* Pagination styles */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            list-style: none;
            padding: 0;
        }

        .pagination li {
            margin: 0 5px;
        }

        .pagination li a,
        .pagination li span {
            display: block;
            padding: 8px 12px;
            text-decoration: none;
            color: var(--text-on-light);
            background-color: rgba(255, 255, 255, 0.7);
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 5px;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .pagination li a:hover {
            background-color: var(--accent-blue);
            color: white;
        }

        .pagination li.active a,
        .pagination li.active span {
            background-color: var(--accent-blue);
            color: white;
            border-color: var(--accent-blue);
            font-weight: bold;
        }

        .pagination li.disabled a,
        .pagination li.disabled span {
            background-color: rgba(255, 255, 255, 0.4);
            color: #666;
            cursor: not-allowed;
        }


        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            .sidebar {
                display: none;
            }
            .filter-section {
                flex-direction: column;
                align-items: stretch;
            }
            table {
                min-width: unset;
            }
            th, td {
                padding: 10px 8px;
                font-size: 0.85rem;
            }
            .action-buttons-cell button {
                padding: 6px 10px;
                font-size: 0.8rem;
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
    <a href="admin_requests.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin_requests.php') ? 'active' : '' ?>">
        <img src="img/bookWalk.svg" alt="Walk In" class="nav-icon"> Pendaftaran Akun Pelanggan
    </a>
    <a href="logout_admin.php">
        <img src="img/logout.svg" alt="Logout" class="nav-icon"> Logout
    </a>
</div>

<div class="main-content">
    <h2>Data Transaksi Booking Harian</h2>

    <div class="filter-section">
        <form method="GET" action="" style="display: flex; align-items: center; gap: 10px;">
            <label for="filter_date">Pilih Tanggal:</label>
            <input type="date" id="filter_date" name="filter_date" value="<?= htmlspecialchars($filter_date) ?>">
            <button type="submit">Filter</button>
        </form>
    </div>

    <?php
    // Tampilkan pesan notifikasi jika ada
    if (isset($_SESSION['message'])) {
        echo '<div class="alert-message ' . $_SESSION['message_type'] . '">' . $_SESSION['message'] . '</div>';
        unset($_SESSION['message']); // Hapus pesan setelah ditampilkan
        unset($_SESSION['message_type']);
    }
    ?>

    <div class="booking-list-container">
        <?php if ($result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Ruangan</th>
                        <th>Tanggal</th>
                        <th>Jam</th>
                        <th>Durasi</th>
                        <th>Status Booking</th>
                        <th>Status Pembayaran</th>
                        <th>Harga</th>
                        <th>Bukti Transfer</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Calculate starting 'No' for the current page
                    $no = ($current_page - 1) * $records_per_page + 1; 
                    while ($row = $result->fetch_assoc()): 
                    ?>
                        <tr id="booking-row-<?= $row['id'] ?>"> 
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['nama']) ?></td>
                            <td><?= htmlspecialchars($row['room_name']) ?></td>
                            <td><?= htmlspecialchars($row['booking_date']) ?></td>
                            <td><?= htmlspecialchars($row['start_hour']) ?>:00</td>
                            <td><?= htmlspecialchars($row['duration']) ?> jam</td>
                            <td>
                                <span class="status-<?= strtolower(htmlspecialchars($row['status'])) ?>">
                                    <?= htmlspecialchars(ucfirst($row['status'])) ?>
                                </span>
                            </td>
                            <td class="payment-status-cell" data-booking-id="<?= $row['id'] ?>"> 
                                <?= getPaymentStatus($row) ?>
                            </td>
                            <?php
                            $day = date('N', strtotime($row['booking_date']));
                            $rate = 0;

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
                            <td class="bukti-tf-cell">
                                <?php if (!empty($row['bukti_tf']) && file_exists($row['bukti_tf'])): ?>
                                    <a href="<?= htmlspecialchars($row['bukti_tf']) ?>" target="_blank" title="Lihat Bukti Transfer">
                                        <img src="<?= htmlspecialchars($row['bukti_tf']) ?>" alt="Bukti TF" class="bukti-tf-thumbnail">
                                    </a>
                                <?php else: ?>
                                    <span class="no-bukti-tf">Tidak Ada</span>
                                <?php endif; ?>
                            </td>
                            <td class="action-buttons-cell">
                                <div id="actions-<?= $row['id'] ?>">
                                    <?php
                                    $has_action_buttons = false; // Flag untuk melacak apakah ada tombol aksi yang ditampilkan

                                    // Tombol Verifikasi
                                    if (!empty($row['bukti_tf']) && file_exists($row['bukti_tf']) && $row['is_paid'] == 0) {
                                        echo '<form method="post" action="verify_payment.php" style="display:inline-block; margin-right:5px;">';
                                        echo '<input type="hidden" name="booking_id" value="' . $row['id'] . '">';
                                        echo '<input type="hidden" name="current_filter_date" value="' . htmlspecialchars($filter_date) . '">'; // Pass filter date
                                        echo '<input type="hidden" name="current_page" value="' . $current_page . '">'; // Pass current page
                                        echo '<button type="submit" class="btn-verifikasi">✓ Verifikasi</button>';
                                        echo '</form>';
                                        $has_action_buttons = true;
                                    }

                                    // Tombol Cetak Struk (untuk yang sudah diverifikasi atau bukti diupload)
                                    if ($row['is_paid'] == 1) { // Sudah diverifikasi
                                        echo '<form method="post" action="buat_struk.php" target="_blank" style="display:inline-block;">';
                                        echo '<input type="hidden" name="booking_id" value="' . $row['id'] . '">';
                                        echo '<button type="submit" class="btn-cetak">🖨️ Cetak Struk</button>';
                                        echo '</form>';
                                        $has_action_buttons = true;
                                    } elseif (!empty($row['bukti_tf']) && file_exists($row['bukti_tf']) && $row['is_paid'] == 0) { // Bukti diupload tapi belum diverifikasi
                                        echo '<form method="post" action="buat_struk.php" target="_blank" style="display:inline-block;">';
                                        echo '<input type="hidden" name="booking_id" value="' . $row['id'] . '">';
                                        echo '<button type="submit" class="btn-cetak-unverified">🖨️ Cetak Struk</button>';
                                        echo '</form>';
                                        $has_action_buttons = true;
                                    }

                                    // Logika Tombol Hapus (dari PHP, jika kadaluarsa saat halaman dimuat atau belum diproses)
                                    // Ambil status HTML dari getPaymentStatus untuk memeriksa status kadaluarsa
                                    $current_payment_status_html = getPaymentStatus($row);
                                    $is_expired_on_load = strpos($current_payment_status_html, 'status-expired') !== false;

                                    if ($is_expired_on_load || (empty($row['approved_at']) && $row['is_paid'] == 0)) {
                                        // Tampilkan tombol hapus jika sudah kadaluarsa saat halaman dimuat
                                        // ATAU jika belum pernah diapprove dan belum dibayar (status 'Request' yang diabaikan)
                                        echo '<form method="post" action="payment.php" onsubmit="return confirm(\'Booking ini sudah ' . ($is_expired_on_load ? 'kadaluarsa' : 'belum diproses/lewat') . '. Yakin ingin menghapus data booking ini?\');">';
                                        echo '<input type="hidden" name="delete_booking_id" value="' . $row['id'] . '">';
                                        // Tambahkan hidden input untuk filter_date dan current_page agar redirect kembali ke halaman yang sama
                                        echo '<input type="hidden" name="filter_date" value="' . htmlspecialchars($filter_date) . '">';
                                        echo '<input type="hidden" name="page" value="' . $current_page . '">';
                                        echo '<button type="submit" class="btn-hapus">✕ Hapus</button>';
                                        echo '</form>';
                                        $has_action_buttons = true;
                                    } else {
                                        // Ini adalah placeholder yang akan diisi oleh JavaScript jika waktu habis
                                        // Placeholder ini hanya untuk booking yang sedang dalam hitungan mundur
                                        if (strpos($current_payment_status_html, 'status-pending-payment') !== false) {
                                            echo '<span class="delete-button-placeholder-' . $row['id'] . '"></span>';
                                        }
                                    }

                                    // Tampilkan tanda strip jika tidak ada tombol aksi yang ditampilkan sama sekali
                                    // dan bukan status 'pending payment' atau 'proof uploaded' (yang punya tombol verifikasi/cetak unverified)
                                    if (!$has_action_buttons &&
                                        strpos($current_payment_status_html, 'status-pending-payment') === false &&
                                        strpos($current_payment_status_html, 'status-proof-uploaded') === false
                                    ) {
                                        echo '<span class="text-muted">-</span>';
                                    }
                                    ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <ul class="pagination">
                <?php if ($current_page > 1): ?>
                    <li><a href="?filter_date=<?= htmlspecialchars($filter_date) ?>&page=<?= $current_page - 1 ?>">Previous</a></li>
                <?php else: ?>
                    <li class="disabled"><span>Previous</span></li>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="<?= ($i == $current_page) ? 'active' : '' ?>">
                        <a href="?filter_date=<?= htmlspecialchars($filter_date) ?>&page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($current_page < $total_pages): ?>
                    <li><a href="?filter_date=<?= htmlspecialchars($filter_date) ?>&page=<?= $current_page + 1 ?>">Next</a></li>
                <?php else: ?>
                    <li class="disabled"><span>Next</span></li>
                <?php endif; ?>
            </ul>

        <?php else: ?>
            <p class="no-requests-message" style="text-align: center; color: var(--text-on-light);">Tidak ada data booking untuk tanggal <?= htmlspecialchars(date('d F Y', strtotime($filter_date))) ?>.</p>
        <?php endif; ?>
    </div>
</div>

<script>
    // Fungsi untuk memperbarui hitungan mundur
    function updateCountdowns() {
        document.querySelectorAll('.payment-status-cell').forEach(function(cell) {
            var bookingId = cell.dataset.bookingId;
            var countdownSpan = cell.querySelector('.status-pending-payment'); // Cari span khusus untuk countdown

            if (!countdownSpan) {
                // Jika tidak ada span countdown (misal status sudah kadaluarsa atau sudah dibayar), abaikan
                return;
            }

            var timerSpan = countdownSpan.querySelector('.countdown-timer');
            var targetTimestamp = parseInt(countdownSpan.dataset.countdownTarget) * 1000; // Convert to milliseconds
            var now = new Date().getTime();
            var distance = targetTimestamp - now;

            var actionButtonsContainer = document.querySelector(`#actions-${bookingId}`);
            var deletePlaceholder = actionButtonsContainer.querySelector(`.delete-button-placeholder-${bookingId}`);

            if (distance < 0) {
                // Waktu habis
                timerSpan.textContent = "00:00";
                countdownSpan.innerHTML = "Sudah Kadaluarsa <br>(Lewat Waktu Pembayaran)";
                countdownSpan.classList.remove('status-pending-payment');
                countdownSpan.classList.add('status-expired');

                // Hapus tombol-tombol yang tidak relevan lagi (misal tombol verifikasi jika ada)
                // Ini penting agar tidak ada tombol verifikasi muncul setelah kadaluarsa
                actionButtonsContainer.querySelectorAll('.btn-verifikasi, .btn-cetak-unverified').forEach(btn => {
                    if (btn.closest('form')) {
                        btn.closest('form').remove();
                    }
                });

                // Tampilkan tombol hapus jika belum ada di placeholder
                if (deletePlaceholder && deletePlaceholder.innerHTML === "") {
                    // Tambahkan hidden input untuk filter_date dan current_page saat membuat form hapus via JS
                    var currentFilterDate = '<?= htmlspecialchars($filter_date) ?>';
                    var currentPage = '<?= $current_page ?>'; // Ambil dari PHP current_page
                    
                    deletePlaceholder.innerHTML = `
                        <form method="post" action="payment.php" onsubmit="return confirm('Booking ini sudah kadaluarsa. Yakin ingin menghapus data booking ini?');">
                            <input type="hidden" name="delete_booking_id" value="${bookingId}">
                            <input type="hidden" name="filter_date" value="${currentFilterDate}">
                            <input type="hidden" name="page" value="${currentPage}">
                            <button type="submit" class="btn-hapus">✕ Hapus</button>
                        </form>
                    `;
                }
            } else {
                // Hitung mundur berjalan
                var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                minutes = minutes < 10 ? "0" + minutes : minutes;
                seconds = seconds < 10 ? "0" + seconds : seconds;

                timerSpan.textContent = minutes + ":" + seconds;
            }
        });
    }

    // Panggil fungsi update setiap detik
    setInterval(updateCountdowns, 1000);

    // Panggil sekali saat halaman dimuat untuk inisialisasi awal
    updateCountdowns();
</script>

</body>
</html>
<?php
$stmt->close();
$conn->close();
?>