<?php
// Mulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Koneksi ke database
$conn = new mysqli("localhost", "root", "", "ebooking");
if ($conn->connect_error) die("Koneksi gagal: " . $conn->connect_error);

// Proses booking saat form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_booking'])) {
    $nama = $_POST['nama'] ?? '';
    $room = $_POST['room'] ?? '';
    $tanggal = $_POST['tanggal'] ?? '';
    $jam_mulai = (int)($_POST['jam_mulai'] ?? 0);
    $durasi = (int)($_POST['durasi'] ?? 0);

    // Validasi sederhana
    if ($nama && $room && $tanggal && $jam_mulai >= 0 && $durasi > 0) {
        // Cek bentrok
        $conflict = false;
        $stmt = $conn->prepare("SELECT start_hour, duration FROM bookings WHERE room_name=? AND booking_date=?");
        $stmt->bind_param("ss", $room, $tanggal);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            for ($i = 0; $i < $row['duration']; $i++) {
                $existing = ($row['start_hour'] + $i) % 24;
                for ($j = 0; $j < $durasi; $j++) {
                    if ($existing == (($jam_mulai + $j) % 24)) {
                        $conflict = true;
                        break 2;
                    }
                }
            }
        }

        if (!$conflict) {
            $stmt = $conn->prepare("INSERT INTO bookings (nama, room_name, booking_date, start_hour, duration) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssii", $nama, $room, $book_date, $jam_mulai, $durasi);
            if ($stmt->execute()) {
                echo "<p style='color:green;'>Booking berhasil!</p>";
            } else {
                echo "<p style='color:red;'>Gagal menyimpan booking.</p>";
            }
        }
    } else {
        echo "<p style='color:red;'>Semua field wajib diisi dengan benar.</p>";
    }
}
?>

<!-- Form Booking -->
<form method="post" action="">
    <h3>Form Booking</h3>

    <label>Nama:</label><br>
    <input type="text" name="nama" required><br><br>

    <label>Ruangan:</label><br>
    <select name="room" required>
        <option value="">--Pilih Ruangan--</option>
        <?php
        $allRooms = array_merge(
            array_map(fn($i) => "Reguler $i", range(1, 8)),
            array_map(fn($i) => "VIP $i", range(1, 3)),
            array_map(fn($i) => "VVIP $i", range(1, 3))
        );
        foreach ($allRooms as $r) echo "<option value=\"$r\">$r</option>";
        ?>
    </select><br><br>

    <label>Tanggal Booking:</label><br>
    <input type="date" name="tanggal" required><br><br>

    <label>Jam Mulai:</label><br>
    <select name="jam_mulai" required>
        <?php
        for ($i = 8; $i <= 23; $i++) echo "<option value=\"$i\">$i:00</option>";
        for ($i = 0; $i <= 1; $i++) echo "<option value=\"$i\">0$i:00</option>";
        ?>
    </select><br><br>

    <label>Durasi (jam):</label><br>
    <select name="durasi" required>
        <?php for ($i = 1; $i <= 5; $i++) echo "<option value=\"$i\">$i jam</option>"; ?>
    </select><br><br>

    <button type="submit" name="submit_booking">Booking</button>
</form>
