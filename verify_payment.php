<?php
session_start();

// Blok akses jika bukan admin
if (!isset($_SESSION['admin'])) {
    header("Location: login_admin.php");
    exit;
}

// Koneksi langsung ke database
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'ebooking';

$conn = new mysqli($host, $user, $pass, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Proses verifikasi jika ada data POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['booking_id'])) {
    $booking_id = (int)$_POST['booking_id'];
    
    // 1. Update status pembayaran
    $update_query = "UPDATE bookings 
                    SET is_paid = 1, 
                        status = 'booked', 
                        verified_at = NOW() 
                    WHERE id = ?";
    
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("i", $booking_id);
    
    if ($stmt->execute()) {
        // 2. Update status di tabel terkait jika ada
        $update_related = "UPDATE related_table 
                          SET payment_status = 'verified' 
                          WHERE booking_id = ?";
        // (Opsional: sesuaikan dengan struktur database Anda)
        
        // 3. Set notifikasi sukses
        $_SESSION['notif'] = [
            'type' => 'success',
            'message' => 'Pembayaran berhasil diverifikasi!'
        ];
    } else {
        $_SESSION['notif'] = [
            'type' => 'danger',
            'message' => 'Gagal memverifikasi: ' . $stmt->error
        ];
    }
    
    $stmt->close();
    
    // Redirect kembali ke halaman payment
    header("Location: payment.php");
    exit;
}

// Tutup koneksi jika tidak ada proses
$conn->close();
header("Location: payment.php");
exit;
?>