<?php
session_start(); // Pastikan ini ada di paling atas untuk menggunakan session

// ini_set('display_errors', 1); // Aktifkan ini untuk debugging
// ini_set('display_startup_errors', 1); // Aktifkan ini untuk debugging
// error_reporting(E_ALL); // Aktifkan ini untuk debugging

// ==========================================================
// KONEKSI KE DATABASE (Langsung di file ini)
// ==========================================================
$servername = "localhost";
$username = "root"; // Ganti dengan username database Anda
$password = "";     // Ganti dengan password database Anda
$dbname = "ebooking"; // Ganti dengan nama database Anda

// Buat koneksi database
$conn = new mysqli($servername, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}
// ==========================================================

// Ambil pesan notifikasi dari SESSION
$message = $_SESSION['admin_message'] ?? '';
$status = $_SESSION['admin_status'] ?? ''; // 'success' atau 'danger'
$whatsapp_link_from_session = $_SESSION['whatsapp_link'] ?? '';

// Hapus pesan dari session setelah ditampilkan agar tidak muncul lagi saat refresh
unset($_SESSION['admin_message']);
unset($_SESSION['admin_status']);
unset($_SESSION['whatsapp_link']);

// ==========================================================
// LOGIKA PAGINATION
// ==========================================================
$records_per_page = 5; // Jumlah data per halaman
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}

// Hitung total jumlah data
$total_records_sql = "SELECT COUNT(*) AS total FROM permintaan_akun_pelanggan";
$total_records_result = $conn->query($total_records_sql);
$total_records = 0;
if ($total_records_result) {
    $total_records_row = $total_records_result->fetch_assoc();
    $total_records = $total_records_row['total'];
}

// Hitung total halaman
$total_pages = ceil($total_records / $records_per_page);

// Pastikan current_page tidak melebihi total_pages
if ($current_page > $total_pages && $total_pages > 0) {
    $current_page = $total_pages;
} elseif ($total_pages == 0) {
    $current_page = 1; // Jika tidak ada data, set halaman ke 1
}


// Hitung offset
$offset = ($current_page - 1) * $records_per_page;

// Query untuk mengambil permintaan akun dari tabel permintaan_akun_pelanggan dengan LIMIT dan OFFSET
$sql = "SELECT id, nama_lengkap, tanggal_lahir, nomor_whatsapp, status_request, tanggal_request 
        FROM permintaan_akun_pelanggan 
        ORDER BY FIELD(status_request, 'pending', 'diproses', 'selesai', 'ditolak'), tanggal_request DESC
        LIMIT $records_per_page OFFSET $offset";
