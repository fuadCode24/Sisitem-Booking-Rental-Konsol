<?php
// Koneksi langsung ke database
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'ebooking'; // Ganti dengan nama database kamu

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$booking_id = 0; // Inisialisasi
$total_harga = 0; // Inisialisasi
$booking_details = null; // Untuk menyimpan detail booking
$harga_per_jam = 0; // Inisialisasi harga per jam
$is_weekend = false; // Inisialisasi status weekend

// Cek apakah booking_id ada di POST atau GET
if (isset($_POST['booking_id'])) {
    $booking_id = (int)$_POST['booking_id'];
} elseif (isset($_GET['booking_id'])) {
    $booking_id = (int)$_GET['booking_id'];
}

// Ambil detail booking dari database jika booking_id valid
if ($booking_id > 0) {
    $stmt_booking = $conn->prepare("SELECT room_name, duration, booking_date FROM bookings WHERE id = ?");
    $stmt_booking->bind_param("i", $booking_id);
    $stmt_booking->execute();
    $result = $stmt_booking->get_result();
    if ($result->num_rows > 0) {
        $booking_details = $result->fetch_assoc();

        $room_name = $booking_details['room_name'];
        $booking_duration = (int)$booking_details['duration'];
        $booking_date_str = $booking_details['booking_date'];

        // Tentukan apakah itu weekday atau weekend
        $timestamp = strtotime($booking_date_str);
        $day_of_week = date('N', $timestamp); // 1 (Senin) sampai 7 (Minggu)

        $is_weekend = ($day_of_week == 6 || $day_of_week == 7); // 6=Sabtu, 7=Minggu

        // Logika harga per jam
        switch ($room_name) {
            case 'VIP 1':
            case 'VIP 2':
            case 'VIP 3':
                $harga_per_jam = $is_weekend ? 30000 : 20000; // Weekend 30rb/jam, Weekday 20rb/jam
                break;
            case 'VVIP 1':
            case 'VVIP 2':
                $harga_per_jam = $is_weekend ? 45000 : 35000; // Weekend 45rb/jam, Weekday 35rb/jam
                break;
            case 'Reguler 1':
            case 'Reguler 2':
            case 'Reguler 3':
                $harga_per_jam = $is_weekend ? 15000 : 10000; // Weekend 15rb/jam, Weekday 10rb/jam
                break;
            default:
                $harga_per_jam = 0; // Jika room_name tidak cocok
                break;
        }

        $total_harga = $harga_per_jam * $booking_duration;

    }
    $stmt_booking->close();
}


