<?php
session_start(); // Pastikan ini ada di paling atas untuk menggunakan session

// AKAN SANGAT BERBAHAYA JIKA DIGUNAKAN DI SERVER PUBLIK TANPA VALIDASI LOGIN ADMIN
// ini_set('display_errors', 1); // Aktifkan ini untuk debugging
// ini_set('display_startup_errors', 1); // Aktifkan ini untuk debugging
// error_reporting(E_ALL); // Aktifkan ini untuk debugging

// ==========================================================
// KONEKSI KE DATABASE (Langsung di file ini)
// ==========================================================
$servername = "localhost";
$username_db = "root"; // Ganti dengan username database Anda
$password_db = "";     // Ganti dengan password database Anda
$dbname = "ebooking"; // Ganti dengan nama database Anda

// Buat koneksi database
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}
// ==========================================================

$action = $_REQUEST['action'] ?? ''; // Ambil aksi dari GET atau POST
$request_id = $_REQUEST['id'] ?? $_POST['request_id'] ?? ''; // ID permintaan dari GET atau POST

if (empty($action) || empty($request_id)) {
    $_SESSION['admin_message'] = "Aksi tidak valid atau ID permintaan tidak ditemukan.";
    $_SESSION['admin_status'] = "danger";
    header("Location: admin_requests.php");
    exit();
}