$result = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Permintaan Akun - Admin Ebooking</title>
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
            overflow-x: hidden; /* Mencegah scrollbar horizontal yang tidak diinginkan */
            min-height: 100vh;
            display: flex; /* Menggunakan flexbox untuk layout utama */
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('img/gtaBG.jpg'); /* Pastikan path gambar benar */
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
            top: 0;
            left: 0;
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            padding-top: 30px;
            box-shadow: var(--shadow-deep);
            border-right: 2px solid var(--accent-blue);
            display: flex;
            flex-direction: column;
            align-items: center;
            z-index: 3;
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
            box-sizing: border-box;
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
        /* End Sidebar CSS */

        .main-content {
            margin-left: 250px; /* Lebar sidebar */
            padding: 30px;
            flex-grow: 1; /* Mengambil sisa ruang yang tersedia */
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: flex-start; /* Konten dimulai dari kiri */
            width: calc(100% - 250px); /* Menyesuaikan lebar konten */
            box-sizing: border-box; /* Pastikan padding tidak menambah lebar */
        }

        h1 {
            color: var(--accent-blue);
            font-family: var(--font-heading);
            letter-spacing: 2px;
            text-shadow: 0 0 10px rgba(0, 191, 255, 0.7);
            margin-bottom: 30px;
            width: 100%; /* Agar bisa text-align center */
            text-align: center;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            text-align: center;
            width: 100%;
            box-sizing: border-box;
            opacity: 0;
            transform: translateY(-20px);
            animation: slideInAlert 0.5s forwards;
            position: relative; /* Untuk posisi tombol WA di dalam alert */
        }

        @keyframes slideInAlert {
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-success {
            background-color: rgba(50, 205, 50, 0.9);
            color: white;
            border: 1px solid var(--accent-green);
        }
        .alert-danger {
            background-color: rgba(255, 69, 0, 0.9);
            color: white;
            border: 1px solid var(--accent-red);
        }
        .alert-info {
            background-color: rgba(0, 191, 255, 0.9);
            color: white;
            border: 1px solid var(--accent-blue);
        }

        .alert .whatsapp-link-btn {
            display: inline-block;
            margin-left: 15px;
            padding: 8px 15px;
            background-color: #25D366; /* WhatsApp green */
            color: white;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9em;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .alert .whatsapp-link-btn:hover {
            background-color: #1DA851;
            transform: translateY(-1px);
        }


        .requests-table-container {
            background-color: var(--primary-medium);
            padding: 20px;
            border-radius: 15px;
            box-shadow: var(--shadow-deep);
            width: 100%;
            max-width: 100%;
            overflow-x: auto; /* Untuk tabel yang responsif */
            border: 2px solid var(--accent-blue);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            color: var(--text-on-dark);
        }

        table th, table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-subtle);
        }

        table th {
            background-color: var(--primary-light);
            font-family: var(--font-heading);
            color: var(--accent-blue);
            text-transform: uppercase;
            letter-spacing: 1px;
            white-space: nowrap; /* Mencegah header pecah baris */
        }

        table tbody tr:hover {
            background-color: rgba(0, 191, 255, 0.1); /* Hover effect */
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: 600;
            font-size: 0.9em;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
            white-space: nowrap; /* Mencegah badge pecah baris */
        }

        .status-pending { background-color: var(--accent-red); }
        .status-diproses { background-color: var(--accent-blue); }
        .status-selesai { background-color: var(--accent-green); }
        .status-ditolak { background-color: var(--primary-dark); color: #FFD700; } /* Gold text for rejected */

        .action-buttons button, .action-buttons a {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9em;
            font-weight: 700;
            margin-right: 5px;
            margin-bottom: 5px; /* Jarak antar tombol di mobile */
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            text-decoration: none; /* For anchor tags */
            display: inline-block; /* Ensure padding works for a */
            text-align: center;
            white-space: nowrap; /* Mencegah tombol pecah baris */
        }

        .action-buttons button.create-btn {
            background-color: var(--accent-green);
            color: white;
        }
        .action-buttons button.create-btn:hover {
            background-color: #28A745;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 255, 0, 0.3);
        }

        .action-buttons a.whatsapp-btn {
            background-color: #25D366; /* WhatsApp green */
            color: white;
        }
        .action-buttons a.whatsapp-btn:hover {
            background-color: #1DA851;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(37, 211, 102, 0.4);
        }

        .action-buttons button.reject-btn {
            background-color: var(--accent-red);
            color: white;
        }
        .action-buttons button.reject-btn:hover {
            background-color: #CC3300;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(255, 0, 0, 0.3);
        }
        
        /* Gaya baru untuk tombol hapus */
        .action-buttons button.delete-btn {
            background-color: #6C757D; /* Abu-abu */
            color: white;
        }
        .action-buttons button.delete-btn:hover {
            background-color: #5A6268;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(108, 117, 125, 0.4);
        }

        /* Pagination Styling */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 30px;
            gap: 10px; /* Jarak antar tombol pagination */
        }

        .pagination a, .pagination span {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            padding: 10px 15px;
            border: 1px solid var(--accent-blue);
            border-radius: 8px;
            color: var(--text-on-dark);
            text-decoration: none;
            background-color: var(--primary-medium);
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
            min-width: 40px; /* Minimum width for consistency */
        }

        .pagination a:hover {
            background-color: var(--accent-blue);
            color: var(--primary-dark);
            border-color: var(--accent-blue);
            box-shadow: 0 0 10px rgba(0, 191, 255, 0.7);
        }

        .pagination span.current-page {
            background-color: var(--accent-blue);
            color: var(--primary-dark);
            border-color: var(--accent-blue);
            font-weight: 700;
            cursor: default;
            box-shadow: 0 0 10px rgba(0, 191, 255, 0.7);
        }

        .pagination span.disabled {
            background-color: var(--primary-light);
            color: var(--text-on-dark);
            border-color: var(--primary-light);
            cursor: not-allowed;
            opacity: 0.6;
        }

        /* Modal Styling */
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 100; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%; /* Full width */
            height: 100%; /* Full height */
            overflow: auto; /* Enable scroll if needed */
            background-color: rgba(0,0,0,0.8); /* Black w/ opacity */
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            padding-top: 60px;
        }

        .modal-content {
            background-color: var(--primary-medium);
            margin: 5% auto; /* 15% from the top and centered */
            padding: 30px;
            border: 2px solid var(--accent-blue);
            width: 80%; /* Could be more or less, depending on screen size */
            max-width: 500px;
            border-radius: 15px;
            box-shadow: var(--shadow-deep);
            position: relative;
            animation: fadeInModal 0.5s ease-out;
        }

        @keyframes fadeInModal {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }

        .close-button {
            color: var(--text-on-dark);
            position: absolute;
            top: 15px;
            right: 25px;
            font-size: 35px;
            font-weight: bold;
            transition: 0.3s;
        }

        .close-button:hover,
        .close-button:focus {
            color: var(--accent-red);
            text-decoration: none;
            cursor: pointer;
        }

        .modal-content h3 {
            color: var(--accent-blue);
            font-family: var(--font-heading);
            text-align: center;
            margin-bottom: 20px;
        }

        .modal-content .form-group {
            margin-bottom: 20px;
        }

        .modal-content label {
            font-size: 1em;
            margin-bottom: 8px;
            display: block; /* Agar label di atas input */
        }

        .modal-content input[type="text"],
        .modal-content input[type="password"] {
            width: calc(100% - 30px); /* Adjust for padding */
            padding: 12px 15px;
            border: 1px solid var(--primary-light);
            border-radius: 8px;
            background-color: var(--primary-dark);
            color: var(--text-on-dark);
            font-size: 1em;
            box-sizing: border-box;
        }

        .modal-content input[type="text"]:focus,
        .modal-content input[type="password"]:focus {
            border-color: var(--accent-blue);
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.5), 0 0 0 3px rgba(0, 191, 255, 0.3);
        }

        .modal-content button[type="submit"] {
            width: 100%;
            padding: 15px;
            background-color: var(--accent-green);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .modal-content button[type="submit"]:hover {
            background-color: #28A745;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                width: 200px;
            }
            .main-content {
                margin-left: 200px;
                padding: 20px;
            }
            table th, table td {
                padding: 10px;
                font-size: 0.9em;
            }
            .action-buttons button, .action-buttons a {
                padding: 6px 10px;
                font-size: 0.8em;
                margin-right: 3px;
                margin-bottom: 5px; /* Jarak antar tombol di mobile */
            }
        }

        @media (max-width: 768px) {
            body {
                flex-direction: column;
                align-items: center;
                overflow-y: auto;
            }
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                padding-top: 15px;
                border-right: none;
                border-bottom: 2px solid var(--accent-blue);
                box-shadow: var(--shadow-medium);
            }
            .sidebar .logo {
                height: 80px;
                margin-bottom: 15px;
            }
            .sidebar a {
                padding: 10px 20px;
                font-size: 1em;
            }
            .main-content {
                margin-left: 0;
                padding: 20px;
                width: 100%;
                box-sizing: border-box;
            }
            h1 {
                font-size: 2em;
                margin-bottom: 20px;
            }
            .requests-table-container {
                padding: 15px;
            }
            .modal-content {
                width: 95%;
                margin: 20px auto;
            }
            .pagination {
                flex-wrap: wrap; /* Izinkan pagination wrap di layar kecil */
                justify-content: center;
            }
            .pagination a, .pagination span {
                margin: 5px; /* Tambahkan sedikit margin di antara tombol */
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
        <img src="img/bookWalk.svg" alt="Permintaan Akun" class="nav-icon"> Permintaan Akun
    </a>
    <a href="logout_admin.php"> <img src="img/logout.svg" alt="Logout" class="nav-icon"> Logout
    </a>
</div>

<div class="main-content">
    <h1>Manajemen Permintaan Akun Pelanggan</h1>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $status ?>">
            <?= $message ?>
            <?php if (!empty($whatsapp_link_from_session) && $status === 'success'): ?>
                <br><a href="<?= $whatsapp_link_from_session ?>" target="_blank" class="whatsapp-link-btn">Kirim Info Akun via WhatsApp</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="requests-table-container">
        <?php if ($result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Lengkap</th>
                        <th>Tanggal Lahir</th>
                        <th>No. WhatsApp</th>
                        <th>Status</th>
                        <th>Tgl. Permintaan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                        <td><?= htmlspecialchars($row['tanggal_lahir']) ?></td>
                        <td><?= htmlspecialchars($row['nomor_whatsapp']) ?></td>
                        <td><span class="status-badge status-<?= $row['status_request'] ?>"><?= ucfirst($row['status_request']) ?></span></td>
                        <td><?= date('d M Y H:i', strtotime($row['tanggal_request'])) ?></td>
                        <td class="action-buttons">
                            <?php if ($row['status_request'] == 'pending' || $row['status_request'] == 'diproses'): ?>
                                <button class="create-btn" onclick="openCreateAccountModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama_lengkap']) ?>', '<?= htmlspecialchars($row['nomor_whatsapp']) ?>')">Buat Akun</button>
                                <button class="reject-btn" onclick="if(confirm('Yakin ingin menolak permintaan ini?')) { window.location.href='proses_buat_akun_admin.php?action=reject&id=<?= $row['id'] ?>'; }">Tolak</button>
                            <?php elseif ($row['status_request'] == 'selesai'): ?>
                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $row['nomor_whatsapp']) ?>" target="_blank" class="whatsapp-btn">Hubungi WA</a>
                            <?php elseif ($row['status_request'] == 'ditolak'): ?>
                                <button class="delete-btn" onclick="if(confirm('Yakin ingin menghapus permintaan yang ditolak ini?')) { window.location.href='proses_buat_akun_admin.php?action=delete_rejected&id=<?= $row['id'] ?>'; }">Hapus</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="pagination">
                <?php if ($current_page > 1): ?>
                    <a href="?page=<?= $current_page - 1 ?>">Previous</a>
                <?php else: ?>
                    <span class="disabled">Previous</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $current_page): ?>
                        <span class="current-page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($current_page < $total_pages): ?>
                    <a href="?page=<?= $current_page + 1 ?>">Next</a>
                <?php else: ?>
                    <span class="disabled">Next</span>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <p style="text-align: center; padding: 20px;">Belum ada permintaan akun baru.</p>
        <?php endif; ?>
    </div>
