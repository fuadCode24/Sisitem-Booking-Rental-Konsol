<?php
session_start();
header('Content-Type: application/json');

// Koneksi ke database
$conn = new mysqli("localhost", "root", "", "ebooking");
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $conn->connect_error]));
}

// Validasi input
if (!isset($_POST['booking_id']) || !isset($_FILES['bukti_tf'])) {
    die(json_encode(['success' => false, 'message' => 'Data tidak lengkap']));
}

$booking_id = (int)$_POST['booking_id'];
$nama_user = $_SESSION['user']['nama'] ?? '';

// Validasi booking
$stmt = $conn->prepare("SELECT id FROM bookings WHERE id = ? AND nama = ? AND status = 'booked' AND is_paid = 0");
$stmt->bind_param("is", $booking_id, $nama_user);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    die(json_encode(['success' => false, 'message' => 'Booking tidak valid atau sudah dibayar']));
}
$stmt->close();

// Validasi file
$allowed_types = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'application/pdf' => 'pdf'
];
$max_size = 5 * 1024 * 1024; // 5MB
$file = $_FILES['bukti_tf'];

// Cek error upload
if ($file['error'] !== UPLOAD_ERR_OK) {
    die(json_encode(['success' => false, 'message' => 'Error upload file: ' . $file['error']]));
}

// Cek tipe file
$file_info = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($file_info, $file['tmp_name']);
finfo_close($file_info);

if (!array_key_exists($mime_type, $allowed_types)) {
    die(json_encode(['success' => false, 'message' => 'Format file tidak didukung. Hanya JPG, PNG, atau PDF']));
}

// Cek ukuran file
if ($file['size'] > $max_size) {
    die(json_encode(['success' => false, 'message' => 'Ukuran file terlalu besar. Maksimal 5MB']));
}

// Buat folder upload jika belum ada
$upload_dir = 'uploads/';
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        die(json_encode(['success' => false, 'message' => 'Gagal membuat folder upload']));
    }
}

// Generate nama file unik
$extension = $allowed_types[$mime_type];
$filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9\.]/', '_', $file['name']);
$target_file = $upload_dir . $filename;

// Pindahkan file
if (!move_uploaded_file($file['tmp_name'], $target_file)) {
    die(json_encode(['success' => false, 'message' => 'Gagal menyimpan file']));
}

// Update database
$stmt = $conn->prepare("UPDATE bookings SET bukti_tf = ?, status = 'pending_payment' WHERE id = ?");
$stmt->bind_param("si", $target_file, $booking_id);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true, 
        'message' => 'Bukti transfer berhasil diupload! Admin akan memverifikasi pembayaran Anda.'
    ]);
} else {
    // Hapus file yang sudah diupload jika gagal update database
    if (file_exists($target_file)) {
        unlink($target_file);
    }
    echo json_encode([
        'success' => false, 
        'message' => 'Gagal menyimpan data ke database: ' . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>