// =========================================================================
// Aksi: Buat Akun (Create Account)
// =========================================================================
if ($action === 'create') {
    $input_username = $_POST['username'] ?? ''; // Menggunakan nama variabel berbeda agar tidak bentrok dengan $username_db
    $input_password = $_POST['password'] ?? '';
    $customer_whatsapp = $_POST['customer_whatsapp'] ?? '';
    
    // Ambil nama lengkap pelanggan dari tabel permintaan_akun_pelanggan
    $stmt_get_name = $conn->prepare("SELECT nama_lengkap FROM permintaan_akun_pelanggan WHERE id = ?");
    $stmt_get_name->bind_param("i", $request_id);
    $stmt_get_name->execute();
    $result_get_name = $stmt_get_name->get_result();
    $customer_data = $result_get_name->fetch_assoc();
    $customer_name = $customer_data['nama_lengkap'] ?? 'Nama Pelanggan'; // Default jika tidak ditemukan
    $stmt_get_name->close();

    if (empty($input_username) || empty($input_password)) {
        $_SESSION['admin_message'] = "Username dan Password harus diisi untuk membuat akun.";
        $_SESSION['admin_status'] = "danger";
        header("Location: admin_requests.php");
        exit();
    }

    // ==========================================================
    // VALIDASI: Periksa apakah username sudah ada di tabel user
    // ==========================================================
    $stmt_check_username = $conn->prepare("SELECT id FROM user WHERE username = ?");
    $stmt_check_username->bind_param("s", $input_username);
    $stmt_check_username->execute();
    $stmt_check_username->store_result(); // Simpan hasil query

    if ($stmt_check_username->num_rows > 0) { // Jika ditemukan baris, berarti username sudah ada
        $stmt_check_username->close();
        $conn->close(); 
        $_SESSION['admin_message'] = "Username '" . htmlspecialchars($input_username) . "' sudah digunakan. Silakan pilih username lain.";
        $_SESSION['admin_status'] = "danger";
        header("Location: admin_requests.php");
        exit();
    }
    $stmt_check_username->close(); // Tutup statement jika username tidak ditemukan

    // Hash password sebelum disimpan (SANGAT PENTING UNTUK KEAMANAN)
    $hashed_password = password_hash($input_password, PASSWORD_DEFAULT);

    // Masukkan akun baru ke tabel `user`
    $stmt_insert_user = $conn->prepare("INSERT INTO user (username, password, nama) VALUES (?, ?, ?)");
    $stmt_insert_user->bind_param("sss", $input_username, $hashed_password, $customer_name);

    if ($stmt_insert_user->execute()) {
        // Update status permintaan di tabel `permintaan_akun_pelanggan` menjadi 'selesai'
        $stmt_update_request = $conn->prepare("UPDATE permintaan_akun_pelanggan SET status_request = 'selesai' WHERE id = ?");
        $stmt_update_request->bind_param("i", $request_id);
        $stmt_update_request->execute();
        $stmt_update_request->close();

        // Siapkan pesan dan link WhatsApp untuk ditampilkan
        $whatsapp_link = "https://wa.me/" . preg_replace('/[^0-9]/', '', $customer_whatsapp) . "?text=" . urlencode("Halo, " . $customer_name . "! Akun Ebooking Anda telah selesai dibuat.\n\nBerikut detail akun Anda:\nUsername: " . $input_username . "\nPassword: " . $input_password . "\n\nSilakan login melalui link berikut: [GANTI DENGAN LINK LOGIN ANDA]");
        
        $_SESSION['admin_message'] = "Akun untuk " . htmlspecialchars($customer_name) . " berhasil dibuat. Username: " . htmlspecialchars($input_username) . ", Password: " . htmlspecialchars($input_password) . ".";
        $_SESSION['admin_status'] = "success";
        $_SESSION['whatsapp_link'] = $whatsapp_link; 
        
        header("Location: admin_requests.php");
        exit();

    } else {
        // Jika gagal insert ke tabel user
        $_SESSION['admin_message'] = "Gagal membuat akun untuk pelanggan: " . $stmt_insert_user->error;
        $_SESSION['admin_status'] = "danger";
        header("Location: admin_requests.php");
        exit();
    }
    $stmt_insert_user->close();

// =========================================================================
// Aksi: Tolak Permintaan (Reject Request)
// =========================================================================
} elseif ($action === 'reject') {
    // Update status permintaan di tabel `permintaan_akun_pelanggan` menjadi 'ditolak'
    $stmt_reject_request = $conn->prepare("UPDATE permintaan_akun_pelanggan SET status_request = 'ditolak' WHERE id = ?");
    $stmt_reject_request->bind_param("i", $request_id);

    if ($stmt_reject_request->execute()) {
        $_SESSION['admin_message'] = "Permintaan akun berhasil ditolak.";
        $_SESSION['admin_status'] = "success";
        header("Location: admin_requests.php");
        exit();
    } else {
        $_SESSION['admin_message'] = "Gagal menolak permintaan akun: " . $stmt_reject_request->error;
        $_SESSION['admin_status'] = "danger";
        header("Location: admin_requests.php");
        exit();
    }
    $stmt_reject_request->close();

// =========================================================================
// Aksi: Hapus Permintaan Ditolak (Delete Rejected Request) - BARU
// =========================================================================
} elseif ($action === 'delete_rejected') {
    // Pastikan permintaan yang dihapus memang berstatus 'ditolak'
    $stmt_delete_rejected = $conn->prepare("DELETE FROM permintaan_akun_pelanggan WHERE id = ? AND status_request = 'ditolak'");
    $stmt_delete_rejected->bind_param("i", $request_id);

    if ($stmt_delete_rejected->execute()) {
        if ($stmt_delete_rejected->affected_rows > 0) {
            $_SESSION['admin_message'] = "Permintaan akun yang ditolak berhasil dihapus.";
            $_SESSION['admin_status'] = "success";
        } else {
            $_SESSION['admin_message'] = "Gagal menghapus permintaan: Permintaan tidak ditemukan atau statusnya bukan 'ditolak'.";
            $_SESSION['admin_status'] = "danger";
        }
        header("Location: admin_requests.php");
        exit();
    } else {
        $_SESSION['admin_message'] = "Gagal menghapus permintaan akun: " . $stmt_delete_rejected->error;
        $_SESSION['admin_status'] = "danger";
        header("Location: admin_requests.php");
        exit();
    }
    $stmt_delete_rejected->close();

// =========================================================================
// Aksi: Diproses (Optional - Untuk menandai saat admin membuka modal)
// =========================================================================
} elseif ($action === 'process') {
    // Update status permintaan di tabel `permintaan_akun_pelanggan` menjadi 'diproses'
    $stmt_process_request = $conn->prepare("UPDATE permintaan_akun_pelanggan SET status_request = 'diproses' WHERE id = ? AND status_request = 'pending'");
    $stmt_process_request->bind_param("i", $request_id);
    $stmt_process_request->execute();
    $stmt_process_request->close();
    // Tidak ada redirect langsung dari sini, karena ini dipanggil via fetch JS
    exit(); 
}

$conn->close();
?>