// Cek apakah form disubmit untuk upload bukti transfer
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["bukti_tf"])) {
    // Pastikan booking_id diambil dari POST untuk proses upload
    $booking_id_for_upload = (int)$_POST['booking_id'];

    // Cek dan buat folder upload jika belum ada
    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Atur nama file
    $filename = time() . '_' . basename($_FILES["bukti_tf"]["name"]);
    $target_file = $upload_dir . $filename;

    // Upload file
    if (move_uploaded_file($_FILES["bukti_tf"]["tmp_name"], $target_file)) {
        // Simpan path file ke kolom 'bukti_tf' DAN set is_paid = 1
        $stmt = $conn->prepare("UPDATE bookings SET is_paid = 1, bukti_tf = ? WHERE id = ?");
        $stmt->bind_param("si", $target_file, $booking_id_for_upload);
        if ($stmt->execute()) {
            echo "<script>alert('Bukti transfer berhasil diupload!'); window.location.href='status_bookingan.php';</script>";
        } else {
            echo "Gagal update database: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Gagal upload file.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Point Tasikmalaya - Upload Bukti Pembayaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Oxanium:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Variabel Warna dan Font yang Diperbarui - Sama dengan halaman lain */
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
            min-height: 100vh; /* Pastikan body setidaknya setinggi viewport */
            display: flex;
            flex-direction: column; /* Konten diatur secara kolom */
            /* justify-content: center; /* Hapus ini agar konten tidak dipusatkan secara vertikal paksa */
            /* align-items: center; /* Hapus ini untuk memberi fleksibilitas lebar konten */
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

        /* Container untuk form */
        .form-container {
            background-color: var(--overlay-light);
            padding: 40px 60px; /* Top/Bottom 40px, Left/Right 60px */
            border-radius: 12px;
            box-shadow: var(--shadow-deep);
            color: var(--text-on-light);
            text-align: center;
            max-width: 850px; /* Meningkatkan lebar maksimum lagi */
            width: 90%; /* Responsif */
            margin: 50px auto 50px auto; /* Tambahkan margin atas/bawah dan pusatkan horizontal */
            /* margin-top: -50px; /* Hapus atau sesuaikan jika perlu */
            border: 1px solid rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            align-items: center; /* Tetap pusatkan item di dalamnya */
            flex-grow: 1; /* Biarkan kontainer mengambil ruang sebanyak mungkin */
        }

        .form-container h2 {
            color: var(--primary-dark);
            font-family: var(--font-heading);
            letter-spacing: 1px;
            margin-bottom: 30px;
            font-size: 2em;
        }

        .booking-summary,
        .payment-info {
            width: 100%;
            text-align: left;
            box-sizing: border-box;
        }

        .booking-summary {
            background-color: rgba(0, 191, 255, 0.05);
            border-left: 5px solid var(--accent-blue);
            padding: 15px 20px;
            margin-bottom: 25px;
            box-shadow: var(--shadow-medium);
            border-radius: 8px;
        }

        .booking-summary p {
            margin-bottom: 5px;
            font-size: 0.95em;
            color: var(--text-on-light);
        }

        .booking-summary p span {
            font-weight: 600;
            color: var(--primary-dark);
        }

        .payment-info {
            margin-bottom: 30px;
            padding: 15px;
            background-color: rgba(0, 191, 255, 0.1);
            border-radius: 8px;
            border: 1px solid var(--accent-blue);
            box-shadow: var(--shadow-medium);
        }

        .payment-info p {
            margin-bottom: 10px;
            font-size: 1.1em;
            color: var(--primary-dark);
            font-weight: 500;
        }

        .payment-info strong {
            color: var(--accent-red);
            font-size: 1.5em;
            font-family: var(--font-heading);
            display: block;
            margin-top: 10px;
        }

        .qris-image-container {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 35px;
            width: 100%;
        }

        .qris-image {
            width: 250px;
            height: auto;
            border: 5px solid var(--accent-blue);
            border-radius: 10px;
            box-shadow: var(--shadow-deep);
            display: block;
        }

        .form-label {
            color: var(--primary-dark);
            font-weight: 600;
            text-align: left;
            display: block;
            margin-bottom: 8px;
            width: 100%;
        }

        .form-control {
            border: 1px solid var(--primary-light);
            border-radius: 8px;
            padding: 12px;
            background-color: white;
            color: var(--text-on-light);
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            width: 100%;
            box-sizing: border-box;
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
            font-size: 1.1em;
            font-weight: 700;
            color: white;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
            margin-top: 25px;
            box-shadow: var(--shadow-medium);
            width: auto;
        }

        .btn-primary:hover {
            background-color: #009ACD;
            transform: translateY(-2px);
            box-shadow: var(--shadow-deep);
        }

        .mb-3 {
            margin-bottom: 20px !important;
            width: 100%;
        }

        /* Footer - Sticky Footer Setup */
        .footer {
            /* margin-top: 50px; /* Akan diatur oleh flexbox */
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            text-align: center;
            padding: 20px;
            font-size: 0.9em;
            border-top: 2px solid var(--accent-blue);
            box-shadow: 0 -2px 10px rgba(0,0,0,0.3);
            z-index: 50;
            width: 100%;
            /* Menggunakan margin-top: auto untuk mendorong footer ke bawah */
            margin-top: auto;
        }

    </style>
</head>
<body>
    <div class="form-container">
        <h2>Upload Bukti Transfer</h2>

        <?php if ($booking_id > 0 && $booking_details): ?>
            <div class="booking-summary">
                <p>Ruangan: <span><?= htmlspecialchars($booking_details['room_name']) ?></span></p>
                <p>Durasi: <span><?= htmlspecialchars($booking_details['duration']) ?> Jam</span></p>
                <p>Tanggal Booking: <span><?= htmlspecialchars($booking_details['booking_date']) ?></span></p>
                <p>Jenis Hari: <span><?= ($is_weekend ? 'Weekend' : 'Weekday') ?></span></p>
                <p>Harga per Jam: <span>Rp <?= number_format($harga_per_jam, 0, ',', '.') ?></span></p>
            </div>

            <div class="payment-info">
                <p>Total pembayaran Anda adalah:</p>
                <p><strong>Rp <?= number_format($total_harga, 0, ',', '.') ?></strong></p>
                <p>Silakan lakukan pembayaran melalui QRIS berikut:</p>
            </div>
            <div class="qris-image-container">
                <img src="img/qr.jpg" alt="QRIS Pembayaran" class="qris-image">
            </div>
        <?php else: ?>
            <div class="alert alert-warning" role="alert">
                Informasi booking tidak ditemukan atau tidak valid. Silakan kembali ke halaman sebelumnya.
            </div>
        <?php endif; ?>

        <form action="bayar.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="booking_id" value="<?= htmlspecialchars($booking_id) ?>">
            <div class="mb-3">
                <label for="bukti_tf" class="form-label">Pilih File Bukti Transfer (JPG, PNG, PDF):</label>
                <input type="file" name="bukti_tf" id="bukti_tf" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
            </div>
            <button type="submit" class="btn btn-primary">Kirim Bukti Pembayaran</button>
        </form>
    </div>
</body>
</html>
<?php $conn->close(); ?>