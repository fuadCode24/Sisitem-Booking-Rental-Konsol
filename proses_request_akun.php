<?php
session_start();

// Koneksi ke database
$conn = new mysqli("localhost", "root", "", "ebooking"); // Sesuaikan nama database jika berbeda

// Cek koneksi
if ($conn->connect_error) {
    // Redirect ke halaman request_akun_pelanggan.php dengan pesan error jika koneksi gagal
    header("Location: request_akun_pelanggan.php?message=" . urlencode("Koneksi database gagal: " . $conn->connect_error) . "&status=danger");
    exit();
}

$nama_lengkap = $_POST['nama_lengkap'] ?? '';
$tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
$nomor_whatsapp = $_POST['nomor_whatsapp'] ?? '';

// Validasi input
if (empty($nama_lengkap) || empty($tanggal_lahir) || empty($nomor_whatsapp)) {
    header("Location: request_akun_pelanggan.php?message=" . urlencode("Semua field harus diisi.") . "&status=danger");
    exit();
}

// Validasi format nomor WhatsApp sederhana (opsional tapi disarankan)
// Anda bisa memperketat regex ini sesuai kebutuhan
if (!preg_match("/^[0-9]{10,15}$/", $nomor_whatsapp)) {
    header("Location: request_akun_pelanggan.php?message=" . urlencode("Format Nomor WhatsApp tidak valid. Gunakan angka saja (contoh: 081234567890).") . "&status=danger");
    exit();
}

// Validasi tanggal lahir (opsional, pastikan format tanggal valid)
if (!strtotime($tanggal_lahir)) {
    header("Location: request_akun_pelanggan.php?message=" . urlencode("Format Tanggal Lahir tidak valid.") . "&status=danger");
    exit();
}

// Periksa apakah nomor WhatsApp sudah pernah mengajukan permintaan pending
$stmt_check = $conn->prepare("SELECT id FROM permintaan_akun_pelanggan WHERE nomor_whatsapp = ? AND status_request = 'pending'");
$stmt_check->bind_param("s", $nomor_whatsapp);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    header("Location: request_akun_pelanggan.php?message=" . urlencode("Permintaan akun Anda dengan nomor WhatsApp ini sudah ada dan sedang menunggu proses.") . "&status=danger");
    $stmt_check->close();
    $conn->close();
    exit();
}
$stmt_check->close();


// Masukkan data permintaan ke tabel `permintaan_akun_pelanggan`
$stmt = $conn->prepare("INSERT INTO permintaan_akun_pelanggan (nama_lengkap, tanggal_lahir, nomor_whatsapp) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $nama_lengkap, $tanggal_lahir, $nomor_whatsapp);

if ($stmt->execute()) {
    header("Location: request_akun_pelanggan.php?message=" . urlencode("Permintaan akun Anda berhasil dikirim! Admin akan segera memprosesnya dan menghubungi Anda melalui WhatsApp.") . "&status=success");
} else {
    header("Location: request_akun_pelanggan.php?message=" . urlencode("Terjadi kesalahan saat menyimpan data permintaan: " . $stmt->error) . "&status=danger");
}

$stmt->close();
$conn->close();
exit();
?>