</div>

<div id="createAccountModal" class="modal">
    <div class="modal-content">
        <span class="close-button" onclick="closeCreateAccountModal()">&times;</span>
        <h3>Buat Akun untuk Pelanggan</h3>
        <form method="POST" action="proses_buat_akun_admin.php">
            <input type="hidden" name="request_id" id="modal_request_id">
            <input type="hidden" name="customer_whatsapp" id="modal_customer_whatsapp">
            <input type="hidden" name="action" value="create">

            <div class="form-group">
                <label for="modal_nama_lengkap">Nama Pelanggan:</label>
                <input type="text" id="modal_nama_lengkap" readonly>
            </div>
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" name="username" id="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" name="password" id="password" required>
            </div>
            <button type="submit">Buat dan Konfirmasi Akun</button>
        </form>
    </div>
</div>

<script>
    var modal = document.getElementById("createAccountModal");
    var requestIdInput = document.getElementById("modal_request_id");
    var customerWhatsappInput = document.getElementById("modal_customer_whatsapp");
    var customerNameInput = document.getElementById("modal_nama_lengkap");
    var usernameInput = document.getElementById("username");

    function openCreateAccountModal(requestId, customerName, customerWhatsapp) {
        requestIdInput.value = requestId;
        customerWhatsappInput.value = customerWhatsapp;
        customerNameInput.value = customerName;
        
        modal.style.display = "block";

        // Memanggil proses_buat_akun_admin.php untuk mengubah status menjadi 'diproses'
        fetch('proses_buat_akun_admin.php?action=process&id=' + requestId)
            .then(response => {
                if (!response.ok) {
                    console.error('Failed to update status to "diproses"');
                }
            })
            .catch(error => console.error('Error:', error));
    }

    function closeCreateAccountModal() {
        modal.style.display = "none";
    }

    // Close the modal when the user clicks anywhere outside of the modal content
    window.onclick = function(event) {
        if (event.target == modal) {
            closeCreateAccountModal();
        }
    }

    // Auto-hide alert messages after some time
    window.onload = function() {
        const alertDiv = document.querySelector('.alert');
        if (alertDiv) {
            setTimeout(() => {
                alertDiv.style.opacity = '0';
                alertDiv.style.transform = 'translateY(-20px)';
                setTimeout(() => alertDiv.style.display = 'none', 500); // Wait for transition to finish
            }, 5000); // Hide after 5 seconds
        }
    };
</script>

</body>
</html>
<?php
$conn->close();
?>