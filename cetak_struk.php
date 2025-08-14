<?php
require_once 'lib/dompdf/autoload.inc.php';
use Dompdf\Dompdf;

session_start();
$conn = new mysqli("localhost", "root", "", "ebooking");
if ($conn->connect_error) die("Koneksi gagal: " . $conn->connect_error);

if (!isset($_SESSION['user'])) {
    die("Anda belum login.");
}

if (!isset($_GET['id'])) {
    die("ID booking tidak ditemukan.");
}

$id = intval($_GET['id']);
$nama_user = $_SESSION['user']['nama'];

// Ambil data booking
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND nama = ?");
$stmt->bind_param("is", $id, $nama_user);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Data booking tidak ditemukan atau bukan milik Anda.");
}

$row = $result->fetch_assoc();

// Hitung harga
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

// HTML untuk struk
$html = "
    <h2 style='text-align:center;'>Struk Pembayaran</h2>
    <hr>
    <p><strong>Nama:</strong> {$row['nama']}</p>
    <p><strong>Ruangan:</strong> {$row['room_name']}</p>
    <p><strong>Tanggal:</strong> {$row['booking_date']}</p>
    <p><strong>Jam Mulai:</strong> {$row['start_hour']}:00</p>
    <p><strong>Durasi:</strong> {$row['duration']} jam</p>
    <p><strong>Harga per Jam:</strong> Rp" . number_format($rate, 0, ',', '.') . "</p>
    <p><strong>Total Bayar:</strong> Rp" . number_format($total_harga, 0, ',', '.') . "</p>
    <hr>
    <p style='text-align:center;'>Terima kasih telah booking di Game Point Tasikmalaya.</p>
";

// Buat dan download PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A5', 'portrait');
$dompdf->render();
$dompdf->stream("struk_booking_{$row['id']}.pdf", ["Attachment" => 1]);
exit;
