<?php 
session_start();
$conn = new mysqli("localhost", "root", "", "ebooking");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);

    // Jika tombol "kirim_struk" ditekan
    if (isset($_POST['kirim_struk'])) {
        $conn->query("UPDATE bookings SET struk_dikirim = 1 WHERE id = $booking_id");
        echo "<script>alert('Struk berhasil dikirim ke pelanggan!'); location.href='buat_struk.php?id=$booking_id';</script>";
        exit;
    }

    $query = "SELECT * FROM bookings WHERE id = $booking_id";
    $result = $conn->query($query);

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();

        // Hitung harga sesuai rumus di payment.php
        $day = date('N', strtotime($row['booking_date'])); // 1 = Senin ... 7 = Minggu
        $rate = 0;

        if (strpos($row['room_name'], 'Reguler') !== false) {
            $rate = ($day >= 1 && $day <= 4) ? 10000 : 15000;
        } elseif (strpos($row['room_name'], 'VIP') !== false && strpos($row['room_name'], 'VVIP') === false) {
            $rate = ($day >= 1 && $day <= 4) ? 20000 : 30000;
        } elseif (strpos($row['room_name'], 'VVIP') !== false) {
            $rate = ($day >= 1 && $day <= 4) ? 35000 : 45000;
        }

        $total_harga = $rate * $row['duration'];
    } else {
        echo "Data booking tidak ditemukan.";
        exit;
    }
} elseif (isset($_GET['id'])) {
    $booking_id = intval($_GET['id']);
    $query = "SELECT * FROM bookings WHERE id = $booking_id";
    $result = $conn->query($query);
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();

        // Perhitungan harga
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
    } else {
        echo "Data booking tidak ditemukan.";
        exit;
    }
} else {
    echo "Akses tidak valid.";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Struk Pembayaran</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .struk { border: 1px solid #333; padding: 20px; max-width: 500px; margin: auto; }
        h2 { text-align: center; }
        table { width: 100%; margin-top: 20px; }
        td { padding: 6px 0; }
        .center { text-align: center; margin-top: 20px; }
        .btn-print { padding: 10px 15px; background-color: #2ecc71; color: white; border: none; cursor: pointer; }
    </style>
</head>
<body>

<div class="struk">
    <h2>Struk Pembayaran</h2>
    <table>
        <tr><td><strong>Nama</strong></td><td>: <?= htmlspecialchars($row['nama']) ?></td></tr>
        <tr><td><strong>Ruangan</strong></td><td>: <?= htmlspecialchars($row['room_name']) ?></td></tr>
        <tr><td><strong>Tanggal</strong></td><td>: <?= $row['booking_date'] ?></td></tr>
        <tr><td><strong>Jam</strong></td><td>: <?= $row['start_hour'] ?>:00</td></tr>
        <tr><td><strong>Durasi</strong></td><td>: <?= $row['duration'] ?> jam</td></tr>
        <tr><td><strong>Harga per Jam</strong></td><td>: Rp<?= number_format($rate, 0, ',', '.') ?></td></tr>
        <tr><td><strong>Total Harga</strong></td><td>: Rp<?= number_format($total_harga, 0, ',', '.') ?></td></tr>
        <tr><td><strong>Status</strong></td><td>: <span style="color: green;">Sudah Dibayar</span></td></tr>
    </table>

    <div class="center">
        <button class="btn-print" onclick="window.print()">Cetak Struk</button>
    </div>

    <?php if ($row['struk_dikirim'] == 0): ?>
    <form method="post">
        <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
        <button type="submit" name="kirim_struk">Kirim ke Pelanggan</button>
    </form>
    <?php else: ?>
        <p>✅ Struk sudah dikirim ke pelanggan.</p>
    <?php endif; ?>

    <?php
    if (isset($_POST['kirim_struk'])) {
        $booking_id = intval($_POST['booking_id']);
        $conn->query("UPDATE bookings SET struk_dikirim = 1 WHERE id = $booking_id");
        echo "<script>alert('Struk berhasil dikirim ke pelanggan!'); location.reload();</script>";
    }
    ?>
</div>

</body>
</html>
