<?php
// Pastikan sesi sudah dimulai sebelum menggunakan session_start()
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$conn = new mysqli("localhost", "root", "", "ebooking");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Set zona waktu jika belum diatur di php.ini
date_default_timezone_set("Asia/Jakarta");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'];
    $room_name = $_POST['room_name'];
    $booking_date = $_POST['booking_date'];
    $start_hour = $_POST['start_hour'];
    $duration = $_POST['duration'];
    $confirmed_at = date('Y-m-d H:i:s'); // Menggunakan confirmed_at sebagai approved_at juga
    $approved_at = $confirmed_at; // Diset langsung saat walk-in karena otomatis "booked"

    // Upload bukti pembayaran
    $upload_path = null; // Default null jika tidak ada bukti
    if (isset($_FILES['bukti_tf']) && $_FILES['bukti_tf']['error'] == UPLOAD_ERR_OK) {
        $bukti = $_FILES['bukti_tf']['name']; // Perhatikan nama input file di form adalah 'bukti_tf'
        $tmp = $_FILES['bukti_tf']['tmp_name'];
        $upload_dir = 'bukti_transfer/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true); // Buat direktori jika belum ada, dengan rekursif dan izin penuh
        }
        $file_extension = pathinfo($bukti, PATHINFO_EXTENSION);
        $unique_filename = uniqid() . '_' . rand(1000, 9999) . '.' . $file_extension; // Tambah random number
        $upload_path = $upload_dir . $unique_filename;

        if (!move_uploaded_file($tmp, $upload_path)) {
            // Log error jika gagal upload
            error_log("Gagal mengupload file: " . $_FILES['bukti_tf']['error']);
            $upload_path = null; // Set null lagi jika upload gagal
        }
    }

    // Hitung harga (logika ini diambil dari JavaScript, harus konsisten di backend)
    $day_of_week = date('N', strtotime($booking_date)); // 1 = Senin ... 7 = Minggu
    $rate = 0;

    if (strpos($room_name, 'Reguler') !== false) {
        $rate = ($day_of_week >= 1 && $day_of_week <= 4) ? 10000 : 15000;
    } elseif (strpos($room_name, 'VIP') !== false && strpos($room_name, 'VVIP') === false) {
        $rate = ($day_of_week >= 1 && $day_of_week <= 4) ? 20000 : 30000;
    } elseif (strpos($room_name, 'VVIP') !== false) {
        $rate = ($day_of_week >= 1 && $day_of_week <= 4) ? 35000 : 45000;
    }
    $total_harga = $rate * $duration;


    // Masukkan ke DB
    // Sesuaikan kolom proof_of_payment menjadi bukti_tf jika itu nama kolom di DB
    $stmt = $conn->prepare("INSERT INTO bookings (nama, room_name, booking_date, start_hour, duration, status, is_paid, bukti_tf, approved_at, confirmed_at, harga)
                             VALUES (?, ?, ?, ?, ?, 'booked', 1, ?, ?, ?, ?)"); // Menambahkan harga
    // 'sssisssd' -> string, string, string, integer, string, string, string, double
    $stmt->bind_param("sssissssd", $nama, $room_name, $booking_date, $start_hour, $duration, $upload_path, $approved_at, $confirmed_at, $total_harga);
    
    if ($stmt->execute()) {
        echo "<script>alert('Booking berhasil ditambahkan!'); window.location.href='payment.php';</script>";
    } else {
        echo "<script>alert('Terjadi kesalahan saat menambahkan booking: " . $stmt->error . "');</script>";
        error_log("Error inserting booking: " . $stmt->error);
    }
    $stmt->close();
    $conn->close();
    exit(); // Penting untuk menghentikan eksekusi setelah redirect
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Input Booking Walk-In</title>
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

        /* Main Content untuk form */
        .main-content {
            margin-left: 250px; /* Sesuaikan dengan lebar sidebar */
            padding: 30px;
            flex-grow: 1;
            color: var(--text-on-light);
            display: flex; /* Untuk memusatkan form di tengah */
            justify-content: center; /* Pusatkan horizontal */
            align-items: flex-start; /* Mulai dari atas secara vertikal */
        }

        .form-container {
            background-color: var(--overlay-light);
            padding: 40px;
            border-radius: 12px;
            box-shadow: var(--shadow-deep);
            border: 1px solid rgba(0,0,0,0.1);
            max-width: 600px; /* Batasi lebar form */
            width: 100%;
            color: var(--text-on-light);
        }

        .form-container h3 {
            color: var(--primary-dark);
            font-family: var(--font-heading);
            letter-spacing: 1px;
            margin-bottom: 30px;
            text-align: center;
        }

        .form-label {
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 1px solid var(--primary-light);
            border-radius: 8px;
            padding: 12px 15px;
            background-color: white;
            color: var(--text-on-light);
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 0.25rem rgba(0, 191, 255, 0.25);
            outline: none;
        }

        /* Gaya untuk total harga */
        #totalHarga {
            font-weight: 700;
            font-size: 1.3em;
            color: var(--accent-green); /* Warna hijau untuk harga */
            margin-top: 20px;
            margin-bottom: 25px;
            text-align: center;
            border-top: 1px dashed rgba(0,0,0,0.1);
            padding-top: 15px;
        }

        /* Gaya Tombol Submit */
        .btn-primary {
            background-color: var(--accent-blue);
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 700;
            color: white;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: var(--shadow-medium);
            width: 100%; /* Tombol lebar penuh */
            margin-top: 20px;
        }

        .btn-primary:hover {
            background-color: #009ACD; /* Darker blue */
            transform: translateY(-2px);
            box-shadow: var(--shadow-deep);
        }

        /* Responsifitas */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 20px;
                align-items: center; /* Pusatkan form vertikal di mobile */
            }
            .sidebar {
                display: none; /* Sembunyikan sidebar di mobile */
            }
            .form-container {
                padding: 25px;
            }
            .form-container h3 {
                font-size: 1.5em;
                margin-bottom: 20px;
            }
            .btn-primary {
                padding: 10px 20px;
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
    <a href="booking_walkIn.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'booking_walkIn.php') ? 'active' : '' ?>">
        <img src="img/bookWalk.svg" alt="Walk In" class="nav-icon"> Booking Walk In
    </a>
    <a href="logout_admin.php">
        <img src="img/logout.svg" alt="Logout" class="nav-icon"> Logout
    </a>
</div>

<div class="main-content">
    <div class="form-container">
        <h3>Input Booking Pelanggan Walk-In</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="nama" class="form-label">Nama</label>
                <input type="text" name="nama" id="nama" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="room_name" class="form-label">Ruangan</label>
                <select name="room_name" id="room_name" class="form-select" required>
                    <option value="">-- Pilih Ruangan --</option>
                    <?php
                    $rooms = [
                        "Reguler 1", "Reguler 2", "Reguler 3", "Reguler 4",
                        "Reguler 5", "Reguler 6", "Reguler 7", "Reguler 8",
                        "VIP 1", "VIP 2", "VIP 3",
                        "VVIP 1", "VVIP 2", "VVIP 3"
                    ];
                    foreach ($rooms as $room) {
                        echo "<option value=\"" . htmlspecialchars($room) . "\">" . htmlspecialchars($room) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label for="booking_date" class="form-label">Tanggal Booking</label>
                <input type="date" name="booking_date" id="booking_date" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="start_hour" class="form-label">Jam Mulai (0-23)</label>
                <input type="number" name="start_hour" id="start_hour" class="form-control" min="0" max="23" required>
            </div>
            <div class="mb-3">
                <label for="duration" class="form-label">Durasi (jam)</label>
                <input type="number" name="duration" id="duration" class="form-control" min="1" max="12" required>
            </div>
            <div id="totalHarga">Total Harga: Rp0</div>
            <div class="mb-3 mt-3">
                <label for="bukti_tf" class="form-label">Upload Bukti Pembayaran</label>
                <input type="file" name="bukti_tf" id="bukti_tf" accept="image/*,.pdf" class="form-control" required>
                <small class="form-text text-muted">Format: Gambar (JPG, PNG) atau PDF.</small>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Booking</button>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const roomSelect = document.getElementById("room_name");
    const dateInput = document.getElementById("booking_date");
    const durationInput = document.getElementById("duration");
    const hargaDiv = document.getElementById("totalHarga");
    const startHourInput = document.getElementById("start_hour"); // Ambil input jam

    // Set tanggal booking default hari ini
    const today = new Date();
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0'); // January is 0!
    const dd = String(today.getDate()).padStart(2, '0');
    const todayFormatted = `${yyyy}-${mm}-${dd}`;
    dateInput.value = todayFormatted;

    // Set jam mulai default ke jam saat ini jika memungkinkan
    const currentHour = today.getHours();
    startHourInput.value = currentHour;


    function hitungHarga() {
        const room = roomSelect.value;
        const tanggal = dateInput.value;
        const durasi = parseInt(durationInput.value);

        if (!room || !tanggal || isNaN(durasi) || durasi <= 0) {
            hargaDiv.textContent = "Total Harga: Rp0";
            return;
        }

        const date = new Date(tanggal + 'T00:00:00'); // Penting: tambahkan 'T00:00:00' agar tidak ada masalah timezone
        const hari = date.getDay(); // 0 = Minggu, 1 = Senin, ..., 6 = Sabtu
        let rate = 0;

        // Logic harga sesuai deskripsi di PHP
        if (room.includes("Reguler")) {
            rate = (hari >= 1 && hari <= 4) ? 10000 : 15000; // Senin-Kamis: 10rb, Jumat-Minggu: 15rb
        } else if (room.includes("VIP") && !room.includes("VVIP")) {
            rate = (hari >= 1 && hari <= 4) ? 20000 : 30000; // Senin-Kamis: 20rb, Jumat-Minggu: 30rb
        } else if (room.includes("VVIP")) {
            rate = (hari >= 1 && hari <= 4) ? 35000 : 45000; // Senin-Kamis: 35rb, Jumat-Minggu: 45rb
        }

        const total = rate * durasi;
        hargaDiv.textContent = "Total Harga: Rp" + total.toLocaleString('id-ID');
    }

    // Panggil hitungHarga saat halaman pertama kali dimuat
    hitungHarga();

    roomSelect.addEventListener("change", hitungHarga);
    dateInput.addEventListener("change", hitungHarga);
    durationInput.addEventListener("input", hitungHarga);
    // Tambahkan event listener untuk start_hour juga jika harga bisa berubah berdasarkan jam (meskipun tidak di sini)
    // startHourInput.addEventListener("input", hitungHarga);
});
</script>
</body>
</html>
<?php $conn->close(); ?>